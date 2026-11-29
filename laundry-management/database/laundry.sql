-- ==========================================================
-- Laundry Management System - Database Setup Script
-- Database Name: laundry_management
-- Technology: MySQL 8+ / MariaDB
-- ==========================================================

-- 1. Create the database if it doesn't already exist
CREATE DATABASE IF NOT EXISTS `laundry_management`
DEFAULT CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- 2. Switch to the newly created database
USE `laundry_management`;

-- 3. Create the `users` table for system authentication
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) NOT NULL DEFAULT 'Admin',
    `status` VARCHAR(20) NOT NULL DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Insert Default Administrator Account
-- Name: System Administrator
-- Email: admin@laundry.com
-- Password: Admin@123 (Secured using PHP password_hash with BCRYPT)
-- Role: Admin
-- Status: Active
INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`)
VALUES (
    'System Administrator',
    'admin@laundry.com',
    '$2y$10$rbhaMg7llCQoyTRjXoqp2OY4j5dEwB6Eg1H02Z8awoCI8Rt3J/kAq',
    'Admin',
    'Active'
)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `password` = VALUES(`password`),
    `role` = VALUES(`role`),
    `status` = VALUES(`status`);

-- 5. Create the `customers` table for Customer Management module
CREATE TABLE IF NOT EXISTS `customers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NULL,
    `address` TEXT NULL,
    `city` VARCHAR(100) NULL,
    `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Create the `services` catalog table
CREATE TABLE IF NOT EXISTS `services` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `category` VARCHAR(50) NOT NULL DEFAULT 'Standard',
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `unit` VARCHAR(20) NOT NULL DEFAULT 'piece',
    `description` TEXT NULL,
    `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default laundry services
INSERT INTO `services` (`name`, `category`, `price`, `unit`, `description`) VALUES
('Wash & Fold', 'Washing', 50.00, 'kg', 'Standard wash, dry, and neatly folded garments'),
('Wash & Iron', 'Washing', 70.00, 'piece', 'Machine wash with premium detergent and crisp steam iron'),
('Dry Clean - Shirt', 'Dry Cleaning', 80.00, 'piece', 'Professional chemical dry cleaning for cotton/silk shirts'),
('Dry Clean - Trousers / Jeans', 'Dry Cleaning', 90.00, 'piece', 'Gentle stain removal and dry cleaning for pants & trousers'),
('Dry Clean - Suit / Blazer (2-pc)', 'Dry Cleaning', 250.00, 'piece', 'Specialist dry cleaning for two-piece suits and jackets'),
('Dry Clean - Saree / Silk', 'Dry Cleaning', 200.00, 'piece', 'Delicate fabric care for silk, designer, and embroidered sarees'),
('Steam Press / Ironing', 'Ironing', 25.00, 'piece', 'High-pressure commercial steam pressing on hanger'),
('Blanket / Quilt Cleaning', 'Specialty', 250.00, 'piece', 'Heavy comforter and blanket deep washing and sanitization'),
('Curtain Cleaning', 'Specialty', 150.00, 'panel', 'Dust, allergen removal and steam finish for curtains')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 7. Create the `orders` table
CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(50) NOT NULL UNIQUE,
    `customer_id` INT NOT NULL,
    `order_date` DATE NOT NULL,
    `delivery_date` DATE NULL,
    `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('Pending', 'Partially Paid', 'Paid') NOT NULL DEFAULT 'Pending',
    `order_status` ENUM('Pending', 'In Progress', 'Ready for Delivery', 'Delivered', 'Cancelled') NOT NULL DEFAULT 'Pending',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_customer` (`customer_id`),
    INDEX `idx_order_status` (`order_status`),
    INDEX `idx_order_date` (`order_date`),
    CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Create the `order_items` table
CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `service_id` INT NULL,
    `item_name` VARCHAR(150) NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_order` (`order_id`),
    CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_order_items_service` FOREIGN KEY (`service_id`) REFERENCES `services`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


