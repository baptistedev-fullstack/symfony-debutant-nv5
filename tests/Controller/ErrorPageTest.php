<?php

namespace App\Tests\Controller;

use App\Tests\ErrorPagesTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Twig\Environment;

final class ErrorPageTest extends WebTestCase
{
    use ErrorPagesTrait;

    public function testNotFoundPageIsInFrench(): void
    {
        $client = $this->createClientWithErrorPages();

        $crawler = $client->request('GET', '/cette-page-n-existe-pas');

        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorTextContains('h1', 'Cette page n\'existe pas.');
        $this->assertSame('/', $crawler->filter('main a')->attr('href'));
        // Elle garde la mise en page du site.
        $this->assertSelectorExists('header nav');
    }

    public function testOtherErrorsAreInFrench(): void
    {
        $client = $this->createClientWithErrorPages();

        $crawler = $client->request('POST', '/');

        $this->assertResponseStatusCodeSame(405);
        $this->assertSelectorTextContains('h1', 'Une erreur est survenue.');
        $this->assertSame('/', $crawler->filter('a')->attr('href'));
        $html = (string) $client->getResponse()->getContent();
        foreach (['Exception', 'Method Not Allowed', 'Allowed', 'Symfony', 'vendor/', 'Stack'] as $detail) {
            $this->assertStringNotContainsString($detail, $html);
        }
    }

    /**
     * La route /_error/{code} n'existe qu'en dev : on rend le gabarit directement,
     * comme le fait le gestionnaire d'erreurs pour tout code sans gabarit propre.
     */
    public function testGenericTemplateIsStandaloneAndIsUsedForServerErrors(): void
    {
        $twig = static::getContainer()->get(Environment::class);

        foreach ([403, 500] as $code) {
            $html = $twig->render('@Twig/Exception/error.html.twig', ['status_code' => $code, 'status_text' => 'Internal Server Error', 'exception' => new \RuntimeException('secret technique')]);

            $this->assertStringContainsString('Une erreur est survenue.', $html);
            $this->assertStringNotContainsString('secret technique', $html);
            $this->assertStringNotContainsString('Internal Server Error', $html);
            // Autonome : ni feuille de style ni script externes, qui pourraient eux-mêmes échouer.
            $this->assertStringNotContainsString('<link', $html);
            $this->assertStringNotContainsString('<script', $html);
            $this->assertStringContainsString('<html lang="fr">', $html);
        }
    }
}
