# 6. Recherche, slug et dates

## Ce que c'est

Trois valeurs de l'article ne sont pas enregistrées telles qu'on les écrit. Elles sont d'abord **normalisées**, c'est-à-dire mises sous une forme unique, facile à comparer :

| Valeur | Ce qu'on écrit | Ce qui est enregistré |
|---|---|---|
| Le **slug** | `Préparer son projet avant l'été` | `preparer-son-projet-avant-l-ete` |
| Le texte de recherche | Le titre et le résumé | Les mêmes mots, sans accent ni majuscule |
| La date de publication | Une heure, dans un fuseau | La même heure, en UTC |

## Pourquoi ça existe

Comparer des textes ou des heures paraît simple, jusqu'à ce que deux formes désignent la même chose. `Été`, `été` et `ETE` sont trois textes différents pour une base. `1er juin, 0 h 30 à Paris` et `31 mai, 22 h 30 UTC` sont le même instant.

On pourrait traiter ces écarts à chaque comparaison. Il est plus sûr de choisir une seule forme, une fois, à l'entrée.

## Où le voir dans ce projet

- [src/Entity/Article.php](../../src/Entity/Article.php) : le constructeur, qui convertit la date et calcule `searchText`.
- [src/Search/SearchText.php](../../src/Search/SearchText.php) : la normalisation du texte.
- [src/Repository/ArticleRepository.php](../../src/Repository/ArticleRepository.php) : la recherche mot par mot, et `toUtc()`.
- [src/Kernel.php](../../src/Kernel.php) : `boot()`, qui fixe le fuseau de PHP.
- [src/DataFixtures/AppFixtures.php](../../src/DataFixtures/AppFixtures.php) : la création des slugs.
- [tests/Search/SearchTextTest.php](../../tests/Search/SearchTextTest.php), [tests/Entity/ArticleTest.php](../../tests/Entity/ArticleTest.php) et [tests/KernelTest.php](../../tests/KernelTest.php) : les règles.

## Comment lire ce code

### Le slug

Un **slug** est un texte fait pour une adresse : des lettres minuscules sans accent, des chiffres et des tirets. `/article/preparer-son-projet-avant-l-ete` se lit mieux que `/article/17`, et ne change pas quand on recharge les données.

`symfony/string` fournit le service `SluggerInterface`, que les fixtures utilisent :

```php
return (string) $this->slugger->slug($text)->lower();
```

Trois règles ici :

- **Le slug est unique**, par un index de la base. Deux articles au même titre demanderaient deux slugs différents. `testSlugIsUniqueInTheDatabase()` vérifie que la base refuse un doublon.
- **L'entité le reçoit, elle ne le calcule pas.** C'est au code qui crée l'article de le choisir.
- **Il ne doit plus changer.** Corriger un titre ne doit pas casser les liens déjà partagés. `Article` n'a d'ailleurs aucune méthode pour le modifier.

### Une recherche sans accent ni majuscule

Un visiteur tape `ete` et s'attend à trouver `l'été`. Les deux bases du projet ne sont pas d'accord sur ce point :

| Comparaison | SQLite | PostgreSQL |
|---|---|---|
| `'PHP' LIKE 'php'` | Vrai | **Faux** |
| `LOWER('É')` | `É`, inchangé | `é` |
| `'été' LIKE '%ete%'` | Faux | Faux |

SQLite ne connaît que les lettres sans accent quand il ignore la casse. Un `LIKE` simple réussirait donc dans les tests et échouerait sur le site. Et aucune des deux bases ne rapproche `é` de `e` sans extension.

Plutôt que d'écrire du SQL pour chaque moteur, ce projet normalise en PHP :

```php
public static function normalize(string $text): string
{
    return (string) (new AsciiSlugger('fr'))->slug($text, ' ')->lower();
}
```

C'est l'outil des slugs, avec une espace à la place du tiret. `Été 100% réussi` devient `ete 100 reussi`.

La méthode sert **deux fois** : dans le constructeur d'`Article`, pour remplir la colonne `search_text` avec le titre et le résumé, et dans `filtered()`, pour le texte du visiteur. Les deux côtés ont ainsi la même forme, et la base ne compare plus que des lettres simples. Le script de la CI essaie `ete` et `ÉTÉ` sur PostgreSQL.

Le prix est une colonne de plus, qui répète une partie de l'article. Comme un article ne change pas après sa création, elle ne peut pas se désaccorder du titre. Si vous ajoutez un jour une page de modification, pensez à la recalculer.

### Mot par mot

```php
foreach (array_values($words) as $index => $word) {
    $builder->andWhere('a.searchText LIKE :word'.$index)->setParameter('word'.$index, '%'.$word.'%');
}
```

Chaque mot devient une condition, et toutes doivent être vraies. `projet ete` trouve donc un article où les deux mots sont présents, dans n'importe quel ordre. Les mots sont séparés par une espace, une tabulation ou un signe de ponctuation : la normalisation en fait toujours une espace.

Dans un `LIKE`, `%` veut dire « n'importe quel texte » et `_` « n'importe quel caractère ». Un visiteur qui tape `%` obtiendrait tout. Ici, la normalisation a déjà retiré ces signes : il ne reste que des lettres et des chiffres.

Deux cas à part :

| Recherche | Après normalisation | Résultat |
|---|---|---|
| Des espaces ou des tabulations seulement | Testé avant : c'est une recherche vide | Pas de filtre, 24 articles |
| `!!!` | Aucun mot | Rien, grâce à la condition `1 = 0` |

Sans cette condition, `!!!` n'ajouterait aucun filtre et afficherait tous les articles, comme si la recherche avait réussi.

### Les limites de `LIKE`

Cette recherche est simple, et elle se trompe de façon prévisible. Avec les données d'exemple :

- **Elle trouve des morceaux de mots.** `ete` donne 6 articles, alors qu'un seul parle de l'été : les cinq autres contiennent `requete`.
- **Les symboles disparaissent.** `C++` devient `c`, et trouve les 24 articles.
- **Elle ne voit que le titre et le résumé.** `doctrine tests` ne trouve rien, alors que des articles portent ces étiquettes. Le contenu est ignoré lui aussi.
- **Elle ne classe pas.** Les résultats sont triés par date, pas par pertinence.
- **Elle lit tout.** Un index ordinaire ne sert pas quand le motif commence par `%` : la base parcourt toutes les lignes. C'est sans effet avec 25 articles.

Un site plus grand utiliserait la recherche plein texte de PostgreSQL ou un moteur dédié. Commencez par `LIKE`, et changez quand ces limites gênent vraiment.

### L'heure est enregistrée en UTC

La colonne `published_at` est de type `TIMESTAMP(0) WITHOUT TIME ZONE` : elle garde une date et une heure, **sans le fuseau**. Si un article arrive avec `10:00` à Paris, Doctrine écrit `10:00`, et l'information « à Paris » est perdue.

Le constructeur convertit donc toujours avant d'enregistrer :

```php
$this->publishedAt = $publishedAt->setTimezone(new \DateTimeZone('UTC'));
```

Toutes les lignes de la base sont dans le même fuseau, et se comparent entre elles. `toUtc()` fait la même conversion pour les dates envoyées dans les requêtes. `Comment` applique la même règle à `createdAt`.

### Un jour à Paris, un instant en UTC

Le filtre `depuis=2026-06-01` demande les articles à partir du 1er juin. Mais le 1er juin commence à un autre moment selon l'endroit. Le site s'adresse à des lecteurs en France : le contrôleur choisit minuit **à Paris**.

```php
$since = $day ? new \DateTimeImmutable($day->format('Y-m-d'), new \DateTimeZone('Europe/Paris')) : null;
```

| Jour demandé | Minuit à Paris | Instant comparé en base |
|---|---|---|
| 1er mars 2026 | UTC+1 (hiver) | 28 février, 23:00 UTC |
| 1er juin 2026 | UTC+2 (été) | 31 mai, 22:00 UTC |

`'Europe/Paris'` connaît les changements d'heure. Écrire `+01:00` serait faux la moitié de l'année. `testSinceStartsAtMidnightInParis()` et `testSinceFollowsSummerTimeInParis()` couvrent l'hiver et l'été.

À l'affichage, le template fait le chemin inverse : `article.publishedAt|date('d/m/Y', 'Europe/Paris')`.

### À la relecture, le fuseau de PHP

Il reste un piège. Quand Doctrine **relit** la colonne, elle ne contient pas de fuseau : il prend celui de PHP par défaut. Or ce réglage vient du `php.ini`, et change d'une machine à l'autre. L'image Docker n'a pas de `php.ini`, donc PHP y utilise UTC. Un poste de travail peut très bien être réglé sur `Europe/Paris`.

Le projet ne compte pas sur ce réglage. [Kernel](../../src/Kernel.php) le fixe au démarrage de l'application, avant toute lecture de la base :

```php
public function boot(): void
{
    date_default_timezone_set('UTC');

    parent::boot();
}
```

`boot()` sert aux pages, aux commandes et aux tests qui démarrent l'application : la règle vaut donc partout. Les dates affichées n'en souffrent pas, puisque les templates nomment `Europe/Paris` eux-mêmes.

`testDatesAreReadInUtcWhateverThePhpTimezone()` choisit exprès un autre fuseau, celui de New York, démarre le Kernel, puis relit un article. Toute la suite passe aussi avec un autre réglage :

```bash
php -d date.timezone=Europe/Paris bin/phpunit
```

Sans la ligne de `boot()`, cette commande fait échouer quatre tests, sur des dates **relues ou affichées** : une heure écrite `00:00` apparaît comme `23:00` la veille. Les filtres, l'ordre et les articles programmés restent justes même alors, parce qu'ils comparent des valeurs converties par le code.

### Les articles programmés

Publier un article plus tard ne demande ni tâche de fond ni colonne « brouillon ». Il suffit d'une date de publication dans l'avenir, et d'une condition dans **chaque** lecture :

```php
->where('a.publishedAt <= :now')
```

À l'heure dite, l'article apparaît tout seul. La condition utilise `<=` : il est visible à la seconde exacte de sa publication, ce que vérifie `testArticleAppearsAtItsExactPublicationTime()`.

Le danger est d'oublier la condition quelque part. Elle est écrite à deux endroits, dans [ArticleRepository](../../src/Repository/ArticleRepository.php) : `filtered()`, pour la liste et son total, et `findPublishedBySlug()`, pour la page. Cette seconde méthode protège aussi l'envoi d'un commentaire, puisque `show()` reçoit l'article par elle. Les méthodes toutes faites du dépôt, comme `findAll()` ou `findOneBy()`, ignorent la règle : ne les utilisez pas pour afficher des articles.

Les fixtures contiennent `Un article programmé`, au 1er janvier 2035. `/article/un-article-programme` répond 404, comme si l'article n'existait pas. Répondre « revenez plus tard » révélerait son titre et son existence.

### L'heure vient d'une horloge

Le contrôleur reçoit `ClockInterface` et appelle `now()`, au lieu d'écrire `new \DateTimeImmutable()`. Les tests peuvent ainsi arrêter l'horloge à une date choisie, comme au [niveau précédent](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/03-objet-de-saisie-et-entite.md#lheure-vient-de-lextérieur).

## Commandes officielles utilisées

```bash
composer require symfony/string symfony/clock
```

Ajoute les slugs et l'horloge.

```bash
php bin/console debug:autowiring slug
```

Confirme que `SluggerInterface` peut être injecté.

## À retenir

- Normalisez une fois, à l'entrée, avec la même fonction des deux côtés de la comparaison.
- SQLite et PostgreSQL ne comparent pas les textes de la même façon : ne vous fiez pas aux seuls tests.
- `LIKE '%mot%'` trouve des morceaux de mots et parcourt toute la table.
- Enregistrez en UTC, affichez dans le fuseau du lecteur, et fixez le fuseau de PHP dans le code au lieu de compter sur le `php.ini`.
- Un article programmé n'est qu'une condition sur la date, à ne jamais oublier.
