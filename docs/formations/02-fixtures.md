# 2. Les fixtures

## Ce que c'est

Les **fixtures** sont des données d'exemple écrites en PHP, qu'une commande charge dans la base. Ici : 3 catégories, 6 étiquettes, 25 articles et 52 commentaires.

> **Attention : `doctrine:fixtures:load` vide la base avant de la remplir.** Toutes les lignes de toutes les entités sont supprimées, y compris les commentaires que vous avez écrits depuis le site. Ne lancez cette commande que sur une base dont vous pouvez tout perdre.

## Pourquoi ça existe

Une liste paginée ne se regarde pas avec deux articles. Sans fixtures, chaque personne qui récupère le projet devrait saisir ses propres données, et ce site n'a même pas de page pour écrire un article.

Les fixtures donnent à tout le monde **les mêmes données de départ**. Le README peut donc annoncer 24 articles sur 3 pages, et la CI peut le vérifier.

Ne les confondez pas avec les **migrations**. Une migration change la structure de la base et se joue partout, production comprise. Une fixture remplit la base et ne concerne que le développement.

## Où le voir dans ce projet

- [src/DataFixtures/AppFixtures.php](../../src/DataFixtures/AppFixtures.php) : les données.
- [config/bundles.php](../../config/bundles.php) : le bundle, limité à `dev` et `test`.
- [composer.json](../../composer.json) : le paquet, dans `require-dev`.
- [tests/DataFixtures/AppFixturesTest.php](../../tests/DataFixtures/AppFixturesTest.php) : les règles que ces données respectent.
- [tests/BlogTrait.php](../../tests/BlogTrait.php) : les données des autres tests, qui n'utilisent **pas** les fixtures.

## Comment lire ce code

### La classe, dans l'ordre

`AppFixtures` étend `Fixture`. La commande appelle sa méthode `load()`, qui reçoit l'`ObjectManager`, l'interface générale de l'[EntityManager](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/04-entity-manager-et-repository.md) :

1. Elle crée les catégories et les étiquettes, et les range dans deux tableaux, `$categories` et `$tags`, avec leur nom pour clé.
2. Elle parcourt `articles()`, une méthode privée qui rend la liste des textes.
3. Pour chaque article, elle retrouve l'objet `Category` par son nom, ajoute les étiquettes, puis crée les commentaires.
4. Un seul `flush()`, à la fin, écrit le tout.

Le premier tableau répond au problème des relations : pour créer un article, il faut l'**objet** `Category`, pas son nom. `$categories['Symfony']` le donne sans requête.

Avec de plus gros volumes, on répartit les données dans plusieurs classes, et chacune déclare celles dont elle dépend. Une classe suffit ici.

### Ce que la commande supprime vraiment

```text
   > purging database
   > loading App\DataFixtures\AppFixtures
```

La première ligne est celle qui efface. Quand on la lance à la main, la commande demande confirmation, et la réponse par défaut est **non** :

```text
 Careful, database "app" will be purged. Do you want to continue? (yes/no) [no]:
```

`--no-interaction`, utilisé par la CI, saute la question : c'est acceptable sur une base jetable, dangereux ailleurs.

Le nettoyage envoie des `DELETE`, il ne recrée pas les tables. Les compteurs d'`id` continuent donc leur route : au second chargement, le premier article n'a plus l'`id` 1. N'écrivez jamais un `id` en dur dans un test ou dans un lien ; utilisez le slug.

`--append` ajoute les données sans rien supprimer. Avec ces fixtures, un second chargement échouerait : les slugs et les noms sont uniques.

### Pourquoi la commande n'existe pas en production

Deux réglages l'en empêchent :

```php
// config/bundles.php
Doctrine\Bundle\FixturesBundle\DoctrineFixturesBundle::class => ['dev' => true, 'test' => true],
```

Avec `APP_ENV=prod`, le bundle n'est pas chargé et la commande est inconnue. Essayée ainsi, elle répond `There are no commands defined in the "doctrine:fixtures" namespace.` Le paquet est aussi dans `require-dev` : `composer install --no-dev` ne l'installe pas.

C'est une bonne protection, mais elle dépend de `APP_ENV`. Une machine de développement reliée par erreur à une vraie base n'est protégée par rien. C'est la raison du port `65432` dans [.env](../../.env), où rien n'écoute : une commande lancée sur votre machine sans passer par Docker ni par la Symfony CLI échoue au lieu d'atteindre la base d'un autre projet. Voir [docker.md](../docker.md#le-port-65432-de-env).

### Des données fixes, pas au hasard

Des outils fabriquent des noms et des textes au hasard. Ce projet écrit les siens à la main, et même le nombre de commentaires est décidé d'avance :

```php
/** Nombre de commentaires de chaque article, dans l'ordre : aucun hasard, de 0 à 5. Le dernier, programmé, n'en a pas. */
private const COMMENT_COUNTS = [2, 0, 5, 1, 3, 0, 4, 2, 1, 5, 0, 3, 2, 0, 5, 1, 3, 0, 4, 2, 1, 5, 0, 3, 0];
```

| | Données fixes | Données au hasard |
|---|---|---|
| Résultat | Le même à chaque chargement | Différent à chaque fois |
| Une page cassée | Se reproduit toujours | Peut disparaître au chargement suivant |
| Volume | Limité par ce qu'on écrit | Des milliers de lignes sans effort |
| Utile pour | Apprendre, démontrer, vérifier en CI | Mesurer la vitesse, trouver un cas oublié |

`testTwoLoadsGiveTheSameData()` charge deux fois les données et compare les résultats. Pour mesurer des requêtes sur beaucoup de lignes, la [fiche 4](04-pagination.md#le-coût-des-pages-lointaines) remplit la base autrement, directement en SQL.

### Des données choisies pour montrer quelque chose

| Donnée | Ce qu'elle permet de voir |
|---|---|
| 24 articles publiés | Trois pages : 10, 10 et 4 |
| `Un article programmé`, au 1er janvier 2035 | Le 25e article, en base mais introuvable sur le site, donc sans commentaire |
| `Préparer son projet avant l'été` | La recherche sans accent |
| Des articles sans commentaire ou sans étiquette | L'affichage quand une collection est vide |

Les dates sont écrites en dur elles aussi. Des fixtures datées de « il y a trois jours » changeraient chaque jour le résultat d'un filtre par date.

### Le slug vient du service de Symfony

Le constructeur reçoit `SluggerInterface`. Une fixture est un service comme un autre : l'[injection de dépendances](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/02-injection-de-dependances.md) y fonctionne. `slug()` transforme le titre en adresse, comme l'explique [la fiche 6](06-recherche-slug-et-dates.md#le-slug). `testEverySlugMatchesItsTitle()` vérifie tous les articles.

### Pourquoi les tests n'utilisent pas ces fixtures

Un test doit montrer les données dont il parle. `testFiltersAreCombined()` crée cinq articles, et on voit en les lisant pourquoi un seul est attendu. Avec les fixtures, il faudrait ouvrir un fichier de plus de 300 lignes pour le comprendre, et l'ajout d'un article casserait des tests sans rapport.

Les tests passent donc par [BlogTrait](../../tests/BlogTrait.php), et seul `AppFixturesTest` charge les fixtures. Il le fait sans la commande, avec `static::getContainer()->get(AppFixtures::class)->load($entityManager)`, dans la base SQLite.

## Commandes officielles utilisées

```bash
composer require --dev orm-fixtures
```

`orm-fixtures` est un alias de Flex pour `doctrine/doctrine-fixtures-bundle`. Sa recette crée `src/DataFixtures/AppFixtures.php`, vide. `php bin/console make:fixtures` en crée d'autres ; ce projet n'en a pas eu besoin.

```bash
docker compose exec app php bin/console doctrine:fixtures:load
```

**Vide la base**, puis charge les données. Elle demande que la migration ait été jouée avant. Sur votre machine, `symfony console doctrine:fixtures:load` fait la même chose, dans la même base.

```bash
docker compose exec app php bin/console dbal:run-sql "SELECT COUNT(*) FROM article"
```

Compte les articles : 25, article programmé compris.

## À retenir

- `doctrine:fixtures:load` efface tout avant de charger.
- Les fixtures sont pour le développement ; les migrations, pour tous les environnements.
- Le bundle est absent de `prod`, mais rien ne protège une vraie base reliée à un environnement `dev`.
- Des données fixes rendent une démonstration et une CI reproductibles.
- Un test crée lui-même les données dont il parle.
