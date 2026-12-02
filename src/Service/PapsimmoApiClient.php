<?php

namespace App\Service;

use App\Entity\Admin\Security\Employed;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Appels serveur à serveur vers SoftPAP's avec le compte technique ROLE_API.
 */
final class PapsimmoApiClient
{
    private const CACHE_KEY = 'papsimmo_api_jwt';

    public function __construct(
        private HttpClientInterface $httpClient,
        private ApplicationService $applicationService,
        private CacheInterface $cache,
        #[Autowire('%env(PAPSIMMO_API_USER)%')] private string $apiUser,
        #[Autowire('%env(PAPSIMMO_API_PASSWORD)%')] private string $apiPassword,
    ) {}

    /** @param 'ci'|'avatar' $type */
    public function uploadPrescriberFile(Employed $employed, string $type, string $localPath): void
    {
        $this->send('POST', $employed, $type, function () use ($localPath): array {
            // Corps multipart reconstruit à chaque tentative (un flux ne se lit qu'une fois)
            $form = new FormDataPart(['file' => DataPart::fromPath($localPath)]);

            return ['headers' => $form->getPreparedHeaders()->toArray(), 'body' => $form->bodyToIterable()];
        });
    }

    /** @param 'ci'|'avatar' $type */
    public function deletePrescriberFile(Employed $employed, string $type): void
    {
        $this->send('DELETE', $employed, $type, fn (): array => []);
    }

    private function send(string $method, Employed $employed, string $type, \Closure $options): void
    {
        $url = sprintf('%s/api/applipaps/prescripteur/%d/%s', $this->applicationService->getPapsimmoUrl(), $employed->getId(), $type);

        $response = $this->httpClient->request($method, $url, $options() + ['auth_bearer' => $this->getToken()]);
        if (401 === $response->getStatusCode()) {
            // Jeton expiré ou clés JWT changées : on en redemande un, une seule fois
            $this->cache->delete(self::CACHE_KEY);
            $response = $this->httpClient->request($method, $url, $options() + ['auth_bearer' => $this->getToken()]);
        }

        $response->getContent(); // lève une exception si SoftPAP's répond en erreur
    }

    private function getToken(): string
    {
        return $this->cache->get(self::CACHE_KEY, function (ItemInterface $item): string {
            $item->expiresAfter(3000); // 50 min : le JWT Lexik dure 1 h
            $response = $this->httpClient->request('POST', $this->applicationService->getPapsimmoUrl().'/authentication_token', [
                'json' => ['email' => $this->apiUser, 'password' => $this->apiPassword],
            ]);

            return $response->toArray()['token'];
        });
    }
}
