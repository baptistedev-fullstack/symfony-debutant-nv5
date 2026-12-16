<?php

namespace App\Tests\Controller;

use App\Entity\Comment;
use App\Repository\TagRepository;
use App\Tests\BlogTrait;
use App\Tests\ResetDatabaseTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class QueryCountTest extends WebTestCase
{
    use BlogTrait;
    use ClockSensitiveTrait;
    use ResetDatabaseTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        static::mockTime('2026-12-16');
        $this->client = static::createClient();
        $this->resetDatabase();
    }

    public function testQueryCountDoesNotDependOnTheNumberOfArticles(): void
    {
        $this->createTag('Docker');
        $this->createTag('Tests');
        $this->addArticles(2);
        // Première requête à blanc : elle compte aussi la création du schéma.
        $this->client->request('GET', '/');

        $withTwo = $this->countQueries();
        $this->addArticles(8);
        $withTen = $this->countQueries();

        $this->assertSame($withTwo, $withTen, 'Le nombre de requêtes ne doit pas croître avec le nombre d\'articles.');
        $this->assertLessThanOrEqual(6, $withTen);
    }

    public function testMalformedSlugNeverReachesTheDatabase(): void
    {
        $this->createArticle('Un article');
        // Requête à blanc : le noyau redémarre ensuite, et le profil ne contient plus les requêtes de la préparation.
        $this->client->request('GET', '/');
        $this->client->enableProfiler();

        // Le slug mal formé est refusé par le résolveur de paramètres, avant toute requête.
        $this->client->request('GET', '/?categorie=PHP');

        $this->assertResponseStatusCodeSame(404);
        $queries = array_merge(...array_values($this->client->getProfile()->getCollector('db')->getQueries()));
        foreach ($queries as $query) {
            $this->assertStringNotContainsStringIgnoringCase('FROM category', $query['sql']);
            $this->assertStringNotContainsStringIgnoringCase('FROM article', $query['sql']);
        }
    }

    private function countQueries(): int
    {
        $this->client->enableProfiler();
        $this->client->request('GET', '/');
        $this->assertResponseIsSuccessful();

        return $this->client->getProfile()->getCollector('db')->getQueryCount();
    }

    private function addArticles(int $count): void
    {
        // Le noyau a redémarré entre deux requêtes : on relit les étiquettes dans le gestionnaire courant.
        $tags = static::getContainer()->get(TagRepository::class)->findAll();
        for ($i = 1; $i <= $count; ++$i) {
            $article = $this->createArticle('Article '.uniqid(), tags: $tags);
            $this->persistAndFlush(new Comment($article, 'Léa', 'Un.', new DatePoint('2026-02-01 10:00 UTC')));
            $this->persistAndFlush(new Comment($article, 'Hugo', 'Deux.', new DatePoint('2026-02-02 10:00 UTC')));
        }
    }
}
