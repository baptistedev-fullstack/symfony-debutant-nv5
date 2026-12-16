<?php

namespace App\DataFixtures;

use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Tag;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\String\Slugger\SluggerInterface;

class AppFixtures extends Fixture
{
    private const CATEGORIES = ['PHP', 'Symfony', 'Métier'];

    private const TAGS = ['Débutant', 'Docker', 'Doctrine', 'Formulaires', 'Sécurité', 'Tests'];

    private const AUTHORS = ['Camille', 'Hugo', 'Inès', 'Louis', 'Manon', 'Nathan', 'Léa', 'Sacha'];

    private const COMMENTS = [
        'Merci, c\'est exactement ce que je cherchais.',
        'Très clair, je vais l\'essayer dès ce soir.',
        'Petite question : cela fonctionne aussi avec une version plus ancienne ?',
        'Bien expliqué, les exemples m\'ont beaucoup aidé.',
        'Je n\'avais jamais vu les choses sous cet angle, merci.',
        'Article utile, je le garde en favori pour la suite de ma formation.',
        'J\'ai rencontré ce problème la semaine dernière, voilà la solution.',
        'Un peu dense à la première lecture, mais très complet.',
    ];

    /** Nombre de commentaires de chaque article, dans l'ordre : aucun hasard, de 0 à 5. Le dernier, programmé, n'en a pas. */
    private const COMMENT_COUNTS = [2, 0, 5, 1, 3, 0, 4, 2, 1, 5, 0, 3, 2, 0, 5, 1, 3, 0, 4, 2, 1, 5, 0, 3, 0];

    public function __construct(private readonly SluggerInterface $slugger)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $categories = [];
        foreach (self::CATEGORIES as $name) {
            $categories[$name] = new Category($name, $this->slug($name));
            $manager->persist($categories[$name]);
        }

        $tags = [];
        foreach (self::TAGS as $name) {
            $tags[$name] = new Tag($name, $this->slug($name));
            $manager->persist($tags[$name]);
        }

        foreach ($this->articles() as $index => [$title, $summary, $category, $tagNames, $publishedAt, $paragraphs]) {
            $article = new Article(
                $title,
                $this->slug($title),
                $summary,
                implode("\n\n", $paragraphs),
                new DatePoint($publishedAt.' UTC'),
                $categories[$category],
            );
            foreach ($tagNames as $tagName) {
                $article->addTag($tags[$tagName]);
            }
            $manager->persist($article);

            for ($i = 0; $i < self::COMMENT_COUNTS[$index]; ++$i) {
                $manager->persist(new Comment(
                    $article,
                    self::AUTHORS[($index + $i) % count(self::AUTHORS)],
                    self::COMMENTS[($index * 3 + $i) % count(self::COMMENTS)],
                    // Un commentaire par jour et par rang après la publication, à 9 h 15 puis 14 h 40 en alternance.
                    new DatePoint(sprintf('%s +%d days %s UTC', substr($publishedAt, 0, 10), $i + 1, 0 === $i % 2 ? '09:15' : '14:40')),
                ));
            }
        }

        $manager->flush();
    }

    private function slug(string $text): string
    {
        return (string) $this->slugger->slug($text)->lower();
    }

    /**
     * @return list<array{string, string, string, list<string>, string, list<string>}>
     */
    private function articles(): array
    {
        return [
            [
                'Pourquoi apprendre PHP en 2026',
                'PHP reste l\'un des langages les plus utilisés sur le web. Voici pourquoi il vaut encore la peine de l\'apprendre, et par où commencer.',
                'PHP', ['Débutant'], '2026-01-05 08:30',
                [
                    'PHP fait tourner une grande partie du web, de WordPress aux applications Symfony ou Laravel. Le langage a beaucoup évolué : typage strict, énumérations, attributs, propriétés en lecture seule. Ce n\'est plus le PHP brouillon dont on se moque parfois.',
                    'Pour débuter, installez PHP et Composer, puis écrivez de petits scripts en ligne de commande. Vous comprendrez les variables, les tableaux et les fonctions sans avoir à configurer un serveur.',
                    'Passez ensuite à un framework. Il impose une structure, des conventions et des outils de test, ce qui vous fera progresser plus vite qu\'en écrivant tout à la main.',
                ],
            ],
            [
                'Bien typer ses fonctions en PHP',
                'Types de paramètres, types de retour, types nullables et unions : comment le typage rend le code PHP plus lisible et évite des bogues.',
                'PHP', ['Débutant', 'Tests'], '2026-01-12 09:00',
                [
                    'Déclarer le type d\'un paramètre et d\'un retour, c\'est écrire un contrat. Si une fonction attend un entier et reçoit « abc », PHP lève une TypeError au lieu de continuer avec une valeur douteuse.',
                    'Par défaut, PHP convertit pourtant sans rien dire ce qui ressemble à un entier : la chaîne « 5 » devient 5. Pour la refuser aussi, écrivez declare(strict_types=1) en tête du fichier qui appelle la fonction.',
                    'Le type nullable, noté avec un point d\'interrogation, dit qu\'une valeur peut être absente. Le type union, comme int|string, accepte plusieurs formes. Utilisez-les avec parcimonie : plus un type est précis, plus il vous protège.',
                ],
            ],
            [
                'Les énumérations en PHP : finis les chiffres magiques',
                'Une énumération représente un ensemble fermé de valeurs, comme les statuts d\'une commande. Elle remplace avantageusement les constantes éparpillées.',
                'PHP', ['Débutant', 'Doctrine', 'Formulaires'], '2026-01-19 10:15',
                [
                    'Avant PHP 8.1, on stockait un statut dans une constante ou, pire, dans un entier dont personne ne se souvenait de la signification. Une énumération donne un nom et un type à chaque valeur possible.',
                    'Une énumération peut être « adossée » à une chaîne ou à un entier, ce qui permet de la stocker en base avec Doctrine ou de l\'utiliser dans un champ de formulaire Symfony.',
                    'Vous pouvez aussi lui ajouter des méthodes, par exemple un libellé en français. Le code qui l\'utilise reste simple et une expression match sans cas par défaut lève une erreur si elle reçoit une valeur que vous avez oubliée.',
                ],
            ],
            [
                'Les attributs PHP : des métadonnées dans le code',
                'Routes, mappage Doctrine, contraintes de validation : les attributs ont remplacé les annotations. Voyons comment ils fonctionnent.',
                'PHP', ['Doctrine'], '2026-01-26 14:00',
                [
                    'Un attribut s\'écrit entre #[ et ], juste au-dessus d\'une classe, d\'une méthode ou d\'une propriété. Il ne change pas le comportement du code par lui-même : il décrit ce que le code représente.',
                    'Symfony et Doctrine lisent ces attributs par réflexion. Un attribut Route associe une adresse à un contrôleur, un attribut Column décrit une colonne de base de données. Tout reste au même endroit, sans fichier de configuration à côté.',
                ],
            ],
            [
                'Composer : gérer ses dépendances sans se perdre',
                'Composer installe les bibliothèques d\'un projet PHP. Différence entre composer.json et composer.lock, et gestes à connaître pour éviter les mauvaises surprises.',
                'PHP', ['Débutant'], '2026-02-02 08:45',
                [
                    'Le fichier composer.json liste ce dont votre projet a besoin, avec des contraintes de version. Le fichier composer.lock enregistre les versions exactes installées : c\'est lui qui garantit que toute l\'équipe travaille avec le même code.',
                    'Pour ajouter une bibliothèque, utilisez composer require plutôt que de modifier le fichier à la main. Pour ne mettre à jour qu\'un seul paquet, nommez-le : composer update vendor/paquet.',
                    'Enfin, ne committez jamais le dossier vendor. Il se reconstruit avec composer install à partir du fichier lock.',
                ],
            ],
            [
                'Écrire son premier contrôleur Symfony',
                'Un contrôleur reçoit une requête et renvoie une réponse. Création d\'une page avec la commande make:controller et rôle de chaque ligne générée.',
                'Symfony', ['Débutant'], '2026-02-09 09:30',
                [
                    'Dans Symfony, un contrôleur est une simple classe dont les méthodes répondent à des adresses. La commande make:controller en crée une pour vous, avec une route et un modèle Twig associés.',
                    'La méthode reçoit ce dont elle a besoin par injection : la requête, un service, une entité chargée depuis l\'adresse. Elle retourne un objet Response, souvent produit par render() à partir d\'un modèle.',
                    'Gardez les contrôleurs courts. La logique métier appartient à des services que vous pourrez tester sans passer par HTTP.',
                ],
            ],
            [
                'Le routage Symfony expliqué simplement',
                'Chemins, paramètres, contraintes et noms de routes : tout ce qu\'il faut savoir pour que les bonnes adresses mènent aux bons contrôleurs.',
                'Symfony', ['Débutant'], '2026-02-16 10:00',
                [
                    'Une route associe un chemin, comme /articles/{slug}, à un contrôleur. Le segment entre accolades est un paramètre que Symfony transmet à la méthode.',
                    'Donnez toujours un nom à vos routes et générez les liens avec path() dans Twig. Si vous changez un chemin, les liens restent justes, car ils dépendent du nom et non de l\'adresse écrite en dur.',
                ],
            ],
            [
                'Twig : afficher des données sans faille XSS',
                'Twig échappe les variables par défaut, mais le filtre raw peut tout défaire. Comment afficher du contenu venant d\'un utilisateur sans danger.',
                'Symfony', ['Sécurité', 'Débutant'], '2026-02-23 11:20',
                [
                    'Une faille XSS apparaît quand un texte saisi par un visiteur est affiché tel quel dans une page et exécuté comme du code par le navigateur. Twig protège de ce risque en échappant automatiquement chaque variable avec {{ }}.',
                    'Le filtre raw désactive cette protection. Réservez-le à du HTML que vous avez vous-même produit ou assaini, jamais à un commentaire ou à un nom saisi dans un formulaire.',
                    'Pour des retours à la ligne, préférez le filtre nl2br associé à l\'échappement, ou une feuille de style avec white-space: pre-line.',
                ],
            ],
            [
                'Doctrine ORM : mapper une entité pas à pas',
                'Une entité Doctrine est une classe PHP liée à une table. Création avec make:entity, choix des types de colonnes et mise en place des contraintes d\'unicité.',
                'Symfony', ['Doctrine', 'Débutant'], '2026-03-02 09:10',
                [
                    'Une propriété marquée de l\'attribut Column correspond à une colonne. L\'attribut précise le type et la longueur : une chaîne de 150 caractères, un texte long, une date. Une clé primaire générée par la base identifie chaque ligne.',
                    'Ajoutez unique: true sur une colonne pour que la base refuse les doublons, par exemple pour un identifiant d\'URL. Cette garantie vaut mieux qu\'une simple vérification en PHP, qui peut être contournée par deux requêtes simultanées.',
                    'Évitez les accesseurs inutiles. Une entité sans setter, créée par son constructeur, ne peut pas exister à moitié remplie.',
                ],
            ],
            [
                'Les migrations Doctrine : faire évoluer la base',
                'Une migration décrit un changement de schéma en SQL. Génération, relecture, exécution et retour arrière : le cycle complet.',
                'Symfony', ['Doctrine'], '2026-03-09 15:30',
                [
                    'Modifier une entité ne modifie pas la base. La commande make:migration compare vos classes au schéma réel et écrit le SQL nécessaire dans un fichier versionné.',
                    'Relisez toujours ce fichier avant de l\'exécuter : une colonne renommée apparaît parfois comme une suppression suivie d\'une création, ce qui détruirait les données. Lancez-le ensuite avec doctrine:migrations:migrate.',
                ],
            ],
            [
                'Relations Doctrine : ManyToOne, OneToMany et ManyToMany',
                'Un article appartient à une catégorie, reçoit des commentaires et porte des étiquettes. Comment exprimer ces liens et quel côté possède la relation.',
                'Symfony', ['Doctrine'], '2026-03-16 10:40',
                [
                    'Dans une relation ManyToOne, la clé étrangère est stockée du côté « plusieurs » : la table article contient l\'identifiant de sa catégorie. Le côté inverse, OneToMany, n\'ajoute aucune colonne : il sert seulement à lire la collection.',
                    'Une relation ManyToMany passe par une table de jointure que Doctrine crée seul, comme article_tag. Vous n\'avez pas à la mapper vous-même.',
                    'Ne déclarez le côté inverse que si vous en avez besoin. Chaque relation bidirectionnelle est un second endroit à garder synchronisé.',
                    'Enfin, pensez à l\'ordre : un attribut OrderBy sur la collection la trie à chaque chargement. Terminez par l\'identifiant, pour départager deux lignes de même date.',
                ],
            ],
            [
                'Formulaires Symfony : de la classe au HTML',
                'Un formulaire Symfony se décrit en PHP, se lie à un objet, puis s\'affiche en Twig. Les étapes de la création jusqu\'au traitement de la requête.',
                'Symfony', ['Formulaires'], '2026-03-23 09:00',
                [
                    'Avec make:form, vous obtenez une classe qui liste les champs et leurs types. Le contrôleur crée le formulaire, appelle handleRequest(), puis teste isSubmitted() et isValid() avant d\'enregistrer.',
                    'Côté Twig, form(form) suffit pour un premier affichage. Dès que vous voulez maîtriser le HTML, utilisez form_row, form_label et form_widget champ par champ.',
                    'Un formulaire lié à un objet de données dédié, plutôt qu\'à l\'entité, garde votre modèle à l\'abri des saisies invalides.',
                ],
            ],
            [
                'Valider les données avec le composant Validator',
                'Contraintes NotBlank, Length, Email ou Regex : où les déclarer, quand elles s\'exécutent et comment afficher des messages clairs en français.',
                'Symfony', ['Formulaires', 'Sécurité'], '2026-03-30 14:10',
                [
                    'Ne faites jamais confiance à ce que le navigateur envoie. Le composant Validator vérifie chaque donnée selon des contraintes que vous déclarez avec des attributs sur la classe.',
                    'Les messages d\'erreur sont personnalisables, avec l\'option message ou, pour Length, minMessage et maxMessage. Écrivez-les pour la personne qui remplit le formulaire : dites ce qu\'il faut corriger, pas ce qui a échoué techniquement.',
                ],
            ],
            [
                'Protéger ses formulaires avec le jeton CSRF',
                'Une attaque CSRF pousse un visiteur connecté à envoyer une requête à son insu. Le jeton CSRF de Symfony l\'en empêche, à condition de bien l\'utiliser.',
                'Symfony', ['Sécurité', 'Formulaires', 'Tests'], '2026-04-06 10:30',
                [
                    'La méthode classique place dans chaque formulaire un jeton secret, enregistré dans la session, que le serveur compare à la réception. Un site tiers ne peut pas le deviner, donc il ne peut pas forger une requête valide.',
                    'Ce blog utilise l\'autre méthode de Symfony, la protection sans état. Elle n\'a pas besoin de session : le serveur vérifie que l\'envoi vient bien du site, grâce aux en-têtes que le navigateur ajoute, comme Origin ou Referer. Le champ caché du formulaire ne contient alors aucun secret.',
                    'Le composant Form s\'en occupe seul. Pour un bouton de suppression écrit à la main, utilisez un petit formulaire en POST, jamais un lien : placez-y csrf_token() et contrôlez l\'envoi avec isCsrfTokenValid().',
                    'Dans vos tests fonctionnels, envoyez le formulaire depuis la page affichée au lieu de désactiver la protection : vous testez ainsi le comportement réel.',
                ],
            ],
            [
                'Docker Compose pour une base PostgreSQL locale',
                'Un fichier compose.yaml suffit pour lancer PostgreSQL sans l\'installer sur sa machine. Ports, volumes, vérification de santé et pièges courants.',
                'Symfony', ['Docker', 'Doctrine'], '2026-04-13 08:50',
                [
                    'Avec Docker Compose, la base de données devient une dépendance du projet, décrite dans un fichier versionné. Toute l\'équipe démarre la même version de PostgreSQL avec docker compose up -d.',
                    'Publiez le port sur 127.0.0.1 seulement pour que la base ne soit pas visible depuis le réseau. Un volume nommé conserve vos données entre deux démarrages ; docker compose down -v les supprime volontairement.',
                    'La Symfony CLI repère le conteneur et fournit la bonne variable DATABASE_URL aux commandes lancées avec symfony console.',
                ],
            ],
            [
                'Tester un contrôleur avec WebTestCase',
                'WebTestCase simule un navigateur sans le lancer. Envoyer une requête, suivre une redirection et vérifier le contenu de la page.',
                'Symfony', ['Tests'], '2026-04-20 11:00',
                [
                    'Un test fonctionnel crée un client avec static::createClient(), envoie une requête et inspecte la réponse. Il traverse le routage, le contrôleur et Twig comme en production, sans serveur web.',
                    'Utilisez des assertions précises : assertResponseIsSuccessful, assertSelectorTextContains, assertResponseRedirects. Elles produisent des messages d\'échec lisibles.',
                    'Un bon test échoue d\'abord. Si vous ne l\'avez jamais vu en rouge, vous ne savez pas s\'il vérifie vraiment quelque chose.',
                ],
            ],
            [
                'Isoler ses tests de la base de développement',
                'Un test qui efface la base de développement est un test dangereux. Utiliser SQLite pour les tests et recréer le schéma avant chaque cas.',
                'Symfony', ['Tests', 'Doctrine', 'Docker'], '2026-04-27 14:45',
                [
                    'Les tests doivent partir d\'un état connu. Une base SQLite dédiée, déclarée dans phpunit.dist.xml, évite de toucher aux données de développement et s\'exécute très vite.',
                    'Avant chaque test, supprimez puis recréez le schéma avec SchemaTool. Chaque test voit alors une base vide, quel que soit l\'ordre d\'exécution.',
                    'Dans un conteneur, une variable d\'environnement réelle l\'emporte sur le fichier .env : forcez la valeur dans la configuration de PHPUnit.',
                ],
            ],
            [
                'Les fixtures : des données d\'exemple reproductibles',
                'Des données de départ identiques à chaque chargement facilitent le développement et les tests. Comment les écrire sans recourir au hasard.',
                'Symfony', ['Doctrine', 'Tests'], '2026-05-04 09:20',
                [
                    'Une fixture est une classe qui crée des entités et les enregistre. La commande doctrine:fixtures:load vide la base avant de les charger : ne la lancez jamais sur des données que vous voulez garder.',
                    'Évitez les générateurs aléatoires. Avec des données fixes, une page affiche la même chose pour tout le monde, et un test peut compter sur « 25 articles » sans avoir à se demander pourquoi il y en a eu 24 ce matin.',
                ],
            ],
            [
                'Préparer son projet avant l\'été',
                'Avant de partir en vacances, quelques gestes évitent de revenir sur un projet cassé : dépendances, sauvegardes, documentation et tâches en cours.',
                'Métier', ['Débutant'], '2026-05-11 10:10',
                [
                    'Quand on s\'absente plusieurs semaines, on oublie vite où l\'on s\'est arrêté. Notez dans un fichier ce qui est terminé, ce qui reste à faire et la commande pour lancer les tests.',
                    'Mettez à jour les dépendances qui ont des correctifs de sécurité et vérifiez que la suite de tests passe. Mieux vaut découvrir un problème avant son départ qu\'à son retour.',
                    'Terminez par une sauvegarde de la base et par un commit propre, sur une branche dont le nom dit ce que vous faisiez.',
                ],
            ],
            [
                'Estimer le temps d\'une fonctionnalité',
                'Une estimation n\'est pas une promesse. Découper le travail, compter les inconnues et garder une marge pour les tests et la relecture.',
                'Métier', [], '2026-05-18 15:00',
                [
                    'Estimer une fonctionnalité d\'un bloc mène presque toujours à se tromper. Découpez-la en petites tâches de quelques heures : les erreurs sur chacune se compensent en partie.',
                    'Ajoutez explicitement le temps des tests, de la documentation et de la relecture. Ce sont les premiers postes sacrifiés quand le calendrier se resserre, et ceux qu\'on regrette le plus ensuite.',
                ],
            ],
            [
                'Relire le code d\'un collègue avec bienveillance',
                'Une revue de code réussie améliore le code et l\'équipe. Quoi regarder, comment formuler une remarque et quand dire simplement bravo.',
                'Métier', [], '2026-05-26 09:40',
                [
                    'Commencez par comprendre ce que le changement doit faire. Lisez les tests en premier : ils racontent l\'intention mieux que le code lui-même.',
                    'Formulez vos remarques comme des questions ou des propositions, avec la raison. « Que se passe-t-il si la liste est vide ? » aide davantage que « c\'est faux ».',
                    'Ne vous limitez pas aux critiques : signaler une solution élégante encourage à recommencer.',
                ],
            ],
            [
                'Lire une trace d\'erreur sans paniquer',
                'Une exception PHP affiche une longue pile d\'appels. Savoir où regarder en premier permet de trouver la cause en quelques minutes.',
                'PHP', ['Débutant', 'Tests'], '2026-06-08 08:35',
                [
                    'Commencez par le message, tout en haut : il dit presque toujours ce qui ne va pas. Regardez ensuite la première ligne de la pile qui pointe vers votre propre code, et non vers le dossier vendor.',
                    'Reproduisez le problème dans un test avant de corriger. Une fois le test au vert, l\'erreur ne reviendra pas sans que vous le sachiez.',
                ],
            ],
            [
                'Pagination : afficher une longue liste sans tout charger',
                'Charger mille articles pour en afficher dix est un gaspillage. Limite, décalage, total et jointures : paginer proprement avec Doctrine.',
                'Symfony', ['Doctrine'], '2026-06-15 10:25',
                [
                    'Une page ne doit lire que ce qu\'elle affiche. On limite le nombre de lignes et on décale le point de départ selon le numéro de page, avec un tri stable pour que deux pages ne se chevauchent pas.',
                    'Dès qu\'une requête joint une collection, comme les étiquettes d\'un article, la limite s\'applique aux lignes et non aux articles. Le Paginator de Doctrine corrige ce défaut : il cherche d\'abord les identifiants des articles de la page, puis charge ces articles.',
                    'Refusez les numéros de page invalides avec une erreur 404 plutôt que d\'afficher une page vide.',
                ],
            ],
            [
                'Le profileur Symfony : traquer les requêtes inutiles',
                'La barre de débogage compte les requêtes SQL de chaque page. Repérer le problème des « N+1 requêtes » et le corriger par une jointure.',
                'Symfony', ['Doctrine', 'Tests'], '2026-06-30 16:00',
                [
                    'Le problème N+1 survient quand une boucle déclenche une requête par élément : une pour la liste, puis une pour les étiquettes de chaque article. La première version de la liste de ce blog le faisait pour les étiquettes et pour les commentaires : 9 requêtes avec 2 articles, 25 avec 10.',
                    'Le profileur indique le nombre exact de requêtes et leur durée. Une jointure avec addSelect() charge les étiquettes en même temps que les articles, et une requête groupée compte les commentaires de toute la page.',
                    'Mieux encore, comptez les requêtes dans un test : si quelqu\'un retire la jointure, le test échoue au lieu de laisser la page ralentir en silence.',
                ],
            ],
            [
                'Un article programmé',
                'Cet article est prévu pour une date lointaine. Il ne doit apparaître ni dans la liste, ni par son adresse directe, tant que sa date n\'est pas arrivée.',
                'Symfony', ['Tests'], '2035-01-01 08:00',
                [
                    'Un contenu programmé existe déjà en base, mais il reste invisible du public jusqu\'à sa date de publication. Ce comportement se vérifie dans les tests avec une horloge simulée.',
                    'Le visiteur qui connaît l\'adresse reçoit une erreur 404, comme si l\'article n\'existait pas. Il ne peut pas non plus le commenter.',
                ],
            ],
        ];
    }
}
