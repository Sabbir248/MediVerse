-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 22, 2026 at 07:56 AM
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
-- Table structure for table `ambulances`
--

CREATE TABLE `ambulances` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `vehicle_number` varchar(50) NOT NULL,
  `driver_phone` varchar(20) DEFAULT NULL,
  `status` enum('Available','On-Duty') DEFAULT 'Available',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ambulances`
--

INSERT INTO `ambulances` (`id`, `branch_id`, `vehicle_number`, `driver_phone`, `status`, `updated_at`) VALUES
(1, 1, 'DM-CHA-11-1234', '01711000001', 'Available', '2026-01-20 06:09:41'),
(2, 1, 'DM-CHA-11-1235', '01711000002', 'On-Duty', '2026-01-20 06:09:41'),
(3, 2, 'DH-GA-22-5678', '01822000001', 'Available', '2026-01-20 06:09:41'),
(4, 2, 'DH-GA-22-5679', '01822000002', 'Available', '2026-01-20 06:09:41'),
(5, 3, 'CTG-KHA-33-9012', '01933000001', 'Available', '2026-01-20 06:09:41');

-- --------------------------------------------------------

--
-- Table structure for table `ambulance_bookings`
--

CREATE TABLE `ambulance_bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `ambulance_id` int(10) UNSIGNED DEFAULT NULL,
  `patient_name` varchar(255) NOT NULL,
  `patient_phone` varchar(20) NOT NULL,
  `pickup_location` text NOT NULL,
  `destination` text DEFAULT NULL,
  `status` enum('Pending','Confirmed','On The Way','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ambulance_bookings`
--

INSERT INTO `ambulance_bookings` (`id`, `patient_id`, `branch_id`, `ambulance_id`, `patient_name`, `patient_phone`, `pickup_location`, `destination`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 2, NULL, 'Nazmul Patient', '01711111101', 'Bashundhara Gate', 'Square Hospital', 'Pending', '2026-01-20 06:09:41', '2026-01-20 06:09:41'),
(2, 2, 2, 3, 'Salma Patient', '01822222202', 'Mirpur 10', 'Square Hospital, Panthapath', 'Confirmed', '2026-01-20 06:09:41', '2026-01-20 06:09:41'),
(3, 3, 1, 2, 'Kamal Patient', '01933333303', 'Motijheel', 'Dhaka Medical College', 'On The Way', '2026-01-20 06:09:41', '2026-01-20 06:09:41'),
(4, 4, 3, NULL, 'Jamila Patient', '01644444404', 'Evercare Hospital', 'Home, Nikunja', 'Completed', '2026-01-20 06:09:41', '2026-01-20 06:09:41'),
(5, 5, 2, NULL, 'Rahim Patient', '01555555505', 'Dhanmondi 32', 'Labaid Hospital', 'Cancelled', '2026-01-20 06:09:41', '2026-01-20 06:09:41');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `doctor_schedule_id` int(10) UNSIGNED NOT NULL,
  `appointment_date` date NOT NULL,
  `serial_number` int(11) NOT NULL,
  `status` enum('Scheduled','Completed','Cancelled','Pending') DEFAULT 'Scheduled',
  `consultation_type` enum('In-Person','Online') DEFAULT 'In-Person',
  `final_cost` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `patient_id`, `doctor_schedule_id`, `appointment_date`, `serial_number`, `status`, `consultation_type`, `final_cost`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-01-20', 1, 'Scheduled', 'In-Person', NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(2, 2, 1, '2026-01-19', 1, 'Completed', 'In-Person', NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `log_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bed_bookings`
--

CREATE TABLE `bed_bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `bed_type` enum('Cabin','ICU','CCU','Ward') NOT NULL,
  `bed_id` int(10) UNSIGNED DEFAULT NULL,
  `patient_name` varchar(255) NOT NULL,
  `patient_phone` varchar(20) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('Pending','Confirmed','Rejected') NOT NULL DEFAULT 'Pending',
  `release_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blood_stock`
--

CREATE TABLE `blood_stock` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `blood_group` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
  `quantity_in_bags` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `branch_admins`
--

CREATE TABLE `branch_admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `role` enum('SuperHospitalAdmin','SubHospitalAdmin','LabAdmin') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `branch_admins`
--

INSERT INTO `branch_admins` (`id`, `branch_id`, `user_id`, `role`, `created_at`) VALUES
(1, 1, 5, 'SuperHospitalAdmin', '2026-01-20 06:05:21'),
(2, 2, 6, 'SubHospitalAdmin', '2026-01-20 06:05:21'),
(3, 1, 7, 'LabAdmin', '2026-01-20 06:05:21');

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
(1, 1, 1, 500.00, 1, '2026-01-20 17:41:15');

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
(1, 1, 1, '2026-01-20', NULL, 'Active', 9, '2026-01-20 06:05:21', '2026-01-20 06:05:21');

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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`id`, `user_id`, `specialization_id`, `qualifications`, `is_verified`, `application_date`, `created_at`, `updated_at`) VALUES
(1, 3, 1, 'MBBS, FCPS', 'Verified', '2026-01-20 06:05:21', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(2, 4, 6, 'MBBS, DDV', 'Pending', '2026-01-20 06:05:21', '2026-01-20 06:05:21', '2026-01-20 06:05:21');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_documents`
--

CREATE TABLE `doctor_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `doctor_user_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `document_name` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctor_schedules`
--

INSERT INTO `doctor_schedules` (`id`, `doctor_id`, `branch_id`, `day_of_week`, `start_time`, `end_time`, `consultation_fee`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Sunday', '18:00:00', '21:00:00', 1200.00, '2026-01-20 06:05:21', '2026-01-20 06:05:21');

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

-- --------------------------------------------------------

--
-- Table structure for table `hospitals`
--

CREATE TABLE `hospitals` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `hospital_type` enum('Government','Private') NOT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `license_number` varchar(50) DEFAULT NULL,
  `license_expiry_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hospitals`
--

INSERT INTO `hospitals` (`id`, `name`, `hospital_type`, `status`, `license_number`, `license_expiry_date`, `created_at`, `updated_at`) VALUES
(1, 'Square Hospitals Ltd.', 'Private', 'Active', 'SQL-001', NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(2, 'Dhaka Medical College', 'Government', 'Active', 'DMCH-001', NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21');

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
  `hotline` varchar(50) DEFAULT NULL,
  `is_main_branch` tinyint(1) DEFAULT 0,
  `status` enum('Active','Inactive','Pending','Rejected') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hospital_branches`
--

INSERT INTO `hospital_branches` (`id`, `hospital_id`, `branch_name`, `upazila_id`, `address`, `hotline`, `is_main_branch`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Dhanmondi Branch', 2, 'Panthapath, Dhaka', NULL, 1, 'Active', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(2, 1, 'Gulshan Branch', 1, 'Gulshan 2, Dhaka', NULL, 0, 'Active', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(3, 2, 'Main Campus', 1, 'Ramna, Dhaka', NULL, 1, 'Active', '2026-01-20 06:05:21', '2026-01-20 06:05:21');

-- --------------------------------------------------------

--
-- Table structure for table `hospital_doctor_assoc`
--

CREATE TABLE `hospital_doctor_assoc` (
  `id` int(10) UNSIGNED NOT NULL,
  `hospital_id` int(10) UNSIGNED NOT NULL,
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

INSERT INTO `hospital_doctor_assoc` (`id`, `hospital_id`, `doctor_id`, `joining_date`, `leaving_date`, `status`, `invited_by_admin_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-01-20', NULL, 'Active', 5, '2026-01-20 06:05:21', '2026-01-20 06:05:21');

-- --------------------------------------------------------

--
-- Table structure for table `lab_appointments`
--

CREATE TABLE `lab_appointments` (
  `id` int(10) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `test_id` int(10) UNSIGNED NOT NULL,
  `schedule_id` int(10) UNSIGNED NOT NULL,
  `appointment_date` date NOT NULL,
  `serial_number` int(11) NOT NULL,
  `status` enum('Pending','Confirmed','Completed','Cancelled','Report_Ready') NOT NULL DEFAULT 'Pending',
  `report_file_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lab_appointments`
--

INSERT INTO `lab_appointments` (`id`, `patient_id`, `test_id`, `schedule_id`, `appointment_date`, `serial_number`, `status`, `report_file_path`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, '2026-01-20', 1, 'Confirmed', NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(2, 10, 1, 1, '2026-01-25', 0, 'Pending', NULL, '2026-01-22 05:26:22', '2026-01-22 05:26:22'),
(3, 10, 1, 1, '2026-01-25', 0, 'Pending', NULL, '2026-01-22 05:27:12', '2026-01-22 05:27:12'),
(4, 10, 1, 1, '2026-02-01', 0, 'Pending', NULL, '2026-01-22 05:34:37', '2026-01-22 05:34:37');

-- --------------------------------------------------------

--
-- Table structure for table `lab_schedules`
--

CREATE TABLE `lab_schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `day_of_week` enum('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `patient_capacity` int(11) NOT NULL DEFAULT 10
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lab_schedules`
--

INSERT INTO `lab_schedules` (`id`, `branch_id`, `day_of_week`, `start_time`, `end_time`, `patient_capacity`) VALUES
(1, 1, 'Sunday', '09:00:00', '17:00:00', 50);

-- --------------------------------------------------------

--
-- Table structure for table `lab_technicians`
--

CREATE TABLE `lab_technicians` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `qualifications` text NOT NULL,
  `status` enum('Verified','Pending','Rejected','Inactive') NOT NULL DEFAULT 'Pending',
  `application_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lab_technicians`
--

INSERT INTO `lab_technicians` (`id`, `user_id`, `qualifications`, `status`, `application_date`) VALUES
(1, 9, 'B.Sc in Pathology', 'Verified', '2026-01-20 06:05:21');

-- --------------------------------------------------------

--
-- Table structure for table `lab_tests`
--

CREATE TABLE `lab_tests` (
  `id` int(10) UNSIGNED NOT NULL,
  `test_name` varchar(255) NOT NULL,
  `test_code` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lab_tests`
--

INSERT INTO `lab_tests` (`id`, `test_name`, `test_code`, `price`) VALUES
(1, 'Complete Blood Count (CBC)', 'L-001', 500.00),
(2, 'Fasting Blood Sugar (FBS)', 'L-002', 250.00),
(3, 'Lipid Profile', 'L-003', 1200.00),
(4, 'Urine R/E', 'L-004', 200.00);

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `staff_id` int(10) UNSIGNED NOT NULL,
  `leave_type` varchar(50) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `approved_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `medical_records`
--

CREATE TABLE `medical_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `record_type` varchar(100) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `record_date` date DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `medicines`
--

CREATE TABLE `medicines` (
  `id` int(10) UNSIGNED NOT NULL,
  `brand_name` varchar(255) NOT NULL,
  `generic_name` varchar(255) DEFAULT NULL,
  `manufacturer` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `medicine_sales`
--

CREATE TABLE `medicine_sales` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `prescription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `patient_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `sale_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `medicine_sale_items`
--

CREATE TABLE `medicine_sale_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `stock_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(11) NOT NULL,
  `price_per_unit` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pharmacy_stock`
--

CREATE TABLE `pharmacy_stock` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `medicine_id` int(10) UNSIGNED NOT NULL,
  `batch_number` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL,
  `sale_price` decimal(10,2) NOT NULL,
  `expiry_date` date NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `prescriptions`
--

CREATE TABLE `prescriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `appointment_id` bigint(20) UNSIGNED NOT NULL,
  `diagnosis` text DEFAULT NULL,
  `advice` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `prescriptions`
--

INSERT INTO `prescriptions` (`id`, `appointment_id`, `diagnosis`, `advice`, `created_at`, `updated_at`) VALUES
(1, 2, 'Seasonal Flu', NULL, '2026-01-20 06:05:21', '2026-01-20 06:05:21');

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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(8, 'ENT', 'ইএনটি');

-- --------------------------------------------------------

--
-- Table structure for table `staff_attendance`
--

CREATE TABLE `staff_attendance` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `staff_id` int(10) UNSIGNED NOT NULL,
  `check_in_time` datetime NOT NULL,
  `check_out_time` datetime DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_details`
--

CREATE TABLE `staff_details` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `designation` varchar(100) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `joining_date` date NOT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(8, 'Dizziness', 'মাথা ঘোরা');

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
(2, 1),
(3, 2),
(6, 7),
(7, 6),
(8, 2);

-- --------------------------------------------------------

--
-- Table structure for table `technician_documents`
--

CREATE TABLE `technician_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `technician_user_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `document_name` varchar(255) DEFAULT NULL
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
  `role` enum('Patient','Doctor','SuperHospitalAdmin','SubHospitalAdmin','LabAdmin','SystemAdmin','Staff','Technician') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `profile_image` varchar(255) DEFAULT NULL,
  `is_donor` tinyint(1) NOT NULL DEFAULT 0,
  `last_donation_date` date DEFAULT NULL,
  `donor_availability` enum('Available','Unavailable') NOT NULL DEFAULT 'Unavailable',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `date_of_birth`, `blood_group`, `role`, `is_active`, `profile_image`, `is_donor`, `last_donation_date`, `donor_availability`, `created_at`, `updated_at`) VALUES
(1, 'Nazmul Patient', 'nazmul@patient.com', '01711111101', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Patient', 1, NULL, 0, NULL, 'Unavailable', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(2, 'Salma Patient', 'salma@patient.com', '01822222202', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Patient', 1, NULL, 0, NULL, 'Unavailable', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(3, 'Dr. Badrul Alam', 'badrul@doctor.com', '01700000001', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Doctor', 1, NULL, 0, NULL, 'Unavailable', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(4, 'Dr. Farida Yasmin', 'farida@doctor.com', '01800000002', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Doctor', 1, NULL, 0, NULL, 'Unavailable', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(5, 'Anis Super Admin', 'anis@super.com', '01900000001', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'SuperHospitalAdmin', 1, NULL, 0, NULL, 'Unavailable', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(6, 'Kabir Sub Admin', 'kabir@sub.com', '01900000002', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'SubHospitalAdmin', 1, NULL, 0, NULL, 'Unavailable', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(7, 'Mina Lab Admin', 'mina@lab.com', '01900000003', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'LabAdmin', 1, NULL, 0, NULL, 'Unavailable', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(8, 'System Admin', 'sysadmin@mediverse.com', '01500000000', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'SystemAdmin', 1, NULL, 0, NULL, 'Unavailable', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(9, 'Raju Technician', 'raju@tech.com', '01600000001', '$2y$10$E.A.s4d5c6g7h8i9j0k.l.m2n3o4p5q6r7s8t9u0v', NULL, NULL, 'Technician', 1, NULL, 0, NULL, 'Unavailable', '2026-01-20 06:05:21', '2026-01-20 06:05:21'),
(10, 'Md. Sabbir Rahman Samir', 'sabbirrahman0084@gmail.com', '01625896097', '$2y$10$s3SXd8wNO2Vw.J3MJovjbOQnNnHWiVVwtJmKYpo7.r0XOl/QdcjUG', NULL, 'B+', 'Patient', 1, NULL, 1, NULL, 'Available', '2026-01-20 06:07:57', '2026-01-20 06:17:31');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_hospital_details`
-- (See below for the actual view)
--
CREATE TABLE `v_hospital_details` (
`hospital_id` int(10) unsigned
,`hospital_name` varchar(150)
,`hospital_type` enum('Government','Private')
,`branch_name` varchar(150)
,`address` text
,`hotline` varchar(50)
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
-- Structure for view `v_hospital_details`
--
DROP TABLE IF EXISTS `v_hospital_details`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_hospital_details`  AS SELECT `h`.`id` AS `hospital_id`, `h`.`name` AS `hospital_name`, `h`.`hospital_type` AS `hospital_type`, `hb`.`branch_name` AS `branch_name`, `hb`.`address` AS `address`, `hb`.`hotline` AS `hotline`, `dist`.`name` AS `district_name`, `dvs`.`name` AS `division_name`, avg(`r`.`rating`) AS `avg_rating`, count(distinct `r`.`id`) AS `total_reviews` FROM (((((`hospitals` `h` left join `hospital_branches` `hb` on(`h`.`id` = `hb`.`hospital_id` and `hb`.`is_main_branch` = 1)) left join `upazilas` `u` on(`hb`.`upazila_id` = `u`.`id`)) left join `districts` `dist` on(`u`.`district_id` = `dist`.`id`)) left join `divisions` `dvs` on(`dist`.`division_id` = `dvs`.`id`)) left join `ratings` `r` on(`h`.`id` = `r`.`rateable_id` and `r`.`rateable_type` = 'Hospital')) GROUP BY `h`.`id` ;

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
-- Indexes for table `ambulances`
--
ALTER TABLE `ambulances`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vehicle_number` (`vehicle_number`),
  ADD KEY `branch_id` (`branch_id`);

--
-- Indexes for table `ambulance_bookings`
--
ALTER TABLE `ambulance_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `branch_id` (`branch_id`),
  ADD KEY `ambulance_id` (`ambulance_id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `doctor_schedule_id` (`doctor_schedule_id`),
  ADD KEY `idx_appointment_date` (`appointment_date`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `beds`
--
ALTER TABLE `beds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_id` (`branch_id`,`bed_number`),
  ADD KEY `idx_bed_type_status` (`bed_type`,`status`);

--
-- Indexes for table `bed_bookings`
--
ALTER TABLE `bed_bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `branch_id` (`branch_id`),
  ADD KEY `bed_id` (`bed_id`);

--
-- Indexes for table `blood_stock`
--
ALTER TABLE `blood_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_id` (`branch_id`,`blood_group`);

--
-- Indexes for table `branch_admins`
--
ALTER TABLE `branch_admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_user_unique` (`branch_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `branch_lab_tests`
--
ALTER TABLE `branch_lab_tests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_test_unique` (`branch_id`,`test_id`),
  ADD KEY `test_id` (`test_id`);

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
  ADD KEY `idx_is_verified` (`is_verified`);

--
-- Indexes for table `doctor_documents`
--
ALTER TABLE `doctor_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `doctor_user_id` (`doctor_user_id`);

--
-- Indexes for table `doctor_schedules`
--
ALTER TABLE `doctor_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `doctor_id` (`doctor_id`,`branch_id`,`day_of_week`,`start_time`),
  ADD KEY `branch_id` (`branch_id`);

--
-- Indexes for table `doctor_verification_history`
--
ALTER TABLE `doctor_verification_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `doctor_id` (`doctor_id`),
  ADD KEY `changed_by_admin_id` (`changed_by_admin_id`);

--
-- Indexes for table `hospitals`
--
ALTER TABLE `hospitals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `license_number` (`license_number`),
  ADD KEY `idx_hospital_name` (`name`);

--
-- Indexes for table `hospital_branches`
--
ALTER TABLE `hospital_branches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hospital_id` (`hospital_id`),
  ADD KEY `upazila_id` (`upazila_id`);

--
-- Indexes for table `hospital_doctor_assoc`
--
ALTER TABLE `hospital_doctor_assoc`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hospital_id` (`hospital_id`),
  ADD KEY `doctor_id` (`doctor_id`),
  ADD KEY `invited_by_admin_id` (`invited_by_admin_id`);

--
-- Indexes for table `lab_appointments`
--
ALTER TABLE `lab_appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `test_id` (`test_id`),
  ADD KEY `schedule_id` (`schedule_id`);

--
-- Indexes for table `lab_schedules`
--
ALTER TABLE `lab_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `branch_id` (`branch_id`);

--
-- Indexes for table `lab_technicians`
--
ALTER TABLE `lab_technicians`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `lab_tests`
--
ALTER TABLE `lab_tests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `test_name` (`test_name`),
  ADD UNIQUE KEY `test_code` (`test_code`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `medical_records`
--
ALTER TABLE `medical_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `medicines`
--
ALTER TABLE `medicines`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `medicine_sales`
--
ALTER TABLE `medicine_sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prescription_id` (`prescription_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `branch_id` (`branch_id`);

--
-- Indexes for table `medicine_sale_items`
--
ALTER TABLE `medicine_sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `stock_id` (`stock_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `pharmacy_stock`
--
ALTER TABLE `pharmacy_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_id` (`branch_id`,`medicine_id`,`batch_number`),
  ADD KEY `medicine_id` (`medicine_id`);

--
-- Indexes for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `appointment_id` (`appointment_id`);

--
-- Indexes for table `prescription_medicines`
--
ALTER TABLE `prescription_medicines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prescription_id` (`prescription_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`rateable_id`,`rateable_type`),
  ADD KEY `idx_rateable` (`rateable_id`,`rateable_type`);

--
-- Indexes for table `specializations`
--
ALTER TABLE `specializations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `staff_details`
--
ALTER TABLE `staff_details`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `branch_id` (`branch_id`);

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
  ADD KEY `technician_user_id` (`technician_user_id`);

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
  ADD KEY `idx_full_name` (`full_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ambulances`
--
ALTER TABLE `ambulances`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `ambulance_bookings`
--
ALTER TABLE `ambulance_bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `beds`
--
ALTER TABLE `beds`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bed_bookings`
--
ALTER TABLE `bed_bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blood_stock`
--
ALTER TABLE `blood_stock`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `branch_admins`
--
ALTER TABLE `branch_admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `branch_lab_tests`
--
ALTER TABLE `branch_lab_tests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `branch_technician_assoc`
--
ALTER TABLE `branch_technician_assoc`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `doctor_documents`
--
ALTER TABLE `doctor_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `doctor_schedules`
--
ALTER TABLE `doctor_schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `doctor_verification_history`
--
ALTER TABLE `doctor_verification_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hospitals`
--
ALTER TABLE `hospitals`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `hospital_branches`
--
ALTER TABLE `hospital_branches`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `hospital_doctor_assoc`
--
ALTER TABLE `hospital_doctor_assoc`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lab_appointments`
--
ALTER TABLE `lab_appointments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `lab_schedules`
--
ALTER TABLE `lab_schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lab_technicians`
--
ALTER TABLE `lab_technicians`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lab_tests`
--
ALTER TABLE `lab_tests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `medical_records`
--
ALTER TABLE `medical_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `medicines`
--
ALTER TABLE `medicines`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `medicine_sales`
--
ALTER TABLE `medicine_sales`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `medicine_sale_items`
--
ALTER TABLE `medicine_sale_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pharmacy_stock`
--
ALTER TABLE `pharmacy_stock`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prescriptions`
--
ALTER TABLE `prescriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `prescription_medicines`
--
ALTER TABLE `prescription_medicines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `specializations`
--
ALTER TABLE `specializations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff_details`
--
ALTER TABLE `staff_details`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `symptoms`
--
ALTER TABLE `symptoms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `technician_documents`
--
ALTER TABLE `technician_documents`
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
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ambulances`
--
ALTER TABLE `ambulances`
  ADD CONSTRAINT `ambulances_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ambulance_bookings`
--
ALTER TABLE `ambulance_bookings`
  ADD CONSTRAINT `ambulance_bookings_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ambulance_bookings_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ambulance_bookings_ibfk_3` FOREIGN KEY (`ambulance_id`) REFERENCES `ambulances` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`doctor_schedule_id`) REFERENCES `doctor_schedules` (`id`);

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `beds`
--
ALTER TABLE `beds`
  ADD CONSTRAINT `beds_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bed_bookings`
--
ALTER TABLE `bed_bookings`
  ADD CONSTRAINT `bed_bookings_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bed_bookings_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bed_bookings_ibfk_3` FOREIGN KEY (`bed_id`) REFERENCES `beds` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blood_stock`
--
ALTER TABLE `blood_stock`
  ADD CONSTRAINT `blood_stock_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `branch_admins`
--
ALTER TABLE `branch_admins`
  ADD CONSTRAINT `branch_admins_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `branch_admins_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `branch_lab_tests`
--
ALTER TABLE `branch_lab_tests`
  ADD CONSTRAINT `branch_lab_tests_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `branch_lab_tests_ibfk_2` FOREIGN KEY (`test_id`) REFERENCES `lab_tests` (`id`) ON DELETE CASCADE;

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
  ADD CONSTRAINT `doctors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctors_ibfk_2` FOREIGN KEY (`specialization_id`) REFERENCES `specializations` (`id`);

--
-- Constraints for table `doctor_documents`
--
ALTER TABLE `doctor_documents`
  ADD CONSTRAINT `doctor_documents_ibfk_1` FOREIGN KEY (`doctor_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_schedules`
--
ALTER TABLE `doctor_schedules`
  ADD CONSTRAINT `doctor_schedules_ibfk_1` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctor_schedules_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_verification_history`
--
ALTER TABLE `doctor_verification_history`
  ADD CONSTRAINT `doctor_verification_history_ibfk_1` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctor_verification_history_ibfk_2` FOREIGN KEY (`changed_by_admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `hospital_branches`
--
ALTER TABLE `hospital_branches`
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
-- Constraints for table `lab_appointments`
--
ALTER TABLE `lab_appointments`
  ADD CONSTRAINT `lab_appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lab_appointments_ibfk_2` FOREIGN KEY (`test_id`) REFERENCES `lab_tests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lab_appointments_ibfk_3` FOREIGN KEY (`schedule_id`) REFERENCES `lab_schedules` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lab_schedules`
--
ALTER TABLE `lab_schedules`
  ADD CONSTRAINT `lab_schedules_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lab_technicians`
--
ALTER TABLE `lab_technicians`
  ADD CONSTRAINT `lab_technicians_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `leave_requests_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff_details` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_requests_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `medical_records`
--
ALTER TABLE `medical_records`
  ADD CONSTRAINT `medical_records_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `medicine_sales`
--
ALTER TABLE `medicine_sales`
  ADD CONSTRAINT `medicine_sales_ibfk_1` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`),
  ADD CONSTRAINT `medicine_sales_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `medicine_sales_ibfk_3` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`);

--
-- Constraints for table `medicine_sale_items`
--
ALTER TABLE `medicine_sale_items`
  ADD CONSTRAINT `medicine_sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `medicine_sales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medicine_sale_items_ibfk_2` FOREIGN KEY (`stock_id`) REFERENCES `pharmacy_stock` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pharmacy_stock`
--
ALTER TABLE `pharmacy_stock`
  ADD CONSTRAINT `pharmacy_stock_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pharmacy_stock_ibfk_2` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;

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
-- Constraints for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  ADD CONSTRAINT `staff_attendance_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff_details` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_details`
--
ALTER TABLE `staff_details`
  ADD CONSTRAINT `staff_details_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `staff_details_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `hospital_branches` (`id`) ON DELETE CASCADE;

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
-- Constraints for table `upazilas`
--
ALTER TABLE `upazilas`
  ADD CONSTRAINT `upazilas_ibfk_1` FOREIGN KEY (`district_id`) REFERENCES `districts` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
