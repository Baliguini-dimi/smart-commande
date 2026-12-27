<p>
  <img src="logo-source/au-grin-horizontal.png" alt="Au Grin" width="260">
</p>

# Au Grin

[![Tests](https://github.com/Baliguini-dimi/smart-commande/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/Baliguini-dimi/smart-commande/actions/workflows/tests.yml)

Plateforme de commande pour les restaurants et maquis de Côte d'Ivoire. Le client scanne le code de sa table, lit la carte et commande sans créer de compte. L'équipe suit la commande de la cuisine à la caisse. Le propriétaire voit ses ventes.

**[Essayer la démonstration](https://au-grin.onrender.com)**. Les données sont fictives. La première visite peut demander environ une minute, le temps que le serveur gratuit démarre.

| La carte du client | La cuisine |
|---|---|
| <img src="docs/images/carte.webp" alt="Carte d'un restaurant sur téléphone, avec les plats et leurs prix" width="220"> | <img src="docs/images/cuisine.webp" alt="Écran de cuisine avec les commandes à lancer et celles en préparation" width="560"> |

| La caisse | Le tableau de bord |
|---|---|
| <img src="docs/images/caisse.webp" alt="Écran de caisse avec les commandes à encaisser" width="390"> | <img src="docs/images/tableau-de-bord.webp" alt="Tableau de bord du propriétaire avec les ventes du jour" width="390"> |

## Ce que fait l'application

**Pour le client**

- Commande à table, à emporter ou en livraison, avec options de plat et remarques
- Suivi de la commande, appel d'un serveur, réservation
- Carte déjà ouverte lisible sans réseau, application installable sur le téléphone

**Pour l'équipe**

- Un écran par métier : cuisine, service, caisse
- Encaissement sur place, en espèces ou par mobile money
- Ouverture et clôture de caisse, avec les écarts

**Pour le propriétaire**

- Ventes, plats les plus demandés, journal des actions
- Carte, tables et QR codes, équipe, zones de livraison
- Abonnement au mois ou à l'année, avec 30 jours d'essai, payé en ligne par Jèko

## État du projet

La démonstration est en ligne. Aucun restaurant réel n'utilise encore Au Grin, et le paiement en ligne des abonnements n'a été essayé qu'avec des réponses simulées. La liste de ce qui reste à faire est dans la [passation](docs/PASSATION.md#9-reste-à-faire).

## Technologies

Laravel 13, PHP 8.4, Blade, Alpine.js, Tailwind CSS 3, GSAP et Vite. SQLite en développement, MySQL ou MariaDB prévus en production. Docker pour la démonstration.

## Installation

### Prérequis

- PHP 8.4.1 ou plus avec `curl`, `exif`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `sodium`, `zip`, et `pdo_sqlite` ou `pdo_mysql`
- Composer 2
- Node.js 20.19 ou plus

Sous Windows, le PHP installé par `winget` n'a pas de fichier `php.ini`. Copier `php.ini-development` en `php.ini` dans son dossier, puis activer les extensions ci-dessus.

### Installer et lancer

```bash
git clone https://github.com/Baliguini-dimi/smart-commande.git
cd smart-commande
composer install
composer setup
php artisan storage:link
php artisan migrate:fresh --seed
composer dev
```

L'application répond sur http://localhost:8000, et la connexion se fait sur http://localhost:8000/login.

- `composer install` passe en premier, car Composer arrête un script au bout de cinq minutes. Sur une machine lente, `composer setup` seul peut échouer.
- `composer setup` crée le fichier `.env`, génère la clé, prépare la base et construit l'interface.
- `migrate:fresh --seed` **efface la base**, puis charge un grand restaurant fictif et un an de ventes. Compter environ deux minutes.

Les comptes pour se connecter sont dans [docs/DEMO.md](docs/DEMO.md#comptes).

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

## Tests

```bash
php artisan test
vendor/bin/pint --test
```

GitHub lance les tests et construit l'image de démonstration à chaque pull request.

## Documentation

| Document | Pour |
|---|---|
| [docs/PASSATION.md](docs/PASSATION.md) | Comprendre et modifier le code : architecture, choix, règles à ne pas casser |
| [docs/DONNEES.md](docs/DONNEES.md) | Comprendre la base : tables, liens, états |
| [docs/EXPLOITATION.md](docs/EXPLOITATION.md) | Mettre en ligne, sauvegarder, réparer |
| [docs/DEMO.md](docs/DEMO.md) | Utiliser les données et les comptes de démonstration |
| [DESIGN.md](DESIGN.md) | Respecter les couleurs, les polices et les règles d'interface |
| [CHANGELOG.md](CHANGELOG.md) | Suivre ce qui a changé |
| [AUDIT.md](AUDIT.md) | Lire l'audit de départ, avant la refonte |
| [AGENTS.md](AGENTS.md) | Donner ses consignes à un outil d'IA |

## Contribuer

Créer une branche, garder un seul sujet par pull request et lancer les tests avant de l'ouvrir. Les conventions sont dans la [passation](docs/PASSATION.md#6-faire-évoluer-le-projet).

Une faille de sécurité ne se signale pas dans une issue publique : écrire en privé au propriétaire du dépôt.

## Licence

Tous droits réservés. Le code est public pour être consulté. Toute réutilisation demande l'accord du propriétaire du dépôt.
