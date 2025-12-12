-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 11, 2025 at 12:00 PM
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
-- Database: `inventory_management_system`
--
CREATE DATABASE IF NOT EXISTS `inventory_management_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `inventory_management_system`;

-- --------------------------------------------------------

--
-- Table structure for table `inventory3`
--

DROP TABLE IF EXISTS `inventory3`;
CREATE TABLE `inventory3` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_name` varchar(100) NOT NULL,
  `model` varchar(50) NOT NULL,
  `product` varchar(50) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  INDEX `idx_brand` (`brand_name`),
  INDEX `idx_product` (`product`),
  INDEX `idx_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory3`
--

INSERT INTO `inventory3` (`id`, `brand_name`, `model`, `product`, `quantity`, `price`, `date`) VALUES
(1, 'Toyota', 'Camry', 'Sedan', 50, 35000.00, '2025-12-01'),
(2, 'Honda', 'Civic', 'Sedan', 45, 28000.00, '2025-12-02'),
(3, 'Ford', 'F-150', 'Truck', 30, 45000.00, '2025-12-03'),
(4, 'BMW', 'X5', 'SUV', 20, 65000.00, '2025-12-04'),
(5, 'Mercedes', 'C-Class', 'Sedan', 25, 55000.00, '2025-12-05'),
(6, 'Audi', 'A4', 'Sedan', 35, 48000.00, '2025-12-06'),
(7, 'Tesla', 'Model 3', 'Electric', 40, 42000.00, '2025-12-07'),
(8, 'Porsche', '911', 'Sports Car', 10, 120000.00, '2025-12-08'),
(9, 'Chevrolet', 'Silverado', 'Truck', 28, 52000.00, '2025-12-09'),
(10, 'Nissan', 'Altima', 'Sedan', 55, 26000.00, '2025-12-10'),
(11, 'Lexus', 'RX350', 'SUV', 18, 58000.00, '2025-12-10'),
(12, 'Hyundai', 'Sonata', 'Sedan', 60, 24000.00, '2025-12-10'),
(13, 'Kia', 'Telluride', 'SUV', 22, 46000.00, '2025-12-11'),
(14, 'Volkswagen', 'Jetta', 'Sedan', 38, 23000.00, '2025-12-11'),
(15, 'Mazda', 'CX-5', 'SUV', 32, 32000.00, '2025-12-11');

-- --------------------------------------------------------

--
-- Table structure for table `login_auth`
--

DROP TABLE IF EXISTS `login_auth`;
CREATE TABLE `login_auth` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_username` (`username`),
  UNIQUE KEY `unique_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_auth`
--

INSERT INTO `login_auth` (`id`, `username`, `email`, `password`, `first_name`, `last_name`) VALUES
(1, 'admin', 'admin@inventory360.com', '$2y$12$VLYacuw8Xi/NX06HnTsWlea3ZnTZT/cduKarkTUKzeJOtTmd83dNW', 'Admin', 'User'),
(2, 'demo', 'demo@inventory360.com', '$2y$10$qr4zZYYVirn7mW3HPhmUF.iUEDRfMX1qRZcngeGjdiE1mwK8Pg/SO', 'Demo', 'User');

-- --------------------------------------------------------

--
-- Table structure for table `sell_inventory`
--

DROP TABLE IF EXISTS `sell_inventory`;
CREATE TABLE `sell_inventory` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_name` varchar(100) NOT NULL,
  `model` varchar(50) NOT NULL,
  `product` varchar(50) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  INDEX `idx_brand` (`brand_name`),
  INDEX `idx_product` (`product`),
  INDEX `idx_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sell_inventory`
--

INSERT INTO `sell_inventory` (`id`, `brand_name`, `model`, `product`, `quantity`, `price`, `date`) VALUES
(1, 'Toyota', 'Camry', 'Sedan', 5, 35000.00, '2025-12-01'),
(2, 'Honda', 'Civic', 'Sedan', 8, 28000.00, '2025-12-02'),
(3, 'Ford', 'F-150', 'Truck', 3, 45000.00, '2025-12-03'),
(4, 'BMW', 'X5', 'SUV', 2, 65000.00, '2025-12-05'),
(5, 'Tesla', 'Model 3', 'Electric', 6, 42000.00, '2025-12-07'),
(6, 'Mercedes', 'C-Class', 'Sedan', 4, 55000.00, '2025-12-08'),
(7, 'Porsche', '911', 'Sports Car', 1, 120000.00, '2025-12-09'),
(8, 'Audi', 'A4', 'Sedan', 3, 48000.00, '2025-12-09'),
(9, 'Lexus', 'RX350', 'SUV', 2, 58000.00, '2025-12-10'),
(10, 'Nissan', 'Altima', 'Sedan', 7, 26000.00, '2025-12-10'),
(11, 'Hyundai', 'Sonata', 'Sedan', 5, 24000.00, '2025-12-11'),
(12, 'Chevrolet', 'Silverado', 'Truck', 2, 52000.00, '2025-12-11');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive','vip') NOT NULL DEFAULT 'active',
  `total_orders` int(11) NOT NULL DEFAULT 0,
  `total_spent` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_email` (`email`),
  INDEX `idx_status` (`status`),
  INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `email`, `phone`, `address`, `city`, `state`, `zip_code`, `status`, `total_orders`, `total_spent`) VALUES
(1, 'John Smith', 'john.smith@email.com', '555-0101', '123 Main St', 'New York', 'NY', '10001', 'vip', 15, 125000.00),
(2, 'Sarah Johnson', 'sarah.j@email.com', '555-0102', '456 Oak Ave', 'Los Angeles', 'CA', '90001', 'active', 8, 85000.00),
(3, 'Michael Brown', 'michael.b@email.com', '555-0103', '789 Pine Rd', 'Chicago', 'IL', '60601', 'active', 5, 42000.00),
(4, 'Emily Davis', 'emily.d@email.com', '555-0104', '321 Elm St', 'Houston', 'TX', '77001', 'vip', 12, 98000.00),
(5, 'Robert Wilson', 'robert.w@email.com', '555-0105', '654 Maple Dr', 'Phoenix', 'AZ', '85001', 'active', 3, 28000.00),
(6, 'Jennifer Martinez', 'jennifer.m@email.com', '555-0106', '987 Cedar Ln', 'Philadelphia', 'PA', '19101', 'active', 6, 52000.00),
(7, 'David Anderson', 'david.a@email.com', '555-0107', '147 Birch Blvd', 'San Antonio', 'TX', '78201', 'vip', 10, 145000.00),
(8, 'Lisa Thompson', 'lisa.t@email.com', '555-0108', '258 Willow Way', 'San Diego', 'CA', '92101', 'active', 4, 36000.00),
(9, 'James Garcia', 'james.g@email.com', '555-0109', '369 Spruce St', 'Dallas', 'TX', '75201', 'inactive', 2, 18000.00),
(10, 'Amanda Lee', 'amanda.l@email.com', '555-0110', '741 Aspen Ave', 'San Jose', 'CA', '95101', 'active', 7, 78000.00);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

DROP TABLE IF EXISTS `purchase_orders`;
CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_number` varchar(50) NOT NULL,
  `supplier` varchar(100) NOT NULL,
  `items_count` int(11) NOT NULL DEFAULT 0,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `order_date` date NOT NULL,
  `expected_delivery` date DEFAULT NULL,
  `status` enum('pending','approved','ordered','received','completed','cancelled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_order_number` (`order_number`),
  INDEX `idx_status` (`status`),
  INDEX `idx_order_date` (`order_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `order_number`, `supplier`, `items_count`, `total_amount`, `order_date`, `expected_delivery`, `status`) VALUES
(1, 'PO-2025-001', 'Toyota Motors', 10, 350000.00, '2025-12-01', '2025-12-15', 'completed'),
(2, 'PO-2025-002', 'Honda Dealers', 8, 224000.00, '2025-12-03', '2025-12-18', 'approved'),
(3, 'PO-2025-003', 'Ford Auto', 5, 225000.00, '2025-12-05', '2025-12-20', 'pending'),
(4, 'PO-2025-004', 'BMW Group', 3, 195000.00, '2025-12-07', '2025-12-22', 'ordered'),
(5, 'PO-2025-005', 'Tesla Inc', 6, 252000.00, '2025-12-09', '2025-12-25', 'pending'),
(6, 'PO-2025-006', 'Mercedes Benz', 4, 220000.00, '2025-12-10', '2025-12-24', 'approved'),
(7, 'PO-2025-007', 'Audi Motors', 7, 336000.00, '2025-12-10', '2025-12-26', 'pending'),
(8, 'PO-2025-008', 'Lexus Dealers', 5, 290000.00, '2025-12-11', '2025-12-28', 'ordered');

-- --------------------------------------------------------

--
-- Table structure for table `dispatch_orders`
--

DROP TABLE IF EXISTS `dispatch_orders`;
CREATE TABLE `dispatch_orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_number` varchar(50) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `items_count` int(11) NOT NULL DEFAULT 0,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `shipping_address` text NOT NULL,
  `tracking_number` varchar(100) DEFAULT NULL,
  `carrier` varchar(50) DEFAULT NULL,
  `order_date` date NOT NULL,
  `dispatch_date` date DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `status` enum('pending','processing','shipped','in_transit','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_order_number` (`order_number`),
  INDEX `idx_status` (`status`),
  INDEX `idx_customer` (`customer_id`),
  INDEX `idx_order_date` (`order_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dispatch_orders`
--

INSERT INTO `dispatch_orders` (`id`, `order_number`, `customer_id`, `customer_name`, `items_count`, `total_amount`, `shipping_address`, `tracking_number`, `carrier`, `order_date`, `status`) VALUES
(1, 'DO-2025-001', 1, 'John Smith', 1, 35000.00, '123 Main St, New York, NY 10001', 'TRK123456789', 'FedEx', '2025-12-01', 'delivered'),
(2, 'DO-2025-002', 2, 'Sarah Johnson', 2, 56000.00, '456 Oak Ave, Los Angeles, CA 90001', 'TRK234567890', 'UPS', '2025-12-02', 'in_transit'),
(3, 'DO-2025-003', 3, 'Michael Brown', 1, 45000.00, '789 Pine Rd, Chicago, IL 60601', 'TRK345678901', 'DHL', '2025-12-03', 'shipped'),
(4, 'DO-2025-004', 4, 'Emily Davis', 1, 65000.00, '321 Elm St, Houston, TX 77001', NULL, NULL, '2025-12-05', 'processing'),
(5, 'DO-2025-005', 5, 'Robert Wilson', 1, 28000.00, '654 Maple Dr, Phoenix, AZ 85001', NULL, NULL, '2025-12-07', 'pending'),
(6, 'DO-2025-006', 6, 'Jennifer Martinez', 1, 48000.00, '987 Cedar Ln, Philadelphia, PA 19101', 'TRK456789012', 'FedEx', '2025-12-08', 'delivered'),
(7, 'DO-2025-007', 7, 'David Anderson', 2, 130000.00, '147 Birch Blvd, San Antonio, TX 78201', 'TRK567890123', 'UPS', '2025-12-09', 'in_transit'),
(8, 'DO-2025-008', 8, 'Lisa Thompson', 1, 42000.00, '258 Willow Way, San Diego, CA 92101', 'TRK678901234', 'DHL', '2025-12-10', 'shipped'),
(9, 'DO-2025-009', 10, 'Amanda Lee', 1, 55000.00, '741 Aspen Ave, San Jose, CA 95101', NULL, NULL, '2025-12-11', 'processing'),
(10, 'DO-2025-010', 1, 'John Smith', 1, 120000.00, '123 Main St, New York, NY 10001', NULL, NULL, '2025-12-11', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Sedan', 'Standard passenger cars'),
(2, 'SUV', 'Sport Utility Vehicles'),
(3, 'Truck', 'Pickup trucks and commercial vehicles'),
(4, 'Sports Car', 'High-performance sports vehicles'),
(5, 'Electric', 'Electric and hybrid vehicles'),
(6, 'Luxury', 'Premium luxury vehicles');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `email`, `phone`, `status`) VALUES
(1, 'Toyota Motors', 'James Wilson', 'james@toyota.com', '555-1001', 'active'),
(2, 'Honda Dealers', 'Lisa Chen', 'lisa@honda.com', '555-1002', 'active'),
(3, 'Ford Auto', 'Mark Johnson', 'mark@ford.com', '555-1003', 'active'),
(4, 'BMW Group', 'Anna Schmidt', 'anna@bmw.com', '555-1004', 'active'),
(5, 'Tesla Inc', 'David Lee', 'david@tesla.com', '555-1005', 'active');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
