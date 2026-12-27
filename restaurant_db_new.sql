-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 23, 2026 at 03:19 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `restaurant_db_new`
--

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id`, `name`, `price`, `category`, `image_url`) VALUES
(1, 'Butter Prawns', 35.00, 'Seafood', 'https://images.unsplash.com/photo-1625943553852-781c6dd46faa?w=400'),
(2, 'Sweet & Sour Fish', 28.00, 'Seafood', 'https://images.unsplash.com/photo-1580476262798-bddd9f4b7369?w=400'),
(3, 'Garlic Fried Rice', 12.00, 'Rice', 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=400'),
(4, 'Steamed Crab', 55.00, 'Seafood', 'https://images.unsplash.com/photo-1559742811-822873691df8?w=400'),
(5, 'Tomyam Seafood', 9.00, 'Tomyam', 'https://th.bing.com/th/id/OIP.JdBlb8G55Hn9t_vmH65OoQAAAA?w=302&h=200&c=7&r=0&o=7&dpr=1.3&pid=1.7&rm=3');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `table_no` int(11) DEFAULT 12,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `status` enum('Pending','Preparing','Ready','Completed') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_method` varchar(50) DEFAULT 'Unpaid',
  `payment_status` enum('Unpaid','Paid') DEFAULT 'Unpaid'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `table_no`, `total_amount`, `status`, `created_at`, `payment_method`, `payment_status`) VALUES
(1, 1, 12, 75.00, 'Completed', '2026-12-01 04:30:00', 'Unpaid', 'Unpaid'),
(2, 1, 12, 120.00, 'Completed', '2026-12-02 11:00:00', 'Unpaid', 'Unpaid'),
(3, 1, 12, 12.00, 'Completed', '2026-12-09 10:12:46', 'FPX Online Banking', 'Paid'),
(4, 1, 12, 35.00, 'Completed', '2026-12-09 10:35:40', 'FPX Online Banking', 'Paid'),
(5, 1, 1, 35.00, 'Completed', '2026-12-09 13:53:33', 'E-Wallet', 'Paid'),
(6, 2, 1, 9.00, 'Completed', '2026-12-09 14:41:07', 'Unpaid', 'Unpaid'),
(7, 2, 1, 9.00, 'Completed', '2026-12-09 14:45:32', 'Cash', ''),
(8, 2, 1, 9.00, 'Completed', '2026-12-09 14:47:54', 'DuitNow QR', 'Paid'),
(9, 3, 1, 9.00, 'Completed', '2026-12-09 15:24:23', 'DuitNow QR', 'Paid'),
(10, 3, 1, 9.00, 'Completed', '2026-12-09 15:53:13', 'Card', 'Paid'),
(11, 3, 1, 9.00, 'Completed', '2026-12-09 16:18:18', 'DuitNow QR', 'Paid'),
(12, 2, 1, 35.00, 'Completed', '2026-12-13 14:55:48', 'Card', 'Paid'),
(13, 2, 1, 12.00, 'Completed', '2026-12-13 14:57:59', 'DuitNow QR', 'Paid'),
(14, 3, 1, 12.00, 'Completed', '2026-12-23 00:54:40', 'DuitNow QR', 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `menu_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_id`, `quantity`, `price`) VALUES
(1, 3, 3, 1, 12.00),
(2, 4, 1, 1, 35.00),
(3, 5, 1, 1, 35.00),
(4, 6, 5, 1, 9.00),
(5, 7, 5, 1, 9.00),
(6, 8, 5, 1, 9.00),
(7, 9, 5, 1, 9.00),
(8, 10, 5, 1, 9.00),
(9, 11, 5, 1, 9.00),
(10, 12, 1, 1, 35.00),
(11, 13, 3, 1, 12.00),
(12, 14, 3, 1, 12.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','kitchen','admin') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'guest', 'password123', 'customer'),
(2, 'kitchen1', '$2y$10$0clCgQmwjwFq/TSalxKUY.bBXAg5lKQl0R/wv/FC/zXXlXJhU5g7W', 'kitchen'),
(3, 'admin1', '$2y$10$FptU5SMjevu514Ixh3Am9eIJJpCDW33cOrtqrteuARB4ViI0H0XYK', 'admin');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
