-- Database schema and sample seed data for TP 01 — CRUD
CREATE DATABASE IF NOT EXISTS `tp01_crud`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `tp01_crud`;

CREATE TABLE IF NOT EXISTS `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `category` VARCHAR(60) NOT NULL,
    `price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `stock` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_category` (`category`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample seed records
INSERT INTO `products` (`name`, `category`, `price`, `stock`, `created_at`) VALUES
('MacBook Pro 14" M3', 'Computers', 1999.00, 12, '2026-12-01 09:15:00'),
('Logitech MX Master 3S', 'Accessories', 99.99, 45, '2026-12-02 11:30:00'),
('Dell UltraSharp 27" 4K', 'Monitors', 549.50, 18, '2026-12-03 14:20:00'),
('Keychron Q1 Pro Mechanical Keyboard', 'Accessories', 189.00, 27, '2026-12-04 16:45:00'),
('Sony WH-1000XM5 Headphones', 'Audio', 348.00, 31, '2026-12-05 10:05:00'),
('Samsung 990 PRO 2TB NVMe SSD', 'Storage', 169.99, 50, '2026-12-06 17:50:00');
