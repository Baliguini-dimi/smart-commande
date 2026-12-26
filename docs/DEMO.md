# Données de démonstration

En local ou sur un serveur de test seulement. La commande refuse de tourner en production.

```bash
npm run build
php artisan migrate:fresh --seed
php artisan storage:link
```

Attention : `migrate:fresh` efface toute la base. Compter environ deux minutes.

## Contenu

- **La Cour des Braises**, à Abidjan : 60 plats, 40 tables, 18 personnes, un an de ventes, environ 30 000 commandes. Midi, soir, week-ends et fêtes n'ont pas la même affluence.
- **Garba du Carrefour, Chez Mah Foutou, Le Kiosque de la Lagune, Maquis Le Fromager** : quatre petites maisons. L'abonnement de la dernière est expiré, pour voir ce cas.
- Trois forfaits aux prix d'exemple : 5 000, 15 000 et 35 000 F par mois.

Les ventes « du jour » datent du chargement. Relancer la commande pour les rafraîchir.

## Comptes

Le mot de passe est `password` pour tous.

| Adresse | Écran |
|---|---|
| `proprietaire@example.test` | Tableau de bord et abonnement |
| `gerant@example.test` | Tableau de bord |
| `caisse@example.test` | Caisse |
| `serveur@example.test` | Commandes |
| `cuisine@example.test` | Cuisine |
| `support@example.test` | Plateforme, en lecture |
| `admin@example.test` | Plateforme |

`admin` et `support` demandent une application comme Google Authenticator à la première connexion.

La page publique est à `/r/la-cour-des-braises`. L'adresse d'une table contient un code secret : l'ouvrir depuis l'écran Tables, en cliquant sur son nom.

## Photos

Les photos sont lues dans `storage/app/demo-photos`, hors de Git. Sans ce dossier, tout fonctionne mais les plats n'ont pas d'image.

Certaines portent la signature de créateurs TikTok (@ange_crea, @didiacuisine, @1chocolat_noir, @bazopchok). Leur accord est nécessaire avant toute publication.
