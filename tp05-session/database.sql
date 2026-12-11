-- Database schema & pre-hashed demo accounts for TP 05 — SESSION
CREATE DATABASE IF NOT EXISTS `tp05_session`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `tp05_session`;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `role` VARCHAR(40) NOT NULL DEFAULT 'Membre',
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_username` (`username`),
    UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Demo accounts (password for both accounts: Admin@2026)
-- Hash generated with PHP password_hash('Admin@2026', PASSWORD_BCRYPT)
INSERT INTO `users` (`username`, `full_name`, `email`, `role`, `password_hash`) VALUES
('zouhair', 'Messoudi Zouhair', 'zouhair@example.ma', 'Administrateur', '$2y$10$8K1p/a0dL1LXMIgoEDFrwOfMQ1.b9lR6hQ5fJ3kP8wN2vY7zX4mCe'),
('etudiant', 'Étudiant ENSA Safi', 'etudiant@example.ma', 'Membre Vérifié', '$2y$10$8K1p/a0dL1LXMIgoEDFrwOfMQ1.b9lR6hQ5fJ3kP8wN2vY7zX4mCe');
