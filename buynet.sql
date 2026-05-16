-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 22, 2025 at 01:25 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `buynet`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`, `email`, `created_at`) VALUES
(1, 'admin', '$2y$10$Zc7KI0s9QXliU.5uvs0WOuQjGDbmFgvOt5X9jCR0O31eXsR5Gn0pe', 'admin@buynet.com', '2025-05-20 09:44:55');

-- --------------------------------------------------------

--
-- Table structure for table `advertisements`
--

CREATE TABLE `advertisements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `advertisements`
--

INSERT INTO `advertisements` (`id`, `title`, `description`, `image_url`, `product_id`, `status`, `created_at`) VALUES
(1, 'sa3d w9', 'sakjnjndjnwnwk', 'ad_682c5560b82e93.95281403_Screenshot 2025-04-23 101737.png', 23, 'active', '2025-05-20 10:11:44'),
(2, 'opjkm3opejm', 'opkpodkopop', 'ad_682c558f42c3c3.15359538_Screenshot 2025-04-14 191823.png', 16, 'active', '2025-05-20 10:12:31');

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `parent_id`, `created_at`) VALUES
(1, 'TECHNOLOGIE', NULL, NULL, '2025-05-20 09:44:55'),
(2, 'MODE', NULL, NULL, '2025-05-20 09:44:55'),
(3, 'MAISON', NULL, NULL, '2025-05-20 09:44:55'),
(4, 'SPORT', NULL, NULL, '2025-05-20 09:44:55'),
(5, 'Telephones mobiles', NULL, 1, '2025-05-20 09:44:55'),
(6, 'Ordinateurs portables', NULL, 1, '2025-05-20 09:44:55'),
(7, 'Tablettes', NULL, 1, '2025-05-20 09:44:55'),
(8, 'Ecouteurs', NULL, 1, '2025-05-20 09:44:55'),
(9, 'Vetements pour hommes', NULL, 2, '2025-05-20 09:44:55'),
(10, 'Vetements pour femmes', NULL, 2, '2025-05-20 09:44:55'),
(11, 'Chaussures', NULL, 2, '2025-05-20 09:44:55'),
(12, 'Accessoires', NULL, 2, '2025-05-20 09:44:55'),
(13, 'Bijoux', NULL, 2, '2025-05-20 09:44:55'),
(14, 'Appareils de cuisine', NULL, 3, '2025-05-20 09:44:55'),
(15, 'Decoration', NULL, 3, '2025-05-20 09:44:55'),
(16, 'Eclairage', NULL, 3, '2025-05-20 09:44:55'),
(17, 'Vetements de sport', NULL, 4, '2025-05-20 09:44:55'),
(18, 'Equipement de fitness', NULL, 4, '2025-05-20 09:44:55'),
(19, 'Accessoires', NULL, 4, '2025-05-20 09:44:55'),
(20, 'Cyclisme', NULL, 4, '2025-05-20 09:44:55');

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','suspended') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`id`, `first_name`, `last_name`, `email`, `password`, `address`, `city`, `phone`, `status`, `created_at`) VALUES
(1, 'salah', 'regbi', 'salah@gmail.com', '$2y$10$P5cmpSn4W4Mv6iCZcJhbje3FKBxOKSnJGbp9yLkPdzAbXPLl.hag.', NULL, NULL, '0624431948', 'active', '2025-05-20 10:09:59');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_type` enum('admin','client','seller') NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('seller_approval','product_approval','seller_confirmed','product_confirmed') NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `status` enum('pending','active','inactive') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `seller_id`, `category_id`, `name`, `description`, `price`, `stock`, `status`, `created_at`) VALUES
(13, 1, 5, 'iPhone 13 Pro', 'Le dernier iPhone avec un appareil photo professionnel et un écran Super Retina XDR.', 6999.99, 50, 'active', '2025-05-20 10:04:46'),
(14, 1, 6, 'MacBook Pro M1', 'Ordinateur portable puissant avec puce M1, parfait pour les professionnels.', 12299.99, 30, 'active', '2025-05-20 10:04:46'),
(15, 1, 7, 'iPad Air', 'Tablette polyvalente avec écran Retina et support Apple Pencil.', 3999.99, 40, 'active', '2025-05-20 10:04:46'),
(16, 1, 9, 'Chemise Slim Fit', 'Chemise élégante en coton pour homme, coupe slim fit.', 299.99, 100, 'active', '2025-05-20 10:04:46'),
(17, 1, 10, 'Robe d\'été', 'Robe légère et élégante, parfaite pour l\'été.', 399.99, 75, 'active', '2025-05-20 10:04:46'),
(18, 1, 11, 'Baskets Nike Air Max', 'Baskets confortables avec amorti Air Max.', 1029.99, 60, 'active', '2025-05-20 10:04:46'),
(19, 1, 14, 'Robot Mixeur', 'Robot de cuisine multifonction avec 6 lames.', 199.99, 25, 'active', '2025-05-20 10:04:46'),
(20, 1, 15, 'Tableau Décoratif', 'Tableau moderne pour la décoration intérieure.', 799.99, 20, 'active', '2025-05-20 10:04:46'),
(21, 1, 16, 'Lampe LED Design', 'Lampe LED moderne avec contrôle de luminosité.', 199.99, 45, 'active', '2025-05-20 10:04:46'),
(22, 1, 17, 'T-shirt de Sport', 'T-shirt respirant pour le sport.', 119.99, 80, 'active', '2025-05-20 10:04:46'),
(23, 1, 18, 'Dumbbells Set', 'Set d\'haltères ajustables pour le fitness.', 379.99, 35, 'active', '2025-05-20 10:04:46'),
(24, 1, 20, 'Vélo de Course', 'Vélo de course léger et performant.', 4099.99, 15, 'active', '2025-05-20 10:04:46');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `image_url`, `is_primary`, `created_at`) VALUES
(33, 13, 'prod_682ee850b06d95.41746813_swappie-iphone-13-pro-silver.avif', 1, '2025-05-22 09:03:12'),
(34, 13, 'prod_682ee850b1ab98.63964440_images.jfif', 0, '2025-05-22 09:03:12'),
(35, 13, 'prod_682ee850b28487.52880119_Apple_iPhone-13-Pro_Colors_09142021_big.jpg.large.jpg', 0, '2025-05-22 09:03:12'),
(36, 14, 'prod_682ee924985c28.17589719_download (2).jfif', 1, '2025-05-22 09:06:44'),
(37, 14, 'prod_682ee92499b143.22016322_download (1).jfif', 0, '2025-05-22 09:06:44'),
(38, 14, 'prod_682ee9249a79c5.89925350_download.jfif', 0, '2025-05-22 09:06:44'),
(39, 15, 'prod_682ee981766e07.64460474_download (4).jfif', 1, '2025-05-22 09:08:17'),
(40, 15, 'prod_682ee9817853a3.28054948_images (1).jfif', 0, '2025-05-22 09:08:17'),
(41, 15, 'prod_682ee981791d72.77455096_download (3).jfif', 0, '2025-05-22 09:08:17'),
(42, 16, 'prod_682ee9c7ebf863.96905528_download (6).jfif', 1, '2025-05-22 09:09:27'),
(43, 16, 'prod_682ee9c7ed76f8.56766123_download (5).jfif', 0, '2025-05-22 09:09:27'),
(44, 17, 'prod_682ee9f7752570.51953913_download (7).jfif', 1, '2025-05-22 09:10:15'),
(45, 17, 'prod_682ee9f776c2c4.88960360_images (2).jfif', 0, '2025-05-22 09:10:15'),
(46, 18, 'prod_682eea0f3c8713.27191423_download (8).jfif', 1, '2025-05-22 09:10:39'),
(47, 18, 'prod_682eea0f3e5592.27901103_images (3).jfif', 0, '2025-05-22 09:10:39'),
(48, 19, 'prod_682eea26289236.45124435_download (9).jfif', 1, '2025-05-22 09:11:02'),
(49, 19, 'prod_682eea2629e140.33038265_images (4).jfif', 0, '2025-05-22 09:11:02'),
(50, 20, 'prod_682eea3d341780.42656558_download (10).jfif', 1, '2025-05-22 09:11:25'),
(51, 20, 'prod_682eea3d3545c7.94529697_images (5).jfif', 0, '2025-05-22 09:11:25'),
(52, 21, 'prod_682eea60cde140.73526784_lampadaire-led-ultra-design-126-cm-cascada.jpg', 1, '2025-05-22 09:12:00'),
(53, 21, 'prod_682eea60cf07e0.02058117_images (6).jfif', 0, '2025-05-22 09:12:00'),
(54, 22, 'prod_682eea75b4bd41.47174591_images (7).jfif', 1, '2025-05-22 09:12:21'),
(55, 22, 'prod_682eea75b71eb2.13392878_download (12).jfif', 0, '2025-05-22 09:12:21'),
(56, 22, 'prod_682eea75b84049.30599735_download (11).jfif', 0, '2025-05-22 09:12:21'),
(57, 23, 'prod_682eea899ed907.78677774_download (13).jfif', 1, '2025-05-22 09:12:41'),
(58, 23, 'prod_682eea89a0d370.00688855_images (9).jfif', 0, '2025-05-22 09:12:41'),
(59, 23, 'prod_682eea89a1d1e1.98778018_images (8).jfif', 0, '2025-05-22 09:12:41'),
(60, 24, 'prod_682eea9d99b625.91881597_download (14).jfif', 1, '2025-05-22 09:13:01'),
(61, 24, 'prod_682eea9d9bbca2.58316270_images (10).jfif', 0, '2025-05-22 09:13:01');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sellers`
--

CREATE TABLE `sellers` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `shop_name` varchar(100) NOT NULL,
  `shop_description` text DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','suspended') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_document1` varchar(255) DEFAULT NULL,
  `id_document2` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sellers`
--

INSERT INTO `sellers` (`id`, `first_name`, `last_name`, `email`, `password`, `shop_name`, `shop_description`, `address`, `city`, `phone`, `status`, `created_at`, `id_document1`, `id_document2`) VALUES
(1, 'salah', 'regbi', 'salah@gmail.com', '$2y$10$WpQIN9FOva/zALmxE.1VQuA4urnDcjOVBZu2oApgdOGudiA.B2/0q', 'salah shop', 'Notre boutique est un espace polyvalent où vous pouvez trouver de tout !', 'meknes naim', 'meknes', '0624431948', 'active', '2025-05-20 10:03:23', '682c536b44149_Screenshot 2025-04-11 191743.png', '682c536b44307_Screenshot 2025-04-11 192419.png'),
(3, 'test', 'test', 'test@gmail.com', '$2y$10$BM4iNAKeCPSltGYCzdqPS.Y3YOtmd6nbKNbOJVxr5mis1XKQYI1TG', 'test', 'test', 'test', 'test', '0903932927', 'active', '2025-05-21 17:44:24', '682e10f8c292a_Screenshot 2025-04-17 212526.png', '682e10f8c2bb4_Screenshot 2025-04-23 101737.png');

-- --------------------------------------------------------

--
-- Table structure for table `wishlists`
--

CREATE TABLE `wishlists` (
  `id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `advertisements`
--
ALTER TABLE `advertisements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `seller_id` (`seller_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `sellers`
--
ALTER TABLE `sellers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD PRIMARY KEY (`id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `advertisements`
--
ALTER TABLE `advertisements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sellers`
--
ALTER TABLE `sellers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `wishlists`
--
ALTER TABLE `wishlists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `advertisements`
--
ALTER TABLE `advertisements`
  ADD CONSTRAINT `advertisements_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `carts_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `sellers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD CONSTRAINT `wishlists_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlists_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
