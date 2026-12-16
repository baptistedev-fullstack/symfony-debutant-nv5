<?php

namespace App\Repository;

use App\Blog\ArticleFilter;
use App\Blog\ArticlePage;
use App\Entity\Article;
use App\Search\SearchText;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    /**
     * Rend null si la page dépasse la dernière.
     */
    public function findPage(ArticleFilter $filter, int $page, \DateTimeImmutable $now): ?ArticlePage
    {
        $total = (int) $this->filtered($filter, $now)
            ->select('COUNT(a.id)')
            ->getQuery()
            ->getSingleScalarResult();

        // Le total est lu avant de calculer le décalage : un numéro énorme ne doit pas déborder.
        $pageCount = (new ArticlePage([], $page, $total))->pageCount();
        if ($page < 1 || $page > $pageCount) {
            return null;
        }

        // addSelect() charge étiquettes et catégorie avec les articles : sans lui, chaque article
        // déclencherait des requêtes de plus (N+1, surtout les étiquettes). La catégorie reste jointe
        // pour que la méthode ne dépende pas du menu des filtres, qui charge déjà toutes les catégories. Le Paginator garde la limite sur les articles,
        // pas sur les lignes de la jointure.
        $query = $this->filtered($filter, $now)
            ->join('a.category', 'c')
            ->leftJoin('a.tags', 't')
            ->addSelect('c', 't')
            ->orderBy('a.publishedAt', 'DESC')
            ->addOrderBy('a.id', 'DESC')
            ->setFirstResult(($page - 1) * ArticlePage::SIZE)
            ->setMaxResults(ArticlePage::SIZE)
            ->getQuery();

        return new ArticlePage(array_values(iterator_to_array(new Paginator($query, true), false)), $page, $total);
    }

    /**
     * Un article programmé pour plus tard reste introuvable. Catégorie et étiquettes sont chargées
     * avec lui : la page ne fait pas de requête de plus pour les afficher.
     */
    public function findPublishedBySlug(string $slug, \DateTimeImmutable $now): ?Article
    {
        return $this->createQueryBuilder('a')
            ->join('a.category', 'c')
            ->leftJoin('a.tags', 't')
            ->addSelect('c', 't')
            ->where('a.slug = :slug')
            ->andWhere('a.publishedAt <= :now')
            ->setParameter('slug', $slug)
            ->setParameter('now', self::toUtc($now), Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->getOneOrNullResult();
    }

    private function filtered(ArticleFilter $filter, \DateTimeImmutable $now): QueryBuilder
    {
        $builder = $this->createQueryBuilder('a')
            ->where('a.publishedAt <= :now')
            ->setParameter('now', self::toUtc($now), Types::DATETIME_IMMUTABLE);

        if (null !== $filter->category) {
            $builder->andWhere('a.category = :category')->setParameter('category', $filter->category);
        }
        // MEMBER OF ne touche pas aux jointures affichées : l'article garde toutes ses étiquettes.
        if (null !== $filter->tag) {
            $builder->andWhere(':tag MEMBER OF a.tags')->setParameter('tag', $filter->tag->getId());
        }
        if (null !== $filter->since) {
            $builder->andWhere('a.publishedAt >= :since')->setParameter('since', self::toUtc($filter->since), Types::DATETIME_IMMUTABLE);
        }
        if ('' !== mb_trim($filter->query)) {
            $words = array_filter(explode(' ', SearchText::normalize($filter->query)), static fn (string $word) => '' !== $word);
            if ([] === $words) {
                // Ex. « !!! » : rien à chercher, on ne trouve donc rien plutôt que tout.
                $builder->andWhere('1 = 0');
            }
            foreach (array_values($words) as $index => $word) {
                // Un mot normalisé ne contient que des lettres et des chiffres : aucun joker LIKE à échapper.
                $builder->andWhere('a.searchText LIKE :word'.$index)->setParameter('word'.$index, '%'.$word.'%');
            }
        }

        return $builder;
    }

    /** Doctrine enregistre et compare l'heure sans convertir le fuseau. */
    private static function toUtc(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->setTimezone(new \DateTimeZone('UTC'));
    }
}
