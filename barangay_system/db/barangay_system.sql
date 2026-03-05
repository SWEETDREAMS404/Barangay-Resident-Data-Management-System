-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 05, 2026 at 08:30 AM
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
(666, 16, 'Request Document', 'Type: Barangay Clearance | Payment: Cash', '::1', '2026-03-05 07:04:11'),
(667, 16, 'File Complaint', 'Type: Verbal Abuse', '::1', '2026-03-05 07:06:02'),
(668, 2, 'Logout', 'User logged out', '::1', '2026-03-05 07:15:36'),
(669, 4, 'Login', 'User logged in', '::1', '2026-03-05 07:15:42'),
(670, 4, 'Logout', 'User logged out', '::1', '2026-03-05 07:16:28'),
(671, 3, 'Login', 'User logged in', '::1', '2026-03-05 07:16:33'),
(672, 3, 'Logout', 'User logged out', '::1', '2026-03-05 07:16:51'),
(673, 17, 'Login', 'User logged in', '::1', '2026-03-05 07:16:54'),
(674, 17, 'Request Document', 'Type: Certificate of Residency | Payment: GCash', '::1', '2026-03-05 07:17:22'),
(675, 17, 'File Complaint', 'Type: Property Damage', '::1', '2026-03-05 07:18:07'),
(676, 17, 'File Complaint', 'Type: Noise Complaint', '::1', '2026-03-05 07:22:24'),
(677, 16, 'Logout', 'User logged out', '::1', '2026-03-05 07:22:43'),
(678, 2, 'Login', 'User logged in', '::1', '2026-03-05 07:22:49'),
(679, 2, 'Logout', 'User logged out', '::1', '2026-03-05 07:23:01'),
(680, 17, 'Logout', 'User logged out', '::1', '2026-03-05 07:29:47');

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
(6, 11, 'sample', '2025-09-09', '07:00:00', 'beside my house', 'Physical Injury', 'sample description', 'dismissed', 2, '2026-02-05 13:08:38', '', '2026-02-05 13:19:44'),
(7, 12, 'Botcha', '2025-02-09', '10:30:00', 'beside my house', 'Boundary Dispute', 'Parking his car over my boundary', 'resolved', 2, '2026-02-05 13:16:53', 'The problem is resolved now.', '2026-02-05 13:20:45'),
(9, 16, 'jovy', '2026-02-17', '11:00:00', 'beside my house', 'Noise Complaint', 'late night videoke', 'resolved', 2, '2026-02-18 07:32:27', '', '2026-02-18 07:42:29'),
(10, 16, 'jovy', '2026-02-17', '11:00:00', 'beside my house', 'Noise Complaint', 'late night videoke', 'pending', 21, '2026-02-18 07:39:21', NULL, NULL),
(16, 11, 'Joshua', '2026-03-05', '15:05:00', 'Inside my house', 'Verbal Abuse', 'had a heated argument', 'pending', 16, '2026-03-05 07:06:02', NULL, NULL),
(17, 12, 'Botcha', '2026-03-05', '15:17:00', 'beside my house', 'Property Damage', 'vandalizing my wall', 'pending', 17, '2026-03-05 07:18:07', NULL, NULL),
(18, 12, 'Botcha', '2026-03-04', '03:17:00', 'beside my house', 'Noise Complaint', 'they are playing videoke the entire midnight!', 'pending', 17, '2026-03-05 07:22:24', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `complaint_investigations`
--

CREATE TABLE `complaint_investigations` (
  `id` int(11) NOT NULL,
  `complaint_id` int(11) NOT NULL,
  `part_number` int(11) NOT NULL DEFAULT 1,
  `status` varchar(50) NOT NULL,
  `remarks` text DEFAULT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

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
(1, 'Barangay Clearance', 80.00, '2026-02-18 01:11:00'),
(2, 'Certificate of Residency', 30.00, '2026-01-09 07:02:30'),
(3, 'Certificate of Indigency', 0.00, '2026-01-09 07:02:30'),
(4, 'Business Permit', 200.00, '2026-01-09 07:02:30'),
(5, 'Barangay ID', 100.00, '2026-01-09 07:02:30');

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
(45, 11, 'Barangay Clearance', 'NEED FOR WORK REQUIREMENT!', 'pending', '2026-03-05 07:04:11', NULL, NULL, NULL, NULL, NULL, NULL, 'unpaid', 80.00, 'Cash', NULL),
(46, 12, 'Certificate of Residency', 'need for passport', 'pending', '2026-03-05 07:17:22', NULL, NULL, NULL, NULL, NULL, NULL, 'unpaid', 30.00, 'GCash', NULL);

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
(11, 13, '1 Lopez Jaena', 'since 2000', '2026-02-18 01:09:54');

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
  `status` enum('active','inactive','deleted') DEFAULT 'active',
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `officials`
--

INSERT INTO `officials` (`id`, `user_id`, `position`, `term_start`, `term_end`, `status`, `deleted_at`) VALUES
(2, 14, 'Barangay Captain', '2026-02-04', '2026-02-10', 'active', NULL);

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
  `is_verified` enum('pending','verified','rejected') DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `age_category` enum('Minor','Adult','Senior') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `residents`
--

INSERT INTO `residents` (`id`, `user_id`, `first_name`, `middle_name`, `last_name`, `suffix`, `date_of_birth`, `gender`, `civil_status`, `contact_number`, `address`, `is_verified`, `rejection_reason`, `verified_by`, `verified_at`, `created_at`, `deleted_at`, `age`, `age_category`) VALUES
(11, 16, 'Jovylene', 'Tolosa', 'Siacor', '', '2004-09-07', 'Female', 'Single', '09543445587', '1 Lopez Jaena', 'verified', NULL, 2, '2026-02-04 14:28:18', '2026-02-04 14:22:24', NULL, 21, 'Adult'),
(12, 17, 'John Joshua', 'Tupaz', 'Bandola', '', '2004-09-02', 'Male', 'Single', '09389461226', '1 Lopez Jaena', 'verified', NULL, 2, '2026-02-05 13:13:12', '2026-02-04 14:30:02', NULL, 21, 'Adult'),
(13, 18, 'Joseph', 'Tolosa', 'Siacor', 'Sr.', '1967-03-25', 'Male', 'Married', '09058286571', '1 Lopez Jaena', 'verified', NULL, 2, '2026-02-06 10:52:45', '2026-02-06 10:51:46', NULL, 58, 'Adult'),
(16, 21, 'Ryan', 'sample', 'Fadrigo', '', '1996-07-17', 'Male', 'Single', '09123456789', 'sample address', 'verified', NULL, 2, '2026-02-18 07:19:32', '2026-02-18 07:17:15', NULL, 29, 'Adult');

--
-- Triggers `residents`
--
DELIMITER $$
CREATE TRIGGER `calculate_age_on_insert` BEFORE INSERT ON `residents` FOR EACH ROW BEGIN
    SET NEW.age = TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE());
    SET NEW.age_category = CASE 
        WHEN TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE()) < 18 THEN 'Minor'
        WHEN TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE()) >= 60 THEN 'Senior'
        ELSE 'Adult'
    END;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `calculate_age_on_update` BEFORE UPDATE ON `residents` FOR EACH ROW BEGIN
    SET NEW.age = TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE());
    SET NEW.age_category = CASE 
        WHEN TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE()) < 18 THEN 'Minor'
        WHEN TIMESTAMPDIFF(YEAR, NEW.date_of_birth, CURDATE()) >= 60 THEN 'Senior'
        ELSE 'Adult'
    END;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','captain','secretary','staff','resident') NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive','deleted') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `first_name`, `last_name`, `password`, `role`, `email`, `status`, `created_at`, `deleted_at`) VALUES
(1, 'admin', 'Admin', 'User', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'admin@barangay.gov', 'active', '2025-12-27 16:08:43', NULL),
(2, 'secretary', 'Secretary', 'User', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'secretary', 'secretary@barangay.gov', 'active', '2025-12-27 16:08:43', NULL),
(3, 'captain', 'Captain', 'User', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'captain', 'captain@barangay.gov', 'active', '2025-12-27 16:08:43', NULL),
(4, 'staff', 'Staff', 'User', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'staff@barangay.gov', 'active', '2025-12-27 16:08:43', NULL),
(14, 'botcha', 'Brownie Bear', 'Bandola', '$2y$10$c0.VQ12N9jnndkPC1sR4fO9l2vZucGh4sQnebI5wUU.eRWXg1Vr.6', 'captain', 'botchabear@botcha.com', 'active', '2026-02-04 13:01:39', NULL),
(16, 'jovylene', 'Jovylene', 'Siacor', '$2y$10$e5Eu4GxV70D7mXTkyxYlIeBV2XLpbhsXAtnqh7Li9Byev.gOhRx42', 'resident', 'siacorjovylene9@gmail.com', 'active', '2026-02-04 14:21:27', NULL),
(17, 'joshua', 'John Joshua', 'Bandola', '$2y$10$Cni932imU8sogTDOZZox9eWPn/snH.wzBLlneahrXZVlKGm3eRP5C', 'resident', 'johnbandola444@gmail.com', 'active', '2026-02-04 14:29:08', NULL),
(18, 'joseph', 'Joseph', 'Siacor', '$2y$10$XtsnSlFWtYTFvJwSwz0sq.WVv/TUnfglM0vzP0JlXebxv0qTNYJ..', 'resident', 'josephsiacorsr@gmail.com', 'active', '2026-02-06 10:44:32', NULL),
(21, 'fad', 'Ryan', 'Fadrigo', '$2y$10$4swrfgFDMaafUS8a7mVtzOOkmYSJG6uBwOT7ECzkCj2LIANXnNWZK', 'resident', 'ryanfadrigo@gmail.com', 'active', '2026-02-18 07:13:33', NULL);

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
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `complaint_investigations`
--
ALTER TABLE `complaint_investigations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `complaint_id` (`complaint_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `document_prices`
--
ALTER TABLE `document_prices`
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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=681;

--
-- AUTO_INCREMENT for table `blotter_records`
--
ALTER TABLE `blotter_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `complaint_investigations`
--
ALTER TABLE `complaint_investigations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `document_prices`
--
ALTER TABLE `document_prices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `document_requests`
--
ALTER TABLE `document_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `households`
--
ALTER TABLE `households`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `officials`
--
ALTER TABLE `officials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `residents`
--
ALTER TABLE `residents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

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
-- Constraints for table `complaint_investigations`
--
ALTER TABLE `complaint_investigations`
  ADD CONSTRAINT `complaint_investigations_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `blotter_records` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaint_investigations_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`);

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
-- Constraints for table `residents`
--
ALTER TABLE `residents`
  ADD CONSTRAINT `residents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `residents_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
