<?php

namespace App\Repository;

use App\Entity\Comment;
use App\Entity\Article;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Comment>
 */
class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    /**
     * Nombre de commentaires de chaque article, en une seule requête.
     *
     * @param list<Article> $articles
     *
     * @return array<int, int> id d'article => nombre (0 si aucun)
     */
    public function countByArticle(array $articles): array
    {
        if ([] === $articles) {
            return [];
        }

        $rows = $this->createQueryBuilder('c')
            ->select('IDENTITY(c.article) AS articleId', 'COUNT(c.id) AS total')
            ->where('c.article IN (:articles)')
            ->setParameter('articles', $articles)
            ->groupBy('c.article')
            ->getQuery()
            ->getArrayResult();

        $counts = array_fill_keys(array_map(static fn (Article $article) => $article->getId(), $articles), 0);
        foreach ($rows as $row) {
            $counts[(int) $row['articleId']] = (int) $row['total'];
        }

        return $counts;
    }
}
