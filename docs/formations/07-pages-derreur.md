# 7. Les pages d'erreur

## Ce que c'est

Quand une page ne peut pas être affichée, le serveur répond avec un **statut** qui dit pourquoi, et une page pour le visiteur. Deux familles :

| Famille | Sens | Exemple ici |
|---|---|---|
| `4xx` | La demande n'est pas bonne | 404 pour une adresse inconnue, 405 pour un `POST` sur `/`, 422 pour un commentaire refusé |
| `5xx` | Le serveur a échoué | 500 si la base est arrêtée |

Symfony affiche par défaut une page d'erreur en anglais. Ce projet écrit les siennes.

## Pourquoi ça existe

La différence entre 404 et 500 compte pour tout le monde. Une 404 dit « cherchez ailleurs » ; une 500 dit « nous avons un problème ». Un moteur de recherche oublie la première et réessaie la seconde. Une personne qui surveille le site s'inquiète de la seconde seulement.

La règle à tenir : **une adresse mal écrite ne doit jamais donner une 500**. Si elle en donne une, c'est un bogue, même si l'adresse est absurde.

## Où le voir dans ce projet

- [templates/bundles/TwigBundle/Exception/error404.html.twig](../../templates/bundles/TwigBundle/Exception/error404.html.twig) : la page 404.
- [templates/bundles/TwigBundle/Exception/error.html.twig](../../templates/bundles/TwigBundle/Exception/error.html.twig) : toutes les autres erreurs.
- [src/Controller/ArticleController.php](../../src/Controller/ArticleController.php) : les 404 levées par le code.
- [config/routes/framework.yaml](../../config/routes/framework.yaml) : la route d'aperçu, en `dev`.
- [tests/Controller/ErrorPageTest.php](../../tests/Controller/ErrorPageTest.php) et [tests/verifier-postgresql.sh](../../tests/verifier-postgresql.sh) : les contrôles.

## Comment lire ce code

### D'où vient une 404

Quatre endroits peuvent en produire une. Seul le troisième est une ligne écrite par nous :

| Origine | Exemple |
|---|---|
| Le routeur : aucune route ne correspond | `/inconnue`, ou `/article/Majuscules` à cause de l'exigence sur `slug` |
| Un attribut qui refuse sa valeur | `/?page=abc`, refusé par `#[MapQueryParameter]` |
| Le contrôleur | `throw $this->createNotFoundException('Page inexistante.')` |
| Un argument entité introuvable | `/article/inconnu` : la closure de `#[MapEntity]` rend `null` |

Dans les quatre cas, une **exception** est levée et le code s'arrête là. Symfony la transforme en réponse. Le message, comme `Page inexistante.`, est destiné aux développeurs : il paraît dans la page de debug, jamais dans la page du visiteur.

Une exception que personne n'a prévue, par exemple une erreur de la base, devient une 500.

### La page de debug cache votre page

En `dev`, ouvrez <http://localhost:8080/inconnue> : vous voyez la **page de debug** de Symfony, pas la page du projet. Elle montre l'exception, les fichiers traversés et la requête. C'est utile pour corriger, et dangereux en public.

Le choix dépend du mode debug :

| Mode debug | Page affichée |
|---|---|
| Actif (`dev`) | La page de debug de Symfony |
| Inactif (`prod`) | La page du projet |

### Voir sa page sans quitter `dev` : `/_error/404`

Symfony fournit une route d'aperçu. La recette l'a déclarée dans [config/routes/framework.yaml](../../config/routes/framework.yaml), sous `when@dev` :

| Adresse | Page obtenue |
|---|---|
| <http://localhost:8080/_error/404> | `Cette page n'existe pas.` |
| <http://localhost:8080/_error/500> | `Une erreur est survenue.` |
| <http://localhost:8080/_error/403> | `Une erreur est survenue.` aussi |

La réponse porte le statut demandé. Cette route n'existe ni en `test` ni en `prod`.

### Comment Symfony choisit le template

Quand le mode debug est inactif, il cherche dans cet ordre :

1. `error404.html.twig`, avec le numéro exact du statut ;
2. `error.html.twig`, pour tous les autres ;
3. sinon, sa propre page, en anglais.

Le chemin `templates/bundles/TwigBundle/Exception/` n'est pas choisi au hasard. Un fichier placé dans `templates/bundles/NomDuBundle/` **remplace** le template du même nom dans ce bundle. La règle vaut pour tous les bundles, et évite de modifier `vendor/`.

### Pourquoi `error.html.twig` est autonome

La page 404 étend `base.html.twig` : elle garde l'en-tête et le lien vers la liste. Le site fonctionne, seule l'adresse est mauvaise.

La page générale, elle, n'étend rien. Elle s'affiche quand **quelque chose est cassé**, et on ne sait pas quoi. Si c'est le template de base, ou la session qu'il lit pour les messages flash, une page d'erreur qui s'en sert échouerait à son tour. Le visiteur ne verrait alors rien d'utile.

Elle contient donc tout ce qu'il lui faut : un peu de CSS dans la page, aucun script, et un lien écrit en dur, `href="/"`, plutôt qu'un appel à `path()`.

Elle n'affiche ni message technique ni numéro d'erreur. Symfony donne pourtant au template les variables `status_code`, `status_text` et `exception`. Un message d'exception peut contenir un morceau de requête SQL ou un chemin de fichier, qui n'ont rien à faire sous les yeux d'un inconnu. Ces détails vont dans les journaux.

**Une limite de la page 404** : elle étend `base.html.twig`, donc elle dépend de la session. Si la session tombe en panne, une 404 peut devenir une 500. C'est un compromis accepté ici pour garder la navigation.

### Tester une page d'erreur

Les tests tournent avec le mode debug actif, donc avec la page de debug. [ErrorPagesTrait](../../tests/ErrorPagesTrait.php) demande à Symfony, pour chaque requête, la page destinée aux visiteurs :

```php
$client = $this->createClientWithErrorPages();
$crawler = $client->request('GET', '/cette-page-n-existe-pas');

$this->assertResponseStatusCodeSame(404);
$this->assertSelectorTextContains('h1', 'Cette page n\'existe pas.');
```

Pour la page générale, il faut une erreur facile à provoquer. `testOtherErrorsAreInFrench()` envoie un `POST` sur `/`, qui n'accepte que `GET` : la réponse est une 405. Le test vérifie aussi ce que la page **ne contient pas**, comme `Exception` ou `vendor/`.

Aucune adresse ne provoque une 500 sur demande, et c'est heureux. Le troisième test rend donc le template directement, avec une exception qui contient `secret technique`, et vérifie que ce texte n'apparaît pas.

**Le piège de `['debug' => false]`.** `createClient(['debug' => false])` montre aussi les vraies pages d'erreur, et c'est plus court. Mais sans le mode debug, Symfony ne vérifie plus si vos fichiers ont changé : il garde les templates et les routes déjà compilés dans `var/cache/test/`. Vous cassez un template, et le test reste vert, car il lit l'ancienne version. La CI ne le montre pas : elle part toujours d'un cache vide. Ce réglage fausse aussi la mesure des requêtes : voir [la fiche 3](03-probleme-n-plus-un.md#deux-pièges-de-mesure).

### Chasser les 500 sur la vraie base

Certaines valeurs ne posent problème qu'à PostgreSQL. Le script [tests/verifier-postgresql.sh](../../tests/verifier-postgresql.sh) les envoie au site en marche et exige une 404 ou une 422 : UTF-8 invalide, octet nul, année 1, numéro de page gigantesque. [ci-cd.md](../ci-cd.md#le-site-contre-postgresql) détaille ce qu'il prouve, et ce qu'il ne prouve pas.

## Commandes officielles utilisées

Aucune commande ne crée ces templates : on crée les dossiers et les fichiers à la main.

```bash
php bin/console debug:router
```

En `dev`, la liste contient `_preview_error`, la route d'aperçu `/_error/{code}.{_format}`.

```bash
php bin/console lint:twig templates
```

Vérifie aussi les templates d'erreur. C'est précieux : personne ne les ouvre au quotidien.

## À retenir

- 4xx : la demande est mauvaise. 5xx : le serveur a échoué.
- Aucune adresse, même absurde, ne doit donner une 500.
- `templates/bundles/TwigBundle/Exception/` remplace les pages de Symfony ; `/_error/404` les montre en `dev`.
- Une page d'erreur générale ne doit dépendre de rien, et ne rien révéler.
- Un test de page d'erreur garde le mode debug et demande la page des visiteurs. Avec `['debug' => false]`, il pourrait lire un ancien template.
- Cassez le code exprès : un test qui reste vert ne protège rien.
