<?php

namespace App\Tests\Entity;

use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Tag;
use App\Tests\BlogTrait;
use App\Tests\ResetDatabaseTrait;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\DatePoint;

class ArticleTest extends KernelTestCase
{
    use BlogTrait;
    use ResetDatabaseTrait;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->resetDatabase();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testTagsAreUniqueAndSortedByName(): void
    {
        $tests = $this->createTag('Tests');
        $docker = $this->createTag('Docker');
        $article = $this->createArticle('Un article');

        $article->addTag($tests);
        $article->addTag($docker);
        $article->addTag($docker);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $reloaded = $this->entityManager->find(Article::class, $article->getId());

        $this->assertSame(['Docker', 'Tests'], array_map(static fn (Tag $tag) => $tag->getName(), $reloaded->getTags()->toArray()));
    }

    public function testCommentsAreSortedFromOldestToNewestThenById(): void
    {
        $article = $this->createArticle('Un article');
        $this->persistAndFlush(new Comment($article, 'Zoé', 'Deuxième.', new DatePoint('2026-02-02 10:00 UTC')));
        $this->persistAndFlush(new Comment($article, 'Léo', 'Premier.', new DatePoint('2026-02-01 10:00 UTC')));
        $this->persistAndFlush(new Comment($article, 'Mia', 'Troisième ex æquo.', new DatePoint('2026-02-02 10:00 UTC')));
        $this->entityManager->clear();

        $reloaded = $this->entityManager->find(Article::class, $article->getId());

        $this->assertSame(['Premier.', 'Deuxième.', 'Troisième ex æquo.'], array_map(static fn (Comment $comment) => $comment->getContent(), $reloaded->getComments()->toArray()));
    }

    public function testSlugIsUniqueInTheDatabase(): void
    {
        $category = $this->createCategory('PHP');
        $this->persistAndFlush(new Article('Un', 'meme-slug', 'Résumé.', 'Contenu.', new DatePoint('2026-01-10 10:00 UTC'), $category));

        $this->expectException(UniqueConstraintViolationException::class);
        $this->persistAndFlush(new Article('Deux', 'meme-slug', 'Résumé.', 'Contenu.', new DatePoint('2026-01-11 10:00 UTC'), $category));
    }

    public function testDeletingAnArticleDeletesItsCommentsOnly(): void
    {
        $category = $this->createCategory('PHP');
        $tag = $this->createTag('Docker');
        $article = $this->createArticle('Un article', category: $category, tags: [$tag]);
        $this->persistAndFlush(new Comment($article, 'Léo', 'Bravo.', new DatePoint('2026-02-01 10:00 UTC')));
        $this->entityManager->clear();

        $this->entityManager->remove($this->entityManager->find(Article::class, $article->getId()));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertCount(0, $this->entityManager->getRepository(Article::class)->findAll());
        $this->assertCount(0, $this->entityManager->getRepository(Comment::class)->findAll());
        $this->assertCount(1, $this->entityManager->getRepository(Category::class)->findAll());
        $this->assertCount(1, $this->entityManager->getRepository(Tag::class)->findAll());
    }

    public function testPublicationDateIsStoredInUtc(): void
    {
        $article = $this->createArticle('Un article', '2026-01-01 00:30 Europe/Paris');
        $this->entityManager->clear();

        $reloaded = $this->entityManager->find(Article::class, $article->getId());

        $this->assertSame('2025-12-31 23:30', $reloaded->getPublishedAt()->format('Y-m-d H:i'));
    }

    public function testSearchTextIsBuiltFromTitleAndSummary(): void
    {
        $article = $this->createArticle('Un Été à Paris', summary: 'Œuvres légères');

        $this->assertSame('un ete a paris oeuvres legeres', $article->getSearchText());
    }

    public function testCommentDateIsConvertedToUtc(): void
    {
        $article = $this->createArticle('Un article');
        $comment = new Comment($article, 'Léo', 'Bravo.', new DatePoint('2026-01-01 00:30 Europe/Paris'));

        $this->assertSame('2025-12-31 23:30', $comment->getCreatedAt()->format('Y-m-d H:i'));
    }
}
