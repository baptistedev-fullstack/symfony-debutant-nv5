# 5. Des filtres dans l'URL

## Ce que c'est

La liste se filtre par catégorie, par étiquette, par date et par mots. Les filtres choisis sont écrits dans l'adresse :

```text
/?categorie=symfony&etiquette=doctrine&depuis=2026-03-01&q=requetes
```

Tout ce qui suit le `?` s'appelle la **chaîne de requête** (_query string_). Symfony peut lire chaque paramètre et le donner au contrôleur, déjà vérifié et converti.

| Paramètre | Type dans le contrôleur | Vide ou absent |
|---|---|---|
| `page` | `int` | `page` absent vaut 1 |
| `categorie` | `string`, un slug | Pas de filtre |
| `etiquette` | `string`, un slug | Pas de filtre |
| `depuis` | `?\DateTimeImmutable` | Pas de filtre |
| `q` | `string` | Pas de filtre |

## Pourquoi ça existe

Une adresse qui contient ses filtres se partage, se met en favori, et résiste au bouton « Précédent » du navigateur. Avec un filtre gardé en session, deux onglets se gêneraient, et un lien envoyé à quelqu'un montrerait une autre liste.

En échange, une adresse se modifie à la main. Chaque paramètre est une saisie, à vérifier comme celles d'un formulaire.

## Où le voir dans ce projet

- [src/Controller/ArticleController.php](../../src/Controller/ArticleController.php) : les paramètres d'`index()`, et `#[MapEntity]` dans `show()`.
- [src/Blog/ArticleFilter.php](../../src/Blog/ArticleFilter.php) : les critères réunis dans un objet.
- [src/Repository/ArticleRepository.php](../../src/Repository/ArticleRepository.php) : `filtered()`, qui les traduit en SQL.
- [templates/article/_filters.html.twig](../../templates/article/_filters.html.twig) : le formulaire.
- [tests/Controller/ArticleListTest.php](../../tests/Controller/ArticleListTest.php) : vingt adresses refusées, et les filtres valides.

## Comment lire ce code

### `GET` ou `POST` ?

| | `GET` | `POST` |
|---|---|---|
| Où sont les valeurs | Dans l'adresse | Dans le corps de la requête |
| Effet | Lire, sans rien changer | Créer, modifier, supprimer |
| Recharger la page | Sans risque | Peut répéter l'action |
| Ici | Les filtres | L'ajout d'un commentaire |

Le formulaire de [_filters.html.twig](../../templates/article/_filters.html.twig) a donc `method="get"`. Il est écrit à la main, sans le composant Form ni jeton CSRF, pour les raisons données au [niveau 2](https://github.com/baptistedev-fullstack/symfony-debutant-nv2/blob/main/docs/formations/05-formulaire-get-et-parametres.md#pourquoi-pas-de-jeton-csrf).

Le navigateur envoie **tous** les champs, même vides : `/?q=&categorie=&etiquette=&depuis=`. Un paramètre vide doit donc vouloir dire « pas de filtre », et non « erreur ». `testEmptyFiltersAreIgnored()` le vérifie.

### Un texte : `#[MapQueryParameter]`

```php
#[MapQueryParameter('q', options: ['regexp' => '/^[\t\P{Cc}]{0,100}$/Du'])]
string $query = '',
```

Le premier argument donne le nom du paramètre dans l'adresse, quand il diffère de celui de la variable. L'option `regexp` refuse ce qui ne correspond pas, avec une 404. L'expression se lit ainsi :

- `\P{Cc}` : tout caractère sauf les caractères de contrôle, dont l'octet nul.
- `[\t...]` : la tabulation, qui est un caractère de contrôle, est acceptée quand même. Un texte collé depuis un tableur en contient, et la recherche la traite comme une espace : `/?q=a%09b` cherche `a` et `b`.
- `{0,100}` : de 0 à 100 caractères, comme le `maxlength` du champ.
- `D` : `$` désigne la vraie fin du texte, pas la place avant un retour à la ligne final.
- `u` : le texte est lu en UTF-8. S'il est mal encodé, l'expression échoue, donc 404.

Un tableau, comme `?q[]=a`, donne aussi une 404 : le paramètre demandé est un texte.

### Une catégorie : la solution de ce projet

Le contrôleur reçoit le slug sous forme de texte, puis le cherche dans une liste déjà chargée :

```php
$categoryOptions = $categories->findBy([], ['name' => 'ASC']);
$category = '' === $categorySlug ? null : $this->findBySlug($categoryOptions, $categorySlug);
```

`findBySlug()` est une petite boucle PHP, en bas du contrôleur. Elle rend la catégorie, ou lève une 404. Il n'y a pas de requête de plus, parce que le menu déroulant a besoin de toutes les catégories de toute façon.

Les trois cas sont ainsi distincts :

| Adresse | Sens | Réponse |
|---|---|---|
| `/` ou `/?categorie=` | Pas de filtre | 200, tous les articles |
| `/?categorie=symfony` | Une catégorie connue | 200, ses 15 articles |
| `/?categorie=inconnue` | Une catégorie inconnue | 404 |

### Une catégorie : l'autre solution, un argument entité

**Nouveauté de Symfony 8.2** : `#[MapQueryParameter]` peut donner sa valeur à un autre attribut, dont `#[MapEntity]`. On peut alors recevoir directement l'entité :

```php
#[MapQueryParameter('categorie')]
#[MapEntity(mapping: ['category' => 'slug'])]
?Category $category = null,
```

Symfony prend le texte, cherche la catégorie dont le `slug` correspond, et la donne au contrôleur. C'est plus court, et c'était la solution prévue au départ. Elle a été essayée, puis abandonnée après ces mesures sur PostgreSQL :

| Adresse | Avec l'argument entité | Avec la solution retenue |
|---|---|---|
| `/?categorie=%E9` (UTF-8 invalide) | **500** | 404 |
| `/?categorie=%00` (octet nul) | 200, la liste complète de 24 articles | 404 |
| `/?categorie=inconnue` | 200, la liste complète | 404 |
| `/?categorie=0` | 200, la liste complète | 404 |

Deux causes différentes :

- **La 500.** Le texte part tel quel dans la requête SQL. PostgreSQL refuse l'octet `E9` seul : `invalid byte sequence for encoding "UTF8"`. SQLite ne vérifie pas l'encodage : avec la suite de tests seule, cette erreur restait invisible.
- **Le `null` trompeur.** L'argument est facultatif, donc `?Category`. Quand la catégorie n'existe pas, Symfony donne `null`, exactement comme quand le paramètre est absent. La page affiche alors **tous** les articles à qui en demandait une partie, sans le dire.

Rendre l'argument obligatoire, `Category` sans `?`, donne bien une 404 pour une catégorie inconnue, mais aussi pour `/` sans filtre.

Retenez la règle : `#[MapEntity]` avec `?` ne distingue pas « pas demandé » de « introuvable ». Il convient très bien quand l'entité est obligatoire, comme ci-dessous.

### `#[MapEntity]` avec une closure : la page d'un article

Pour `/article/{slug}`, l'article est obligatoire. Dans `show()` :

```php
#[MapEntity(expr: static function (Request $request, ArticleRepository $articles): ?Article {
    return $articles->findPublishedBySlug($request->attributes->getString('slug'), new DatePoint());
})]
Article $article,
```

**Nouveauté de Symfony 8.2** : `expr` accepte une fonction PHP. Auparavant, il fallait une expression écrite dans un texte, avec le paquet `symfony/expression-language`. La fonction reçoit la requête et le dépôt de l'entité. Elle passe ici par `findPublishedBySlug()`, parce que chercher par le seul slug montrerait un article programmé pour plus tard. Si elle rend `null`, Symfony répond 404 avant d'entrer dans la méthode.

La fonction ne peut pas recevoir d'autres services, d'où `new DatePoint()` : cette classe lit la même horloge que le `ClockInterface` injecté, et les tests peuvent donc la régler.

Le slug est filtré encore plus tôt, par l'exigence de la route : `[a-z0-9-]{1,170}`. Une adresse impossible n'atteint pas la base.

### `#[MapEntity]` avec un tableau, et pourquoi il est absent ici

**Nouveauté de Symfony 8.2**, encore : sur un argument de type `array`, `#[MapEntity]` rend une **liste** d'entités.

```php
#[Route('/essai/liste/{category}')]
public function liste(
    #[MapEntity(class: Article::class, mapping: ['category' => 'category'])]
    array $articles,
): Response
```

Essayé avec les données d'exemple, ce code donne les 6 articles de la première catégorie créée, PHP. Ce projet ne l'utilise pas, pour quatre raisons :

- il chargerait aussi les articles **programmés** ;
- il chargerait toute la liste, sans pagination ;
- il ne charge pas les étiquettes d'avance, ce qui ramène le [N+1](03-probleme-n-plus-un.md) ;
- une catégorie inconnue donne une liste vide, pas une 404.

Il convient à une courte liste sans condition, par exemple les pièces jointes d'un message.

### Une date : `#[MapDateTime]`

```php
#[MapQueryParameter('depuis')]
#[MapDateTime(format: '!Y-m-d')]
?\DateTimeImmutable $day = null,
```

`#[MapDateTime]` convertit le texte en date, selon un format. `hier` et `2026-02-31` donnent une 404. Trois pièges s'y cachent.

**Le `!` du format.** Sans lui, PHP complète les parties absentes du format avec l'heure actuelle : `2026-03-01` deviendrait « le 1er mars à 8 h 12 ». Le `!` met tout ce qui manque à zéro, donc minuit.

**Le `0` pris pour du vide.** Le convertisseur commence par un test `if (!$value)`. Or, en PHP, le texte `"0"` est considéré comme faux, comme le texte vide. `/?depuis=0` donnait donc `null`, et la liste complète. Le contrôleur relit la valeur brute pour distinguer les deux :

```php
$rawDay = $request->query->get('depuis', '');
if ('' !== $rawDay && (null === $day || (int) $day->format('Y') < 2000)) {
    throw $this->createNotFoundException('Date invalide.');
}
```

En clair : quelque chose a été fourni, mais aucune date n'en est sortie. La limite à l'an 2000 répond à un autre écart entre les bases : PostgreSQL refuse l'année 0 avec `date/time field value out of range`, ce qui ferait une 500. Aucun article n'étant plus ancien, une borne simple suffit. Le champ du formulaire porte la même, avec `min="2000-01-01"` : le navigateur prévient le visiteur avant l'envoi. Le contrôle du serveur reste nécessaire, parce qu'une adresse se modifie à la main.

**`DatePoint` à la place de `\DateTimeImmutable`.** Le reste du projet utilise `DatePoint`, et on voudrait faire pareil ici. Essayé avec `?DatePoint $day`, `/?depuis=hier` donne une **500** : `DateMalformedStringException` au lieu d'une 404. `\DateTimeImmutable` reste donc le bon type pour une date qui vient de l'adresse.

La date obtenue est un **jour**. La [fiche 6](06-recherche-slug-et-dates.md#un-jour-à-paris-un-instant-en-utc) explique comment ce jour devient un instant.

### Des critères réunis : `ArticleFilter`

Les quatre critères sont rangés dans un objet, [ArticleFilter](../../src/Blog/ArticleFilter.php), dont chaque valeur vide ne filtre rien. `findPage()` reçoit ainsi un argument au lieu de quatre. Le dépôt ne sait pas que ces valeurs viennent d'une adresse, et les tests du dépôt n'ont pas besoin de navigateur.

`filtered()` ajoute une condition par critère présent :

```php
if (null !== $filter->category) {
    $builder->andWhere('a.category = :category')->setParameter('category', $filter->category);
}
```

Les valeurs passent toujours par `setParameter()`, jamais dans le texte de la requête. La base les reçoit à part : une apostrophe ou un morceau de SQL n'y est qu'un texte.

### Filtrer sans perdre d'étiquettes : `MEMBER OF`

Pour garder les articles qui portent `Docker`, l'idée naturelle est de filtrer sur la jointure déjà faite, avec `t = :tag`. Le résultat est trompeur : la requête ne garde que les **lignes** de cette étiquette. Les articles sont les bons, mais chacun n'affiche plus qu'une étiquette.

| Condition | Étiquettes affichées pour les deux articles `Docker` |
|---|---|
| `t = :tag` | 1 et 1 |
| `:tag MEMBER OF a.tags` | 2 et 3, toutes |

`MEMBER OF` est un mot du langage de requêtes de Doctrine : « cette étiquette fait-elle partie de la collection ? ». Il devient une sous-requête, sans effet sur la jointure affichée :

```sql
WHERE EXISTS (SELECT 1 FROM article_tag a1_ WHERE a1_.article_id = a0_.id AND a1_.tag_id IN (?))
```

`testTagFilterKeepsTheOtherTags()` garde cette règle.

### Rendre les filtres au template

Le tableau `filters`, construit à la fin d'`index()`, ne contient que les filtres actifs. Il remplit le formulaire avec ce qui a été demandé, et complète les liens de [la pagination](04-pagination.md#les-liens-gardent-les-filtres). Twig échappe chaque valeur : `testQueryIsEscaped()` essaie avec du HTML dans `q`.

## Commandes officielles utilisées

Aucune commande ne génère ces paramètres : ils s'écrivent dans la signature du contrôleur.

```bash
php bin/console debug:router app_article_show
```

Montre la route d'un article, avec l'exigence sur `slug` et les deux méthodes acceptées.

## À retenir

- Un filtre se met dans l'adresse, avec `GET`. Un changement passe par `POST`.
- Un champ vide est envoyé quand même : prévoyez-le.
- Un argument entité avec `?` confond « absent » et « introuvable ».
- Essayez `0`, le vide, un tableau et de l'UTF-8 invalide sur chaque paramètre, et sur la vraie base.
- Pour filtrer sur une collection affichée, `MEMBER OF` plutôt qu'une condition sur la jointure.
