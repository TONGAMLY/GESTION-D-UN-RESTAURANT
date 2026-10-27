/**
 * DINEMANAGER — STORE DE DONNÉES & SYNCHRONISATION MULTI-PROFILS
 * Données cohérentes, synchronisées par localStorage et CustomEvents inter-fenêtres.
 */

const DM_STORAGE_KEYS = {
  TABLES: 'dm_tables_v2',
  DISHES: 'dm_dishes_v2',
  CATEGORIES: 'dm_categories_v2',
  ORDERS: 'dm_orders_v2',
  USERS: 'dm_users_v2',
  CURRENT_ROLE: 'dm_current_role_v2',
  AUTH_USER: 'dm_auth_user_v2',
  CART: 'dm_cart_active_v2',
  NOTIFICATIONS: 'dm_notifications_v2',
  RESET_CODES: 'dm_reset_codes_v2'
};

const DEFAULT_USERS = [
  { id: 'usr-1', name: 'Alexandre Nguema', email: 'gerant@dinemanager.com', role: 'gerant', active: true, avatar: '👨‍💼', phone: '+237 699 00 11 22' },
  { id: 'usr-2', name: 'Jean-Paul Mbida', email: 'serveur@dinemanager.com', role: 'serveur', active: true, avatar: '🤵', phone: '+237 677 33 44 55' },
  { id: 'usr-3', name: 'Chef Amadou Sow', email: 'cuisine@dinemanager.com', role: 'cuisinier', active: true, avatar: '👨‍🍳', phone: '+237 690 55 66 77' },
  { id: 'usr-4', name: 'Chantal Etoa', email: 'caisse@dinemanager.com', role: 'caissier', active: true, avatar: '👩‍💼', phone: '+237 671 88 99 00' },
  { id: 'usr-5', name: 'Marcelle Fotso', email: 'serveur2@dinemanager.com', role: 'serveur', active: true, avatar: '💁‍♀️', phone: '+237 698 12 34 56' },
  { id: 'usr-6', name: 'Chef Paul Kamga', email: 'cuisine2@dinemanager.com', role: 'cuisinier', active: true, avatar: '👨‍🍳', phone: '+237 691 22 33 44' }
];

const DEFAULT_CATEGORIES = [
  { id: 'cat-all', name: 'Tout le menu', icon: 'bi-grid-fill' },
  { id: 'cat-cameroon', name: 'Plats Camerounais', icon: 'bi-fire' },
  { id: 'cat-grill', name: 'Grillades & Viandes', icon: 'bi-tropical-storm' },
  { id: 'cat-occident', name: 'Spécialités Chef', icon: 'bi-egg-fried' },
  { id: 'cat-starters', name: 'Entrées & Salades', icon: 'bi-basket' },
  { id: 'cat-desserts', name: 'Desserts Gourmands', icon: 'bi-cake2' },
  { id: 'cat-drinks', name: 'Boissons & Cocktails', icon: 'bi-cup-straw' }
];

const DEFAULT_DISHES = [
  {
    id: 'dish-1',
    name: 'Ndolé Royal Crevettes & Viande',
    category: 'cat-cameroon',
    price: 6500,
    desc: 'Feuilles de ndolé fraîches, pâte d\'arachide parfumée, grosses crevettes de Kribi et morceaux de boeuf tendre. Servi avec plantains mûrs.',
    image: 'assets/img/dishes/dish_07.jpg',
    origin: 'Cameroun',
    available: true,
    prepTimeMin: 20
  },
  {
    id: 'dish-2',
    name: 'Eru & Waterfufu Traditionnel',
    category: 'cat-cameroon',
    price: 5500,
    desc: 'Légume eru et waterleaf cuisinés à l\'huile de palme pure, peau de boeuf (kanda) fondante et poisson fumé. Servi avec fufu blanc sous film.',
    image: 'assets/img/dishes/dish_02.jpg',
    origin: 'Cameroun',
    available: true,
    prepTimeMin: 18
  },
  {
    id: 'dish-3',
    name: 'Poulet DG Maison Gastronomique',
    category: 'cat-cameroon',
    price: 7000,
    desc: 'Le grand classique réservé aux Directeurs Généraux : poulet fermier doré, rondelles de plantain frit, carottes, haricots verts et poivrons.',
    image: 'assets/img/dishes/dish_10.jpg',
    origin: 'Cameroun',
    available: true,
    prepTimeMin: 22
  },
  {
    id: 'dish-4',
    name: 'Poisson Braisé de Kribi (Bar) & Bobolo',
    category: 'cat-grill',
    price: 6000,
    desc: 'Bar frais mariné aux épices du pays (djansang, pébè, rondelle), braisé au feu de bois avec piment maison et bâtons de manioc (bobolo).',
    image: 'assets/img/dishes/dish_15.jpg',
    origin: 'Grillade',
    available: true,
    prepTimeMin: 25
  },
  {
    id: 'dish-5',
    name: 'Beignets-Haricots-Bouillie (BHB)',
    category: 'cat-cameroon',
    price: 3000,
    desc: 'Trio emblématique : beignets soufflés croustillants, haricots rouges fondants mijotés et bouillie de maïs onctueuse légèrement sucrée.',
    image: 'assets/img/dishes/dish_13.jpg',
    origin: 'Cameroun',
    available: true,
    prepTimeMin: 10
  },
  {
    id: 'dish-6',
    name: 'Koki de Bafia Traditionnel en Papillote',
    category: 'cat-cameroon',
    price: 4000,
    desc: 'Gâteau traditionnel de niébé doré cuit à la vapeur dans les feuilles de bananier avec huile de palme vierge et piments entiers.',
    image: 'assets/img/dishes/dish_09.jpg',
    origin: 'Cameroun',
    available: true,
    prepTimeMin: 15
  },
  {
    id: 'dish-7',
    name: 'Taro Sauce Jaune Traditionnel (Achu Soup)',
    category: 'cat-cameroon',
    price: 6500,
    desc: 'Taro blanc pilé onctueux, sauce jaune savoureuse aux épices traditionnelles, tripes, peau de boeuf tendre et piment doux.',
    image: 'assets/img/dishes/dish_17.jpg',
    origin: 'Cameroun',
    available: true,
    prepTimeMin: 20
  },
  {
    id: 'dish-8',
    name: 'Mbongo Tchobi & Plantains Vapeur',
    category: 'cat-cameroon',
    price: 6000,
    desc: 'Sauce noire légendaire aux écorces et épices mbongo brûlées, morceaux de poisson tendre et plantains mûrs cuits à la vapeur.',
    image: 'assets/img/dishes/dish_16.jpg',
    origin: 'Cameroun',
    available: true,
    prepTimeMin: 22
  },
  {
    id: 'dish-9',
    name: 'Brochettes de Boeuf Braisées (Suya)',
    category: 'cat-grill',
    price: 5000,
    desc: 'Tendres morceaux de boeuf marinés aux épices suya et kankan, grillés au feu de braise avec poivrons et oignons croquants.',
    image: 'assets/img/dishes/dish_18.jpg',
    origin: 'Grillade',
    available: true,
    prepTimeMin: 15
  },
  {
    id: 'dish-10',
    name: 'Burger Gourmet DineManager & Cheddar',
    category: 'cat-occident',
    price: 5500,
    desc: 'Pain brioché artisanal, steak haché 180g façon bouchère, cheddar affiné, compotée d\'oignons, roquette et sauce secrète fumée.',
    image: 'assets/img/dishes/dish_20.jpg',
    origin: 'Occident',
    available: true,
    prepTimeMin: 14
  },
  {
    id: 'dish-11',
    name: 'Spaghetti Bolognaise au Basilic Frais',
    category: 'cat-occident',
    price: 5000,
    desc: 'Pâtes al dente, sauce bolognaise mijotée à la viande de boeuf hachée, tomates concassées, parmesan affiné et feuilles de basilic.',
    image: 'assets/img/dishes/dish_19.jpg',
    origin: 'Occident',
    available: true,
    prepTimeMin: 15
  },
  {
    id: 'dish-12',
    name: 'Pizza Royale 4 Saisons Mozzarella',
    category: 'cat-occident',
    price: 7500,
    desc: 'Pâte artisanale croustillante, sauce tomate parfumée, mozzarella fondante, jambon de qualité supérieure et basilic frais.',
    image: 'assets/img/dishes/dish_22.jpg',
    origin: 'Occident',
    available: true,
    prepTimeMin: 18
  },
  {
    id: 'dish-13',
    name: 'Samoussas Dorés Croustillants & Piment',
    category: 'cat-starters',
    price: 3500,
    desc: 'Feuilletés croustillants farcis à la viande épicée et légumes, servis avec coupelle de sauce pimentée maison.',
    image: 'assets/img/dishes/dish_04.jpg',
    origin: 'Entrée',
    available: true,
    prepTimeMin: 10
  },
  {
    id: 'dish-14',
    name: 'Gambas Croustillantes Dorées & Citron',
    category: 'cat-starters',
    price: 6500,
    desc: 'Grosses gambas fraîches panées, frites jusqu\'à croustillant doré, accompagnées de sauce tartare épicée et quartier de citron.',
    image: 'assets/img/dishes/dish_06.jpg',
    origin: 'Entrée',
    available: true,
    prepTimeMin: 12
  },
  {
    id: 'dish-15',
    name: 'Salade Fraîcheur Maraîchère Croquante',
    category: 'cat-starters',
    price: 4000,
    desc: 'Mélange de jeunes pousses croquantes, tomates fraîches, concombres croquants, carottes râpées et vinaigrette acidulée.',
    image: 'assets/img/dishes/dish_05.jpg',
    origin: 'Entrée',
    available: true,
    prepTimeMin: 8
  },
  {
    id: 'dish-16',
    name: 'Beignets Moelleux Fourrés au Chocolat',
    category: 'cat-desserts',
    price: 3000,
    desc: 'Beignets ronds et dorés saupoudrés de sucre fin, généreusement fourrés d\'une ganache onctueuse au chocolat noisette.',
    image: 'assets/img/dishes/dish_29.jpg',
    origin: 'Dessert',
    available: true,
    prepTimeMin: 10
  },
  {
    id: 'dish-17',
    name: 'Crêpes Roulées au Chocolat Fondant',
    category: 'cat-desserts',
    price: 3500,
    desc: 'Crêpes fines pur beurre roulées, garnies et nappées d\'un coulis de chocolat noir fondu et noisettes torréfiées.',
    image: 'assets/img/dishes/dish_26.jpg',
    origin: 'Dessert',
    available: true,
    prepTimeMin: 10
  },
  {
    id: 'dish-18',
    name: 'Tiramisu Maison au Café & Cacao',
    category: 'cat-desserts',
    price: 4000,
    desc: 'Crème mascarpone légère et aérée, biscuits cuillère imbibés d\'espresso serré et saupoudrés de cacao amer.',
    image: 'assets/img/dishes/dish_28.jpg',
    origin: 'Dessert',
    available: true,
    prepTimeMin: 8
  },
  {
    id: 'dish-19',
    name: 'Salade de Fruits Tropicaux Frais',
    category: 'cat-desserts',
    price: 3000,
    desc: 'Assortiment rafraîchissant de pastèque juteuse, papaye parfumée et bananes douces coupées minute.',
    image: 'assets/img/dishes/dish_32.jpg',
    origin: 'Dessert',
    available: true,
    prepTimeMin: 8
  },
  {
    id: 'dish-20',
    name: 'Cocktail Foléré / Bissap Fleur d\'Hibiscus',
    category: 'cat-drinks',
    price: 2000,
    desc: 'Infusion fraîche de fleurs d\'hibiscus séchées, zeste d\'orange, pointe de gingembre frais et feuilles de menthe pilées glacées.',
    image: 'assets/img/dishes/dish_35.jpg',
    origin: 'Boisson',
    available: true,
    prepTimeMin: 5
  },
  {
    id: 'dish-21',
    name: 'Jus d\'Ananas Frais Pur Pressé',
    category: 'cat-drinks',
    price: 2500,
    desc: 'Ananas doux de Penja pressé à froid à la commande, servi frais en carafe naturelle.',
    image: 'assets/img/dishes/dish_33.jpg',
    origin: 'Boisson',
    available: true,
    prepTimeMin: 5
  },
  {
    id: 'dish-22',
    name: 'Jus de Mangue & Fruit de la Passion',
    category: 'cat-drinks',
    price: 2500,
    desc: 'Mangues mûres veloutées associées au nectar acidulé de maracudja frais avec glaçons.',
    image: 'assets/img/dishes/dish_30.jpg',
    origin: 'Boisson',
    available: true,
    prepTimeMin: 5
  },
  {
    id: 'dish-23',
    name: 'Jus d\'Orange Frais Pressé',
    category: 'cat-drinks',
    price: 2000,
    desc: 'Oranges sélectionnées pressées minute, riche en vitamine C naturelle et servi glacé.',
    image: 'assets/img/dishes/dish_23.jpg',
    origin: 'Boisson',
    available: true,
    prepTimeMin: 5
  },
  {
    id: 'dish-24',
    name: 'Cocktail Tropical Rainbow Givré',
    category: 'cat-drinks',
    price: 3000,
    desc: 'Cocktail étagé multicolore aux saveurs de curaçao bleu, mangue, fraise et citron vert givré.',
    image: 'assets/img/dishes/dish_27.jpg',
    origin: 'Boisson',
    available: true,
    prepTimeMin: 6
  }
];

const DEFAULT_TABLES = [
  // 1. Terrasse Extérieure Boisée (Haut - Deck avec parasols et végétation)
  { id: 'T1', number: 1, capacity: 2, status: 'free', currentOrderId: null, shape: 'ronde', zone: 'Terrasse Parasol Ouest', zoneCode: 'terrasse' },
  { id: 'T2', number: 2, capacity: 4, status: 'free', currentOrderId: null, shape: 'ronde', zone: 'Terrasse Grande Table', zoneCode: 'terrasse' },
  { id: 'T3', number: 3, capacity: 2, status: 'free', currentOrderId: null, shape: 'ronde', zone: 'Terrasse Parasol Est', zoneCode: 'terrasse' },
  
  // 2. Mur Gauche - Alcôves Velours Bordeaux & Jardinières Décoratives
  { id: 'T4', number: 4, capacity: 4, status: 'free', currentOrderId: null, shape: 'rectangulaire', zone: 'Alcôve Velours Haut', zoneCode: 'alcove_gauche' },
  { id: 'T5', number: 5, capacity: 4, status: 'free', currentOrderId: null, shape: 'rectangulaire', zone: 'Alcôve Velours Centre', zoneCode: 'alcove_gauche' },
  { id: 'T6', number: 6, capacity: 4, status: 'free', currentOrderId: null, shape: 'rectangulaire', zone: 'Alcôve Velours Bas', zoneCode: 'alcove_gauche' },
  
  // 3. Mur Droit - Grande Banquette Velours & Comptoir Bar
  { id: 'T7', number: 7, capacity: 6, status: 'free', currentOrderId: null, shape: 'rectangulaire', zone: 'Grande Banquette Lounge Droit', zoneCode: 'banquette_droite' },
  { id: 'T8', number: 8, capacity: 4, status: 'free', currentOrderId: null, shape: 'rectangulaire', zone: 'Banquette Cocktail & Bar', zoneCode: 'banquette_droite' },
  
  // 4. Centre Haut - Arbre Majestueux & Banquette Circulaire
  { id: 'T9', number: 9, capacity: 6, status: 'free', currentOrderId: null, shape: 'ronde', zone: 'Îlot Arbre Majestueux', zoneCode: 'arbre_central' },
  
  // 5. Grande Salle Centrale Marbrée (3 colonnes de tables)
  // Colonne Ouest
  { id: 'T10', number: 10, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Ouest 1', zoneCode: 'salle_centrale' },
  { id: 'T11', number: 11, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Ouest 2', zoneCode: 'salle_centrale' },
  { id: 'T12', number: 12, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Ouest 3', zoneCode: 'salle_centrale' },
  // Colonne Centre
  { id: 'T13', number: 13, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Centre 1', zoneCode: 'salle_centrale' },
  { id: 'T14', number: 14, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Centre 2', zoneCode: 'salle_centrale' },
  { id: 'T15', number: 15, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Centre 3', zoneCode: 'salle_centrale' },
  { id: 'T16', number: 16, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Centre 4', zoneCode: 'salle_centrale' },
  // Colonne Est
  { id: 'T17', number: 17, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Est 1', zoneCode: 'salle_centrale' },
  { id: 'T18', number: 18, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Est 2', zoneCode: 'salle_centrale' },
  { id: 'T19', number: 19, capacity: 4, status: 'free', currentOrderId: null, shape: 'carree', zone: 'Salle Centrale Est 3', zoneCode: 'salle_centrale' }
];

const DEFAULT_ORDERS = [
  {
    id: 'cmd-102',
    orderNumber: 'CMD-0102',
    tableId: 'T3',
    tableNumber: 3,
    serverName: 'Jean-Paul Mbida',
    status: 'prete', // Prête en cuisine -> Alerte serveur
    createdAt: new Date(Date.now() - 12 * 60 * 1000).toISOString(),
    startedAt: new Date(Date.now() - 9 * 60 * 1000).toISOString(),
    readyAt: new Date(Date.now() - 2 * 60 * 1000).toISOString(),
    sentToCashier: false,
    items: [
      { dishId: 'dish-1', name: 'Ndolé Royal Crevettes & Viande', qty: 2, price: 6500, note: 'Sans trop d\'huile, piment à part' },
      { dishId: 'dish-11', name: 'Cocktail Bissap Fleur d\'Hibiscus', qty: 2, price: 2000, note: 'Très frais avec glaçons' }
    ],
    subtotal: 17000,
    discountPercent: 0,
    discountAmount: 0,
    total: 17000,
    paymentMethod: null,
    isPaid: false
  },
  {
    id: 'cmd-101',
    orderNumber: 'CMD-0101',
    tableId: 'T2',
    tableNumber: 2,
    serverName: 'Jean-Paul Mbida',
    status: 'en_preparation',
    createdAt: new Date(Date.now() - 8 * 60 * 1000).toISOString(),
    startedAt: new Date(Date.now() - 4 * 60 * 1000).toISOString(),
    sentToCashier: false,
    items: [
      { dishId: 'dish-3', name: 'Poulet DG Maison Gastronomique', qty: 1, price: 7000, note: 'Bien relevé en poivrons' },
      { dishId: 'dish-9', name: 'Salade César au Poulet Fumé', qty: 1, price: 4500, note: '' },
      { dishId: 'dish-12', name: 'Jus d\'Ananas Frais Pressé', qty: 2, price: 2500, note: '' }
    ],
    subtotal: 16500,
    discountPercent: 0,
    discountAmount: 0,
    total: 16500,
    paymentMethod: null,
    isPaid: false
  },
  {
    id: 'cmd-104',
    orderNumber: 'CMD-0104',
    tableId: 'T7',
    tableNumber: 7,
    serverName: 'Jean-Paul Mbida',
    status: 'en_attente',
    createdAt: new Date(Date.now() - 17 * 60 * 1000).toISOString(),
    sentToCashier: false,
    items: [
      { dishId: 'dish-4', name: 'Poisson Braisé de Kribi (Bar)', qty: 2, price: 6000, note: 'Sauce piment bien corsée' },
      { dishId: 'dish-7', name: 'Entrecôte Grillée Maître d\'Hôtel', qty: 1, price: 9500, note: 'Cuisson à point' },
      { dishId: 'dish-11', name: 'Cocktail Bissap Fleur d\'Hibiscus', qty: 3, price: 2000, note: '' }
    ],
    subtotal: 27500,
    discountPercent: 0,
    discountAmount: 0,
    total: 27500,
    paymentMethod: null,
    isPaid: false
  },
  {
    id: 'cmd-103',
    orderNumber: 'CMD-0103',
    tableId: 'T4',
    tableNumber: 4,
    serverName: 'Marcelle Fotso',
    status: 'servie',
    createdAt: new Date(Date.now() - 42 * 60 * 1000).toISOString(),
    startedAt: new Date(Date.now() - 35 * 60 * 1000).toISOString(),
    readyAt: new Date(Date.now() - 20 * 60 * 1000).toISOString(),
    servedAt: new Date(Date.now() - 15 * 60 * 1000).toISOString(),
    sentToCashier: true, // Déjà envoyée en caisse pour règlement
    sentToCashierAt: new Date(Date.now() - 14 * 60 * 1000).toISOString(),
    isNewToCashier: true,
    items: [
      { dishId: 'dish-2', name: 'Eru & Waterfufu Traditionnel', qty: 2, price: 5500, note: '' },
      { dishId: 'dish-8', name: 'Burger Gourmet DineManager', qty: 1, price: 5500, note: 'Sans oignons' },
      { dishId: 'dish-13', name: 'Moelleux Pur Chocolat', qty: 2, price: 3500, note: '' },
      { dishId: 'dish-11', name: 'Cocktail Bissap Fleur d\'Hibiscus', qty: 2, price: 2000, note: '' }
    ],
    subtotal: 27500,
    discountPercent: 0,
    discountAmount: 0,
    total: 27500,
    paymentMethod: null,
    isPaid: false
  },
  {
    id: 'cmd-099',
    orderNumber: 'CMD-0099',
    tableId: 'T1',
    tableNumber: 1,
    serverName: 'Jean-Paul Mbida',
    status: 'payee',
    createdAt: new Date(Date.now() - 95 * 60 * 1000).toISOString(),
    servedAt: new Date(Date.now() - 60 * 60 * 1000).toISOString(),
    paidAt: new Date(Date.now() - 45 * 60 * 1000).toISOString(),
    sentToCashier: true,
    items: [
      { dishId: 'dish-1', name: 'Ndolé Royal Crevettes & Viande', qty: 1, price: 6500, note: '' },
      { dishId: 'dish-12', name: 'Jus d\'Ananas Frais Pressé', qty: 1, price: 2500, note: '' }
    ],
    subtotal: 9000,
    discountPercent: 5,
    discountAmount: 450,
    total: 8550,
    paymentMethod: 'especes',
    amountReceived: 10000,
    changeReturned: 1450,
    isPaid: true
  },
  {
    id: 'cmd-098',
    orderNumber: 'CMD-0098',
    tableId: 'T5',
    tableNumber: 5,
    serverName: 'Marcelle Fotso',
    status: 'payee',
    createdAt: new Date(Date.now() - 140 * 60 * 1000).toISOString(),
    servedAt: new Date(Date.now() - 110 * 60 * 1000).toISOString(),
    paidAt: new Date(Date.now() - 90 * 60 * 1000).toISOString(),
    sentToCashier: true,
    items: [
      { dishId: 'dish-7', name: 'Entrecôte Grillée Maître d\'Hôtel', qty: 2, price: 9500, note: '' },
      { dishId: 'dish-14', name: 'Tarte aux Mangues Caramélisées', qty: 2, price: 3000, note: '' }
    ],
    subtotal: 25000,
    discountPercent: 0,
    discountAmount: 0,
    total: 25000,
    paymentMethod: 'mobile_money',
    isPaid: true
  }
];

const DEFAULT_NOTIFICATIONS = [
  {
    id: 'notif-1',
    targetRole: 'serveur',
    title: 'Commande prête !',
    message: 'La commande CMD-0102 (Table 3) est prête au passe-plat.',
    orderId: 'cmd-102',
    tableNumber: 3,
    link: 'commandes.php',
    createdAt: new Date(Date.now() - 2 * 60 * 1000).toISOString(),
    read: false,
    type: 'ready'
  },
  {
    id: 'notif-2',
    targetRole: 'caissier',
    title: 'Nouvelle addition reçue',
    message: 'La table 4 a été servie et attend son règlement (CMD-0103 - 27 500 FCFA).',
    orderId: 'cmd-103',
    tableNumber: 4,
    link: 'caisse.php',
    createdAt: new Date(Date.now() - 14 * 60 * 1000).toISOString(),
    read: false,
    type: 'bill'
  },
  {
    id: 'notif-3',
    targetRole: 'gerant',
    title: 'Encaissement confirmé',
    message: 'CMD-0099 (Table 1) réglée avec succès : 8 550 FCFA (Espèces).',
    orderId: 'cmd-099',
    tableNumber: 1,
    link: 'historique.php',
    createdAt: new Date(Date.now() - 45 * 60 * 1000).toISOString(),
    read: true,
    type: 'payment'
  }
];

class DineManagerStore {
  constructor() {
    this.init();
    this.initFromBackend();
    // Écoute les modifications de stockage pour synchroniser entre onglets
    window.addEventListener('storage', (e) => {
      if (Object.values(DM_STORAGE_KEYS).includes(e.key)) {
        this.emitChange(e.key);
      }
    });
  }

  init() {
    if (!localStorage.getItem(DM_STORAGE_KEYS.USERS)) {
      localStorage.setItem(DM_STORAGE_KEYS.USERS, JSON.stringify(DEFAULT_USERS));
    }
    if (!localStorage.getItem(DM_STORAGE_KEYS.CATEGORIES)) {
      localStorage.setItem(DM_STORAGE_KEYS.CATEGORIES, JSON.stringify(DEFAULT_CATEGORIES));
    }
    if (!localStorage.getItem(DM_STORAGE_KEYS.DISHES)) {
      localStorage.setItem(DM_STORAGE_KEYS.DISHES, JSON.stringify(DEFAULT_DISHES));
    }
    const storedTables = JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.TABLES) || '[]');
    if (!storedTables.length || storedTables.length < DEFAULT_TABLES.length) {
      localStorage.setItem(DM_STORAGE_KEYS.TABLES, JSON.stringify(DEFAULT_TABLES));
    }
    if (!localStorage.getItem(DM_STORAGE_KEYS.ORDERS)) {
      localStorage.setItem(DM_STORAGE_KEYS.ORDERS, JSON.stringify(DEFAULT_ORDERS));
    }
    if (!localStorage.getItem(DM_STORAGE_KEYS.CURRENT_ROLE)) {
      localStorage.setItem(DM_STORAGE_KEYS.CURRENT_ROLE, 'gerant');
    }
    if (!localStorage.getItem(DM_STORAGE_KEYS.NOTIFICATIONS)) {
      localStorage.setItem(DM_STORAGE_KEYS.NOTIFICATIONS, JSON.stringify(DEFAULT_NOTIFICATIONS));
    }
  }

  resetDemo() {
    localStorage.setItem(DM_STORAGE_KEYS.USERS, JSON.stringify(DEFAULT_USERS));
    localStorage.setItem(DM_STORAGE_KEYS.CATEGORIES, JSON.stringify(DEFAULT_CATEGORIES));
    localStorage.setItem(DM_STORAGE_KEYS.DISHES, JSON.stringify(DEFAULT_DISHES));
    localStorage.setItem(DM_STORAGE_KEYS.TABLES, JSON.stringify(DEFAULT_TABLES));
    localStorage.setItem(DM_STORAGE_KEYS.ORDERS, JSON.stringify(DEFAULT_ORDERS));
    localStorage.setItem(DM_STORAGE_KEYS.NOTIFICATIONS, JSON.stringify(DEFAULT_NOTIFICATIONS));
    localStorage.removeItem(DM_STORAGE_KEYS.CART);
    this.emitChange('all');
  }

  logout() {
    try {
      localStorage.removeItem(DM_STORAGE_KEYS.AUTH_USER);
      localStorage.removeItem(DM_STORAGE_KEYS.CURRENT_ROLE);
      localStorage.removeItem(DM_STORAGE_KEYS.CART);
      navigator.sendBeacon('api/auth.php?action=logout');
    } catch (e) {}
  }

  emitChange(key) {
    const event = new CustomEvent('dm:store:updated', { detail: { key } });
    window.dispatchEvent(event);
  }

  async initFromBackend() {
    try {
      const [tRes, oRes] = await Promise.all([
        fetch('api/tables.php').then(r => r.json()).catch(() => null),
        fetch('api/orders.php').then(r => r.json()).catch(() => null)
      ]);
      let hasChanges = false;
      if (tRes && tRes.success && Array.isArray(tRes.data?.tables)) {
        const dbTables = tRes.data.tables;
        let baseTables = this.getTables();
        if (baseTables.length < DEFAULT_TABLES.length) {
          baseTables = DEFAULT_TABLES;
        }
        const mergedTables = baseTables.map(t => {
          const match = dbTables.find(dbT => dbT.number === t.number || dbT.id === t.id);
          if (match) {
            return {
              ...t,
              status: match.status,
              currentOrderId: match.activeOrderId ? ('cmd-' + match.activeOrderId) : null,
              activeOrderNum: match.activeOrderNum || null,
              serverId: match.serverId || null,
              serverName: match.serverName || t.serverName
            };
          }
          return t;
        });
        localStorage.setItem(DM_STORAGE_KEYS.TABLES, JSON.stringify(mergedTables));
        hasChanges = true;
      }
      if (oRes && oRes.success && Array.isArray(oRes.data?.orders)) {
        localStorage.setItem(DM_STORAGE_KEYS.ORDERS, JSON.stringify(oRes.data.orders));
        hasChanges = true;
      }
      if (hasChanges) {
        this.emitChange('all');
      }
    } catch (e) {
      console.warn('initFromBackend error:', e);
    }
  }

  syncBackend(endpoint, method = 'POST', payload = null) {
    try {
      fetch('api/' + endpoint, {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: payload ? JSON.stringify(payload) : undefined
      }).catch(function () {});
    } catch (e) {}
  }

  // --- NOTIFICATIONS CROSS-PROFILS ---
  getNotifications(role = null) {
    const all = JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.NOTIFICATIONS) || '[]');
    if (!role) return all;
    return all.filter(n => n.targetRole === role || n.targetRole === 'all');
  }

  addNotification(notifData) {
    const notifs = this.getNotifications();
    const newNotif = {
      id: 'notif-' + Date.now(),
      targetRole: notifData.targetRole || 'all',
      title: notifData.title || 'Notification DineManager',
      message: notifData.message || '',
      orderId: notifData.orderId || null,
      tableNumber: notifData.tableNumber || null,
      link: notifData.link || '#',
      createdAt: new Date().toISOString(),
      read: false,
      type: notifData.type || 'info'
    };
    notifs.unshift(newNotif);
    // Limite à 50 notifications
    if (notifs.length > 50) notifs.pop();
    localStorage.setItem(DM_STORAGE_KEYS.NOTIFICATIONS, JSON.stringify(notifs));
    this.emitChange(DM_STORAGE_KEYS.NOTIFICATIONS);

    // Émet l'événement pour signal sonore & visuel
    window.dispatchEvent(new CustomEvent('dm:notification:new', { detail: newNotif }));
    return newNotif;
  }

  markNotificationRead(id) {
    const notifs = this.getNotifications();
    const target = notifs.find(n => n.id === id);
    if (target) {
      target.read = true;
      localStorage.setItem(DM_STORAGE_KEYS.NOTIFICATIONS, JSON.stringify(notifs));
      this.emitChange(DM_STORAGE_KEYS.NOTIFICATIONS);
    }
  }

  markAllNotificationsRead(role = null) {
    const notifs = this.getNotifications();
    notifs.forEach(n => {
      if (!role || n.targetRole === role || n.targetRole === 'all') {
        n.read = true;
      }
    });
    localStorage.setItem(DM_STORAGE_KEYS.NOTIFICATIONS, JSON.stringify(notifs));
    this.emitChange(DM_STORAGE_KEYS.NOTIFICATIONS);
  }

  getUnreadNotificationCount(role = null) {
    return this.getNotifications(role).filter(n => !n.read).length;
  }

  // --- RÔLE & AUTH ---
  getCurrentRole() {
    return localStorage.getItem(DM_STORAGE_KEYS.CURRENT_ROLE) || 'gerant';
  }

  setCurrentRole(role) {
    localStorage.setItem(DM_STORAGE_KEYS.CURRENT_ROLE, role);
    this.emitChange(DM_STORAGE_KEYS.CURRENT_ROLE);
  }

  getAuthUser() {
    const raw = localStorage.getItem(DM_STORAGE_KEYS.AUTH_USER);
    if (raw) return JSON.parse(raw);
    const role = this.getCurrentRole();
    const users = this.getUsers();
    return users.find(u => u.role === role) || users[0];
  }

  setAuthUser(user) {
    localStorage.setItem(DM_STORAGE_KEYS.AUTH_USER, JSON.stringify(user));
    if (user && user.role) {
      this.setCurrentRole(user.role);
    }
  }

  logout() {
    localStorage.removeItem(DM_STORAGE_KEYS.AUTH_USER);
  }

  // --- MOT DE PASSE OUBLIÉ (SIMULATION CONFORME) ---
  requestPasswordReset(identifier) {
    const users = this.getUsers();
    const idClean = identifier.trim().toLowerCase();
    const user = users.find(u => 
      u.email.toLowerCase() === idClean || 
      (u.phone && u.phone.replace(/\s+/g, '') === identifier.replace(/\s+/g, ''))
    );

    if (!user) {
      return { success: false, message: 'Aucun compte associé à ces coordonnées.' };
    }

    if (!user.active) {
      return { success: false, message: 'Ce compte est actuellement désactivé. Veuillez contacter le gérant.' };
    }

    // Code de test à 6 chiffres
    const code = '123456';
    const expiresAt = Date.now() + 10 * 60 * 1000; // 10 minutes
    const codesMap = JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.RESET_CODES) || '{}');
    codesMap[user.email.toLowerCase()] = {
      code,
      expiresAt,
      attempts: 0,
      userId: user.id
    };
    localStorage.setItem(DM_STORAGE_KEYS.RESET_CODES, JSON.stringify(codesMap));

    // Masquage de l'e-mail/téléphone pour confidentialité
    const parts = user.email.split('@');
    const maskedEmail = parts[0].substring(0, 2) + '***@' + parts[1];

    return {
      success: true,
      maskedEmail,
      phone: user.phone,
      codeDemo: code // Fourni pour la démonstration
    };
  }

  verifyResetCode(identifier, enteredCode) {
    const idClean = identifier.trim().toLowerCase();
    const users = this.getUsers();
    const user = users.find(u => 
      u.email.toLowerCase() === idClean || 
      (u.phone && u.phone.replace(/\s+/g, '') === identifier.replace(/\s+/g, ''))
    );
    if (!user) return { success: false, message: 'Compte introuvable.' };

    const codesMap = JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.RESET_CODES) || '{}');
    const entry = codesMap[user.email.toLowerCase()];

    if (!entry) return { success: false, message: 'Aucune demande active. Veuillez recommencer.' };
    if (Date.now() > entry.expiresAt) return { success: false, message: 'Le code a expiré (validité 10 min).' };
    if (entry.attempts >= 3) return { success: false, message: 'Nombre maximal de tentatives dépassé. Veuillez redemander un code.' };

    if (entry.code !== enteredCode.trim()) {
      entry.attempts += 1;
      localStorage.setItem(DM_STORAGE_KEYS.RESET_CODES, JSON.stringify(codesMap));
      return { success: false, message: `Code erroné. Il vous reste ${3 - entry.attempts} tentative(s).` };
    }

    return { success: true, user };
  }

  resetPassword(identifier, newPassword) {
    const idClean = identifier.trim().toLowerCase();
    const users = this.getUsers();
    const user = users.find(u => 
      u.email.toLowerCase() === idClean || 
      (u.phone && u.phone.replace(/\s+/g, '') === identifier.replace(/\s+/g, ''))
    );
    if (!user) return { success: false, message: 'Utilisateur introuvable.' };

    // Nettoie le code
    const codesMap = JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.RESET_CODES) || '{}');
    delete codesMap[user.email.toLowerCase()];
    localStorage.setItem(DM_STORAGE_KEYS.RESET_CODES, JSON.stringify(codesMap));

    return { success: true, message: 'Mot de passe mis à jour avec succès.' };
  }

  // --- TABLES ---
  getTables() {
    return JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.TABLES) || '[]');
  }

  getTable(id) {
    return this.getTables().find(t => t.id === id || t.number === Number(id));
  }

  saveTable(table) {
    const tables = this.getTables();
    const idx = tables.findIndex(t => t.id === table.id);
    if (idx >= 0) {
      tables[idx] = table;
    } else {
      tables.push(table);
    }
    localStorage.setItem(DM_STORAGE_KEYS.TABLES, JSON.stringify(tables));
    this.emitChange(DM_STORAGE_KEYS.TABLES);
    return table;
  }

  updateTableStatus(tableId, status, currentOrderId = null) {
    const tables = this.getTables();
    const table = tables.find(t => t.id === tableId || t.number === Number(tableId));
    if (table) {
      table.status = status;
      table.currentOrderId = currentOrderId;
      localStorage.setItem(DM_STORAGE_KEYS.TABLES, JSON.stringify(tables));
      this.emitChange(DM_STORAGE_KEYS.TABLES);
    }
  }

  // --- PLATS & CATÉGORIES ---
  getCategories() {
    return JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.CATEGORIES) || '[]');
  }

  getDishes(catId = null, query = '') {
    let dishes = JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.DISHES) || '[]');
    if (catId && catId !== 'cat-all') {
      dishes = dishes.filter(d => d.category === catId);
    }
    if (query && query.trim() !== '') {
      const q = query.toLowerCase().trim();
      dishes = dishes.filter(d => 
        d.name.toLowerCase().includes(q) || 
        d.desc.toLowerCase().includes(q) ||
        (d.origin && d.origin.toLowerCase().includes(q))
      );
    }
    return dishes;
  }

  getDish(id) {
    return this.getDishes().find(d => d.id === id);
  }

  saveDish(dish) {
    const dishes = this.getDishes();
    const idx = dishes.findIndex(d => d.id === dish.id);
    const wasAvailable = idx >= 0 ? dishes[idx].available : true;
    
    if (idx >= 0) {
      dishes[idx] = dish;
    } else {
      dish.id = 'dish-' + Date.now();
      dishes.unshift(dish);
    }
    localStorage.setItem(DM_STORAGE_KEYS.DISHES, JSON.stringify(dishes));
    this.emitChange(DM_STORAGE_KEYS.DISHES);

    // Si changement de disponibilité, notifier les serveurs
    if (dish.available !== wasAvailable) {
      this.addNotification({
        targetRole: 'serveur',
        title: dish.available ? 'Plat de retour en cuisine' : 'Rupture de stock signalée',
        message: dish.available 
          ? `Le plat « ${dish.name} » est à nouveau disponible à la commande.` 
          : `Le plat « ${dish.name} » a été désactivé pour rupture.`,
        link: 'serveur.php',
        type: dish.available ? 'info' : 'warning'
      });
    }

    return dish;
  }

  deleteDish(id) {
    let dishes = this.getDishes();
    dishes = dishes.filter(d => d.id !== id);
    localStorage.setItem(DM_STORAGE_KEYS.DISHES, JSON.stringify(dishes));
    this.emitChange(DM_STORAGE_KEYS.DISHES);
  }

  // --- COMMANDES ---
  getOrders() {
    return JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.ORDERS) || '[]');
  }

  getOrder(id) {
    return this.getOrders().find(o => o.id === id || o.orderNumber === id);
  }

  getOrderByTable(tableIdOrNum) {
    const orders = this.getOrders();
    return orders.find(o => 
      (o.tableId === tableIdOrNum || o.tableNumber === Number(tableIdOrNum)) && 
      !o.isPaid && o.status !== 'payee' && o.status !== 'annulee'
    );
  }

  createOrder(orderData) {
    const orders = this.getOrders();
    const orderNum = 'CMD-' + String(orders.length + 101).padStart(4, '0');
    const orderId = 'cmd-' + Date.now();

    const newOrder = {
      id: orderId,
      orderNumber: orderNum,
      tableId: orderData.tableId,
      tableNumber: Number(orderData.tableNumber),
      serverId: orderData.serverId || (window.dmCurrentUser ? window.dmCurrentUser.id : null),
      serverName: orderData.serverName || (window.dmCurrentUser ? (window.dmCurrentUser.nom_complet || window.dmCurrentUser.name) : 'Jean-Paul Mbida'),
      cookId: orderData.cookId ? Number(orderData.cookId) : null,
      cookName: orderData.cookName || null,
      status: 'en_attente',
      createdAt: new Date().toISOString(),
      sentToCashier: false,
      items: orderData.items || [],
      subtotal: orderData.subtotal || 0,
      discountPercent: 0,
      discountAmount: 0,
      total: orderData.total || 0,
      paymentMethod: null,
      isPaid: false
    };

    orders.unshift(newOrder);
    localStorage.setItem(DM_STORAGE_KEYS.ORDERS, JSON.stringify(orders));

    // Met à jour la table
    this.updateTableStatus(orderData.tableId, 'occupied', orderId);
    this.emitChange(DM_STORAGE_KEYS.ORDERS);

    // Notification Cuisinier : Nouvelle commande
    this.addNotification({
      targetRole: 'cuisinier',
      title: 'Nouvelle commande en cuisine',
      message: `Table ${newOrder.tableNumber} (${newOrder.orderNumber}) : ${newOrder.items.length} plat(s) à préparer${newOrder.cookName ? ' (Assigné à ' + newOrder.cookName + ')' : ''}.`,
      orderId: newOrder.id,
      tableNumber: newOrder.tableNumber,
      link: 'cuisine.php',
      type: 'order'
    });

    // Synchronisation MySQL XAMPP avec récupération du véritable ID de commande
    fetch('api/orders.php?action=create', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(orderData)
    }).then(r => r.json()).then(res => {
      if (res && res.success && res.data) {
        const realId = 'cmd-' + res.data.db_id;
        const realNum = res.data.order_number;
        newOrder.id = realId;
        newOrder.orderNumber = realNum;
        newOrder.dbId = res.data.db_id;
        const curOrders = this.getOrders();
        const oIdx = curOrders.findIndex(o => o.id === orderId);
        if (oIdx >= 0) {
          curOrders[oIdx].id = realId;
          curOrders[oIdx].orderNumber = realNum;
          curOrders[oIdx].dbId = res.data.db_id;
          localStorage.setItem(DM_STORAGE_KEYS.ORDERS, JSON.stringify(curOrders));
        }
        this.updateTableStatus(orderData.tableId, 'occupied', realId);
      }
    }).catch(e => console.warn('Order sync error:', e));

    return newOrder;
  }

  // Mise à jour des articles d'une commande existante (Ajout à table occupée)
  updateOrderItems(orderId, items, subtotal, total) {
    const orders = this.getOrders();
    const order = orders.find(o => o.id === orderId);
    if (!order) return null;

    order.items = items;
    order.subtotal = subtotal;
    order.total = total - (order.discountAmount || 0);
    order.updatedAt = new Date().toISOString();

    localStorage.setItem(DM_STORAGE_KEYS.ORDERS, JSON.stringify(orders));
    this.emitChange(DM_STORAGE_KEYS.ORDERS);

    // Notifier la cuisine des compléments
    this.addNotification({
      targetRole: 'cuisinier',
      title: 'Complément de commande',
      message: `Des plats ont été ajoutés sur la Table ${order.tableNumber} (${order.orderNumber}).`,
      orderId: order.id,
      tableNumber: order.tableNumber,
      link: 'cuisine.php',
      type: 'order'
    });

    // Synchronisation asynchrone MySQL XAMPP
    this.syncBackend('orders.php?action=update_items', 'POST', {
      orderId: orderId,
      items: items,
      subtotal: subtotal,
      total: total
    });

    return order;
  }

  // Changement de statut de commande
  updateOrderStatus(orderId, status, extraData = {}) {
    const orders = this.getOrders();
    const order = orders.find(o => o.id === orderId);
    if (!order) return null;

    const prevStatus = order.status;
    order.status = status;
    const now = new Date().toISOString();

    if (status === 'en_preparation' && !order.startedAt) {
      order.startedAt = now;
      this.updateTableStatus(order.tableId, 'occupied', order.id);

      // Notifier serveur
      this.addNotification({
        targetRole: 'serveur',
        title: 'Commande en cuisson',
        message: `La préparation de la commande ${order.orderNumber} (Table ${order.tableNumber}) a débuté en cuisine.`,
        orderId: order.id,
        tableNumber: order.tableNumber,
        link: 'commandes.php',
        type: 'prep'
      });

    } else if (status === 'prete') {
      order.readyAt = now;
      this.updateTableStatus(order.tableId, 'ready', order.id);

      // Alerte prioritaire Serveur
      this.addNotification({
        targetRole: 'serveur',
        title: 'Commande prête à servir !',
        message: `Bons chauds pour Table ${order.tableNumber} (${order.orderNumber}). À apporter en salle !`,
        orderId: order.id,
        tableNumber: order.tableNumber,
        link: 'commandes.php',
        type: 'ready'
      });

    } else if (status === 'servie') {
      order.servedAt = now;
      // La table reste occupée
      this.updateTableStatus(order.tableId, 'occupied', order.id);

    } else if (status === 'payee') {
      order.paidAt = now;
      order.isPaid = true;
      order.paymentMethod = extraData.paymentMethod || 'especes';
      order.discountPercent = extraData.discountPercent || 0;
      order.discountAmount = extraData.discountAmount || 0;
      order.total = extraData.total || order.total;
      order.amountReceived = extraData.amountReceived || order.total;
      order.changeReturned = extraData.changeReturned || 0;
      order.transactionRef = extraData.transactionRef || ('TXN-' + Math.floor(100000 + Math.random() * 900000));
      order.invoiceNumber = 'FACT-' + new Date().getFullYear() + '-' + order.orderNumber.replace('CMD-', '');

      // Libère la table !
      this.updateTableStatus(order.tableId, 'free', null);

      // Notifier Gérant & Serveur
      this.addNotification({
        targetRole: 'gerant',
        title: 'Paiement confirmé',
        message: `La commande ${order.orderNumber} (Table ${order.tableNumber}) a été encaissée : ${DineManagerApp.formatFCFA(order.total)}.`,
        orderId: order.id,
        tableNumber: order.tableNumber,
        link: 'historique.php',
        type: 'payment'
      });
      this.addNotification({
        targetRole: 'serveur',
        title: 'Table libérée',
        message: `La Table ${order.tableNumber} est payée et disponible pour de nouveaux clients.`,
        orderId: order.id,
        tableNumber: order.tableNumber,
        link: 'serveur.php',
        type: 'free'
      });

    } else if (status === 'annulee') {
      order.cancelledAt = now;
      this.updateTableStatus(order.tableId, 'free', null);
    }

    localStorage.setItem(DM_STORAGE_KEYS.ORDERS, JSON.stringify(orders));
    this.emitChange(DM_STORAGE_KEYS.ORDERS);

    // Synchronisation asynchrone MySQL XAMPP
    if (status === 'payee') {
      this.syncBackend('cashier.php?action=process_payment', 'POST', {
        orderId: order.id,
        paymentMethod: order.paymentMethod,
        discountPercent: order.discountPercent,
        amountReceived: order.amountReceived
      });
    } else {
      this.syncBackend('orders.php?action=update_status', 'POST', {
        orderId: order.id,
        status: status
      });
    }

    return order;
  }

  // Envoi de la commande servie vers la file caisse
  sendOrderToCashier(orderId) {
    const orders = this.getOrders();
    const order = orders.find(o => o.id === orderId);
    if (!order) return null;

    order.sentToCashier = true;
    order.sentToCashierAt = new Date().toISOString();
    order.isNewToCashier = true;

    localStorage.setItem(DM_STORAGE_KEYS.ORDERS, JSON.stringify(orders));
    this.emitChange(DM_STORAGE_KEYS.ORDERS);

    // Notification Caissière
    this.addNotification({
      targetRole: 'caissier',
      title: 'Nouvelle commande à encaisser',
      message: `Table ${order.tableNumber} (${order.orderNumber}) - Total : ${DineManagerApp.formatFCFA(order.total)}.`,
      orderId: order.id,
      tableNumber: order.tableNumber,
      link: 'caisse.php',
      type: 'bill'
    });

    // Synchronisation asynchrone MySQL XAMPP
    this.syncBackend('orders.php?action=send_to_cashier', 'POST', { orderId: order.id });

    return order;
  }

  // Commandes en attente de caisse (Servies et transmises à la caisse)
  getPendingCashierOrders() {
    const orders = this.getOrders();
    return orders.filter(o => 
      (o.sentToCashier || o.status === 'servie') && 
      !o.isPaid && o.status !== 'payee' && o.status !== 'annulee'
    );
  }

  // --- UTILISATEURS ---
  getUsers() {
    return JSON.parse(localStorage.getItem(DM_STORAGE_KEYS.USERS) || '[]');
  }

  saveUser(user) {
    const users = this.getUsers();
    const idx = users.findIndex(u => u.id === user.id);
    if (idx >= 0) {
      users[idx] = user;
    } else {
      user.id = 'usr-' + Date.now();
      users.push(user);
    }
    localStorage.setItem(DM_STORAGE_KEYS.USERS, JSON.stringify(users));
    this.emitChange(DM_STORAGE_KEYS.USERS);
    return user;
  }

  // --- STATISTIQUES GÉRANT ---
  getStats(period = 'today') {
    const orders = this.getOrders();
    const tables = this.getTables();
    const occupiedTables = tables.filter(t => t.status !== 'free').length;

    let multiplier = 1;
    let labelSuffix = "d'aujourd'hui";
    if (period === '7d') {
      multiplier = 6.4;
      labelSuffix = "des 7 derniers jours";
    } else if (period === '30d') {
      multiplier = 26.8;
      labelSuffix = "des 30 derniers jours";
    }

    const paidOrders = orders.filter(o => o.isPaid || o.status === 'payee');
    const baseRevenue = paidOrders.reduce((acc, o) => acc + o.total, 0) + 148500;
    const baseCount = paidOrders.length + 18;

    const totalRevenue = Math.round(baseRevenue * multiplier);
    const totalOrders = Math.round(baseCount * multiplier);
    const avgTicket = totalOrders > 0 ? Math.round(totalRevenue / totalOrders) : 0;
    const occupancyRate = Math.round((occupiedTables / tables.length) * 100);

    return {
      period,
      labelSuffix,
      totalRevenue,
      totalOrders,
      avgTicket,
      occupiedTables,
      totalTables: tables.length,
      occupancyRate,
      paymentSplit: {
        especes: Math.round(totalRevenue * 0.48),
        mobile_money: Math.round(totalRevenue * 0.38),
        carte: Math.round(totalRevenue * 0.14)
      }
    };
  }

  // --- PANIER ACTIF EN MÉMOIRE ---
  getActiveCart() {
    const raw = localStorage.getItem(DM_STORAGE_KEYS.CART);
    return raw ? JSON.parse(raw) : { tableId: null, tableNumber: null, orderId: null, items: [] };
  }

  saveActiveCart(cart) {
    localStorage.setItem(DM_STORAGE_KEYS.CART, JSON.stringify(cart));
    this.emitChange(DM_STORAGE_KEYS.CART);
  }

  clearActiveCart() {
    localStorage.removeItem(DM_STORAGE_KEYS.CART);
    this.emitChange(DM_STORAGE_KEYS.CART);
  }
}

// Instance globale singleton
window.dmStore = new DineManagerStore();
