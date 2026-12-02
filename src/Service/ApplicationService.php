<?php

namespace App\Service;

use App\Repository\Admin\ApplicationRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ApplicationService{

    public function __construct(
        public ApplicationRepository $applicationRepository,
        #[Autowire('%env(PAPSIMMO_URL)%')] private string $papsimmoUrl,
    ){}

    /** URL de base de SoftPAP's (papsimmo40), selon l'environnement (PAPSIMMO_URL) */
    public function getPapsimmoUrl(): string
    {
        return rtrim($this->papsimmoUrl, '/');
    }

    public function getWebappUrl(){
        $application = $this->applicationRepository->findOneBy([], ['id' => 'DESC']);
        $urlWebapp = $application->getUrlAppli();
        return $urlWebapp;
    }

    public function getWebappHost(){
        $application = $this->applicationRepository->findOneBy([], ['id' => 'DESC']);
        $urlWebhost = $application->getHostAppli();
        return $urlWebhost;
    }

    public function getPwaUrl(){
        $application = $this->applicationRepository->findOneBy([], ['id' => 'DESC']);
        $urlPwaapp = $application->getUrlPwa();
        return $urlPwaapp;
    }

    public function getPwaHost(){
        $application = $this->applicationRepository->findOneBy([], ['id' => 'DESC']);
        $urlPwahost = $application->getHostPwa();
        return $urlPwahost;
    }

}