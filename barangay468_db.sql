-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 23, 2026 at 11:36 AM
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
-- Database: `barangay468_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `suffix` varchar(20) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `position` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `birthdate` date DEFAULT NULL,
  `birthplace` varchar(255) DEFAULT NULL,
  `sex` enum('Male','Female') DEFAULT NULL,
  `civil_status` enum('Single','Married','Widowed','Divorced','Separated') DEFAULT NULL,
  `nationality` varchar(100) DEFAULT 'Filipino',
  `religion` varchar(100) DEFAULT NULL,
  `mobile_no` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `first_name`, `last_name`, `middle_name`, `suffix`, `email`, `position`, `password`, `created_at`, `status`, `birthdate`, `birthplace`, `sex`, `civil_status`, `nationality`, `religion`, `mobile_no`) VALUES
(1, 'Edrian', 'Valdez', NULL, NULL, 'admin@barangay468.gov.ph', 'Barangay Captain', '$2y$10$m8ilDb.50cCnkJKfygQtv.wziFdYsz.wMZr3AqTTvMlGKguVKfIhG', '2025-09-03 20:29:55', 'active', NULL, NULL, NULL, NULL, 'Filipino', NULL, NULL),
(2, 'Kobe Bryan', 'Tayco', '', '', 'tayco@gmail.com', 'SK Chairman', '$2y$10$9F5oGCm6I2VdVT621TnVqO/CDKzrUJoRffqu/3siEJxrCS4YgB0Dm', '2026-02-23 12:26:33', 'active', '2000-01-01', 'Manila', 'Male', 'Single', 'Filipino', '', '09660671237');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `number` int(11) NOT NULL,
  `id` varchar(255) DEFAULT NULL,
  `author` varchar(255) DEFAULT NULL,
  `title` mediumtext DEFAULT NULL,
  `date` date DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `poster` mediumtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blotter`
--

CREATE TABLE `blotter` (
  `blotter_id` int(11) NOT NULL,
  `blotter_no` varchar(30) NOT NULL,
  `incident_type` varchar(100) NOT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time DEFAULT NULL,
  `location` varchar(255) NOT NULL,
  `complainant_name` varchar(150) NOT NULL,
  `complainant_contact` varchar(50) DEFAULT NULL,
  `respondent_name` varchar(150) NOT NULL,
  `respondent_contact` varchar(50) DEFAULT NULL,
  `details` text NOT NULL,
  `action_taken` text DEFAULT NULL,
  `hearing_date` date DEFAULT NULL,
  `hearing_time` time DEFAULT NULL,
  `evidence_file` varchar(255) DEFAULT NULL,
  `status` enum('pending','ongoing','settled','dismissed') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `complainant_resident_id` varchar(20) NOT NULL,
  `respondent_resident_id` varchar(20) NOT NULL,
  `is_serious_crime` tinyint(1) NOT NULL DEFAULT 0,
  `classification` enum('FULL_MEDIATION','RECORD_ONLY','PNP_REFERRAL') NOT NULL DEFAULT 'RECORD_ONLY',
  `incident_type_id` int(11) DEFAULT NULL,
  `incident_type_other` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blotter_files`
--

CREATE TABLE `blotter_files` (
  `file_id` int(11) NOT NULL,
  `blotter_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blotter_meetings`
--

CREATE TABLE `blotter_meetings` (
  `meeting_id` int(11) NOT NULL,
  `blotter_id` int(11) NOT NULL,
  `meeting_date` date NOT NULL,
  `meeting_time` time DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `meeting_status` enum('pending','ongoing','resolved','no_show','reset') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blotter_parties`
--

CREATE TABLE `blotter_parties` (
  `party_id` int(11) NOT NULL,
  `blotter_id` int(11) NOT NULL,
  `role` enum('COMPLAINANT','RESPONDENT') NOT NULL,
  `resident_id` varchar(20) DEFAULT NULL,
  `full_name` varchar(160) NOT NULL,
  `mobile` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `is_within_barangay` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blotter_requests`
--

CREATE TABLE `blotter_requests` (
  `request_id` int(11) NOT NULL,
  `request_no` varchar(30) DEFAULT NULL,
  `requester_resident_id` int(11) DEFAULT NULL,
  `incident_type_id` int(11) DEFAULT NULL,
  `incident_type_other` varchar(120) DEFAULT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time DEFAULT NULL,
  `location` varchar(255) NOT NULL,
  `details` text NOT NULL,
  `respondent_is_resident` tinyint(1) NOT NULL DEFAULT 1,
  `respondent_resident_id` int(11) DEFAULT NULL,
  `respondent_full_name` varchar(180) DEFAULT NULL,
  `respondent_mobile` varchar(40) DEFAULT NULL,
  `respondent_address` varchar(255) DEFAULT NULL,
  `serious_crime` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `approved_blotter_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blotter_request_files`
--

CREATE TABLE `blotter_request_files` (
  `file_id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blotter_request_parties`
--

CREATE TABLE `blotter_request_parties` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `role` enum('COMPLAINANT','RESPONDENT') NOT NULL,
  `resident_id` int(11) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `mobile` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `is_within_barangay` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `certificate_requests`
--

CREATE TABLE `certificate_requests` (
  `number` int(11) NOT NULL,
  `id` varchar(255) NOT NULL,
  `user_id` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `middle_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `cellphone` varchar(255) NOT NULL,
  `address` mediumtext NOT NULL,
  `household_number` varchar(255) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `certificate_type` varchar(255) NOT NULL,
  `date_requested` date NOT NULL,
  `date_issued` date DEFAULT NULL,
  `status` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clearance_requests`
--

CREATE TABLE `clearance_requests` (
  `number` int(11) NOT NULL,
  `id` varchar(255) NOT NULL,
  `user_id` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `middle_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `birthdate` date NOT NULL,
  `email` varchar(255) NOT NULL,
  `cellphone` varchar(255) NOT NULL,
  `address` mediumtext NOT NULL,
  `household_number` varchar(255) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `date_requested` date NOT NULL,
  `date_issued` date DEFAULT NULL,
  `status` varchar(255) NOT NULL,
  `clearance_no` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clearance_requests`
--

INSERT INTO `clearance_requests` (`number`, `id`, `user_id`, `first_name`, `middle_name`, `last_name`, `birthdate`, `email`, `cellphone`, `address`, `household_number`, `purpose`, `date_requested`, `date_issued`, `status`, `clearance_no`) VALUES
(0, 'CLE-2026-000000', '1', 'Althird Cherson', 'Tranquilan', 'Aranila', '1999-07-07', 'althirdaranilla@gmail.com', '09660671237', '12 P.Campa, Manila', '202600', 'work purposes', '2026-02-23', NULL, 'Approved', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `households`
--

CREATE TABLE `households` (
  `number` int(11) NOT NULL,
  `id` varchar(255) NOT NULL,
  `household_no` varchar(20) NOT NULL,
  `family_head` varchar(255) NOT NULL,
  `address` mediumtext NOT NULL,
  `members` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`members`)),
  `members_no` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `households`
--

INSERT INTO `households` (`number`, `id`, `household_no`, `family_head`, `address`, `members`, `members_no`) VALUES
(1, 'HH-000001', '202600', 'Althird Cherson T. Aranilla', '12 P.Campa, Manila', '[{\"first_name\":\"Ahren\",\"last_name\":\"Bitong\",\"gender\":\"Female\",\"birthdate\":\"1999-05-16\",\"relationship\":\"Spouse\"}]', 1);

-- --------------------------------------------------------

--
-- Table structure for table `incident_types`
--

CREATE TABLE `incident_types` (
  `type_id` int(11) NOT NULL,
  `type_name` varchar(120) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `number` int(11) NOT NULL,
  `id` varchar(255) NOT NULL,
  `user_role` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL,
  `timestamp` datetime NOT NULL,
  `device` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `logs`
--

INSERT INTO `logs` (`number`, `id`, `user_role`, `action`, `type`, `timestamp`, `device`) VALUES
(1, 'ADM-000001', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 12:27:04', 'Desktop/Laptop'),
(2, 'ADM-000002', 'Barangay Captain', 'Viewed Household Record', 'Viewed', '2026-02-23 12:27:50', 'Desktop/Laptop'),
(3, 'ADM-000003', 'Barangay Captain', 'Added a Household (202600-0001)', 'Added', '2026-02-23 17:23:52', 'Desktop/Laptop'),
(4, 'ADM-000004', 'Barangay Captain', 'Viewed Manage Residents', 'Viewed', '2026-02-23 17:33:26', 'Desktop/Laptop'),
(5, 'ADM-000005', 'Barangay Captain', 'Viewed Household Record', 'Viewed', '2026-02-23 17:33:37', 'Desktop/Laptop'),
(6, 'ADM-000006', 'Barangay Captain', 'Viewed Audit Logs', 'Viewed', '2026-02-23 17:33:39', 'Desktop/Laptop'),
(7, 'ADM-000007', 'Barangay Captain', 'Viewed Audit Logs', 'Viewed', '2026-02-23 17:33:44', 'Desktop/Laptop'),
(8, 'ADM-000008', 'Barangay Captain', 'Viewed Household Record', 'Viewed', '2026-02-23 17:33:47', 'Desktop/Laptop'),
(9, 'ADM-000009', 'Barangay Captain', 'Viewed Audit Logs', 'Viewed', '2026-02-23 17:33:47', 'Desktop/Laptop'),
(10, 'ADM-00000A', 'Barangay Captain', 'Viewed Admin Dashboard', 'Viewed', '2026-02-23 17:34:47', 'Desktop/Laptop'),
(11, 'ADM-00000B', 'Barangay Captain', 'Viewed Household Record', 'Viewed', '2026-02-23 17:34:51', 'Desktop/Laptop'),
(12, 'ADM-00000C', 'Barangay Captain', 'Deleted a Member from Household (202600)', 'Deleted', '2026-02-23 17:34:55', 'Desktop/Laptop'),
(13, 'ADM-00000D', 'Barangay Captain', 'Deleted a Member from Household (202600)', 'Deleted', '2026-02-23 17:38:41', 'Desktop/Laptop'),
(14, 'ADM-00000E', 'Barangay Captain', 'Viewed Manage Residents', 'Viewed', '2026-02-23 17:41:53', 'Desktop/Laptop'),
(15, 'ADM-00000F', 'Barangay Captain', 'Viewed Audit Logs', 'Viewed', '2026-02-23 17:41:54', 'Desktop/Laptop'),
(16, 'ADM-000010', 'Barangay Captain', 'Viewed Admin Dashboard', 'Viewed', '2026-02-23 17:41:57', 'Desktop/Laptop'),
(17, 'ADM-000011', 'Barangay Captain', 'Added a Member to Household (202600)', 'Added', '2026-02-23 17:43:38', 'Desktop/Laptop'),
(18, 'ADM-000012', 'Barangay Captain', 'Viewed Audit Logs', 'Viewed', '2026-02-23 17:43:46', 'Desktop/Laptop'),
(19, 'ADM-000013', 'Barangay Captain', 'Viewed Admin Dashboard', 'Viewed', '2026-02-23 17:43:49', 'Desktop/Laptop'),
(20, 'ADM-000014', 'Barangay Captain', 'Viewed Manage Residents', 'Viewed', '2026-02-23 17:43:55', 'Desktop/Laptop'),
(21, 'ADM-000015', 'Barangay Captain', 'Viewed Manage Residents', 'Viewed', '2026-02-23 17:44:05', 'Desktop/Laptop'),
(22, 'ADM-000016', 'Barangay Captain', 'Viewed Admin Dashboard', 'Viewed', '2026-02-23 17:44:05', 'Desktop/Laptop'),
(23, 'ADM-000017', 'Barangay Captain', 'Viewed Manage Residents', 'Viewed', '2026-02-23 17:44:06', 'Desktop/Laptop'),
(24, 'ADM-000018', 'Barangay Captain', 'Viewed Admin Dashboard', 'Viewed', '2026-02-23 17:44:07', 'Desktop/Laptop'),
(25, 'ADM-000019', 'Barangay Captain', 'Viewed Admin Dashboard', 'Viewed', '2026-02-23 17:44:16', 'Desktop/Laptop'),
(26, 'ADM-00001A', 'Barangay Captain', 'Viewed Certificate Requests', 'Viewed', '2026-02-23 17:44:20', 'Desktop/Laptop'),
(27, 'ADM-00001B', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 17:44:23', 'Desktop/Laptop'),
(28, 'ADM-00001C', 'Barangay Captain', 'Viewed Admin Dashboard', 'Viewed', '2026-02-23 17:44:24', 'Desktop/Laptop'),
(29, 'ADM-00001D', 'Barangay Captain', 'Viewed Manage Residents', 'Viewed', '2026-02-23 17:44:25', 'Desktop/Laptop'),
(30, 'ADM-00001E', 'Barangay Captain', 'Viewed Household Record', 'Viewed', '2026-02-23 17:44:26', 'Desktop/Laptop'),
(31, 'ADM-00001F', 'Barangay Captain', 'Added a Member to Household (202600)', 'Added', '2026-02-23 17:44:43', 'Desktop/Laptop'),
(32, 'ADM-000020', 'Barangay Captain', 'Deleted a Member from Household (202600)', 'Deleted', '2026-02-23 17:44:56', 'Desktop/Laptop'),
(33, 'ADM-000021', 'Barangay Captain', 'Viewed Household Record', 'Viewed', '2026-02-23 17:45:58', 'Desktop/Laptop'),
(34, 'ADM-000022', 'Barangay Captain', 'Viewed Household Record', 'Viewed', '2026-02-23 17:54:32', 'Desktop/Laptop'),
(35, 'ADM-000023', 'Barangay Captain', 'Viewed Household Record', 'Viewed', '2026-02-23 17:55:27', 'Desktop/Laptop'),
(36, 'ADM-000024', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 17:58:35', 'Desktop/Laptop'),
(37, 'ADM-000025', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 17:58:44', 'Desktop/Laptop'),
(38, 'ADM-000026', 'Barangay Captain', 'Processed a Clearance Request', 'Processed', '2026-02-23 17:58:44', 'Desktop/Laptop'),
(39, 'ADM-000027', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 17:58:44', 'Desktop/Laptop'),
(40, 'ADM-000028', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 17:59:10', 'Desktop/Laptop'),
(41, 'ADM-000029', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 17:59:12', 'Desktop/Laptop'),
(42, 'ADM-00002A', 'Barangay Captain', 'Generated a Clearance Request', 'Generated', '2026-02-23 17:59:12', 'Desktop/Laptop'),
(43, 'ADM-00002B', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 18:00:07', 'Desktop/Laptop'),
(44, 'ADM-00002C', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 18:00:14', 'Desktop/Laptop'),
(45, 'ADM-00002D', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 18:00:21', 'Desktop/Laptop'),
(46, 'ADM-00002E', 'Barangay Captain', 'Viewed Edit Clearance', 'Viewed', '2026-02-23 18:00:21', 'Desktop/Laptop'),
(47, 'ADM-00002F', 'Barangay Captain', 'Viewed Edit Clearance', 'Viewed', '2026-02-23 18:00:26', 'Desktop/Laptop'),
(48, 'ADM-000030', 'Barangay Captain', 'Updated a Clearance Request', 'Updated', '2026-02-23 18:00:26', 'Desktop/Laptop'),
(49, 'ADM-000031', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 18:00:26', 'Desktop/Laptop'),
(50, 'ADM-000032', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 18:00:29', 'Desktop/Laptop'),
(51, 'ADM-000033', 'Barangay Captain', 'Generated a Clearance Request', 'Generated', '2026-02-23 18:00:29', 'Desktop/Laptop'),
(52, 'ADM-000034', 'Barangay Captain', 'Viewed Edit Clearance', 'Viewed', '2026-02-23 18:02:39', 'Desktop/Laptop'),
(53, 'ADM-000035', 'Barangay Captain', 'Viewed Edit Clearance', 'Viewed', '2026-02-23 18:02:40', 'Desktop/Laptop'),
(54, 'ADM-000036', 'Barangay Captain', 'Updated a Clearance Request', 'Updated', '2026-02-23 18:02:40', 'Desktop/Laptop'),
(55, 'ADM-000037', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 18:02:50', 'Desktop/Laptop'),
(56, 'ADM-000038', 'Barangay Captain', 'Viewed Clearance Requests', 'Viewed', '2026-02-23 18:03:04', 'Desktop/Laptop'),
(57, 'ADM-000039', 'Barangay Captain', 'Generated a Clearance Request', 'Generated', '2026-02-23 18:03:04', 'Desktop/Laptop'),
(58, 'ADM-00003A', 'Barangay Captain', 'Viewed Admin Dashboard', 'Viewed', '2026-02-23 18:32:10', 'Desktop/Laptop');

-- --------------------------------------------------------

--
-- Table structure for table `permit_requests`
--

CREATE TABLE `permit_requests` (
  `number` int(11) NOT NULL,
  `id` varchar(255) NOT NULL,
  `user_id` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `middle_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `cellphone` varchar(255) NOT NULL,
  `address` mediumtext NOT NULL,
  `household_number` varchar(255) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `permit_type` varchar(255) NOT NULL,
  `date_requested` date NOT NULL,
  `date_issued` date DEFAULT NULL,
  `status` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `residents`
--

CREATE TABLE `residents` (
  `number` int(11) NOT NULL,
  `resident_id` int(20) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `civil_status` enum('Single','Married','Widowed','Divorced','Separated') NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `contact_number` varchar(15) NOT NULL,
  `email` varchar(100) NOT NULL,
  `resident_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`resident_details`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `residents_users`
--

CREATE TABLE `residents_users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `suffix` varchar(20) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `birthdate` date DEFAULT NULL,
  `birthplace` varchar(255) DEFAULT NULL,
  `sex` enum('Male','Female') DEFAULT NULL,
  `civil_status` enum('Single','Married','Widowed','Divorced','Separated') DEFAULT NULL,
  `nationality` varchar(100) DEFAULT 'Filipino',
  `religion` varchar(100) DEFAULT NULL,
  `house_no` varchar(50) DEFAULT NULL,
  `street` varchar(255) DEFAULT NULL,
  `subdivision` varchar(255) DEFAULT NULL,
  `years_in_barangay` int(11) DEFAULT NULL,
  `previous_address` text DEFAULT NULL,
  `household_id_number` varchar(50) DEFAULT NULL,
  `family_head` enum('yes','no') DEFAULT 'no',
  `head_relationship` varchar(100) DEFAULT NULL,
  `household_size` int(11) DEFAULT NULL,
  `family_members` text DEFAULT NULL,
  `mobile_no` varchar(15) DEFAULT NULL,
  `telephone_no` varchar(15) DEFAULT NULL,
  `emergency_contact_name` varchar(255) DEFAULT NULL,
  `emergency_contact_number` varchar(15) DEFAULT NULL,
  `emergency_contact_relationship` varchar(100) DEFAULT NULL,
  `educational_attainment` varchar(100) DEFAULT NULL,
  `occupation` varchar(255) DEFAULT NULL,
  `employment_status` varchar(50) DEFAULT NULL,
  `monthly_income` varchar(50) DEFAULT NULL,
  `sss_number` varchar(50) DEFAULT NULL,
  `gsis_number` varchar(50) DEFAULT NULL,
  `philhealth_number` varchar(50) DEFAULT NULL,
  `tin_number` varchar(50) DEFAULT NULL,
  `voter_id` varchar(50) DEFAULT NULL,
  `voter_precinct` varchar(50) DEFAULT NULL,
  `passport_number` varchar(50) DEFAULT NULL,
  `driver_license` varchar(50) DEFAULT NULL,
  `pwd_id` varchar(50) DEFAULT NULL,
  `senior_citizen_id` varchar(50) DEFAULT NULL,
  `solo_parent_id` varchar(50) DEFAULT NULL,
  `blood_type` varchar(5) DEFAULT NULL,
  `disability` varchar(255) DEFAULT NULL,
  `medical_conditions` text DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `covid_vaccinated` enum('Yes','No','Partially') DEFAULT NULL,
  `covid_vaccine_brand` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `residents_users`
--

INSERT INTO `residents_users` (`id`, `first_name`, `last_name`, `middle_name`, `suffix`, `email`, `password`, `birthdate`, `birthplace`, `sex`, `civil_status`, `nationality`, `religion`, `house_no`, `street`, `subdivision`, `years_in_barangay`, `previous_address`, `household_id_number`, `family_head`, `head_relationship`, `household_size`, `family_members`, `mobile_no`, `telephone_no`, `emergency_contact_name`, `emergency_contact_number`, `emergency_contact_relationship`, `educational_attainment`, `occupation`, `employment_status`, `monthly_income`, `sss_number`, `gsis_number`, `philhealth_number`, `tin_number`, `voter_id`, `voter_precinct`, `passport_number`, `driver_license`, `pwd_id`, `senior_citizen_id`, `solo_parent_id`, `blood_type`, `disability`, `medical_conditions`, `allergies`, `covid_vaccinated`, `covid_vaccine_brand`, `created_at`, `status`) VALUES
(1, 'Althird Cherson', 'Aranila', 'Tranquilan', '', 'althirdaranilla@gmail.com', '$2y$10$.rEHTat6iqhTp8tItGAM/e3Ly6xPF4W3RFM7PWbIcFvtbVl39eA86', '1999-07-07', 'Manila', 'Male', 'Single', 'Filipino', '', '12', 'P.Campa Manila', '', 0, '', '1234', 'yes', '', 2, 'Althird Aranilla - Landlord\r\nKobe Tayco - Tenant', '09660671237', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '2026-02-23 12:24:51', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `number` int(11) NOT NULL,
  `id` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`number`);

--
-- Indexes for table `blotter`
--
ALTER TABLE `blotter`
  ADD PRIMARY KEY (`blotter_id`),
  ADD UNIQUE KEY `blotter_no` (`blotter_no`);

--
-- Indexes for table `blotter_files`
--
ALTER TABLE `blotter_files`
  ADD PRIMARY KEY (`file_id`),
  ADD KEY `blotter_id` (`blotter_id`);

--
-- Indexes for table `blotter_meetings`
--
ALTER TABLE `blotter_meetings`
  ADD PRIMARY KEY (`meeting_id`),
  ADD KEY `blotter_id` (`blotter_id`);

--
-- Indexes for table `blotter_parties`
--
ALTER TABLE `blotter_parties`
  ADD PRIMARY KEY (`party_id`),
  ADD KEY `blotter_id` (`blotter_id`);

--
-- Indexes for table `blotter_requests`
--
ALTER TABLE `blotter_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD UNIQUE KEY `request_no` (`request_no`),
  ADD KEY `requester_resident_id` (`requester_resident_id`),
  ADD KEY `incident_type_id` (`incident_type_id`),
  ADD KEY `status` (`status`),
  ADD KEY `approved_blotter_id` (`approved_blotter_id`);

--
-- Indexes for table `blotter_request_files`
--
ALTER TABLE `blotter_request_files`
  ADD PRIMARY KEY (`file_id`),
  ADD KEY `request_id` (`request_id`);

--
-- Indexes for table `blotter_request_parties`
--
ALTER TABLE `blotter_request_parties`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`);

--
-- Indexes for table `certificate_requests`
--
ALTER TABLE `certificate_requests`
  ADD PRIMARY KEY (`number`);

--
-- Indexes for table `households`
--
ALTER TABLE `households`
  ADD PRIMARY KEY (`number`),
  ADD UNIQUE KEY `uniq_household_no` (`household_no`);

--
-- Indexes for table `incident_types`
--
ALTER TABLE `incident_types`
  ADD PRIMARY KEY (`type_id`),
  ADD UNIQUE KEY `type_name` (`type_name`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`number`);

--
-- Indexes for table `permit_requests`
--
ALTER TABLE `permit_requests`
  ADD PRIMARY KEY (`number`);

--
-- Indexes for table `residents`
--
ALTER TABLE `residents`
  ADD PRIMARY KEY (`number`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_fullname` (`fullname`);

--
-- Indexes for table `residents_users`
--
ALTER TABLE `residents_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `number` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blotter`
--
ALTER TABLE `blotter`
  MODIFY `blotter_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blotter_files`
--
ALTER TABLE `blotter_files`
  MODIFY `file_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blotter_meetings`
--
ALTER TABLE `blotter_meetings`
  MODIFY `meeting_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blotter_parties`
--
ALTER TABLE `blotter_parties`
  MODIFY `party_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blotter_requests`
--
ALTER TABLE `blotter_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blotter_request_files`
--
ALTER TABLE `blotter_request_files`
  MODIFY `file_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blotter_request_parties`
--
ALTER TABLE `blotter_request_parties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `certificate_requests`
--
ALTER TABLE `certificate_requests`
  MODIFY `number` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `households`
--
ALTER TABLE `households`
  MODIFY `number` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `incident_types`
--
ALTER TABLE `incident_types`
  MODIFY `type_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `number` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `permit_requests`
--
ALTER TABLE `permit_requests`
  MODIFY `number` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `residents`
--
ALTER TABLE `residents`
  MODIFY `number` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `residents_users`
--
ALTER TABLE `residents_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `number` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `blotter_files`
--
ALTER TABLE `blotter_files`
  ADD CONSTRAINT `blotter_files_ibfk_1` FOREIGN KEY (`blotter_id`) REFERENCES `blotter` (`blotter_id`) ON DELETE CASCADE;

--
-- Constraints for table `blotter_meetings`
--
ALTER TABLE `blotter_meetings`
  ADD CONSTRAINT `blotter_meetings_ibfk_1` FOREIGN KEY (`blotter_id`) REFERENCES `blotter` (`blotter_id`) ON DELETE CASCADE;

--
-- Constraints for table `blotter_parties`
--
ALTER TABLE `blotter_parties`
  ADD CONSTRAINT `blotter_parties_ibfk_1` FOREIGN KEY (`blotter_id`) REFERENCES `blotter` (`blotter_id`) ON DELETE CASCADE;

--
-- Constraints for table `blotter_request_parties`
--
ALTER TABLE `blotter_request_parties`
  ADD CONSTRAINT `fk_br_parties_request` FOREIGN KEY (`request_id`) REFERENCES `blotter_requests` (`request_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
