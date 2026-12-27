# Au Grin

Plateforme de commande pour les restaurants et maquis de Côte d'Ivoire. Le client scanne le code de sa table, lit la carte et commande sans créer de compte. L'équipe suit la commande de la cuisine à la caisse. Le propriétaire voit ses ventes.

## Ce que fait l'application

- Commande à table, à emporter ou en livraison, avec options de plat, remarques et zones de livraison
- Suivi de la commande par le client, appel d'un serveur, réservation
- Paiement à la caisse (espèces, Wave, Orange Money, MTN MoMo, Moov Money) ou en ligne par Paystack (Wave, Orange Money, MTN MoMo), versé sur le compte du restaurant
- Abonnement au mois ou à l'année, avec 30 jours d'essai
- Écran de cuisine, caisse avec ouverture, clôture et écarts, journal des actions
- Tableaux de bord et statistiques
- Application installable : la carte déjà ouverte reste lisible sans réseau

## Rôles

| Rôle | Ce qu'il peut faire |
|---|---|
| Client | Commander, suivre, réserver. Aucun compte |
| Cuisine | Voir les plats à préparer, sans les montants. Marquer un plat épuisé |
| Serveur | Prendre et servir les commandes. N'encaisse pas |
| Caissier | Encaisser, annuler une commande non payée, tenir la caisse. Ne rembourse pas |
| Gérant | Tout le restaurant, sauf l'abonnement |
| Propriétaire | Tout le restaurant, abonnement compris |
| Support | Consulter la plateforme, sans rien modifier |
| Administrateur | Gérer les restaurants, les forfaits et les comptes |

La double authentification est obligatoire pour le support et l'administrateur, facultative pour les restaurants.

## Prérequis

- PHP 8.3 ou plus (8.4 conseillé) avec `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `sodium`, `zip`, et `pdo_sqlite` ou `pdo_mysql`
- Composer 2 et Node.js 20.19 ou plus
- SQLite pour le développement, MySQL ou MariaDB pour la production

Sous Windows, le PHP installé par `winget` n'a pas de fichier `php.ini`. Copier `php.ini-development` en `php.ini` dans son dossier, puis activer les extensions ci-dessus.

## Installation

```bash
composer setup
php artisan storage:link
composer dev
```

`composer setup` installe les dépendances, crée le fichier `.env`, génère la clé et prépare la base.

Pour voir l'application avec un grand restaurant et un an de ventes, suivre [docs/DEMO.md](docs/DEMO.md).

Pour créer un vrai administrateur :

```bash
php artisan app:create-admin
```

S'il perd son téléphone et ses codes de secours : `php artisan app:reset-two-factor adresse@exemple.com`.

## Tests et qualité

```bash
php artisan test
vendor/bin/pint --test
composer audit
npm audit
```

## Mise en ligne

1. Sauvegarder la base. Les migrations `2026_12_26_1*` protègent l'historique des ventes et ne s'annulent pas.
2. Dans `.env` : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` en HTTPS, `SESSION_SECURE_COOKIE=true`, la base, le serveur de courrier et les clés Paystack (voir `docs/PASSATION.md`).
3. Lancer `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`, `php artisan migrate --force`, `php artisan storage:link` et `php artisan optimize`.
4. Activer OPcache et la compression. Les règles pour Apache sont dans `public/.htaccess`. Avec nginx, il faut les recopier.
5. Derrière un proxy ou Cloudflare, déclarer ses adresses avec `trustProxies` dans `bootstrap/app.php`. Sans cela, tous les visiteurs semblent venir de la même adresse et les limites de débit les bloquent ensemble.
6. Imprimer les codes des tables depuis l'écran Tables.

HTTPS est obligatoire : sans lui, le navigateur refuse le mode hors ligne et l'installation.

## Documentation

- [docs/PASSATION.md](docs/PASSATION.md) : comprendre et modifier le code
- [docs/DEMO.md](docs/DEMO.md) : données et comptes de démonstration
- [DESIGN.md](DESIGN.md) : couleurs, polices, règles d'interface
- [AUDIT.md](AUDIT.md) : audit de départ et suites données
