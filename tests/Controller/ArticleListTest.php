<?php

namespace App\Tests\Controller;

use App\Entity\Comment;
use App\Tests\BlogTrait;
use App\Tests\ResetDatabaseTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;

final class ArticleListTest extends WebTestCase
{
    use BlogTrait;
    use ClockSensitiveTrait;
    use ResetDatabaseTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        static::mockTime('2026-12-16');
        // debug: false pour obtenir les vraies pages d'erreur, comme en production.
        $this->client = static::createClient(['debug' => false]);
        $this->resetDatabase();
    }

    /**
     * Vide l'entity manager partagé avec le noyau : sans cela, les collections de commentaires
     * déjà chargées à la création des données masqueraient ce que la page lit vraiment en base.
     */
    private function get(string $url): Crawler
    {
        static::getContainer()->get(EntityManagerInterface::class)->clear();

        return $this->client->request('GET', $url);
    }

    /**
     * @return list<string>
     */
    private function titles(): array
    {
        return $this->client->getCrawler()->filter('article h2')->each(static fn (Crawler $title) => trim($title->text()));
    }

    public function testListShowsTitleSummaryCategoryTagsAndCommentCount(): void
    {
        $symfony = $this->createCategory('Symfony');
        $docker = $this->createTag('Docker');
        $tests = $this->createTag('Tests');
        $article = $this->createArticle('Mon premier article', '2026-02-01 10:00 UTC', $symfony, [$tests, $docker], 'Un résumé très clair.');
        $this->persistAndFlush(new Comment($article, 'Léa', 'Un.', new DatePoint('2026-02-02 10:00 UTC')));
        $this->persistAndFlush(new Comment($article, 'Hugo', 'Deux.', new DatePoint('2026-02-03 10:00 UTC')));
        $this->createArticle('Sans commentaire');

        $this->get('/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('main', '2 articles');
        $card = $this->client->getCrawler()->filter('article')->reduce(static fn ($node) => str_contains($node->text(), 'Mon premier article'));
        $this->assertCount(1, $card);
        $text = $card->text();
        $this->assertStringContainsString('Un résumé très clair.', $text);
        $this->assertStringContainsString('Symfony', $text);
        $this->assertStringContainsString('Docker', $text);
        $this->assertStringContainsString('Tests', $text);
        $this->assertStringContainsString('2 commentaires', $text);
        $this->assertSame('/article/'.$article->getSlug(), $card->filter('a')->first()->attr('href'));
        $this->assertSelectorTextContains('main', '0 commentaire');
    }

    public function testTotalIsSingularOrPlural(): void
    {
        $this->createArticle('Seul');
        $this->get('/');
        $this->assertSelectorTextSame('[data-total]', '1 article');

        for ($i = 2; $i <= 24; ++$i) {
            $this->createArticle('Article '.$i);
        }
        $this->get('/');
        $this->assertSelectorTextSame('[data-total]', '24 articles');
        $this->assertSelectorTextContains('main', 'Page 1 sur 3');
    }

    public function testFilteredListKeepsEveryTagOfEachArticle(): void
    {
        $docker = $this->createTag('Docker');
        $tests = $this->createTag('Tests');
        $this->createArticle('Les deux', tags: [$docker, $tests]);

        $this->get('/?etiquette='.$docker->getSlug());

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('article', 'Tests');
    }

    public function testScheduledArticleIsNotListed(): void
    {
        $this->createArticle('Déjà publié', '2026-12-15 10:00 UTC');
        $this->createArticle('Pas encore', '2026-12-17 10:00 UTC');

        $this->get('/');

        $this->assertSame(['Déjà publié'], $this->titles());
        $this->assertSelectorTextSame('[data-total]', '1 article');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unknownFilters(): iterable
    {
        yield 'catégorie inconnue' => ['/?categorie=inconnue'];
        yield 'étiquette inconnue' => ['/?etiquette=inconnue'];
        yield 'date en mots' => ['/?depuis=hier'];
        yield 'date impossible' => ['/?depuis=2026-02-31'];
        yield 'page zéro' => ['/?page=0'];
        yield 'page non numérique' => ['/?page=abc'];
        yield 'page après la dernière' => ['/?page=99'];
        yield 'page géante' => ['/?page=9223372036854775807'];
        yield 'UTF-8 invalide' => ['/?q=%E9'];
        yield 'octet nul' => ['/?q=%00'];
        yield 'recherche en tableau' => ['/?q[]=a'];
        yield 'catégorie en tableau' => ['/?categorie[]=php'];
    }

    #[DataProvider('unknownFilters')]
    public function testUnknownFilterIsNotFound(string $url): void
    {
        $this->createArticle('Un article');

        $this->get($url);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testEmptyFiltersAreIgnored(): void
    {
        $this->createArticle('Un');
        $this->createArticle('Deux');

        $this->get('/?q=&categorie=&etiquette=&depuis=');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('[data-total]', '2 articles');
    }

    public function testSinceStartsAtMidnightInParis(): void
    {
        $this->createArticle('Avant minuit', '2025-12-31 22:59 UTC');
        $this->createArticle('Après minuit', '2025-12-31 23:00 UTC');

        $this->get('/?depuis=2026-01-01');

        $this->assertSelectorTextSame('[data-total]', '1 article');
        $this->assertSame(['Après minuit'], $this->titles());
    }

    public function testPaginationKeepsTheFilters(): void
    {
        $php = $this->createCategory('PHP');
        for ($i = 1; $i <= 11; ++$i) {
            $this->createArticle('Article '.$i, category: $php);
        }

        $crawler = $this->get('/?categorie='.$php->getSlug());

        $nav = $crawler->filter('nav[aria-label="Pages"]');
        $this->assertCount(1, $nav);
        $this->assertSame('Page 1 sur 2', trim($nav->filter('[data-page-summary]')->text()));
        $next = $nav->filter('a[rel="next"]');
        $this->assertCount(1, $next);
        $href = $next->attr('href');
        parse_str((string) parse_url($href, \PHP_URL_QUERY), $query);
        $this->assertSame(['categorie' => $php->getSlug(), 'page' => '2'], $query);

        $this->get($href);
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('[data-page-summary]', 'Page 2 sur 2');
        $this->assertCount(1, $this->client->getCrawler()->filter('nav[aria-label="Pages"] [aria-current="page"]'));
    }

    public function testFormDoesNotSendThePageNumber(): void
    {
        for ($i = 1; $i <= 11; ++$i) {
            $this->createArticle('Article '.$i);
        }

        $crawler = $this->get('/?page=2');

        $this->assertCount(0, $crawler->filter('form [name="page"]'));
        $this->assertSame('get', strtolower($crawler->selectButton('Filtrer')->form()->getMethod()));
    }

    public function testFormKeepsTheSubmittedValues(): void
    {
        $php = $this->createCategory('PHP');
        $docker = $this->createTag('Docker');
        $this->createTag('Tests');
        $this->createArticle('Un article', category: $php, tags: [$docker]);

        $crawler = $this->get('/?q=un+article&categorie=php&etiquette=docker&depuis=2026-01-01');

        $form = $crawler->selectButton('Filtrer')->form();
        $this->assertSame('un article', $form['q']->getValue());
        $this->assertSame('php', $form['categorie']->getValue());
        $this->assertSame('docker', $form['etiquette']->getValue());
        $this->assertSame('2026-01-01', $form['depuis']->getValue());
        $this->assertSelectorExists('a[href="/"]');
        $this->assertSelectorTextContains('main', 'Tout afficher');
    }

    public function testFilterOptionsAreSortedByName(): void
    {
        $this->createCategory('Symfony');
        $this->createCategory('Docker');
        $this->createCategory('PHP');
        $this->createTag('Tests');
        $this->createTag('Débutant');

        $crawler = $this->get('/');

        $labels = static fn (string $selector) => $crawler->filter($selector.' option')->each(static fn ($option) => trim($option->text()));
        $this->assertSame(['Docker', 'PHP', 'Symfony'], \array_slice($labels('select[name="categorie"]'), 1));
        $this->assertSame(['Débutant', 'Tests'], \array_slice($labels('select[name="etiquette"]'), 1));
    }

    public function testQueryIsEscaped(): void
    {
        $this->createArticle('Un article');

        $this->get('/?q='.rawurlencode('"><script>'));

        $this->assertResponseIsSuccessful();
        $this->assertStringNotContainsString('<script>', $this->client->getResponse()->getContent());
        $this->assertStringContainsString('&lt;script&gt;', $this->client->getResponse()->getContent());
    }

    public function testNoResultIsExplained(): void
    {
        $this->createArticle('Un article');

        $this->get('/?q=introuvable');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('main', 'Aucun article ne correspond.');
        $this->assertSelectorTextSame('[data-total]', '0 article');
    }
}
