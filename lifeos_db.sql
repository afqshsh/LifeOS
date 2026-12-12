-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 02:42 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lifeos_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_setup`
--

CREATE TABLE `app_setup` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `setup_complete` tinyint(1) NOT NULL DEFAULT 0
) ;

--
-- Dumping data for table `app_setup`
--

INSERT INTO `app_setup` (`id`, `setup_complete`) VALUES
(1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `career_opportunities`
--

CREATE TABLE `career_opportunities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `company` varchar(120) NOT NULL,
  `role_title` varchar(180) NOT NULL,
  `opportunity_type` enum('internship','full_time','part_time','contract','freelance','other') NOT NULL DEFAULT 'internship',
  `location` varchar(120) NOT NULL DEFAULT '',
  `status` enum('saved','applied','interview','offer','rejected','withdrawn') NOT NULL DEFAULT 'saved',
  `date_applied` date DEFAULT NULL,
  `follow_up_date` date DEFAULT NULL,
  `url` varchar(2048) DEFAULT NULL,
  `notes` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `task_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `all_day` tinyint(1) NOT NULL DEFAULT 0,
  `start_at_utc` datetime DEFAULT NULL,
  `end_at_utc` datetime DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `user_id`, `task_id`, `title`, `description`, `all_day`, `start_at_utc`, `end_at_utc`, `start_date`, `end_date`, `created_at`, `updated_at`) VALUES
(4, 1, NULL, 'Holiday', 'going on a holiday with family', 0, '2026-11-07 23:00:00', '2026-11-09 14:00:00', NULL, NULL, '2026-11-03 06:05:40', '2026-11-03 06:06:26');

-- --------------------------------------------------------

--
-- Table structure for table `finance_transactions`
--

CREATE TABLE `finance_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `transaction_type` enum('income','expense') NOT NULL,
  `category` varchar(50) NOT NULL,
  `title` varchar(180) NOT NULL,
  `amount` decimal(13,2) UNSIGNED NOT NULL,
  `transaction_date` date NOT NULL,
  `notes` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `finance_transactions`
--

INSERT INTO `finance_transactions` (`id`, `user_id`, `transaction_type`, `category`, `title`, `amount`, `transaction_date`, `notes`, `created_at`, `updated_at`) VALUES
(3, 1, 'expense', 'Transport', 'Monthly Rapid', 50.00, '2026-11-04', '', '2026-11-04 02:00:56', '2026-11-04 02:00:56'),
(10, 1, 'income', 'Allowance', 'intern allowance', 640.00, '2026-11-04', '', '2026-11-04 02:58:05', '2026-11-04 02:58:05'),
(12, 1, 'expense', 'Other', 'Spending', 100.00, '2026-11-04', '', '2026-11-04 02:59:15', '2026-11-04 02:59:15'),
(13, 1, 'income', 'Allowance', 'intern allowance', 650.00, '2026-11-16', '', '2026-11-16 03:11:40', '2026-11-16 03:11:40'),
(14, 1, 'expense', 'Shopping', 'spending', 90.00, '2026-11-16', '', '2026-11-16 03:12:12', '2026-11-16 03:12:12'),
(15, 1, 'expense', 'Bills', 'Spending', 50.00, '2026-11-24', '', '2026-11-24 01:34:34', '2026-11-24 01:34:34');

-- --------------------------------------------------------

--
-- Table structure for table `learning_goals`
--

CREATE TABLE `learning_goals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `subject` varchar(80) NOT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `target_date` date DEFAULT NULL,
  `progress` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `status` enum('active','completed') NOT NULL DEFAULT 'active',
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `learning_goals`
--

INSERT INTO `learning_goals` (`id`, `user_id`, `subject`, `title`, `description`, `target_date`, `progress`, `status`, `completed_at`, `created_at`, `updated_at`) VALUES
(3, 1, 'English', 'to get C1 in speaking', 'speaking in English freely', '2026-11-20', 35, 'active', NULL, '2026-11-03 06:03:50', '2026-11-03 06:03:50');

-- --------------------------------------------------------

--
-- Table structure for table `learning_sessions`
--

CREATE TABLE `learning_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `goal_id` bigint(20) UNSIGNED NOT NULL,
  `session_date` date NOT NULL,
  `duration_minutes` smallint(5) UNSIGNED NOT NULL,
  `notes` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tasks`
--

CREATE TABLE `tasks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `due_date` date DEFAULT NULL,
  `priority` enum('low','medium','high') NOT NULL DEFAULT 'medium',
  `recurrence` enum('none','daily','weekly','monthly') NOT NULL DEFAULT 'none',
  `recurrence_day_of_month` tinyint(3) UNSIGNED DEFAULT NULL,
  `recurrence_next_created_at` datetime DEFAULT NULL,
  `status` enum('pending','completed') NOT NULL DEFAULT 'pending',
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tasks`
--

INSERT INTO `tasks` (`id`, `user_id`, `category_id`, `title`, `description`, `due_date`, `priority`, `recurrence`, `recurrence_day_of_month`, `recurrence_next_created_at`, `status`, `completed_at`, `created_at`, `updated_at`) VALUES
(7, 1, 2, 'Project', 'project for intern company', '2027-02-01', 'high', 'none', NULL, NULL, 'completed', '2026-11-03 13:44:06', '2026-11-03 05:44:03', '2026-11-03 05:44:06');

-- --------------------------------------------------------

--
-- Table structure for table `task_categories`
--

CREATE TABLE `task_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `task_categories`
--

INSERT INTO `task_categories` (`id`, `user_id`, `name`, `created_at`) VALUES
(1, 1, 'Personal', '2026-11-03 04:58:20'),
(2, 1, 'Internship', '2026-11-03 04:58:20'),
(3, 1, 'Student', '2026-11-03 04:58:20'),
(4, 1, 'Work', '2026-11-03 04:58:20'),
(5, 1, 'Finance', '2026-11-03 04:58:20'),
(6, 1, 'Other', '2026-11-03 04:58:20'),
(8, 1, 'Business', '2026-11-03 05:52:16');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 'muhd afiq', 'm.afiqs609@gmail.com', '$2y$10$EBq2RKTYlLUwRzk/mPrE1OxVRHDtKGF0yhp03MK6ol8x5ljR9xlc6', 1, '2026-12-09 14:32:41', '2026-11-03 04:54:07', '2026-12-09 06:32:41');

-- --------------------------------------------------------

--
-- Table structure for table `user_preferences`
--

CREATE TABLE `user_preferences` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `timezone` varchar(64) NOT NULL DEFAULT 'UTC',
  `locale` varchar(20) NOT NULL DEFAULT 'en',
  `currency_code` char(3) NOT NULL DEFAULT 'MYR',
  `theme` enum('light','dark') NOT NULL DEFAULT 'light',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_preferences`
--

INSERT INTO `user_preferences` (`user_id`, `timezone`, `locale`, `currency_code`, `theme`, `created_at`, `updated_at`) VALUES
(1, 'Asia/Kuala_Lumpur', 'en', 'MYR', 'light', '2026-11-03 04:54:07', '2026-11-04 04:19:32');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `app_setup`
--
ALTER TABLE `app_setup`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `career_opportunities`
--
ALTER TABLE `career_opportunities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_career_opportunities_user_status_followup` (`user_id`,`status`,`follow_up_date`),
  ADD KEY `idx_career_opportunities_user_company` (`user_id`,`company`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_events_user_timed_start` (`user_id`,`start_at_utc`),
  ADD KEY `idx_events_user_allday_start` (`user_id`,`start_date`,`end_date`),
  ADD KEY `idx_events_user_task` (`user_id`,`task_id`),
  ADD KEY `fk_events_task_owner` (`task_id`);

--
-- Indexes for table `finance_transactions`
--
ALTER TABLE `finance_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_finance_transactions_user_date` (`user_id`,`transaction_date`),
  ADD KEY `idx_finance_transactions_user_type_date` (`user_id`,`transaction_type`,`transaction_date`);

--
-- Indexes for table `learning_goals`
--
ALTER TABLE `learning_goals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_learning_goals_user_id` (`user_id`,`id`),
  ADD KEY `idx_learning_goals_user_status_target` (`user_id`,`status`,`target_date`);

--
-- Indexes for table `learning_sessions`
--
ALTER TABLE `learning_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_learning_sessions_user_date` (`user_id`,`session_date`),
  ADD KEY `idx_learning_sessions_user_goal_date` (`user_id`,`goal_id`,`session_date`);

--
-- Indexes for table `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tasks_user_status_due_date` (`user_id`,`status`,`due_date`),
  ADD KEY `idx_tasks_user_category` (`user_id`,`category_id`);

--
-- Indexes for table `task_categories`
--
ALTER TABLE `task_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_task_categories_user_name` (`user_id`,`name`),
  ADD UNIQUE KEY `uq_task_categories_user_id` (`user_id`,`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- Indexes for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `career_opportunities`
--
ALTER TABLE `career_opportunities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `finance_transactions`
--
ALTER TABLE `finance_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `learning_goals`
--
ALTER TABLE `learning_goals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `learning_sessions`
--
ALTER TABLE `learning_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `task_categories`
--
ALTER TABLE `task_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `career_opportunities`
--
ALTER TABLE `career_opportunities`
  ADD CONSTRAINT `fk_career_opportunities_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `fk_events_task_owner` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_events_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `finance_transactions`
--
ALTER TABLE `finance_transactions`
  ADD CONSTRAINT `fk_finance_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `learning_goals`
--
ALTER TABLE `learning_goals`
  ADD CONSTRAINT `fk_learning_goals_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `learning_sessions`
--
ALTER TABLE `learning_sessions`
  ADD CONSTRAINT `fk_learning_sessions_goal_owner` FOREIGN KEY (`user_id`,`goal_id`) REFERENCES `learning_goals` (`user_id`, `id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_learning_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `fk_tasks_category_owner` FOREIGN KEY (`user_id`,`category_id`) REFERENCES `task_categories` (`user_id`, `id`),
  ADD CONSTRAINT `fk_tasks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_categories`
--
ALTER TABLE `task_categories`
  ADD CONSTRAINT `fk_task_categories_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD CONSTRAINT `fk_user_preferences_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
