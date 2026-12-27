# Consignes pour les outils d'IA : Au Grin

Plateforme de commande par QR code pour les restaurants et maquis de Côte d'Ivoire. Laravel 13, Blade, Alpine, Tailwind 3.

Lire `docs/PASSATION.md` avant toute modification importante. Le schéma est expliqué dans `docs/DONNEES.md`, la mise en ligne dans `docs/EXPLOITATION.md`.

## Commandes

```bash
composer setup                                   # installer
composer dev                                     # lancer
php artisan test tests/Feature/PaymentTest.php   # tester un fichier
php artisan test                                 # tout tester
vendor/bin/pint                                  # formater
npm run build                                    # construire l'interface, nécessaire aux tests
```

## Repères

- `app/Services` : règles métier
- `app/Enums` : rôles, permissions, états
- `app/Http/Controllers/{Client,Gerant,Admin}` : écrans par public. `Gerant` couvre toute l'équipe du restaurant
- `resources/css/tokens.css` : seul endroit pour les couleurs et les tailles
- Exemple à suivre : `ReservationController` du dossier `Gerant`, sa route et sa vue

## Conventions

- Code, identifiants et commits en anglais. Interface et documentation en français, sans emojis ni tirets cadratins.
- Un message de commit commence par un verbe : `Add`, `Fix`, `Require`.
- Une branche par sujet, jamais de commit direct sur `main`.
- Interface : suivre `DESIGN.md`, partir de 360 px, réutiliser `resources/views/components`.

## À respecter

- Les prix sont relus en base, jamais pris dans la requête (`OrderService`).
- Un paiement en ligne est validé seulement après lecture chez Jèko (`PaymentService::refresh`, `JekoTest`).
- Rien de lu sur le restaurant avant `lockForUpdate()` dans la caisse et les paiements.
- Vérifier qu'un objet appartient au restaurant de la personne connectée.
- La cuisine ne reçoit aucun montant, même en JSON.
- Aucune page privée dans `public/sw.js`.
- Aucun script en ligne ni ressource d'un autre domaine : la politique de contenu les bloque.
- Jèko n'a pas de mode test. Ne jamais l'appeler avec de vraies clés pour essayer.

## Interdits

- Lire, afficher ou commiter `.env` ou une clé.
- Modifier une migration déjà fusionnée.
- Lancer `migrate:fresh` sur une base dont le contenu compte.
- Modifier à la main `public/build`, `vendor`, `node_modules` ou les fichiers de verrouillage.

Demander avant de supprimer des données, changer le schéma, ajouter une dépendance, déployer ou envoyer sur GitHub.

## Avant de terminer

1. Lancer les tests liés aux fichiers modifiés et donner le résultat réel.
2. Lancer Pint.
3. Si l'installation, l'architecture, les commandes ou les variables changent, mettre à jour la documentation, avec la date et le commit en tête de `docs/PASSATION.md`.
4. Ajouter une ligne dans `CHANGELOG.md` pour un changement visible.
5. Dire ce qui n'a pas été vérifié.
