# 3. Le problème N+1

## Ce que c'est

Le **problème N+1** : une page lance une requête pour lire une liste de N éléments, puis une requête **par élément** pour lire ce qui s'y rattache. Avec 10 articles, 1 + 10 requêtes. Avec 100, 1 + 100.

Rien ne le signale. La page est juste, les tests passent, et le code paraît propre. Elle ralentit seulement à mesure que le site se remplit.

## Pourquoi ça existe

La cause est une commodité de Doctrine, le **chargement paresseux** (_lazy loading_). Quand vous chargez un article, Doctrine ne charge ni sa catégorie, ni ses étiquettes, ni ses commentaires. Il pose à la place des objets incomplets, qui iront chercher leur contenu au premier usage.

C'est un bon choix par défaut : charger un article ne doit pas entraîner la moitié de la base. Mais dans une boucle, chaque tour déclenche son propre « premier usage ».

## Où le voir dans ce projet

- [src/Repository/ArticleRepository.php](../../src/Repository/ArticleRepository.php) : `addSelect()`, dans `findPage()` et `findPublishedBySlug()`.
- [src/Repository/CommentRepository.php](../../src/Repository/CommentRepository.php) : `countByArticle()`, une requête groupée.
- [templates/article/index.html.twig](../../templates/article/index.html.twig) : la boucle qui affiche tout cela.
- [tests/Controller/QueryCountTest.php](../../tests/Controller/QueryCountTest.php) : le test qui compte les requêtes de la liste.
- [tests/Controller/ArticleShowTest.php](../../tests/Controller/ArticleShowTest.php) : le même contrôle pour la page d'un article.

## Comment lire ce code

### La version naïve, et ce qu'elle coûte

La page a d'abord été écrite sans précaution. Le dépôt chargeait les articles seuls, et le template demandait le reste :

```twig
{% for article in page.articles %}
    {{ article.category.name }}
    {{ article.comments|length }} commentaires
    {% for tag in article.tags %}{{ tag.name }}{% endfor %}
{% endfor %}
```

Aucune de ces lignes ne ressemble à une requête SQL. Voici pourtant ce qui a été compté, avec 2 articles puis 10, chacun avec ses étiquettes et 2 commentaires :

| Version | 2 articles | 10 articles |
|---|---|---|
| Naïve | 9 requêtes | **25 requêtes** |
| Étiquettes en N+1, commentaires groupés | 8 requêtes | 16 requêtes |
| Finale | 6 requêtes | 6 requêtes |

Pour la version naïve, le compte est de 5 requêtes fixes, plus **deux par article** : 5 + 2 × 2 = 9, et 5 + 2 × 10 = 25. Les deux requêtes répétées sont celles-ci, une fois par article :

```sql
SELECT ... FROM tag t0 INNER JOIN article_tag ON t0.id = article_tag.tag_id WHERE article_tag.article_id = ? ORDER BY t0.name ASC
SELECT ... FROM comment t0 WHERE t0.article_id = ? ORDER BY t0.created_at ASC, t0.id ASC
```

La seconde est pire qu'elle n'en a l'air : pour afficher un nombre, elle charge le texte entier de chaque commentaire.

### Et la catégorie ?

Vous attendiez peut-être trois requêtes par article. La catégorie n'en coûte aucune ici, pour une raison propre à cette page : le menu des filtres affiche **toutes** les catégories, et le contrôleur les charge en premier. Doctrine garde en mémoire chaque entité lue pendant la requête, dans sa [carte d'identité](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/04-entity-manager-et-repository.md#le-cycle-de-vie-dune-entité). Quand l'article demande sa catégorie, elle est déjà là.

Sur une page sans ce menu, il faudrait une requête par catégorie **différente**. Compter les requêtes réserve souvent ce genre de surprise : mesurez avant de corriger.

### Remède 1 : `addSelect()`

Dans `findPage()` :

```php
$query = $this->filtered($filter, $now)
    ->join('a.category', 'c')
    ->leftJoin('a.tags', 't')
    ->addSelect('c', 't')
```

`join()` et `leftJoin()` relient les tables dans la requête SQL. Ils ne suffisent **pas** : une jointure seule sert à filtrer ou à trier, et Doctrine ne lit pas les colonnes de la table jointe. C'est `addSelect('c', 't')` qui demande de lire aussi la catégorie et les étiquettes, et d'en remplir les objets `Article`. `$article->getTags()` est alors déjà rempli, et n'a plus rien à demander.

La preuve est dans le tableau : l'essai à 16 requêtes a gardé les deux jointures et retiré **seulement** la ligne `addSelect()`.

Pourquoi `leftJoin()` pour les étiquettes ? `join()` ne garde que les articles qui ont au moins une étiquette. `leftJoin()` garde aussi les autres. Une catégorie étant obligatoire, `join()` convient pour elle.

La catégorie reste jointe, alors que le menu la charge déjà. C'est volontaire : `findPage()` ne doit pas dépendre de ce qu'un contrôleur a chargé avant elle.

### Remède 2 : une requête groupée

Pour les commentaires, une jointure serait un mauvais remède. La liste affiche leur nombre, pas leur texte, et joindre une seconde collection multiplierait les lignes : 3 étiquettes et 5 commentaires donneraient 15 lignes pour un seul article.

[CommentRepository](../../src/Repository/CommentRepository.php) demande donc à la base de compter, pour tous les articles de la page à la fois :

```php
$rows = $this->createQueryBuilder('c')
    ->select('IDENTITY(c.article) AS articleId', 'COUNT(c.id) AS total')
    ->where('c.article IN (:articles)')
    ->setParameter('articles', $articles)
    ->groupBy('c.article')
```

- `IDENTITY(c.article)` lit la colonne `article_id` sans charger l'article.
- `GROUP BY` fait un paquet par article, et `COUNT` compte chaque paquet.
- Un article sans commentaire n'a **aucune ligne** dans le résultat. Le code prépare donc un tableau rempli de zéros, avant d'y recopier les nombres trouvés.
- Une liste vide rend `[]` sans lancer de requête.

Le contrôleur passe ce tableau au template, qui lit `comment_counts[article.id]`.

### Les six requêtes de la version finale

| Ordre | Requête | Rôle |
|---|---|---|
| 1 | `SELECT ... FROM category ORDER BY name` | Le menu des catégories |
| 2 | `SELECT ... FROM tag ORDER BY name` | Le menu des étiquettes |
| 3 | `SELECT COUNT(a0_.id) FROM article ...` | Le total, pour les numéros de page |
| 4 | `SELECT DISTINCT id_0 ... LIMIT 10` | Les `id` des articles de la page |
| 5 | `SELECT ... FROM article INNER JOIN category LEFT JOIN article_tag LEFT JOIN tag ... IN (...)` | Les articles, avec catégorie et étiquettes |
| 6 | `SELECT article_id, COUNT(id) FROM comment ... GROUP BY article_id` | Le nombre de commentaires |

Les requêtes 4 et 5 viennent du `Paginator`, expliqué dans [la fiche 4](04-pagination.md). Un filtre par catégorie ou par étiquette n'ajoute aucune requête : le slug est retrouvé dans les menus déjà chargés, voir [la fiche 5](05-filtres-dans-l-url.md).

La page d'un article en demande **2** : l'article avec sa catégorie et ses étiquettes, puis ses commentaires. Ici, `article.comments|length` dans [show.html.twig](../../templates/article/show.html.twig) est justifié. Il n'y a qu'un article, et la page affiche ensuite tous les commentaires : la collection n'est chargée qu'une fois.

### Le voir dans la barre de debug

Ouvrez <http://localhost:8080> : la barre du bas affiche le nombre de requêtes et leur durée, par exemple `6 in 6.12 ms`. Cliquez dessus pour ouvrir le **Profiler**, qui montre le texte de chaque requête.

L'onglet distingue `Database Queries`, le total, et `Different statements`, les requêtes différentes. Un N+1 se reconnaît à l'écart entre les deux : beaucoup de requêtes, peu de différentes. Ici, 6 et 6.

La barre vient de `symfony/web-profiler-bundle`, actif en `dev` seulement pour l'affichage. Elle est absente en `prod`.

### Le test qui garde la correction

Regarder la barre ne suffit pas : quelqu'un retirera `addSelect()` un jour, et la page restera juste. [QueryCountTest](../../tests/Controller/QueryCountTest.php) échouera :

```php
$withTwo = $this->countQueries();
$this->addArticles(8);
$withTen = $this->countQueries();

$this->assertSame($withTwo, $withTen, 'Le nombre de requêtes ne doit pas croître avec le nombre d\'articles.');
$this->assertLessThanOrEqual(6, $withTen);
```

La première assertion est la plus importante. Elle ne dit pas « 6 », elle dit « autant avec 10 articles qu'avec 2 » : c'est la définition même de l'absence de N+1. Sans `addSelect()`, elle répond `Failed asserting that 16 is identical to 8.`

La seconde fixe un plafond. Une nouvelle requête sur la page la fera échouer : ce sera l'occasion de se demander si elle est utile, puis de changer le nombre.

`countQueries()` appelle `enableProfiler()` avant la requête, puis lit le collecteur `db` :

```php
$this->client->enableProfiler();
$this->client->request('GET', '/');

return $this->client->getProfile()->getCollector('db')->getQueryCount();
```

### Deux pièges de mesure

**Un zéro qui ne prouve rien.** Les autres tests de pages créent leur client avec `['debug' => false]`, pour voir [les vraies pages d'erreur](07-pages-derreur.md). Avec ce réglage, le compteur rend toujours `0`, même pour une page qui lance 6 requêtes. Doctrine n'enregistre ses requêtes que si le mode debug est actif : son option `profiling` suit `kernel.debug`. Un test « cette page ne touche pas la base » passerait donc toujours. Les tests qui comptent utilisent un client en debug. Avant de croire un `0`, vérifiez que le compteur sait afficher autre chose.

**La première requête compte trop.** Elle inclut les `CREATE TABLE` de la préparation du test, parce que le client et le test partagent alors le même noyau. Le test lance donc une première requête « à blanc », et mesure à partir de la deuxième.

### Faut-il tout charger d'avance ?

Non. `addSelect()` sur chaque relation chargerait des données inutiles et multiplierait les lignes. La règle utile : chargez dans la requête ce que **cette page** affiche, et rien d'autre. Doctrine permet de rendre une relation toujours chargée, avec `fetch: 'EAGER'` dans l'entité. Le choix vaudrait alors pour toutes les pages, y compris celles qui n'en ont pas besoin ; ce projet préfère décider dans chaque méthode du dépôt.

## Commandes officielles utilisées

```bash
composer require --dev symfony/profiler-pack
```

Installe la barre de debug et le Profiler. Le pack est remplacé dans `composer.json` par `symfony/web-profiler-bundle` et `symfony/stopwatch`.

```bash
php bin/phpunit tests/Controller/QueryCountTest.php
```

Lance les tests de comptage seuls.

## À retenir

- Une boucle Twig peut lancer des requêtes sans qu'aucune ligne ne le montre.
- `join()` relie les tables, `addSelect()` charge les objets. Il faut les deux.
- Pour afficher un nombre, faites compter la base avec `GROUP BY`.
- Le bon test compare deux tailles de liste, au lieu de vérifier un nombre seul.
- Avec `debug: false`, le compteur de requêtes rend toujours 0.
