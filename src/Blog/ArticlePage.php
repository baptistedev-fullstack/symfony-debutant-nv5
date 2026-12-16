<?php

namespace App\Blog;

use App\Entity\Article;

final readonly class ArticlePage
{
    public const int SIZE = 10;

    /**
     * @param list<Article> $articles
     */
    public function __construct(
        public array $articles,
        public int $number,
        public int $total,
    ) {
    }

    /** Au moins 1 : une liste vide reste une page 1 valide, avec son message. */
    public function pageCount(): int
    {
        return max(1, (int) ceil($this->total / self::SIZE));
    }
}
