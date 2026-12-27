# Passation

Vérifié le 27 décembre 2026 au commit `fe9d301`.

Ce document suffit pour comprendre le code et le faire évoluer. Il se complète par :

- [DONNEES.md](DONNEES.md) : tables, liens et états
- [EXPLOITATION.md](EXPLOITATION.md) : mise en ligne, variables, sauvegardes, pannes
- [DEMO.md](DEMO.md) : données et comptes de démonstration
- [../DESIGN.md](../DESIGN.md) : règles d'interface

## 1. En bref

- **But :** permettre aux clients d'un restaurant ou d'un maquis de commander depuis leur téléphone, sans compte, et à l'équipe de suivre la commande jusqu'à la caisse. Chaque restaurant paie un abonnement à la plateforme.
- **État :** démonstration publique en ligne. Aucun restaurant réel ne l'utilise encore.
- **Ce qui fonctionne :** commande à table, à emporter et en livraison, réservations, cuisine, caisse, statistiques, équipe, abonnements, administration de la plateforme.
- **Pas encore essayé en réel :** le paiement des abonnements par Jèko.
- **Volontairement absent :** le paiement en ligne des commandes, l'envoi d'une commande sans réseau.

| Terme | Sens |
|---|---|
| Grin | Groupe d'amis assis en rond pour discuter. A donné son nom au projet |
| Maquis | Restaurant populaire en plein air |
| `Gerant` dans le code | Tous les écrans d'un restaurant, quel que soit le rôle |
| Plateforme | Le service Au Grin lui-même : administrateur et support |
| Forfait, `plan` | Offre d'abonnement, avec un nombre de tables et de menus |

## 2. Lancer le projet

Les prérequis et l'installation sont dans le [README](../README.md#installation). Les données fictives et les comptes sont dans [DEMO.md](DEMO.md).

## 3. Architecture

Un seul projet Laravel 13, avec des pages préparées par le serveur en Blade. Alpine gère le panier et les écrans en direct, Tailwind 3 le style, GSAP les animations des pages publiques. Il n'y a pas d'API séparée.

Une requête traverse les middlewares, puis un contrôleur qui valide les données et vérifie les droits. La règle métier est dans un service, qui ouvre la transaction et pose les verrous.

```mermaid
flowchart LR
    client["Client, sans compte"] --> public["/r et /menu"]
    equipe["Équipe du restaurant"] --> dashboard["/dashboard"]
    plateforme["Plateforme"] --> admin["/admin"]
    public --> services["app/Services"]
    dashboard --> services
    admin --> services
    services --> base[("Base de données")]
    services <--> jeko["Jèko"]
    jeko -->|"notification signée"| webhook["/jeko/webhook"]
    webhook --> services
```

### Où se trouve quoi

| Sujet | Emplacement |
|---|---|
| Routes, avec le droit exigé par chacune | `routes/web.php`, `routes/auth.php` |
| Règles métier | `app/Services` |
| Rôles, permissions, états | `app/Enums` |
| Contrôleurs par public | `app/Http/Controllers/{Client,Gerant,Admin,Auth}` |
| Vues par public | `resources/views/{public,client,gerant,admin,auth}` |
| Composants d'interface | `resources/views/components` |
| Couleurs, polices, espacements | `resources/css/tokens.css` |
| Interactions | `resources/js` : `cart` (panier), `track` (suivi du client), `panel` (équipe), `motion` (animations) |
| Mode hors ligne | `public/sw.js`, `public/offline.html` |
| Messages de validation en français | `resources/lang/fr` |
| Commandes et tâches planifiées | `app/Console/Commands`, `routes/console.php` |
| Limites de débit, proxys | `app/Providers/AppServiceProvider.php` |

### Services

| Service | Rôle |
|---|---|
| `OrderService` | Crée une commande, la fait avancer, l'annule |
| `PaymentService` | Encaisse, rembourse, ouvre et vérifie un paiement en ligne |
| `CashSessionService` | Ouvre et clôture la caisse |
| `SubscriptionService` | Essai, période payée, changement de forfait, limites |
| `JekoService` | Seul endroit qui parle à Jèko |
| `StatsService` | Ventes, plats les plus demandés, évolution |
| `MenuPresenter` | Prépare la carte pour le panier |
| `QrCodeService`, `FileUploadService` | QR codes des tables, photos redessinées en WebP |
| `TwoFactorService` | Double authentification et codes de secours |

### Middlewares

| Middleware | Rôle |
|---|---|
| `SecurityHeaders` | En-têtes de sécurité et politique de contenu |
| `EnsureActiveAccount` | Déconnecte un compte désactivé |
| `EnsureStaff`, `EnsureRestaurantExists` | Réservent `/dashboard` à l'équipe d'un restaurant déjà configuré |
| `EnsureTwoFactor` | Exige le code quand la double authentification s'applique |
| `ProtectDemo` | Limite les actions dans la démonstration |

### Commandes

| Commande | Usage |
|---|---|
| `app:create-admin` | Crée un administrateur de la plateforme |
| `app:reset-two-factor {email}` | Retire la double authentification d'une personne qui a tout perdu |
| `payments:check {--hours=1}` | Relit chez Jèko les paiements sans réponse. Lancée toutes les cinq minutes, et sur 72 heures deux fois par jour |
| `demo:refresh` | Ramène les dates de la démonstration au présent |

### Par où commencer la lecture

`routes/web.php`, puis `app/Enums/Role.php`, `app/Services/OrderService.php` et `app/Services/PaymentService.php`.

## 4. Choix techniques

| Choix | Raison | Alternative écartée | Ce qui ferait changer d'avis |
|---|---|---|---|
| Pages Blade et Alpine | Peu de code à télécharger sur un petit téléphone et une connexion faible | Application en React ou Vue avec une API | Une application mobile native |
| Un seul projet | Un seul déploiement, une seule base, simple à reprendre | Services séparés | Une charge que le serveur ne tient plus |
| Interrogation du serveur toutes les 8 à 30 secondes | Aucun serveur supplémentaire, suffisant pour quelques dizaines de restaurants | WebSockets avec Laravel Reverb | Beaucoup plus de restaurants connectés en même temps |
| Pas d'envoi de commande hors ligne | Une commande oubliée ou en double coûte plus cher qu'un nouvel essai. Le panier est gardé | File d'attente dans le navigateur | Une demande réelle, avec un contrôle des doublons |
| Commandes payées sur place | L'argent d'une commande appartient au restaurant et ne doit pas passer par le compte de la plateforme | Tout encaisser sur un seul compte | L'accès au programme Service Provider de Jèko, qui donne une clé et un magasin par restaurant |
| Jèko pour les abonnements | Accepte Wave, Orange Money, MTN MoMo et Moov Money | CinetPay puis Paystack, essayés dans le code et retirés | Un prélèvement automatique, que Jèko ne documente pas |
| État du paiement relu chez Jèko | Une notification peut être fausse, perdue ou répétée | Croire la notification | Rien |
| Un remboursement est un paiement négatif | La caisse et l'historique restent exacts | Modifier ou effacer le paiement | Rien |

## 5. Règles à ne pas casser

1. **Le prix vient du serveur.** `OrderService` relit plats, options et frais. Le navigateur n'envoie que des identifiants et des quantités.
2. **Un paiement en ligne est relu chez Jèko.** La notification doit être signée, et n'est qu'un signal. Montant et devise sont comparés.
3. **Rien ne s'efface dans les ventes.** Un plat supprimé garde son nom et son prix dans les anciennes commandes.
4. **La caisse se verrouille par le restaurant.** Dans `PaymentService` et `CashSessionService`, ne rien lire du restaurant avant `lockForUpdate()`.
5. **Chaque donnée appartient à un restaurant.** Tout contrôleur vérifie cette appartenance avant de lire ou modifier.
6. **La cuisine ne voit pas les montants**, y compris dans les réponses JSON.
7. **Le code d'une table est secret.** `access_code` change à chaque nouveau QR code. Sans lui, on pourrait commander à distance en devinant un numéro.
8. **Le service worker ne garde que les pages publiques.** Ne jamais y ajouter une page d'équipe ou de compte. Changer `VERSION` quand son contenu change.
9. **Les jours d'essai ne se convertissent pas.** Un changement de forfait convertit les jours payés, jamais les jours offerts.
10. **Une page n'a ni script en ligne, ni ressource d'un autre domaine.** La politique de contenu les bloque. Les données passent par le composant `x-data` (`resources/views/components/data.blade.php`), les polices sont hébergées avec le site. `unsafe-eval` est autorisé parce qu'Alpine en a besoin.
11. **Le rôle ne se remplit jamais depuis un formulaire** sans passer par `Role::manageableRoles()`.

| Règle | Tests, dans `tests/Feature` sauf mention |
|---|---|
| 1 | `ClientOrderTest`, `OperationsTest` |
| 2 et 9 | `PaymentTest`, `JekoTest` |
| 3 et 5 | `ManagerTest` |
| 6 | `ScreensTest`, pour les pages seulement |
| 7 | `SecurityReviewTest` |
| 10 | `AdminAndSecurityTest` |
| 11 | `AdminAndSecurityTest`, `tests/Unit/RoleTest.php` |
| 4 et 8 | Aucun. À relire avec attention |

## 6. Faire évoluer le projet

### Ajouter un écran pour l'équipe

L'écran des réservations est un bon exemple, court et complet.

1. **Droit.** Ajouter une entrée dans `app/Enums/Permission.php`, puis la donner aux rôles dans `app/Enums/Role.php`. Le propriétaire reçoit tout ce qui est dans `$manager`.
2. **Données.** Créer une migration et un modèle, avec `$fillable` et la relation dans `Restaurant`. Ne jamais modifier une migration déjà fusionnée.
3. **Règle métier.** L'écrire dans un service si elle dépasse la lecture ou l'enregistrement simple.
4. **Route.** L'ajouter dans `routes/web.php`, avec `can:` et la permission. Exemple : `reservations.manage`.
5. **Contrôleur.** Valider les données et vérifier que l'objet appartient au restaurant. Exemple : `app/Http/Controllers/Gerant/ReservationController.php`.
6. **Vue.** Partir des composants existants, penser à 360 px d'abord, suivre `DESIGN.md`. Ajouter l'entrée du menu dans `resources/views/layouts/panel.blade.php`.
7. **Démonstration.** Un nouveau formulaire est refusé dans la démonstration tant que sa route n'est pas dans la liste `ALLOWED` de `ProtectDemo`.
8. **Tests.** Vérifier le cas normal, le mauvais rôle et le mauvais restaurant.

Si le client dépose lui-même la donnée, ajouter un contrôleur dans `Client`, une route publique limitée par `throttle:client-actions` et un formulaire dans `resources/views/public` ou `client`. Exemple : `app/Http/Controllers/Client/ReservationController.php` et la route `public.reservation`.

### Conventions

- Code, identifiants et messages de commit en anglais. Textes affichés et documentation en français.
- Une branche par sujet, puis une pull request vers `main`. Les tests GitHub doivent passer.
- Un message de commit commence par un verbe : `Add`, `Fix`, `Require`.
- Formatage par Pint : `vendor/bin/pint`.

## 7. Tests et qualité

| Commande | Ce qu'elle vérifie | Dernier résultat |
|---|---|---|
| `php artisan test` | 106 tests, sur une base SQLite en mémoire | Réussis le 27 décembre 2026 |
| `vendor/bin/pint --test` | Formatage | Réussi le 27 décembre 2026 |
| `composer audit`, `npm audit` | Failles connues des dépendances | npm : aucune. Composer : deux alertes sur `nesbot/carbon`, une moyenne et une faible, le 27 décembre 2026 |

Construire l'interface avant les tests, avec `npm run build`. L'option `--parallel` ne marche pas : le paquet `brianium/paratest` n'est pas installé. Pour un seul fichier : `php artisan test tests/Feature/PaymentTest.php`.

GitHub lance les tests et construit l'image de démonstration à chaque pull request (`.github/workflows/tests.yml`).

**Non couvert par les tests :** un vrai paiement chez Jèko, l'envoi réel de courrier, les verrous de caisse sur MySQL, le mode hors ligne et l'apparence des écrans. À vérifier à la main.

## 8. Pièges connus

| Symptôme | Cause | Solution |
|---|---|---|
| `composer install` refuse la version de PHP | Les dépendances verrouillées demandent PHP 8.4.1 | Mettre PHP à jour |
| `composer setup` s'arrête après 300 secondes | Composer limite la durée d'un script | Lancer `composer install` d'abord, puis `composer setup` |
| Erreur « Vite manifest not found » | L'interface n'est pas construite | `npm run build` |
| Photos ou QR codes cassés en local | `APP_URL` ne correspond pas à l'adresse ouverte | Mettre l'adresse complète avec son port, puis recharger les données |
| Extension manquante sous Windows | Le PHP installé par `winget` n'a pas de `php.ini` | Voir les prérequis du README |
| Aucun forfait, pas d'essai | Une base neuve n'en contient pas | [EXPLOITATION.md](EXPLOITATION.md#créer-les-forfaits), ou le jeu de démonstration en local |
| Un paiement ne part pas en local | Jèko exige des adresses de retour en HTTPS et n'a pas de mode test | Utiliser les réponses simulées de `tests/Concerns/FakesJeko.php` |
| Un script marche en local et pas en ligne | La politique de contenu est désactivée quand `APP_ENV=local`, pour le serveur de Vite | Essayer avec `APP_ENV=production` et `npm run build` |
| Une action répond « La démonstration ne permet pas cette action » | `APP_DEMO` est actif | Normal en démonstration, voir `ProtectDemo` |

## 9. Reste à faire

| Priorité | Tâche | Pourquoi | Où commencer |
|---|---|---|---|
| Haute | Passer `nesbot/carbon` à 3.17.0 ou plus | Deux alertes publiées le 26 décembre 2026 : une date très longue peut occuper le processeur | `composer.lock` |
| Haute | Choisir un hébergement durable en HTTPS | Render gratuit efface tout à chaque arrêt | [EXPLOITATION.md](EXPLOITATION.md) |
| Haute | Créer les forfaits sans ligne de commande | Une base de production neuve n'en a aucun | `app/Http/Controllers/Admin/PlanController.php` |
| Haute | Faire un premier paiement réel chez Jèko | Jamais essayé | `app/Services/JekoService.php` |
| Haute | Automatiser les sauvegardes | Rien n'est fourni | [EXPLOITATION.md](EXPLOITATION.md#sauvegarder) |
| Normale | Prévenir un propriétaire avant la fin de son abonnement par message | Rien n'est envoyé, il doit ouvrir l'application | `routes/console.php` |
| Normale | Paiement en ligne des commandes | Attend le programme Service Provider de Jèko | `PaymentService::acceptsOnline` |
| Normale | Porter la limite de `composer setup` au-delà de cinq minutes | L'installation échoue sur une machine lente | `composer.json` |
| Basse | Compte livreur, impression de ticket, SMS | Non prévus dans cette version | |

**Limites à connaître**

- Un abonnement enregistré à la main ne ferme pas le paiement en ligne resté en attente. S'il aboutit plus tard, la période compte deux fois.
- Les remboursements d'un paiement en ligne se font à la main. L'application enregistre ceux qui sont dus dans le journal.

## 10. Ce qui a été vérifié pour ce document

| Élément | Vérifié | Comment |
|---|---|---|
| Installation | Oui | `composer install`, puis `composer setup`, dans une copie neuve |
| Lancement | Oui | Copie neuve ouverte dans un navigateur |
| Données de démonstration | Oui | `migrate:fresh --seed` dans la copie neuve |
| Tests et formatage | Oui | Lancés dans la copie neuve |
| Création des forfaits | Oui | Commande lancée sur une base vide |
| Démonstration en ligne | Oui | Pages publiques et écrans de l'équipe ouverts |
| Installation en production, mise à jour, sauvegarde | Non | Aucun serveur de production |
| Paiement réel | Non | Aucune clé Jèko dans le projet |
