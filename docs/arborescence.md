# Arborescence du projet

Chaque dossier et fichier du projet, avec son rôle et son origine. La colonne « Origine » indique qui l'a créé : **écrit** veut dire écrit pour ce projet, **recette** veut dire créé par une [recette Flex](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md), **généré** veut dire créé par un outil.

```text
Debutant-Nv5/
├── .github/workflows/    Intégration continue
├── bin/                  Exécutables du projet
├── config/               Configuration de Symfony
├── docs/                 Documentation de formation
├── public/               Seul dossier exposé au web
├── src/                  Code PHP de l'application
├── templates/            Templates Twig
├── tests/                Tests automatisés
├── var/                  Cache, journaux et base de test (non versionné)
└── vendor/               Dépendances (non versionné)
```

## Racine

| Fichier | Rôle | Origine |
|---|---|---|
| [README.md](../README.md) | Présentation du niveau et démarrage | Écrit |
| [AGENTS.md](../AGENTS.md) | Consignes pour les assistants de code | Recette |
| [LICENSE](../LICENSE) | Licence MIT | Écrit |
| [composer.json](../composer.json) | Les dépendances demandées | Généré, puis complété |
| [composer.lock](../composer.lock) | Les versions exactes installées | Généré par Composer |
| [symfony.lock](../symfony.lock) | Les recettes appliquées | Généré par Flex |
| [Dockerfile](../Dockerfile) | La recette de l'image Docker, voir [docker.md](docker.md) | Écrit |
| [compose.yaml](../compose.yaml) | Le lancement des services `app` et `database` | Recette pour `database`, écrit pour `app` |
| [compose.override.yaml](../compose.override.yaml) | Le port de la base, publié sur votre machine seulement | Recette, puis modifié |
| [.dockerignore](../.dockerignore) | Ce qui n'entre pas dans l'image | Écrit |
| [.env](../.env) | Les variables par défaut, dont `DATABASE_URL`, au port volontairement inutilisé | Recette, puis complété |
| [.env.dev](../.env.dev) | Les variables de `dev` | Recette |
| [.env.test](../.env.test) | Les variables de `test` | Recette |
| [.gitignore](../.gitignore) | Ce que Git ne suit pas | Recette, puis complété |
| [.editorconfig](../.editorconfig) | Le format des fichiers pour les éditeurs | Recette |
| [.symfony.local.yaml](../.symfony.local.yaml) | Les réglages du serveur local du Symfony CLI | Recette |
| [phpunit.dist.xml](../phpunit.dist.xml) | La configuration de PHPUnit, dont la base SQLite des tests | Recette, puis complété |

Les fichiers `.env.local`, `.env.local.php` et `.env.*.local` sont personnels : ils sont ignorés par Git et absents de l'image, mais visibles du conteneur lancé (voir [docker.md](docker.md)). Le projet n'en a pas besoin. Un fichier `phpunit.xml` à la racine, lui aussi ignoré, remplacerait `phpunit.dist.xml` sur votre machine. `.DS_Store` est un fichier technique de macOS, ignoré.

## `.github/workflows/`

| Fichier | Rôle |
|---|---|
| [ci.yml](../.github/workflows/ci.yml) | La CI GitHub Actions, voir [ci-cd.md](ci-cd.md) |

## `bin/`

| Fichier | Rôle | Origine |
|---|---|---|
| [console](../bin/console) | Point d'entrée des commandes Symfony | Recette |
| [phpunit](../bin/phpunit) | Lanceur des tests | Recette |

## `config/`

Pour les fichiers communs à tous les projets, voir [la fiche du premier niveau](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/06-configuration-et-environnements.md).

| Fichier | Rôle | Origine |
|---|---|---|
| [bundles.php](../config/bundles.php) | Les bundles actifs par environnement, dont les fixtures et le Profiler, absents de `prod` | Flex |
| [routes.yaml](../config/routes.yaml) | Le chargement des routes par attributs | Recette |
| [routes/framework.yaml](../config/routes/framework.yaml) | La route d'aperçu des erreurs, en `dev` | Recette |
| [routes/web_profiler.yaml](../config/routes/web_profiler.yaml) | Les routes de la barre de debug et du Profiler, en `dev` | Recette |
| [services.yaml](../config/services.yaml) | La déclaration des classes de `src/` comme services | Recette |
| [preload.php](../config/preload.php) | Une optimisation de `prod`, inutilisée ici | Recette |
| [reference.php](../config/reference.php) | La description des options, à ne pas modifier | Généré |
| [schema.json](../config/schema.json) | La même description pour les éditeurs : elle active l'autocomplétion des fichiers YAML | Généré |
| [packages/cache.yaml](../config/packages/cache.yaml) | Le cache applicatif, sans réglage actif | Recette |
| [packages/csrf_protection.yaml](../config/packages/csrf_protection.yaml) | Les jetons CSRF sans état de la connexion, inutilisés ici | Recette |
| [packages/doctrine.yaml](../config/packages/doctrine.yaml) | La connexion, le mapping des entités et le suffixe `_test` | Recette |
| [packages/doctrine_migrations.yaml](../config/packages/doctrine_migrations.yaml) | Le dossier des migrations | Recette |
| [packages/form.yaml](../config/packages/form.yaml) | La protection CSRF sans état des classes de formulaire | Recette |
| [packages/framework.yaml](../config/packages/framework.yaml) | Le secret, la session et le mode test | Recette |
| [packages/routing.yaml](../config/packages/routing.yaml) | Les réglages du routeur | Recette |
| [packages/twig.yaml](../config/packages/twig.yaml) | Les réglages de Twig, dont le thème de formulaire | Recette, puis complété |
| [packages/validator.yaml](../config/packages/validator.yaml) | Les réglages du Validator | Recette |
| [packages/web_profiler.yaml](../config/packages/web_profiler.yaml) | La barre de debug en `dev`, la collecte à la demande en `test` | Recette |

## `docs/`

| Fichier | Rôle |
|---|---|
| [arborescence.md](arborescence.md) | Ce document |
| [versions.md](versions.md) | Les versions de PHP, Symfony, FrankenPHP, PostgreSQL et des paquets |
| [base-de-donnees.md](base-de-donnees.md) | Les cinq tables et les commandes pour inspecter la base |
| [docker.md](docker.md) | Docker expliqué ligne par ligne |
| [ci-cd.md](ci-cd.md) | La CI expliquée étape par étape |
| [formations/index.md](formations/index.md) | L'ordre de lecture et le parcours du code |
| [formations/01-relations-entre-entites.md](formations/01-relations-entre-entites.md) | Les clés étrangères et les collections |
| [formations/02-fixtures.md](formations/02-fixtures.md) | Les données d'exemple |
| [formations/03-probleme-n-plus-un.md](formations/03-probleme-n-plus-un.md) | Le nombre de requêtes d'une page |
| [formations/04-pagination.md](formations/04-pagination.md) | La liste page par page |
| [formations/05-filtres-dans-l-url.md](formations/05-filtres-dans-l-url.md) | Les paramètres de l'adresse |
| [formations/06-recherche-slug-et-dates.md](formations/06-recherche-slug-et-dates.md) | Les textes et les heures normalisés |
| [formations/07-pages-derreur.md](formations/07-pages-derreur.md) | Les pages 404 et 500 |
| [formations/08-bilan-construire-un-site-symfony-de-zero.md](formations/08-bilan-construire-un-site-symfony-de-zero.md) | Le bilan du palier, en douze étapes |

## `public/`

| Fichier | Rôle | Origine |
|---|---|---|
| [index.php](../public/index.php) | Le contrôleur frontal, voir [la fiche HTTP](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/01-http-et-requete.md) | Recette |
| [css/app.css](../public/css/app.css) | La feuille de style du site | Repris de Debutant-Nv4, puis complété |
| [js/single-submit.js](../public/js/single-submit.js) | Bloque le second envoi d'un formulaire, voir [la fiche 7 de Debutant-Nv4](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/07-concurrence-et-donnees-personnelles.md#le-double-clic-sur-le-bouton-dinscription) | Repris de Debutant-Nv4 |

## `src/`

| Fichier | Rôle | Origine |
|---|---|---|
| [Kernel.php](../src/Kernel.php) | Le cœur de l'application. Fixe le fuseau de PHP à UTC | Recette, puis complété |
| [Controller/ArticleController.php](../src/Controller/ArticleController.php) | La liste, la page d'un article et l'envoi d'un commentaire | `make:controller`, puis réécrit |
| [Entity/Article.php](../src/Entity/Article.php) | L'article et ses trois relations | `make:entity`, puis réécrit |
| [Entity/Category.php](../src/Entity/Category.php) | La catégorie | `make:entity`, puis réécrit |
| [Entity/Tag.php](../src/Entity/Tag.php) | L'étiquette | `make:entity`, puis réécrit |
| [Entity/Comment.php](../src/Entity/Comment.php) | Le commentaire | `make:entity`, puis réécrit |
| [Repository/ArticleRepository.php](../src/Repository/ArticleRepository.php) | Les filtres, la pagination et la lecture d'un article publié | `make:entity`, puis complété |
| [Repository/CommentRepository.php](../src/Repository/CommentRepository.php) | Le nombre de commentaires par article | `make:entity`, puis complété |
| [Repository/CategoryRepository.php](../src/Repository/CategoryRepository.php) et [Repository/TagRepository.php](../src/Repository/TagRepository.php) | Les deux autres dépôts, sans méthode propre | `make:entity` |
| [Blog/ArticleFilter.php](../src/Blog/ArticleFilter.php) | Les critères de la liste | Écrit |
| [Blog/ArticlePage.php](../src/Blog/ArticlePage.php) | Une page de résultats et le nombre de pages | Écrit |
| [Blog/CommentData.php](../src/Blog/CommentData.php) | L'objet de saisie d'un commentaire et ses contraintes | Écrit |
| [Search/SearchText.php](../src/Search/SearchText.php) | Le texte sans accent ni majuscule | Écrit |
| [DataFixtures/AppFixtures.php](../src/DataFixtures/AppFixtures.php) | Les données d'exemple | Recette, puis réécrit |
| [Form/CommentType.php](../src/Form/CommentType.php) | Le formulaire d'un commentaire | `make:form`, puis complété |
| [Form/PlainTextTransformer.php](../src/Form/PlainTextTransformer.php) | Le refus des caractères de contrôle et de l'UTF-8 invalide | Repris de Debutant-Nv4 |
| [Form/Extension/PlainTextExtension.php](../src/Form/Extension/PlainTextExtension.php) | L'ajout de ce refus à tous les champs texte | Repris de Debutant-Nv4 |
| [Migrations/Version20261216074244.php](../src/Migrations/Version20261216074244.php) | La création des cinq tables | `make:migration` |
| [Controller/.gitignore](../src/Controller/.gitignore), [Entity/.gitignore](../src/Entity/.gitignore), [Migrations/.gitignore](../src/Migrations/.gitignore), [Repository/.gitignore](../src/Repository/.gitignore) | Des fichiers vides, qui font exister les dossiers dans Git | Recette |

## `templates/`

| Fichier | Rôle | Origine |
|---|---|---|
| [base.html.twig](../templates/base.html.twig) | Le squelette de la page et les messages flash | Recette, puis réécrit |
| [article/index.html.twig](../templates/article/index.html.twig) | La liste | `make:controller`, puis réécrit |
| [article/_filters.html.twig](../templates/article/_filters.html.twig) | Le formulaire des filtres, inclus dans la liste | Écrit |
| [article/_pagination.html.twig](../templates/article/_pagination.html.twig) | Les liens vers les pages, inclus dans la liste | Écrit |
| [article/show.html.twig](../templates/article/show.html.twig) | Un article et ses commentaires | Écrit |
| [form/theme.html.twig](../templates/form/theme.html.twig) | Le thème du formulaire | Repris de Debutant-Nv4 |
| [bundles/TwigBundle/Exception/error404.html.twig](../templates/bundles/TwigBundle/Exception/error404.html.twig) | La page 404 | Écrit |
| [bundles/TwigBundle/Exception/error.html.twig](../templates/bundles/TwigBundle/Exception/error.html.twig) | Les autres erreurs | Écrit |

## `tests/`

| Fichier | Rôle | Origine |
|---|---|---|
| [bootstrap.php](../tests/bootstrap.php) | Le démarrage des tests et la lecture des `.env` | Recette |
| [TrustedHostsTest.php](../tests/TrustedHostsTest.php) | Un hôte inconnu est refusé, les deux noms locaux sont acceptés | Écrit |
| [ResetDatabaseTrait.php](../tests/ResetDatabaseTrait.php) | La remise à zéro du schéma avant chaque test | Repris de Debutant-Nv3 |
| [BlogTrait.php](../tests/BlogTrait.php) | La création d'articles, de catégories et d'étiquettes pour les tests | Écrit |
| [ErrorPagesTrait.php](../tests/ErrorPagesTrait.php) | Un client qui montre les pages d'erreur des visiteurs | Écrit |
| [verifier-postgresql.sh](../tests/verifier-postgresql.sh) | Les contrôles du site contre PostgreSQL. PHPUnit ne le lance pas | Écrit |
| [KernelTest.php](../tests/KernelTest.php) | Les dates relues en UTC, quel que soit le fuseau de PHP | Écrit |
| [Config/DatabaseConfigTest.php](../tests/Config/DatabaseConfigTest.php) | Le garde-fou : SQLite en test, `serverVersion` égal à l'image | Repris de Debutant-Nv3 |
| [Controller/ArticleListTest.php](../tests/Controller/ArticleListTest.php) | La liste, les filtres et les liens de pagination | Écrit |
| [Controller/ArticleShowTest.php](../tests/Controller/ArticleShowTest.php) | La page d'un article et l'envoi d'un commentaire | Écrit |
| [Controller/ErrorPageTest.php](../tests/Controller/ErrorPageTest.php) | Les pages d'erreur | Écrit |
| [Controller/QueryCountTest.php](../tests/Controller/QueryCountTest.php) | Le nombre de requêtes de la liste | Écrit |
| [DataFixtures/AppFixturesTest.php](../tests/DataFixtures/AppFixturesTest.php) | Les règles des données d'exemple | Écrit |
| [Entity/ArticleTest.php](../tests/Entity/ArticleTest.php) | Les relations et les dates, relues en base | Écrit |
| [Repository/ArticleRepositoryTest.php](../tests/Repository/ArticleRepositoryTest.php) | Les pages, les filtres et la recherche | Écrit |
| [Search/SearchTextTest.php](../tests/Search/SearchTextTest.php) | La normalisation, sans Symfony | Écrit |
| [Docs/DocsConsistencyTest.php](../tests/Docs/DocsConsistencyTest.php) | Les tests de cohérence de la documentation | Repris de Debutant-Nv4, puis adapté |

## Dossiers générés

Ces dossiers n'existent pas sur GitHub : ils sont recréés sur chaque machine et ignorés par Git.

| Dossier ou fichier | Contenu | Recréé par |
|---|---|---|
| `vendor/` | Le code des dépendances | `composer install` |
| `var/cache/` | La configuration compilée, dont le conteneur, par environnement | Symfony, à la première requête |
| `var/log/` | Les journaux, s'il y en a | Symfony |
| `var/test.db` | La base SQLite des tests | Le premier test qui touche la base |
| `.phpunit.cache/` | Le cache de PHPUnit | PHPUnit |
| `public/bundles/` | Les fichiers publics des bundles, s'il y en a | `assets:install` |

Les données de PostgreSQL ne sont pas dans le projet : elles vivent dans le volume Docker `database_data`, voir [docker.md](docker.md).
