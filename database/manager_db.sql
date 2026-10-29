-- phpMyAdmin SQL Dump
-- version 4.5.1
-- http://www.phpmyadmin.net
--
-- Client :  127.0.0.1
-- Généré le :  Lun 09 Novembre 2026 à 13:26
-- Version du serveur :  10.1.16-MariaDB
-- Version de PHP :  7.0.9

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données :  `dinemanager_db`
--

-- --------------------------------------------------------

--
-- Structure de la table `categorie`
--

CREATE TABLE `categorie` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'bi-grid',
  `ordre_affichage` int(11) NOT NULL DEFAULT '0',
  `actif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contenu de la table `categorie`
--

INSERT INTO `categorie` (`id`, `code`, `nom`, `icone`, `ordre_affichage`, `actif`) VALUES
(1, 'cat-cameroon', 'Plats Camerounais', 'bi-fire', 1, 1),
(2, 'cat-grill', 'Grillades & Viandes', 'bi-tropical-storm', 2, 1),
(3, 'cat-occident', 'Sp├®cialit├®s Chef', 'bi-egg-fried', 3, 1),
(4, 'cat-starters', 'Entr├®es & Salades', 'bi-basket', 4, 1),
(5, 'cat-desserts', 'Desserts Gourmands', 'bi-cake2', 5, 1),
(6, 'cat-drinks', 'Boissons & Cocktails', 'bi-cup-straw', 6, 1);

-- --------------------------------------------------------

--
-- Structure de la table `commande`
--

CREATE TABLE `commande` (
  `id` int(10) UNSIGNED NOT NULL,
  `numero_commande` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `table_resto_id` int(10) UNSIGNED NOT NULL,
  `serveur_id` int(10) UNSIGNED DEFAULT NULL,
  `cuisinier_id` int(10) UNSIGNED DEFAULT NULL,
  `statut` enum('en_attente','en_preparation','prete','servie','payee','annulee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `nb_couverts` int(10) UNSIGNED NOT NULL DEFAULT '1',
  `motif_annulation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sous_total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `remise_pourcent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `remise_montant` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `envoye_caisse` tinyint(1) NOT NULL DEFAULT '0',
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_debut_prep` datetime DEFAULT NULL,
  `date_prete` datetime DEFAULT NULL,
  `date_servie` datetime DEFAULT NULL,
  `date_paiement` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contenu de la table `commande`
--

INSERT INTO `commande` (`id`, `numero_commande`, `table_resto_id`, `serveur_id`, `cuisinier_id`, `statut`, `nb_couverts`, `motif_annulation`, `sous_total`, `remise_pourcent`, `remise_montant`, `total`, `envoye_caisse`, `date_creation`, `date_debut_prep`, `date_prete`, `date_servie`, `date_paiement`) VALUES
(1, 'CMD-0101', 1, 1, 3, 'en_attente', 1, NULL, '3000.00', '0.00', '0.00', '3000.00', 0, '2026-11-09 10:14:30', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `facture`
--

CREATE TABLE `facture` (
  `id` int(10) UNSIGNED NOT NULL,
  `numero_facture` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `commande_id` int(10) UNSIGNED NOT NULL,
  `caissier_id` int(10) UNSIGNED DEFAULT NULL,
  `sous_total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `remise_pourcent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `remise_montant` decimal(10,2) NOT NULL DEFAULT '0.00',
  `accord_gerant_remise` tinyint(1) NOT NULL DEFAULT '0',
  `taxe_pourcent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `taxe_montant` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_net` decimal(10,2) NOT NULL DEFAULT '0.00',
  `mode_paiement` enum('especes','mobile_money','carte') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` enum('emise','payee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'emise',
  `montant_recu` decimal(10,2) DEFAULT NULL,
  `monnaie_rendue` decimal(10,2) DEFAULT NULL,
  `reference_transaction` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_email` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_facturation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_paiement` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `journal_activite`
--

CREATE TABLE `journal_activite` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilisateur_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entite` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_entite` int(10) UNSIGNED DEFAULT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `adresse_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_action` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `ligne_commande`
--

CREATE TABLE `ligne_commande` (
  `id` int(10) UNSIGNED NOT NULL,
  `commande_id` int(10) UNSIGNED NOT NULL,
  `plat_id` int(10) UNSIGNED NOT NULL,
  `quantite` int(10) UNSIGNED NOT NULL DEFAULT '1',
  `prix_unitaire` decimal(10,2) NOT NULL,
  `total_ligne` decimal(10,2) NOT NULL,
  `note_cuisson` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contenu de la table `ligne_commande`
--

INSERT INTO `ligne_commande` (`id`, `commande_id`, `plat_id`, `quantite`, `prix_unitaire`, `total_ligne`, `note_cuisson`) VALUES
(1, 1, 5, 1, '3000.00', '3000.00', '');

-- --------------------------------------------------------

--
-- Structure de la table `notification`
--

CREATE TABLE `notification` (
  `id` int(10) UNSIGNED NOT NULL,
  `role_destinataire` enum('gerant','serveur','cuisinier','caissier','all') COLLATE utf8mb4_unicode_ci NOT NULL,
  `titre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `commande_id` int(10) UNSIGNED DEFAULT NULL,
  `table_numero` int(10) UNSIGNED DEFAULT NULL,
  `lien` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '#',
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'info',
  `est_lu` tinyint(1) NOT NULL DEFAULT '0',
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contenu de la table `notification`
--

INSERT INTO `notification` (`id`, `role_destinataire`, `titre`, `message`, `commande_id`, `table_numero`, `lien`, `type`, `est_lu`, `date_creation`) VALUES
(1, 'cuisinier', 'Nouvelle commande en cuisine', 'Table 1 (CMD-0101) : 1 plat(s) à préparer (Assigné à Amadou Sow).', 1, 1, 'cuisine.php', 'order', 1, '2026-11-09 10:14:30');

-- --------------------------------------------------------

--
-- Structure de la table `parametre`
--

CREATE TABLE `parametre` (
  `cle` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valeur` text COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contenu de la table `parametre`
--

INSERT INTO `parametre` (`cle`, `valeur`) VALUES
('devise', 'FCFA'),
('nom_restaurant', 'DineManager'),
('remise_max_caissier', '10'),
('session_name', 'DINEMANAGER_SESS'),
('taux_taxe', '0');

-- --------------------------------------------------------

--
-- Structure de la table `plat`
--

CREATE TABLE `plat` (
  `id` int(10) UNSIGNED NOT NULL,
  `categorie_id` int(10) UNSIGNED NOT NULL,
  `code_plat` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `prix` decimal(10,2) NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `origine` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Cameroun',
  `temps_prep_min` int(10) UNSIGNED NOT NULL DEFAULT '15',
  `disponible` tinyint(1) NOT NULL DEFAULT '1',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contenu de la table `plat`
--

INSERT INTO `plat` (`id`, `categorie_id`, `code_plat`, `nom`, `description`, `prix`, `image`, `origine`, `temps_prep_min`, `disponible`, `actif`, `date_creation`) VALUES
(1, 1, 'dish-1', 'Ndolet Royal Crevettes & Viande', 'Feuilles de ndolè fraiches, pate d''arachide parfume, grosses crevettes de Kribi et boeuf tendre.', '6500.00', 'assets/img/dishes/dish_07.jpg', 'Cameroun', 20, 1, 1, '2026-11-05 18:11:28'),
(2, 1, 'dish-2', 'Eru & Waterfufu Traditionnel', 'L├®gume eru et waterleaf cuisin├®s ├á l''huile de palme pure, peau de boeuf fondante et poisson fum├®.', '5500.00', 'assets/img/dishes/dish_02.jpg', 'Cameroun', 18, 1, 1, '2026-11-05 18:11:28'),
(3, 1, 'dish-3', 'Poulet DG Maison Gastronomique', 'Poulet fermier dor├®, rondelles de plantain frit, carottes, haricots verts et poivrons frais.', '7000.00', 'assets/img/dishes/dish_10.jpg', 'Cameroun', 22, 1, 1, '2026-11-05 18:11:28'),
(4, 2, 'dish-4', 'Poisson Brais├® de Kribi (Bar) & Bobolo', 'Bar frais marin├® aux ├®pices du pays (djansang, p├®b├¿), brais├® au feu de bois avec bobolo.', '6000.00', 'assets/img/dishes/dish_15.jpg', 'Grillade', 25, 1, 1, '2026-11-05 18:11:28'),
(5, 1, 'dish-5', 'Beignets-Haricots-Bouillie (BHB)', 'Trio embl├®matique : beignets souffl├®s croustillants, haricots rouges mijot├®s et bouillie de ma├»s.', '3000.00', 'assets/img/dishes/dish_13.jpg', 'Cameroun', 10, 1, 1, '2026-11-05 18:11:28'),
(6, 1, 'dish-6', 'Koki de Bafia Traditionnel en Papillote', 'G├óteau traditionnel de ni├®b├® cuit ├á la vapeur dans feuilles de bananier ├á l''huile de palme.', '4000.00', 'assets/img/dishes/dish_09.jpg', 'Cameroun', 15, 1, 1, '2026-11-05 18:11:28'),
(7, 1, 'dish-7', 'Taro Sauce Jaune Traditionnel (Achu Soup)', 'Taro pil├® onctueux, sauce jaune aux ├®pices traditionnelles, tripes et peau de boeuf.', '6500.00', 'assets/img/dishes/dish_17.jpg', 'Cameroun', 20, 1, 1, '2026-11-05 18:11:28'),
(8, 1, 'dish-8', 'Mbongo Tchobi & Plantains Vapeur', 'Sauce noire l├®gendaire aux ├®pices mbongo br├╗l├®es, poisson tendre et plantains vapeur.', '6000.00', 'assets/img/dishes/dish_16.jpg', 'Cameroun', 22, 1, 1, '2026-11-05 18:11:28'),
(9, 2, 'dish-9', 'Brochettes de Boeuf Brais├®es (Suya)', 'Tendres morceaux de boeuf marin├®s aux ├®pices suya et kankan avec oignons croquants.', '5000.00', 'assets/img/dishes/dish_18.jpg', 'Grillade', 15, 1, 1, '2026-11-05 18:11:28'),
(10, 3, 'dish-10', 'Burger Gourmet DineManager & Cheddar', 'Pain brioch├® artisanal, steak hach├® 180g, cheddar affin├®, compot├®e d''oignons et sauce fum├®e.', '5500.00', 'assets/img/dishes/dish_20.jpg', 'Occident', 14, 1, 1, '2026-11-05 18:11:28'),
(11, 3, 'dish-11', 'Spaghetti Bolognaise au Basilic Frais', 'P├ótes al dente, sauce bolognaise mijot├®e au boeuf hach├®, tomates concass├®es et parmesan.', '5000.00', 'assets/img/dishes/dish_19.jpg', 'Occident', 15, 1, 1, '2026-11-05 18:11:28'),
(12, 3, 'dish-12', 'Pizza Royale 4 Saisons Mozzarella', 'P├óte artisanale fine croustillante, sauce tomate parfum├®e, mozzarella fondante et jambon.', '7500.00', 'assets/img/dishes/dish_22.jpg', 'Occident', 18, 1, 1, '2026-11-05 18:11:28'),
(13, 4, 'dish-13', 'Samoussas Dor├®s Croustillants & Piment', 'Feuillet├®s croustillants farcis ├á la viande ├®pic├®e et l├®gumes, coupelle de piment maison.', '3500.00', 'assets/img/dishes/dish_04.jpg', 'Entr├®e', 10, 1, 1, '2026-11-05 18:11:28'),
(14, 4, 'dish-14', 'Gambas Croustillantes Dor├®es & Citron', 'Grosses gambas fra├«ches pan├®es frites minute, sauce tartare ├®pic├®e et quartier de citron.', '6500.00', 'assets/img/dishes/dish_06.jpg', 'Entr├®e', 12, 1, 1, '2026-11-05 18:11:28'),
(15, 4, 'dish-15', 'Salade Fra├«cheur Mara├«ch├¿re Croquante', 'M├®lange de jeunes pousses, tomates, concombres croquants, carottes r├óp├®es et vinaigrette.', '4000.00', 'assets/img/dishes/dish_05.jpg', 'Entr├®e', 8, 1, 1, '2026-11-05 18:11:28'),
(16, 5, 'dish-16', 'Beignets Moelleux Fourr├®s au Chocolat', 'Beignets dor├®s saupoudr├®s de sucre fin, fourr├®s ganache onctueuse au chocolat noisette.', '3000.00', 'assets/img/dishes/dish_29.jpg', 'Dessert', 10, 1, 1, '2026-11-05 18:11:28'),
(17, 5, 'dish-17', 'Cr├¬pes Roul├®es au Chocolat Fondant', 'Cr├¬pes fines pur beurre roul├®es, napp├®es de chocolat noir fondu et noisettes torr├®fi├®es.', '3500.00', 'assets/img/dishes/dish_26.jpg', 'Dessert', 10, 1, 1, '2026-11-05 18:11:28'),
(18, 5, 'dish-18', 'Tiramisu Maison au Caf├® & Cacao', 'Cr├¿me mascarpone l├®g├¿re et a├®r├®e, biscuits imbib├®s d''espresso serr├® et cacao amer.', '4000.00', 'assets/img/dishes/dish_28.jpg', 'Dessert', 8, 1, 1, '2026-11-05 18:11:28'),
(19, 5, 'dish-19', 'Salade de Fruits Tropicaux Frais', 'Assortiment rafra├«chissant de past├¿que juteuse, papaye parfum├®e et bananes douces.', '3000.00', 'assets/img/dishes/dish_32.jpg', 'Dessert', 8, 1, 1, '2026-11-05 18:11:28'),
(20, 6, 'dish-20', 'Cocktail Fol├®r├® / Bissap Fleur d''Hibiscus', 'Infusion fra├«che de fleurs d''hibiscus s├®ch├®es, zeste d''orange, pointe de gingembre.', '2000.00', 'assets/img/dishes/dish_35.jpg', 'Boisson', 5, 1, 1, '2026-11-05 18:11:28'),
(23, 6, 'dish-23', 'Jus d''Orange Frais Press├®', 'Oranges de saison press├®es minute, riche en vitamine C naturelle et servi glac├®.', '2000.00', 'assets/img/dishes/dish_23.jpg', 'Boisson', 5, 1, 1, '2026-11-05 18:11:28'),
(26, 6, 'dish-1d7bec4f', 'Jus de papaye', 'Très rafraichissant', '3000.00', 'assets/img/dishes/dish_34.jpg', 'Cameroun', 15, 1, 1, '2026-11-09 09:00:42');

-- --------------------------------------------------------

--
-- Structure de la table `recuperation_mdp`
--

CREATE TABLE `recuperation_mdp` (
  `id` int(10) UNSIGNED NOT NULL,
  `utilisateur_id` int(10) UNSIGNED NOT NULL,
  `code_hache` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tentatives_restantes` int(11) NOT NULL DEFAULT '3',
  `expire_a` datetime NOT NULL,
  `utilise` tinyint(1) NOT NULL DEFAULT '0',
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contenu de la table `recuperation_mdp`
--

INSERT INTO `recuperation_mdp` (`id`, `utilisateur_id`, `code_hache`, `tentatives_restantes`, `expire_a`, `utilise`, `date_creation`) VALUES
(1, 1, '$2y$10$GWQbpwo56OGgaQMVS53Yzeb/EVZvAt9CvVUBq8ehh/GsD8dRit8f2', 3, '2026-11-05 18:36:51', 1, '2026-11-05 18:21:51'),
(2, 1, '$2y$10$sekkPzxVT.3Ad7mxZESmBuEB9V5kgbkstvzGDYhdLI/nW9jaoiqhS', 3, '2026-11-09 08:44:52', 1, '2026-11-09 08:29:52'),
(3, 7, '$2y$10$nzii9luiXqrzPySEGc4oeOz9AcHixvJOZqvjUJ9c6JOjhve8tSE7y', 3, '2026-11-09 08:48:13', 1, '2026-11-09 08:33:13'),
(4, 1, '$2y$10$FjoRyGbODqn4aOxIx3YcqOict5wDMO8z65/LdURb5.5jod97XuxYe', 3, '2026-11-09 11:19:32', 0, '2026-11-09 11:04:32'),
(5, 4, '$2y$10$HTJSbe8k/U3jySvaApPqBOggghvB0dLaumd6WU9TtGSOGP615w7za', 3, '2026-11-09 11:24:46', 1, '2026-11-09 11:09:46');

-- --------------------------------------------------------

--
-- Structure de la table `table_resto`
--

CREATE TABLE `table_resto` (
  `id` int(10) UNSIGNED NOT NULL,
  `code_table` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero` int(10) UNSIGNED NOT NULL,
  `capacite` int(10) UNSIGNED NOT NULL DEFAULT '4',
  `forme` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'carree',
  `zone` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT 'Salle Principale',
  `statut` enum('free','occupied','ready') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'free',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contenu de la table `table_resto`
--

INSERT INTO `table_resto` (`id`, `code_table`, `numero`, `capacite`, `forme`, `zone`, `statut`, `actif`, `date_creation`) VALUES
(1, 'T1', 1, 2, 'ronde', 'Terrasse Parasol Ouest', 'occupied', 1, '2026-11-05 18:11:28'),
(2, 'T2', 2, 4, 'ronde', 'Terrasse Grande Table', 'free', 1, '2026-11-05 18:11:28'),
(3, 'T3', 3, 2, 'ronde', 'Terrasse Parasol Est', 'free', 1, '2026-11-05 18:11:28'),
(4, 'T4', 4, 4, 'rectangulaire', 'Alc├┤ve Velours Haut', 'free', 1, '2026-11-05 18:11:28'),
(5, 'T5', 5, 4, 'rectangulaire', 'Alc├┤ve Velours Centre', 'free', 1, '2026-11-05 18:11:28'),
(6, 'T6', 6, 4, 'rectangulaire', 'Alc├┤ve Velours Bas', 'free', 1, '2026-11-05 18:11:28'),
(7, 'T7', 7, 6, 'rectangulaire', 'Grande Banquette Lounge', 'free', 1, '2026-11-05 18:11:28'),
(8, 'T8', 8, 4, 'rectangulaire', 'Banquette Cocktail & Bar', 'free', 1, '2026-11-05 18:11:28'),
(9, 'T9', 9, 6, 'ronde', '├Älot Arbre Majestueux', 'free', 1, '2026-11-05 18:11:28'),
(10, 'T10', 10, 4, 'carree', 'Salle Centrale Ouest 1', 'free', 1, '2026-11-05 18:11:28'),
(11, 'T11', 11, 4, 'carree', 'Salle Centrale Ouest 2', 'free', 1, '2026-11-05 18:11:28'),
(12, 'T12', 12, 4, 'carree', 'Salle Centrale Ouest 3', 'free', 1, '2026-11-05 18:11:28'),
(13, 'T13', 13, 4, 'carree', 'Salle Centrale Centre 1', 'free', 1, '2026-11-05 18:11:28'),
(14, 'T14', 14, 4, 'carree', 'Salle Centrale Centre 2', 'free', 1, '2026-11-05 18:11:28'),
(15, 'T15', 15, 4, 'carree', 'Salle Centrale Centre 3', 'free', 1, '2026-11-05 18:11:28'),
(16, 'T16', 16, 4, 'carree', 'Salle Centrale Centre 4', 'free', 1, '2026-11-05 18:11:28'),
(17, 'T17', 17, 4, 'carree', 'Salle Centrale Est 1', 'free', 1, '2026-11-05 18:11:28'),
(18, 'T18', 18, 4, 'carree', 'Salle Centrale Est 2', 'free', 1, '2026-11-05 18:11:28'),
(19, 'T19', 19, 4, 'carree', 'Salle Centrale Est 3', 'free', 1, '2026-11-05 18:11:28');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateur`
--

CREATE TABLE `utilisateur` (
  `id` int(10) UNSIGNED NOT NULL,
  `nom` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom_complet` varchar(160) AS (CONCAT(prenom, ' ', nom)) VIRTUAL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mot_de_passe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('gerant','serveur','cuisinier','caissier') COLLATE utf8mb4_unicode_ci NOT NULL,
  `avatar` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT '­ƒæñ',
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `tentatives_echec` int(11) NOT NULL DEFAULT '0',
  `bloque_jusqu_a` datetime DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `derniere_connexion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Contenu de la table `utilisateur`
--

INSERT INTO `utilisateur` (`id`, `nom`, `prenom`, `nom_complet`, `email`, `telephone`, `mot_de_passe`, `role`, `avatar`, `photo`, `actif`, `tentatives_echec`, `bloque_jusqu_a`, `date_creation`, `derniere_connexion`) VALUES
(1, 'Nguema', 'Alexandre', 'Alexandre Nguema', 'dinemanager@mama6049.odns.fr', '+237 699 00 11 22', '$2y$10$bEbC4LJIkqgnlMynIF83dOu21HbnfouSXfMR8prXoqAP4mwmwELk2', 'gerant', '', NULL, 1, 0, NULL, '2026-11-05 18:11:28', '2026-11-09 10:54:39'),
(2, 'Mbida', 'Jean-Paul', 'Jean-Paul Mbida', 'serveurdinemanager@mama6049.odns.fr', '+237 677 33 44 55', '$2y$10$tUHn4OfrWgiGO7xYEDntredbBTWXsAv8BWRFKOlp51IXrVdW8RwNO', 'serveur', '', NULL, 0, 0, NULL, '2026-11-05 18:11:28', NULL),
(3, 'Sow', 'Amadou', 'Amadou Sow', 'cuisinierdinemanager@mama6049.odns.fr', '+237 690 55 66 77', '$2y$10$tUHn4OfrWgiGO7xYEDntredbBTWXsAv8BWRFKOlp51IXrVdW8RwNO', 'cuisinier', '', NULL, 1, 0, NULL, '2026-11-05 18:11:28', '2026-11-09 10:14:51'),
(4, 'Etoa', 'Chantal', 'Chantal Etoa', 'caissierdinemanager@mama6049.odns.fr', '+237 671 88 99 00', '$2y$10$uiRWDUfp0/5opT57Bvyp1.tbi3hzhxs4AJCKCCEQTcz3di7ZZ6CgG', 'caissier', '', NULL, 1, 0, NULL, '2026-11-05 18:11:28', '2026-11-09 08:39:59'),
(7, 'Ange', 'NGONO', 'NGONO Ange', 'privatwouango@gmail.com', '+237', '$2y$10$InVoZiYA2XPc4tPLDREmK.bfGp9uJcNgSxxZG.BSsda1KzveDuy06', 'serveur', '🤵', NULL, 1, 0, NULL, '2026-11-09 08:32:30', '2026-11-09 08:33:54');

--
-- Index pour les tables exportées
--

--
-- Index pour la table `categorie`
--
ALTER TABLE `categorie`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Index pour la table `commande`
--
ALTER TABLE `commande`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_commande` (`numero_commande`),
  ADD KEY `fk_commande_cuisinier` (`cuisinier_id`),
  ADD KEY `idx_commande_statut` (`statut`),
  ADD KEY `idx_commande_date` (`date_creation`),
  ADD KEY `idx_commande_caisse` (`envoye_caisse`),
  ADD KEY `idx_commande_table` (`table_resto_id`),
  ADD KEY `fk_commande_serveur` (`serveur_id`);

--
-- Index pour la table `facture`
--
ALTER TABLE `facture`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_facture` (`numero_facture`),
  ADD UNIQUE KEY `commande_id` (`commande_id`),
  ADD KEY `idx_facture_date` (`date_facturation`),
  ADD KEY `idx_facture_mode` (`mode_paiement`),
  ADD KEY `idx_facture_statut` (`statut`),
  ADD KEY `fk_facture_caissier` (`caissier_id`);

--
-- Index pour la table `journal_activite`
--
ALTER TABLE `journal_activite`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_journal_user` (`utilisateur_id`),
  ADD KEY `idx_journal_date` (`date_action`),
  ADD KEY `idx_journal_entite` (`entite`);

--
-- Index pour la table `ligne_commande`
--
ALTER TABLE `ligne_commande`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ligne_commande` (`commande_id`),
  ADD KEY `fk_ligne_plat` (`plat_id`);

--
-- Index pour la table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notif_role` (`role_destinataire`,`est_lu`);

--
-- Index pour la table `parametre`
--
ALTER TABLE `parametre`
  ADD PRIMARY KEY (`cle`);

--
-- Index pour la table `plat`
--
ALTER TABLE `plat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code_plat` (`code_plat`),
  ADD KEY `fk_plat_categorie` (`categorie_id`),
  ADD KEY `idx_plat_disponible` (`disponible`),
  ADD KEY `idx_plat_nom` (`nom`);

--
-- Index pour la table `recuperation_mdp`
--
ALTER TABLE `recuperation_mdp`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_recup_validite` (`utilisateur_id`,`utilise`,`expire_a`);

--
-- Index pour la table `table_resto`
--
ALTER TABLE `table_resto`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code_table` (`code_table`),
  ADD UNIQUE KEY `numero` (`numero`),
  ADD KEY `idx_table_statut` (`statut`),
  ADD KEY `idx_table_resto_numero` (`numero`);

--
-- Index pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_actif` (`actif`),
  ADD KEY `idx_utilisateur_email` (`email`);

--
-- AUTO_INCREMENT pour les tables exportées
--

--
-- AUTO_INCREMENT pour la table `categorie`
--
ALTER TABLE `categorie`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
--
-- AUTO_INCREMENT pour la table `commande`
--
ALTER TABLE `commande`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
--
-- AUTO_INCREMENT pour la table `facture`
--
ALTER TABLE `facture`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
--
-- AUTO_INCREMENT pour la table `journal_activite`
--
ALTER TABLE `journal_activite`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
--
-- AUTO_INCREMENT pour la table `ligne_commande`
--
ALTER TABLE `ligne_commande`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
--
-- AUTO_INCREMENT pour la table `notification`
--
ALTER TABLE `notification`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
--
-- AUTO_INCREMENT pour la table `plat`
--
ALTER TABLE `plat`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;
--
-- AUTO_INCREMENT pour la table `recuperation_mdp`
--
ALTER TABLE `recuperation_mdp`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
--
-- AUTO_INCREMENT pour la table `table_resto`
--
ALTER TABLE `table_resto`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;
--
-- AUTO_INCREMENT pour la table `utilisateur`
--
ALTER TABLE `utilisateur`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;
--
-- Contraintes pour les tables exportées
--

--
-- Contraintes pour la table `commande`
--
ALTER TABLE `commande`
  ADD CONSTRAINT `fk_commande_cuisinier` FOREIGN KEY (`cuisinier_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_commande_serveur` FOREIGN KEY (`serveur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_commande_table` FOREIGN KEY (`table_resto_id`) REFERENCES `table_resto` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `facture`
--
ALTER TABLE `facture`
  ADD CONSTRAINT `fk_facture_caissier` FOREIGN KEY (`caissier_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_facture_commande` FOREIGN KEY (`commande_id`) REFERENCES `commande` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `journal_activite`
--
ALTER TABLE `journal_activite`
  ADD CONSTRAINT `fk_journal_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `ligne_commande`
--
ALTER TABLE `ligne_commande`
  ADD CONSTRAINT `fk_ligne_commande` FOREIGN KEY (`commande_id`) REFERENCES `commande` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ligne_plat` FOREIGN KEY (`plat_id`) REFERENCES `plat` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `plat`
--
ALTER TABLE `plat`
  ADD CONSTRAINT `fk_plat_categorie` FOREIGN KEY (`categorie_id`) REFERENCES `categorie` (`id`) ON UPDATE CASCADE;

--
-- Contraintes pour la table `recuperation_mdp`
--
ALTER TABLE `recuperation_mdp`
  ADD CONSTRAINT `fk_recup_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
