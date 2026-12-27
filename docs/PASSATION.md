# Passation

Pour toute personne ou tout outil qui reprend le code. Mis à jour le 26 décembre 2026.

## En bref

Laravel 13, un seul projet, rendu serveur en Blade. Alpine pour les interactions, Tailwind 3 pour le style, GSAP sur les pages publiques seulement. Pas d'API séparée : l'affichage doit rester rapide sur un petit téléphone.

## Où se trouve quoi

| Sujet | Emplacement |
|---|---|
| Règles métier | `app/Services` |
| Rôles et permissions | `app/Enums/Role.php`, `app/Enums/Permission.php` |
| Écrans par public | `app/Http/Controllers/{Client,Gerant,Admin}` et `resources/views/{public,client,gerant,admin}` |
| Couleurs et tailles | `resources/css/tokens.css` |
| Composants | `resources/views/components` |
| Mode hors ligne | `public/sw.js`, `public/offline.html` |
| Messages en français | `resources/lang/fr` |

Le dossier `Gerant` contient tous les écrans du restaurant, quel que soit le rôle.

## Règles à ne pas casser

1. **Le prix vient du serveur.** `OrderService` relit plats, options et frais. Le navigateur n'envoie que des identifiants et des quantités.
2. **Un paiement en ligne est relu chez Jèko.** La notification doit être signée, et n'est qu'un signal. Montant et devise sont comparés.
3. **Rien ne s'efface dans les ventes.** Un remboursement est un paiement négatif. Un plat supprimé garde son nom et son prix dans les anciennes commandes.
4. **La caisse se verrouille par le restaurant.** Dans `PaymentService` et `CashSessionService`, ne rien lire du restaurant avant `lockForUpdate()`.
5. **Chaque donnée appartient à un restaurant.** Tout contrôleur vérifie cette appartenance avant de lire ou modifier.
6. **La cuisine ne voit pas les montants**, y compris dans les réponses JSON.
7. **Le code d'une table est secret.** `access_code` change à chaque nouveau QR code. Les tables d'avant cette version n'en ont pas : leurs codes imprimés marchent, mais le numéro suffit pour commander. Créer un nouveau code pour les protéger.
8. **Le service worker ne garde que les pages publiques.** Ne jamais y ajouter une page d'équipe ou de compte. Changer `VERSION` quand son contenu change.

## Politique de sécurité du navigateur

`SecurityHeaders` autorise `unsafe-eval`, dont Alpine a besoin. Aucun script en ligne ni domaine extérieur n'est autorisé : les données passent par le composant `x-data` (`resources/views/components/data.blade.php`) en JSON, les polices sont hébergées avec le site.

## Paiement en ligne

Seuls les abonnements se paient en ligne, par Jèko ([documentation](https://developer.jeko.africa)). L'argent va à la plateforme.

1. Dans le Dashboard Jèko, créer un magasin réservé à Au Grin, puis une clé limitée à ce magasin avec la permission `payments:write`. Une clé inutilisée pendant 60 jours est révoquée.
2. Dans `.env` : `JEKO_API_KEY`, `JEKO_API_KEY_ID`, `JEKO_STORE_ID` et `JEKO_WEBHOOK_SECRET`. Sans les trois premiers, un abonnement s'enregistre seulement depuis la plateforme.
3. Chez Jèko, l'adresse du webhook est `https://votre-domaine/jeko/webhook`. Son secret n'est montré qu'une fois.
4. Le serveur doit lancer `php artisan schedule:run` chaque minute. Jèko n'essaie d'envoyer une notification que pendant trois secondes : `payments:check` retrouve les paiements manqués.

**Pas de mode test.** Chaque paiement déplace de l'argent réel. Jèko demande aussi des adresses de retour en HTTPS : un paiement ne peut pas partir d'une installation locale en HTTP.

**Plafond.** Un compte Jèko sans pièce d'identité encaisse 200 000 F par mois au plus, moins que certains abonnements à l'année. Avec une pièce d'identité : 4 000 000 F.

**Règles.** Un an coûte dix mois. Rien n'est prélevé automatiquement : le propriétaire paie à chaque échéance. L'essai de 30 jours démarre à la création du restaurant, sur le deuxième forfait par prix.

**Commandes des clients.** Elles se paient sur place. `PaymentService::acceptsOnline` reste fermé : l'argent d'une commande appartient au restaurant et ne doit pas passer par le compte de la plateforme. Pour l'ouvrir, il faut le programme Service Provider de Jèko, qui donne une clé et un magasin par restaurant.

## Ajouter une fonctionnalité

1. Droit d'accès : une entrée dans `Permission`, puis dans les rôles concernés.
2. Règle métier dans un service, avec son test dans `tests/Feature`.
3. Écran avec les composants existants, pensé à 360 px, conforme à `DESIGN.md`.
4. `php artisan test` et `vendor/bin/pint`.

## Limites connues

- Jèko n'a jamais été essayé avec de vraies clés, seulement avec des réponses simulées. Le premier essai coûte de l'argent réel.
- Le suivi interroge le serveur à intervalles réguliers. C'est simple et suffisant pour quelques dizaines de restaurants. Au-delà, étudier Laravel Reverb.
- Une commande ne part pas hors ligne : le panier est gardé et le client renvoie au retour du réseau. Une file d'attente risquerait des doublons ou des commandes oubliées.
- Pas de compte livreur, pas d'impression de ticket, pas d'envoi de SMS.
- Les remboursements en ligne se font à la main. L'application les enregistre et signale ceux qui sont dus dans le journal.
