-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Nov 15, 2026 at 08:09 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `creavables_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`) VALUES
(3, 'Brownies'),
(1, 'Cakes'),
(6, 'Cheesecakes'),
(12, 'Chocolate Collection'),
(11, 'Chocolate-Coated & Stuffed Dates and Dry Fruits'),
(4, 'Cookies'),
(2, 'Cupcakes'),
(9, 'Dessert Boxes'),
(5, 'Donuts'),
(8, 'Ice Cream'),
(7, 'Pastries'),
(10, 'Special Combos');

-- --------------------------------------------------------

--
-- Table structure for table `contact messages`
--

CREATE TABLE `contact messages` (
  `message_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `subject` varchar(180) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact messages`
--

INSERT INTO `contact messages` (`message_id`, `name`, `email`, `subject`, `message`, `created_at`, `phone`, `is_read`) VALUES
(1, 'Test User', 'test@example.com', 'Database Test', 'Testing contact form database integration', '2026-11-10 16:34:25', NULL, 0),
(2, 'Muhammad Shami', 'muhammadshami555@gmail.com', 'Database Test', 'Amazing dessert', '2026-11-10 17:04:48', NULL, 0),
(3, 'Muhammad Shami', 'muhammadshami555@gmail.com', 'Database Test', 'fvvvtvrbyb', '2026-11-13 12:23:37', NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `message_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `subject` varchar(180) NOT NULL,
  `message` text NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`message_id`, `name`, `email`, `subject`, `message`, `phone`, `is_read`, `created_at`) VALUES
(1, 'Test User', 'test@example.com', 'Database Test', 'Testing contact form database integration', NULL, 0, '2026-11-10 16:34:25'),
(2, 'Muhammad Shami', 'muhammadshami555@gmail.com', 'Database Test', 'Amazing dessert', NULL, 0, '2026-11-10 17:04:48'),
(3, 'Muhammad Shami', 'muhammadshami555@gmail.com', 'Database Test', 'fvvvtvrbyb', NULL, 0, '2026-11-13 12:23:37'),
(4, 'Muhammad Shami', 'muhammadshami555@gmail.com', 'Database Test', 'Amazing products', NULL, 0, '2026-11-14 20:33:52');

-- --------------------------------------------------------

--
-- Table structure for table `custom_cake_requests`
--

CREATE TABLE `custom_cake_requests` (
  `request_id` bigint(20) UNSIGNED NOT NULL,
  `token` char(36) NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `customer_name` varchar(120) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `delivery_address` text NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `flavour` varchar(100) NOT NULL,
  `size` varchar(50) NOT NULL,
  `design_description` text NOT NULL,
  `cake_message` varchar(150) DEFAULT NULL,
  `reference_image` varchar(255) DEFAULT NULL,
  `special_instructions` text DEFAULT NULL,
  `preferred_date` date DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'New',
  `admin_notes` text DEFAULT NULL,
  `final_price` decimal(10,2) DEFAULT NULL,
  `advance_amount` decimal(10,2) DEFAULT NULL,
  `advance_received` tinyint(1) NOT NULL DEFAULT 0,
  `balance_received` tinyint(1) NOT NULL DEFAULT 0,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `custom_cake_requests`
--

INSERT INTO `custom_cake_requests` (`request_id`, `token`, `user_id`, `customer_name`, `phone`, `email`, `delivery_address`, `city`, `flavour`, `size`, `design_description`, `cake_message`, `reference_image`, `special_instructions`, `preferred_date`, `status`, `admin_notes`, `final_price`, `advance_amount`, `advance_received`, `balance_received`, `order_id`, `created_at`, `updated_at`) VALUES
(1, '7810026c-b208-4f69-b90f-9a37111ae784', 4, 'Muhammad Shami', '0300-123456', 'muhammadshami555@gmail.com', 'Askari 11', 'Rawalpindi', 'Vanilla', '2 LB', 'Round and juicy', NULL, NULL, NULL, NULL, 'New', NULL, NULL, NULL, 0, 0, NULL, '2026-11-14 20:38:00', '2026-11-14 20:38:00');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_11_09_000001_create_craveables_tables', 1),
(2, '2026_11_12_000002_add_remember_token_to_users_table', 2),
(3, '2026_11_12_195409_create_product_options_and_order_rules_tables', 3),
(4, '2026_11_13_165700_create_custom_cake_requests_table', 3),
(5, '2026_11_14_022701_add_balance_received_to_custom_cake_requests_table', 3),
(6, '2026_11_14_045852_add_member5_admin_columns_to_existing_tables', 3),
(7, '2026_11_15_000001_repair_product_option_tables', 4),
(8, '2026_11_15_000002_repair_legacy_order_and_message_tables', 5);

-- --------------------------------------------------------

--
-- Table structure for table `order details`
--

CREATE TABLE `order details` (
  `detail_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order details`
--

INSERT INTO `order details` (`detail_id`, `order_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 3, 1, 1900.00, 1900.00),
(2, 2, 3, 3, 1900.00, 5700.00),
(3, 3, 3, 1, 1900.00, 1900.00);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `customer_name` varchar(120) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` varchar(40) NOT NULL DEFAULT 'Cash on Delivery',
  `status` enum('Pending','Confirmed','Preparing','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
  `order_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `customer_name`, `phone`, `address`, `city`, `instructions`, `total`, `payment_method`, `status`, `order_date`) VALUES
(1, 2, 'Test Customer', '03001234567', 'House 123, Commercial Market, Rawalpindi', 'Rawalpindi', NULL, 1900.00, 'Cash on Delivery', 'Confirmed', '2026-11-12 16:00:34'),
(2, 3, 'cvv', '0300-123456', 'frfrrvrvrv', 'Rawalpindi', NULL, 5700.00, 'Cash on Delivery', 'Pending', '2026-11-13 12:22:47'),
(3, NULL, 'Shami', '03001234567', 'rawalpindi cantt', 'Rawalpindi', NULL, 1900.00, 'Cash on Delivery', 'Pending', '2026-11-14 18:20:43'),
(6, NULL, 'Muhammad Shami', '03001234567', 'Askari 11', 'Rawalpindi', NULL, 2400.00, 'Cash on Delivery', 'Pending', '2026-11-14 20:32:19'),
(7, 4, 'Haider', '0300-123456', 'Westridge', 'Rawalpindi', NULL, 3900.00, 'Cash on Delivery', 'Pending', '2026-11-14 20:36:44'),
(8, 4, 'Subhan', '03001234567', 'g6', 'Islamabad', NULL, 2400.00, 'Cash on Delivery', 'Pending', '2026-11-14 20:39:26'),
(9, 1, 'Muhammad Shami', '03001234567', 'Askari 11', 'Rawalpindi', NULL, 250.00, 'Cash on Delivery', 'Pending', '2026-11-14 21:20:28');

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `detail_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`detail_id`, `order_id`, `product_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 1, 3, 1, 1900.00, 1900.00),
(2, 2, 3, 3, 1900.00, 5700.00),
(3, 3, 3, 1, 1900.00, 1900.00),
(4, 6, 4, 2, 1200.00, 2400.00),
(5, 7, 6, 3, 1300.00, 3900.00),
(6, 8, 4, 2, 1200.00, 2400.00),
(7, 9, 20, 1, 250.00, 250.00);

-- --------------------------------------------------------

--
-- Table structure for table `productoptions`
--

CREATE TABLE `productoptions` (
  `option_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `option_name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `productorderrules`
--

CREATE TABLE `productorderrules` (
  `rule_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `minimum_quantity` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `name`, `description`, `price`, `image`, `created_at`, `stock`) VALUES
(3, 1, 'Chocolate Fudge Cake', 'Rich chocolate fudge cake, freshly made with love.', 1900.00, NULL, '2026-11-12 15:42:15', 0),
(4, 1, 'Red Velvet Cake', 'Freshly prepared with love by Creavables.', 1200.00, NULL, '2026-11-14 19:46:03', 0),
(5, 1, 'Vanilla Dream Cake', 'Freshly prepared with love by Creavables.', 1100.00, NULL, '2026-11-14 19:46:03', 0),
(6, 1, 'Black Forest Cake', 'Freshly prepared with love by Creavables.', 1300.00, NULL, '2026-11-14 19:46:03', 0),
(7, 1, 'Lotus Biscoff Cake', 'Freshly prepared with love by Creavables.', 1500.00, NULL, '2026-11-14 19:46:03', 0),
(8, 1, 'Pistachio Cake', 'Freshly prepared with love by Creavables.', 1600.00, NULL, '2026-11-14 19:46:03', 0),
(9, 1, 'Customized Cake', 'Freshly prepared with love by Creavables.', 1500.00, NULL, '2026-11-14 19:46:03', 0),
(10, 1, 'Sugar-Free Cake (Stevia)', 'Freshly prepared with love by Creavables.', 1400.00, NULL, '2026-11-14 19:46:03', 0),
(11, 1, 'Coconut Base Cake - Chocolate', 'Freshly prepared with love by Creavables.', 1400.00, NULL, '2026-11-14 19:46:03', 0),
(12, 1, 'Coconut Base Cake - Vanilla', 'Freshly prepared with love by Creavables.', 1300.00, NULL, '2026-11-14 19:46:03', 0),
(13, 1, 'Coconut Base Cake - Strawberry', 'Freshly prepared with love by Creavables.', 1400.00, NULL, '2026-11-14 19:46:03', 0),
(14, 2, 'Chocolate Swirl Cupcake', 'Freshly prepared with love by Creavables.', 270.00, NULL, '2026-11-14 19:46:03', 0),
(15, 2, 'Red Velvet Cupcake', 'Freshly prepared with love by Creavables.', 270.00, NULL, '2026-11-14 19:46:03', 0),
(16, 2, 'Vanilla Sprinkle Cupcake', 'Freshly prepared with love by Creavables.', 250.00, NULL, '2026-11-14 19:46:03', 0),
(17, 2, 'Oreo Cupcake', 'Freshly prepared with love by Creavables.', 270.00, NULL, '2026-11-14 19:46:03', 0),
(18, 2, 'Lotus Biscoff Cupcake', 'Freshly prepared with love by Creavables.', 300.00, NULL, '2026-11-14 19:46:03', 0),
(19, 2, 'Strawberry Cupcake', 'Freshly prepared with love by Creavables.', 270.00, NULL, '2026-11-14 19:46:03', 0),
(20, 3, 'Classic Chocolate Brownie', 'Freshly prepared with love by Creavables.', 250.00, NULL, '2026-11-14 19:46:03', 0),
(21, 3, 'Walnut Brownie', 'Freshly prepared with love by Creavables.', 275.00, NULL, '2026-11-14 19:46:03', 0),
(22, 3, 'Oreo Brownie', 'Freshly prepared with love by Creavables.', 275.00, NULL, '2026-11-14 19:46:03', 0),
(23, 3, 'Fudge Brownie', 'Freshly prepared with love by Creavables.', 275.00, NULL, '2026-11-14 19:46:03', 0),
(24, 3, 'Triple Chocolate Brownie', 'Freshly prepared with love by Creavables.', 300.00, NULL, '2026-11-14 19:46:03', 0),
(25, 3, 'Lotus Brownie', 'Freshly prepared with love by Creavables.', 300.00, NULL, '2026-11-14 19:46:03', 0),
(26, 3, 'Mixed Dry Fruit Brownie', 'Freshly prepared with love by Creavables.', 300.00, NULL, '2026-11-14 19:46:03', 0),
(27, 3, 'Sugar-Free Brownie (Stevia)', 'Freshly prepared with love by Creavables.', 300.00, NULL, '2026-11-14 19:46:03', 0),
(28, 4, 'Chocolate Chip Cookies', 'Freshly prepared with love by Creavables.', 300.00, NULL, '2026-11-14 19:46:03', 0),
(29, 4, 'Double Chocolate Cookies', 'Freshly prepared with love by Creavables.', 350.00, NULL, '2026-11-14 19:46:03', 0),
(30, 4, 'Nutty Cookies', 'Freshly prepared with love by Creavables.', 350.00, NULL, '2026-11-14 19:46:03', 0),
(31, 4, 'Red Velvet Cookies', 'Freshly prepared with love by Creavables.', 350.00, NULL, '2026-11-14 19:46:03', 0),
(32, 4, 'Butter Cookies', 'Freshly prepared with love by Creavables.', 300.00, NULL, '2026-11-14 19:46:03', 0),
(33, 4, 'Pistachio Cookies', 'Freshly prepared with love by Creavables.', 370.00, NULL, '2026-11-14 19:46:03', 0),
(34, 6, 'New York Cheesecake', 'Coming Soon - This cheesecake will be available soon.', 450.00, NULL, '2026-11-14 19:46:03', 0),
(35, 6, 'Blueberry Cheesecake', 'Coming Soon - This cheesecake will be available soon.', 450.00, NULL, '2026-11-14 19:46:03', 0),
(36, 6, 'Lotus Biscoff Cheesecake', 'Coming Soon - This cheesecake will be available soon.', 450.00, NULL, '2026-11-14 19:46:03', 0),
(37, 7, 'Chocolate Pastry', 'Freshly prepared with love by Creavables.', 300.00, NULL, '2026-11-14 19:46:03', 0),
(38, 7, 'Pineapple Pastry', 'Freshly prepared with love by Creavables.', 250.00, NULL, '2026-11-14 19:46:03', 0),
(39, 9, 'Chocolate Lover Box', 'Freshly prepared with love by Creavables.', 1200.00, NULL, '2026-11-14 19:46:03', 0),
(40, 9, 'Mini Dessert Box', 'Freshly prepared with love by Creavables.', 800.00, NULL, '2026-11-14 19:46:03', 0),
(41, 9, 'Celebration Dessert Box', 'Freshly prepared with love by Creavables.', 1800.00, NULL, '2026-11-14 19:46:03', 0),
(42, 9, 'Brownie Box', 'Freshly prepared with love by Creavables.', 1000.00, NULL, '2026-11-14 19:46:03', 0),
(43, 9, 'Cookie Box', 'Freshly prepared with love by Creavables.', 1000.00, NULL, '2026-11-14 19:46:03', 0),
(44, 9, 'Mixed Dessert Box', 'Freshly prepared with love by Creavables.', 1500.00, NULL, '2026-11-14 19:46:03', 0),
(45, 10, 'Sweet Duo Combo', 'Freshly prepared with love by Creavables.', 900.00, NULL, '2026-11-14 19:46:03', 0),
(46, 10, 'Chocolate Party Combo', 'Freshly prepared with love by Creavables.', 1800.00, NULL, '2026-11-14 19:46:03', 0),
(47, 10, 'Family Dessert Combo', 'Freshly prepared with love by Creavables.', 2500.00, NULL, '2026-11-14 19:46:03', 0),
(48, 10, 'Cake and Cupcake Combo', 'Freshly prepared with love by Creavables.', 1800.00, NULL, '2026-11-14 19:46:03', 0),
(49, 10, 'Brownie and Cookie Combo', 'Freshly prepared with love by Creavables.', 1200.00, NULL, '2026-11-14 19:46:03', 0),
(50, 10, 'Premium Dessert Combo', 'Freshly prepared with love by Creavables.', 2500.00, NULL, '2026-11-14 19:46:03', 0),
(51, 11, 'Milk Chocolate Dates', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(52, 11, 'Dark Chocolate Dates', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(53, 11, 'White Chocolate Dates', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(54, 11, 'Chocolate-Coated Almonds', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(55, 11, 'Chocolate-Coated Cashews', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(56, 11, 'Chocolate-Coated Pistachios', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(57, 11, 'Chocolate-Coated Walnuts', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(58, 11, 'Chocolate-Coated Raisins', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(59, 11, 'Mixed Chocolate-Coated Dates and Nuts', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(60, 12, 'Milk Chocolate', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(61, 12, 'Dark Chocolate', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(62, 12, 'White Chocolate', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(63, 12, 'Hazelnut Chocolate', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0),
(64, 12, 'Caramel Chocolate', 'Freshly prepared with love by Creavables.', 100.00, NULL, '2026-11-14 19:46:03', 0);

-- --------------------------------------------------------

--
-- Table structure for table `product_options`
--

CREATE TABLE `product_options` (
  `option_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `option_name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_options`
--

INSERT INTO `product_options` (`option_id`, `product_id`, `option_name`, `price`, `is_available`) VALUES
(1, 3, '1 LB', 1200.00, 1),
(2, 3, '2 LB', 2200.00, 1),
(3, 3, '3 LB', 3200.00, 1),
(4, 4, '1 LB', 1200.00, 1),
(5, 4, '2 LB', 2200.00, 1),
(6, 4, '3 LB', 3200.00, 1),
(7, 5, '1 LB', 1200.00, 1),
(8, 5, '2 LB', 2200.00, 1),
(9, 5, '3 LB', 3200.00, 1),
(10, 6, '1 LB', 1200.00, 1),
(11, 6, '2 LB', 2200.00, 1),
(12, 6, '3 LB', 3200.00, 1),
(13, 7, '1 LB', 1200.00, 1),
(14, 7, '2 LB', 2200.00, 1),
(15, 7, '3 LB', 3200.00, 1),
(16, 8, '1 LB', 1200.00, 1),
(17, 8, '2 LB', 2200.00, 1),
(18, 8, '3 LB', 3200.00, 1),
(19, 9, '1 LB', 1200.00, 1),
(20, 9, '2 LB', 2200.00, 1),
(21, 9, '3 LB', 3200.00, 1),
(22, 10, '1 LB', 1200.00, 1),
(23, 10, '2 LB', 2200.00, 1),
(24, 10, '3 LB', 3200.00, 1),
(25, 11, '1 LB', 1200.00, 1),
(26, 11, '2 LB', 2200.00, 1),
(27, 11, '3 LB', 3200.00, 1),
(28, 12, '1 LB', 1200.00, 1),
(29, 12, '2 LB', 2200.00, 1),
(30, 12, '3 LB', 3200.00, 1),
(31, 13, '1 LB', 1200.00, 1),
(32, 13, '2 LB', 2200.00, 1),
(33, 13, '3 LB', 3200.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `product_order_rules`
--

CREATE TABLE `product_order_rules` (
  `rule_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `minimum_quantity` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_order_rules`
--

INSERT INTO `product_order_rules` (`rule_id`, `category_id`, `minimum_quantity`) VALUES
(1, 11, 12),
(2, 12, 12);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `phone`, `password`, `role`, `remember_token`, `created_at`) VALUES
(1, 'Creavables Admin', 'admin@creavables.test', NULL, '$2y$12$EJhTdBPZFneLmuDv4m3/5eeeiJzWol8hQBxZ3N.GWQZJmKDtsqqJ.', 'admin', NULL, '2026-11-12 13:31:17'),
(2, 'Customer test', 'testing@creavables.test', '03001234567', '$2y$12$zHNWSIxOSXwODBMghYd3TOxJ3T0itcQft6Pa76cRZDwSOwQDTgW6u', 'customer', NULL, '2026-11-12 18:36:37'),
(3, 'XYZ', 'xyz@gmail.com', '0300-123456', '$2y$12$UZ5jTWWI4pPxw7m91GOhXewwksZZglVf.Di4kLJtMhsroDQT3SfXK', 'customer', NULL, '2026-11-13 12:08:31'),
(4, 'Muhammad Shami', 'muhammadshami555@gmail.com', '0300-123456', '$2y$12$BdYs.eWxII.JlqtlhhV7au2hj8bw.MA68TnvX66eY.sPFnSelKWlq', 'customer', NULL, '2026-11-14 20:35:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `cart_user_id_foreign` (`user_id`),
  ADD KEY `cart_product_id_foreign` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `categories_category_name_unique` (`category_name`);

--
-- Indexes for table `contact messages`
--
ALTER TABLE `contact messages`
  ADD PRIMARY KEY (`message_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`message_id`);

--
-- Indexes for table `custom_cake_requests`
--
ALTER TABLE `custom_cake_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD UNIQUE KEY `custom_cake_requests_token_unique` (`token`),
  ADD UNIQUE KEY `custom_cake_requests_order_id_unique` (`order_id`),
  ADD KEY `custom_cake_requests_user_id_foreign` (`user_id`),
  ADD KEY `custom_cake_requests_status_index` (`status`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order details`
--
ALTER TABLE `order details`
  ADD PRIMARY KEY (`detail_id`),
  ADD KEY `order details_order_id_foreign` (`order_id`),
  ADD KEY `order details_product_id_foreign` (`product_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `orders_user_id_foreign` (`user_id`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`detail_id`),
  ADD KEY `order_details_order_id_foreign` (`order_id`),
  ADD KEY `order_details_product_id_foreign` (`product_id`);

--
-- Indexes for table `productoptions`
--
ALTER TABLE `productoptions`
  ADD PRIMARY KEY (`option_id`),
  ADD KEY `productoptions_product_id_foreign` (`product_id`);

--
-- Indexes for table `productorderrules`
--
ALTER TABLE `productorderrules`
  ADD PRIMARY KEY (`rule_id`),
  ADD KEY `productorderrules_category_id_foreign` (`category_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `products_category_id_foreign` (`category_id`);

--
-- Indexes for table `product_options`
--
ALTER TABLE `product_options`
  ADD PRIMARY KEY (`option_id`),
  ADD KEY `product_options_product_id_foreign` (`product_id`);

--
-- Indexes for table `product_order_rules`
--
ALTER TABLE `product_order_rules`
  ADD PRIMARY KEY (`rule_id`),
  ADD KEY `product_order_rules_category_id_foreign` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `contact messages`
--
ALTER TABLE `contact messages`
  MODIFY `message_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `message_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `custom_cake_requests`
--
ALTER TABLE `custom_cake_requests`
  MODIFY `request_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `order details`
--
ALTER TABLE `order details`
  MODIFY `detail_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `detail_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `productoptions`
--
ALTER TABLE `productoptions`
  MODIFY `option_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `productorderrules`
--
ALTER TABLE `productorderrules`
  MODIFY `rule_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `product_options`
--
ALTER TABLE `product_options`
  MODIFY `option_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `product_order_rules`
--
ALTER TABLE `product_order_rules`
  MODIFY `rule_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `custom_cake_requests`
--
ALTER TABLE `custom_cake_requests`
  ADD CONSTRAINT `custom_cake_requests_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `custom_cake_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `order details`
--
ALTER TABLE `order details`
  ADD CONSTRAINT `order details_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order details_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_details_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `productoptions`
--
ALTER TABLE `productoptions`
  ADD CONSTRAINT `productoptions_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `productorderrules`
--
ALTER TABLE `productorderrules`
  ADD CONSTRAINT `productorderrules_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`);

--
-- Constraints for table `product_options`
--
ALTER TABLE `product_options`
  ADD CONSTRAINT `product_options_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `product_order_rules`
--
ALTER TABLE `product_order_rules`
  ADD CONSTRAINT `product_order_rules_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
