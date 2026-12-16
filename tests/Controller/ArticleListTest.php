<?php

namespace App\Tests\Controller;

use App\Entity\Comment;
use App\Tests\BlogTrait;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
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
        yield 'date zéro' => ['/?depuis=0'];
        yield 'année 1' => ['/?depuis=0001-01-01'];
        yield 'année 0' => ['/?depuis=0000-01-01'];
        yield 'année 1999' => ['/?depuis=1999-12-31'];
        yield 'catégorie en latin-1' => ['/?categorie=%E9'];
        yield 'étiquette en latin-1' => ['/?etiquette=%E9'];
        yield 'catégorie en majuscules' => ['/?categorie=PHP'];
        yield 'catégorie trop longue' => ['/?categorie='.'a'.str_repeat('a', 60)];
    }

    #[DataProvider('unknownFilters')]
    public function testUnknownFilterIsNotFound(string $url): void
    {
        $this->createArticle('Un article');

        $this->get($url);

        $this->assertResponseStatusCodeSame(404);
    }

    public function testListShowsTheParisDate(): void
    {
        // 23 h 30 UTC : déjà le 2 février à Paris.
        $this->createArticle('Tard le soir', '2026-02-01 23:30 UTC');

        $this->get('/');

        $this->assertSelectorTextSame('article time', '02/02/2026');
        $this->assertSelectorExists('article time[datetime="2026-02-02"]');
    }

    public function testDateFieldStartsInTheYear2000(): void
    {
        // Même borne que le contrôleur : le navigateur n'envoie pas une date qui donnerait une 404.
        $this->assertSame('2000-01-01', $this->get('/')->filter('input[name="depuis"]')->attr('min'));
        $this->assertResponseIsSuccessful();

        $this->get('/?depuis=2000-01-01');
        $this->assertResponseIsSuccessful();
    }

    public function testTabSeparatesTheWordsOfTheSearch(): void
    {
        // Un tableur ou un document collé dans le champ peut contenir une tabulation.
        $this->createArticle('Banane et abricot');
        $this->createArticle('Kiwi seul');

        $this->get('/?q=abricot%09banane');
        $this->assertResponseIsSuccessful();
        $this->assertSame(['Banane et abricot'], $this->titles());

        $this->get('/?q=a%09b');
        $this->assertResponseIsSuccessful();
        $this->assertSame(['Banane et abricot'], $this->titles());

        $this->get('/?q=%09');
        $this->assertSelectorTextSame('[data-total]', '2 articles');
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

    public function testSinceFollowsSummerTimeInParis(): void
    {
        // En juillet, Paris est à UTC+2 : minuit à Paris = 22:00 UTC la veille.
        $this->createArticle('Avant minuit', '2026-06-30 21:59 UTC');
        $this->createArticle('Après minuit', '2026-06-30 22:00 UTC');

        $this->get('/?depuis=2026-07-01');

        $this->assertSame(['Après minuit'], $this->titles());
    }

    public function testNonBreakingSpaceSearchFiltersNothing(): void
    {
        $this->createArticle('Un');
        $this->createArticle('Deux');

        $this->get('/?q=%C2%A0');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('[data-total]', '2 articles');
    }

    public function testPaginationKeepsSeveralFiltersAndAnAwkwardQuery(): void
    {
        $php = $this->createCategory('PHP');
        $docker = $this->createTag('Docker');
        for ($i = 1; $i <= 11; ++$i) {
            $this->createArticle('Café & thé + été '.$i, '2026-06-10 10:00 UTC', $php, [$docker]);
        }
        $this->createArticle('Café & thé + été autre catégorie', '2026-06-10 10:00 UTC', null, [$docker]);
        $this->createArticle('Sans le mot', '2026-06-10 10:00 UTC', $php, [$docker]);

        $this->get('/?'.http_build_query(['categorie' => 'php', 'etiquette' => 'docker', 'depuis' => '2026-01-01', 'q' => 'café & thé + été']));
        $this->assertSelectorTextSame('[data-total]', '11 articles');
        $href = $this->client->getCrawler()->filter('nav[aria-label="Pages"] a[rel="next"]')->attr('href');

        $this->get($href);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('[data-page-summary]', 'Page 2 sur 2');
        $this->assertSelectorTextSame('[data-total]', '11 articles');
        $this->assertCount(1, $this->titles());
        $this->assertSame('café & thé + été', $this->client->getCrawler()->selectButton('Filtrer')->form()['q']->getValue());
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
        $this->assertSame('/', $crawler->selectLink('Tout afficher')->attr('href'));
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
