# Versions

Les versions de ce niveau. [tests/Docs/DocsConsistencyTest.php](../tests/Docs/DocsConsistencyTest.php) compare ce document à [composer.lock](../composer.lock), [composer.json](../composer.json), au [Dockerfile](../Dockerfile) et à [compose.yaml](../compose.yaml) : le test échoue si une version ne correspond plus.

Pour lire une contrainte comme `8.2.*` ou `^3.7`, voir [la fiche sur Composer](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md).

## Socle

| Élément | Version | Rôle |
|---|---|---|
| PHP | 8.5.14 | Le langage. Version de l'image Docker. `composer.json` exige `>=8.5.12` : la 8.5.11 a des failles activement exploitées |
| Symfony | `8.2.*` | Le framework. Tous les paquets Symfony sont limités à cette branche |
| FrankenPHP | 1.14.3 | Le serveur web et PHP, voir [docker.md](docker.md) |
| PostgreSQL | 16 | La base de données, image `postgres:16-alpine` lancée par [compose.yaml](../compose.yaml) |

L'image Docker `dunglas/frankenphp:1.14.3-php8.5.14-trixie` repose sur Debian 13, dite `trixie`, et embarque Caddy 2.11.9.

La CI demande PHP `8.5` : elle reçoit la dernière version disponible de cette branche, qui doit rester au moins égale à 8.5.12.

**Un paquet du système n'a pas de version figée : `linux-libc-dev`.** Il vient de l'image de base et contient des fichiers du noyau Linux, utiles à la compilation. Des failles y ont été corrigées après la construction de cette image. Le `Dockerfile` installe donc la version la plus récente, celle du jour de la construction. La ligne est à retirer quand une image de base plus récente contient la correction.

**Des failles connues restent dans l'image de PostgreSQL.** Relevé du 2 janvier 2027, avec Trivy : des failles graves y sont signalées, alors que c'est la version la plus récente de cette image. Pour PostgreSQL, presque toutes viennent de `gosu`, un petit outil qui ne sert qu'au démarrage. Il faut attendre que leurs auteurs publient une image corrigée, puis la mettre à jour ici.

### PostgreSQL : un numéro majeur seulement

L'image s'écrit `postgres:${POSTGRES_VERSION:-16}-alpine` : la version **16**, sauf si la variable `POSTGRES_VERSION` en donne une autre. Le tag `16-alpine` désigne la dernière version corrective de la branche 16 au moment du téléchargement, `16.13` lors de l'écriture de ce document. Contrairement à PHP, on ne fige pas le correctif : la recette Flex de Doctrine écrit l'image ainsi, et un correctif de PostgreSQL ne change pas le SQL accepté.

Le numéro `16` apparaît à trois endroits, qui doivent rester d'accord :

| Endroit | Valeur |
|---|---|
| [compose.yaml](../compose.yaml), service `database` | `image: postgres:${POSTGRES_VERSION:-16}-alpine` |
| [compose.yaml](../compose.yaml), service `app` | `serverVersion=${POSTGRES_VERSION:-16}` dans `DATABASE_URL` |
| [.env](../.env) | `serverVersion=16` dans `DATABASE_URL` |

[tests/Config/DatabaseConfigTest.php](../tests/Config/DatabaseConfigTest.php) vérifie que `.env` et l'image donnent le même numéro, et le test de la documentation vérifie la ligne PostgreSQL du tableau ci-dessus. La [fiche sur la connexion](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/02-connexion-et-postgresql.md#serverversion--pourquoi-le-donner) de Debutant-Nv3 explique à quoi sert `serverVersion`.

Les paquets Symfony n'ont pas tous le même numéro de correctif, par exemple `symfony/runtime` et `symfony/console` ci-dessous. C'est normal : un composant sans changement ne reçoit pas de nouvelle version. La commande `php bin/console about` donne la version du framework.

## Paquets de production (`require`)

| Paquet | Version | Rôle |
|---|---|---|
| `doctrine/doctrine-bundle` | 3.4.2 | L'intégration de Doctrine dans Symfony : connexion, configuration, commandes `doctrine:*` |
| `doctrine/doctrine-migrations-bundle` | 4.0.1 | Les migrations et les commandes `doctrine:migrations:*` |
| `doctrine/orm` | 3.8.0 | L'ORM : entités, relations, `EntityManager`, dépôts, QueryBuilder et `Paginator` |
| `symfony/asset` | v8.2.3 | La fonction `asset()`, qui donne l'URL de la feuille de style et du script |
| `symfony/clock` | v8.2.3 | L'horloge injectée, que les tests peuvent arrêter à une date choisie |
| `symfony/console` | v8.2.3 | Les commandes `bin/console` |
| `symfony/dotenv` | v8.2.3 | La lecture des fichiers `.env` |
| `symfony/flex` | v2.12.0 | Le plugin Composer qui applique les recettes |
| `symfony/form` | v8.2.3 | Le formulaire des commentaires |
| `symfony/framework-bundle` | v8.2.3 | Le cœur de Symfony : Kernel, contrôleurs, configuration |
| `symfony/runtime` | v8.2.1 | Le démarrage de l'application depuis `public/index.php` |
| `symfony/security-csrf` | v8.2.0 | Le jeton CSRF du formulaire des commentaires |
| `symfony/string` | v8.2.3 | Les slugs, et la normalisation du texte de recherche |
| `symfony/twig-bundle` | v8.2.3 | L'intégration de Twig |
| `symfony/validator` | v8.2.3 | Les contraintes `#[Assert\...]` de l'objet de saisie |
| `symfony/yaml` | v8.2.3 | La lecture des fichiers YAML et `lint:yaml` |

`composer.json` exige aussi deux extensions de PHP, `ext-ctype` et `ext-iconv`, présentes dans l'image Docker. Les _property hooks_ demandent PHP 8.4, et la fonction écrite dans l'attribut `#[MapEntity]` PHP 8.5.

### D'où viennent les nouveaux paquets

Par rapport à Debutant-Nv4, ce niveau ajoute quatre paquets directs, et en retire deux, `symfony/lock` et `symfony/uid`, dont il n'a pas besoin.

| Paquet ajouté | Où il sert |
|---|---|
| `symfony/string` | [src/Search/SearchText.php](../src/Search/SearchText.php) et [src/DataFixtures/AppFixtures.php](../src/DataFixtures/AppFixtures.php), voir [la fiche 6](formations/06-recherche-slug-et-dates.md) |
| `doctrine/doctrine-fixtures-bundle` | [src/DataFixtures/AppFixtures.php](../src/DataFixtures/AppFixtures.php), voir [la fiche 2](formations/02-fixtures.md) |
| `symfony/web-profiler-bundle` | La barre de debug et le Profiler, voir [la fiche 3](formations/03-probleme-n-plus-un.md) |
| `symfony/stopwatch` | Les durées affichées par le Profiler |

Deux commandes installent tout ce que le squelette créé par `symfony new` ne contient pas :

```bash
composer require symfony/twig-bundle symfony/asset symfony/orm-pack symfony/form symfony/validator symfony/security-csrf symfony/string symfony/clock
composer require --dev symfony/test-pack symfony/maker-bundle symfony/profiler-pack orm-fixtures
```

`symfony/orm-pack` est un **pack** : un paquet vide qui ne sert qu'à en installer d'autres. Flex le remplace dans `composer.json` par ce qu'il contient, c'est pourquoi vous voyez `doctrine/doctrine-bundle`, `doctrine/doctrine-migrations-bundle` et `doctrine/orm`, mais pas `symfony/orm-pack`.

`symfony/test-pack` et `symfony/profiler-pack` sont des packs eux aussi. `orm-fixtures` n'en est pas un : c'est un nom court que Flex traduit en `doctrine/doctrine-fixtures-bundle`.

Un paquet est absent volontairement : `symfony/expression-language`. `#[MapEntity]` en aurait besoin pour une expression écrite en texte, mais pas pour une fonction PHP, comme l'explique [la fiche 5](formations/05-filtres-dans-l-url.md#mapentity-avec-une-closure--la-page-dun-article).

## Paquets de développement (`require-dev`)

| Paquet | Version | Rôle |
|---|---|---|
| `doctrine/doctrine-fixtures-bundle` | 4.3.1 | Les données d'exemple et la commande `doctrine:fixtures:load`, qui **vide la base** avant de la remplir |
| `phpunit/phpunit` | 13.5.7 | Le lancement des tests |
| `symfony/browser-kit` | v8.2.3 | Le navigateur simulé des tests fonctionnels |
| `symfony/css-selector` | v8.2.3 | Les sélecteurs CSS dans les assertions |
| `symfony/maker-bundle` | 1.68.0 | Les commandes `make:*` qui génèrent du code |
| `symfony/stopwatch` | v8.2.0 | La mesure des durées |
| `symfony/web-profiler-bundle` | v8.2.3 | La barre de debug et le Profiler |

Une installation avec `composer install --no-dev` n'en contient aucun.

## Dépendances indirectes

Les paquets ci-dessus en installent d'autres. Quelques-uns comptent pour ce niveau :

| Paquet | Pourquoi il compte ici |
|---|---|
| `doctrine/dbal` | La couche qui parle à la base : connexion, plateformes SQL, types. Installé par `doctrine/orm` |
| `doctrine/migrations` | Le moteur des migrations, que le bundle intègre à Symfony |
| `symfony/doctrine-bridge` | Le pont entre Symfony et Doctrine, dont `#[MapEntity]` et le type de colonne `date_point` |
| `twig/twig` | Le moteur de templates |

Ils sont tous dans [composer.lock](../composer.lock), mais ce projet ne choisit directement que les paquets listés plus haut.

```bash
composer show --direct
composer show --tree
composer show doctrine/dbal
```

La première commande liste les paquets directs et leur version installée, la deuxième montre qui dépend de quoi, la troisième donne la version installée d'un paquet indirect.

## Durée de vie

Le parcours suit la version stable du moment, aujourd'hui Symfony 8.2. La commande `php bin/console about` indique sa fin de maintenance, en juillet 2027 : ce n'est pas une version à support long. Ce projet passera donc à la 8.3, prévue en mai 2027, puis à la 8.4 LTS, prévue en novembre 2027.

PostgreSQL 16 est maintenu par le projet PostgreSQL jusqu'en novembre 2028.
