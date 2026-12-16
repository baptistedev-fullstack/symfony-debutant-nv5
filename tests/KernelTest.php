<?php

namespace App\Tests;

use App\Entity\Article;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class KernelTest extends KernelTestCase
{
    use BlogTrait;
    use ResetDatabaseTrait;

    private string $previousTimezone;

    protected function setUp(): void
    {
        $this->previousTimezone = date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        date_default_timezone_set($this->previousTimezone);
    }

    public function testDatesAreReadInUtcWhateverThePhpTimezone(): void
    {
        // Un php.ini réglé ailleurs. Le fuseau est imposé ici : le test prouve la même chose sur toutes les machines.
        date_default_timezone_set('America/New_York');
        self::bootKernel();
        $this->resetDatabase();
        $id = $this->createArticle('Un article', '2026-07-01 10:00 UTC')->getId();

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        // Sans clear(), Doctrine rendrait l'objet déjà en mémoire, sans relire la base.
        $entityManager->clear();
        $article = $entityManager->find(Article::class, $id);

        $this->assertSame('2026-07-01T10:00:00+00:00', $article->getPublishedAt()->format(\DATE_ATOM));
    }
}
