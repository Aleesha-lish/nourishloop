CREATE DATABASE IF NOT EXISTS `nourishloop` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nourishloop`;

CREATE TABLE IF NOT EXISTS `organizations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(180) NOT NULL,
    `charity_number` VARCHAR(60) DEFAULT NULL,
    `contact_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(190) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `address` VARCHAR(255) NOT NULL,
    `postcode` VARCHAR(12) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `verification_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `organization_id` INT UNSIGNED DEFAULT NULL,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(190) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('donor', 'recipient', 'charity', 'admin') NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `address` VARCHAR(255) DEFAULT NULL,
    `postcode` VARCHAR(12) DEFAULT NULL,
    `reward_points` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_users_organization` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `donations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `donor_id` INT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT NOT NULL,
    `category` ENUM('bakery', 'produce', 'dairy', 'meals', 'packaged', 'other') NOT NULL,
    `quantity` DECIMAL(10,2) NOT NULL,
    `unit` VARCHAR(30) NOT NULL,
    `servings` INT UNSIGNED NOT NULL DEFAULT 1,
    `weight_kg` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `allergens` VARCHAR(255) DEFAULT NULL,
    `storage_type` ENUM('ambient', 'chilled', 'frozen') NOT NULL,
    `storage_instructions` VARCHAR(255) DEFAULT NULL,
    `use_by` DATETIME NOT NULL,
    `pickup_start` DATETIME NOT NULL,
    `pickup_end` DATETIME NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `postcode` VARCHAR(12) NOT NULL,
    `status` ENUM('available', 'reserved', 'collected', 'expired', 'cancelled') NOT NULL DEFAULT 'available',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_donations_donor` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_donations_status_expiry` (`status`, `use_by`),
    INDEX `idx_donations_category` (`category`),
    INDEX `idx_donations_postcode` (`postcode`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `saved_donations` (
    `user_id` INT UNSIGNED NOT NULL,
    `donation_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `donation_id`),
    CONSTRAINT `fk_saved_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_saved_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE,
    INDEX `idx_saved_donation` (`donation_id`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `donation_requests` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `donation_id` INT UNSIGNED NOT NULL,
    `recipient_id` INT UNSIGNED NOT NULL,
    `quantity` DECIMAL(10,2) NOT NULL,
    `message` TEXT DEFAULT NULL,
    `status` ENUM('pending', 'approved', 'rejected', 'collected', 'cancelled') NOT NULL DEFAULT 'pending',
    `requested_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `decided_at` DATETIME DEFAULT NULL,
    CONSTRAINT `fk_requests_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_requests_recipient` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_requests_status` (`status`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `collections` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `request_id` INT UNSIGNED NOT NULL UNIQUE,
    `donation_id` INT UNSIGNED NOT NULL,
    `recipient_id` INT UNSIGNED NOT NULL,
    `collector_id` INT UNSIGNED NOT NULL,
    `charity_id` INT UNSIGNED DEFAULT NULL,
    `servings_shared` INT UNSIGNED NOT NULL,
    `weight_kg` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `notes` VARCHAR(255) DEFAULT NULL,
    `collected_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_collections_request` FOREIGN KEY (`request_id`) REFERENCES `donation_requests` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_collections_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_collections_recipient` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_collections_collector` FOREIGN KEY (`collector_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_collections_charity` FOREIGN KEY (`charity_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL,
    INDEX `idx_collections_date` (`collected_at`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `reward_transactions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `donation_id` INT UNSIGNED NOT NULL,
    `points` INT UNSIGNED NOT NULL,
    `reason` VARCHAR(180) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_rewards_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rewards_donation` FOREIGN KEY (`donation_id`) REFERENCES `donations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `wellness_checkins` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `checkin_date` DATE NOT NULL,
    `food_access` ENUM('low', 'steady', 'good') NOT NULL,
    `meals_accessed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `notes` VARCHAR(500) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_wellness_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_wellness_user_date` (`user_id`, `checkin_date`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `reviews` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `review` TEXT NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_reviews_user` (`user_id`),
    INDEX `idx_reviews_status` (`status`, `created_at`),
    CONSTRAINT `chk_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `funding_campaigns` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(180) NOT NULL,
    `slug` VARCHAR(190) NOT NULL UNIQUE,
    `summary` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `goal_amount` DECIMAL(10,2) NOT NULL,
    `image` VARCHAR(255) NOT NULL,
    `payment_instructions` TEXT DEFAULT NULL,
    `status` ENUM('active', 'closed') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `chk_campaign_goal` CHECK (`goal_amount` > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `funding_contributions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `contributor_name` VARCHAR(120) NOT NULL,
    `contributor_email` VARCHAR(190) NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `message` VARCHAR(500) DEFAULT NULL,
    `reference` VARCHAR(40) NOT NULL UNIQUE,
    `status` ENUM('pending', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_funding_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `funding_campaigns` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_funding_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `chk_contribution_amount` CHECK (`amount` > 0),
    INDEX `idx_funding_status` (`status`, `created_at`),
    INDEX `idx_funding_campaign_status` (`campaign_id`, `status`)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(120) NOT NULL,
    `details` VARCHAR(500) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB;
