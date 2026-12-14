-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 14, 2026 at 07:17 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `peakgear`
--

-- --------------------------------------------------------

--
-- Table structure for table `equipment_items`
--

CREATE TABLE `equipment_items` (
  `id` bigint UNSIGNED NOT NULL,
  `item_code` varchar(30) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` enum('Camping Tents','Hiking Backpacks','Sleeping Equipment','Trekking Poles','Cooking Equipment','Lighting Equipment','Outdoor Accessories','Safety Equipment') NOT NULL,
  `description` text,
  `image` varchar(255) DEFAULT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `total_stock` int UNSIGNED NOT NULL DEFAULT '0',
  `company_hold_stock` int UNSIGNED NOT NULL DEFAULT '0',
  `damaged_stock` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Dumping data for table `equipment_items`
--

INSERT INTO `equipment_items` (`id`, `item_code`, `name`, `category`, `description`, `image`, `daily_rate`, `total_stock`, `company_hold_stock`, `damaged_stock`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'PG-TENT-001', '2-Person Camping Tent', 'Camping Tents', 'Lightweight waterproof tent suitable for two campers.', NULL, 25.00, 15, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(2, 'PG-TENT-002', '4-Person Family Tent', 'Camping Tents', 'Spacious camping tent with ventilation and rain protection.', NULL, 45.00, 10, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(3, 'PG-TENT-003', '6-Person Family Tent', 'Camping Tents', 'Large family tent suitable for group camping trips.', NULL, 65.00, 5, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(4, 'PG-BAG-001', '30L Day Hiking Backpack', 'Hiking Backpacks', 'Compact hiking backpack with adjustable shoulder straps.', NULL, 12.00, 20, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(5, 'PG-BAG-002', '50L Trekking Backpack', 'Hiking Backpacks', 'Multi-compartment backpack suitable for overnight trekking.', NULL, 20.00, 12, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(6, 'PG-BAG-003', '70L Expedition Backpack', 'Hiking Backpacks', 'High-capacity backpack for extended outdoor expeditions.', NULL, 30.00, 8, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(7, 'PG-SLEEP-001', 'Lightweight Sleeping Bag', 'Sleeping Equipment', 'Comfortable and portable sleeping bag for outdoor camping.', NULL, 10.00, 20, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(8, 'PG-SLEEP-002', 'Inflatable Sleeping Mat', 'Sleeping Equipment', 'Compact inflatable mat providing cushioning and insulation.', NULL, 12.00, 15, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(9, 'PG-SLEEP-003', 'Camping Air Mattress', 'Sleeping Equipment', 'Inflatable air mattress for comfortable overnight camping.', NULL, 18.00, 10, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(10, 'PG-POLE-001', 'Adjustable Aluminium Trekking Poles', 'Trekking Poles', 'Adjustable aluminium poles for stability during hiking.', NULL, 8.00, 20, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(11, 'PG-POLE-002', 'Carbon Fibre Trekking Poles', 'Trekking Poles', 'Lightweight trekking poles designed for longer hikes.', NULL, 15.00, 10, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(12, 'PG-POLE-003', 'Foldable Trekking Poles', 'Trekking Poles', 'Compact folding trekking poles for convenient transportation.', NULL, 12.00, 12, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(13, 'PG-COOK-001', 'Portable Camping Stove', 'Cooking Equipment', 'Compact camping stove for outdoor meal preparation. Fuel excluded.', NULL, 15.00, 10, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(14, 'PG-COOK-002', 'Camping Cookware Set', 'Cooking Equipment', 'Portable cookware set containing pots, pans and utensils.', NULL, 12.00, 15, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(15, 'PG-COOK-003', 'Portable Camping Grill', 'Cooking Equipment', 'Portable outdoor grill suitable for group camping meals.', NULL, 25.00, 6, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(16, 'PG-LIGHT-001', 'Rechargeable LED Headlamp', 'Lighting Equipment', 'Hands-free rechargeable headlamp for hiking and camping.', NULL, 8.00, 25, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(17, 'PG-LIGHT-002', 'Rechargeable Camping Lantern', 'Lighting Equipment', 'Portable LED lantern with adjustable brightness settings.', NULL, 10.00, 15, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(18, 'PG-LIGHT-003', 'Outdoor LED Flashlight', 'Lighting Equipment', 'Compact flashlight suitable for outdoor nighttime activities.', NULL, 6.00, 20, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(19, 'PG-ACC-001', 'Foldable Camping Chair', 'Outdoor Accessories', 'Portable folding chair for relaxing at campsites.', NULL, 10.00, 20, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(20, 'PG-ACC-002', 'Portable Camping Table', 'Outdoor Accessories', 'Lightweight folding table suitable for outdoor dining.', NULL, 15.00, 10, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(21, 'PG-ACC-003', 'Waterproof Dry Bag 20L', 'Outdoor Accessories', 'Waterproof storage bag for protecting personal belongings.', NULL, 5.00, 20, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(22, 'PG-SAFE-001', 'Outdoor First Aid Kit', 'Safety Equipment', 'Portable first aid kit containing basic emergency supplies.', NULL, 10.00, 15, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(23, 'PG-SAFE-002', 'Emergency Survival Kit', 'Safety Equipment', 'Compact emergency kit containing essential survival accessories.', NULL, 12.00, 10, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59'),
(24, 'PG-SAFE-003', 'Compass and Navigation Kit', 'Safety Equipment', 'Outdoor navigation kit for basic route finding.', NULL, 8.00, 12, 0, 0, 1, '2026-12-14 07:11:59', '2026-12-14 07:11:59');

-- --------------------------------------------------------

--
-- Table structure for table `rentals`
--

CREATE TABLE `rentals` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `collected_by` bigint UNSIGNED DEFAULT NULL,
  `returned_by` bigint UNSIGNED DEFAULT NULL,
  `rental_code` varchar(30) NOT NULL,
  `pickup_date` date NOT NULL,
  `return_due_date` date NOT NULL,
  `actual_pickup_date` datetime DEFAULT NULL,
  `actual_return_date` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `rental_days` int UNSIGNED GENERATED ALWAYS AS (greatest(1,(to_days(`return_due_date`) - to_days(`pickup_date`)))) STORED,
  `total_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('confirmed','picked_up','returned','cancelled') NOT NULL DEFAULT 'confirmed',
  `remarks` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `rental_items`
--

CREATE TABLE `rental_items` (
  `id` bigint UNSIGNED NOT NULL,
  `rental_id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `returned_qty` int UNSIGNED NOT NULL DEFAULT '0',
  `damaged_qty` int UNSIGNED NOT NULL DEFAULT '0',
  `inspection_notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `stock_adjustments`
--

CREATE TABLE `stock_adjustments` (
  `id` bigint UNSIGNED NOT NULL,
  `equipment_id` bigint UNSIGNED NOT NULL,
  `admin_id` bigint UNSIGNED NOT NULL,
  `adjustment_type` enum('stock_in','stock_out','company_hold','company_release','damaged','repaired') NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `reason` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `emergency_contact` varchar(20) DEFAULT NULL,
  `role` enum('hiker','admin') NOT NULL DEFAULT 'hiker',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `equipment_items`
--
ALTER TABLE `equipment_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `item_code` (`item_code`),
  ADD KEY `idx_equipment_name` (`name`),
  ADD KEY `idx_equipment_category` (`category`),
  ADD KEY `idx_equipment_active` (`is_active`);

--
-- Indexes for table `rentals`
--
ALTER TABLE `rentals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `rental_code` (`rental_code`),
  ADD KEY `fk_rentals_collected_by` (`collected_by`),
  ADD KEY `fk_rentals_returned_by` (`returned_by`),
  ADD KEY `idx_rental_status` (`status`),
  ADD KEY `idx_rental_dates` (`pickup_date`,`return_due_date`),
  ADD KEY `idx_rental_user` (`user_id`);

--
-- Indexes for table `rental_items`
--
ALTER TABLE `rental_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rental_equipment` (`rental_id`,`equipment_id`),
  ADD KEY `idx_rental_item_equipment` (`equipment_id`);

--
-- Indexes for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_stock_admin` (`admin_id`),
  ADD KEY `idx_adjustment_type` (`adjustment_type`),
  ADD KEY `idx_adjustment_date` (`created_at`),
  ADD KEY `idx_adjustment_equipment` (`equipment_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `equipment_items`
--
ALTER TABLE `equipment_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rentals`
--
ALTER TABLE `rentals`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rental_items`
--
ALTER TABLE `rental_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `rentals`
--
ALTER TABLE `rentals`
  ADD CONSTRAINT `fk_rentals_collected_by` FOREIGN KEY (`collected_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rentals_returned_by` FOREIGN KEY (`returned_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rentals_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `rental_items`
--
ALTER TABLE `rental_items`
  ADD CONSTRAINT `fk_rental_items_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment_items` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rental_items_rental` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  ADD CONSTRAINT `fk_stock_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_stock_equipment` FOREIGN KEY (`equipment_id`) REFERENCES `equipment_items` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
