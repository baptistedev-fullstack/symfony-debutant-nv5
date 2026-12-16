<?php

namespace App\Controller;

use App\Blog\ArticleFilter;
use App\Blog\CommentData;
use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Tag;
use App\Form\CommentType;
use App\Repository\ArticleRepository;
use App\Repository\CategoryRepository;
use App\Repository\CommentRepository;
use App\Repository\TagRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapDateTime;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class ArticleController extends AbstractController
{
    /** Slug vide ou en minuscules ASCII, chiffres et tirets, 60 caractères au plus (taille de la colonne) : écarte tôt les valeurs impossibles. */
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
        // Pas d'argument entité pour les slugs, cherchés en PHP parmi les menus chargés. Mesuré sur PostgreSQL avec MapEntity :
        // ?categorie=%E9 donne une 500 (UTF-8 invalide) ; %00, « inconnue » et 0 donnent 200 sans filtre.
        #[MapQueryParameter('categorie', options: ['regexp' => self::SLUG_PATTERN])]
        string $categorySlug = '',
        #[MapQueryParameter('etiquette', options: ['regexp' => self::SLUG_PATTERN])]
        string $tagSlug = '',
        #[MapQueryParameter('depuis')]
        #[MapDateTime(format: '!Y-m-d')]
        ?\DateTimeImmutable $day = null,
        // Aucun caractère de contrôle, sauf la tabulation : un texte collé peut en contenir, et elle sépare les mots comme une espace.
        #[MapQueryParameter('q', options: ['regexp' => '/^[\t\P{Cc}]{0,100}$/Du'])]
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

    // Le routeur répond déjà 404 à un UTF-8 invalide ; l'exigence écarte seulement les slugs impossibles
    // (caractères hors a-z, 0-9 et tiret, plus de 170 caractères, taille de la colonne).
    #[Route('/article/{slug}', name: 'app_article_show', requirements: ['slug' => '[a-z0-9-]{1,170}'], methods: ['GET', 'POST'])]
    public function show(
        Request $request,
        EntityManagerInterface $manager,
        ClockInterface $clock,
        // Passe par le dépôt : un article programmé pour plus tard est introuvable, en lecture comme en commentaire.
        // L'expression ne reçoit que la requête et le dépôt : DatePoint suit la même horloge que ClockInterface.
        #[MapEntity(expr: static function (Request $request, ArticleRepository $articles): ?Article {
            return $articles->findPublishedBySlug($request->attributes->getString('slug'), new DatePoint());
        })]
        Article $article,
    ): Response {
        $form = $this->createForm(CommentType::class, new CommentData());
        $form->handleRequest($request);
        // Un POST sans formulaire n'est pas « soumis » pour Symfony : on le traite comme un envoi vide (422).
        if ($request->isMethod('POST') && !$form->isSubmitted()) {
            $form->submit(null);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var CommentData $data */
            $data = $form->getData();
            $manager->persist(new Comment($article, (string) $data->author, (string) $data->content, DatePoint::createFromInterface($clock->now())));
            $manager->flush();
            // Un type à part : article/show.html.twig l'affiche dans la section où mène la redirection,
            // alors que base.html.twig affiche « success » en haut de la page, hors de l'écran ici.
            $this->addFlash('comment_success', 'Votre commentaire est publié.');

            return $this->redirectToRoute('app_article_show', ['slug' => $article->getSlug(), '_fragment' => 'commentaires'], Response::HTTP_SEE_OTHER);
        }

        return $this->render('article/show.html.twig', [
            'article' => $article,
            'form' => $form,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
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
