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
2. **Un paiement en ligne est relu chez Paystack.** La notification doit être signée, et n'est qu'un signal. Montant et devise sont comparés.
3. **Rien ne s'efface dans les ventes.** Un remboursement est un paiement négatif. Un plat supprimé garde son nom et son prix dans les anciennes commandes.
4. **La caisse se verrouille par le restaurant.** Dans `PaymentService` et `CashSessionService`, ne rien lire du restaurant avant `lockForUpdate()`.
5. **Chaque donnée appartient à un restaurant.** Tout contrôleur vérifie cette appartenance avant de lire ou modifier.
6. **La cuisine ne voit pas les montants**, y compris dans les réponses JSON.
7. **Le code d'une table est secret.** `access_code` change à chaque nouveau QR code. Les tables d'avant cette version n'en ont pas : leurs codes imprimés marchent, mais le numéro suffit pour commander. Créer un nouveau code pour les protéger.
8. **Le service worker ne garde que les pages publiques.** Ne jamais y ajouter une page d'équipe ou de compte. Changer `VERSION` quand son contenu change.

## Politique de sécurité du navigateur

`SecurityHeaders` autorise `unsafe-eval`, dont Alpine a besoin. Aucun script en ligne ni domaine extérieur n'est autorisé : les données passent par le composant `x-data` (`resources/views/components/data.blade.php`) en JSON, les polices sont hébergées avec le site.

## Paiement en ligne

1. Dans `.env` : `PAYSTACK_SECRET_KEY`, `PAYSTACK_WEBHOOK_SECRET` (secret de signature, `whsec_...`) et `PAYSTACK_RECEIPT_EMAIL`. Paystack exige une adresse pour chaque paiement. Les clients n'ont pas de compte : cette adresse de la plateforme est utilisée, et elle reçoit les reçus.
2. Chez Paystack, l'adresse du webhook est `https://votre-domaine/paystack/webhook`.
3. Le serveur doit lancer `php artisan schedule:run` chaque minute. `payments:check` retrouve ainsi les paiements dont la notification s'est perdue.
4. Une clé de test (`sk_test_`) est refusée quand `APP_ENV=production` : un faux paiement ne peut pas régler une vraie commande.

**Commandes des clients.** L'argent va au sous-compte Paystack du restaurant, jamais à la plateforme. L'administrateur crée ce sous-compte dans Paystack avec 0 % pour la plateforme, puis colle son code `ACCT_...` dans Restaurants, Paiement en ligne. Sans code, les clients paient sur place. Aucun numéro de compte n'est gardé ici. Le restaurant paie les frais de Paystack. Moov Money n'est pas proposé en ligne.

**Abonnements.** L'argent va à la plateforme. Un an coûte dix mois. Rien n'est prélevé automatiquement : le propriétaire paie à chaque échéance. L'essai de 30 jours démarre à la création du restaurant, sur le deuxième forfait par prix.

## Ajouter une fonctionnalité

1. Droit d'accès : une entrée dans `Permission`, puis dans les rôles concernés.
2. Règle métier dans un service, avec son test dans `tests/Feature`.
3. Écran avec les composants existants, pensé à 360 px, conforme à `DESIGN.md`.
4. `php artisan test` et `vendor/bin/pint`.

## Limites connues

- Paystack n'a jamais été essayé, même avec des clés de test : seulement avec des réponses simulées.
- La documentation de Paystack ne confirme pas que les sous-comptes existent en Côte d'Ivoire, ni qu'ils acceptent un compte Mobile Money. Le demander à Paystack avant de promettre le paiement en ligne à un restaurant.
- Le suivi interroge le serveur à intervalles réguliers. C'est simple et suffisant pour quelques dizaines de restaurants. Au-delà, étudier Laravel Reverb.
- Une commande ne part pas hors ligne : le panier est gardé et le client renvoie au retour du réseau. Une file d'attente risquerait des doublons ou des commandes oubliées.
- Pas de compte livreur, pas d'impression de ticket, pas d'envoi de SMS.
- Les remboursements en ligne se font à la main. L'application les enregistre et signale ceux qui sont dus dans le journal.
