-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 28, 2026 at 06:35 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `precious_satin_bouquet`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `totp_secret` varchar(64) DEFAULT NULL,
  `totp_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `totp_last_step` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password_hash`, `totp_secret`, `totp_enabled`, `totp_last_step`, `created_at`) VALUES
(1, 'Precious Satin Owner', 'admin@precioussatin.local', '$2y$12$phSMxdwUbEnp10eUuOk7zeMU2R2m/ceIhq4TNAJzTUx1fpi3X8eUy', 'LHALZZWND5NWMYFPMVCPYDL5OOJWJQTI', 1, 59861460, '2026-10-05 14:53:59');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `wrapper` varchar(80) NOT NULL DEFAULT 'Classic Satin',
  `ribbon` varchar(80) NOT NULL DEFAULT 'Blush Pink',
  `addons` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`addons`)),
  `custom_total` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_transactions`
--

CREATE TABLE `inventory_transactions` (
  `id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `type` enum('INITIAL','RESTOCK','ORDER_DEDUCTION','ORDER_RETURN') NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `stock_before` int(10) UNSIGNED NOT NULL,
  `stock_after` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_transactions`
--

INSERT INTO `inventory_transactions` (`id`, `product_id`, `type`, `quantity`, `stock_before`, `stock_after`, `order_id`, `note`, `created_at`) VALUES
(1, 1, 'INITIAL', 3, 0, 3, NULL, 'Initial stock when product was created.', '2026-10-05 15:01:58'),
(2, 1, 'ORDER_DEDUCTION', 1, 3, 2, 1, 'Stock deducted for Order #1', '2026-10-05 15:05:37'),
(3, 2, 'INITIAL', 10, 0, 10, NULL, 'Initial stock when product was created.', '2026-10-06 05:40:14'),
(4, 3, 'INITIAL', 5, 0, 5, NULL, 'Initial stock when product was created.', '2026-10-06 05:45:05'),
(5, 5, 'INITIAL', 3, 0, 3, NULL, 'Initial stock when product was created.', '2026-10-06 08:28:26'),
(6, 3, 'ORDER_DEDUCTION', 1, 5, 4, 5, 'Stock deducted for Order #5', '2026-10-07 03:05:03'),
(7, 2, 'ORDER_DEDUCTION', 2, 10, 8, 4, 'Stock deducted for Order #4', '2026-10-08 10:00:37'),
(8, 3, 'ORDER_DEDUCTION', 1, 10, 9, 6, 'Stock deducted for Order #6', '2026-10-10 03:20:34'),
(9, 2, 'ORDER_DEDUCTION', 1, 8, 7, 3, 'Stock deducted for Order #3', '2026-10-10 03:21:35'),
(10, 7, 'ORDER_DEDUCTION', 1, 10, 9, 7, 'Stock deducted for Order #7', '2026-10-10 07:25:49'),
(11, 9, 'RESTOCK', 9, 10, 19, NULL, '', '2026-10-10 07:29:11'),
(12, 2, 'RESTOCK', 9, 7, 16, NULL, '', '2026-10-10 07:29:20');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `subject` varchar(180) NOT NULL,
  `message` text NOT NULL,
  `status` enum('New','Read','Replied') NOT NULL DEFAULT 'New',
  `read_at` datetime DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `user_id`, `name`, `email`, `subject`, `message`, `status`, `read_at`, `replied_at`, `created_at`) VALUES
(1, 1, 'Maria Zyra Faye Macaslang', 'maria.zyra.macaslang@gmail.com', 'Order Bouquet', 'I will order 1M money bouquet:)', 'Read', '2026-10-10 15:28:19', '2026-10-06 13:27:50', '2026-10-05 15:02:43'),
(2, 1, 'Maria Zyra Faye Macaslang', 'maria.zyra.macaslang@gmail.com', 'I wanna order customized bouquet', 'Chocolates and makeup', 'Read', '2026-10-10 15:28:10', NULL, '2026-10-06 05:33:41');

-- --------------------------------------------------------

--
-- Table structure for table `message_attachments`
--

CREATE TABLE `message_attachments` (
  `id` int(10) UNSIGNED NOT NULL,
  `message_id` int(10) UNSIGNED NOT NULL,
  `reply_id` int(10) UNSIGNED DEFAULT NULL,
  `sender_role` enum('customer','admin') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL DEFAULT '',
  `mime_type` varchar(100) NOT NULL DEFAULT '',
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `message_attachments`
--

INSERT INTO `message_attachments` (`id`, `message_id`, `reply_id`, `sender_role`, `file_path`, `original_name`, `mime_type`, `file_size`, `created_at`) VALUES
(1, 1, 2, 'customer', 'uploads/messages/reply_436fe93cd735f68ff094eae2.jpg', 'img (10).jpg', 'image/jpeg', 893049, '2026-10-05 16:17:50'),
(2, 1, 9, 'customer', 'uploads/messages/msg_02ec43f124797a1459a0519d6ed0f314.jpg', 'img (3).jpg', 'image/jpeg', 315027, '2026-10-05 17:02:24');

-- --------------------------------------------------------

--
-- Table structure for table `message_replies`
--

CREATE TABLE `message_replies` (
  `id` int(10) UNSIGNED NOT NULL,
  `message_id` int(10) UNSIGNED NOT NULL,
  `sender_role` enum('customer','admin') NOT NULL,
  `sender_id` int(10) UNSIGNED DEFAULT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `message_replies`
--

INSERT INTO `message_replies` (`id`, `message_id`, `sender_role`, `sender_id`, `message`, `created_at`) VALUES
(1, 1, 'admin', 1, 'Okay, please select...', '2026-10-05 15:03:25'),
(2, 1, 'customer', 1, 'I want this kind of flower bouquet', '2026-10-05 16:17:50'),
(6, 1, 'customer', 1, 'and also', '2026-10-05 16:56:54'),
(7, 1, 'admin', 1, 'what?', '2026-10-05 16:57:10'),
(9, 1, 'customer', 1, '', '2026-10-05 17:02:24'),
(13, 1, 'customer', 1, 'hello owner', '2026-10-06 03:26:23'),
(14, 1, 'admin', 1, 'yes girl', '2026-10-06 05:27:50'),
(15, 1, 'customer', 1, 'helloo yoho', '2026-10-06 05:28:03'),
(16, 1, 'customer', 1, 'hi girl', '2026-10-06 05:31:47'),
(17, 1, 'customer', 1, 'i ordered something', '2026-10-06 06:12:59');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(160) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) NOT NULL DEFAULT '',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(1, 1, 'Owner replied to your message', 'The Precious Satin Bouquet owner replied to your message: “Order Bouquet”.', 'messages.php?id=1', 1, '2026-10-05 15:03:25'),
(2, 1, 'Order Received', 'Your order PSB-20261005-4E99C5 has been received and is waiting for admin approval. Your GCash payment is also pending verification.', '', 1, '2026-10-05 15:04:50'),
(3, 1, 'Payment Verified', 'Your GCash payment for PSB-20261005-4E99C5 has been verified. Your order is ready for owner approval.', 'order.php?id=1', 1, '2026-10-05 15:05:22'),
(4, 1, 'Order Approved', 'Your order has been approved and is now being processed.', 'order.php?id=1', 1, '2026-10-05 15:05:37'),
(5, 1, 'Owner replied to your message', 'The Precious Satin Bouquet owner replied to your message: “Order Bouquet”.', 'messages.php?id=1', 1, '2026-10-05 16:57:10'),
(6, 1, 'Order Received', 'Your order PSB-20261006-F814F7 has been received and is waiting for admin approval. Your GCash payment is also pending verification.', '', 1, '2026-10-06 02:03:00'),
(7, 1, 'GCash Payment Needs Attention', 'The GCash proof for PSB-20261006-F814F7 was rejected. Payment proof could not be verified. Please submit a new, clear GCash payment proof.', 'gcash.php?id=2', 1, '2026-10-06 02:04:58'),
(8, 1, 'Order cancelled', 'Your order PSB-20261006-F814F7 was cancelled. Because it was still awaiting approval, no inventory was deducted.', 'order.php?id=2', 1, '2026-10-06 02:05:31'),
(9, 1, 'Owner replied to your message', 'The Precious Satin Bouquet owner replied to your message: “Order Bouquet”.', 'messages.php?id=1', 1, '2026-10-06 05:27:50'),
(10, 1, 'Your Order Has Been Approved', 'Good news! Your bouquet order has been approved and is now moving into order processing.', '', 1, '2026-10-06 05:34:33'),
(11, 1, 'Your Bouquet Is Being Prepared', 'Our team is now preparing your satin bouquet with care.', 'order.php?id=1', 0, '2026-10-06 05:35:00'),
(12, 1, 'Your Bouquet Is Ready', 'Your bouquet is finished and ready for delivery.', 'order.php?id=1', 0, '2026-10-06 05:35:21'),
(13, 1, 'Order Received', 'Your order PSB-20261006-A23FA7 has been received and is waiting for admin approval. Your GCash payment is also pending verification.', '', 0, '2026-10-06 06:11:17'),
(14, 1, 'Order Received', 'Your order PSB-20261006-4202EB has been received and is waiting for admin approval.', '', 0, '2026-10-06 06:32:37'),
(15, 1, 'Order Received', 'Your order PSB-20261007-713088 has been received and is waiting for admin approval.', '', 0, '2026-10-07 03:04:39'),
(16, 1, 'Order Approved', 'Your order has been approved and is now being processed.', 'order.php?id=5', 0, '2026-10-07 03:05:03'),
(17, 1, 'Your Bouquet Is Being Prepared', 'Our team is now preparing your satin bouquet with care.', 'order.php?id=5', 0, '2026-10-07 03:05:07'),
(18, 1, 'Your Bouquet Is Ready', 'Your bouquet is finished and ready for delivery.', 'order.php?id=5', 0, '2026-10-07 03:05:11'),
(19, 1, 'Your Bouquet Is Out for Delivery', 'Your bouquet is on the way. Please keep your phone available for the rider.', 'order.php?id=5', 0, '2026-10-07 03:05:15'),
(20, 1, 'Your Bouquet Has Been Delivered', 'Your order has been marked delivered. Thank you for choosing Precious Satin Bouquet.', 'order.php?id=5', 0, '2026-10-07 03:05:21'),
(21, 1, 'Payment Received', 'Your Cash on Delivery payment for PSB-20261007-713088 has been recorded as paid.', 'order.php?id=5', 0, '2026-10-07 03:05:41'),
(22, 1, 'Order Received', 'Thank you for confirming that Order PSB-20261007-713088 was received. You can now leave a review.', 'review.php?order_id=5', 0, '2026-10-07 03:18:09'),
(23, 1, 'Review Published', 'Thank you for reviewing PSB-20261007-713088. Your review is now visible on Precious Satin Bouquet.', 'index.php', 0, '2026-10-07 03:18:38'),
(24, 1, 'Order Approved', 'Your order PSB-20261006-4202EB has been approved and is now being processed.', 'order.php?id=4', 0, '2026-10-08 10:00:37'),
(25, 1, 'Your Bouquet Is Being Prepared', 'Our team is now preparing your satin bouquet with care.', 'order.php?id=4', 0, '2026-10-08 10:00:41'),
(26, 1, 'Your Bouquet Is Ready', 'Your bouquet is finished and ready for delivery.', 'order.php?id=4', 0, '2026-10-08 10:00:45'),
(27, 2, 'Order Received', 'Your order PSB-20261010-23E75E has been received and is waiting for admin approval.', '', 0, '2026-10-10 03:15:08'),
(28, 1, 'Your Bouquet Is Out for Delivery', 'Order PSB-20261006-4202EB is on its way to your delivery address. Please keep your phone available for the rider. Please prepare ₱840.00 for payment.', 'order.php?id=4', 0, '2026-10-10 03:20:31'),
(29, 2, 'Order Approved', 'Your order PSB-20261010-23E75E has been approved and is now being processed.', 'order.php?id=6', 0, '2026-10-10 03:20:34'),
(30, 2, 'Your Bouquet Is Being Prepared', 'Our team is now preparing your satin bouquet with care.', 'order.php?id=6', 0, '2026-10-10 03:20:36'),
(31, 2, 'Your Bouquet Is Ready', 'Your bouquet is finished and ready for delivery.', 'order.php?id=6', 0, '2026-10-10 03:20:38'),
(32, 2, 'Your Bouquet Is Out for Delivery', 'Order PSB-20261010-23E75E is on its way to your delivery address. Please keep your phone available for the rider. Please prepare ₱1,044.00 for payment.', 'order.php?id=6', 0, '2026-10-10 03:20:39'),
(33, 2, 'Your Bouquet Has Been Delivered', 'Your order has been marked delivered. Thank you for choosing Precious Satin Bouquet.', 'order.php?id=6', 0, '2026-10-10 03:20:41'),
(34, 1, 'Your Bouquet Has Been Delivered', 'Your order has been marked delivered. Thank you for choosing Precious Satin Bouquet.', 'order.php?id=4', 0, '2026-10-10 03:20:46'),
(35, 1, 'Your Bouquet Is Out for Delivery', 'Order PSB-20261005-4E99C5 is on its way to your delivery address. Please keep your phone available for the rider.', 'order.php?id=1', 0, '2026-10-10 03:21:07'),
(36, 1, 'Your Bouquet Has Been Delivered', 'Your order has been marked delivered. Thank you for choosing Precious Satin Bouquet.', 'order.php?id=1', 0, '2026-10-10 03:21:27'),
(37, 1, 'Payment Verified', 'Your GCash payment for PSB-20261006-A23FA7 has been verified. Your order is ready for owner approval.', 'order.php?id=3', 0, '2026-10-10 03:21:32'),
(38, 1, 'Order Approved', 'Your order PSB-20261006-A23FA7 has been approved and is now being processed.', 'order.php?id=3', 0, '2026-10-10 03:21:35'),
(39, 2, 'Order Received', 'Your order PSB-20261010-1A2730 has been received and is waiting for admin approval. Your GCash payment is also pending verification.', '', 0, '2026-10-10 07:24:53'),
(40, 2, 'Payment Verified', 'Your GCash payment for PSB-20261010-1A2730 has been verified. Your order is ready for owner approval.', 'order.php?id=7', 0, '2026-10-10 07:25:33'),
(41, 2, 'Order Approved', 'Your order PSB-20261010-1A2730 has been approved and is now being processed.', 'order.php?id=7', 0, '2026-10-10 07:25:49'),
(42, 2, 'Your Bouquet Is Being Prepared', 'Our team is now preparing your satin bouquet with care.', 'order.php?id=7', 0, '2026-10-10 07:26:01'),
(43, 2, 'Order Received', 'Your order PSB-20261010-32A568 has been received and is waiting for admin approval.', '', 0, '2026-10-10 07:26:37'),
(44, 2, 'Order cancelled', 'Your order PSB-20261010-32A568 was cancelled. Because it was still awaiting approval, no inventory was deducted.', 'order.php?id=8', 0, '2026-10-10 07:26:49'),
(45, 2, 'Order Received', 'Thank you for confirming that Order PSB-20261010-23E75E was received. You can now leave a review.', 'review.php?order_id=6', 0, '2026-10-10 07:27:23'),
(46, 2, 'Order Received', 'Your order PSB-20261020-69742E has been received and is waiting for admin approval. Your GCash payment is also pending verification.', '', 0, '2026-10-20 12:13:10'),
(47, 7, 'Order Received', 'Your order PSB-20261128-9F10E5 has been received and is waiting for admin approval. Your GCash payment is also pending verification.', '', 0, '2026-11-28 04:11:33'),
(48, 7, 'Order Received', 'Your order PSB-20261128-061E0D has been received and is waiting for admin approval.', '', 0, '2026-11-28 04:28:44');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `order_no` varchar(30) NOT NULL,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('Cash on Delivery','GCash') NOT NULL,
  `payment_status` enum('Unpaid','Pending Verification','Paid','Rejected') NOT NULL DEFAULT 'Unpaid',
  `order_status` varchar(50) NOT NULL DEFAULT 'Pending Approval',
  `delivery_address` text NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `gcash_reference` varchar(80) NOT NULL DEFAULT '',
  `gcash_proof` varchar(255) NOT NULL DEFAULT '',
  `payment_verified_at` datetime DEFAULT NULL,
  `payment_verified_by` int(10) UNSIGNED DEFAULT NULL,
  `payment_rejection_reason` varchar(500) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_no`, `total`, `shipping_fee`, `payment_method`, `payment_status`, `order_status`, `delivery_address`, `latitude`, `longitude`, `notes`, `received_at`, `gcash_reference`, `gcash_proof`, `payment_verified_at`, `payment_verified_by`, `payment_rejection_reason`, `created_at`, `updated_at`) VALUES
(1, 1, 'PSB-20261005-4E99C5', 475.00, 0.00, 'GCash', 'Paid', 'Delivered', 'Purok 8, Barangay Lower Jasaan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', NULL, 'QWERTY123', 'uploads/gcash/gcash_1_20261005_230450_e7b9f27d0d.jpg', '2026-10-05 23:05:22', 1, '', '2026-10-05 15:04:50', '2026-10-10 03:21:27'),
(2, 1, 'PSB-20261006-F814F7', 1965.00, 0.00, 'GCash', 'Rejected', 'Cancelled by Customer', 'Purok 8, Barangay Lower Jasaan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', NULL, 'Asd123', 'uploads/gcash/gcash_1_20261006_100300_7ad7e49c64.jpg', NULL, NULL, 'Payment proof could not be verified. Please submit a new, clear GCash payment proof.', '2026-10-06 02:03:00', '2026-10-06 02:05:31'),
(3, 1, 'PSB-20261006-A23FA7', 420.00, 0.00, 'GCash', 'Paid', 'Order Processing', 'Purok 8, Barangay Lower Jasaan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', NULL, 'Zxc789', 'uploads/gcash/gcash_1_20261006_141117_0b80577bfa.jpg', '2026-10-10 11:21:32', 1, '', '2026-10-06 06:11:17', '2026-10-10 03:21:35'),
(4, 1, 'PSB-20261006-4202EB', 840.00, 0.00, 'Cash on Delivery', 'Unpaid', 'Delivered', 'Purok 8, Barangay Lower Jasaan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', NULL, '', '', NULL, NULL, '', '2026-10-06 06:32:37', '2026-10-10 03:20:46'),
(5, 1, 'PSB-20261007-713088', 350.00, 0.00, 'Cash on Delivery', 'Paid', 'Delivered', 'Purok 8, Barangay Lower Jasaan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', '2026-10-07 11:18:09', '', '', NULL, NULL, '', '2026-10-07 03:04:39', '2026-10-07 03:18:09'),
(6, 2, 'PSB-20261010-23E75E', 1044.00, 0.00, 'Cash on Delivery', 'Unpaid', 'Delivered', 'Zone 1 Bobontugan, Barangay Bobontugan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', '2026-10-10 15:27:23', '', '', NULL, NULL, '', '2026-10-10 03:15:08', '2026-10-10 07:27:23'),
(7, 2, 'PSB-20261010-1A2730', 65.00, 0.00, 'GCash', 'Paid', 'Preparing Bouquet', 'Zone 1 Bobontugan, Barangay Bobontugan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', NULL, '090909', 'uploads/gcash/gcash_2_20261010_152453_d3ac809b61.jpg', '2026-10-10 15:25:33', 1, '', '2026-10-10 07:24:53', '2026-10-10 07:26:01'),
(8, 2, 'PSB-20261010-32A568', 65.00, 0.00, 'Cash on Delivery', 'Unpaid', 'Cancelled by Customer', 'Zone 1 Bobontugan, Barangay Bobontugan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', NULL, '', '', NULL, NULL, '', '2026-10-10 07:26:37', '2026-10-10 07:26:49'),
(9, 2, 'PSB-20261020-69742E', 500.00, 0.00, 'GCash', 'Pending Verification', 'Pending Approval', 'Zone 1 Bobontugan, Barangay Bobontugan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', NULL, '345354365', 'uploads/gcash/gcash_2_20261020_201310_9202fa55ed.jpg', NULL, NULL, '', '2026-10-20 12:13:10', '2026-10-20 12:13:10'),
(10, 7, 'PSB-20261128-9F10E5', 65.00, 0.00, 'GCash', 'Pending Verification', 'Pending Approval', 'Purok 1, Barangay Bobontugan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', NULL, '1234567890', 'uploads/gcash/gcash_7_20261128_121133_e047f89d77.jpg', NULL, NULL, '', '2026-11-28 04:11:33', '2026-11-28 04:11:33'),
(11, 7, 'PSB-20261128-061E0D', 65.00, 0.00, 'Cash on Delivery', 'Unpaid', 'Pending Approval', 'purok 1, Barangay Bobontugan, Jasaan, Misamis Oriental, Postal Code 9003', NULL, NULL, '', NULL, '', '', NULL, NULL, '', '2026-11-28 04:28:44', '2026-11-28 04:28:44');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `product_name` varchar(120) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `customization` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`customization`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `customization`) VALUES
(1, 1, 1, 'Rose', 1, 475.00, '{\"wrapper\":\"Classic Satin\",\"wrapper_price\":0,\"ribbon\":\"Champagne\",\"ribbon_price\":25,\"addons\":{\"Chocolate\":{\"price\":200,\"note\":\"Ferrero\"}},\"letter_message\":\"\"}'),
(2, 2, 1, 'Rose', 1, 1965.00, '{\"wrapper\":\"Classic Satin\",\"wrapper_price\":0,\"ribbon\":\"Blush Pink\",\"ribbon_price\":0,\"addons\":{\"Chocolate\":{\"price\":200,\"note\":\"Ferrero\"},\"Money\":{\"price\":1000,\"note\":\"100\"},\"LED\":{\"price\":15},\"Random\":{\"price\":500}},\"letter_message\":\"\"}'),
(3, 3, 2, 'Sunflower', 1, 420.00, '{\"wrapper\":\"Classic Satin\",\"wrapper_price\":0,\"ribbon\":\"Blush Pink\",\"ribbon_price\":0,\"addons\":[],\"letter_message\":\"\"}'),
(4, 4, 2, 'Sunflower', 2, 420.00, '{\"wrapper\":\"Classic Satin\",\"wrapper_price\":0,\"ribbon\":\"Blush Pink\",\"ribbon_price\":0,\"addons\":[],\"letter_message\":\"\"}'),
(5, 5, 3, 'Daisy', 1, 350.00, '{\"wrapper\":\"Classic Satin\",\"wrapper_price\":0,\"ribbon\":\"Blush Pink\",\"ribbon_price\":0,\"addons\":[],\"letter_message\":\"\"}'),
(6, 6, 3, 'Brown Satin Bouquet', 1, 1044.00, '{\"wrapper\":\"Custom Wrapper (With Design)\",\"wrapper_price\":120,\"ribbon\":\"Lace\",\"ribbon_price\":25,\"addons\":{\"Flowers\":{\"price\":0,\"note\":\"11 roses + 9 plumeria flowers\"}},\"flowers\":[{\"type\":\"Regular Roses\",\"count\":11,\"price\":700},{\"type\":\"Regular Plumeria Flower\",\"count\":9,\"price\":199}],\"base_price\":899,\"letter_message\":\"vASFAF\"}'),
(7, 7, 7, 'Red Satin Bouquet', 1, 65.00, '{\"wrapper\":\"Red\",\"wrapper_price\":0,\"ribbon\":\"Red\",\"ribbon_price\":0,\"addons\":{\"Flowers\":{\"price\":0,\"note\":\"1 rose\"}},\"flowers\":[{\"type\":\"Regular Roses\",\"count\":1,\"price\":65}],\"base_price\":65,\"letter_message\":\"\"}'),
(8, 8, 1, 'Baby Pink Satin Bouquet', 1, 65.00, '{\"wrapper\":\"Red\",\"wrapper_price\":0,\"ribbon\":\"Red\",\"ribbon_price\":0,\"addons\":{\"Flowers\":{\"price\":0,\"note\":\"1 rose\"}},\"flowers\":[{\"type\":\"Roses\",\"count\":1,\"price\":65}],\"base_price\":65,\"letter_message\":\"\"}'),
(9, 9, 16, 'Graduation Purple Bouquet', 1, 500.00, '{\"wrapper\":\"Red\",\"wrapper_price\":0,\"ribbon\":\"Red\",\"ribbon_price\":0,\"addons\":[],\"flowers\":[],\"base_price\":500,\"letter_message\":\"\"}'),
(10, 10, 7, 'Red Satin Bouquet', 1, 65.00, '{\"wrapper\":\"Red\",\"wrapper_price\":0,\"ribbon\":\"Red\",\"ribbon_price\":0,\"addons\":{\"Flowers\":{\"price\":0,\"note\":\"1 rose\"}},\"flowers\":[{\"type\":\"Regular Roses\",\"count\":1,\"price\":65}],\"base_price\":65,\"letter_message\":\"\"}'),
(11, 11, 3, 'Brown Satin Bouquet', 1, 65.00, '{\"wrapper\":\"Red\",\"wrapper_price\":0,\"ribbon\":\"Red\",\"ribbon_price\":0,\"addons\":{\"Flowers\":{\"price\":0,\"note\":\"1 rose\"}},\"flowers\":[{\"type\":\"Regular Roses\",\"count\":1,\"price\":65}],\"base_price\":65,\"letter_message\":\"\"}');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_otps`
--

CREATE TABLE `password_reset_otps` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `email` varchar(190) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `verified_at` datetime DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image` varchar(255) NOT NULL DEFAULT '',
  `category` varchar(80) NOT NULL DEFAULT 'Satin Bouquet',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `stock`, `image`, `category`, `active`, `created_at`, `updated_at`) VALUES
(1, 'Baby Pink Satin Bouquet', 'Handmade glitter flower bouquet in baby pink.', 450.00, 10, 'assets/img/satin/baby_pink.jpg', 'Glitter', 1, '2026-10-05 15:01:58', '2026-10-10 03:07:41'),
(2, 'Blue Satin Bouquet', 'Handmade satin flower bouquet in blue.', 450.00, 16, 'assets/img/satin/blue.jpg', 'Satin Bouquet', 1, '2026-10-06 05:40:14', '2026-10-10 07:29:20'),
(3, 'Brown Satin Bouquet', 'Handmade satin flower bouquet in brown.', 450.00, 9, 'assets/img/satin/brown.png', 'Satin Bouquet', 1, '2026-10-06 05:45:05', '2026-10-10 03:20:34'),
(4, 'Pink Satin Bouquet', 'Handmade satin flower bouquet in pink.', 450.00, 10, 'assets/img/satin/pink.jpg', 'Satin Bouquet', 1, '2026-10-06 05:45:48', '2026-10-10 03:05:44'),
(5, 'Pinkish Satin Bouquet', 'Handmade glitter flower bouquet in pink.', 450.00, 10, 'assets/img/satin/pinkish.jpg', 'Glitter', 1, '2026-10-06 08:28:26', '2026-10-10 03:06:46'),
(6, 'Purple Satin Bouquet', 'Handmade satin flower bouquet in purple.', 450.00, 10, 'assets/img/satin/purple.jpg', 'Satin Bouquet', 1, '2026-10-06 00:20:50', '2026-10-10 03:05:44'),
(7, 'Red Satin Bouquet', 'Handmade satin flower bouquet in red.', 450.00, 9, 'assets/img/satin/red.jpg', 'Satin Bouquet', 1, '2026-10-06 00:20:50', '2026-10-10 07:25:49'),
(8, 'Lily Fuzzy Wire Bouquet', 'Handcrafted fuzzy wire lily bouquet.', 350.00, 10, 'assets/img/fuzzywire/lily.jpg', 'Fuzzy Wire', 1, '2026-10-06 00:20:50', '2026-10-10 03:05:44'),
(9, 'Pastel Tulip Fuzzy Wire Bouquet', 'Handcrafted fuzzy wire tulips in pastel colors.', 350.00, 19, 'assets/img/fuzzywire/pastel_tulip.jpg', 'Fuzzy Wire', 1, '2026-10-06 00:20:50', '2026-10-10 07:29:11'),
(10, 'Red Lily Fuzzy Wire Bouquet', 'Handcrafted fuzzy wire red lily bouquet.', 350.00, 10, 'assets/img/fuzzywire/red_lily.jpg', 'Fuzzy Wire', 1, '2026-10-06 00:20:50', '2026-10-10 03:05:44'),
(11, 'Tulip Fuzzy Wire Bouquet', 'Handcrafted fuzzy wire tulip bouquet.', 350.00, 10, 'assets/img/fuzzywire/tulip.jpg', 'Fuzzy Wire', 1, '2026-10-06 00:20:50', '2026-10-10 03:05:44'),
(12, 'Glitter Blue Bouquet', 'Sparkly glitter bouquet in blue.', 400.00, 10, 'assets/img/glitter/glitter_blue.jpg', 'Glitter', 1, '2026-10-06 00:20:50', '2026-10-10 03:05:44'),
(13, 'Glitter Red Bouquet', 'Sparkly glitter bouquet in red.', 400.00, 10, 'assets/img/glitter/glitter_red.png', 'Glitter', 1, '2026-10-06 00:20:50', '2026-10-10 03:05:44'),
(14, 'Graduation Blue Bouquet', 'Royal blue satin flowers – symbolizing confidence and success.', 500.00, 10, 'assets/img/readymade/grad_blue.jpg', 'Ready Made', 1, '2026-10-06 00:20:50', '2026-10-10 03:05:44'),
(15, 'Graduation Pink Bouquet', 'Blush Victory — Growth & New Beginnings', 500.00, 10, 'assets/img/readymade/grad_pink.jpg', 'Ready Made', 1, '2026-10-06 00:20:50', '2026-10-10 03:05:44'),
(16, 'Graduation Purple Bouquet', 'Purple Triumph — Achievement & Ambition', 500.00, 10, 'assets/img/readymade/grad_purple.jpg', 'Ready Made', 1, '2026-10-06 00:20:50', '2026-10-10 03:05:44');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `review` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `order_id`, `product_id`, `rating`, `review`, `created_at`) VALUES
(1, 1, 5, 3, 4, 'I love it', '2026-10-07 03:18:38');

-- --------------------------------------------------------

--
-- Table structure for table `review_images`
--

CREATE TABLE `review_images` (
  `id` int(10) UNSIGNED NOT NULL,
  `review_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL DEFAULT '',
  `mime_type` varchar(100) NOT NULL DEFAULT '',
  `file_size` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `review_images`
--

INSERT INTO `review_images` (`id`, `review_id`, `file_path`, `original_name`, `mime_type`, `file_size`, `created_at`) VALUES
(1, 1, 'uploads/reviews/review_1_c5a6364de4674b8a.jpg', 'img (22).jpg', 'image/jpeg', 1294573, '2026-10-07 03:18:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(20) NOT NULL DEFAULT '',
  `facebook` varchar(255) NOT NULL DEFAULT '',
  `gender` enum('Female','Male','Prefer not to say') NOT NULL DEFAULT 'Prefer not to say',
  `password_hash` varchar(255) NOT NULL,
  `totp_secret` varchar(64) DEFAULT NULL,
  `totp_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `totp_last_step` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `avatar` varchar(255) NOT NULL DEFAULT '',
  `address_line` varchar(255) NOT NULL DEFAULT '',
  `barangay` varchar(100) NOT NULL DEFAULT '',
  `city` varchar(100) NOT NULL DEFAULT 'Jasaan',
  `province` varchar(100) NOT NULL DEFAULT 'Misamis Oriental',
  `postal_code` varchar(20) NOT NULL DEFAULT '9003',
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `phone`, `facebook`, `gender`, `password_hash`, `totp_secret`, `totp_enabled`, `totp_last_step`, `avatar`, `address_line`, `barangay`, `city`, `province`, `postal_code`, `latitude`, `longitude`, `created_at`, `updated_at`, `profile_image`) VALUES
(1, 'Maria Zyra Faye Macaslang', 'zyra', 'maria.zyra.macaslang@gmail.com', '', '', 'Prefer not to say', '$2y$10$NgADPCwfa/Q7w170v5sSGeklvnN09CE1jEwNgbOKFwvFJ.z/Q4lNi', NULL, 0, 0, 'uploads/avatar_0cbfa5e4ad095b94dafc1ba7.png', 'Purok 8', 'Lower Jasaan', 'Jasaan', 'Misamis Oriental', '9003', 8.6504030, 124.7547090, '2026-10-05 14:58:49', '2026-10-06 05:14:43', NULL),
(2, 'Plinky Quinto', 'pl_nkyyy', 'quinto.plinkygonzales@gmail.com', '09923757553', 'Plinky Gonzales Quinto', 'Prefer not to say', '$2y$10$EEtg3VZObyzNXI5YOzD1i.KRiq2I6HyMB7YkjFtAKk8uMV.CaNeFy', '3FODIHY5F3LWPL2VG63SY7V5MKKOPC5T', 1, 59749934, 'uploads/avatar_dbf97cc4bda29fbea7b6f9f5.jpg', 'Zone 1 Bobontugan', 'Bobontugan', 'Jasaan', 'Misamis Oriental', '9003', 8.6539174, 124.7429752, '2026-10-09 12:40:31', '2026-10-20 12:07:10', NULL),
(3, 'Leika Alexis Collamat', 'leika_A', 'leikacollamat@gmail.com', '', 'Leika Alexis Collamat', 'Prefer not to say', '$2y$10$JRJVL07ClrqKLUbRhzvp2.WFVrUV83g07GjVIfQ3fh2nRYp29Ymsq', 'UQWXSCWFP6ZBDILDLOPWH3HJHV3TEJNQ', 1, 59718374, '', '', '', 'Jasaan', 'Misamis Oriental', '9003', NULL, NULL, '2026-10-09 13:05:21', '2026-10-09 13:07:08', NULL),
(4, 'Janice Ong', 'janiceee', 'janiceong@gmail.com', '09678772668', 'Janice Ong', 'Female', '$2y$10$GtydguJ6VDJdqOGIoqM47.A7TrIgXzhEZM31jd9QfGqJggYdf3sS6', NULL, 0, 0, 'uploads/avatar_264da26920cfc0c65f461e91.jpg', 'purok 3, Lower Jasaan, Jasaan, Misamis Oriental', 'Lower Jasaan', 'Jasaan', 'Misamis Oriental', '9003', 8.6504030, 124.7547090, '2026-11-20 11:52:40', '2026-11-20 11:59:20', NULL),
(5, 'Jerimiah Emmanuel Ong', 'jeooo', 'jeoong@gmail.com', '09678772669', 'Jeo Ong', 'Male', '$2y$10$SMWc6Ako1j7.qp6dhhlieueRw5E.fiu7Z3ahLfu/NgCZ1akSyR1Zq', '67EOEW5GSXY42OK2IJX4JIMMQ55CQUEB', 1, 59839227, 'uploads/avatar_bb8afddf9aa10dfd70e2cb15.png', 'purok 2, Jampason, Jasaan, Misamis Oriental', 'Jampason', 'Jasaan', 'Misamis Oriental', '9003', 8.6692756, 124.7387695, '2026-11-20 12:05:46', '2026-11-20 12:13:40', NULL),
(6, 'Mei Mei Ong', 'Meiii', 'meiong@gmail.com', '', 'Mei Mei Ong', 'Prefer not to say', '$2y$10$j5zDoIxuryo/bE2Woi8g..mrABOzMUgPI4eJHRzqf1qo1cslvWjBy', NULL, 0, 0, '', '', '', 'Jasaan', 'Misamis Oriental', '9003', NULL, NULL, '2026-11-20 12:11:45', '2026-11-20 12:11:45', NULL),
(7, 'Analyn Quinto', 'Analyn', 'analynquinto@gmail.com', '', 'Analyn Quinto', 'Prefer not to say', '$2y$10$xq1eb.Aej3adFPW0GuGwuOYdgKcVWrq6O.363P7KhZ8B3APS6v.4G', 'TO2O2OWPZZMEWCHQQITXVNWFTSQRYYXS', 1, 59861278, '', '', '', 'Jasaan', 'Misamis Oriental', '9003', NULL, NULL, '2026-11-28 03:58:43', '2026-11-28 03:59:12', NULL),
(8, 'Nyhra Marie calibay', 'Nana', 'nyrahcalibay@gmail.com', '09678772668', 'Nyhra Calibay', 'Female', '$2y$10$vy891SalXYl/ZRn4w2.xH.US8zPr55yWBJMhpJ56924NmkfEdr0JW', 'HPXAY7K3UUAP4OM5KYXBW47T74PUKRP5', 1, 59861444, 'uploads/avatar_7fe6c367a1d1ad9cae45b2af.jpg', 'purok 3', 'Lower Jasaan', 'Jasaan', 'Misamis Oriental', '9003', 8.6504030, 124.7547090, '2026-11-28 05:21:44', '2026-11-28 05:23:31', NULL),
(9, 'Brent Vallmoria', 'Brenty', 'brentval@gmail.com', '', 'Brent Ong', 'Prefer not to say', '$2y$10$A43bDosJf.cwPdzi.zU6LOEihjWkPiTZwtR3Tr/iRUGKNJWkuTyoq', 'CCCI5TD7MBABTPEKBTIJVL5UAABGYOPD', 1, 59861449, '', '', '', 'Jasaan', 'Misamis Oriental', '9003', NULL, NULL, '2026-11-28 05:24:24', '2026-11-28 05:24:48', NULL),
(10, 'Vhon Dael', 'Vhon', 'vhondael@gmail.com', '09727343267', 'Vhon dael', 'Male', '$2y$10$Zs4QnaW5np9uaVL/0XaEr.3hWT.eMvZoPFdQchFNshT5F4FJCLaFm', 'I4UTSZ2Z7C2QYCKDH5EIUSCNX6MYMW5X', 1, 59861465, 'uploads/avatar_1d91e440fe97372629ec8ce9.png', 'purok 8', 'Aplaya', 'Jasaan', 'Misamis Oriental', '9003', 8.6043685, 124.7688781, '2026-11-28 05:32:19', '2026-11-28 05:33:19', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cart_user` (`user_id`),
  ADD KEY `idx_cart_product` (`product_id`);

--
-- Indexes for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_inventory_product` (`product_id`),
  ADD KEY `idx_inventory_order` (`order_id`),
  ADD KEY `idx_inventory_created` (`created_at`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_messages_user` (`user_id`),
  ADD KEY `idx_messages_status` (`status`),
  ADD KEY `idx_messages_created` (`created_at`);

--
-- Indexes for table `message_attachments`
--
ALTER TABLE `message_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_message_attachments_message` (`message_id`),
  ADD KEY `idx_message_attachments_reply` (`reply_id`);

--
-- Indexes for table `message_replies`
--
ALTER TABLE `message_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_message_replies_message` (`message_id`),
  ADD KEY `idx_message_replies_created` (`created_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user` (`user_id`),
  ADD KEY `idx_notifications_created` (`created_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_no` (`order_no`),
  ADD KEY `idx_orders_user` (`user_id`),
  ADD KEY `idx_orders_status` (`order_status`),
  ADD KEY `idx_orders_payment` (`payment_status`),
  ADD KEY `idx_orders_created` (`created_at`),
  ADD KEY `fk_orders_payment_verified_by` (`payment_verified_by`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_items_order` (`order_id`),
  ADD KEY `idx_order_items_product` (`product_id`);

--
-- Indexes for table `password_reset_otps`
--
ALTER TABLE `password_reset_otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_password_reset_email` (`email`),
  ADD KEY `idx_password_reset_user` (`user_id`),
  ADD KEY `idx_password_reset_expires` (`expires_at`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_products_active` (`active`),
  ADD KEY `idx_products_category` (`category`),
  ADD KEY `idx_products_stock` (`stock`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reviews_product` (`product_id`),
  ADD KEY `fk_reviews_user` (`user_id`),
  ADD KEY `idx_reviews_order` (`order_id`);

--
-- Indexes for table `review_images`
--
ALTER TABLE `review_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_review_images_review` (`review_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `message_attachments`
--
ALTER TABLE `message_attachments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `message_replies`
--
ALTER TABLE `message_replies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `password_reset_otps`
--
ALTER TABLE `password_reset_otps`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `review_images`
--
ALTER TABLE `review_images`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_transactions`
--
ALTER TABLE `inventory_transactions`
  ADD CONSTRAINT `fk_inventory_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_messages_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `message_attachments`
--
ALTER TABLE `message_attachments`
  ADD CONSTRAINT `fk_message_attachments_message` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_message_attachments_reply` FOREIGN KEY (`reply_id`) REFERENCES `message_replies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `message_replies`
--
ALTER TABLE `message_replies`
  ADD CONSTRAINT `fk_message_replies_message` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_payment_verified_by` FOREIGN KEY (`payment_verified_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `password_reset_otps`
--
ALTER TABLE `password_reset_otps`
  ADD CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `review_images`
--
ALTER TABLE `review_images`
  ADD CONSTRAINT `fk_review_images_review` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
