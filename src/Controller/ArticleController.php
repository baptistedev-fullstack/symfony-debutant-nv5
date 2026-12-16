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
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapDateTime;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class ArticleController extends AbstractController
{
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
        #[MapQueryParameter('categorie')]
        #[MapEntity(mapping: ['category' => 'slug'])]
        ?Category $category = null,
        #[MapQueryParameter('etiquette')]
        #[MapEntity(mapping: ['tag' => 'slug'])]
        ?Tag $tag = null,
        #[MapQueryParameter('depuis')]
        #[MapDateTime(format: '!Y-m-d')]
        ?\DateTimeImmutable $day = null,
        #[MapQueryParameter('q', options: ['regexp' => '/^\P{Cc}{0,100}$/Du'])]
        string $query = '',
    ): Response {
        // Un slug fourni mais inconnu donne null, comme une absence de filtre : sans ce contrôle,
        // la liste complète serait présentée comme un résultat filtré.
        foreach (['categorie' => $category, 'etiquette' => $tag] as $name => $found) {
            if (null === $found && '' !== (string) $request->query->get($name, '')) {
                throw $this->createNotFoundException(\sprintf('Paramètre « %s » inconnu.', $name));
            }
        }

        // Le jour demandé commence à minuit à Paris, pas à minuit UTC.
        $since = $day ? new \DateTimeImmutable($day->format('Y-m-d'), new \DateTimeZone('Europe/Paris')) : null;

        $result = $articles->findPage(new ArticleFilter($category, $tag, $since, $query), $page, \DateTimeImmutable::createFromInterface($clock->now()));
        if (null === $result) {
            throw $this->createNotFoundException('Page inexistante.');
        }

        return $this->render('article/index.html.twig', [
            'page' => $result,
            'comment_counts' => $comments->countByArticle($result->articles),
            'categories' => $categories->findBy([], ['name' => 'ASC']),
            'tags' => $tags->findBy([], ['name' => 'ASC']),
            // Valeurs brutes de l'URL, pour les rendre dans le formulaire et les liens de pagination.
            'filters' => array_filter([
                'categorie' => $category?->getSlug(),
                'etiquette' => $tag?->getSlug(),
                'depuis' => $day?->format('Y-m-d'),
                'q' => $query,
            ], static fn (?string $value) => null !== $value && '' !== $value),
        ]);
    }
}
