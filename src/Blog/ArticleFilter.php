<?php

namespace App\Blog;

use App\Entity\Category;
use App\Entity\Tag;

/**
 * Critères de la liste. Chaque critère vide ne filtre rien.
 */
final readonly class ArticleFilter
{
    public function __construct(
        public ?Category $category = null,
        public ?Tag $tag = null,
        /** Instant exact à partir duquel on garde les articles (minuit à Paris, pas minuit UTC). */
        public ?\DateTimeImmutable $since = null,
        public string $query = '',
    ) {
    }
}
