-- ============================================================
-- ElectMonitor — Database for phpMyAdmin import
-- File: election_monitor.sql
-- Import: phpMyAdmin → Import → Choose this file → Go
-- Demo password for all users: password123
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

DROP DATABASE IF EXISTS `election_monitor`;
CREATE DATABASE `election_monitor` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `election_monitor`;

-- --------------------------------------------------------
-- Table: states
-- --------------------------------------------------------
CREATE TABLE `states` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `code` VARCHAR(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: lgas
-- --------------------------------------------------------
CREATE TABLE `lgas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `state_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `state_id` (`state_id`),
  CONSTRAINT `lgas_ibfk_1` FOREIGN KEY (`state_id`) REFERENCES `states` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: wards
-- --------------------------------------------------------
CREATE TABLE `wards` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `lga_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `lga_id` (`lga_id`),
  CONSTRAINT `wards_ibfk_1` FOREIGN KEY (`lga_id`) REFERENCES `lgas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: polling_units
-- --------------------------------------------------------
CREATE TABLE `polling_units` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `ward_id` INT NOT NULL,
  `registered_voters` INT NOT NULL DEFAULT 0,
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `radius_meters` INT NOT NULL DEFAULT 200,
  `status` ENUM('open','closed','submitted') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `ward_id` (`ward_id`),
  CONSTRAINT `polling_units_ibfk_1` FOREIGN KEY (`ward_id`) REFERENCES `wards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','agent') NOT NULL DEFAULT 'agent',
  `status` ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending',
  `polling_unit_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `polling_unit_id` (`polling_unit_id`),
  CONSTRAINT `fk_users_polling_unit` FOREIGN KEY (`polling_unit_id`) REFERENCES `polling_units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: elections
-- --------------------------------------------------------
CREATE TABLE `elections` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `election_date` DATE NOT NULL,
  `status` ENUM('upcoming','ongoing','closed','collated') NOT NULL DEFAULT 'upcoming',
  `description` TEXT,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: candidates
-- --------------------------------------------------------
CREATE TABLE `candidates` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `election_id` INT NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `party_name` VARCHAR(100) NOT NULL,
  `party_abbrev` VARCHAR(20) NOT NULL,
  `photo` VARCHAR(255) DEFAULT NULL,
  `color_hex` VARCHAR(7) DEFAULT '#1a5f4a',
  PRIMARY KEY (`id`),
  KEY `election_id` (`election_id`),
  CONSTRAINT `candidates_ibfk_1` FOREIGN KEY (`election_id`) REFERENCES `elections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: results
-- --------------------------------------------------------
CREATE TABLE `results` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `election_id` INT NOT NULL,
  `polling_unit_id` INT NOT NULL,
  `agent_id` INT NOT NULL,
  `accredited_voters` INT NOT NULL DEFAULT 0,
  `total_votes_cast` INT NOT NULL DEFAULT 0,
  `rejected_votes` INT NOT NULL DEFAULT 0,
  `result_sheet_path` VARCHAR(255) DEFAULT NULL,
  `latitude` DECIMAL(10,7) DEFAULT NULL,
  `longitude` DECIMAL(10,7) DEFAULT NULL,
  `location_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `location_distance_m` DECIMAL(10,2) DEFAULT NULL,
  `status` ENUM('pending','verified','rejected','collated') NOT NULL DEFAULT 'pending',
  `admin_notes` TEXT,
  `submitted_at` DATETIME NOT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `verified_by` INT DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_election_pu` (`election_id`,`polling_unit_id`),
  KEY `polling_unit_id` (`polling_unit_id`),
  KEY `agent_id` (`agent_id`),
  KEY `verified_by` (`verified_by`),
  CONSTRAINT `results_ibfk_1` FOREIGN KEY (`election_id`) REFERENCES `elections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `results_ibfk_2` FOREIGN KEY (`polling_unit_id`) REFERENCES `polling_units` (`id`) ON DELETE CASCADE,
  CONSTRAINT `results_ibfk_3` FOREIGN KEY (`agent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `results_ibfk_4` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: result_votes
-- --------------------------------------------------------
CREATE TABLE `result_votes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `result_id` INT NOT NULL,
  `candidate_id` INT NOT NULL,
  `votes` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_result_candidate` (`result_id`,`candidate_id`),
  KEY `candidate_id` (`candidate_id`),
  CONSTRAINT `result_votes_ibfk_1` FOREIGN KEY (`result_id`) REFERENCES `results` (`id`) ON DELETE CASCADE,
  CONSTRAINT `result_votes_ibfk_2` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: location_logs
-- --------------------------------------------------------
CREATE TABLE `location_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `result_id` INT DEFAULT NULL,
  `latitude` DECIMAL(10,7) NOT NULL,
  `longitude` DECIMAL(10,7) NOT NULL,
  `accuracy_m` DECIMAL(10,2) DEFAULT NULL,
  `action` VARCHAR(50) NOT NULL DEFAULT 'checkin',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `result_id` (`result_id`),
  CONSTRAINT `location_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `location_logs_ibfk_2` FOREIGN KEY (`result_id`) REFERENCES `results` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: activity_logs
-- --------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Seed data
-- --------------------------------------------------------
INSERT INTO `states` (`id`, `name`, `code`) VALUES
(1, 'Lagos', 'LA'),
(2, 'FCT', 'FC'),
(3, 'Kano', 'KN');

INSERT INTO `lgas` (`id`, `state_id`, `name`) VALUES
(1, 1, 'Ikeja'),
(2, 1, 'Eti-Osa'),
(3, 2, 'Municipal Area Council'),
(4, 3, 'Nassarawa');

INSERT INTO `wards` (`id`, `lga_id`, `name`) VALUES
(1, 1, 'Ikeja GRA'),
(2, 1, 'Alausa'),
(3, 2, 'Victoria Island'),
(4, 3, 'Garki'),
(5, 4, 'Hotoro');

INSERT INTO `polling_units` (`id`, `code`, `name`, `ward_id`, `registered_voters`, `latitude`, `longitude`, `radius_meters`, `status`) VALUES
(1, 'PU-LA-001', 'Ikeja City Hall', 1, 850, 6.6018000, 3.3515000, 250, 'open'),
(2, 'PU-LA-002', 'Alausa Secretariat', 2, 920, 6.6180000, 3.3605000, 250, 'open'),
(3, 'PU-LA-003', 'VI Primary School', 3, 780, 6.4281000, 3.4219000, 250, 'open'),
(4, 'PU-FC-001', 'Garki Area 2 School', 4, 1100, 9.0350000, 7.4890000, 300, 'open'),
(5, 'PU-KN-001', 'Hotoro Primary School', 5, 980, 11.9780000, 8.5620000, 250, 'open');

-- All demo passwords = password123
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `status`, `polling_unit_id`) VALUES
(1, 'System Administrator', 'admin@election.gov', '08000000001', '$2y$10$ON.IFxp2GURsKR1xQutkO.U5bizDmn/tSAR75BHLtEY3uYqfdVkSC', 'admin', 'active', NULL),
(2, 'Amina Yusuf', 'amina@agent.gov', '08011112222', '$2y$10$ON.IFxp2GURsKR1xQutkO.U5bizDmn/tSAR75BHLtEY3uYqfdVkSC', 'agent', 'active', 1),
(3, 'Chidi Okonkwo', 'chidi@agent.gov', '08022223333', '$2y$10$ON.IFxp2GURsKR1xQutkO.U5bizDmn/tSAR75BHLtEY3uYqfdVkSC', 'agent', 'active', 2),
(4, 'Fatima Bello', 'fatima@agent.gov', '08033334444', '$2y$10$ON.IFxp2GURsKR1xQutkO.U5bizDmn/tSAR75BHLtEY3uYqfdVkSC', 'agent', 'pending', 3);

INSERT INTO `elections` (`id`, `title`, `election_date`, `status`, `description`) VALUES
(1, '2026 General Election - Presidential', '2026-02-25', 'ongoing', 'National presidential election result collection and monitoring.');

INSERT INTO `candidates` (`id`, `election_id`, `full_name`, `party_name`, `party_abbrev`, `color_hex`) VALUES
(1, 1, 'Adaobi Nwosu', 'Progressive Alliance Party', 'PAP', '#1a5f4a'),
(2, 1, 'Ibrahim Musa', 'National Unity Congress', 'NUC', '#c45c26'),
(3, 1, 'Grace Okoro', 'People First Movement', 'PFM', '#2c5f8a'),
(4, 1, 'Tunde Adebayo', 'Democratic Renewal Party', 'DRP', '#8b4513');

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
