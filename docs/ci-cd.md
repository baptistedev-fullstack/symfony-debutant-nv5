# CI/CD

## L'essentiel

L'**intégration continue**, ou CI, vérifie automatiquement chaque changement sur une machine propre. Elle attrape ce qui marche « seulement chez moi ». Le **déploiement continu**, ou CD, publie ensuite le résultat : ce niveau n'en a pas.

**GitHub Actions** exécute un **workflow** décrit dans [.github/workflows/ci.yml](../.github/workflows/ci.yml).

| Terme | Sens |
|---|---|
| Workflow | Le fichier complet, déclenché par un événement |
| Job | Un groupe d'étapes, sur sa propre machine |
| Étape | Une commande, ou une action |
| Action | Un morceau de CI réutilisable, publié par d'autres |
| Runner | La machine temporaire qui exécute un job |

## Ce qui a changé depuis Debutant-Nv4

Le job `quality` est identique, sauf l'étape « Repérer le cache Composer », qui [ne masque plus un échec](#le-détail-du-cache). Dans le job `docker`, les étapes propres à la soirée laissent la place à celles du blog :

| Étape | Debutant-Nv4 | Ici | Pourquoi |
|---|---|---|---|
| Données | Aucune | « Charger les fixtures dans PostgreSQL » | Vérifier les pages sur un contenu connu |
| Contrôle du site | `/` et `Soirée Symfony` | « Vérifier le site contre PostgreSQL », un script | Envoyer les valeurs que SQLite accepte et que PostgreSQL refuse |
| Tests et base | | « Vérifier que les tests n'ont pas touché PostgreSQL » | Prouver que les tests sont bien restés sur SQLite |
| Concurrence | Trois étapes | Aucune | Rien n'est en nombre limité dans un blog |

## Les premières lignes

```yaml
name: CI
```

Le nom affiché dans l'onglet **Actions** de GitHub.

```yaml
on:
  push:
    branches: [main]
  pull_request:
```

Les déclencheurs : un `push` sur `main`, ou toute pull request. Une branche seule ne déclenche rien tant qu'elle n'a pas de pull request.

```yaml
permissions:
  contents: read
```

GitHub donne à chaque workflow un jeton, le `GITHUB_TOKEN`, pour agir sur le dépôt. Cette ligne le limite à la lecture du code, le seul droit nécessaire ici. C'est le **principe du moindre privilège** : si une action utilisée était compromise, elle ne pourrait ni pousser de code, ni modifier une release avec ce jeton.

## L'épinglage des actions par SHA

Chaque action est écrite ainsi :

```yaml
- uses: actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1 # v7.0.1
```

Le long nombre est le **SHA complet** d'un commit de l'action, et le commentaire rappelle la version à laquelle il correspond.

Il serait plus court d'écrire `actions/checkout@v7`, mais un tag n'est qu'une étiquette : son propriétaire, ou un attaquant qui a pris le contrôle du dépôt de l'action, peut le déplacer vers un autre code. La CI exécuterait ce nouveau code sans que rien ne change dans ce dépôt.

Un SHA est une empreinte du contenu : il ne peut pas désigner un autre code. Ce qui a été vérifié est donc ce qui s'exécute, à chaque fois.

Le prix à payer : les mises à jour ne sont pas automatiques, et il faut changer le SHA avec son commentaire.

## `persist-credentials: false`

```yaml
- uses: actions/checkout@3d3c42e5aac5ba805825da76410c181273ba90b1 # v7.0.1
  with:
    persist-credentials: false
```

Par défaut, `actions/checkout` récupère le code **et** garde le `GITHUB_TOKEN` pour que les étapes suivantes puissent lancer `git fetch` ou `git push`. Depuis la version 6, le jeton n'est plus écrit directement dans `.git/config` : il est rangé dans un fichier à part, sous `$RUNNER_TEMP`, le dossier temporaire du runner, et la configuration Git locale du dépôt pointe vers ce fichier. Le jeton reste quand même sur le disque pendant tout le job : toute étape lancée ensuite peut le lire, y compris un script d'une dépendance installée par `composer install`.

Aucune étape de ce workflow n'a besoin de Git après le `checkout`. `persist-credentials: false` fait donc récupérer le code sans laisser le jeton derrière. Même limité à la lecture par `permissions`, un jeton qu'on ne laisse pas traîner ne peut pas fuiter.

Les deux jobs utilisent la même option, pour la même raison : aucun n'a besoin du jeton après le `checkout`.

## Le job `quality`

Il vérifie le code directement sur un runner Ubuntu 24.04, sans Docker et **sans PostgreSQL**.

```yaml
quality:
  runs-on: ubuntu-24.04
  timeout-minutes: 10
```

`ubuntu-24.04` est une version nommée : contrairement à `ubuntu-latest`, elle ne change pas sans un changement dans ce dépôt. `timeout-minutes: 10` arrête le job au bout de 10 minutes. Sans cette ligne, GitHub attend jusqu'à 6 heures : une étape bloquée consommerait du temps de calcul pour rien. Les deux jobs ont ces deux réglages.

| Étape | Ce qu'elle fait | Si elle échoue |
|---|---|---|
| `actions/checkout` | Récupère le code du dépôt, sans garder le jeton | Problème de GitHub ou d'accès |
| Installer PHP | Installe PHP 8.5, les extensions `intl` et `pdo_sqlite`, et Composer | Version ou extension indisponible |
| Repérer le cache Composer | Trouve le dossier de cache de Composer | Composer n'est pas utilisable |
| Restaurer le cache Composer | Récupère les paquets déjà téléchargés | N'échoue pas en cas d'absence de cache |
| Valider composer.json | Lance `composer validate --strict` | `composer.json` invalide, ou `composer.lock` pas à jour |
| Installer les dépendances | Lance `composer install` | Paquet introuvable ou version de PHP trop ancienne |
| Linter la configuration YAML | Lance `lint:yaml config` | Erreur de syntaxe YAML dans `config/` |
| Linter les templates Twig | Lance `lint:twig templates` | Erreur de syntaxe dans un template |
| Linter le conteneur | Lance `lint:container` | Une valeur injectée dans un service n'a pas le bon type |
| Valider le mapping Doctrine | Lance `doctrine:schema:validate --skip-sync` | Un attribut `#[ORM\...]` incohérent |
| Lancer les tests | Lance `php bin/phpunit`, sur SQLite | Un test échoue |
| Auditer les dépendances | Lance `composer audit` | Une faille connue touche un paquet installé |

Un **linter** vérifie la forme d'un fichier sans l'exécuter. Il est rapide et donne l'endroit exact de l'erreur.

### Valider le mapping sans base

```yaml
- name: Valider le mapping Doctrine
  run: php bin/console doctrine:schema:validate --skip-sync
```

`doctrine:schema:validate` fait deux vérifications. La première, `Mapping`, contrôle que les attributs des entités sont cohérents entre eux : un type inconnu, une relation vers une classe absente. La seconde, `Database`, compare le mapping à la base réelle. `--skip-sync` saute la seconde :

```text
Mapping
-------
 [OK] The mapping files are correct.

Database
--------
 [SKIPPED] The database was not checked for synchronicity.
```

Cette commande tourne sans aucune base grâce à `serverVersion=16` dans `DATABASE_URL` : Doctrine connaît le moteur sans s'y connecter. Sans `serverVersion`, elle échouerait sur `Connection refused`, comme le montre [la fiche sur la connexion](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/02-connexion-et-postgresql.md#serverversion--pourquoi-le-donner) de Debutant-Nv3.

### Pourquoi `pdo_sqlite`

Les tests imposent SQLite, voir [la fiche sur les tests](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/07-tests-avec-base-de-donnees.md) de Debutant-Nv3. L'extension est souvent déjà présente sur les runners, mais la demander explicitement rend le besoin visible et évite une surprise si l'image du runner change.

### Le détail du cache

Télécharger les paquets à chaque exécution serait lent. Trois morceaux coopèrent :

```yaml
- name: Repérer le cache Composer
  id: composer-cache
  run: |
    dir=$(composer config cache-files-dir)
    echo "dir=$dir" >> "$GITHUB_OUTPUT"
```

La commande demande à Composer où est son cache, et l'écrit dans `$GITHUB_OUTPUT`, le fichier spécial qui transmet une valeur aux étapes suivantes. L'`id` permet de la relire avec `steps.composer-cache.outputs.dir`.

Les deux lignes sont nécessaires. Écrite en une seule, `echo "dir=$(composer ...)"`, l'étape rendrait le résultat d'`echo`, qui réussit toujours, même si Composer échoue. Avec une affectation seule, l'échec de Composer est celui de la ligne, et l'étape s'arrête.

```yaml
key: composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}
restore-keys: composer-${{ runner.os }}-
```

La **clé** contient une empreinte de `composer.lock` : quand les dépendances changent, la clé change. `restore-keys` permet de partir d'un cache proche si la clé exacte n'existe pas.

### L'installation de PHP

`php-version: '8.5'` prend la dernière version disponible de cette branche. `extensions: intl, pdo_sqlite` et `tools: composer` ajoutent ce qui manque au runner. `coverage: none` désactive l'outil de couverture de code : PHP démarre plus vite. `composer install` échouerait avec une version de PHP inférieure à 8.5.12, le minimum fixé par [composer.json](../composer.json).

## Le job `docker`

Il vérifie que le site marche vraiment, dans les conteneurs décrits par [Dockerfile](../Dockerfile), [compose.yaml](../compose.yaml) et [compose.override.yaml](../compose.override.yaml), **avec PostgreSQL**. Les deux jobs tournent en parallèle, sur des machines séparées.

| Étape | Ce qu'elle fait | Si elle échoue |
|---|---|---|
| `actions/checkout` | Récupère le code du dépôt, sans garder le jeton | Problème de GitHub ou d'accès |
| Démarrer les conteneurs | Construit l'image, lance `app` et `database`, attend que les deux soient prêts | Erreur dans le `Dockerfile`, ou PostgreSQL ne démarre pas |
| Appliquer les migrations | Joue les migrations sur la base neuve | SQL de migration invalide pour PostgreSQL |
| Vérifier le schéma contre PostgreSQL | Lance `doctrine:schema:validate` puis `doctrine:migrations:up-to-date` | Une migration manque ou ne correspond pas à l'entité |
| Charger les fixtures dans PostgreSQL | **Vide la base**, puis la remplit avec les données d'exemple | Une donnée refusée par PostgreSQL, ou une table absente |
| Vérifier le site contre PostgreSQL | Lance [tests/verifier-postgresql.sh](../tests/verifier-postgresql.sh) | Une page plante, ou une valeur bizarre donne une 500 |
| Lancer les tests dans le conteneur | Lance PHPUnit dans le conteneur `app`, sur SQLite | Différence entre l'image et le runner, ou tests sur la mauvaise base |
| Vérifier que les tests n'ont pas touché PostgreSQL | Compte les lignes de `article` | Les tests ont écrit dans la vraie base |
| Afficher les journaux en cas d'échec | Affiche les journaux des conteneurs, seulement si une étape a échoué | Sans effet sur le code |
| Arrêter les conteneurs | Supprime conteneurs et volumes | Sans effet sur le code |

Les explications de Docker se trouvent dans [docker.md](docker.md).

### Le démarrage avec `--wait`

```bash
docker compose up -d --build --wait
```

`--wait` ne rend la main que lorsque les services sont prêts, au sens de leur healthcheck. Sans lui, l'étape suivante lancerait la migration alors que PostgreSQL s'initialise encore, et échouerait au hasard. [docker.md](docker.md#les-deux-healthchecks-et-le-démarrage) décrit les deux healthchecks.

### La migration et le schéma

```bash
docker compose exec -T app php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec -T app php bin/console doctrine:schema:validate
docker compose exec -T app php bin/console doctrine:migrations:up-to-date
```

C'est la seule vérification de la migration dans tout le projet. La base est neuve : `migrate` joue donc toute l'histoire du schéma, comme le ferait une nouvelle installation. `--no-interaction` répond oui à la confirmation.

Ensuite, `doctrine:schema:validate`, cette fois **sans** `--skip-sync`, compare les tables créées par la migration au mapping des entités. Si quelqu'un modifiait `Article` sans générer de migration, la table et l'entité ne correspondraient plus, et cette commande échouerait. `doctrine:migrations:up-to-date` confirme enfin qu'aucune migration n'est restée en attente.

`exec` lance une commande dans le conteneur démarré. `-T` désactive le terminal interactif, qui n'existe pas en CI. Dans le conteneur, `DATABASE_URL` désigne le service `database` : ces commandes parlent bien à PostgreSQL.

### Les fixtures

```bash
docker compose exec -T app php bin/console doctrine:fixtures:load --no-interaction
```

Cette commande **vide la base** avant de la remplir. `--no-interaction` supprime la confirmation, ce qui est sans danger ici : la base vient d'être créée et disparaîtra à la fin du job. Les données sont [fixes](formations/02-fixtures.md#des-données-fixes-pas-au-hasard), les étapes suivantes peuvent donc attendre des nombres exacts.

### Le site contre PostgreSQL

```bash
bash tests/verifier-postgresql.sh http://localhost:8080
```

Les tests de PHPUnit tournent sur SQLite, qui accepte presque tout. Ce script parle au vrai site, branché sur PostgreSQL, en trois parties :

| Partie | Ce qui est envoyé | Ce qui est exigé |
|---|---|---|
| Textes des pages | `/`, `/?page=3`, `/?q=ete`, `/?q=ÉTÉ`, `/_error/404`, un filtre combiné | Le bon statut, et un texte précis comme `24 articles`, et 10 articles affichés en page 1 |
| Valeurs étranges | UTF-8 invalide, octet nul, date zéro, an 1, page au maximum d'un entier, slug de 171 caractères | 404 exactement |
| Commentaires | Un commentaire valide, un avec un octet nul, un en UTF-8 invalide | 303 puis le commentaire affiché, et 422 pour les deux autres |

Il s'arrête au premier écart, avec la valeur attendue et la valeur reçue. Un site qui ne répond pas est aussi un échec.

**Ce qu'il prouve.** Sur ces valeurs, le site ne répond pas par une 500 avec PostgreSQL. La recherche sans accent fonctionne avec ce moteur. Un commentaire passe du formulaire à la base, puis à la page.

**Ce qu'il ne prouve pas.**

- Que chaque contrôle du code est nécessaire. Plusieurs protections se recouvrent : retirer l'expression régulière d'un slug laisserait par exemple une 404, donnée par la recherche dans les menus. Le script surveille le résultat, pas la cause.
- Que d'autres valeurs ne posent pas problème. Il n'essaie que celles de sa liste.
- Que le site tient la charge ou résiste aux envois simultanés. Les requêtes partent une par une.

Il envoie ses commentaires sans navigateur, avec le jeton fixe `csrf-token` et un en-tête `Origin` : c'est la [protection sans état](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/06-validation-et-csrf.md#le-jeton-du-formulaire--sans-état) des formulaires. Il **ajoute un commentaire** à un article à chaque exécution. Ne le lancez que sur une base d'essai.

Les options de `curl` qu'il utilise pour attendre le site :

| Option | Rôle |
|---|---|
| `--retry 10` | Réessayer jusqu'à 10 fois |
| `--retry-delay 2` | Attendre 2 secondes entre deux essais |
| `--retry-all-errors` | Réessayer quelle que soit l'erreur, dont une réponse vide |
| `--max-time 10` | Abandonner un essai qui dure plus de 10 secondes |

Le healthcheck de `app` interroge le port d'administration du serveur, pas le site : il ne garantit pas que la première page réponde. Ces nouvelles tentatives couvrent cet écart.

### Les tests dans le conteneur

```bash
docker compose exec -T app php bin/phpunit
```

Les mêmes tests que dans `quality`, mais dans l'image, avec PHP sans `php.ini` et une vraie variable d'environnement, `DATABASE_URL`, qui désigne PostgreSQL. [phpunit.dist.xml](../phpunit.dist.xml) la remplace. `DatabaseConfigTest` échouerait si les tests tournaient sur PostgreSQL : [la fiche sur les tests](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/07-tests-avec-base-de-donnees.md) de Debutant-Nv3 raconte pourquoi ce garde-fou existe.

### Les tests n'ont pas touché PostgreSQL

```yaml
- name: Vérifier que les tests n'ont pas touché PostgreSQL
  run: |
    count=$(docker compose exec -T database psql -U app -d app -tA -c 'SELECT count(*) FROM article')
    test "$count" = "25"
```

Chaque test qui utilise la base supprime et recrée les tables. S'ils s'étaient trompés de base, les 25 articles des fixtures auraient disparu. Cette étape vient donc **après** les tests : elle regarde PostgreSQL directement, sans passer par Symfony. `-tA` fait afficher à `psql` le nombre seul, sans en-tête ni cadre.

### Les deux dernières étapes

```yaml
- name: Afficher les journaux en cas d'échec
  if: failure()
  run: docker compose logs --no-color
```

Après une étape en échec, les suivantes sont normalement ignorées. `if: failure()` fait l'inverse : l'étape ne s'exécute **que** si une précédente a échoué. Elle vient avant l'arrêt, qui supprimerait les journaux avec les conteneurs. Elle n'efface pas l'échec : le job reste rouge.

```yaml
- name: Arrêter les conteneurs
  if: always()
  run: docker compose down -v
```

`if: always()` fait exécuter cette étape quoi qu'il arrive, pour que le nettoyage ait lieu.

## Pourquoi `quality` et `docker` n'utilisent pas la même base

| | Job `quality` | Job `docker` |
|---|---|---|
| Base pour les tests | SQLite | SQLite |
| Base pour l'application | Aucune | PostgreSQL 16 |
| Ce qu'il prouve | Le code, la configuration et les tests, vite | La migration, le schéma, les fixtures et les pages, sur le vrai moteur |

Les deux jobs lancent les tests sur SQLite : c'est ce que veut [phpunit.dist.xml](../phpunit.dist.xml), partout. Ils diffèrent par ce qui tourne **autour** des tests.

`quality` n'a pas de PostgreSQL. Il reste rapide et simple, et vérifie tout ce qui peut l'être sans base, mapping compris grâce à `--skip-sync`.

`docker` démarre PostgreSQL parce que c'est le seul moyen de vérifier ce que SQLite ne peut pas prouver : que la migration, écrite en SQL PostgreSQL, s'applique, que les tables obtenues correspondent aux entités, et que le site résiste aux valeurs que ce moteur refuse.

Un service PostgreSQL dans `quality`, pour faire tourner les tests eux-mêmes sur PostgreSQL, arrive au palier Junior.

## Lire un échec

1. Sur GitHub, ouvrez l'onglet **Actions**, ou le lien **Details** de la pull request.
2. Ouvrez le job en rouge, `quality` ou `docker`.
3. Dépliez l'étape en rouge : c'est la première qui a échoué. Les suivantes sont ignorées ou sans intérêt.
4. Lisez la fin de son journal, puis remontez jusqu'à la première erreur.
5. Reproduisez la commande sur votre machine.

| Étape en échec | Commande à relancer en local |
|---|---|
| Valider composer.json | `composer validate --strict` |
| Linter la configuration YAML | `php bin/console lint:yaml config` |
| Linter les templates Twig | `php bin/console lint:twig templates` |
| Linter le conteneur | `php bin/console lint:container` |
| Valider le mapping Doctrine | `php bin/console doctrine:schema:validate --skip-sync` |
| Lancer les tests | `php bin/phpunit` |
| Auditer les dépendances | `composer audit` |
| Démarrer les conteneurs | `docker compose up -d --build --wait` |
| Appliquer les migrations | `docker compose exec app php bin/console doctrine:migrations:migrate` |
| Vérifier le schéma contre PostgreSQL | `docker compose exec app php bin/console doctrine:schema:validate` |
| Charger les fixtures dans PostgreSQL | `docker compose exec app php bin/console doctrine:fixtures:load`, qui **vide la base** |
| Vérifier le site contre PostgreSQL | `bash tests/verifier-postgresql.sh http://localhost:8080`, qui ajoute un commentaire |
| Lancer les tests dans le conteneur | `docker compose exec app php bin/phpunit` |

Si `Lancer les tests` passe mais que le test du conteneur échoue, ou l'inverse, la différence vient de l'environnement : le volume `/app/vendor` périmé, ou une variable d'environnement du conteneur.

## Ce qui viendra plus tard

Ce niveau vérifie le code, sans rien publier. Une base de données dans le job `quality` et la couverture de code arrivent au palier Junior, et la publication d'une image au palier Junior++.
