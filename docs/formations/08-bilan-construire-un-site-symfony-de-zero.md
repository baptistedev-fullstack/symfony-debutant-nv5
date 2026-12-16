# 8. Bilan : construire un site Symfony de zéro

## Ce que c'est

Cette fiche termine le palier Debutant. Elle refait le chemin complet d'un nouveau site, en douze étapes. Chacune donne les commandes, le niveau qui l'explique, et une question pour vous tester.

L'exemple est un petit site de livres, `mon-site`, avec deux entités : `Genre` et `Book`.

## Pourquoi ça existe

Chaque niveau a étudié un sujet à part. Pour un vrai projet, il faut les enchaîner dans le bon ordre : pas de formulaire sans entité, pas de liste sans données, pas de CI sans tests.

Lisez chaque question **avant** de suivre le lien. Si la réponse ne vient pas, rouvrez la fiche : c'est l'usage prévu.

## Où le voir dans ce projet

Le mini-blog a suivi ces étapes. Voici où chacune a laissé sa trace :

| Étape | Fichiers |
|---|---|
| 1 et 2 | [composer.json](../../composer.json), [config/bundles.php](../../config/bundles.php) |
| 3 | [compose.yaml](../../compose.yaml), [compose.override.yaml](../../compose.override.yaml), [.env](../../.env) |
| 4 et 5 | [src/Controller/ArticleController.php](../../src/Controller/ArticleController.php), [templates/base.html.twig](../../templates/base.html.twig), [src/Search/SearchText.php](../../src/Search/SearchText.php) |
| 6 et 7 | [src/Entity/Article.php](../../src/Entity/Article.php), [src/Migrations/Version20261216074244.php](../../src/Migrations/Version20261216074244.php) |
| 8 | [src/DataFixtures/AppFixtures.php](../../src/DataFixtures/AppFixtures.php) |
| 9 | [src/Repository/ArticleRepository.php](../../src/Repository/ArticleRepository.php) |
| 10 | [src/Form/CommentType.php](../../src/Form/CommentType.php), [src/Blog/CommentData.php](../../src/Blog/CommentData.php) |
| 11 | [phpunit.dist.xml](../../phpunit.dist.xml), [tests/Controller/ArticleListTest.php](../../tests/Controller/ArticleListTest.php) |
| 12 | [templates/bundles/TwigBundle/Exception/error404.html.twig](../../templates/bundles/TwigBundle/Exception/error404.html.twig), [.github/workflows/ci.yml](../../.github/workflows/ci.yml) |

## Comment lire ce code

Les commandes `make:*` posent des questions quand on les lance sans options. Les versions ci-dessous donnent toutes les réponses, et `-n` supprime les questions. La commande prévient alors qu'elle est faite pour être interactive : c'est un simple avertissement.

Deux façons de lancer la console reviennent dans cette fiche :

- `php bin/console` pour ce qui ne touche pas la base ;
- `symfony console` pour ce qui s'y connecte, parce qu'elle trouve seule le port choisi par Docker.

### Étape 1 : créer le projet

```bash
symfony new mon-site --version=8.2
cd mon-site
git switch -c feat/premiere-page
```

Vous obtenez un squelette minimal et un dépôt Git avec un premier commit. La branche évite de travailler sur `main`.

**Expliqué dans** : [Nv1, Composer et Flex](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md) et [Nv1, Git](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/08-git.md#créer-une-branche).

**Testez-vous** : que contient `composer.lock` que `composer.json` ne contient pas ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md#composerjson-contre-composerlock)

### Étape 2 : ajouter les paquets

```bash
composer config extra.symfony.docker true
composer require symfony/twig-bundle symfony/asset symfony/orm-pack symfony/form symfony/validator symfony/security-csrf symfony/string symfony/clock
composer require --dev symfony/test-pack symfony/maker-bundle symfony/profiler-pack orm-fixtures
```

La première ligne autorise les recettes à écrire les fichiers de Docker Compose sans poser la question. Les deux autres installent les paquets de ce palier, et leurs recettes créent la configuration.

**Expliqué dans** : [Nv1, les recettes](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md#les-recettes-et-symfonylock), et la liste commentée de [versions.md](../versions.md).

**Testez-vous** : pourquoi certains paquets sont-ils installés avec `--dev` ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md#composerjson)

### Étape 3 : démarrer la base

Dans `compose.override.yaml`, la recette écrit le port `"5432"`, ouvert à tout votre réseau. Remplacez-le par `"127.0.0.1::5432"`, comme dans [celui de ce projet](../../compose.override.yaml), puis :

```bash
docker compose up -d --wait database
symfony console dbal:run-sql "SELECT 1"
```

**Expliqué dans** : [Nv3, la connexion et PostgreSQL](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/02-connexion-et-postgresql.md).

**Testez-vous** : pourquoi `symfony console` trouve-t-elle la base, et `php bin/console` non ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/02-connexion-et-postgresql.md#pourquoi-symfony-console-trouve-la-base-et-php-binconsole-non)

### Étape 4 : afficher une première page

```bash
php bin/console make:controller HomeController -n
php bin/console debug:router
```

La commande crée un contrôleur, avec la route `/home`, et son template. Changez la route en `/`, puis écrivez le squelette du site dans `templates/base.html.twig`. Pour voir la page, reprenez le [Dockerfile](../../Dockerfile), [.dockerignore](../../.dockerignore) et le service `app` de [compose.yaml](../../compose.yaml).

**Expliqué dans** : [Nv1, le routage](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/03-routage.md), [les contrôleurs](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/04-controleurs.md) et [Twig](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/05-twig.md).

**Testez-vous** : quel fichier PHP reçoit toutes les requêtes, et pourquoi lui seul ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/01-http-et-requete.md)

### Étape 5 : sortir les règles du contrôleur

Écrivez à la main une classe dans `src/`, puis demandez-la dans un constructeur ou dans une action. Symfony la crée pour vous.

```bash
php bin/console debug:autowiring Slugger
php bin/console lint:container
```

La première commande montre ce qui peut être injecté, la seconde vérifie que tout ce qui est demandé existe.

**Expliqué dans** : [Nv2, les services](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/01-services.md), [l'injection de dépendances](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/02-injection-de-dependances.md) et [la configuration](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/04-configuration.md).

**Testez-vous** : pourquoi un service ne doit-il rien garder entre deux appels ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/01-services.md#le-service-ne-garde-rien-entre-deux-appels)

### Étape 6 : décrire les données

```bash
php bin/console make:entity Genre --field=name:string:50 --field=slug:string:60 -n
php bin/console make:entity Book --field=title:string:150 --field=publishedAt:datetime_immutable --relation=genre:ManyToOne:Genre -n
php bin/console doctrine:schema:validate --skip-sync
```

Relisez ensuite les classes produites. Ajoutez les index uniques, choisissez ce qui se passe à la suppression, et retirez les collections et les mutateurs dont vous n'avez pas besoin.

**Expliqué dans** : [Nv3, l'ORM et les entités](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/01-orm-et-entites.md), puis [la fiche 1](01-relations-entre-entites.md) de ce niveau.

**Testez-vous** : de quel côté d'une relation se trouve la colonne ? [Réponse](01-relations-entre-entites.md#onetomany--les-commentaires-vus-de-larticle)

### Étape 7 : créer les tables

```bash
symfony console make:migration
symfony console doctrine:migrations:migrate
symfony console doctrine:schema:validate
```

**Lisez le fichier généré avant de le jouer.** C'est du SQL qui sera exécuté sur toutes les bases du projet. La dernière commande doit afficher deux fois `[OK]`.

**Expliqué dans** : [Nv3, les migrations](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/03-migrations.md).

**Testez-vous** : pourquoi ne pas utiliser `doctrine:schema:update` ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/03-migrations.md#pourquoi-pas-doctrineschemaupdate)

### Étape 8 : remplir la base

Écrivez quelques objets dans `src/DataFixtures/AppFixtures.php`, créé par la recette, puis :

```bash
symfony console doctrine:fixtures:load
```

**Cette commande vide la base avant de la remplir.** Elle demande confirmation.

**Expliqué dans** : [la fiche 2](02-fixtures.md).

**Testez-vous** : qu'est-ce qui empêche cette commande d'effacer la base de production ? Et qu'est-ce qui ne l'empêche pas ? [Réponse](02-fixtures.md#pourquoi-la-commande-nexiste-pas-en-production)

### Étape 9 : écrire la liste

Aucune commande ne fait ce travail : c'est votre métier. Écrivez la requête dans le dépôt, puis vérifiez dans l'ordre les filtres, le tri, la limite, et le nombre de requêtes dans la barre de debug.

```bash
symfony console dbal:run-sql "SELECT COUNT(*) FROM book"
```

**Expliqué dans** : [Nv3, le dépôt](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/04-entity-manager-et-repository.md#le-dépôt), puis les fiches [3](03-probleme-n-plus-un.md), [4](04-pagination.md), [5](05-filtres-dans-l-url.md) et [6](06-recherche-slug-et-dates.md).

**Testez-vous** : votre page lance 6 requêtes avec 2 livres. Combien doit-elle en lancer avec 10 ? [Réponse](03-probleme-n-plus-un.md#le-test-qui-garde-la-correction)

### Étape 10 : recevoir une saisie

```bash
php bin/console make:form BookType Book -n
php bin/console debug:form 'App\Form\BookType'
```

Ajoutez les contraintes de validation, puis les deux réponses à un envoi : 303 si tout est bon, 422 sinon. Si l'entité refuse d'être incomplète, donnez au formulaire un objet de saisie à part, comme [CommentData](../../src/Blog/CommentData.php).

**Expliqué dans** : [Nv3, validation, CSRF et échappement](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/06-validation-et-csrf.md), puis tout le niveau 4, en commençant par [le cycle de vie d'un formulaire](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/01-cycle-de-vie-dun-formulaire.md).

**Testez-vous** : pourquoi rediriger après un envoi réussi, au lieu d'afficher la page ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/05-crud-genere.md#postredirectget-avec-un-303)

### Étape 11 : écrire les tests

```bash
php bin/console make:test WebTestCase 'Controller\HomeControllerTest' -n
php bin/phpunit
```

Le test créé cherche le titre `Hello World` : il échoue tant que vous n'y avez pas mis ce que votre page affiche. Pour tester avec une base, ajoutez d'abord les deux lignes `DATABASE_URL` de [phpunit.dist.xml](../../phpunit.dist.xml), qui imposent SQLite.

Écrivez le test avant le code quand vous le pouvez, et voyez-le échouer. Un test qu'on n'a jamais vu échouer ne prouve rien.

**Expliqué dans** : [Nv1, les tests](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/07-tests.md), [Nv2, tests unitaires et doublures](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/07-tests-unitaires-et-doublures.md) et [Nv3, les tests avec une base](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/07-tests-avec-base-de-donnees.md).

**Testez-vous** : que ne prouve pas un test qui passe sur SQLite ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/07-tests-avec-base-de-donnees.md#ce-que-sqlite-ne-prouve-pas)

### Étape 12 : finir et vérifier

Créez les [pages d'erreur](07-pages-derreur.md), puis copiez [la CI de ce projet](../../.github/workflows/ci.yml) et adaptez-la. Donnez un nom et une description au paquet, sans quoi la validation stricte échoue. Lancez enfin les mêmes contrôles qu'elle :

```bash
composer config name moi/mon-site
composer config description 'Mon premier site Symfony'
composer update --lock
composer validate --strict
composer audit
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console lint:container
php bin/console doctrine:schema:validate --skip-sync
php bin/phpunit
```

`composer update --lock` met à jour l'empreinte de `composer.json` dans `composer.lock`, sans changer les versions.

**Expliqué dans** : [la fiche 7](07-pages-derreur.md), [ci-cd.md](../ci-cd.md) et [docker.md](../docker.md).

**Testez-vous** : quelle page voit un visiteur quand la base est arrêtée ? Et vous, en `dev` ? [Réponse](07-pages-derreur.md#la-page-de-debug-cache-votre-page)

## Commandes officielles utilisées

Celles des douze étapes. En cas d'oubli, trois commandes retrouvent toutes les autres :

```bash
php bin/console list make
php bin/console list doctrine
php bin/console make:entity --help
```

### Ce que le palier ne couvre pas

Le site obtenu fonctionne. Il n'est pas prêt pour des inconnus. Voici ce qui manque, et où cela arrive :

| Sujet | Niveau |
|---|---|
| Comptes, connexion, rôles, espace d'administration | Junior-Nv1 |
| PHPStan, PHP-CS-Fixer, couverture de code, PostgreSQL pour les tests de la CI | Junior-Nv1 |
| Une interface qui change sans recharger la page, avec Stimulus et Turbo | Junior-Nv2 |
| Les emails et les tâches de fond, avec Mailer et Messenger | Junior-Nv3 |
| L'envoi de fichiers, les commandes sur mesure et les tâches planifiées avec Scheduler | Junior-Nv4 |
| Une API REST | Junior-Nv5 |
| Une API avec API Platform et des jetons JWT | Junior++Nv1 |
| Les services externes, le cache et la limite du nombre d'envois | Junior++Nv2 |
| Les processus à plusieurs états, avec Workflow | Junior++Nv3 |
| Le temps réel, avec Mercure | Junior++Nv4 |
| L'image de production, les journaux, les mesures et la surveillance | Junior++Nv5 |

Le niveau suivant est donc l'espace membre : savoir **qui** est connecté, et ce que cette personne a le droit de faire.

## À retenir

- L'ordre compte : projet, base, page, entités, migration, données, liste, formulaire, tests, erreurs, CI.
- Les commandes `make:*` donnent un point de départ. Tout ce qu'elles écrivent est à relire.
- Lisez chaque migration avant de la jouer, et chaque commande avant de la lancer sur une vraie base.
- Mesurez les requêtes, et gardez la mesure dans un test.
- Un projet est fini quand ses contrôles passent ailleurs que sur votre machine.
