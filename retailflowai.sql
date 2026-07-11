-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 11, 2026 at 02:19 PM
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
-- Database: `retailflowai`
--

-- --------------------------------------------------------

--
-- Table structure for table `bills`
--

CREATE TABLE `bills` (
  `id` int(11) NOT NULL,
  `invoice_no` varchar(50) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gst_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `bill_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `gst` decimal(12,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bills`
--

INSERT INTO `bills` (`id`, `invoice_no`, `customer_name`, `customer_phone`, `subtotal`, `gst_amount`, `grand_total`, `bill_date`, `created_by`, `created_at`, `gst`) VALUES
(3, 'INV-1782049907235', 'Arshad Sayyed', '706353626', 12500.00, 0.00, 14750.00, '2026-06-21 13:51:47', NULL, '2026-06-21 13:51:47', 2250.00),
(4, 'INV-1782061565197', 'nikhil', '65233725725', 18000.00, 0.00, 21240.00, '2026-06-21 17:06:05', NULL, '2026-06-21 17:06:05', 3240.00),
(5, 'INV-1782318334246', 'faisal sayyed', '1234567890', 102000.00, 0.00, 120360.00, '2026-06-24 16:25:34', NULL, '2026-06-24 16:25:34', 18360.00),
(6, 'INV-1782321028975', 'Walk-in Customer', '', 1000.00, 0.00, 1180.00, '2026-06-24 17:10:28', NULL, '2026-06-24 17:10:28', 180.00),
(7, 'INV-1783327868647', 'faisal sayyed', '1234567890', 19500.00, 0.00, 23010.00, '2026-07-06 08:51:08', NULL, '2026-07-06 08:51:08', 3510.00),
(8, 'INV-1783355245989', 'Mushraf Sayyed', '93836383863', 14000.00, 0.00, 16520.00, '2026-07-06 16:27:25', NULL, '2026-07-06 16:27:25', 2520.00),
(9, 'INV-1783356744572', 'Mushraf Sayyed', '93836383863', 17000.00, 0.00, 20060.00, '2026-07-06 16:52:24', NULL, '2026-07-06 16:52:24', 3060.00),
(10, 'INV-1783437654440', 'Arshad Sayyed', '706353626', 4000.00, 0.00, 4720.00, '2026-07-07 15:20:54', NULL, '2026-07-07 15:20:54', 720.00),
(11, 'INV-1783437694148', 'Tanmay Bhise', '9356935493', 2000.00, 0.00, 2360.00, '2026-07-07 15:21:34', NULL, '2026-07-07 15:21:34', 360.00);

-- --------------------------------------------------------

--
-- Table structure for table `bill_items`
--

CREATE TABLE `bill_items` (
  `id` int(11) NOT NULL,
  `bill_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(100) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bill_items`
--

INSERT INTO `bill_items` (`id`, `bill_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `total`, `qty`, `price`, `created_at`) VALUES
(1, 3, 15, 'Wireless Mouse', 0, 0.00, 1500.00, 3, 500.00, '2026-06-21 06:51:47'),
(2, 3, 17, 'Speaker', 0, 0.00, 10000.00, 2, 5000.00, '2026-06-21 06:51:47'),
(3, 3, 21, 'USB cable', 0, 0.00, 1000.00, 2, 500.00, '2026-06-21 06:51:47'),
(4, 4, 15, 'Wireless Mouse', 0, 0.00, 1500.00, 3, 500.00, '2026-06-21 10:06:05'),
(5, 4, 21, 'USB cable', 0, 0.00, 1500.00, 3, 500.00, '2026-06-21 10:06:05'),
(6, 4, 17, 'Speaker', 0, 0.00, 15000.00, 3, 5000.00, '2026-06-21 10:06:05'),
(7, 5, 1, 'Hp Laptop g6', 0, 0.00, 85000.00, 1, 85000.00, '2026-06-24 09:25:34'),
(8, 5, 16, 'Router', 0, 0.00, 6000.00, 2, 3000.00, '2026-06-24 09:25:34'),
(9, 5, 17, 'Speaker', 0, 0.00, 10000.00, 2, 5000.00, '2026-06-24 09:25:34'),
(10, 5, 21, 'USB cable', 0, 0.00, 1000.00, 2, 500.00, '2026-06-24 09:25:34'),
(11, 6, 21, 'USB cable', 0, 0.00, 1000.00, 2, 500.00, '2026-06-24 10:10:28'),
(12, 7, 22, 'Airpods', 0, 0.00, 8000.00, 4, 2000.00, '2026-07-06 01:51:08'),
(13, 7, 16, 'Router', 0, 0.00, 9000.00, 3, 3000.00, '2026-07-06 01:51:08'),
(14, 7, 21, 'USB cable', 0, 0.00, 2500.00, 5, 500.00, '2026-07-06 01:51:08'),
(15, 8, 22, 'Airpods', 0, 0.00, 4000.00, 2, 2000.00, '2026-07-06 09:27:25'),
(16, 8, 17, 'Speaker', 0, 0.00, 10000.00, 2, 5000.00, '2026-07-06 09:27:25'),
(17, 9, 23, 'POCO M7 plus 5G', 0, 0.00, 17000.00, 1, 17000.00, '2026-07-06 09:52:24'),
(18, 10, 22, 'Airpods', 0, 0.00, 4000.00, 2, 2000.00, '2026-07-07 08:20:54'),
(19, 11, 21, 'USB cable', 0, 0.00, 2000.00, 4, 500.00, '2026-07-07 08:21:34');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `phone`, `email`, `created_at`) VALUES
(5, 'faisal sayyed', '1234567890', 'faisalsayyed07@gmail.com', '2026-05-15 21:02:25'),
(6, 'Tanmay Bhise', '9356935493', 'tanmaybhise13@gmail.com', '2026-05-16 07:41:55'),
(7, 'Sameer Sayyed', '9263463456', 'sameersayyed07@gmail.com', '2026-05-16 07:42:54'),
(8, 'nikhil', '65233725725', 'nikhil07@gmail.com', '2026-05-29 10:45:01'),
(9, 'Arshad Sayyed', '706353626', 'arshadsayyed26@gmail.com', '2026-06-13 15:13:52'),
(10, 'Mushraf Sayyed', '93836383863', 'mushraf13@gmail.com', '2026-07-06 16:26:35');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `category` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `category`, `price`, `stock`, `status`, `created_at`) VALUES
(1, 'Hp Laptop g6', 'Electronics', 85000.00, 29, 'active', '2026-05-15 20:59:57'),
(15, 'Wireless Mouse', 'Accessories', 500.00, 4, 'active', '2026-05-16 07:39:20'),
(16, 'Router', 'Electronics', 3000.00, 15, 'active', '2026-05-16 20:11:07'),
(17, 'Speaker', 'Electronics', 5000.00, 6, 'active', '2026-05-16 20:12:25'),
(21, 'USB cable', 'Electronics', 500.00, 12, 'active', '2026-06-13 15:12:28'),
(22, 'Airpods', 'Electronics', 2000.00, 12, 'active', '2026-07-06 08:48:11'),
(23, 'POCO M7 plus 5G', 'Electronics', 17000.00, 14, 'active', '2026-07-06 16:52:11');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(200) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `sale_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `invoice_no` varchar(50) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `product_id`, `product_name`, `quantity`, `unit_price`, `total_amount`, `sale_date`, `invoice_no`) VALUES
(1, 11, 'Hp Laptop g6', 1, 85000.00, 85000.00, '2026-05-16 07:24:11', ''),
(2, 15, 'Wireless Mouse', 5, 500.00, 2500.00, '2026-05-16 07:43:19', ''),
(3, 15, 'Wireless Mouse', 1, 500.00, 500.00, '2026-05-16 19:17:12', ''),
(4, 15, 'Wireless Mouse', 4, 500.00, 2000.00, '2026-05-16 19:17:12', ''),
(5, 15, '', 3, 0.00, 1500.00, '2026-06-21 13:51:47', 'INV-1782049907235'),
(6, 17, '', 2, 0.00, 10000.00, '2026-06-21 13:51:47', 'INV-1782049907235'),
(7, 21, '', 2, 0.00, 1000.00, '2026-06-21 13:51:47', 'INV-1782049907235'),
(8, 15, '', 3, 0.00, 1500.00, '2026-06-21 17:06:05', 'INV-1782061565197'),
(9, 21, '', 3, 0.00, 1500.00, '2026-06-21 17:06:05', 'INV-1782061565197'),
(10, 17, '', 3, 0.00, 15000.00, '2026-06-21 17:06:05', 'INV-1782061565197'),
(11, 1, '', 1, 0.00, 85000.00, '2026-06-24 16:25:34', 'INV-1782318334246'),
(12, 16, '', 2, 0.00, 6000.00, '2026-06-24 16:25:34', 'INV-1782318334246'),
(13, 17, '', 2, 0.00, 10000.00, '2026-06-24 16:25:34', 'INV-1782318334246'),
(14, 21, '', 2, 0.00, 1000.00, '2026-06-24 16:25:34', 'INV-1782318334246'),
(15, 21, '', 2, 0.00, 1000.00, '2026-06-24 17:10:28', 'INV-1782321028975'),
(16, 22, '', 4, 0.00, 8000.00, '2026-07-06 08:51:08', 'INV-1783327868647'),
(17, 16, '', 3, 0.00, 9000.00, '2026-07-06 08:51:08', 'INV-1783327868647'),
(18, 21, '', 5, 0.00, 2500.00, '2026-07-06 08:51:08', 'INV-1783327868647'),
(19, 22, '', 2, 0.00, 4000.00, '2026-07-06 16:27:25', 'INV-1783355245989'),
(20, 17, '', 2, 0.00, 10000.00, '2026-07-06 16:27:25', 'INV-1783355245989'),
(21, 23, '', 1, 0.00, 17000.00, '2026-07-06 16:52:24', 'INV-1783356744572'),
(22, 22, '', 2, 0.00, 4000.00, '2026-07-07 15:20:54', 'INV-1783437654440'),
(23, 21, '', 4, 0.00, 2000.00, '2026-07-07 15:21:34', 'INV-1783437694148');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `name`, `created_at`) VALUES
(1, 'admin', 'admin123', 'admin', 'Administrator', '2026-05-15 20:31:47'),
(2, 'staff', 'staff123', 'staff', 'Staff Member', '2026-05-15 20:31:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bills`
--
ALTER TABLE `bills`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bill_items`
--
ALTER TABLE `bill_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bill_id` (`bill_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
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
-- AUTO_INCREMENT for table `bills`
--
ALTER TABLE `bills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `bill_items`
--
ALTER TABLE `bill_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bill_items`
--
ALTER TABLE `bill_items`
  ADD CONSTRAINT `bill_items_ibfk_1` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
