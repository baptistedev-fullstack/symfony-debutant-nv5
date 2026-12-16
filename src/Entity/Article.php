<?php

namespace App\Entity;

use App\Repository\ArticleRepository;
use App\Search\SearchText;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Clock\DatePoint;

#[ORM\Entity(repositoryClass: ArticleRepository::class)]
#[ORM\Index(columns: ['published_at'])]
class Article
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 170, unique: true)]
    private string $slug;

    #[ORM\Column(type: Types::TEXT)]
    private string $searchText;

    #[ORM\Column]
    private DatePoint $publishedAt;

    /**
     * Seul Article connaît ses relations : Category et Tag n'ont pas de collection inverse.
     *
     * @var Collection<int, Tag>
     */
    #[ORM\ManyToMany(targetEntity: Tag::class)]
    #[ORM\OrderBy(['name' => 'ASC'])]
    private Collection $tags;

    /**
     * cascade remove : SQLite n'applique pas les clés étrangères par défaut,
     * Doctrine supprime donc lui-même les commentaires avec l'article.
     *
     * @var Collection<int, Comment>
     */
    #[ORM\OneToMany(targetEntity: Comment::class, mappedBy: 'article', cascade: ['remove'])]
    #[ORM\OrderBy(['createdAt' => 'ASC', 'id' => 'ASC'])]
    private Collection $comments;

    public function __construct(
        #[ORM\Column(length: 150)]
        private string $title,
        string $slug,
        #[ORM\Column(length: 300)]
        private string $summary,
        #[ORM\Column(type: Types::TEXT)]
        private string $content,
        DatePoint $publishedAt,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        private Category $category,
    ) {
        $this->slug = $slug;
        // Doctrine enregistre l'heure sans fuseau : on convertit une fois pour toutes en UTC.
        $this->publishedAt = $publishedAt->setTimezone(new \DateTimeZone('UTC'));
        // Texte de recherche prêt à comparer : sans accent ni majuscule, SQLite comme PostgreSQL.
        $this->searchText = SearchText::normalize($title.' '.$summary);
        $this->tags = new ArrayCollection();
        $this->comments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getSummary(): string
    {
        return $this->summary;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getSearchText(): string
    {
        return $this->searchText;
    }

    public function getPublishedAt(): DatePoint
    {
        return $this->publishedAt;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    /**
     * @return Collection<int, Tag>
     */
    public function getTags(): Collection
    {
        return $this->tags;
    }

    public function addTag(Tag $tag): void
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }
    }

    /**
     * @return Collection<int, Comment>
     */
    public function getComments(): Collection
    {
        return $this->comments;
    }
}
