-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 18, 2026 at 02:27 PM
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
-- Database: `barangay_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 2, 'Login', 'User logged in', '::1', '2025-12-27 16:17:12'),
(2, 2, 'Logout', 'User logged out', '::1', '2025-12-27 16:17:19'),
(3, 3, 'Login', 'User logged in', '::1', '2025-12-27 16:17:28'),
(4, 3, 'Logout', 'User logged out', '::1', '2025-12-27 16:17:35'),
(5, 1, 'Login', 'User logged in', '::1', '2025-12-27 16:17:43'),
(6, 3, 'Login', 'User logged in', '::1', '2025-12-27 16:31:33'),
(7, 3, 'Logout', 'User logged out', '::1', '2025-12-27 16:31:37'),
(8, 1, 'Login', 'User logged in', '::1', '2025-12-27 16:33:20'),
(9, 2, 'Login', 'User logged in', '::1', '2025-12-27 16:33:53'),
(10, 2, 'Logout', 'User logged out', '::1', '2025-12-27 16:34:27'),
(11, 5, 'Login', 'User logged in', '::1', '2025-12-27 16:34:58'),
(12, 5, 'Register Profile', 'Resident profile created', '::1', '2025-12-27 16:35:32'),
(13, 5, 'Logout', 'User logged out', '::1', '2025-12-27 16:35:39'),
(14, 2, 'Login', 'User logged in', '::1', '2025-12-27 16:35:51'),
(15, 2, 'Verify Resident', 'Resident ID: 1 - Status: verified', '::1', '2025-12-27 16:35:57'),
(16, 2, 'Logout', 'User logged out', '::1', '2025-12-27 16:36:34'),
(17, 5, 'Login', 'User logged in', '::1', '2025-12-27 16:36:45'),
(18, 5, 'Request Document', 'Type: Certificate of Indigency', '::1', '2025-12-27 16:37:09'),
(19, 5, 'Logout', 'User logged out', '::1', '2025-12-27 16:37:20'),
(20, 2, 'Login', 'User logged in', '::1', '2025-12-27 16:37:42'),
(21, 2, 'Process Document', 'Request ID: 1 - Status: approved', '::1', '2025-12-27 16:37:49'),
(22, 2, 'Logout', 'User logged out', '::1', '2025-12-27 16:37:52'),
(23, 5, 'Login', 'User logged in', '::1', '2025-12-27 16:37:58'),
(24, 5, 'Logout', 'User logged out', '::1', '2025-12-27 16:38:19'),
(25, 2, 'Login', 'User logged in', '::1', '2025-12-28 08:48:36'),
(26, 2, 'Logout', 'User logged out', '::1', '2025-12-28 08:54:54'),
(27, 3, 'Login', 'User logged in', '::1', '2025-12-28 08:55:01'),
(28, 3, 'Logout', 'User logged out', '::1', '2025-12-28 08:55:59'),
(29, 4, 'Login', 'User logged in', '::1', '2025-12-28 08:56:12'),
(30, 4, 'Logout', 'User logged out', '::1', '2025-12-28 08:57:21'),
(31, 6, 'Login', 'User logged in', '::1', '2025-12-28 08:59:20'),
(32, 6, 'Register Profile', 'Resident profile created', '::1', '2025-12-28 09:10:54'),
(33, 6, 'Logout', 'User logged out', '::1', '2025-12-28 09:11:32'),
(34, 2, 'Login', 'User logged in', '::1', '2025-12-28 09:11:43'),
(35, 2, 'Verify Resident', 'Resident ID: 2 - Status: verified', '::1', '2025-12-28 09:12:25'),
(36, 2, 'Logout', 'User logged out', '::1', '2025-12-28 09:23:16'),
(37, 1, 'Login', 'User logged in', '::1', '2025-12-28 09:23:25'),
(38, 1, 'Logout', 'User logged out', '::1', '2025-12-28 09:26:09'),
(39, 1, 'Login', 'User logged in', '::1', '2025-12-28 10:04:12'),
(40, 1, 'Logout', 'User logged out', '::1', '2025-12-28 10:04:17'),
(41, 3, 'Login', 'User logged in', '::1', '2025-12-28 10:04:24'),
(42, 3, 'Logout', 'User logged out', '::1', '2025-12-28 10:04:47'),
(43, 1, 'Login', 'User logged in', '::1', '2025-12-29 14:20:18'),
(44, 1, 'Logout', 'User logged out', '::1', '2025-12-29 14:20:31'),
(45, 2, 'Login', 'User logged in', '::1', '2025-12-29 14:20:39'),
(46, 2, 'Logout', 'User logged out', '::1', '2025-12-29 14:31:30'),
(47, 2, 'Login', 'User logged in', '::1', '2025-12-29 14:38:24'),
(48, 2, 'Logout', 'User logged out', '::1', '2025-12-29 14:41:06'),
(49, 3, 'Login', 'User logged in', '::1', '2025-12-29 14:41:11'),
(50, 3, 'Logout', 'User logged out', '::1', '2025-12-29 14:43:04'),
(51, 2, 'Login', 'User logged in', '::1', '2025-12-29 14:43:28'),
(52, 2, 'Logout', 'User logged out', '::1', '2025-12-29 14:45:27'),
(53, 5, 'Login', 'User logged in', '::1', '2025-12-29 14:45:35'),
(54, 5, 'Logout', 'User logged out', '::1', '2025-12-29 14:46:27'),
(55, 6, 'Login', 'User logged in', '::1', '2025-12-29 14:46:39'),
(56, 6, 'Logout', 'User logged out', '::1', '2025-12-29 14:49:46'),
(57, 4, 'Login', 'User logged in', '::1', '2025-12-29 14:52:10'),
(58, 4, 'Logout', 'User logged out', '::1', '2025-12-29 14:58:08'),
(59, 2, 'Login', 'User logged in', '::1', '2025-12-30 04:15:45'),
(60, 2, 'Logout', 'User logged out', '::1', '2025-12-30 04:17:02'),
(61, 2, 'Login', 'User logged in', '::1', '2025-12-30 04:26:28'),
(62, 2, 'Logout', 'User logged out', '::1', '2025-12-30 05:10:39'),
(63, 2, 'Login', 'User logged in', '::1', '2025-12-30 05:10:46'),
(64, 2, 'Logout', 'User logged out', '::1', '2025-12-30 06:23:43'),
(65, 3, 'Login', 'User logged in', '::1', '2025-12-30 06:24:22'),
(66, 3, 'Logout', 'User logged out', '::1', '2025-12-30 06:24:30'),
(67, 2, 'Login', 'User logged in', '::1', '2025-12-30 06:24:59'),
(68, 2, 'Logout', 'User logged out', '::1', '2025-12-30 06:25:35'),
(69, 1, 'Login', 'User logged in', '::1', '2025-12-30 06:40:49'),
(70, 1, 'Logout', 'User logged out', '::1', '2025-12-30 06:40:53'),
(71, 2, 'Login', 'User logged in', '::1', '2025-12-30 06:41:25'),
(72, 2, 'Release Document', 'Request ID: 1', '::1', '2025-12-30 06:41:41'),
(73, 2, 'Logout', 'User logged out', '::1', '2025-12-30 06:41:54'),
(74, 4, 'Login', 'User logged in', '::1', '2025-12-30 06:42:02'),
(75, 4, 'Logout', 'User logged out', '::1', '2025-12-30 06:42:15'),
(76, 2, 'Login', 'User logged in', '::1', '2025-12-30 06:44:53'),
(77, 2, 'Logout', 'User logged out', '::1', '2025-12-30 06:45:01'),
(78, 7, 'Login', 'User logged in', '::1', '2025-12-30 06:45:27'),
(79, 7, 'Register Profile', 'Resident profile created', '::1', '2025-12-30 06:47:27'),
(80, 7, 'Logout', 'User logged out', '::1', '2025-12-30 06:47:32'),
(81, 2, 'Login', 'User logged in', '::1', '2025-12-30 06:47:43'),
(82, 2, 'Verify Resident', 'Resident ID: 3 - Status: verified', '::1', '2025-12-30 06:47:50'),
(83, 2, 'Logout', 'User logged out', '::1', '2025-12-30 06:48:13'),
(84, 2, 'Login', 'User logged in', '::1', '2026-01-07 02:43:03'),
(85, 2, 'Logout', 'User logged out', '::1', '2026-01-07 02:46:41'),
(86, 3, 'Login', 'User logged in', '::1', '2026-01-07 02:46:48'),
(87, 3, 'Logout', 'User logged out', '::1', '2026-01-07 02:50:21'),
(88, 2, 'Login', 'User logged in', '::1', '2026-01-07 02:50:41'),
(89, 2, 'Logout', 'User logged out', '::1', '2026-01-07 02:56:02'),
(90, 7, 'Login', 'User logged in', '::1', '2026-01-07 02:56:29'),
(91, 7, 'Request Document', 'Type: Barangay Clearance', '::1', '2026-01-07 02:57:01'),
(92, 7, 'Logout', 'User logged out', '::1', '2026-01-07 02:57:22'),
(93, 2, 'Login', 'User logged in', '::1', '2026-01-07 02:57:36'),
(94, 2, 'Process Document', 'Request ID: 2 - Status: approved', '::1', '2026-01-07 02:57:51'),
(95, 2, 'Process Document', 'Request ID: 2 - Status: approved', '::1', '2026-01-07 03:01:06'),
(96, 2, 'Logout', 'User logged out', '::1', '2026-01-07 03:12:16'),
(97, 4, 'Login', 'User logged in', '::1', '2026-01-07 03:12:21'),
(98, 4, 'Logout', 'User logged out', '::1', '2026-01-07 03:12:52'),
(99, 2, 'Login', 'User logged in', '::1', '2026-01-07 03:13:00'),
(100, 2, 'Logout', 'User logged out', '::1', '2026-01-07 03:22:24'),
(101, 4, 'Login', 'User logged in', '::1', '2026-01-07 03:22:33'),
(102, 4, 'Logout', 'User logged out', '::1', '2026-01-07 03:36:19'),
(103, 2, 'Login', 'User logged in', '::1', '2026-01-07 03:37:17'),
(104, 2, 'Logout', 'User logged out', '::1', '2026-01-07 04:06:10'),
(105, 7, 'Login', 'User logged in', '::1', '2026-01-07 04:06:39'),
(106, 7, 'Logout', 'User logged out', '::1', '2026-01-07 04:57:18'),
(107, 2, 'Login', 'User logged in', '::1', '2026-01-07 05:13:26'),
(108, 2, 'Logout', 'User logged out', '::1', '2026-01-07 05:14:03'),
(109, 6, 'Login', 'User logged in', '::1', '2026-01-07 05:14:09'),
(110, 6, 'Request Document', 'Type: Barangay Clearance', '::1', '2026-01-07 05:15:43'),
(111, 6, 'Logout', 'User logged out', '::1', '2026-01-07 05:15:52'),
(112, 2, 'Login', 'User logged in', '::1', '2026-01-07 05:15:58'),
(113, 2, 'Process Document', 'Request ID: 3 - Status: approved', '::1', '2026-01-07 05:19:06'),
(114, 2, 'Logout', 'User logged out', '::1', '2026-01-07 06:08:41'),
(115, 6, 'Login', 'User logged in', '::1', '2026-01-07 06:08:56'),
(116, 6, 'Request Document', 'Type: Barangay Clearance', '::1', '2026-01-07 06:16:03'),
(117, 6, 'Logout', 'User logged out', '::1', '2026-01-07 06:18:28'),
(118, 4, 'Login', 'User logged in', '::1', '2026-01-07 06:18:37'),
(119, 4, 'Logout', 'User logged out', '::1', '2026-01-07 06:51:05'),
(120, 3, 'Login', 'User logged in', '::1', '2026-01-07 06:51:10'),
(121, 3, 'Logout', 'User logged out', '::1', '2026-01-07 06:51:22'),
(122, 3, 'Login', 'User logged in', '::1', '2026-01-07 07:07:50'),
(123, 3, 'Logout', 'User logged out', '::1', '2026-01-07 07:57:20'),
(124, 4, 'Login', 'User logged in', '::1', '2026-01-07 07:57:26'),
(125, 4, 'Logout', 'User logged out', '::1', '2026-01-07 07:57:33'),
(126, 3, 'Login', 'User logged in', '::1', '2026-01-07 07:57:38'),
(127, 3, 'Logout', 'User logged out', '::1', '2026-01-07 08:29:00'),
(128, 2, 'Login', 'User logged in', '::1', '2026-01-07 08:29:07'),
(129, 2, 'Logout', 'User logged out', '::1', '2026-01-07 09:01:07'),
(130, 2, 'Login', 'User logged in', '::1', '2026-01-07 14:49:07'),
(131, 2, 'Logout', 'User logged out', '::1', '2026-01-07 14:50:49'),
(132, 3, 'Login', 'User logged in', '::1', '2026-01-07 14:50:54'),
(133, 3, 'Logout', 'User logged out', '::1', '2026-01-07 14:51:21'),
(134, 6, 'Login', 'User logged in', '::1', '2026-01-07 14:51:35'),
(135, 6, 'File Complaint', 'Type: Physical Injury', '::1', '2026-01-07 14:52:26'),
(136, 6, 'Logout', 'User logged out', '::1', '2026-01-07 14:59:00'),
(137, 2, 'Login', 'User logged in', '::1', '2026-01-07 14:59:08'),
(138, 2, 'Logout', 'User logged out', '::1', '2026-01-07 15:04:47'),
(139, 2, 'Login', 'User logged in', '::1', '2026-01-07 15:07:50'),
(140, 2, 'Logout', 'User logged out', '::1', '2026-01-07 15:08:37'),
(141, 2, 'Login', 'User logged in', '::1', '2026-01-08 08:41:20'),
(142, 2, 'Logout', 'User logged out', '::1', '2026-01-08 08:41:43'),
(143, 2, 'Login', 'User logged in', '::1', '2026-01-08 08:42:22'),
(144, 2, 'Logout', 'User logged out', '::1', '2026-01-08 08:42:34'),
(145, 1, 'Login', 'User logged in', '::1', '2026-01-08 08:42:38'),
(146, 1, 'Logout', 'User logged out', '::1', '2026-01-08 08:43:18'),
(147, 6, 'Login', 'User logged in', '::1', '2026-01-08 08:43:36'),
(148, 6, 'Logout', 'User logged out', '::1', '2026-01-08 08:44:46'),
(149, 8, 'Login', 'User logged in', '::1', '2026-01-08 08:45:35'),
(150, 8, 'Register Profile', 'Resident profile created', '::1', '2026-01-08 08:46:38'),
(151, 8, 'Logout', 'User logged out', '::1', '2026-01-08 08:46:49'),
(152, 2, 'Login', 'User logged in', '::1', '2026-01-08 13:20:42'),
(153, 2, 'Logout', 'User logged out', '::1', '2026-01-08 14:34:42'),
(154, 5, 'Login', 'User logged in', '::1', '2026-01-08 14:35:17'),
(155, 5, 'Logout', 'User logged out', '::1', '2026-01-08 14:36:14'),
(156, 2, 'Login', 'User logged in', '::1', '2026-01-08 14:36:20'),
(157, 2, 'Logout', 'User logged out', '::1', '2026-01-08 14:45:56'),
(158, 5, 'Login', 'User logged in', '::1', '2026-01-08 14:46:07'),
(159, 5, 'Logout', 'User logged out', '::1', '2026-01-08 14:46:35'),
(160, 1, 'Login', 'User logged in', '::1', '2026-01-09 06:06:06'),
(161, 1, 'Logout', 'User logged out', '::1', '2026-01-09 06:15:07'),
(162, 3, 'Login', 'User logged in', '::1', '2026-01-09 06:15:15'),
(163, 3, 'Logout', 'User logged out', '::1', '2026-01-09 06:17:07'),
(164, 2, 'Login', 'User logged in', '::1', '2026-01-09 06:17:12'),
(165, 2, 'Logout', 'User logged out', '::1', '2026-01-09 06:18:43'),
(166, 4, 'Login', 'User logged in', '::1', '2026-01-09 06:18:50'),
(167, 4, 'Logout', 'User logged out', '::1', '2026-01-09 06:20:49'),
(168, 5, 'Login', 'User logged in', '::1', '2026-01-09 06:20:58'),
(169, 5, 'Logout', 'User logged out', '::1', '2026-01-09 06:23:29'),
(170, 2, 'Login', 'User logged in', '::1', '2026-01-09 06:27:38'),
(171, 2, 'Logout', 'User logged out', '::1', '2026-01-09 06:27:49'),
(172, 6, 'Login', 'User logged in', '::1', '2026-01-09 06:28:01'),
(173, 6, 'Logout', 'User logged out', '::1', '2026-01-09 07:50:17'),
(174, 2, 'Login', 'User logged in', '::1', '2026-01-09 07:50:23'),
(175, 2, 'Logout', 'User logged out', '::1', '2026-01-09 08:17:08'),
(176, 4, 'Login', 'User logged in', '::1', '2026-01-09 08:17:18'),
(177, 4, 'Logout', 'User logged out', '::1', '2026-01-09 08:17:22'),
(178, 2, 'Login', 'User logged in', '::1', '2026-01-09 08:17:32'),
(179, 2, 'Logout', 'User logged out', '::1', '2026-01-09 09:04:05'),
(180, 6, 'Login', 'User logged in', '::1', '2026-01-09 09:04:33'),
(181, 6, 'Logout', 'User logged out', '::1', '2026-01-09 09:12:30'),
(182, 2, 'Login', 'User logged in', '::1', '2026-01-09 09:14:34'),
(183, 2, 'Logout', 'User logged out', '::1', '2026-01-09 09:30:41'),
(184, 2, 'Login', 'User logged in', '::1', '2026-01-09 16:09:05'),
(185, 2, 'Record Payment', 'Request ID: 2 - Amount: ₱50.00 - Method: Cash', '::1', '2026-01-09 16:09:40'),
(186, 2, 'Update Document Price', 'Barangay Clearance = ₱75.00', '::1', '2026-01-09 16:09:44'),
(187, 2, 'Add Household', 'Household Head ID: 2', '::1', '2026-01-09 16:10:23'),
(188, 2, 'Update Document Price', 'Barangay Clearance = ₱50.00', '::1', '2026-01-09 16:23:05'),
(189, 2, 'Logout', 'User logged out', '::1', '2026-01-09 16:28:48'),
(190, 2, 'Login', 'User logged in', '::1', '2026-01-10 10:49:03'),
(191, 2, 'Update Document Price', 'Barangay Clearance = ₱500', '::1', '2026-01-10 11:31:57'),
(192, 2, 'Add Household', 'Household Head ID: 2', '::1', '2026-01-10 11:32:26'),
(193, 2, 'Update Complaint Status', 'Complaint ID: 1 - Status: investigating', '::1', '2026-01-10 11:32:50'),
(194, 2, 'Update Document Price', 'Barangay Clearance = ₱50', '::1', '2026-01-10 11:36:31'),
(195, 2, 'Update Complaint Status', 'Complaint ID: 1 - Status: resolved', '::1', '2026-01-10 11:36:46'),
(196, 2, 'Logout', 'User logged out', '::1', '2026-01-10 11:39:03'),
(197, 5, 'Login', 'User logged in', '::1', '2026-01-10 11:39:10'),
(198, 5, 'Request Document', 'Type: Barangay Clearance', '::1', '2026-01-10 11:39:39'),
(199, 5, 'File Complaint', 'Type: Property Damage', '::1', '2026-01-10 11:40:23'),
(200, 5, 'Logout', 'User logged out', '::1', '2026-01-10 11:40:30'),
(201, 4, 'Login', 'User logged in', '::1', '2026-01-10 11:40:45'),
(202, 4, 'Logout', 'User logged out', '::1', '2026-01-10 11:44:22'),
(203, 2, 'Login', 'User logged in', '::1', '2026-01-10 11:44:26'),
(204, 2, 'Process Document', 'Request ID: 5 - Status: rejected', '::1', '2026-01-10 12:11:54'),
(205, 2, 'Verify Resident', 'Resident ID: 4 - Status: rejected', '::1', '2026-01-10 12:12:09'),
(206, 2, 'Verify Resident', 'Resident ID: 4 - Status: rejected', '::1', '2026-01-10 12:28:13'),
(207, 2, 'Logout', 'User logged out', '::1', '2026-01-10 12:41:54'),
(208, 2, 'Login', 'User logged in', '::1', '2026-01-12 14:24:28'),
(209, 2, 'Record Payment', 'Request ID: 3 | Amount: ₱50.00 | Method: cash', '::1', '2026-01-12 15:30:38'),
(210, 2, 'Process Document', 'Request ID: 4 - Status: approved', '::1', '2026-01-12 15:30:57'),
(211, 2, 'Logout', 'User logged out', '::1', '2026-01-12 15:36:27'),
(212, 2, 'Login', 'User logged in', '::1', '2026-01-14 12:27:03'),
(213, 2, 'Release Document', 'Request ID: 2', '::1', '2026-01-14 13:05:47'),
(214, 2, 'Release Document', 'Request ID: 2', '::1', '2026-01-14 13:08:52'),
(215, 2, 'Record Payment', 'Request ID: 4 | ₱50 | Cash', '::1', '2026-01-14 13:24:11'),
(216, 2, 'Record Payment', 'Request ID: 4 | ₱50 | Cash', '::1', '2026-01-14 13:25:04'),
(217, 2, 'Logout', 'User logged out', '::1', '2026-01-14 13:25:22'),
(218, 7, 'Login', 'User logged in', '::1', '2026-01-14 13:25:31'),
(219, 7, 'Request Document', 'Type: Barangay ID', '::1', '2026-01-14 13:25:49'),
(220, 7, 'Logout', 'User logged out', '::1', '2026-01-14 13:25:58'),
(221, 2, 'Login', 'User logged in', '::1', '2026-01-14 13:26:03'),
(222, 2, 'Record Payment', 'Request ID: 6 | ₱100 | GCash', '::1', '2026-01-14 13:26:42'),
(223, 2, 'Record Payment', 'Request ID: 6 | ₱100 | GCash', '::1', '2026-01-14 13:31:20'),
(224, 2, 'Logout', 'User logged out', '::1', '2026-01-14 13:32:17'),
(225, 5, 'Login', 'User logged in', '::1', '2026-01-15 13:20:22'),
(226, 5, 'Request Document', 'Type: Certificate of Indigency', '::1', '2026-01-15 13:20:37'),
(227, 5, 'Logout', 'User logged out', '::1', '2026-01-15 13:20:48'),
(228, 2, 'Login', 'User logged in', '::1', '2026-01-15 13:20:59'),
(229, 2, 'Record Payment', 'Request ID: 7 | ₱0 | Cash', '::1', '2026-01-15 13:21:35'),
(230, 2, 'Record Payment', 'Request ID: 7 | ₱0 | Cash', '::1', '2026-01-15 14:14:45'),
(231, 2, 'Logout', 'User logged out', '::1', '2026-01-15 14:15:06'),
(232, 6, 'Login', 'User logged in', '::1', '2026-01-15 14:15:12'),
(233, 6, 'Request Document', 'Type: Barangay ID', '::1', '2026-01-15 14:15:25'),
(234, 6, 'Request Document', 'Type: Barangay Clearance', '::1', '2026-01-15 14:15:32'),
(235, 6, 'Request Document', 'Type: Certificate of Residency', '::1', '2026-01-15 14:15:40'),
(236, 6, 'Logout', 'User logged out', '::1', '2026-01-15 14:15:43'),
(237, 2, 'Login', 'User logged in', '::1', '2026-01-15 14:15:53'),
(238, 2, 'Record Payment', 'Request ID: 10 | ₱30 | Cash', '::1', '2026-01-15 14:25:59'),
(239, 2, 'Record Payment', 'Request ID: 9 | ₱50 | Cash', '::1', '2026-01-15 14:26:41'),
(240, 2, 'Record Payment', 'Request ID: 8 | ₱100 | Cash', '::1', '2026-01-15 14:26:47'),
(241, 2, 'Logout', 'User logged out', '::1', '2026-01-15 14:27:12'),
(242, 2, 'Login', 'User logged in', '::1', '2026-01-17 09:04:32'),
(243, 2, 'Logout', 'User logged out', '::1', '2026-01-17 09:04:54'),
(244, 6, 'Login', 'User logged in', '::1', '2026-01-17 09:05:03'),
(245, 6, 'Request Document', 'Type: Certificate of Indigency', '::1', '2026-01-17 09:05:19'),
(246, 6, 'Logout', 'User logged out', '::1', '2026-01-17 09:05:37'),
(247, 2, 'Login', 'User logged in', '::1', '2026-01-17 09:05:42'),
(248, 2, 'Record Payment', 'Request ID: 11 | ₱0 | Cash', '::1', '2026-01-17 09:06:10'),
(249, 2, 'Record Payment', 'Request ID: 11 | ₱0 | Cash', '::1', '2026-01-17 09:29:39'),
(250, 2, 'Add Household', 'Household Head ID: 3', '::1', '2026-01-17 09:40:36'),
(251, 2, 'Add Household', 'Household Head ID: 3', '::1', '2026-01-17 09:42:34'),
(252, 2, 'Delete Household', 'Household ID: 4', '::1', '2026-01-17 09:46:05'),
(253, 2, 'Delete Household', 'Household ID: 2', '::1', '2026-01-17 09:46:11'),
(254, 2, 'Delete Household', 'Household ID: 2', '::1', '2026-01-17 09:50:52'),
(255, 2, 'Add Household', 'Household Head ID: 3', '::1', '2026-01-17 09:58:21'),
(256, 2, 'Delete Household', 'Household ID: 5', '::1', '2026-01-17 09:58:28'),
(257, 2, 'Add Household', 'Household Head ID: 3', '::1', '2026-01-17 09:58:36'),
(258, 2, 'Delete Household', 'Household ID: 1', '::1', '2026-01-17 10:20:45'),
(259, 2, 'Delete Household', 'Household ID: 1', '::1', '2026-01-17 10:22:11'),
(260, 2, 'Add Household', 'Household Head ID: 2', '::1', '2026-01-17 10:22:49'),
(261, 2, 'Logout', 'User logged out', '::1', '2026-01-17 10:23:12'),
(262, 2, 'Login', 'User logged in', '::1', '2026-01-18 12:40:52'),
(263, 2, 'Logout', 'User logged out', '::1', '2026-01-18 12:59:40'),
(264, 2, 'Login', 'User logged in', '::1', '2026-01-18 12:59:45');

-- --------------------------------------------------------

--
-- Table structure for table `blotter_records`
--

CREATE TABLE `blotter_records` (
  `id` int(11) NOT NULL,
  `complainant_id` int(11) NOT NULL,
  `respondent_name` varchar(100) NOT NULL,
  `incident_date` date NOT NULL,
  `incident_time` time DEFAULT NULL,
  `incident_location` text NOT NULL,
  `incident_type` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `status` enum('pending','investigating','resolved','dismissed') DEFAULT 'pending',
  `recorded_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `remarks` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blotter_records`
--

INSERT INTO `blotter_records` (`id`, `complainant_id`, `respondent_name`, `incident_date`, `incident_time`, `incident_location`, `incident_type`, `description`, `status`, `recorded_by`, `created_at`, `remarks`, `updated_at`) VALUES
(1, 2, 'sample', '2026-01-07', '10:00:00', 'beside my house', 'Physical Injury', 'sample complaint.', 'resolved', 6, '2026-01-07 14:52:26', '', '2026-01-10 11:36:46'),
(2, 1, 'sample', '2026-01-02', '10:02:00', 'beside my house', 'Property Damage', 'sample', 'pending', 5, '2026-01-10 11:40:23', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `document_prices`
--

CREATE TABLE `document_prices` (
  `id` int(11) NOT NULL,
  `document_type` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_prices`
--

INSERT INTO `document_prices` (`id`, `document_type`, `price`, `updated_at`) VALUES
(1, 'Barangay Clearance', 50.00, '2026-01-10 11:36:31'),
(2, 'Certificate of Residency', 30.00, '2026-01-09 07:02:30'),
(3, 'Certificate of Indigency', 0.00, '2026-01-09 07:02:30'),
(4, 'Business Permit', 200.00, '2026-01-09 07:02:30'),
(5, 'Barangay ID', 100.00, '2026-01-09 07:02:30');

-- --------------------------------------------------------

--
-- Table structure for table `document_pricing`
--

CREATE TABLE `document_pricing` (
  `id` int(11) NOT NULL,
  `document_type` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_pricing`
--

INSERT INTO `document_pricing` (`id`, `document_type`, `price`, `created_at`, `updated_at`) VALUES
(1, 'Barangay Clearance', 50.00, '2026-01-10 12:39:47', '2026-01-10 12:39:47'),
(2, 'Certificate of Residency', 30.00, '2026-01-10 12:39:47', '2026-01-10 12:39:47'),
(3, 'Certificate of Indigency', 20.00, '2026-01-10 12:39:47', '2026-01-10 12:39:47'),
(4, 'Business Permit', 100.00, '2026-01-10 12:39:47', '2026-01-10 12:39:47'),
(5, 'Barangay ID', 50.00, '2026-01-10 12:39:47', '2026-01-10 12:39:47');

-- --------------------------------------------------------

--
-- Table structure for table `document_requests`
--

CREATE TABLE `document_requests` (
  `id` int(11) NOT NULL,
  `resident_id` int(11) NOT NULL,
  `document_type` enum('Barangay Clearance','Certificate of Residency','Certificate of Indigency','Business Permit','Barangay ID') NOT NULL,
  `purpose` text NOT NULL,
  `status` enum('pending','processing','approved','rejected','released') DEFAULT 'pending',
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_by` int(11) DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `payment_status` varchar(20) DEFAULT 'unpaid',
  `payment_amount` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_requests`
--

INSERT INTO `document_requests` (`id`, `resident_id`, `document_type`, `purpose`, `status`, `request_date`, `processed_by`, `processed_at`, `approved_by`, `approved_at`, `released_at`, `remarks`, `payment_status`, `payment_amount`, `payment_method`, `payment_date`) VALUES
(2, 3, 'Barangay Clearance', 'for nbi purpose', 'released', '2026-01-07 02:57:01', 2, '2026-01-07 03:01:06', NULL, NULL, '2026-01-14 13:08:52', '', 'unpaid', 50.00, 'Cash', '2026-01-10 00:09:40'),
(3, 2, 'Barangay Clearance', 'need kopo for my work kasi mag apply ako', 'approved', '2026-01-07 05:15:43', 2, '2026-01-07 05:19:06', NULL, NULL, NULL, '', 'paid', 50.00, 'cash', '2026-01-12 23:30:38'),
(4, 2, 'Barangay Clearance', 'test sample', 'approved', '2026-01-07 06:16:03', 2, '2026-01-12 15:30:57', NULL, NULL, NULL, '', 'paid', 50.00, 'Cash', '2026-01-14 21:25:04'),
(6, 3, 'Barangay ID', 'test', 'released', '2026-01-14 13:25:49', 2, '2026-01-14 13:26:19', NULL, NULL, '2026-01-14 13:31:36', '', 'paid', 100.00, 'GCash', '2026-01-14 21:31:20'),
(7, 1, 'Certificate of Indigency', 'need for work', 'released', '2026-01-15 13:20:37', 2, '2026-01-15 13:21:16', NULL, NULL, '2026-01-15 14:14:53', '', 'paid', 0.00, 'Cash', '2026-01-15 22:14:45'),
(8, 2, 'Barangay ID', 'sample', 'released', '2026-01-15 14:15:25', 2, '2026-01-15 14:26:25', NULL, NULL, '2026-01-17 09:39:55', '', 'paid', 100.00, 'Cash', '2026-01-15 22:26:47'),
(9, 2, 'Barangay Clearance', 'test', 'approved', '2026-01-15 14:15:32', 2, '2026-01-15 14:26:09', NULL, NULL, NULL, '', 'paid', 50.00, 'Cash', '2026-01-15 22:26:41'),
(10, 2, 'Certificate of Residency', 'testing', 'approved', '2026-01-15 14:15:40', 2, '2026-01-15 14:16:03', NULL, NULL, NULL, '', 'paid', 30.00, 'Cash', '2026-01-15 22:25:59'),
(11, 2, 'Certificate of Indigency', 'test', 'released', '2026-01-17 09:05:19', 2, '2026-01-17 09:06:01', NULL, NULL, '2026-01-17 09:29:50', '', 'paid', 0.00, 'Cash', '2026-01-17 17:29:39');

-- --------------------------------------------------------

--
-- Table structure for table `households`
--

CREATE TABLE `households` (
  `id` int(11) NOT NULL,
  `household_head_id` int(11) NOT NULL,
  `address` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `households`
--

INSERT INTO `households` (`id`, `household_head_id`, `address`, `description`, `created_at`) VALUES
(3, 3, '351 Saint Peter Street Tondo Manila', 'lived since 2004\r\n', '2026-01-17 09:40:36'),
(7, 2, '1 Lopez Jaena', 'sample', '2026-01-17 10:22:49');

-- --------------------------------------------------------

--
-- Table structure for table `officials`
--

CREATE TABLE `officials` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `position` varchar(100) NOT NULL,
  `term_start` date NOT NULL,
  `term_end` date DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `request_id` int(11) NOT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('Cash','GCash','Bank Transfer') NOT NULL DEFAULT 'Cash',
  `payment_status` enum('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `payment_date` datetime DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `residents`
--

CREATE TABLE `residents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `civil_status` enum('Single','Married','Widowed','Separated') NOT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `address` text NOT NULL,
  `purok` varchar(50) DEFAULT NULL,
  `is_verified` enum('pending','verified','rejected') DEFAULT 'pending',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `residents`
--

INSERT INTO `residents` (`id`, `user_id`, `first_name`, `middle_name`, `last_name`, `suffix`, `date_of_birth`, `gender`, `civil_status`, `contact_number`, `address`, `purok`, `is_verified`, `verified_by`, `verified_at`, `created_at`) VALUES
(1, 5, 'sample name', 'sample middle', 'sample last', 'sample', '2004-09-02', 'Male', 'Single', '123123124125', 'sample', '1', 'verified', 2, '2025-12-27 16:35:57', '2025-12-27 16:35:32'),
(2, 6, 'Jovylene', 'Tolosa', 'Siacor', '', '2004-09-07', 'Female', 'Single', '09123456789', '1 lopez Jaena', 'N/A', 'verified', 2, '2025-12-28 09:12:25', '2025-12-28 09:10:54'),
(3, 7, 'John Joshua', 'Tupaz', 'Bandola', '', '2004-09-02', 'Male', 'Single', '09123456879', 'sample address', 'N/A', 'verified', 2, '2025-12-30 06:47:50', '2025-12-30 06:47:27'),
(4, 8, 'John Joshua', 'TUPAZ', 'Bandola', '', '2004-09-02', 'Male', 'Single', '09123456789', 'sample address', '1', 'rejected', 2, '2026-01-10 12:28:13', '2026-01-08 08:46:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','captain','secretary','staff','resident') NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `email`, `status`, `created_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'admin@barangay.gov', 'active', '2025-12-27 16:08:43'),
(2, 'secretary', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'secretary', 'secretary@barangay.gov', 'active', '2025-12-27 16:08:43'),
(3, 'captain', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'captain', 'captain@barangay.gov', 'active', '2025-12-27 16:08:43'),
(4, 'staff', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'staff@barangay.gov', 'active', '2025-12-27 16:08:43'),
(5, 'sampleuser', '$2y$10$lC2bb.XqeLCaqDPzk7dTwuFTRhDzq1.8S/4XlkuUmYYmsif62HYPK', 'resident', 'sampleuser12@mail.com', 'active', '2025-12-27 16:34:49'),
(6, 'jovylene', '$2y$10$ajYZjiVwgm1VvxW.83nuhuqTHbdt356200CBweKsSjLRiRnQ2hhVK', 'resident', 'jovylenesiacor@gmail.com', 'active', '2025-12-28 08:59:06'),
(7, 'joshua', '$2y$10$1spF4iKZgdZ5Gn46o8rVyOPBd7ypk85Z.2xASr0S2ZVf52STKMswm', 'resident', 'johnbandola444@gmail.com', 'active', '2025-12-30 06:45:21'),
(8, 'john', '$2y$10$vO2qJaguI521GbqkYqE5JO4Tr2Dt7oXYuBeWdpCvNSD8WIFdcXwtq', 'resident', 'john@joshua.com', 'active', '2026-01-08 08:45:30');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `blotter_records`
--
ALTER TABLE `blotter_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `complainant_id` (`complainant_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `document_prices`
--
ALTER TABLE `document_prices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_type` (`document_type`);

--
-- Indexes for table `document_pricing`
--
ALTER TABLE `document_pricing`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_type` (`document_type`);

--
-- Indexes for table `document_requests`
--
ALTER TABLE `document_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `resident_id` (`resident_id`),
  ADD KEY `processed_by` (`processed_by`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `idx_payment_status` (`payment_status`);

--
-- Indexes for table `households`
--
ALTER TABLE `households`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_household_head` (`household_head_id`),
  ADD KEY `household_head_id` (`household_head_id`);

--
-- Indexes for table `officials`
--
ALTER TABLE `officials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `request_id` (`request_id`),
  ADD KEY `processed_by` (`processed_by`);

--
-- Indexes for table `residents`
--
ALTER TABLE `residents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=265;

--
-- AUTO_INCREMENT for table `blotter_records`
--
ALTER TABLE `blotter_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `document_prices`
--
ALTER TABLE `document_prices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `document_pricing`
--
ALTER TABLE `document_pricing`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `document_requests`
--
ALTER TABLE `document_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `households`
--
ALTER TABLE `households`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `officials`
--
ALTER TABLE `officials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `residents`
--
ALTER TABLE `residents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `blotter_records`
--
ALTER TABLE `blotter_records`
  ADD CONSTRAINT `blotter_records_ibfk_1` FOREIGN KEY (`complainant_id`) REFERENCES `residents` (`id`),
  ADD CONSTRAINT `blotter_records_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `document_requests`
--
ALTER TABLE `document_requests`
  ADD CONSTRAINT `document_requests_ibfk_1` FOREIGN KEY (`resident_id`) REFERENCES `residents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `document_requests_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `document_requests_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `households`
--
ALTER TABLE `households`
  ADD CONSTRAINT `fk_household_head` FOREIGN KEY (`household_head_id`) REFERENCES `residents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `officials`
--
ALTER TABLE `officials`
  ADD CONSTRAINT `officials_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payment_request` FOREIGN KEY (`request_id`) REFERENCES `document_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payment_user` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `residents`
--
ALTER TABLE `residents`
  ADD CONSTRAINT `residents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `residents_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
