# Données

Le schéma vient des migrations, dans `database/migrations`. Ce document explique à quoi servent les tables et ce qui les relie. En cas de doute, les migrations font foi.

La base est SQLite en développement et dans la démonstration, MySQL ou MariaDB en production.

## Vue d'ensemble

```mermaid
erDiagram
    plans |o--o{ restaurants : "forfait actuel"
    users ||--o{ restaurants : "propriétaire"
    restaurants |o--o{ users : "équipe"
    restaurants ||--o{ menus : ""
    menus ||--o{ categories : ""
    categories ||--o{ dishes : ""
    dishes ||--o{ option_groups : ""
    option_groups ||--o{ options : ""
    restaurants ||--o{ restaurant_tables : ""
    restaurants ||--o{ delivery_zones : ""
    restaurants ||--o{ reservations : ""
    restaurants ||--o{ orders : ""
    restaurant_tables |o--o{ orders : ""
    orders ||--o{ order_items : ""
    dishes |o--o{ order_items : ""
    orders |o--o{ payments : ""
    subscriptions |o--o{ payments : ""
    cash_sessions |o--o{ payments : ""
    restaurants ||--o{ cash_sessions : ""
    restaurants ||--o{ subscriptions : ""
    plans ||--o{ subscriptions : ""
    restaurants |o--o{ activity_logs : ""
```

## Conventions

- **Un restaurant, un périmètre.** Presque toutes les tables remontent à `restaurants`. Un contrôleur vérifie cette appartenance avant de lire ou de modifier.
- **Les montants sont en francs CFA**, sans centimes. Seul `JekoService` multiplie par 100, car Jèko le demande.
- **Les heures sont en UTC**, qui est aussi l'heure d'Abidjan. Pour un pays avec un décalage, il faudra revoir `timezone` dans `config/app.php` et le découpage des journées dans `StatsService`.
- **Les adresses publiques n'exposent pas les numéros internes.** Le lien de suivi d'une commande utilise `orders.public_id`. `reservations.public_id` existe aussi, sans lien pour le moment.

## Tables

### Comptes et restaurants

| Table | Rôle | À savoir |
|---|---|---|
| `users` | Tous les comptes : plateforme et équipes | `role` suit `App\Enums\Role`. `restaurant_id` est vide pour la plateforme. `is_active` ferme un compte. `platform_blocked_at` indique un blocage par la plateforme, qu'un gérant ne peut pas lever |
| `restaurants` | Un restaurant et ses réglages | `user_id` est le propriétaire. `is_active` : suspendu ou non par la plateforme. `is_taking_orders` : pause choisie par le restaurant. `subscription_expires_at` décide de l'accès des clients. `trial_ends_at` garde la fin de l'essai |
| `activity_logs` | Journal des actions sensibles | `user_name` est recopié pour rester lisible après la suppression du compte |

### Carte et salle

| Table | Rôle | À savoir |
|---|---|---|
| `menus`, `categories`, `dishes` | La carte | Seuls les menus actifs sont visibles. `is_available` marque une rupture, `is_featured` un plat mis en avant |
| `option_groups`, `options` | Choix d'un plat, comme la cuisson ou un accompagnement | `min_choices` et `max_choices` sont contrôlés par `OrderService` |
| `restaurant_tables` | Tables et QR codes | `access_code` est le secret contenu dans le QR code. `waiter_called_at` signale un appel |
| `delivery_zones` | Zones et frais de livraison | |
| `reservations` | Demandes de réservation | `pending`, `confirmed`, `honored` ou `declined` |

### Ventes et caisse

| Table | Rôle | À savoir |
|---|---|---|
| `orders` | Une commande | `type` : `dine_in`, `takeaway` ou `delivery`. Le numéro de table et la zone sont recopiés pour survivre à une suppression |
| `order_items` | Lignes d'une commande | Nom, prix et options du plat sont recopiés au moment de la vente |
| `payments` | Tout mouvement d'argent | Lié à une commande ou à un abonnement. Un remboursement est une ligne de montant négatif |
| `cash_sessions` | Une ouverture de caisse, de l'ouverture à la clôture | Une seule ouverte par restaurant. L'écart est `counted_amount` moins `expected_amount` |

### Abonnements

| Table | Rôle | À savoir |
|---|---|---|
| `plans` | Forfaits | Vide après une installation en production. `is_active` : en vente ou non. Voir [EXPLOITATION.md](EXPLOITATION.md) |
| `subscriptions` | Chaque période achetée | `months` vaut 1 ou 12 depuis l'écran du propriétaire, de 1 à 12 depuis la plateforme |

Les tables `sessions`, `cache`, `jobs`, `failed_jobs`, `job_batches` et `password_reset_tokens` appartiennent à Laravel. Aucune tâche n'est envoyée dans la file d'attente aujourd'hui.

## États

### Commande (`orders.status`)

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> preparing
    preparing --> ready
    ready --> served
    pending --> cancelled
    preparing --> cancelled
    ready --> cancelled
    served --> cancelled
```

Une commande ne fait qu'avancer et peut sauter une étape. Les règles sont dans `OrderStatus::canBecome`, et les étapes ouvertes à chaque rôle dans `Role::allowedStatuses`. L'annulation passe par `OrderService::cancel` : si la commande est déjà payée, elle déclenche un remboursement, réservé au gérant et au propriétaire.

### Paiement d'une commande (`orders.payment_status`)

`pending`, puis `paid`, puis éventuellement `refunded`.

### Mouvement d'argent (`payments.status`)

| État | Sens |
|---|---|
| `pending` | Paiement en ligne ouvert, réponse attendue |
| `success` | Argent reçu, ou rendu si le montant est négatif. Définitif |
| `failed` | Échec. Relu quand même, car le client peut réessayer sur la même page |
| `mismatch` | Montant insuffisant ou autre devise. À traiter à la main, avec une erreur critique dans les journaux |

`transaction_id` est la référence créée par Au Grin. `provider_ref` est l'identifiant donné par Jèko.

### Abonnement (`subscriptions.status`)

`pending` à la création, `active` une fois payé. `expired` n'est écrit que par les données de démonstration. L'accès réel dépend seulement de `restaurants.subscription_expires_at` : aucun traitement ne ferme un abonnement expiré.

## Suppressions

- **Ne jamais supprimer un forfait en base** : ses abonnements et leurs paiements partiraient avec lui. L'administrateur peut le retirer de la vente depuis son tableau de bord.
- Supprimer un plat ou une table garde les ventes : le lien devient vide, les noms recopiés restent.
- Supprimer un restaurant effacerait ses commandes, ses paiements et son journal. La plateforme peut seulement le suspendre. Un propriétaire qui supprime son compte supprime aussi son restaurant, ce que `ProfileController` refuse dès qu'une commande existe. Un propriétaire qui a payé un abonnement sans avoir encore vendu peut donc tout effacer, paiement compris.
- Trois migrations du 26 décembre 2026 (`100000`, `100100` et `200000`) refusent de s'annuler, pour ne pas perdre de ventes. Le retour en arrière passe par une sauvegarde.
