# Guide de formation : Debutant Nv5

Ce guide accompagne la lecture du code. Vous n'avez rien à écrire : ouvrez chaque fiche à côté des fichiers qu'elle cite et suivez les liens.

## Ce que vous saurez expliquer à la fin

- Comment un article, une catégorie, des étiquettes et des commentaires sont reliés, en PHP et en base.
- Ce que fait la commande qui charge des données d'exemple, et ce qu'elle détruit.
- Pourquoi une page juste peut lancer 25 requêtes au lieu de 6, et comment le voir.
- Comment découper une liste en pages sans perdre ni répéter un article.
- Comment lire un filtre dans l'adresse sans jamais répondre par une 500.
- Comment chercher sans accent, et dans quel fuseau ranger une heure.
- Quelle page voit un visiteur quand quelque chose échoue.
- Dans quel ordre construire un site Symfony, de la première commande à la CI.

## Ordre de lecture

Chaque fiche suit le même plan : ce que c'est, pourquoi ça existe, où le voir dans ce projet, comment lire ce code, les commandes officielles utilisées, à retenir.

| Ordre | Fiche | Question à laquelle elle répond |
|---|---|---|
| 1 | [Les relations entre entités](01-relations-entre-entites.md) | Comment relier deux tables, et de quel côté ? |
| 2 | [Les fixtures](02-fixtures.md) | D'où viennent les 25 articles ? |
| 3 | [Le problème N+1](03-probleme-n-plus-un.md) | Pourquoi une liste ralentit-elle en grandissant ? |
| 4 | [La pagination](04-pagination.md) | Comment n'afficher que dix articles à la fois ? |
| 5 | [Des filtres dans l'URL](05-filtres-dans-l-url.md) | Comment lire un texte, une catégorie ou une date dans l'adresse ? |
| 6 | [Recherche, slug et dates](06-recherche-slug-et-dates.md) | Comment comparer des textes et des heures sans se tromper ? |
| 7 | [Les pages d'erreur](07-pages-derreur.md) | Que voit le visiteur quand ça échoue ? |
| 8 | [Bilan : un site Symfony de zéro](08-bilan-construire-un-site-symfony-de-zero.md) | Dans quel ordre refaire tout cela seul ? |

La fiche 3 est la plus utile dans un vrai travail : le problème N+1 est fréquent, et rien ne le signale. La fiche 8 est celle à rouvrir au moment de commencer un projet.

Puis trois documents de référence, à lire une fois et à rouvrir au besoin :

- [La base de données](../base-de-donnees.md) : les cinq tables en diagramme, et les commandes pour les inspecter.
- [Docker](../docker.md) : comment le site et PostgreSQL tournent dans deux conteneurs.
- [CI/CD](../ci-cd.md) : ce que GitHub vérifie à chaque changement.

Deux autres servent de carte : [l'arborescence](../arborescence.md) et [les versions](../versions.md).

## Déjà vu aux niveaux précédents

Ces sujets ne sont pas réexpliqués ici. Rouvrez la fiche correspondante si un point vous échappe.

| Sujet | Fiche | Ce qui sert dans ce niveau |
|---|---|---|
| HTTP et la requête | [Nv1 : 01-http-et-requete.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/01-http-et-requete.md) | Le contrôleur frontal, les méthodes et les statuts HTTP |
| Composer et Flex | [Nv1 : 02-composer-et-flex.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md) | Les recettes, qui ont créé `AppFixtures.php` et `web_profiler.yaml` |
| Le routage | [Nv1 : 03-routage.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/03-routage.md) | `#[Route]`, l'exigence sur `{slug}`, `path()` |
| Les contrôleurs | [Nv1 : 04-controleurs.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/04-controleurs.md) | `AbstractController`, `render()`, `createNotFoundException()` |
| Twig | [Nv1 : 05-twig.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/05-twig.md) | L'héritage, `include()`, les boucles et l'échappement |
| Configuration et environnements | [Nv1 : 06-configuration-et-environnements.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/06-configuration-et-environnements.md) | Les blocs `when@dev` et les bundles par environnement |
| Les tests fonctionnels | [Nv1 : 07-tests.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/07-tests.md) | `WebTestCase`, les fournisseurs de données |
| Git | [Nv1 : 08-git.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/08-git.md) | Les commits, les branches et leur nommage |
| Les services et l'injection | [Nv2 : 02-injection-de-dependances.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/02-injection-de-dependances.md) | Les dépôts et l'horloge reçus par les actions, `SluggerInterface` par les fixtures |
| Formulaire `GET` et paramètres | [Nv2 : 05-formulaire-get-et-parametres.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/05-formulaire-get-et-parametres.md) | `#[MapQueryParameter]`, vu avec un seul texte |
| Exceptions et erreurs | [Nv2 : 06-exceptions-et-erreurs.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/06-exceptions-et-erreurs.md) | Choisir le bon statut |
| Tests unitaires et conteneur | [Nv2 : 07-tests-unitaires-et-doublures.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/07-tests-unitaires-et-doublures.md) | `TestCase` pour `SearchText`, `KernelTestCase` pour le dépôt |
| L'ORM et les entités | [Nv3 : 01-orm-et-entites.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/01-orm-et-entites.md) | Les attributs `#[ORM\...]` des colonnes |
| La connexion à la base | [Nv3 : 02-connexion-et-postgresql.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/02-connexion-et-postgresql.md) | `DATABASE_URL`, et pourquoi utiliser `symfony console` |
| Les migrations | [Nv3 : 03-migrations.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/03-migrations.md) | La création des cinq tables |
| L'EntityManager et le dépôt | [Nv3 : 04-entity-manager-et-repository.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/04-entity-manager-et-repository.md) | `persist()`, `flush()` et le QueryBuilder |
| Redirection et messages flash | [Nv3 : 05-crud-genere.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/05-crud-genere.md) | Le 303, et `Votre commentaire est publié.` |
| Validation, CSRF et échappement | [Nv3 : 06-validation-et-csrf.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/06-validation-et-csrf.md) | Le 422, le jeton du formulaire, `nl2br` |
| Les tests avec une base | [Nv3 : 07-tests-avec-base-de-donnees.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/07-tests-avec-base-de-donnees.md) | SQLite et `ResetDatabaseTrait` |
| Le cycle d'un formulaire | [Nv4 : 01-cycle-de-vie-dun-formulaire.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/01-cycle-de-vie-dun-formulaire.md) | Le formulaire des commentaires |
| Objet de saisie et entité | [Nv4 : 03-objet-de-saisie-et-entite.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/03-objet-de-saisie-et-entite.md) | `CommentData` et `Comment`, les _property hooks_ |
| La validation | [Nv4 : 04-validation.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/04-validation.md) | `Sequentially` |
| Transformateurs | [Nv4 : 05-transformateurs-et-types-sur-mesure.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/05-transformateurs-et-types-sur-mesure.md) | `PlainTextExtension`, repris ici |
| Le double envoi | [Nv4 : 07-concurrence-et-donnees-personnelles.md](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/07-concurrence-et-donnees-personnelles.md#le-double-clic-sur-le-bouton-dinscription) | `single-submit.js`, repris tel quel |

Ce niveau va plus loin sur trois de ces sujets : les paramètres d'adresse, avec des dates et plusieurs filtres ; le QueryBuilder, avec des jointures et des collections ; les erreurs, avec des pages écrites pour le projet.

## Parcours du code conseillé

Suivez une requête avec un filtre **et** un numéro de page, `GET /?etiquette=docker&page=2`, fichier par fichier.

| Étape | Fichier | Ce qu'il faut y regarder |
|---|---|---|
| 1 | [public/index.php](../../public/index.php) | Le point d'entrée unique : il crée le Kernel |
| 2 | [src/Controller/ArticleController.php](../../src/Controller/ArticleController.php) | La route `app_article_index` correspond à `/`, en `GET` |
| 3 | [src/Controller/ArticleController.php](../../src/Controller/ArticleController.php) | Les attributs lisent l'adresse : `$tagSlug` vaut `docker`, `$page` vaut 2, le reste est vide |
| 4 | [src/Repository/CategoryRepository.php](../../src/Repository/CategoryRepository.php) et [src/Repository/TagRepository.php](../../src/Repository/TagRepository.php) | Requêtes 1 et 2 : `findBy()` charge les deux menus |
| 5 | [src/Controller/ArticleController.php](../../src/Controller/ArticleController.php) | `findBySlug()` trouve l'étiquette `Docker` dans le menu, sans requête |
| 6 | [src/Blog/ArticleFilter.php](../../src/Blog/ArticleFilter.php) | Les critères sont réunis dans un objet |
| 7 | [src/Repository/ArticleRepository.php](../../src/Repository/ArticleRepository.php) | `filtered()` ajoute la date de publication et `MEMBER OF`. Requête 3 : le total, **2 articles** |
| 8 | [src/Blog/ArticlePage.php](../../src/Blog/ArticlePage.php) | `pageCount()` répond 1 : la page 2 n'existe pas |

**Avec les données d'exemple, le parcours s'arrête ici.** `findPage()` rend `null`, le contrôleur lève `Page inexistante.`, et la réponse est une 404 après 3 requêtes. C'est le comportement voulu, expliqué dans [la fiche 4](04-pagination.md#les-pages-hors-limites). En `dev`, vous voyez la page de debug. En `prod`, ce serait [error404.html.twig](../../templates/bundles/TwigBundle/Exception/error404.html.twig).

Pour voir la suite, demandez une page 2 qui existe : `GET /?categorie=symfony&page=2`. Les étapes 1 à 8 sont les mêmes, avec la catégorie au lieu de l'étiquette : 15 articles, 2 pages. Puis :

| Étape | Fichier | Ce qu'il faut y regarder |
|---|---|---|
| 9 | [src/Repository/ArticleRepository.php](../../src/Repository/ArticleRepository.php) | Requêtes 4 et 5 : le `Paginator` trouve les `id` de la page, puis charge les 5 articles avec leur catégorie et leurs étiquettes |
| 10 | [src/Repository/CommentRepository.php](../../src/Repository/CommentRepository.php) | Requête 6 : `countByArticle()` compte les commentaires des 5 articles à la fois |
| 11 | [templates/article/index.html.twig](../../templates/article/index.html.twig) | La boucle affiche les articles, sans nouvelle requête |
| 12 | [templates/article/_filters.html.twig](../../templates/article/_filters.html.twig) | Le menu garde `Symfony` sélectionné |
| 13 | [templates/article/_pagination.html.twig](../../templates/article/_pagination.html.twig) | `Page 2 sur 2`, et des liens qui gardent `categorie=symfony` |
| 14 | [tests/Controller/ArticleListTest.php](../../tests/Controller/ArticleListTest.php) | `testPaginationKeepsTheFilters()` rejoue ce parcours sur SQLite |

Suivez ensuite l'envoi d'un commentaire, `POST /article/{slug}` : `show()` dans le même contrôleur, [CommentType](../../src/Form/CommentType.php), [CommentData](../../src/Blog/CommentData.php), [Comment](../../src/Entity/Comment.php), puis la redirection 303 vers `#commentaires`, où [show.html.twig](../../templates/article/show.html.twig) affiche `Votre commentaire est publié.`. Après une erreur, l'`action` du formulaire, `#commenter`, ramène la page sur le formulaire. Dans les deux cas, le visiteur voit le message sans faire défiler la page. Vous connaissez les autres étapes depuis le niveau 4.

## Pour essayer

Rien de tout cela n'est obligatoire, mais voir le site tourner aide à lire le code.

```bash
docker compose up -d --build --wait
docker compose exec app php bin/console doctrine:migrations:migrate
docker compose exec app php bin/console doctrine:fixtures:load
docker compose exec app php bin/phpunit
```

`doctrine:fixtures:load` **vide la base** avant de la remplir ; répondez `yes` à sa question. Le site répond sur <http://localhost:8080>. Quelques essais utiles :

- Ouvrez la liste et lisez `6` dans la barre de debug, puis cliquez pour voir les requêtes.
- Retirez la ligne `->addSelect('c', 't')` de `findPage()` et rechargez : le nombre monte. Lancez `docker compose exec app php bin/phpunit tests/Controller/QueryCountTest.php`, puis remettez la ligne.
- Comparez `/?categorie=inconnue`, `/?categorie=` et `/?page=99`.
- Cherchez `ETE`, puis `!!!`.
- Ouvrez `/article/un-article-programme`, puis cherchez cet article dans la base avec `psql`.
- Envoyez un commentaire fait d'une seule espace (le navigateur bloque un champ vide) et regardez le statut 422 dans l'onglet réseau du navigateur.

Quand vous avez fini, arrêtez tout. `down -v` supprime aussi la base, donc vos commentaires :

```bash
docker compose down -v
```
