# Smart Commande

Application de commande pour restaurants et maquis. Le client scanne le QR code de sa table, consulte la carte, commande et paie en Mobile Money ou en espèces. Le gérant suit les commandes, ses tables, ses menus et ses ventes.

## Rôles

- **Client** : aucun compte, accès par le QR code de la table.
- **Gérant** : gère un restaurant depuis `/dashboard`.
- **Administrateur** : gère la plateforme et les abonnements depuis `/admin`.

## Prérequis

- PHP 8.3 ou plus (8.4 conseillé), avec les extensions `pdo_sqlite` ou `pdo_mysql`, `fileinfo`, `gd`, `intl` et `mbstring`
- Composer 2 et Node.js 20.19 ou plus
- SQLite pour le développement, MySQL ou MariaDB pour la production

## Installation

```bash
composer setup
php artisan storage:link
composer dev
```

`composer setup` installe les dépendances, crée le fichier `.env` à partir de `.env.example`, génère la clé et prépare la base.

Pour charger des données de démonstration, en local seulement :

```bash
php artisan db:seed
```

Comptes de démonstration : `gerant@example.test` et `admin@example.test`. Leur mot de passe est celui de `database/factories/UserFactory.php`. La carte est visible à l'adresse `/menu/maquis-demo/table/1`.

Pour créer un vrai compte administrateur :

```bash
php artisan app:create-admin
```

## Paiement

Les paiements mobiles passent par CinetPay. Renseigner `CINETPAY_API_KEY` et `CINETPAY_SITE_ID` dans `.env`. Sans ces clés, les commandes fonctionnent et le client est invité à régler à la caisse.

L'état d'un paiement est toujours relu auprès de CinetPay, avec contrôle du montant et de la devise. Le contenu de la notification reçue n'est jamais cru sur parole.

Un abonnement payé directement (espèces, transfert) peut être enregistré par l'administrateur depuis la liste des restaurants.

## Tests et qualité

```bash
php artisan test
vendor/bin/pint --test
composer audit
npm audit
```

## Organisation du code

| Dossier | Contenu |
|---|---|
| `app/Http/Controllers` | Un dossier par rôle : `Client`, `Gerant`, `Admin` |
| `app/Services` | Règles métier : commandes, paiements, abonnements, QR codes |
| `app/Http/Middleware` | Accès par rôle et en-têtes de sécurité |
| `tests/Feature` | Tests des parcours et des protections |

## Mise à jour d'une base existante

Les migrations du 26 décembre 2026 protègent l'historique des ventes et ne peuvent pas être annulées. Faire une sauvegarde de la base avant de lancer `php artisan migrate`.
