# Journal des changements

Ce qui change pour les personnes qui utilisent ou maintiennent Au Grin, du plus récent au plus ancien. Le projet n'a pas encore de numéro de version : les dates servent de repère.

Pour ajouter une entrée, l'écrire sous « À venir » dans la pull request qui apporte le changement.

## À venir

### Ajouté

- L'administrateur ajoute, renomme et retire de la vente les forfaits depuis son tableau de bord. Il voit lequel sert à l'essai.

### Documentation

- README refait, avec des captures de la démonstration.
- Nouveaux documents sur les données et l'exploitation, passation complétée, consignes pour les outils d'IA.

### Corrigé

- L'accueil précise que le client règle à la caisse ou au livreur, et non dans l'application.
- L'accueil n'annonce plus l'essai gratuit quand aucun forfait n'est en vente.
- Mise à jour de `nesbot/carbon`, qui contenait deux failles connues.
- `composer setup` ne s'arrête plus au bout de cinq minutes sur une machine lente.
- L'adresse locale contient le port : les photos et les QR codes d'une nouvelle installation s'affichent.
- `composer.json` indique que le code n'est pas libre, comme le README.

## 27 décembre 2026

### Ajouté

- Abonnement à l'année, au prix de dix mois.
- Essai gratuit de 30 jours à la création d'un restaurant.
- Paiement des abonnements en ligne par Jèko, avec le choix de l'opérateur.
- Commande `payments:check`, qui retrouve les paiements dont la notification s'est perdue.

### Modifié

- Les clients paient leur commande sur place. Le paiement en ligne des commandes est fermé.
- PHP 8.4.1 devient le minimum, comme le demandaient déjà les dépendances.

### Retiré

- CinetPay. Paystack l'a remplacé dans le code pendant quelques heures, sans jamais servir.

### À faire en mettant à jour

- Lancer `php artisan migrate`.
- Remplacer les variables de CinetPay par celles de Jèko, décrites dans [docs/EXPLOITATION.md](docs/EXPLOITATION.md#paiement-des-abonnements).
- Vérifier que `php artisan schedule:run` tourne chaque minute.

## 26 décembre 2026

Refonte complète de Smart Commande, qui devient Au Grin.

### Ajouté

- Sept rôles avec leurs droits, et un écran par métier.
- Caisse avec ouverture, clôture et écarts.
- Options de plat, vente à emporter, livraison par zone et réservations.
- Double authentification, obligatoire pour les comptes de la plateforme.
- Application installable, et cartes déjà ouvertes lisibles sans réseau.
- Journal des actions sensibles.
- Démonstration publique, avec un an de ventes fictives.

### Modifié

- Passage à Laravel 13.
- Nouvelle interface, nouveau nom et nouveau logo.

### Sécurité

- Le montant et la devise d'un paiement sont contrôlés.
- Les données de chaque restaurant sont isolées, avec des limites de débit et des en-têtes de sécurité.
- Le QR code d'une table contient un code secret.
- Les ventes restent quand un plat, un menu ou une table est supprimé.

### À faire en mettant à jour

- Sauvegarder la base avant `php artisan migrate` : trois migrations ne s'annulent pas.
- Créer un nouveau QR code pour chaque table existante et le réimprimer.

## Mai 2026

Première version de Smart Commande : menus, tables et QR codes, commandes, statistiques, abonnement et administration. Son état est décrit dans [AUDIT.md](AUDIT.md).
