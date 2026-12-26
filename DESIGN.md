# Design d'Au Grin

Choix validés par Dem's le 26 décembre 2026 : palette Bissap, polices Ojuju et Barlow, chèvre du logo, dispositions inspirées de Paladar.

## L'idée
Un grin, ce sont des amis assis en rond. Deux formes du logo portent cette idée partout : l'arc ouvert et le trait jaune courbé.

## Couleurs
Les valeurs se trouvent dans `resources/css/tokens.css`, nulle part ailleurs.

| Nom | Valeur | Usage |
|---|---|---|
| Bissap | `#8E1538` | Actions principales, titres forts, prix |
| Bissap foncé | `#680D28` | Survol |
| Banane | `#F4C21F` | Accent, trait sous les titres, commande reçue |
| Charbon | `#17130F` | Texte, fonds sombres, menu latéral |
| Cendre | `#685E62` | Texte secondaire |
| Feuille | `#266539` | Réussite, commande prête |
| Piment | `#B82818` | Erreur, annulation |

Le fond des pages est blanc. Le texte posé sur la banane est toujours charbon, jamais blanc.

## Typographie
- **Ojuju** pour les titres et les grands nombres.
- **Barlow** pour le texte, les champs et les tableaux. 16 px au minimum dans les champs, pour éviter le zoom sur iPhone.

## Formes
- Angles presque droits (3 px), traits plutôt qu'ombres.
- Le trait jaune du logo ferme les titres de section.
- Icônes dessinées pour le projet : `resources/views/components/icon.blade.php`.

## Repris de Paladar
Accueil plein écran sur photo sombre, en-tête qui rétrécit, histoire en deux moitiés, carte en colonnes avec prix alignés, galerie à filtres, réservation sur photo. Le code et les images du modèle ne sont pas utilisés.

## Mouvement
- GSAP seulement sur les pages publiques, chargé après le contenu.
- Entrées de 0,45 s : fondu pour les photos, glissement pour l'histoire, léger zoom pour la galerie.
- Rien ne bouge si le téléphone demande moins d'animations ou économise les données.
- Dans les tableaux de bord : seulement les changements d'état.

## À ne pas faire
Dégradés, halos, ombres douces partout, fond crème, blocs tous centrés, trois cartes identiques avec une icône, emojis, petites étiquettes au-dessus des titres, faux avis, slogans vagues, carrousels automatiques.

## Mobile d'abord
Chaque écran se conçoit à 360 px. Boutons de 44 px au moins, action principale à portée du pouce, tableaux remplacés par des listes.

## Application installée
Icônes `public/brand/icon-192.png` et `icon-512.png`, tirées de `icon.svg`, sur fond bissap. Une version pour les clients, une pour l'équipe.

## Contraste
Tous les textes dépassent 4,5 pour 1. Le bord des champs est en cendre (6,2 pour 1) : le trait clair ne sert qu'aux séparations.
