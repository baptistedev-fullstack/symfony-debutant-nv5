# 4. La pagination

## Ce que c'est

La **pagination** découpe une longue liste en pages. Le visiteur en voit dix éléments, et des liens vers les suivants.

En SQL, deux mots font le travail :

| Mot | Sens | Page 3, avec 10 articles par page |
|---|---|---|
| `LIMIT` | Combien de lignes lire | `LIMIT 10` |
| `OFFSET` | Combien de lignes sauter avant | `OFFSET 20` |

Dans Doctrine, ils s'appellent `setMaxResults()` et `setFirstResult()`.

## Pourquoi ça existe

Sans limite, la page d'accueil chargerait tous les articles. Avec 25, personne ne le remarque. Avec 20 000, la requête, la mémoire de PHP et le HTML deviendraient énormes, pour dix articles lus.

## Où le voir dans ce projet

- [src/Repository/ArticleRepository.php](../../src/Repository/ArticleRepository.php) : `findPage()`.
- [src/Blog/ArticlePage.php](../../src/Blog/ArticlePage.php) : le résultat, avec le nombre de pages.
- [src/Controller/ArticleController.php](../../src/Controller/ArticleController.php) : le paramètre `page` et la 404.
- [templates/article/_pagination.html.twig](../../templates/article/_pagination.html.twig) : les liens.
- [tests/Repository/ArticleRepositoryTest.php](../../tests/Repository/ArticleRepositoryTest.php) et [tests/Controller/ArticleListTest.php](../../tests/Controller/ArticleListTest.php) : les bords, page par page.

## Comment lire ce code

### `findPage()`, étape par étape

1. **Compter.** `filtered()` construit la requête avec les filtres, et `COUNT(a.id)` donne le total.
2. **Vérifier la page.** Si elle dépasse la dernière, la méthode rend `null`.
3. **Lire la page.** La même base de requête, avec les jointures, le tri, le décalage et la limite.
4. **Emballer.** Un objet `ArticlePage` réunit les articles, le numéro et le total.

`filtered()` est appelée deux fois, pour le total et pour la page. Les deux requêtes ont donc toujours les mêmes filtres : c'est ce qui garantit que `24 articles` et la liste parlent de la même chose.

```php
->setFirstResult(($page - 1) * ArticlePage::SIZE)
->setMaxResults(ArticlePage::SIZE)
```

La page 1 saute 0 article, la page 2 en saute 10. `ArticlePage::SIZE` vaut 10 et n'est écrit qu'à un endroit.

### Pourquoi `Paginator` est nécessaire

`LIMIT` compte des **lignes SQL**, pas des articles. Or la jointure avec les étiquettes, ajoutée dans [la fiche 3](03-probleme-n-plus-un.md), produit une ligne par couple article et étiquette :

| Ligne | Article | Étiquette |
|---|---|---|
| 1 | A | Doctrine |
| 2 | A | Tests |
| 3 | B | Débutant |

Avec `LIMIT 2`, la base rendrait deux lignes, donc **un seul** article. Essayé avec les données d'exemple, la requête du site limitée à 10 lignes donne, pour la page 1 :

| | Articles rendus |
|---|---|
| Sans `Paginator` | 7 |
| Avec `Paginator` | 10 |

Le dernier article de la page risque aussi d'être coupé au milieu de ses étiquettes, et d'en montrer moins qu'il n'en a. Aucune erreur ne le signale. Deux contrôles s'en chargent : `testLimitCountsArticlesNotJoinedTags()` crée 11 articles de deux étiquettes et en attend 10 puis 1, et le script de la CI compte les articles affichés en page 1.

```php
new Paginator($query, true)
```

Le `Paginator` de Doctrine remplace cette requête par deux autres :

1. Une requête qui trouve les `id` **distincts** des 10 articles de la page. C'est elle qui porte `LIMIT` et `OFFSET`.
2. Une requête qui charge ces 10 articles, avec toutes leurs étiquettes, par `WHERE id IN (...)`.

Le second argument, `true`, annonce qu'une **collection** est jointe. Pour une requête sans collection jointe, la limite simple suffit, et `false` évite une requête.

`Paginator` sait aussi compter les résultats. `findPage()` fait son propre `COUNT`, parce qu'elle a besoin du total **avant** de construire la seconde requête.

### Un ordre stable

```php
->orderBy('a.publishedAt', 'DESC')
->addOrderBy('a.id', 'DESC')
```

Le second critère paraît superflu. Il ne l'est pas : si deux articles ont la même date, la base peut les rendre dans un ordre quelconque, et pas forcément le même d'une requête à l'autre. Un article pourrait alors apparaître en page 1 **et** en page 2, et un autre nulle part.

La règle : le dernier critère de tri d'une liste paginée doit être **unique**. `testPagesFollowEachOtherWithoutGapOrRepeat()` crée 23 articles de la même date, lit les trois pages, et vérifie qu'on y trouve 23 `id` différents.

### Les pages hors limites

| URL | Réponse | Qui la donne |
|---|---|---|
| `/?page=3` | 200, `Page 3 sur 3` | |
| `/?page=4` | 404 | `findPage()` rend `null`, le contrôleur lève l'erreur |
| `/?page=0`, `/?page=abc` | 404 | `#[MapQueryParameter]`, avant le contrôleur |
| `/?page=` | 404 | Le même : un texte vide n'est pas un nombre |
| `/?page=9223372036854775807` | 404 | `findPage()` |

La première vérification tient dans l'attribut :

```php
#[MapQueryParameter(options: ['min_range' => 1])]
int $page = 1,
```

La dernière ligne du tableau est le plus grand entier de PHP. C'est un nombre valide, donc l'attribut l'accepte. Le multiplier par 10 dépasserait la capacité d'un entier. `findPage()` compare donc le numéro au nombre de pages **avant** de calculer le décalage.

Pourquoi une 404, et pas une page vide ? Une page vide avec un statut 200 annonce que cette adresse existe, et il y en aurait une infinité.

**Une liste vide a quand même une page.** `pageCount()` rend au moins 1 :

```php
return max(1, (int) ceil($this->total / self::SIZE));
```

Une recherche sans résultat donne donc un 200 et `Aucun article ne correspond.`, et non une 404 : la question était valable, la réponse est « rien ».

### Les liens gardent les filtres

Dans [_pagination.html.twig](../../templates/article/_pagination.html.twig) :

```twig
path('app_article_index', filters|merge(number > 1 ? {page: number} : {}))
```

`filters` contient les filtres actifs, et `merge` y ajoute le numéro. Depuis `/?categorie=symfony`, le lien vers la page 2 est `/?categorie=symfony&page=2`. `path()` encode les valeurs : `testPaginationKeepsSeveralFiltersAndAnAwkwardQuery()` essaie avec `café & thé + été`, où `&` et `+` ont un sens dans une adresse.

La page 1 n'a pas de paramètre `page`, pour que la liste n'ait pas deux adresses, `/` et `/?page=1`, dans les liens du site.

Dans l'autre sens, le formulaire des filtres n'envoie **pas** de page. Un visiteur en page 3 qui change de catégorie revient donc en page 1 : la page 3 de la nouvelle liste n'existe peut-être pas.

Pour l'accessibilité, `<nav aria-label="Pages">` nomme la zone, et `aria-current="page"` annonce la page courante aux lecteurs d'écran. `rel="prev"` et `rel="next"` indiquent les pages voisines.

### Le coût des pages lointaines

`OFFSET 20` ne saute pas directement à la ligne 21 : la base lit les vingt premières et les jette. Mesuré sur le PostgreSQL du projet, avec 200 000 articles ajoutés pour l'essai, sur la requête simplifiée `SELECT id ... ORDER BY published_at DESC, id DESC LIMIT 10` :

| Décalage | Lignes lues dans l'index | Durée |
|---|---|---|
| `OFFSET 0` | 11 | 0,1 ms |
| `OFFSET 199990` | 200 001 | 38 ms |

L'index sur `published_at`, déclaré par `#[ORM\Index]` dans [Article](../../src/Entity/Article.php), rend la première page immédiate. Il n'évite pas de parcourir les lignes sautées.

La vraie page, elle, ne profitait pas de cet avantage dans l'essai : environ 0,23 seconde pour la première page comme pour la dernière. La requête des `id` du `Paginator` joint et numérote toutes les lignes avant de garder les dix bonnes, quelle que soit la page.

Deux limites à connaître, donc, et aucune n'est gênante pour un blog :

- Pour de très longues listes, on remplace `OFFSET` par une **pagination par curseur** : « les dix articles publiés avant celui-ci ». Elle va droit au but, mais ne permet pas de sauter à la page 57.
- Ce gabarit affiche **tous** les numéros de page. Avec 200 000 articles, les 20 000 liens faisaient une page HTML de 3 Mo. Un site plus grand n'afficherait que les pages voisines.

## Commandes officielles utilisées

Aucune commande ne génère une pagination : `Paginator` est livré avec `doctrine/orm`, et le reste est écrit à la main.

```bash
docker compose exec database psql -U app -d app -c "EXPLAIN ANALYZE SELECT id FROM article ORDER BY published_at DESC, id DESC LIMIT 10 OFFSET 20"
```

`EXPLAIN ANALYZE` exécute la requête et montre comment PostgreSQL s'y prend, les lignes lues et la durée. Avec 25 articles, il lit toute la table et la trie (`Seq Scan`, puis `Sort`), sans l'index : sur si peu de lignes, c'est plus rapide. Le tableau ci-dessus demande beaucoup plus de données.

## À retenir

- `LIMIT` compte des lignes SQL. Avec une collection jointe, il faut `Paginator`.
- Terminez toujours le tri par une colonne unique.
- Le total et la page doivent partager les mêmes filtres.
- Une page inexistante est une 404, une recherche sans résultat est un 200.
- `OFFSET` lit ce qu'il saute : les pages lointaines coûtent plus cher.
