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

Il faut sur votre machine ce que liste [le README](../../README.md#prérequis) : Docker, PHP 8.5.12 ou plus avec `intl`, `pdo_sqlite` et `pdo_pgsql`, Composer et la Symfony CLI. Cette dernière est facultative pour lire le mini-blog, mais obligatoire ici. Ajoutez Git et un compte GitHub pour la dernière étape.

Les commandes `make:*` posent des questions quand on les lance sans options. Les versions ci-dessous donnent toutes les réponses, et `-n` supprime les questions. La commande prévient alors qu'elle est faite pour être interactive : c'est un simple avertissement.

Deux façons de lancer la console reviennent dans cette fiche :

- `php bin/console` pour ce qui ne touche pas la base ;
- `symfony console` pour ce qui s'y connecte, parce qu'elle trouve seule le port choisi par Docker.

### Étape 1 : créer le projet

```bash
symfony new mon-site --version=8.2
cd mon-site
git branch -M main
git switch -c feat/premiere-page
```

Lancez ces commandes hors du dossier d'un autre projet. Vous obtenez un squelette minimal et un dépôt Git avec un premier commit. Selon son réglage, Git nomme la première branche `master` ou `main` : `git branch -M main` impose `main`, le nom qu'attend la suite. La seconde branche évite de travailler sur `main`.

**Expliqué dans** : [Nv1, Composer et Flex](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md) et [Nv1, Git](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/08-git.md#créer-une-branche).

**Testez-vous** : que contient `composer.lock` que `composer.json` ne contient pas ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md#composerjson-contre-composerlock)

### Étape 2 : ajouter les paquets

```bash
composer config extra.symfony.docker true
composer require symfony/twig-bundle symfony/asset symfony/orm-pack symfony/form symfony/validator symfony/security-csrf symfony/string symfony/clock
composer require --dev symfony/test-pack symfony/maker-bundle symfony/profiler-pack orm-fixtures
```

La première ligne autorise les recettes à écrire les fichiers de Docker Compose sans poser la question. Les deux autres installent les paquets de ce palier, et leurs recettes créent la configuration.

Enregistrez le résultat :

```bash
git add .
git commit -m "feat: installe les paquets"
```

**Refaites ces deux commandes à la fin de chaque étape**, avec un message qui la décrit. `git status` montre avant ce qui va entrer dans le commit.

**Expliqué dans** : [Nv1, les recettes](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md#les-recettes-et-symfonylock), et la liste commentée de [versions.md](../versions.md).

**Testez-vous** : pourquoi certains paquets sont-ils installés avec `--dev` ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/02-composer-et-flex.md#composerjson)

### Étape 3 : démarrer la base

Deux fichiers sont à corriger **avant** toute commande qui touche la base :

1. Dans `compose.override.yaml`, la recette écrit le port `"5432"`, ouvert à tout votre réseau. Remplacez-le par `"127.0.0.1::5432"`, comme dans [celui de ce projet](../../compose.override.yaml).
2. Dans `.env`, remplacez `127.0.0.1:5432` par `127.0.0.1:65432` dans la ligne `DATABASE_URL` active, celle qui n'a pas de `#`. Le port 5432 est peut-être celui d'un autre projet, avec le même utilisateur et le même mot de passe : un `php bin/console doctrine:fixtures:load` lancé par habitude viderait **sa** base. Sur 65432, rien n'écoute, et la commande échoue sans dégât. Voir [docker.md](../docker.md#le-port-65432-de-env).

Puis :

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

La commande crée un contrôleur, avec la route `/home`, et son template. Changez la route en `/`, puis écrivez le squelette du site dans `templates/base.html.twig`.

Pour voir la page, reprenez trois choses de ce projet :

- le [Dockerfile](../../Dockerfile) et [.dockerignore](../../.dockerignore), tels quels ;
- dans [compose.yaml](../../compose.yaml), le service `app`, à placer sous `services:` ;
- dans le même fichier, les deux lignes `caddy_data:` et `caddy_config:`, à placer sous `volumes:`, à la fin. Sans elles, Docker Compose refuse le fichier : `service "app" refers to undefined volume caddy_data`.

Le site utilise le même port que le mini-blog, 8080. Si le mini-blog tourne, arrêtez-le d'abord avec `docker compose down`, **dans son dossier**. Puis, dans `mon-site` :

```bash
docker compose up -d --build --wait
```

La page est sur <http://localhost:8080>.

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

Relisez ensuite les classes produites. Ajoutez les index uniques, choisissez ce qui se passe à la suppression, et retirez les collections et les mutateurs dont vous n'avez pas besoin. `Book` contient une date : reprenez aussi la méthode `boot()` de [Kernel.php](../../src/Kernel.php), qui fixe le fuseau de PHP, voir [la fiche 6](06-recherche-slug-et-dates.md#à-la-relecture-le-fuseau-de-php).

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

**Cette commande vide la base avant de la remplir.** Elle demande confirmation : répondez `yes`. Lancez-la avec `symfony console`, qui trouve la base de **ce** projet. Vérifiez aussi que `.env` contient bien le port `65432` de [l'étape 3](#étape-3--démarrer-la-base) : il protège vos autres bases le jour où vous taperez `php bin/console` à la place. Les raisons sont dans [docker.md](../docker.md#le-port-65432-de-env).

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

Le test créé cherche le titre `Hello World` : il échoue tant que vous n'y avez pas mis ce que votre page affiche.

Pour tester avec une base, il faut deux choses de plus :

1. Les deux lignes `DATABASE_URL` de [phpunit.dist.xml](../../phpunit.dist.xml), `<server>` et `<env>`, qui imposent SQLite.
2. Des tables. La base SQLite est vide, et la migration est écrite pour PostgreSQL. Copiez [ResetDatabaseTrait](../../tests/ResetDatabaseTrait.php) dans `tests/`, et appelez `$this->resetDatabase()` dans `setUp()`, après `createClient()` ou `bootKernel()`. Sans lui, le test échoue avec `no such table`.

Écrivez le test avant le code quand vous le pouvez, et voyez-le échouer. Un test qu'on n'a jamais vu échouer ne prouve rien.

**Expliqué dans** : [Nv1, les tests](https://github.com/baptistedev-fullstack/symfony-debutant-nv1/blob/main/docs/formations/07-tests.md), [Nv2, tests unitaires et doublures](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/07-tests-unitaires-et-doublures.md) et [Nv3, les tests avec une base](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/07-tests-avec-base-de-donnees.md).

**Testez-vous** : que ne prouve pas un test qui passe sur SQLite ? [Réponse](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/07-tests-avec-base-de-donnees.md#ce-que-sqlite-ne-prouve-pas)

### Étape 12 : finir et vérifier

Créez les [pages d'erreur](07-pages-derreur.md), puis copiez [la CI de ce projet](../../.github/workflows/ci.yml) au même endroit, `.github/workflows/ci.yml`. Le job `quality` convient tel quel. Le job `docker` contient trois étapes propres au blog, ou qui en dépendent :

| Étape | À faire |
|---|---|
| « Vérifier le site contre PostgreSQL » | Remplacer. `tests/verifier-postgresql.sh` cherche les articles du blog : il échouerait chez vous. Commencez par la commande ci-dessous |
| « Vérifier que les tests n'ont pas touché PostgreSQL » | Remplacer `article` par `book`, et `25` par le nombre de livres de vos fixtures |
| « Charger les fixtures dans PostgreSQL » | Garder, si vous avez écrit des fixtures à l'étape 8. Sinon, la retirer, avec le compte des livres |

```yaml
      - name: Vérifier que la page d'accueil répond
        run: curl --fail --silent --show-error --retry 10 --retry-delay 2 --retry-all-errors --max-time 10 -o /dev/null http://localhost:8080/
```

Donnez un nom et une description au paquet, sans quoi la validation stricte échoue. Lancez enfin les mêmes contrôles que la CI :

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

Faites un dernier commit. Il reste à envoyer le projet sur GitHub, car la CI ne tourne que là-bas :

```bash
git add .
git commit -m "ci: vérifie le projet à chaque changement"
gh auth login
gh repo create mon-site --private --source=. --remote=origin
git push -u origin main
git push -u origin feat/premiere-page
gh pr create --base main --fill
```

`gh` est l'[outil en ligne de commande de GitHub](https://cli.github.com). À la connexion, choisissez HTTPS et acceptez qu'il serve aussi à Git : il obtient ainsi le droit d'envoyer un fichier de workflow. Si GitHub refuse l'envoi en parlant du droit `workflow`, lancez `gh auth refresh -s workflow`. Sans `gh`, créez sur le site un dépôt **vide**, sans README, reliez-le avec `git remote add origin` suivi de son adresse, lancez les deux `git push`, puis ouvrez la pull request depuis la page du dépôt.

`main` part en premier : elle devient la branche par défaut, et la pull request a besoin d'elle pour comparer. C'est l'ouverture de la pull request qui lance la CI : suivez-la dans l'onglet **Checks** de la pull request. Fusionnez quand les deux jobs sont verts.

**Expliqué dans** : [la fiche 7](07-pages-derreur.md), [ci-cd.md](../ci-cd.md) et [docker.md](../docker.md).

**Testez-vous** : quelle page voit un visiteur quand la base est arrêtée ? Et vous, en `dev` ? [Réponse](07-pages-derreur.md#la-page-de-debug-cache-votre-page)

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
| Choisir et défendre une architecture : hexagonale, CQRS, DDD, microservices, plusieurs clients sur une même application | Senior-Nv1 à Senior-Nv5 |

Le niveau suivant est donc l'espace membre : savoir **qui** est connecté, et ce que cette personne a le droit de faire.

## Commandes officielles utilisées

Celles des douze étapes. En cas d'oubli, trois commandes retrouvent toutes les autres :

```bash
php bin/console list make
php bin/console list doctrine
php bin/console make:entity --help
```

## À retenir

- L'ordre compte : projet, paquets, base, page, entités, migration, données, liste, formulaire, tests, erreurs, CI.
- Les commandes `make:*` donnent un point de départ. Tout ce qu'elles écrivent est à relire.
- Lisez chaque migration avant de la jouer, et chaque commande avant de la lancer sur une vraie base.
- Mesurez les requêtes, et gardez la mesure dans un test.
- Un projet est fini quand ses contrôles passent ailleurs que sur votre machine.
