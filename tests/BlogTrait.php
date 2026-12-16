<?php

namespace App\Tests;

use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Tag;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Crée des données de test enregistrées en base ; à utiliser dans un KernelTestCase démarré.
 */
trait BlogTrait
{
    /**
     * @param list<Tag> $tags
     */
    private function createArticle(string $title, string $publishedAt = '2026-01-10 10:00 UTC', ?Category $category = null, array $tags = [], string $summary = 'Résumé.'): Article
    {
        $article = new Article(
            $title,
            $this->uniqueSlug(Article::class, $title),
            $summary,
            'Contenu de l\'article.',
            new DatePoint($publishedAt),
            $category ?? $this->createCategory('Catégorie de '.$title),
        );
        foreach ($tags as $tag) {
            $article->addTag($tag);
        }
        $this->persistAndFlush($article);

        return $article;
    }

    private function createCategory(string $name): Category
    {
        $category = new Category($name, $this->uniqueSlug(Category::class, $name));
        $this->persistAndFlush($category);

        return $category;
    }

    private function createTag(string $name): Tag
    {
        $tag = new Tag($name, $this->uniqueSlug(Tag::class, $name));
        $this->persistAndFlush($tag);

        return $tag;
    }

    private function persistAndFlush(object $entity): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($entity);
        $entityManager->flush();
    }

    /**
     * Même générateur que les fixtures ; un suffixe numérique évite les doublons
     * quand un test passe deux fois le même titre.
     *
     * @param class-string $class
     */
    private function uniqueSlug(string $class, string $text): string
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $base = (string) (new AsciiSlugger('fr'))->slug($text)->lower();
        $slug = $base;
        for ($i = 2; null !== $entityManager->getRepository($class)->findOneBy(['slug' => $slug]); ++$i) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
