-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : jeu. 03 déc. 2026 à 22:06
-- Version du serveur : 8.4.7
-- Version de PHP : 8.2.29

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `computer_database`
--
CREATE DATABASE IF NOT EXISTS `computer_database` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `computer_database`;

-- --------------------------------------------------------

--
-- Structure de la table `articles`
--

DROP TABLE IF EXISTS `articles`;
CREATE TABLE IF NOT EXISTS `articles` (
  `id_art` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantite` int NOT NULL DEFAULT '0',
  `prix` float NOT NULL,
  `url_photo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ID_STRIPE` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_art`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `articles`
--

INSERT INTO `articles` (`id_art`, `nom`, `quantite`, `prix`, `url_photo`, `description`, `ID_STRIPE`) VALUES
(1, 'Greed Ultra 7', 15, 299.99, 'assets/images/Greed-7-Ultra-PC-Intel-Core-i7-Proceeur-4-0-GHz-Ordinateur-de-Bureau-Tours-PC-16-GO-DDR4-1TO-D-1TO-HDD-DVD-RW-USB-3-1-WiFi-Windows-11-Pro.jpg', 'PC Greed Ultra 7 avec processeur Intel Core Ultra 7, 16 Go de mémoire RAM, SSD de 512 Go, écran Full HD, connexion Wi-Fi et système Windows 11.', 'price_1UgRRZCZTjPM4WvbA06XMkmT'),
(2, 'Greed MK2 PC Gamer', 0, 1299.99, 'assets/images/Greed-MK2-PC-Gamer-AMD-Ryzen-7-5700X-Nvidia-Geforce-RTX-5060Ti-Ordinateur-de-Bureau-PC-Gaming-4-6-GHz-4K-Raytracing-32GO-DDR4-RAM-1To-D-WiFi-Windows-11-Pro.jpg', 'PC gaming avec processeur AMD Ryzen 7 5700X, carte graphique Nvidia GeForce RTX 5060 Ti, 32 Go de RAM DDR4, stockage 1 To, Wi-Fi et Windows 11 Pro.', 'price_1UgRRaCZTjPM4WvbRF0nDNxH'),
(3, 'Lenovo Yoga 7 2-en-1', 2, 999.99, 'assets/images/PC-2-en-1-Lenovo-Yoga-7-16AGP11-16-OLED-120-Hz-Ecran-tactile-Copilot-PC-AMD-Ryzen-AI-7-16-Go-RAM-512-Go-D-Gris.jpg', 'PC convertible Lenovo Yoga 7 avec écran OLED tactile de 16 pouces à 120 Hz, processeur AMD Ryzen AI 7, 16 Go de RAM et SSD de 512 Go.', 'price_1UgRRbCZTjPM4WvbMWz1lXgJ'),
(4, 'Mred CBT047-03', 12, 1099.99, 'assets/images/PC-Gaming-Mred-CBT047-03-Intel-Core-i5-16-Go-RAM-1-To-D-Nvidia-GeForce-RTX-5060-Noir.jpg', 'PC gaming avec processeur Intel Core i5, carte graphique Nvidia GeForce RTX 5060, 16 Go de RAM et stockage de 1 To.', 'price_1UgRRbCZTjPM4WvbrWYt0nrr'),
(5, 'PC portable Intel i3 15,6 pouces', 14, 499.99, 'assets/images/PC-portable-15-6-Intel-I3-16Go-RAM-DDR4-512Go-D-Windows-11PRO-WiFi5-HDMI-Ordinateur-Portable.jpg', 'PC portable avec écran de 15,6 pouces, processeur Intel Core i3, 16 Go de RAM DDR4, SSD de 512 Go, Wi-Fi 5, HDMI et Windows 11 Pro.', 'price_1UgRRcCZTjPM4WvbrGU6772O'),
(6, 'Asus ROG Strix G G531GT', 6, 899.99, 'assets/images/PC-Portable-Asus-ROG-STRIX-G-G531GT-AL030T-Intel-Core-i7-8-Go-RAM-1-To-SATA-256-Go-D.jpg', 'PC portable gaming Asus ROG Strix avec processeur Intel Core i7, 8 Go de RAM, disque de 1 To et SSD de 256 Go.', 'price_1UgRRcCZTjPM4WvbO2WTCBi5'),
(7, 'Asus Vivobook S17', 9, 749.99, 'assets/images/PC-portable-Asus-Vivobook-S17-X1704VA-AU1224W-17-3-Full-HD-60-Hz-Intel-Core-5-16-Go-RAM-512-Go-D-Gris.jpg', 'PC portable Asus Vivobook avec écran Full HD de 17,3 pouces à 60 Hz, processeur Intel Core 5, 16 Go de RAM et SSD de 512 Go.', 'price_1UgRRdCZTjPM4WvbMIjZSJrI'),
(8, 'Asus Zenbook A14', 7, 1199.99, 'assets/images/PC-portable-Asus-Zenbook-A14-UX3407QA-QD219W-14-OLED-Copilot-PC-Snapdragon-X-16-Go-RAM-512-Go-D-Beige.jpg', 'PC portable Asus Zenbook avec écran OLED de 14 pouces, processeur Snapdragon X, 16 Go de RAM et SSD de 512 Go.', 'price_1UgRRdCZTjPM4Wvb28VEpGNr'),
(9, 'Gigabyte AERO X16', 5, 1599.99, 'assets/images/PC-portable-Gaming-Gigabyte-aero-X16-3VHL3FRC94DH-16-WQXGA-165-Hz-Copilot-PC-AMD-Ryzen-9-16-Go-RAM-1-To-D-Nvidia-GeForce-RTX-5060-Gris-sideral.jpg', 'PC portable gaming Gigabyte AERO X16 avec écran WQXGA de 16 pouces à 165 Hz, processeur AMD Ryzen 9, carte graphique RTX 5060, 16 Go de RAM et SSD de 1 To.', 'price_1UgRReCZTjPM4WvbXkCpUqVa'),
(10, 'HP Omen Max 16', 4, 2499.99, 'assets/images/PC-portable-gaming-HP-Omen-Max-16-ak0012nf-16-60-240-Hz-AMD-Ryzen-AI-9-32-Go-RAM-1-To-D-Nvidia-GeForce-RTX-5080-Noir-celeste.jpg', 'PC portable gaming HP Omen Max avec écran de 16 pouces jusqu’à 240 Hz, processeur AMD Ryzen AI 9, carte graphique Nvidia GeForce RTX 5080, 32 Go de RAM et SSD de 1 To.', 'price_1UgRReCZTjPM4Wvb7MPpmqa0'),
(11, 'HP OmniBook X Flip', 6, 1399.99, 'assets/images/PC-Portable-HP-OmniBook-X-Flip-2-en-1-Next-Gen-14-fm0013nf-Copilot-PC-Intel-Core-AI-Ultra-7-32-Go-RAM-1-To-D-Bleu-atmospherique.jpg', 'PC convertible HP OmniBook X Flip avec écran de 14 pouces, processeur Intel Core Ultra 7, 32 Go de RAM et SSD de 1 To.', 'price_1UgRRfCZTjPM4WvbYfkhCYj2'),
(12, 'Vibox PC Gamer', 11, 999.99, 'assets/images/Vibox-PC-Gamer-Ryzen-7-5700X-4-6-GHz-RTX-5060-8-Go-16-Go-RAM-1-To-NVMe-Windows-11-WiFi.jpg', 'PC gaming Vibox avec processeur AMD Ryzen 7 5700X à 4,6 GHz, carte graphique RTX 5060, 16 Go de RAM, SSD NVMe de 1 To, Wi-Fi et Windows 11.', 'price_1UgRRfCZTjPM4WvbE2Txefxz'),
(13, 'VIST Stellar', 8, 1149.99, 'assets/images/VIST-Stellar-PC-Gaming-Ryzen-7-5700X-RAM-32Go-RTX-5060-D-1To-M-2-WIFI-Windows-11-Pro.jpg', 'PC gaming VIST Stellar avec processeur AMD Ryzen 7 5700X, carte graphique RTX 5060, 32 Go de RAM, SSD M.2 de 1 To, Wi-Fi et Windows 11 Pro.', 'price_1UgRRgCZTjPM4WvbN5lLjgQK'),
(14, 'Microsoft Surface Pro 7', 10, 599.99, 'assets/images/PC-Hybride-Microsoft-Surface-Pro-7-12-3-Intel-Core-i7-16-Go-RAM-256-Go-D-Argent-Reconditionne.jpg', 'PC hybride Microsoft Surface Pro 7 avec processeur Intel Core i7, 16 Go de RAM et SSD de 256 Go.', 'price_1UgRRgCZTjPM4Wvbh46VKpuv'),
(15, 'Sedatech PC Gamer Pro Watercooling Vision XL', 5, 4999.99, 'assets/images/Sedatech-PC-Gamer-Pro-Watercooling-Vision-XL-Intel-Core-Ultra-9-285K-RTX5090-128Go-DDR5-4To-D-M-2-Windows-11.jpg', 'PC gamer Sedatech avec processeur Intel Core Ultra 9 285K, carte graphique RTX 5090, 128 Go de RAM et SSD de 4 To.', 'price_1UgRRhCZTjPM4Wvbf9Z14muI'),
(16, 'Lenovo ThinkPad T14 Gen 1', 8, 449.99, 'assets/images/PC-portable-Lenovo-ThinkPad-T14-Gen-1-14-Full-HD-AMD-Ryzen-5-Pro-16-Go-RAM-256-Go-D-Noir-Reconditionne-Grade-B.jpg', 'PC portable Lenovo ThinkPad T14 Gen 1 avec processeur AMD Ryzen 5 Pro, 16 Go de RAM et SSD de 256 Go.', 'price_1UgRRhCZTjPM4WvbJdQyPPWz'),
(19, 'Boîtier PC Mars Gaming MC-3TCORE', 14, 79.99, 'assets/images/Boitier-PC-Mars-Semi-Tour-Gaming-Custom-ATX-MC-3TCORE-Triple-Fenetre-en-Verre-Trempe-USB-C-Noir.jpg', 'Boîtier PC semi-tour Mars Gaming MC-3TCORE ATX avec triple fenêtre en verre trempé, port USB-C et châssis noir.', 'price_1UgRRiCZTjPM4WvbnNX4N3oG'),
(20, 'Boîtier PC Mars Gaming MC-3T Lite RGB', 18, 54.99, 'assets/images/Boitier-PC-mini-tour-Mars-Gaming-MC-3T-Lite-RGB-Noir.jpg', 'Boîtier PC mini-tour Mars Gaming MC-3T Lite avec éclairage RGB intégré et finition noire.', 'price_1UgRRiCZTjPM4Wvbdd4OMUTj'),
(21, 'DSGate PC Gamer M2-I', 9, 399.99, 'assets/images/DSGate-PC-Gamer-M2-I-AMD-Ryzen-3-3200G-Vega-8-16-Go-RAM-DDR4-256-Go-D-Windows-11-WiFi.jpg', 'PC gamer DSGate M2-I avec processeur AMD Ryzen 3 3200G, puce Vega 8, 16 Go de RAM DDR4, SSD 256 Go, Wi-Fi et Windows 11.', 'price_1UgRRjCZTjPM4Wvbiqs6A8WF'),
(22, 'MSI MAG Infinite S3', 6, 1699.99, 'assets/images/PC-gaming-MSI-Mag-Infinite-S3-14NVP7-3040FR-Intel-Core-i7-16-Go-RAM-1-To-D-Nvidia-GeForce-RTX-5070-Noir.jpg', 'PC gaming MSI MAG Infinite S3 avec processeur Intel Core i7, carte graphique Nvidia GeForce RTX 5070, 16 Go de RAM et SSD de 1 To.', 'price_1UgRRjCZTjPM4WvbZAeY3DKJ'),
(23, 'Asus ProArt P16', 3, 3499.99, 'assets/images/PC-portable-Asus-ProArt-P16-H7607BA-SE378X-16-OLED-120Hz-Ecran-tactile-Nvidia-RTX-Spark-N1X-128-Go-RAM-2-To-D-Noir.jpg', 'PC portable créateur Asus ProArt P16 avec écran tactile OLED 16 pouces 120 Hz, GPU Nvidia RTX, 128 Go de RAM et SSD de 2 To.', 'price_1UgRRkCZTjPM4WvbTIqYdvDt'),
(24, 'Asus Vivobook Go 15', 12, 449.99, 'assets/images/PC-portable-Asus-Vivobook-Go-15-E1504FA-BQ5842W-15-6-FHD-60-Hz-AMD-Ryzen-5-8-Go-RAM-256-Go-D-Noir.jpg', 'PC portable Asus Vivobook Go 15 avec écran Full HD 15,6 pouces à 60 Hz, processeur AMD Ryzen 5, 8 Go de RAM et SSD de 256 Go.', 'price_1UgRRkCZTjPM4WvbKKiMNZr9'),
(25, 'Asus Zenbook 14 OLED', 7, 1099.99, 'assets/images/PC-portable-Asus-Zenbook-14-UM3406GA-QD207W-14-OLED-60-Hz-AMD-Ryzen-AI-7-16-Go-RAM-512-Go-D-Noir.jpg', 'Ultrabook Asus Zenbook 14 avec écran OLED 14 pouces à 60 Hz, processeur AMD Ryzen AI 7, 16 Go de RAM et SSD de 512 Go.', 'price_1UgRRlCZTjPM4WvbrKZ4aJxL'),
(26, 'Dell Latitude 5420 (Reconditionné)', 11, 379.99, 'assets/images/PC-portable-Dell-Latitude-5420-14-60-Hz-Intel-Core-i5-16-Go-RAM-256-Go-D-Argent-Reconditionne.jpg', 'PC portable professionnel Dell Latitude 5420 reconditionné avec écran 14 pouces 60 Hz, processeur Intel Core i5, 16 Go de RAM et SSD de 256 Go.', 'price_1UgRRlCZTjPM4WvbercZMPOH'),
(27, 'HP 15-fc1002nf', 13, 529.99, 'assets/images/PC-portable-HP-15-fc1002nf-15-6-Full-HD-AMD-Ryzen-5-8-Go-RAM-512-Go-D-Argent-naturel.jpg', 'PC portable HP 15 avec écran 15,6 pouces Full HD, processeur AMD Ryzen 5, 8 Go de RAM et SSD de 512 Go.', 'price_1UgRRmCZTjPM4Wvb9TgCTDPn'),
(28, 'HP OmniBook 3 17', 8, 649.99, 'assets/images/PC-portable-HP-OmniBook-3-17-dp0053nfx-17-3-FHD-AMD-Ryzen-5-Pro-8-Go-RAM-512-Go-D-Argent.jpg', 'PC portable HP OmniBook 3 avec écran 17,3 pouces Full HD, processeur AMD Ryzen 5 Pro, 8 Go de RAM et SSD de 512 Go.', 'price_1UgRRmCZTjPM4WvbmQwgNuLY'),
(29, 'Tour PC iTek Dark Cave Aku Blanc', 10, 89.99, 'assets/images/Tour-PC-iTek-DARK-CAVE-AKU-Blanc.jpg', 'Boîtier tour PC iTek Dark Cave Aku au design épuré blanc pour configurations ATX et gaming.', 'price_1UgRRnCZTjPM4Wvb0Vkym5ze'),
(30, 'Vibox PC Gamer Complet Ryzen 3', 7, 599.99, 'assets/images/Vibox-PC-Gamer-Complet-Ryzen-3-3200G-4-0-GHz-Radeon-Vega-8-16-Go-RAM-1-To-NVMe-Windows-11-WiFi.jpg', 'Pack PC gamer complet Vibox avec processeur AMD Ryzen 3 3200G à 4,0 GHz, puce Radeon Vega 8, 16 Go de RAM, SSD NVMe 1 To, Wi-Fi et Windows 11.', 'price_1UgRRnCZTjPM4Wvbj1s4HIk0'),
(31, 'Vibox PC Gamer Ryzen 3', 9, 479.99, 'assets/images/Vibox-PC-Gamer-Ryzen-3-3200G-4-0-GHz-Radeon-Vega-8-16-Go-RAM-1-To-NVMe-Windows-11-WiFi.jpg', 'Tour PC gamer Vibox avec processeur AMD Ryzen 3 3200G à 4,0 GHz, puce Radeon Vega 8, 16 Go de RAM, SSD NVMe 1 To, Wi-Fi et Windows 11.', 'price_1UgRRoCZTjPM4Wvb2ckhBfwC'),
(32, 'VIST PC Gaming Ryzen 7 5700G', 8, 849.99, 'assets/images/VIST-PC-Gaming-RYZEN-7-5700G-RAM-32Go-D-1To-M-2-WIFI-Windows-11-Pro.jpg', 'PC gaming VIST avec processeur AMD Ryzen 7 5700G, 32 Go de RAM, SSD M.2 de 1 To, Wi-Fi et Windows 11 Pro.', 'price_1UgRRoCZTjPM4Wvb2q9BP1rB');

-- --------------------------------------------------------

--
-- Structure de la table `chat_messages`
--

DROP TABLE IF EXISTS `chat_messages`;
CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id_message` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user` int UNSIGNED NOT NULL,
  `message` varchar(256) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_envoi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_message`),
  KEY `idx_chat_date` (`date_envoi`),
  KEY `fk_chat_user` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `commandes`
--

DROP TABLE IF EXISTS `commandes`;
CREATE TABLE IF NOT EXISTS `commandes` (
  `id_commande` int NOT NULL AUTO_INCREMENT,
  `id_art` int NOT NULL,
  `id_client` int UNSIGNED NOT NULL,
  `quantite` int NOT NULL,
  `envoi` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_commande`),
  KEY `idx_commandes_article` (`id_art`),
  KEY `idx_commandes_client` (`id_client`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `commandes`
--

INSERT INTO `commandes` (`id_commande`, `id_art`, `id_client`, `quantite`, `envoi`) VALUES
(1, 1, 3, 9, 1),
(2, 3, 3, 3, 0),
(5, 2, 3, 1, 0),
(13, 2, 3, 1, 0),
(14, 3, 22, 2, 0),
(15, 2, 22, 6, 0);

-- --------------------------------------------------------

--
-- Structure de la table `commentaires`
--

DROP TABLE IF EXISTS `commentaires`;
CREATE TABLE IF NOT EXISTS `commentaires` (
  `id_commentaire` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_art` int NOT NULL,
  `id_user` int UNSIGNED NOT NULL,
  `note` tinyint UNSIGNED NOT NULL,
  `titre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `commentaire` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_soumission` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_commentaire`),
  KEY `idx_commentaires_art` (`id_art`),
  KEY `idx_commentaires_user` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `commentaires`
--

INSERT INTO `commentaires` (`id_commentaire`, `id_art`, `id_user`, `note`, `titre`, `commentaire`, `date_soumission`) VALUES
(9, 1, 3, 5, NULL, 'J\'aime bien', '2026-12-03 09:53:13');

-- --------------------------------------------------------

--
-- Structure de la table `commentaire_likes`
--

DROP TABLE IF EXISTS `commentaire_likes`;
CREATE TABLE IF NOT EXISTS `commentaire_likes` (
  `id_like` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_commentaire` int UNSIGNED NOT NULL,
  `id_user` int UNSIGNED NOT NULL,
  `date_like` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_like`),
  UNIQUE KEY `uniq_commentaire_like_user` (`id_commentaire`,`id_user`),
  KEY `idx_likes_user` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `commentaire_likes`
--

INSERT INTO `commentaire_likes` (`id_like`, `id_commentaire`, `id_user`, `date_like`) VALUES
(7, 9, 3, '2026-12-03 09:55:23');

-- --------------------------------------------------------

--
-- Structure de la table `questions`
--

DROP TABLE IF EXISTS `questions`;
CREATE TABLE IF NOT EXISTS `questions` (
  `id_question` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_art` int NOT NULL,
  `id_user` int UNSIGNED NOT NULL,
  `id_parent` int UNSIGNED DEFAULT NULL,
  `contenu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_soumission` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_question`),
  KEY `idx_questions_art` (`id_art`),
  KEY `idx_questions_user` (`id_user`),
  KEY `idx_questions_parent` (`id_parent`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `questions`
--

INSERT INTO `questions` (`id_question`, `id_art`, `id_user`, `id_parent`, `contenu`, `date_soumission`) VALUES
(13, 1, 3, NULL, 'la la la', '2026-12-03 09:36:18'),
(15, 1, 3, NULL, 'lo lo lo', '2026-12-03 09:37:12'),
(16, 1, 3, 15, 'li li li', '2026-12-03 09:58:24');

-- --------------------------------------------------------

--
-- Structure de la table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
CREATE TABLE IF NOT EXISTS `reservations` (
  `id_reservation` int NOT NULL AUTO_INCREMENT,
  `id_client` int UNSIGNED NOT NULL,
  `id_art` int NOT NULL,
  `quantite` int NOT NULL,
  `date_reservation` datetime NOT NULL,
  `date_expiration` datetime NOT NULL,
  `statut` enum('active','confirmee','expiree','annulee') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id_reservation`),
  KEY `idx_reservations_article_statut` (`id_art`,`statut`),
  KEY `idx_reservations_client_statut` (`id_client`,`statut`),
  KEY `idx_reservations_expiration` (`date_expiration`,`statut`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `reservations`
--

INSERT INTO `reservations` (`id_reservation`, `id_client`, `id_art`, `quantite`, `date_reservation`, `date_expiration`, `statut`) VALUES
(5, 3, 3, 1, '2026-10-12 22:28:49', '2026-10-12 20:43:49', 'expiree'),
(9, 3, 2, 1, '2026-10-12 20:36:23', '2026-10-12 20:41:23', 'expiree'),
(10, 3, 2, 1, '2026-10-12 20:52:29', '2026-10-12 21:07:29', 'expiree'),
(11, 3, 1, 8, '2026-10-14 22:37:18', '2026-10-14 22:52:18', 'expiree'),
(14, 3, 1, 2, '2026-11-08 14:08:17', '2026-11-08 14:23:25', 'expiree'),
(15, 3, 2, 1, '2026-11-12 23:22:35', '2026-11-12 23:37:35', 'confirmee'),
(17, 3, 3, 3, '2026-11-20 11:20:15', '2026-11-20 11:35:15', 'expiree'),
(22, 3, 2, 5, '2026-11-29 19:16:33', '2026-11-29 19:31:33', 'annulee'),
(23, 3, 2, 1, '2026-11-29 19:25:47', '2026-11-29 19:40:47', 'annulee'),
(24, 3, 2, 1, '2026-11-29 19:26:16', '2026-11-29 19:41:16', 'annulee'),
(25, 3, 2, 1, '2026-11-29 19:43:46', '2026-11-29 19:58:46', 'annulee'),
(26, 3, 1, 1, '2026-11-29 19:48:08', '2026-11-29 20:03:08', 'annulee'),
(27, 3, 1, 1, '2026-11-29 19:54:18', '2026-11-29 20:09:18', 'annulee'),
(28, 3, 2, 1, '2026-11-29 20:02:33', '2026-11-29 20:17:33', 'annulee'),
(29, 3, 1, 3, '2026-11-29 20:06:46', '2026-11-29 20:21:46', 'annulee'),
(30, 3, 1, 6, '2026-11-29 20:19:52', '2026-11-29 20:34:52', 'expiree'),
(31, 3, 1, 1, '2026-11-29 20:34:57', '2026-11-29 20:49:57', 'annulee'),
(32, 3, 1, 1, '2026-11-29 20:41:23', '2026-11-29 20:56:23', 'annulee'),
(33, 3, 2, 1, '2026-12-03 10:24:29', '2026-12-03 10:39:29', 'confirmee'),
(34, 3, 3, 1, '2026-12-03 10:25:38', '2026-12-03 10:40:38', 'expiree'),
(35, 22, 3, 2, '2026-12-03 10:56:39', '2026-12-03 11:11:39', 'confirmee'),
(36, 22, 2, 6, '2026-12-03 10:56:57', '2026-12-03 11:01:57', 'confirmee'),
(37, 22, 3, 1, '2026-12-03 12:11:25', '2026-12-03 12:26:25', 'expiree');

-- --------------------------------------------------------

--
-- Structure de la table `user`
--

DROP TABLE IF EXISTS `user`;
CREATE TABLE IF NOT EXISTS `user` (
  `id_user` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `adr` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `num` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mail` varchar(254) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mdp` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ID_STRIPE` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('client','admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'client',
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `mail` (`mail`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `user`
--

INSERT INTO `user` (`id_user`, `nom`, `prenom`, `adr`, `num`, `mail`, `mdp`, `ID_STRIPE`, `role`) VALUES
(3, 'tylden', 'hounsa', 'route de mende', '0745639838', 'thounsa539@gmail.com', '$2y$10$ZAxybKaUT2UTJ89ssBB2CObSqN99ae4bWG4toblsoBQPjjKNZ6QiW', 'cus_VhrNiqQgZQI5wp', 'admin'),
(22, 'toto', 'toto', 'route de mende', '5567677888987', 'toto@gmail.com', '$2y$10$S8jE8azPK85DF0e4i0gpBOagksi4Nwqu/XgkSWV4hoVjtU6HE/RR2', 'cus_Vk1hyWDHPS8EUE', 'client');

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `fk_chat_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE;

--
-- Contraintes pour la table `commandes`
--
ALTER TABLE `commandes`
  ADD CONSTRAINT `fk_commandes_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`),
  ADD CONSTRAINT `fk_commandes_client` FOREIGN KEY (`id_client`) REFERENCES `user` (`id_user`);

--
-- Contraintes pour la table `commentaires`
--
ALTER TABLE `commentaires`
  ADD CONSTRAINT `fk_commentaires_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_commentaires_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE;

--
-- Contraintes pour la table `commentaire_likes`
--
ALTER TABLE `commentaire_likes`
  ADD CONSTRAINT `fk_likes_commentaire` FOREIGN KEY (`id_commentaire`) REFERENCES `commentaires` (`id_commentaire`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_likes_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE;

--
-- Contraintes pour la table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `fk_questions_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_questions_parent` FOREIGN KEY (`id_parent`) REFERENCES `questions` (`id_question`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_questions_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE;

--
-- Contraintes pour la table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `fk_reservations_article` FOREIGN KEY (`id_art`) REFERENCES `articles` (`id_art`),
  ADD CONSTRAINT `fk_reservations_client` FOREIGN KEY (`id_client`) REFERENCES `user` (`id_user`);
SET FOREIGN_KEY_CHECKS=1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
