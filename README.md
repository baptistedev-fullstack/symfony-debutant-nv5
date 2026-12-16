# Symfony Debutant Nv5 : mini-blog

Cinquième niveau du parcours de formation Symfony, et dernier du palier Debutant. Le projet est un petit blog : une liste d'articles paginée, avec des filtres et une recherche, une page par article, et des commentaires que chacun peut publier.

Le but n'est pas le blog lui-même, mais de comprendre comment une application Symfony **relie et affiche beaucoup de données** : les relations entre entités, le nombre de requêtes d'une page, la pagination et les filtres dans l'adresse. La dernière fiche fait le bilan des cinq niveaux, en douze étapes pour construire un site de zéro.

Ce dépôt se lit : le code d'un côté, la documentation de l'autre. Commencez par [le guide de formation](docs/formations/index.md).

## Prérequis

- Avoir suivi le [niveau précédent](https://github.com/baptistedev-fullstack/symfony-debutant-nv4) : les formulaires et la validation ne sont pas réexpliqués ici, pas plus que Doctrine, les services, les routes et Twig des trois premiers niveaux.
- Docker avec Docker Compose : c'est tout ce qu'il faut pour lancer le site et sa base de données.
- Pour lancer les tests hors de Docker : PHP 8.5.12 ou plus avec les extensions `intl` et `pdo_sqlite`, et Composer. Le [Symfony CLI](https://symfony.com/download) permet en plus de joindre la base lancée par Docker, avec l'extension `pdo_pgsql`.

## Démarrage

```bash
docker compose up -d --build --wait
docker compose exec app php bin/console doctrine:migrations:migrate
docker compose exec app php bin/console doctrine:fixtures:load
```

La première commande construit l'image et démarre deux conteneurs : `app`, le site, et `database`, PostgreSQL 16. `--wait` attend que les deux soient prêts, ce qui prend une quarantaine de secondes une fois l'image construite. La deuxième crée les tables. La troisième charge les données d'exemple.

**`doctrine:fixtures:load` vide la base avant de la remplir**, commentaires compris. Les deux dernières commandes demandent une confirmation, à laquelle on répond `yes`.

Ouvrez ensuite <http://localhost:8080>. Le site et la base ne sont accessibles que depuis votre machine.

Pour lancer les tests puis tout arrêter :

```bash
docker compose exec app php bin/phpunit
docker compose down -v
```

Les tests utilisent une base SQLite à part : ils n'effacent pas vos commentaires. `docker compose down -v`, en revanche, supprime aussi le volume de PostgreSQL, donc toutes les données.

Les tests tournent aussi sans Docker :

```bash
composer install
php bin/phpunit
```

N'utilisez pas `php bin/console` sur votre machine pour les commandes qui lisent la base : le port écrit dans [.env](.env) est [volontairement inutilisé](docs/docker.md#le-port-65432-de-env). Passez par le conteneur, comme ci-dessus, ou par `symfony console`.

L'image Docker de ce dépôt sert uniquement au développement local : elle ne doit être ni exposée ni publiée, et le mot de passe de la base, `!ChangeMe!`, est une valeur d'exemple publique. La production arrive à Junior++Nv5. Les raisons sont dans [docs/docker.md](docs/docker.md).

## Ce que fait le site

| URL | Méthode | Résultat |
|---|---|---|
| `/` | `GET` | Les articles publiés, du plus récent au plus ancien, dix par page |
| `/article/{slug}` | `GET`, `POST` | Un article, ses commentaires et le formulaire pour en ajouter un |

La liste accepte cinq paramètres, qui se combinent :

| Paramètre | Exemple | Effet | Valeur refusée (404) |
|---|---|---|---|
| `page` | `/?page=2` | La page demandée | `0`, un mot, une page après la dernière |
| `categorie` | `/?categorie=symfony` | Les articles d'une catégorie | Une catégorie inconnue |
| `etiquette` | `/?etiquette=doctrine` | Les articles qui portent une étiquette | Une étiquette inconnue |
| `depuis` | `/?depuis=2026-03-01` | Les articles publiés à partir de ce jour, à minuit à Paris | Une date impossible, ou avant l'an 2000 |
| `q` | `/?q=ete` | Les articles dont le titre ou le résumé contient tous ces mots, sans tenir compte des accents ni des majuscules | Plus de 100 caractères, ou un caractère de contrôle |

Les données d'exemple contiennent 3 catégories, 6 étiquettes, 54 commentaires et 25 articles. La liste en annonce 24 : le dernier est programmé pour le 1er janvier 2035, et reste introuvable jusque-là.

Les règles de saisie d'un commentaire :

| Champ | Règle | Message en cas d'erreur |
|---|---|---|
| Nom | Obligatoire, de 2 à 50 caractères | `Indiquez votre nom.` ou `Le nom doit contenir entre 2 et 50 caractères.` |
| Commentaire | Obligatoire, 1000 caractères au plus | `Écrivez un commentaire.` ou `Le commentaire ne doit pas dépasser 1000 caractères.` |
| Les deux | Pas de caractère de contrôle ni de texte mal encodé | `Ce champ contient des caractères non autorisés.` |

Un commentaire refusé réaffiche la page avec un statut 422, au niveau du formulaire, et les valeurs valides restent en place. Un commentaire accepté est publié tout de suite, et la page s'ouvre sur les commentaires, avec la confirmation.

## Limites connues

Elles sont assumées à ce niveau :

- Aucune page ne permet d'écrire, de modifier ou de supprimer un article : ils viennent des données d'exemple. Les comptes et l'espace d'administration arrivent en Junior-Nv1.
- Les commentaires sont publiés sans modération, et sous n'importe quel nom.
- Rien ne limite le nombre d'envois par visiteur. La limitation de débit arrive en Junior++Nv2.
- Tous les commentaires d'un article sont affichés d'un coup, sans pagination.
- La recherche porte sur le titre et le résumé seulement, et trouve aussi des morceaux de mots. Voir [la fiche 6](docs/formations/06-recherche-slug-et-dates.md#les-limites-de-like).
- La pagination affiche tous les numéros de page. Elle convient à quelques dizaines de pages, pas à des milliers. Voir [la fiche 4](docs/formations/04-pagination.md#le-coût-des-pages-lointaines).
- Les dates affichées ne sont justes que si PHP utilise le fuseau UTC par défaut, ce qui est le cas dans l'image Docker. Voir [la fiche 6](docs/formations/06-recherche-slug-et-dates.md#ce-dont-laffichage-dépend-encore).
- Les tests tournent sur SQLite, pas sur PostgreSQL : la migration et les valeurs que PostgreSQL refuse sont vérifiées par la CI seulement.

## Documentation

| Document | Contenu |
|---|---|
| [docs/formations/index.md](docs/formations/index.md) | Ordre de lecture et parcours du code |
| [docs/base-de-donnees.md](docs/base-de-donnees.md) | Les cinq tables en diagramme, et les commandes pour inspecter la base |
| [docs/arborescence.md](docs/arborescence.md) | Chaque dossier et fichier du projet |
| [docs/versions.md](docs/versions.md) | PHP, Symfony, FrankenPHP, PostgreSQL et chaque paquet |
| [docs/docker.md](docs/docker.md) | Chaque ligne de `Dockerfile`, `compose.yaml`, `compose.override.yaml` et `.dockerignore` |
| [docs/ci-cd.md](docs/ci-cd.md) | Chaque job et chaque étape de la CI, dont le contrôle du site contre PostgreSQL |

## Navigation dans le parcours

- Niveau précédent : [symfony-debutant-nv4](https://github.com/baptistedev-fullstack/symfony-debutant-nv4).
- Niveau suivant : [symfony-junior-nv1](https://github.com/baptistedev-fullstack/symfony-junior-nv1) (à venir).

## Licence

MIT, voir [LICENSE](LICENSE).
