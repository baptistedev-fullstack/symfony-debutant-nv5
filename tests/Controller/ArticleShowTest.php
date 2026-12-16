<?php

namespace App\Tests\Controller;

use App\Entity\Article;
use App\Entity\Comment;
use App\Tests\BlogTrait;
use App\Tests\ResetDatabaseTrait;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;

final class ArticleShowTest extends WebTestCase
{
    use BlogTrait;
    use ClockSensitiveTrait;
    use ResetDatabaseTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        static::mockTime('2026-12-16');
        // debug: false pour obtenir les vraies pages d'erreur, comme en production.
        $this->client = static::createClient(['debug' => false]);
        $this->resetDatabase();
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, bool}>
     */
    public static function invalidComments(): iterable
    {
        $unsafe = 'Ce champ contient des caractères non autorisés.';
        yield 'nom vide' => [['author' => ''], 'Indiquez votre nom.', false];
        yield 'nom d\'espaces' => [['author' => '   '], 'Indiquez votre nom.', false];
        yield 'nom trop court' => [['author' => 'A'], 'Le nom doit contenir entre 2 et 50 caractères.', false];
        yield 'nom trop long' => [['author' => str_repeat('a', 51)], 'Le nom doit contenir entre 2 et 50 caractères.', false];
        yield 'commentaire vide' => [['content' => ''], 'Écrivez un commentaire.', false];
        yield 'commentaire d\'espaces' => [['content' => " \n "], 'Écrivez un commentaire.', false];
        yield 'commentaire trop long' => [['content' => str_repeat('a', 1001)], 'Le commentaire ne doit pas dépasser 1000 caractères.', false];
        yield 'nom avec octet nul' => [['author' => "Lé\0a"], $unsafe, true];
        yield 'nom avec saut de ligne' => [['author' => "Léa\nMartin"], $unsafe, true];
        yield 'nom en UTF-8 invalide' => [['author' => "L\xE9a"], $unsafe, true];
        yield 'commentaire avec octet nul' => [['content' => "a\0b"], $unsafe, true];
        yield 'commentaire en UTF-8 invalide' => [['content' => "a\xE9b"], $unsafe, true];
        yield 'commentaire avec caractère de contrôle' => [['content' => "a\x07b"], $unsafe, true];
        yield 'nom en tableau' => [['author' => ['x']], $unsafe, true];
        yield 'commentaire en tableau' => [['content' => ['x']], $unsafe, true];
        yield 'champ en trop' => [['unknown' => 'x'], 'Le formulaire est invalide.', true];
    }

    public function testArticleShowsItsContentAndLinksToItsFilters(): void
    {
        $php = $this->createCategory('PHP');
        $docker = $this->createTag('Docker');
        $this->createArticle('Mon article', '2026-02-01 23:30 UTC', $php, [$docker]);

        $crawler = $this->get('/article/mon-article');

        $this->assertResponseIsSuccessful();
        $this->assertSame('Mon article', trim($crawler->filter('h1')->text()));
        $this->assertSelectorTextContains('article', 'Contenu de l\'article.');
        // 23 h 30 UTC : déjà le 2 février à Paris.
        $this->assertSelectorTextContains('article time', '02/02/2026');
        $this->assertSame('/?categorie=php', $crawler->filter('a[href^="/?categorie="]')->attr('href'));
        $this->assertSame('/?etiquette=docker', $crawler->filter('a[href^="/?etiquette="]')->attr('href'));
        $this->assertSelectorTextContains('#commentaires', 'Aucun commentaire pour l\'instant.');
        $this->assertSelectorExists('form button[type="submit"]');
        $this->assertSame('Publier', trim($crawler->filter('form button[type="submit"]')->text()));
    }

    public function testListLinksToTheArticlePage(): void
    {
        $this->createArticle('Mon article');

        $crawler = $this->get('/');

        $this->assertSame('/article/mon-article', $crawler->filter('article h2 a')->attr('href'));
    }

    public function testArticlePageLoadsTheSingleSubmitScript(): void
    {
        $this->createArticle('Mon article');

        $script = $this->get('/article/mon-article')->filter('script[src="/js/single-submit.js"]');

        $this->assertCount(1, $script);
        $this->assertNotNull($script->attr('defer'));
        $this->assertFileExists(static::getContainer()->getParameter('kernel.project_dir').'/public/js/single-submit.js');
    }

    public function testFormSendsBackToItsOwnHeading(): void
    {
        $this->createArticle('Mon article');

        $crawler = $this->get('/article/mon-article');

        // Après une erreur, le navigateur garde #commenter : il s'arrête sur le formulaire, pas en haut de la page.
        $this->assertSame('#commenter', $crawler->filter('form[name="comment"]')->attr('action'));
        $this->assertSame('Laisser un commentaire', trim($crawler->filter('#commenter')->text()));
        $this->assertSelectorNotExists('.flash');
    }

    public function testCommentsAreShownFromOldestToNewest(): void
    {
        $article = $this->createArticle('Mon article');
        $this->persistAndFlush(new Comment($article, 'Troisième', 'c', new DatePoint('2026-03-03 10:00 UTC')));
        $this->persistAndFlush(new Comment($article, 'Premier', 'a', new DatePoint('2026-03-01 10:00 UTC')));
        $this->persistAndFlush(new Comment($article, 'Deuxième', 'b', new DatePoint('2026-03-02 10:00 UTC')));

        $crawler = $this->get('/article/mon-article');

        $authors = $crawler->filter('#commentaires .comment-author')->each(static fn (Crawler $author) => trim($author->text()));
        $this->assertSame(['Premier', 'Deuxième', 'Troisième'], $authors);
        $this->assertSelectorTextContains('#commentaires h2', '3 commentaires');
    }

    public function testValidCommentIsSaved(): void
    {
        $this->createArticle('Mon article');
        $this->get('/article/mon-article');

        $this->client->submitForm('Publier', ['comment[author]' => '  Léa Martin ', 'comment[content]' => 'Très clair, merci.']);

        $this->assertResponseStatusCodeSame(303);
        $this->assertResponseHeaderSame('Location', '/article/mon-article#commentaires');
        $this->client->followRedirect();
        // Dans la section où mène la redirection, et nulle part ailleurs.
        $this->assertSelectorTextSame('#commentaires .flash-success', 'Votre commentaire est publié.');
        $this->assertSame(1, substr_count((string) $this->client->getResponse()->getContent(), 'Votre commentaire est publié.'));
        $this->assertSelectorTextContains('#commentaires', 'Léa Martin');
        $this->assertSelectorTextContains('#commentaires', 'Très clair, merci.');
        $this->assertSelectorTextContains('#commentaires time', '16/12/2026');
        $this->assertSelectorTextNotContains('#commentaires', 'Aucun commentaire');

        $comments = static::getContainer()->get(EntityManagerInterface::class)->getRepository(Comment::class)->findAll();
        $this->assertCount(1, $comments);
        // Espaces des bords retirés, date prise sur l'horloge.
        $this->assertSame('Léa Martin', $comments[0]->getAuthor());
        $this->assertSame('2026-12-16', $comments[0]->getCreatedAt()->format('Y-m-d'));

        // Le message ne revient pas au chargement suivant.
        $this->get('/article/mon-article');
        $this->assertSelectorNotExists('.flash');
    }

    /**
     * @param array<string, mixed> $values
     */
    #[DataProvider('invalidComments')]
    public function testInvalidCommentIsNotSaved(array $values, string $message, bool $raw): void
    {
        $article = $this->createArticle('Mon article');
        $this->persistAndFlush(new Comment($article, 'Hugo', 'Déjà là.', new DatePoint('2026-03-01 10:00 UTC')));

        $raw ? $this->submitRaw($values) : $this->submit($values);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', $message);
        // Les commentaires existants restent listés.
        $this->assertSelectorTextContains('#commentaires', 'Déjà là.');
        $this->assertCount(1, $this->client->getCrawler()->filter('#commentaires .comment'));
        $this->assertSame(1, static::getContainer()->get(EntityManagerInterface::class)->getRepository(Comment::class)->count([]));
    }

    public function testValidValuesStayInTheFormAfterAnError(): void
    {
        $this->createArticle('Mon article');

        $this->submit(['author' => 'Léa Martin', 'content' => '']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorExists('input[name="comment[author]"][value="Léa Martin"]');

        $this->submit(['author' => '', 'content' => "Ligne 1\nÀ bientôt"]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('textarea[name="comment[content]"]', 'À bientôt');
    }

    public function testBadCsrfTokenIsRefused(): void
    {
        $this->createArticle('Mon article');

        $this->submitRaw(['_token' => 'faux']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Le formulaire a expiré, réessayez.');
        $this->assertSelectorCount(1, '[role="alert"]');
        $this->assertSame(1, substr_count((string) $this->client->getResponse()->getContent(), 'Le formulaire a expiré, réessayez.'));
        $this->assertSame(0, static::getContainer()->get(EntityManagerInterface::class)->getRepository(Comment::class)->count([]));
    }

    public function testEmptyPostAndFormSentAsStringAreRefused(): void
    {
        $this->createArticle('Mon article');

        foreach ([[], ['comment' => 'texte']] as $sent) {
            $this->client->request('POST', '/article/mon-article', $sent);

            $this->assertResponseStatusCodeSame(422);
            $this->assertSelectorTextContains('body', 'Le formulaire');
        }
    }

    public function testOversizedPostIsRefusedInFrench(): void
    {
        $this->createArticle('Mon article');
        $sent = $this->get('/article/mon-article')->selectButton('Publier')->form()->getPhpValues();

        $this->client->request('POST', '/article/mon-article', $sent, [], ['CONTENT_LENGTH' => 999999999]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('body', 'Le formulaire envoyé est trop volumineux.');
        $this->assertSame(0, static::getContainer()->get(EntityManagerInterface::class)->getRepository(Comment::class)->count([]));
    }

    public function testCommentIsEscapedAndKeepsItsLineBreaks(): void
    {
        $article = new Article('Titre', 'titre', 'Résumé.', "<b>gras</b>\nsuite", new DatePoint('2026-01-10 10:00 UTC'), $this->createCategory('PHP'));
        $this->persistAndFlush($article);
        $this->get('/article/titre');

        $this->client->submitForm('Publier', ['comment[author]' => '<i>Léa</i>', 'comment[content]' => "<script>alert(1)</script>\nligne 2"]);
        $this->client->followRedirect();

        $html = (string) $this->client->getResponse()->getContent();
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('<i>Léa', $html);
        $this->assertMatchesRegularExpression('#&lt;script&gt;alert\(1\)&lt;/script&gt;<br />\s*ligne 2#', $html);
        $this->assertMatchesRegularExpression('#&lt;b&gt;gras&lt;/b&gt;<br />\s*suite#', $html);
    }

    public function testScheduledArticleCannotBeReadNorCommented(): void
    {
        $this->createArticle('Bientôt', '2026-12-17 08:00 UTC');
        $this->assertNotNull(static::getContainer()->get(EntityManagerInterface::class)->getRepository(Article::class)->findOneBy(['slug' => 'bientot']));

        $this->get('/article/bientot');
        $this->assertResponseStatusCodeSame(404);

        $this->client->request('POST', '/article/bientot', ['comment' => ['author' => 'Léa', 'content' => 'Test']]);
        $this->assertResponseStatusCodeSame(404);
        $this->assertSame(0, static::getContainer()->get(EntityManagerInterface::class)->getRepository(Comment::class)->count([]));
    }

    public function testUnknownArticleIsNotFound(): void
    {
        $this->get('/article/n-existe-pas');

        $this->assertResponseStatusCodeSame(404);
        $this->assertSelectorTextContains('body', 'Cette page n\'existe pas.');
    }

    public function testMalformedSlugIsNotFoundWithoutTouchingTheDatabase(): void
    {
        $this->useProfiler();
        $this->createArticle('Un article');
        // Requête à blanc : le noyau redémarre ensuite, et le profil ne contient plus les requêtes de la préparation.
        $this->client->request('GET', '/');

        foreach (['/article/%E9', '/article/Abc', '/article/a%00b'] as $url) {
            $this->client->enableProfiler();
            $this->client->request('GET', $url);

            $this->assertResponseStatusCodeSame(404, $url);
            $collector = $this->client->getProfile()->getCollector('db');
            $this->assertSame(0, $collector->getQueryCount(), $url);
        }
    }

    public function testQueryCountDoesNotDependOnTheNumberOfComments(): void
    {
        $this->useProfiler();
        $article = $this->createArticle('Mon article', tags: [$this->createTag('Docker'), $this->createTag('Tests')]);
        $this->addComments($article->getId(), 1);
        // Première requête à blanc : elle compte aussi la création du schéma.
        $this->get('/article/mon-article');

        $withOne = $this->countQueries();
        $this->addComments($article->getId(), 9);
        $withTen = $this->countQueries();

        $this->assertSame($withOne, $withTen, 'Le nombre de requêtes ne doit pas croître avec le nombre de commentaires.');
        // L'article avec sa catégorie et ses étiquettes, puis les commentaires.
        $this->assertSame(2, $withTen);
        $this->assertSame(10, $this->client->getCrawler()->filter('#commentaires .comment')->count());
    }

    /**
     * Avec debug: false, le profileur existe, mais Doctrine n'enregistre pas ses requêtes : le compteur
     * rendrait toujours 0. Ces tests comptent donc avec un client en debug.
     */
    private function useProfiler(): void
    {
        static::ensureKernelShutdown();
        $this->client = static::createClient();
        $this->resetDatabase();
    }

    private function get(string $url): Crawler
    {
        // Vide l'entity manager partagé avec le noyau : la page doit lire la base, pas ses collections déjà chargées.
        static::getContainer()->get(EntityManagerInterface::class)->clear();

        return $this->client->request('GET', $url);
    }

    private function countQueries(): int
    {
        static::getContainer()->get(EntityManagerInterface::class)->clear();
        $this->client->enableProfiler();
        $this->client->request('GET', '/article/mon-article');
        $this->assertResponseIsSuccessful();

        return $this->client->getProfile()->getCollector('db')->getQueryCount();
    }

    private function addComments(int $articleId, int $count): void
    {
        $article = static::getContainer()->get(EntityManagerInterface::class)->find(Article::class, $articleId);
        for ($i = 1; $i <= $count; ++$i) {
            $this->persistAndFlush(new Comment($article, 'Léa', 'Commentaire '.uniqid(), new DatePoint('2026-02-01 10:00 UTC')));
        }
    }

    /**
     * @param array<string, string> $values
     */
    private function submit(array $values): void
    {
        $this->get('/article/mon-article');
        $fields = ['comment[author]' => 'Léa Martin', 'comment[content]' => 'Très clair.'];
        foreach ($values as $name => $value) {
            $fields['comment['.$name.']'] = $value;
        }
        $this->client->submitForm('Publier', $fields);
    }

    /**
     * Valeurs lues dans le formulaire puis modifiées : ce qu'un navigateur
     * simulé refuserait d'envoyer (tableau, champ en trop, caractère interdit).
     *
     * @param array<string, mixed> $values
     */
    private function submitRaw(array $values): void
    {
        $sent = $this->get('/article/mon-article')->selectButton('Publier')->form()->getPhpValues();
        $sent['comment'] = array_merge($sent['comment'], ['author' => 'Léa Martin', 'content' => 'Très clair.'], $values);

        $this->client->request('POST', '/article/mon-article', $sent);
    }
}
