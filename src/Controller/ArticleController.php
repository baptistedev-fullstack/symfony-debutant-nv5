<?php

namespace App\Controller;

use App\Blog\ArticleFilter;
use App\Entity\Category;
use App\Entity\Tag;
use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use App\Repository\CommentRepository;
use App\Repository\TagRepository;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapDateTime;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class ArticleController extends AbstractController
{
    /** Slug vide ou en minuscules ASCII, chiffres et tirets, 60 caractères au plus (taille de la colonne). */
    private const string SLUG_PATTERN = '/^[a-z0-9-]{0,60}$/D';

    #[Route('/', name: 'app_article_index', methods: ['GET'])]
    public function index(
        Request $request,
        ArticleRepository $articles,
        CommentRepository $comments,
        CategoryRepository $categories,
        TagRepository $tags,
        ClockInterface $clock,
        #[MapQueryParameter(options: ['min_range' => 1])]
        int $page = 1,
        // Pas d'argument entité pour les slugs : MapEntity envoie la valeur à la base avant toute validation
        // (PostgreSQL refuse un UTF-8 invalide) et rend null pour un slug inconnu, comme une absence de filtre.
        #[MapQueryParameter('categorie', options: ['regexp' => self::SLUG_PATTERN])]
        string $categorySlug = '',
        #[MapQueryParameter('etiquette', options: ['regexp' => self::SLUG_PATTERN])]
        string $tagSlug = '',
        #[MapQueryParameter('depuis')]
        #[MapDateTime(format: '!Y-m-d')]
        ?\DateTimeImmutable $day = null,
        #[MapQueryParameter('q', options: ['regexp' => '/^\P{Cc}{0,100}$/Du'])]
        string $query = '',
    ): Response {
        // Les menus portent déjà toutes les catégories et étiquettes : on y retrouve le slug sans requête de plus.
        $categoryOptions = $categories->findBy([], ['name' => 'ASC']);
        $tagOptions = $tags->findBy([], ['name' => 'ASC']);
        $category = '' === $categorySlug ? null : $this->findBySlug($categoryOptions, $categorySlug);
        $tag = '' === $tagSlug ? null : $this->findBySlug($tagOptions, $tagSlug);

        // Le résolveur de date rend null pour « 0 » comme pour une valeur vide : on refuse donc
        // toute valeur fournie qui n'a pas donné de date, et les années avant 2000, que la base n'accepte pas toutes.
        $rawDay = $request->query->get('depuis', '');
        if ('' !== $rawDay && (null === $day || (int) $day->format('Y') < 2000)) {
            throw $this->createNotFoundException('Date invalide.');
        }

        // Le jour demandé commence à minuit à Paris, pas à minuit UTC.
        $since = $day ? new \DateTimeImmutable($day->format('Y-m-d'), new \DateTimeZone('Europe/Paris')) : null;

        $result = $articles->findPage(new ArticleFilter($category, $tag, $since, $query), $page, $clock->now());
        if (null === $result) {
            throw $this->createNotFoundException('Page inexistante.');
        }

        return $this->render('article/index.html.twig', [
            'page' => $result,
            'comment_counts' => $comments->countByArticle($result->articles),
            'categories' => $categoryOptions,
            'tags' => $tagOptions,
            // Valeurs brutes de l'URL, pour les rendre dans le formulaire et les liens de pagination.
            'filters' => array_filter([
                'categorie' => $category?->getSlug(),
                'etiquette' => $tag?->getSlug(),
                'depuis' => $day?->format('Y-m-d'),
                'q' => $query,
            ], static fn (?string $value) => null !== $value && '' !== $value),
        ]);
    }

    /**
     * @template T of Category|Tag
     *
     * @param list<T> $options
     *
     * @return T
     */
    private function findBySlug(array $options, string $slug): Category|Tag
    {
        foreach ($options as $option) {
            if ($option->getSlug() === $slug) {
                return $option;
            }
        }

        throw $this->createNotFoundException(\sprintf('Slug « %s » inconnu.', $slug));
    }
}
