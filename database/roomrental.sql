-- phpMyAdmin SQL Dump
-- version 5.1.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 15, 2025 at 11:02 AM
-- Server version: 5.7.24
-- PHP Version: 8.3.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `roomrental`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `name`, `email`, `password`, `created_at`) VALUES
(1, 'Admin', 'adminsite1@gmail.com', '$2b$12$u3Y/S8YB99ntO1dCHXtPjOK.M6NLRUUECln1E3yUTBFJFs5b7Dv/a', '2025-07-15 06:58:54');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `room_id` int(11) DEFAULT NULL,
  `short_term_room_id` int(11) DEFAULT NULL,
  `room_type` varchar(100) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(100) NOT NULL,
  `user_phone` varchar(20) NOT NULL,
  `no_of_people` varchar(10) DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `relationship` varchar(50) DEFAULT NULL,
  `purpose` varchar(50) DEFAULT NULL,
  `job_info` text,
  `permanent_address` text,
  `message` text,
  `additional_details` text,
  `status` enum('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `payment_method` varchar(50) DEFAULT 'Cash',
  `rental_type` enum('regular','short_term') NOT NULL DEFAULT 'regular'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `room_id`, `short_term_room_id`, `room_type`, `user_id`, `user_name`, `user_phone`, `no_of_people`, `gender`, `relationship`, `purpose`, `job_info`, `permanent_address`, `message`, `additional_details`, `status`, `created_at`, `updated_at`, `payment_method`, `rental_type`) VALUES
(1, 11, NULL, 'single', 1, '', '', '1', 'Male', 'friends', 'Study', '', 'syangja\r\nnepal', 'caks iifcnsk', '', 'approved', '2025-08-03 06:15:30', '2025-08-03 06:15:30', 'Khalti', 'regular'),
(3, 11, NULL, 'single', 1, '', '', '1', 'Male', '', 'Study', '', 'kdnfadod', '', '', 'approved', '2025-08-11 08:46:35', '2025-08-11 08:46:35', 'Khalti', 'regular'),
(5, 0, 3, 'single_bed', 3, 'pradip', '9876543210', '1', NULL, NULL, NULL, NULL, NULL, 'nothing', '{\"company_name\":\"\",\"check_in\":\"2025-08-14\",\"check_out\":\"2025-08-16\"}', 'approved', '2025-08-13 16:56:37', '2025-08-13 16:56:37', 'Khalti', 'short_term'),
(6, 0, 3, 'single_bed', 3, 'dhakaram Neupane', '9876543210', '1', NULL, NULL, NULL, NULL, NULL, 'dfghjkl', '{\"company_name\":\"\",\"check_in\":\"2025-08-14\",\"check_out\":\"2025-08-15\"}', 'approved', '2025-08-13 17:01:37', '2025-08-13 17:01:37', 'Khalti', 'short_term'),
(7, 0, 4, 'double_bed', 3, 'dhakaram Neupane', '9876543210', '1', NULL, NULL, NULL, NULL, NULL, 'sdfghjklkjhgffghjk', '{\"company_name\":\"\",\"check_in\":\"2025-08-17\",\"check_out\":\"2025-08-19\"}', 'approved', '2025-08-13 17:46:41', '2025-08-13 17:46:41', 'Khalti', 'short_term'),
(9, 11, NULL, 'single', 4, 'pawan', '9812345678', '1', 'Male', '', 'Study', '', 'bhalwari', 'neeed room', '{\"gender\":\"Male\",\"relationship\":\"\",\"purpose\":\"Study\",\"job_info\":\"\",\"permanent_address\":\"bhalwari\"}', 'approved', '2025-08-14 07:23:35', '2025-08-14 07:23:35', 'Khalti', 'regular'),
(10, 15, NULL, 'single', 1, 'puspa adhikari', '9876543210', '1', 'Female', 'friends', 'Job', 'nothing', 'syangja\r\nnepal', 'nothing to say', '{\"gender\":\"Female\",\"relationship\":\"friends\",\"purpose\":\"Job\",\"job_info\":\"nothing\",\"permanent_address\":\"syangja\\r\\nnepal\"}', 'approved', '2025-09-03 15:35:01', '2025-09-03 15:35:01', 'Khalti', 'regular'),
(11, 17, NULL, 'double room', 1, 'roshis bhandari', '9876543210', '4', 'Male', 'friends', 'Study', '', 'galyang-11', '', '{\"gender\":\"Male\",\"relationship\":\"friends\",\"purpose\":\"Study\",\"job_info\":\"\",\"permanent_address\":\"galyang-11\"}', 'approved', '2025-10-28 03:10:56', '2025-10-28 03:10:56', 'Khalti', 'regular'),
(12, NULL, 3, 'single_bed', 1, 'roshis bhandari', '9876543210', '1', NULL, NULL, NULL, NULL, NULL, 'nice hotel service', '{\"company_name\":\"\",\"check_in\":\"2025-10-29\",\"check_out\":\"2025-10-30\"}', 'approved', '2025-10-28 03:16:27', '2025-10-28 03:16:27', 'Khalti', 'short_term');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int(11) NOT NULL,
  `state` varchar(100) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `municipality` varchar(150) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `street` varchar(150) DEFAULT NULL,
  `full_address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `state`, `district`, `municipality`, `city`, `street`, `full_address`) VALUES
(1, '5', 'rupandehi', NULL, 'Butwal', 'drivertole-1', 'drivertole-1, tilottama'),
(2, '5', 'rupandehi', NULL, 'Butwal', 'drivertole-1', 'drivertole-1, tilottama'),
(3, '5', 'rupandehi', NULL, 'Butwal', 'drivertole-1', 'drivertole-1, tilottama'),
(4, '5', 'rupandehi', NULL, 'Butwal', 'drivertole-1', 'drivertole-1, tilottama'),
(5, '5', 'rupandehi', NULL, 'Butwal', 'drivertole-1', 'drivertole-1, tilottama'),
(6, '4', 'syangja', NULL, 'Butwal', 'syangja', 'nepal'),
(7, '5', 'rupandehi', NULL, 'Butwal', 'drivertole-1', ' tilottama-1, drivertole'),
(8, '5', 'rupandehi', NULL, 'Butwal', 'tillottama-1 , drivertole', 'tillottama-1 , drivertole'),
(9, '5', 'rupandehi', NULL, 'Butwal', 'tillottama-1 , drivertole', 'tillottama-1 , drivertole'),
(10, '5', 'rupandehi', NULL, 'Butwal', 'tillottama-1 , drivertole', 'tillottama-1 , drivertole'),
(11, '5', 'rupandehi', NULL, 'Butwal', 'tillottama-1 , drivertole', 'tillottama-1 , drivertole'),
(12, '5', 'rupandehi', NULL, 'Butwal', 'tillottama-1 , drivertole', 'tillottama-1 , drivertole'),
(13, '5', 'rupandehi', NULL, 'Butwal', 'tillottama-1 , drivertole', 'tillottama-1 , drivertole'),
(14, '5', 'rupandehi', NULL, 'Butwal', 'tillottama-1 , drivertole', 'tillottama-1 , drivertole'),
(15, '5', 'rupandehi', NULL, 'Butwal', 'tillottama-1 , drivertole', 'tillottama-1 , drivertole'),
(16, '5', 'rupandehi', NULL, 'Butwal', 'drivertole,  near SR hotel  street', 'tillottama-1 , drivertole'),
(17, '5', 'rupandehi', NULL, 'Butwal', 'drivertole,  near SR hotel  street', 'tillottama-1 , drivertole'),
(18, 'bagmati', 'kathmandu', NULL, 'Kathmandu', 'chabhill', 'chabhill, kathmandu -16'),
(27, 'Gandaki', 'Dharan', NULL, 'Pokhara', 'lake side ', 'hallachowk-2 pokhara, kaski'),
(29, 'Gandaki', 'Butwal', NULL, 'Tulsipur', 'tilttama', 'tillottama-1 , drivertole'),
(30, 'Province 1', 'Butwal', NULL, 'Dhangadhi', 'syangja', 'nepal'),
(31, 'Gandaki', 'Tulsipur', NULL, 'Ilam', 'syangja', 'nepal'),
(32, '5', 'rupandehi', NULL, 'Kathmandu', 'syangja', 'nepal'),
(33, '5', 'rupandehi', NULL, 'Kathmandu', 'syangja', 'nepal'),
(34, '5', 'rupandehi', NULL, 'Kathmandu', 'syangja', 'nepal'),
(52, 'Gandaki Province', 'Rupandehi', NULL, 'Butwal', 'drivertole-1', 'drivertole, tilottama-1, survicelane'),
(53, 'Lumbini Province', 'Rupandehi', 'Tilottama Municipality', 'butwal', 'nayamil', 'iufhadgaf'),
(57, 'Province 1', 'Pyuthan', NULL, 'sworgdwari', 'pyuthannnnn', 'pyuthan-2 sworgadywari'),
(61, 'Lumbini Province', 'Rupandehi', NULL, 'bhalwari', 'mayadevi path', 'Tilottama-7, bhalwari'),
(62, 'Lumbini Province', 'Rupandehi', NULL, 'yogikuti', 'shantichowk', 'tilottama-2, yogikuti'),
(63, 'Lumbini Province', 'Rupandehi', NULL, 'butwal', 'kalikapath', 'kalika path,  kalaikanagar-10, butwal'),
(64, 'Bagmati Province', 'Kathmandu', NULL, 'kritipur', 'baghvairav temple', 'kritipur-2, baghvairab'),
(67, 'Lumbini Province', 'Rupandehi', NULL, 'butwal', 'sanyog path, kalikanagar', 'butwal-10, kalikanagar'),
(72, 'Lumbini Province', 'Rupandehi', 'Tilottama Municipality', 'nayamil', 'janasewa path', 'tillottama-1 , nayamil'),
(73, 'Lumbini Province', 'Rupandehi', 'Tilottama Municipality', 'nayamil', 'BP marga', 'tillottama-4 , nayamil'),
(74, 'Bagmati Province', 'Kathmandu', 'Kathmandu Metropolitan City', 'sankhamul', 'sankhmul-1', 'sankhamul-11, kahmandu');

-- --------------------------------------------------------

--
-- Table structure for table `owners`
--

CREATE TABLE `owners` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `contact` varchar(15) NOT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_verified` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `owners`
--

INSERT INTO `owners` (`id`, `name`, `email`, `password`, `contact`, `profile_pic`, `created_at`, `is_verified`) VALUES
(1, 'niraj pandey', 'n@gmail.com', '$2y$10$gNh/Sq1m3IOD6mtg0pK/LuOFV.ApYU7.Im9ip11z9UHGvVQwlTHjS', '9825252525', NULL, '2025-06-29 12:04:05', 1),
(2, 'pawan', 'pawan12@gmail.com', '$2y$10$eFwZLJu1M92MG66mKac36utmtL9gOc76ejarOmXIDakCTHyHdwSu6', '9876543210', NULL, '2025-08-14 07:28:38', 1),
(3, 'rishab', 'rishab123@gmail.com', '$2y$10$2xw0hP6uIbJ.E5s4ZO2Gu.OC0sZ09ykmJLVnwXWi3d1mCHlTUAi9q', '987654322221', NULL, '2025-08-15 00:33:45', 1),
(4, 'gobinda bbhandari', 'gobinda768@gmail.com', '$2y$10$IXGmllhlhPG/lqo8rnPY3uIae4rn58TBADDS6/WgBQXgHPBBEXJ3C', '9869143227', NULL, '2025-09-02 02:47:43', 1),
(5, 'vivek pun', 'vivek123@gmail.com', '$2y$10$PQmsDpw8nRVxBZY/Hy5R2.IHHG/T2C39JCWLYfrsWXRdanTm86s2S', '9821484821', NULL, '2025-11-15 10:38:43', 0);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `user_type` enum('admin','user','owner') NOT NULL,
  `token` varchar(128) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `user_type`, `token`, `expires_at`, `created_at`) VALUES
(1, 'Roshis7@gmail.com', 'user', 'a0596771bbbe7c97516b39cf54fdd0863ea370fc77fa86f861fec0c62c903493', '2025-11-15 06:26:05', '2025-11-15 05:26:05');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','failed') NOT NULL DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `paid_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `amount`, `status`, `payment_method`, `transaction_id`, `paid_at`, `created_at`) VALUES
(1, 1, '5000.00', 'completed', 'Khalti', 'KHT-688efe82c079d', '2025-08-03 06:15:30', '2025-08-03 13:15:49'),
(3, 3, '5000.00', 'completed', 'Khalti', 'KHT-6899adebde4be', '2025-08-11 08:46:35', '2025-08-11 08:46:35'),
(4, 5, '4000.00', 'completed', 'Khalti', 'KHT-689cc3c55eb78', '2025-08-13 16:56:37', '2025-08-13 16:56:37'),
(5, 6, '2000.00', 'completed', 'Khalti', 'KHT-689cc4f1d5662', '2025-08-13 17:01:37', '2025-08-13 17:01:37'),
(6, 7, '10000.00', 'completed', 'Khalti', 'KHT-689ccf81d2873', '2025-08-13 17:46:41', '2025-08-13 17:46:41'),
(7, 9, '5000.00', 'completed', 'Khalti', 'KHT-689d8ef76d88c', '2025-08-14 07:23:35', '2025-08-14 07:23:35'),
(8, 10, '4500.00', 'completed', 'Khalti', 'KHT-68b860256d067', '2025-09-03 15:35:01', '2025-09-03 15:35:01'),
(9, 11, '9000.00', 'completed', 'Khalti', 'KHT-6900344046d3e', '2025-10-28 03:10:56', '2025-10-28 03:10:56'),
(10, 12, '2000.00', 'completed', 'Khalti', 'KHT-6900358b502e5', '2025-10-28 03:16:27', '2025-10-28 03:16:27');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `title` varchar(150) DEFAULT NULL,
  `description` text,
  `rent_amount` decimal(10,2) NOT NULL,
  `rent_type` enum('monthly','yearly') DEFAULT NULL,
  `room_type` varchar(20) DEFAULT NULL,
  `water_included` tinyint(1) DEFAULT '0',
  `electricity_included` tinyint(1) DEFAULT '0',
  `people_limit` int(11) DEFAULT '0',
  `available_for` varchar(50) DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_short_term` tinyint(1) DEFAULT '0',
  `min_stay_days` int(11) DEFAULT '1',
  `rating` decimal(3,2) DEFAULT '0.00',
  `review_count` int(11) DEFAULT '0',
  `rental_type` enum('regular') DEFAULT 'regular',
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `is_verified` tinyint(1) DEFAULT '0',
  `is_available` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `owner_id`, `title`, `description`, `rent_amount`, `rent_type`, `room_type`, `water_included`, `electricity_included`, `people_limit`, `available_for`, `location_id`, `created_at`, `is_short_term`, `min_stay_days`, `rating`, `review_count`, `rental_type`, `status`, `is_verified`, `is_available`) VALUES
(11, 1, 'fdjkl;hg', 'ghjklm;,.', '5000.00', 'monthly', 'single room', 1, 0, 1, '0', 53, '2025-07-28 04:11:59', 0, 1, '0.00', 0, 'regular', 'approved', 1, 1),
(12, 2, 'room', 'this is best  room for you', '6000.00', 'monthly', 'double', 0, 0, 3, 'both', 61, '2025-08-14 07:36:17', 0, 1, '0.00', 0, 'regular', 'approved', 1, 1),
(13, 3, 'double', 'best rooms for you', '8000.00', 'monthly', 'double', 1, 0, 3, 'both', 62, '2025-08-15 00:36:10', 0, 1, '0.00', 0, 'regular', 'approved', 1, 1),
(14, 3, '1bhk room', 'this is best for you', '10000.00', 'monthly', '1bhk', 0, 0, 0, 'family', 63, '2025-08-15 01:11:32', 0, 1, '0.00', 0, 'regular', 'pending', 1, 1),
(15, 4, 'single room', 'this is best room for student', '4500.00', 'monthly', 'single', 0, 0, 1, 'both', 64, '2025-09-02 02:50:47', 0, 1, '0.00', 0, 'regular', 'approved', 1, 0),
(17, 4, 'double rooms', 'this  is  best room', '9000.00', 'monthly', 'double room', 1, 0, 4, 'both', 67, '2025-09-03 10:45:06', 0, 1, '0.00', 0, 'regular', 'approved', 1, 0),
(18, 1, '1bhk', 'this inc;ude one bedoom, one kitchen and one hall', '10000.00', 'monthly', '1bhk', 0, 0, 2, '0', 72, '2025-11-14 11:51:07', 0, 1, '0.00', 0, 'regular', 'approved', 1, 1),
(19, 1, 'single room', 'one room only', '5000.00', 'monthly', 'single room', 1, 0, 1, '0', 73, '2025-11-14 16:41:31', 0, 1, '0.00', 0, 'regular', 'pending', 0, 1),
(20, 5, '1bhk', 'dfghjkjhgf', '10000.00', 'monthly', '1bhk', 1, 1, 0, 'both', 74, '2025-11-15 10:57:41', 0, 1, '0.00', 0, 'regular', 'approved', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `room_amenities`
--

CREATE TABLE `room_amenities` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `amenity_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Table structure for table `room_availability`
--

CREATE TABLE `room_availability` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `rental_type` enum('regular','short_term') NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `room_availability`
--

INSERT INTO `room_availability` (`id`, `room_id`, `rental_type`, `booking_id`, `start_date`, `end_date`, `created_at`) VALUES
(1, 3, 'short_term', NULL, '2025-10-29', '2025-10-30', '2025-10-28 03:16:27');

-- --------------------------------------------------------

--
-- Table structure for table `room_facilities`
--

CREATE TABLE `room_facilities` (
  `id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `facility_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `room_facilities`
--

INSERT INTO `room_facilities` (`id`, `room_id`, `facility_name`) VALUES
(7, 12, 'WiFi'),
(8, 12, 'Parking'),
(9, 13, 'Parking'),
(10, 14, 'WiFi'),
(11, 14, 'Parking'),
(12, 15, 'WiFi'),
(13, 15, 'Parking'),
(16, 17, 'WiFi'),
(17, 17, 'Parking'),
(24, 19, 'WiFi,Parking'),
(26, 18, 'WiFi,Parking'),
(27, 11, 'WiFi,Parking'),
(28, 20, 'WiFi');

-- --------------------------------------------------------

--
-- Table structure for table `room_images`
--

CREATE TABLE `room_images` (
  `id` int(11) NOT NULL,
  `room_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `room_images`
--

INSERT INTO `room_images` (`id`, `room_id`, `image_path`, `uploaded_at`) VALUES
(13, 11, '../uploads/room_6886f88f2cbb48.84832087.jpg', '2025-07-28 04:11:59'),
(14, 11, '../uploads/room_6886f88f2e2bf9.30289415.jpg', '2025-07-28 04:11:59'),
(15, 12, '../uploads/room_689d91f12d4427.85388632.jpg', '2025-08-14 07:36:17'),
(16, 12, '../uploads/room_689d91f12fb417.17083492.jpg', '2025-08-14 07:36:17'),
(17, 13, '../uploads/room_689e80faa1cc53.95912088.jpg', '2025-08-15 00:36:10'),
(18, 13, '../uploads/room_689e80faa3a9a5.57898817.jpg', '2025-08-15 00:36:10'),
(19, 14, '../uploads/room_689e8944cae758.80469651.jpg', '2025-08-15 01:11:32'),
(20, 14, '../uploads/room_689e8944ccdc78.68696618.jpg', '2025-08-15 01:11:32'),
(21, 14, '../uploads/room_689e8944ce0ec2.18676384.jpg', '2025-08-15 01:11:32'),
(22, 15, '../uploads/room_68b65b87a02359.67376362.jpg', '2025-09-02 02:50:47'),
(23, 15, '../uploads/room_68b65b87a1a861.65759517.jpg', '2025-09-02 02:50:47'),
(26, 17, '../uploads/room_68b81c326410f2.60834041.jpg', '2025-09-03 10:45:06'),
(27, 17, '../uploads/room_68b81c3266a2c1.53710518.jpg', '2025-09-03 10:45:06'),
(28, 18, '../uploads/room_691717abcd50d0.58887444.jpg', '2025-11-14 11:51:07'),
(29, 18, '../uploads/room_691717abcea611.03544177.jpg', '2025-11-14 11:51:07'),
(30, 18, '../uploads/room_691717abcf3b36.09603078.jpg', '2025-11-14 11:51:07'),
(31, 19, '../uploads/room_69175bbb829e89.90201478.jpg', '2025-11-14 16:41:31'),
(32, 19, '../uploads/room_69175bbb848f38.95120292.jpg', '2025-11-14 16:41:31'),
(33, 20, '../uploads/room_69185ca5af4859.56450585.jpg', '2025-11-15 10:57:41'),
(34, 20, '../uploads/room_69185ca5b390d0.11816933.jpg', '2025-11-15 10:57:41');

-- --------------------------------------------------------

--
-- Table structure for table `short_term_rooms`
--

CREATE TABLE `short_term_rooms` (
  `id` int(11) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `room_type` enum('single_bed','double_bed','triple_bed') NOT NULL,
  `rent_amount` decimal(10,2) NOT NULL,
  `max_guests` int(11) NOT NULL,
  `location_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `rental_type` enum('short_term') DEFAULT 'short_term',
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `is_verified` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `short_term_rooms`
--

INSERT INTO `short_term_rooms` (`id`, `company_name`, `room_type`, `rent_amount`, `max_guests`, `location_id`, `owner_id`, `created_at`, `rental_type`, `status`, `is_verified`) VALUES
(3, 'SR Hotel', 'single_bed', '2000.00', 1, 52, 1, '2025-07-13 10:55:02', 'short_term', 'approved', 1),
(4, 'Heaven Hotel', 'double_bed', '5000.00', 2, 57, 1, '2025-08-04 12:28:13', 'short_term', 'approved', 1);

-- --------------------------------------------------------

--
-- Table structure for table `short_term_room_images`
--

CREATE TABLE `short_term_room_images` (
  `id` int(11) NOT NULL,
  `short_term_room_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `short_term_room_images`
--

INSERT INTO `short_term_room_images` (`id`, `short_term_room_id`, `image_path`, `uploaded_at`) VALUES
(3, 3, '../uploads/shortterm_68739086162c00.73798177.jpg', '2025-07-13 10:55:02'),
(4, 3, '../uploads/shortterm_6873908618f421.51316699.jpg', '2025-07-13 10:55:02'),
(5, 4, '../uploads/shortterm_6890a75d76a9d6.57057128.jpg', '2025-08-04 12:28:13'),
(6, 4, '../uploads/shortterm_6890a75d777289.11319663.jpg', '2025-08-04 12:28:13');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('user','owner','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Roshis Bhandari', 'Roshis@7', 'Roshis7@gmail.com', '$2y$10$eey2zxHdvZxnFFBQT0eSj.EFTQs9fCMWmyybKEdcEsJl5wky7pLKq', 'user', '2025-06-30 07:25:19'),
(2, 'aakash bhattarai', 'aakash123', 'aakash123@gmail.com', '$2y$10$Bo/sb6l2msv8i3DwybHgC.gawtXhzqgwx6fqBXa4ODBPhhAoliMAC', 'user', '2025-07-15 17:51:35'),
(3, 'aakash bhattarai', 'pradip123', 'pradip123@gmail.com', '$2y$10$27vpG00piU5HWimBqTjTkeiu82B/7nioiBjMTLgUlqN8gTrxzco7e', 'user', '2025-08-09 14:51:00'),
(4, 'Pawan Gupta', 'pawan12', 'pawan12@gmail.com', '$2y$10$o/StasSXf2PDlDYY0TbSI.WybrgHginYyWMX8gXS3lfTqbfRGwjC2', 'user', '2025-08-14 07:09:42'),
(5, '789 4526', 'roshan123', 'admin@gmail.com', '$2y$10$n5R7Dglin/7f3ehv70RI7ObqK88RNjANTA4Tv54hvSDNZe5JWs.p2', 'user', '2025-11-15 06:53:27'),
(6, 'jiban bhattarai', 'j123', 'j@gmail.com', '$2y$10$OU0dtP7pnj3HmJfJUYSemeV7NfqXyYdhZ8XjWsCllyAprNA2P5nJW', 'user', '2025-11-15 06:59:58'),
(7, 'vivek pun', 'vivekpun12', '123@gmail.com', '$2y$10$xPcBKl0KXvq8s6gqGiESH.1qOs/.IciJhzX1dV/JS3V/5fvZV63W.', 'user', '2025-11-15 10:34:14');

-- --------------------------------------------------------

--
-- Table structure for table `user_coupons`
--

CREATE TABLE `user_coupons` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `coupon_code` varchar(20) NOT NULL,
  `room_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_used` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `user_coupons`
--

INSERT INTO `user_coupons` (`id`, `user_id`, `booking_id`, `coupon_code`, `room_id`, `amount`, `created_at`, `is_used`) VALUES
(1, 1, 1, 'RENT-DC7A38C7', 11, '5000.00', '2025-08-03 06:15:30', 0),
(2, 1, 1, 'RENT-91AAB9C4', 11, '5000.00', '2025-08-03 07:38:04', 0),
(3, 1, 1, 'RENT-6767E00A', 11, '5000.00', '2025-08-03 07:40:56', 0),
(4, 1, 1, 'RENT-354AEC4E', 11, '5000.00', '2025-08-03 07:44:29', 0),
(6, 1, 3, 'RENT-06B9674C', 11, '5000.00', '2025-08-11 08:46:36', 0),
(22, 3, 7, 'ST-87FD7B18', NULL, '5000.00', '2025-08-13 18:06:49', 0),
(23, 4, 9, 'RENT-0942BB17', 11, '5000.00', '2025-08-14 07:23:35', 0),
(24, 4, 9, 'RENT-1DD99961', 11, '5000.00', '2025-08-14 07:26:15', 0),
(25, 1, 10, 'RENT-AF083F3C', 15, '4500.00', '2025-09-03 15:35:01', 0),
(26, 1, 11, 'RENT-C7E3F8CF', 17, '9000.00', '2025-10-28 03:10:56', 0),
(27, 1, 12, 'ST-B988FA8E', NULL, '2000.00', '2025-10-28 03:16:27', 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `fk_booking_user` (`user_id`),
  ADD KEY `fk_short_term_room` (`short_term_room_id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `owners`
--
ALTER TABLE `owners`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `token` (`token`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `owner_id` (`owner_id`),
  ADD KEY `location_id` (`location_id`);

--
-- Indexes for table `room_amenities`
--
ALTER TABLE `room_amenities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `room_availability`
--
ALTER TABLE `room_availability`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `room_facilities`
--
ALTER TABLE `room_facilities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `room_images`
--
ALTER TABLE `room_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `short_term_rooms`
--
ALTER TABLE `short_term_rooms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `location_id` (`location_id`),
  ADD KEY `owner_id` (`owner_id`);

--
-- Indexes for table `short_term_room_images`
--
ALTER TABLE `short_term_room_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `short_term_room_id` (`short_term_room_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_coupons`
--
ALTER TABLE `user_coupons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `room_id` (`room_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT for table `owners`
--
ALTER TABLE `owners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `room_amenities`
--
ALTER TABLE `room_amenities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `room_availability`
--
ALTER TABLE `room_availability`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `room_facilities`
--
ALTER TABLE `room_facilities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `room_images`
--
ALTER TABLE `room_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `short_term_rooms`
--
ALTER TABLE `short_term_rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `short_term_room_images`
--
ALTER TABLE `short_term_room_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `user_coupons`
--
ALTER TABLE `user_coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_booking_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_short_term_room` FOREIGN KEY (`short_term_room_id`) REFERENCES `short_term_rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `rooms_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rooms_ibfk_2` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`);

--
-- Constraints for table `room_amenities`
--
ALTER TABLE `room_amenities`
  ADD CONSTRAINT `room_amenities_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_availability`
--
ALTER TABLE `room_availability`
  ADD CONSTRAINT `room_availability_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_facilities`
--
ALTER TABLE `room_facilities`
  ADD CONSTRAINT `room_facilities_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_images`
--
ALTER TABLE `room_images`
  ADD CONSTRAINT `room_images_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `short_term_rooms`
--
ALTER TABLE `short_term_rooms`
  ADD CONSTRAINT `short_term_rooms_ibfk_1` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  ADD CONSTRAINT `short_term_rooms_ibfk_2` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`id`);

--
-- Constraints for table `short_term_room_images`
--
ALTER TABLE `short_term_room_images`
  ADD CONSTRAINT `short_term_room_images_ibfk_1` FOREIGN KEY (`short_term_room_id`) REFERENCES `short_term_rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_coupons`
--
ALTER TABLE `user_coupons`
  ADD CONSTRAINT `user_coupons_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_coupons_ibfk_2` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `user_coupons_ibfk_3` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
