<?php

namespace App\Tests\Repository;

use App\Blog\ArticleFilter;
use App\Entity\Article;
use App\Entity\Comment;
use App\Repository\ArticleRepository;
use App\Repository\CommentRepository;
use App\Tests\BlogTrait;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\DatePoint;

final class ArticleRepositoryTest extends KernelTestCase
{
    use BlogTrait;
    use ResetDatabaseTrait;

    private ArticleRepository $articles;
    private DatePoint $now;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->resetDatabase();
        $this->articles = static::getContainer()->get(ArticleRepository::class);
        $this->now = new DatePoint('2026-12-16 12:00 UTC');
    }

    public function testPagesFollowEachOtherWithoutGapOrRepeat(): void
    {
        $category = $this->createCategory('PHP');
        for ($i = 1; $i <= 23; ++$i) {
            $this->createArticle('Article '.$i, '2026-01-10 10:00 UTC', $category);
        }

        $ids = [];
        $sizes = [];
        foreach ([1, 2, 3] as $number) {
            $page = $this->articles->findPage(new ArticleFilter(), $number, $this->now);
            $this->assertSame(23, $page->total);
            $this->assertSame(3, $page->pageCount());
            $sizes[] = \count($page->articles);
            array_push($ids, ...array_map(static fn (Article $article) => $article->getId(), $page->articles));
        }

        $this->assertSame([10, 10, 3], $sizes);
        $this->assertCount(23, array_unique($ids));
        // Même date : l'ordre se départage par id décroissant.
        $sorted = $ids;
        rsort($sorted);
        $this->assertSame($sorted, $ids);
    }

    public function testLimitCountsArticlesNotJoinedTags(): void
    {
        $category = $this->createCategory('PHP');
        $tags = [$this->createTag('Docker'), $this->createTag('Tests')];
        for ($i = 1; $i <= 11; ++$i) {
            $this->createArticle('Article '.$i, '2026-01-10 10:00 UTC', $category, $tags);
        }
        // Les articles doivent venir de la requête, pas de la mémoire de Doctrine.
        static::getContainer()->get(EntityManagerInterface::class)->clear();

        $first = $this->articles->findPage(new ArticleFilter(), 1, $this->now);
        $second = $this->articles->findPage(new ArticleFilter(), 2, $this->now);

        // La jointure donne 22 lignes. Sans le Paginator, LIMIT 10 ne garderait que 5 articles.
        $this->assertCount(10, $first->articles);
        $this->assertCount(1, $second->articles);
        foreach ([...$first->articles, ...$second->articles] as $article) {
            $this->assertCount(2, $article->getTags());
        }
    }

    public function testNewestArticleComesFirst(): void
    {
        $old = $this->createArticle('Ancien', '2026-01-01 10:00 UTC');
        $recent = $this->createArticle('Récent', '2026-03-01 10:00 UTC');

        $page = $this->articles->findPage(new ArticleFilter(), 1, $this->now);

        $this->assertSame([$recent->getId(), $old->getId()], array_map(static fn (Article $article) => $article->getId(), $page->articles));
    }

    public function testPageAfterTheLastIsNull(): void
    {
        for ($i = 1; $i <= 23; ++$i) {
            $this->createArticle('Article '.$i);
        }

        $this->assertNull($this->articles->findPage(new ArticleFilter(), 4, $this->now));
        $this->assertNull($this->articles->findPage(new ArticleFilter(), \PHP_INT_MAX, $this->now));
    }

    public function testEmptyResultHasOnePage(): void
    {
        $page = $this->articles->findPage(new ArticleFilter(), 1, $this->now);

        $this->assertNotNull($page);
        $this->assertSame([], $page->articles);
        $this->assertSame(0, $page->total);
        $this->assertSame(1, $page->pageCount());
        $this->assertNull($this->articles->findPage(new ArticleFilter(), 2, $this->now));
    }

    public function testScheduledArticleIsNotListedNorCounted(): void
    {
        $this->createArticle('Publié', '2026-12-16 11:00 UTC');
        $this->createArticle('Programmé', '2026-12-17 08:00 UTC');

        $page = $this->articles->findPage(new ArticleFilter(), 1, $this->now);

        $this->assertSame(1, $page->total);
        $this->assertSame(['Publié'], array_map(static fn (Article $article) => $article->getTitle(), $page->articles));
    }

    public function testArticleAppearsAtItsExactPublicationTime(): void
    {
        $this->createArticle('À l\'heure', '2026-12-16 12:00:00 UTC');

        $this->assertSame(0, $this->articles->findPage(new ArticleFilter(), 1, new DatePoint('2026-12-16 11:59:59 UTC'))->total);
        $this->assertSame(1, $this->articles->findPage(new ArticleFilter(), 1, new DatePoint('2026-12-16 12:00:00 UTC'))->total);
        // Même instant exprimé à Paris (UTC+1 en hiver) : la conversion en UTC doit se faire avant la requête.
        $this->assertSame(1, $this->articles->findPage(new ArticleFilter(), 1, new DatePoint('2026-12-16 13:00:00 Europe/Paris'))->total);
        $this->assertSame(0, $this->articles->findPage(new ArticleFilter(), 1, new DatePoint('2026-12-16 12:59:59 Europe/Paris'))->total);
    }

    public function testTagFilterKeepsTheOtherTags(): void
    {
        $docker = $this->createTag('Docker');
        $tests = $this->createTag('Tests');
        $other = $this->createTag('Autre');
        $this->createArticle('Les deux', tags: [$docker, $tests]);
        $this->createArticle('Un autre', tags: [$other]);

        $page = $this->articles->findPage(new ArticleFilter(tag: $docker), 1, $this->now);

        $this->assertSame(1, $page->total);
        $this->assertSame(['Docker', 'Tests'], array_map(static fn ($tag) => $tag->getName(), $page->articles[0]->getTags()->toArray()));
    }

    public function testFiltersAreCombined(): void
    {
        $php = $this->createCategory('PHP');
        $docker = $this->createTag('Docker');
        $tests = $this->createTag('Tests');
        $this->createArticle('Préparer l\'été', '2026-06-10 10:00 UTC', $php, [$docker]);
        $this->createArticle('Préparer l\'hiver', '2026-06-10 10:00 UTC', $php, [$docker]);
        $this->createArticle('Préparer l\'été (ancien)', '2025-06-10 10:00 UTC', $php, [$docker]);
        $this->createArticle('Préparer l\'été (autre étiquette)', '2026-06-10 10:00 UTC', $php, [$tests]);
        $this->createArticle('Préparer l\'été (autre catégorie)', '2026-06-10 10:00 UTC', null, [$docker]);

        $filter = new ArticleFilter($php, $docker, new \DateTimeImmutable('2026-01-01 00:00 UTC'), 'ete');
        $page = $this->articles->findPage($filter, 1, $this->now);

        $this->assertSame(['Préparer l\'été'], array_map(static fn (Article $article) => $article->getTitle(), $page->articles));
        $this->assertSame(1, $page->total);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function accentedQueries(): iterable
    {
        yield 'sans accent' => ['ete'];
        yield 'majuscules accentuées' => ['ÉTÉ'];
        yield 'avec accents' => ['Été'];
    }

    #[DataProvider('accentedQueries')]
    public function testSearchIgnoresCaseAndAccents(string $query): void
    {
        $this->createArticle('Préparer l\'été');
        $this->createArticle('Autre sujet');

        $page = $this->articles->findPage(new ArticleFilter(query: $query), 1, $this->now);

        $this->assertSame(['Préparer l\'été'], array_map(static fn (Article $article) => $article->getTitle(), $page->articles));
    }

    public function testSearchLooksInTheSummaryToo(): void
    {
        $this->createArticle('Titre neutre', summary: 'Un résumé sur Docker.');

        $this->assertSame(1, $this->articles->findPage(new ArticleFilter(query: 'docker'), 1, $this->now)->total);
    }

    public function testEveryWordMustMatch(): void
    {
        $this->createArticle('Un projet pour l\'été');

        $this->assertSame(1, $this->articles->findPage(new ArticleFilter(query: 'projet ete'), 1, $this->now)->total);
        $this->assertSame(0, $this->articles->findPage(new ArticleFilter(query: 'projet hiver'), 1, $this->now)->total);
    }

    public function testBlankSearchDoesNotFilter(): void
    {
        $this->createArticle('Un article');

        $this->assertSame(1, $this->articles->findPage(new ArticleFilter(query: '   '), 1, $this->now)->total);
    }

    #[DataProvider('symbolOnlyQueries')]
    public function testSearchWithoutAnyLetterFindsNothing(string $query): void
    {
        $this->createArticle('Un article 100 % réussi');
        $this->createArticle('Un_autre article');

        $this->assertSame(0, $this->articles->findPage(new ArticleFilter(query: $query), 1, $this->now)->total);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function symbolOnlyQueries(): iterable
    {
        yield 'points d\'exclamation' => ['!!!'];
        yield 'pourcentage' => ['%'];
        yield 'souligné' => ['_'];
    }

    public function testCountByArticle(): void
    {
        $withTwo = $this->createArticle('Deux commentaires');
        $withNone = $this->createArticle('Aucun commentaire');
        $this->persistAndFlush(new Comment($withTwo, 'Léa', 'Un.', new DatePoint('2026-02-01 10:00 UTC')));
        $this->persistAndFlush(new Comment($withTwo, 'Hugo', 'Deux.', new DatePoint('2026-02-02 10:00 UTC')));

        $counts = static::getContainer()->get(CommentRepository::class)->countByArticle([$withTwo, $withNone]);

        $this->assertSame([$withTwo->getId() => 2, $withNone->getId() => 0], $counts);
    }

    public function testCountByArticleWithoutArticles(): void
    {
        $this->assertSame([], static::getContainer()->get(CommentRepository::class)->countByArticle([]));
    }
}
