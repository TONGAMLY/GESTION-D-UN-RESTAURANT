

USE dinemanager_db;

SET FOREIGN_KEY_CHECKS = 0;


INSERT INTO parametre (cle, valeur) VALUES
  ('taux_taxe',             '0'),
  ('remise_max_caissier',   '10'),
  ('nom_restaurant',        'DineManager'),
  ('devise',                'FCFA'),
  ('session_name',          'DINEMANAGER_SESS')
ON DUPLICATE KEY UPDATE valeur = VALUES(valeur);


INSERT INTO utilisateur (id, prenom, nom, email, telephone, mot_de_passe, role, avatar, actif) VALUES
  (1, 'Alexandre', 'Nguema', 'gerant@dinemanager.com',   '+237 699 00 11 22', '$2y$10$tUHn4OfrWgiGO7xYEDntredbBTWXsAv8BWRFKOlp51IXrVdW8RwNO', 'gerant',    '👨‍💼', 1),
  (2, 'Jean-Paul', 'Mbida',  'serveur@dinemanager.com',  '+237 677 33 44 55', '$2y$10$tUHn4OfrWgiGO7xYEDntredbBTWXsAv8BWRFKOlp51IXrVdW8RwNO', 'serveur',   '🤵', 1),
  (3, 'Amadou',    'Sow',    'cuisine@dinemanager.com',  '+237 690 55 66 77', '$2y$10$tUHn4OfrWgiGO7xYEDntredbBTWXsAv8BWRFKOlp51IXrVdW8RwNO', 'cuisinier', '👨‍🍳', 1),
  (4, 'Chantal',   'Etoa',   'caisse@dinemanager.com',   '+237 671 88 99 00', '$2y$10$tUHn4OfrWgiGO7xYEDntredbBTWXsAv8BWRFKOlp51IXrVdW8RwNO', 'caissier',  '👩‍💼', 1),
  (5, 'Marcelle',  'Fotso',  'serveur2@dinemanager.com', '+237 698 12 34 56', '$2y$10$tUHn4OfrWgiGO7xYEDntredbBTWXsAv8BWRFKOlp51IXrVdW8RwNO', 'serveur',   '💁‍♀️', 1),
  (6, 'Paul',      'Kamga',  'cuisine2@dinemanager.com', '+237 691 22 33 44', '$2y$10$tUHn4OfrWgiGO7xYEDntredbBTWXsAv8BWRFKOlp51IXrVdW8RwNO', 'cuisinier', '👨‍🍳', 1)
ON DUPLICATE KEY UPDATE 
  prenom = VALUES(prenom),
  nom = VALUES(nom),
  mot_de_passe = VALUES(mot_de_passe),
  role = VALUES(role),
  avatar = VALUES(avatar),
  actif = VALUES(actif);

INSERT INTO categorie (id, code, nom, icone, ordre_affichage, actif) VALUES
  (1, 'cat-cameroon', 'Plats Camerounais',    'bi-fire',           1, 1),
  (2, 'cat-grill',    'Grillades & Viandes',  'bi-tropical-storm', 2, 1),
  (3, 'cat-occident', 'Spécialités Chef',     'bi-egg-fried',      3, 1),
  (4, 'cat-starters', 'Entrées & Salades',    'bi-basket',         4, 1),
  (5, 'cat-desserts', 'Desserts Gourmands',   'bi-cake2',          5, 1),
  (6, 'cat-drinks',   'Boissons & Cocktails', 'bi-cup-straw',      6, 1)
ON DUPLICATE KEY UPDATE nom = VALUES(nom), icone = VALUES(icone), ordre_affichage = VALUES(ordre_affichage);

INSERT INTO plat (id, categorie_id, code_plat, nom, description, prix, image, origine, temps_prep_min, disponible, actif) VALUES
  (1,  1, 'dish-1',  'Ndolé Royal Crevettes & Viande', 'Feuilles de ndolé fraîches, pâte d''arachide parfumée, grosses crevettes de Kribi et boeuf tendre.', 6500, 'assets/img/dishes/dish_07.jpg', 'Cameroun', 20, 1, 1),
  (2,  1, 'dish-2',  'Eru & Waterfufu Traditionnel', 'Légume eru et waterleaf cuisinés à l''huile de palme pure, peau de boeuf fondante et poisson fumé.', 5500, 'assets/img/dishes/dish_02.jpg', 'Cameroun', 18, 1, 1),
  (3,  1, 'dish-3',  'Poulet DG Maison Gastronomique', 'Poulet fermier doré, rondelles de plantain frit, carottes, haricots verts et poivrons frais.', 7000, 'assets/img/dishes/dish_10.jpg', 'Cameroun', 22, 1, 1),
  (4,  2, 'dish-4',  'Poisson Braisé de Kribi (Bar) & Bobolo', 'Bar frais mariné aux épices du pays (djansang, pébè), braisé au feu de bois avec bobolo.', 6000, 'assets/img/dishes/dish_15.jpg', 'Grillade', 25, 1, 1),
  (5,  1, 'dish-5',  'Beignets-Haricots-Bouillie (BHB)', 'Trio emblématique : beignets soufflés croustillants, haricots rouges mijotés et bouillie de maïs.', 3000, 'assets/img/dishes/dish_13.jpg', 'Cameroun', 10, 1, 1),
  (6,  1, 'dish-6',  'Koki de Bafia Traditionnel en Papillote', 'Gâteau traditionnel de niébé cuit à la vapeur dans feuilles de bananier à l''huile de palme.', 4000, 'assets/img/dishes/dish_09.jpg', 'Cameroun', 15, 1, 1),
  (7,  1, 'dish-7',  'Taro Sauce Jaune Traditionnel (Achu Soup)', 'Taro pilé onctueux, sauce jaune aux épices traditionnelles, tripes et peau de boeuf.', 6500, 'assets/img/dishes/dish_17.jpg', 'Cameroun', 20, 1, 1),
  (8,  1, 'dish-8',  'Mbongo Tchobi & Plantains Vapeur', 'Sauce noire légendaire aux épices mbongo brûlées, poisson tendre et plantains vapeur.', 6000, 'assets/img/dishes/dish_16.jpg', 'Cameroun', 22, 1, 1),
  (9,  2, 'dish-9',  'Brochettes de Boeuf Braisées (Suya)', 'Tendres morceaux de boeuf marinés aux épices suya et kankan avec oignons croquants.', 5000, 'assets/img/dishes/dish_18.jpg', 'Grillade', 15, 1, 1),
  (10, 3, 'dish-10', 'Burger Gourmet DineManager & Cheddar', 'Pain brioché artisanal, steak haché 180g, cheddar affiné, compotée d''oignons et sauce fumée.', 5500, 'assets/img/dishes/dish_20.jpg', 'Occident', 14, 1, 1),
  (11, 3, 'dish-11', 'Spaghetti Bolognaise au Basilic Frais', 'Pâtes al dente, sauce bolognaise mijotée au boeuf haché, tomates concassées et parmesan.', 5000, 'assets/img/dishes/dish_19.jpg', 'Occident', 15, 1, 1),
  (12, 3, 'dish-12', 'Pizza Royale 4 Saisons Mozzarella', 'Pâte artisanale fine croustillante, sauce tomate parfumée, mozzarella fondante et jambon.', 7500, 'assets/img/dishes/dish_22.jpg', 'Occident', 18, 1, 1),
  (13, 4, 'dish-13', 'Samoussas Dorés Croustillants & Piment', 'Feuilletés croustillants farcis à la viande épicée et légumes, coupelle de piment maison.', 3500, 'assets/img/dishes/dish_04.jpg', 'Entrée', 10, 1, 1),
  (14, 4, 'dish-14', 'Gambas Croustillantes Dorées & Citron', 'Grosses gambas fraîches panées frites minute, sauce tartare épicée et quartier de citron.', 6500, 'assets/img/dishes/dish_06.jpg', 'Entrée', 12, 1, 1),
  (15, 4, 'dish-15', 'Salade Fraîcheur Maraîchère Croquante', 'Mélange de jeunes pousses, tomates, concombres croquants, carottes râpées et vinaigrette.', 4000, 'assets/img/dishes/dish_05.jpg', 'Entrée', 8, 1, 1),
  (16, 5, 'dish-16', 'Beignets Moelleux Fourrés au Chocolat', 'Beignets dorés saupoudrés de sucre fin, fourrés ganache onctueuse au chocolat noisette.', 3000, 'assets/img/dishes/dish_29.jpg', 'Dessert', 10, 1, 1),
  (17, 5, 'dish-17', 'Crêpes Roulées au Chocolat Fondant', 'Crêpes fines pur beurre roulées, nappées de chocolat noir fondu et noisettes torréfiées.', 3500, 'assets/img/dishes/dish_26.jpg', 'Dessert', 10, 1, 1),
  (18, 5, 'dish-18', 'Tiramisu Maison au Café & Cacao', 'Crème mascarpone légère et aérée, biscuits imbibés d''espresso serré et cacao amer.', 4000, 'assets/img/dishes/dish_28.jpg', 'Dessert', 8, 1, 1),
  (19, 5, 'dish-19', 'Salade de Fruits Tropicaux Frais', 'Assortiment rafraîchissant de pastèque juteuse, papaye parfumée et bananes douces.', 3000, 'assets/img/dishes/dish_32.jpg', 'Dessert', 8, 1, 1),
  (20, 6, 'dish-20', 'Cocktail Foléré / Bissap Fleur d''Hibiscus', 'Infusion fraîche de fleurs d''hibiscus séchées, zeste d''orange, pointe de gingembre.', 2000, 'assets/img/dishes/dish_35.jpg', 'Boisson', 5, 1, 1),
  (21, 6, 'dish-21', 'Jus d''Ananas Frais Pur Pressé', 'Ananas doux de Penja pressé à froid à la commande, servi frais en carafe naturelle.', 2500, 'assets/img/dishes/dish_33.jpg', 'Boisson', 5, 1, 1),
  (22, 6, 'dish-22', 'Jus de Mangue & Fruit de la Passion', 'Mangues mûres veloutées associées au nectar acidulé de maracudja frais avec glaçons.', 2500, 'assets/img/dishes/dish_30.jpg', 'Boisson', 5, 1, 1),
  (23, 6, 'dish-23', 'Jus d''Orange Frais Pressé', 'Oranges de saison pressées minute, riche en vitamine C naturelle et servi glacé.', 2000, 'assets/img/dishes/dish_23.jpg', 'Boisson', 5, 1, 1),
  (24, 6, 'dish-24', 'Cocktail Tropical Rainbow Givré', 'Cocktail étagé multicolore aux saveurs de curaçao bleu, mangue, fraise et citron vert.', 3000, 'assets/img/dishes/dish_27.jpg', 'Boisson', 6, 1, 1)
ON DUPLICATE KEY UPDATE nom = VALUES(nom), prix = VALUES(prix), description = VALUES(description), image = VALUES(image);

-- 5. PLAN DE SALLE ET TABLES (T1 à T19)
INSERT INTO table_resto (id, code_table, numero, capacite, forme, zone, statut, actif) VALUES
  (1,  'T1',  1,  2, 'ronde',         'Terrasse Parasol Ouest',     'free', 1),
  (2,  'T2',  2,  4, 'ronde',         'Terrasse Grande Table',      'free', 1),
  (3,  'T3',  3,  2, 'ronde',         'Terrasse Parasol Est',       'free', 1),
  (4,  'T4',  4,  4, 'rectangulaire', 'Alcôve Velours Haut',        'free', 1),
  (5,  'T5',  5,  4, 'rectangulaire', 'Alcôve Velours Centre',      'free', 1),
  (6,  'T6',  6,  4, 'rectangulaire', 'Alcôve Velours Bas',         'free', 1),
  (7,  'T7',  7,  6, 'rectangulaire', 'Grande Banquette Lounge',    'free', 1),
  (8,  'T8',  8,  4, 'rectangulaire', 'Banquette Cocktail & Bar',   'free', 1),
  (9,  'T9',  9,  6, 'ronde',         'Îlot Arbre Majestueux',      'free', 1),
  (10, 'T10', 10, 4, 'carree',        'Salle Centrale Ouest 1',     'free', 1),
  (11, 'T11', 11, 4, 'carree',        'Salle Centrale Ouest 2',     'free', 1),
  (12, 'T12', 12, 4, 'carree',        'Salle Centrale Ouest 3',     'free', 1),
  (13, 'T13', 13, 4, 'carree',        'Salle Centrale Centre 1',    'free', 1),
  (14, 'T14', 14, 4, 'carree',        'Salle Centrale Centre 2',    'free', 1),
  (15, 'T15', 15, 4, 'carree',        'Salle Centrale Centre 3',    'free', 1),
  (16, 'T16', 16, 4, 'carree',        'Salle Centrale Centre 4',    'free', 1),
  (17, 'T17', 17, 4, 'carree',        'Salle Centrale Est 1',       'free', 1),
  (18, 'T18', 18, 4, 'carree',        'Salle Centrale Est 2',       'free', 1),
  (19, 'T19', 19, 4, 'carree',        'Salle Centrale Est 3',       'free', 1)
ON DUPLICATE KEY UPDATE capacite = VALUES(capacite), forme = VALUES(forme), zone = VALUES(zone);

SET FOREIGN_KEY_CHECKS = 1;
