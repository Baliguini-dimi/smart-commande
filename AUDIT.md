# Audit de Smart Commande

Date : 26 décembre 2026. Version auditée : commit `1bde88e` (branche `main`).

## 0. Suites données

Cet audit décrit le projet d'avant la refonte. Les défauts bloquants et les failles listés plus bas ont été corrigés sur la branche `chore/foundation-and-fixes`, avec des tests.

Une seconde revue de sécurité, statique, a eu lieu sur le code refait. Elle n'a trouvé aucune faille critique. Ses onze points, quatre moyens et sept faibles, sont corrigés. `tests/Feature/SecurityReviewTest.php` en couvre neuf. La course à la clôture de caisse et la limite quotidienne de codes de double authentification sont corrigées sans test dédié.

Charge mesurée sur le PC de développement, avec MariaDB, 30 000 commandes et huit processus PHP :

| Écran | Visiteurs en même temps | Médiane | Erreurs |
|---|---|---|---|
| Carte d'une table | 40 | 1,6 s | 0 |
| Page du restaurant | 40 | 1,3 s | 0 |
| Commandes de l'équipe | 20 | 0,8 s | 0 |
| Tableau du jour | 10 | 0,5 s | 0 |
| Statistiques sur 12 mois | 3 | 2,1 s | 0 |

Ces visiteurs enchaînent les pages sans pause, ce qui dépasse un usage normal. Cinquante commandes envoyées au même instant ont toutes été acceptées, avec des numéros différents. Sur une connexion simulée à 400 kbit/s, avec compression, la carte est utilisable en 1,7 s.

Depuis, CinetPay a été retiré au profit de Jèko, pour les abonnements seulement. Reste à faire : essayer Jèko avec de vraies clés, refaire la mesure sur le serveur choisi, vérifier les réglages de production.

## 1. Verdict

L'idée est bonne et le socle est récupérable : Laravel 12, code court et lisible, contrôle de propriété présent sur les menus, les tables et les commandes. En l'état, l'application ne peut pas être mise en ligne : l'inscription renvoie une erreur, les paiements Mobile Money ne peuvent pas être confirmés par le serveur de paiement et les tests existants échouent en majorité.

Recommandation : garder Laravel et la structure en un seul projet, corriger la base, puis refaire l'interface.

| Domaine | État |
|---|---|
| Fonctionnement | Bloquant : inscription et paiement cassés |
| Sécurité | Insuffisant : 1 faille critique sur le paiement, plusieurs importantes |
| Qualité du code | Moyen : lisible, mais peu testé et non formaté |
| Durée dans le temps | Moyen : bon framework, dépendances en retard |
| Charge et scalabilité | Faible : pas d'index adaptés, pas de cache, rechargements complets |
| Design | Moyen : propre, mais générique |
| Responsive | Moyen : page client correcte, écran des commandes trop serré |
| Hors ligne et PWA | Absent |

## 2. Méthode

- Lecture du code applicatif (routes, contrôleurs, modèles, services, migrations) et des principaux écrans.
- Exécution dans une copie temporaire avec des données fictives. Le clone n'a pas été modifié.
- 14 tests d'observation écrits pour confirmer les défauts, appels HTTP réels, captures à 375 px et 1280 px.
- Analyse des dépendances avec `composer audit` et `npm audit`.

« Vérifié » signifie reproduit en exécutant l'application. « Lu » signifie constaté dans le code.

## 3. Défauts bloquants

**B1. L'inscription échoue (vérifié).** `RegisteredUserController.php` redirige vers la route `dashboard`, qui n'existe pas. L'utilisateur reçoit une erreur 500 alors que son compte a bien été créé.

**B2. Le webhook de paiement est rejeté (vérifié, HTTP 419).** `routes/web.php` exclut une classe `App\Http\Middleware\VerifyCsrfToken` absente du projet. La protection CSRF reste donc active et refuse les notifications de CinetPay. Un paiement n'est confirmé que si le client revient sur la page de retour.

**B3. Aucun moyen d'encaisser les espèces (vérifié).** Aucune route ne permet de marquer une commande payée en espèces. Les ventes affichées ne comptent que les commandes payées, donc le chiffre du jour est faux dans un restaurant qui encaisse surtout en liquide.

**B4. L'abonnement ne peut pas être souscrit (lu).** Le bouton affiche une alerte « Fonctionnalité en cours d'intégration ». Or, sans abonnement actif, le menu du restaurant est inaccessible.

**B5. Des pages renvoient une erreur 500 (vérifié).** La page Commandes sans restaurant configuré, la modification d'un menu, la fiche et la modification d'une table, et le paiement mobile quand les clés CinetPay ne sont pas renseignées. La page Profil renvoie 404 : ses routes n'existent pas.

**B6. « Appeler le serveur » ne prévient personne (lu).** Le client voit « Il arrive bientôt », mais rien n'est envoyé au restaurant.

## 4. Sécurité

### Critique

**S1. Le montant payé n'est jamais contrôlé (vérifié).** Avec une réponse simulée de CinetPay indiquant 5 F payés pour une commande de 3 000 F, la commande passe à « payée ». Il faut comparer le montant et la devise avec la commande avant de valider.

### Important

- **S2. Mélange entre restaurants (vérifié).** On peut commander chez A un plat du restaurant B. Le plat est cherché sans vérifier son restaurant (`Client/MenuController.php`).
- **S3. Restaurant suspendu ou expiré (vérifié).** Il reçoit encore des commandes : le contrôle existe à l'affichage, pas à l'envoi.
- **S4. Commandes d'autrui lisibles (vérifié).** Les numéros se suivent (`/menu/order/1/status`), donc n'importe qui peut lire le statut et le montant des autres. Même faiblesse sur les pages de paiement. Il faut un identifiant aléatoire.
- **S5. Aucune limite d'envoi (vérifié).** 80 commandes à la suite ont été acceptées. Une personne qui possède le lien d'une table peut noyer la cuisine de fausses commandes, même à distance.
- **S6. Un paiement réussi peut devenir « échoué » (vérifié).** Si CinetPay est indisponible lors d'une seconde notification, le statut est écrasé.
- **S7. Dépendances vulnérables (vérifié).** `composer audit` signale 133 alertes, dont 127 sur les paquets de production : 1 critique et 26 élevées. `npm audit` signale 13 alertes, toutes sur les outils de développement. Ces alertes ne sont pas toutes exploitables ici, mais une mise à jour s'impose.
- **S8. Injection de script possible (lu).** Le panier insère le nom du plat avec `innerHTML`. Un gérant malveillant pourrait exécuter du code chez ses clients, ou chez un administrateur qui consulte son menu.

### À améliorer

- En-têtes de sécurité absents : CSP, HSTS, `X-Frame-Options`, `X-Content-Type-Options` (vérifié).
- `role` fait partie des champs assignables en masse. Non exploitable aujourd'hui, mais fragile (lu).
- Alpine est chargé depuis un CDN sans version figée ni contrôle d'intégrité, en plus de la version déjà incluse (lu).
- Aucune journalisation des actions sensibles, pas de double authentification pour l'administrateur (lu).
- Inscription ouverte sans vérification d'email exigée (lu).

## 5. Qualité du code

- **Tests** : 20 des 25 tests existants échouent. La cause principale est l'absence de `HasFactory` dans le modèle `User`. Aucun test ne couvre commandes, paiements, menus ou tables.
- **Historique de ventes effaçable** : supprimer un plat efface ses lignes de vente, supprimer une table efface toutes ses commandes (vérifié). C'est grave pour la comptabilité. Il faut une suppression douce et garder le nom du plat dans la ligne de commande.
- **Limites des forfaits non appliquées** : avec un forfait à 1 table, 4 tables ont été créées (vérifié).
- **Code mort ou doublé** : dossier `migrations Fak`, vue rangée parmi les contrôleurs, `MenuPolicy` jamais utilisée, deux méthodes de calcul des statistiques.
- **Fonctions manquantes** : pas de modification d'un plat ou d'une catégorie, pas de commande annulée, pas de rôle serveur, cuisine ou caisse.
- **Formatage** : presque tous les fichiers applicatifs échouent à Laravel Pint.
- **README** : c'est celui de Laravel, il n'explique pas le projet.

## 6. Durée dans le temps

- Laravel 12 ne reçoit plus de corrections de bugs depuis le 13 août 2026. Ses correctifs de sécurité s'arrêtent le 24 février 2027, dans deux mois.
- Laravel 13 est couvert jusqu'au 17 mars 2028 et demande PHP 8.3 au minimum. Ce PC a PHP 8.2.12 : il faudra le mettre à jour ou passer par Docker.
- Une requête du tableau de bord administrateur utilise `DATE_FORMAT`, propre à MySQL. Elle échoue sur SQLite, la base des tests (vérifié).

## 7. Charge et scalabilité

Aucun test de charge n'a été fait : les points ci-dessous viennent du code et de mesures de pages.

- **Index** : aucun index composé sur `orders`. Il en faut au moins sur (`restaurant_id`, `created_at`) et (`restaurant_id`, `status`).
- **Rafraîchissement** : l'écran des commandes recharge toute la page toutes les 15 secondes, soit environ 75 Ko de HTML par rechargement avec 15 commandes, avant compression. Cela représente près de 18 Mo par heure et par écran.
- **Suivi client** : une requête toutes les 8 secondes par client. 1 000 clients en attente produisent environ 125 requêtes par seconde.
- **Paiement** : appel à CinetPay pendant la requête, sans délai maximal défini dans le code ni file d'attente.
- **Cache** : aucun, alors que le menu change rarement.
- **Images** : enregistrées telles quelles, jusqu'à 3 Mo par photo, sans miniature ni compression. C'est le plus gros risque sur une connexion limitée.
- **Point positif** : pas d'explosion du nombre de requêtes SQL, entre 3 et 11 par page.

Un seul projet Laravel bien indexé, avec cache et file d'attente, convient à ce stade. Les microservices ne se justifient pas.

## 8. Design et responsive

- Interface propre et cohérente, mais générique : bleu partout, cartes identiques, ombres douces, icônes standard.
- Page d'accueil restée à « Installation réussie ». Connexion en anglais avec le logo Laravel.
- Page client correcte à 375 px, mais 12 boutons sur 13 font moins de 44 px, la taille conseillée au doigt.
- Écran des commandes trop serré à 375 px : textes coupés sur plusieurs lignes et statut de paiement qui déborde.
- Un seul vrai graphique, sans comparaison avec la période précédente. Manquent le panier moyen, les heures de pointe, le temps de préparation et la répartition des paiements.
- Aucun manifeste ni service worker : pas de PWA, et le panier est perdu si la page se recharge.
- Polices chargées chez Google, donc une dépendance réseau de plus.

## 9. Template Paladar

La démo est lisible. Elle contient une page d'accueil en 6 variantes (dont sombre, vidéo et multipage), une présentation, une carte, une galerie, une équipe et un contact.

- **Style** : orange `#FF7200`, noir et blanc, grandes photos de plats, titres en Lobster, textes en Google Sans.
- **Pas de tableau de bord** dans les démos listées. Celui de Smart Commande sera à concevoir dans le même esprit.
- **Trop lourd** : la page testée charge environ 7,3 Mo en 70 requêtes, dont 4,5 Mo de photos JPG et 1,6 Mo de JavaScript (jQuery, Revolution Slider, Slick, Isotope).
- **Licence** : le template est payant. Pour un service avec abonnement, vérifier chez Envato quelle licence s'applique avant d'utiliser ses fichiers.

Recommandation : reprendre l'esprit visuel de Paladar et le reconstruire en version légère, sans copier ses fichiers ni ses scripts.

## 10. Adaptation ivoirienne et africaine

**Paiement**
- Wave, Orange Money, MTN MoMo, Moov Money et espèces. MTN et Moov sont absents aujourd'hui.
- Une couche commune à tous les prestataires, pour en changer sans réécrire l'application.
- Encaissement en espèces avec calcul de la monnaie et clôture de caisse.

**Usage**
- Vente sur place, à emporter et en livraison, avec commune, quartier et repère plutôt qu'une adresse postale.
- Maquis, garbadromes, restaurants et glaciers. Accompagnements au choix (attiéké, alloco, riz, foutou), niveau de piment, prix par portion.
- Connexion par numéro de téléphone (+225, 10 chiffres). Reçu partageable sur WhatsApp.
- Ruptures du jour en un geste. Prévoir plusieurs pays, devises (XOF, XAF) et langues.

**Conformité, à confirmer auprès des organismes**
- Facture normalisée électronique (FNE) de la DGI : lancée en juillet 2025. Les sources consultées ne précisent pas le cas des restaurants.
- Données personnelles : la loi 2013-450 prévoit en général une déclaration préalable à l'ARTCI, et une autorisation pour les transferts à l'étranger. Un hébergement hors du pays est donc à vérifier.

## 11. Plan proposé

| Lot | Contenu | Résultat attendu |
|---|---|---|
| 0. Socle | Mises à jour, passage à Laravel 13, tests réparés, nettoyage, README | Tests au vert, alertes traitées |
| 1. Corrections | B1 à B6, S1 à S8, historique des ventes protégé, index | Un test par défaut corrigé |
| 2. Métier ivoirien | Paiements, espèces et caisse, types de commande, rôles, options de plats | Parcours complet de la commande à l'encaissement |
| 3. Direction visuelle | `DESIGN.md` et tokens, après tes choix | Charte validée |
| 4. Interface client | Site, menu, panier et suivi, pour mobile d'abord | Première visite sous 300 Ko hors photos |
| 5. Tableaux de bord | Gérant, cuisine, caisse, administrateur, avec KPI et graphiques | Écrans testés à 375 px et 1280 px |
| 6. PWA | Installation, menu consultable hors ligne, commande renvoyée au retour du réseau | Test en réseau lent et hors ligne |
| 7. Livraison | Test de charge, revue de sécurité, passation | Rapport de mise en ligne |

L'objectif de 300 Ko est une proposition, à valider avec toi.

## 12. Ce qui n'a pas été vérifié

- La présence d'anciens secrets dans l'historique Git : le garde du kit a bloqué la recherche. Aucun fichier `.env` n'est suivi dans la version actuelle.
- Le paiement réel chez CinetPay, faute de clés. Les réponses ont été simulées.
- Le comportement sous MySQL et sous forte charge.
- Les écrans administrateur n'ont pas été vus dans le navigateur.
- Les frais et conditions actuels des opérateurs de paiement.

## Sources

- Calendrier de support Laravel : https://github.com/laravel/docs/blob/13.x/releases.md
- Template Paladar : https://themeforest.net/item/paladar-html-restaurant-template/23249563
- Lancement de la FNE : https://finances.gouv.ci/actualites/65-contenu-dynamique/actualite/1137-la-digitalisation-au-service-de-l-amelioration-des-recettes-fiscales-la-dgi-lance-son-systeme-de-facture-normalisee-electronique
- FNE, guide : https://e-compta.ci/blog/fne-cote-divoire-guide
- Données personnelles, FAQ : https://www.autoritedeprotection.ci/faqdcp/
- Loi 2013-450 : https://lexterra.ci/data/civil/Data_perso/2013-06-19_Loi_2013-450_Protection_donn%C3%A9es_personnelles.pdf
