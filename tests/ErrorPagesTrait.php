<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

trait ErrorPagesTrait
{
    /**
     * Montre les pages d'erreur des visiteurs, et non la page d'exception des développeurs.
     *
     * Avec createClient(['debug' => false]), Symfony ne relirait ni les gabarits ni les routes modifiés :
     * ces tests resteraient verts sur une ancienne version du site.
     */
    private function createClientWithErrorPages(): KernelBrowser
    {
        $client = static::createClient();
        // Le même noyau sert toutes les requêtes, sinon l'écouteur disparaîtrait après la première.
        $client->disableReboot();
        static::getContainer()->get('event_dispatcher')->addListener(
            KernelEvents::REQUEST,
            static fn (RequestEvent $event) => $event->getRequest()->attributes->set('showException', false),
            4096,
        );

        return $client;
    }
}
