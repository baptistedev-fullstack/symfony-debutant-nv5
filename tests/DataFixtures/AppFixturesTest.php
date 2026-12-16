<?php

namespace App\Tests\DataFixtures;

use App\DataFixtures\AppFixtures;
use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Tag;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\String\Slugger\AsciiSlugger;

class AppFixturesTest extends KernelTestCase
{
    use ResetDatabaseTrait;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->resetDatabase();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        static::getContainer()->get(AppFixtures::class)->load($this->entityManager);
        $this->entityManager->clear();
    }

    public function testFixturesLoad(): void
    {
        $this->assertCount(3, $this->entityManager->getRepository(Category::class)->findAll());
        $this->assertCount(6, $this->entityManager->getRepository(Tag::class)->findAll());

        $articles = $this->entityManager->getRepository(Article::class)->findAll();
        $this->assertCount(25, $articles);

        $now = new DatePoint('2026-12-16 12:00 UTC');
        $published = array_filter($articles, static fn (Article $article) => $article->getPublishedAt() <= $now);
        $this->assertCount(24, $published);
        $this->assertNotEmpty(array_filter($articles, static fn (Article $article) => 'Un article programmé' === $article->getTitle()));
        $this->assertNotEmpty(array_filter($articles, static fn (Article $article) => 'Préparer son projet avant l\'été' === $article->getTitle()));
    }

    public function testPublishedArticlesAreBetweenJanuaryAndJune2026(): void
    {
        foreach ($this->entityManager->getRepository(Article::class)->findAll() as $article) {
            if ('Un article programmé' === $article->getTitle()) {
                $this->assertSame('2035-01-01', $article->getPublishedAt()->format('Y-m-d'));
                continue;
            }
            $this->assertGreaterThanOrEqual('2026-01-05', $article->getPublishedAt()->format('Y-m-d'), $article->getTitle());
            $this->assertLessThanOrEqual('2026-06-30', $article->getPublishedAt()->format('Y-m-d'), $article->getTitle());
        }
    }

    public function testArticlesRespectTheContentRules(): void
    {
        $maxTags = 0;
        $maxComments = 0;
        foreach ($this->entityManager->getRepository(Article::class)->findAll() as $article) {
            $this->assertLessThanOrEqual(300, mb_strlen($article->getSummary()), $article->getTitle());
            $paragraphs = preg_split('/\n\n/', $article->getContent());
            $this->assertGreaterThanOrEqual(2, count($paragraphs), $article->getTitle());
            $this->assertLessThanOrEqual(4, count($paragraphs), $article->getTitle());
            $this->assertLessThanOrEqual(3, count($article->getTags()), $article->getTitle());
            $this->assertLessThanOrEqual(5, count($article->getComments()), $article->getTitle());
            $maxTags = max($maxTags, count($article->getTags()));
            $maxComments = max($maxComments, count($article->getComments()));
        }
        $this->assertSame(3, $maxTags);
        $this->assertSame(5, $maxComments);
        $this->assertSame(52, $this->entityManager->getRepository(Comment::class)->count([]));
    }

    public function testScheduledArticleHasNoComment(): void
    {
        // Personne n'a pu commenter un article qui n'est pas encore visible.
        $article = $this->entityManager->getRepository(Article::class)->findOneBy(['slug' => 'un-article-programme']);

        $this->assertNotNull($article);
        $this->assertCount(0, $article->getComments());
    }

    public function testEverySlugMatchesItsTitle(): void
    {
        $slugger = new AsciiSlugger('fr');

        foreach ($this->entityManager->getRepository(Article::class)->findAll() as $article) {
            $this->assertSame((string) $slugger->slug($article->getTitle())->lower(), $article->getSlug());
        }
    }

    public function testTwoLoadsGiveTheSameData(): void
    {
        $snapshot = fn (): array => array_map(
            static fn (Article $article) => [$article->getSlug(), $article->getPublishedAt()->format('c'), count($article->getComments()), count($article->getTags())],
            $this->entityManager->getRepository(Article::class)->findBy([], ['slug' => 'ASC']),
        );
        $first = $snapshot();

        $this->resetDatabase();
        static::getContainer()->get(AppFixtures::class)->load($this->entityManager);
        $this->entityManager->clear();

        $this->assertSame($first, $snapshot());
    }
}
