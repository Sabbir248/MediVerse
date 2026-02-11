-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 11, 2026 at 03:32 PM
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
-- Database: `mediverse2_0`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action_id` int(10) UNSIGNED NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(10) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `status` enum('SUCCESS','FAILED','PENDING') DEFAULT 'SUCCESS',
  `additional_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_data`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at_date` date NOT NULL,
  `created_at_hour` int(2) NOT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL,
  `action_name` varchar(100) NOT NULL DEFAULT '',
  `action_description` text DEFAULT NULL,
  `action_severity_level` enum('INFO','WARNING','CRITICAL') DEFAULT 'INFO',
  `category_name` varchar(50) NOT NULL DEFAULT '',
  `category_description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action_id`, `entity_type`, `entity_id`, `description`, `ip_address`, `user_agent`, `status`, `additional_data`, `created_at`, `created_at_date`, `created_at_hour`, `deleted_at`, `deleted_by`, `action_name`, `action_description`, `action_severity_level`, `category_name`, `category_description`) VALUES
(1, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-01-29 11:26:18', '2026-01-29', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(2, 10, 3, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-01-29 11:26:42', '2026-01-29', 12, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(3, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-01-29 11:47:42', '2026-01-29', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(4, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-01-29 12:02:54', '2026-01-29', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(5, 10, 6, 'appointment', 5, 'Appointment booked with Dr. Md. Sabbir Rahman Samir on 2026-01-31', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"doctor_id\":3,\"doctor_name\":\"Md. Sabbir Rahman Samir\",\"appointment_date\":\"2026-01-31\",\"serial_number\":2,\"consultation_fee\":\"500.00\",\"patient_id\":10}', '2026-01-29 12:03:45', '2026-01-29', 13, NULL, NULL, 'APPOINTMENT_BOOKED', 'Appointment successfully booked', 'INFO', 'APPOINTMENT', 'Appointment related activities (booking, cancellation, status change)'),
(6, 10, 5, 'appointment', 7, 'Appointment booked with Dr. Md. Sabbir Rahman Samir on 2026-02-07', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"doctor_id\":3,\"doctor_name\":\"Md. Sabbir Rahman Samir\",\"appointment_date\":\"2026-02-07\",\"serial_number\":1,\"consultation_fee\":\"500.00\",\"patient_id\":10}', '2026-01-29 14:00:01', '2026-01-29', 15, NULL, NULL, 'APPOINTMENT_BOOKED', 'Appointment successfully booked', 'INFO', 'APPOINTMENT', 'Appointment related activities (booking, cancellation, status change)'),
(7, 10, 5, 'appointment', 8, 'Appointment booked with Dr. Dr. Badrul Alam on 2026-02-03', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"doctor_id\":1,\"doctor_name\":\"Dr. Badrul Alam\",\"appointment_date\":\"2026-02-03\",\"serial_number\":1,\"consultation_fee\":\"200.00\",\"patient_id\":10}', '2026-01-29 14:00:32', '2026-01-29', 15, NULL, NULL, 'APPOINTMENT_BOOKED', 'Appointment successfully booked', 'INFO', 'APPOINTMENT', 'Appointment related activities (booking, cancellation, status change)'),
(8, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-01-29 14:02:24', '2026-01-29', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(9, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-01-29 14:32:44', '2026-01-29', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(10, NULL, 2, 'user', NULL, 'Failed login attempt for email: ss@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\",\"role\":\"Technician\"}', '2026-01-29 14:41:24', '2026-01-29', 15, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(11, 16, 1, 'user', 16, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"s@gmail.com\",\"role\":\"Technician\"}', '2026-01-29 14:41:31', '2026-01-29', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(12, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-01-29 14:41:42', '2026-01-29', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(13, 16, 1, 'user', 16, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"s@gmail.com\",\"role\":\"Technician\"}', '2026-01-29 14:41:53', '2026-01-29', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(14, 16, 2, 'user', 16, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-01-29 14:42:03', '2026-01-29', 15, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(15, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-01-29 14:42:19', '2026-01-29', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(16, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-01-29 14:47:02', '2026-01-29', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(17, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-01-29 14:50:02', '2026-01-29', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(18, 16, 1, 'user', 16, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"s@gmail.com\",\"role\":\"Technician\"}', '2026-01-29 15:12:14', '2026-01-29', 16, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(19, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-01-29 15:13:29', '2026-01-29', 16, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(20, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-01-29 15:22:14', '2026-01-29', 16, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(21, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-01-29 15:32:10', '2026-01-29', 16, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(22, 15, 20, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:32:31', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(23, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:35:57', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(24, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:36:09', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(25, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:39:55', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(26, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:39:58', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(27, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:42:01', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(28, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:43:57', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(29, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:45:08', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(30, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:45:21', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(31, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:46:11', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(32, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Cannot add or update a child row: a foreign key constraint fails (`mediverse2_0`.`prescriptions`, CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE)\"}', '2026-01-29 15:47:12', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(33, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Unknown column \'booking_id\' in \'field list\'\"}', '2026-01-29 15:47:31', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(34, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Unknown column \'booking_id\' in \'field list\'\"}', '2026-01-29 15:49:01', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(35, 15, 22, 'prescription', NULL, 'Failed to create prescription for appointment 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"error\":\"Unknown column \'booking_id\' in \'field list\'\"}', '2026-01-29 15:49:30', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(36, 15, 22, 'prescription', 16, 'Prescription created for patient', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"appointment_id\":7,\"diagnosis\":\"ss\",\"patient_id\":10,\"doctor_id\":3}', '2026-01-29 15:54:07', '2026-01-29', 16, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(37, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-01-30 17:51:49', '2026-01-30', 18, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(38, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-01-30 18:12:50', '2026-01-30', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(39, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-01-31 05:44:50', '2026-01-31', 6, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(40, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-01-31 05:56:42', '2026-01-31', 6, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(41, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-01-31 09:39:52', '2026-01-31', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(42, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-01-31 09:39:55', '2026-01-31', 10, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(43, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-01-31 09:57:32', '2026-01-31', 10, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(44, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-01-31 10:44:42', '2026-01-31', 11, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(45, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-01 06:39:35', '2026-02-01', 7, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(46, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-01 06:43:29', '2026-02-01', 7, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(47, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-01 06:46:16', '2026-02-01', 7, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(48, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-01 06:46:31', '2026-02-01', 7, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(49, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-02 09:33:38', '2026-02-02', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(50, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-02 09:59:29', '2026-02-02', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(51, 15, 22, 'prescription', 17, 'Prescription created for patient', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"appointment_id\":2,\"diagnosis\":\"hhh\",\"patient_id\":10,\"doctor_id\":3}', '2026-02-02 10:00:33', '2026-02-02', 11, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(52, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-02-02 10:00:48', '2026-02-02', 11, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(53, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-02 10:04:40', '2026-02-02', 11, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(54, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-02-02 10:21:56', '2026-02-02', 11, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(55, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-02 10:33:51', '2026-02-02', 11, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(56, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-02 10:35:59', '2026-02-02', 11, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(57, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-02-02 10:40:46', '2026-02-02', 11, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(58, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-02 10:46:44', '2026-02-02', 11, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(59, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-02-02 10:49:24', '2026-02-02', 11, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(60, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-02 10:53:27', '2026-02-02', 11, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(61, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-02 11:00:05', '2026-02-02', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(62, 19, 10, 'ambulance_booking', 1, 'Ambulance booking ID: 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"pickup_location\":\"d\",\"destination\":\"s\",\"ambulance_type\":\"Basic\",\"patient_id\":19}', '2026-02-02 12:21:49', '2026-02-02', 13, NULL, NULL, 'AMBULANCE_BOOKED', 'Ambulance booking request created', 'INFO', 'AMBULANCE', 'Ambulance booking and status changes'),
(63, 19, 2, 'user', 19, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-02 12:57:14', '2026-02-02', 13, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(64, 19, 1, 'user', 19, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"driver@gmail.com\"}', '2026-02-02 13:00:54', '2026-02-02', 14, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(65, 19, 2, 'user', 19, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-02 13:01:09', '2026-02-02', 14, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(66, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-02-02 13:01:17', '2026-02-02', 14, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(83, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-02 13:59:40', '2026-02-02', 14, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(84, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-02 14:15:27', '2026-02-02', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(85, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-02 14:28:49', '2026-02-02', 15, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(86, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-02 16:39:32', '2026-02-02', 17, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(87, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-02 17:05:55', '2026-02-02', 18, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(88, NULL, 10, 'user', NULL, 'Failed login attempt for email: sam@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\",\"role\":\"Technician\"}', '2026-02-02 18:05:29', '2026-02-02', 19, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(89, 13, 1, 'user', 13, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"rahman@gmail.com\",\"role\":\"Technician\"}', '2026-02-02 18:05:38', '2026-02-02', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(90, 13, 2, 'user', 13, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-02 18:14:15', '2026-02-02', 19, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(91, 20, 1, 'user', 20, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"technician@gmail.com\",\"role\":\"Technician\"}', '2026-02-02 18:15:12', '2026-02-02', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(92, NULL, 10, 'user', NULL, 'Failed login attempt for email: sabbirrahman0084@gmail', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\"}', '2026-02-02 18:15:33', '2026-02-02', 19, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(93, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-02 18:15:46', '2026-02-02', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(94, 20, 2, 'user', 20, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-02 18:44:30', '2026-02-02', 19, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(95, 13, 1, 'user', 13, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"rahman@gmail.com\",\"role\":\"Technician\"}', '2026-02-02 18:44:47', '2026-02-02', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(96, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-02 18:45:16', '2026-02-02', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(99, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-02 19:25:36', '2026-02-02', 20, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(100, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-02 19:38:16', '2026-02-02', 20, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(101, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-02 19:52:03', '2026-02-02', 20, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(102, 21, 1, 'user', 21, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"system@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-02 19:52:09', '2026-02-02', 20, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(103, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-02 20:07:21', '2026-02-02', 21, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(104, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-02 20:17:28', '2026-02-02', 21, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(105, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-02 20:17:50', '2026-02-02', 21, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(106, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-02 20:19:17', '2026-02-02', 21, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(107, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-02 20:20:36', '2026-02-02', 21, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(108, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-03 05:22:42', '2026-02-03', 6, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(116, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-03 08:39:25', '2026-02-03', 9, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(117, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-02-03 08:43:15', '2026-02-03', 9, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(118, 10, 5, 'appointment', 13, 'Appointment booked with Dr. Md. Sabbir Rahman Samir on 2026-02-07', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"doctor_id\":3,\"doctor_name\":\"Md. Sabbir Rahman Samir\",\"appointment_date\":\"2026-02-07\",\"serial_number\":1,\"consultation_fee\":\"500.00\",\"patient_id\":10}', '2026-02-03 08:50:50', '2026-02-03', 9, NULL, NULL, 'APPOINTMENT_BOOKED', 'Appointment successfully booked', 'INFO', 'APPOINTMENT', 'Appointment related activities (booking, cancellation, status change)'),
(119, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-03 08:51:16', '2026-02-03', 9, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(120, 15, 22, 'prescription', 18, 'Prescription created for patient', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"appointment_id\":6,\"diagnosis\":\"s\",\"has_lab_tests\":false,\"has_admission\":false,\"is_signed\":1,\"patient_id\":10,\"doctor_id\":3}', '2026-02-03 08:52:05', '2026-02-03', 9, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(121, 15, 22, 'prescription', 19, 'Prescription created for patient', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"appointment_id\":5,\"diagnosis\":\"s\",\"has_lab_tests\":false,\"has_admission\":false,\"is_signed\":1,\"patient_id\":10,\"doctor_id\":3}', '2026-02-03 09:03:22', '2026-02-03', 10, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(122, 10, 5, 'appointment', 14, 'Appointment booked with Dr. Md. Sabbir Rahman Samir on 2026-02-07', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"doctor_id\":3,\"doctor_name\":\"Md. Sabbir Rahman Samir\",\"appointment_date\":\"2026-02-07\",\"serial_number\":1,\"consultation_fee\":\"500.00\",\"patient_id\":10}', '2026-02-03 09:14:33', '2026-02-03', 10, NULL, NULL, 'APPOINTMENT_BOOKED', 'Appointment successfully booked', 'INFO', 'APPOINTMENT', 'Appointment related activities (booking, cancellation, status change)'),
(123, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-03 09:18:07', '2026-02-03', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(124, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-03 09:23:28', '2026-02-03', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(125, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-03 09:38:19', '2026-02-03', 10, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(126, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-03 09:42:46', '2026-02-03', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(127, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-03 09:44:11', '2026-02-03', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(128, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-03 09:51:46', '2026-02-03', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(129, 22, 2, 'user', 22, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-03 09:52:57', '2026-02-03', 10, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(130, 22, 2, 'user', 22, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-03 10:12:08', '2026-02-03', 11, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(131, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-03 10:15:44', '2026-02-03', 11, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(132, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-03 10:32:58', '2026-02-03', 11, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(133, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-03 10:42:49', '2026-02-03', 11, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(134, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-03 11:00:46', '2026-02-03', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(135, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-03 11:08:01', '2026-02-03', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(136, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-03 11:15:58', '2026-02-03', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)');
INSERT INTO `activity_logs` (`id`, `user_id`, `action_id`, `entity_type`, `entity_id`, `description`, `ip_address`, `user_agent`, `status`, `additional_data`, `created_at`, `created_at_date`, `created_at_hour`, `deleted_at`, `deleted_by`, `action_name`, `action_description`, `action_severity_level`, `category_name`, `category_description`) VALUES
(137, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-03 11:18:10', '2026-02-03', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(138, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-03 11:39:50', '2026-02-03', 12, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(139, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-03 11:39:57', '2026-02-03', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(140, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-02-03 11:51:37', '2026-02-03', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(141, NULL, 10, 'user', NULL, 'Failed login attempt for email: driver1@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'FAILED', '{\"ip\":\"::1\"}', '2026-02-06 11:32:01', '2026-02-06', 12, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(142, NULL, 10, 'user', NULL, 'Failed login attempt for email: driver1@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'FAILED', '{\"ip\":\"::1\"}', '2026-02-06 11:32:08', '2026-02-06', 12, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(143, 25, 4, 'user', 25, 'New user registered: user', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\",\"phone\":\"01301201201\"}', '2026-02-06 11:33:39', '2026-02-06', 12, NULL, NULL, 'REGISTER_SUCCESS', 'New user registered', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(144, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\"}', '2026-02-06 11:33:50', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(147, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-06 11:38:29', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(149, 29, 2, 'user', 29, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', NULL, '2026-02-06 11:45:08', '2026-02-06', 12, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(150, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\"}', '2026-02-06 11:45:18', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(151, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-06 11:46:23', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(152, 30, 1, 'user', 30, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"tech@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 11:51:34', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(153, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-06 11:52:05', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(154, 30, 1, 'user', 30, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"tech@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 11:52:27', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(155, 30, 1, 'user', 30, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"tech@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 11:52:44', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(156, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-06 11:53:38', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(157, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-06 11:54:28', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(158, 30, 1, 'user', 30, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"tech@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 11:55:21', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(159, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 11:56:34', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(160, 30, 1, 'user', 30, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"tech@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 11:57:39', '2026-02-06', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(161, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-06 12:00:41', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(162, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-06 12:01:14', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(163, 29, 2, 'user', 29, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', NULL, '2026-02-06 12:34:06', '2026-02-06', 13, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(164, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\"}', '2026-02-06 12:34:18', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(165, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-06 12:35:43', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(166, 29, 2, 'user', 29, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', NULL, '2026-02-06 12:36:46', '2026-02-06', 13, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(167, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\"}', '2026-02-06 12:36:54', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(168, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 12:41:47', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(169, 30, 1, 'user', 30, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"tech@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 12:43:06', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(170, 31, 1, 'user', 31, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"blood@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 12:46:25', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(171, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"user@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-06 12:46:49', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(172, 31, 1, 'user', 31, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"blood@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 12:47:36', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(173, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-06 12:48:59', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(174, 30, 1, 'user', 30, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"tech@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 12:51:04', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(175, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 12:52:08', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(176, 31, 1, 'user', 31, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"blood@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 12:52:49', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(177, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-06 12:56:44', '2026-02-06', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(178, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 16:53:03', '2026-02-06', 17, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(179, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 17:00:22', '2026-02-06', 18, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(180, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 17:01:46', '2026-02-06', 18, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(181, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-06 17:01:56', '2026-02-06', 18, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(182, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 17:02:13', '2026-02-06', 18, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(183, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 17:04:03', '2026-02-06', 18, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(184, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 17:04:40', '2026-02-06', 18, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(185, 31, 1, 'user', 31, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"blood@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 18:31:41', '2026-02-06', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(186, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 18:33:02', '2026-02-06', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(187, 31, 1, 'user', 31, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"blood@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 18:33:32', '2026-02-06', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(188, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 18:37:00', '2026-02-06', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(189, 31, 1, 'user', 31, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"blood@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 18:37:42', '2026-02-06', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(190, 31, 2, 'user', 31, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-06 18:37:44', '2026-02-06', 19, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(191, 31, 1, 'user', 31, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"blood@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 18:37:53', '2026-02-06', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(192, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-06 18:38:18', '2026-02-06', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(193, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-02-06 18:39:17', '2026-02-06', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(194, 31, 1, 'user', 31, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"blood@gmail.com\",\"role\":\"Technician\"}', '2026-02-06 18:47:31', '2026-02-06', 19, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(195, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-07 07:33:09', '2026-02-07', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(196, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-07 07:33:18', '2026-02-07', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(197, 10, 10, 'user', NULL, 'Failed login attempt for email: sub@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\"}', '2026-02-07 07:34:01', '2026-02-07', 8, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(198, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"user@gmail.com\",\"role\":\"SubHospitalAdmin\"}', '2026-02-07 07:34:56', '2026-02-07', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(199, 25, 10, 'user', NULL, 'Failed login attempt for email: user@gmail.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\"}', '2026-02-07 07:38:53', '2026-02-07', 8, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(200, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-07 07:39:00', '2026-02-07', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(201, NULL, 10, 'user', NULL, 'Failed login attempt for email: sabbir@gamil.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\",\"role\":\"Doctor\"}', '2026-02-07 07:40:17', '2026-02-07', 8, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(202, NULL, 10, 'user', NULL, 'Failed login attempt for email: sabbir@gamil.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\",\"role\":\"Doctor\"}', '2026-02-07 07:40:35', '2026-02-07', 8, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(203, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-07 07:40:46', '2026-02-07', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(204, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\"}', '2026-02-07 07:43:10', '2026-02-07', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(205, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-07 11:23:47', '2026-02-07', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(206, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-07 11:29:21', '2026-02-07', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(207, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-07 11:29:35', '2026-02-07', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(208, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-07 11:39:21', '2026-02-07', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(209, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-07 11:39:46', '2026-02-07', 12, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(210, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-07 11:39:53', '2026-02-07', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(211, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-07 11:58:30', '2026-02-07', 12, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(212, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-07 12:20:12', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(213, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-07 12:20:31', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(214, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-07 12:21:03', '2026-02-07', 13, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(215, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-07 12:21:10', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(216, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-07 12:21:33', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(217, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-07 12:21:46', '2026-02-07', 13, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(218, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-07 12:21:52', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(219, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-07 12:26:23', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(220, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-07 12:26:45', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(221, 20, 1, 'user', 20, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"technician@gmail.com\",\"role\":\"Technician\"}', '2026-02-07 12:27:53', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(222, 20, 2, 'user', 20, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-07 12:28:07', '2026-02-07', 13, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(223, 12, 1, 'user', 12, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sam@gmail.com\",\"role\":\"LabAdmin\"}', '2026-02-07 12:28:21', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(224, 31, 1, 'user', 31, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"blood@gmail.com\",\"role\":\"Technician\"}', '2026-02-07 12:28:39', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(225, NULL, 10, 'user', NULL, 'Failed login attempt for email: sabbir@gamil.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\",\"role\":\"Doctor\"}', '2026-02-07 12:35:14', '2026-02-07', 13, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(226, NULL, 10, 'user', NULL, 'Failed login attempt for email: sabbir@gamil.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\",\"role\":\"Doctor\"}', '2026-02-07 12:35:28', '2026-02-07', 13, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(227, NULL, 10, 'user', NULL, 'Failed login attempt for email: sabbir@gamil.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\",\"role\":\"Doctor\"}', '2026-02-07 12:35:37', '2026-02-07', 13, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(228, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-07 12:36:00', '2026-02-07', 13, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(229, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"user@gmail.com\"}', '2026-02-11 06:58:45', '2026-02-11', 7, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(230, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-11 07:31:57', '2026-02-11', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(231, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-11 07:32:57', '2026-02-11', 8, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(232, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-11 07:33:02', '2026-02-11', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(233, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-11 07:33:26', '2026-02-11', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(234, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-11 07:41:24', '2026-02-11', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(235, 42, 1, 'user', 42, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"shinchan@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-11 07:48:01', '2026-02-11', 8, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(236, 25, 1, 'user', 25, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"user@gmail.com\"}', '2026-02-11 09:33:59', '2026-02-11', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(237, 25, 5, 'appointment', 21, 'Appointment booked with Dr. Md. Sabbir Rahman Samir on 2026-02-14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"doctor_id\":3,\"doctor_name\":\"Md. Sabbir Rahman Samir\",\"appointment_date\":\"2026-02-14\",\"serial_number\":1,\"consultation_fee\":\"500.00\",\"patient_id\":25}', '2026-02-11 09:42:03', '2026-02-11', 10, NULL, NULL, 'APPOINTMENT_BOOKED', 'Appointment successfully booked', 'INFO', 'APPOINTMENT', 'Appointment related activities (booking, cancellation, status change)'),
(238, 25, 5, 'appointment', 22, 'Appointment booked with Dr. Dr. Badrul Alam on 2026-02-21', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"doctor_id\":1,\"doctor_name\":\"Dr. Badrul Alam\",\"appointment_date\":\"2026-02-21\",\"serial_number\":1,\"consultation_fee\":\"90.00\",\"patient_id\":25}', '2026-02-11 09:46:46', '2026-02-11', 10, NULL, NULL, 'APPOINTMENT_BOOKED', 'Appointment successfully booked', 'INFO', 'APPOINTMENT', 'Appointment related activities (booking, cancellation, status change)'),
(239, NULL, 10, 'user', NULL, 'Failed login attempt for email: sabbir@gamil.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'FAILED', '{\"ip\":\"::1\",\"role\":\"Doctor\"}', '2026-02-11 09:47:08', '2026-02-11', 10, NULL, NULL, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', 'AUTH', 'User authentication activities (login, logout, register)'),
(240, 15, 1, 'user', 15, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbir@gmail.com\",\"role\":\"Doctor\"}', '2026-02-11 09:47:18', '2026-02-11', 10, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(241, 15, 22, 'prescription', 20, 'Prescription created for patient', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"appointment_id\":21,\"diagnosis\":\"gff\",\"has_lab_tests\":false,\"has_admission\":false,\"is_signed\":1,\"patient_id\":25,\"doctor_id\":3}', '2026-02-11 09:53:30', '2026-02-11', 10, NULL, NULL, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', 'PRESCRIPTION', 'Prescription creation and modification'),
(242, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-11 13:24:18', '2026-02-11', 14, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(243, 10, 2, 'user', 10, 'User logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', NULL, '2026-02-11 13:35:19', '2026-02-11', 14, NULL, NULL, 'LOGOUT', 'User logged out', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(244, 11, 1, 'user', 11, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sab@gmail.com\",\"role\":\"SuperHospitalAdmin\"}', '2026-02-11 13:35:26', '2026-02-11', 14, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)'),
(245, 10, 1, 'user', 10, 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'SUCCESS', '{\"email\":\"sabbirrahman0084@gmail.com\",\"role\":\"SystemAdmin\"}', '2026-02-11 13:47:27', '2026-02-11', 14, NULL, NULL, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', 'AUTH', 'User authentication activities (login, logout, register)');

-- --------------------------------------------------------

--
-- Table structure for table `activity_log_actions`
--

CREATE TABLE `activity_log_actions` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `action_name` varchar(100) NOT NULL,
  `action_description` text DEFAULT NULL,
  `severity_level` enum('INFO','WARNING','CRITICAL') DEFAULT 'INFO',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_log_actions`
--

INSERT INTO `activity_log_actions` (`id`, `category_id`, `action_name`, `action_description`, `severity_level`, `created_at`, `deleted_at`, `deleted_by`) VALUES
(1, 1, 'LOGIN_SUCCESS', 'User logged in successfully', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(2, 1, 'LOGIN_FAILED', 'Failed login attempt', 'WARNING', '2026-01-29 11:11:07', NULL, NULL),
(3, 1, 'LOGOUT', 'User logged out', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(4, 1, 'REGISTER_SUCCESS', 'New user registered', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(5, 1, 'PASSWORD_CHANGE', 'User changed password', 'WARNING', '2026-01-29 11:11:07', NULL, NULL),
(6, 2, 'APPOINTMENT_BOOKED', 'Appointment successfully booked', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(7, 2, 'APPOINTMENT_CANCELLED', 'Appointment cancelled', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(8, 2, 'APPOINTMENT_COMPLETED', 'Appointment marked as completed', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(9, 2, 'APPOINTMENT_STATUS_CHANGED', 'Appointment status changed', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(10, 3, 'AMBULANCE_BOOKED', 'Ambulance booking request created', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(11, 3, 'AMBULANCE_ASSIGNED', 'Ambulance assigned to booking', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(12, 3, 'AMBULANCE_CANCELLED', 'Ambulance booking cancelled', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(13, 3, 'AMBULANCE_COMPLETED', 'Ambulance service completed', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(14, 4, 'BED_BOOKED', 'Bed booking request created', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(15, 4, 'BED_ALLOCATED', 'Bed allocated to patient', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(16, 4, 'BED_RELEASED', 'Bed released by patient', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(17, 5, 'LAB_TEST_BOOKED', 'Lab test booking created', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(18, 5, 'LAB_REPORT_UPLOADED', 'Lab report uploaded', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(19, 5, 'LAB_REPORT_VIEWED', 'Lab report viewed by user', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(20, 6, 'PRESCRIPTION_CREATED', 'Prescription created by doctor', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(21, 6, 'PRESCRIPTION_VIEWED', 'Prescription viewed by patient', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(22, 7, 'PROFILE_UPDATED', 'User profile information updated', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(23, 7, 'PROFILE_IMAGE_CHANGED', 'Profile picture changed', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(24, 8, 'DOCTOR_VERIFIED', 'Doctor account verified by admin', 'WARNING', '2026-01-29 11:11:07', NULL, NULL),
(25, 8, 'TECHNICIAN_VERIFIED', 'Lab technician verified by admin', 'WARNING', '2026-01-29 11:11:07', NULL, NULL),
(26, 8, 'USER_ROLE_CHANGED', 'User role changed by admin', 'CRITICAL', '2026-01-29 11:11:07', NULL, NULL),
(27, 8, 'USER_DEACTIVATED', 'User account deactivated', 'CRITICAL', '2026-01-29 11:11:07', NULL, NULL),
(28, 9, 'PAYMENT_RECEIVED', 'Payment received', 'CRITICAL', '2026-01-29 11:11:07', NULL, NULL),
(29, 9, 'PAYMENT_FAILED', 'Payment failed', 'WARNING', '2026-01-29 11:11:07', NULL, NULL),
(30, 10, 'RATING_SUBMITTED', 'User submitted rating/review', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(31, 11, 'DATABASE_BACKUP', 'Database backup created', 'INFO', '2026-01-29 11:11:07', NULL, NULL),
(32, 11, 'SECURITY_ALERT', 'Security alert triggered', 'CRITICAL', '2026-01-29 11:11:07', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `activity_log_categories`
--

CREATE TABLE `activity_log_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(50) NOT NULL,
  `category_description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_log_categories`
--

INSERT INTO `activity_log_categories` (`id`, `category_name`, `category_description`, `created_at`, `deleted_at`, `deleted_by`) VALUES
(1, 'AUTH', 'User authentication activities (login, logout, register)', '2026-01-29 11:11:07', NULL, NULL),
(2, 'APPOINTMENT', 'Appointment related activities (booking, cancellation, status change)', '2026-01-29 11:11:07', NULL, NULL),
(3, 'AMBULANCE', 'Ambulance booking and status changes', '2026-01-29 11:11:07', NULL, NULL),
(4, 'BED', 'Bed booking and management activities', '2026-01-29 11:11:07', NULL, NULL),
(5, 'LAB_TEST', 'Lab test booking and report upload', '2026-01-29 11:11:07', NULL, NULL),
(6, 'PRESCRIPTION', 'Prescription creation and modification', '2026-01-29 11:11:07', NULL, NULL),
(7, 'PROFILE', 'User profile updates', '2026-01-29 11:11:07', NULL, NULL),
(8, 'ADMIN', 'Admin panel activities (user management, verification)', '2026-01-29 11:11:07', NULL, NULL),
(9, 'PAYMENT', 'Payment transactions', '2026-01-29 11:11:07', NULL, NULL),
(10, 'RATING', 'User ratings and reviews', '2026-01-29 11:11:07', NULL, NULL),
(11, 'SYSTEM', 'System-level activities', '2026-01-29 11:11:07', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ambulances`
--

CREATE TABLE `ambulances` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `vehicle_number` varchar(50) NOT NULL,
  `driver_phone` varchar(20) DEFAULT NULL,
  `status` enum('Available','On-Duty') DEFAULT 'Available',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ambulances`
--

INSERT INTO `ambulances` (`id`, `branch_id`, `vehicle_number`, `driver_phone`, `status`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(1, 1, 'DM-CHA-11-1234', '01711000001', 'Available', '2026-02-03 07:07:11', NULL, NULL),
(2, 1, 'DM-CHA-11-1235', '01711000002', 'Available', '2026-02-03 06:43:13', NULL, NULL),
(3, 2, 'DH-GA-22-5678', '01822000001', 'Available', '2026-02-03 07:32:22', NULL, NULL),
(4, 2, 'DH-GA-22-5679', '01822000002', 'Available', '2026-02-03 07:32:21', NULL, NULL),
(5, 3, 'CTG-KHA-33-9012', '01933000001', 'Available', '2026-01-20 06:09:41', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ambulance_drivers`
--

CREATE TABLE `ambulance_drivers` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `driver_type` enum('Hospital','Independent') NOT NULL DEFAULT 'Independent',
  `branch_id` int(10) UNSIGNED DEFAULT NULL,
  `driving_license_number` varchar(100) NOT NULL,
  `license_document` varchar(255) DEFAULT NULL,
  `ambulance_number` varchar(50) NOT NULL,
  `ambulance_type` enum('Basic','Advanced','ICU') DEFAULT 'Basic',
  `vehicle_document` varchar(255) DEFAULT NULL,
  `current_latitude` decimal(10,8) DEFAULT NULL,
  `current_longitude` decimal(11,8) DEFAULT NULL,
  `last_location_update` timestamp NULL DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `is_online` tinyint(1) DEFAULT 0,
  `total_rides` int(11) DEFAULT 0,
  `status` enum('Pending','Verified','Rejected','Suspended') DEFAULT 'Pending',
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ambulance_drivers`
--

INSERT INTO `ambulance_drivers` (`id`, `user_id`, `driver_type`, `branch_id`, `driving_license_number`, `license_document`, `ambulance_number`, `ambulance_type`, `vehicle_document`, `current_latitude`, `current_longitude`, `last_location_update`, `is_available`, `is_online`, `total_rides`, `status`, `verified_by`, `verified_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 19, 'Independent', NULL, '9950059669', 'license_19_1770029988.jpg', '56678898', 'Basic', 'vehicle_19_1770029988.png', 23.87307029, 90.37652500, '2026-02-02 19:24:37', 1, 0, 14, 'Verified', 10, '2026-02-02 11:08:07', '2026-02-02 10:59:48', '2026-02-07 12:55:35', NULL),
(2, 29, 'Independent', NULL, '2154263', 'uploads/driver_docs/license_29_1770377859.png', '121212', 'Advanced', 'uploads/driver_docs/vehicle_29_1770377859.png', NULL, NULL, NULL, 1, 1, 0, 'Verified', 25, '2026-02-06 11:39:17', '2026-02-06 11:37:39', '2026-02-06 11:44:58', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ambulance_pricing`
--

CREATE TABLE `ambulance_pricing` (
  `id` int(10) UNSIGNED NOT NULL,
  `ambulance_type` enum('Basic','Advanced','ICU') NOT NULL,
  `base_fare` decimal(10,2) NOT NULL,
  `per_km_rate` decimal(10,2) NOT NULL,
  `waiting_charge_per_min` decimal(10,2) DEFAULT 0.00,
  `night_surcharge_percent` decimal(5,2) DEFAULT 0.00,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ambulance_pricing`
--

INSERT INTO `ambulance_pricing` (`id`, `ambulance_type`, `base_fare`, `per_km_rate`, `waiting_charge_per_min`, `night_surcharge_percent`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Basic', 200.00, 15.00, 2.00, 20.00, 1, '2026-02-02 10:37:05', '2026-02-02 10:37:05'),
(2, 'Advanced', 500.00, 25.00, 3.00, 25.00, 1, '2026-02-02 10:37:05', '2026-02-02 10:37:05'),
(3, 'ICU', 1000.00, 40.00, 5.00, 30.00, 1, '2026-02-02 10:37:05', '2026-02-02 10:37:05');

-- --------------------------------------------------------

--
-- Table structure for table `ambulance_rides`
--

CREATE TABLE `ambulance_rides` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED DEFAULT NULL,
  `driver_id` int(10) UNSIGNED DEFAULT NULL,
  `patient_user_id` int(10) UNSIGNED NOT NULL,
  `patient_name` varchar(255) NOT NULL,
  `patient_phone` varchar(20) NOT NULL,
  `pickup_latitude` decimal(10,8) NOT NULL,
  `pickup_longitude` decimal(11,8) NOT NULL,
  `pickup_address` text NOT NULL,
  `destination_latitude` decimal(10,8) DEFAULT NULL,
  `destination_longitude` decimal(11,8) DEFAULT NULL,
  `destination_address` text DEFAULT NULL,
  `destination_hospital_id` int(10) UNSIGNED DEFAULT NULL,
  `destination_branch_id` int(10) UNSIGNED DEFAULT NULL,
  `branch_id` int(10) UNSIGNED DEFAULT NULL,
  `ambulance_type` enum('Basic','Advanced','ICU') DEFAULT 'Basic',
  `estimated_distance_km` decimal(10,2) DEFAULT NULL,
  `actual_distance_km` decimal(10,2) DEFAULT NULL,
  `estimated_fare` decimal(10,2) DEFAULT NULL,
  `final_fare` decimal(10,2) DEFAULT NULL,
  `payment_status` enum('Pending','Paid','Failed') DEFAULT 'Pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `status` enum('Requested','Accepted','Driver En Route','Arrived','In Progress','Completed','Cancelled') DEFAULT 'Requested',
  `cancelled_by` enum('Patient','Driver','System') DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `accepted_at` timestamp NULL DEFAULT NULL,
  `arrived_at` timestamp NULL DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ambulance_rides`
--

INSERT INTO `ambulance_rides` (`id`, `booking_id`, `driver_id`, `patient_user_id`, `patient_name`, `patient_phone`, `pickup_latitude`, `pickup_longitude`, `pickup_address`, `destination_latitude`, `destination_longitude`, `destination_address`, `destination_hospital_id`, `destination_branch_id`, `branch_id`, `ambulance_type`, `estimated_distance_km`, `actual_distance_km`, `estimated_fare`, `final_fare`, `payment_status`, `payment_method`, `status`, `cancelled_by`, `cancellation_reason`, `requested_at`, `accepted_at`, `arrived_at`, `started_at`, `completed_at`, `cancelled_at`, `created_at`, `updated_at`) VALUES
(1, NULL, 1, 19, 'driver', '01625896555', 23.87279486, 90.37676962, 'd', 23.87232542, 90.38296223, 's', NULL, NULL, NULL, 'Basic', 0.63, NULL, 229.48, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 12:21:49', '2026-02-02 12:48:23', NULL, '2026-02-02 12:49:40', '2026-02-02 12:50:00', NULL, '2026-02-02 12:21:49', '2026-02-02 12:50:00'),
(2, NULL, 1, 19, 'driver', '01625896555', 23.87286396, 90.37646769, 'f', 23.87194606, 90.38150310, 's', NULL, NULL, NULL, 'Basic', 0.52, NULL, 227.83, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:02:43', '2026-02-02 13:02:56', NULL, '2026-02-02 13:04:57', '2026-02-02 13:05:52', NULL, '2026-02-02 13:02:43', '2026-02-02 13:05:52'),
(3, NULL, 1, 19, 'driver', '01625896555', 23.87286396, 90.37646769, 'f', 23.87194606, 90.38150310, 's', NULL, NULL, NULL, 'Basic', 0.52, NULL, 227.83, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:05:02', '2026-02-02 13:06:02', NULL, '2026-02-02 13:06:12', '2026-02-02 13:07:43', NULL, '2026-02-02 13:05:02', '2026-02-02 13:07:43'),
(4, NULL, 1, 19, 'driver', '01625896555', 23.87286396, 90.37646769, 'f', 23.87194606, 90.38150310, 's', NULL, NULL, NULL, 'Basic', 0.52, NULL, 227.83, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:05:40', '2026-02-02 13:08:54', NULL, '2026-02-02 13:08:57', '2026-02-02 13:09:18', NULL, '2026-02-02 13:05:40', '2026-02-02 13:09:18'),
(5, NULL, 1, 19, 'driver', '01625896555', 23.87286396, 90.37646769, 'f', 23.87194606, 90.38150310, 's', NULL, NULL, NULL, 'Basic', 0.52, NULL, 227.83, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:05:49', '2026-02-02 13:09:21', NULL, '2026-02-02 13:09:24', '2026-02-02 13:12:06', NULL, '2026-02-02 13:05:49', '2026-02-02 13:12:06'),
(6, NULL, 1, 19, 'driver', '01625896555', 23.87286396, 90.37646769, 'f', 23.87194606, 90.38150310, 's', NULL, NULL, NULL, 'Basic', 0.52, NULL, 227.83, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:06:08', '2026-02-02 13:07:51', NULL, '2026-02-02 13:08:14', '2026-02-02 13:08:51', NULL, '2026-02-02 13:06:08', '2026-02-02 13:08:51'),
(7, NULL, 1, 19, 'driver', '01625896555', 23.87291766, 90.37651796, 'a', 23.87173676, 90.38236141, 'b', NULL, NULL, NULL, 'Basic', 0.61, NULL, 229.13, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:11:59', '2026-02-02 13:12:10', NULL, '2026-02-02 13:12:23', '2026-02-02 13:13:17', NULL, '2026-02-02 13:11:59', '2026-02-02 13:13:17'),
(8, NULL, 1, 19, 'driver', '01625896555', 23.87291766, 90.37651796, 'a', 23.87173676, 90.38236141, 'b', NULL, NULL, NULL, 'Basic', 0.61, NULL, 229.13, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:12:44', '2026-02-02 13:13:26', NULL, '2026-02-02 13:13:29', '2026-02-02 13:17:53', NULL, '2026-02-02 13:12:44', '2026-02-02 13:17:53'),
(9, NULL, 1, 19, 'driver', '01625896555', 23.87291766, 90.37651796, 'a', 23.87173676, 90.38236141, 'b', NULL, NULL, NULL, 'Basic', 0.61, NULL, 229.13, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:13:45', '2026-02-02 13:17:57', NULL, '2026-02-02 13:18:07', '2026-02-02 13:25:18', NULL, '2026-02-02 13:13:45', '2026-02-02 13:25:18'),
(10, NULL, 1, 19, 'driver', '01625896555', 23.87308542, 90.37654056, 'দিয়াবাড়ি, ঢাকা বিভাগ', 23.87270477, 90.38472176, 'বাড়ি 32, সড়ক ১২, উত্তরা, ঢাকা বিভাগ', NULL, NULL, NULL, 'Basic', 0.83, NULL, 232.49, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:29:43', '2026-02-02 13:31:05', NULL, '2026-02-02 13:31:20', '2026-02-02 13:40:57', NULL, '2026-02-02 13:29:43', '2026-02-02 13:40:57'),
(11, NULL, NULL, 19, 'driver', '01625896555', 23.87308542, 90.37654056, 'দিয়াবাড়ি, ঢাকা বিভাগ', 23.87270477, 90.38472176, 'বাড়ি 32, সড়ক ১২, উত্তরা, ঢাকা বিভাগ', NULL, NULL, NULL, 'Basic', 0.83, NULL, 232.49, NULL, 'Pending', NULL, 'Cancelled', NULL, NULL, '2026-02-02 13:31:34', NULL, NULL, NULL, NULL, '2026-02-02 13:33:41', '2026-02-02 13:31:34', '2026-02-02 13:33:41'),
(12, NULL, 1, 19, 'driver', '01625896555', 23.87291576, 90.37643224, 'দিয়াবাড়ি, ঢাকা বিভাগ', 23.87487298, 90.39670587, 'বাড়ি House 34, Road 4, Sector 9, সোনারগাঁও জনপথ, উত্তরা, ঢাকা বিভাগ', NULL, NULL, NULL, 'Basic', 2.07, NULL, 251.09, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:45:06', '2026-02-02 13:45:15', NULL, '2026-02-02 13:45:31', '2026-02-02 13:52:24', NULL, '2026-02-02 13:45:06', '2026-02-02 13:52:24'),
(13, NULL, 1, 19, 'driver', '01625896555', 23.87291576, 90.37643224, 'দিয়াবাড়ি, ঢাকা বিভাগ', 23.87487298, 90.39670587, 'বাড়ি House 34, Road 4, Sector 9, সোনারগাঁও জনপথ, উত্তরা, ঢাকা বিভাগ', NULL, NULL, NULL, 'Basic', 2.07, NULL, 251.09, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:45:38', '2026-02-02 13:52:27', NULL, '2026-02-02 13:52:35', '2026-02-02 13:52:54', NULL, '2026-02-02 13:45:38', '2026-02-02 13:52:54'),
(14, NULL, 1, 19, 'driver', '01625896555', 23.87291576, 90.37643224, 'দিয়াবাড়ি, ঢাকা বিভাগ', 23.87487298, 90.39670587, 'বাড়ি House 34, Road 4, Sector 9, সোনারগাঁও জনপথ, উত্তরা, ঢাকা বিভাগ', NULL, NULL, NULL, 'Basic', 2.07, NULL, 251.09, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:52:46', '2026-02-02 13:52:57', NULL, '2026-02-02 13:52:59', '2026-02-02 13:56:06', NULL, '2026-02-02 13:52:46', '2026-02-02 13:56:06'),
(16, NULL, NULL, 19, 'driver', '01625896555', 23.87291576, 90.37643224, 'দিয়াবাড়ি, ঢাকা বিভাগ', 23.87487298, 90.39670587, 'বাড়ি House 34, Road 4, Sector 9, সোনারগাঁও জনপথ, উত্তরা, ঢাকা বিভাগ', NULL, NULL, NULL, 'Basic', 2.07, NULL, 251.09, NULL, 'Pending', NULL, 'Cancelled', NULL, NULL, '2026-02-02 13:55:39', NULL, NULL, NULL, NULL, '2026-02-02 13:55:44', '2026-02-02 13:55:39', '2026-02-02 13:55:44'),
(17, NULL, 1, 19, 'driver', '01625896555', 23.87303939, 90.37656644, 'দিয়াবাড়ি, ঢাকা বিভাগ', 23.87321494, 90.39000034, 'সড়ক ১৩, উত্তরা, ঢাকা বিভাগ', NULL, NULL, NULL, 'Basic', 1.37, NULL, 240.49, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 13:56:02', '2026-02-02 13:56:09', NULL, '2026-02-02 13:56:14', '2026-02-02 13:59:38', NULL, '2026-02-02 13:56:02', '2026-02-02 13:59:38'),
(19, NULL, 1, 19, 'driver', '01625896555', 23.87282045, 90.37658142, 'দিয়াবাড়ি, ঢাকা বিভাগ', 23.87030230, 90.39068699, 'বাড়ি House no 09, গরিব-ই-নেওয়াজ এভিনিউ, উত্তরা, ঢাকা বিভাগ', NULL, NULL, NULL, 'Basic', 1.46, NULL, 241.92, NULL, 'Pending', NULL, 'Completed', NULL, NULL, '2026-02-02 19:15:53', '2026-02-02 19:16:05', NULL, '2026-02-02 19:16:46', '2026-02-02 19:24:38', NULL, '2026-02-02 19:15:53', '2026-02-02 19:24:38'),
(26, NULL, NULL, 19, '0', '1625896555', 23.87309363, 90.37640709, 'দিয়াবাড়ি, ঢাকা বিভাগ', 23.87410446, 90.30951134, 'আশুলিয়া মডেল টাউন, ঢাকা বিভাগ', NULL, 2, 2, 'Basic', 6.80, NULL, 322.04, NULL, 'Pending', NULL, 'Requested', NULL, NULL, '2026-02-03 07:31:35', NULL, NULL, NULL, NULL, NULL, '2026-02-03 07:31:35', '2026-02-03 07:31:35'),
(27, NULL, NULL, 29, '0', '1521010202', 23.82806380, 90.38493078, 'মানিকদি, ঢাকা, ঢাকা বিভাগ', 23.81660016, 90.38218559, 'বাউনিয়াবাদ সড়ক, মিরপুর, ঢাকা, ঢাকা বিভাগ', NULL, 1, 1, 'Advanced', 1.30, NULL, 562.62, NULL, 'Pending', NULL, 'Requested', NULL, NULL, '2026-02-06 11:43:14', NULL, NULL, NULL, NULL, NULL, '2026-02-06 11:43:14', '2026-02-06 11:43:14');

-- --------------------------------------------------------

--
-- Table structure for table `beds`
--

CREATE TABLE `beds` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `bed_number` varchar(50) NOT NULL,
  `bed_type` enum('Ward','Cabin','ICU','CCU') NOT NULL,
  `status` enum('Available','Occupied') DEFAULT 'Available',
  `cost_per_day` decimal(10,2) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `beds`
--

INSERT INTO `beds` (`id`, `branch_id`, `bed_number`, `bed_type`, `status`, `cost_per_day`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(1, 1, 'ICU-1', 'ICU', 'Available', 2000.00, '2026-02-06 12:57:27', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `bed_admissions`
--

CREATE TABLE `bed_admissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `bed_id` int(10) UNSIGNED NOT NULL,
  `patient_user_id` int(10) UNSIGNED NOT NULL,
  `admission_date` datetime NOT NULL,
  `expected_discharge_date` date DEFAULT NULL,
  `actual_discharge_date` datetime DEFAULT NULL,
  `cost_per_day` decimal(10,2) NOT NULL,
  `total_days` int(11) DEFAULT NULL,
  `total_cost` decimal(10,2) DEFAULT NULL,
  `additional_charges` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `final_amount` decimal(10,2) DEFAULT NULL,
  `prescription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `admission_approved_by` int(10) UNSIGNED DEFAULT NULL,
  `discharge_approved_by` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('Admitted','Discharged','Transferred','Cancelled') DEFAULT 'Admitted',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bed_invoices`
--

CREATE TABLE `bed_invoices` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `patient_name` varchar(255) DEFAULT NULL,
  `admission_date` datetime NOT NULL,
  `release_date` datetime NOT NULL,
  `total_days` int(11) NOT NULL,
  `bed_type` varchar(50) DEFAULT NULL,
  `bed_number` varchar(50) DEFAULT NULL,
  `cost_per_day` decimal(10,2) NOT NULL,
  `total_cost` decimal(10,2) NOT NULL,
  `hospital_name` varchar(255) DEFAULT NULL,
  `branch_name` varchar(255) DEFAULT NULL,
  `invoice_number` varchar(50) DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `generated_by` int(10) UNSIGNED DEFAULT NULL,
  `payment_status` enum('Pending','Paid') DEFAULT 'Pending',
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bed_invoices`
--

INSERT INTO `bed_invoices` (`id`, `booking_id`, `patient_name`, `admission_date`, `release_date`, `total_days`, `bed_type`, `bed_number`, `cost_per_day`, `total_cost`, `hospital_name`, `branch_name`, `invoice_number`, `generated_at`, `generated_by`, `payment_status`, `paid_at`) VALUES
(1, 4, 'Md. Sabbir Rahman Samir', '2026-02-02 20:32:16', '2026-02-02 15:38:21', 1, 'ICU', 'ICU-1', 2000.00, 2000.00, 'Square Hospitals Ltd.', 'Dhanmondi Branch', 'BED-20260202-00004', '2026-02-02 14:38:21', 11, 'Paid', '2026-02-02 20:39:25'),
(2, 19, 'driver1', '2026-02-06 18:57:09', '2026-02-06 13:57:27', 1, 'ICU', 'ICU-1', 2000.00, 2000.00, 'Square Hospitals Ltd.', 'Dhanmondi Branch', 'BED-20260206-00019', '2026-02-06 12:57:27', 11, 'Paid', '2026-02-06 18:57:37');

-- --------------------------------------------------------

--
-- Table structure for table `blood_bank_stock`
--

CREATE TABLE `blood_bank_stock` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `units_available` int(11) NOT NULL DEFAULT 0,
  `last_updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blood_bank_stock`
--

INSERT INTO `blood_bank_stock` (`id`, `branch_id`, `blood_group`, `units_available`, `last_updated_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'B+', 59, 11, '2026-02-02 20:21:11', '2026-02-03 05:39:46'),
(2, 1, 'A+', 16, 11, '2026-02-07 11:41:21', '2026-02-07 11:41:29'),
(3, 1, 'A-', 10, 11, '2026-02-07 11:41:40', '2026-02-07 11:42:13'),
(4, 1, 'AB+', 32, 11, '2026-02-07 11:41:53', '2026-02-07 11:42:01'),
(5, 1, 'AB-', 2, 11, '2026-02-07 11:47:34', '2026-02-07 11:47:34');

-- --------------------------------------------------------

--
-- Table structure for table `blood_donations`
--

CREATE TABLE `blood_donations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `donor_user_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED DEFAULT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `units` int(11) NOT NULL DEFAULT 1,
  `donation_date` date NOT NULL,
  `next_eligible_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blood_donations`
--

INSERT INTO `blood_donations` (`id`, `donor_user_id`, `branch_id`, `blood_group`, `units`, `donation_date`, `next_eligible_date`, `notes`, `recorded_by`, `created_at`) VALUES
(1, 10, 1, 'B+', 1, '2026-02-03', '2026-05-04', '0', 11, '2026-02-03 05:39:01');

-- --------------------------------------------------------

--
-- Table structure for table `blood_requests`
--

CREATE TABLE `blood_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `requester_user_id` int(10) UNSIGNED NOT NULL,
  `patient_name` varchar(255) NOT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `units_needed` int(11) NOT NULL DEFAULT 1,
  `request_type` enum('Direct Donor','Hospital Blood Bank') NOT NULL,
  `branch_id` int(10) UNSIGNED DEFAULT NULL,
  `hospital_name` varchar(255) DEFAULT NULL,
  `urgency` enum('Normal','Urgent','Emergency') DEFAULT 'Normal',
  `contact_phone` varchar(20) NOT NULL,
  `status` enum('Pending','Matched','Fulfilled','Cancelled') DEFAULT 'Pending',
  `division_id` int(10) UNSIGNED DEFAULT NULL,
  `district_id` int(10) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `booking_type` enum('ambulance','bed','doctor','lab_test') NOT NULL,
  `reference_id` int(10) UNSIGNED DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ambulance_id` int(10) UNSIGNED DEFAULT NULL,
  `pickup_location` text DEFAULT NULL,
  `destination` text DEFAULT NULL,
  `bed_id` int(10) UNSIGNED DEFAULT NULL,
  `bed_type` varchar(50) DEFAULT NULL,
  `admission_date` datetime DEFAULT NULL,
  `release_date` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `prescription_file` varchar(255) DEFAULT NULL,
  `rejection_reason` varchar(500) DEFAULT NULL,
  `doctor_schedule_id` int(10) UNSIGNED DEFAULT NULL,
  `assigned_technician_id` int(10) UNSIGNED DEFAULT NULL,
  `appointment_date` date DEFAULT NULL,
  `serial_number` int(11) DEFAULT NULL,
  `consultation_type` varchar(50) DEFAULT NULL,
  `final_cost` decimal(10,2) DEFAULT NULL,
  `report_file_path` varchar(255) DEFAULT NULL,
  `patient_name` varchar(255) DEFAULT NULL,
  `patient_phone` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `additional_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_data`)),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `branch_id`, `booking_type`, `reference_id`, `status`, `created_at`, `updated_at`, `ambulance_id`, `pickup_location`, `destination`, `bed_id`, `bed_type`, `admission_date`, `release_date`, `notes`, `prescription_file`, `rejection_reason`, `doctor_schedule_id`, `assigned_technician_id`, `appointment_date`, `serial_number`, `consultation_type`, `final_cost`, `report_file_path`, `patient_name`, `patient_phone`, `description`, `additional_data`, `deleted_at`, `deleted_by`) VALUES
(2, 10, 1, 'doctor', 5, 'Completed', '2026-01-29 12:03:45', '2026-02-02 09:59:40', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, NULL, '2026-01-31', 2, 'In-Person', 500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 10, 1, 'bed', 1, 'Released', '2026-01-29 13:43:15', '2026-02-02 14:38:21', NULL, NULL, NULL, NULL, 'ICU', '2026-02-02 20:32:16', '2026-02-02 15:38:21', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2000.00, NULL, 'sakib', '01625896097', NULL, NULL, NULL, NULL),
(5, 10, 1, 'doctor', NULL, 'Completed', '2026-01-29 13:56:38', '2026-02-03 08:51:36', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, NULL, '0000-00-00', 1, 'In-Person', 500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(6, 10, 1, 'doctor', NULL, 'Completed', '2026-01-29 13:58:26', '2026-02-02 10:36:07', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, NULL, '0000-00-00', 1, 'In-Person', 500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(7, 10, 1, 'doctor', NULL, 'Completed', '2026-01-29 14:00:01', '2026-01-29 15:32:17', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, NULL, '0000-00-00', 1, 'In-Person', 500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 10, 1, 'doctor', NULL, 'Scheduled', '2026-01-29 14:00:32', '2026-01-29 14:00:32', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 3, NULL, '0000-00-00', 1, 'In-Person', 200.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(9, 19, 1, 'lab_test', 1, 'Report_Ready', '2026-02-02 22:17:52', '2026-02-06 18:35:13', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'uploads/prescriptions/prescription_19_1770070672_6981229090c41.webp', NULL, 2, 7, '2026-02-14', NULL, NULL, NULL, 'uploads/lab_reports/report_19_1_1770402913.png', NULL, NULL, NULL, NULL, NULL, NULL),
(12, 19, 2, 'ambulance', 3, 'Completed', '2026-02-03 07:31:35', '2026-02-03 07:32:10', NULL, 'দিয়াবাড়ি, ঢাকা বিভাগ', 'আশুলিয়া মডেল টাউন, ঢাকা বিভাগ', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'driver', '01625896555', NULL, NULL, NULL, NULL),
(13, 10, 1, 'doctor', NULL, 'Cancelled', '2026-02-03 08:50:50', '2026-02-03 09:13:11', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, NULL, '0000-00-00', 1, 'In-Person', 500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(14, 10, 1, 'doctor', NULL, 'Completed', '2026-02-03 09:14:33', '2026-02-03 09:14:45', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, NULL, '0000-00-00', 1, 'In-Person', 500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(15, 29, 1, 'ambulance', NULL, 'Pending', '2026-02-06 11:43:14', '2026-02-06 11:43:14', NULL, 'মানিকদি, ঢাকা, ঢাকা বিভাগ', 'বাউনিয়াবাদ সড়ক, মিরপুর, ঢাকা, ঢাকা বিভাগ', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'user', '01521010202', NULL, NULL, NULL, NULL),
(16, 25, 1, 'lab_test', 1, 'Report_Ready', '2026-02-06 11:55:59', '2026-02-06 11:57:14', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'uploads/prescriptions/prescription_25_1770378959_6985d6cfa99ac.png', NULL, 2, NULL, '2026-02-14', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(17, 29, 1, 'lab_test', 1, 'Report_Ready', '2026-02-06 12:29:59', '2026-02-06 18:38:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'uploads/prescriptions/prescription_29_1770380999_6985dec7dec0b.png', NULL, 2, 7, '2026-02-14', NULL, NULL, NULL, 'uploads/lab_reports/report_29_1_1770403080.jpg', NULL, NULL, NULL, NULL, NULL, NULL),
(18, 29, 1, 'lab_test', 1, 'Report_Ready', '2026-02-06 12:50:21', '2026-02-06 12:52:19', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'uploads/prescriptions/prescription_29_1770382221_6985e38d8a243.png', NULL, 3, NULL, '2026-02-15', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(19, 29, 1, 'bed', 1, 'Released', '2026-02-06 12:55:48', '2026-02-06 12:57:27', NULL, NULL, NULL, NULL, 'ICU', '2026-02-06 18:57:09', '2026-02-06 13:57:27', 'some', 'uploads/prescriptions/bed_prescription_29_1770382548_6985e4d480d41.png', NULL, NULL, NULL, NULL, NULL, NULL, 2000.00, NULL, 'user', '01234563214', NULL, NULL, NULL, NULL),
(20, 10, 1, 'lab_test', 1, 'Report_Ready', '2026-02-06 18:39:32', '2026-02-06 18:56:23', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'uploads/prescriptions/prescription_10_1770403172_6986356483436.jpg', NULL, 3, 7, '2026-02-08', NULL, NULL, NULL, 'uploads/lab_reports/report_10_1_1770404183.png', NULL, NULL, NULL, NULL, NULL, NULL),
(21, 25, 1, 'doctor', NULL, 'Completed', '2026-02-11 09:42:03', '2026-02-11 09:53:30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, NULL, '0000-00-00', 1, 'In-Person', 500.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(22, 25, 1, 'doctor', NULL, 'Scheduled', '2026-02-11 09:46:46', '2026-02-11 09:46:46', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 4, NULL, '2026-02-21', 1, 'In-Person', 90.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `branch_admins`
--

CREATE TABLE `branch_admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `role` enum('SuperHospitalAdmin','SubHospitalAdmin','LabAdmin') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `branch_admins`
--

INSERT INTO `branch_admins` (`id`, `branch_id`, `user_id`, `role`, `created_at`, `deleted_at`, `deleted_by`) VALUES
(1, 1, 11, 'SuperHospitalAdmin', '2026-01-20 06:05:21', NULL, NULL),
(2, 2, 6, 'SubHospitalAdmin', '2026-01-20 06:05:21', NULL, NULL),
(3, 1, 7, 'LabAdmin', '2026-01-20 06:05:21', NULL, NULL),
(13, 1, 12, 'LabAdmin', '2026-01-27 14:36:51', NULL, NULL),
(14, 4, 17, 'SubHospitalAdmin', '2026-01-29 15:20:11', NULL, NULL),
(20, 12, 41, 'SuperHospitalAdmin', '2026-02-11 07:28:47', NULL, NULL),
(21, 13, 42, 'SuperHospitalAdmin', '2026-02-11 07:47:35', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `branch_availability`
--

CREATE TABLE `branch_availability` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` enum('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
  `is_open` tinyint(1) DEFAULT 1,
  `opening_time` time DEFAULT NULL,
  `closing_time` time DEFAULT NULL,
  `is_24_hours` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `branch_availability`
--

INSERT INTO `branch_availability` (`id`, `branch_id`, `day_of_week`, `is_open`, `opening_time`, `closing_time`, `is_24_hours`, `created_at`, `updated_at`) VALUES
(36, 1, 'Saturday', 1, NULL, NULL, 1, '2026-02-07 11:38:02', '2026-02-07 11:38:02'),
(37, 1, 'Sunday', 1, NULL, NULL, 1, '2026-02-07 11:38:02', '2026-02-07 11:38:02'),
(38, 1, 'Monday', 1, NULL, NULL, 1, '2026-02-07 11:38:02', '2026-02-07 11:38:02'),
(39, 1, 'Tuesday', 1, NULL, NULL, 1, '2026-02-07 11:38:02', '2026-02-07 11:38:02'),
(40, 1, 'Wednesday', 1, NULL, NULL, 1, '2026-02-07 11:38:02', '2026-02-07 11:38:02'),
(41, 1, 'Thursday', 1, NULL, NULL, 1, '2026-02-07 11:38:02', '2026-02-07 11:38:02'),
(42, 1, 'Friday', 1, NULL, NULL, 1, '2026-02-07 11:38:02', '2026-02-07 11:38:02');

-- --------------------------------------------------------

--
-- Table structure for table `branch_lab_tests`
--

CREATE TABLE `branch_lab_tests` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `test_id` int(10) UNSIGNED NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `branch_lab_tests`
--

INSERT INTO `branch_lab_tests` (`id`, `branch_id`, `test_id`, `price`, `is_available`, `updated_at`) VALUES
(1, 1, 1, 500.00, 1, '2026-01-27 17:42:45');

-- --------------------------------------------------------

--
-- Table structure for table `branch_services`
--

CREATE TABLE `branch_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `service_id` int(10) UNSIGNED NOT NULL,
  `is_24x7` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `branch_technician_assoc`
--

CREATE TABLE `branch_technician_assoc` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `technician_id` int(10) UNSIGNED NOT NULL,
  `joining_date` date NOT NULL,
  `leaving_date` date DEFAULT NULL,
  `status` enum('Active','Inactive','Pending') NOT NULL DEFAULT 'Pending',
  `requested_by_user_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branch_technician_assoc`
--

INSERT INTO `branch_technician_assoc` (`id`, `branch_id`, `technician_id`, `joining_date`, `leaving_date`, `status`, `requested_by_user_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-01-20', NULL, 'Active', 9, '2026-01-20 06:05:21', '2026-01-22 12:04:45'),
(2, 1, 2, '2026-01-27', NULL, 'Active', 13, '2026-01-27 14:40:49', '2026-01-27 17:43:04'),
(3, 1, 3, '2026-01-29', NULL, 'Active', 16, '2026-01-29 15:12:31', '2026-01-29 15:12:37'),
(4, 1, 6, '2026-02-06', NULL, 'Active', 30, '2026-02-06 11:53:13', '2026-02-06 11:54:45'),
(5, 1, 7, '2026-02-06', NULL, 'Active', 31, '2026-02-06 12:48:38', '2026-02-06 12:49:25');

-- --------------------------------------------------------

--
-- Table structure for table `districts`
--

CREATE TABLE `districts` (
  `id` int(10) UNSIGNED NOT NULL,
  `division_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `districts`
--

INSERT INTO `districts` (`id`, `division_id`, `name`) VALUES
(1, 5, 'Barguna'),
(2, 5, 'Barishal'),
(3, 5, 'Bhola'),
(4, 4, 'Bogura'),
(5, 2, 'Brahmanbaria'),
(6, 3, 'Bagerhat'),
(7, 2, 'Bandarban'),
(8, 2, 'Chandpur'),
(9, 4, 'Chapainawabganj'),
(10, 2, 'Chattogram'),
(11, 3, 'Chuadanga'),
(12, 2, 'Cumilla'),
(13, 2, 'Cox\'s Bazar'),
(14, 1, 'Dhaka'),
(15, 7, 'Dinajpur'),
(16, 1, 'Faridpur'),
(17, 2, 'Feni'),
(18, 7, 'Gaibandha'),
(19, 1, 'Gazipur'),
(20, 1, 'Gopalganj'),
(21, 6, 'Habiganj'),
(22, 8, 'Jamalpur'),
(23, 3, 'Jashore'),
(24, 5, 'Jhalokati'),
(25, 3, 'Jhenaidah'),
(26, 4, 'Joypurhat'),
(27, 2, 'Khagrachhari'),
(28, 3, 'Khulna'),
(29, 1, 'Kishoreganj'),
(30, 7, 'Kurigram'),
(31, 3, 'Kushtia'),
(32, 2, 'Lakshmipur'),
(33, 7, 'Lalmonirhat'),
(34, 1, 'Madaripur'),
(35, 3, 'Magura'),
(36, 1, 'Manikganj'),
(37, 6, 'Moulvibazar'),
(38, 3, 'Meherpur'),
(39, 1, 'Munshiganj'),
(40, 8, 'Mymensingh'),
(41, 4, 'Naogaon'),
(42, 3, 'Narail'),
(43, 1, 'Narayanganj'),
(44, 1, 'Narsingdi'),
(45, 4, 'Natore'),
(46, 8, 'Netrokona'),
(47, 7, 'Nilphamari'),
(48, 2, 'Noakhali'),
(49, 4, 'Pabna'),
(50, 7, 'Panchagarh'),
(51, 5, 'Patuakhali'),
(52, 5, 'Pirojpur'),
(53, 1, 'Rajbari'),
(54, 4, 'Rajshahi'),
(55, 2, 'Rangamati'),
(56, 7, 'Rangpur'),
(57, 3, 'Satkhira'),
(58, 1, 'Shariatpur'),
(59, 8, 'Sherpur'),
(60, 4, 'Sirajganj'),
(61, 6, 'Sunamganj'),
(62, 6, 'Sylhet'),
(63, 1, 'Tangail'),
(64, 7, 'Thakurgaon');

-- --------------------------------------------------------

--
-- Table structure for table `divisions`
--

CREATE TABLE `divisions` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `divisions`
--

INSERT INTO `divisions` (`id`, `name`) VALUES
(5, 'Barishal'),
(2, 'Chattogram'),
(1, 'Dhaka'),
(3, 'Khulna'),
(8, 'Mymensingh'),
(4, 'Rajshahi'),
(7, 'Rangpur'),
(6, 'Sylhet');

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `specialization_id` int(10) UNSIGNED NOT NULL,
  `qualifications` text DEFAULT NULL,
  `is_verified` enum('Verified','Pending','Rejected','Inactive') NOT NULL DEFAULT 'Pending',
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`id`, `user_id`, `specialization_id`, `qualifications`, `is_verified`, `application_date`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(1, 3, 1, 'MBBS, FCPS', 'Verified', '2026-01-20 06:05:21', '2026-01-20 06:05:21', '2026-01-27 17:37:33', NULL, NULL),
(2, 4, 6, 'MBBS, DDV', 'Verified', '2026-01-20 06:05:21', '2026-01-20 06:05:21', '2026-02-11 13:26:44', NULL, NULL),
(3, 15, 8, 'MBBS,FCPS', 'Verified', '2026-01-27 14:42:57', '2026-01-27 14:42:57', '2026-01-27 14:43:57', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `doctor_documents`
--

CREATE TABLE `doctor_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_user_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `document_name` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctor_documents`
--

INSERT INTO `doctor_documents` (`id`, `doctor_user_id`, `file_path`, `document_name`, `uploaded_at`, `deleted_at`, `deleted_by`) VALUES
(1, 15, 'uploads/doctor_certificates/doc_15_6978cef1b6ec1.jpeg', '1ac751c1-ef71-42e8-b465-4e716d4e7669.jpeg', '2026-01-27 14:42:57', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `doctor_schedules`
--

CREATE TABLE `doctor_schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` enum('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `consultation_fee` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctor_schedules`
--

INSERT INTO `doctor_schedules` (`id`, `doctor_id`, `branch_id`, `day_of_week`, `start_time`, `end_time`, `consultation_fee`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(2, 3, 1, 'Saturday', '16:00:00', '22:00:00', 500.00, '2026-01-29 06:50:28', '2026-01-29 06:50:28', NULL, NULL),
(3, 1, 1, 'Tuesday', '16:00:00', '22:00:00', 200.00, '2026-01-29 06:50:51', '2026-01-29 06:50:51', NULL, NULL),
(4, 1, 1, 'Saturday', '15:33:00', '17:02:00', 90.00, '2026-01-29 15:08:05', '2026-01-29 15:08:05', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `doctor_signatures`
--

CREATE TABLE `doctor_signatures` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `signature_type` enum('Text','Image') DEFAULT 'Text',
  `signature_text` varchar(255) DEFAULT NULL,
  `signature_image` varchar(255) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctor_signatures`
--

INSERT INTO `doctor_signatures` (`id`, `doctor_id`, `signature_type`, `signature_text`, `signature_image`, `is_default`, `created_at`, `updated_at`) VALUES
(3, 3, 'Text', 'Md. Sabbir Rahman Samir', NULL, 1, '2026-02-11 09:49:49', '2026-02-11 09:49:49');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_verification_history`
--

CREATE TABLE `doctor_verification_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `status` enum('Verified','Pending','Rejected') NOT NULL,
  `changed_by_admin_id` int(10) UNSIGNED NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctor_verification_history`
--

INSERT INTO `doctor_verification_history` (`id`, `doctor_id`, `status`, `changed_by_admin_id`, `remarks`, `created_at`) VALUES
(1, 3, 'Verified', 10, NULL, '2026-01-27 14:43:57'),
(2, 1, '', 10, NULL, '2026-01-27 17:37:25'),
(3, 1, 'Verified', 10, NULL, '2026-01-27 17:37:33'),
(4, 2, 'Verified', 10, NULL, '2026-01-29 15:14:00');

-- --------------------------------------------------------

--
-- Table structure for table `driver_earnings`
--

CREATE TABLE `driver_earnings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `driver_id` int(10) UNSIGNED NOT NULL,
  `ride_id` bigint(20) UNSIGNED NOT NULL,
  `fare_amount` decimal(10,2) NOT NULL,
  `commission_percent` decimal(5,2) DEFAULT 0.00,
  `commission_amount` decimal(10,2) DEFAULT 0.00,
  `net_earning` decimal(10,2) NOT NULL,
  `earning_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `driver_earnings`
--

INSERT INTO `driver_earnings` (`id`, `driver_id`, `ride_id`, `fare_amount`, `commission_percent`, `commission_amount`, `net_earning`, `earning_date`, `created_at`) VALUES
(1, 1, 10, 232.49, 10.00, 23.25, 209.24, '2026-02-02', '2026-02-02 13:38:52'),
(10, 1, 12, 251.09, 10.00, 25.11, 225.98, '2026-02-02', '2026-02-02 13:45:38'),
(11, 1, 13, 251.09, 10.00, 25.11, 225.98, '2026-02-02', '2026-02-02 13:52:43'),
(12, 1, 14, 251.09, 10.00, 25.11, 225.98, '2026-02-02', '2026-02-02 13:53:01'),
(13, 1, 17, 240.49, 10.00, 24.05, 216.44, '2026-02-02', '2026-02-02 13:56:19'),
(14, 1, 19, 241.92, 10.00, 24.19, 217.73, '2026-02-03', '2026-02-02 19:16:56');

-- --------------------------------------------------------

--
-- Table structure for table `hospitals`
--

CREATE TABLE `hospitals` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `hospital_type` enum('Government','Private') NOT NULL,
  `status` enum('Active','Inactive','LicenseExpired') NOT NULL DEFAULT 'Active',
  `license_number` varchar(50) DEFAULT NULL,
  `license_expiry_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hospitals`
--

INSERT INTO `hospitals` (`id`, `name`, `hospital_type`, `status`, `license_number`, `license_expiry_date`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(1, 'Square Hospitals Ltd.', 'Private', 'Active', 'SQL-001', '2028-02-11', '2026-01-20 06:05:21', '2026-02-11 07:42:32', NULL, NULL),
(2, 'Dhaka Medical College', 'Government', 'Active', 'DMCH-001', NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21', NULL, NULL),
(10, 'Test Hospital - Expired', 'Private', 'Active', 'LIC-TEST-001', '2028-02-11', '2026-02-11 07:28:47', '2026-02-11 07:36:16', NULL, NULL),
(11, 'Popular', 'Private', 'Active', 'ty566744', '2028-02-11', '2026-02-11 07:47:35', '2026-02-11 07:47:35', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `hospital_branches`
--

CREATE TABLE `hospital_branches` (
  `id` int(10) UNSIGNED NOT NULL,
  `hospital_id` int(10) UNSIGNED NOT NULL,
  `branch_name` varchar(150) NOT NULL,
  `upazila_id` int(10) UNSIGNED NOT NULL,
  `address` text NOT NULL,
  `hotline` varchar(255) DEFAULT NULL,
  `is_main_branch` tinyint(1) DEFAULT 0,
  `status` varchar(50) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hospital_branches`
--

INSERT INTO `hospital_branches` (`id`, `hospital_id`, `branch_name`, `upazila_id`, `address`, `hotline`, `is_main_branch`, `status`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(1, 1, 'Dhanmondi Branch', 2, 'Panthapath, Dhaka', '999, 888', 1, 'Active', '2026-01-20 06:05:21', '2026-02-02 20:44:59', NULL, NULL),
(2, 1, 'Gulshan Branch', 1, 'Gulshan 2, Dhaka', '666', 0, 'Active', '2026-01-20 06:05:21', '2026-02-07 11:43:13', NULL, NULL),
(3, 2, 'Main Campus', 1, 'Ramna, Dhaka', NULL, 1, 'Active', '2026-01-20 06:05:21', '2026-02-11 13:35:07', NULL, NULL),
(4, 1, 's', 25, 'dw3rq', '333', 0, 'Suspended', '2026-01-29 15:15:04', '2026-02-11 13:34:46', NULL, NULL),
(5, 1, 's', 25, 'dw3rq', '333', 0, 'Suspended', '2026-01-29 15:16:51', '2026-02-11 13:34:46', NULL, NULL),
(12, 10, 'Main Branch', 6, 'Test Address', '12345', 1, 'Active', '2026-02-11 07:28:47', '2026-02-11 13:35:03', NULL, NULL),
(13, 11, 'Main Branch', 2, 'house 87 road 17 sector 11', '6665', 1, 'Active', '2026-02-11 07:47:35', '2026-02-11 07:47:35', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `hospital_doctor_assoc`
--

CREATE TABLE `hospital_doctor_assoc` (
  `id` int(10) UNSIGNED NOT NULL,
  `hospital_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED DEFAULT NULL,
  `doctor_id` int(10) UNSIGNED NOT NULL,
  `joining_date` date NOT NULL,
  `leaving_date` date DEFAULT NULL,
  `status` enum('Active','Inactive','Pending','Rejected') NOT NULL DEFAULT 'Pending',
  `invited_by_admin_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hospital_doctor_assoc`
--

INSERT INTO `hospital_doctor_assoc` (`id`, `hospital_id`, `branch_id`, `doctor_id`, `joining_date`, `leaving_date`, `status`, `invited_by_admin_id`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 1, '2026-01-20', NULL, 'Active', 5, '2026-01-20 06:05:21', '2026-01-27 17:43:37'),
(4, 1, NULL, 3, '2926-01-01', NULL, 'Active', 11, '2026-01-29 06:24:10', '2026-01-29 06:24:37'),
(6, 1, NULL, 2, '2026-03-03', NULL, 'Pending', 11, '2026-02-03 06:02:00', '2026-02-03 06:02:00');

-- --------------------------------------------------------

--
-- Table structure for table `hospital_services`
--

CREATE TABLE `hospital_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `service_name` varchar(255) NOT NULL,
  `service_name_bn` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hospital_services`
--

INSERT INTO `hospital_services` (`id`, `service_name`, `service_name_bn`, `description`, `icon`, `created_at`) VALUES
(1, 'Emergency Care', 'জরুরী সেবা', NULL, 'fa-ambulance', '2026-02-02 10:37:05'),
(2, 'Pharmacy', 'ফার্মেসী', NULL, 'fa-pills', '2026-02-02 10:37:05'),
(3, 'Lab Services', 'ল্যাব সেবা', NULL, 'fa-flask', '2026-02-02 10:37:05'),
(4, 'X-Ray & Imaging', 'এক্স-রে এবং ইমেজিং', NULL, 'fa-x-ray', '2026-02-02 10:37:05'),
(5, 'Surgery', 'সার্জারি', NULL, 'fa-scalpel', '2026-02-02 10:37:05'),
(6, 'ICU', 'আইসিইউ (নিবিড় পরিচর্যা কেন্দ্র)', NULL, 'fa-procedures', '2026-02-02 10:37:05'),
(7, 'CCU', 'সিসিইউ (করোনারি কেয়ার ইউনিট)', NULL, 'fa-heartbeat', '2026-02-02 10:37:05'),
(8, 'Blood Bank', 'ব্লাড ব্যাংক', NULL, 'fa-tint', '2026-02-02 10:37:05'),
(9, 'Dialysis', 'ডায়ালাইসিস', NULL, 'fa-kidneys', '2026-02-02 10:37:05'),
(10, 'Physiotherapy', 'ফিজিওথেরাপি', NULL, 'fa-walking', '2026-02-02 10:37:05'),
(11, 'Ambulance Service', 'অ্যাম্বুলেন্স সেবা', NULL, 'fa-truck-medical', '2026-02-02 10:37:05'),
(12, 'Vaccination', 'টিকাদান', NULL, 'fa-syringe', '2026-02-02 10:37:05'),
(13, 'Mother & Child Care', 'মাতৃ ও শিশু স্বাস্থ্য', NULL, 'fa-baby', '2026-02-02 10:37:05'),
(14, 'Dental Care', 'দন্ত চিকিৎসা', NULL, 'fa-tooth', '2026-02-02 10:37:05');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `invoice_type` enum('Bed','Lab','Pharmacy','Consultation','Ambulance','Other') NOT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `patient_user_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `tax` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `paid_amount` decimal(10,2) DEFAULT 0.00,
  `due_amount` decimal(10,2) DEFAULT 0.00,
  `payment_status` enum('Pending','Partial','Paid','Refunded') DEFAULT 'Pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `invoice_date` datetime NOT NULL DEFAULT current_timestamp(),
  `due_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `generated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `item_description` text DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lab_schedules`
--

CREATE TABLE `lab_schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `schedule_name` varchar(100) DEFAULT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `test_type_id` int(10) UNSIGNED DEFAULT NULL,
  `day_of_week` enum('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `patient_capacity` int(11) NOT NULL DEFAULT 10,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lab_schedules`
--

INSERT INTO `lab_schedules` (`id`, `schedule_name`, `branch_id`, `test_type_id`, `day_of_week`, `start_time`, `end_time`, `patient_capacity`, `deleted_at`, `deleted_by`) VALUES
(2, 'সাধারণ শিডিউল', 1, NULL, 'Saturday', '09:00:00', '17:00:00', 50, NULL, NULL),
(3, 'সাধারণ শিডিউল', 1, NULL, 'Sunday', '09:00:00', '17:00:00', 50, NULL, NULL),
(4, 'সকালের শিফট', 1, 1, 'Sunday', '09:00:00', '17:00:00', 123, '2026-01-29 15:24:11', 12),
(5, '24 ঘণ্টা খোলা', 1, 1, 'Saturday', '09:00:00', '17:00:00', 20, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lab_technicians`
--

CREATE TABLE `lab_technicians` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `qualifications` text NOT NULL,
  `status` enum('Verified','Pending','Rejected','Inactive') NOT NULL DEFAULT 'Pending',
  `verification_date` timestamp NULL DEFAULT NULL,
  `last_verification_date` datetime DEFAULT NULL,
  `verification_notes` text DEFAULT NULL,
  `verification_expiry` date DEFAULT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lab_technicians`
--

INSERT INTO `lab_technicians` (`id`, `user_id`, `qualifications`, `status`, `verification_date`, `last_verification_date`, `verification_notes`, `verification_expiry`, `verified_by`, `application_date`, `deleted_at`, `deleted_by`) VALUES
(1, 9, 'B.Sc in Pathology', 'Verified', NULL, NULL, NULL, NULL, NULL, '2026-01-20 06:05:21', NULL, NULL),
(2, 13, 'Bsc', 'Verified', NULL, NULL, NULL, NULL, NULL, '2026-01-27 14:39:40', NULL, NULL),
(3, 16, 'Bsc', 'Verified', NULL, NULL, NULL, NULL, NULL, '2026-01-29 14:40:38', NULL, NULL),
(4, 18, 'Bsc', 'Inactive', NULL, NULL, 'e', NULL, NULL, '2026-01-31 10:42:48', NULL, NULL),
(5, 20, 'Bsc', 'Verified', '2026-02-02 13:28:10', '2026-02-02 19:28:10', NULL, NULL, 10, '2026-02-02 18:15:02', NULL, NULL),
(6, 30, 'B.SC in Microbiology', 'Verified', '2026-02-06 06:52:14', '2026-02-06 12:52:14', NULL, NULL, 25, '2026-02-06 11:51:22', NULL, NULL),
(7, 31, 'B.SC in Cardiology', 'Verified', '2026-02-06 07:47:00', '2026-02-06 13:47:00', NULL, NULL, 25, '2026-02-06 12:46:11', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lab_tests`
--

CREATE TABLE `lab_tests` (
  `id` int(10) UNSIGNED NOT NULL,
  `test_name` varchar(255) NOT NULL,
  `test_code` varchar(50) DEFAULT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lab_tests`
--

INSERT INTO `lab_tests` (`id`, `test_name`, `test_code`, `category_id`, `price`, `deleted_at`, `deleted_by`) VALUES
(1, 'Complete Blood Count (CBC)', 'L-001', NULL, 500.00, NULL, NULL),
(2, 'Fasting Blood Sugar (FBS)', 'L-002', NULL, 250.00, NULL, NULL),
(3, 'Lipid Profile', 'L-003', NULL, 1200.00, NULL, NULL),
(4, 'Urine R/E', 'L-004', NULL, 200.00, NULL, NULL),
(5, 'Erythrocyte Sedimentation Rate (ESR)', 'L-005', NULL, 150.00, NULL, NULL),
(6, 'Prothrombin Time (PT)', 'L-006', NULL, 300.00, NULL, NULL),
(7, 'Activated Partial Thromboplastin Time (APTT)', 'L-007', NULL, 350.00, NULL, NULL),
(8, 'Bleeding Time (BT)', 'L-008', NULL, 100.00, NULL, NULL),
(9, 'Clotting Time (CT)', 'L-009', NULL, 100.00, NULL, NULL),
(10, 'Platelet Count', 'L-010', NULL, 200.00, NULL, NULL),
(11, 'Hemoglobin (Hb)', 'L-011', NULL, 100.00, NULL, NULL),
(12, 'Hematocrit (HCT)', 'L-012', NULL, 100.00, NULL, NULL),
(13, 'White Blood Cell Count (WBC)', 'L-013', NULL, 150.00, NULL, NULL),
(14, 'Differential Count', 'L-014', NULL, 200.00, NULL, NULL),
(15, 'Postprandial Blood Sugar (PPBS)', 'L-015', NULL, 250.00, NULL, NULL),
(16, 'Random Blood Sugar (RBS)', 'L-016', NULL, 200.00, NULL, NULL),
(17, 'HbA1c', 'L-017', NULL, 800.00, NULL, NULL),
(18, 'Total Cholesterol', 'L-018', NULL, 300.00, NULL, NULL),
(19, 'HDL Cholesterol', 'L-019', NULL, 250.00, NULL, NULL),
(20, 'LDL Cholesterol', 'L-020', NULL, 250.00, NULL, NULL),
(21, 'Triglycerides', 'L-021', NULL, 250.00, NULL, NULL),
(22, 'VLDL Cholesterol', 'L-022', NULL, 250.00, NULL, NULL),
(23, 'Liver Function Test (LFT)', 'L-023', NULL, 1200.00, NULL, NULL),
(24, 'SGOT (AST)', 'L-024', NULL, 200.00, NULL, NULL),
(25, 'SGPT (ALT)', 'L-025', NULL, 200.00, NULL, NULL),
(26, 'Alkaline Phosphatase (ALP)', 'L-026', NULL, 200.00, NULL, NULL),
(27, 'Total Bilirubin', 'L-027', NULL, 150.00, NULL, NULL),
(28, 'Direct Bilirubin', 'L-028', NULL, 150.00, NULL, NULL),
(29, 'Indirect Bilirubin', 'L-029', NULL, 150.00, NULL, NULL),
(30, 'Total Protein', 'L-030', NULL, 200.00, NULL, NULL),
(31, 'Albumin', 'L-031', NULL, 150.00, NULL, NULL),
(32, 'Globulin', 'L-032', NULL, 150.00, NULL, NULL),
(33, 'Kidney Function Test (KFT)', 'L-033', NULL, 1000.00, NULL, NULL),
(34, 'Blood Urea', 'L-034', NULL, 150.00, NULL, NULL),
(35, 'Serum Creatinine', 'L-035', NULL, 150.00, NULL, NULL),
(36, 'Uric Acid', 'L-036', NULL, 200.00, NULL, NULL),
(37, 'Electrolytes', 'L-037', NULL, 500.00, NULL, NULL),
(38, 'Sodium', 'L-038', NULL, 100.00, NULL, NULL),
(39, 'Potassium', 'L-039', NULL, 100.00, NULL, NULL),
(40, 'Chloride', 'L-040', NULL, 100.00, NULL, NULL),
(41, 'Calcium', 'L-041', NULL, 150.00, NULL, NULL),
(42, 'Phosphorus', 'L-042', NULL, 150.00, NULL, NULL),
(43, 'Magnesium', 'L-043', NULL, 200.00, NULL, NULL),
(44, 'Serum Amylase', 'L-044', NULL, 300.00, NULL, NULL),
(45, 'Serum Lipase', 'L-045', NULL, 350.00, NULL, NULL),
(46, 'Serum Creatine Kinase (CK)', 'L-046', NULL, 400.00, NULL, NULL),
(47, 'Serum Lactate Dehydrogenase (LDH)', 'L-047', NULL, 300.00, NULL, NULL),
(48, 'Troponin I', 'L-048', NULL, 600.00, NULL, NULL),
(49, 'C-Reactive Protein (CRP)', 'L-049', NULL, 300.00, NULL, NULL),
(50, 'Rheumatoid Factor (RF)', 'L-050', NULL, 400.00, NULL, NULL),
(51, 'Anti-Streptolysin O (ASO)', 'L-051', NULL, 350.00, NULL, NULL),
(52, 'Urine Culture', 'L-052', NULL, 500.00, NULL, NULL),
(53, 'Urine Protein', 'L-053', NULL, 100.00, NULL, NULL),
(54, 'Urine Sugar', 'L-054', NULL, 100.00, NULL, NULL),
(55, 'Urine Ketone', 'L-055', NULL, 100.00, NULL, NULL),
(56, 'Urine Bilirubin', 'L-056', NULL, 100.00, NULL, NULL),
(57, 'Urine Urobilinogen', 'L-057', NULL, 100.00, NULL, NULL),
(58, 'Urine Nitrite', 'L-058', NULL, 100.00, NULL, NULL),
(59, 'Urine Leukocyte Esterase', 'L-059', NULL, 100.00, NULL, NULL),
(60, 'Stool R/E', 'L-060', NULL, 200.00, NULL, NULL),
(61, 'Stool Culture', 'L-061', NULL, 600.00, NULL, NULL),
(62, 'Stool Occult Blood', 'L-062', NULL, 300.00, NULL, NULL),
(63, 'Blood Culture', 'L-063', NULL, 800.00, NULL, NULL),
(64, 'Sputum Culture', 'L-064', NULL, 700.00, NULL, NULL),
(65, 'Pus Culture', 'L-065', NULL, 700.00, NULL, NULL),
(66, 'CSF Culture', 'L-066', NULL, 1000.00, NULL, NULL),
(67, 'Antibiotic Sensitivity Test', 'L-067', NULL, 500.00, NULL, NULL),
(68, 'HIV Test', 'L-068', NULL, 500.00, NULL, NULL),
(69, 'HBsAg', 'L-069', NULL, 300.00, NULL, NULL),
(70, 'Anti HCV', 'L-070', NULL, 400.00, NULL, NULL),
(71, 'VDRL', 'L-071', NULL, 250.00, NULL, NULL),
(72, 'TPHA', 'L-072', NULL, 300.00, NULL, NULL),
(73, 'Dengue NS1', 'L-073', NULL, 600.00, NULL, NULL),
(74, 'Dengue IgM', 'L-074', NULL, 500.00, NULL, NULL),
(75, 'Dengue IgG', 'L-075', NULL, 500.00, NULL, NULL),
(76, 'Malaria Parasite', 'L-076', NULL, 200.00, NULL, NULL),
(77, 'Typhoid IgM', 'L-077', NULL, 400.00, NULL, NULL),
(78, 'Typhoid IgG', 'L-078', NULL, 400.00, NULL, NULL),
(79, 'TSH', 'L-079', NULL, 300.00, NULL, NULL),
(80, 'T3', 'L-080', NULL, 250.00, NULL, NULL),
(81, 'T4', 'L-081', NULL, 250.00, NULL, NULL),
(82, 'Free T3', 'L-082', NULL, 300.00, NULL, NULL),
(83, 'Free T4', 'L-083', NULL, 300.00, NULL, NULL),
(84, 'Testosterone', 'L-084', NULL, 500.00, NULL, NULL),
(85, 'Progesterone', 'L-085', NULL, 400.00, NULL, NULL),
(86, 'Estradiol', 'L-086', NULL, 400.00, NULL, NULL),
(87, 'LH', 'L-087', NULL, 350.00, NULL, NULL),
(88, 'FSH', 'L-088', NULL, 350.00, NULL, NULL),
(89, 'Prolactin', 'L-089', NULL, 400.00, NULL, NULL),
(90, 'Cortisol', 'L-090', NULL, 500.00, NULL, NULL),
(91, 'Insulin', 'L-091', NULL, 400.00, NULL, NULL),
(92, 'C-Peptide', 'L-092', NULL, 450.00, NULL, NULL),
(93, 'Vitamin D', 'L-093', NULL, 600.00, NULL, NULL),
(94, 'Vitamin B12', 'L-094', NULL, 500.00, NULL, NULL),
(95, 'Folate', 'L-095', NULL, 400.00, NULL, NULL),
(96, 'Ferritin', 'L-096', NULL, 500.00, NULL, NULL),
(97, 'Iron', 'L-097', NULL, 200.00, NULL, NULL),
(98, 'TIBC', 'L-098', NULL, 250.00, NULL, NULL),
(99, 'Transferrin', 'L-099', NULL, 300.00, NULL, NULL),
(100, 'Pregnancy Test', 'L-100', NULL, 200.00, NULL, NULL),
(101, 'Beta HCG', 'L-101', NULL, 300.00, NULL, NULL),
(102, 'PSA', 'L-102', NULL, 600.00, NULL, NULL),
(103, 'CEA', 'L-103', NULL, 700.00, NULL, NULL),
(104, 'CA 125', 'L-104', NULL, 800.00, NULL, NULL),
(105, 'CA 19-9', 'L-105', NULL, 800.00, NULL, NULL),
(106, 'AFP', 'L-106', NULL, 700.00, NULL, NULL),
(107, 'Blood Group', 'L-107', NULL, 150.00, NULL, NULL),
(108, 'Rh Typing', 'L-108', NULL, 100.00, NULL, NULL),
(109, 'Cross Matching', 'L-109', NULL, 300.00, NULL, NULL),
(110, 'Coombs Test', 'L-110', NULL, 400.00, NULL, NULL),
(111, 'Hb Electrophoresis', 'L-111', NULL, 1000.00, NULL, NULL),
(112, 'G6PD', 'L-112', NULL, 500.00, NULL, NULL),
(113, 'Osmotic Fragility', 'L-113', NULL, 600.00, NULL, NULL),
(114, 'Bone Marrow Aspiration', 'L-114', NULL, 2000.00, NULL, NULL),
(115, 'FNAC', 'L-115', NULL, 1500.00, NULL, NULL),
(116, 'Biopsy', 'L-116', NULL, 2500.00, NULL, NULL),
(117, 'Pap Smear', 'L-117', NULL, 800.00, NULL, NULL),
(118, 'Gram Stain', 'L-118', NULL, 200.00, NULL, NULL),
(119, 'AFB Stain', 'L-119', NULL, 300.00, NULL, NULL),
(120, 'India Ink Preparation', 'L-120', NULL, 250.00, NULL, NULL),
(121, 'KOH Mount', 'L-121', NULL, 200.00, NULL, NULL),
(122, 'Wet Mount', 'L-122', NULL, 150.00, NULL, NULL),
(123, 'Hanging Drop Preparation', 'L-123', NULL, 200.00, NULL, NULL),
(124, 'PCR Test', 'L-124', NULL, 1500.00, NULL, NULL),
(125, 'ELISA', 'L-125', NULL, 1000.00, NULL, NULL),
(126, 'Western Blot', 'L-126', NULL, 2000.00, NULL, NULL),
(127, 'Serology', 'L-127', NULL, 500.00, NULL, NULL),
(128, 'Mantoux Test', 'L-128', NULL, 200.00, NULL, NULL),
(129, 'Widal Test', 'L-129', NULL, 400.00, NULL, NULL),
(130, 'Brucella Test', 'L-130', NULL, 500.00, NULL, NULL),
(131, 'Chikungunya IgM', 'L-131', NULL, 600.00, NULL, NULL),
(132, 'Chikungunya IgG', 'L-132', NULL, 600.00, NULL, NULL),
(133, 'Zika Virus Test', 'L-133', NULL, 800.00, NULL, NULL),
(134, 'Ebola Test', 'L-134', NULL, 1000.00, NULL, NULL),
(135, 'COVID-19 RT-PCR', 'L-135', NULL, 2000.00, NULL, NULL),
(136, 'COVID-19 Antibody', 'L-136', NULL, 600.00, NULL, NULL),
(137, 'Influenza A/B', 'L-137', NULL, 800.00, NULL, NULL),
(138, 'Respiratory Syncytial Virus (RSV)', 'L-138', NULL, 700.00, NULL, NULL),
(139, 'Hepatitis A IgM', 'L-139', NULL, 400.00, NULL, NULL),
(140, 'Hepatitis E IgM', 'L-140', NULL, 400.00, NULL, NULL),
(141, 'Cytomegalovirus (CMV) IgM', 'L-141', NULL, 500.00, NULL, NULL),
(142, 'Epstein-Barr Virus (EBV)', 'L-142', NULL, 600.00, NULL, NULL),
(143, 'Toxoplasma IgM', 'L-143', NULL, 500.00, NULL, NULL),
(144, 'Rubella IgM', 'L-144', NULL, 400.00, NULL, NULL),
(145, 'Measles IgM', 'L-145', NULL, 400.00, NULL, NULL),
(146, 'Mumps IgM', 'L-146', NULL, 400.00, NULL, NULL),
(147, 'Varicella Zoster IgM', 'L-147', NULL, 400.00, NULL, NULL),
(148, 'Herpes Simplex Virus (HSV)', 'L-148', NULL, 500.00, NULL, NULL),
(149, 'Syphilis Test', 'L-149', NULL, 300.00, NULL, NULL),
(150, 'Chlamydia Test', 'L-150', NULL, 600.00, NULL, NULL),
(151, 'Gonorrhea Test', 'L-151', NULL, 600.00, NULL, NULL),
(152, 'Trichomonas Test', 'L-152', NULL, 500.00, NULL, NULL),
(153, 'Candida Culture', 'L-153', NULL, 400.00, NULL, NULL),
(154, 'Fungal Culture', 'L-154', NULL, 600.00, NULL, NULL),
(155, 'Acid Fast Bacilli (AFB) Culture', 'L-155', NULL, 800.00, NULL, NULL),
(156, 'Mycobacterium Culture', 'L-156', NULL, 1000.00, NULL, NULL),
(157, 'Leptospira Test', 'L-157', NULL, 500.00, NULL, NULL),
(158, 'Rickettsia Test', 'L-158', NULL, 600.00, NULL, NULL),
(159, 'Borreliosis Test', 'L-159', NULL, 700.00, NULL, NULL),
(160, 'Anaplasma Test', 'L-160', NULL, 600.00, NULL, NULL),
(161, 'Ehrlichia Test', 'L-161', NULL, 600.00, NULL, NULL),
(162, 'Babesia Test', 'L-162', NULL, 500.00, NULL, NULL),
(163, 'Plasmodium Test', 'L-163', NULL, 300.00, NULL, NULL),
(164, 'Trypanosoma Test', 'L-164', NULL, 600.00, NULL, NULL),
(165, 'Leishmania Test', 'L-165', NULL, 500.00, NULL, NULL),
(166, 'Schistosoma Test', 'L-166', NULL, 600.00, NULL, NULL),
(167, 'Fasciola Test', 'L-167', NULL, 500.00, NULL, NULL),
(168, 'Taenia Test', 'L-168', NULL, 400.00, NULL, NULL),
(169, 'Ascaris Test', 'L-169', NULL, 300.00, NULL, NULL),
(170, 'Hookworm Test', 'L-170', NULL, 300.00, NULL, NULL),
(171, 'Strongyloides Test', 'L-171', NULL, 400.00, NULL, NULL),
(172, 'Trichuris Test', 'L-172', NULL, 300.00, NULL, NULL),
(173, 'Enterobius Test', 'L-173', NULL, 300.00, NULL, NULL),
(174, 'Hymenolepis Test', 'L-174', NULL, 400.00, NULL, NULL),
(175, 'Diphyllobothrium Test', 'L-175', NULL, 500.00, NULL, NULL),
(176, 'Clonorchis Test', 'L-176', NULL, 600.00, NULL, NULL),
(177, 'Opisthorchis Test', 'L-177', NULL, 600.00, NULL, NULL),
(178, 'Fasciolopsis Test', 'L-178', NULL, 500.00, NULL, NULL),
(179, 'Metagonimus Test', 'L-179', NULL, 500.00, NULL, NULL),
(180, 'Heterophyes Test', 'L-180', NULL, 500.00, NULL, NULL),
(181, 'Echinococcus Test', 'L-181', NULL, 600.00, NULL, NULL),
(182, 'Taenia Solium Test', 'L-182', NULL, 400.00, NULL, NULL),
(183, 'Taenia Saginata Test', 'L-183', NULL, 400.00, NULL, NULL),
(184, 'Hymenolepis Nana Test', 'L-184', NULL, 400.00, NULL, NULL),
(185, 'Dipylidium Test', 'L-185', NULL, 400.00, NULL, NULL),
(186, 'Spirometra Test', 'L-186', NULL, 500.00, NULL, NULL),
(187, 'Gnathostoma Test', 'L-187', NULL, 600.00, NULL, NULL),
(188, 'Angiostrongylus Test', 'L-188', NULL, 600.00, NULL, NULL),
(189, 'Paragonimus Test', 'L-189', NULL, 600.00, NULL, NULL),
(190, 'Toxocara Test', 'L-190', NULL, 500.00, NULL, NULL),
(191, 'Baylisascaris Test', 'L-191', NULL, 600.00, NULL, NULL),
(192, 'Ancylostoma Test', 'L-192', NULL, 300.00, NULL, NULL),
(193, 'Necator Test', 'L-193', NULL, 300.00, NULL, NULL),
(194, 'Trichostrongylus Test', 'L-194', NULL, 400.00, NULL, NULL),
(195, 'Oesophagostomum Test', 'L-195', NULL, 500.00, NULL, NULL),
(196, 'Capillaria Test', 'L-196', NULL, 500.00, NULL, NULL),
(197, 'Trichinella Test', 'L-197', NULL, 600.00, NULL, NULL),
(198, 'Dracunculus Test', 'L-198', NULL, 600.00, NULL, NULL),
(199, 'Wuchereria Test', 'L-199', NULL, 500.00, NULL, NULL),
(200, 'Brugia Test', 'L-200', NULL, 500.00, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lab_test_categories`
--

CREATE TABLE `lab_test_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `category_name_bn` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lab_test_categories`
--

INSERT INTO `lab_test_categories` (`id`, `category_name`, `category_name_bn`, `description`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(1, 'Blood Test', 'রক্ত পরীক্ষা', 'All types of blood tests including CBC, glucose, etc.', '2026-02-02 10:37:04', '2026-02-07 11:36:41', NULL, NULL),
(2, 'X-Ray', 'এক্স-রে', 'X-Ray imaging services', '2026-02-02 10:37:04', '2026-02-07 11:36:41', NULL, NULL),
(3, 'MRI', 'এমআরআই', 'Magnetic Resonance Imaging', '2026-02-02 10:37:04', '2026-02-07 11:36:41', NULL, NULL),
(4, 'CT Scan', 'সিটি স্ক্যান', 'Computed Tomography Scan', '2026-02-02 10:37:04', '2026-02-07 11:36:41', NULL, NULL),
(5, 'Ultrasound', 'আল্ট্রাসাউন্ড', 'Ultrasound imaging', '2026-02-02 10:37:04', '2026-02-07 11:36:41', NULL, NULL),
(6, 'ECG/EKG', 'ইসিজি', 'Electrocardiogram', '2026-02-02 10:37:04', '2026-02-07 11:36:41', NULL, NULL),
(7, 'Pathology', 'প্যাথলজি', 'Tissue and cell examination', '2026-02-02 10:37:04', '2026-02-07 11:36:41', NULL, NULL),
(8, 'Urine Test', 'প্রস্রাব পরীক্ষা', 'Urine analysis', '2026-02-02 10:37:04', '2026-02-07 11:36:41', NULL, NULL),
(9, 'Microbiology', 'মাইক্রোবায়োলজি', 'Culture and sensitivity tests', '2026-02-02 10:37:04', '2026-02-07 11:36:41', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `license_notifications`
--

CREATE TABLE `license_notifications` (
  `id` int(11) NOT NULL,
  `hospital_id` int(11) NOT NULL,
  `days_remaining` int(11) NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `medical_records`
--

CREATE TABLE `medical_records` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `record_type` enum('Lab Report','X-Ray','Prescription','Medical Certificate','Other') NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` int(11) DEFAULT NULL,
  `record_date` date DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `medical_records`
--

INSERT INTO `medical_records` (`id`, `user_id`, `record_type`, `title`, `description`, `file_path`, `file_type`, `file_size`, `record_date`, `uploaded_at`, `deleted_at`) VALUES
(1, 10, 'Prescription', 'Prescription - 03 Feb 2026', 'Diagnosis: s', 'view_prescription.php?id=19', 'prescription', NULL, '2026-02-03', '2026-02-03 09:03:22', NULL),
(2, 25, 'Prescription', 'Prescription - 11 Feb 2026', 'Diagnosis: gff', 'view_prescription.php?id=20', 'prescription', NULL, '2026-02-11', '2026-02-11 09:53:30', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `medicines`
--

CREATE TABLE `medicines` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `generic_name` varchar(255) DEFAULT NULL,
  `manufacturer` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `strength` varchar(50) DEFAULT NULL,
  `unit_type` enum('Piece','Strip','Box','Bottle','Vial') DEFAULT 'Piece',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `medicines`
--

INSERT INTO `medicines` (`id`, `name`, `generic_name`, `manufacturer`, `category`, `strength`, `unit_type`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Napa 500mg', 'Paracetamol', 'Beximco Pharmaceuticals', 'Tablet', '500mg', 'Piece', 'Pain relief and fever reducer', '2026-02-03 08:37:35', '2026-02-03 08:37:35'),
(2, 'Ace 100mg', 'Aceclofenac', 'Square Pharmaceuticals', 'Tablet', '100mg', 'Piece', 'Anti-inflammatory pain reliever', '2026-02-03 08:37:35', '2026-02-03 08:37:35'),
(3, 'Sergel 20mg', 'Omeprazole', 'Incepta Pharmaceuticals', 'Capsule', '20mg', 'Piece', 'Proton pump inhibitor', '2026-02-03 08:37:35', '2026-02-03 08:37:35'),
(4, 'Amodis 500mg', 'Amoxicillin', 'Healthcare Pharmaceuticals', 'Capsule', '500mg', 'Piece', 'Antibiotic', '2026-02-03 08:37:35', '2026-02-03 08:37:35'),
(5, 'Fexo 120mg', 'Fexofenadine', 'Renata Limited', 'Tablet', '120mg', 'Piece', 'Antihistamine', '2026-02-03 08:37:35', '2026-02-03 08:37:35');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `is_read`, `created_at`, `deleted_at`, `deleted_by`) VALUES
(1, 13, 'আপনার MediVerse ল্যাব টেকনিশিয়ান প্রোফাইলের স্ট্যাটাস \'Verified\' করা হয়েছে।', 1, '2026-01-27 14:40:14', NULL, NULL),
(2, 15, 'আপনার MediVerse ডাক্তার প্রোফাইলের স্ট্যাটাস \'Verified\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-01-27 14:43:57', NULL, NULL),
(3, 10, 'Dr. Md. Sabbir Rahman Samir এর সাথে আপনার অ্যাপয়েন্টমেন্টটি 2026-03-01 তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: 1।', 1, '2026-01-27 17:30:47', NULL, NULL),
(4, 3, 'আপনার MediVerse ডাক্তার প্রোফাইলের স্ট্যাটাস \'Inactive\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-01-27 17:37:25', NULL, NULL),
(5, 3, 'আপনার MediVerse ডাক্তার প্রোফাইলের স্ট্যাটাস \'Verified\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-01-27 17:37:33', NULL, NULL),
(6, 1, 'আপনার \'Complete Blood Count (CBC)\' টেস্টের রিপোর্ট তৈরি হয়েছে।', 1, '2026-01-27 17:39:09', NULL, NULL),
(7, 11, 'ডাক্তার Md. Sabbir Rahman Samir আপনার Square Hospitals Ltd. হাসপাতালে যোগদানের আবেদনটি গ্রহণ করেছেন।', 0, '2026-01-29 06:24:38', NULL, NULL),
(8, 10, 'Dr. Md. Sabbir Rahman Samir এর সাথে আপনার অ্যাপয়েন্টমেন্টটি 2026-01-31 তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: 1।', 1, '2026-01-29 07:00:33', NULL, NULL),
(9, 10, 'Dr. Md. Sabbir Rahman Samir এর সাথে আপনার অ্যাপয়েন্টমেন্টটি 2026-01-31 তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: 2।', 1, '2026-01-29 12:03:45', NULL, NULL),
(10, 10, 'Dr. Md. Sabbir Rahman Samir এর সাথে আপনার অ্যাপয়েন্টমেন্টটি 2026-02-07 তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: 1।', 1, '2026-01-29 14:00:01', NULL, NULL),
(11, 10, 'Dr. Dr. Badrul Alam এর সাথে আপনার অ্যাপয়েন্টমেন্টটি 2026-02-03 তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: 1।', 1, '2026-01-29 14:00:32', NULL, NULL),
(12, 16, 'আপনার MediVerse ল্যাব টেকনিশিয়ান প্রোফাইলের স্ট্যাটাস \'Verified\' করা হয়েছে।', 0, '2026-01-29 14:41:46', NULL, NULL),
(13, 10, 'অভিনন্দন! Square Hospitals Ltd.-এ আপনার ICU বেডের আবেদনটি কনফার্ম করা হয়েছে।', 1, '2026-01-29 14:50:09', NULL, NULL),
(14, 4, 'আপনার MediVerse ডাক্তার প্রোফাইলের স্ট্যাটাস \'Verified\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-01-29 15:14:00', NULL, NULL),
(15, 18, 'আপনার MediVerse ল্যাব টেকনিশিয়ান প্রোফাইলের স্ট্যাটাস \'Verified\' করা হয়েছে।', 0, '2026-01-31 10:45:00', NULL, NULL),
(16, 18, 'আপনার MediVerse ল্যাব টেকনিশিয়ান প্রোফাইলের স্ট্যাটাস \'Verified\' করা হয়েছে।', 0, '2026-01-31 10:45:01', NULL, NULL),
(17, 18, 'Your MediVerse lab technician profile status has been \'Verified\'.', 0, '2026-01-31 10:48:44', NULL, NULL),
(18, 19, 'আপনার অ্যাম্বুলেন্স ড্রাইভার প্রোফাইলের স্ট্যাটাস \'Verified\'-এ পরিবর্তন করা হয়েছে।', 1, '2026-02-02 11:08:07', NULL, NULL),
(19, 19, 'আপনার অ্যাম্বুলেন্স ড্রাইভার প্রোফাইলের স্ট্যাটাস \'Verified\'-এ পরিবর্তন করা হয়েছে।', 1, '2026-02-02 11:08:07', NULL, NULL),
(20, 10, '✅ অভিনন্দন! Square Hospitals Ltd.-এ আপনার ICU বেডের আবেদনটি অনুমোদন করা হয়েছে।', 1, '2026-02-02 14:32:16', NULL, NULL),
(21, 10, '🏥 আপনার Square Hospitals Ltd. থেকে বেড রিলিজ করা হয়েছে।\n📋 ইনভয়েস নম্বর: BED-20260202-00004\n📅 মোট থাকা: 1 দিন\n💰 মোট বিল: ৳2,000.00', 1, '2026-02-02 14:38:21', NULL, NULL),
(22, 20, 'আপনার ল্যাব টেকনিশিয়ান প্রোফাইল ভেরিফাই করা হয়েছে। এখন আপনি অ্যাপয়েন্টমেন্ট দেখতে ও রিপোর্ট আপলোড করতে পারবেন।', 0, '2026-02-02 18:28:10', NULL, NULL),
(23, 10, 'Dr. Md. Sabbir Rahman Samir এর সাথে আপনার অ্যাপয়েন্টমেন্টটি 2026-02-07 তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: 1।', 1, '2026-02-03 08:50:50', NULL, NULL),
(24, 10, 'Dr. Md. Sabbir Rahman Samir এর সাথে আপনার অ্যাপয়েন্টমেন্টটি 2026-02-07 তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: 1।', 1, '2026-02-03 09:14:33', NULL, NULL),
(25, 29, 'আপনার অ্যাম্বুলেন্স ড্রাইভার প্রোফাইলের স্ট্যাটাস \'Verified\'-এ পরিবর্তন করা হয়েছে।', 1, '2026-02-06 11:39:17', NULL, NULL),
(26, 30, 'আপনার ল্যাব টেকনিশিয়ান প্রোফাইল ভেরিফাই করা হয়েছে। এখন আপনি অ্যাপয়েন্টমেন্ট দেখতে ও রিপোর্ট আপলোড করতে পারবেন।', 0, '2026-02-06 11:52:14', NULL, NULL),
(27, 31, 'আপনার ল্যাব টেকনিশিয়ান প্রোফাইল ভেরিফাই করা হয়েছে। এখন আপনি অ্যাপয়েন্টমেন্ট দেখতে ও রিপোর্ট আপলোড করতে পারবেন।', 0, '2026-02-06 12:47:00', NULL, NULL),
(28, 29, '✅ অভিনন্দন! Square Hospitals Ltd.-এ আপনার ICU বেডের আবেদনটি অনুমোদন করা হয়েছে।', 0, '2026-02-06 12:57:09', NULL, NULL),
(29, 29, '🏥 আপনার Square Hospitals Ltd. থেকে বেড রিলিজ করা হয়েছে।\n📋 ইনভয়েস নম্বর: BED-20260206-00019\n📅 মোট থাকা: 1 দিন\n💰 মোট বিল: ৳2,000.00', 0, '2026-02-06 12:57:27', NULL, NULL),
(30, 19, 'আপনার \'Complete Blood Count (CBC)\' টেস্টের রিপোর্ট তৈরি হয়েছে।', 1, '2026-02-06 18:35:13', NULL, NULL),
(31, 29, 'আপনার \'Complete Blood Count (CBC)\' টেস্টের রিপোর্ট তৈরি হয়েছে।', 0, '2026-02-06 18:38:00', NULL, NULL),
(32, 10, 'আপনার \'Complete Blood Count (CBC)\' টেস্টের রিপোর্ট তৈরি হয়েছে।', 1, '2026-02-06 18:56:23', NULL, NULL),
(37, 41, 'আপনার হাসপাতালের (Test Hospital - Expired) লাইসেন্সের মেয়াদ উত্তীর্ণ হয়েছে। সিস্টেম অ্যাক্সেস ব্লক করা হয়েছে। অনুগ্রহ করে লাইসেন্স নবায়নের জন্য সিস্টেম অ্যাডমিনের সাথে যোগাযোগ করুন।', 0, '2026-02-11 07:28:47', NULL, NULL),
(38, 11, 'আপনার হাসপাতালের লাইসেন্স নবায়ন করা হয়েছে। নতুন মেয়াদ: 11 Feb, 2028। সিস্টেম অ্যাক্সেস পুনরায় সক্রিয় করা হয়েছে।', 0, '2026-02-11 07:36:10', NULL, NULL),
(39, 41, 'আপনার হাসপাতালের লাইসেন্স নবায়ন করা হয়েছে। নতুন মেয়াদ: 11 Feb, 2028। সিস্টেম অ্যাক্সেস পুনরায় সক্রিয় করা হয়েছে।', 0, '2026-02-11 07:36:16', NULL, NULL),
(40, 4, 'আপনার ডাক্তার প্রোফাইলের স্ট্যাটাস \'Inactive\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-02-11 07:37:53', NULL, NULL),
(41, 4, 'আপনার ডাক্তার প্রোফাইলের স্ট্যাটাস \'Verified\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-02-11 07:37:57', NULL, NULL),
(42, 11, 'আপনার হাসপাতালের লাইসেন্স নবায়ন করা হয়েছে। নতুন মেয়াদ: 12 Feb, 2026। সিস্টেম অ্যাক্সেস পুনরায় সক্রিয় করা হয়েছে।', 0, '2026-02-11 07:41:48', NULL, NULL),
(43, 11, 'আপনার হাসপাতালের লাইসেন্স নবায়ন করা হয়েছে। নতুন মেয়াদ: 11 Feb, 2028। সিস্টেম অ্যাক্সেস পুনরায় সক্রিয় করা হয়েছে।', 0, '2026-02-11 07:42:32', NULL, NULL),
(44, 25, 'Dr. Md. Sabbir Rahman Samir এর সাথে আপনার অ্যাপয়েন্টমেন্টটি 2026-02-14 তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: 1।', 1, '2026-02-11 09:42:03', NULL, NULL),
(45, 25, 'Dr. Dr. Badrul Alam এর সাথে আপনার অ্যাপয়েন্টমেন্টটি 2026-02-21 তারিখে সফলভাবে বুক করা হয়েছে। আপনার সিরিয়াল নম্বর: 1।', 1, '2026-02-11 09:46:46', NULL, NULL),
(46, 17, 'আপনার হাসপাতাল শাখার স্ট্যাটাস \'Suspended\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-02-11 13:24:33', NULL, NULL),
(47, 4, 'আপনার ডাক্তার প্রোফাইলের স্ট্যাটাস \'Inactive\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-02-11 13:26:41', NULL, NULL),
(48, 4, 'আপনার ডাক্তার প্রোফাইলের স্ট্যাটাস \'Verified\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-02-11 13:26:44', NULL, NULL),
(49, 18, 'আপনার ল্যাব টেকনিশিয়ান অ্যাকাউন্ট নিষ্ক্রিয় করা হয়েছে। কারণ: e', 0, '2026-02-11 13:26:55', NULL, NULL),
(50, 41, 'আপনার হাসপাতাল শাখার স্ট্যাটাস \'Suspended\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-02-11 13:34:59', NULL, NULL),
(51, 41, 'আপনার হাসপাতাল শাখার স্ট্যাটাস \'Active\'-এ পরিবর্তন করা হয়েছে।', 0, '2026-02-11 13:35:03', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pharmacies`
--

CREATE TABLE `pharmacies` (
  `id` int(11) NOT NULL,
  `pharmacy_type` enum('Hospital','Outside') NOT NULL,
  `name` varchar(255) NOT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `license_number` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `status` enum('Active','Pending','Suspended','Rejected') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pharmacies`
--

INSERT INTO `pharmacies` (`id`, `pharmacy_type`, `name`, `branch_id`, `license_number`, `phone`, `email`, `address`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Outside', 'Lazz Pharma', NULL, '88765jhg875', '222', 'pharmacy@gmail.com', 'house 87 road 17 sector 11,uttara,dhaka', 'Active', '2026-02-03 09:51:59', '2026-02-03 09:51:59'),
(2, 'Hospital', 'Square Hospitals pharmacy', 1, '1232SFF676', '33556778', 'hospitalpharmacyadmin@gmail.com', 'Panthapath, Dhaka', 'Active', '2026-02-07 11:51:30', '2026-02-11 13:27:28'),
(3, 'Hospital', 'Square Hospitals pharmacy', 2, '34235fdsfd', '6575678676', 'hospitalpharmacyadmin2@gmail.com', 'Gulshan 2, Dhaka', 'Active', '2026-02-07 12:00:55', '2026-02-07 12:00:55'),
(4, 'Outside', 'sabbir Pharma', NULL, 'kghui0940950', '999222', 'shinchanadmin@gmail.com', 'house 3 , road 11, Sitakunda, Chattogram, Chattogram', 'Active', '2026-02-11 13:47:32', '2026-02-11 13:47:32');

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy_admins`
--

CREATE TABLE `pharmacy_admins` (
  `id` int(11) NOT NULL,
  `pharmacy_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pharmacy_admins`
--

INSERT INTO `pharmacy_admins` (`id`, `pharmacy_id`, `user_id`, `assigned_at`) VALUES
(1, 1, 22, '2026-02-03 09:51:59'),
(2, 2, 32, '2026-02-07 11:51:30'),
(3, 3, 33, '2026-02-07 12:00:55'),
(4, 4, 43, '2026-02-11 13:47:32');

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy_applications`
--

CREATE TABLE `pharmacy_applications` (
  `id` int(11) NOT NULL,
  `pharmacy_name` varchar(255) NOT NULL,
  `owner_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `license_number` varchar(100) NOT NULL,
  `license_document` varchar(500) DEFAULT NULL,
  `trade_license` varchar(500) DEFAULT NULL,
  `other_documents` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `rejection_reason` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pharmacy_applications`
--

INSERT INTO `pharmacy_applications` (`id`, `pharmacy_name`, `owner_name`, `email`, `phone`, `address`, `license_number`, `license_document`, `trade_license`, `other_documents`, `status`, `rejection_reason`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(1, 'Lazz Pharma', 'pharmacy', 'pharmacy@gmail.com', '222', 'house 87 road 17 sector 11,uttara,dhaka', '88765jhg875', 'uploads/pharmacy_applications/6981c4711fc54_544629906_808510351708736_7670690992914183445_n.jpg', 'uploads/pharmacy_applications/6981c47120156_Screenshot 2025-03-25 004215.png', NULL, 'Approved', NULL, 10, '2026-02-03 09:51:59', '2026-02-03 09:48:33'),
(2, 'sabbir Pharma', 'shinchan', 'shinchanadmin@gmail.com', '999222', 'house 3 , road 11, Sitakunda, Chattogram, Chattogram', 'kghui0940950', 'uploads/pharmacy_applications/698c884da26e7_10643.jpg', 'uploads/pharmacy_applications/698c884da297f_10641.jpg', NULL, 'Approved', NULL, 10, '2026-02-11 13:47:32', '2026-02-11 13:46:53');

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy_delivery_orders`
--

CREATE TABLE `pharmacy_delivery_orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `pharmacy_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `prescription_image` varchar(500) DEFAULT NULL,
  `delivery_address` text NOT NULL,
  `delivery_phone` varchar(20) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Processing','Ready','Out for Delivery','Delivered','Cancelled') DEFAULT 'Pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy_invoices`
--

CREATE TABLE `pharmacy_invoices` (
  `id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `pharmacy_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `tax` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('Cash','Card','Mobile Banking','Credit') DEFAULT 'Cash',
  `payment_status` enum('Paid','Pending','Partial') DEFAULT 'Paid',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy_invoice_items`
--

CREATE TABLE `pharmacy_invoice_items` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `medicine_name` varchar(255) NOT NULL,
  `batch_number` varchar(100) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy_orders`
--

CREATE TABLE `pharmacy_orders` (
  `id` int(11) NOT NULL,
  `pharmacy_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `items_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`items_json`)),
  `total_amount` decimal(10,2) DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `status` enum('Pending','Processing','Out for Delivery','Delivered','Cancelled') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy_staff`
--

CREATE TABLE `pharmacy_staff` (
  `id` int(11) NOT NULL,
  `pharmacy_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Active','Inactive') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pharmacy_staff`
--

INSERT INTO `pharmacy_staff` (`id`, `pharmacy_id`, `user_id`, `created_by`, `created_at`, `status`) VALUES
(1, 1, 23, 22, '2026-02-03 10:11:44', 'Active'),
(2, 1, 24, 22, '2026-02-03 10:20:19', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy_stock`
--

CREATE TABLE `pharmacy_stock` (
  `id` int(11) NOT NULL,
  `pharmacy_id` int(11) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `price_per_piece` decimal(10,2) NOT NULL,
  `reorder_level` int(11) DEFAULT 10,
  `batch_number` varchar(100) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `prescriptions`
--

CREATE TABLE `prescriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `diagnosis` text DEFAULT NULL,
  `advice` text DEFAULT NULL,
  `doctor_signature_id` int(10) UNSIGNED DEFAULT NULL,
  `signed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prescriptions`
--

INSERT INTO `prescriptions` (`id`, `booking_id`, `diagnosis`, `advice`, `doctor_signature_id`, `signed_at`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(16, 7, 'ss', '', NULL, NULL, '2026-01-29 15:54:07', '2026-01-29 15:54:07', NULL, NULL),
(17, 2, 'hhh', '', NULL, NULL, '2026-02-02 10:00:33', '2026-02-02 10:00:33', NULL, NULL),
(18, 6, 's', '', 1, '2026-02-03 03:52:05', '2026-02-03 08:52:05', '2026-02-03 08:52:05', NULL, NULL),
(19, 5, 's', '', 1, '2026-02-03 04:03:22', '2026-02-03 09:03:22', '2026-02-03 09:03:22', NULL, NULL),
(20, 21, 'gff', 'ghhg', 3, '2026-02-11 04:53:30', '2026-02-11 09:53:30', '2026-02-11 09:53:30', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `prescription_admission_recommendations`
--

CREATE TABLE `prescription_admission_recommendations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `prescription_id` bigint(20) UNSIGNED NOT NULL,
  `admission_type` enum('Ward','Cabin','ICU','CCU') NOT NULL,
  `recommended_days` int(11) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `priority` enum('Normal','Urgent','Emergency') DEFAULT 'Normal',
  `status` enum('Recommended','Approved','Admitted','Declined') DEFAULT 'Recommended',
  `approved_by` int(10) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `prescription_lab_tests`
--

CREATE TABLE `prescription_lab_tests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `prescription_id` bigint(20) UNSIGNED NOT NULL,
  `lab_test_id` int(10) UNSIGNED DEFAULT NULL,
  `custom_test_name` varchar(255) DEFAULT NULL,
  `priority` enum('Normal','Urgent','Emergency') DEFAULT 'Normal',
  `notes` text DEFAULT NULL,
  `status` enum('Recommended','Approved','Completed','Cancelled') DEFAULT 'Recommended',
  `approved_by` int(10) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `prescription_medicines`
--

CREATE TABLE `prescription_medicines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `prescription_id` bigint(20) UNSIGNED NOT NULL,
  `medicine_name` varchar(255) NOT NULL,
  `dosage` varchar(100) DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prescription_medicines`
--

INSERT INTO `prescription_medicines` (`id`, `prescription_id`, `medicine_name`, `dosage`, `duration`) VALUES
(4, 16, 'Napa', '1+1+1', '30days'),
(5, 17, 'Napa', '1+1+1', '30days'),
(6, 18, 'Napa', '1+1+1', '30days'),
(7, 19, 'Napa', '1+1+1', '30days'),
(8, 20, 'Napa', '1+1+1', '2');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `rateable_id` int(10) UNSIGNED NOT NULL,
  `rateable_type` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ratings`
--

INSERT INTO `ratings` (`id`, `user_id`, `rating`, `comment`, `rateable_id`, `rateable_type`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(1, 10, 5, '', 2, 'Hospital', '2026-01-23 17:49:02', '2026-01-23 17:49:02', NULL, NULL),
(2, 10, 5, '', 1, 'Hospital', '2026-01-23 17:53:58', '2026-01-23 17:54:17', NULL, NULL),
(4, 10, 5, '', 1, 'Branch', '2026-01-23 18:09:54', '2026-01-27 17:29:29', NULL, NULL),
(7, 10, 5, '', 3, 'Branch', '2026-01-23 18:24:59', '2026-01-23 18:24:59', NULL, NULL),
(8, 10, 5, '', 2, 'Branch', '2026-01-23 18:29:21', '2026-01-23 18:29:21', NULL, NULL),
(10, 1, 5, '', 3, 'Doctor', '2026-01-28 13:29:31', '2026-01-28 13:29:31', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `soft_delete_audit_trail`
--

CREATE TABLE `soft_delete_audit_trail` (
  `id` int(11) NOT NULL,
  `table_name` varchar(255) NOT NULL,
  `record_id` int(11) NOT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `action` enum('soft_delete','restore','permanent_delete') DEFAULT 'soft_delete',
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `soft_delete_audit_trail`
--

INSERT INTO `soft_delete_audit_trail` (`id`, `table_name`, `record_id`, `deleted_by`, `deleted_at`, `reason`, `action`, `metadata`, `created_at`) VALUES
(1, 'activity_logs', 0, NULL, NULL, 'Soft delete migration completed for activity log tables', 'soft_delete', NULL, '2026-01-29 12:20:27');

-- --------------------------------------------------------

--
-- Table structure for table `specializations`
--

CREATE TABLE `specializations` (
  `id` int(10) UNSIGNED NOT NULL,
  `name_en` varchar(100) NOT NULL,
  `name_bn` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `specializations`
--

INSERT INTO `specializations` (`id`, `name_en`, `name_bn`) VALUES
(1, 'Cardiology', 'কার্ডিওলজি'),
(2, 'Neurology', 'নিউরোলোজি'),
(3, 'Orthopedics', 'অর্থোপেডিকস'),
(4, 'Pediatrics', 'পেডিয়াট্রিক্স'),
(5, 'General Surgery', 'জেনারেল সার্জারি'),
(6, 'Dermatology', 'ডার্মাটোলজি'),
(7, 'Gastroenterology', 'গ্যাস্ট্রোএন্টারোলজি'),
(8, 'ENT', 'ইএনটি'),
(9, 'General Physician', 'সাধারণ চিকিৎসক'),
(10, 'Cardiology', 'হৃদরোগ বিশেষজ্ঞ'),
(11, 'Dermatology', 'চর্ম ও যৌন রোগ বিশেষজ্ঞ'),
(12, 'Pediatrics', 'শিশু রোগ বিশেষজ্ঞ'),
(13, 'Gynecology & Obstetrics', 'গাইনোকোলজি ও অবস্টেট্রিক্স'),
(14, 'Neurology', 'নিউরোলজি (স্নায়ুরোগ)'),
(15, 'Orthopedics', 'অর্থোপেডিকস (হাড় ও জোড়)'),
(16, 'Gastroenterology', 'গ্যাস্ট্রোলিভার (পরিপাকতন্ত্র)'),
(17, 'ENT (Ear, Nose, Throat)', 'নাক, কান, গলা রোগ বিশেষজ্ঞ'),
(18, 'Urology', 'ইউরোলজি (মূত্রনালী ও কিডনি)'),
(19, 'Nephrology', 'নেফ্রোলজি (কিডনি রোগ)'),
(20, 'Psychiatry', 'মানসিক রোগ'),
(21, 'Oncology', 'অনকোলজি (ক্যান্সার)'),
(22, 'Pulmonology', 'বক্ষব্যাধি ও এজমা'),
(23, 'Endocrinology & Diabetes', 'ডায়াবেটিস ও হরমোন'),
(24, 'Ophthalmology', 'চক্ষু বিশেষজ্ঞ'),
(25, 'Dental Surgery', 'ডেন্টাল (দাঁত ও মুখ)'),
(26, 'Physical Medicine', 'ফিজিক্যাল মেডিসিন'),
(27, 'Nutritionist', 'পুষ্টিবিদ'),
(28, 'Hematology', 'হেমাটোলজি (রক্ত রোগ)'),
(29, 'Rheumatology', 'বাত ও ব্যথা'),
(30, 'Anesthesiology', 'অ্যানেস্থেসিয়া'),
(31, 'Plastic Surgery', 'প্লাস্টিক সার্জারি'),
(32, 'Neurosurgery', 'নিউরোসার্জারি'),
(33, 'Cardiothoracic Surgery', 'কার্ডিওথোরাসিক সার্জারি'),
(34, 'Vascular Surgery', 'ভাস্কুলার সার্জারি'),
(35, 'Pediatric Surgery', 'শিশু সার্জারি'),
(36, 'Colorectal Surgery', 'কলোরেক্টাল সার্জারি'),
(37, 'Hepatology', 'হেপাটোলজি (লিভার)'),
(38, 'Neonatology', 'নবজাতক'),
(39, 'Infectious Disease', 'সংক্রামক রোগ'),
(40, 'Internal Medicine', 'ইন্টারনাল মেডিসিন'),
(41, 'General Surgery', 'জেনারেল সার্জারি'),
(42, 'Radiology & Imaging', 'রেডিওলজি ও ইমেজিং'),
(43, 'Pathology', 'প্যাথলজি'),
(44, 'Microbiology', 'মাইক্রোবায়োলজি'),
(45, 'Biochemistry', 'বায়োকেমিস্ট্রি'),
(46, 'Forensic Medicine', 'ফরেনসিক মেডিসিন'),
(47, 'Community Medicine', 'কমিউনিটি মেডিসিন'),
(48, 'Pharmacology', 'ফার্মাকোলজি'),
(49, 'Physiology', 'ফিজিওলজি'),
(50, 'Anatomy', 'অ্যানাটমি'),
(51, 'Family Medicine', 'ফ্যামিলি মেডিসিন'),
(52, 'Geriatrics', 'জেরিয়াট্রিক্স (বার্ধক্যজনিত রোগ)'),
(53, 'Pain Management', 'পেইন ম্যানেজমেন্ট'),
(54, 'Sexual Medicine', 'সেক্সুয়াল মেডিসিন'),
(55, 'Allergy & Immunology', 'এলার্জি ও ইমিউনোলজি'),
(56, 'Burn & Plastic Surgery', 'বার্ন ও প্লাস্টিক সার্জারি'),
(57, 'Occupational Therapy', 'অকুপেশনাল থেরাপি'),
(58, 'Physiotherapy', 'ফিজিওথেরাপি'),
(59, 'Speech Therapy', 'স্পিচ থেরাপি'),
(60, 'Clinical Psychology', 'ক্লিনিক্যাল সাইকোলজি'),
(61, 'Critical Care Medicine', 'ক্রিটিক্যাল কেয়ার মেডিসিন'),
(62, 'Emergency Medicine', 'ইমার্জেন্সি মেডিসিন'),
(63, 'Nuclear Medicine', 'নিউক্লিয়ার মেডিসিন'),
(64, 'Transfusion Medicine', 'ট্রান্সফিউশন মেডিসিন'),
(65, 'Virology', 'ভাইরোলজি'),
(66, 'Parasitology', 'প্যারাসাইটোলজি'),
(67, 'Oral & Maxillofacial Surgery', 'ওরাল ও ম্যাক্সিলোফেসিয়াল সার্জারি'),
(68, 'Orthodontics', 'অর্থোডন্টিক্স (দাঁত সোজা করা)'),
(69, 'Prosthodontics', 'প্রস্থোডন্টিক্স (কৃত্রিম দাঁত)');

-- --------------------------------------------------------

--
-- Table structure for table `symptoms`
--

CREATE TABLE `symptoms` (
  `id` int(10) UNSIGNED NOT NULL,
  `symptom_name_en` varchar(255) NOT NULL,
  `symptom_name_bn` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `symptoms`
--

INSERT INTO `symptoms` (`id`, `symptom_name_en`, `symptom_name_bn`) VALUES
(1, 'Chest Pain', 'বুক ব্যথা'),
(2, 'Shortness of Breath', 'শ্বাসকষ্ট'),
(3, 'Severe Headache', 'তীব্র মাথাব্যথা'),
(4, 'Fever', 'জ্বর'),
(5, 'Persistent Cough', 'কাশি'),
(6, 'Abdominal Pain', 'পেটে ব্যথা'),
(7, 'Skin Rash', 'ত্বকে ফুসকুড়ি'),
(8, 'Dizziness', 'মাথা ঘোরা'),
(9, 'Weight Gain', 'ওজন বেড়ে যাওয়া'),
(10, 'Loss of Appetite', 'ক্ষুধা মন্দা / অরুচি'),
(11, 'Excessive Thirst', 'অতিরিক্ত পিপাসা'),
(12, 'Frequent Urination', 'ঘন ঘন প্রস্রাব'),
(13, 'Burning Urination', 'প্রস্রাবে জ্বালাপোড়া'),
(14, 'Blood in Urine', 'প্রস্রাবে রক্ত'),
(15, 'Insomnia', 'অনিদ্রা / ঘুম না আসা'),
(16, 'Excessive Sleep', 'অতিরিক্ত ঘুম'),
(17, 'Anxiety', 'দুশ্চিন্তা / উদ্বেগ'),
(18, 'Depression', 'বিষণ্নতা'),
(19, 'Mood Swings', 'মেজাজ খিটখিটে হওয়া'),
(20, 'Memory Loss', 'স্মৃতিশক্তি কমে যাওয়া'),
(21, 'Vision Problems', 'চোখে ঝাপসা দেখা'),
(22, 'Eye Pain', 'চোখ ব্যথা'),
(23, 'Red Eyes', 'চোখ লাল হওয়া'),
(24, 'Ear Pain', 'কান ব্যথা'),
(25, 'Hearing Loss', 'কানে কম শোনা'),
(26, 'Ringing in Ears', 'কানে ভোঁ ভোঁ শব্দ'),
(27, 'Nose Bleed', 'নাক দিয়ে রক্ত পড়া'),
(28, 'Toothache', 'দাঁত ব্যথা'),
(29, 'Bleeding Gums', 'মাড়ি দিয়ে রক্ত পড়া'),
(30, 'Bad Breath', 'মুখে দুর্গন্ধ'),
(31, 'Dry Mouth', 'মুখ শুকিয়ে যাওয়া'),
(32, 'Mouth Ulcer', 'মুখে ঘা'),
(33, 'Difficulty Swallowing', 'গিলতে সমস্যা'),
(34, 'Hoarseness', 'গলার স্বর বসে যাওয়া'),
(35, 'Shivering', 'কাঁপুনি'),
(36, 'Sweating', 'অতিরিক্ত ঘাম'),
(37, 'Cold Hands/Feet', 'হাত-পা ঠান্ডা হয়ে যাওয়া'),
(38, 'Numbness', 'হাত-পা অবশ লাগা'),
(39, 'Tremors', 'হাত-পা কাঁপা'),
(40, 'Fainting', 'জ্ঞান হারানো / অজ্ঞান হওয়া'),
(41, 'Seizures', 'খিঁচুনি'),
(42, 'Paralysis', 'পক্ষাঘাত / প্যারালাইসিস'),
(43, 'Speech Difficulty', 'কথা বলতে সমস্যা'),
(44, 'Confusion', 'বিভ্রান্তি'),
(45, 'Indigestion', 'বদহজম'),
(46, 'Bloating', 'পেট ফাঁপা'),
(47, 'Heartburn', 'বুক জ্বালাপোড়া'),
(48, 'Blood in Stool', 'পায়খানার সাথে রক্ত'),
(49, 'Anal Pain', 'মলদ্বারে ব্যথা'),
(50, 'Menstrual Pain', 'মাসিকের সময় ব্যথা'),
(51, 'Irregular Periods', 'অনিয়মিত মাসিক'),
(52, 'Heavy Bleeding', 'মাসিকে অতিরিক্ত রক্তক্ষরণ'),
(53, 'Vaginal Discharge', 'সাদাস্রাব'),
(54, 'Breast Pain', 'স্তনে ব্যথা'),
(55, 'Lump in Breast', 'স্তনে চাকা'),
(56, 'Erectile Dysfunction', 'যৌন অক্ষমতা'),
(57, 'Low Libido', 'যৌন আগ্রহ কমে যাওয়া'),
(58, 'Infertility', 'বন্ধ্যাত্ব'),
(59, 'Snoring', 'নাক ডাকা'),
(60, 'Sleep Apnea', 'ঘুমের মধ্যে শ্বাস বন্ধ হওয়া'),
(61, 'Allergic Reaction', 'এলার্জি'),
(62, 'Sneezing', 'হাঁচি');

-- --------------------------------------------------------

--
-- Table structure for table `symptom_specialization_mapping`
--

CREATE TABLE `symptom_specialization_mapping` (
  `symptom_id` int(10) UNSIGNED NOT NULL,
  `specialization_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `symptom_specialization_mapping`
--

INSERT INTO `symptom_specialization_mapping` (`symptom_id`, `specialization_id`) VALUES
(1, 1),
(1, 9),
(1, 10),
(2, 1),
(2, 10),
(2, 22),
(2, 40),
(3, 2),
(4, 4),
(4, 9),
(4, 12),
(4, 40),
(6, 7),
(7, 6),
(7, 11),
(8, 2),
(8, 9),
(8, 14),
(8, 17),
(9, 23),
(9, 27),
(9, 40),
(10, 23),
(10, 27),
(10, 40),
(11, 23),
(11, 40),
(12, 23),
(12, 40),
(13, 18),
(13, 19),
(14, 18),
(14, 19),
(15, 2),
(15, 14),
(15, 20),
(15, 60),
(16, 2),
(16, 14),
(16, 20),
(16, 60),
(17, 2),
(17, 14),
(17, 20),
(17, 60),
(18, 2),
(18, 14),
(18, 20),
(18, 60),
(19, 2),
(19, 14),
(19, 20),
(19, 60),
(20, 2),
(20, 14),
(20, 20),
(20, 60),
(21, 24),
(22, 24),
(23, 24),
(24, 17),
(25, 17),
(26, 17),
(27, 17),
(28, 25),
(28, 67),
(29, 25),
(29, 67),
(30, 25),
(30, 67),
(32, 25),
(32, 67),
(35, 23),
(35, 40),
(36, 23),
(36, 40),
(38, 2),
(38, 14),
(38, 32),
(39, 2),
(39, 14),
(39, 32),
(40, 2),
(40, 14),
(40, 32),
(41, 2),
(41, 14),
(41, 32),
(42, 2),
(42, 14),
(42, 32),
(43, 2),
(43, 14),
(43, 32),
(44, 2),
(44, 14),
(44, 20),
(44, 60),
(45, 7),
(45, 9),
(45, 16),
(46, 7),
(46, 9),
(46, 16),
(48, 7),
(48, 9),
(48, 16),
(48, 36),
(50, 13),
(51, 13),
(52, 13),
(53, 13),
(54, 13),
(55, 13),
(56, 18),
(56, 54),
(57, 18),
(57, 54),
(58, 18),
(58, 54);

-- --------------------------------------------------------

--
-- Table structure for table `technician_documents`
--

CREATE TABLE `technician_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `technician_user_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `document_name` varchar(255) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `technician_documents`
--

INSERT INTO `technician_documents` (`id`, `technician_user_id`, `file_path`, `document_name`, `deleted_at`, `deleted_by`) VALUES
(1, 13, 'uploads/technician_certificates/tech_13_6978ce2c42753.jpeg', '1ac751c1-ef71-42e8-b465-4e716d4e7669.jpeg', NULL, NULL),
(2, 16, 'uploads/technician_certificates/tech_16_697b716686ba8.jpeg', '6c477281-fe61-425a-a4da-30dacfc6df15.jpeg', NULL, NULL),
(3, 18, 'uploads/technician_certificates/tech_18_697ddca895d96.png', 'png-clipart-shin-chan-illustration-crayon-shin-chan-shinnosuke-nohara-drawing-donald-duck-animated-film-donald-duck-comics-child-thumbnail.png', NULL, NULL),
(4, 20, 'uploads/technician_certificates/tech_20_6980e9a68f27f.jpg', 'nhs_bangladesh_under_2mb.jpg', NULL, NULL),
(5, 30, 'uploads/technician_certificates/tech_30_6985d5ba961d4.png', 'wallhaven-x6pd6z.png', NULL, NULL),
(6, 31, 'uploads/technician_certificates/tech_31_6985e293a9455.png', 'wallhaven-x6pd6z.png', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `technician_specializations`
--

CREATE TABLE `technician_specializations` (
  `id` int(10) UNSIGNED NOT NULL,
  `technician_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `technician_specializations`
--

INSERT INTO `technician_specializations` (`id`, `technician_id`, `category_id`, `is_primary`, `created_at`) VALUES
(1, 5, 4, 1, '2026-02-02 18:15:02'),
(2, 6, 7, 1, '2026-02-06 11:51:22'),
(3, 7, 1, 1, '2026-02-06 12:46:11'),
(4, 7, 4, 0, '2026-02-06 17:56:53'),
(5, 7, 3, 0, '2026-02-06 17:57:00'),
(6, 2, 7, 0, '2026-02-06 18:07:49'),
(7, 3, 8, 0, '2026-02-06 18:07:55');

-- --------------------------------------------------------

--
-- Table structure for table `technician_verification_history`
--

CREATE TABLE `technician_verification_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `technician_id` int(10) UNSIGNED NOT NULL,
  `status` enum('Verified','Pending','Rejected','Inactive') NOT NULL,
  `verification_date` timestamp NULL DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `changed_by_admin_id` int(10) UNSIGNED NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `upazilas`
--

CREATE TABLE `upazilas` (
  `id` int(10) UNSIGNED NOT NULL,
  `district_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `upazilas`
--

INSERT INTO `upazilas` (`id`, `district_id`, `name`) VALUES
(1, 14, 'Ramna'),
(2, 14, 'Dhanmondi'),
(3, 10, 'Panchlaish'),
(4, 28, 'Sadar'),
(5, 54, 'Boalia'),
(6, 1, 'Amtali'),
(7, 1, 'Barguna Sadar'),
(8, 1, 'Bamna'),
(9, 1, 'Betagi'),
(10, 1, 'Patharghata'),
(11, 1, 'Taltali'),
(12, 2, 'Agailjhara'),
(13, 2, 'Babuganj'),
(14, 2, 'Bakerganj'),
(15, 2, 'Banaripara'),
(16, 2, 'Gaurnadi'),
(17, 2, 'Hizla'),
(18, 2, 'Barishal Sadar'),
(19, 2, 'Mehendiganj'),
(20, 2, 'Muladi'),
(21, 2, 'Wazirpur'),
(22, 3, 'Bhola Sadar'),
(23, 3, 'Burhanuddin'),
(24, 3, 'Char Fasson'),
(25, 3, 'Daulatkhan'),
(26, 3, 'Lalmohan'),
(27, 3, 'Manpura'),
(28, 3, 'Tazumuddin'),
(29, 24, 'Jhalokati Sadar'),
(30, 24, 'Kathalia'),
(31, 24, 'Nalchity'),
(32, 24, 'Rajapur'),
(33, 51, 'Bauphal'),
(34, 51, 'Dashmina'),
(35, 51, 'Galachipa'),
(36, 51, 'Kalapara'),
(37, 51, 'Mirzaganj'),
(38, 51, 'Patuakhali Sadar'),
(39, 51, 'Rangabali'),
(40, 51, 'Dumki'),
(41, 52, 'Bhandaria'),
(42, 52, 'Kawkhali'),
(43, 52, 'Mathbaria'),
(44, 52, 'Nazirpur'),
(45, 52, 'Pirojpur Sadar'),
(46, 52, 'Nesarabad (Swarupkathi)'),
(47, 52, 'Zianagar'),
(48, 7, 'Alikadam'),
(49, 7, 'Bandarban Sadar'),
(50, 7, 'Lama'),
(51, 7, 'Naikhongchhari'),
(52, 7, 'Rowangchhari'),
(53, 7, 'Ruma'),
(54, 7, 'Thanchi'),
(55, 5, 'Akhaura'),
(56, 5, 'Bancharampur'),
(57, 5, 'Brahmanbaria Sadar'),
(58, 5, 'Ashuganj'),
(59, 5, 'Kasba'),
(60, 5, 'Nabinagar'),
(61, 5, 'Nasirnagar'),
(62, 5, 'Sarail'),
(63, 5, 'Bijoynagar'),
(64, 8, 'Chandpur Sadar'),
(65, 8, 'Faridganj'),
(66, 8, 'Haimchar'),
(67, 8, 'Haziganj'),
(68, 8, 'Kachua'),
(69, 8, 'Matlab Dakshin'),
(70, 8, 'Matlab Uttar'),
(71, 8, 'Shahrasti'),
(72, 10, 'Anwara'),
(73, 10, 'Banshkhali'),
(74, 10, 'Boalkhali'),
(75, 10, 'Chandanaish'),
(76, 10, 'Fatikchhari'),
(77, 10, 'Hathazari'),
(78, 10, 'Lohagara'),
(79, 10, 'Mirsharai'),
(80, 10, 'Patiya'),
(81, 10, 'Rangunia'),
(82, 10, 'Raozan'),
(83, 10, 'Sandwip'),
(84, 10, 'Satkania'),
(85, 10, 'Sitakunda'),
(86, 10, 'Karnaphuli'),
(87, 12, 'Barura'),
(88, 12, 'Brahmanpara'),
(89, 12, 'Burichang'),
(90, 12, 'Chandina'),
(91, 12, 'Chauddagram'),
(92, 12, 'Daudkandi'),
(93, 12, 'Debidwar'),
(94, 12, 'Homna'),
(95, 12, 'Laksam'),
(96, 12, 'Muradnagar'),
(97, 12, 'Nangalkot'),
(98, 12, 'Cumilla Sadar'),
(99, 12, 'Meghna'),
(100, 12, 'Monohorgonj'),
(101, 12, 'Sadar Dakshin'),
(102, 12, 'Titas'),
(103, 12, 'Lalmai'),
(104, 13, 'Chakaria'),
(105, 13, 'Cox\'s Bazar Sadar'),
(106, 13, 'Kutubdia'),
(107, 13, 'Maheshkhali'),
(108, 13, 'Ramu'),
(109, 13, 'Teknaf'),
(110, 13, 'Ukhia'),
(111, 13, 'Pekua'),
(112, 17, 'Feni Sadar'),
(113, 17, 'Chhagalnaiya'),
(114, 17, 'Daganbhuiyan'),
(115, 17, 'Parshuram'),
(116, 17, 'Fulgazi'),
(117, 17, 'Sonagazi'),
(118, 27, 'Dighinala'),
(119, 27, 'Khagrachhari Sadar'),
(120, 27, 'Lakshmichhari'),
(121, 27, 'Mahalchhari'),
(122, 27, 'Manikchhari'),
(123, 27, 'Matiranga'),
(124, 27, 'Panchhari'),
(125, 27, 'Ramgarh'),
(126, 32, 'Lakshmipur Sadar'),
(127, 32, 'Kamalnagar'),
(128, 32, 'Raipur'),
(129, 32, 'Ramganj'),
(130, 32, 'Ramgati'),
(131, 48, 'Noakhali Sadar'),
(132, 48, 'Begumganj'),
(133, 48, 'Chatkhil'),
(134, 48, 'Companiganj'),
(135, 48, 'Hatiya'),
(136, 48, 'Senbagh'),
(137, 48, 'Sonaimuri'),
(138, 48, 'Subarnachar'),
(139, 48, 'Kabirhat'),
(140, 55, 'Bagaichhari'),
(141, 55, 'Barkal'),
(142, 55, 'Kawkhali (Betbunia)'),
(143, 55, 'Belaichhari'),
(144, 55, 'Kaptai'),
(145, 55, 'Juraichhari'),
(146, 55, 'Langadu'),
(147, 55, 'Naniarchar'),
(148, 55, 'Rajasthali'),
(149, 55, 'Rangamati Sadar'),
(150, 14, 'Savar'),
(151, 14, 'Dhamrai'),
(152, 14, 'Keraniganj'),
(153, 14, 'Nawabganj'),
(154, 14, 'Dohar'),
(155, 16, 'Alfadanga'),
(156, 16, 'Bhanga'),
(157, 16, 'Boalmari'),
(158, 16, 'Charbhadrasan'),
(159, 16, 'Faridpur Sadar'),
(160, 16, 'Madhukhali'),
(161, 16, 'Nagarkanda'),
(162, 16, 'Sadarpur'),
(163, 16, 'Saltha'),
(164, 19, 'Gazipur Sadar'),
(165, 19, 'Kaliakair'),
(166, 19, 'Kaliganj'),
(167, 19, 'Kapasia'),
(168, 19, 'Sreepur'),
(169, 20, 'Gopalganj Sadar'),
(170, 20, 'Kashiani'),
(171, 20, 'Kotalipara'),
(172, 20, 'Muksudpur'),
(173, 20, 'Tungipara'),
(174, 22, 'Baksiganj'),
(175, 22, 'Dewanganj'),
(176, 22, 'Islampur'),
(177, 22, 'Jamalpur Sadar'),
(178, 22, 'Madarganj'),
(179, 22, 'Melandah'),
(180, 22, 'Sarishabari'),
(181, 29, 'Astagram'),
(182, 29, 'Bajitpur'),
(183, 29, 'Bhairab'),
(184, 29, 'Hossainpur'),
(185, 29, 'Itna'),
(186, 29, 'Karimganj'),
(187, 29, 'Katiadi'),
(188, 29, 'Kishoreganj Sadar'),
(189, 29, 'Kuliarchar'),
(190, 29, 'Mithamain'),
(191, 29, 'Nikli'),
(192, 29, 'Pakundia'),
(193, 29, 'Tarail'),
(194, 34, 'Madaripur Sadar'),
(195, 34, 'Kalkini'),
(196, 34, 'Rajoir'),
(197, 34, 'Shibchar'),
(198, 36, 'Daulatpur'),
(199, 36, 'Ghior'),
(200, 36, 'Harirampur'),
(201, 36, 'Manikganj Sadar'),
(202, 36, 'Saturia'),
(203, 36, 'Shivalaya'),
(204, 36, 'Singair'),
(205, 39, 'Gazaria'),
(206, 39, 'Lohajang'),
(207, 39, 'Munshiganj Sadar'),
(208, 39, 'Sirajdikhan'),
(209, 39, 'Sreenagar'),
(210, 39, 'Tongibari'),
(211, 40, 'Bhaluka'),
(212, 40, 'Dhobaura'),
(213, 40, 'Fulbaria'),
(214, 40, 'Gaffargaon'),
(215, 40, 'Gauripur'),
(216, 40, 'Haluaghat'),
(217, 40, 'Ishwarganj'),
(218, 40, 'Mymensingh Sadar'),
(219, 40, 'Muktagachha'),
(220, 40, 'Nandail'),
(221, 40, 'Phulpur'),
(222, 40, 'Trishal'),
(223, 40, 'Tara Khanda'),
(224, 43, 'Araihazar'),
(225, 43, 'Bandar'),
(226, 43, 'Narayanganj Sadar'),
(227, 43, 'Rupganj'),
(228, 43, 'Sonargaon'),
(229, 44, 'Narsingdi Sadar'),
(230, 44, 'Belabo'),
(231, 44, 'Monohardi'),
(232, 44, 'Palash'),
(233, 44, 'Raipura'),
(234, 44, 'Shibpur'),
(235, 46, 'Atpara'),
(236, 46, 'Barhatta'),
(237, 46, 'Durgapur'),
(238, 46, 'Kalmakanda'),
(239, 46, 'Kendua'),
(240, 46, 'Khaliajuri'),
(241, 46, 'Madan'),
(242, 46, 'Mohanganj'),
(243, 46, 'Netrokona Sadar'),
(244, 46, 'Purbadhala'),
(245, 53, 'Baliakandi'),
(246, 53, 'Goalandaghat'),
(247, 53, 'Pangsha'),
(248, 53, 'Rajbari Sadar'),
(249, 53, 'Kalukhali'),
(250, 58, 'Bhedarganj'),
(251, 58, 'Damudya'),
(252, 58, 'Gosairhat'),
(253, 58, 'Naria'),
(254, 58, 'Shariatpur Sadar'),
(255, 58, 'Zajira'),
(256, 59, 'Jhenaigati'),
(257, 59, 'Nakla'),
(258, 59, 'Nalitabari'),
(259, 59, 'Sherpur Sadar'),
(260, 59, 'Sreebardi'),
(261, 63, 'Gopalpur'),
(262, 63, 'Basail'),
(263, 63, 'Bhuapur'),
(264, 63, 'Delduar'),
(265, 63, 'Ghatail'),
(266, 63, 'Kalihati'),
(267, 63, 'Madhupur'),
(268, 63, 'Mirzapur'),
(269, 63, 'Nagarpur'),
(270, 63, 'Sakhipur'),
(271, 63, 'Tangail Sadar'),
(272, 63, 'Dhanbari'),
(273, 6, 'Bagerhat Sadar'),
(274, 6, 'Chitalmari'),
(275, 6, 'Fakirhat'),
(276, 6, 'Kachua'),
(277, 6, 'Mollahat'),
(278, 6, 'Mongla'),
(279, 6, 'Morrelganj'),
(280, 6, 'Rampal'),
(281, 6, 'Sarankhola'),
(282, 11, 'Alamdanga'),
(283, 11, 'Chuadanga Sadar'),
(284, 11, 'Damurhuda'),
(285, 11, 'Jibannagar'),
(286, 23, 'Abhaynagar'),
(287, 23, 'Bagherpara'),
(288, 23, 'Chaugachha'),
(289, 23, 'Jhikargachha'),
(290, 23, 'Keshabpur'),
(291, 23, 'Jashore Sadar'),
(292, 23, 'Manirampur'),
(293, 23, 'Sharsha'),
(294, 25, 'Harinakunda'),
(295, 25, 'Jhenaidah Sadar'),
(296, 25, 'Kaliganj'),
(297, 25, 'Kotchandpur'),
(298, 25, 'Maheshpur'),
(299, 25, 'Shailkupa'),
(300, 28, 'Batiaghata'),
(301, 28, 'Dacope'),
(302, 28, 'Dumuria'),
(303, 28, 'Dighalia'),
(304, 28, 'Koyra'),
(305, 28, 'Paikgachha'),
(306, 28, 'Phultala'),
(307, 28, 'Rupsha'),
(308, 28, 'Terokhada'),
(309, 31, 'Bheramara'),
(310, 31, 'Daulatpur'),
(311, 31, 'Khoksa'),
(312, 31, 'Kumarkhali'),
(313, 31, 'Kushtia Sadar'),
(314, 31, 'Mirpur'),
(315, 35, 'Magura Sadar'),
(316, 35, 'Mohammadpur'),
(317, 35, 'Shalikha'),
(318, 35, 'Sreepur'),
(319, 38, 'Gangni'),
(320, 38, 'Meherpur Sadar'),
(321, 38, 'Mujibnagar'),
(322, 42, 'Kalia'),
(323, 42, 'Lohagara'),
(324, 42, 'Narail Sadar'),
(325, 57, 'Assasuni'),
(326, 57, 'Debhata'),
(327, 57, 'Kalaroa'),
(328, 57, 'Kaliganj'),
(329, 57, 'Satkhira Sadar'),
(330, 57, 'Shyamnagar'),
(331, 57, 'Tala'),
(332, 4, 'Adamdighi'),
(333, 4, 'Bogura Sadar'),
(334, 4, 'Dhunat'),
(335, 4, 'Dhupchanchia'),
(336, 4, 'Gabtali'),
(337, 4, 'Kahaloo'),
(338, 4, 'Nandigram'),
(339, 4, 'Sariakandi'),
(340, 4, 'Shajahanpur'),
(341, 4, 'Sherpur'),
(342, 4, 'Shibganj'),
(343, 4, 'Sonatala'),
(344, 26, 'Akkelpur'),
(345, 26, 'Joypurhat Sadar'),
(346, 26, 'Kalai'),
(347, 26, 'Khetlal'),
(348, 26, 'Panchbibi'),
(349, 41, 'Atrai'),
(350, 41, 'Badalgachhi'),
(351, 41, 'Manda'),
(352, 41, 'Dhamoirhat'),
(353, 41, 'Mohadevpur'),
(354, 41, 'Naogaon Sadar'),
(355, 41, 'Niamatpur'),
(356, 41, 'Patnitala'),
(357, 41, 'Porsha'),
(358, 41, 'Raninagar'),
(359, 41, 'Sapahar'),
(360, 45, 'Bagatipara'),
(361, 45, 'Baraigram'),
(362, 45, 'Gurudaspur'),
(363, 45, 'Lalpur'),
(364, 45, 'Natore Sadar'),
(365, 45, 'Singra'),
(366, 9, 'Bholahat'),
(367, 9, 'Gomastapur'),
(368, 9, 'Nachole'),
(369, 9, 'Nawabganj Sadar'),
(370, 9, 'Shibganj'),
(371, 49, 'Atgharia'),
(372, 49, 'Bera'),
(373, 49, 'Bhangura'),
(374, 49, 'Chatmohar'),
(375, 49, 'Faridpur'),
(376, 49, 'Ishwardi'),
(377, 49, 'Pabna Sadar'),
(378, 49, 'Santhia'),
(379, 49, 'Sujanagar'),
(380, 54, 'Bagha'),
(381, 54, 'Bagmara'),
(382, 54, 'Charghat'),
(383, 54, 'Durgapur'),
(384, 54, 'Godagari'),
(385, 54, 'Mohanpur'),
(386, 54, 'Paba'),
(387, 54, 'Puthia'),
(388, 54, 'Tanore'),
(389, 60, 'Belkuchi'),
(390, 60, 'Chauhali'),
(391, 60, 'Kamarkhanda'),
(392, 60, 'Kazipur'),
(393, 60, 'Raiganj'),
(394, 60, 'Shahjadpur'),
(395, 60, 'Sirajganj Sadar'),
(396, 60, 'Tarash'),
(397, 60, 'Ullahpara'),
(398, 15, 'Birampur'),
(399, 15, 'Birganj'),
(400, 15, 'Biral'),
(401, 15, 'Bochaganj'),
(402, 15, 'Chirirbandar'),
(403, 15, 'Phulbari'),
(404, 15, 'Ghoraghat'),
(405, 15, 'Hakimpur'),
(406, 15, 'Kaharole'),
(407, 15, 'Khansama'),
(408, 15, 'Dinajpur Sadar'),
(409, 15, 'Nawabganj'),
(410, 15, 'Parbatipur'),
(411, 18, 'Fulchhari'),
(412, 18, 'Gaibandha Sadar'),
(413, 18, 'Gobindaganj'),
(414, 18, 'Palashbari'),
(415, 18, 'Sadullapur'),
(416, 18, 'Saghata'),
(417, 18, 'Sundarganj'),
(418, 30, 'Bhurungamari'),
(419, 30, 'Char Rajibpur'),
(420, 30, 'Chilmari'),
(421, 30, 'Phulbari'),
(422, 30, 'Kurigram Sadar'),
(423, 30, 'Nageshwari'),
(424, 30, 'Rajarhat'),
(425, 30, 'Raomari'),
(426, 30, 'Ulipur'),
(427, 33, 'Aditmari'),
(428, 33, 'Hatibandha'),
(429, 33, 'Kaliganj'),
(430, 33, 'Lalmonirhat Sadar'),
(431, 33, 'Patgram'),
(432, 47, 'Dimla'),
(433, 47, 'Domar'),
(434, 47, 'Jaldhaka'),
(435, 47, 'Kishoreganj'),
(436, 47, 'Nilphamari Sadar'),
(437, 47, 'Saidpur'),
(438, 50, 'Atwari'),
(439, 50, 'Boda'),
(440, 50, 'Debiganj'),
(441, 50, 'Panchagarh Sadar'),
(442, 50, 'Tetulia'),
(443, 56, 'Badarganj'),
(444, 56, 'Gangachhara'),
(445, 56, 'Kaunia'),
(446, 56, 'Rangpur Sadar'),
(447, 56, 'Mithapukur'),
(448, 56, 'Pirgachha'),
(449, 56, 'Pirganj'),
(450, 56, 'Taraganj'),
(451, 64, 'Baliadangi'),
(452, 64, 'Haripur'),
(453, 64, 'Pirganj'),
(454, 64, 'Ranisankail'),
(455, 64, 'Thakurgaon Sadar'),
(456, 21, 'Ajmiriganj'),
(457, 21, 'Bahubal'),
(458, 21, 'Baniachong'),
(459, 21, 'Chunarughat'),
(460, 21, 'Habiganj Sadar'),
(461, 21, 'Lakhai'),
(462, 21, 'Madhabpur'),
(463, 21, 'Nabiganj'),
(464, 37, 'Barlekha'),
(465, 37, 'Juri'),
(466, 37, 'Kamalganj'),
(467, 37, 'Kulaura'),
(468, 37, 'Moulvibazar Sadar'),
(469, 37, 'Rajnagar'),
(470, 37, 'Sreemangal'),
(471, 61, 'Bishwamvarpur'),
(472, 61, 'Chhatak'),
(473, 61, 'Derai'),
(474, 61, 'Dharampasha'),
(475, 61, 'Dowarabazar'),
(476, 61, 'Jagannathpur'),
(477, 61, 'Jamalganj'),
(478, 61, 'Sullah'),
(479, 61, 'Sunamganj Sadar'),
(480, 61, 'Tahirpur'),
(481, 61, 'South Sunamganj'),
(482, 62, 'Balaganj'),
(483, 62, 'Beanibazar'),
(484, 62, 'Bishwanath'),
(485, 62, 'Companiganj'),
(486, 62, 'Fenchuganj'),
(487, 62, 'Golapganj'),
(488, 62, 'Gowainghat'),
(489, 62, 'Jaintiapur'),
(490, 62, 'Kanaighat'),
(491, 62, 'Sylhet Sadar'),
(492, 62, 'Zakiganj'),
(493, 62, 'Dakshin Surma'),
(494, 62, 'Osmani Nagar');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
  `role` enum('Patient','Doctor','SuperHospitalAdmin','SubHospitalAdmin','LabAdmin','SystemAdmin','Staff','Technician','PharmacyAdmin','PharmacyStaff','AmbulanceDriver') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `profile_image` varchar(255) DEFAULT NULL,
  `is_donor` tinyint(1) NOT NULL DEFAULT 0,
  `last_donation_date` date DEFAULT NULL,
  `donor_availability` enum('Available','Unavailable') NOT NULL DEFAULT 'Unavailable',
  `division_id` int(10) UNSIGNED DEFAULT NULL,
  `district_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `deleted_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `date_of_birth`, `blood_group`, `role`, `is_active`, `profile_image`, `is_donor`, `last_donation_date`, `donor_availability`, `division_id`, `district_id`, `created_at`, `updated_at`, `deleted_at`, `deleted_by`) VALUES
(1, 'Nazmul Patient', 'nazmul@patient.com', '01711111101', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Patient', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21', NULL, NULL),
(2, 'Salma Patient', 'salma@patient.com', '01822222202', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Patient', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21', NULL, NULL),
(3, 'Dr. Badrul Alam', 'badrul@doctor.com', '01700000001', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Doctor', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21', NULL, NULL),
(4, 'Dr. Farida Yasmin', 'farida@doctor.com', '01800000002', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Doctor', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21', NULL, NULL),
(5, 'Anis Super Admin', 'anis@super.com', '01900000001', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'SuperHospitalAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21', NULL, NULL),
(6, 'Kabir Sub Admin', 'kabir@sub.com', '01900000002', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'SubHospitalAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21', NULL, NULL),
(7, 'Mina Lab Admin', 'mina@lab.com', '01900000003', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'LabAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-20 06:05:21', '2026-01-22 11:54:30', NULL, NULL),
(8, 'System Admin', 'sysadmin@mediverse.com', '01500000000', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'SystemAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21', NULL, NULL),
(9, 'Raju Technician', 'raju@tech.com', '01600000001', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Technician', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21', NULL, NULL),
(10, 'Md. Sabbir Rahman Samir', 'sabbirrahman0084@gmail.com', '01625896097', '$2y$10$s3SXd8wNO2Vw.J3MJovjbOQnNnHWiVVwtJmKYpo7.r0XOl/QdcjUG', '2003-01-05', 'B+', 'SystemAdmin', 1, 'uploads/profile_pics/user_10_1769531836.jpg', 1, '2026-02-03', 'Available', 5, 2, '2026-01-20 06:07:57', '2026-02-03 05:39:01', NULL, NULL),
(11, 'Sab', 'sab@gmail.com', '01625896091', '$2y$10$poKP4NGPz6mNZ3XNlgnj2e3/fmmgVRbLZB4dlnh1JyrHX0saTcR7q', NULL, 'B+', 'SuperHospitalAdmin', 1, NULL, 1, NULL, '', 8, 22, '2026-01-22 10:31:03', '2026-01-29 07:47:49', NULL, NULL),
(12, 'sam', 'sam@gmail.com', '01625896090', '$2y$10$SzaABnbXeLZSv0omwD0NhOU1GdOb5kTQuRHmLnf6dGRzj/ghhfa8y', NULL, NULL, 'LabAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-27 14:36:51', '2026-01-27 14:37:40', NULL, NULL),
(13, 'rahman', 'rahman@gmail.com', '01625896099', '$2y$10$rm0urO5tr4.G9BOn0dc5GetNEVCHTLugKmXTcZsLqhcFsKJOPj2Ty', NULL, 'A+', 'Technician', 1, NULL, 1, NULL, 'Available', 5, 2, '2026-01-27 14:39:40', '2026-01-29 07:55:26', NULL, NULL),
(15, 'Md. Sabbir Rahman Samir', 'sabbir@gmail.com', '01625896098', '$2y$10$9C7aWBhCe95LVY4MCDV7ieIttyeMjnTtV6egR6PsB1x5yRIhGYNgq', NULL, NULL, 'Doctor', 1, 'uploads/profile_pics/user_15_1769532502.jpg', 0, NULL, 'Unavailable', NULL, NULL, '2026-01-27 14:42:57', '2026-01-27 16:48:22', NULL, NULL),
(16, 'ss', 's@gmail.com', '01625896094', '$2y$10$vzZqERp.CsCuHb9z4AJQYukGPxuYOiDvZilWvb9h.3Knt9Mw0MOT.', NULL, NULL, 'Technician', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-29 14:40:38', '2026-01-29 14:40:38', NULL, NULL),
(17, 'Md. Sabbir Rahman Samir', 'sub@gmail.com', '01625896096', '$2y$10$DwzANBl/7PLuo.5/zS9wNO8Q4nqL1PZAZJtRlEAKYB1hJ1EmTRmYC', NULL, NULL, 'SubHospitalAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-29 15:20:11', '2026-01-29 15:20:11', NULL, NULL),
(18, 'hh', 'h@gmail.com', '01625896022', '$2y$10$OJks1SAqy9zxPx4J342zbOj4rg9/f/HakGuaPU4MvH76HKypCTfjG', NULL, NULL, 'Technician', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-01-31 10:42:48', '2026-01-31 10:42:48', NULL, NULL),
(19, 'driver', 'driver@gmail.com', '01625896555', '$2y$10$STGiS/L6xBzc3SPEOQwBs.UmEpHJcYBQXJH3.693cUoY.kEEcIkW6', NULL, NULL, 'AmbulanceDriver', 1, 'uploads/profile/driver_19_1770035830.webp', 0, NULL, 'Unavailable', NULL, 14, '2026-02-02 10:59:48', '2026-02-02 12:37:10', NULL, NULL),
(20, 'Technician', 'technician@gmail.com', '01625896666', '$2y$10$e29Ntp8R1utVRuAoVWoM/.8BV7PyWC23YG5N/lxM5sdnMycsSGZkq', NULL, NULL, 'Technician', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-02-02 18:15:02', '2026-02-02 18:15:02', NULL, NULL),
(21, 'system', 'system@gmail.com', '01918692201', '$2y$10$V4K/WDXSi.iJg6CxhRz3neYGqOfSSwQiOvdqn48JHOCESxeWP7WZy', NULL, NULL, 'SystemAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-02-02 19:51:49', '2026-02-02 19:52:31', NULL, NULL),
(22, 'pharmacy', 'pharmacy@gmail.com', '222', '$2y$10$YQqSZ9E3nolRcvzHo0rwS.VB5LsUNa0ZnkTgjRalvv55Nd.Fjxi4C', NULL, NULL, 'PharmacyAdmin', 1, 'uploads/profiles/profile_6981c9520a497.png', 0, NULL, 'Unavailable', NULL, NULL, '2026-02-03 09:51:59', '2026-02-03 10:09:22', NULL, NULL),
(23, 'staff', 'staff@gmail.com', '01625896999', '$2y$10$h2a8ew4i/fmiJFdN4qxmjO3LIQ4m5AdoQtavtzJKIhknVlwlQGm/y', NULL, NULL, 'PharmacyStaff', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-02-03 10:11:44', '2026-02-03 10:11:44', NULL, NULL),
(24, 'staff1', 'staff1@gmail.com', '01625893333', '$2y$10$/2Ouc1PK8UXUy3KtKY5sZ.hRuBDEqxfuwGEOeFgG0FluNGcMVunVG', NULL, NULL, 'PharmacyStaff', 1, 'uploads/profiles/profile_6981cdb971986.jpg', 0, NULL, 'Unavailable', NULL, NULL, '2026-02-03 10:20:19', '2026-02-03 10:28:09', NULL, NULL),
(25, 'user', 'user@gmail.com', '01301201201', '$2y$10$u6jrw1VfM8a2.aEOQtxgcu3bx/PBMxLjPDChmwJa8j1rxpxIudX/S', '2003-01-05', NULL, 'Patient', 1, NULL, 0, NULL, 'Unavailable', NULL, 14, '2026-02-06 11:33:39', '2026-02-11 09:54:36', NULL, NULL),
(29, 'driver1', 'driver1@gmail.com', '01521010101', '$2y$10$KgrNFkMtXI5LLtL.tIhU3./o8ViaMjiPwSYavykDcwyh.eb6r91zm', NULL, NULL, 'AmbulanceDriver', 1, NULL, 0, NULL, 'Unavailable', NULL, 14, '2026-02-06 11:37:39', '2026-02-06 11:37:39', NULL, NULL),
(30, 'tech', 'tech@gmail.com', '01710101010', '$2y$10$Lv4q1BflDoQwkC.r2.usiOa/cm/s6NdVRIVBX1evVPrfxG/DYK2iu', NULL, NULL, 'Technician', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-02-06 11:51:22', '2026-02-06 11:51:22', NULL, NULL),
(31, 'blood', 'blood@gmail.com', '01510121201', '$2y$10$KZYRbSI4ArJCsDxbznB5Luhk4gCSXXUjlTZuYNGfUCpGGiJds7veO', NULL, NULL, 'Technician', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-02-06 12:46:11', '2026-02-06 12:46:11', NULL, NULL),
(32, 'hospitalpharmacyadmin', 'hospitalpharmacyadmin@gmail.com', '012764643394', '$2y$10$COHvEb/IGaInEqsq2XOuSufoSSkeaSf4AGWJ1SC.qL33.Ig5EM4Wy', NULL, NULL, 'PharmacyAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-02-07 11:51:30', '2026-02-07 11:52:23', NULL, NULL),
(33, 'hospitalpharmacyadmin2', 'hospitalpharmacyadmin2@gmail.com', '28687548457', '$2y$10$.q3WLtRZDuDcq9edZw34B..a.xnCg2CPfvQlHNojgg9.UmsiC3YD2', NULL, NULL, 'PharmacyAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-02-07 12:00:55', '2026-02-07 12:01:31', NULL, NULL),
(41, 'Test Admin', 'admin@expired.test', '01999999999', 'hash', NULL, NULL, 'SuperHospitalAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-02-11 07:28:47', '2026-02-11 07:28:47', NULL, NULL),
(42, 'shinchan', 'shinchan@gmail.com', '01625896000', '$2y$10$TmW9XRK1R8l5hoWYdXcQfemKufhiAIgZHlDXVVFIWDYSjagDWZ.Y.', NULL, NULL, 'SuperHospitalAdmin', 1, NULL, 0, NULL, 'Unavailable', NULL, NULL, '2026-02-11 07:47:35', '2026-02-11 07:48:14', NULL, NULL),
(43, 'shinchan', 'shinchanadmin@gmail.com', '999222', '$2y$10$cIc4xjiaFit94j8XGWyyzejQIQUEG0QaKMN9Am4ED/hWGHrnAft/a', NULL, NULL, 'PharmacyAdmin', 1, 'uploads/profiles/profile_698c8f64c7255.jpg', 0, NULL, 'Unavailable', NULL, NULL, '2026-02-11 13:47:32', '2026-02-11 14:17:08', NULL, NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_ambulances`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_ambulances` (
`id` int(10) unsigned
,`branch_id` int(10) unsigned
,`vehicle_number` varchar(50)
,`driver_phone` varchar(20)
,`status` enum('Available','On-Duty')
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_appointments`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_appointments` (
`id` bigint(20) unsigned
,`user_id` int(10) unsigned
,`branch_id` int(10) unsigned
,`booking_type` enum('ambulance','bed','doctor','lab_test')
,`reference_id` int(10) unsigned
,`status` varchar(50)
,`created_at` timestamp
,`updated_at` timestamp
,`ambulance_id` int(10) unsigned
,`pickup_location` text
,`destination` text
,`bed_id` int(10) unsigned
,`bed_type` varchar(50)
,`admission_date` datetime
,`release_date` datetime
,`notes` text
,`prescription_file` varchar(255)
,`rejection_reason` varchar(500)
,`doctor_schedule_id` int(10) unsigned
,`appointment_date` date
,`serial_number` int(11)
,`consultation_type` varchar(50)
,`final_cost` decimal(10,2)
,`report_file_path` varchar(255)
,`patient_name` varchar(255)
,`patient_phone` varchar(20)
,`description` text
,`additional_data` longtext
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_beds`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_beds` (
`id` int(10) unsigned
,`branch_id` int(10) unsigned
,`bed_type` enum('Ward','Cabin','ICU','CCU')
,`bed_number` varchar(50)
,`status` enum('Available','Occupied')
,`cost_per_day` decimal(10,2)
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_branches`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_branches` (
`id` int(10) unsigned
,`hospital_id` int(10) unsigned
,`hospital_name` varchar(150)
,`branch_name` varchar(150)
,`address` text
,`hotline` varchar(255)
,`status` varchar(50)
,`is_main_branch` tinyint(1)
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_doctors`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_doctors` (
`id` int(10) unsigned
,`user_id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`phone` varchar(20)
,`profile_image` varchar(255)
,`specialization_id` int(10) unsigned
,`qualifications` text
,`is_verified` enum('Verified','Pending','Rejected','Inactive')
,`application_date` timestamp
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_hospitals`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_hospitals` (
`id` int(10) unsigned
,`name` varchar(150)
,`hospital_type` enum('Government','Private')
,`license_number` varchar(50)
,`license_expiry_date` date
,`status` enum('Active','Inactive','LicenseExpired')
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
,`branch_count` bigint(21)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_lab_technicians`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_lab_technicians` (
`id` int(10) unsigned
,`user_id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`phone` varchar(20)
,`profile_image` varchar(255)
,`qualifications` text
,`status` enum('Verified','Pending','Rejected','Inactive')
,`application_date` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_lab_tests`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_lab_tests` (
`id` int(10) unsigned
,`test_name` varchar(255)
,`test_code` varchar(50)
,`price` decimal(10,2)
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_medical_records`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_medical_records` (
`id` int(11)
,`user_id` int(11)
,`record_type` enum('Lab Report','X-Ray','Prescription','Medical Certificate','Other')
,`title` varchar(255)
,`description` text
,`file_path` varchar(500)
,`file_type` varchar(50)
,`file_size` int(11)
,`record_date` date
,`uploaded_at` timestamp
,`deleted_at` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_prescriptions`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_prescriptions` (
`id` bigint(20) unsigned
,`booking_id` bigint(20) unsigned
,`diagnosis` text
,`advice` text
,`doctor_signature_id` int(10) unsigned
,`signed_at` timestamp
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_ratings`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_ratings` (
`id` int(10) unsigned
,`user_id` int(10) unsigned
,`user_name` varchar(100)
,`rating` tinyint(4)
,`comment` text
,`rateable_id` int(10) unsigned
,`rateable_type` varchar(50)
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_active_users`
-- (See below for the actual view)
--
CREATE TABLE `vw_active_users` (
`id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`phone` varchar(20)
,`password_hash` varchar(255)
,`date_of_birth` date
,`blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-')
,`role` enum('Patient','Doctor','SuperHospitalAdmin','SubHospitalAdmin','LabAdmin','SystemAdmin','Staff','Technician','PharmacyAdmin','PharmacyStaff','AmbulanceDriver')
,`is_active` tinyint(1)
,`profile_image` varchar(255)
,`is_donor` tinyint(1)
,`last_donation_date` date
,`donor_availability` enum('Available','Unavailable')
,`division_id` int(10) unsigned
,`district_id` int(10) unsigned
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_activity_logs_complete`
-- (See below for the actual view)
--
CREATE TABLE `vw_activity_logs_complete` (
`id` bigint(20) unsigned
,`user_id` int(10) unsigned
,`user_name` varchar(100)
,`user_role` enum('Patient','Doctor','SuperHospitalAdmin','SubHospitalAdmin','LabAdmin','SystemAdmin','Staff','Technician','PharmacyAdmin','PharmacyStaff','AmbulanceDriver')
,`category_name` varchar(50)
,`action_name` varchar(100)
,`action_description` text
,`severity_level` enum('INFO','WARNING','CRITICAL')
,`entity_type` varchar(50)
,`entity_id` int(10) unsigned
,`description` text
,`ip_address` varchar(45)
,`status` enum('SUCCESS','FAILED','PENDING')
,`additional_data` longtext
,`created_at` timestamp
,`log_date` varchar(10)
,`log_time` varchar(13)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_ambulance_bookings`
-- (See below for the actual view)
--
CREATE TABLE `vw_ambulance_bookings` (
`id` bigint(20) unsigned
,`patient_id` int(10) unsigned
,`branch_id` int(10) unsigned
,`booking_type` enum('ambulance','bed','doctor','lab_test')
,`reference_id` int(10) unsigned
,`status` varchar(50)
,`ambulance_id` int(10) unsigned
,`pickup_location` text
,`destination` text
,`patient_name` varchar(255)
,`patient_phone` varchar(20)
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_appointments`
-- (See below for the actual view)
--
CREATE TABLE `vw_appointments` (
`id` bigint(20) unsigned
,`patient_id` int(10) unsigned
,`branch_id` int(10) unsigned
,`booking_type` enum('ambulance','bed','doctor','lab_test')
,`reference_id` int(10) unsigned
,`status` varchar(50)
,`doctor_schedule_id` int(10) unsigned
,`appointment_date` date
,`serial_number` int(11)
,`consultation_type` varchar(50)
,`final_cost` decimal(10,2)
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_available_ambulances`
-- (See below for the actual view)
--
CREATE TABLE `vw_available_ambulances` (
`id` int(10) unsigned
,`branch_id` int(10) unsigned
,`vehicle_number` varchar(50)
,`driver_phone` varchar(20)
,`status` enum('Available','On-Duty')
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_available_beds`
-- (See below for the actual view)
--
CREATE TABLE `vw_available_beds` (
`id` int(10) unsigned
,`branch_id` int(10) unsigned
,`bed_type` enum('Ward','Cabin','ICU','CCU')
,`bed_number` varchar(50)
,`status` enum('Available','Occupied')
,`cost_per_day` decimal(10,2)
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_available_blood_donors`
-- (See below for the actual view)
--
CREATE TABLE `vw_available_blood_donors` (
`id` int(10) unsigned
,`full_name` varchar(100)
,`phone` varchar(20)
,`blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-')
,`last_donation_date` date
,`division_id` int(10) unsigned
,`district_id` int(10) unsigned
,`division_name` varchar(50)
,`district_name` varchar(50)
,`days_since_donation` int(7)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_bed_bookings`
-- (See below for the actual view)
--
CREATE TABLE `vw_bed_bookings` (
`id` bigint(20) unsigned
,`patient_id` int(10) unsigned
,`branch_id` int(10) unsigned
,`booking_type` enum('ambulance','bed','doctor','lab_test')
,`reference_id` int(10) unsigned
,`status` varchar(50)
,`bed_id` int(10) unsigned
,`bed_type` varchar(50)
,`notes` text
,`release_date` datetime
,`patient_name` varchar(255)
,`patient_phone` varchar(20)
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_blood_bank_stock`
-- (See below for the actual view)
--
CREATE TABLE `vw_blood_bank_stock` (
`id` int(10) unsigned
,`branch_id` int(10) unsigned
,`branch_name` varchar(150)
,`hospital_name` varchar(150)
,`blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-')
,`units_available` int(11)
,`division_name` varchar(50)
,`district_name` varchar(50)
,`updated_at` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_booking_stats`
-- (See below for the actual view)
--
CREATE TABLE `vw_booking_stats` (
`branch_id` int(10) unsigned
,`booking_type` enum('ambulance','bed','doctor','lab_test')
,`status` varchar(50)
,`count` bigint(21)
,`booking_date` date
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_branches_with_services`
-- (See below for the actual view)
--
CREATE TABLE `vw_branches_with_services` (
`id` int(10) unsigned
,`branch_name` varchar(150)
,`hospital_name` varchar(150)
,`address` text
,`hotline` varchar(255)
,`status` varchar(50)
,`division_name` varchar(50)
,`district_name` varchar(50)
,`upazila_name` varchar(50)
,`services` mediumtext
,`open_days_per_week` bigint(21)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_driver_earnings_summary`
-- (See below for the actual view)
--
CREATE TABLE `vw_driver_earnings_summary` (
`driver_id` int(10) unsigned
,`driver_name` varchar(100)
,`ambulance_number` varchar(50)
,`today_rides` bigint(21)
,`today_earning` decimal(32,2)
,`week_rides` bigint(21)
,`week_earning` decimal(32,2)
,`month_rides` bigint(21)
,`month_earning` decimal(32,2)
,`all_time_rides` int(11)
,`all_time_earning` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_open_branches`
-- (See below for the actual view)
--
CREATE TABLE `vw_open_branches` (
`id` int(10) unsigned
,`hospital_id` int(10) unsigned
,`hospital_name` varchar(150)
,`branch_name` varchar(150)
,`address` text
,`hotline` varchar(255)
,`status` varchar(50)
,`is_main_branch` tinyint(1)
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_pending_doctors`
-- (See below for the actual view)
--
CREATE TABLE `vw_pending_doctors` (
`id` int(10) unsigned
,`user_id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`phone` varchar(20)
,`profile_image` varchar(255)
,`specialization_id` int(10) unsigned
,`qualifications` text
,`is_verified` enum('Verified','Pending','Rejected','Inactive')
,`application_date` timestamp
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_pending_lab_technicians`
-- (See below for the actual view)
--
CREATE TABLE `vw_pending_lab_technicians` (
`id` int(10) unsigned
,`user_id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`phone` varchar(20)
,`profile_image` varchar(255)
,`qualifications` text
,`status` enum('Verified','Pending','Rejected','Inactive')
,`application_date` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_pharmacy_stock_status`
-- (See below for the actual view)
--
CREATE TABLE `vw_pharmacy_stock_status` (
`id` int(11)
,`pharmacy_id` int(11)
,`pharmacy_name` varchar(255)
,`pharmacy_type` enum('Hospital','Outside')
,`medicine_id` int(11)
,`medicine_name` varchar(255)
,`generic_name` varchar(255)
,`category` varchar(100)
,`strength` varchar(50)
,`quantity` int(11)
,`price_per_piece` decimal(10,2)
,`reorder_level` int(11)
,`batch_number` varchar(100)
,`expiry_date` date
,`stock_status` varchar(13)
,`last_updated` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_prescriptions_complete`
-- (See below for the actual view)
--
CREATE TABLE `vw_prescriptions_complete` (
`prescription_id` bigint(20) unsigned
,`booking_id` bigint(20) unsigned
,`diagnosis` text
,`advice` text
,`signed_at` timestamp
,`patient_id` int(10) unsigned
,`patient_name` varchar(100)
,`doctor_id` int(10) unsigned
,`doctor_name` varchar(100)
,`lab_test_count` bigint(21)
,`admission_count` bigint(21)
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_security_logs`
-- (See below for the actual view)
--
CREATE TABLE `vw_security_logs` (
`id` bigint(20) unsigned
,`user_id` int(10) unsigned
,`user_name` varchar(100)
,`action_name` varchar(100)
,`severity_level` enum('INFO','WARNING','CRITICAL')
,`description` text
,`ip_address` varchar(45)
,`status` enum('SUCCESS','FAILED','PENDING')
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_technicians_with_specializations`
-- (See below for the actual view)
--
CREATE TABLE `vw_technicians_with_specializations` (
`technician_id` int(10) unsigned
,`user_id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`phone` varchar(20)
,`qualifications` text
,`status` enum('Verified','Pending','Rejected','Inactive')
,`verification_date` timestamp
,`specializations` mediumtext
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_user_activity_summary`
-- (See below for the actual view)
--
CREATE TABLE `vw_user_activity_summary` (
`user_id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`role` enum('Patient','Doctor','SuperHospitalAdmin','SubHospitalAdmin','LabAdmin','SystemAdmin','Staff','Technician','PharmacyAdmin','PharmacyStaff','AmbulanceDriver')
,`category_name` varchar(50)
,`activity_count` bigint(21)
,`last_activity` timestamp
,`first_activity` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_user_bookings`
-- (See below for the actual view)
--
CREATE TABLE `vw_user_bookings` (
`id` bigint(20) unsigned
,`user_id` int(10) unsigned
,`branch_id` int(10) unsigned
,`booking_type` enum('ambulance','bed','doctor','lab_test')
,`reference_id` int(10) unsigned
,`status` varchar(50)
,`created_at` timestamp
,`updated_at` timestamp
,`branch_name` varchar(150)
,`booking_description` mediumtext
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_verified_doctors`
-- (See below for the actual view)
--
CREATE TABLE `vw_verified_doctors` (
`id` int(10) unsigned
,`user_id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`phone` varchar(20)
,`profile_image` varchar(255)
,`specialization_id` int(10) unsigned
,`qualifications` text
,`is_verified` enum('Verified','Pending','Rejected','Inactive')
,`application_date` timestamp
,`created_at` timestamp
,`updated_at` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_verified_lab_technicians`
-- (See below for the actual view)
--
CREATE TABLE `vw_verified_lab_technicians` (
`id` int(10) unsigned
,`user_id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`phone` varchar(20)
,`profile_image` varchar(255)
,`qualifications` text
,`status` enum('Verified','Pending','Rejected','Inactive')
,`application_date` timestamp
,`deleted_at` timestamp
,`deleted_by` int(10) unsigned
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_hospital_details`
-- (See below for the actual view)
--
CREATE TABLE `v_hospital_details` (
`hospital_id` int(10) unsigned
,`hospital_name` varchar(150)
,`hospital_type` enum('Government','Private')
,`branch_id` int(10) unsigned
,`branch_name` varchar(150)
,`address` text
,`hotline` varchar(255)
,`district_name` varchar(50)
,`division_name` varchar(50)
,`avg_rating` decimal(7,4)
,`total_reviews` bigint(21)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_live_bed_status`
-- (See below for the actual view)
--
CREATE TABLE `v_live_bed_status` (
`hospital_id` int(10) unsigned
,`hospital_name` varchar(150)
,`hospital_type` enum('Government','Private')
,`branch_id` int(10) unsigned
,`branch_name` varchar(150)
,`district_id` int(10) unsigned
,`district_name` varchar(50)
,`bed_type` enum('Ward','Cabin','ICU','CCU')
,`available_beds` bigint(21)
,`avg_cost_per_day` decimal(14,6)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_verified_doctors_details`
-- (See below for the actual view)
--
CREATE TABLE `v_verified_doctors_details` (
`doctor_id` int(10) unsigned
,`user_id` int(10) unsigned
,`full_name` varchar(100)
,`email` varchar(100)
,`phone` varchar(20)
,`specialization_id` int(10) unsigned
,`specialization_en` varchar(100)
,`specialization_bn` varchar(255)
,`qualifications` text
,`is_verified` enum('Verified','Pending','Rejected','Inactive')
,`avg_rating` decimal(7,4)
,`total_reviews` bigint(21)
);

-- --------------------------------------------------------

--
-- Structure for view `vw_active_ambulances`
--
DROP TABLE IF EXISTS `vw_active_ambulances`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_ambulances`  AS SELECT `a`.`id` AS `id`, `a`.`branch_id` AS `branch_id`, `a`.`vehicle_number` AS `vehicle_number`, `a`.`driver_phone` AS `driver_phone`, `a`.`status` AS `status`, `a`.`updated_at` AS `updated_at`, `a`.`deleted_at` AS `deleted_at`, `a`.`deleted_by` AS `deleted_by` FROM `ambulances` AS `a` WHERE `a`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_appointments`
--
DROP TABLE IF EXISTS `vw_active_appointments`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_appointments`  AS SELECT `bookings`.`id` AS `id`, `bookings`.`user_id` AS `user_id`, `bookings`.`branch_id` AS `branch_id`, `bookings`.`booking_type` AS `booking_type`, `bookings`.`reference_id` AS `reference_id`, `bookings`.`status` AS `status`, `bookings`.`created_at` AS `created_at`, `bookings`.`updated_at` AS `updated_at`, `bookings`.`ambulance_id` AS `ambulance_id`, `bookings`.`pickup_location` AS `pickup_location`, `bookings`.`destination` AS `destination`, `bookings`.`bed_id` AS `bed_id`, `bookings`.`bed_type` AS `bed_type`, `bookings`.`admission_date` AS `admission_date`, `bookings`.`release_date` AS `release_date`, `bookings`.`notes` AS `notes`, `bookings`.`prescription_file` AS `prescription_file`, `bookings`.`rejection_reason` AS `rejection_reason`, `bookings`.`doctor_schedule_id` AS `doctor_schedule_id`, `bookings`.`appointment_date` AS `appointment_date`, `bookings`.`serial_number` AS `serial_number`, `bookings`.`consultation_type` AS `consultation_type`, `bookings`.`final_cost` AS `final_cost`, `bookings`.`report_file_path` AS `report_file_path`, `bookings`.`patient_name` AS `patient_name`, `bookings`.`patient_phone` AS `patient_phone`, `bookings`.`description` AS `description`, `bookings`.`additional_data` AS `additional_data`, `bookings`.`deleted_at` AS `deleted_at`, `bookings`.`deleted_by` AS `deleted_by` FROM `bookings` WHERE `bookings`.`deleted_at` is null AND `bookings`.`booking_type` = 'doctor' ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_beds`
--
DROP TABLE IF EXISTS `vw_active_beds`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_beds`  AS SELECT `b`.`id` AS `id`, `b`.`branch_id` AS `branch_id`, `b`.`bed_type` AS `bed_type`, `b`.`bed_number` AS `bed_number`, `b`.`status` AS `status`, `b`.`cost_per_day` AS `cost_per_day`, `b`.`updated_at` AS `updated_at`, `b`.`deleted_at` AS `deleted_at`, `b`.`deleted_by` AS `deleted_by` FROM `beds` AS `b` WHERE `b`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_branches`
--
DROP TABLE IF EXISTS `vw_active_branches`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_branches`  AS SELECT `hb`.`id` AS `id`, `hb`.`hospital_id` AS `hospital_id`, `h`.`name` AS `hospital_name`, `hb`.`branch_name` AS `branch_name`, `hb`.`address` AS `address`, `hb`.`hotline` AS `hotline`, `hb`.`status` AS `status`, `hb`.`is_main_branch` AS `is_main_branch`, `hb`.`created_at` AS `created_at`, `hb`.`updated_at` AS `updated_at`, `hb`.`deleted_at` AS `deleted_at`, `hb`.`deleted_by` AS `deleted_by` FROM (`hospital_branches` `hb` left join `hospitals` `h` on(`hb`.`hospital_id` = `h`.`id`)) WHERE `hb`.`deleted_at` is null AND `h`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_doctors`
--
DROP TABLE IF EXISTS `vw_active_doctors`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_doctors`  AS SELECT `d`.`id` AS `id`, `d`.`user_id` AS `user_id`, `u`.`full_name` AS `full_name`, `u`.`email` AS `email`, `u`.`phone` AS `phone`, `u`.`profile_image` AS `profile_image`, `d`.`specialization_id` AS `specialization_id`, `d`.`qualifications` AS `qualifications`, `d`.`is_verified` AS `is_verified`, `d`.`application_date` AS `application_date`, `d`.`created_at` AS `created_at`, `d`.`updated_at` AS `updated_at`, `d`.`deleted_at` AS `deleted_at`, `d`.`deleted_by` AS `deleted_by` FROM (`doctors` `d` left join `users` `u` on(`d`.`user_id` = `u`.`id`)) WHERE `d`.`deleted_at` is null AND `u`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_hospitals`
--
DROP TABLE IF EXISTS `vw_active_hospitals`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_hospitals`  AS SELECT `h`.`id` AS `id`, `h`.`name` AS `name`, `h`.`hospital_type` AS `hospital_type`, `h`.`license_number` AS `license_number`, `h`.`license_expiry_date` AS `license_expiry_date`, `h`.`status` AS `status`, `h`.`created_at` AS `created_at`, `h`.`updated_at` AS `updated_at`, `h`.`deleted_at` AS `deleted_at`, `h`.`deleted_by` AS `deleted_by`, count(`hb`.`id`) AS `branch_count` FROM (`hospitals` `h` left join `hospital_branches` `hb` on(`h`.`id` = `hb`.`hospital_id` and `hb`.`deleted_at` is null)) WHERE `h`.`deleted_at` is null GROUP BY `h`.`id` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_lab_technicians`
--
DROP TABLE IF EXISTS `vw_active_lab_technicians`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_lab_technicians`  AS SELECT `t`.`id` AS `id`, `t`.`user_id` AS `user_id`, `u`.`full_name` AS `full_name`, `u`.`email` AS `email`, `u`.`phone` AS `phone`, `u`.`profile_image` AS `profile_image`, `t`.`qualifications` AS `qualifications`, `t`.`status` AS `status`, `t`.`application_date` AS `application_date`, `t`.`deleted_at` AS `deleted_at`, `t`.`deleted_by` AS `deleted_by` FROM (`lab_technicians` `t` left join `users` `u` on(`t`.`user_id` = `u`.`id`)) WHERE `t`.`deleted_at` is null AND `u`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_lab_tests`
--
DROP TABLE IF EXISTS `vw_active_lab_tests`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_lab_tests`  AS SELECT `lt`.`id` AS `id`, `lt`.`test_name` AS `test_name`, `lt`.`test_code` AS `test_code`, `lt`.`price` AS `price`, `lt`.`deleted_at` AS `deleted_at`, `lt`.`deleted_by` AS `deleted_by` FROM `lab_tests` AS `lt` WHERE `lt`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_medical_records`
--
DROP TABLE IF EXISTS `vw_active_medical_records`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_medical_records`  AS SELECT `medical_records`.`id` AS `id`, `medical_records`.`user_id` AS `user_id`, `medical_records`.`record_type` AS `record_type`, `medical_records`.`title` AS `title`, `medical_records`.`description` AS `description`, `medical_records`.`file_path` AS `file_path`, `medical_records`.`file_type` AS `file_type`, `medical_records`.`file_size` AS `file_size`, `medical_records`.`record_date` AS `record_date`, `medical_records`.`uploaded_at` AS `uploaded_at`, `medical_records`.`deleted_at` AS `deleted_at` FROM `medical_records` WHERE `medical_records`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_prescriptions`
--
DROP TABLE IF EXISTS `vw_active_prescriptions`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_prescriptions`  AS SELECT `prescriptions`.`id` AS `id`, `prescriptions`.`booking_id` AS `booking_id`, `prescriptions`.`diagnosis` AS `diagnosis`, `prescriptions`.`advice` AS `advice`, `prescriptions`.`doctor_signature_id` AS `doctor_signature_id`, `prescriptions`.`signed_at` AS `signed_at`, `prescriptions`.`created_at` AS `created_at`, `prescriptions`.`updated_at` AS `updated_at`, `prescriptions`.`deleted_at` AS `deleted_at`, `prescriptions`.`deleted_by` AS `deleted_by` FROM `prescriptions` WHERE `prescriptions`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_ratings`
--
DROP TABLE IF EXISTS `vw_active_ratings`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_ratings`  AS SELECT `r`.`id` AS `id`, `r`.`user_id` AS `user_id`, `u`.`full_name` AS `user_name`, `r`.`rating` AS `rating`, `r`.`comment` AS `comment`, `r`.`rateable_id` AS `rateable_id`, `r`.`rateable_type` AS `rateable_type`, `r`.`created_at` AS `created_at`, `r`.`updated_at` AS `updated_at`, `r`.`deleted_at` AS `deleted_at`, `r`.`deleted_by` AS `deleted_by` FROM (`ratings` `r` left join `users` `u` on(`r`.`user_id` = `u`.`id`)) WHERE `r`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_active_users`
--
DROP TABLE IF EXISTS `vw_active_users`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_active_users`  AS SELECT `users`.`id` AS `id`, `users`.`full_name` AS `full_name`, `users`.`email` AS `email`, `users`.`phone` AS `phone`, `users`.`password_hash` AS `password_hash`, `users`.`date_of_birth` AS `date_of_birth`, `users`.`blood_group` AS `blood_group`, `users`.`role` AS `role`, `users`.`is_active` AS `is_active`, `users`.`profile_image` AS `profile_image`, `users`.`is_donor` AS `is_donor`, `users`.`last_donation_date` AS `last_donation_date`, `users`.`donor_availability` AS `donor_availability`, `users`.`division_id` AS `division_id`, `users`.`district_id` AS `district_id`, `users`.`created_at` AS `created_at`, `users`.`updated_at` AS `updated_at`, `users`.`deleted_at` AS `deleted_at`, `users`.`deleted_by` AS `deleted_by` FROM `users` WHERE `users`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_activity_logs_complete`
--
DROP TABLE IF EXISTS `vw_activity_logs_complete`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_activity_logs_complete`  AS SELECT `al`.`id` AS `id`, `al`.`user_id` AS `user_id`, coalesce(`u`.`full_name`,'System') AS `user_name`, `u`.`role` AS `user_role`, `alc`.`category_name` AS `category_name`, `ala`.`action_name` AS `action_name`, `ala`.`action_description` AS `action_description`, `ala`.`severity_level` AS `severity_level`, `al`.`entity_type` AS `entity_type`, `al`.`entity_id` AS `entity_id`, `al`.`description` AS `description`, `al`.`ip_address` AS `ip_address`, `al`.`status` AS `status`, `al`.`additional_data` AS `additional_data`, `al`.`created_at` AS `created_at`, date_format(`al`.`created_at`,'%Y-%m-%d') AS `log_date`, date_format(`al`.`created_at`,'%H:%i:%s') AS `log_time` FROM (((`activity_logs` `al` left join `users` `u` on(`al`.`user_id` = `u`.`id`)) left join `activity_log_actions` `ala` on(`al`.`action_id` = `ala`.`id` and `ala`.`deleted_at` is null)) left join `activity_log_categories` `alc` on(`ala`.`category_id` = `alc`.`id` and `alc`.`deleted_at` is null)) WHERE `al`.`deleted_at` is null ORDER BY `al`.`created_at` DESC ;

-- --------------------------------------------------------

--
-- Structure for view `vw_ambulance_bookings`
--
DROP TABLE IF EXISTS `vw_ambulance_bookings`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_ambulance_bookings`  AS SELECT `bookings`.`id` AS `id`, `bookings`.`user_id` AS `patient_id`, `bookings`.`branch_id` AS `branch_id`, `bookings`.`booking_type` AS `booking_type`, `bookings`.`reference_id` AS `reference_id`, `bookings`.`status` AS `status`, `bookings`.`ambulance_id` AS `ambulance_id`, `bookings`.`pickup_location` AS `pickup_location`, `bookings`.`destination` AS `destination`, `bookings`.`patient_name` AS `patient_name`, `bookings`.`patient_phone` AS `patient_phone`, `bookings`.`created_at` AS `created_at`, `bookings`.`updated_at` AS `updated_at`, `bookings`.`deleted_at` AS `deleted_at`, `bookings`.`deleted_by` AS `deleted_by` FROM `bookings` WHERE `bookings`.`booking_type` = 'ambulance' AND `bookings`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_appointments`
--
DROP TABLE IF EXISTS `vw_appointments`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_appointments`  AS SELECT `bookings`.`id` AS `id`, `bookings`.`user_id` AS `patient_id`, `bookings`.`branch_id` AS `branch_id`, `bookings`.`booking_type` AS `booking_type`, `bookings`.`reference_id` AS `reference_id`, `bookings`.`status` AS `status`, `bookings`.`doctor_schedule_id` AS `doctor_schedule_id`, `bookings`.`appointment_date` AS `appointment_date`, `bookings`.`serial_number` AS `serial_number`, `bookings`.`consultation_type` AS `consultation_type`, `bookings`.`final_cost` AS `final_cost`, `bookings`.`created_at` AS `created_at`, `bookings`.`updated_at` AS `updated_at`, `bookings`.`deleted_at` AS `deleted_at`, `bookings`.`deleted_by` AS `deleted_by` FROM `bookings` WHERE `bookings`.`booking_type` = 'doctor' AND `bookings`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_available_ambulances`
--
DROP TABLE IF EXISTS `vw_available_ambulances`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_available_ambulances`  AS SELECT `vw_active_ambulances`.`id` AS `id`, `vw_active_ambulances`.`branch_id` AS `branch_id`, `vw_active_ambulances`.`vehicle_number` AS `vehicle_number`, `vw_active_ambulances`.`driver_phone` AS `driver_phone`, `vw_active_ambulances`.`status` AS `status`, `vw_active_ambulances`.`updated_at` AS `updated_at`, `vw_active_ambulances`.`deleted_at` AS `deleted_at`, `vw_active_ambulances`.`deleted_by` AS `deleted_by` FROM `vw_active_ambulances` WHERE `vw_active_ambulances`.`status` = 'Available' ;

-- --------------------------------------------------------

--
-- Structure for view `vw_available_beds`
--
DROP TABLE IF EXISTS `vw_available_beds`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_available_beds`  AS SELECT `vw_active_beds`.`id` AS `id`, `vw_active_beds`.`branch_id` AS `branch_id`, `vw_active_beds`.`bed_type` AS `bed_type`, `vw_active_beds`.`bed_number` AS `bed_number`, `vw_active_beds`.`status` AS `status`, `vw_active_beds`.`cost_per_day` AS `cost_per_day`, `vw_active_beds`.`updated_at` AS `updated_at`, `vw_active_beds`.`deleted_at` AS `deleted_at`, `vw_active_beds`.`deleted_by` AS `deleted_by` FROM `vw_active_beds` WHERE `vw_active_beds`.`status` = 'Available' ;

-- --------------------------------------------------------

--
-- Structure for view `vw_available_blood_donors`
--
DROP TABLE IF EXISTS `vw_available_blood_donors`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_available_blood_donors`  AS SELECT `u`.`id` AS `id`, `u`.`full_name` AS `full_name`, `u`.`phone` AS `phone`, `u`.`blood_group` AS `blood_group`, `u`.`last_donation_date` AS `last_donation_date`, `u`.`division_id` AS `division_id`, `u`.`district_id` AS `district_id`, `d`.`name` AS `division_name`, `di`.`name` AS `district_name`, to_days(curdate()) - to_days(`u`.`last_donation_date`) AS `days_since_donation` FROM ((`users` `u` left join `divisions` `d` on(`u`.`division_id` = `d`.`id`)) left join `districts` `di` on(`u`.`district_id` = `di`.`id`)) WHERE `u`.`is_donor` = 1 AND `u`.`donor_availability` = 'Available' AND `u`.`is_active` = 1 AND `u`.`deleted_at` is null AND `u`.`blood_group` is not null AND (`u`.`last_donation_date` is null OR to_days(curdate()) - to_days(`u`.`last_donation_date`) >= 90) ;

-- --------------------------------------------------------

--
-- Structure for view `vw_bed_bookings`
--
DROP TABLE IF EXISTS `vw_bed_bookings`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_bed_bookings`  AS SELECT `bookings`.`id` AS `id`, `bookings`.`user_id` AS `patient_id`, `bookings`.`branch_id` AS `branch_id`, `bookings`.`booking_type` AS `booking_type`, `bookings`.`reference_id` AS `reference_id`, `bookings`.`status` AS `status`, `bookings`.`bed_id` AS `bed_id`, `bookings`.`bed_type` AS `bed_type`, `bookings`.`notes` AS `notes`, `bookings`.`release_date` AS `release_date`, `bookings`.`patient_name` AS `patient_name`, `bookings`.`patient_phone` AS `patient_phone`, `bookings`.`created_at` AS `created_at`, `bookings`.`updated_at` AS `updated_at`, `bookings`.`deleted_at` AS `deleted_at`, `bookings`.`deleted_by` AS `deleted_by` FROM `bookings` WHERE `bookings`.`booking_type` = 'bed' AND `bookings`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_blood_bank_stock`
--
DROP TABLE IF EXISTS `vw_blood_bank_stock`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_blood_bank_stock`  AS SELECT `bbs`.`id` AS `id`, `bbs`.`branch_id` AS `branch_id`, `hb`.`branch_name` AS `branch_name`, `h`.`name` AS `hospital_name`, `bbs`.`blood_group` AS `blood_group`, `bbs`.`units_available` AS `units_available`, `d`.`name` AS `division_name`, `di`.`name` AS `district_name`, `bbs`.`updated_at` AS `updated_at` FROM (((((`blood_bank_stock` `bbs` join `hospital_branches` `hb` on(`bbs`.`branch_id` = `hb`.`id` and `hb`.`deleted_at` is null)) join `hospitals` `h` on(`hb`.`hospital_id` = `h`.`id` and `h`.`deleted_at` is null)) join `upazilas` `up` on(`hb`.`upazila_id` = `up`.`id`)) join `districts` `di` on(`up`.`district_id` = `di`.`id`)) join `divisions` `d` on(`di`.`division_id` = `d`.`id`)) WHERE `bbs`.`units_available` > 0 ;

-- --------------------------------------------------------

--
-- Structure for view `vw_booking_stats`
--
DROP TABLE IF EXISTS `vw_booking_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_booking_stats`  AS SELECT `bookings`.`branch_id` AS `branch_id`, `bookings`.`booking_type` AS `booking_type`, `bookings`.`status` AS `status`, count(0) AS `count`, cast(`bookings`.`created_at` as date) AS `booking_date` FROM `bookings` WHERE `bookings`.`deleted_at` is null GROUP BY `bookings`.`branch_id`, `bookings`.`booking_type`, `bookings`.`status`, cast(`bookings`.`created_at` as date) ;

-- --------------------------------------------------------

--
-- Structure for view `vw_branches_with_services`
--
DROP TABLE IF EXISTS `vw_branches_with_services`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_branches_with_services`  AS SELECT `hb`.`id` AS `id`, `hb`.`branch_name` AS `branch_name`, `h`.`name` AS `hospital_name`, `hb`.`address` AS `address`, `hb`.`hotline` AS `hotline`, `hb`.`status` AS `status`, `d`.`name` AS `division_name`, `di`.`name` AS `district_name`, `up`.`name` AS `upazila_name`, group_concat(distinct `hs`.`service_name` separator ', ') AS `services`, (select count(0) from `branch_availability` where `branch_availability`.`branch_id` = `hb`.`id` and `branch_availability`.`is_open` = 1) AS `open_days_per_week` FROM ((((((`hospital_branches` `hb` join `hospitals` `h` on(`hb`.`hospital_id` = `h`.`id`)) join `upazilas` `up` on(`hb`.`upazila_id` = `up`.`id`)) join `districts` `di` on(`up`.`district_id` = `di`.`id`)) join `divisions` `d` on(`di`.`division_id` = `d`.`id`)) left join `branch_services` `bs` on(`hb`.`id` = `bs`.`branch_id`)) left join `hospital_services` `hs` on(`bs`.`service_id` = `hs`.`id`)) WHERE `hb`.`deleted_at` is null AND `hb`.`status` = 'Active' GROUP BY `hb`.`id` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_driver_earnings_summary`
--
DROP TABLE IF EXISTS `vw_driver_earnings_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_driver_earnings_summary`  AS SELECT `ad`.`id` AS `driver_id`, `u`.`full_name` AS `driver_name`, `ad`.`ambulance_number` AS `ambulance_number`, (select count(0) from `ambulance_rides` where `ambulance_rides`.`driver_id` = `ad`.`id` and `ambulance_rides`.`status` = 'Completed' and cast(`ambulance_rides`.`completed_at` as date) = curdate()) AS `today_rides`, (select coalesce(sum(`driver_earnings`.`net_earning`),0) from `driver_earnings` where `driver_earnings`.`driver_id` = `ad`.`id` and `driver_earnings`.`earning_date` = curdate()) AS `today_earning`, (select count(0) from `ambulance_rides` where `ambulance_rides`.`driver_id` = `ad`.`id` and `ambulance_rides`.`status` = 'Completed' and yearweek(`ambulance_rides`.`completed_at`,0) = yearweek(curdate(),0)) AS `week_rides`, (select coalesce(sum(`driver_earnings`.`net_earning`),0) from `driver_earnings` where `driver_earnings`.`driver_id` = `ad`.`id` and yearweek(`driver_earnings`.`earning_date`,0) = yearweek(curdate(),0)) AS `week_earning`, (select count(0) from `ambulance_rides` where `ambulance_rides`.`driver_id` = `ad`.`id` and `ambulance_rides`.`status` = 'Completed' and month(`ambulance_rides`.`completed_at`) = month(curdate()) and year(`ambulance_rides`.`completed_at`) = year(curdate())) AS `month_rides`, (select coalesce(sum(`driver_earnings`.`net_earning`),0) from `driver_earnings` where `driver_earnings`.`driver_id` = `ad`.`id` and month(`driver_earnings`.`earning_date`) = month(curdate()) and year(`driver_earnings`.`earning_date`) = year(curdate())) AS `month_earning`, `ad`.`total_rides` AS `all_time_rides`, (select coalesce(sum(`driver_earnings`.`net_earning`),0) from `driver_earnings` where `driver_earnings`.`driver_id` = `ad`.`id`) AS `all_time_earning` FROM (`ambulance_drivers` `ad` join `users` `u` on(`ad`.`user_id` = `u`.`id`)) WHERE `ad`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_open_branches`
--
DROP TABLE IF EXISTS `vw_open_branches`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_open_branches`  AS SELECT `vw_active_branches`.`id` AS `id`, `vw_active_branches`.`hospital_id` AS `hospital_id`, `vw_active_branches`.`hospital_name` AS `hospital_name`, `vw_active_branches`.`branch_name` AS `branch_name`, `vw_active_branches`.`address` AS `address`, `vw_active_branches`.`hotline` AS `hotline`, `vw_active_branches`.`status` AS `status`, `vw_active_branches`.`is_main_branch` AS `is_main_branch`, `vw_active_branches`.`created_at` AS `created_at`, `vw_active_branches`.`updated_at` AS `updated_at`, `vw_active_branches`.`deleted_at` AS `deleted_at`, `vw_active_branches`.`deleted_by` AS `deleted_by` FROM `vw_active_branches` WHERE `vw_active_branches`.`status` = 'Active' ;

-- --------------------------------------------------------

--
-- Structure for view `vw_pending_doctors`
--
DROP TABLE IF EXISTS `vw_pending_doctors`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_pending_doctors`  AS SELECT `vw_active_doctors`.`id` AS `id`, `vw_active_doctors`.`user_id` AS `user_id`, `vw_active_doctors`.`full_name` AS `full_name`, `vw_active_doctors`.`email` AS `email`, `vw_active_doctors`.`phone` AS `phone`, `vw_active_doctors`.`profile_image` AS `profile_image`, `vw_active_doctors`.`specialization_id` AS `specialization_id`, `vw_active_doctors`.`qualifications` AS `qualifications`, `vw_active_doctors`.`is_verified` AS `is_verified`, `vw_active_doctors`.`application_date` AS `application_date`, `vw_active_doctors`.`created_at` AS `created_at`, `vw_active_doctors`.`updated_at` AS `updated_at`, `vw_active_doctors`.`deleted_at` AS `deleted_at`, `vw_active_doctors`.`deleted_by` AS `deleted_by` FROM `vw_active_doctors` WHERE `vw_active_doctors`.`is_verified` in ('Pending','Rejected','Inactive') ;

-- --------------------------------------------------------

--
-- Structure for view `vw_pending_lab_technicians`
--
DROP TABLE IF EXISTS `vw_pending_lab_technicians`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_pending_lab_technicians`  AS SELECT `vw_active_lab_technicians`.`id` AS `id`, `vw_active_lab_technicians`.`user_id` AS `user_id`, `vw_active_lab_technicians`.`full_name` AS `full_name`, `vw_active_lab_technicians`.`email` AS `email`, `vw_active_lab_technicians`.`phone` AS `phone`, `vw_active_lab_technicians`.`profile_image` AS `profile_image`, `vw_active_lab_technicians`.`qualifications` AS `qualifications`, `vw_active_lab_technicians`.`status` AS `status`, `vw_active_lab_technicians`.`application_date` AS `application_date`, `vw_active_lab_technicians`.`deleted_at` AS `deleted_at`, `vw_active_lab_technicians`.`deleted_by` AS `deleted_by` FROM `vw_active_lab_technicians` WHERE `vw_active_lab_technicians`.`status` in ('Pending','Rejected') ;

-- --------------------------------------------------------

--
-- Structure for view `vw_pharmacy_stock_status`
--
DROP TABLE IF EXISTS `vw_pharmacy_stock_status`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_pharmacy_stock_status`  AS SELECT `ps`.`id` AS `id`, `p`.`id` AS `pharmacy_id`, `p`.`name` AS `pharmacy_name`, `p`.`pharmacy_type` AS `pharmacy_type`, `m`.`id` AS `medicine_id`, `m`.`name` AS `medicine_name`, `m`.`generic_name` AS `generic_name`, `m`.`category` AS `category`, `m`.`strength` AS `strength`, `ps`.`quantity` AS `quantity`, `ps`.`price_per_piece` AS `price_per_piece`, `ps`.`reorder_level` AS `reorder_level`, `ps`.`batch_number` AS `batch_number`, `ps`.`expiry_date` AS `expiry_date`, CASE WHEN `ps`.`quantity` <= 0 THEN 'Out of Stock' WHEN `ps`.`quantity` <= `ps`.`reorder_level` THEN 'Low Stock' WHEN `ps`.`expiry_date` <= curdate() + interval 3 month THEN 'Expiring Soon' WHEN `ps`.`expiry_date` <= curdate() THEN 'Expired' ELSE 'Normal' END AS `stock_status`, `ps`.`last_updated` AS `last_updated` FROM ((`pharmacy_stock` `ps` join `pharmacies` `p` on(`ps`.`pharmacy_id` = `p`.`id`)) join `medicines` `m` on(`ps`.`medicine_id` = `m`.`id`)) WHERE `p`.`status` = 'Active' ;

-- --------------------------------------------------------

--
-- Structure for view `vw_prescriptions_complete`
--
DROP TABLE IF EXISTS `vw_prescriptions_complete`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_prescriptions_complete`  AS SELECT `p`.`id` AS `prescription_id`, `p`.`booking_id` AS `booking_id`, `p`.`diagnosis` AS `diagnosis`, `p`.`advice` AS `advice`, `p`.`signed_at` AS `signed_at`, `b`.`user_id` AS `patient_id`, `u`.`full_name` AS `patient_name`, `ds`.`doctor_id` AS `doctor_id`, `du`.`full_name` AS `doctor_name`, (select count(0) from `prescription_lab_tests` where `prescription_lab_tests`.`prescription_id` = `p`.`id`) AS `lab_test_count`, (select count(0) from `prescription_admission_recommendations` where `prescription_admission_recommendations`.`prescription_id` = `p`.`id`) AS `admission_count`, `p`.`created_at` AS `created_at` FROM (((((`prescriptions` `p` join `bookings` `b` on(`p`.`booking_id` = `b`.`id`)) join `users` `u` on(`b`.`user_id` = `u`.`id`)) left join `doctor_schedules` `ds` on(`b`.`doctor_schedule_id` = `ds`.`id`)) left join `doctors` `d` on(`ds`.`doctor_id` = `d`.`id`)) left join `users` `du` on(`d`.`user_id` = `du`.`id`)) WHERE `p`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_security_logs`
--
DROP TABLE IF EXISTS `vw_security_logs`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_security_logs`  AS SELECT `al`.`id` AS `id`, `al`.`user_id` AS `user_id`, coalesce(`u`.`full_name`,'System') AS `user_name`, `ala`.`action_name` AS `action_name`, `ala`.`severity_level` AS `severity_level`, `al`.`description` AS `description`, `al`.`ip_address` AS `ip_address`, `al`.`status` AS `status`, `al`.`created_at` AS `created_at` FROM ((`activity_logs` `al` left join `users` `u` on(`al`.`user_id` = `u`.`id`)) left join `activity_log_actions` `ala` on(`al`.`action_id` = `ala`.`id` and `ala`.`deleted_at` is null)) WHERE `al`.`deleted_at` is null AND `ala`.`severity_level` in ('WARNING','CRITICAL') ORDER BY `al`.`created_at` DESC ;

-- --------------------------------------------------------

--
-- Structure for view `vw_technicians_with_specializations`
--
DROP TABLE IF EXISTS `vw_technicians_with_specializations`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_technicians_with_specializations`  AS SELECT `lt`.`id` AS `technician_id`, `lt`.`user_id` AS `user_id`, `u`.`full_name` AS `full_name`, `u`.`email` AS `email`, `u`.`phone` AS `phone`, `lt`.`qualifications` AS `qualifications`, `lt`.`status` AS `status`, `lt`.`verification_date` AS `verification_date`, group_concat(`ltc`.`category_name` separator ', ') AS `specializations` FROM (((`lab_technicians` `lt` join `users` `u` on(`lt`.`user_id` = `u`.`id` and `u`.`deleted_at` is null)) left join `technician_specializations` `ts` on(`lt`.`id` = `ts`.`technician_id`)) left join `lab_test_categories` `ltc` on(`ts`.`category_id` = `ltc`.`id`)) WHERE `lt`.`deleted_at` is null GROUP BY `lt`.`id` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_user_activity_summary`
--
DROP TABLE IF EXISTS `vw_user_activity_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_user_activity_summary`  AS SELECT `al`.`user_id` AS `user_id`, `u`.`full_name` AS `full_name`, `u`.`email` AS `email`, `u`.`role` AS `role`, `alc`.`category_name` AS `category_name`, count(0) AS `activity_count`, max(`al`.`created_at`) AS `last_activity`, min(`al`.`created_at`) AS `first_activity` FROM (((`activity_logs` `al` left join `users` `u` on(`al`.`user_id` = `u`.`id`)) left join `activity_log_actions` `ala` on(`al`.`action_id` = `ala`.`id` and `ala`.`deleted_at` is null)) left join `activity_log_categories` `alc` on(`ala`.`category_id` = `alc`.`id` and `alc`.`deleted_at` is null)) WHERE `al`.`deleted_at` is null GROUP BY `al`.`user_id`, `alc`.`category_name` ORDER BY max(`al`.`created_at`) DESC ;

-- --------------------------------------------------------

--
-- Structure for view `vw_user_bookings`
--
DROP TABLE IF EXISTS `vw_user_bookings`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_user_bookings`  AS SELECT `b`.`id` AS `id`, `b`.`user_id` AS `user_id`, `b`.`branch_id` AS `branch_id`, `b`.`booking_type` AS `booking_type`, `b`.`reference_id` AS `reference_id`, `b`.`status` AS `status`, `b`.`created_at` AS `created_at`, `b`.`updated_at` AS `updated_at`, `hb`.`branch_name` AS `branch_name`, CASE WHEN `b`.`booking_type` = 'ambulance' THEN concat('Ambulance from ',`b`.`pickup_location`) WHEN `b`.`booking_type` = 'bed' THEN concat('Bed (',`b`.`bed_type`,')') WHEN `b`.`booking_type` = 'doctor' THEN 'Doctor Appointment' ELSE 'Other' END AS `booking_description` FROM (`bookings` `b` join `hospital_branches` `hb` on(`b`.`branch_id` = `hb`.`id`)) WHERE `b`.`deleted_at` is null ;

-- --------------------------------------------------------

--
-- Structure for view `vw_verified_doctors`
--
DROP TABLE IF EXISTS `vw_verified_doctors`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_verified_doctors`  AS SELECT `vw_active_doctors`.`id` AS `id`, `vw_active_doctors`.`user_id` AS `user_id`, `vw_active_doctors`.`full_name` AS `full_name`, `vw_active_doctors`.`email` AS `email`, `vw_active_doctors`.`phone` AS `phone`, `vw_active_doctors`.`profile_image` AS `profile_image`, `vw_active_doctors`.`specialization_id` AS `specialization_id`, `vw_active_doctors`.`qualifications` AS `qualifications`, `vw_active_doctors`.`is_verified` AS `is_verified`, `vw_active_doctors`.`application_date` AS `application_date`, `vw_active_doctors`.`created_at` AS `created_at`, `vw_active_doctors`.`updated_at` AS `updated_at`, `vw_active_doctors`.`deleted_at` AS `deleted_at`, `vw_active_doctors`.`deleted_by` AS `deleted_by` FROM `vw_active_doctors` WHERE `vw_active_doctors`.`is_verified` = 'Verified' ;

-- --------------------------------------------------------

--
-- Structure for view `vw_verified_lab_technicians`
--
DROP TABLE IF EXISTS `vw_verified_lab_technicians`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_verified_lab_technicians`  AS SELECT `vw_active_lab_technicians`.`id` AS `id`, `vw_active_lab_technicians`.`user_id` AS `user_id`, `vw_active_lab_technicians`.`full_name` AS `full_name`, `vw_active_lab_technicians`.`email` AS `email`, `vw_active_lab_technicians`.`phone` AS `phone`, `vw_active_lab_technicians`.`profile_image` AS `profile_image`, `vw_active_lab_technicians`.`qualifications` AS `qualifications`, `vw_active_lab_technicians`.`status` AS `status`, `vw_active_lab_technicians`.`application_date` AS `application_date`, `vw_active_lab_technicians`.`deleted_at` AS `deleted_at`, `vw_active_lab_technicians`.`deleted_by` AS `deleted_by` FROM `vw_active_lab_technicians` WHERE `vw_active_lab_technicians`.`status` = 'Verified' ;

-- --------------------------------------------------------

--
-- Structure for view `v_hospital_details`
--
DROP TABLE IF EXISTS `v_hospital_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_hospital_details`  AS SELECT `h`.`id` AS `hospital_id`, `h`.`name` AS `hospital_name`, `h`.`hospital_type` AS `hospital_type`, `hb`.`id` AS `branch_id`, `hb`.`branch_name` AS `branch_name`, `hb`.`address` AS `address`, `hb`.`hotline` AS `hotline`, `dist`.`name` AS `district_name`, `dvs`.`name` AS `division_name`, avg(`r`.`rating`) AS `avg_rating`, count(distinct `r`.`id`) AS `total_reviews` FROM (((((`hospitals` `h` join `hospital_branches` `hb` on(`h`.`id` = `hb`.`hospital_id`)) left join `upazilas` `u` on(`hb`.`upazila_id` = `u`.`id`)) left join `districts` `dist` on(`u`.`district_id` = `dist`.`id`)) left join `divisions` `dvs` on(`dist`.`division_id` = `dvs`.`id`)) left join `ratings` `r` on(`hb`.`id` = `r`.`rateable_id` and `r`.`rateable_type` = 'Branch')) WHERE `hb`.`status` = 'Active' AND `h`.`status` = 'Active' GROUP BY `hb`.`id` ;

-- --------------------------------------------------------

--
-- Structure for view `v_live_bed_status`
--
DROP TABLE IF EXISTS `v_live_bed_status`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_live_bed_status`  AS SELECT `h`.`id` AS `hospital_id`, `h`.`name` AS `hospital_name`, `h`.`hospital_type` AS `hospital_type`, `hb`.`id` AS `branch_id`, `hb`.`branch_name` AS `branch_name`, `dist`.`id` AS `district_id`, `dist`.`name` AS `district_name`, `b`.`bed_type` AS `bed_type`, count(`b`.`id`) AS `available_beds`, avg(`b`.`cost_per_day`) AS `avg_cost_per_day` FROM ((((`beds` `b` join `hospital_branches` `hb` on(`b`.`branch_id` = `hb`.`id`)) join `hospitals` `h` on(`hb`.`hospital_id` = `h`.`id`)) left join `upazilas` `u` on(`hb`.`upazila_id` = `u`.`id`)) left join `districts` `dist` on(`u`.`district_id` = `dist`.`id`)) WHERE `b`.`status` = 'Available' AND `hb`.`status` = 'Active' AND `h`.`status` = 'Active' GROUP BY `h`.`id`, `hb`.`id`, `b`.`bed_type` HAVING `available_beds` > 0 ;

-- --------------------------------------------------------

--
-- Structure for view `v_verified_doctors_details`
--
DROP TABLE IF EXISTS `v_verified_doctors_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_verified_doctors_details`  AS SELECT `d`.`id` AS `doctor_id`, `u`.`id` AS `user_id`, `u`.`full_name` AS `full_name`, `u`.`email` AS `email`, `u`.`phone` AS `phone`, `s`.`id` AS `specialization_id`, `s`.`name_en` AS `specialization_en`, `s`.`name_bn` AS `specialization_bn`, `d`.`qualifications` AS `qualifications`, `d`.`is_verified` AS `is_verified`, avg(`r`.`rating`) AS `avg_rating`, count(distinct `r`.`id`) AS `total_reviews` FROM (((`doctors` `d` join `users` `u` on(`d`.`user_id` = `u`.`id`)) join `specializations` `s` on(`d`.`specialization_id` = `s`.`id`)) left join `ratings` `r` on(`d`.`id` = `r`.`rateable_id` and `r`.`rateable_type` = 'Doctor')) WHERE `d`.`is_verified` = 'Verified' GROUP BY `d`.`id` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_action_id` (`action_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_created_at_date` (`created_at_date`),
  ADD KEY `idx_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_user_date` (`user_id`,`created_at_date`),
  ADD KEY `idx_action_date` (`action_id`,`created_at_date`),
  ADD KEY `idx_user_action_date` (`user_id`,`action_id`,`created_at`),
  ADD KEY `idx_entity_date` (`entity_type`,`created_at_date`),
  ADD KEY `idx_activity_logs_deleted_at` (`deleted_at`),
  ADD KEY `idx_activity_logs_deleted_by` (`deleted_by`),
  ADD KEY `idx_action_name` (`action_name`),
  ADD KEY `idx_category_name` (`category_name`),
  ADD KEY `idx_severity_level` (`action_severity_level`);

--
-- Indexes for table `activity_log_actions`
--
ALTER TABLE `activity_log_actions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_action` (`category_id`,`action_name`),
  ADD KEY `idx_category_severity` (`category_id`,`severity_level`),
  ADD KEY `idx_activity_log_actions_deleted_at` (`deleted_at`),
  ADD KEY `idx_activity_log_actions_deleted_by` (`deleted_by`);

--
-- Indexes for table `activity_log_categories`
--
ALTER TABLE `activity_log_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `category_name` (`category_name`),
  ADD KEY `idx_activity_log_categories_deleted_at` (`deleted_at`),
  ADD KEY `idx_activity_log_categories_deleted_by` (`deleted_by`);

--
-- Indexes for table `ambulances`
--
ALTER TABLE `ambulances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vehicle_number` (`vehicle_number`),
  ADD KEY `branch_id` (`branch_id`),
  ADD KEY `idx_ambulances_branch` (`branch_id`),
  ADD KEY `idx_ambulances_status` (`status`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_ambulances_deleted_at` (`deleted_at`),
  ADD KEY `idx_ambulances_deleted_by` (`deleted_by`);

--
-- Indexes for table `ambulance_drivers`
--
ALTER TABLE `ambulance_drivers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_user` (`user_id`),
  ADD UNIQUE KEY `uk_license` (`driving_license_number`),
  ADD KEY `idx_type` (`driver_type`),
  ADD KEY `idx_branch` (`branch_id`),
  ADD KEY `idx_location` (`current_latitude`,`current_longitude`),
  ADD KEY `idx_available` (`is_available`,`is_online`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `ambulance_pricing`
--
ALTER TABLE `ambulance_pricing`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_type` (`ambulance_type`);

--
-- Indexes for table `ambulance_rides`
--
ALTER TABLE `ambulance_rides`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_booking` (`booking_id`),
  ADD KEY `idx_driver` (`driver_id`),
  ADD KEY `idx_patient` (`patient_user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_pickup_location` (`pickup_latitude`,`pickup_longitude`),
  ADD KEY `idx_requested_at` (`requested_at`),
  ADD KEY `destination_hospital_id` (`destination_hospital_id`),
  ADD KEY `destination_branch_id` (`destination_branch_id`),
  ADD KEY `idx_driver_status` (`driver_id`,`status`),
  ADD KEY `idx_status_type_requested` (`status`,`ambulance_type`,`requested_at`),
  ADD KEY `idx_driver_created` (`driver_id`,`created_at`);

--
-- Indexes for table `beds`
--
ALTER TABLE `beds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_id` (`branch_id`,`bed_number`),
  ADD KEY `idx_bed_type_status` (`bed_type`,`status`),
  ADD KEY `idx_beds_branch` (`branch_id`),
  ADD KEY `idx_beds_type` (`bed_type`),
  ADD KEY `idx_beds_status` (`status`),
  ADD KEY `idx_beds_branch_type_status` (`branch_id`,`bed_type`,`status`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_beds_deleted_at` (`deleted_at`),
  ADD KEY `idx_beds_deleted_by` (`deleted_by`);

--
-- Indexes for table `bed_admissions`
--
ALTER TABLE `bed_admissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_booking` (`booking_id`),
  ADD KEY `idx_bed` (`bed_id`),
  ADD KEY `idx_patient` (`patient_user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_admission_date` (`admission_date`),
  ADD KEY `prescription_id` (`prescription_id`),
  ADD KEY `admission_approved_by` (`admission_approved_by`),
  ADD KEY `discharge_approved_by` (`discharge_approved_by`);

--
-- Indexes for table `bed_invoices`
--
ALTER TABLE `bed_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `blood_bank_stock`
--
ALTER TABLE `blood_bank_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_branch_blood` (`branch_id`,`blood_group`),
  ADD KEY `idx_blood_group` (`blood_group`),
  ADD KEY `last_updated_by` (`last_updated_by`);

--
-- Indexes for table `blood_donations`
--
ALTER TABLE `blood_donations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_donor` (`donor_user_id`),
  ADD KEY `idx_branch` (`branch_id`),
  ADD KEY `idx_blood_group` (`blood_group`),
  ADD KEY `idx_donation_date` (`donation_date`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `blood_requests`
--
ALTER TABLE `blood_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_requester` (`requester_user_id`),
  ADD KEY `idx_blood_group` (`blood_group`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_branch` (`branch_id`),
  ADD KEY `idx_location` (`division_id`,`district_id`),
  ADD KEY `district_id` (`district_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_branch_id` (`branch_id`),
  ADD KEY `idx_booking_type` (`booking_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_reference_id` (`reference_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_booking_type_user` (`booking_type`,`user_id`),
  ADD KEY `idx_booking_type_status` (`booking_type`,`status`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `ambulance_id` (`ambulance_id`),
  ADD KEY `bed_id` (`bed_id`),
  ADD KEY `doctor_schedule_id` (`doctor_schedule_id`),
  ADD KEY `deleted_by` (`deleted_by`),
  ADD KEY `idx_booking_technician` (`assigned_technician_id`);

--
-- Indexes for table `branch_admins`
--
ALTER TABLE `branch_admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_user_unique` (`branch_id`,`user_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_branch_admins_branch` (`branch_id`),
  ADD KEY `idx_branch_admins_user` (`user_id`),
  ADD KEY `idx_branch_admins_deleted_at` (`deleted_at`),
  ADD KEY `idx_branch_admins_deleted_by` (`deleted_by`);

--
-- Indexes for table `branch_availability`
--
ALTER TABLE `branch_availability`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_branch_day` (`branch_id`,`day_of_week`);

--
-- Indexes for table `branch_lab_tests`
--
ALTER TABLE `branch_lab_tests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_test_unique` (`branch_id`,`test_id`),
  ADD KEY `test_id` (`test_id`),
  ADD KEY `idx_branch_tests_branch` (`branch_id`),
  ADD KEY `idx_branch_tests_test` (`test_id`),
  ADD KEY `idx_branch_tests_available` (`is_available`);

--
-- Indexes for table `branch_services`
--
ALTER TABLE `branch_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_branch_service` (`branch_id`,`service_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `branch_technician_assoc`
--
ALTER TABLE `branch_technician_assoc`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_technician_unique` (`branch_id`,`technician_id`,`status`),
  ADD KEY `technician_id` (`technician_id`),
  ADD KEY `requested_by_user_id` (`requested_by_user_id`);

--
-- Indexes for table `districts`
--
ALTER TABLE `districts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `division_id` (`division_id`);

--
-- Indexes for table `divisions`
--
ALTER TABLE `divisions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `specialization_id` (`specialization_id`),
  ADD KEY `idx_is_verified` (`is_verified`),
  ADD KEY `idx_doctors_user` (`user_id`),
  ADD KEY `idx_doctors_specialization` (`specialization_id`),
  ADD KEY `idx_doctors_verified` (`is_verified`),
  ADD KEY `idx_doctors_spec_verified` (`specialization_id`,`is_verified`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_doctors_deleted_at` (`deleted_at`),
  ADD KEY `idx_doctors_deleted_by` (`deleted_by`);

--
-- Indexes for table `doctor_documents`
--
ALTER TABLE `doctor_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `doctor_user_id` (`doctor_user_id`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_doctor_documents_deleted_at` (`deleted_at`),
  ADD KEY `idx_doctor_documents_deleted_by` (`deleted_by`);

--
-- Indexes for table `doctor_schedules`
--
ALTER TABLE `doctor_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `doctor_id` (`doctor_id`,`branch_id`,`day_of_week`,`start_time`),
  ADD KEY `branch_id` (`branch_id`),
  ADD KEY `idx_schedules_doctor` (`doctor_id`),
  ADD KEY `idx_schedules_branch` (`branch_id`),
  ADD KEY `idx_schedules_day` (`day_of_week`),
  ADD KEY `idx_schedules_doctor_branch` (`doctor_id`,`branch_id`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_doctor_schedules_deleted_at` (`deleted_at`),
  ADD KEY `idx_doctor_schedules_deleted_by` (`deleted_by`);

--
-- Indexes for table `doctor_signatures`
--
ALTER TABLE `doctor_signatures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_doctor` (`doctor_id`);

--
-- Indexes for table `doctor_verification_history`
--
ALTER TABLE `doctor_verification_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `doctor_id` (`doctor_id`),
  ADD KEY `changed_by_admin_id` (`changed_by_admin_id`);

--
-- Indexes for table `driver_earnings`
--
ALTER TABLE `driver_earnings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_ride_id` (`ride_id`),
  ADD KEY `idx_driver` (`driver_id`),
  ADD KEY `idx_ride` (`ride_id`),
  ADD KEY `idx_date` (`earning_date`),
  ADD KEY `idx_driver_date` (`driver_id`,`earning_date`);

--
-- Indexes for table `hospitals`
--
ALTER TABLE `hospitals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `license_number` (`license_number`),
  ADD KEY `idx_hospital_name` (`name`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_hospitals_deleted_at` (`deleted_at`),
  ADD KEY `idx_hospitals_deleted_by` (`deleted_by`);
ALTER TABLE `hospitals` ADD FULLTEXT KEY `ft_hospitals_name` (`name`);

--
-- Indexes for table `hospital_branches`
--
ALTER TABLE `hospital_branches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hospital_id` (`hospital_id`),
  ADD KEY `upazila_id` (`upazila_id`),
  ADD KEY `idx_branches_hospital` (`hospital_id`),
  ADD KEY `idx_branches_status` (`status`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_hospital_branches_deleted_at` (`deleted_at`),
  ADD KEY `idx_hospital_branches_deleted_by` (`deleted_by`);

--
-- Indexes for table `hospital_doctor_assoc`
--
ALTER TABLE `hospital_doctor_assoc`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hospital_id` (`hospital_id`),
  ADD KEY `doctor_id` (`doctor_id`),
  ADD KEY `invited_by_admin_id` (`invited_by_admin_id`);

--
-- Indexes for table `hospital_services`
--
ALTER TABLE `hospital_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_service_name` (`service_name`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_invoice_number` (`invoice_number`),
  ADD KEY `idx_type` (`invoice_type`),
  ADD KEY `idx_patient` (`patient_user_id`),
  ADD KEY `idx_branch` (`branch_id`),
  ADD KEY `idx_status` (`payment_status`),
  ADD KEY `idx_date` (`invoice_date`),
  ADD KEY `generated_by` (`generated_by`),
  ADD KEY `deleted_by` (`deleted_by`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice` (`invoice_id`);

--
-- Indexes for table `lab_schedules`
--
ALTER TABLE `lab_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `branch_id` (`branch_id`),
  ADD KEY `lab_schedules_ibfk_2` (`test_type_id`),
  ADD KEY `idx_lab_schedules_branch_test` (`branch_id`,`test_type_id`),
  ADD KEY `idx_deleted_at` (`deleted_at`);

--
-- Indexes for table `lab_technicians`
--
ALTER TABLE `lab_technicians`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `idx_technicians_user` (`user_id`),
  ADD KEY `idx_technicians_status` (`status`),
  ADD KEY `idx_deleted_at` (`deleted_at`);

--
-- Indexes for table `lab_tests`
--
ALTER TABLE `lab_tests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `test_name` (`test_name`),
  ADD UNIQUE KEY `test_code` (`test_code`),
  ADD KEY `idx_lab_tests_deleted_at` (`deleted_at`),
  ADD KEY `idx_lab_tests_deleted_by` (`deleted_by`),
  ADD KEY `idx_lab_tests_category` (`category_id`);

--
-- Indexes for table `lab_test_categories`
--
ALTER TABLE `lab_test_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_category_name` (`category_name`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `deleted_by` (`deleted_by`);

--
-- Indexes for table `license_notifications`
--
ALTER TABLE `license_notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_notification` (`hospital_id`,`days_remaining`);

--
-- Indexes for table `medical_records`
--
ALTER TABLE `medical_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_type` (`record_type`),
  ADD KEY `idx_date` (`record_date`);

--
-- Indexes for table `medicines`
--
ALTER TABLE `medicines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_generic` (`generic_name`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_notifications_user` (`user_id`),
  ADD KEY `idx_notifications_read` (`is_read`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_deleted_at` (`deleted_at`);

--
-- Indexes for table `pharmacies`
--
ALTER TABLE `pharmacies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `license_number` (`license_number`),
  ADD UNIQUE KEY `unique_hospital_pharmacy` (`branch_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_type` (`pharmacy_type`);

--
-- Indexes for table `pharmacy_admins`
--
ALTER TABLE `pharmacy_admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_pharmacy_admin` (`pharmacy_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `pharmacy_applications`
--
ALTER TABLE `pharmacy_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `pharmacy_delivery_orders`
--
ALTER TABLE `pharmacy_delivery_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_pharmacy` (`pharmacy_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_order_number` (`order_number`);

--
-- Indexes for table `pharmacy_invoices`
--
ALTER TABLE `pharmacy_invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `idx_invoice_number` (`invoice_number`),
  ADD KEY `idx_pharmacy_date` (`pharmacy_id`,`created_at`),
  ADD KEY `idx_payment_status` (`payment_status`),
  ADD KEY `idx_pharmacy_created` (`pharmacy_id`,`created_at`);

--
-- Indexes for table `pharmacy_invoice_items`
--
ALTER TABLE `pharmacy_invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_invoice` (`invoice_id`),
  ADD KEY `idx_medicine` (`medicine_id`);

--
-- Indexes for table `pharmacy_orders`
--
ALTER TABLE `pharmacy_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pharmacy_id` (`pharmacy_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_pharmacy_status` (`pharmacy_id`,`status`);

--
-- Indexes for table `pharmacy_staff`
--
ALTER TABLE `pharmacy_staff`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pharmacy` (`pharmacy_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `pharmacy_stock`
--
ALTER TABLE `pharmacy_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_pharmacy_medicine_batch` (`pharmacy_id`,`medicine_id`,`batch_number`),
  ADD KEY `idx_pharmacy` (`pharmacy_id`),
  ADD KEY `idx_medicine` (`medicine_id`),
  ADD KEY `idx_expiry` (`expiry_date`),
  ADD KEY `idx_pharmacy_quantity` (`pharmacy_id`,`quantity`),
  ADD KEY `idx_pharmacy_reorder` (`pharmacy_id`,`quantity`,`reorder_level`);

--
-- Indexes for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_prescriptions_appointment` (`booking_id`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_prescriptions_deleted_at` (`deleted_at`),
  ADD KEY `idx_prescriptions_deleted_by` (`deleted_by`);

--
-- Indexes for table `prescription_admission_recommendations`
--
ALTER TABLE `prescription_admission_recommendations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_prescription` (`prescription_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `prescription_lab_tests`
--
ALTER TABLE `prescription_lab_tests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_prescription` (`prescription_id`),
  ADD KEY `idx_lab_test` (`lab_test_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `prescription_medicines`
--
ALTER TABLE `prescription_medicines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prescription_id` (`prescription_id`),
  ADD KEY `idx_prescription` (`prescription_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`rateable_id`,`rateable_type`),
  ADD KEY `idx_rateable` (`rateable_id`,`rateable_type`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_ratings_deleted_at` (`deleted_at`),
  ADD KEY `idx_ratings_deleted_by` (`deleted_by`);

--
-- Indexes for table `soft_delete_audit_trail`
--
ALTER TABLE `soft_delete_audit_trail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_table` (`table_name`),
  ADD KEY `idx_audit_record` (`record_id`),
  ADD KEY `idx_audit_user` (`deleted_by`),
  ADD KEY `idx_audit_date` (`deleted_at`),
  ADD KEY `idx_audit_fk` (`deleted_by`);

--
-- Indexes for table `specializations`
--
ALTER TABLE `specializations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `symptoms`
--
ALTER TABLE `symptoms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `symptom_name_en` (`symptom_name_en`);

--
-- Indexes for table `symptom_specialization_mapping`
--
ALTER TABLE `symptom_specialization_mapping`
  ADD PRIMARY KEY (`symptom_id`,`specialization_id`),
  ADD KEY `specialization_id` (`specialization_id`);

--
-- Indexes for table `technician_documents`
--
ALTER TABLE `technician_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `technician_user_id` (`technician_user_id`),
  ADD KEY `idx_deleted_at` (`deleted_at`);

--
-- Indexes for table `technician_specializations`
--
ALTER TABLE `technician_specializations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_tech_category` (`technician_id`,`category_id`),
  ADD KEY `idx_technician` (`technician_id`),
  ADD KEY `idx_category` (`category_id`);

--
-- Indexes for table `technician_verification_history`
--
ALTER TABLE `technician_verification_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_technician` (`technician_id`),
  ADD KEY `idx_admin` (`changed_by_admin_id`);

--
-- Indexes for table `upazilas`
--
ALTER TABLE `upazilas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `district_id` (`district_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_full_name` (`full_name`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_phone` (`phone`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_role_status` (`role`,`is_active`),
  ADD KEY `idx_deleted_at` (`deleted_at`),
  ADD KEY `idx_users_deleted_at` (`deleted_at`),
  ADD KEY `idx_users_deleted_by` (`deleted_by`),
  ADD KEY `idx_donor_search` (`is_donor`,`donor_availability`,`is_active`,`deleted_at`,`blood_group`,`district_id`);
ALTER TABLE `users` ADD FULLTEXT KEY `ft_users_name` (`full_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=246;

--
-- AUTO_INCREMENT for table `activity_log_actions`
--
ALTER TABLE `activity_log_actions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `activity_log_categories`
--
ALTER TABLE `activity_log_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `ambulances`
--
ALTER TABLE `ambulances`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `ambulance_drivers`
--
ALTER TABLE `ambulance_drivers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `ambulance_pricing`
--
ALTER TABLE `ambulance_pricing`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `ambulance_rides`
--
ALTER TABLE `ambulance_rides`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `beds`
--
ALTER TABLE `beds`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bed_admissions`
--
ALTER TABLE `bed_admissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bed_invoices`
--
ALTER TABLE `bed_invoices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `blood_bank_stock`
--
ALTER TABLE `blood_bank_stock`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `blood_donations`
--
ALTER TABLE `blood_donations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `blood_requests`
--
ALTER TABLE `blood_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `branch_admins`
--
ALTER TABLE `branch_admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `branch_availability`
--
ALTER TABLE `branch_availability`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `branch_lab_tests`
--
ALTER TABLE `branch_lab_tests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `branch_services`
--
ALTER TABLE `branch_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `branch_technician_assoc`
--
ALTER TABLE `branch_technician_assoc`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `districts`
--
ALTER TABLE `districts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `divisions`
--
ALTER TABLE `divisions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `doctor_documents`
--
ALTER TABLE `doctor_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `doctor_schedules`
--
ALTER TABLE `doctor_schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `doctor_signatures`
--
ALTER TABLE `doctor_signatures`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `doctor_verification_history`
--
ALTER TABLE `doctor_verification_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `driver_earnings`
--
ALTER TABLE `driver_earnings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `hospitals`
--
ALTER TABLE `hospitals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `hospital_branches`
--
ALTER TABLE `hospital_branches`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `hospital_doctor_assoc`
--
ALTER TABLE `hospital_doctor_assoc`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `hospital_services`
--
ALTER TABLE `hospital_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lab_schedules`
--
ALTER TABLE `lab_schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `lab_technicians`
--
ALTER TABLE `lab_technicians`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `lab_tests`
--
ALTER TABLE `lab_tests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=201;

--
-- AUTO_INCREMENT for table `lab_test_categories`
--
ALTER TABLE `lab_test_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `license_notifications`
--
ALTER TABLE `license_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `medical_records`
--
ALTER TABLE `medical_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `medicines`
--
ALTER TABLE `medicines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `pharmacies`
--
ALTER TABLE `pharmacies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pharmacy_admins`
--
ALTER TABLE `pharmacy_admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pharmacy_applications`
--
ALTER TABLE `pharmacy_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pharmacy_delivery_orders`
--
ALTER TABLE `pharmacy_delivery_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pharmacy_invoices`
--
ALTER TABLE `pharmacy_invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pharmacy_invoice_items`
--
ALTER TABLE `pharmacy_invoice_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pharmacy_orders`
--
ALTER TABLE `pharmacy_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pharmacy_staff`
--
ALTER TABLE `pharmacy_staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pharmacy_stock`
--
ALTER TABLE `pharmacy_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prescriptions`
--
ALTER TABLE `prescriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `prescription_admission_recommendations`
--
ALTER TABLE `prescription_admission_recommendations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prescription_lab_tests`
--
ALTER TABLE `prescription_lab_tests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prescription_medicines`
--
ALTER TABLE `prescription_medicines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `soft_delete_audit_trail`
--
ALTER TABLE `soft_delete_audit_trail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `specializations`
--
ALTER TABLE `specializations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `symptoms`
--
ALTER TABLE `symptoms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=719;

--
-- AUTO_INCREMENT for table `technician_documents`
--
ALTER TABLE `technician_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `technician_specializations`
--
ALTER TABLE `technician_specializations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `technician_verification_history`
--
ALTER TABLE `technician_verification_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `upazilas`
--
ALTER TABLE `upazilas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=495;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `activity_logs_ibfk_2` FOREIGN KEY (`action_id`) REFERENCES `activity_log_actions` (`id`),
  ADD CONSTRAINT `fk_activity_logs_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `activity_log_actions`
--
ALTER TABLE `activity_log_actions`
  ADD CONSTRAINT `activity_log_actions_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `activity_log_categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_activity_log_actions_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `activity_log_categories`
--
ALTER TABLE `activity_log_categories`
  ADD CONSTRAINT `fk_activity_log_categories_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ambulances`
--
ALTER TABLE `ambulances`
  ADD CONSTRAINT `ambulances_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ambulance_drivers`
--
ALTER TABLE `ambulance_drivers`
  ADD CONSTRAINT `ambulance_drivers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ambulance_drivers_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ambulance_drivers_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ambulance_rides`
--
ALTER TABLE `ambulance_rides`
  ADD CONSTRAINT `ambulance_rides_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ambulance_rides_ibfk_2` FOREIGN KEY (`driver_id`) REFERENCES `ambulance_drivers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ambulance_rides_ibfk_3` FOREIGN KEY (`patient_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ambulance_rides_ibfk_4` FOREIGN KEY (`destination_hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ambulance_rides_ibfk_5` FOREIGN KEY (`destination_branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `beds`
--
ALTER TABLE `beds`
  ADD CONSTRAINT `beds_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bed_admissions`
--
ALTER TABLE `bed_admissions`
  ADD CONSTRAINT `bed_admissions_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bed_admissions_ibfk_2` FOREIGN KEY (`bed_id`) REFERENCES `beds` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bed_admissions_ibfk_3` FOREIGN KEY (`patient_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bed_admissions_ibfk_4` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bed_admissions_ibfk_5` FOREIGN KEY (`admission_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bed_admissions_ibfk_6` FOREIGN KEY (`discharge_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bed_invoices`
--
ALTER TABLE `bed_invoices`
  ADD CONSTRAINT `bed_invoices_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`);

--
-- Constraints for table `blood_bank_stock`
--
ALTER TABLE `blood_bank_stock`
  ADD CONSTRAINT `blood_bank_stock_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `blood_bank_stock_ibfk_2` FOREIGN KEY (`last_updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blood_donations`
--
ALTER TABLE `blood_donations`
  ADD CONSTRAINT `blood_donations_ibfk_1` FOREIGN KEY (`donor_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `blood_donations_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `blood_donations_ibfk_3` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blood_requests`
--
ALTER TABLE `blood_requests`
  ADD CONSTRAINT `blood_requests_ibfk_1` FOREIGN KEY (`requester_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `blood_requests_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `blood_requests_ibfk_3` FOREIGN KEY (`division_id`) REFERENCES `divisions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `blood_requests_ibfk_4` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`ambulance_id`) REFERENCES `ambulances` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_ibfk_4` FOREIGN KEY (`bed_id`) REFERENCES `beds` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_ibfk_5` FOREIGN KEY (`doctor_schedule_id`) REFERENCES `doctor_schedules` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_ibfk_6` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_booking_assigned_technician` FOREIGN KEY (`assigned_technician_id`) REFERENCES `lab_technicians` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `branch_admins`
--
ALTER TABLE `branch_admins`
  ADD CONSTRAINT `branch_admins_deleted_by_fk` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `branch_admins_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `branch_admins_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `branch_availability`
--
ALTER TABLE `branch_availability`
  ADD CONSTRAINT `branch_availability_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `branch_lab_tests`
--
ALTER TABLE `branch_lab_tests`
  ADD CONSTRAINT `branch_lab_tests_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `branch_lab_tests_ibfk_2` FOREIGN KEY (`test_id`) REFERENCES `lab_tests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `branch_services`
--
ALTER TABLE `branch_services`
  ADD CONSTRAINT `branch_services_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `branch_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `hospital_services` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `branch_technician_assoc`
--
ALTER TABLE `branch_technician_assoc`
  ADD CONSTRAINT `branch_technician_assoc_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `branch_technician_assoc_ibfk_2` FOREIGN KEY (`technician_id`) REFERENCES `lab_technicians` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `branch_technician_assoc_ibfk_3` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `districts`
--
ALTER TABLE `districts`
  ADD CONSTRAINT `districts_ibfk_1` FOREIGN KEY (`division_id`) REFERENCES `divisions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctors`
--
ALTER TABLE `doctors`
  ADD CONSTRAINT `doctors_deleted_by_fk` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `doctors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctors_ibfk_2` FOREIGN KEY (`specialization_id`) REFERENCES `specializations` (`id`);

--
-- Constraints for table `doctor_documents`
--
ALTER TABLE `doctor_documents`
  ADD CONSTRAINT `doctor_documents_deleted_by_fk` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `doctor_documents_ibfk_1` FOREIGN KEY (`doctor_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_schedules`
--
ALTER TABLE `doctor_schedules`
  ADD CONSTRAINT `doctor_schedules_deleted_by_fk` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `doctor_schedules_ibfk_1` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctor_schedules_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_signatures`
--
ALTER TABLE `doctor_signatures`
  ADD CONSTRAINT `doctor_signatures_ibfk_1` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_verification_history`
--
ALTER TABLE `doctor_verification_history`
  ADD CONSTRAINT `doctor_verification_history_ibfk_1` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctor_verification_history_ibfk_2` FOREIGN KEY (`changed_by_admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `driver_earnings`
--
ALTER TABLE `driver_earnings`
  ADD CONSTRAINT `driver_earnings_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `ambulance_drivers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `driver_earnings_ibfk_2` FOREIGN KEY (`ride_id`) REFERENCES `ambulance_rides` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `hospitals`
--
ALTER TABLE `hospitals`
  ADD CONSTRAINT `hospitals_deleted_by_fk` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `hospital_branches`
--
ALTER TABLE `hospital_branches`
  ADD CONSTRAINT `hospital_branches_deleted_by_fk` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `hospital_branches_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `hospital_branches_ibfk_2` FOREIGN KEY (`upazila_id`) REFERENCES `upazilas` (`id`);

--
-- Constraints for table `hospital_doctor_assoc`
--
ALTER TABLE `hospital_doctor_assoc`
  ADD CONSTRAINT `hospital_doctor_assoc_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `hospital_doctor_assoc_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `hospital_doctor_assoc_ibfk_3` FOREIGN KEY (`invited_by_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`patient_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoices_ibfk_3` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `invoices_ibfk_4` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lab_schedules`
--
ALTER TABLE `lab_schedules`
  ADD CONSTRAINT `lab_schedules_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lab_schedules_ibfk_2` FOREIGN KEY (`test_type_id`) REFERENCES `lab_tests` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `lab_technicians`
--
ALTER TABLE `lab_technicians`
  ADD CONSTRAINT `lab_technicians_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lab_test_categories`
--
ALTER TABLE `lab_test_categories`
  ADD CONSTRAINT `lab_test_categories_ibfk_1` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `prescription_admission_recommendations`
--
ALTER TABLE `prescription_admission_recommendations`
  ADD CONSTRAINT `prescription_admission_recommendations_ibfk_1` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `prescription_admission_recommendations_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `prescription_lab_tests`
--
ALTER TABLE `prescription_lab_tests`
  ADD CONSTRAINT `prescription_lab_tests_ibfk_1` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `prescription_lab_tests_ibfk_2` FOREIGN KEY (`lab_test_id`) REFERENCES `lab_tests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `prescription_lab_tests_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `prescription_medicines`
--
ALTER TABLE `prescription_medicines`
  ADD CONSTRAINT `prescription_medicines_ibfk_1` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `symptom_specialization_mapping`
--
ALTER TABLE `symptom_specialization_mapping`
  ADD CONSTRAINT `symptom_specialization_mapping_ibfk_1` FOREIGN KEY (`symptom_id`) REFERENCES `symptoms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `symptom_specialization_mapping_ibfk_2` FOREIGN KEY (`specialization_id`) REFERENCES `specializations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `technician_documents`
--
ALTER TABLE `technician_documents`
  ADD CONSTRAINT `technician_documents_ibfk_1` FOREIGN KEY (`technician_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `technician_specializations`
--
ALTER TABLE `technician_specializations`
  ADD CONSTRAINT `technician_specializations_ibfk_1` FOREIGN KEY (`technician_id`) REFERENCES `lab_technicians` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `technician_specializations_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `lab_test_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `technician_verification_history`
--
ALTER TABLE `technician_verification_history`
  ADD CONSTRAINT `technician_verification_history_ibfk_1` FOREIGN KEY (`technician_id`) REFERENCES `lab_technicians` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `technician_verification_history_ibfk_2` FOREIGN KEY (`changed_by_admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `upazilas`
--
ALTER TABLE `upazilas`
  ADD CONSTRAINT `upazilas_ibfk_1` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_deleted_by_fk` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
