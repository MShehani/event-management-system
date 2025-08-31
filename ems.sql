-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 15, 2025 at 07:58 AM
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
-- Database: `ems`
--

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `event_date` date NOT NULL,
  `event_time` time NOT NULL,
  `location` varchar(300) NOT NULL,
  `max_attendees` int(11) NOT NULL,
  `ticket_price` decimal(10,2) DEFAULT 0.00,
  `category` enum('conference','workshop','seminar','party','meeting','other') DEFAULT 'other',
  `status` enum('active','cancelled','completed','postponed') DEFAULT 'active',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `description`, `event_date`, `event_time`, `location`, `max_attendees`, `ticket_price`, `category`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Web Development Workshop', 'Learn modern web development techniques with HTML5, CSS3, and JavaScript', '2025-09-15', '09:00:00', 'Tech Center, Room 101', 30, 25.00, 'workshop', 'cancelled', 1, '2025-08-14 11:58:20', '2025-08-15 04:50:12'),
(2, 'Business Networking Event', 'Connect with local business professionals and entrepreneurs', '2025-09-20', '18:00:00', 'Downtown Conference Center', 100, 15.00, 'conference', 'active', 1, '2025-08-14 11:58:20', '2025-08-15 03:56:54'),
(3, 'Photography Seminar', 'Master the art of digital photography with professional tips and techniques', '2025-09-25', '14:00:00', 'Arts Building, Studio A', 20, 35.00, 'seminar', 'active', 1, '2025-08-14 11:58:20', NULL),
(5, 'Graphic Design Bootcamp', 'Enhance your design skills with this intensive workshop covering Adobe Photoshop, Illustrator, and InDesign.', '2025-09-10', '09:00:00', 'Creative Hub,Lab 4', 25, 0.00, 'workshop', 'completed', 1, '2025-08-14 20:51:08', '2025-08-14 20:53:28'),
(6, 'caree guidence semina', 'impove skilla etc..', '2025-08-29', '10:25:00', 'E hall', 12, 0.00, 'seminar', 'active', 1, '2025-08-15 04:53:41', NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `event_details_view`
-- (See below for the actual view)
--
CREATE TABLE `event_details_view` (
`id` int(11)
,`title` varchar(200)
,`description` text
,`event_date` date
,`event_time` time
,`location` varchar(300)
,`max_attendees` int(11)
,`ticket_price` decimal(10,2)
,`category` enum('conference','workshop','seminar','party','meeting','other')
,`status` enum('active','cancelled','completed','postponed')
,`created_by` int(11)
,`created_at` timestamp
,`updated_at` timestamp
,`creator_first_name` varchar(100)
,`creator_last_name` varchar(100)
,`current_attendees` bigint(21)
,`available_spots` bigint(22)
);

-- --------------------------------------------------------

--
-- Table structure for table `event_registrations`
--

CREATE TABLE `event_registrations` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `registration_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('confirmed','cancelled','waitlist','attended') DEFAULT 'confirmed',
  `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_registrations`
--

INSERT INTO `event_registrations` (`id`, `event_id`, `user_id`, `registration_date`, `status`, `payment_status`, `notes`, `created_at`, `updated_at`) VALUES
(3, 2, 2, '2025-08-14 22:47:49', 'confirmed', 'pending', '', '2025-08-14 22:47:49', NULL),
(4, 2, 3, '2025-08-14 23:04:31', 'confirmed', 'pending', '', '2025-08-14 23:04:31', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `user_type` enum('user','admin') DEFAULT 'user',
  `admin_level` int(11) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `first_name`, `last_name`, `email`, `phone`, `user_type`, `admin_level`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System', 'Administrator', 'admin@eventms.com', '1234567890', 'admin', 5, 1, NULL, '2025-08-14 11:58:19', NULL),
(2, 'oshan', '$2y$10$DN.1Jb1DEAaXNeV7Vr5jMuJDHaJObzrqo9TDQmC3OJ4ftoQaGSwXq', 'Oshan', 'Nilushka', 'oshannilushka27@gmail.com', '0762069926', 'user', 1, 1, NULL, '2025-08-14 12:33:50', '2025-08-14 21:39:25'),
(3, 'kavindhyahansamali227@gmail.com', '$2y$10$7X23xpF6NJ2zHIVe7ZJT.Oq3xY2HgEBJre0PgFWoVMahMHUrwGRWq', 'L.Kavindhya', 'Hansamali', 'kavindhyahansamali227@gmail.com', '0740518990', 'user', 1, 1, NULL, '2025-08-14 21:49:14', NULL),
(4, 'kithmi', '$2y$10$ApMJcwpGZrAwxb47DZc2POSHp546cKtbdzRX6D1DCnXzQL0TPx206', 'kithmi', 'manodya', 'kithmi@gmail.com', '0722563546', 'user', 1, 1, NULL, '2025-08-15 03:51:38', '2025-08-15 04:18:23');

-- --------------------------------------------------------

--
-- Stand-in structure for view `user_registrations_view`
-- (See below for the actual view)
--
CREATE TABLE `user_registrations_view` (
`id` int(11)
,`event_id` int(11)
,`user_id` int(11)
,`registration_date` timestamp
,`status` enum('confirmed','cancelled','waitlist','attended')
,`payment_status` enum('pending','paid','failed','refunded')
,`notes` text
,`created_at` timestamp
,`updated_at` timestamp
,`event_title` varchar(200)
,`event_date` date
,`event_time` time
,`event_location` varchar(300)
,`first_name` varchar(100)
,`last_name` varchar(100)
,`email` varchar(150)
);

-- --------------------------------------------------------

--
-- Structure for view `event_details_view`
--
DROP TABLE IF EXISTS `event_details_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `event_details_view`  AS SELECT `e`.`id` AS `id`, `e`.`title` AS `title`, `e`.`description` AS `description`, `e`.`event_date` AS `event_date`, `e`.`event_time` AS `event_time`, `e`.`location` AS `location`, `e`.`max_attendees` AS `max_attendees`, `e`.`ticket_price` AS `ticket_price`, `e`.`category` AS `category`, `e`.`status` AS `status`, `e`.`created_by` AS `created_by`, `e`.`created_at` AS `created_at`, `e`.`updated_at` AS `updated_at`, `u`.`first_name` AS `creator_first_name`, `u`.`last_name` AS `creator_last_name`, count(`er`.`id`) AS `current_attendees`, `e`.`max_attendees`- count(`er`.`id`) AS `available_spots` FROM ((`events` `e` left join `users` `u` on(`e`.`created_by` = `u`.`id`)) left join `event_registrations` `er` on(`e`.`id` = `er`.`event_id` and `er`.`status` = 'confirmed')) GROUP BY `e`.`id` ;

-- --------------------------------------------------------

--
-- Structure for view `user_registrations_view`
--
DROP TABLE IF EXISTS `user_registrations_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `user_registrations_view`  AS SELECT `er`.`id` AS `id`, `er`.`event_id` AS `event_id`, `er`.`user_id` AS `user_id`, `er`.`registration_date` AS `registration_date`, `er`.`status` AS `status`, `er`.`payment_status` AS `payment_status`, `er`.`notes` AS `notes`, `er`.`created_at` AS `created_at`, `er`.`updated_at` AS `updated_at`, `e`.`title` AS `event_title`, `e`.`event_date` AS `event_date`, `e`.`event_time` AS `event_time`, `e`.`location` AS `event_location`, `u`.`first_name` AS `first_name`, `u`.`last_name` AS `last_name`, `u`.`email` AS `email` FROM ((`event_registrations` `er` join `events` `e` on(`er`.`event_id` = `e`.`id`)) join `users` `u` on(`er`.`user_id` = `u`.`id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_event_date` (`event_date`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created_by` (`created_by`);

--
-- Indexes for table `event_registrations`
--
ALTER TABLE `event_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_event` (`user_id`,`event_id`),
  ADD KEY `idx_event_id` (`event_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_user_type` (`user_type`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `event_registrations`
--
ALTER TABLE `event_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `event_registrations`
--
ALTER TABLE `event_registrations`
  ADD CONSTRAINT `event_registrations_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_registrations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
