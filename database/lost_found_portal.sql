-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 07, 2026 at 08:37 AM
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
-- Database: `lost_found_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `claims`
--

CREATE TABLE `claims` (
  `id` int(10) UNSIGNED NOT NULL,
  `item_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `proof_of_ownership` text NOT NULL,
  `claim_status` enum('pending','approved','rejected','claimed') NOT NULL DEFAULT 'pending',
  `admin_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `claims`
--

INSERT INTO `claims` (`id`, `item_id`, `user_id`, `proof_of_ownership`, `claim_status`, `admin_note`, `created_at`, `updated_at`) VALUES
(11, 31, 6, 'vjbm hfgjhkn', 'claimed', NULL, '2026-07-07 06:11:12', '2026-07-07 06:13:57'),
(12, 32, 6, 'uhikbh hiyug', 'claimed', NULL, '2026-07-07 06:35:24', '2026-07-07 06:37:18');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `item_type` enum('lost','found') NOT NULL,
  `item_name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `location` varchar(255) NOT NULL,
  `date_lost_or_found` date NOT NULL,
  `proof_description` text DEFAULT NULL,
  `pickup_location` enum('DSA Office') DEFAULT NULL,
  `office_received_status` enum('not_submitted','submitted') NOT NULL DEFAULT 'not_submitted',
  `status` enum('pending','approved','rejected','available_for_claim','claimed') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `user_id`, `item_type`, `item_name`, `category`, `description`, `image`, `location`, `date_lost_or_found`, `proof_description`, `pickup_location`, `office_received_status`, `status`, `created_at`, `updated_at`) VALUES
(26, 6, 'lost', 'Phone', 'Gadget', 'Redmi 13C', 'lost_6_1783404172_f7a254ca18fe.png', 'Love Garden', '2026-07-07', 'HBJKN', NULL, 'not_submitted', 'approved', '2026-07-07 06:02:52', '2026-07-07 06:03:17'),
(27, 6, 'lost', 'Powerbank', 'Gadget', 'uiyfc', NULL, 'Stella Hall', '2026-07-07', 'jkhb', NULL, 'not_submitted', 'approved', '2026-07-07 06:04:42', '2026-07-07 06:05:27'),
(28, 6, 'lost', 'Phone', 'Business Website', 'khjbn', NULL, 'City Hall', '2026-07-07', 'knm', NULL, 'not_submitted', 'rejected', '2026-07-07 06:05:58', '2026-07-07 06:06:08'),
(31, 14, 'found', 'Phone', 'Gadget', 'Redmi 13C', 'found_14_1783404589_d0ebbae10414.png', 'Love Garden', '2026-07-07', NULL, 'DSA Office', 'submitted', 'claimed', '2026-07-07 06:09:49', '2026-07-07 06:28:15'),
(32, 14, 'found', 'Powerbank', 'Gadget', 'hghv', 'found_14_1783404994_24b73029afa8.png', 'Love Garden', '2026-07-07', NULL, 'DSA Office', 'submitted', 'claimed', '2026-07-07 06:16:34', '2026-07-07 06:36:39');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `matric_no` varchar(50) DEFAULT NULL,
  `department` varchar(120) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','student') NOT NULL DEFAULT 'student',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `matric_no`, `department`, `email`, `phone`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'DSA Admin', NULL, 'DSA Office', 'admin@fedpoffa.edu.ng', '08000000000', '$2y$10$e5VS8UkztzTSDgcCrhy3nOR1SA3derfkeQxlOXHIM/e2Evv4ZLkgO', 'admin', 'active', '2026-07-07 00:05:09'),
(6, 'Taye James', 'CS/ND/F19/3223', 'Computer Science', 'mail.prestigesoftware@gmail.com', '9153439593', '$2y$10$yTwK3XnwNiRy5tAyNWICrOyl07ym2hcW63RJj8xPEoCb7TNPlJYSu', 'student', 'active', '2026-07-07 05:17:13'),
(14, 'David Olajide', 'CSC0011', 'Computer Science', 'olajidedavid060@gmail.com', '+1 000 000 0000', '$2y$10$4/SUlIcJ4uAn0RkM2EsBp.37DvTF/ei9jAagJaRlkct6IPftLGtcS', 'student', 'active', '2026-07-07 06:07:54');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_claims_item_id` (`item_id`),
  ADD KEY `idx_claims_user_id` (`user_id`),
  ADD KEY `idx_claims_status` (`claim_status`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_items_user_id` (`user_id`),
  ADD KEY `idx_items_type_status` (`item_type`,`status`),
  ADD KEY `idx_items_office_status` (`office_received_status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `matric_no` (`matric_no`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `claims`
--
ALTER TABLE `claims`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `claims`
--
ALTER TABLE `claims`
  ADD CONSTRAINT `fk_claims_item_id` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_claims_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `fk_items_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
