-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Nov 04, 2025 at 12:39 PM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `health`
--
CREATE DATABASE IF NOT EXISTS `health` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `health`;

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
CREATE TABLE IF NOT EXISTS `admins` (
  `admin_id` int NOT NULL AUTO_INCREMENT,
  `admin_name` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `email` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`admin_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `admin_name`, `password`, `created_at`, `email`) VALUES
(1, 'Goutham Krishna', '$2y$10$co79RGJqtj5fGCd44NXlfOHqqlRtnhH63VR67QlckDHOnlFE.x5Ra', '2025-10-04 03:12:45', 'goutham23@gmail.com');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
CREATE TABLE IF NOT EXISTS `appointments` (
  `appointment_id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `doctor_id` int NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `purpose_of_visit` text NOT NULL,
  `booked_at` datetime NOT NULL,
  `status` varchar(100) NOT NULL DEFAULT 'pending',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`appointment_id`),
  UNIQUE KEY `unique_slot` (`doctor_id`,`appointment_date`,`appointment_time`),
  KEY `patient_id` (`patient_id`)
) ENGINE=MyISAM AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`appointment_id`, `patient_id`, `doctor_id`, `appointment_date`, `appointment_time`, `purpose_of_visit`, `booked_at`, `status`, `updated_at`) VALUES
(15, 4, 1, '2025-10-22', '12:40:00', 'jjhjj', '0000-00-00 00:00:00', 'Scheduled', '2025-10-15 22:38:25'),
(11, 6, 3, '2025-10-06', '12:10:00', 'asacc', '2025-10-03 10:02:06', 'Viewing', '2025-10-16 04:12:07'),
(14, 4, 1, '2025-10-09', '16:20:00', 'fdf', '2025-10-04 17:33:40', 'approved', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

DROP TABLE IF EXISTS `doctors`;
CREATE TABLE IF NOT EXISTS `doctors` (
  `doctor_id` int NOT NULL AUTO_INCREMENT,
  `specialty_id` int NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `title` varchar(50) DEFAULT NULL,
  `bio` text,
  `consultation_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `phone_number` varchar(20) DEFAULT NULL,
  `rating` varchar(15) DEFAULT NULL,
  `availability_status` varchar(100) DEFAULT 'Available',
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`doctor_id`),
  UNIQUE KEY `email` (`email`),
  KEY `specialty_id` (`specialty_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`doctor_id`, `specialty_id`, `first_name`, `last_name`, `email`, `password`, `title`, `bio`, `consultation_fee`, `phone_number`, `rating`, `availability_status`, `image_url`, `created_at`) VALUES
(1, 1, 'Samuel', 'T Thomas', 'samuel123@gmail.com', '', 'Cardiologist', 'cardio', 299.00, '7902901032', '3', '1', '../includes/images/doc_1_1759543871.jpg', '2025-10-04 02:07:40'),
(3, 2, 'Dodvin', 'Paulose', 'dodvin28@gmail.com', '$2y$10$s8SidEXzm9VRFqTcjxF1P.1SntOlSLZXbM0aYNsryWgpUKnPH3RoW', 'Pulmonologist', 'Deals with pulmonary illness and diseases', 200.00, '7902901032', '4', 'Available', '../includes/images/doc_3_1759543784.png', '2025-10-04 02:07:40');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_availability`
--

DROP TABLE IF EXISTS `doctor_availability`;
CREATE TABLE IF NOT EXISTS `doctor_availability` (
  `availability_id` int NOT NULL AUTO_INCREMENT,
  `doctor_id` int NOT NULL,
  `day_of_week` enum('Mon','Tue','Wed','Thu','Fri','Sat','Sun') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `slot_duration_min` int NOT NULL,
  `is_active` varchar(10) DEFAULT '1',
  PRIMARY KEY (`availability_id`),
  UNIQUE KEY `unique_schedule` (`doctor_id`,`day_of_week`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `doctor_availability`
--

INSERT INTO `doctor_availability` (`availability_id`, `doctor_id`, `day_of_week`, `start_time`, `end_time`, `slot_duration_min`, `is_active`) VALUES
(5, 3, 'Mon', '10:30:00', '14:30:00', 10, '1'),
(4, 1, 'Thu', '09:40:00', '18:40:00', 20, '1');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

DROP TABLE IF EXISTS `patients`;
CREATE TABLE IF NOT EXISTS `patients` (
  `patient_id` int NOT NULL AUTO_INCREMENT,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `address` text,
  `gender` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`patient_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`patient_id`, `first_name`, `last_name`, `email`, `password`, `phone_number`, `date_of_birth`, `address`, `gender`, `created_at`, `updated_at`, `avatar_url`) VALUES
(4, 'Vishnu ', 'Radhakrishnan', 'vishnu23@gmail.com', '$2y$10$6t6k2BT/4KQE8L82puheC.UdqzthO6UAf8WBuuK6JMMb.e2gH9GZC', '8993787388', '2005-12-15', 'Muvattupuzha', 'Male', '2025-10-02 07:14:13', NULL, NULL),
(8, 'Riya', 'Nazeem', 'riya12@gmail.com', '$2y$10$KFlPZhfiywNLMLD8blLu5.fAQRh1fatorAJqTGeboOuRL4zF/unL6', '8993787389', '2005-06-15', 'Muvattupuzha', 'Female', '2025-10-04 00:49:53', NULL, '../includes/images/patient_68e0bc89e2e02.jpg'),
(6, 'Vishnu', 'Radhakrishnan', 'vishnu22@gmail.com', '$2y$10$sffJPmAEQ1OOHRl4ohsiiOx8.gIURANPFQ7nxShvCnHdbJG/6/Bwm', '8993787388', '2005-07-06', 'Muvattupuzha', 'Male', '2025-10-03 04:31:31', NULL, '../includes/images/pat_6_1759544884.jpg'),
(9, 'Samuel', 'T Thomas', 'samuel@gmail.com', '$2y$10$JmWBwg81WXPJI1869wqXEu4pS0yjffZPjK4iSEcphMukCMcqFV66e', '7902901032', '2003-01-03', 'piravom', 'Male', '2025-11-03 13:04:24', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `patient_notes`
--

DROP TABLE IF EXISTS `patient_notes`;
CREATE TABLE IF NOT EXISTS `patient_notes` (
  `note_id` int NOT NULL AUTO_INCREMENT,
  `patient_id` int NOT NULL,
  `doctor_id` int NOT NULL,
  `note_text` text NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`note_id`),
  KEY `patient_id` (`patient_id`),
  KEY `doctor_id` (`doctor_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `patient_notes`
--

INSERT INTO `patient_notes` (`note_id`, `patient_id`, `doctor_id`, `note_text`, `created_at`) VALUES
(1, 4, 3, 's', '2025-10-03 09:35:30'),
(2, 8, 1, 'dkuhdckdwj', '2025-10-04 06:39:56'),
(3, 6, 3, 'Dolo 650', '2025-10-04 17:36:47');

-- --------------------------------------------------------

--
-- Table structure for table `ratings_reviews`
--

DROP TABLE IF EXISTS `ratings_reviews`;
CREATE TABLE IF NOT EXISTS `ratings_reviews` (
  `review_id` int NOT NULL AUTO_INCREMENT,
  `doctor_id` int NOT NULL,
  `patient_id` int NOT NULL,
  `rating` int NOT NULL,
  `review_text` text,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `unique_review` (`doctor_id`,`patient_id`),
  KEY `patient_id` (`patient_id`)
) ;

--
-- Dumping data for table `ratings_reviews`
--

INSERT INTO `ratings_reviews` (`review_id`, `doctor_id`, `patient_id`, `rating`, `review_text`, `created_at`) VALUES
(8, 1, 4, 3, 'ee', '2025-10-16 09:32:08');

-- --------------------------------------------------------

--
-- Table structure for table `specialties`
--

DROP TABLE IF EXISTS `specialties`;
CREATE TABLE IF NOT EXISTS `specialties` (
  `specialty_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text,
  PRIMARY KEY (`specialty_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `specialties`
--

INSERT INTO `specialties` (`specialty_id`, `name`, `description`) VALUES
(1, 'Cardiology', 'Cardiology Department is a specialized unit within a hospital dedicated to the diagnosis, treatment, and prevention of heart-related conditions.'),
(2, 'Bronchology', 'It offers comprehensive care for all respiratory diseases from consultation, diagnostic pulmonary (lung) function assessment, interventions for respiratory diseases (Bronchoscopy, thoracoscopy) and surgeries for thoracic surgery under one roof.');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
