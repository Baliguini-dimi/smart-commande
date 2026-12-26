<?php

namespace Database\Seeders;

/**
 * The demo menu: category => [dish, price in FCFA, popularity, photo number, author of the photo, description].
 * Only the photos without a signature are in the repository, see docs/DEMO.md.
 */
class DemoMenu
{
    public const CARD = [
        'Petit déjeuner' => [
            ['Igname bouillie, œufs aux tomates', 1500, 3, '054', '@1chocolat_noir', 'Igname blanche et œufs brouillés à la tomate'],
            ['Banane plantain, œufs aux oignons', 1500, 2, '029', '@1chocolat_noir', 'Plantain mûr bouilli, œufs sautés aux oignons'],
            ['Assiette du matin', 2500, 2, '066', '@didiacuisine', 'Œufs au plat, salade, pain et jus d\'orange'],
            ['Œufs au plat et crudités', 2000, 1, '020', '@didiacuisine', null],
        ],
        'À partager' => [
            ['Gbofloto', 500, 6, '033', '@1chocolat_noir', 'Beignets ronds, la portion de dix'],
            ['Claclo', 1000, 4, '021', '@1chocolat_noir', 'Beignets de banane bien mûre'],
            ['Beignets croustillants, sauce blanche', 1500, 2, '058', '@didiacuisine', null],
            ['Gésiers sautés aux poivrons', 2500, 3, '059', '@1chocolat_noir', null],
            ['Brochettes de bœuf', 2500, 7, '011', null, 'Les cinq brochettes'],
            ['Plateau de grillades', 15000, 3, '013', null, 'Poulet, bœuf, brochettes, frites et alloco pour quatre'],
        ],
        'Grillades' => [
            ['Poulet braisé', 5000, 12, '061', '@didiacuisine', 'Mariné la veille, braisé au charbon, servi avec crudités'],
            ['Demi-poulet braisé', 3000, 10, '006', null, 'Oignons et poivrons grillés, deux purées de piment'],
            ['Poulet aux herbes', 5500, 4, '017', '@didiacuisine', 'Marinade verte au persil et au poivre'],
            ['Choukouya de mouton', 4000, 9, '030', '@1chocolat_noir', 'Mouton grillé, oignons et kankankan, dans son papier'],
            ['Choukouya de porc', 3500, 6, '031', '@1chocolat_noir', null],
            ['Gigot d\'agneau braisé', 9000, 3, '009', null, 'Banane frite et légumes, pour deux'],
            ['Brochettes de poulet, frites', 3500, 6, '045', '@didiacuisine', null],
            ['Brochettes, alloco et salade', 4000, 6, '024', '@didiacuisine', null],
            ['Ailes de poulet pimentées', 3000, 5, '071', null, null],
            ['Poulet frit, piment maison', 3500, 7, '085', null, null],
        ],
        'Poissons' => [
            ['Carpe braisée, attiéké', 6000, 11, '026', '@didiacuisine', 'Carpe entière, tomate, oignon et piment frais'],
            ['Carpe frite, attiéké et alloco', 6000, 8, '001', '@1chocolat_noir', null],
            ['Garba royal', 2000, 12, '032', '@didiacuisine', 'Attiéké, thon frit, oignon et piment'],
            ['Thon frit, attiéké', 2500, 7, '049', '@didiacuisine', null],
            ['Poisson braisé aux légumes', 7000, 5, '038', '@didiacuisine', null],
            ['Tilapia grillé, tomate et oignon', 5500, 4, '039', '@1chocolat_noir', null],
            ['Carpe frite, igname', 5500, 4, '041', '@ange_crea', 'Avec sauce tomate mijotée'],
            ['Poisson frit, igname et salade', 5000, 3, '018', '@ange_crea', null],
        ],
        'Sauces et mijotés' => [
            ['Foutou banane, sauce graine', 3500, 11, '028', '@ange_crea', 'Poulet et crabe, sauce graine du jour'],
            ['Foutou, sauce claire', 3500, 6, '022', '@ange_crea', 'Viande de bœuf et aubergines'],
            ['Foutou, viande fumée', 4500, 4, '057', '@ange_crea', null],
            ['Kedjenou de poulet', 4500, 9, '019', '@1chocolat_noir', 'Mijoté à l\'étouffée dans le canari'],
            ['Sauce arachide, riz', 2500, 10, '003', '@1chocolat_noir', 'Bœuf fondant et pâte d\'arachide'],
            ['Sauce gombo, viande et crabe', 3000, 6, '063', '@1chocolat_noir', null],
            ['Soupe de crabe et poisson', 5000, 4, '034', '@didiacuisine', null],
            ['Soupe du pêcheur', 6500, 3, '055', '@ange_crea', 'Poisson, crabe et crevettes, attiéké à part'],
            ['Pepper soup de bœuf', 3000, 4, '056', '@1chocolat_noir', null],
            ['Ragoût de bœuf aux carottes', 3000, 4, '050', '@1chocolat_noir', null],
            ['Riz, sauce et œufs durs', 2000, 6, '079', null, null],
            ['Banane et sauce épinards', 2500, 4, '002', '@didiacuisine', 'Épinards aux crevettes séchées'],
        ],
        'Riz et assiettes' => [
            ['Riz gras au poulet', 3000, 10, '027', '@1chocolat_noir', null],
            ['Émincé de bœuf, riz', 4000, 5, '073', null, null],
            ['Poulet, purée et sauce champignons', 5000, 2, '048', '@didiacuisine', null],
            ['Wraps au poulet, frites', 3500, 4, '082', null, null],
            ['Panini et frites', 3000, 4, '081', null, null],
        ],
        'Accompagnements' => [
            ['Alloco', 1000, 14, '040', '@didiacuisine', null],
            ['Attiéké', 500, 13, null, null, null],
            ['Foutou banane', 1000, 5, '037', '@didiacuisine', null],
            ['Riz blanc', 500, 6, null, null, null],
            ['Frites', 1000, 5, null, null, null],
        ],
        'Boissons' => [
            ['Bissap', 500, 16, null, null, 'Fleur d\'hibiscus et menthe'],
            ['Gnamankoudji', 500, 14, null, null, 'Jus de gingembre'],
            ['Jus de tamarin', 500, 7, null, null, null],
            ['Jus de baobab', 1000, 6, null, null, null],
            ['Jus de passion', 1000, 6, null, null, null],
            ['Cocktail de fruits', 2500, 5, '010', null, 'Orange, ananas et bissap, sans alcool'],
            ['Eau minérale 1,5 L', 700, 15, null, null, null],
            ['Soda 33 cl', 700, 13, null, null, null],
            ['Café', 500, 4, null, null, null],
            ['Citronnelle chaude', 500, 2, null, null, null],
        ],
    ];

    /** Shown on the page of the restaurant. */
    public const FEATURED = ['Foutou banane, sauce graine', 'Carpe braisée, attiéké', 'Poulet braisé', 'Kedjenou de poulet', 'Brochettes de bœuf', 'Choukouya de mouton', 'Garba royal', 'Cocktail de fruits'];

    public const FEATURED_IN_PUBLIC_DEMO = ['Brochettes de bœuf', 'Demi-poulet braisé', 'Gigot d\'agneau braisé', 'Poulet frit, piment maison', 'Émincé de bœuf, riz', 'Cocktail de fruits'];
}
