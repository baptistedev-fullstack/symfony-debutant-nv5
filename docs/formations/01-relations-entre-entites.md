# 1. Les relations entre entités

## Ce que c'est

Une **relation** dit qu'une ligne d'une table en désigne une autre : un article appartient à une catégorie, un commentaire répond à un article.

En base, le lien tient dans une **clé étrangère** (_foreign key_) : une colonne qui contient l'`id` d'une ligne d'une autre table. La colonne `category_id` de la table `article` contient par exemple `2`, l'`id` d'une catégorie. PostgreSQL refuse une valeur qui ne correspond à aucune ligne.

Dans le code, Doctrine cache ce nombre. L'entité `Article` a une propriété `$category`, qui contient un **objet** `Category`.

Il existe quatre sortes de relations. Ce projet en utilise trois :

| Relation | Sens | Dans ce projet | En base |
|---|---|---|---|
| `ManyToOne` | Plusieurs objets en désignent un seul | Plusieurs articles ont la même catégorie | Une colonne `category_id` dans `article` |
| `OneToMany` | Le même lien, vu de l'autre bout | Un article a plusieurs commentaires | Rien de plus : la colonne est dans `comment` |
| `ManyToMany` | Plusieurs des deux côtés | Un article a plusieurs étiquettes, une étiquette sert à plusieurs articles | Une table entière, `article_tag` |

La quatrième, `OneToOne`, relie un objet à un seul autre. Elle est absente ici.

## Pourquoi ça existe

On pourrait écrire le nom de la catégorie dans chaque article. Renommer `PHP` en `PHP 8` demanderait alors de modifier tous ses articles, et un seul oubli créerait une catégorie fantôme. Avec une relation, le nom n'est écrit qu'à un endroit, et les articles le désignent.

La clé étrangère ajoute une garantie que le code seul ne peut pas donner : aucun article ne peut désigner une catégorie absente, même si quelqu'un écrit dans la base sans passer par Symfony.

## Où le voir dans ce projet

- [src/Entity/Article.php](../../src/Entity/Article.php) : les trois relations réunies.
- [src/Entity/Comment.php](../../src/Entity/Comment.php) : l'autre bout de la relation avec l'article.
- [src/Entity/Category.php](../../src/Entity/Category.php) et [src/Entity/Tag.php](../../src/Entity/Tag.php) : deux entités qui ignorent tout des articles.
- [src/Migrations/Version20261216074244.php](../../src/Migrations/Version20261216074244.php) : les clés étrangères et la table `article_tag`.
- [tests/Entity/ArticleTest.php](../../tests/Entity/ArticleTest.php) : les règles, vérifiées par une relecture en base.

Le diagramme complet est dans [base-de-donnees.md](../base-de-donnees.md).

## Comment lire ce code

### `ManyToOne` : la catégorie d'un article

Dans le constructeur d'[Article](../../src/Entity/Article.php) :

```php
#[ORM\ManyToOne]
#[ORM\JoinColumn(nullable: false)]
private Category $category,
```

- `#[ORM\ManyToOne]` se lit depuis la classe où l'on se trouve : _many_ articles, _one_ catégorie. Doctrine déduit la classe visée du type PHP, `Category`.
- `#[ORM\JoinColumn(nullable: false)]` règle la colonne `category_id`. Sans `nullable: false`, elle accepterait `NULL`, donc un article sans catégorie.

La migration contient deux lignes pour cette relation : la colonne `category_id INT NOT NULL`, puis la contrainte :

```sql
ALTER TABLE article ADD CONSTRAINT FK_23A0E6612469DE2 FOREIGN KEY (category_id) REFERENCES category (id) NOT DEFERRABLE
```

Pour changer de catégorie, on donne un objet, jamais un numéro. `new Article(..., $php)` suffit : au `flush()`, Doctrine lit l'`id` de `$php` et l'écrit dans la colonne.

### `OneToMany` : les commentaires, vus de l'article

Le lien entre un commentaire et son article est décrit **deux fois**, une fois de chaque côté :

```php
// src/Entity/Comment.php
#[ORM\ManyToOne(inversedBy: 'comments')]
#[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
private Article $article,

// src/Entity/Article.php
#[ORM\OneToMany(targetEntity: Comment::class, mappedBy: 'article', cascade: ['remove'])]
#[ORM\OrderBy(['createdAt' => 'ASC', 'id' => 'ASC'])]
private Collection $comments;
```

Il n'y a pourtant qu'une colonne en base, `article_id`, dans la table `comment`. C'est ce qui distingue les deux côtés :

| | Côté propriétaire | Côté inverse |
|---|---|---|
| Ici | `Comment::$article` | `Article::$comments` |
| Se reconnaît à | `inversedBy` | `mappedBy` |
| Correspond à | La colonne `article_id` | Aucune colonne |
| Écrit en base | Oui | **Non** |

**Doctrine n'écrit que ce que dit le côté propriétaire.** Ajouter un commentaire à `$article->getComments()` sans donner l'article au commentaire n'enregistrerait aucun lien. Ce projet rend l'erreur impossible : le constructeur de `Comment` exige un article, et `Article` n'a pas de méthode `addComment()`. Le côté inverse ne sert qu'à lire.

`#[ORM\OrderBy]` trie la collection quand Doctrine la charge : du plus ancien au plus récent, puis par `id` pour deux commentaires de la même seconde. `testCommentsAreSortedFromOldestToNewestThenById()` couvre les deux critères.

### `ManyToMany` : les étiquettes et leur table

```php
#[ORM\ManyToMany(targetEntity: Tag::class)]
#[ORM\OrderBy(['name' => 'ASC'])]
private Collection $tags;
```

Une colonne ne peut contenir qu'un `id`, or un article a plusieurs étiquettes. Il faut donc une table entre les deux, une **table de jointure**. Doctrine la crée seul, sans entité :

```sql
CREATE TABLE article_tag (article_id INT NOT NULL, tag_id INT NOT NULL, PRIMARY KEY (article_id, tag_id))
```

Chaque ligne est un lien. Avec les données d'exemple, la table en compte 37. La clé primaire porte sur **les deux** colonnes : le même couple ne peut pas exister deux fois.

`Article::addTag()` évite d'arriver jusque-là :

```php
public function addTag(Tag $tag): void
{
    if (!$this->tags->contains($tag)) {
        $this->tags->add($tag);
    }
}
```

`testTagsAreUniqueAndSortedByName()` ajoute deux fois `Docker`, relit l'article, et attend `['Docker', 'Tests']`.

Une table de jointure automatique ne contient que les deux clés. Pour y ajouter une information, par exemple la date à laquelle l'étiquette a été posée, il faudrait écrire une vraie entité, reliée par deux `ManyToOne`.

### `Collection` plutôt qu'un tableau

Les deux propriétés ont le type `Collection`, une interface de Doctrine qui se parcourt avec `foreach` et se compte comme un tableau. Deux classes la remplissent :

- `ArrayCollection`, créée par le constructeur d'`Article`, pour un article neuf ;
- `PersistentCollection`, posée par Doctrine quand l'article vient de la base. Elle est vide au départ, et lance sa requête SQL au premier usage.

Ce second comportement est pratique, et il est la cause du problème étudié dans [la fiche 3](03-probleme-n-plus-un.md).

### Une relation dans un seul sens

`Article` connaît ses étiquettes, mais `Tag` n'a pas de `getArticles()`. Une telle relation est dite **unidirectionnelle**. C'est un choix : le site n'affiche jamais « les articles de cette étiquette » à partir d'un objet `Tag`. Il pose la question au dépôt, qui sait filtrer, trier et limiter, voir [la fiche 5](05-filtres-dans-l-url.md).

Une collection `$tag->getArticles()` serait même un piège : elle chargerait **tous** les articles de l'étiquette, y compris ceux qui sont programmés pour plus tard.

`Article::$comments` existe, en revanche, parce que la page d'un article les affiche tous.

### Supprimer : qui fait le ménage ?

Que deviennent les commentaires d'un article supprimé ? Deux mécanismes y répondent, à deux niveaux :

| Réglage | Qui agit | Quand |
|---|---|---|
| `cascade: ['remove']` dans `Article` | Doctrine, en PHP | Sur `$manager->remove($article)` puis `flush()` |
| `onDelete: 'CASCADE'` dans `Comment` | La base | Sur tout `DELETE` de l'article, même hors de Symfony |

Le second suffirait sur PostgreSQL. Essayé dans `psql`, un simple `DELETE` de l'article publié le plus récent a fait passer la table `comment` de 52 à 49 lignes et `article_tag` de 37 à 35, sans toucher aux 6 étiquettes.

Le premier existe à cause des tests. SQLite connaît les clés étrangères mais **ne les applique pas** par défaut : pendant les tests, `PRAGMA foreign_keys` vaut `0`. Sans `cascade: ['remove']`, les commentaires d'un article supprimé resteraient dans la base de test. Le prix : Doctrine charge les commentaires avant de les supprimer.

Pour une catégorie, aucune cascade n'est prévue, et c'est voulu. PostgreSQL refuse de supprimer une catégorie encore utilisée :

```text
ERROR:  update or delete on table "category" violates foreign key constraint "fk_23a0e6612469de2" on table "article"
```

Perdre six articles parce qu'on supprime `PHP` serait une mauvaise surprise. Le refus oblige à décider ce qu'ils deviennent. `testDeletingAnArticleDeletesItsCommentsOnly()` vérifie l'autre sens : supprimer un article garde sa catégorie et ses étiquettes.

### Ce que `make:entity` ajoute, et ce qui a été retiré

La commande produit un code qui marche pour tous les projets. Les entités de celui-ci ont ensuite été réécrites :

| `make:entity` produit | Ce projet garde | Pourquoi |
|---|---|---|
| Une collection `articles` dans `Category` et dans `Tag`, avec `addArticle()` et `removeArticle()` | Rien | Aucune page ne s'en sert |
| `addComment()` et `removeComment()` dans `Article` | Rien | Un commentaire reçoit son article à sa création |
| Un mutateur `set...()` par champ | Un constructeur | Un article ne peut pas exister sans titre ni catégorie |
| `?string $title = null` | `string $title` | Une colonne obligatoire a un type sans `?` |
| `\DateTimeImmutable` pour les dates | `DatePoint` | La date de Symfony, qui suit l'horloge des tests |
| Aucune unicité | `unique: true` sur les slugs et les noms | Deux articles ne peuvent pas partager une adresse |

Le raisonnement sur les constructeurs vient du [niveau précédent](https://github.com/baptistedev-fullstack/symfony-debutant-nv4/blob/main/docs/formations/03-objet-de-saisie-et-entite.md#registration-ne-peut-pas-être-incomplète). Ici, le constructeur est public : il n'y a qu'une façon évidente de créer un article.

**Nouveauté de Symfony 8.2** : une propriété `DatePoint` avec un simple `#[ORM\Column]` reçoit d'elle-même le type Doctrine `date_point`. Avant, il fallait l'écrire dans `type:`.

## Commandes officielles utilisées

```bash
php bin/console make:entity Category --field=name:string:50 --field=slug:string:60
php bin/console make:entity Tag --field=name:string:50 --field=slug:string:60
php bin/console make:entity Article \
  --field=title:string:150 --field=slug:string:170 --field=summary:string:300 \
  --field=content:text --field=searchText:text --field=publishedAt:datetime_immutable \
  --relation=category:ManyToOne:Category --relation=tags:ManyToMany:Tag
php bin/console make:entity Comment \
  --field=author:string:50 --field=content:text --field=createdAt:datetime_immutable \
  --relation=article:ManyToOne:Article
```

`--relation` s'écrit `nom:type:cible`. Un `?` à la fin rend la relation facultative. L'ordre compte : une entité doit exister avant qu'une autre la désigne. Ajoutez `-n` pour que la commande ne pose aucune question. La dernière commande modifie aussi `Article`, pour y poser la collection `comments`. Sans options, `make:entity` pose ses questions une par une et propose `relation` parmi les types.

Pour ne pas créer la collection inverse, la commande accepte `target-field=none` : `--relation=category:ManyToOne:Category,target-field=none`.

```bash
php bin/console doctrine:schema:validate --skip-sync
php bin/console doctrine:mapping:info
```

La première vérifie que les deux côtés d'une relation se répondent, sans ouvrir la base. La seconde liste les quatre entités. La création de la migration est rappelée dans [la fiche du niveau 3](https://github.com/baptistedev-fullstack/symfony-debutant-nv3/blob/main/docs/formations/03-migrations.md#le-cycle-de-travail).

## À retenir

- Une relation est une clé étrangère en base, et un objet en PHP.
- Le côté propriétaire a la colonne, et lui seul est enregistré.
- `ManyToMany` crée une table de jointure. Une information de plus sur le lien demande une entité.
- Le côté inverse est facultatif : ne gardez que les collections dont une page a besoin.
- `cascade` agit en PHP, `onDelete` dans la base. SQLite n'applique pas les clés étrangères par défaut.
