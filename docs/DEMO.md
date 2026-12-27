# Données de démonstration

Des données fictives pour essayer l'application en local ou sur un serveur de test. Le chargement est refusé quand `APP_ENV=production`, sauf pour la démonstration publique.

```bash
npm run build
php artisan migrate:fresh --seed
php artisan storage:link
```

**`migrate:fresh` efface toute la base.** Compter environ deux minutes.

## Contenu

- **La Cour des Braises**, à Abidjan : 60 plats, 40 tables, 18 personnes, un an de ventes, environ 30 000 commandes. Midi, soir, week-ends et fêtes n'ont pas la même affluence.
- **Garba du Carrefour, Chez Mah Foutou, Le Kiosque de la Lagune, Maquis Le Fromager** : quatre petites maisons. L'abonnement de la dernière est expiré, pour voir ce cas.
- Trois forfaits :

| Forfait | Par mois | Par an | Tables | Menus |
|---|---|---|---|---|
| Maquis | 5 000 F | 50 000 F | 10 | 1 |
| Restaurant | 15 000 F | 150 000 F | 30 | 3 |
| Grande maison | 35 000 F | 350 000 F | 100 | 10 |

Les ventes « du jour » datent du chargement. Relancer la commande pour les rafraîchir.

## Comptes

Le mot de passe est `password` pour tous. Ces comptes n'existent que dans les données fictives.

| Adresse | Écran |
|---|---|
| `proprietaire@example.test` | Tableau de bord et abonnement |
| `gerant@example.test` | Tableau de bord |
| `caisse@example.test` | Caisse |
| `serveur@example.test` | Commandes |
| `cuisine@example.test` | Cuisine |
| `support@example.test` | Plateforme, en lecture. En local seulement |
| `admin@example.test` | Plateforme. En local seulement |

`admin` et `support` demandent une application comme Google Authenticator à la première connexion.

La page publique est à `/r/la-cour-des-braises`. L'adresse d'une table contient un code secret : l'ouvrir depuis l'écran Tables, en cliquant sur son nom.

## Démonstration publique

Adresse : https://au-grin.onrender.com. Elle suit la branche `main`.

`Dockerfile` et `render.yaml` la préparent pour l'offre gratuite de Render. Ce n'est pas une installation pour un vrai restaurant.

- La base est construite avec l'image. À chaque démarrage, `demo:refresh` ramène les dates au présent.
- Render arrête le service après 15 minutes sans visite et efface ce que les visiteurs ont fait. La visite suivante attend environ une minute.
- Les heures sont vraies : tôt le matin, le tableau de bord affiche peu ou pas de ventes du jour.
- Avec `APP_DEMO=true`, les visiteurs peuvent commander, cuisiner, servir, encaisser et réserver. Tout le reste est refusé par `ProtectDemo`, y compris le paiement d'un abonnement. Les comptes de la plateforme n'existent pas.
- Ne jamais mettre `APP_DEMO=true` sur une vraie base : les mots de passe sont publics.

### La mettre à jour

Fusionner dans `main` suffit en principe : Render reconstruit l'image. Si rien ne se passe, ouvrir le service dans Render et choisir Manual Deploy. La branche suivie se règle dans Settings.

Avant de fusionner, le contrôle « Demo image » de GitHub construit cette image et ouvre ses pages principales.

### La recréer

Dans Render : New, Blueprint, puis choisir le dépôt et la branche `main`. Si l'adresse obtenue n'est pas `https://au-grin.onrender.com`, corriger `APP_URL` dans `render.yaml` : les QR codes la contiennent.

## Photos

Treize photos sans signature sont dans `database/demo-photos`. Les autres sont lues dans `storage/app/demo-photos`, hors de Git. Sans ce dossier, tout fonctionne, avec moins d'images.

Parmi ces dernières, certaines portent la signature de créateurs TikTok (@ange_crea, @didiacuisine, @1chocolat_noir, @bazopchok). Leur accord est nécessaire avant toute publication.
