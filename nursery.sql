-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Oct 20, 2026 at 04:21 AM
-- Server version: 8.4.7
-- PHP Version: 8.2.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `nursery`
--

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

DROP TABLE IF EXISTS `activities`;
CREATE TABLE IF NOT EXISTS `activities` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `activity_date` datetime DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED NOT NULL DEFAULT '0',
  `activity_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reaction` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `add_to_portfolio` tinyint(1) NOT NULL DEFAULT '0',
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activities_nursery_id_foreign` (`nursery_id`),
  KEY `activities_room_id_foreign` (`room_id`),
  KEY `activities_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `activities`
--

INSERT INTO `activities` (`id`, `nursery_id`, `room_id`, `user_id`, `activity_date`, `start_time`, `end_time`, `duration_minutes`, `activity_type`, `reaction`, `note`, `extra_note`, `add_to_portfolio`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, NULL, NULL, NULL, 0, 'sitting', 'sad', 'Eliezer Marelus is sitting', NULL, 0, '[]', '2026-03-27 16:38:04', '2026-03-27 16:38:04'),
(2, 2, 2, 12, NULL, NULL, NULL, 0, 'playing_alone', 'happy', 'huzaifa is playing alone', NULL, 0, '[]', '2026-04-02 11:16:16', '2026-04-02 11:16:16'),
(3, 3, 3, 14, '2026-04-22 00:00:00', '2026-04-22 18:48:00', '2026-04-22 18:48:00', 0, 'rolling_over', 'okay', 'Eliezer Marelus is rolling over', NULL, 0, '[]', '2026-04-22 22:48:51', '2026-04-22 22:48:51'),
(6, 3, 3, 14, '2026-04-24 00:00:00', '2026-04-24 09:49:00', '2026-04-24 09:49:00', 0, 'tummy_time', NULL, 'Eliezer Marelus is tummy time', NULL, 0, '[]', '2026-04-24 13:55:02', '2026-04-24 13:55:02'),
(11, 2, 2, 12, '2026-05-11 00:00:00', '2026-05-11 06:19:00', '2026-05-11 06:19:00', 0, 'playing_alone', NULL, 'huzaifa is playing alone', NULL, 0, '[\"uploads\\/activity-images\\/activity_6a01676430e4e3.41769763.png\"]', '2026-05-11 10:21:40', '2026-05-11 10:21:40'),
(15, 18, 17, 35, '2026-05-26 00:00:00', '2026-05-26 23:31:00', '2026-05-26 23:31:00', 0, 'playing_in_the_sandbox', 'happy', 'geli is playing in the sandbox', NULL, 0, '[]', '2026-05-27 03:39:21', '2026-05-27 03:39:21'),
(16, 18, 17, 35, '2026-06-07 00:00:00', '2026-06-07 02:11:00', '2026-06-07 02:11:00', 0, 'playing_in_the_sandbox', 'sad', 'geli, Mutty  Friedman are playing in the sandbox', NULL, 1, '[]', '2026-06-07 06:12:57', '2026-06-07 06:12:57'),
(17, 18, 18, 35, '2026-06-07 00:00:00', '2026-06-07 02:11:00', '2026-06-07 02:11:00', 0, 'playing_in_the_sandbox', 'sad', 'geli, Mutty  Friedman are playing in the sandbox', NULL, 1, '[]', '2026-06-07 06:12:57', '2026-06-07 06:12:57'),
(18, 3, 3, 14, '2026-06-14 00:00:00', '2026-06-14 23:03:00', '2026-06-14 23:03:00', 0, 'playing_alone', NULL, 'Eliezer Marelus is playing alone', NULL, 0, '[]', '2026-06-15 03:09:08', '2026-06-15 03:09:08'),
(20, 3, 3, 14, '2026-07-13 00:00:00', '2026-07-13 18:09:00', '2026-07-13 18:09:00', 0, 'playing_in_the_sandbox', NULL, 'Eliezer Marelus, moishi marelus are playing in the sandbox', NULL, 0, '[]', '2026-07-13 22:11:15', '2026-07-13 22:11:15');

-- --------------------------------------------------------

--
-- Table structure for table `activity_child`
--

DROP TABLE IF EXISTS `activity_child`;
CREATE TABLE IF NOT EXISTS `activity_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `activity_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_child_activity_id_foreign` (`activity_id`),
  KEY `activity_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_child`
--

INSERT INTO `activity_child` (`id`, `activity_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 2, '2026-03-27 16:38:04', '2026-03-27 16:38:04'),
(2, 2, 3, '2026-04-02 11:16:16', '2026-04-02 11:16:16'),
(3, 3, 2, '2026-04-22 22:48:51', '2026-04-22 22:48:51'),
(6, 6, 2, '2026-04-24 13:55:02', '2026-04-24 13:55:02'),
(12, 11, 3, '2026-05-11 10:21:40', '2026-05-11 10:21:40'),
(16, 15, 14, '2026-05-27 03:39:21', '2026-05-27 03:39:21'),
(17, 16, 14, '2026-06-07 06:12:57', '2026-06-07 06:12:57'),
(18, 17, 19, '2026-06-07 06:12:57', '2026-06-07 06:12:57'),
(19, 18, 2, '2026-06-15 03:09:08', '2026-06-15 03:09:08'),
(21, 20, 2, '2026-07-13 22:11:15', '2026-07-13 22:11:15'),
(22, 20, 13, '2026-07-13 22:11:15', '2026-07-13 22:11:15');

-- --------------------------------------------------------

--
-- Table structure for table `app_settings`
--

DROP TABLE IF EXISTS `app_settings`;
CREATE TABLE IF NOT EXISTS `app_settings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED DEFAULT NULL,
  `group` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` longtext COLLATE utf8mb4_unicode_ci,
  `is_encrypted` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `app_settings_scope_uniq` (`nursery_id`,`group`,`key`),
  KEY `app_settings_group_key_idx` (`group`,`key`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_settings`
--

INSERT INTO `app_settings` (`id`, `nursery_id`, `group`, `key`, `value`, `is_encrypted`, `created_at`, `updated_at`) VALUES
(1, 3, 'smtp', 'host', NULL, 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57'),
(2, 3, 'smtp', 'port', NULL, 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57'),
(3, 3, 'smtp', 'username', NULL, 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57'),
(4, 3, 'smtp', 'encryption', 'tls', 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57'),
(5, 3, 'smtp', 'from_address', 'ezmarelus@gmail.com', 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57'),
(6, 3, 'smtp', 'from_name', 'Eliezer Marelus', 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57'),
(7, 3, 'sms', 'enabled', '0', 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57'),
(8, 3, 'sms', 'base_url', NULL, 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57'),
(9, 3, 'sms', 'send_path', '/send', 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57'),
(10, 3, 'sms', 'timeout_seconds', '3', 0, '2026-03-29 01:35:57', '2026-03-29 01:35:57');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_dispatch_logs`
--

DROP TABLE IF EXISTS `attendance_dispatch_logs`;
CREATE TABLE IF NOT EXISTS `attendance_dispatch_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED DEFAULT NULL,
  `session_date` date NOT NULL,
  `channel` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendance_dispatch_logs_nursery_id_session_date_channel_index` (`nursery_id`,`session_date`,`channel`),
  KEY `attendance_dispatch_logs_child_id_foreign` (`child_id`)
) ;

-- --------------------------------------------------------

--
-- Table structure for table `baths`
--

DROP TABLE IF EXISTS `baths`;
CREATE TABLE IF NOT EXISTS `baths` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED DEFAULT NULL,
  `bath_items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `reaction` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `baths_nursery_id_room_id_index` (`nursery_id`,`room_id`),
  KEY `baths_nursery_id_recorded_at_index` (`nursery_id`,`recorded_at`)
) ;

--
-- Dumping data for table `baths`
--

INSERT INTO `baths` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `duration_minutes`, `bath_items`, `reaction`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 9, NULL, 24, '2026-04-26 13:23:00', 0, '[\"ear_cleaning\",\"tooth_brushing\"]', 'smile', 'Eli: Bath', NULL, '[]', '2026-04-26 17:31:27', '2026-04-26 17:31:27'),
(2, 9, 9, 24, '2026-05-13 14:33:00', 0, '[\"hair_wash\",\"ear_cleaning\",\"cut_nails\",\"tooth_brushing\"]', 'happy', 'ez marelus: Bath (Hair wash, Ear cleaning, Cut nails, Tooth brushing)', NULL, '[]', '2026-05-13 18:34:44', '2026-05-13 18:34:44'),
(3, 18, 18, 35, '2026-10-12 12:05:59', 5, NULL, 'ok', NULL, NULL, NULL, '2026-10-12 16:06:09', '2026-10-12 16:06:09');

-- --------------------------------------------------------

--
-- Table structure for table `bath_child`
--

DROP TABLE IF EXISTS `bath_child`;
CREATE TABLE IF NOT EXISTS `bath_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `bath_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bath_child_bath_id_child_id_unique` (`bath_id`,`child_id`),
  KEY `bath_child_child_id_bath_id_index` (`child_id`,`bath_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bath_child`
--

INSERT INTO `bath_child` (`id`, `bath_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 9, NULL, NULL),
(2, 2, 12, NULL, NULL),
(3, 3, 17, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `behaviors`
--

DROP TABLE IF EXISTS `behaviors`;
CREATE TABLE IF NOT EXISTS `behaviors` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `all_day` tinyint(1) NOT NULL DEFAULT '0',
  `behavior_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `staff_only` tinyint(1) NOT NULL DEFAULT '0',
  `private_notes` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `behaviors_nursery_id_foreign` (`nursery_id`),
  KEY `behaviors_room_id_foreign` (`room_id`),
  KEY `behaviors_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `behaviors`
--

INSERT INTO `behaviors` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `all_day`, `behavior_type`, `note`, `extra_note`, `staff_only`, `private_notes`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, '2026-03-24 00:00:00', 1, 'good', 'Behavior: Good', NULL, 0, 'mmyjmjmjym', '[\"uploads\\/behavior-images\\/behavior_69c286d5c916d8.87956660.jpg\"]', '2026-03-24 12:43:01', '2026-03-24 12:43:01'),
(2, 3, 3, 14, '2026-04-21 13:40:00', 0, 'uh_oh', 'Behavior: Uh-oh!', NULL, 1, 'Tantrum', '[]', '2026-04-21 17:41:42', '2026-04-21 17:41:42'),
(3, 3, 3, 14, '2026-04-24 09:49:00', 0, 'uh_oh', 'Behavior: Uh-oh!', NULL, 0, NULL, '[]', '2026-04-24 13:55:23', '2026-04-24 13:55:23'),
(6, 18, 17, 35, '2026-05-26 23:31:00', 0, 'excellent', 'Behavior: Excellent', NULL, 0, 'Cute mood', '[]', '2026-05-27 03:32:41', '2026-05-27 03:32:41'),
(7, 18, 18, 35, '2026-06-07 02:14:00', 0, 'good', 'Behavior: Good', NULL, 1, NULL, '[]', '2026-06-07 06:16:57', '2026-06-07 06:16:57');

-- --------------------------------------------------------

--
-- Table structure for table `behavior_child`
--

DROP TABLE IF EXISTS `behavior_child`;
CREATE TABLE IF NOT EXISTS `behavior_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `behavior_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `behavior_child_behavior_id_child_id_unique` (`behavior_id`,`child_id`),
  KEY `behavior_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `behavior_child`
--

INSERT INTO `behavior_child` (`id`, `behavior_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, NULL),
(2, 1, 2, NULL, NULL),
(3, 2, 2, NULL, NULL),
(4, 3, 2, NULL, NULL),
(7, 6, 14, NULL, NULL),
(8, 7, 19, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `bottles`
--

DROP TABLE IF EXISTS `bottles`;
CREATE TABLE IF NOT EXISTS `bottles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `served_at` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED NOT NULL DEFAULT '0',
  `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(8,2) DEFAULT NULL,
  `unit` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reaction` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bottles_nursery_id_foreign` (`nursery_id`),
  KEY `bottles_room_id_foreign` (`room_id`),
  KEY `bottles_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `bottles`
--

INSERT INTO `bottles` (`id`, `nursery_id`, `room_id`, `user_id`, `served_at`, `duration_minutes`, `type`, `quantity`, `unit`, `reaction`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, NULL, 0, 'juice', 5.00, 'oz', 'sad', 'Skjx drank 5 oz of milk ☹', NULL, '[]', '2026-03-20 15:05:56', '2026-03-20 15:05:56'),
(2, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', 'Bsjdhs', '[]', '2026-03-20 15:14:41', '2026-03-20 15:14:41'),
(3, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk', NULL, '[]', '2026-03-31 13:23:31', '2026-03-31 13:23:31'),
(4, 3, 3, 14, NULL, 184, 'milk', 10.00, 'oz', 'sad', 'Eliezer Marelus drank 10 oz of milk (3h 4m) â˜¹', NULL, '[]', '2026-04-13 14:27:33', '2026-04-13 14:27:33'),
(5, 3, 3, 14, NULL, 304, 'milk', 10.00, 'oz', NULL, 'yanki chreiber drank 10 oz of milk (5h 4m)', NULL, '[]', '2026-04-13 15:31:33', '2026-04-13 15:31:33'),
(6, 3, 3, 14, NULL, 304, 'milk', 10.00, 'oz', NULL, 'yanki chreiber drank 10 oz of milk (5h 4m)', NULL, '[\"uploads\\/bottle-images\\/bottle_69dcc62051ff83.49502954.png\"]', '2026-04-13 15:32:00', '2026-04-13 15:32:00'),
(7, 3, 3, 14, NULL, 304, 'milk', 10.00, 'oz', NULL, 'yanki chreiber drank 10 oz of milk (5h 4m)', NULL, '[\"uploads\\/bottle-images\\/bottle_69dcc623bba217.65519167.png\"]', '2026-04-13 15:32:03', '2026-04-13 15:32:03'),
(8, 3, 3, 14, NULL, 304, 'milk', 10.00, 'oz', NULL, 'yanki chreiber drank 10 oz of milk (5h 4m)', NULL, '[\"uploads\\/bottle-images\\/bottle_69dcc6253cd832.09983878.png\"]', '2026-04-13 15:32:05', '2026-04-13 15:32:05'),
(9, 3, 3, 14, NULL, 304, 'milk', 10.00, 'oz', NULL, 'yanki chreiber drank 10 oz of milk (5h 4m)', NULL, '[\"uploads\\/bottle-images\\/bottle_69dcc62551d002.96881208.png\"]', '2026-04-13 15:32:05', '2026-04-13 15:32:05'),
(10, 3, 3, 14, NULL, 304, 'milk', 10.00, 'oz', NULL, 'yanki chreiber drank 10 oz of milk (5h 4m)', NULL, '[\"uploads\\/bottle-images\\/bottle_69dcc62555e714.67461401.png\"]', '2026-04-13 15:32:05', '2026-04-13 15:32:05'),
(11, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd75c50451.78298118.png\"]', '2026-04-13 16:03:17', '2026-04-13 16:03:17'),
(12, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd8be14918.47661366.png\"]', '2026-04-13 16:03:39', '2026-04-13 16:03:39'),
(13, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd8c9e2449.14347386.png\"]', '2026-04-13 16:03:40', '2026-04-13 16:03:40'),
(14, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd8cc70fe8.20221517.png\"]', '2026-04-13 16:03:40', '2026-04-13 16:03:40'),
(15, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd8cd36ec8.20446690.png\"]', '2026-04-13 16:03:40', '2026-04-13 16:03:40'),
(16, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd8d440477.91990004.png\"]', '2026-04-13 16:03:41', '2026-04-13 16:03:41'),
(17, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd8d72c846.78283333.png\"]', '2026-04-13 16:03:41', '2026-04-13 16:03:41'),
(18, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd8e56d901.78610793.png\"]', '2026-04-13 16:03:42', '2026-04-13 16:03:42'),
(19, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd8e687c52.75627302.png\"]', '2026-04-13 16:03:42', '2026-04-13 16:03:42'),
(20, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Skjx drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69dccd8e6b1a17.16588331.png\"]', '2026-04-13 16:03:42', '2026-04-13 16:03:42'),
(22, 2, 2, 12, NULL, 0, 'milk', 10.00, 'oz', NULL, 'saif drank 10 oz of milk', 'hot milk', '[\"uploads\\/bottle-images\\/bottle_69e342e4d08911.45141253.jpg\"]', '2026-04-18 13:37:56', '2026-04-18 13:37:56'),
(23, 3, 3, 14, NULL, 184, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk (3h 4m)', NULL, '[]', '2026-04-19 03:14:05', '2026-04-19 03:14:05'),
(24, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk', NULL, '[]', '2026-04-19 19:01:45', '2026-04-19 19:01:45'),
(25, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk', NULL, '[]', '2026-04-20 00:38:54', '2026-04-20 00:38:54'),
(26, 3, 3, 14, NULL, 0, 'water', 10.00, 'ml', 'smile', 'Eliezer Marelus drank 10 ml of water ðŸ™‚', NULL, '[]', '2026-04-20 13:46:23', '2026-04-20 13:46:23'),
(27, 3, 3, 14, '2026-04-20 11:58:00', 121, 'water', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of water (2h 1m)', NULL, '[]', '2026-04-20 13:57:32', '2026-04-20 13:57:32'),
(28, 3, 3, 14, '2026-04-20 11:03:00', 62, 'milk', 10.00, 'oz', NULL, 'yanki chreiber drank 10 oz of milk (1h 2m)', NULL, '[]', '2026-04-20 14:03:00', '2026-04-20 14:03:00'),
(29, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk', NULL, '[]', '2026-04-20 17:15:18', '2026-04-20 17:15:18'),
(30, 3, 3, 14, NULL, 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk', NULL, '[]', '2026-04-20 19:07:08', '2026-04-20 19:07:08'),
(31, 3, 3, 14, '2026-04-21 17:17:00', 0, 'water', 20.00, 'oz', 'smile', 'Eliezer Marelus drank 20 oz of milk ðŸ™‚', NULL, '[]', '2026-04-21 17:21:04', '2026-04-21 17:21:04'),
(32, 3, 3, 14, '2026-04-22 17:30:00', 0, 'formula', 20.00, 'ml', 'smile', 'Eliezer Marelus drank 20 ml of formula ðŸ™‚', NULL, '[]', '2026-04-22 21:33:33', '2026-04-22 21:33:33'),
(33, 3, 3, 14, '2026-04-23 09:20:00', 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk', NULL, '[]', '2026-04-23 13:21:16', '2026-04-23 13:21:16'),
(36, 3, 3, 14, '2026-04-24 09:49:00', 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_69eb2e9fbe5c96.69745104.jpg\"]', '2026-04-24 13:49:35', '2026-04-24 13:49:35'),
(43, 3, 3, 14, '2026-04-28 10:27:00', 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk', NULL, '[]', '2026-04-28 14:27:41', '2026-04-28 14:27:41'),
(44, 2, 2, 12, '2026-05-05 07:49:00', 0, 'milk', 10.00, 'oz', NULL, 'huzaifa, saif drank 10 oz of milk', NULL, '[]', '2026-05-05 17:49:41', '2026-05-05 17:49:41'),
(45, 3, 3, 14, '2026-05-06 12:09:00', 0, 'water', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of water', NULL, '[]', '2026-05-06 16:10:22', '2026-05-06 16:10:22'),
(49, 3, 3, 14, '2026-05-10 15:45:00', 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of milk', NULL, '[]', '2026-05-10 19:45:43', '2026-05-10 19:45:43'),
(50, 2, 2, 12, '2026-05-11 06:19:00', 0, 'milk', 10.00, 'oz', NULL, 'huzaifa drank 10 oz of milk', NULL, '[\"uploads\\/bottle-images\\/bottle_6a016719389c50.50744219.png\"]', '2026-05-11 10:20:25', '2026-05-11 10:20:25'),
(51, 3, 3, 14, '2026-05-11 16:51:00', 0, 'juice', 10.00, 'oz', NULL, 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 10 oz of juice', NULL, '[]', '2026-05-11 20:54:23', '2026-05-11 20:54:23'),
(52, 3, 3, 14, '2026-05-11 18:21:00', 0, 'formula', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of formula', NULL, '[]', '2026-05-11 22:22:00', '2026-05-11 22:22:00'),
(53, 3, 3, 14, '2026-05-11 18:22:00', 0, 'milk', 10.00, 'oz', NULL, 'Skjx, yanki chreiber drank 10 oz of milk', NULL, '[]', '2026-05-11 22:22:11', '2026-05-11 22:22:11'),
(54, 3, 3, 14, '2026-05-11 18:22:00', 0, 'milk', 10.00, 'oz', NULL, 'axWQEVG drank 10 oz of milk', NULL, '[]', '2026-05-11 22:22:15', '2026-05-11 22:22:15'),
(55, 3, 3, 14, '2026-05-11 20:33:00', 0, 'water', 10.00, 'oz', NULL, 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 10 oz of water', NULL, '[]', '2026-05-12 00:33:28', '2026-05-12 00:33:28'),
(56, 3, 3, 14, '2026-05-12 12:09:00', 0, 'water', 107.00, 'ml', 'sad', 'Eliezer Marelus drank 107 ml of water ☹️', NULL, '[\"uploads\\/bottle-images\\/bottle_6a030aaadd6f32.17779555.JPG\"]', '2026-05-12 16:10:34', '2026-05-12 16:10:34'),
(58, 3, 3, 14, '2026-05-18 10:47:00', 0, 'milk', 10.00, 'oz', 'sad', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 10 oz of Milk ☹️', NULL, '[\"uploads\\/bottle-images\\/bottle_6a0ae3c916c630.76134034.jpg\",\"uploads\\/bottle-images\\/bottle_6a0ae3c91786e6.78774107.png\"]', '2026-05-18 15:02:49', '2026-05-18 15:02:49'),
(59, 3, 3, 14, '2026-05-18 17:40:00', 0, 'formula', 10.00, 'ml', 'sad', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 10 ml of Formula ☹️', NULL, '[\"uploads\\/bottle-images\\/bottle_6a0b410ada8a53.51459331.jpg\"]', '2026-05-18 21:40:42', '2026-05-18 21:40:42'),
(60, 18, 17, 35, '2026-05-19 20:47:00', 0, 'juice', 10.00, 'oz', NULL, 'geli, shulem drank 10 oz of Juice', NULL, '[]', '2026-05-20 00:51:20', '2026-05-20 00:51:20'),
(61, 3, 3, 14, '2026-05-26 12:58:00', 0, 'milk', 252.00, 'oz', NULL, 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 252 oz of Milk', NULL, '[\"uploads\\/bottle-images\\/bottle_6a158bc146fa83.72454010.jpg\"]', '2026-05-26 17:02:09', '2026-05-26 17:02:09'),
(62, 18, 17, 35, '2026-05-26 23:31:00', 15, 'milk', 25.00, 'ml', 'happy', 'geli drank 25 ml of Milk (15m) 😊', NULL, '[]', '2026-05-27 03:38:10', '2026-05-27 03:38:10'),
(63, 3, 3, 14, '2026-06-02 01:51:00', 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of Milk', NULL, '[]', '2026-06-02 05:52:05', '2026-06-02 05:52:05'),
(64, 18, 17, 35, '2026-06-07 02:11:00', 0, 'formula', 50.00, 'ml', 'happy', 'geli drank 50 ml of Formula 😊', NULL, '[]', '2026-06-07 06:12:15', '2026-06-07 06:12:15'),
(65, 3, 3, 14, '2026-06-14 22:50:00', 0, 'water', 10.00, 'oz', NULL, 'moishi marelus drank 10 oz of Water', NULL, '[]', '2026-06-15 02:51:49', '2026-06-15 02:51:49'),
(66, 3, 3, 14, '2026-06-14 23:03:00', 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of Milk', NULL, '[]', '2026-06-15 03:06:00', '2026-06-15 03:06:00'),
(67, 3, 3, 14, '2026-06-14 23:06:00', 0, 'milk', 10.00, 'oz', NULL, 'Eliezer Marelus drank 10 oz of Milk', NULL, '[]', '2026-06-15 03:09:10', '2026-06-15 03:09:10'),
(68, 23, 19, 45, '2026-06-17 01:11:00', 540, 'milk', 10.00, 'oz', 'smile', 'chaim silbiger drank 10 oz of Milk (9h ) 🙂', NULL, '[]', '2026-06-17 05:11:15', '2026-06-17 05:11:15'),
(69, 3, 3, 14, '2026-07-08 19:42:36', 58, 'breast milk', NULL, 'oz', 'ok', 'hdhdhd', NULL, NULL, '2026-07-08 23:43:01', '2026-07-08 23:43:01');

-- --------------------------------------------------------

--
-- Table structure for table `bottle_child`
--

DROP TABLE IF EXISTS `bottle_child`;
CREATE TABLE IF NOT EXISTS `bottle_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `bottle_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bottle_child_bottle_id_foreign` (`bottle_id`),
  KEY `bottle_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bottle_child`
--

INSERT INTO `bottle_child` (`id`, `bottle_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, NULL),
(2, 2, 1, NULL, NULL),
(3, 3, 2, NULL, NULL),
(4, 4, 2, NULL, NULL),
(5, 5, 4, NULL, NULL),
(6, 6, 4, NULL, NULL),
(7, 7, 4, NULL, NULL),
(8, 8, 4, NULL, NULL),
(9, 9, 4, NULL, NULL),
(10, 10, 4, NULL, NULL),
(11, 11, 1, NULL, NULL),
(12, 12, 1, NULL, NULL),
(13, 13, 1, NULL, NULL),
(14, 14, 1, NULL, NULL),
(15, 15, 1, NULL, NULL),
(16, 16, 1, NULL, NULL),
(17, 17, 1, NULL, NULL),
(18, 18, 1, NULL, NULL),
(19, 19, 1, NULL, NULL),
(20, 20, 1, NULL, NULL),
(22, 22, 5, NULL, NULL),
(23, 23, 2, NULL, NULL),
(24, 24, 2, NULL, NULL),
(25, 25, 2, NULL, NULL),
(26, 26, 2, NULL, NULL),
(27, 27, 2, NULL, NULL),
(28, 28, 4, NULL, NULL),
(29, 29, 2, NULL, NULL),
(30, 30, 2, NULL, NULL),
(31, 31, 2, NULL, NULL),
(32, 32, 2, NULL, NULL),
(33, 33, 2, NULL, NULL),
(36, 36, 2, NULL, NULL),
(46, 43, 2, NULL, NULL),
(47, 44, 3, NULL, NULL),
(48, 44, 5, NULL, NULL),
(49, 45, 2, NULL, NULL),
(53, 49, 2, NULL, NULL),
(54, 50, 3, NULL, NULL),
(55, 51, 1, NULL, NULL),
(56, 51, 2, NULL, NULL),
(57, 51, 4, NULL, NULL),
(58, 51, 13, NULL, NULL),
(59, 52, 2, NULL, NULL),
(60, 53, 1, NULL, NULL),
(61, 53, 4, NULL, NULL),
(62, 54, 13, NULL, NULL),
(63, 55, 1, NULL, NULL),
(64, 55, 2, NULL, NULL),
(65, 55, 4, NULL, NULL),
(66, 55, 13, NULL, NULL),
(67, 56, 2, NULL, NULL),
(69, 58, 1, NULL, NULL),
(70, 58, 2, NULL, NULL),
(71, 58, 4, NULL, NULL),
(72, 58, 13, NULL, NULL),
(73, 59, 1, NULL, NULL),
(74, 59, 2, NULL, NULL),
(75, 59, 4, NULL, NULL),
(76, 59, 13, NULL, NULL),
(77, 60, 14, NULL, NULL),
(79, 61, 1, NULL, NULL),
(80, 61, 2, NULL, NULL),
(81, 61, 4, NULL, NULL),
(82, 61, 13, NULL, NULL),
(83, 62, 14, NULL, NULL),
(84, 63, 2, NULL, NULL),
(85, 64, 14, NULL, NULL),
(86, 65, 13, NULL, NULL),
(87, 66, 2, NULL, NULL),
(88, 67, 2, NULL, NULL),
(89, 68, 20, NULL, NULL),
(90, 69, 2, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `calendar_events`
--

DROP TABLE IF EXISTS `calendar_events`;
CREATE TABLE IF NOT EXISTS `calendar_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  `priority` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `description` text COLLATE utf8mb4_unicode_ci,
  `link_url` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reminder_days_before` int UNSIGNED NOT NULL DEFAULT '0',
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `calendar_events_created_by_foreign` (`created_by`),
  KEY `calendar_events_nursery_id_starts_on_priority_index` (`nursery_id`,`starts_on`,`priority`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `calendar_events`
--

INSERT INTO `calendar_events` (`id`, `nursery_id`, `created_by`, `title`, `starts_on`, `ends_on`, `priority`, `category`, `description`, `link_url`, `reminder_days_before`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 3, 14, 'joshi', '2026-09-08', '2026-09-08', 'low', 'compliance', 'kind', NULL, 0, NULL, '2026-09-06 19:07:36', '2026-09-06 19:08:31'),
(2, 3, 14, 'baby', '2026-09-18', '2026-09-19', 'high', 'child_review', 'reisy marelus', NULL, 0, NULL, '2026-09-17 14:31:17', '2026-09-17 14:31:17'),
(3, 18, 35, 'appointment', '2026-09-01', NULL, 'high', 'compliance', NULL, NULL, 0, NULL, '2026-09-24 16:01:54', '2026-09-24 16:01:54');

-- --------------------------------------------------------

--
-- Table structure for table `children`
--

DROP TABLE IF EXISTS `children`;
CREATE TABLE IF NOT EXISTS `children` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country_of_birth` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gender` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chick_other_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chick_other_id_start` date DEFAULT NULL,
  `chick_other_id_end` date DEFAULT NULL,
  `remind_chick_expiry` tinyint(1) NOT NULL DEFAULT '0',
  `first_language` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `second_language` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_relationship` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invite_parent_app` tinyint(1) NOT NULL DEFAULT '0',
  `allow_parent_edit` tinyint(1) NOT NULL DEFAULT '0',
  `parent_form_token` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_form_submitted_at` timestamp NULL DEFAULT NULL,
  `parent_is_emergency_contact` tinyint(1) NOT NULL DEFAULT '0',
  `collection_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_relationship` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_use_weekdays` tinyint(1) NOT NULL DEFAULT '1',
  `collection_weekdays` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `collection_from_date` date DEFAULT NULL,
  `collection_to_date` date DEFAULT NULL,
  `collection_other_dates` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `collection_notes` text COLLATE utf8mb4_unicode_ci,
  `child_toilet_trained` tinyint(1) NOT NULL DEFAULT '0',
  `child_fears` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `child_enjoys` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `child_questions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `child_additional_info` text COLLATE utf8mb4_unicode_ci,
  `doctor_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `doctor_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `doctor_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_immunised` tinyint(1) NOT NULL DEFAULT '0',
  `immunisation_record_by_staff` tinyint(1) NOT NULL DEFAULT '0',
  `anaphylaxis_risk` tinyint(1) NOT NULL DEFAULT '0',
  `has_allergies` tinyint(1) NOT NULL DEFAULT '0',
  `has_medical_conditions` tinyint(1) NOT NULL DEFAULT '0',
  `has_dietary_restrictions` tinyint(1) NOT NULL DEFAULT '0',
  `medical_notes` text COLLATE utf8mb4_unicode_ci,
  `date_of_birth` date DEFAULT NULL,
  `age` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_receives_text_messages` tinyint(1) NOT NULL DEFAULT '1',
  `parent_phone_prefix` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_receives_text_messages` tinyint(1) NOT NULL DEFAULT '1',
  `emergency_contact_phone_prefix` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `booking_full_day` tinyint(1) NOT NULL DEFAULT '0',
  `booking_full_day_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `booking_morning` tinyint(1) NOT NULL DEFAULT '0',
  `booking_morning_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `booking_afternoon` tinyint(1) NOT NULL DEFAULT '0',
  `booking_afternoon_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `booking_period_from` date DEFAULT NULL,
  `booking_period_to` date DEFAULT NULL,
  `about_child_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `parent_guardian_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `getting_to_know` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `consent_permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `immunisation_record_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `immunisation_dates` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `allergies` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `medical_conditions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `dietary_requirements` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `medications` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `healthcare_professionals` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `medical_alerts` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  PRIMARY KEY (`id`),
  UNIQUE KEY `children_parent_form_token_unique` (`parent_form_token`),
  KEY `children_nursery_id_foreign` (`nursery_id`),
  KEY `children_room_id_foreign` (`room_id`)
) ;

--
-- Dumping data for table `children`
--

INSERT INTO `children` (`id`, `nursery_id`, `room_id`, `name`, `photo_path`, `country_of_birth`, `gender`, `chick_other_id`, `chick_other_id_start`, `chick_other_id_end`, `remind_chick_expiry`, `first_language`, `second_language`, `parent_title`, `parent_relationship`, `invite_parent_app`, `allow_parent_edit`, `parent_form_token`, `parent_form_submitted_at`, `parent_is_emergency_contact`, `collection_name`, `collection_relationship`, `collection_phone`, `collection_address`, `collection_photo_path`, `collection_use_weekdays`, `collection_weekdays`, `collection_from_date`, `collection_to_date`, `collection_other_dates`, `collection_notes`, `child_toilet_trained`, `child_fears`, `child_enjoys`, `child_questions`, `child_additional_info`, `doctor_name`, `doctor_phone`, `doctor_address`, `is_immunised`, `immunisation_record_by_staff`, `anaphylaxis_risk`, `has_allergies`, `has_medical_conditions`, `has_dietary_restrictions`, `medical_notes`, `date_of_birth`, `age`, `parent_name`, `parent_email`, `parent_phone`, `parent_receives_text_messages`, `parent_phone_prefix`, `emergency_contact_name`, `emergency_contact_phone`, `emergency_contact_receives_text_messages`, `emergency_contact_phone_prefix`, `parent_address`, `created_at`, `updated_at`, `booking_full_day`, `booking_full_day_days`, `booking_morning`, `booking_morning_days`, `booking_afternoon`, `booking_afternoon_days`, `booking_period_from`, `booking_period_to`, `about_child_details`, `parent_guardian_details`, `getting_to_know`, `consent_permissions`, `immunisation_record_path`, `immunisation_dates`, `allergies`, `medical_conditions`, `dietary_requirements`, `medications`, `healthcare_professionals`, `medical_alerts`) VALUES
(1, 3, 3, 'yossi khane', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[{\"label\":\"TV show\",\"answer\":\"\"},{\"label\":\"TV character\",\"answer\":\"\"},{\"label\":\"Video\",\"answer\":\"\"},{\"label\":\"Story book\",\"answer\":\"\"},{\"label\":\"Story book character\",\"answer\":\"\"},{\"label\":\"Nursery rhyme\",\"answer\":\"\"},{\"label\":\"Game\",\"answer\":\"\"},{\"label\":\"Song\",\"answer\":\"\"},{\"label\":\"Foods my child likes\",\"answer\":\"\"},{\"label\":\"Foods my child dislikes\\/will not eat\",\"answer\":\"\"}]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, '2026-03-12', '3 months', NULL, NULL, NULL, 1, '+93', NULL, NULL, 1, NULL, NULL, '2026-03-20 15:05:14', '2026-06-01 13:58:57', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2, 3, 3, 'Eliezer Marelus', 'uploads/child-photos/child_69bf32c3a783c3.08045524.jpg', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[{\"label\":\"TV show\",\"answer\":\"\"},{\"label\":\"TV character\",\"answer\":\"\"},{\"label\":\"Video\",\"answer\":\"\"},{\"label\":\"Story book\",\"answer\":\"\"},{\"label\":\"Story book character\",\"answer\":\"\"},{\"label\":\"Nursery rhyme\",\"answer\":\"\"},{\"label\":\"Game\",\"answer\":\"\"},{\"label\":\"Song\",\"answer\":\"\"},{\"label\":\"Foods my child likes\",\"answer\":\"\"},{\"label\":\"Foods my child dislikes\\/will not eat\",\"answer\":\"\"}]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, '2026-03-27', '3 months', 'ez marelus', 'ezmarelus@gmail.com', '+447805154729', 1, '+44', NULL, NULL, 1, NULL, '54', '2026-03-22 00:07:31', '2026-06-01 13:59:23', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(3, 2, 2, 'huzaifa a', 'uploads/child-photos/child_69c51d37ad8a23.39538948.png', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[{\"label\":\"TV show\",\"answer\":\"\"},{\"label\":\"TV character\",\"answer\":\"\"},{\"label\":\"Video\",\"answer\":\"\"},{\"label\":\"Story book\",\"answer\":\"\"},{\"label\":\"Story book character\",\"answer\":\"\"},{\"label\":\"Nursery rhyme\",\"answer\":\"\"},{\"label\":\"Game\",\"answer\":\"\"},{\"label\":\"Song\",\"answer\":\"\"},{\"label\":\"Foods my child likes\",\"answer\":\"\"},{\"label\":\"Foods my child dislikes\\/will not eat\",\"answer\":\"\"}]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, '2026-03-12', '2 months', 'ter', 'huzaifaahmed34@gmail.com', '+447418612422', 1, '+44', NULL, NULL, 1, NULL, '232', '2026-03-26 16:49:11', '2026-07-10 14:28:17', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 3, 3, 'yanki chreiber', 'uploads/child-photos/child_69dcc5dae30133.20505702.png', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[{\"label\":\"TV show\",\"answer\":\"\"},{\"label\":\"TV character\",\"answer\":\"\"},{\"label\":\"Video\",\"answer\":\"\"},{\"label\":\"Story book\",\"answer\":\"\"},{\"label\":\"Story book character\",\"answer\":\"\"},{\"label\":\"Nursery rhyme\",\"answer\":\"\"},{\"label\":\"Game\",\"answer\":\"\"},{\"label\":\"Song\",\"answer\":\"\"},{\"label\":\"Foods my child likes\",\"answer\":\"\"},{\"label\":\"Foods my child dislikes\\/will not eat\",\"answer\":\"\"}]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, NULL, NULL, 'ez marelus', 'ezmarelus@gmail.com', '+447878246699', 1, '+44', NULL, NULL, 1, NULL, NULL, '2026-04-13 15:30:50', '2026-05-06 16:29:13', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(5, 2, 2, 'saif', 'uploads/child-photos/child_69dcdd01a45f26.95148285.png', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[{\"label\":\"TV show\",\"answer\":\"\"},{\"label\":\"TV character\",\"answer\":\"\"},{\"label\":\"Video\",\"answer\":\"\"},{\"label\":\"Story book\",\"answer\":\"\"},{\"label\":\"Story book character\",\"answer\":\"\"},{\"label\":\"Nursery rhyme\",\"answer\":\"\"},{\"label\":\"Game\",\"answer\":\"\"},{\"label\":\"Song\",\"answer\":\"\"},{\"label\":\"Foods my child likes\",\"answer\":\"\"},{\"label\":\"Foods my child dislikes\\/will not eat\",\"answer\":\"\"}]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, '2026-04-01', NULL, 'test test', 'my.user.web.mail.999@gmail.com', '+923039825654', 1, NULL, NULL, NULL, 1, NULL, 'Model Town', '2026-04-13 17:09:37', '2026-04-18 12:18:09', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 2, 2, 'test test', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, NULL, NULL, 'huzaifa', 'my.user.web.mail.999@gmail.com', '+447878246699', 1, NULL, NULL, NULL, 1, NULL, NULL, '2026-04-20 13:58:12', '2026-04-20 13:58:12', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(13, 3, 3, 'moishi marelus', 'uploads/child-photos/child_69eb3171554d23.46307741.jpg', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[{\"label\":\"TV show\",\"answer\":\"\"},{\"label\":\"TV character\",\"answer\":\"\"},{\"label\":\"Video\",\"answer\":\"\"},{\"label\":\"Story book\",\"answer\":\"\"},{\"label\":\"Story book character\",\"answer\":\"\"},{\"label\":\"Nursery rhyme\",\"answer\":\"\"},{\"label\":\"Game\",\"answer\":\"\"},{\"label\":\"Song\",\"answer\":\"\"},{\"label\":\"Foods my child likes\",\"answer\":\"\"},{\"label\":\"Foods my child dislikes\\/will not eat\",\"answer\":\"\"}]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, '2026-04-11', '2 months', 'WEF', 'ezmarelus@gmail.com', '+9307878246699', 1, '+93', NULL, NULL, 1, NULL, '54', '2026-04-24 14:01:37', '2026-06-01 13:58:38', 0, '[]', 0, '[]', 1, '[\"mon\"]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(14, 18, 17, 'geli', 'uploads/child-photos/child_6a03066d738c25.85175529.JPG', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 1, 1, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[\"mon\",\"tue\",\"wed\",\"thu\",\"fri\"]', '2026-05-26', '2026-06-30', '[]', 'Mother will pick up', 0, '[]', '[]', '[{\"label\":\"TV show\",\"answer\":\"\"},{\"label\":\"TV character\",\"answer\":\"\"},{\"label\":\"Video\",\"answer\":\"\"},{\"label\":\"Story book\",\"answer\":\"\"},{\"label\":\"Story book character\",\"answer\":\"\"},{\"label\":\"Nursery rhyme\",\"answer\":\"\"},{\"label\":\"Game\",\"answer\":\"\"},{\"label\":\"Song\",\"answer\":\"\"},{\"label\":\"Foods my child likes\",\"answer\":\"\"},{\"label\":\"Foods my child dislikes\\/will not eat\",\"answer\":\"\"}]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, '2024-11-14', '1 year, 7 months', 'chumi', 'c.scheiner9403@gmail.com', '+447847739403', 1, '+44', NULL, NULL, 1, NULL, '207 huntswharf house', '2026-05-12 15:48:29', '2026-06-11 02:11:34', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(17, 18, 18, 'Esty Prushinowski', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 1, '+44', NULL, NULL, 1, '+44', NULL, '2026-05-26 17:09:41', '2026-05-26 17:09:41', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(18, 18, 18, 'Esty Hertz', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[{\"label\":\"TV show\",\"answer\":\"\"},{\"label\":\"TV character\",\"answer\":\"\"},{\"label\":\"Video\",\"answer\":\"\"},{\"label\":\"Story book\",\"answer\":\"\"},{\"label\":\"Story book character\",\"answer\":\"\"},{\"label\":\"Nursery rhyme\",\"answer\":\"\"},{\"label\":\"Game\",\"answer\":\"\"},{\"label\":\"Song\",\"answer\":\"\"},{\"label\":\"Foods my child likes\",\"answer\":\"\"},{\"label\":\"Foods my child dislikes\\/will not eat\",\"answer\":\"\"}]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 1, '+44', NULL, NULL, 1, '+44', 'e5 9ue', '2026-05-26 17:10:06', '2026-09-09 18:45:01', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, '[]', '[]', '[]', '{\"local_outings\":false,\"wider_outings_transport\":false,\"photos_internal\":false,\"photos_external\":false,\"observation_sharing\":false,\"emergency_medical_treatment\":false,\"first_aid\":false,\"medication\":false,\"sunscreen\":false,\"nappy_cream\":false,\"food_tasting\":false,\"face_paint\":false,\"signed_by\":null,\"signed_at\":null,\"notes\":null}', NULL, '[]', '[]', '[]', '[]', '[]', '[]', '{\"locations\":[\"child_profile\",\"attendance\",\"meals\",\"outings\",\"emergency_contact_sheet\"]}'),
(19, 18, 18, 'Mutty  Friedman', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, NULL, NULL, NULL, NULL, '+447341473150', 1, '+44', NULL, NULL, 1, '+44', NULL, '2026-05-26 17:11:00', '2026-05-26 17:11:00', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(20, 23, 19, 'chaim silbiger', NULL, NULL, 'male', NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[{\"label\":\"TV show\",\"answer\":\"\"},{\"label\":\"TV character\",\"answer\":\"\"},{\"label\":\"Video\",\"answer\":\"\"},{\"label\":\"Story book\",\"answer\":\"\"},{\"label\":\"Story book character\",\"answer\":\"\"},{\"label\":\"Nursery rhyme\",\"answer\":\"\"},{\"label\":\"Game\",\"answer\":\"\"},{\"label\":\"Song\",\"answer\":\"\"},{\"label\":\"Foods my child likes\",\"answer\":\"\"},{\"label\":\"Foods my child dislikes\\/will not eat\",\"answer\":\"\"}]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, '2026-06-12', '5 days', NULL, 'nychakas@gmail.com', '+447585303380', 1, '+44', NULL, NULL, 1, NULL, 'leicester road', '2026-06-17 05:10:43', '2026-06-17 05:14:17', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(21, 2, 2, 'sejlhdfjkw', NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 0, '[]', NULL, NULL, '[]', NULL, 0, '[]', '[]', '[]', NULL, NULL, NULL, NULL, 0, 0, 0, 0, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, 1, '+44', NULL, NULL, 1, '+44', NULL, '2026-07-02 22:14:53', '2026-07-02 22:14:53', 0, '[]', 0, '[]', 0, '[]', NULL, NULL, '[]', '[]', '[]', '{\"local_outings\":false,\"wider_outings_transport\":false,\"photos_internal\":false,\"photos_external\":false,\"observation_sharing\":false,\"emergency_medical_treatment\":false,\"first_aid\":false,\"medication\":false,\"sunscreen\":false,\"nappy_cream\":false,\"food_tasting\":false,\"face_paint\":false,\"signed_by\":null,\"signed_at\":null,\"notes\":null}', NULL, '[]', '[]', '[]', '[]', '[]', '[]', '{\"locations\":[\"child_profile\",\"attendance\",\"meals\",\"outings\",\"emergency_contact_sheet\"],\"notes\":\"\"}');

-- --------------------------------------------------------

--
-- Table structure for table `child_attendance_sessions`
--

DROP TABLE IF EXISTS `child_attendance_sessions`;
CREATE TABLE IF NOT EXISTS `child_attendance_sessions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `recorded_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `session_date` date NOT NULL,
  `period` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `checked_in_at` datetime DEFAULT NULL,
  `checked_out_at` datetime DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `child_attendance_unique_child_day_period` (`child_id`,`session_date`,`period`),
  KEY `child_attendance_sessions_nursery_id_session_date_period_index` (`nursery_id`,`session_date`,`period`),
  KEY `child_attendance_sessions_recorded_by_user_id_foreign` (`recorded_by_user_id`),
  KEY `child_attendance_sessions_room_id_foreign` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `child_doctors`
--

DROP TABLE IF EXISTS `child_doctors`;
CREATE TABLE IF NOT EXISTS `child_doctors` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `child_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `child_doctors_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `child_menu_plans`
--

DROP TABLE IF EXISTS `child_menu_plans`;
CREATE TABLE IF NOT EXISTS `child_menu_plans` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `week_start` date DEFAULT NULL,
  `meals` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `child_menu_plans_child_id_foreign` (`child_id`),
  KEY `child_menu_plans_nursery_id_week_start_index` (`nursery_id`,`week_start`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `child_outing`
--

DROP TABLE IF EXISTS `child_outing`;
CREATE TABLE IF NOT EXISTS `child_outing` (
  `outing_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`outing_id`,`child_id`),
  KEY `child_outing_child_id_foreign` (`child_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `child_progress_reviews`
--

DROP TABLE IF EXISTS `child_progress_reviews`;
CREATE TABLE IF NOT EXISTS `child_progress_reviews` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `reviewer_id` bigint UNSIGNED DEFAULT NULL,
  `key_person_id` bigint UNSIGNED DEFAULT NULL,
  `review_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `term` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `review_date` date NOT NULL,
  `next_review_due` date DEFAULT NULL,
  `provided_to_parent_on` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `assessment_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `review_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci,
  `strengths` text COLLATE utf8mb4_unicode_ci,
  `development_needs` text COLLATE utf8mb4_unicode_ci,
  `parent_comments` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `child_progress_reviews_child_id_foreign` (`child_id`),
  KEY `child_progress_reviews_reviewer_id_foreign` (`reviewer_id`),
  KEY `child_progress_reviews_nursery_id_review_type_review_date_index` (`nursery_id`,`review_type`,`review_date`),
  KEY `child_progress_reviews_key_person_id_foreign` (`key_person_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `child_progress_reviews`
--

INSERT INTO `child_progress_reviews` (`id`, `nursery_id`, `child_id`, `reviewer_id`, `key_person_id`, `review_type`, `term`, `review_date`, `next_review_due`, `provided_to_parent_on`, `status`, `assessment_data`, `review_data`, `photo_path`, `summary`, `strengths`, `development_needs`, `parent_comments`, `created_at`, `updated_at`) VALUES
(1, 18, 18, 35, 40, 'termly', 'Autumn Term 2026', '2026-09-09', NULL, NULL, 'draft', '{\"communication_language\":{\"understands_responds\":\"beginning\",\"expresses_needs\":\"developing\",\"notes\":\"\"},\"personal_social_emotional\":{\"manages_emotions\":null,\"positive_relationships\":null,\"notes\":\"\"},\"physical_development\":{\"gross_motor\":null,\"fine_motor\":null,\"notes\":\"\"},\"literacy\":{\"books_stories\":null,\"mark_making\":null,\"notes\":\"\"},\"mathematics\":{\"number_awareness\":null,\"shape_space_measure\":null,\"notes\":\"\"},\"understanding_world\":{\"environment\":null,\"people_communities\":null,\"notes\":\"\"},\"expressive_arts_design\":{\"creative_materials\":null,\"imagination\":null,\"notes\":\"\"},\"effective_learning\":{\"curiosity\":null,\"persistence\":null,\"notes\":\"\"}}', '{\"all_about_me\":{\"practitioner\":\"\",\"parent_voice\":\"\"},\"personal_social_emotional\":{\"practitioner\":\"\",\"parent_voice\":\"\"},\"play_and_learn\":{\"practitioner\":\"\",\"parent_voice\":\"\"},\"how_i_communicate\":{\"practitioner\":\"\",\"parent_voice\":\"\"},\"communication_language\":{\"practitioner\":\"\",\"parent_voice\":\"\"},\"physical_development\":{\"practitioner\":\"\",\"parent_voice\":\"\"},\"metadata\":{\"parent_carer_name\":\"\",\"setting_actions\":\"\",\"parent_actions\":\"\"}}', NULL, NULL, NULL, NULL, NULL, '2026-09-09 18:53:37', '2026-09-09 18:53:37');

-- --------------------------------------------------------

--
-- Table structure for table `child_required_items`
--

DROP TABLE IF EXISTS `child_required_items`;
CREATE TABLE IF NOT EXISTS `child_required_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `child_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `child_required_items_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `child_required_items`
--

INSERT INTO `child_required_items` (`id`, `child_id`, `name`, `file_path`, `is_primary`, `created_at`, `updated_at`) VALUES
(1, 14, 'Child\'s passport or birth certificate', NULL, 1, '2026-06-11 02:12:44', '2026-06-11 02:12:44'),
(2, 18, 'Child\'s passport or birth certificate', NULL, 1, '2026-09-09 18:45:01', '2026-09-09 18:45:01');

-- --------------------------------------------------------

--
-- Table structure for table `child_required_item_files`
--

DROP TABLE IF EXISTS `child_required_item_files`;
CREATE TABLE IF NOT EXISTS `child_required_item_files` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `child_required_item_id` bigint UNSIGNED NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `child_required_item_files_child_required_item_id_foreign` (`child_required_item_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `child_required_item_files`
--

INSERT INTO `child_required_item_files` (`id`, `child_required_item_id`, `file_path`, `original_name`, `created_at`, `updated_at`) VALUES
(1, 1, 'uploads/required-items/child_6a29d34c6738d9.77904124.pdf', 'esty-hertz-daily-log-2026-06-10 (1).pdf', '2026-06-11 02:12:44', '2026-06-11 02:12:44'),
(2, 2, 'uploads/required-items/child_6aa162ddb57fe8.03951451.jpg', 'IMG_6596.JPG', '2026-09-09 18:45:01', '2026-09-09 18:45:01'),
(3, 2, 'uploads/required-items/child_6aa162ddb78824.36024923.png', '40a9ce50-b0bb-4355-8502-bc1f27909867.png', '2026-09-09 18:45:01', '2026-09-09 18:45:01');

-- --------------------------------------------------------

--
-- Table structure for table `compliance_policies`
--

DROP TABLE IF EXISTS `compliance_policies`;
CREATE TABLE IF NOT EXISTS `compliance_policies` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `version` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1.0',
  `effective_date` date DEFAULT NULL,
  `last_reviewed_at` date DEFAULT NULL,
  `next_review_at` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'current',
  `is_applicable` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `compliance_policy_nursery_slug_unique` (`nursery_id`,`slug`),
  KEY `compliance_policies_created_by_foreign` (`created_by`),
  KEY `compliance_policies_updated_by_foreign` (`updated_by`),
  KEY `compliance_policy_category_status_index` (`nursery_id`,`category`,`status`),
  KEY `compliance_policy_review_index` (`nursery_id`,`next_review_at`)
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `compliance_policies`
--

INSERT INTO `compliance_policies` (`id`, `nursery_id`, `category`, `title`, `slug`, `content`, `version`, `effective_date`, `last_reviewed_at`, `next_review_at`, `status`, `is_applicable`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 2, 'Safeguarding & Child Protection', 'Safeguarding Policy', 'safeguarding-policy', '{\"text\":\"Purpose\\nTo safeguard and promote the welfare of every child and provide a safe, secure and nurturing environment.\\nPolicy Statement\\nThe safety and wellbeing of every child is my highest priority. I follow the EYFS safeguarding and welfare requirements and local safeguarding procedures. I will always act in the child\'s best interests and take appropriate action where concerns arise.\\nI will:\\n- Provide a safe and secure environment.\\n- Ensure anyone caring for children is suitable and appropriately trained.\\n- Maintain confidentiality while sharing information when required to safeguard a child.\\n- Listen to children and take all safeguarding concerns seriously.\\n- Record concerns accurately and report them to the appropriate agencies.\\n- Work with parents and professionals where appropriate.\\n- Follow the Prevent Duty and promote British Values.\\n- Follow procedures for allegations against adults working in the setting.\\nRelated Policies & Procedures\\n- Missing Child Procedure\\n- Uncollected Child Procedure\\n- Mobile & Camera Policy\\n- Visitor Management Procedure\\n- Confidentiality & GDPR Policy\\n- Staff Suitability Policy\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(2, 2, 'Safeguarding & Child Protection', 'Missing Child Procedure', 'missing-child-procedure', '{\"text\":\"Purpose\\nTo ensure every reasonable step is taken to prevent a child from going missing and to provide a clear procedure to follow should a child become unaccounted for while in my care.\\nPolicy Statement\\nThe safety and wellbeing of every child is my highest priority. I will maintain appropriate supervision, carry out risk assessments, and follow this procedure immediately if a child is missing.\\nPrevention\\nTo reduce the risk of a child going missing, I will:\\n- Supervise children appropriately at all times.\\n- Carry out risk assessments for the premises and all outings.\\n- Keep doors, gates and exits secure where appropriate.\\n- Complete regular headcounts, particularly during outings and transitions.\\n- Teach children age-appropriate safety rules.\\n- Carry emergency contact details and a mobile phone on outings.\\nProcedure\\nIf a child becomes missing while in my care, I will:\\n- Remain calm and ensure the other children are kept safe and supervised.\\n- Carry out an immediate search of the setting or surrounding area.\\n- Ask any available staff or responsible adults to assist with the search while maintaining supervision of the remaining children.\\n- If the child is not located immediately, contact the police without delay.\\n- Inform the child\'s parent or carer as soon as possible.\\n- Follow any instructions given by the emergency services.\\n- Record the incident, actions taken and outcome.\\n- Notify Ofsted and any other relevant authorities where required.\\nAfter the Incident\\nFollowing any missing child incident, I will:\\n- Complete an incident record.\\n- Review how the incident occurred.\\n- Update risk assessments and procedures where necessary.\\n- Implement any actions needed to reduce the risk of recurrence.\\nRelated Policies\\n- Safeguarding Policy\\n- Outings Policy\\n- Health & Safety Policy\\n- Risk Assessment Policy\\nRelated Records\\n- Missing Child Incident Record\\n- Risk Assessments\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(3, 2, 'Safeguarding & Child Protection', 'Uncollected Child Procedure', 'uncollected-child-procedure', '{\"text\":\"Purpose\\nTo ensure children remain safe if they are not collected at the agreed time.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will follow clear procedures to manage late or uncollected children.\\nProcedures\\nI will:\\n- Supervise and reassure the child until collection.\\n- Contact the parent\\/carer if the child is not collected on time.\\n- Contact emergency contacts if the parent\\/carer cannot be reached.\\n- Follow safeguarding procedures if the child remains uncollected.\\n- Record the incident and actions taken.\\n- Notify relevant authorities where required.\\nRelated Policies\\n- Safeguarding Policy\\n- Missing Child Procedure\\nRelated Records\\n- Late Collection Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(4, 2, 'Safeguarding & Child Protection', 'Mobile Phone & Camera Policy', 'mobile-phone-camera-policy', '{\"text\":\"Purpose\\nTo protect children\'s privacy, safeguard their wellbeing, and ensure that mobile phones, cameras and other recording devices are used safely and appropriately.\\nPolicy Statement\\nChildren\'s privacy and safety are of paramount importance. Photographs and recordings will only be taken for legitimate educational or care purposes, with appropriate parental consent, and all mobile devices will be used responsibly to safeguard children.\\nProcedures\\nI will:\\n- Obtain written parental consent before taking photographs or videos of children.\\n- Use photographs only for authorised purposes, such as observations, learning journeys or parent communication.\\n- Store photographs and videos securely and delete them when they are no longer required.\\n- Ensure visitors do not use mobile phones, cameras or recording devices in areas where children are present unless authorised.\\n- Use my mobile phone only when necessary for childcare or emergency purposes while children are in my care.\\n- Ask children who bring a mobile phone or smart device to store it safely until it is needed or collection time, unless there is an agreed reason for its use.\\n- Challenge and report any unauthorised photography or recording within the setting.\\nRelated Policies\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\n- Online Safety Policy (if applicable)\\nRelated Records\\n- Photo & Video Consent Form\\n- Incident Record (if required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(5, 2, 'Safeguarding & Child Protection', 'Visitor Management Procedure', 'visitor-management-procedure', '{\"text\":\"Purpose\\nTo ensure visitors are managed safely and children are protected while in the setting.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure all visitors are identified, supervised where required, and follow the setting\\u2019s safeguarding procedures.\\nProcedures\\nI will:\\n- Check the identity of visitors before allowing access to children.\\n- Ensure visitors sign in and provide details where required.\\n- Never allow unauthorised visitors to have unsupervised access to children.\\n- Supervise visitors while they are in areas where children are present.\\n- Ensure visitors follow confidentiality and safeguarding requirements.\\n- Record any concerns or incidents involving visitors.\\nRelated Policies\\n- Safeguarding Policy\\n- Mobile Phone & Camera Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Visitor Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(6, 2, 'Safeguarding & Child Protection', 'Prevent Duty Procedure', 'prevent-duty-procedure', '{\"text\":\"Purpose\\nTo protect children from the risk of harm, including exposure to extreme views, radicalisation, or terrorism.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will promote children\\u2019s welfare, respect, and understanding while remaining alert to any concerns relating to radicalisation or extremism.\\nProcedures\\nI will:\\n- Promote positive values, diversity, and respect for others.\\n- Support children to develop confidence, independence, and critical thinking skills.\\n- Be aware of signs that may indicate a safeguarding concern.\\n- Report any concerns about a child, family member, or visitor following safeguarding procedures.\\n- Seek advice from relevant safeguarding professionals where required.\\n- Keep appropriate records of any concerns and actions taken.\\nRelated Policies\\n- Safeguarding Policy\\n- Equal Opportunities Policy\\n- Inclusion Policy\\nRelated Records\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(7, 2, 'Safeguarding & Child Protection', 'Allegations Against Adults Procedure', 'allegations-against-adults-procedure', '{\"text\":\"Purpose\\nTo ensure any concerns or allegations about an adult working with or caring for children are managed quickly and safely.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will take all allegations seriously and follow safeguarding procedures to protect children and ensure concerns are handled appropriately.\\nProcedures\\nI will:\\n- Take any allegation or concern seriously and respond appropriately.\\n- Ensure the child\\u2019s safety and wellbeing is prioritised.\\n- Record details of the concern accurately.\\n- Report concerns to the appropriate safeguarding authority where required.\\n- Follow advice from safeguarding professionals and relevant agencies.\\n- Maintain confidentiality and share information only with those who need to know.\\nRelated Policies\\n- Safeguarding Policy\\n- Staff Suitability Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(8, 2, 'Safeguarding & Child Protection', 'Emergency & Terrorist Incident Procedure', 'emergency-terrorist-incident-procedure', '{\"text\":\"Purpose\\nTo ensure children are kept safe and appropriate action is taken during a terrorist incident or national emergency.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will follow emergency procedures, work with emergency services and take all reasonable steps to protect children in my care.\\nProcedures\\nI will:\\n- Remain calm and ensure children are supervised and kept safe.\\n- Follow instructions from emergency services and relevant authorities.\\n- Move children to a safe area or follow lockdown procedures where required.\\n- Keep emergency contact details up to date.\\n- Contact parents\\/carers when it is safe and appropriate to do so.\\n- Avoid sharing unconfirmed information and maintain confidentiality.\\n- Record details of the incident and actions taken.\\n- Review procedures and risk assessments following any emergency.\\nRelated Policies\\n- Safeguarding Policy\\n- Prevent Duty Procedure\\n- Health & Safety Policy\\n- Fire Safety Policy\\nRelated Records\\n- Emergency Contact Records\\n- Risk Assessments\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(9, 2, 'Safeguarding & Child Protection', 'Online Safety Policy', 'online-safety-policy', '{\"text\":\"Purpose\\nTo ensure children are protected when using digital technology and online resources.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will promote safe and appropriate use of technology and protect children from online risks.\\nProcedures\\nI will:\\n- Ensure children only access age-appropriate digital content and devices.\\n- Supervise children when using technology.\\n- Teach children simple online safety messages appropriate to their age and understanding.\\n- Obtain parental consent where digital photographs, videos or online platforms are used.\\n- Store children\\u2019s digital information securely and follow GDPR requirements.\\n- Ensure adults use technology responsibly and appropriately around children.\\n- Report and respond to any online safety concerns following safeguarding procedures.\\nRelated Policies\\n- Safeguarding Policy\\n- Mobile Phone & Camera Policy\\n- Confidentiality & GDPR Policy\\n- Prevent Duty Procedure\\nRelated Records\\n- Photo & Video Consent Form\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(10, 2, 'Health, Safety & Wellbeing', 'Health & Safety Policy', 'health-safety-policy', '{\"text\":\"Purpose\\nTo ensure children are cared for in a safe, healthy and suitable environment in line with EYFS requirements.\\nPolicy Statement\\nThe safety, health and wellbeing of children is my priority. I will take reasonable steps to identify and reduce risks, maintain a safe environment, and promote good health and hygiene.\\nProcedures\\nI will:\\n- Complete regular risk assessments and take action to reduce identified risks.\\n- Ensure premises, equipment and resources are safe, suitable and regularly checked.\\n- Maintain fire safety procedures, including regular alarm checks and emergency evacuation practice.\\n- Keep doors, gates and access points secure to protect children.\\n- Ensure children are supervised and protected from hazards.\\n- Hold a current Paediatric First Aid certificate.\\n- Promote good hygiene, including regular handwashing and safe nappy changing procedures.\\n- Encourage healthy eating, exercise and outdoor play.\\n- Keep toys, equipment and children\\u2019s areas clean and well maintained.\\n- Record and review any accidents, incidents or safety concerns.\\nRelated Policies\\n- Fire Safety Policy\\n- Risk Assessment Policy\\n- Illness Policy\\n- Outings Policy\\n- Smoking Policy\\n- Accident & Emergency Procedure\\nRelated Records\\n- Risk Assessments\\n- Accident Record\\n- Fire Drill Record\\n- Maintenance Checks\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(11, 2, 'Health, Safety & Wellbeing', 'Accident & Emergency Procedure', 'accident-emergency-procedure', '{\"text\":\"Purpose\\nTo ensure accidents, injuries and emergencies are managed safely and appropriately.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will provide appropriate first aid, record incidents and take action to protect children in my care.\\nProcedures\\nI will:\\n- Ensure appropriate first aid arrangements are in place, including a current Paediatric First Aid qualification where required.\\n- Respond calmly and provide first aid or seek emergency medical assistance when necessary.\\n- Ensure children are supervised and kept safe following an accident or emergency.\\n- Record all accidents, injuries and emergency situations.\\n- Inform parents\\/carers of accidents and injuries involving their child.\\n- Report serious accidents, injuries or incidents to Ofsted and other relevant authorities where required.\\n- Review procedures and risk assessments following significant incidents.\\nRelated Policies\\n- Health & Safety Policy\\n- Safeguarding Policy\\n- Medication Policy\\n- Outings Policy\\nRelated Records\\n- Accident Record\\n- Incident Record\\n- First Aid Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(12, 2, 'Health, Safety & Wellbeing', 'Risk Assessment Policy', 'risk-assessment-policy', '{\"text\":\"Purpose\\nTo ensure risks are identified, managed and reduced to keep children safe in the setting and during activities.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will regularly assess potential risks and take appropriate action to provide a safe environment.\\nProcedures\\nI will:\\n- Complete regular risk assessments of the setting, equipment and activities.\\n- Identify hazards and take steps to remove or reduce risks.\\n- Complete additional risk assessments for outings and specific activities.\\n- Review risk assessments regularly and update them when circumstances change.\\n- Ensure staff and anyone involved in childcare understand safety procedures.\\n- Record significant risks and actions taken.\\nRelated Policies\\n- Health & Safety Policy\\n- Outings Policy\\n- Fire Safety Policy\\n- Accident & Emergency Procedure\\nRelated Records\\n- Risk Assessments\\n- Safety Check Records\\n- Incident Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(13, 2, 'Health, Safety & Wellbeing', 'Alcohol & Drugs Policy', 'alcohol-drugs-policy', '{\"text\":\"Purpose\\nTo ensure children are cared for in a safe environment where adults are fit and able to provide appropriate care.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure that no adult caring for or having contact with children is affected by alcohol, illegal drugs, or medication that may impair their ability to care for children.\\nProcedures\\nI will:\\n- Ensure adults do not care for children while under the influence of alcohol or drugs.\\n- Seek medical advice if medication may affect an adult\\u2019s ability to care for children.\\n- Store alcohol, medication and other substances safely away from children.\\n- Take appropriate action if I believe a parent\\/carer collecting a child is under the influence of alcohol or drugs.\\n- Follow safeguarding procedures and seek advice if a child\\u2019s safety may be at risk.\\nRelated Policies\\n- Safeguarding Policy\\n- Health & Safety Policy\\n- Medication Policy\\nRelated Records\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(14, 2, 'Health, Safety & Wellbeing', 'Medication Policy', 'medication-policy', '{\"text\":\"Purpose\\nTo ensure medication is administered safely and appropriately to children in my care.\\nPolicy Statement\\nThe health and wellbeing of children is my priority. I will only administer medication with appropriate parental consent and follow safe procedures to protect children.\\nProcedures\\nI will:\\n- Only administer medication with written permission from parents\\/carers.\\n- Ensure prescribed medication is intended for the child it is given to and is clearly labelled.\\n- Check the child\\u2019s name, medication, dosage, instructions, expiry date and storage requirements before administering.\\n- Record all medication given, including the time and dosage.\\n- Ask parents\\/carers to sign medication records where required.\\n- Work with parents and health professionals to support children with medical conditions.\\n- Complete appropriate training where required for specific medical needs, such as inhalers or auto-injectors.\\n- Ensure emergency medication is available when needed, including during outings.\\n- Store all medication safely, securely and according to instructions.\\nRelated Policies\\n- Health & Safety Policy\\n- Illness Policy\\n- Safeguarding Policy\\nRelated Records\\n- Medication Consent Form\\n- Medication Record\\n- Medical Care Plan (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(15, 2, 'Health, Safety & Wellbeing', 'Illness & Infectious Diseases Policy', 'illness-infectious-diseases-policy', '{\"text\":\"Purpose\\nTo promote good health and reduce the spread of illness and infectious diseases within the setting.\\nPolicy Statement\\nThe health and wellbeing of children is my priority. I will maintain good hygiene practices and follow appropriate procedures when a child becomes unwell.\\nProcedures\\nI will:\\n- Encourage children to follow good hygiene practices, including regular handwashing and covering coughs and sneezes.\\n- Ensure adults and children follow safe hygiene routines.\\n- Provide tissues and dispose of them safely after use.\\n- Use appropriate protective measures when dealing with bodily fluids and nappy changing.\\n- Clean areas, toys and equipment regularly to reduce the spread of infection.\\n- Contact parents\\/carers if a child becomes unwell and arrange collection where required.\\n- Follow recommended exclusion periods for infectious illnesses.\\n- Inform parents\\/carers if there is a confirmed infectious illness affecting the setting.\\n- Seek medical advice or follow public health guidance where necessary.\\nRelated Policies\\n- Health & Safety Policy\\n- Medication Policy\\n- Food Policy\\n- Safeguarding Policy\\nRelated Records\\n- Illness Record\\n- Incident Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(16, 2, 'Health, Safety & Wellbeing', 'Food & Nutrition Policy', 'food-nutrition-policy', '{\"text\":\"Purpose\\nTo ensure children receive healthy, nutritious food and drinks that support their growth, development and wellbeing.\\nPolicy Statement\\nThe health and wellbeing of children is my priority. I will provide a balanced diet, promote healthy eating habits, and follow safe food hygiene practices.\\nProcedures\\nI will:\\n- Obtain information about children\\u2019s dietary requirements, allergies, preferences and cultural needs.\\n- Work with parents\\/carers to support children\\u2019s individual dietary needs.\\n- Provide healthy meals and snacks suitable for children\\u2019s ages and development.\\n- Encourage children to explore different foods and understand the benefits of healthy eating.\\n- Ensure fresh drinking water is available at all times.\\n- Follow food hygiene and safe preparation practices.\\n- Ensure food preparation areas, equipment and utensils are clean and suitable.\\n- Store food safely to prevent contamination or spoilage.\\n- Keep pets away from food preparation areas.\\n- Promote good handwashing before food handling and eating.\\n- Follow guidance for food allergies, intolerances and special diets.\\n- Report food-related incidents or outbreaks to relevant authorities where required.\\nRelated Policies\\n- Health & Safety Policy\\n- Medication Policy\\n- Allergy & Intolerance Procedure\\n- Safeguarding Policy\\nRelated Records\\n- Dietary Requirements Form\\n- Allergy Information Record\\n- Food Hygiene Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(17, 2, 'Health, Safety & Wellbeing', 'Smoking Policy', 'smoking-policy', '{\"text\":\"Purpose\\nTo ensure children are cared for in a smoke-free and safe environment.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure children are not exposed to tobacco smoke or other harmful fumes while in my care.\\nProcedures\\nI will:\\n- Ensure no one smokes inside the setting or in areas used by children.\\n- Ensure outdoor areas are smoke-free when children are present.\\n- Prevent children from accessing areas where smoking has taken place unless they have been made safe and ventilated.\\n- Ensure activities involving smoke, such as bonfires or fireworks, do not take place while children are present.\\n- Take appropriate steps to protect children from any exposure to harmful fumes or substances.\\nRelated Policies\\n- Health & Safety Policy\\n- Fire Safety Policy\\n- Outings Policy\\nRelated Records\\n- Risk Assessments\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(18, 2, 'Health, Safety & Wellbeing', 'Fire Safety Policy', 'fire-safety-policy', '{\"text\":\"Purpose\\nTo ensure children are protected from the risk of fire and that appropriate procedures are in place in an emergency.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will take reasonable steps to reduce fire risks and ensure children understand what to do in the event of a fire.\\nProcedures\\nI will:\\n- Complete regular fire safety checks and risk assessments.\\n- Ensure smoke alarms are tested regularly and maintained.\\n- Keep fire exits and escape routes clear.\\n- Ensure children and adults are familiar with emergency evacuation procedures.\\n- Practise fire drills regularly and record the outcomes.\\n- Store flammable items safely away from children.\\n- Keep heating equipment and electrical items safe and suitable for use.\\n- Contact emergency services and follow emergency procedures if a fire occurs.\\nRelated Policies\\n- Health & Safety Policy\\n- Smoking Policy\\n- Risk Assessment Policy\\n- Outings Policy\\nRelated Records\\n- Fire Drill Record\\n- Fire Safety Risk Assessment\\n- Maintenance Checks\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(19, 2, 'Health, Safety & Wellbeing', 'Outings Policy', 'outings-policy', '{\"text\":\"Purpose\\nTo ensure children remain safe and supported during outings away from the setting.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will plan outings carefully, complete risk assessments and ensure appropriate arrangements are in place before leaving the setting.\\nProcedures\\nI will:\\n- Obtain parental consent before taking children on outings.\\n- Complete a risk assessment before each outing.\\n- Ensure suitable supervision and appropriate adult-to-child ratios are maintained.\\n- Carry essential information and equipment, including emergency contacts, first aid supplies and a mobile phone.\\n- Ensure children are supervised at all times and follow safety procedures.\\n- Follow the Missing Child Procedure if a child becomes separated during an outing.\\n- Record and review any accidents, incidents or concerns.\\nRelated Policies\\n- Missing Child Procedure\\n- Health & Safety Policy\\n- Accident & Emergency Procedure\\n- Safeguarding Policy\\nRelated Records\\n- Outing Risk Assessment\\n- Parent Consent Form\\n- Accident\\/Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(20, 2, 'Health, Safety & Wellbeing', 'Sleep & Rest Policy', 'sleep-rest-policy', '{\"text\":\"Purpose\\nTo ensure children have safe, comfortable and appropriate opportunities for sleep and rest.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will provide suitable sleep and rest arrangements that meet each child\\u2019s individual needs.\\nProcedures\\nI will:\\n- Discuss children\\u2019s sleep routines and needs with parents\\/carers.\\n- Provide a safe and suitable environment for children to rest or sleep.\\n- Follow safe sleep guidance, especially for babies and younger children.\\n- Ensure children are appropriately supervised while sleeping or resting.\\n- Check sleeping children regularly and respond to their individual needs.\\n- Maintain a comfortable and hygienic sleep environment.\\n- Record and share any concerns about a child\\u2019s sleep or wellbeing with parents\\/carers.\\nRelated Policies\\n- Health & Safety Policy\\n- Safeguarding Policy\\n- Risk Assessment Policy\\n- Illness & Infectious Diseases Policy\\nRelated Records\\n- Sleep Record (where required)\\n- Child Information Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(21, 2, 'Health, Safety & Wellbeing', 'Nappy Changing & Toileting Procedure', 'nappy-changing-toileting-procedure', '{\"text\":\"Purpose\\nTo ensure children\\u2019s personal care needs are supported safely, hygienically and with respect for their dignity.\\nPolicy Statement\\nChildren\\u2019s health, safety and wellbeing is my priority. I will provide personal care in a respectful way that supports each child\\u2019s individual development and independence.\\nProcedures\\nI will:\\n- Follow safe hygiene practices during nappy changing and toileting.\\n- Wash hands before and after providing personal care.\\n- Use appropriate protective measures where required.\\n- Ensure changing areas and equipment are clean and suitable.\\n- Encourage children\\u2019s independence and confidence with toileting when they are ready.\\n- Follow individual routines and guidance provided by parents\\/carers.\\n- Maintain children\\u2019s privacy and dignity at all times.\\n- Record and report any concerns relating to a child\\u2019s health or wellbeing.\\nRelated Policies\\n- Health & Safety Policy\\n- Illness & Infectious Diseases Policy\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Child Information Record\\n- Personal Care Plan (where required)\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(22, 2, 'Children\'s Development, Behaviour & Inclusion', 'Behaviour Policy', 'behaviour-policy', '{\"text\":\"Purpose\\nTo promote positive behaviour and create a safe, respectful and supportive environment where children can develop.\\nPolicy Statement\\nChildren learn best in a positive environment where they feel valued and supported. I will encourage good behaviour through praise, positive role modelling and clear boundaries.\\nProcedures\\nI will:\\n- Encourage and recognise positive behaviour through praise and encouragement.\\n- Act as a positive role model for children.\\n- Provide children with opportunities to develop confidence, responsibility and self-esteem.\\n- Teach children to treat others with kindness and respect.\\n- Not tolerate bullying, aggression or behaviour that may harm others.\\n- Talk with children about their behaviour and help them understand the impact of their actions.\\n- Work in partnership with parents\\/carers to support children\\u2019s individual needs.\\n- Provide additional support and guidance for children who need help managing their behaviour.\\n- Never use physical punishment or threaten to do so.\\n- Use physical intervention only when necessary to prevent immediate harm or injury, and record and inform parents where required.\\nRelated Policies\\n- Safeguarding Policy\\n- SEND Policy\\n- Inclusion Policy\\n- Equal Opportunities Policy\\nRelated Records\\n- Behaviour Record (where required)\\n- Incident Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(23, 2, 'Children\'s Development, Behaviour & Inclusion', 'SEND Policy', 'send-policy', '{\"text\":\"Purpose\\nTo ensure children with special educational needs and\\/or disabilities (SEND) receive appropriate support and opportunities to reach their full potential.\\nPolicy Statement\\nEvery child is valued and included. I will work in partnership with children, parents\\/carers and other professionals to support individual needs and promote positive outcomes.\\nProcedures\\nI will:\\n- Identify and respond to children\\u2019s individual needs through observation and communication.\\n- Work closely with parents\\/carers to understand each child\\u2019s strengths, needs and development.\\n- Make reasonable adjustments to support children\\u2019s participation and inclusion.\\n- Provide activities and experiences that support each child\\u2019s learning and development.\\n- Work with relevant professionals where additional advice or support is needed.\\n- Keep appropriate records and review children\\u2019s progress regularly.\\n- Ensure all children are treated with respect, dignity and equality.\\nRelated Policies\\n- Inclusion Policy\\n- Equal Opportunities Policy\\n- Safeguarding Policy\\n- Behaviour Policy\\nRelated Records\\n- Child Development Records\\n- Individual Support Plan (where required)\\n- Parent Communication Record\\n- Professional Reports (where applicable)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(24, 2, 'Children\'s Development, Behaviour & Inclusion', 'Inclusion Policy', 'inclusion-policy', '{\"text\":\"Purpose\\nTo ensure every child is valued, included and supported regardless of their background, ability, culture, religion or individual needs.\\nPolicy Statement\\nI believe every child has the right to feel respected, included and supported. I will provide an environment where children can participate, develop confidence and celebrate differences.\\nProcedures\\nI will:\\n- Observe and assess children\\u2019s development to understand their individual needs and interests.\\n- Adapt activities and experiences to ensure all children can participate.\\n- Treat all children fairly and challenge discrimination or inappropriate behaviour.\\n- Encourage children to respect and value each other\\u2019s differences.\\n- Provide resources that reflect diverse cultures, abilities and family backgrounds.\\n- Support children who speak English as an additional language.\\n- Work in partnership with parents\\/carers to learn about children\\u2019s cultures, traditions and needs.\\n- Celebrate diversity through books, activities, food, festivals and shared experiences.\\nRelated Policies\\n- SEND Policy\\n- Equal Opportunities Policy\\n- Behaviour Policy\\n- Safeguarding Policy\\nRelated Records\\n- Child Development Records\\n- Individual Support Plan (where required)\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(25, 2, 'Children\'s Development, Behaviour & Inclusion', 'Equal Opportunities Policy', 'equal-opportunities-policy', '{\"text\":\"Purpose\\nTo ensure all children receive fair and equal opportunities and are valued regardless of their background, culture, religion, gender, ability or individual needs.\\nPolicy Statement\\nEvery child has the right to be treated with respect, dignity and fairness. I will promote inclusion, diversity and equality through my practice and provide opportunities for all children to learn and develop.\\nProcedures\\nI will:\\n- Provide resources, toys and activities that reflect different cultures, abilities, languages and family backgrounds.\\n- Ensure all children can access activities and make reasonable adjustments where needed.\\n- Support children with additional needs and seek advice, training or professional support where required.\\n- Observe and assess children\\u2019s development to identify individual needs and support progress.\\n- Challenge discrimination, stereotypes and inappropriate behaviour.\\n- Encourage children to respect and value differences.\\n- Promote diversity through books, activities, celebrations and experiences.\\n- Support children learning English as an additional language where required.\\n- Promote British Values, including respect, tolerance, democracy and individual liberty.\\n- Work in partnership with parents\\/carers to support each child\\u2019s unique needs.\\nRelated Policies\\n- Inclusion Policy\\n- SEND Policy\\n- Behaviour Policy\\n- Safeguarding Policy\\nRelated Records\\n- Child Development Records\\n- Individual Support Plan (where required)\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(26, 2, 'Children\'s Development, Behaviour & Inclusion', 'Child Observation, Assessment & Planning Policy', 'child-observation-assessment-planning-policy', '{\"text\":\"Purpose\\nTo support children\\u2019s learning and development by observing, assessing and planning for their individual needs.\\nPolicy Statement\\nEvery child is unique and develops at their own pace. I will use observations and assessments to understand children\\u2019s interests, strengths and areas for development in line with the EYFS.\\nProcedures\\nI will:\\n- Observe children during play and daily activities.\\n- Use observations to understand children\\u2019s development and plan suitable experiences.\\n- Support children\\u2019s individual interests, needs and next steps.\\n- Monitor progress and share relevant information with parents\\/carers.\\n- Work with parents and other professionals where additional support is needed.\\n- Keep accurate records of children\\u2019s learning and development.\\n- Review and adapt activities to ensure children are supported and challenged.\\nRelated Policies\\n- SEND Policy\\n- Inclusion Policy\\n- Equal Opportunities Policy\\n- Working with Parents Policy\\nRelated Records\\n- Child Development Records\\n- Observations\\n- Progress Assessments\\n- Parent Communication Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(27, 2, 'Parents & Communication', 'Working with Parents Policy', 'working-with-parents-policy', '{\"text\":\"Purpose\\nTo build positive partnerships with parents and carers to support children\\u2019s wellbeing, development and learning.\\nPolicy Statement\\nParents are children\\u2019s first educators, and I value working together to provide consistent care. I will maintain open communication and create a welcoming, inclusive environment.\\nProcedures\\nI will:\\n- Treat all children and families with respect and provide an inclusive service.\\n- Share information about policies, routines and activities provided.\\n- Complete contracts and required records with parents before care begins.\\n- Keep up-to-date information about children\\u2019s emergency contacts, health needs, dietary requirements and parental responsibilities.\\n- Work with parents to understand and respect their values, preferences and children\\u2019s individual needs.\\n- Communicate regularly about children\\u2019s progress, daily experiences and wellbeing.\\n- Discuss any changes that may affect a child\\u2019s care or development.\\n- Welcome feedback from parents and respond appropriately to concerns.\\n- Display required registration information and relevant details for parents.\\nRelated Policies\\n- Complaints Policy\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\n- SEND Policy\\nRelated Records\\n- Child Record Form\\n- Parent Contract\\n- Consent Forms\\n- Parent Communication Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(28, 2, 'Parents & Communication', 'Complaints Policy', 'complaints-policy', '{\"text\":\"Purpose\\nTo ensure complaints and concerns are handled fairly, professionally and in a timely manner.\\nPolicy Statement\\nI value positive relationships with parents and carers and welcome feedback. I will take all complaints seriously and work to resolve concerns appropriately.\\nProcedures\\nI will:\\n- Accept complaints verbally or in writing and aim to resolve concerns wherever possible.\\n- Listen to concerns and respond in a professional and respectful manner.\\n- Investigate written complaints relating to children\\u2019s welfare and safeguarding requirements.\\n- Notify Ofsted and other relevant agencies where required.\\n- Keep a written record of complaints, actions taken and outcomes.\\n- Maintain confidentiality and share information only when necessary.\\n- Provide complaint records to Ofsted if requested.\\nRelated Policies\\n- Safeguarding Policy\\n- Working with Parents Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Complaints Record\\n- Parent Communication Record\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(29, 2, 'Parents & Communication', 'Working with Other Professionals Policy', 'working-with-other-professionals-policy', '{\"text\":\"Purpose\\nTo ensure children receive consistent support through effective partnership working with parents, other settings and professionals.\\nPolicy Statement\\nChildren benefit when the adults involved in their care work together. I will work collaboratively with parents\\/carers and other professionals to support each child\\u2019s learning, development and wellbeing.\\nProcedures\\nI will:\\n- Work in partnership with other childcare providers and professionals involved in a child\\u2019s care.\\n- Prioritise each child\\u2019s individual needs when sharing information and providing support.\\n- Obtain appropriate consent before sharing information with other settings or professionals.\\n- Share relevant information, including observations, assessments and progress updates, where appropriate.\\n- Communicate through meetings, discussions, telephone calls or written communication.\\n- Work alongside professionals such as SENCOs, health visitors, therapists and support services when required.\\n- Maintain confidentiality and follow data protection requirements.\\nRelated Policies\\n- SEND Policy\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\n- Working with Parents Policy\\nRelated Records\\n- Parent Consent Forms\\n- Child Development Records\\n- Professional Reports\\n- Communication Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(30, 2, 'Records, Privacy & Compliance', 'Confidentiality & GDPR Policy', 'confidentiality-gdpr-policy', '{\"text\":\"Purpose\\nTo ensure children\\u2019s and families\\u2019 personal information is collected, stored and shared safely in line with GDPR requirements.\\nPolicy Statement\\nI respect the privacy of children and families. I will only collect, use, store and share information when necessary to provide safe care and meet legal requirements.\\nProcedures\\nI will:\\n- Collect only information needed to support children\\u2019s care, learning and safeguarding.\\n- Explain why information is collected and how it will be used.\\n- Keep personal information accurate and update records when required.\\n- Store paper records securely and protect digital information with appropriate security measures.\\n- Keep information only for as long as necessary and dispose of records securely.\\n- Share information only with appropriate people and agencies where there is consent or a legal requirement.\\n- Provide parents\\/carers with access to their child\\u2019s records upon request.\\n- Maintain confidentiality and expect families to respect the privacy of others.\\n- Report and record any suspected data breaches and take appropriate action.\\nRelated Policies\\n- Safeguarding Policy\\n- Working with Parents Policy\\n- Working with Other Professionals Policy\\n- Complaints Policy\\nRelated Records\\n- Privacy Notice\\n- Child Records\\n- Consent Forms\\n- Data Breach Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(31, 2, 'Staff & Professional Practice', 'Staff Suitability & Key Person Policy', 'staff-suitability-key-person-policy', '{\"text\":\"Purpose\\nTo ensure adults caring for children are suitable, supported and able to provide safe and effective care.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure anyone working with children meets suitability requirements and that each child receives consistent support through a key person approach.\\nProcedures\\nI will:\\n- Complete appropriate recruitment checks, including references and DBS checks where required.\\n- Ensure adults understand their roles, responsibilities and safeguarding requirements.\\n- Provide suitable training and opportunities for professional development.\\n- Ensure staff follow health and safety procedures and childcare policies.\\n- Assign each child a key person to support their individual needs, development and wellbeing.\\n- Build positive relationships with children and families to provide consistent care.\\nRelated Policies\\n- Safeguarding Policy\\n- Health & Safety Policy\\n- Confidentiality & GDPR Policy\\n- SEND Policy\\nRelated Records\\n- Staff Records\\n- DBS Checks\\n- Training Records\\n- Key Person Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(32, 2, 'Staff & Professional Practice', 'Staff Training & Development Policy', 'staff-training-development-policy', '{\"text\":\"Purpose\\nTo ensure adults caring for children have the knowledge, skills and training needed to provide safe and effective care.\\nPolicy Statement\\nI value ongoing learning and professional development. I will ensure that anyone working with children receives appropriate training and understands their responsibilities.\\nProcedures\\nI will:\\n- Ensure adults working with children have suitable knowledge, skills and experience.\\n- Complete required training, including safeguarding and paediatric first aid where applicable.\\n- Keep training up to date and attend relevant refresher courses.\\n- Identify areas for further development and improvement.\\n- Ensure staff understand and follow setting policies and procedures.\\n- Encourage continuous professional development to improve the quality of care provided.\\n- Keep accurate records of training completed.\\nRelated Policies\\n- Staff Suitability & Key Person Policy\\n- Safeguarding Policy\\n- Health & Safety Policy\\n- SEND Policy\\nRelated Records\\n- Training Records\\n- Certificates\\n- Staff Development Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(33, 2, 'Staff & Professional Practice', 'Professional Conduct & Code of Conduct Policy', 'professional-conduct-code-of-conduct-policy', '{\"text\":\"Purpose\\nTo set clear standards of professional behaviour for every adult working in the setting.\\n\\nPolicy Statement\\nChildren\'s safety, dignity and wellbeing depend on adults behaving professionally, maintaining appropriate boundaries and following all setting policies.\\n\\nProcedures\\nI will:\\n- Treat children, families, colleagues and visitors with respect.\\n- Maintain professional boundaries and never use humiliating, threatening or discriminatory language or behaviour.\\n- Protect confidential information and use mobile phones, cameras and social media only as authorised.\\n- Follow safeguarding, health and safety, equality and data-protection procedures.\\n- Remain fit to work and never work while impaired by alcohol, drugs or medication.\\n- Declare conflicts of interest and report unsafe, inappropriate or unlawful conduct.\\n- Use setting property and records responsibly and complete duties honestly.\\n\\nRelated Policies\\n- Safeguarding Policy\\n- Mobile Phone & Camera Policy\\n- Confidentiality & GDPR Policy\\n- Whistleblowing Policy\\n\\nRelated Records\\n- Staff Records\\n- Supervision Records\\n- Incident or Safeguarding Concern Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(34, 2, 'Staff & Professional Practice', 'Supervision & Performance Management Policy', 'supervision-performance-management-policy', '{\"text\":\"Purpose\\nTo ensure staff receive regular support, clear feedback and appropriate development so they can provide safe and effective care.\\n\\nPolicy Statement\\nI will use supervision and performance review to discuss practice, safeguarding, wellbeing, training and agreed improvements in a fair and confidential way.\\n\\nProcedures\\nI will:\\n- Arrange regular supervision and an appropriate performance review cycle.\\n- Provide a private opportunity to discuss workload, wellbeing and safeguarding concerns.\\n- Review responsibilities, strengths, training needs and agreed objectives.\\n- Record actions, responsible persons and review dates.\\n- Address performance concerns promptly, fairly and in line with employment procedures.\\n- Provide support, coaching or training where improvement is needed.\\n- Keep supervision and performance records confidential and securely stored.\\n\\nRelated Policies\\n- Staff Training & Development Policy\\n- Professional Conduct & Code of Conduct Policy\\n- Safeguarding Policy\\n- Whistleblowing Policy\\n\\nRelated Records\\n- Supervision Record\\n- Performance Review Record\\n- Training and Development Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49');
INSERT INTO `compliance_policies` (`id`, `nursery_id`, `category`, `title`, `slug`, `content`, `version`, `effective_date`, `last_reviewed_at`, `next_review_at`, `status`, `is_applicable`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(35, 2, 'Staff & Professional Practice', 'Whistleblowing Policy', 'whistleblowing-policy', '{\"text\":\"Purpose\\nTo enable adults to raise concerns about unsafe, inappropriate or unlawful practice without fear of unfair treatment.\\n\\nPolicy Statement\\nConcerns affecting children\'s safety or the integrity of the setting will be taken seriously, handled sensitively and acted on promptly.\\n\\nProcedures\\nI will:\\n- Encourage staff to report genuine concerns as soon as possible.\\n- Provide a clear route to the manager or proprietor and an alternative route where that person is involved.\\n- Record the concern, action taken and outcome while protecting confidentiality as far as possible.\\n- Refer safeguarding, criminal or regulatory concerns to the appropriate authority when required.\\n- Not tolerate victimisation of a person who raises a concern in good faith.\\n- Explain the outcome where it is lawful and appropriate to do so.\\n- Review practice and risk controls following a substantiated concern.\\n\\nRelated Policies\\n- Safeguarding Policy\\n- Allegations Against Adults Procedure\\n- Professional Conduct & Code of Conduct Policy\\n- Confidentiality & GDPR Policy\\n\\nRelated Records\\n- Whistleblowing Concern Record\\n- Safeguarding Concern Record\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 12, 12, '2026-09-03 15:27:49', '2026-09-03 15:27:49'),
(36, 18, 'Safeguarding & Child Protection', 'Safeguarding Policy', 'safeguarding-policy', '{\"text\":\"Purpose\\nTo safeguard and promote the welfare of every child and provide a safe, secure and nurturing environment.\\nPolicy Statement\\nThe safety and wellbeing of every child is my highest priority. I follow the EYFS safeguarding and welfare requirements and local safeguarding procedures. I will always act in the child\'s best interests and take appropriate action where concerns arise.\\nI will:\\n- Provide a safe and secure environment.\\n- Ensure anyone caring for children is suitable and appropriately trained.\\n- Maintain confidentiality while sharing information when required to safeguard a child.\\n- Listen to children and take all safeguarding concerns seriously.\\n- Record concerns accurately and report them to the appropriate agencies.\\n- Work with parents and professionals where appropriate.\\n- Follow the Prevent Duty and promote British Values.\\n- Follow procedures for allegations against adults working in the setting.\\nRelated Policies & Procedures\\n- Missing Child Procedure\\n- Uncollected Child Procedure\\n- Mobile & Camera Policy\\n- Visitor Management Procedure\\n- Confidentiality & GDPR Policy\\n- Staff Suitability Policy\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(37, 18, 'Safeguarding & Child Protection', 'Missing Child Procedure', 'missing-child-procedure', '{\"text\":\"Purpose\\nTo ensure every reasonable step is taken to prevent a child from going missing and to provide a clear procedure to follow should a child become unaccounted for while in my care.\\nPolicy Statement\\nThe safety and wellbeing of every child is my highest priority. I will maintain appropriate supervision, carry out risk assessments, and follow this procedure immediately if a child is missing.\\nPrevention\\nTo reduce the risk of a child going missing, I will:\\n- Supervise children appropriately at all times.\\n- Carry out risk assessments for the premises and all outings.\\n- Keep doors, gates and exits secure where appropriate.\\n- Complete regular headcounts, particularly during outings and transitions.\\n- Teach children age-appropriate safety rules.\\n- Carry emergency contact details and a mobile phone on outings.\\nProcedure\\nIf a child becomes missing while in my care, I will:\\n- Remain calm and ensure the other children are kept safe and supervised.\\n- Carry out an immediate search of the setting or surrounding area.\\n- Ask any available staff or responsible adults to assist with the search while maintaining supervision of the remaining children.\\n- If the child is not located immediately, contact the police without delay.\\n- Inform the child\'s parent or carer as soon as possible.\\n- Follow any instructions given by the emergency services.\\n- Record the incident, actions taken and outcome.\\n- Notify Ofsted and any other relevant authorities where required.\\nAfter the Incident\\nFollowing any missing child incident, I will:\\n- Complete an incident record.\\n- Review how the incident occurred.\\n- Update risk assessments and procedures where necessary.\\n- Implement any actions needed to reduce the risk of recurrence.\\nRelated Policies\\n- Safeguarding Policy\\n- Outings Policy\\n- Health & Safety Policy\\n- Risk Assessment Policy\\nRelated Records\\n- Missing Child Incident Record\\n- Risk Assessments\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(38, 18, 'Safeguarding & Child Protection', 'Uncollected Child Procedure', 'uncollected-child-procedure', '{\"text\":\"Purpose\\nTo ensure children remain safe if they are not collected at the agreed time.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will follow clear procedures to manage late or uncollected children.\\nProcedures\\nI will:\\n- Supervise and reassure the child until collection.\\n- Contact the parent\\/carer if the child is not collected on time.\\n- Contact emergency contacts if the parent\\/carer cannot be reached.\\n- Follow safeguarding procedures if the child remains uncollected.\\n- Record the incident and actions taken.\\n- Notify relevant authorities where required.\\nRelated Policies\\n- Safeguarding Policy\\n- Missing Child Procedure\\nRelated Records\\n- Late Collection Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(39, 18, 'Safeguarding & Child Protection', 'Mobile Phone & Camera Policy', 'mobile-phone-camera-policy', '{\"text\":\"Purpose\\nTo protect children\'s privacy, safeguard their wellbeing, and ensure that mobile phones, cameras and other recording devices are used safely and appropriately.\\nPolicy Statement\\nChildren\'s privacy and safety are of paramount importance. Photographs and recordings will only be taken for legitimate educational or care purposes, with appropriate parental consent, and all mobile devices will be used responsibly to safeguard children.\\nProcedures\\nI will:\\n- Obtain written parental consent before taking photographs or videos of children.\\n- Use photographs only for authorised purposes, such as observations, learning journeys or parent communication.\\n- Store photographs and videos securely and delete them when they are no longer required.\\n- Ensure visitors do not use mobile phones, cameras or recording devices in areas where children are present unless authorised.\\n- Use my mobile phone only when necessary for childcare or emergency purposes while children are in my care.\\n- Ask children who bring a mobile phone or smart device to store it safely until it is needed or collection time, unless there is an agreed reason for its use.\\n- Challenge and report any unauthorised photography or recording within the setting.\\nRelated Policies\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\n- Online Safety Policy (if applicable)\\nRelated Records\\n- Photo & Video Consent Form\\n- Incident Record (if required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(40, 18, 'Safeguarding & Child Protection', 'Visitor Management Procedure', 'visitor-management-procedure', '{\"text\":\"Purpose\\nTo ensure visitors are managed safely and children are protected while in the setting.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure all visitors are identified, supervised where required, and follow the setting\\u2019s safeguarding procedures.\\nProcedures\\nI will:\\n- Check the identity of visitors before allowing access to children.\\n- Ensure visitors sign in and provide details where required.\\n- Never allow unauthorised visitors to have unsupervised access to children.\\n- Supervise visitors while they are in areas where children are present.\\n- Ensure visitors follow confidentiality and safeguarding requirements.\\n- Record any concerns or incidents involving visitors.\\nRelated Policies\\n- Safeguarding Policy\\n- Mobile Phone & Camera Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Visitor Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(41, 18, 'Safeguarding & Child Protection', 'Prevent Duty Procedure', 'prevent-duty-procedure', '{\"text\":\"Purpose\\nTo protect children from the risk of harm, including exposure to extreme views, radicalisation, or terrorism.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will promote children\\u2019s welfare, respect, and understanding while remaining alert to any concerns relating to radicalisation or extremism.\\nProcedures\\nI will:\\n- Promote positive values, diversity, and respect for others.\\n- Support children to develop confidence, independence, and critical thinking skills.\\n- Be aware of signs that may indicate a safeguarding concern.\\n- Report any concerns about a child, family member, or visitor following safeguarding procedures.\\n- Seek advice from relevant safeguarding professionals where required.\\n- Keep appropriate records of any concerns and actions taken.\\nRelated Policies\\n- Safeguarding Policy\\n- Equal Opportunities Policy\\n- Inclusion Policy\\nRelated Records\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(42, 18, 'Safeguarding & Child Protection', 'Allegations Against Adults Procedure', 'allegations-against-adults-procedure', '{\"text\":\"Purpose\\nTo ensure any concerns or allegations about an adult working with or caring for children are managed quickly and safely.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will take all allegations seriously and follow safeguarding procedures to protect children and ensure concerns are handled appropriately.\\nProcedures\\nI will:\\n- Take any allegation or concern seriously and respond appropriately.\\n- Ensure the child\\u2019s safety and wellbeing is prioritised.\\n- Record details of the concern accurately.\\n- Report concerns to the appropriate safeguarding authority where required.\\n- Follow advice from safeguarding professionals and relevant agencies.\\n- Maintain confidentiality and share information only with those who need to know.\\nRelated Policies\\n- Safeguarding Policy\\n- Staff Suitability Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(43, 18, 'Safeguarding & Child Protection', 'Emergency & Terrorist Incident Procedure', 'emergency-terrorist-incident-procedure', '{\"text\":\"Purpose\\nTo ensure children are kept safe and appropriate action is taken during a terrorist incident or national emergency.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will follow emergency procedures, work with emergency services and take all reasonable steps to protect children in my care.\\nProcedures\\nI will:\\n- Remain calm and ensure children are supervised and kept safe.\\n- Follow instructions from emergency services and relevant authorities.\\n- Move children to a safe area or follow lockdown procedures where required.\\n- Keep emergency contact details up to date.\\n- Contact parents\\/carers when it is safe and appropriate to do so.\\n- Avoid sharing unconfirmed information and maintain confidentiality.\\n- Record details of the incident and actions taken.\\n- Review procedures and risk assessments following any emergency.\\nRelated Policies\\n- Safeguarding Policy\\n- Prevent Duty Procedure\\n- Health & Safety Policy\\n- Fire Safety Policy\\nRelated Records\\n- Emergency Contact Records\\n- Risk Assessments\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(44, 18, 'Safeguarding & Child Protection', 'Online Safety Policy', 'online-safety-policy', '{\"text\":\"Purpose\\nTo ensure children are protected when using digital technology and online resources.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will promote safe and appropriate use of technology and protect children from online risks.\\nProcedures\\nI will:\\n- Ensure children only access age-appropriate digital content and devices.\\n- Supervise children when using technology.\\n- Teach children simple online safety messages appropriate to their age and understanding.\\n- Obtain parental consent where digital photographs, videos or online platforms are used.\\n- Store children\\u2019s digital information securely and follow GDPR requirements.\\n- Ensure adults use technology responsibly and appropriately around children.\\n- Report and respond to any online safety concerns following safeguarding procedures.\\nRelated Policies\\n- Safeguarding Policy\\n- Mobile Phone & Camera Policy\\n- Confidentiality & GDPR Policy\\n- Prevent Duty Procedure\\nRelated Records\\n- Photo & Video Consent Form\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(45, 18, 'Health, Safety & Wellbeing', 'Health & Safety Policy', 'health-safety-policy', '{\"text\":\"Purpose\\nTo ensure children are cared for in a safe, healthy and suitable environment in line with EYFS requirements.\\nPolicy Statement\\nThe safety, health and wellbeing of children is my priority. I will take reasonable steps to identify and reduce risks, maintain a safe environment, and promote good health and hygiene.\\nProcedures\\nI will:\\n- Complete regular risk assessments and take action to reduce identified risks.\\n- Ensure premises, equipment and resources are safe, suitable and regularly checked.\\n- Maintain fire safety procedures, including regular alarm checks and emergency evacuation practice.\\n- Keep doors, gates and access points secure to protect children.\\n- Ensure children are supervised and protected from hazards.\\n- Hold a current Paediatric First Aid certificate.\\n- Promote good hygiene, including regular handwashing and safe nappy changing procedures.\\n- Encourage healthy eating, exercise and outdoor play.\\n- Keep toys, equipment and children\\u2019s areas clean and well maintained.\\n- Record and review any accidents, incidents or safety concerns.\\nRelated Policies\\n- Fire Safety Policy\\n- Risk Assessment Policy\\n- Illness Policy\\n- Outings Policy\\n- Smoking Policy\\n- Accident & Emergency Procedure\\nRelated Records\\n- Risk Assessments\\n- Accident Record\\n- Fire Drill Record\\n- Maintenance Checks\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(46, 18, 'Health, Safety & Wellbeing', 'Accident & Emergency Procedure', 'accident-emergency-procedure', '{\"text\":\"Purpose\\nTo ensure accidents, injuries and emergencies are managed safely and appropriately.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will provide appropriate first aid, record incidents and take action to protect children in my care.\\nProcedures\\nI will:\\n- Ensure appropriate first aid arrangements are in place, including a current Paediatric First Aid qualification where required.\\n- Respond calmly and provide first aid or seek emergency medical assistance when necessary.\\n- Ensure children are supervised and kept safe following an accident or emergency.\\n- Record all accidents, injuries and emergency situations.\\n- Inform parents\\/carers of accidents and injuries involving their child.\\n- Report serious accidents, injuries or incidents to Ofsted and other relevant authorities where required.\\n- Review procedures and risk assessments following significant incidents.\\nRelated Policies\\n- Health & Safety Policy\\n- Safeguarding Policy\\n- Medication Policy\\n- Outings Policy\\nRelated Records\\n- Accident Record\\n- Incident Record\\n- First Aid Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(47, 18, 'Health, Safety & Wellbeing', 'Risk Assessment Policy', 'risk-assessment-policy', '{\"text\":\"Purpose\\nTo ensure risks are identified, managed and reduced to keep children safe in the setting and during activities.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will regularly assess potential risks and take appropriate action to provide a safe environment.\\nProcedures\\nI will:\\n- Complete regular risk assessments of the setting, equipment and activities.\\n- Identify hazards and take steps to remove or reduce risks.\\n- Complete additional risk assessments for outings and specific activities.\\n- Review risk assessments regularly and update them when circumstances change.\\n- Ensure staff and anyone involved in childcare understand safety procedures.\\n- Record significant risks and actions taken.\\nRelated Policies\\n- Health & Safety Policy\\n- Outings Policy\\n- Fire Safety Policy\\n- Accident & Emergency Procedure\\nRelated Records\\n- Risk Assessments\\n- Safety Check Records\\n- Incident Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(48, 18, 'Health, Safety & Wellbeing', 'Alcohol & Drugs Policy', 'alcohol-drugs-policy', '{\"text\":\"Purpose\\nTo ensure children are cared for in a safe environment where adults are fit and able to provide appropriate care.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure that no adult caring for or having contact with children is affected by alcohol, illegal drugs, or medication that may impair their ability to care for children.\\nProcedures\\nI will:\\n- Ensure adults do not care for children while under the influence of alcohol or drugs.\\n- Seek medical advice if medication may affect an adult\\u2019s ability to care for children.\\n- Store alcohol, medication and other substances safely away from children.\\n- Take appropriate action if I believe a parent\\/carer collecting a child is under the influence of alcohol or drugs.\\n- Follow safeguarding procedures and seek advice if a child\\u2019s safety may be at risk.\\nRelated Policies\\n- Safeguarding Policy\\n- Health & Safety Policy\\n- Medication Policy\\nRelated Records\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(49, 18, 'Health, Safety & Wellbeing', 'Medication Policy', 'medication-policy', '{\"text\":\"Purpose\\nTo ensure medication is administered safely and appropriately to children in my care.\\nPolicy Statement\\nThe health and wellbeing of children is my priority. I will only administer medication with appropriate parental consent and follow safe procedures to protect children.\\nProcedures\\nI will:\\n- Only administer medication with written permission from parents\\/carers.\\n- Ensure prescribed medication is intended for the child it is given to and is clearly labelled.\\n- Check the child\\u2019s name, medication, dosage, instructions, expiry date and storage requirements before administering.\\n- Record all medication given, including the time and dosage.\\n- Ask parents\\/carers to sign medication records where required.\\n- Work with parents and health professionals to support children with medical conditions.\\n- Complete appropriate training where required for specific medical needs, such as inhalers or auto-injectors.\\n- Ensure emergency medication is available when needed, including during outings.\\n- Store all medication safely, securely and according to instructions.\\nRelated Policies\\n- Health & Safety Policy\\n- Illness Policy\\n- Safeguarding Policy\\nRelated Records\\n- Medication Consent Form\\n- Medication Record\\n- Medical Care Plan (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(50, 18, 'Health, Safety & Wellbeing', 'Illness & Infectious Diseases Policy', 'illness-infectious-diseases-policy', '{\"text\":\"Purpose\\nTo promote good health and reduce the spread of illness and infectious diseases within the setting.\\nPolicy Statement\\nThe health and wellbeing of children is my priority. I will maintain good hygiene practices and follow appropriate procedures when a child becomes unwell.\\nProcedures\\nI will:\\n- Encourage children to follow good hygiene practices, including regular handwashing and covering coughs and sneezes.\\n- Ensure adults and children follow safe hygiene routines.\\n- Provide tissues and dispose of them safely after use.\\n- Use appropriate protective measures when dealing with bodily fluids and nappy changing.\\n- Clean areas, toys and equipment regularly to reduce the spread of infection.\\n- Contact parents\\/carers if a child becomes unwell and arrange collection where required.\\n- Follow recommended exclusion periods for infectious illnesses.\\n- Inform parents\\/carers if there is a confirmed infectious illness affecting the setting.\\n- Seek medical advice or follow public health guidance where necessary.\\nRelated Policies\\n- Health & Safety Policy\\n- Medication Policy\\n- Food Policy\\n- Safeguarding Policy\\nRelated Records\\n- Illness Record\\n- Incident Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(51, 18, 'Health, Safety & Wellbeing', 'Food & Nutrition Policy', 'food-nutrition-policy', '{\"text\":\"Purpose\\nTo ensure children receive healthy, nutritious food and drinks that support their growth, development and wellbeing.\\nPolicy Statement\\nThe health and wellbeing of children is my priority. I will provide a balanced diet, promote healthy eating habits, and follow safe food hygiene practices.\\nProcedures\\nI will:\\n- Obtain information about children\\u2019s dietary requirements, allergies, preferences and cultural needs.\\n- Work with parents\\/carers to support children\\u2019s individual dietary needs.\\n- Provide healthy meals and snacks suitable for children\\u2019s ages and development.\\n- Encourage children to explore different foods and understand the benefits of healthy eating.\\n- Ensure fresh drinking water is available at all times.\\n- Follow food hygiene and safe preparation practices.\\n- Ensure food preparation areas, equipment and utensils are clean and suitable.\\n- Store food safely to prevent contamination or spoilage.\\n- Keep pets away from food preparation areas.\\n- Promote good handwashing before food handling and eating.\\n- Follow guidance for food allergies, intolerances and special diets.\\n- Report food-related incidents or outbreaks to relevant authorities where required.\\nRelated Policies\\n- Health & Safety Policy\\n- Medication Policy\\n- Allergy & Intolerance Procedure\\n- Safeguarding Policy\\nRelated Records\\n- Dietary Requirements Form\\n- Allergy Information Record\\n- Food Hygiene Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(52, 18, 'Health, Safety & Wellbeing', 'Smoking Policy', 'smoking-policy', '{\"text\":\"Purpose\\nTo ensure children are cared for in a smoke-free and safe environment.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure children are not exposed to tobacco smoke or other harmful fumes while in my care.\\nProcedures\\nI will:\\n- Ensure no one smokes inside the setting or in areas used by children.\\n- Ensure outdoor areas are smoke-free when children are present.\\n- Prevent children from accessing areas where smoking has taken place unless they have been made safe and ventilated.\\n- Ensure activities involving smoke, such as bonfires or fireworks, do not take place while children are present.\\n- Take appropriate steps to protect children from any exposure to harmful fumes or substances.\\nRelated Policies\\n- Health & Safety Policy\\n- Fire Safety Policy\\n- Outings Policy\\nRelated Records\\n- Risk Assessments\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(53, 18, 'Health, Safety & Wellbeing', 'Fire Safety Policy', 'fire-safety-policy', '{\"text\":\"Purpose\\nTo ensure children are protected from the risk of fire and that appropriate procedures are in place in an emergency.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will take reasonable steps to reduce fire risks and ensure children understand what to do in the event of a fire.\\nProcedures\\nI will:\\n- Complete regular fire safety checks and risk assessments.\\n- Ensure smoke alarms are tested regularly and maintained.\\n- Keep fire exits and escape routes clear.\\n- Ensure children and adults are familiar with emergency evacuation procedures.\\n- Practise fire drills regularly and record the outcomes.\\n- Store flammable items safely away from children.\\n- Keep heating equipment and electrical items safe and suitable for use.\\n- Contact emergency services and follow emergency procedures if a fire occurs.\\nRelated Policies\\n- Health & Safety Policy\\n- Smoking Policy\\n- Risk Assessment Policy\\n- Outings Policy\\nRelated Records\\n- Fire Drill Record\\n- Fire Safety Risk Assessment\\n- Maintenance Checks\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(54, 18, 'Health, Safety & Wellbeing', 'Outings Policy', 'outings-policy', '{\"text\":\"Purpose\\nTo ensure children remain safe and supported during outings away from the setting.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will plan outings carefully, complete risk assessments and ensure appropriate arrangements are in place before leaving the setting.\\nProcedures\\nI will:\\n- Obtain parental consent before taking children on outings.\\n- Complete a risk assessment before each outing.\\n- Ensure suitable supervision and appropriate adult-to-child ratios are maintained.\\n- Carry essential information and equipment, including emergency contacts, first aid supplies and a mobile phone.\\n- Ensure children are supervised at all times and follow safety procedures.\\n- Follow the Missing Child Procedure if a child becomes separated during an outing.\\n- Record and review any accidents, incidents or concerns.\\nRelated Policies\\n- Missing Child Procedure\\n- Health & Safety Policy\\n- Accident & Emergency Procedure\\n- Safeguarding Policy\\nRelated Records\\n- Outing Risk Assessment\\n- Parent Consent Form\\n- Accident\\/Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(55, 18, 'Health, Safety & Wellbeing', 'Sleep & Rest Policy', 'sleep-rest-policy', '{\"text\":\"Purpose\\nTo ensure children have safe, comfortable and appropriate opportunities for sleep and rest.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will provide suitable sleep and rest arrangements that meet each child\\u2019s individual needs.\\nProcedures\\nI will:\\n- Discuss children\\u2019s sleep routines and needs with parents\\/carers.\\n- Provide a safe and suitable environment for children to rest or sleep.\\n- Follow safe sleep guidance, especially for babies and younger children.\\n- Ensure children are appropriately supervised while sleeping or resting.\\n- Check sleeping children regularly and respond to their individual needs.\\n- Maintain a comfortable and hygienic sleep environment.\\n- Record and share any concerns about a child\\u2019s sleep or wellbeing with parents\\/carers.\\nRelated Policies\\n- Health & Safety Policy\\n- Safeguarding Policy\\n- Risk Assessment Policy\\n- Illness & Infectious Diseases Policy\\nRelated Records\\n- Sleep Record (where required)\\n- Child Information Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(56, 18, 'Health, Safety & Wellbeing', 'Nappy Changing & Toileting Procedure', 'nappy-changing-toileting-procedure', '{\"text\":\"Purpose\\nTo ensure children\\u2019s personal care needs are supported safely, hygienically and with respect for their dignity.\\nPolicy Statement\\nChildren\\u2019s health, safety and wellbeing is my priority. I will provide personal care in a respectful way that supports each child\\u2019s individual development and independence.\\nProcedures\\nI will:\\n- Follow safe hygiene practices during nappy changing and toileting.\\n- Wash hands before and after providing personal care.\\n- Use appropriate protective measures where required.\\n- Ensure changing areas and equipment are clean and suitable.\\n- Encourage children\\u2019s independence and confidence with toileting when they are ready.\\n- Follow individual routines and guidance provided by parents\\/carers.\\n- Maintain children\\u2019s privacy and dignity at all times.\\n- Record and report any concerns relating to a child\\u2019s health or wellbeing.\\nRelated Policies\\n- Health & Safety Policy\\n- Illness & Infectious Diseases Policy\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Child Information Record\\n- Personal Care Plan (where required)\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(57, 18, 'Children\'s Development, Behaviour & Inclusion', 'Behaviour Policy', 'behaviour-policy', '{\"text\":\"Purpose\\nTo promote positive behaviour and create a safe, respectful and supportive environment where children can develop.\\nPolicy Statement\\nChildren learn best in a positive environment where they feel valued and supported. I will encourage good behaviour through praise, positive role modelling and clear boundaries.\\nProcedures\\nI will:\\n- Encourage and recognise positive behaviour through praise and encouragement.\\n- Act as a positive role model for children.\\n- Provide children with opportunities to develop confidence, responsibility and self-esteem.\\n- Teach children to treat others with kindness and respect.\\n- Not tolerate bullying, aggression or behaviour that may harm others.\\n- Talk with children about their behaviour and help them understand the impact of their actions.\\n- Work in partnership with parents\\/carers to support children\\u2019s individual needs.\\n- Provide additional support and guidance for children who need help managing their behaviour.\\n- Never use physical punishment or threaten to do so.\\n- Use physical intervention only when necessary to prevent immediate harm or injury, and record and inform parents where required.\\nRelated Policies\\n- Safeguarding Policy\\n- SEND Policy\\n- Inclusion Policy\\n- Equal Opportunities Policy\\nRelated Records\\n- Behaviour Record (where required)\\n- Incident Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2026-09-24', '2027-09-24', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-24 16:29:42'),
(58, 18, 'Children\'s Development, Behaviour & Inclusion', 'SEND Policy', 'send-policy', '{\"text\":\"Purpose\\nTo ensure children with special educational needs and\\/or disabilities (SEND) receive appropriate support and opportunities to reach their full potential.\\nPolicy Statement\\nEvery child is valued and included. I will work in partnership with children, parents\\/carers and other professionals to support individual needs and promote positive outcomes.\\nProcedures\\nI will:\\n- Identify and respond to children\\u2019s individual needs through observation and communication.\\n- Work closely with parents\\/carers to understand each child\\u2019s strengths, needs and development.\\n- Make reasonable adjustments to support children\\u2019s participation and inclusion.\\n- Provide activities and experiences that support each child\\u2019s learning and development.\\n- Work with relevant professionals where additional advice or support is needed.\\n- Keep appropriate records and review children\\u2019s progress regularly.\\n- Ensure all children are treated with respect, dignity and equality.\\nRelated Policies\\n- Inclusion Policy\\n- Equal Opportunities Policy\\n- Safeguarding Policy\\n- Behaviour Policy\\nRelated Records\\n- Child Development Records\\n- Individual Support Plan (where required)\\n- Parent Communication Record\\n- Professional Reports (where applicable)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(59, 18, 'Children\'s Development, Behaviour & Inclusion', 'Inclusion Policy', 'inclusion-policy', '{\"text\":\"Purpose\\nTo ensure every child is valued, included and supported regardless of their background, ability, culture, religion or individual needs.\\nPolicy Statement\\nI believe every child has the right to feel respected, included and supported. I will provide an environment where children can participate, develop confidence and celebrate differences.\\nProcedures\\nI will:\\n- Observe and assess children\\u2019s development to understand their individual needs and interests.\\n- Adapt activities and experiences to ensure all children can participate.\\n- Treat all children fairly and challenge discrimination or inappropriate behaviour.\\n- Encourage children to respect and value each other\\u2019s differences.\\n- Provide resources that reflect diverse cultures, abilities and family backgrounds.\\n- Support children who speak English as an additional language.\\n- Work in partnership with parents\\/carers to learn about children\\u2019s cultures, traditions and needs.\\n- Celebrate diversity through books, activities, food, festivals and shared experiences.\\nRelated Policies\\n- SEND Policy\\n- Equal Opportunities Policy\\n- Behaviour Policy\\n- Safeguarding Policy\\nRelated Records\\n- Child Development Records\\n- Individual Support Plan (where required)\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(60, 18, 'Children\'s Development, Behaviour & Inclusion', 'Equal Opportunities Policy', 'equal-opportunities-policy', '{\"text\":\"Purpose\\nTo ensure all children receive fair and equal opportunities and are valued regardless of their background, culture, religion, gender, ability or individual needs.\\nPolicy Statement\\nEvery child has the right to be treated with respect, dignity and fairness. I will promote inclusion, diversity and equality through my practice and provide opportunities for all children to learn and develop.\\nProcedures\\nI will:\\n- Provide resources, toys and activities that reflect different cultures, abilities, languages and family backgrounds.\\n- Ensure all children can access activities and make reasonable adjustments where needed.\\n- Support children with additional needs and seek advice, training or professional support where required.\\n- Observe and assess children\\u2019s development to identify individual needs and support progress.\\n- Challenge discrimination, stereotypes and inappropriate behaviour.\\n- Encourage children to respect and value differences.\\n- Promote diversity through books, activities, celebrations and experiences.\\n- Support children learning English as an additional language where required.\\n- Promote British Values, including respect, tolerance, democracy and individual liberty.\\n- Work in partnership with parents\\/carers to support each child\\u2019s unique needs.\\nRelated Policies\\n- Inclusion Policy\\n- SEND Policy\\n- Behaviour Policy\\n- Safeguarding Policy\\nRelated Records\\n- Child Development Records\\n- Individual Support Plan (where required)\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(61, 18, 'Children\'s Development, Behaviour & Inclusion', 'Child Observation, Assessment & Planning Policy', 'child-observation-assessment-planning-policy', '{\"text\":\"Purpose\\nTo support children\\u2019s learning and development by observing, assessing and planning for their individual needs.\\nPolicy Statement\\nEvery child is unique and develops at their own pace. I will use observations and assessments to understand children\\u2019s interests, strengths and areas for development in line with the EYFS.\\nProcedures\\nI will:\\n- Observe children during play and daily activities.\\n- Use observations to understand children\\u2019s development and plan suitable experiences.\\n- Support children\\u2019s individual interests, needs and next steps.\\n- Monitor progress and share relevant information with parents\\/carers.\\n- Work with parents and other professionals where additional support is needed.\\n- Keep accurate records of children\\u2019s learning and development.\\n- Review and adapt activities to ensure children are supported and challenged.\\nRelated Policies\\n- SEND Policy\\n- Inclusion Policy\\n- Equal Opportunities Policy\\n- Working with Parents Policy\\nRelated Records\\n- Child Development Records\\n- Observations\\n- Progress Assessments\\n- Parent Communication Records\"}', '1.0', '2025-09-01', '2026-09-24', '2027-09-24', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-24 16:29:58'),
(62, 18, 'Parents & Communication', 'Working with Parents Policy', 'working-with-parents-policy', '{\"text\":\"Purpose\\nTo build positive partnerships with parents and carers to support children\\u2019s wellbeing, development and learning.\\nPolicy Statement\\nParents are children\\u2019s first educators, and I value working together to provide consistent care. I will maintain open communication and create a welcoming, inclusive environment.\\nProcedures\\nI will:\\n- Treat all children and families with respect and provide an inclusive service.\\n- Share information about policies, routines and activities provided.\\n- Complete contracts and required records with parents before care begins.\\n- Keep up-to-date information about children\\u2019s emergency contacts, health needs, dietary requirements and parental responsibilities.\\n- Work with parents to understand and respect their values, preferences and children\\u2019s individual needs.\\n- Communicate regularly about children\\u2019s progress, daily experiences and wellbeing.\\n- Discuss any changes that may affect a child\\u2019s care or development.\\n- Welcome feedback from parents and respond appropriately to concerns.\\n- Display required registration information and relevant details for parents.\\nRelated Policies\\n- Complaints Policy\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\n- SEND Policy\\nRelated Records\\n- Child Record Form\\n- Parent Contract\\n- Consent Forms\\n- Parent Communication Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(63, 18, 'Parents & Communication', 'Complaints Policy', 'complaints-policy', '{\"text\":\"Purpose\\nTo ensure complaints and concerns are handled fairly, professionally and in a timely manner.\\nPolicy Statement\\nI value positive relationships with parents and carers and welcome feedback. I will take all complaints seriously and work to resolve concerns appropriately.\\nProcedures\\nI will:\\n- Accept complaints verbally or in writing and aim to resolve concerns wherever possible.\\n- Listen to concerns and respond in a professional and respectful manner.\\n- Investigate written complaints relating to children\\u2019s welfare and safeguarding requirements.\\n- Notify Ofsted and other relevant agencies where required.\\n- Keep a written record of complaints, actions taken and outcomes.\\n- Maintain confidentiality and share information only when necessary.\\n- Provide complaint records to Ofsted if requested.\\nRelated Policies\\n- Safeguarding Policy\\n- Working with Parents Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Complaints Record\\n- Parent Communication Record\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(64, 18, 'Parents & Communication', 'Working with Other Professionals Policy', 'working-with-other-professionals-policy', '{\"text\":\"Purpose\\nTo ensure children receive consistent support through effective partnership working with parents, other settings and professionals.\\nPolicy Statement\\nChildren benefit when the adults involved in their care work together. I will work collaboratively with parents\\/carers and other professionals to support each child\\u2019s learning, development and wellbeing.\\nProcedures\\nI will:\\n- Work in partnership with other childcare providers and professionals involved in a child\\u2019s care.\\n- Prioritise each child\\u2019s individual needs when sharing information and providing support.\\n- Obtain appropriate consent before sharing information with other settings or professionals.\\n- Share relevant information, including observations, assessments and progress updates, where appropriate.\\n- Communicate through meetings, discussions, telephone calls or written communication.\\n- Work alongside professionals such as SENCOs, health visitors, therapists and support services when required.\\n- Maintain confidentiality and follow data protection requirements.\\nRelated Policies\\n- SEND Policy\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\n- Working with Parents Policy\\nRelated Records\\n- Parent Consent Forms\\n- Child Development Records\\n- Professional Reports\\n- Communication Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(65, 18, 'Records, Privacy & Compliance', 'Confidentiality & GDPR Policy', 'confidentiality-gdpr-policy', '{\"text\":\"Purpose\\nTo ensure children\\u2019s and families\\u2019 personal information is collected, stored and shared safely in line with GDPR requirements.\\nPolicy Statement\\nI respect the privacy of children and families. I will only collect, use, store and share information when necessary to provide safe care and meet legal requirements.\\nProcedures\\nI will:\\n- Collect only information needed to support children\\u2019s care, learning and safeguarding.\\n- Explain why information is collected and how it will be used.\\n- Keep personal information accurate and update records when required.\\n- Store paper records securely and protect digital information with appropriate security measures.\\n- Keep information only for as long as necessary and dispose of records securely.\\n- Share information only with appropriate people and agencies where there is consent or a legal requirement.\\n- Provide parents\\/carers with access to their child\\u2019s records upon request.\\n- Maintain confidentiality and expect families to respect the privacy of others.\\n- Report and record any suspected data breaches and take appropriate action.\\nRelated Policies\\n- Safeguarding Policy\\n- Working with Parents Policy\\n- Working with Other Professionals Policy\\n- Complaints Policy\\nRelated Records\\n- Privacy Notice\\n- Child Records\\n- Consent Forms\\n- Data Breach Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(66, 18, 'Staff & Professional Practice', 'Staff Suitability & Key Person Policy', 'staff-suitability-key-person-policy', '{\"text\":\"Purpose\\nTo ensure adults caring for children are suitable, supported and able to provide safe and effective care.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure anyone working with children meets suitability requirements and that each child receives consistent support through a key person approach.\\nProcedures\\nI will:\\n- Complete appropriate recruitment checks, including references and DBS checks where required.\\n- Ensure adults understand their roles, responsibilities and safeguarding requirements.\\n- Provide suitable training and opportunities for professional development.\\n- Ensure staff follow health and safety procedures and childcare policies.\\n- Assign each child a key person to support their individual needs, development and wellbeing.\\n- Build positive relationships with children and families to provide consistent care.\\nRelated Policies\\n- Safeguarding Policy\\n- Health & Safety Policy\\n- Confidentiality & GDPR Policy\\n- SEND Policy\\nRelated Records\\n- Staff Records\\n- DBS Checks\\n- Training Records\\n- Key Person Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(67, 18, 'Staff & Professional Practice', 'Staff Training & Development Policy', 'staff-training-development-policy', '{\"text\":\"Purpose\\nTo ensure adults caring for children have the knowledge, skills and training needed to provide safe and effective care.\\nPolicy Statement\\nI value ongoing learning and professional development. I will ensure that anyone working with children receives appropriate training and understands their responsibilities.\\nProcedures\\nI will:\\n- Ensure adults working with children have suitable knowledge, skills and experience.\\n- Complete required training, including safeguarding and paediatric first aid where applicable.\\n- Keep training up to date and attend relevant refresher courses.\\n- Identify areas for further development and improvement.\\n- Ensure staff understand and follow setting policies and procedures.\\n- Encourage continuous professional development to improve the quality of care provided.\\n- Keep accurate records of training completed.\\nRelated Policies\\n- Staff Suitability & Key Person Policy\\n- Safeguarding Policy\\n- Health & Safety Policy\\n- SEND Policy\\nRelated Records\\n- Training Records\\n- Certificates\\n- Staff Development Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(68, 18, 'Staff & Professional Practice', 'Professional Conduct & Code of Conduct Policy', 'professional-conduct-code-of-conduct-policy', '{\"text\":\"Purpose\\nTo set clear standards of professional behaviour for every adult working in the setting.\\n\\nPolicy Statement\\nChildren\'s safety, dignity and wellbeing depend on adults behaving professionally, maintaining appropriate boundaries and following all setting policies.\\n\\nProcedures\\nI will:\\n- Treat children, families, colleagues and visitors with respect.\\n- Maintain professional boundaries and never use humiliating, threatening or discriminatory language or behaviour.\\n- Protect confidential information and use mobile phones, cameras and social media only as authorised.\\n- Follow safeguarding, health and safety, equality and data-protection procedures.\\n- Remain fit to work and never work while impaired by alcohol, drugs or medication.\\n- Declare conflicts of interest and report unsafe, inappropriate or unlawful conduct.\\n- Use setting property and records responsibly and complete duties honestly.\\n\\nRelated Policies\\n- Safeguarding Policy\\n- Mobile Phone & Camera Policy\\n- Confidentiality & GDPR Policy\\n- Whistleblowing Policy\\n\\nRelated Records\\n- Staff Records\\n- Supervision Records\\n- Incident or Safeguarding Concern Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59');
INSERT INTO `compliance_policies` (`id`, `nursery_id`, `category`, `title`, `slug`, `content`, `version`, `effective_date`, `last_reviewed_at`, `next_review_at`, `status`, `is_applicable`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(69, 18, 'Staff & Professional Practice', 'Supervision & Performance Management Policy', 'supervision-performance-management-policy', '{\"text\":\"Purpose\\nTo ensure staff receive regular support, clear feedback and appropriate development so they can provide safe and effective care.\\n\\nPolicy Statement\\nI will use supervision and performance review to discuss practice, safeguarding, wellbeing, training and agreed improvements in a fair and confidential way.\\n\\nProcedures\\nI will:\\n- Arrange regular supervision and an appropriate performance review cycle.\\n- Provide a private opportunity to discuss workload, wellbeing and safeguarding concerns.\\n- Review responsibilities, strengths, training needs and agreed objectives.\\n- Record actions, responsible persons and review dates.\\n- Address performance concerns promptly, fairly and in line with employment procedures.\\n- Provide support, coaching or training where improvement is needed.\\n- Keep supervision and performance records confidential and securely stored.\\n\\nRelated Policies\\n- Staff Training & Development Policy\\n- Professional Conduct & Code of Conduct Policy\\n- Safeguarding Policy\\n- Whistleblowing Policy\\n\\nRelated Records\\n- Supervision Record\\n- Performance Review Record\\n- Training and Development Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(70, 18, 'Staff & Professional Practice', 'Whistleblowing Policy', 'whistleblowing-policy', '{\"text\":\"Purpose\\nTo enable adults to raise concerns about unsafe, inappropriate or unlawful practice without fear of unfair treatment.\\n\\nPolicy Statement\\nConcerns affecting children\'s safety or the integrity of the setting will be taken seriously, handled sensitively and acted on promptly.\\n\\nProcedures\\nI will:\\n- Encourage staff to report genuine concerns as soon as possible.\\n- Provide a clear route to the manager or proprietor and an alternative route where that person is involved.\\n- Record the concern, action taken and outcome while protecting confidentiality as far as possible.\\n- Refer safeguarding, criminal or regulatory concerns to the appropriate authority when required.\\n- Not tolerate victimisation of a person who raises a concern in good faith.\\n- Explain the outcome where it is lawful and appropriate to do so.\\n- Review practice and risk controls following a substantiated concern.\\n\\nRelated Policies\\n- Safeguarding Policy\\n- Allegations Against Adults Procedure\\n- Professional Conduct & Code of Conduct Policy\\n- Confidentiality & GDPR Policy\\n\\nRelated Records\\n- Whistleblowing Concern Record\\n- Safeguarding Concern Record\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 35, 35, '2026-09-08 18:50:59', '2026-09-08 18:50:59'),
(71, 3, 'Safeguarding & Child Protection', 'Safeguarding Policy', 'safeguarding-policy', '{\"text\":\"Purpose\\nTo safeguard and promote the welfare of every child and provide a safe, secure and nurturing environment.\\nPolicy Statement\\nThe safety and wellbeing of every child is my highest priority. I follow the EYFS safeguarding and welfare requirements and local safeguarding procedures. I will always act in the child\'s best interests and take appropriate action where concerns arise.\\nI will:\\n- Provide a safe and secure environment.\\n- Ensure anyone caring for children is suitable and appropriately trained.\\n- Maintain confidentiality while sharing information when required to safeguard a child.\\n- Listen to children and take all safeguarding concerns seriously.\\n- Record concerns accurately and report them to the appropriate agencies.\\n- Work with parents and professionals where appropriate.\\n- Follow the Prevent Duty and promote British Values.\\n- Follow procedures for allegations against adults working in the setting.\\nRelated Policies & Procedures\\n- Missing Child Procedure\\n- Uncollected Child Procedure\\n- Mobile & Camera Policy\\n- Visitor Management Procedure\\n- Confidentiality & GDPR Policy\\n- Staff Suitability Policy\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(72, 3, 'Safeguarding & Child Protection', 'Missing Child Procedure', 'missing-child-procedure', '{\"text\":\"Purpose\\nTo ensure every reasonable step is taken to prevent a child from going missing and to provide a clear procedure to follow should a child become unaccounted for while in my care.\\nPolicy Statement\\nThe safety and wellbeing of every child is my highest priority. I will maintain appropriate supervision, carry out risk assessments, and follow this procedure immediately if a child is missing.\\nPrevention\\nTo reduce the risk of a child going missing, I will:\\n- Supervise children appropriately at all times.\\n- Carry out risk assessments for the premises and all outings.\\n- Keep doors, gates and exits secure where appropriate.\\n- Complete regular headcounts, particularly during outings and transitions.\\n- Teach children age-appropriate safety rules.\\n- Carry emergency contact details and a mobile phone on outings.\\nProcedure\\nIf a child becomes missing while in my care, I will:\\n- Remain calm and ensure the other children are kept safe and supervised.\\n- Carry out an immediate search of the setting or surrounding area.\\n- Ask any available staff or responsible adults to assist with the search while maintaining supervision of the remaining children.\\n- If the child is not located immediately, contact the police without delay.\\n- Inform the child\'s parent or carer as soon as possible.\\n- Follow any instructions given by the emergency services.\\n- Record the incident, actions taken and outcome.\\n- Notify Ofsted and any other relevant authorities where required.\\nAfter the Incident\\nFollowing any missing child incident, I will:\\n- Complete an incident record.\\n- Review how the incident occurred.\\n- Update risk assessments and procedures where necessary.\\n- Implement any actions needed to reduce the risk of recurrence.\\nRelated Policies\\n- Safeguarding Policy\\n- Outings Policy\\n- Health & Safety Policy\\n- Risk Assessment Policy\\nRelated Records\\n- Missing Child Incident Record\\n- Risk Assessments\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(73, 3, 'Safeguarding & Child Protection', 'Uncollected Child Procedure', 'uncollected-child-procedure', '{\"text\":\"Purpose\\nTo ensure children remain safe if they are not collected at the agreed time.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will follow clear procedures to manage late or uncollected children.\\nProcedures\\nI will:\\n- Supervise and reassure the child until collection.\\n- Contact the parent\\/carer if the child is not collected on time.\\n- Contact emergency contacts if the parent\\/carer cannot be reached.\\n- Follow safeguarding procedures if the child remains uncollected.\\n- Record the incident and actions taken.\\n- Notify relevant authorities where required.\\nRelated Policies\\n- Safeguarding Policy\\n- Missing Child Procedure\\nRelated Records\\n- Late Collection Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(74, 3, 'Safeguarding & Child Protection', 'Mobile Phone & Camera Policy', 'mobile-phone-camera-policy', '{\"text\":\"Purpose\\nTo protect children\'s privacy, safeguard their wellbeing, and ensure that mobile phones, cameras and other recording devices are used safely and appropriately.\\nPolicy Statement\\nChildren\'s privacy and safety are of paramount importance. Photographs and recordings will only be taken for legitimate educational or care purposes, with appropriate parental consent, and all mobile devices will be used responsibly to safeguard children.\\nProcedures\\nI will:\\n- Obtain written parental consent before taking photographs or videos of children.\\n- Use photographs only for authorised purposes, such as observations, learning journeys or parent communication.\\n- Store photographs and videos securely and delete them when they are no longer required.\\n- Ensure visitors do not use mobile phones, cameras or recording devices in areas where children are present unless authorised.\\n- Use my mobile phone only when necessary for childcare or emergency purposes while children are in my care.\\n- Ask children who bring a mobile phone or smart device to store it safely until it is needed or collection time, unless there is an agreed reason for its use.\\n- Challenge and report any unauthorised photography or recording within the setting.\\nRelated Policies\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\n- Online Safety Policy (if applicable)\\nRelated Records\\n- Photo & Video Consent Form\\n- Incident Record (if required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(75, 3, 'Safeguarding & Child Protection', 'Visitor Management Procedure', 'visitor-management-procedure', '{\"text\":\"Purpose\\nTo ensure visitors are managed safely and children are protected while in the setting.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure all visitors are identified, supervised where required, and follow the setting\\u2019s safeguarding procedures.\\nProcedures\\nI will:\\n- Check the identity of visitors before allowing access to children.\\n- Ensure visitors sign in and provide details where required.\\n- Never allow unauthorised visitors to have unsupervised access to children.\\n- Supervise visitors while they are in areas where children are present.\\n- Ensure visitors follow confidentiality and safeguarding requirements.\\n- Record any concerns or incidents involving visitors.\\nRelated Policies\\n- Safeguarding Policy\\n- Mobile Phone & Camera Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Visitor Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(76, 3, 'Safeguarding & Child Protection', 'Prevent Duty Procedure', 'prevent-duty-procedure', '{\"text\":\"Purpose\\nTo protect children from the risk of harm, including exposure to extreme views, radicalisation, or terrorism.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will promote children\\u2019s welfare, respect, and understanding while remaining alert to any concerns relating to radicalisation or extremism.\\nProcedures\\nI will:\\n- Promote positive values, diversity, and respect for others.\\n- Support children to develop confidence, independence, and critical thinking skills.\\n- Be aware of signs that may indicate a safeguarding concern.\\n- Report any concerns about a child, family member, or visitor following safeguarding procedures.\\n- Seek advice from relevant safeguarding professionals where required.\\n- Keep appropriate records of any concerns and actions taken.\\nRelated Policies\\n- Safeguarding Policy\\n- Equal Opportunities Policy\\n- Inclusion Policy\\nRelated Records\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(77, 3, 'Safeguarding & Child Protection', 'Allegations Against Adults Procedure', 'allegations-against-adults-procedure', '{\"text\":\"Purpose\\nTo ensure any concerns or allegations about an adult working with or caring for children are managed quickly and safely.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will take all allegations seriously and follow safeguarding procedures to protect children and ensure concerns are handled appropriately.\\nProcedures\\nI will:\\n- Take any allegation or concern seriously and respond appropriately.\\n- Ensure the child\\u2019s safety and wellbeing is prioritised.\\n- Record details of the concern accurately.\\n- Report concerns to the appropriate safeguarding authority where required.\\n- Follow advice from safeguarding professionals and relevant agencies.\\n- Maintain confidentiality and share information only with those who need to know.\\nRelated Policies\\n- Safeguarding Policy\\n- Staff Suitability Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(78, 3, 'Safeguarding & Child Protection', 'Emergency & Terrorist Incident Procedure', 'emergency-terrorist-incident-procedure', '{\"text\":\"Purpose\\nTo ensure children are kept safe and appropriate action is taken during a terrorist incident or national emergency.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will follow emergency procedures, work with emergency services and take all reasonable steps to protect children in my care.\\nProcedures\\nI will:\\n- Remain calm and ensure children are supervised and kept safe.\\n- Follow instructions from emergency services and relevant authorities.\\n- Move children to a safe area or follow lockdown procedures where required.\\n- Keep emergency contact details up to date.\\n- Contact parents\\/carers when it is safe and appropriate to do so.\\n- Avoid sharing unconfirmed information and maintain confidentiality.\\n- Record details of the incident and actions taken.\\n- Review procedures and risk assessments following any emergency.\\nRelated Policies\\n- Safeguarding Policy\\n- Prevent Duty Procedure\\n- Health & Safety Policy\\n- Fire Safety Policy\\nRelated Records\\n- Emergency Contact Records\\n- Risk Assessments\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(79, 3, 'Safeguarding & Child Protection', 'Online Safety Policy', 'online-safety-policy', '{\"text\":\"Purpose\\nTo ensure children are protected when using digital technology and online resources.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will promote safe and appropriate use of technology and protect children from online risks.\\nProcedures\\nI will:\\n- Ensure children only access age-appropriate digital content and devices.\\n- Supervise children when using technology.\\n- Teach children simple online safety messages appropriate to their age and understanding.\\n- Obtain parental consent where digital photographs, videos or online platforms are used.\\n- Store children\\u2019s digital information securely and follow GDPR requirements.\\n- Ensure adults use technology responsibly and appropriately around children.\\n- Report and respond to any online safety concerns following safeguarding procedures.\\nRelated Policies\\n- Safeguarding Policy\\n- Mobile Phone & Camera Policy\\n- Confidentiality & GDPR Policy\\n- Prevent Duty Procedure\\nRelated Records\\n- Photo & Video Consent Form\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(80, 3, 'Health, Safety & Wellbeing', 'Health & Safety Policy', 'health-safety-policy', '{\"text\":\"Purpose\\nTo ensure children are cared for in a safe, healthy and suitable environment in line with EYFS requirements.\\nPolicy Statement\\nThe safety, health and wellbeing of children is my priority. I will take reasonable steps to identify and reduce risks, maintain a safe environment, and promote good health and hygiene.\\nProcedures\\nI will:\\n- Complete regular risk assessments and take action to reduce identified risks.\\n- Ensure premises, equipment and resources are safe, suitable and regularly checked.\\n- Maintain fire safety procedures, including regular alarm checks and emergency evacuation practice.\\n- Keep doors, gates and access points secure to protect children.\\n- Ensure children are supervised and protected from hazards.\\n- Hold a current Paediatric First Aid certificate.\\n- Promote good hygiene, including regular handwashing and safe nappy changing procedures.\\n- Encourage healthy eating, exercise and outdoor play.\\n- Keep toys, equipment and children\\u2019s areas clean and well maintained.\\n- Record and review any accidents, incidents or safety concerns.\\nRelated Policies\\n- Fire Safety Policy\\n- Risk Assessment Policy\\n- Illness Policy\\n- Outings Policy\\n- Smoking Policy\\n- Accident & Emergency Procedure\\nRelated Records\\n- Risk Assessments\\n- Accident Record\\n- Fire Drill Record\\n- Maintenance Checks\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(81, 3, 'Health, Safety & Wellbeing', 'Accident & Emergency Procedure', 'accident-emergency-procedure', '{\"text\":\"Purpose\\nTo ensure accidents, injuries and emergencies are managed safely and appropriately.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will provide appropriate first aid, record incidents and take action to protect children in my care.\\nProcedures\\nI will:\\n- Ensure appropriate first aid arrangements are in place, including a current Paediatric First Aid qualification where required.\\n- Respond calmly and provide first aid or seek emergency medical assistance when necessary.\\n- Ensure children are supervised and kept safe following an accident or emergency.\\n- Record all accidents, injuries and emergency situations.\\n- Inform parents\\/carers of accidents and injuries involving their child.\\n- Report serious accidents, injuries or incidents to Ofsted and other relevant authorities where required.\\n- Review procedures and risk assessments following significant incidents.\\nRelated Policies\\n- Health & Safety Policy\\n- Safeguarding Policy\\n- Medication Policy\\n- Outings Policy\\nRelated Records\\n- Accident Record\\n- Incident Record\\n- First Aid Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(82, 3, 'Health, Safety & Wellbeing', 'Risk Assessment Policy', 'risk-assessment-policy', '{\"text\":\"Purpose\\nTo ensure risks are identified, managed and reduced to keep children safe in the setting and during activities.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will regularly assess potential risks and take appropriate action to provide a safe environment.\\nProcedures\\nI will:\\n- Complete regular risk assessments of the setting, equipment and activities.\\n- Identify hazards and take steps to remove or reduce risks.\\n- Complete additional risk assessments for outings and specific activities.\\n- Review risk assessments regularly and update them when circumstances change.\\n- Ensure staff and anyone involved in childcare understand safety procedures.\\n- Record significant risks and actions taken.\\nRelated Policies\\n- Health & Safety Policy\\n- Outings Policy\\n- Fire Safety Policy\\n- Accident & Emergency Procedure\\nRelated Records\\n- Risk Assessments\\n- Safety Check Records\\n- Incident Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(83, 3, 'Health, Safety & Wellbeing', 'Alcohol & Drugs Policy', 'alcohol-drugs-policy', '{\"text\":\"Purpose\\nTo ensure children are cared for in a safe environment where adults are fit and able to provide appropriate care.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure that no adult caring for or having contact with children is affected by alcohol, illegal drugs, or medication that may impair their ability to care for children.\\nProcedures\\nI will:\\n- Ensure adults do not care for children while under the influence of alcohol or drugs.\\n- Seek medical advice if medication may affect an adult\\u2019s ability to care for children.\\n- Store alcohol, medication and other substances safely away from children.\\n- Take appropriate action if I believe a parent\\/carer collecting a child is under the influence of alcohol or drugs.\\n- Follow safeguarding procedures and seek advice if a child\\u2019s safety may be at risk.\\nRelated Policies\\n- Safeguarding Policy\\n- Health & Safety Policy\\n- Medication Policy\\nRelated Records\\n- Safeguarding Concern Record\\n- Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(84, 3, 'Health, Safety & Wellbeing', 'Medication Policy', 'medication-policy', '{\"text\":\"Purpose\\nTo ensure medication is administered safely and appropriately to children in my care.\\nPolicy Statement\\nThe health and wellbeing of children is my priority. I will only administer medication with appropriate parental consent and follow safe procedures to protect children.\\nProcedures\\nI will:\\n- Only administer medication with written permission from parents\\/carers.\\n- Ensure prescribed medication is intended for the child it is given to and is clearly labelled.\\n- Check the child\\u2019s name, medication, dosage, instructions, expiry date and storage requirements before administering.\\n- Record all medication given, including the time and dosage.\\n- Ask parents\\/carers to sign medication records where required.\\n- Work with parents and health professionals to support children with medical conditions.\\n- Complete appropriate training where required for specific medical needs, such as inhalers or auto-injectors.\\n- Ensure emergency medication is available when needed, including during outings.\\n- Store all medication safely, securely and according to instructions.\\nRelated Policies\\n- Health & Safety Policy\\n- Illness Policy\\n- Safeguarding Policy\\nRelated Records\\n- Medication Consent Form\\n- Medication Record\\n- Medical Care Plan (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(85, 3, 'Health, Safety & Wellbeing', 'Illness & Infectious Diseases Policy', 'illness-infectious-diseases-policy', '{\"text\":\"Purpose\\nTo promote good health and reduce the spread of illness and infectious diseases within the setting.\\nPolicy Statement\\nThe health and wellbeing of children is my priority. I will maintain good hygiene practices and follow appropriate procedures when a child becomes unwell.\\nProcedures\\nI will:\\n- Encourage children to follow good hygiene practices, including regular handwashing and covering coughs and sneezes.\\n- Ensure adults and children follow safe hygiene routines.\\n- Provide tissues and dispose of them safely after use.\\n- Use appropriate protective measures when dealing with bodily fluids and nappy changing.\\n- Clean areas, toys and equipment regularly to reduce the spread of infection.\\n- Contact parents\\/carers if a child becomes unwell and arrange collection where required.\\n- Follow recommended exclusion periods for infectious illnesses.\\n- Inform parents\\/carers if there is a confirmed infectious illness affecting the setting.\\n- Seek medical advice or follow public health guidance where necessary.\\nRelated Policies\\n- Health & Safety Policy\\n- Medication Policy\\n- Food Policy\\n- Safeguarding Policy\\nRelated Records\\n- Illness Record\\n- Incident Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(86, 3, 'Health, Safety & Wellbeing', 'Food & Nutrition Policy', 'food-nutrition-policy', '{\"text\":\"Purpose\\nTo ensure children receive healthy, nutritious food and drinks that support their growth, development and wellbeing.\\nPolicy Statement\\nThe health and wellbeing of children is my priority. I will provide a balanced diet, promote healthy eating habits, and follow safe food hygiene practices.\\nProcedures\\nI will:\\n- Obtain information about children\\u2019s dietary requirements, allergies, preferences and cultural needs.\\n- Work with parents\\/carers to support children\\u2019s individual dietary needs.\\n- Provide healthy meals and snacks suitable for children\\u2019s ages and development.\\n- Encourage children to explore different foods and understand the benefits of healthy eating.\\n- Ensure fresh drinking water is available at all times.\\n- Follow food hygiene and safe preparation practices.\\n- Ensure food preparation areas, equipment and utensils are clean and suitable.\\n- Store food safely to prevent contamination or spoilage.\\n- Keep pets away from food preparation areas.\\n- Promote good handwashing before food handling and eating.\\n- Follow guidance for food allergies, intolerances and special diets.\\n- Report food-related incidents or outbreaks to relevant authorities where required.\\nRelated Policies\\n- Health & Safety Policy\\n- Medication Policy\\n- Allergy & Intolerance Procedure\\n- Safeguarding Policy\\nRelated Records\\n- Dietary Requirements Form\\n- Allergy Information Record\\n- Food Hygiene Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(87, 3, 'Health, Safety & Wellbeing', 'Smoking Policy', 'smoking-policy', '{\"text\":\"Purpose\\nTo ensure children are cared for in a smoke-free and safe environment.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure children are not exposed to tobacco smoke or other harmful fumes while in my care.\\nProcedures\\nI will:\\n- Ensure no one smokes inside the setting or in areas used by children.\\n- Ensure outdoor areas are smoke-free when children are present.\\n- Prevent children from accessing areas where smoking has taken place unless they have been made safe and ventilated.\\n- Ensure activities involving smoke, such as bonfires or fireworks, do not take place while children are present.\\n- Take appropriate steps to protect children from any exposure to harmful fumes or substances.\\nRelated Policies\\n- Health & Safety Policy\\n- Fire Safety Policy\\n- Outings Policy\\nRelated Records\\n- Risk Assessments\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(88, 3, 'Health, Safety & Wellbeing', 'Fire Safety Policy', 'fire-safety-policy', '{\"text\":\"Purpose\\nTo ensure children are protected from the risk of fire and that appropriate procedures are in place in an emergency.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will take reasonable steps to reduce fire risks and ensure children understand what to do in the event of a fire.\\nProcedures\\nI will:\\n- Complete regular fire safety checks and risk assessments.\\n- Ensure smoke alarms are tested regularly and maintained.\\n- Keep fire exits and escape routes clear.\\n- Ensure children and adults are familiar with emergency evacuation procedures.\\n- Practise fire drills regularly and record the outcomes.\\n- Store flammable items safely away from children.\\n- Keep heating equipment and electrical items safe and suitable for use.\\n- Contact emergency services and follow emergency procedures if a fire occurs.\\nRelated Policies\\n- Health & Safety Policy\\n- Smoking Policy\\n- Risk Assessment Policy\\n- Outings Policy\\nRelated Records\\n- Fire Drill Record\\n- Fire Safety Risk Assessment\\n- Maintenance Checks\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(89, 3, 'Health, Safety & Wellbeing', 'Outings Policy', 'outings-policy', '{\"text\":\"Purpose\\nTo ensure children remain safe and supported during outings away from the setting.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will plan outings carefully, complete risk assessments and ensure appropriate arrangements are in place before leaving the setting.\\nProcedures\\nI will:\\n- Obtain parental consent before taking children on outings.\\n- Complete a risk assessment before each outing.\\n- Ensure suitable supervision and appropriate adult-to-child ratios are maintained.\\n- Carry essential information and equipment, including emergency contacts, first aid supplies and a mobile phone.\\n- Ensure children are supervised at all times and follow safety procedures.\\n- Follow the Missing Child Procedure if a child becomes separated during an outing.\\n- Record and review any accidents, incidents or concerns.\\nRelated Policies\\n- Missing Child Procedure\\n- Health & Safety Policy\\n- Accident & Emergency Procedure\\n- Safeguarding Policy\\nRelated Records\\n- Outing Risk Assessment\\n- Parent Consent Form\\n- Accident\\/Incident Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(90, 3, 'Health, Safety & Wellbeing', 'Sleep & Rest Policy', 'sleep-rest-policy', '{\"text\":\"Purpose\\nTo ensure children have safe, comfortable and appropriate opportunities for sleep and rest.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will provide suitable sleep and rest arrangements that meet each child\\u2019s individual needs.\\nProcedures\\nI will:\\n- Discuss children\\u2019s sleep routines and needs with parents\\/carers.\\n- Provide a safe and suitable environment for children to rest or sleep.\\n- Follow safe sleep guidance, especially for babies and younger children.\\n- Ensure children are appropriately supervised while sleeping or resting.\\n- Check sleeping children regularly and respond to their individual needs.\\n- Maintain a comfortable and hygienic sleep environment.\\n- Record and share any concerns about a child\\u2019s sleep or wellbeing with parents\\/carers.\\nRelated Policies\\n- Health & Safety Policy\\n- Safeguarding Policy\\n- Risk Assessment Policy\\n- Illness & Infectious Diseases Policy\\nRelated Records\\n- Sleep Record (where required)\\n- Child Information Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(91, 3, 'Health, Safety & Wellbeing', 'Nappy Changing & Toileting Procedure', 'nappy-changing-toileting-procedure', '{\"text\":\"Purpose\\nTo ensure children\\u2019s personal care needs are supported safely, hygienically and with respect for their dignity.\\nPolicy Statement\\nChildren\\u2019s health, safety and wellbeing is my priority. I will provide personal care in a respectful way that supports each child\\u2019s individual development and independence.\\nProcedures\\nI will:\\n- Follow safe hygiene practices during nappy changing and toileting.\\n- Wash hands before and after providing personal care.\\n- Use appropriate protective measures where required.\\n- Ensure changing areas and equipment are clean and suitable.\\n- Encourage children\\u2019s independence and confidence with toileting when they are ready.\\n- Follow individual routines and guidance provided by parents\\/carers.\\n- Maintain children\\u2019s privacy and dignity at all times.\\n- Record and report any concerns relating to a child\\u2019s health or wellbeing.\\nRelated Policies\\n- Health & Safety Policy\\n- Illness & Infectious Diseases Policy\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Child Information Record\\n- Personal Care Plan (where required)\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(92, 3, 'Children\'s Development, Behaviour & Inclusion', 'Behaviour Policy', 'behaviour-policy', '{\"text\":\"Purpose\\nTo promote positive behaviour and create a safe, respectful and supportive environment where children can develop.\\nPolicy Statement\\nChildren learn best in a positive environment where they feel valued and supported. I will encourage good behaviour through praise, positive role modelling and clear boundaries.\\nProcedures\\nI will:\\n- Encourage and recognise positive behaviour through praise and encouragement.\\n- Act as a positive role model for children.\\n- Provide children with opportunities to develop confidence, responsibility and self-esteem.\\n- Teach children to treat others with kindness and respect.\\n- Not tolerate bullying, aggression or behaviour that may harm others.\\n- Talk with children about their behaviour and help them understand the impact of their actions.\\n- Work in partnership with parents\\/carers to support children\\u2019s individual needs.\\n- Provide additional support and guidance for children who need help managing their behaviour.\\n- Never use physical punishment or threaten to do so.\\n- Use physical intervention only when necessary to prevent immediate harm or injury, and record and inform parents where required.\\nRelated Policies\\n- Safeguarding Policy\\n- SEND Policy\\n- Inclusion Policy\\n- Equal Opportunities Policy\\nRelated Records\\n- Behaviour Record (where required)\\n- Incident Record\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2026-09-14', '2027-09-14', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:53'),
(93, 3, 'Children\'s Development, Behaviour & Inclusion', 'SEND Policy', 'send-policy', '{\"text\":\"Purpose\\nTo ensure children with special educational needs and\\/or disabilities (SEND) receive appropriate support and opportunities to reach their full potential.\\nPolicy Statement\\nEvery child is valued and included. I will work in partnership with children, parents\\/carers and other professionals to support individual needs and promote positive outcomes.\\nProcedures\\nI will:\\n- Identify and respond to children\\u2019s individual needs through observation and communication.\\n- Work closely with parents\\/carers to understand each child\\u2019s strengths, needs and development.\\n- Make reasonable adjustments to support children\\u2019s participation and inclusion.\\n- Provide activities and experiences that support each child\\u2019s learning and development.\\n- Work with relevant professionals where additional advice or support is needed.\\n- Keep appropriate records and review children\\u2019s progress regularly.\\n- Ensure all children are treated with respect, dignity and equality.\\nRelated Policies\\n- Inclusion Policy\\n- Equal Opportunities Policy\\n- Safeguarding Policy\\n- Behaviour Policy\\nRelated Records\\n- Child Development Records\\n- Individual Support Plan (where required)\\n- Parent Communication Record\\n- Professional Reports (where applicable)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(94, 3, 'Children\'s Development, Behaviour & Inclusion', 'Inclusion Policy', 'inclusion-policy', '{\"text\":\"Purpose\\nTo ensure every child is valued, included and supported regardless of their background, ability, culture, religion or individual needs.\\nPolicy Statement\\nI believe every child has the right to feel respected, included and supported. I will provide an environment where children can participate, develop confidence and celebrate differences.\\nProcedures\\nI will:\\n- Observe and assess children\\u2019s development to understand their individual needs and interests.\\n- Adapt activities and experiences to ensure all children can participate.\\n- Treat all children fairly and challenge discrimination or inappropriate behaviour.\\n- Encourage children to respect and value each other\\u2019s differences.\\n- Provide resources that reflect diverse cultures, abilities and family backgrounds.\\n- Support children who speak English as an additional language.\\n- Work in partnership with parents\\/carers to learn about children\\u2019s cultures, traditions and needs.\\n- Celebrate diversity through books, activities, food, festivals and shared experiences.\\nRelated Policies\\n- SEND Policy\\n- Equal Opportunities Policy\\n- Behaviour Policy\\n- Safeguarding Policy\\nRelated Records\\n- Child Development Records\\n- Individual Support Plan (where required)\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(95, 3, 'Children\'s Development, Behaviour & Inclusion', 'Equal Opportunities Policy', 'equal-opportunities-policy', '{\"text\":\"Purpose\\nTo ensure all children receive fair and equal opportunities and are valued regardless of their background, culture, religion, gender, ability or individual needs.\\nPolicy Statement\\nEvery child has the right to be treated with respect, dignity and fairness. I will promote inclusion, diversity and equality through my practice and provide opportunities for all children to learn and develop.\\nProcedures\\nI will:\\n- Provide resources, toys and activities that reflect different cultures, abilities, languages and family backgrounds.\\n- Ensure all children can access activities and make reasonable adjustments where needed.\\n- Support children with additional needs and seek advice, training or professional support where required.\\n- Observe and assess children\\u2019s development to identify individual needs and support progress.\\n- Challenge discrimination, stereotypes and inappropriate behaviour.\\n- Encourage children to respect and value differences.\\n- Promote diversity through books, activities, celebrations and experiences.\\n- Support children learning English as an additional language where required.\\n- Promote British Values, including respect, tolerance, democracy and individual liberty.\\n- Work in partnership with parents\\/carers to support each child\\u2019s unique needs.\\nRelated Policies\\n- Inclusion Policy\\n- SEND Policy\\n- Behaviour Policy\\n- Safeguarding Policy\\nRelated Records\\n- Child Development Records\\n- Individual Support Plan (where required)\\n- Parent Communication Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(96, 3, 'Children\'s Development, Behaviour & Inclusion', 'Child Observation, Assessment & Planning Policy', 'child-observation-assessment-planning-policy', '{\"text\":\"Purpose\\nTo support children\\u2019s learning and development by observing, assessing and planning for their individual needs.\\nPolicy Statement\\nEvery child is unique and develops at their own pace. I will use observations and assessments to understand children\\u2019s interests, strengths and areas for development in line with the EYFS.\\nProcedures\\nI will:\\n- Observe children during play and daily activities.\\n- Use observations to understand children\\u2019s development and plan suitable experiences.\\n- Support children\\u2019s individual interests, needs and next steps.\\n- Monitor progress and share relevant information with parents\\/carers.\\n- Work with parents and other professionals where additional support is needed.\\n- Keep accurate records of children\\u2019s learning and development.\\n- Review and adapt activities to ensure children are supported and challenged.\\nRelated Policies\\n- SEND Policy\\n- Inclusion Policy\\n- Equal Opportunities Policy\\n- Working with Parents Policy\\nRelated Records\\n- Child Development Records\\n- Observations\\n- Progress Assessments\\n- Parent Communication Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(97, 3, 'Parents & Communication', 'Working with Parents Policy', 'working-with-parents-policy', '{\"text\":\"Purpose\\nTo build positive partnerships with parents and carers to support children\\u2019s wellbeing, development and learning.\\nPolicy Statement\\nParents are children\\u2019s first educators, and I value working together to provide consistent care. I will maintain open communication and create a welcoming, inclusive environment.\\nProcedures\\nI will:\\n- Treat all children and families with respect and provide an inclusive service.\\n- Share information about policies, routines and activities provided.\\n- Complete contracts and required records with parents before care begins.\\n- Keep up-to-date information about children\\u2019s emergency contacts, health needs, dietary requirements and parental responsibilities.\\n- Work with parents to understand and respect their values, preferences and children\\u2019s individual needs.\\n- Communicate regularly about children\\u2019s progress, daily experiences and wellbeing.\\n- Discuss any changes that may affect a child\\u2019s care or development.\\n- Welcome feedback from parents and respond appropriately to concerns.\\n- Display required registration information and relevant details for parents.\\nRelated Policies\\n- Complaints Policy\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\n- SEND Policy\\nRelated Records\\n- Child Record Form\\n- Parent Contract\\n- Consent Forms\\n- Parent Communication Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(98, 3, 'Parents & Communication', 'Complaints Policy', 'complaints-policy', '{\"text\":\"Purpose\\nTo ensure complaints and concerns are handled fairly, professionally and in a timely manner.\\nPolicy Statement\\nI value positive relationships with parents and carers and welcome feedback. I will take all complaints seriously and work to resolve concerns appropriately.\\nProcedures\\nI will:\\n- Accept complaints verbally or in writing and aim to resolve concerns wherever possible.\\n- Listen to concerns and respond in a professional and respectful manner.\\n- Investigate written complaints relating to children\\u2019s welfare and safeguarding requirements.\\n- Notify Ofsted and other relevant agencies where required.\\n- Keep a written record of complaints, actions taken and outcomes.\\n- Maintain confidentiality and share information only when necessary.\\n- Provide complaint records to Ofsted if requested.\\nRelated Policies\\n- Safeguarding Policy\\n- Working with Parents Policy\\n- Confidentiality & GDPR Policy\\nRelated Records\\n- Complaints Record\\n- Parent Communication Record\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(99, 3, 'Parents & Communication', 'Working with Other Professionals Policy', 'working-with-other-professionals-policy', '{\"text\":\"Purpose\\nTo ensure children receive consistent support through effective partnership working with parents, other settings and professionals.\\nPolicy Statement\\nChildren benefit when the adults involved in their care work together. I will work collaboratively with parents\\/carers and other professionals to support each child\\u2019s learning, development and wellbeing.\\nProcedures\\nI will:\\n- Work in partnership with other childcare providers and professionals involved in a child\\u2019s care.\\n- Prioritise each child\\u2019s individual needs when sharing information and providing support.\\n- Obtain appropriate consent before sharing information with other settings or professionals.\\n- Share relevant information, including observations, assessments and progress updates, where appropriate.\\n- Communicate through meetings, discussions, telephone calls or written communication.\\n- Work alongside professionals such as SENCOs, health visitors, therapists and support services when required.\\n- Maintain confidentiality and follow data protection requirements.\\nRelated Policies\\n- SEND Policy\\n- Safeguarding Policy\\n- Confidentiality & GDPR Policy\\n- Working with Parents Policy\\nRelated Records\\n- Parent Consent Forms\\n- Child Development Records\\n- Professional Reports\\n- Communication Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(100, 3, 'Records, Privacy & Compliance', 'Confidentiality & GDPR Policy', 'confidentiality-gdpr-policy', '{\"text\":\"Purpose\\nTo ensure children\\u2019s and families\\u2019 personal information is collected, stored and shared safely in line with GDPR requirements.\\nPolicy Statement\\nI respect the privacy of children and families. I will only collect, use, store and share information when necessary to provide safe care and meet legal requirements.\\nProcedures\\nI will:\\n- Collect only information needed to support children\\u2019s care, learning and safeguarding.\\n- Explain why information is collected and how it will be used.\\n- Keep personal information accurate and update records when required.\\n- Store paper records securely and protect digital information with appropriate security measures.\\n- Keep information only for as long as necessary and dispose of records securely.\\n- Share information only with appropriate people and agencies where there is consent or a legal requirement.\\n- Provide parents\\/carers with access to their child\\u2019s records upon request.\\n- Maintain confidentiality and expect families to respect the privacy of others.\\n- Report and record any suspected data breaches and take appropriate action.\\nRelated Policies\\n- Safeguarding Policy\\n- Working with Parents Policy\\n- Working with Other Professionals Policy\\n- Complaints Policy\\nRelated Records\\n- Privacy Notice\\n- Child Records\\n- Consent Forms\\n- Data Breach Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(101, 3, 'Staff & Professional Practice', 'Staff Suitability & Key Person Policy', 'staff-suitability-key-person-policy', '{\"text\":\"Purpose\\nTo ensure adults caring for children are suitable, supported and able to provide safe and effective care.\\nPolicy Statement\\nThe safety and wellbeing of children is my priority. I will ensure anyone working with children meets suitability requirements and that each child receives consistent support through a key person approach.\\nProcedures\\nI will:\\n- Complete appropriate recruitment checks, including references and DBS checks where required.\\n- Ensure adults understand their roles, responsibilities and safeguarding requirements.\\n- Provide suitable training and opportunities for professional development.\\n- Ensure staff follow health and safety procedures and childcare policies.\\n- Assign each child a key person to support their individual needs, development and wellbeing.\\n- Build positive relationships with children and families to provide consistent care.\\nRelated Policies\\n- Safeguarding Policy\\n- Health & Safety Policy\\n- Confidentiality & GDPR Policy\\n- SEND Policy\\nRelated Records\\n- Staff Records\\n- DBS Checks\\n- Training Records\\n- Key Person Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(102, 3, 'Staff & Professional Practice', 'Staff Training & Development Policy', 'staff-training-development-policy', '{\"text\":\"Purpose\\nTo ensure adults caring for children have the knowledge, skills and training needed to provide safe and effective care.\\nPolicy Statement\\nI value ongoing learning and professional development. I will ensure that anyone working with children receives appropriate training and understands their responsibilities.\\nProcedures\\nI will:\\n- Ensure adults working with children have suitable knowledge, skills and experience.\\n- Complete required training, including safeguarding and paediatric first aid where applicable.\\n- Keep training up to date and attend relevant refresher courses.\\n- Identify areas for further development and improvement.\\n- Ensure staff understand and follow setting policies and procedures.\\n- Encourage continuous professional development to improve the quality of care provided.\\n- Keep accurate records of training completed.\\nRelated Policies\\n- Staff Suitability & Key Person Policy\\n- Safeguarding Policy\\n- Health & Safety Policy\\n- SEND Policy\\nRelated Records\\n- Training Records\\n- Certificates\\n- Staff Development Records\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44');
INSERT INTO `compliance_policies` (`id`, `nursery_id`, `category`, `title`, `slug`, `content`, `version`, `effective_date`, `last_reviewed_at`, `next_review_at`, `status`, `is_applicable`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(103, 3, 'Staff & Professional Practice', 'Professional Conduct & Code of Conduct Policy', 'professional-conduct-code-of-conduct-policy', '{\"text\":\"Purpose\\nTo set clear standards of professional behaviour for every adult working in the setting.\\n\\nPolicy Statement\\nChildren\'s safety, dignity and wellbeing depend on adults behaving professionally, maintaining appropriate boundaries and following all setting policies.\\n\\nProcedures\\nI will:\\n- Treat children, families, colleagues and visitors with respect.\\n- Maintain professional boundaries and never use humiliating, threatening or discriminatory language or behaviour.\\n- Protect confidential information and use mobile phones, cameras and social media only as authorised.\\n- Follow safeguarding, health and safety, equality and data-protection procedures.\\n- Remain fit to work and never work while impaired by alcohol, drugs or medication.\\n- Declare conflicts of interest and report unsafe, inappropriate or unlawful conduct.\\n- Use setting property and records responsibly and complete duties honestly.\\n\\nRelated Policies\\n- Safeguarding Policy\\n- Mobile Phone & Camera Policy\\n- Confidentiality & GDPR Policy\\n- Whistleblowing Policy\\n\\nRelated Records\\n- Staff Records\\n- Supervision Records\\n- Incident or Safeguarding Concern Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(104, 3, 'Staff & Professional Practice', 'Supervision & Performance Management Policy', 'supervision-performance-management-policy', '{\"text\":\"Purpose\\nTo ensure staff receive regular support, clear feedback and appropriate development so they can provide safe and effective care.\\n\\nPolicy Statement\\nI will use supervision and performance review to discuss practice, safeguarding, wellbeing, training and agreed improvements in a fair and confidential way.\\n\\nProcedures\\nI will:\\n- Arrange regular supervision and an appropriate performance review cycle.\\n- Provide a private opportunity to discuss workload, wellbeing and safeguarding concerns.\\n- Review responsibilities, strengths, training needs and agreed objectives.\\n- Record actions, responsible persons and review dates.\\n- Address performance concerns promptly, fairly and in line with employment procedures.\\n- Provide support, coaching or training where improvement is needed.\\n- Keep supervision and performance records confidential and securely stored.\\n\\nRelated Policies\\n- Staff Training & Development Policy\\n- Professional Conduct & Code of Conduct Policy\\n- Safeguarding Policy\\n- Whistleblowing Policy\\n\\nRelated Records\\n- Supervision Record\\n- Performance Review Record\\n- Training and Development Record\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44'),
(105, 3, 'Staff & Professional Practice', 'Whistleblowing Policy', 'whistleblowing-policy', '{\"text\":\"Purpose\\nTo enable adults to raise concerns about unsafe, inappropriate or unlawful practice without fear of unfair treatment.\\n\\nPolicy Statement\\nConcerns affecting children\'s safety or the integrity of the setting will be taken seriously, handled sensitively and acted on promptly.\\n\\nProcedures\\nI will:\\n- Encourage staff to report genuine concerns as soon as possible.\\n- Provide a clear route to the manager or proprietor and an alternative route where that person is involved.\\n- Record the concern, action taken and outcome while protecting confidentiality as far as possible.\\n- Refer safeguarding, criminal or regulatory concerns to the appropriate authority when required.\\n- Not tolerate victimisation of a person who raises a concern in good faith.\\n- Explain the outcome where it is lawful and appropriate to do so.\\n- Review practice and risk controls following a substantiated concern.\\n\\nRelated Policies\\n- Safeguarding Policy\\n- Allegations Against Adults Procedure\\n- Professional Conduct & Code of Conduct Policy\\n- Confidentiality & GDPR Policy\\n\\nRelated Records\\n- Whistleblowing Concern Record\\n- Safeguarding Concern Record\\n- Incident Record (where required)\"}', '1.0', '2025-09-01', '2025-09-01', '2026-09-01', 'current', 1, 14, 14, '2026-09-14 16:43:44', '2026-09-14 16:43:44');

-- --------------------------------------------------------

--
-- Table structure for table `compliance_policy_versions`
--

DROP TABLE IF EXISTS `compliance_policy_versions`;
CREATE TABLE IF NOT EXISTS `compliance_policy_versions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `compliance_policy_id` bigint UNSIGNED NOT NULL,
  `version` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `effective_date` date DEFAULT NULL,
  `reviewed_at` date DEFAULT NULL,
  `change_summary` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `compliance_policy_versions_created_by_foreign` (`created_by`),
  KEY `compliance_policy_version_history_index` (`compliance_policy_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `compliance_risk_assessments`
--

DROP TABLE IF EXISTS `compliance_risk_assessments`;
CREATE TABLE IF NOT EXISTS `compliance_risk_assessments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `frequency` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `context` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assessed_on` date NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `completed_by` bigint UNSIGNED DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `compliance_risk_assessments_created_by_foreign` (`created_by`),
  KEY `compliance_risk_assessments_completed_by_foreign` (`completed_by`),
  KEY `compliance_risk_frequency_date_index` (`nursery_id`,`frequency`,`assessed_on`),
  KEY `compliance_risk_status_index` (`nursery_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `compliance_risk_assessments`
--

INSERT INTO `compliance_risk_assessments` (`id`, `nursery_id`, `frequency`, `template_key`, `title`, `context`, `assessed_on`, `status`, `notes`, `created_by`, `completed_by`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 18, 'daily', 'daily', 'Daily Risk Assessment', NULL, '2026-09-08', 'draft', NULL, 35, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(2, 18, 'additional', 'cooking', 'Cooking Risk Assessment', NULL, '2026-09-24', 'draft', NULL, 35, NULL, NULL, '2026-09-24 16:26:46', '2026-09-24 16:26:46'),
(3, 18, 'daily', 'daily', 'Daily Risk Assessment', 'baby room', '2026-09-24', 'completed', 'very food', 35, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02');

-- --------------------------------------------------------

--
-- Table structure for table `compliance_risk_assessment_items`
--

DROP TABLE IF EXISTS `compliance_risk_assessment_items`;
CREATE TABLE IF NOT EXISTS `compliance_risk_assessment_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `compliance_risk_assessment_id` bigint UNSIGNED NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `checklist_item` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `checked` tinyint(1) NOT NULL DEFAULT '0',
  `action_taken` text COLLATE utf8mb4_unicode_ci,
  `completed_by` bigint UNSIGNED DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `compliance_risk_item_order_unique` (`compliance_risk_assessment_id`,`sort_order`),
  KEY `compliance_risk_assessment_items_completed_by_foreign` (`completed_by`)
) ENGINE=InnoDB AUTO_INCREMENT=83 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `compliance_risk_assessment_items`
--

INSERT INTO `compliance_risk_assessment_items` (`id`, `compliance_risk_assessment_id`, `category`, `checklist_item`, `sort_order`, `checked`, `action_taken`, `completed_by`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Opening Checks', 'Fire exits clear', 1, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(2, 1, 'Opening Checks', 'Fire doors operational', 2, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(3, 1, 'Opening Checks', 'Windows secure', 3, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(4, 1, 'Opening Checks', 'Doors and locks operational', 4, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(5, 1, 'Opening Checks', 'Room temperature suitable', 5, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(6, 1, 'Opening Checks', 'Lighting operational', 6, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(7, 1, 'Opening Checks', 'Floors free from hazards', 7, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(8, 1, 'Opening Checks', 'Furniture safe and secure', 8, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(9, 1, 'Opening Checks', 'Toys and resources checked', 9, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(10, 1, 'Opening Checks', 'Damaged equipment removed', 10, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(11, 1, 'Opening Checks', 'Cleaning products stored safely', 11, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(12, 1, 'Opening Checks', 'First aid box available', 12, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(13, 1, 'Opening Checks', 'Emergency contact information available', 13, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(14, 1, 'Indoor Environment', 'Baby equipment checked', 14, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(15, 1, 'Indoor Environment', 'Sleep area safe', 15, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(16, 1, 'Indoor Environment', 'Bedding clean', 16, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(17, 1, 'Indoor Environment', 'No choking hazards', 17, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(18, 1, 'Indoor Environment', 'Electrical equipment safe', 18, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(19, 1, 'Indoor Environment', 'Blind cords secured', 19, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(20, 1, 'Indoor Environment', 'Toilets clean and stocked', 20, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(21, 1, 'Indoor Environment', 'Handwashing facilities available', 21, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(22, 1, 'Indoor Environment', 'Nappy changing area clean', 22, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(23, 1, 'Outdoor Area', 'Garden gate secure', 23, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(24, 1, 'Outdoor Area', 'Fencing secure', 24, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(25, 1, 'Outdoor Area', 'Outdoor surfaces safe', 25, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(26, 1, 'Outdoor Area', 'Outdoor equipment checked', 26, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(27, 1, 'Outdoor Area', 'Litter removed', 27, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(28, 1, 'Outdoor Area', 'Sand and water play checked', 28, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(29, 1, 'Outdoor Area', 'Weather conditions suitable', 29, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(30, 1, 'Outdoor Area', 'Sun protection available', 30, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(31, 1, 'Outdoor Area', 'Plants checked for hazards', 31, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(32, 1, 'Children & Daily Care', 'Attendance register completed', 32, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(33, 1, 'Children & Daily Care', 'Children signed in/out', 33, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(34, 1, 'Children & Daily Care', 'Allergies checked', 34, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(35, 1, 'Children & Daily Care', 'Medication requirements reviewed', 35, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(36, 1, 'Children & Daily Care', 'Individual risk plans reviewed', 36, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(37, 1, 'Children & Daily Care', 'Ratios maintained', 37, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(38, 1, 'Children & Daily Care', 'Visitors recorded', 38, 0, NULL, NULL, NULL, '2026-09-08 18:51:37', '2026-09-08 18:51:37'),
(39, 2, 'Activities', 'The specific hazard, need or change has been clearly described', 1, 0, NULL, NULL, NULL, '2026-09-24 16:26:46', '2026-09-24 16:26:46'),
(40, 2, 'Activities', 'Children and adults who may be affected have been identified', 2, 0, NULL, NULL, NULL, '2026-09-24 16:26:46', '2026-09-24 16:26:46'),
(41, 2, 'Activities', 'Existing controls and supervision arrangements have been reviewed', 3, 0, NULL, NULL, NULL, '2026-09-24 16:26:46', '2026-09-24 16:26:46'),
(42, 2, 'Activities', 'Additional controls or reasonable adjustments have been recorded', 4, 0, NULL, NULL, NULL, '2026-09-24 16:26:46', '2026-09-24 16:26:46'),
(43, 2, 'Activities', 'Emergency, communication and consent arrangements have been checked', 5, 0, NULL, NULL, NULL, '2026-09-24 16:26:46', '2026-09-24 16:26:46'),
(44, 2, 'Activities', 'A responsible person and review point have been agreed', 6, 0, NULL, NULL, NULL, '2026-09-24 16:26:46', '2026-09-24 16:26:46'),
(45, 3, 'Opening Checks', 'Fire exits clear', 1, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(46, 3, 'Opening Checks', 'Fire doors operational', 2, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(47, 3, 'Opening Checks', 'Windows secure', 3, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(48, 3, 'Opening Checks', 'Doors and locks operational', 4, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(49, 3, 'Opening Checks', 'Room temperature suitable', 5, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(50, 3, 'Opening Checks', 'Lighting operational', 6, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(51, 3, 'Opening Checks', 'Floors free from hazards', 7, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(52, 3, 'Opening Checks', 'Furniture safe and secure', 8, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(53, 3, 'Opening Checks', 'Toys and resources checked', 9, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(54, 3, 'Opening Checks', 'Damaged equipment removed', 10, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(55, 3, 'Opening Checks', 'Cleaning products stored safely', 11, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(56, 3, 'Opening Checks', 'First aid box available', 12, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(57, 3, 'Opening Checks', 'Emergency contact information available', 13, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(58, 3, 'Indoor Environment', 'Baby equipment checked', 14, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(59, 3, 'Indoor Environment', 'Sleep area safe', 15, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(60, 3, 'Indoor Environment', 'Bedding clean', 16, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(61, 3, 'Indoor Environment', 'No choking hazards', 17, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(62, 3, 'Indoor Environment', 'Electrical equipment safe', 18, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(63, 3, 'Indoor Environment', 'Blind cords secured', 19, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(64, 3, 'Indoor Environment', 'Toilets clean and stocked', 20, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(65, 3, 'Indoor Environment', 'Handwashing facilities available', 21, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(66, 3, 'Indoor Environment', 'Nappy changing area clean', 22, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(67, 3, 'Outdoor Area', 'Garden gate secure', 23, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(68, 3, 'Outdoor Area', 'Fencing secure', 24, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(69, 3, 'Outdoor Area', 'Outdoor surfaces safe', 25, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(70, 3, 'Outdoor Area', 'Outdoor equipment checked', 26, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(71, 3, 'Outdoor Area', 'Litter removed', 27, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(72, 3, 'Outdoor Area', 'Sand and water play checked', 28, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(73, 3, 'Outdoor Area', 'Weather conditions suitable', 29, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(74, 3, 'Outdoor Area', 'Sun protection available', 30, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(75, 3, 'Outdoor Area', 'Plants checked for hazards', 31, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(76, 3, 'Children & Daily Care', 'Attendance register completed', 32, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(77, 3, 'Children & Daily Care', 'Children signed in/out', 33, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(78, 3, 'Children & Daily Care', 'Allergies checked', 34, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(79, 3, 'Children & Daily Care', 'Medication requirements reviewed', 35, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(80, 3, 'Children & Daily Care', 'Individual risk plans reviewed', 36, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(81, 3, 'Children & Daily Care', 'Ratios maintained', 37, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02'),
(82, 3, 'Children & Daily Care', 'Visitors recorded', 38, 1, NULL, 35, '2026-09-24 16:28:02', '2026-09-24 16:27:09', '2026-09-24 16:28:02');

-- --------------------------------------------------------

--
-- Table structure for table `country`
--

DROP TABLE IF EXISTS `country`;
CREATE TABLE IF NOT EXISTS `country` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nicename` varchar(80) COLLATE utf8mb4_general_ci NOT NULL,
  `phonecode` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `country`
--

INSERT INTO `country` (`id`, `nicename`, `phonecode`) VALUES
(1, 'Afghanistan', 93),
(2, 'Albania', 355),
(3, 'Algeria', 213),
(4, 'American Samoa', 1684),
(5, 'Andorra', 376),
(6, 'Angola', 244),
(7, 'Anguilla', 1264),
(8, 'Australia', 61),
(9, 'Austria', 43),
(10, 'Bangladesh', 880),
(11, 'Belgium', 32),
(12, 'Brazil', 55),
(13, 'Canada', 1),
(14, 'China', 86),
(15, 'Denmark', 45),
(16, 'Egypt', 20),
(17, 'Finland', 358),
(18, 'France', 33),
(19, 'Germany', 49),
(20, 'Greece', 30),
(21, 'Hong Kong', 852),
(22, 'Hungary', 36),
(23, 'Iceland', 354),
(24, 'India', 91),
(25, 'Indonesia', 62),
(26, 'Iran', 98),
(27, 'Iraq', 964),
(28, 'Ireland', 353),
(29, 'Israel', 972),
(30, 'Italy', 39),
(31, 'Japan', 81),
(32, 'Jordan', 962),
(33, 'Kazakhstan', 7),
(34, 'Kenya', 254),
(35, 'Kuwait', 965),
(36, 'Lebanon', 961),
(37, 'Malaysia', 60),
(38, 'Maldives', 960),
(39, 'Mexico', 52),
(40, 'Morocco', 212),
(41, 'Nepal', 977),
(42, 'Netherlands', 31),
(43, 'New Zealand', 64),
(44, 'Nigeria', 234),
(45, 'Norway', 47),
(46, 'Oman', 968),
(47, 'Pakistan', 92),
(48, 'Philippines', 63),
(49, 'Poland', 48),
(50, 'Portugal', 351),
(51, 'Qatar', 974),
(52, 'Romania', 40),
(53, 'Russia', 7),
(54, 'Saudi Arabia', 966),
(55, 'Singapore', 65),
(56, 'South Africa', 27),
(57, 'South Korea', 82),
(58, 'Spain', 34),
(59, 'Sri Lanka', 94),
(60, 'Sudan', 249),
(61, 'Sweden', 46),
(62, 'Switzerland', 41),
(63, 'Syria', 963),
(64, 'Taiwan', 886),
(65, 'Thailand', 66),
(66, 'Tunisia', 216),
(67, 'Turkey', 90),
(68, 'Uganda', 256),
(69, 'Ukraine', 380),
(70, 'United Arab Emirates', 971),
(71, 'United Kingdom', 44),
(72, 'United States', 1),
(73, 'Uruguay', 598),
(74, 'Uzbekistan', 998),
(75, 'Vietnam', 84),
(76, 'Yemen', 967),
(77, 'Zambia', 260),
(78, 'Zimbabwe', 263);

-- --------------------------------------------------------

--
-- Table structure for table `cups`
--

DROP TABLE IF EXISTS `cups`;
CREATE TABLE IF NOT EXISTS `cups` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED NOT NULL DEFAULT '0',
  `cup_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reaction` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cups_nursery_id_foreign` (`nursery_id`),
  KEY `cups_room_id_foreign` (`room_id`),
  KEY `cups_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `cups`
--

INSERT INTO `cups` (`id`, `nursery_id`, `room_id`, `user_id`, `start_time`, `end_time`, `duration_minutes`, `cup_type`, `quantity`, `unit`, `reaction`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, NULL, NULL, 0, 'milk', '10', 'oz', NULL, 'Eliezer Marelus drank 10 oz of Milk', NULL, '[]', '2026-03-29 01:37:36', '2026-03-29 01:37:36'),
(2, 3, 3, 14, NULL, NULL, 0, 'juice', '10', 'ml', 'happy', 'Eliezer Marelus drank 10 ml of juice', NULL, '[\"uploads\\/cup-images\\/cup_69e4e0727262c6.07390110.jpg\"]', '2026-04-19 19:02:26', '2026-04-19 19:02:26'),
(3, 3, 3, 14, NULL, NULL, 0, 'juice', '10', 'ml', 'happy', 'Eliezer Marelus drank 10 ml of juice', NULL, '[\"uploads\\/cup-images\\/cup_69e4e0785a5959.56456889.jpg\"]', '2026-04-19 19:02:32', '2026-04-19 19:02:32'),
(4, 3, 3, 14, NULL, NULL, 0, 'juice', '10', 'ml', 'happy', 'Eliezer Marelus drank 10 ml of juice', NULL, '[\"uploads\\/cup-images\\/cup_69e4e07919d4c9.15969629.jpg\"]', '2026-04-19 19:02:33', '2026-04-19 19:02:33'),
(5, 2, 2, 12, '2026-04-29 05:12:00', '2026-04-29 05:12:00', 0, 'milk', '10', 'oz', NULL, 'huzaifa drank 10 oz of milk', NULL, '[]', '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(6, 2, 2, 12, '2026-04-29 05:12:00', '2026-04-29 05:12:00', 0, 'milk', '10', 'oz', NULL, 'huzaifa drank 10 oz of milk', NULL, '[]', '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(7, 2, 2, 12, '2026-04-29 05:12:00', '2026-04-29 05:12:00', 0, 'milk', '10', 'oz', NULL, 'huzaifa drank 10 oz of milk', NULL, '[]', '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(8, 2, 2, 12, '2026-04-29 05:12:00', '2026-04-29 05:12:00', 0, 'milk', '10', 'oz', NULL, 'huzaifa drank 10 oz of milk', NULL, '[]', '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(9, 2, 2, 12, '2026-05-11 06:35:00', '2026-05-11 06:35:00', 0, 'milk', '10', 'oz', NULL, 'huzaifa drank 10 oz of milk', NULL, '[\"uploads\\/cup-images\\/cup_6a016c8a164e22.54813633.jpg\"]', '2026-05-11 10:43:38', '2026-05-11 10:43:38'),
(10, 2, 2, 12, '2026-05-11 18:49:00', '2026-05-11 18:49:00', 0, 'milk', '10', 'oz', NULL, 'huzaifa drank 10 oz of milk', NULL, '[]', '2026-05-11 22:51:29', '2026-05-11 22:51:29');

-- --------------------------------------------------------

--
-- Table structure for table `cup_child`
--

DROP TABLE IF EXISTS `cup_child`;
CREATE TABLE IF NOT EXISTS `cup_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `cup_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cup_child_cup_id_child_id_unique` (`cup_id`,`child_id`),
  KEY `cup_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cup_child`
--

INSERT INTO `cup_child` (`id`, `cup_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 2, '2026-03-29 01:37:36', '2026-03-29 01:37:36'),
(2, 2, 2, '2026-04-19 19:02:26', '2026-04-19 19:02:26'),
(3, 3, 2, '2026-04-19 19:02:32', '2026-04-19 19:02:32'),
(4, 4, 2, '2026-04-19 19:02:33', '2026-04-19 19:02:33'),
(5, 5, 3, '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(6, 6, 3, '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(7, 7, 3, '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(8, 8, 3, '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(9, 9, 3, '2026-05-11 10:43:38', '2026-05-11 10:43:38'),
(10, 10, 3, '2026-05-11 22:51:29', '2026-05-11 22:51:29');

-- --------------------------------------------------------

--
-- Table structure for table `daily_schedules`
--

DROP TABLE IF EXISTS `daily_schedules`;
CREATE TABLE IF NOT EXISTS `daily_schedules` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `schedule_date` date NOT NULL,
  `share_token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ds_nursery_date_uniq` (`nursery_id`,`schedule_date`),
  UNIQUE KEY `ds_share_token_uniq` (`share_token`),
  KEY `ds_nursery_date_idx` (`nursery_id`,`schedule_date`)
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `daily_schedules`
--

INSERT INTO `daily_schedules` (`id`, `nursery_id`, `schedule_date`, `share_token`, `created_at`, `updated_at`) VALUES
(1, 2, '2026-03-27', NULL, '2026-03-27 12:06:06', '2026-03-27 12:06:06'),
(2, 3, '2026-03-27', NULL, '2026-03-27 16:35:55', '2026-03-27 16:35:55'),
(3, 3, '2026-03-29', NULL, '2026-03-29 01:20:59', '2026-03-29 01:20:59'),
(4, 2, '2026-03-29', NULL, '2026-03-29 01:46:23', '2026-03-29 01:46:23'),
(5, 2, '2026-03-30', NULL, '2026-03-30 12:30:45', '2026-03-30 12:30:45'),
(6, 3, '2026-03-31', NULL, '2026-03-31 04:24:39', '2026-03-31 04:24:39'),
(7, 2, '2026-03-31', NULL, '2026-03-31 11:24:14', '2026-03-31 11:24:14'),
(8, 3, '2026-04-01', NULL, '2026-04-01 15:24:41', '2026-04-01 15:24:41'),
(9, 2, '2026-04-02', NULL, '2026-04-02 11:04:42', '2026-04-02 11:04:42'),
(10, 3, '2026-04-05', NULL, '2026-04-05 04:43:19', '2026-04-05 04:43:19'),
(11, 4, '2026-04-10', NULL, '2026-04-10 15:23:17', '2026-04-10 15:23:17'),
(12, 3, '2026-04-13', NULL, '2026-04-13 14:30:49', '2026-04-13 14:30:49'),
(13, 3, '2026-04-16', NULL, '2026-04-16 17:16:59', '2026-04-16 17:16:59'),
(14, 3, '2026-04-17', NULL, '2026-04-17 14:11:48', '2026-04-17 14:11:48'),
(15, 3, '2026-04-20', NULL, '2026-04-20 13:56:56', '2026-04-20 13:56:56'),
(16, 3, '2026-04-21', NULL, '2026-04-21 00:05:56', '2026-04-21 00:05:56'),
(17, 2, '2026-04-21', NULL, '2026-04-21 17:11:51', '2026-04-21 17:11:51'),
(22, 2, '2026-04-29', NULL, '2026-04-29 15:11:20', '2026-04-29 15:11:20'),
(23, 3, '2026-04-29', NULL, '2026-04-29 18:48:33', '2026-04-29 18:48:33'),
(25, 3, '2026-05-01', NULL, '2026-05-01 14:46:56', '2026-05-01 14:46:56'),
(26, 3, '2026-05-05', NULL, '2026-05-05 00:46:52', '2026-05-05 00:46:52'),
(28, 2, '2026-05-05', NULL, '2026-05-05 17:48:06', '2026-05-05 17:48:06'),
(29, 3, '2026-05-06', NULL, '2026-05-06 16:09:39', '2026-05-06 16:09:39'),
(30, 2, '2026-05-06', NULL, '2026-05-06 16:30:05', '2026-05-06 16:30:05'),
(31, 2, '2026-05-11', NULL, '2026-05-11 20:09:34', '2026-05-11 20:09:34'),
(32, 18, '2026-05-12', NULL, '2026-05-12 15:39:55', '2026-05-12 15:39:55'),
(33, 3, '2026-05-12', NULL, '2026-05-12 16:19:09', '2026-05-12 16:19:09'),
(34, 3, '2026-05-17', NULL, '2026-05-17 18:47:08', '2026-05-17 18:47:08'),
(35, 18, '2026-05-20', NULL, '2026-05-20 00:05:31', '2026-05-20 00:05:31'),
(36, 18, '2026-05-26', NULL, '2026-05-26 15:55:32', '2026-05-26 15:55:32'),
(37, 18, '2026-05-27', NULL, '2026-05-27 03:19:04', '2026-05-27 03:19:04'),
(38, 3, '2026-05-27', NULL, '2026-05-27 17:32:39', '2026-05-27 17:32:39'),
(39, 3, '2026-05-28', NULL, '2026-05-28 15:12:39', '2026-05-28 15:12:39'),
(40, 18, '2026-05-29', NULL, '2026-05-29 04:37:06', '2026-05-29 04:37:06'),
(41, 18, '2026-06-03', NULL, '2026-06-03 16:53:25', '2026-06-03 16:53:25'),
(42, 20, '2026-06-04', NULL, '2026-06-04 14:10:28', '2026-06-04 14:10:28'),
(43, 18, '2026-06-07', NULL, '2026-06-07 05:52:37', '2026-06-07 05:52:37'),
(44, 18, '2026-06-01', NULL, '2026-06-07 06:04:06', '2026-06-07 06:04:06'),
(45, 18, '2026-06-09', NULL, '2026-06-07 06:28:22', '2026-06-07 06:28:22'),
(46, 18, '2026-06-08', NULL, '2026-06-07 06:29:13', '2026-06-07 06:29:13'),
(47, 18, '2026-06-02', NULL, '2026-06-07 06:29:17', '2026-06-07 06:29:17'),
(48, 18, '2026-06-10', NULL, '2026-06-07 06:32:41', '2026-06-07 06:32:41'),
(49, 21, '2026-06-07', NULL, '2026-06-07 14:38:02', '2026-06-07 14:38:02'),
(50, 3, '2026-06-07', NULL, '2026-06-07 18:21:25', '2026-06-07 18:21:25'),
(51, 3, '2026-06-09', NULL, '2026-06-09 16:05:02', '2026-06-09 16:05:02'),
(52, 18, '2026-06-11', NULL, '2026-06-11 01:54:32', '2026-06-11 01:54:32'),
(53, 3, '2026-06-15', NULL, '2026-06-15 02:56:32', '2026-06-15 02:56:32'),
(54, 18, '2026-06-15', NULL, '2026-06-15 18:02:42', '2026-06-15 18:02:42'),
(55, 18, '2026-06-16', NULL, '2026-06-16 18:30:04', '2026-06-16 18:30:04'),
(56, 3, '2026-06-22', NULL, '2026-06-22 15:16:16', '2026-06-22 15:16:16'),
(57, 18, '2026-06-22', NULL, '2026-06-22 17:32:37', '2026-06-22 17:32:37'),
(58, 18, '2026-07-06', NULL, '2026-07-06 18:57:05', '2026-07-06 18:57:05'),
(59, 18, '2026-07-09', NULL, '2026-07-09 15:55:44', '2026-07-09 15:55:44'),
(60, 18, '2026-07-13', NULL, '2026-07-13 16:25:14', '2026-07-13 16:25:14'),
(61, 18, '2026-07-14', NULL, '2026-07-14 14:40:36', '2026-07-14 14:40:36'),
(62, 18, '2026-07-16', NULL, '2026-07-16 16:07:02', '2026-07-16 16:07:02');

-- --------------------------------------------------------

--
-- Table structure for table `daily_schedule_slots`
--

DROP TABLE IF EXISTS `daily_schedule_slots`;
CREATE TABLE IF NOT EXISTS `daily_schedule_slots` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `daily_schedule_id` bigint UNSIGNED NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dss_schedule_sort_idx` (`nursery_id`,`daily_schedule_id`,`sort_order`),
  KEY `dss_schedule_fk` (`daily_schedule_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `daily_schedule_slots`
--

INSERT INTO `daily_schedule_slots` (`id`, `nursery_id`, `daily_schedule_id`, `start_time`, `end_time`, `title`, `notes`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 2, 1, '12:06:00', '14:06:00', 'Breakfast', 'test', 1, '2026-03-27 12:06:20', '2026-03-27 12:06:20'),
(2, 3, 2, '11:39:00', '15:43:00', 'ggtrg', NULL, 1, '2026-03-27 16:39:47', '2026-03-27 16:39:47'),
(3, 3, 16, '21:06:00', '21:09:00', 'breakfirst', NULL, 1, '2026-04-21 00:06:33', '2026-04-21 00:06:33'),
(4, 3, 16, '00:06:00', '01:11:00', 'launch', NULL, 2, '2026-04-21 00:06:55', '2026-04-21 00:06:55'),
(8, 3, 33, '12:00:00', '12:30:00', 'breakfirst', 'marelis food', 1, '2026-05-12 16:19:42', '2026-05-12 16:19:42'),
(9, 3, 33, '13:00:00', '13:32:00', 'launch', 'marilus fpodd', 2, '2026-05-12 16:20:50', '2026-05-12 16:20:50'),
(10, 18, 37, '12:19:00', '14:19:00', 'Breakfast 🥞', 'Cereal', 1, '2026-05-27 03:20:07', '2026-05-27 03:20:07'),
(11, 18, 43, '10:25:00', '11:25:00', 'Breakfast', 'Give cereal', 1, '2026-06-07 06:26:39', '2026-06-07 06:26:39'),
(12, 18, 43, '11:27:00', '12:27:00', 'Breakfast', 'Cereal', 2, '2026-06-07 06:28:01', '2026-06-07 06:28:01');

-- --------------------------------------------------------

--
-- Table structure for table `daily_schedule_slot_user`
--

DROP TABLE IF EXISTS `daily_schedule_slot_user`;
CREATE TABLE IF NOT EXISTS `daily_schedule_slot_user` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `daily_schedule_slot_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dssu_slot_user_uniq` (`daily_schedule_slot_id`,`user_id`),
  KEY `dssu_user_fk` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `daily_schedule_slot_user`
--

INSERT INTO `daily_schedule_slot_user` (`id`, `daily_schedule_slot_id`, `user_id`, `created_at`, `updated_at`) VALUES
(1, 1, 12, '2026-03-27 12:06:20', '2026-03-27 12:06:20'),
(2, 3, 14, '2026-04-21 00:06:33', '2026-04-21 00:06:33'),
(3, 4, 14, '2026-04-21 00:06:55', '2026-04-21 00:06:55'),
(4, 8, 14, '2026-05-12 16:19:42', '2026-05-12 16:19:42'),
(5, 9, 14, '2026-05-12 16:20:50', '2026-05-12 16:20:50'),
(6, 10, 38, '2026-05-27 03:20:07', '2026-05-27 03:20:07'),
(7, 11, 41, '2026-06-07 06:26:39', '2026-06-07 06:26:39'),
(8, 12, 40, '2026-06-07 06:28:01', '2026-06-07 06:28:01');

-- --------------------------------------------------------

--
-- Table structure for table `device_tokens`
--

DROP TABLE IF EXISTS `device_tokens`;
CREATE TABLE IF NOT EXISTS `device_tokens` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `token` varchar(512) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `platform` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `device_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_tokens_token_hash_unique` (`token_hash`),
  KEY `device_tokens_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `diapers`
--

DROP TABLE IF EXISTS `diapers`;
CREATE TABLE IF NOT EXISTS `diapers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `changed_at` datetime DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `open_air_accident` tinyint(1) NOT NULL DEFAULT '0',
  `diaper_cream` tinyint(1) NOT NULL DEFAULT '0',
  `diaper_leak` tinyint(1) NOT NULL DEFAULT '0',
  `quantity` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stool_consistency` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stool_color` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `diapers_nursery_id_foreign` (`nursery_id`),
  KEY `diapers_room_id_foreign` (`room_id`),
  KEY `diapers_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `diapers`
--

INSERT INTO `diapers` (`id`, `nursery_id`, `room_id`, `user_id`, `changed_at`, `type`, `open_air_accident`, `diaper_cream`, `diaper_leak`, `quantity`, `stool_consistency`, `stool_color`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, NULL, 'bm', 0, 0, 1, 'small', 'firm', 'brown', 'Eliezer Marelus had a BM diaper', NULL, '[]', '2026-04-13 15:33:26', '2026-04-13 15:33:26'),
(2, 3, 3, 14, NULL, 'bm', 0, 0, 1, 'small', 'firm', 'brown', 'Eliezer Marelus had a BM diaper', NULL, '[\"uploads\\/diaper-images\\/diaper_69dcc67b42ff43.13810642.png\"]', '2026-04-13 15:33:31', '2026-04-13 15:33:31'),
(3, 3, 3, 14, NULL, 'bm', 1, 0, 0, 'small', 'soft', 'yellow', 'Eliezer Marelus had a BM diaper', 'rhyctcj7yvjytvjyu', '[\"uploads\\/diaper-images\\/diaper_69e0c51abe4df2.05495778.gif\"]', '2026-04-16 16:16:42', '2026-04-16 16:16:42'),
(4, 3, 3, 14, NULL, 'bm_wet', 1, 1, 0, 'small', 'soft', 'yellow', 'yanki chreiber had a BM and wet diaper', 'he is good', '[\"uploads\\/diaper-images\\/diaper_69e0c5bd2eea39.47558287.gif\"]', '2026-04-16 16:19:25', '2026-04-16 16:19:25'),
(5, 3, 3, 14, NULL, 'bm', 1, 0, 0, 'small', 'soft', 'yellow', 'Eliezer Marelus had a BM diaper', NULL, '[]', '2026-04-19 19:01:53', '2026-04-19 19:01:53'),
(6, 3, 3, 14, '2026-04-21 17:17:00', 'wet', 0, 0, 0, 'small', NULL, NULL, 'Eliezer Marelus had a wet diaper', NULL, '[]', '2026-04-21 17:21:36', '2026-04-21 17:21:36'),
(7, 3, 3, 14, '2026-04-22 17:30:00', 'wet', 0, 0, 0, 'medium', NULL, NULL, 'yanki chreiber had a wet diaper', NULL, '[]', '2026-04-22 21:37:11', '2026-04-22 21:37:11'),
(8, 3, 3, 14, '2026-04-23 09:20:00', 'bm', 1, 0, 0, 'small', 'firm', 'brown', 'Eliezer Marelus had a BM diaper', NULL, '[]', '2026-04-23 13:20:53', '2026-04-23 13:20:53'),
(10, 3, 3, 14, '2026-04-24 09:49:00', 'bm_wet', 1, 0, 0, 'small', 'soft', 'yellow', 'Eliezer Marelus had a BM and wet diaper', 'very good', '[]', '2026-04-24 13:50:17', '2026-04-24 13:50:17'),
(12, 3, 3, 14, '2026-04-28 10:27:00', 'bm_wet', 0, 0, 0, NULL, NULL, NULL, 'axWQEVG had a BM and wet diaper', NULL, '[]', '2026-04-28 14:27:46', '2026-04-28 14:27:46'),
(14, 2, 2, 12, '2026-05-11 06:19:00', 'bm', 0, 0, 0, NULL, NULL, NULL, 'huzaifa had a BM diaper', NULL, '[\"uploads\\/diaper-images\\/diaper_6a0167300a1146.49574080.jpeg\"]', '2026-05-11 10:20:48', '2026-05-11 10:20:48'),
(15, 3, 3, 14, '2026-05-11 16:18:00', 'bm', 0, 0, 0, 'small', 'soft', 'yellow', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber had a BM diaper', NULL, '[\"uploads\\/diaper-images\\/diaper_6a01f387905dd0.20697474.jpeg\"]', '2026-05-11 20:19:35', '2026-05-11 20:19:35'),
(17, 3, 3, 14, '2026-05-18 10:47:00', 'bm', 1, 0, 0, NULL, NULL, NULL, 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber had a BM diaper', NULL, '[\"uploads\\/diaper-images\\/diaper_6a0ae4a5d0c827.12677001.png\",\"uploads\\/diaper-images\\/diaper_6a0ae4a5d0e651.91557299.png\"]', '2026-05-18 15:06:29', '2026-05-18 15:06:29'),
(18, 18, 17, 35, '2026-05-26 23:31:00', 'bm_wet', 0, 1, 0, 'small', 'soft', 'yellow', 'geli had a BM and wet diaper', NULL, '[]', '2026-05-27 03:38:32', '2026-05-27 03:38:32'),
(19, 3, 3, 14, '2026-07-09 11:53:38', NULL, 0, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, '2026-07-09 15:53:48', '2026-07-09 15:53:48'),
(20, 18, 18, 35, '2026-09-24 12:00:00', 'bm', 0, 0, 0, NULL, NULL, NULL, 'Esty Hertz had a BM diaper', NULL, '[]', '2026-09-24 16:01:09', '2026-09-24 16:01:09');

-- --------------------------------------------------------

--
-- Table structure for table `diaper_child`
--

DROP TABLE IF EXISTS `diaper_child`;
CREATE TABLE IF NOT EXISTS `diaper_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `diaper_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `diaper_child_diaper_id_foreign` (`diaper_id`),
  KEY `diaper_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `diaper_child`
--

INSERT INTO `diaper_child` (`id`, `diaper_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 2, '2026-04-13 15:33:26', '2026-04-13 15:33:26'),
(2, 2, 2, '2026-04-13 15:33:31', '2026-04-13 15:33:31'),
(3, 3, 2, '2026-04-16 16:16:42', '2026-04-16 16:16:42'),
(4, 4, 4, '2026-04-16 16:19:25', '2026-04-16 16:19:25'),
(5, 5, 2, '2026-04-19 19:01:53', '2026-04-19 19:01:53'),
(6, 6, 2, '2026-04-21 17:21:36', '2026-04-21 17:21:36'),
(7, 7, 4, '2026-04-22 21:37:11', '2026-04-22 21:37:11'),
(8, 8, 2, '2026-04-23 13:20:53', '2026-04-23 13:20:53'),
(10, 10, 2, '2026-04-24 13:50:17', '2026-04-24 13:50:17'),
(12, 12, 13, '2026-04-28 14:27:46', '2026-04-28 14:27:46'),
(14, 14, 3, '2026-05-11 10:20:48', '2026-05-11 10:20:48'),
(15, 15, 1, '2026-05-11 20:19:35', '2026-05-11 20:19:35'),
(16, 15, 2, '2026-05-11 20:19:35', '2026-05-11 20:19:35'),
(17, 15, 4, '2026-05-11 20:19:35', '2026-05-11 20:19:35'),
(18, 15, 13, '2026-05-11 20:19:35', '2026-05-11 20:19:35'),
(20, 17, 1, '2026-05-18 15:06:29', '2026-05-18 15:06:29'),
(21, 17, 2, '2026-05-18 15:06:29', '2026-05-18 15:06:29'),
(22, 17, 4, '2026-05-18 15:06:29', '2026-05-18 15:06:29'),
(23, 17, 13, '2026-05-18 15:06:29', '2026-05-18 15:06:29'),
(24, 18, 14, '2026-05-27 03:38:32', '2026-05-27 03:38:32'),
(25, 19, 4, '2026-07-09 15:53:48', '2026-07-09 15:53:48'),
(26, 20, 18, '2026-09-24 16:01:09', '2026-09-24 16:01:09');

-- --------------------------------------------------------

--
-- Table structure for table `diaries`
--

DROP TABLE IF EXISTS `diaries`;
CREATE TABLE IF NOT EXISTS `diaries` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `entry_at` datetime DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `add_to_portfolio` tinyint(1) NOT NULL DEFAULT '0',
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `diaries_nursery_id_foreign` (`nursery_id`),
  KEY `diaries_room_id_foreign` (`room_id`),
  KEY `diaries_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `diaries`
--

INSERT INTO `diaries` (`id`, `nursery_id`, `room_id`, `user_id`, `entry_at`, `title`, `notes`, `add_to_portfolio`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 12, NULL, 'test', 'test', 0, '[]', '2026-03-29 01:47:03', '2026-03-29 01:47:03'),
(3, 2, 2, 12, '2026-05-11 06:19:00', NULL, NULL, 0, '[\"uploads\\/diary-images\\/diary_6a0167894c1190.88609749.png\"]', '2026-05-11 10:22:17', '2026-05-11 10:22:17'),
(4, 2, 2, 12, '2026-05-11 06:22:00', NULL, NULL, 0, '[\"uploads\\/diary-images\\/diary_6a0167a8e570e9.35210687.jpg\"]', '2026-05-11 10:22:48', '2026-05-11 10:22:48'),
(5, 18, 17, 35, '2026-05-12 11:54:00', NULL, 'ate nicely breakfast', 1, '[]', '2026-05-12 15:55:02', '2026-05-12 15:55:02'),
(7, 18, 17, 35, '2026-05-26 23:31:00', NULL, NULL, 1, '[\"uploads\\/diary-images\\/diary_6a162146180b10.83418492.jpg\"]', '2026-05-27 03:40:06', '2026-05-27 03:40:06'),
(8, 18, 17, 35, '2026-06-07 02:11:00', NULL, 'Very nice play', 1, '[]', '2026-06-07 06:13:23', '2026-06-07 06:13:23'),
(9, 18, 17, 35, '2026-06-07 02:14:00', 'Went shopping', NULL, 0, '[\"uploads\\/diary-images\\/diary_6a24c818093669.41759537.jpg\"]', '2026-06-07 06:23:36', '2026-06-07 06:23:36'),
(10, 3, 3, 14, '2026-07-09 13:06:31', 'parent', 'DJ', 0, NULL, '2026-07-09 17:06:44', '2026-07-09 17:06:44');

-- --------------------------------------------------------

--
-- Table structure for table `diary_child`
--

DROP TABLE IF EXISTS `diary_child`;
CREATE TABLE IF NOT EXISTS `diary_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `diary_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `diary_child_diary_id_child_id_unique` (`diary_id`,`child_id`),
  KEY `diary_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `diary_child`
--

INSERT INTO `diary_child` (`id`, `diary_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 3, '2026-03-29 01:47:03', '2026-03-29 01:47:03'),
(3, 3, 3, '2026-05-11 10:22:17', '2026-05-11 10:22:17'),
(4, 4, 3, '2026-05-11 10:22:48', '2026-05-11 10:22:48'),
(5, 5, 14, '2026-05-12 15:55:03', '2026-05-12 15:55:03'),
(7, 7, 14, '2026-05-27 03:40:06', '2026-05-27 03:40:06'),
(8, 8, 14, '2026-06-07 06:13:23', '2026-06-07 06:13:23'),
(9, 9, 14, '2026-06-07 06:23:36', '2026-06-07 06:23:36'),
(10, 10, 13, '2026-07-09 17:06:44', '2026-07-09 17:06:44');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_visits`
--

DROP TABLE IF EXISTS `doctor_visits`;
CREATE TABLE IF NOT EXISTS `doctor_visits` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `doctor` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reaction` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `doctor_visits_nursery_id_foreign` (`nursery_id`),
  KEY `doctor_visits_room_id_foreign` (`room_id`),
  KEY `doctor_visits_user_id_foreign` (`user_id`)
) ;

-- --------------------------------------------------------

--
-- Table structure for table `doctor_visit_child`
--

DROP TABLE IF EXISTS `doctor_visit_child`;
CREATE TABLE IF NOT EXISTS `doctor_visit_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `doctor_visit_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `doctor_visit_child_doctor_visit_id_child_id_unique` (`doctor_visit_id`,`child_id`),
  KEY `doctor_visit_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

DROP TABLE IF EXISTS `documents`;
CREATE TABLE IF NOT EXISTS `documents` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `documents_nursery_id_foreign` (`nursery_id`),
  KEY `documents_room_id_foreign` (`room_id`),
  KEY `documents_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `document_child`
--

DROP TABLE IF EXISTS `document_child`;
CREATE TABLE IF NOT EXISTS `document_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `document_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `document_child_document_id_child_id_unique` (`document_id`,`child_id`),
  KEY `document_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fire_drills`
--

DROP TABLE IF EXISTS `fire_drills`;
CREATE TABLE IF NOT EXISTS `fire_drills` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `recorded_by` bigint UNSIGNED DEFAULT NULL,
  `drill_date` date NOT NULL,
  `drill_time` time DEFAULT NULL,
  `evacuation_seconds` int UNSIGNED DEFAULT NULL,
  `staff_count` int UNSIGNED NOT NULL DEFAULT '0',
  `child_count` int UNSIGNED NOT NULL DEFAULT '0',
  `assembly_point` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `all_children_accounted_for` tinyint(1) DEFAULT NULL,
  `alarm_warning_given` tinyint(1) DEFAULT NULL,
  `exit_route_clear` tinyint(1) DEFAULT NULL,
  `assembly_point_reached` tinyint(1) DEFAULT NULL,
  `had_problems` tinyint(1) DEFAULT NULL,
  `action_needed` text COLLATE utf8mb4_unicode_ci,
  `completed_by_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `comments` text COLLATE utf8mb4_unicode_ci,
  `details` text COLLATE utf8mb4_unicode_ci,
  `outcome` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `next_due_on` date DEFAULT NULL,
  `action_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_required',
  `action_due_on` date DEFAULT NULL,
  `action_completed_at` timestamp NULL DEFAULT NULL,
  `action_completed_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fire_drills_recorded_by_foreign` (`recorded_by`),
  KEY `fire_drills_nursery_id_drill_date_index` (`nursery_id`,`drill_date`),
  KEY `fire_drill_action_completed_by_fk` (`action_completed_by`),
  KEY `fire_drill_action_lookup_idx` (`nursery_id`,`action_status`,`action_due_on`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fire_evacuation_map_versions`
--

DROP TABLE IF EXISTS `fire_evacuation_map_versions`;
CREATE TABLE IF NOT EXISTS `fire_evacuation_map_versions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_by` bigint UNSIGNED DEFAULT NULL,
  `version` int UNSIGNED NOT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT '1',
  `map_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `original_filename` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `review_date` date DEFAULT NULL,
  `next_review_date` date DEFAULT NULL,
  `review_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fire_map_nursery_version_unique` (`nursery_id`,`version`),
  KEY `fire_evacuation_map_versions_uploaded_by_foreign` (`uploaded_by`),
  KEY `fire_evacuation_map_versions_reviewed_by_foreign` (`reviewed_by`),
  KEY `fire_map_current_lookup_idx` (`nursery_id`,`is_current`),
  KEY `fire_map_review_lookup_idx` (`nursery_id`,`next_review_date`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fire_plans`
--

DROP TABLE IF EXISTS `fire_plans`;
CREATE TABLE IF NOT EXISTS `fire_plans` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Fire and Emergency Evacuation Plan',
  `assembly_point` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instructions` longtext COLLATE utf8mb4_unicode_ci,
  `staff_responsibilities` longtext COLLATE utf8mb4_unicode_ci,
  `risk_notes` longtext COLLATE utf8mb4_unicode_ci,
  `map_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fire_plans_nursery_id_unique` (`nursery_id`),
  KEY `fire_plans_updated_by_foreign` (`updated_by`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fire_plans`
--

INSERT INTO `fire_plans` (`id`, `nursery_id`, `updated_by`, `title`, `assembly_point`, `emergency_contact`, `instructions`, `staff_responsibilities`, `risk_notes`, `map_path`, `created_at`, `updated_at`) VALUES
(1, 3, 14, 'Fire and Emergency Evacuation Plan', NULL, NULL, 'Raise the alarm and prioritise the safe evacuation of all children. Use the nearest safe, clearly signed exit and move directly to the site-specific assembly point. Take the attendance register and confirm that every child, staff member and visitor is accounted for. Call the fire and rescue service once everyone is safely outside, contact parents where required, and do not re-enter until authorised.', 'Keep door keys and a working mobile phone readily accessible. Each practitioner evacuates their allocated key children and supports anyone who needs special assistance. The designated person takes the register, checks headcounts at the assembly point and reports the result to the person in charge.', 'Test smoke alarms regularly, keep all fire exits and evacuation routes clear, review the escape route after any site or layout change, practise fire drills with the children, and retain a written record of every drill and follow-up action.', NULL, '2026-09-03 14:51:51', '2026-09-03 14:51:51'),
(2, 18, 35, 'Fire and Emergency Evacuation Plan', NULL, NULL, 'Raise the alarm and prioritise the safe evacuation of all children. Use the nearest safe, clearly signed exit and move directly to the site-specific assembly point. Take the attendance register and confirm that every child, staff member and visitor is accounted for. Call the fire and rescue service once everyone is safely outside, contact parents where required, and do not re-enter until authorised.', 'Keep door keys and a working mobile phone readily accessible. Each practitioner evacuates their allocated key children and supports anyone who needs special assistance. The designated person takes the register, checks headcounts at the assembly point and reports the result to the person in charge.', 'Test smoke alarms regularly, keep all fire exits and evacuation routes clear, review the escape route after any site or layout change, practise fire drills with the children, and retain a written record of every drill and follow-up action.', NULL, '2026-09-08 18:52:06', '2026-09-08 18:52:06'),
(3, 2, 12, 'Fire and Emergency Evacuation Plan', NULL, NULL, 'Raise the alarm and prioritise the safe evacuation of all children. Use the nearest safe, clearly signed exit and move directly to the site-specific assembly point. Take the attendance register and confirm that every child, staff member and visitor is accounted for. Call the fire and rescue service once everyone is safely outside, contact parents where required, and do not re-enter until authorised.', 'Keep door keys and a working mobile phone readily accessible. Each practitioner evacuates their allocated key children and supports anyone who needs special assistance. The designated person takes the register, checks headcounts at the assembly point and reports the result to the person in charge.', 'Test smoke alarms regularly, keep all fire exits and evacuation routes clear, review the escape route after any site or layout change, practise fire drills with the children, and retain a written record of every drill and follow-up action.', NULL, '2026-09-25 14:24:54', '2026-09-25 14:24:54');

-- --------------------------------------------------------

--
-- Table structure for table `fire_risk_assessments`
--

DROP TABLE IF EXISTS `fire_risk_assessments`;
CREATE TABLE IF NOT EXISTS `fire_risk_assessments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `completed_by` bigint UNSIGNED DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Fire Plan Risk Assessment',
  `assessment_date` date NOT NULL,
  `next_review_date` date DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fire_risk_assessments_completed_by_foreign` (`completed_by`),
  KEY `fire_risk_nursery_date_idx` (`nursery_id`,`assessment_date`),
  KEY `fire_risk_review_lookup_idx` (`nursery_id`,`next_review_date`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fire_risk_assessment_items`
--

DROP TABLE IF EXISTS `fire_risk_assessment_items`;
CREATE TABLE IF NOT EXISTS `fire_risk_assessment_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `fire_risk_assessment_id` bigint UNSIGNED NOT NULL,
  `position` int UNSIGNED NOT NULL,
  `hazard` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `risk` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `control_measure` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `review_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fire_risk_item_position_unique` (`fire_risk_assessment_id`,`position`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `head_sizes`
--

DROP TABLE IF EXISTS `head_sizes`;
CREATE TABLE IF NOT EXISTS `head_sizes` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `head_sizes_nursery_id_foreign` (`nursery_id`),
  KEY `head_sizes_room_id_foreign` (`room_id`),
  KEY `head_sizes_user_id_foreign` (`user_id`)
) ;

-- --------------------------------------------------------

--
-- Table structure for table `head_size_child`
--

DROP TABLE IF EXISTS `head_size_child`;
CREATE TABLE IF NOT EXISTS `head_size_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `head_size_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `head_size_child_head_size_id_child_id_unique` (`head_size_id`,`child_id`),
  KEY `head_size_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `healths`
--

DROP TABLE IF EXISTS `healths`;
CREATE TABLE IF NOT EXISTS `healths` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `health_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `staff_only` tinyint(1) NOT NULL DEFAULT '0',
  `private_notes` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `healths_nursery_id_foreign` (`nursery_id`),
  KEY `healths_room_id_foreign` (`room_id`),
  KEY `healths_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `healths`
--

INSERT INTO `healths` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `health_type`, `note`, `extra_note`, `staff_only`, `private_notes`, `image_paths`, `created_at`, `updated_at`) VALUES
(2, 2, 2, 12, '2026-05-11 18:53:00', 'coughing', 'saif is coughing', NULL, 0, NULL, '[]', '2026-05-11 22:53:28', '2026-05-11 22:53:28'),
(4, 18, 17, 35, '2026-06-07 02:14:00', 'vomit,fever', 'geli: Vomit, Fever', NULL, 0, NULL, '[]', '2026-06-07 06:17:21', '2026-06-07 06:17:21'),
(5, 18, 17, 35, '2026-06-07 02:17:00', 'scratching', 'geli: Scratching', NULL, 1, 'Maybe lice', '[]', '2026-06-07 06:20:22', '2026-06-07 06:20:22'),
(6, 3, 3, 14, '2026-06-14 23:03:00', 'stuffy_nose', 'Eliezer Marelus, moishi marelus, yanki chreiber, yossi khane: Stuffy nose', NULL, 0, NULL, '[]', '2026-06-15 03:06:15', '2026-06-15 03:06:15');

-- --------------------------------------------------------

--
-- Table structure for table `health_child`
--

DROP TABLE IF EXISTS `health_child`;
CREATE TABLE IF NOT EXISTS `health_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `health_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `health_child_health_id_child_id_unique` (`health_id`,`child_id`),
  KEY `health_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `health_child`
--

INSERT INTO `health_child` (`id`, `health_id`, `child_id`, `created_at`, `updated_at`) VALUES
(2, 2, 5, '2026-05-11 22:53:28', '2026-05-11 22:53:28'),
(4, 4, 14, '2026-06-07 06:17:21', '2026-06-07 06:17:21'),
(5, 5, 14, '2026-06-07 06:20:22', '2026-06-07 06:20:22'),
(6, 6, 1, '2026-06-15 03:06:15', '2026-06-15 03:06:15'),
(7, 6, 2, '2026-06-15 03:06:15', '2026-06-15 03:06:15'),
(8, 6, 4, '2026-06-15 03:06:15', '2026-06-15 03:06:15'),
(9, 6, 13, '2026-06-15 03:06:15', '2026-06-15 03:06:15');

-- --------------------------------------------------------

--
-- Table structure for table `heights`
--

DROP TABLE IF EXISTS `heights`;
CREATE TABLE IF NOT EXISTS `heights` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `heights_nursery_id_foreign` (`nursery_id`),
  KEY `heights_room_id_foreign` (`room_id`),
  KEY `heights_user_id_foreign` (`user_id`)
) ;

-- --------------------------------------------------------

--
-- Table structure for table `height_child`
--

DROP TABLE IF EXISTS `height_child`;
CREATE TABLE IF NOT EXISTS `height_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `height_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `height_child_height_id_child_id_unique` (`height_id`,`child_id`),
  KEY `height_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `home_customizations`
--

DROP TABLE IF EXISTS `home_customizations`;
CREATE TABLE IF NOT EXISTS `home_customizations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `enabled_actions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `action_order` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `home_customizations_user_id_room_id_unique` (`user_id`,`room_id`),
  KEY `home_customizations_nursery_id_foreign` (`nursery_id`),
  KEY `home_customizations_room_id_foreign` (`room_id`)
) ;

--
-- Dumping data for table `home_customizations`
--

INSERT INTO `home_customizations` (`id`, `nursery_id`, `room_id`, `user_id`, `enabled_actions`, `action_order`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 12, '[\"message\",\"bottle\",\"diaper\",\"sleep\",\"activity\",\"photo\",\"diary\",\"solid\",\"potty\",\"cup\",\"mood\",\"milestone\",\"document\",\"incident_report\",\"need\",\"behavior\",\"observation\",\"name_to_face\",\"nursing\",\"pumping\",\"bath\",\"vaccine\",\"medicine\",\"medicine_reminder\",\"health\",\"temperature\",\"doctor_visit\",\"height\",\"weight\",\"head_size\",\"teething\"]', '[\"message\",\"bottle\",\"diaper\",\"sleep\",\"activity\",\"photo\",\"diary\",\"solid\",\"potty\",\"cup\",\"mood\",\"milestone\",\"document\",\"incident_report\",\"need\",\"behavior\",\"observation\",\"name_to_face\",\"nursing\",\"pumping\",\"bath\",\"vaccine\",\"medicine\",\"medicine_reminder\",\"health\",\"temperature\",\"doctor_visit\",\"height\",\"weight\",\"head_size\",\"teething\"]', '2026-03-27 16:55:45', '2026-06-02 12:18:11'),
(2, 3, 3, 14, '[\"sign\",\"message\",\"bottle\",\"diaper\",\"sleep\",\"activity\",\"photo\",\"diary\",\"solid\"]', '[\"sign\",\"message\",\"bottle\",\"diaper\",\"sleep\",\"activity\",\"photo\",\"diary\",\"solid\"]', '2026-04-21 00:08:20', '2026-07-02 17:47:50'),
(8, 18, 18, 35, '[]', '[]', '2026-05-20 00:35:17', '2026-07-13 17:13:40'),
(9, 18, 17, 35, '[\"sign\",\"message\",\"bottle\",\"diaper\",\"sleep\",\"activity\",\"photo\",\"diary\",\"solid\",\"potty\",\"cup\",\"mood\",\"milestone\",\"document\",\"incident_report\",\"need\",\"behavior\",\"observation\",\"name_to_face\",\"nursing\",\"pumping\",\"bath\",\"vaccine\",\"medicine\",\"medicine_reminder\",\"health\",\"temperature\",\"doctor_visit\",\"height\",\"weight\",\"head_size\",\"teething\"]', '[\"sign\",\"message\",\"bottle\",\"diaper\",\"sleep\",\"activity\",\"photo\",\"diary\",\"solid\",\"potty\",\"cup\",\"mood\",\"milestone\",\"document\",\"incident_report\",\"need\",\"behavior\",\"observation\",\"name_to_face\",\"nursing\",\"pumping\",\"bath\",\"vaccine\",\"medicine\",\"medicine_reminder\",\"health\",\"temperature\",\"doctor_visit\",\"height\",\"weight\",\"head_size\",\"teething\"]', '2026-05-20 00:35:17', '2026-05-26 16:13:47'),
(10, 3, 8, 14, '[\"sign\",\"message\",\"bottle\"]', '[\"sign\",\"message\",\"bottle\"]', '2026-05-28 19:02:56', '2026-06-07 18:19:16');

-- --------------------------------------------------------

--
-- Table structure for table `incident_reports`
--

DROP TABLE IF EXISTS `incident_reports`;
CREATE TABLE IF NOT EXISTS `incident_reports` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `record_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'incident',
  `duration_minutes` int NOT NULL DEFAULT '0',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `place_occurred` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `how_occurred` text COLLATE utf8mb4_unicode_ci,
  `injury_description` text COLLATE utf8mb4_unicode_ci,
  `form_actions_taken` text COLLATE utf8mb4_unicode_ci,
  `witness_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parents_notified_at` datetime DEFAULT NULL,
  `parent_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `practitioner_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body_front_notes` text COLLATE utf8mb4_unicode_ci,
  `body_back_notes` text COLLATE utf8mb4_unicode_ci,
  `form_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `staff_only` tinyint(1) NOT NULL DEFAULT '0',
  `private_notes` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `closed_at` datetime DEFAULT NULL,
  `closed_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `incident_reports_nursery_id_foreign` (`nursery_id`),
  KEY `incident_reports_room_id_foreign` (`room_id`),
  KEY `incident_reports_user_id_foreign` (`user_id`),
  KEY `incident_reports_closed_by_foreign` (`closed_by`)
) ;

--
-- Dumping data for table `incident_reports`
--

INSERT INTO `incident_reports` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `record_type`, `duration_minutes`, `title`, `notes`, `place_occurred`, `how_occurred`, `injury_description`, `form_actions_taken`, `witness_signature`, `parents_notified_at`, `parent_signature`, `practitioner_signature`, `body_front_notes`, `body_back_notes`, `form_status`, `staff_only`, `private_notes`, `image_paths`, `status`, `closed_at`, `closed_by`, `created_at`, `updated_at`) VALUES
(1, 2, 2, 12, NULL, 'incident', 0, 'New Incident', 'child fell down from bed', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '[]', 'open', NULL, NULL, '2026-03-31 12:01:59', '2026-03-31 12:01:59'),
(4, 18, 17, 35, '2026-05-26 23:31:00', 'incident', 0, 'Fell', 'Got bruise', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '[\"uploads\\/incident-images\\/incident_6a16205080bad7.94863133.jpg\"]', 'open', NULL, NULL, '2026-05-27 03:36:00', '2026-05-27 03:36:00'),
(5, 18, 17, 35, '2026-06-07 02:14:00', 'incident', 0, 'GG', 'GG', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '[]', 'open', NULL, NULL, '2026-06-07 06:24:35', '2026-06-07 06:24:35'),
(6, 3, 3, 14, '2026-07-13 18:09:00', 'incident', 0, NULL, 'fukhj', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '[]', 'open', NULL, NULL, '2026-07-13 22:12:13', '2026-07-13 22:12:13'),
(7, 3, 3, 14, '2026-09-23 21:30:00', 'incident', 0, NULL, 'lowdkwd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '[]', 'open', NULL, NULL, '2026-09-24 01:31:56', '2026-09-24 01:31:56'),
(8, 2, 2, 12, '2026-09-24 10:15:00', 'incident', 0, 'sss', 'as', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, '[]', 'closed', '2026-09-24 14:38:06', 12, '2026-09-24 14:16:05', '2026-09-24 14:38:06'),
(9, 3, 3, 14, '2026-10-11 20:54:54', 'incident', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, 'open', NULL, NULL, '2026-10-12 00:54:59', '2026-10-12 00:54:59');

-- --------------------------------------------------------

--
-- Table structure for table `incident_report_child`
--

DROP TABLE IF EXISTS `incident_report_child`;
CREATE TABLE IF NOT EXISTS `incident_report_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `incident_report_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `incident_report_child_incident_report_id_child_id_unique` (`incident_report_id`,`child_id`),
  KEY `incident_report_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incident_report_child`
--

INSERT INTO `incident_report_child` (`id`, `incident_report_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 3, NULL, NULL),
(4, 4, 14, NULL, NULL),
(5, 5, 14, NULL, NULL),
(6, 6, 13, NULL, NULL),
(7, 7, 4, NULL, NULL),
(8, 8, 3, NULL, NULL),
(9, 9, 2, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `label_customizations`
--

DROP TABLE IF EXISTS `label_customizations`;
CREATE TABLE IF NOT EXISTS `label_customizations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `action_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `labels` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `label_customizations_unique` (`nursery_id`,`room_id`,`action_key`),
  KEY `label_customizations_nursery_id_room_id_index` (`nursery_id`,`room_id`)
) ;

--
-- Dumping data for table `label_customizations`
--

INSERT INTO `label_customizations` (`id`, `nursery_id`, `room_id`, `action_key`, `title`, `labels`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 'behavior', 'Behavior', '[{\"title\":\"Uh-oh!\",\"color\":\"#ef4444\"},{\"title\":\"Warning\",\"color\":\"#f97316\"},{\"title\":\"Good\",\"color\":\"#22c55e\"},{\"title\":\"Excellent\",\"color\":\"#7c3aed\"}]', '2026-03-27 16:38:48', '2026-03-27 16:38:48'),
(2, 18, 17, 'bottle', 'Bottle', '[\"Milk\",\"Formula\",\"Water\",\"Juice\"]', '2026-05-12 15:51:08', '2026-05-12 15:51:08'),
(3, 18, 17, 'activity', 'Activity', '[\"Playing Alone\",\"Playing with Others\",\"Tummy time\",\"Crawling\",\"Walking\",\"Rolling over\",\"Sitting\",\"Standing\",\"At the park\",\"Walk in the stroller\",\"Playing in the sandbox\",\"Watching a movie\",\"Watching TV\",\"Listening to music\",\"Listening to a story\",\"Having a bath\",\"Brushing teeth\"]', '2026-05-12 15:54:22', '2026-05-12 15:54:22'),
(4, 18, 18, 'activity', 'Activity', '[\"Playing Alone\",\"Playing with Others\",\"Tummy time\",\"Crawling\",\"Walking\",\"Rolling over\",\"Sitting\",\"Standing\",\"At the park\",\"Walk in the stroller\",\"Playing in the sandbox\",\"Watching a movie\",\"Watching TV\",\"Listening to music\",\"Listening to a story\",\"Having a bath\",\"Brushing teeth\"]', '2026-05-20 00:45:29', '2026-05-20 00:45:29'),
(5, 3, 3, 'activity', 'Activity', '[\"Playing Alone\",\"Playing with Others\",\"Tummy time\",\"Crawling\",\"Walking\",\"Rolling over\",\"Sitting\",\"Standing\",\"At the park\",\"Walk in the stroller\",\"Playing in the sandbox\",\"Watching a movie\",\"Watching TV\",\"Listening to music\",\"Listening to a story\",\"Having a bath\",\"Brushing teeth\"]', '2026-07-05 05:41:47', '2026-07-05 05:41:47');

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

DROP TABLE IF EXISTS `lessons`;
CREATE TABLE IF NOT EXISTS `lessons` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `until_at` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED NOT NULL DEFAULT '0',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `staff_only` tinyint(1) NOT NULL DEFAULT '0',
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lessons_nursery_id_foreign` (`nursery_id`),
  KEY `lessons_room_id_foreign` (`room_id`),
  KEY `lessons_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lesson_child`
--

DROP TABLE IF EXISTS `lesson_child`;
CREATE TABLE IF NOT EXISTS `lesson_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `lesson_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lesson_child_lesson_id_child_id_unique` (`lesson_id`,`child_id`),
  KEY `lesson_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lesson_plans`
--

DROP TABLE IF EXISTS `lesson_plans`;
CREATE TABLE IF NOT EXISTS `lesson_plans` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `learning_framework` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `learning_areas` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `uploaded_files` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lesson_plans_nursery_id_sort_order_index` (`nursery_id`,`sort_order`),
  KEY `lesson_plans_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lesson_plans`
--

INSERT INTO `lesson_plans` (`id`, `nursery_id`, `user_id`, `name`, `description`, `learning_framework`, `learning_areas`, `uploaded_files`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 18, 35, 'פרשה', NULL, NULL, '[\"Communication and language\",\"Physical development\",\"Literacy\"]', '[{\"path\":\"uploads\\/curriculum-folders\\/curriculum_rdTxrEuTCt1lk5v1.pdf\",\"original_name\":\"little-stars-list-of-children.pdf\",\"mime_type\":\"application\\/pdf\",\"size\":878473,\"uploaded_at\":\"2026-07-13 16:29:44\"}]', 1, '2026-07-13 16:29:44', '2026-07-13 16:29:44'),
(2, 18, 35, 'lk', 'ff', 'EYFS 7 areas of learning', '[\"Physical development\"]', '[{\"path\":\"uploads\\/curriculum-folders\\/curriculum_r9Vy9ad0SBHOLXcO.JPG\",\"original_name\":\"IMG_7396.JPG\",\"mime_type\":\"image\\/jpeg\",\"size\":902944,\"uploaded_at\":\"2026-09-09 18:52:36\"}]', 2, '2026-09-09 18:52:36', '2026-09-09 18:52:36');

-- --------------------------------------------------------

--
-- Table structure for table `lesson_plan_courses`
--

DROP TABLE IF EXISTS `lesson_plan_courses`;
CREATE TABLE IF NOT EXISTS `lesson_plan_courses` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` text COLLATE utf8mb4_unicode_ci,
  `lesson_plan_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lesson_plan_courses_lesson_plan_id_sort_order_index` (`lesson_plan_id`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lesson_plan_courses`
--

INSERT INTO `lesson_plan_courses` (`id`, `name`, `lesson_plan_id`, `title`, `description`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, NULL, 1, 'פרשת ש', NULL, 1, '2026-07-13 16:30:09', '2026-07-13 16:31:28'),
(2, NULL, 1, 'hj', 'hihio', 2, '2026-07-13 16:31:28', '2026-07-13 16:31:28');

-- --------------------------------------------------------

--
-- Table structure for table `lesson_plan_room`
--

DROP TABLE IF EXISTS `lesson_plan_room`;
CREATE TABLE IF NOT EXISTS `lesson_plan_room` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `lesson_plan_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lesson_plan_room_lesson_plan_id_room_id_unique` (`lesson_plan_id`,`room_id`),
  KEY `lesson_plan_room_room_id_foreign` (`room_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lesson_plan_room`
--

INSERT INTO `lesson_plan_room` (`id`, `lesson_plan_id`, `room_id`, `created_at`, `updated_at`) VALUES
(1, 2, 18, '2026-09-09 18:52:36', '2026-09-09 18:52:36');

-- --------------------------------------------------------

--
-- Table structure for table `low_stock_catalog_items`
--

DROP TABLE IF EXISTS `low_stock_catalog_items`;
CREATE TABLE IF NOT EXISTS `low_stock_catalog_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supplier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `low_stock_catalog_items_nursery_id_name_unique` (`nursery_id`,`name`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `low_stock_catalog_items`
--

INSERT INTO `low_stock_catalog_items` (`id`, `nursery_id`, `name`, `category`, `supplier`, `created_at`, `updated_at`) VALUES
(9, 3, 'diapres', NULL, NULL, '2026-05-11 23:01:46', '2026-05-11 23:01:46'),
(10, 3, 'milk', NULL, NULL, '2026-05-11 23:01:52', '2026-05-11 23:01:52'),
(11, 3, 'bread', NULL, NULL, '2026-05-11 23:02:01', '2026-05-11 23:02:01'),
(12, 3, 'gloves', NULL, NULL, '2026-05-11 23:02:05', '2026-05-11 23:02:05'),
(13, 18, 'Wipes', NULL, NULL, '2026-05-20 00:12:52', '2026-05-20 00:13:30'),
(14, 18, 'Milk', NULL, NULL, '2026-05-20 00:37:36', '2026-05-20 00:37:36'),
(15, 18, 'Cookies', NULL, NULL, '2026-06-07 05:49:32', '2026-06-07 05:49:32'),
(16, 18, 'Fruit', NULL, NULL, '2026-06-07 05:49:38', '2026-06-07 05:49:38'),
(17, 18, 'Weetabix', NULL, NULL, '2026-06-07 05:49:52', '2026-06-07 05:49:52'),
(18, 18, 'Soup', NULL, NULL, '2026-06-07 05:50:00', '2026-06-07 05:50:00'),
(19, 18, 'Pasta', NULL, NULL, '2026-06-07 05:50:07', '2026-06-07 05:50:07'),
(20, 18, 'Baby carrots', NULL, NULL, '2026-06-07 05:50:19', '2026-06-07 05:50:19'),
(21, 18, 'Rice cake', NULL, NULL, '2026-06-07 05:50:24', '2026-06-07 05:50:24'),
(22, 2, 'Milk', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(23, 2, 'Bread', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(24, 2, 'Cheese', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(25, 2, 'Butter', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(26, 2, 'Eggs', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(27, 2, 'Fruit', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(28, 2, 'Vegetables', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(29, 2, 'Cereal', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(30, 2, 'Pasta', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(31, 2, 'Rice', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(32, 2, 'Snacks', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(33, 2, 'Juice', 'Groceries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(34, 2, 'Toilet Roll', 'Household', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(35, 2, 'Kitchen Roll', 'Household', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(36, 2, 'Bin Bags', 'Household', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(37, 2, 'Washing Up Liquid', 'Household', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(38, 2, 'Laundry Detergent', 'Household', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(39, 2, 'Cleaning Spray', 'Household', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(40, 2, 'Nappies', 'Baby Care', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(41, 2, 'Baby Wipes', 'Baby Care', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(42, 2, 'Sudocrem', 'Baby Care', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(43, 2, 'Hand Soap', 'Baby Care', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(44, 2, 'Toys', 'Amazon / Online', 'Amazon / Online', '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(45, 2, 'Books', 'Amazon / Online', 'Amazon / Online', '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(46, 2, 'Crafts', 'Amazon / Online', 'Amazon / Online', '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(47, 2, 'Storage', 'Amazon / Online', 'Amazon / Online', '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(48, 2, 'Equipment', 'Amazon / Online', 'Amazon / Online', '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(49, 2, 'Kosher Meat', 'Kosher Store', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(50, 2, 'Chicken', 'Kosher Store', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(51, 2, 'Fish', 'Kosher Store', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(52, 2, 'Challah', 'Kosher Store', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(53, 2, 'Kosher Dairy', 'Kosher Store', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(54, 2, 'Kosher Snacks', 'Kosher Store', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(55, 2, 'ASDA shopping', 'ASDA', 'ASDA', '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(56, 2, 'Amazon order', 'Amazon', 'Amazon', '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(57, 2, 'Cleaning supplies', 'Cleaning', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(58, 2, 'Food and kitchen', 'Food & Kitchen', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(59, 2, 'Toiletries and care', 'Toiletries', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19'),
(60, 2, 'Learning resources', 'Learning', NULL, '2026-09-24 12:36:19', '2026-09-24 12:36:19');

-- --------------------------------------------------------

--
-- Table structure for table `low_stock_items`
--

DROP TABLE IF EXISTS `low_stock_items`;
CREATE TABLE IF NOT EXISTS `low_stock_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `low_stock_list_id` bigint UNSIGNED NOT NULL,
  `item` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int UNSIGNED DEFAULT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `low_stock_items_low_stock_list_id_sort_order_index` (`low_stock_list_id`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `low_stock_items`
--

INSERT INTO `low_stock_items` (`id`, `low_stock_list_id`, `item`, `quantity`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'test', 2, 1, '2026-03-26 16:47:30', '2026-03-26 16:47:42'),
(2, 1, 'milk is empty', 2, 2, '2026-03-26 16:47:42', '2026-03-26 16:47:42'),
(3, 4, 'diapers', 1, 1, '2026-03-27 16:35:17', '2026-03-27 16:35:17'),
(4, 3, 'DIapers are less qty', 10, 1, '2026-03-27 16:50:44', '2026-03-27 16:51:03'),
(5, 3, 'Wipes 2', 3, 2, '2026-03-27 16:51:03', '2026-03-27 16:51:03'),
(6, 5, 'miklk', 1, 1, '2026-04-20 19:09:12', '2026-04-20 19:09:17'),
(7, 5, 'cffdfrthrt', 3, 2, '2026-04-20 19:09:16', '2026-04-20 19:09:17'),
(22, 8, 'diapres', 5, 1, '2026-05-11 23:02:12', '2026-05-11 23:02:12'),
(23, 17, 'Milk', 6, 1, '2026-05-20 00:38:10', '2026-05-20 00:38:19'),
(24, 17, 'Wipes', 9, 2, '2026-05-20 00:38:19', '2026-05-20 00:38:19'),
(25, 19, 'Weetabix', 3, 1, '2026-06-07 05:50:46', '2026-06-07 05:51:06'),
(26, 19, 'Cookies', 3, 2, '2026-06-07 05:50:52', '2026-06-07 05:51:06'),
(27, 19, 'Pasta', 5, 3, '2026-06-07 05:50:59', '2026-06-07 05:51:06'),
(28, 19, 'Baby carrots', 4, 4, '2026-06-07 05:51:06', '2026-06-07 05:51:06'),
(29, 22, 'Cookies', 3, 1, '2026-06-07 05:51:36', '2026-06-07 05:51:36'),
(30, 23, 'Baby carrots', 1, 1, '2026-06-11 02:43:19', '2026-06-11 02:43:19'),
(31, 25, 'Cookies', 2, 1, '2026-07-13 16:54:16', '2026-07-13 16:54:16'),
(32, 16, 'bread', 32, 1, '2026-09-24 01:34:11', '2026-09-24 01:34:11'),
(33, 6, 'Baby Wipes', 2, 1, '2026-09-24 12:36:37', '2026-09-24 12:36:37'),
(34, 26, 'Bin Bags', 23, 1, '2026-09-24 13:39:29', '2026-09-24 13:39:30'),
(35, 27, 'Baby Wipes', 11, 1, '2026-09-24 14:13:53', '2026-09-24 14:13:54');

-- --------------------------------------------------------

--
-- Table structure for table `low_stock_lists`
--

DROP TABLE IF EXISTS `low_stock_lists`;
CREATE TABLE IF NOT EXISTS `low_stock_lists` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `low_stock_lists_nursery_id_user_id_status_index` (`nursery_id`,`user_id`,`status`),
  KEY `low_stock_lists_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `low_stock_lists`
--

INSERT INTO `low_stock_lists` (`id`, `nursery_id`, `user_id`, `message`, `status`, `sent_at`, `created_at`, `updated_at`) VALUES
(1, 2, 12, 'please hurry up', 'sent', '2026-03-26 16:48:05', '2026-03-26 16:45:12', '2026-03-26 16:48:05'),
(2, 1, 11, NULL, 'draft', NULL, '2026-03-26 16:45:16', '2026-03-26 16:45:16'),
(3, 2, 12, 'asdas', 'sent', '2026-03-27 16:51:07', '2026-03-26 16:48:05', '2026-03-27 16:51:07'),
(4, 3, 14, 'fdfregrgreg', 'sent', '2026-03-27 16:35:21', '2026-03-27 03:49:35', '2026-03-27 16:35:21'),
(5, 3, 14, 'reaghrthrtbgfg b  fgb', 'sent', '2026-04-20 19:09:19', '2026-03-27 16:35:21', '2026-04-20 19:09:19'),
(6, 2, 12, NULL, 'sent', '2026-09-24 12:40:10', '2026-03-27 16:51:07', '2026-09-24 12:40:10'),
(8, 3, 14, 'please bring asap', 'sent', '2026-05-11 23:02:24', '2026-04-20 19:09:19', '2026-05-11 23:02:24'),
(16, 3, 14, 'please bring bread', 'draft', NULL, '2026-05-11 23:02:24', '2026-09-24 01:34:00'),
(17, 18, 35, NULL, 'sent', '2026-05-20 00:38:22', '2026-05-12 15:42:34', '2026-05-20 00:38:22'),
(19, 18, 35, NULL, 'sent', '2026-06-07 05:51:13', '2026-05-20 00:38:22', '2026-06-07 05:51:13'),
(20, 18, 40, NULL, 'draft', NULL, '2026-05-26 17:02:49', '2026-05-26 17:02:49'),
(21, 20, 42, NULL, 'draft', NULL, '2026-06-04 14:12:21', '2026-06-04 14:12:21'),
(22, 18, 35, 'By tom noon', 'sent', '2026-06-07 06:10:19', '2026-06-07 05:51:13', '2026-06-07 06:10:19'),
(23, 18, 35, NULL, 'sent', '2026-07-09 16:03:42', '2026-06-07 06:10:19', '2026-07-09 16:03:42'),
(24, 21, 43, NULL, 'draft', NULL, '2026-06-07 14:38:35', '2026-06-07 14:38:35'),
(25, 18, 35, 'fior rt,', 'draft', NULL, '2026-07-09 16:03:42', '2026-07-16 16:43:13'),
(26, 2, 12, 'sfdg', 'sent', '2026-09-24 13:39:35', '2026-09-24 12:40:10', '2026-09-24 13:39:35'),
(27, 2, 12, NULL, 'sent', '2026-09-24 14:13:56', '2026-09-24 13:39:35', '2026-09-24 14:13:56'),
(28, 2, 12, NULL, 'draft', NULL, '2026-09-24 14:13:56', '2026-09-24 14:13:56');

-- --------------------------------------------------------

--
-- Table structure for table `medicines`
--

DROP TABLE IF EXISTS `medicines`;
CREATE TABLE IF NOT EXISTS `medicines` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `medicine` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `medicines_nursery_id_foreign` (`nursery_id`),
  KEY `medicines_room_id_foreign` (`room_id`),
  KEY `medicines_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `medicines`
--

INSERT INTO `medicines` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `medicine`, `quantity`, `unit`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(2, 18, 17, 35, '2026-06-07 02:14:00', 'Nurofen', '1', 'teaspoon(s)', NULL, NULL, '[]', '2026-06-07 06:18:16', '2026-06-07 06:18:16');

-- --------------------------------------------------------

--
-- Table structure for table `medicine_child`
--

DROP TABLE IF EXISTS `medicine_child`;
CREATE TABLE IF NOT EXISTS `medicine_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicine_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `medicine_child_medicine_id_child_id_unique` (`medicine_id`,`child_id`),
  KEY `medicine_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `medicine_child`
--

INSERT INTO `medicine_child` (`id`, `medicine_id`, `child_id`, `created_at`, `updated_at`) VALUES
(2, 2, 14, '2026-06-07 06:18:16', '2026-06-07 06:18:16');

-- --------------------------------------------------------

--
-- Table structure for table `medicine_reminders`
--

DROP TABLE IF EXISTS `medicine_reminders`;
CREATE TABLE IF NOT EXISTS `medicine_reminders` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `reminder_at` datetime DEFAULT NULL,
  `is_daily` tinyint(1) NOT NULL DEFAULT '0',
  `repeat_interval_minutes` smallint UNSIGNED DEFAULT NULL,
  `medicine` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `medicine_reminders_nursery_id_foreign` (`nursery_id`),
  KEY `medicine_reminders_room_id_foreign` (`room_id`),
  KEY `medicine_reminders_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `medicine_reminders`
--

INSERT INTO `medicine_reminders` (`id`, `nursery_id`, `room_id`, `user_id`, `reminder_at`, `is_daily`, `repeat_interval_minutes`, `medicine`, `quantity`, `unit`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(4, 2, NULL, 12, '2026-05-05 17:42:00', 0, NULL, 'dsf', NULL, NULL, NULL, NULL, '[]', '2026-05-05 17:41:42', '2026-05-05 17:41:42'),
(5, 2, 2, 12, '2026-05-05 17:53:00', 0, NULL, 'huzaifa needs medicine', NULL, NULL, NULL, NULL, '[]', '2026-05-05 17:52:34', '2026-05-05 17:52:34'),
(9, 2, NULL, 12, '2026-05-06 17:51:00', 0, NULL, 'asdsad', NULL, NULL, NULL, NULL, '[]', '2026-05-06 17:50:12', '2026-05-06 17:50:12'),
(12, 2, NULL, 12, '2026-05-06 15:54:00', 0, NULL, 'new reinder', NULL, NULL, NULL, NULL, '[]', '2026-05-06 19:53:28', '2026-05-06 19:53:28'),
(15, 18, NULL, 35, '2026-05-12 14:13:00', 0, NULL, 'app child', NULL, NULL, NULL, NULL, '[]', '2026-05-12 15:44:44', '2026-05-12 15:44:44'),
(18, 18, NULL, 35, '2026-05-26 07:37:00', 0, NULL, 'Give anti biotic', NULL, NULL, NULL, NULL, '[]', '2026-05-27 03:37:43', '2026-05-27 03:37:43'),
(19, 18, NULL, 35, '2026-06-07 07:50:00', 0, NULL, 'Medicine', NULL, NULL, NULL, NULL, '[]', '2026-06-07 06:11:24', '2026-06-07 06:11:24'),
(20, 18, NULL, 35, '2026-06-07 10:21:00', 0, 180, 'Anti biotic', NULL, NULL, NULL, NULL, '[]', '2026-06-07 06:24:14', '2026-06-07 06:24:14'),
(21, 23, 19, 45, '2026-06-24 20:13:00', 1, NULL, '4899685', NULL, NULL, NULL, NULL, '[]', '2026-06-25 00:12:15', '2026-06-25 00:12:15'),
(22, 3, NULL, 14, '2026-07-13 06:12:00', 0, NULL, 'jfdkjh', NULL, NULL, NULL, NULL, '[]', '2026-07-13 22:11:46', '2026-07-13 22:11:46');

-- --------------------------------------------------------

--
-- Table structure for table `medicine_reminder_child`
--

DROP TABLE IF EXISTS `medicine_reminder_child`;
CREATE TABLE IF NOT EXISTS `medicine_reminder_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicine_reminder_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `medicine_reminder_child_medicine_reminder_id_child_id_unique` (`medicine_reminder_id`,`child_id`),
  KEY `medicine_reminder_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
CREATE TABLE IF NOT EXISTS `messages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `scheduled_for` datetime DEFAULT NULL,
  `staff_only` tinyint(1) NOT NULL DEFAULT '0',
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_nursery_id_foreign` (`nursery_id`),
  KEY `messages_room_id_foreign` (`room_id`),
  KEY `messages_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `nursery_id`, `room_id`, `user_id`, `body`, `scheduled_for`, `staff_only`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, 'tg', NULL, 0, '[]', '2026-03-31 13:05:22', '2026-03-31 13:05:22'),
(2, 3, 3, 14, 'jnhhvgh', NULL, 0, '[]', '2026-04-13 15:33:11', '2026-04-13 15:33:11'),
(3, 2, 2, 12, 'sds', NULL, 0, '[]', '2026-04-14 15:58:44', '2026-04-14 15:58:44'),
(4, 3, 3, 14, 'jkjfhdfbhef', NULL, 0, '[\"uploads\\/message-images\\/msg_69e1f8b1505808.51748487.jpg\"]', '2026-04-17 14:09:05', '2026-04-17 14:09:05'),
(5, 3, 3, 14, 'jkjfhdfbhef', NULL, 0, '[\"uploads\\/message-images\\/msg_69e1f8b6bbd943.37153498.jpg\"]', '2026-04-17 14:09:10', '2026-04-17 14:09:10'),
(6, 3, 3, 14, 'jkjfhdfbhef', NULL, 0, '[\"uploads\\/message-images\\/msg_69e1f8bcb67fe3.04517216.jpg\"]', '2026-04-17 14:09:16', '2026-04-17 14:09:16'),
(7, 3, 3, 14, 'jkjfhdfbhef', NULL, 0, '[\"uploads\\/message-images\\/msg_69e1f8bf2383f3.27249130.jpg\"]', '2026-04-17 14:09:19', '2026-04-17 14:09:19'),
(8, 3, 3, 14, 'jkjfhdfbhef', NULL, 0, '[\"uploads\\/message-images\\/msg_69e1f8c35ed9f5.42920616.jpg\"]', '2026-04-17 14:09:23', '2026-04-17 14:09:23'),
(10, 2, 2, 12, 'is ok?', NULL, 0, '[\"uploads\\/message-images\\/msg_69e3429cc5ec59.43836922.jpg\"]', '2026-04-18 13:36:44', '2026-04-18 13:36:44'),
(11, 2, 2, 12, 'rty', NULL, 0, '[]', '2026-04-20 09:42:21', '2026-04-20 09:42:21'),
(12, 2, 2, 12, 'sdf', NULL, 0, '[]', '2026-04-20 13:59:42', '2026-04-20 13:59:42'),
(13, 3, 3, 14, 'Very bad behavior', '2026-04-21 17:17:00', 1, '[]', '2026-04-21 17:20:38', '2026-04-21 17:20:38'),
(14, 3, 3, 14, 'Coloured on the wall', '2026-04-22 17:30:00', 1, '[]', '2026-04-22 21:31:34', '2026-04-22 21:31:34'),
(17, 3, 3, 14, 'lovely', '2026-04-24 09:49:00', 0, '[\"uploads\\/message-images\\/msg_69eb2eaf99cd42.51905079.jpg\"]', '2026-04-24 13:49:51', '2026-04-24 13:49:51'),
(19, 3, 3, 14, 'Cfd', '2026-04-27 15:24:00', 0, '[\"uploads\\/message-images\\/msg_69ef759a36a818.39396667.jpg\"]', '2026-04-27 19:41:30', '2026-04-27 19:41:30'),
(20, 3, 3, 14, 'Cfd', '2026-04-27 15:24:00', 0, '[\"uploads\\/message-images\\/msg_69ef759bcaebf0.51258802.jpg\"]', '2026-04-27 19:41:31', '2026-04-27 19:41:31'),
(21, 3, 3, 14, 'Cfd', '2026-04-27 15:24:00', 0, '[\"uploads\\/message-images\\/msg_69ef759c2a0116.50670313.jpg\"]', '2026-04-27 19:41:32', '2026-04-27 19:41:32'),
(22, 3, 3, 14, 'ghth', '2026-05-01 10:46:00', 0, '[]', '2026-05-01 14:46:52', '2026-05-01 14:46:52'),
(23, 3, 3, 14, 'rgrggbgtb t', '2026-05-06 12:05:00', 0, '[\"uploads\\/message-images\\/msg_69fb20ae019846.45702870.jpg\"]', '2026-05-06 16:06:22', '2026-05-06 16:06:22'),
(24, 2, 2, 12, 'testsdf sdf sdf', '2026-05-06 06:30:00', 0, '[]', '2026-05-06 16:30:25', '2026-05-06 16:30:25'),
(31, 2, 2, 12, 'dsdf', '2026-05-11 06:19:00', 0, '[\"uploads\\/message-images\\/msg_6a016704357203.57103858.png\"]', '2026-05-11 10:20:04', '2026-05-11 10:20:04'),
(32, 3, 3, 14, 'not good', '2026-05-12 12:09:00', 0, '[\"uploads\\/message-images\\/msg_6a030a8b4c1028.69589817.jpg\"]', '2026-05-12 16:10:03', '2026-05-12 16:10:03'),
(38, 3, 3, 14, 'lzer is good', '2026-05-18 14:16:00', 0, '[\"uploads\\/message-images\\/msg_6a0b113f871d40.47284269.png\"]', '2026-05-18 18:16:47', '2026-05-18 18:16:47'),
(42, 2, 2, 12, 'daf', '2026-05-26 10:54:00', 0, '[]', '2026-05-26 14:54:23', '2026-05-26 14:54:23'),
(43, 3, 3, 14, 'efewf', '2026-05-26 12:58:00', 0, '[]', '2026-05-26 16:58:22', '2026-05-26 16:58:22'),
(44, 18, 17, 35, 'Was adorable and reso\r\nnsiblr', '2026-05-26 23:31:00', 0, '[]', '2026-05-27 03:36:59', '2026-05-27 03:36:59'),
(45, 18, 17, 35, 'Fill out forms', '2026-06-07 02:10:00', 1, '[]', '2026-06-07 06:11:03', '2026-06-07 06:11:03'),
(46, 3, 3, 14, 'iguigig', '2026-06-14 23:08:00', 0, '[\"uploads\\/message-images\\/msg_6a2f26626fb079.70272072.png\"]', '2026-06-15 03:08:34', '2026-06-15 03:08:34'),
(47, 3, 3, 14, 'Ghhg', '2026-06-14 23:03:00', 0, '[\"uploads\\/message-images\\/msg_6a2f266c1a1114.28934093.jpg\"]', '2026-06-15 03:08:44', '2026-06-15 03:08:44'),
(48, 3, 3, 14, 'Ghhg', '2026-06-14 23:03:00', 0, '[\"uploads\\/message-images\\/msg_6a2f267c6a4744.50331101.png\"]', '2026-06-15 03:09:00', '2026-06-15 03:09:00'),
(49, 3, 3, 14, 'Ghhg', '2026-06-14 23:03:00', 0, '[\"uploads\\/message-images\\/msg_6a2f267deef426.76727051.jpg\"]', '2026-06-15 03:09:01', '2026-06-15 03:09:01'),
(50, 3, 3, 14, 'Ghhg', '2026-06-14 23:03:00', 0, '[\"uploads\\/message-images\\/msg_6a2f267eeff690.85223496.jpg\"]', '2026-06-15 03:09:02', '2026-06-15 03:09:02'),
(51, 23, 19, 45, '95652565415416459+6', '2026-06-24 20:11:00', 1, '[]', '2026-06-25 00:11:48', '2026-06-25 00:11:48'),
(52, 3, 3, 14, 'yifrj,yhkygiyj', '2026-07-13 18:09:00', 0, '[]', '2026-07-13 22:09:48', '2026-07-13 22:09:48'),
(53, 2, NULL, 12, 'Jfuf', '2026-10-13 15:00:00', 0, '[]', '2026-10-13 10:00:55', '2026-10-13 10:00:55'),
(54, 2, NULL, 12, 'Hh', '2026-10-14 12:33:00', 0, '[]', '2026-10-14 07:33:39', '2026-10-14 07:33:39');

-- --------------------------------------------------------

--
-- Table structure for table `message_child`
--

DROP TABLE IF EXISTS `message_child`;
CREATE TABLE IF NOT EXISTS `message_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `message_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `message_child_message_id_foreign` (`message_id`),
  KEY `message_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `message_child`
--

INSERT INTO `message_child` (`id`, `message_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 2, NULL, NULL),
(2, 2, 4, NULL, NULL),
(3, 3, 3, NULL, NULL),
(4, 4, 2, NULL, NULL),
(5, 5, 2, NULL, NULL),
(6, 6, 2, NULL, NULL),
(7, 7, 2, NULL, NULL),
(8, 8, 2, NULL, NULL),
(10, 10, 5, NULL, NULL),
(11, 11, 5, NULL, NULL),
(12, 12, 8, NULL, NULL),
(13, 13, 2, NULL, NULL),
(14, 14, 4, NULL, NULL),
(17, 17, 2, NULL, NULL),
(19, 19, 13, NULL, NULL),
(20, 20, 13, NULL, NULL),
(21, 21, 13, NULL, NULL),
(22, 22, 2, NULL, NULL),
(23, 23, 2, NULL, NULL),
(24, 23, 13, NULL, NULL),
(25, 24, 3, NULL, NULL),
(33, 31, 3, NULL, NULL),
(34, 32, 2, NULL, NULL),
(40, 38, 1, NULL, NULL),
(41, 38, 2, NULL, NULL),
(42, 38, 4, NULL, NULL),
(43, 38, 13, NULL, NULL),
(47, 42, 3, NULL, NULL),
(48, 43, 2, NULL, NULL),
(49, 43, 13, NULL, NULL),
(50, 44, 14, NULL, NULL),
(51, 45, 14, NULL, NULL),
(52, 46, 2, NULL, NULL),
(53, 47, 2, NULL, NULL),
(54, 48, 2, NULL, NULL),
(55, 49, 2, NULL, NULL),
(56, 50, 2, NULL, NULL),
(57, 51, 20, NULL, NULL),
(58, 52, 2, NULL, NULL),
(59, 53, 3, NULL, NULL),
(60, 54, 3, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2014_10_12_000000_create_users_table', 1),
(2, '2014_10_12_100000_create_password_resets_table', 1),
(3, '2019_08_19_000000_create_failed_jobs_table', 1),
(4, '2019_12_14_000001_create_personal_access_tokens_table', 1),
(5, '2026_03_11_000001_add_role_to_users_table', 2),
(6, '2026_03_11_111316_add_role_to_users_table', 2),
(7, '2026_03_11_111342_add_role_to_users_table', 2),
(8, '2026_03_11_000002_create_nurseries_table', 3),
(9, '2026_03_11_000003_create_rooms_table', 4),
(10, '2026_03_11_000004_add_opening_times_to_nurseries_table', 5),
(11, '2026_03_11_000005_add_details_to_rooms_table', 6),
(12, '2026_03_11_000006_add_ratio_time_fields_to_rooms_table', 7),
(13, '2026_03_11_000007_add_nursery_id_to_users_table', 8),
(14, '2026_03_11_000008_create_room_user_table', 8),
(15, '2026_03_11_000009_create_staff_invitations_table', 8),
(16, '2026_03_12_000010_add_subscription_fields_to_nurseries_table', 9),
(17, '2026_03_12_000011_add_payment_method_to_nurseries_table', 9),
(18, '2026_03_12_000012_create_children_table', 10),
(19, '2026_03_12_000014_add_payment_metadata_to_nurseries_table', 11),
(20, '2026_03_12_000015_create_payments_table', 12),
(21, '2026_03_12_000016_add_photo_path_to_children_table', 13),
(22, '2026_03_12_000017_add_child_profile_fields_to_children_table', 14),
(23, '2026_03_12_000018_add_child_medical_fields_to_children_table', 15),
(24, '2026_03_12_000019_create_child_doctors_table', 16),
(25, '2026_03_12_000020_create_child_required_items_table', 17),
(26, '2026_03_12_000021_create_child_required_item_files_table', 18),
(27, '2026_03_12_000022_add_booking_fields_to_children_table', 19),
(28, '2026_03_12_000023_create_messages_table', 20),
(29, '2026_03_12_000024_create_message_child_table', 20),
(30, '2026_03_12_000025_create_bottles_table', 21),
(31, '2026_03_12_000026_create_bottle_child_table', 21),
(32, '2026_03_14_000001_add_profile_image_path_to_users_table', 22),
(33, '2026_03_14_000002_create_diapers_table', 22),
(34, '2026_03_14_000003_create_diaper_child_table', 22),
(35, '2026_03_14_000004_add_extra_note_to_diapers_table', 23),
(36, '2026_03_14_000005_create_sleeps_table', 24),
(37, '2026_03_14_000006_create_sleep_child_table', 24),
(38, '2026_03_14_000007_create_activities_table', 25),
(39, '2026_03_14_000008_create_activity_child_table', 25),
(40, '2026_03_14_000009_create_signs_table', 26),
(41, '2026_03_14_000010_create_sign_child_table', 26),
(42, '2026_03_14_000011_create_photos_table', 27),
(43, '2026_03_14_000012_create_photo_child_table', 27),
(44, '2026_03_14_000013_create_diaries_table', 28),
(45, '2026_03_14_000014_create_diary_child_table', 28),
(46, '2026_03_14_000015_create_solids_table', 29),
(47, '2026_03_14_000016_create_solid_child_table', 29),
(48, '2026_03_14_000017_create_potties_table', 30),
(49, '2026_03_14_000018_create_potty_child_table', 30),
(50, '2026_03_14_000019_create_cups_table', 31),
(51, '2026_03_14_000020_create_cup_child_table', 31),
(52, '2026_03_14_000021_create_healths_table', 32),
(53, '2026_03_14_000022_create_health_child_table', 32),
(54, '2026_03_14_000023_create_temperatures_table', 33),
(55, '2026_03_14_000024_create_temperature_child_table', 33),
(56, '2026_03_14_000025_create_medicines_table', 34),
(57, '2026_03_14_000026_create_medicine_child_table', 34),
(58, '2026_03_14_000027_create_vaccines_table', 35),
(59, '2026_03_14_000028_create_vaccine_child_table', 35),
(60, '2026_03_14_000029_create_doctor_visits_table', 36),
(61, '2026_03_14_000030_create_doctor_visit_child_table', 36),
(62, '2026_03_14_000031_create_heights_table', 37),
(63, '2026_03_14_000032_create_height_child_table', 37),
(64, '2026_03_14_000033_create_weights_table', 38),
(65, '2026_03_14_000034_create_weight_child_table', 38),
(66, '2026_03_14_000035_create_head_sizes_table', 39),
(67, '2026_03_14_000036_create_head_size_child_table', 39),
(68, '2026_03_18_000001_create_teethings_table', 40),
(69, '2026_03_18_000002_create_teething_child_table', 40),
(70, '2026_03_18_000003_create_moods_table', 41),
(71, '2026_03_18_000004_create_mood_child_table', 41),
(72, '2026_03_18_000005_create_milestones_table', 42),
(73, '2026_03_18_000006_create_milestone_child_table', 42),
(74, '2026_03_18_000007_create_documents_table', 43),
(75, '2026_03_18_000008_create_document_child_table', 43),
(76, '2026_03_18_000009_create_incident_reports_table', 44),
(77, '2026_03_18_000010_create_incident_report_child_table', 44),
(78, '2026_03_18_000011_create_needs_table', 45),
(79, '2026_03_18_000012_create_need_child_table', 45),
(80, '2026_03_18_000013_create_behaviors_table', 46),
(81, '2026_03_18_000014_create_behavior_child_table', 46),
(82, '2026_03_18_000015_create_lessons_table', 47),
(83, '2026_03_18_000016_create_lesson_child_table', 47),
(84, '2026_03_18_000017_create_observations_table', 47),
(85, '2026_03_18_000018_create_observation_child_table', 47),
(86, '2026_03_18_001100_create_name_to_faces_table', 47),
(87, '2026_03_18_001101_create_name_to_face_child_table', 47),
(88, '2026_03_19_000001_create_home_customizations_table', 48),
(89, '2026_03_19_000002_add_extra_note_to_bottles_table', 49),
(90, '2026_03_19_000003_create_nursings_table', 50),
(91, '2026_03_19_000004_create_pumpings_table', 51),
(92, '2026_03_19_000005_create_baths_table', 52),
(93, '2026_03_19_000006_create_label_customizations_table', 53),
(94, '2026_03_20_000001_add_billing_controls_to_nurseries_table', 54),
(95, '2026_03_20_000002_add_disabled_fields_to_nurseries_table', 55),
(96, '2026_03_24_000001_create_lesson_plans_table', 56),
(97, '2026_03_24_000002_create_lesson_plan_room_table', 56),
(98, '2026_03_24_000003_create_lesson_plan_courses_table', 56),
(99, '2026_03_24_000004_add_sort_order_to_lesson_plans_table', 56),
(100, '2026_03_24_000005_create_low_stock_lists_table', 56),
(101, '2026_03_24_000006_create_low_stock_items_table', 56),
(102, '2026_03_24_000007_add_quantity_to_low_stock_items_table', 56),
(103, '2026_03_24_000008_create_risk_assessment_items_table', 56),
(104, '2026_03_24_000009_create_risk_assessment_checks_table', 56),
(105, '2026_03_26_000001_create_child_attendance_sessions_table', 56),
(106, '2026_03_26_000002_create_staff_attendance_sessions_table', 56),
(107, '2026_03_26_000003_create_attendance_dispatch_logs_table', 56),
(108, '2026_03_26_000020_create_risk_assessment_daily_logs_table', 56),
(109, '2026_03_26_000022_recreate_risk_assessment_daily_tables_with_short_fks', 56),
(110, '2026_03_27_000010_create_daily_schedules_table', 57),
(111, '2026_03_27_000011_create_daily_schedule_slots_table', 57),
(112, '2026_03_27_000012_create_daily_schedule_slot_user_table', 57),
(113, '2026_03_27_000020_create_weekly_plans_table', 57),
(114, '2026_03_27_000021_create_weekly_plan_slots_table', 57),
(115, '2026_03_27_000022_create_weekly_plan_slot_user_table', 57),
(116, '2026_03_27_000023_create_weekly_plan_categories_table', 57),
(117, '2026_03_27_000024_create_weekly_plan_cells_table', 57),
(118, '2026_03_27_000030_create_staff_action_logs_table', 57),
(119, '2026_03_28_000040_create_jobs_table', 58),
(120, '2026_03_28_000041_create_app_settings_table', 58),
(121, '2026_03_31_090527_add_weekly_plan_id_to_weekly_plan_categories_table', 59),
(122, '2026_04_07_075959_create_payment_links_table', 59),
(123, '2026_04_07_083237_add_payment_link_id_to_users_table', 59),
(124, '2026_04_21_000001_add_timezone_to_nurseries_table', 59),
(125, '2026_04_24_000001_create_medicine_reminders_table', 60),
(126, '2026_04_24_000002_create_medicine_reminder_child_table', 60),
(127, '2026_04_24_000003_add_medicine_reminder_to_home_customizations', 60),
(128, '2026_04_24_000004_add_is_daily_to_medicine_reminders_table', 61),
(129, '2026_09_16_000001_add_food_item_to_solids_table', 62),
(130, '2026_10_13_000001_create_device_tokens_table', 63);

-- --------------------------------------------------------

--
-- Table structure for table `milestones`
--

DROP TABLE IF EXISTS `milestones`;
CREATE TABLE IF NOT EXISTS `milestones` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `duration_minutes` int NOT NULL DEFAULT '0',
  `milestone_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `add_to_portfolio` tinyint(1) NOT NULL DEFAULT '0',
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `milestones_nursery_id_foreign` (`nursery_id`),
  KEY `milestones_room_id_foreign` (`room_id`),
  KEY `milestones_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `milestones`
--

INSERT INTO `milestones` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `duration_minutes`, `milestone_type`, `note`, `extra_note`, `add_to_portfolio`, `image_paths`, `created_at`, `updated_at`) VALUES
(3, 2, 2, 12, '2026-05-11 06:35:00', 0, 'born', 'huzaifa Born', NULL, 0, '[\"uploads\\/milestone-images\\/milestone_6a016cade5e3e4.28778723.jpeg\"]', '2026-05-11 10:44:13', '2026-05-11 10:44:13'),
(4, 18, 17, 35, '2026-05-26 23:31:00', 0, 'plays_peekaboo', 'geli plays peekaboo', NULL, 1, '[]', '2026-05-27 03:36:25', '2026-05-27 03:36:25'),
(5, 3, 3, 14, '2026-06-14 23:01:00', 0, 'plays_peekaboo', 'moishi marelus plays peekaboo', NULL, 0, '[]', '2026-06-15 03:03:14', '2026-06-15 03:03:14');

-- --------------------------------------------------------

--
-- Table structure for table `milestone_child`
--

DROP TABLE IF EXISTS `milestone_child`;
CREATE TABLE IF NOT EXISTS `milestone_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `milestone_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `milestone_child_milestone_id_child_id_unique` (`milestone_id`,`child_id`),
  KEY `milestone_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `milestone_child`
--

INSERT INTO `milestone_child` (`id`, `milestone_id`, `child_id`, `created_at`, `updated_at`) VALUES
(3, 3, 3, NULL, NULL),
(4, 4, 14, NULL, NULL),
(5, 5, 13, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `moods`
--

DROP TABLE IF EXISTS `moods`;
CREATE TABLE IF NOT EXISTS `moods` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `duration_minutes` int NOT NULL DEFAULT '0',
  `mood_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reaction` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `moods_nursery_id_foreign` (`nursery_id`),
  KEY `moods_room_id_foreign` (`room_id`),
  KEY `moods_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `moods`
--

INSERT INTO `moods` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `duration_minutes`, `mood_type`, `reaction`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, NULL, 0, 'crying', 'happy', 'Eliezer Marelus is Crying', NULL, '[]', '2026-04-20 19:18:56', '2026-04-20 19:18:56'),
(5, 2, 2, 12, '2026-05-11 06:35:00', 0, 'happy', 'happy', 'huzaifa is Happy', NULL, '[\"uploads\\/mood-images\\/mood_6a016c9dbc36f3.38471941.png\"]', '2026-05-11 10:43:57', '2026-05-11 10:43:57');

-- --------------------------------------------------------

--
-- Table structure for table `mood_child`
--

DROP TABLE IF EXISTS `mood_child`;
CREATE TABLE IF NOT EXISTS `mood_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `mood_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mood_child_mood_id_child_id_unique` (`mood_id`,`child_id`),
  KEY `mood_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mood_child`
--

INSERT INTO `mood_child` (`id`, `mood_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 2, NULL, NULL),
(6, 5, 3, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `name_to_faces`
--

DROP TABLE IF EXISTS `name_to_faces`;
CREATE TABLE IF NOT EXISTS `name_to_faces` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `target_room` tinyint(1) NOT NULL DEFAULT '1',
  `target_playground` tinyint(1) NOT NULL DEFAULT '0',
  `selected_scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `selected_count` int UNSIGNED NOT NULL DEFAULT '0',
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `name_to_faces_nursery_id_foreign` (`nursery_id`),
  KEY `name_to_faces_room_id_foreign` (`room_id`),
  KEY `name_to_faces_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `name_to_faces`
--

INSERT INTO `name_to_faces` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `target_room`, `target_playground`, `selected_scope`, `selected_count`, `note`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, '2026-04-22 18:48:00', 1, 0, 'in', 2, NULL, '2026-04-22 22:58:51', '2026-04-22 22:58:51'),
(4, 18, 17, 35, '2026-05-26 23:32:00', 1, 1, 'in', 1, NULL, '2026-05-27 03:34:38', '2026-05-27 03:34:38'),
(5, 18, 18, 35, '2026-06-07 02:14:00', 1, 1, 'all', 1, 'What', '2026-06-07 06:21:53', '2026-06-07 06:21:53');

-- --------------------------------------------------------

--
-- Table structure for table `name_to_face_child`
--

DROP TABLE IF EXISTS `name_to_face_child`;
CREATE TABLE IF NOT EXISTS `name_to_face_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name_to_face_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name_to_face_child_name_to_face_id_child_id_unique` (`name_to_face_id`,`child_id`),
  KEY `name_to_face_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `name_to_face_child`
--

INSERT INTO `name_to_face_child` (`id`, `name_to_face_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, NULL),
(2, 1, 4, NULL, NULL),
(6, 4, 14, NULL, NULL),
(7, 5, 18, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `needs`
--

DROP TABLE IF EXISTS `needs`;
CREATE TABLE IF NOT EXISTS `needs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `need_items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `note` text COLLATE utf8mb4_unicode_ci,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `needs_nursery_id_foreign` (`nursery_id`),
  KEY `needs_room_id_foreign` (`room_id`),
  KEY `needs_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `needs`
--

INSERT INTO `needs` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `need_items`, `note`, `extra_note`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, NULL, '[\"milk\",\"diapers\",\"bib\",\"diaper_cream\",\"blankie\",\"hat\",\"formula\",\"blanket\",\"clothes\",\"pacifier\"]', 'Need: Milk, Diapers, Bib, Diaper Cream, Blankie, Hat, Formula, Blanket, Clothes, Pacifier', NULL, '2026-03-24 12:42:23', '2026-03-24 12:42:23'),
(2, 3, 3, 14, NULL, '[\"bib\"]', 'Need: Bib', NULL, '2026-04-22 22:56:21', '2026-04-22 22:56:21'),
(3, 2, 2, 12, NULL, '[\"milk\",\"bib\",\"blankie\"]', 'Need: Milk, Bib, Blankie', NULL, '2026-05-05 17:50:30', '2026-05-05 17:50:30'),
(5, 18, 17, 35, NULL, '[\"diaper_cream\"]', 'Need: Diaper Cream', NULL, '2026-05-27 03:35:04', '2026-05-27 03:35:04'),
(6, 18, 17, 35, NULL, '[\"formula\",\"blanket\"]', 'Need: Formula, Blanket', NULL, '2026-06-07 06:16:46', '2026-06-07 06:16:46'),
(7, 3, 3, 14, NULL, '[\"clothes\",\"pacifier\"]', 'Need: Clothes, Pacifier', NULL, '2026-06-15 03:03:04', '2026-06-15 03:03:04');

-- --------------------------------------------------------

--
-- Table structure for table `need_child`
--

DROP TABLE IF EXISTS `need_child`;
CREATE TABLE IF NOT EXISTS `need_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `need_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `need_child_need_id_child_id_unique` (`need_id`,`child_id`),
  KEY `need_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `need_child`
--

INSERT INTO `need_child` (`id`, `need_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, NULL),
(2, 1, 2, NULL, NULL),
(3, 2, 2, NULL, NULL),
(4, 3, 3, NULL, NULL),
(5, 3, 5, NULL, NULL),
(7, 5, 14, NULL, NULL),
(8, 6, 14, NULL, NULL),
(9, 7, 13, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `nurseries`
--

DROP TABLE IF EXISTS `nurseries`;
CREATE TABLE IF NOT EXISTS `nurseries` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `operation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `timezone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `opening_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `opening_times` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `billing_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `billing_monthly_amount` int UNSIGNED DEFAULT NULL,
  `billing_currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gbp',
  `payment_gateway` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_customer_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_payment_method_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_subscription_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_status` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stripe_customer_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stripe_payment_method_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_payment_intent_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_payment_charge_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_payment_amount` int UNSIGNED DEFAULT NULL,
  `last_payment_currency` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_payment_method_last4` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_payment_method_brand` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_payment_at` timestamp NULL DEFAULT NULL,
  `due_notice_sent_at` timestamp NULL DEFAULT NULL,
  `stripe_subscription_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stripe_status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_period_start` timestamp NULL DEFAULT NULL,
  `current_period_end` timestamp NULL DEFAULT NULL,
  `past_due_since` timestamp NULL DEFAULT NULL,
  `locked_at` timestamp NULL DEFAULT NULL,
  `last_gateway_payment_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_gateway_transaction_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disabled_at` timestamp NULL DEFAULT NULL,
  `disabled_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nurseries_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `nurseries`
--

INSERT INTO `nurseries` (`id`, `user_id`, `name`, `operation`, `address`, `country`, `state`, `city`, `postal_code`, `phone`, `timezone`, `logo_path`, `opening_days`, `opening_times`, `billing_enabled`, `billing_monthly_amount`, `billing_currency`, `payment_gateway`, `gateway_customer_id`, `gateway_payment_method_id`, `gateway_subscription_id`, `gateway_status`, `stripe_customer_id`, `stripe_payment_method_id`, `last_payment_intent_id`, `last_payment_charge_id`, `last_payment_amount`, `last_payment_currency`, `last_payment_method_last4`, `last_payment_method_brand`, `last_payment_at`, `due_notice_sent_at`, `stripe_subscription_id`, `stripe_status`, `current_period_start`, `current_period_end`, `past_due_since`, `locked_at`, `last_gateway_payment_id`, `last_gateway_transaction_id`, `disabled_at`, `disabled_reason`, `created_at`, `updated_at`) VALUES
(1, 11, 'Testing', 'private', '45t45t45', 't45t45t', 't45t45', 't445t45', 't45t45t', '455455454', NULL, 'uploads/nursery-logos/nursery_69bd5d41220a21.68034366.png', '[\"monday\"]', '{\"monday\":{\"open\":\"21:46\",\"close\":\"10:47\"}}', 0, NULL, 'usd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-03-20 14:44:17', '2026-03-20 14:44:17'),
(2, 12, 'nursery', 'public', '23', '23', '23', '3', '23', '23', 'Europe/London', 'uploads/nursery-logos/nursery_69c83e1a077f00.16159626.jpg', '[]', '[]', 0, NULL, 'usd', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-03-20 14:48:46', '2026-05-06 17:49:50'),
(3, 14, 'Bnei Zion', 'private', '54 southwold', 'London', NULL, NULL, NULL, NULL, 'Europe/London', 'uploads/nursery-logos/nursery_69cb06be1f8920.02600205.jpeg', '[\"monday\",\"sunday\"]', '{\"monday\":{\"open\":\"15:04\",\"close\":\"15:04\"},\"sunday\":{\"open\":\"00:56\",\"close\":\"23:55\"}}', 0, NULL, 'gbp', 'square', 'ERSV37P6KC01NXZ3A7ZZZHPT0G', 'ccof:CA4SEADTAu4i2yfGcHx_2Y5F94UoAQ', NULL, 'active', 'cus_UCUqj2dxPBCXAS', 'pm_1TEUFQGM7LTtpFRPlwT7ZoA3', 'pi_3TEUFPGM7LTtpFRP1ktOsGsd', 'pi_3TEUFPGM7LTtpFRP1ktOsGsd', 10000, 'GBP', '4455', 'VISA', '2026-05-18 09:47:10', NULL, NULL, 'active', '2026-05-18 14:49:27', '2026-06-18 14:49:27', NULL, NULL, 'RK9oHTbubxcO5kq8vecOmYQYYReZY', 'zD2do0Zm8d42PzHX3EOvUfmEvRBZY', NULL, NULL, '2026-03-20 15:04:31', '2026-06-22 15:15:50'),
(4, 15, 'wqeqw', 'private', 'qwe', '232', '3', '23', '23', '232', NULL, 'uploads/nursery-logos/nursery_69d8cf71343299.04106633.jpeg', '[]', '[]', 1, 10000, 'usd', NULL, NULL, NULL, NULL, NULL, 'cus_UJEgxtmSfBGtOV', 'pm_1TKcDKGM7LTtpFRP1McmYjGR', 'pi_3TKcDKGM7LTtpFRP0ayRbt3g', 'pi_3TKcDKGM7LTtpFRP0ayRbt3g', 10000, 'USD', '4242', 'visa', '2026-04-10 15:23:02', NULL, NULL, 'active', '2026-04-10 15:23:04', '2026-05-10 15:23:04', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-10 15:22:41', '2026-04-10 15:23:04'),
(5, 17, 'Jdjf', 'private', '64', 'London', 'Ndjc', 'Lond', 'E59pd', '07890@&&;;', NULL, NULL, '[\"monday\"]', '{\"monday\":{\"open\":\"12:42\",\"close\":\"12:41\"}}', 0, NULL, 'gbp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 15:27:57', 'iih', '2026-04-10 15:42:02', '2026-04-13 15:27:57'),
(15, 32, 's', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Asia/Karachi', NULL, '[]', '[]', 1, 7000, 'gbp', 'square', 'YAB7PE3QT0XK8YG2NS1Z0BSA70', 'ccof:CA4SEDX4YhLrgJrpefbGWNqpTYsoAg', NULL, 'active', NULL, NULL, NULL, NULL, 7000, 'GBP', '5100', 'MASTERCARD', '2026-05-09 09:25:26', NULL, NULL, NULL, '2026-05-09 14:26:36', '2026-06-09 14:26:36', NULL, NULL, 'fVBV3c4JWJKDG8DHoGEXTZki2LHZY', '1BTKe8HN7sGCgK5nyPP9Lyw0HzCZY', NULL, NULL, '2026-05-09 14:25:10', '2026-05-09 14:26:36'),
(17, 34, 'test test', NULL, 'Model Town', 'Pakistan', NULL, 'BWN', '62300', NULL, 'Asia/Karachi', NULL, '[]', '[]', 1, 100, 'gbp', 'square', 'S18XM04A0K3N4X0N1R2D6QTTVR', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-11 15:13:02', '2026-05-11 15:13:30'),
(18, 35, 'chumi scheiner', 'private', '207 huntswharf house', 'england', NULL, 'london', 'e5 9ue', '07847739403', 'Europe/London', NULL, '[\"monday\",\"tuesday\",\"wednesday\",\"thursday\",\"friday\"]', '{\"monday\":{\"open\":\"09:00\",\"close\":\"15:20\"},\"tuesday\":{\"open\":\"09:00\",\"close\":\"15:20\"},\"wednesday\":{\"open\":\"09:00\",\"close\":\"15:20\"},\"thursday\":{\"open\":\"09:00\",\"close\":\"15:20\"},\"friday\":{\"open\":\"09:00\",\"close\":\"12:00\"}}', 0, NULL, 'gbp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-12 15:35:13', '2026-05-19 21:52:37'),
(20, 42, 'tye', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Asia/Karachi', NULL, '[]', '[]', 0, NULL, 'gbp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-06-04 14:09:48', '2026-06-04 14:09:48'),
(21, 43, 'Welcome', 'private', 'Stamford hill', 'London', 'London', 'Londopn', 'N16', '020', 'Asia/Karachi', NULL, '[\"monday\"]', '{\"monday\":{\"open\":\"10:37\",\"close\":\"14:37\"}}', 0, NULL, 'gbp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-06-07 14:37:28', '2026-06-07 14:37:28'),
(22, 44, 'office bobov', 'private', 'grefgref', NULL, NULL, NULL, NULL, NULL, 'Asia/Karachi', NULL, '[\"monday\"]', '{\"monday\":{\"open\":\"11:51\",\"close\":\"10:51\"}}', 1, 8000, 'gbp', 'square', 'SSQYHK1PNFVCQ85JEN3R5B197C', 'ccof:CA4SEIaAi9Zmllo01jDMxGxdpMIoAQ', NULL, 'active', NULL, NULL, NULL, NULL, 8000, 'GBP', '5009', 'VISA', '2026-06-16 09:58:36', NULL, NULL, NULL, '2026-06-16 15:00:39', '2026-07-16 15:00:39', NULL, NULL, 'XRDUCENXIcjz7LYra0LNB4ver9TZY', 'PBWdOoMfFVIvMFaFtbsFdLgvAzaZY', NULL, NULL, '2026-06-16 14:51:09', '2026-06-16 15:00:39'),
(23, 45, 'chaim silbiger', 'private', 'leicester road', 'United Kingdom', NULL, 'manchester', 'm74as', '07585303380', 'Europe/London', NULL, '[\"monday\",\"tuesday\",\"wednesday\",\"thursday\",\"friday\",\"sunday\"]', '{\"monday\":{\"open\":\"09:00\",\"close\":\"03:00\"},\"tuesday\":{\"open\":\"09:00\",\"close\":\"03:00\"},\"wednesday\":{\"open\":\"09:00\",\"close\":\"03:00\"},\"thursday\":{\"open\":\"09:00\",\"close\":\"03:00\"},\"friday\":{\"open\":\"09:00\",\"close\":\"03:00\"},\"sunday\":{\"open\":\"09:00\",\"close\":\"03:00\"}}', 0, NULL, 'gbp', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-06-17 05:09:15', '2026-06-17 05:09:15');

-- --------------------------------------------------------

--
-- Table structure for table `nursery_menus`
--

DROP TABLE IF EXISTS `nursery_menus`;
CREATE TABLE IF NOT EXISTS `nursery_menus` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Weekly Menu',
  `week_start` date NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nursery_menus_nursery_id_week_start_unique` (`nursery_id`,`week_start`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nursery_menus`
--

INSERT INTO `nursery_menus` (`id`, `nursery_id`, `title`, `week_start`, `notes`, `created_at`, `updated_at`) VALUES
(1, 2, 'Week 1 Menu', '2026-09-21', NULL, '2026-09-24 10:04:02', '2026-09-24 10:04:02');

-- --------------------------------------------------------

--
-- Table structure for table `nursery_menu_days`
--

DROP TABLE IF EXISTS `nursery_menu_days`;
CREATE TABLE IF NOT EXISTS `nursery_menu_days` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_menu_id` bigint UNSIGNED NOT NULL,
  `day` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `breakfast` text COLLATE utf8mb4_unicode_ci,
  `morning_snack` text COLLATE utf8mb4_unicode_ci,
  `lunch` text COLLATE utf8mb4_unicode_ci,
  `afternoon_snack` text COLLATE utf8mb4_unicode_ci,
  `tea` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nursery_menu_days_nursery_menu_id_day_unique` (`nursery_menu_id`,`day`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nursery_menu_days`
--

INSERT INTO `nursery_menu_days` (`id`, `nursery_menu_id`, `day`, `breakfast`, `morning_snack`, `lunch`, `afternoon_snack`, `tea`, `created_at`, `updated_at`) VALUES
(1, 1, 'Monday', 'Corn flakes with milk, grapes\nWholemeal toast and spread\nWater only', 'Rice cake and houmous\nMilk or water', 'Meatballs with spaghetti, peas and carrots\nFruit salad\nWater only', 'Nectarine slices\nMilk or water', 'Pita pockets with egg mayonnaise, cucumber and carrot salad\nPeaches and custard\nWater only', '2026-09-24 10:04:02', '2026-09-24 10:04:02'),
(2, 1, 'Tuesday', 'Rice krispies with milk, apples, white toast and spread\nWater only', 'Sliced banana\nMilk or water', 'Haddock ratatouille with white pasta\nMini carrot cake\nWater only', 'Cheese strips and sliced tomatoes\nMilk or water', 'Squash and lentil soup with wholemeal bread and spread\nPlain Greek yoghurt with strawberries and blackcurrant\nWater only', '2026-09-24 10:04:02', '2026-09-24 10:04:02'),
(3, 1, 'Wednesday', 'Porridge with dates and banana\nWater only', 'Wholemeal toast with spread\nMilk or water', 'Roast chicken with roast potatoes, root vegetables and gravy\nMandarin jelly\nWater only', 'Mashed avocado and pita bread\nMilk or water', 'Couscous and chickpea salad\nRice pudding and raisins\nWater only', '2026-09-24 10:04:02', '2026-09-24 10:04:02'),
(4, 1, 'Thursday', 'Weetabix with milk\nHalf a bagel with spread, tomato and mushroom\nWater only', 'Yoghurt and sliced grapes\nMilk or water', 'Chickpea and vegetable biryani\nFruity oat crumble sundaes\nWater only', 'Cucumber and carrot sticks with crackers and cream cheese\nMilk or water', 'Wholemeal macaroni cheese with peas\nSeasonal fruit salad\nWater only', '2026-09-24 10:04:02', '2026-09-24 10:04:02'),
(5, 1, 'Friday', 'Fruit and Fibre with milk\nPancakes\nWater only', 'Bagel and cream cheese\nMilk or water', 'Lamb goulash with brown rice and green beans\nBaked apple with cinnamon\nWater only', 'Mixed chopped seasonal fruits\nMilk or water', 'Salmon, vegetable rice salad\nFruit kebabs\nWater only', '2026-09-24 10:04:02', '2026-09-24 10:04:02');

-- --------------------------------------------------------

--
-- Table structure for table `nursings`
--

DROP TABLE IF EXISTS `nursings`;
CREATE TABLE IF NOT EXISTS `nursings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED DEFAULT NULL,
  `left_minutes` int UNSIGNED DEFAULT NULL,
  `right_minutes` int UNSIGNED DEFAULT NULL,
  `last_side` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reaction` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nursings_nursery_id_room_id_index` (`nursery_id`,`room_id`),
  KEY `nursings_nursery_id_recorded_at_index` (`nursery_id`,`recorded_at`)
) ;

-- --------------------------------------------------------

--
-- Table structure for table `nursing_child`
--

DROP TABLE IF EXISTS `nursing_child`;
CREATE TABLE IF NOT EXISTS `nursing_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursing_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nursing_child_nursing_id_child_id_unique` (`nursing_id`,`child_id`),
  KEY `nursing_child_child_id_nursing_id_index` (`child_id`,`nursing_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `observations`
--

DROP TABLE IF EXISTS `observations`;
CREATE TABLE IF NOT EXISTS `observations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `add_to_portfolio` tinyint(1) NOT NULL DEFAULT '0',
  `topics` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `staff_only` tinyint(1) NOT NULL DEFAULT '0',
  `private_notes` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `observations_nursery_id_foreign` (`nursery_id`),
  KEY `observations_room_id_foreign` (`room_id`),
  KEY `observations_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `observations`
--

INSERT INTO `observations` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `description`, `add_to_portfolio`, `topics`, `notes`, `staff_only`, `private_notes`, `image_paths`, `created_at`, `updated_at`) VALUES
(3, 2, 2, 12, '2026-05-05 07:48:00', 'terstqweqwe', 0, '[\"Not Assessed\"]', 'test', 0, NULL, '[]', '2026-05-05 17:50:42', '2026-05-05 17:50:42'),
(5, 3, 3, 14, '2026-05-11 18:21:00', 'very not good', 0, '[\"Proficient\"]', 'dvfbfbfbfbfb', 0, NULL, '[]', '2026-05-11 22:27:21', '2026-05-11 22:27:21'),
(6, 3, 3, 14, '2026-05-12 14:32:00', NULL, 0, '[\"Not Observed\"]', 'Jcv', 0, NULL, '[\"uploads\\/observation-images\\/observation_6a032cf013cd08.47284055.jpg\"]', '2026-05-12 18:36:48', '2026-05-12 18:36:48'),
(7, 3, 3, 14, '2026-05-12 14:32:00', NULL, 0, '[\"Not Observed\"]', 'Jcv', 0, NULL, '[\"uploads\\/observation-images\\/observation_6a032d05edf2c8.49326701.jpg\"]', '2026-05-12 18:37:09', '2026-05-12 18:37:09'),
(8, 3, 3, 14, '2026-05-12 14:32:00', NULL, 0, '[\"Not Observed\"]', 'Jcv', 0, NULL, '[\"uploads\\/observation-images\\/observation_6a032d0a9e5e60.38856867.jpg\"]', '2026-05-12 18:37:14', '2026-05-12 18:37:14'),
(9, 18, 18, 38, '2026-05-20 13:21:00', NULL, 0, '[\"Developing\"]', NULL, 0, NULL, '[\"uploads\\/observation-images\\/observation_6a0da79db03334.27966979.jpg\"]', '2026-05-20 17:22:53', '2026-05-20 17:22:53'),
(10, 18, 17, 35, '2026-05-26 23:31:00', 'Gave away toy', 1, '[\"Developing\",\"Not Mastered\"]', NULL, 0, NULL, '[]', '2026-05-27 03:34:04', '2026-05-27 03:34:04'),
(11, 18, 17, 35, '2026-06-07 02:14:00', 'Fs', 1, '[\"Not Mastered\"]', NULL, 0, NULL, '[]', '2026-06-07 06:22:32', '2026-06-07 06:22:32'),
(12, 18, 18, 35, '2026-10-12 12:06:33', 'drf', 1, NULL, NULL, 1, NULL, NULL, '2026-10-12 16:06:42', '2026-10-12 16:06:42');

-- --------------------------------------------------------

--
-- Table structure for table `observation_child`
--

DROP TABLE IF EXISTS `observation_child`;
CREATE TABLE IF NOT EXISTS `observation_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `observation_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `observation_child_observation_id_child_id_unique` (`observation_id`,`child_id`),
  KEY `observation_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `observation_child`
--

INSERT INTO `observation_child` (`id`, `observation_id`, `child_id`, `created_at`, `updated_at`) VALUES
(4, 3, 3, NULL, NULL),
(5, 3, 5, NULL, NULL),
(7, 5, 2, NULL, NULL),
(8, 6, 2, NULL, NULL),
(9, 7, 2, NULL, NULL),
(10, 8, 2, NULL, NULL),
(12, 10, 14, NULL, NULL),
(13, 11, 14, NULL, NULL),
(14, 12, 18, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `outings`
--

DROP TABLE IF EXISTS `outings`;
CREATE TABLE IF NOT EXISTS `outings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `staff_in_charge_id` bigint UNSIGNED DEFAULT NULL,
  `risk_assessment_item_id` bigint UNSIGNED DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `outing_date` date NOT NULL,
  `departure_time` time DEFAULT NULL,
  `return_time` time DEFAULT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `card_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `checklist` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `outings_staff_in_charge_id_foreign` (`staff_in_charge_id`),
  KEY `outings_risk_assessment_item_id_foreign` (`risk_assessment_item_id`),
  KEY `outings_nursery_id_outing_date_index` (`nursery_id`,`outing_date`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE IF NOT EXISTS `password_resets` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  KEY `password_resets_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`email`, `token`, `created_at`) VALUES
('shulemisreal@gmail.com', '$2y$10$LClv3b3CiGdjeetuuyuDSuMSu11FLhYDKtSi5sTUTPBPilmXBtruO', '2026-06-04 07:13:07'),
('emily180598paige@gmail.com', '$2y$10$3UYkwSF5JvLJja35uJUFKe9R0LIju5BHymEbS3WA5W4b1zQ0d9tNW', '2026-09-18 16:44:07'),
('m.taylor170474@ntlworld.com', '$2y$10$QfLKDFarSlT9d1qiqih1je5aa74XxvIMbFGMa1o1NiNLt6m8A341q', '2026-09-23 17:45:01');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `gateway` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_payment_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_transaction_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_intent_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `charge_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` int UNSIGNED DEFAULT NULL,
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `card_brand` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `card_last4` varchar(8) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'succeeded',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_payment_intent_id_unique` (`payment_intent_id`),
  UNIQUE KEY `payments_gateway_payment_id_unique` (`gateway_payment_id`),
  KEY `payments_nursery_id_foreign` (`nursery_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `nursery_id`, `gateway`, `gateway_payment_id`, `gateway_transaction_id`, `payment_intent_id`, `charge_id`, `amount`, `currency`, `card_brand`, `card_last4`, `status`, `description`, `receipt_url`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 3, NULL, NULL, NULL, 'pi_3TEUFPGM7LTtpFRP1ktOsGsd', 'pi_3TEUFPGM7LTtpFRP1ktOsGsd', 8100, 'GBP', 'visa', '4242', 'succeeded', 'Nursery monthly subscription', NULL, '2026-03-24 12:39:51', '2026-03-24 12:39:54', '2026-03-24 12:39:54'),
(2, 4, NULL, NULL, NULL, 'pi_3TKcDKGM7LTtpFRP0ayRbt3g', 'pi_3TKcDKGM7LTtpFRP0ayRbt3g', 10000, 'USD', 'visa', '4242', 'succeeded', 'Nursery monthly subscription', NULL, '2026-04-10 15:23:02', '2026-04-10 15:23:04', '2026-04-10 15:23:04'),
(9, 15, 'square', 'fVBV3c4JWJKDG8DHoGEXTZki2LHZY', '1BTKe8HN7sGCgK5nyPP9Lyw0HzCZY', 'fVBV3c4JWJKDG8DHoGEXTZki2LHZY', '1BTKe8HN7sGCgK5nyPP9Lyw0HzCZY', 7000, 'GBP', 'MASTERCARD', '5100', 'completed', 'Nursery monthly subscription', 'https://squareupsandbox.com/receipt/preview/fVBV3c4JWJKDG8DHoGEXTZki2LHZY', '2026-05-09 09:25:26', '2026-05-09 14:25:27', '2026-05-09 14:25:27'),
(11, 3, 'square', 'RK9oHTbubxcO5kq8vecOmYQYYReZY', 'zD2do0Zm8d42PzHX3EOvUfmEvRBZY', 'RK9oHTbubxcO5kq8vecOmYQYYReZY', 'zD2do0Zm8d42PzHX3EOvUfmEvRBZY', 10000, 'GBP', 'VISA', '4455', 'completed', 'Nursery monthly subscription', 'https://squareup.com/receipt/preview/RK9oHTbubxcO5kq8vecOmYQYYReZY', '2026-05-18 09:47:10', '2026-05-18 14:47:12', '2026-05-18 14:47:12'),
(12, 22, 'square', 'XRDUCENXIcjz7LYra0LNB4ver9TZY', 'PBWdOoMfFVIvMFaFtbsFdLgvAzaZY', 'XRDUCENXIcjz7LYra0LNB4ver9TZY', 'PBWdOoMfFVIvMFaFtbsFdLgvAzaZY', 8000, 'GBP', 'VISA', '5009', 'completed', 'Nursery monthly subscription', 'https://squareup.com/receipt/preview/XRDUCENXIcjz7LYra0LNB4ver9TZY', '2026-06-16 09:58:36', '2026-06-16 14:58:37', '2026-06-16 14:58:37');

-- --------------------------------------------------------

--
-- Table structure for table `payment_links`
--

DROP TABLE IF EXISTS `payment_links`;
CREATE TABLE IF NOT EXISTS `payment_links` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_amount` int UNSIGNED NOT NULL,
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gbp',
  `valid_until` date NOT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_links_token_unique` (`token`),
  KEY `payment_links_created_by_foreign` (`created_by`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `personal_access_tokens`
--

INSERT INTO `personal_access_tokens` (`id`, `tokenable_type`, `tokenable_id`, `name`, `token`, `abilities`, `last_used_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(2, 'App\\Models\\User', 12, 'NurseryFlow Flutter', '8b36e27d9b5dd6cad2356b5706c1a06f43fd4bc6c75ca8ceb5405c401cfc4835', '[\"*\"]', '2026-07-02 18:19:15', NULL, '2026-07-02 14:53:44', '2026-07-02 18:19:15'),
(6, 'App\\Models\\User', 12, 'NurseryFlow Flutter', '9380bd2547f246453872c029782d7b2695fec6bc19b1cf2d0150a19e4c5c9a83', '[\"*\"]', '2026-07-10 14:28:19', NULL, '2026-07-09 13:24:49', '2026-07-10 14:28:19'),
(8, 'App\\Models\\User', 35, 'NurseryFlow Flutter', '937b20acc95ce3d66742dfc48f10bb9d35c02aa759fc157ab6f2956915547f91', '[\"*\"]', '2026-08-06 21:32:15', NULL, '2026-07-14 13:58:29', '2026-08-06 21:32:15'),
(11, 'App\\Models\\User', 12, 'NurseryFlow Android', '1ac70a27622297f02fb1778be9df6c2407cc6b61cc6bf0de67dd19d97e2cc75a', '[\"*\"]', '2026-10-13 06:42:00', NULL, '2026-10-13 06:38:34', '2026-10-13 06:42:00'),
(13, 'App\\Models\\User', 12, 'NurseryFlow Android', 'e25dddd45152594df803ee001606bdb88dfa6e40b062de816fc7cd61b33b5aa7', '[\"*\"]', '2026-10-17 07:30:01', NULL, '2026-10-13 10:00:20', '2026-10-17 07:30:01'),
(14, 'App\\Models\\User', 12, 'NurseryFlow Android', '1a534865355df8be1f791b6b1728915ef143cb8333350221d43f8507a4643bc5', '[\"*\"]', '2026-10-14 06:21:52', NULL, '2026-10-14 06:21:22', '2026-10-14 06:21:52');

-- --------------------------------------------------------

--
-- Table structure for table `photos`
--

DROP TABLE IF EXISTS `photos`;
CREATE TABLE IF NOT EXISTS `photos` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `taken_at` datetime DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `add_to_portfolio` tinyint(1) NOT NULL DEFAULT '0',
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `photos_nursery_id_foreign` (`nursery_id`),
  KEY `photos_room_id_foreign` (`room_id`),
  KEY `photos_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `photos`
--

INSERT INTO `photos` (`id`, `nursery_id`, `room_id`, `user_id`, `taken_at`, `title`, `add_to_portfolio`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, NULL, 'Eie', 0, '[]', '2026-04-20 17:16:13', '2026-04-20 17:16:13'),
(2, 3, 3, 14, '2026-04-22 18:48:00', NULL, 0, '[]', '2026-04-22 22:51:15', '2026-04-22 22:51:15'),
(3, 3, 3, 14, '2026-04-22 18:48:00', NULL, 0, '[]', '2026-04-22 22:51:43', '2026-04-22 22:51:43'),
(7, 2, 2, 12, '2026-05-11 06:19:00', NULL, 0, '[\"uploads\\/photo-images\\/photo_6a01677b89e193.84155378.png\"]', '2026-05-11 10:22:03', '2026-05-11 10:22:03'),
(8, 18, 17, 35, '2026-05-26 23:31:00', NULL, 1, '[\"uploads\\/photo-images\\/photo_6a16212beb3d35.91813144.jpg\"]', '2026-05-27 03:39:39', '2026-05-27 03:39:39'),
(9, 18, 17, 35, '2026-06-07 02:14:00', 'Fd', 1, '[\"uploads\\/photo-images\\/photo_6a24c62a8f0ff2.10184068.jpg\"]', '2026-06-07 06:15:22', '2026-06-07 06:15:22'),
(10, 18, 17, 35, '2026-06-10 16:40:00', NULL, 1, '[\"uploads\\/photo-images\\/photo_6a2985f4bf5439.36273012.jpg\"]', '2026-06-10 20:42:44', '2026-06-10 20:42:44');

-- --------------------------------------------------------

--
-- Table structure for table `photo_child`
--

DROP TABLE IF EXISTS `photo_child`;
CREATE TABLE IF NOT EXISTS `photo_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `photo_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `photo_child_photo_id_child_id_unique` (`photo_id`,`child_id`),
  KEY `photo_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `photo_child`
--

INSERT INTO `photo_child` (`id`, `photo_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 2, '2026-04-20 17:16:13', '2026-04-20 17:16:13'),
(2, 2, 2, '2026-04-22 22:51:15', '2026-04-22 22:51:15'),
(3, 3, 2, '2026-04-22 22:51:43', '2026-04-22 22:51:43'),
(7, 7, 3, '2026-05-11 10:22:03', '2026-05-11 10:22:03'),
(8, 8, 14, '2026-05-27 03:39:39', '2026-05-27 03:39:39'),
(9, 9, 14, '2026-06-07 06:15:22', '2026-06-07 06:15:22'),
(10, 10, 14, '2026-06-10 20:42:44', '2026-06-10 20:42:44');

-- --------------------------------------------------------

--
-- Table structure for table `photo_pdf_drafts`
--

DROP TABLE IF EXISTS `photo_pdf_drafts`;
CREATE TABLE IF NOT EXISTS `photo_pdf_drafts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `photo_pdf_drafts_nursery_id_foreign` (`nursery_id`),
  KEY `photo_pdf_drafts_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `photo_pdf_drafts`
--

INSERT INTO `photo_pdf_drafts` (`id`, `nursery_id`, `user_id`, `name`, `image_path`, `sort_order`, `created_at`, `updated_at`) VALUES
(15, 18, 35, 'shulem', 'uploads/photo-pdf-drafts/photo_pdf_6a29d55a49a7f5.02939427.png', 1, '2026-06-11 02:21:30', '2026-06-11 02:21:30'),
(16, 18, 35, 'yitzchok', 'uploads/photo-pdf-drafts/photo_pdf_6a29d564eaeb69.48907237.png', 2, '2026-06-11 02:21:40', '2026-06-11 02:21:40');

-- --------------------------------------------------------

--
-- Table structure for table `photo_pdf_histories`
--

DROP TABLE IF EXISTS `photo_pdf_histories`;
CREATE TABLE IF NOT EXISTS `photo_pdf_histories` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pdf_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_count` smallint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `photo_pdf_histories_nursery_id_foreign` (`nursery_id`),
  KEY `photo_pdf_histories_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `photo_pdf_histories`
--

INSERT INTO `photo_pdf_histories` (`id`, `nursery_id`, `user_id`, `file_name`, `pdf_path`, `item_count`, `created_at`, `updated_at`) VALUES
(1, 2, 12, 'WeeklyChildPhoto-20260505-074720.pdf', 'uploads/photo-pdf-history/2/WeeklyChildPhoto-20260505-074720.pdf', 4, '2026-05-05 17:47:21', '2026-05-05 17:47:21'),
(3, 3, 14, 'WeeklyChildPhoto-20260511-135903.pdf', 'uploads/photo-pdf-history/3/WeeklyChildPhoto-20260511-135903.pdf', 1, '2026-05-11 17:59:03', '2026-05-11 17:59:03'),
(4, 18, 35, 'WeeklyChildPhoto-20260609-143442.pdf', 'uploads/photo-pdf-history/18/WeeklyChildPhoto-20260609-143442.pdf', 6, '2026-06-09 18:34:42', '2026-06-09 18:34:42'),
(5, 18, 35, 'WeeklyChildPhoto-20260610-222043.pdf', 'uploads/photo-pdf-history/18/WeeklyChildPhoto-20260610-222043.pdf', 1, '2026-06-11 02:20:44', '2026-06-11 02:20:44');

-- --------------------------------------------------------

--
-- Table structure for table `potties`
--

DROP TABLE IF EXISTS `potties`;
CREATE TABLE IF NOT EXISTS `potties` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED NOT NULL DEFAULT '0',
  `poo` tinyint(1) NOT NULL DEFAULT '0',
  `pee` tinyint(1) NOT NULL DEFAULT '0',
  `empty` tinyint(1) NOT NULL DEFAULT '0',
  `accident` tinyint(1) NOT NULL DEFAULT '0',
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `potties_nursery_id_foreign` (`nursery_id`),
  KEY `potties_room_id_foreign` (`room_id`),
  KEY `potties_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `potties`
--

INSERT INTO `potties` (`id`, `nursery_id`, `room_id`, `user_id`, `start_time`, `end_time`, `duration_minutes`, `poo`, `pee`, `empty`, `accident`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, '2026-04-21 13:36:00', '2026-04-21 13:36:00', 0, 0, 0, 1, 0, 'Eliezer Marelus: Potty', NULL, '[]', '2026-04-21 17:39:52', '2026-04-21 17:39:52'),
(2, 3, 3, 14, '2026-04-24 09:49:00', '2026-04-24 09:49:00', 0, 1, 0, 0, 0, 'Eliezer Marelus: Potty', NULL, '[]', '2026-04-24 13:55:12', '2026-04-24 13:55:12'),
(4, 2, 2, 12, '2026-05-11 06:19:00', '2026-05-11 06:19:00', 0, 1, 0, 0, 0, 'huzaifa: Potty', NULL, '[\"uploads\\/potty-images\\/potty_6a0167f5dec953.57766420.jpg\"]', '2026-05-11 10:24:05', '2026-05-11 10:24:05'),
(6, 18, 17, 35, '2026-06-07 02:14:00', '2026-06-07 02:14:00', 0, 1, 0, 0, 1, 'geli: Potty', NULL, '[]', '2026-06-07 06:23:08', '2026-06-07 06:23:08');

-- --------------------------------------------------------

--
-- Table structure for table `potty_child`
--

DROP TABLE IF EXISTS `potty_child`;
CREATE TABLE IF NOT EXISTS `potty_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `potty_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `potty_child_potty_id_child_id_unique` (`potty_id`,`child_id`),
  KEY `potty_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `potty_child`
--

INSERT INTO `potty_child` (`id`, `potty_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 2, '2026-04-21 17:39:52', '2026-04-21 17:39:52'),
(2, 2, 2, '2026-04-24 13:55:12', '2026-04-24 13:55:12'),
(4, 4, 3, '2026-05-11 10:24:05', '2026-05-11 10:24:05'),
(6, 6, 14, '2026-06-07 06:23:08', '2026-06-07 06:23:08');

-- --------------------------------------------------------

--
-- Table structure for table `pumpings`
--

DROP TABLE IF EXISTS `pumpings`;
CREATE TABLE IF NOT EXISTS `pumpings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED DEFAULT NULL,
  `bottle_label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `volume` decimal(6,2) DEFAULT NULL,
  `unit` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `side` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pumpings_nursery_id_room_id_index` (`nursery_id`,`room_id`),
  KEY `pumpings_nursery_id_recorded_at_index` (`nursery_id`,`recorded_at`)
) ;

--
-- Dumping data for table `pumpings`
--

INSERT INTO `pumpings` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `duration_minutes`, `bottle_label`, `volume`, `unit`, `side`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, '2026-04-13 10:24:00', 0, 'Rtg', 10.00, 'oz', 'both', '10 oz Expressed', NULL, '[]', '2026-04-13 14:27:56', '2026-04-13 14:27:56'),
(2, 2, 2, 12, '2026-05-05 07:48:00', 0, 'asdsad', 10.00, 'oz', 'both', '10 oz Expressed', NULL, '[]', '2026-05-05 17:50:47', '2026-05-05 17:50:47');

-- --------------------------------------------------------

--
-- Table structure for table `pumping_child`
--

DROP TABLE IF EXISTS `pumping_child`;
CREATE TABLE IF NOT EXISTS `pumping_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `pumping_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pumping_child_pumping_id_child_id_unique` (`pumping_id`,`child_id`),
  KEY `pumping_child_child_id_pumping_id_index` (`child_id`,`pumping_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pumping_child`
--

INSERT INTO `pumping_child` (`id`, `pumping_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, NULL, NULL),
(2, 1, 2, NULL, NULL),
(3, 2, 3, NULL, NULL),
(4, 2, 5, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `risk_assessment_checks`
--

DROP TABLE IF EXISTS `risk_assessment_checks`;
CREATE TABLE IF NOT EXISTS `risk_assessment_checks` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `risk_assessment_item_id` bigint UNSIGNED NOT NULL,
  `week_start_date` date NOT NULL,
  `mon` tinyint(1) NOT NULL DEFAULT '0',
  `tue` tinyint(1) NOT NULL DEFAULT '0',
  `wed` tinyint(1) NOT NULL DEFAULT '0',
  `thu` tinyint(1) NOT NULL DEFAULT '0',
  `fri` tinyint(1) NOT NULL DEFAULT '0',
  `action_taken` text COLLATE utf8mb4_unicode_ci,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ra_item_week_uniq` (`risk_assessment_item_id`,`week_start_date`),
  KEY `risk_assessment_checks_nursery_id_week_start_date_index` (`nursery_id`,`week_start_date`),
  KEY `risk_assessment_checks_updated_by_foreign` (`updated_by`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `risk_assessment_checks`
--

INSERT INTO `risk_assessment_checks` (`id`, `nursery_id`, `risk_assessment_item_id`, `week_start_date`, `mon`, `tue`, `wed`, `thu`, `fri`, `action_taken`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 2, 1, '2026-03-23', 1, 1, 1, 0, 0, NULL, 12, '2026-03-26 16:45:19', '2026-03-26 16:45:22'),
(2, 2, 2, '2026-03-23', 1, 0, 0, 0, 0, NULL, 12, '2026-03-26 16:45:25', '2026-03-26 16:45:25'),
(3, 2, 3, '2026-03-23', 1, 0, 0, 1, 0, 'on monday, things we good\r\ntuesday, its bad\r\nwednesday, very bad\r\nthursday very good', 12, '2026-03-26 16:45:26', '2026-03-26 16:45:47'),
(4, 2, 1, '2026-03-02', 1, 0, 0, 0, 0, 'sdqwdq', 12, '2026-03-27 16:49:43', '2026-03-27 16:49:49'),
(5, 2, 2, '2026-03-02', 1, 0, 0, 0, 0, NULL, 12, '2026-03-27 16:49:45', '2026-03-27 16:49:45'),
(6, 2, 3, '2026-03-02', 1, 0, 0, 0, 0, NULL, 12, '2026-03-27 16:49:46', '2026-03-27 16:49:46'),
(7, 2, 4, '2026-03-02', 1, 0, 0, 0, 0, 'qwdq', 12, '2026-03-27 16:49:47', '2026-03-27 16:49:51'),
(8, 3, 7, '2026-03-23', 1, 1, 1, 1, 1, NULL, 14, '2026-03-29 16:52:37', '2026-03-29 16:52:42'),
(9, 3, 8, '2026-03-23', 1, 1, 1, 1, 1, 'vdvdvg', 14, '2026-03-29 16:52:45', '2026-03-29 16:52:48'),
(10, 3, 7, '2026-04-13', 1, 1, 1, 1, 1, NULL, 14, '2026-04-13 16:07:50', '2026-04-13 16:07:55'),
(11, 3, 7, '2026-04-20', 1, 1, 1, 1, 1, NULL, 14, '2026-04-20 19:08:17', '2026-04-21 00:07:40'),
(14, 18, 12, '2026-05-18', 1, 0, 1, 1, 1, NULL, 38, '2026-05-20 00:19:06', '2026-05-20 17:23:20'),
(15, 18, 13, '2026-05-18', 0, 1, 0, 0, 0, NULL, 38, '2026-05-20 17:23:17', '2026-05-20 17:23:17'),
(16, 18, 12, '2026-05-25', 1, 1, 1, 1, 1, NULL, 35, '2026-05-26 15:59:24', '2026-05-29 04:41:33'),
(17, 18, 13, '2026-05-25', 1, 1, 1, 1, 1, NULL, 35, '2026-05-27 03:24:38', '2026-05-29 04:41:36'),
(18, 18, 12, '2026-05-11', 1, 1, 1, 1, 1, NULL, 35, '2026-05-29 04:41:48', '2026-05-29 04:41:49'),
(19, 18, 13, '2026-05-11', 1, 1, 1, 1, 1, NULL, 35, '2026-05-29 04:41:49', '2026-05-29 04:41:51'),
(20, 18, 12, '2026-06-01', 1, 1, 1, 0, 0, NULL, 35, '2026-06-07 05:48:07', '2026-06-07 05:48:07'),
(21, 18, 14, '2026-06-01', 0, 1, 0, 0, 1, NULL, 35, '2026-06-07 06:10:21', '2026-06-07 06:10:22'),
(22, 18, 13, '2026-06-01', 0, 0, 0, 0, 0, 'The', 35, '2026-06-07 06:10:25', '2026-06-07 06:10:25'),
(23, 18, 12, '2026-06-08', 0, 0, 0, 0, 0, NULL, 35, '2026-06-09 18:30:26', '2026-06-11 02:48:54'),
(24, 18, 13, '2026-06-08', 1, 1, 1, 1, 1, NULL, 35, '2026-06-09 18:30:35', '2026-06-09 18:30:46'),
(25, 18, 14, '2026-06-08', 1, 1, 1, 1, 1, NULL, 35, '2026-06-09 18:30:49', '2026-06-09 18:30:57'),
(26, 3, 7, '2026-06-15', 0, 0, 0, 0, 0, NULL, 14, '2026-06-15 03:00:02', '2026-06-15 03:00:15'),
(27, 18, 12, '2026-07-06', 1, 1, 1, 0, 0, NULL, 35, '2026-07-09 15:59:13', '2026-07-09 15:59:15'),
(28, 18, 12, '2026-07-13', 1, 1, 1, 1, 1, NULL, 35, '2026-07-13 16:43:18', '2026-07-16 16:35:25'),
(29, 18, 13, '2026-07-13', 1, 1, 1, 0, 0, NULL, 35, '2026-07-16 16:35:27', '2026-07-16 18:21:39');

-- --------------------------------------------------------

--
-- Table structure for table `risk_assessment_daily_entries`
--

DROP TABLE IF EXISTS `risk_assessment_daily_entries`;
CREATE TABLE IF NOT EXISTS `risk_assessment_daily_entries` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `risk_assessment_daily_log_id` bigint UNSIGNED NOT NULL,
  `risk_assessment_item_id` bigint UNSIGNED NOT NULL,
  `ticked` tinyint(1) NOT NULL DEFAULT '0',
  `note` text COLLATE utf8mb4_unicode_ci,
  `completed_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ra_daily_entry_uniq` (`risk_assessment_daily_log_id`,`risk_assessment_item_id`),
  KEY `ra_de_completed_idx` (`nursery_id`,`completed_by_user_id`,`completed_at`),
  KEY `ra_de_completed_by_fk` (`completed_by_user_id`),
  KEY `ra_de_item_fk` (`risk_assessment_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `risk_assessment_daily_logs`
--

DROP TABLE IF EXISTS `risk_assessment_daily_logs`;
CREATE TABLE IF NOT EXISTS `risk_assessment_daily_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `assessed_on` date NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ra_daily_log_uniq` (`nursery_id`,`assessed_on`,`room_id`),
  KEY `ra_dl_nursery_day_idx` (`nursery_id`,`assessed_on`),
  KEY `ra_dl_room_fk` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `risk_assessment_items`
--

DROP TABLE IF EXISTS `risk_assessment_items`;
CREATE TABLE IF NOT EXISTS `risk_assessment_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `area` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'indoor',
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `risk_assessment_items_nursery_id_area_sort_order_index` (`nursery_id`,`area`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `risk_assessment_items`
--

INSERT INTO `risk_assessment_items` (`id`, `nursery_id`, `title`, `area`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 2, 'Outdoor activity', 'indoor', 1, 1, '2026-03-26 16:44:38', '2026-03-26 16:44:38'),
(2, 2, 'Water Leakage', 'indoor', 2, 1, '2026-03-26 16:44:46', '2026-03-26 16:44:46'),
(3, 2, 'Kitchen cleaning', 'indoor', 3, 1, '2026-03-26 16:44:57', '2026-03-26 16:44:57'),
(4, 2, 'Plants watering', 'indoor', 4, 1, '2026-03-27 16:49:16', '2026-03-27 16:49:16'),
(7, 3, 'dvdv', 'indoor', 1, 1, '2026-03-29 16:52:25', '2026-03-29 16:52:25'),
(8, 3, 'vdedesvf', 'indoor', 2, 1, '2026-03-29 16:52:28', '2026-03-29 16:52:28'),
(9, 3, '5ggthynbyh56h65h56h', 'indoor', 3, 1, '2026-04-21 00:08:06', '2026-04-21 00:08:06'),
(12, 18, 'Check window', 'indoor', 1, 1, '2026-05-20 00:18:58', '2026-05-20 00:18:58'),
(13, 18, 'Check room temperature', 'indoor', 2, 1, '2026-05-20 00:39:33', '2026-05-20 00:39:33'),
(14, 18, 'Put on  sun cream', 'indoor', 3, 1, '2026-06-07 05:48:54', '2026-06-07 05:48:54');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

DROP TABLE IF EXISTS `rooms`;
CREATE TABLE IF NOT EXISTS `rooms` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `short_description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `capacity` int UNSIGNED DEFAULT NULL,
  `ratio_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ratio_teachers` int UNSIGNED DEFAULT NULL,
  `ratio_children` int UNSIGNED DEFAULT NULL,
  `ratio_time_from` time DEFAULT NULL,
  `ratio_time_to` time DEFAULT NULL,
  `ratio_time_teachers` int UNSIGNED DEFAULT NULL,
  `ratio_time_children` int UNSIGNED DEFAULT NULL,
  `age_group` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rooms_nursery_id_foreign` (`nursery_id`)
) ENGINE=InnoDB AUTO_INCREMENT=562 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `nursery_id`, `name`, `is_visible`, `short_description`, `capacity`, `ratio_type`, `ratio_teachers`, `ratio_children`, `ratio_time_from`, `ratio_time_to`, `ratio_time_teachers`, `ratio_time_children`, `age_group`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 'room1', 1, '54t45t', 11, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-03-20 14:44:25', '2026-03-20 14:44:25'),
(2, 2, 'room1', 1, '23', 23, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-03-20 14:49:04', '2026-04-29 14:55:13'),
(3, 3, '1', 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-03-20 15:04:43', '2026-03-20 15:04:43'),
(4, 4, 'terst', 1, NULL, 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-10 15:24:06', '2026-04-10 15:24:06'),
(8, 3, 'Rthh', 1, NULL, 52, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-20 19:20:48', '2026-04-20 19:20:48'),
(17, 18, 'red', 1, 'baby room', 9, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-12 15:45:57', '2026-05-12 15:45:57'),
(18, 18, 'Green', 1, 'Toddler room', 9, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-05-20 00:29:12', '2026-05-20 00:29:12'),
(19, 23, 'room 1', 1, 'on the right', 5, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-06-17 05:09:38', '2026-06-17 05:09:38');

-- --------------------------------------------------------

--
-- Table structure for table `room_user`
--

DROP TABLE IF EXISTS `room_user`;
CREATE TABLE IF NOT EXISTS `room_user` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_user_room_id_user_id_unique` (`room_id`,`user_id`),
  KEY `room_user_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_user`
--

INSERT INTO `room_user` (`id`, `room_id`, `user_id`, `created_at`, `updated_at`) VALUES
(1, 2, 13, '2026-03-20 14:50:08', '2026-03-20 14:50:08'),
(4, 17, 38, '2026-05-20 17:17:48', '2026-05-20 17:17:48'),
(5, 18, 40, '2026-05-26 16:59:13', '2026-05-26 16:59:13'),
(6, 17, 41, '2026-06-03 18:42:22', '2026-06-03 18:42:22'),
(7, 18, 41, '2026-06-03 18:42:22', '2026-06-03 18:42:22'),
(8, 17, 62, '2026-09-24 16:11:01', '2026-09-24 16:11:01');

-- --------------------------------------------------------

--
-- Table structure for table `safeguarding_concerns`
--

DROP TABLE IF EXISTS `safeguarding_concerns`;
CREATE TABLE IF NOT EXISTS `safeguarding_concerns` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED DEFAULT NULL,
  `reported_by` bigint UNSIGNED DEFAULT NULL,
  `occurred_at` datetime NOT NULL,
  `concern_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `concern_details` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `immediate_action` longtext COLLATE utf8mb4_unicode_ci,
  `designated_lead` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `external_referral` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `follow_up_on` date DEFAULT NULL,
  `confidential` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `safeguarding_concerns_child_id_foreign` (`child_id`),
  KEY `safeguarding_concerns_reported_by_foreign` (`reported_by`),
  KEY `safeguarding_concerns_nursery_id_status_follow_up_on_index` (`nursery_id`,`status`,`follow_up_on`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `signs`
--

DROP TABLE IF EXISTS `signs`;
CREATE TABLE IF NOT EXISTS `signs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `signed_at` datetime DEFAULT NULL,
  `sign_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `signs_nursery_id_foreign` (`nursery_id`),
  KEY `signs_room_id_foreign` (`room_id`),
  KEY `signs_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=484 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `signs`
--

INSERT INTO `signs` (`id`, `nursery_id`, `room_id`, `user_id`, `signed_at`, `sign_type`, `note`, `extra_note`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, NULL, 'sign_out', 'Skjx: Sign Out', NULL, '2026-03-20 15:36:03', '2026-03-20 15:36:03'),
(2, 3, 3, 14, NULL, 'sign_out', '<name>: Sign Out', NULL, '2026-03-22 10:34:20', '2026-03-22 10:34:20'),
(3, 2, 2, 12, '2026-03-26 09:55:00', 'sign_in', 'huzaifa: Sign In', 'test', '2026-03-26 16:49:46', '2026-03-26 16:49:46'),
(4, 2, 2, 12, '2026-03-26 10:49:00', 'sign_out', 'huzaifa: Sign Out', NULL, '2026-03-26 16:49:57', '2026-03-26 16:49:57'),
(5, 2, 2, 12, '2026-03-26 16:51:00', 'sign_in', 'huzaifa: Sign In', NULL, '2026-03-26 16:51:17', '2026-03-26 16:51:17'),
(6, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', NULL, '2026-03-26 16:52:00', '2026-03-26 16:52:00'),
(7, 2, 2, 12, '2026-03-27 09:43:00', 'sign_in', 'huzaifa: Sign In', NULL, '2026-03-27 16:52:18', '2026-03-27 16:52:18'),
(8, 2, 2, 12, '2026-03-27 11:52:00', 'sign_out', 'huzaifa: Sign Out', NULL, '2026-03-27 16:52:29', '2026-03-27 16:52:29'),
(9, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', NULL, '2026-03-28 17:07:53', '2026-03-28 17:07:53'),
(10, 2, 2, 12, NULL, 'sign_in', 'huzaifa: Sign In', NULL, '2026-03-29 01:46:56', '2026-03-29 01:46:56'),
(11, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', NULL, '2026-03-29 01:47:09', '2026-03-29 01:47:09'),
(12, 2, 2, 12, NULL, 'sign_in', 'huzaifa: Sign In', NULL, '2026-03-31 12:01:42', '2026-03-31 12:01:42'),
(13, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', NULL, '2026-03-31 12:02:31', '2026-03-31 12:02:31'),
(14, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-03-31 13:23:51', '2026-03-31 13:23:51'),
(15, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-03-31 13:25:08', '2026-03-31 13:25:08'),
(16, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-03-31 13:25:10', '2026-03-31 13:25:10'),
(17, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-03-31 13:25:10', '2026-03-31 13:25:10'),
(18, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-01 15:27:55', '2026-04-01 15:27:55'),
(19, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-01 15:27:57', '2026-04-01 15:27:57'),
(20, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-01 15:28:04', '2026-04-01 15:28:04'),
(27, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', 'testing', '2026-04-02 11:07:07', '2026-04-02 11:07:07'),
(28, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', NULL, '2026-04-02 11:09:15', '2026-04-02 11:09:15'),
(29, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', 'testing 2', '2026-04-02 11:10:08', '2026-04-02 11:10:08'),
(30, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', 'qqqqqq', '2026-04-02 11:11:48', '2026-04-02 11:11:48'),
(31, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', NULL, '2026-04-02 11:14:08', '2026-04-02 11:14:08'),
(32, 2, 2, 12, NULL, 'sign_in', 'huzaifa: Sign In', NULL, '2026-04-02 11:15:53', '2026-04-02 11:15:53'),
(33, 2, 2, 12, NULL, 'sign_in', 'huzaifa: Sign In', NULL, '2026-04-02 11:15:57', '2026-04-02 11:15:57'),
(34, 2, 2, 12, NULL, 'sign_out', 'huzaifa: Sign Out', NULL, '2026-04-02 11:16:37', '2026-04-02 11:16:37'),
(35, 3, 3, 14, NULL, 'sign_in', '<name>: Sign In', NULL, '2026-04-13 14:25:03', '2026-04-13 14:25:03'),
(36, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-13 14:28:33', '2026-04-13 14:28:33'),
(37, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-13 14:28:35', '2026-04-13 14:28:35'),
(38, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-13 14:28:35', '2026-04-13 14:28:35'),
(39, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-13 14:28:46', '2026-04-13 14:28:46'),
(40, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-13 14:28:48', '2026-04-13 14:28:48'),
(41, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-13 14:28:56', '2026-04-13 14:28:56'),
(42, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-13 14:28:58', '2026-04-13 14:28:58'),
(43, 3, 3, 14, NULL, 'sign_in', 'yanki chreiber: Sign In', NULL, '2026-04-13 15:32:07', '2026-04-13 15:32:07'),
(44, 3, 3, 14, NULL, 'sign_in', 'yanki chreiber: Sign In', NULL, '2026-04-13 15:33:03', '2026-04-13 15:33:03'),
(45, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-13 15:33:32', '2026-04-13 15:33:32'),
(46, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-13 15:33:33', '2026-04-13 15:33:33'),
(47, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-16 16:16:15', '2026-04-16 16:16:15'),
(48, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', 'he biijjnjmsdwc gfrb', '2026-04-16 16:16:57', '2026-04-16 16:16:57'),
(49, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-16 16:17:33', '2026-04-16 16:17:33'),
(50, 3, 3, 14, NULL, 'sign_in', 'yanki chreiber: Sign In', 'hi whats news', '2026-04-16 16:18:59', '2026-04-16 16:18:59'),
(51, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', 'any news', '2026-04-16 16:19:50', '2026-04-16 16:19:50'),
(52, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', 'any news', '2026-04-16 16:19:52', '2026-04-16 16:19:52'),
(53, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-17 14:08:27', '2026-04-17 14:08:27'),
(54, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-17 14:09:19', '2026-04-17 14:09:19'),
(55, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-17 14:09:32', '2026-04-17 14:09:32'),
(56, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-17 14:09:34', '2026-04-17 14:09:34'),
(57, 3, 3, 14, NULL, 'sign_in', 'Skjx: Sign In', NULL, '2026-04-17 14:36:16', '2026-04-17 14:36:16'),
(58, 2, 2, 12, NULL, 'sign_in', 'saif: Sign In', 'xx', '2026-04-18 12:18:31', '2026-04-18 12:18:31'),
(61, 2, 2, 12, NULL, 'sign_out', 'saif: Sign Out', NULL, '2026-04-18 13:38:04', '2026-04-18 13:38:04'),
(62, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-19 03:13:45', '2026-04-19 03:13:45'),
(63, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-19 03:14:15', '2026-04-19 03:14:15'),
(64, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-19 03:14:17', '2026-04-19 03:14:17'),
(65, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-19 03:14:17', '2026-04-19 03:14:17'),
(66, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-19 19:01:37', '2026-04-19 19:01:37'),
(67, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', 'lovley', '2026-04-19 19:02:37', '2026-04-19 19:02:37'),
(68, 3, 3, 14, NULL, 'sign_in', 'yanki chreiber: Sign In', NULL, '2026-04-20 00:38:43', '2026-04-20 00:38:43'),
(69, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 00:40:36', '2026-04-20 00:40:36'),
(70, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 00:40:38', '2026-04-20 00:40:38'),
(71, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 00:41:51', '2026-04-20 00:41:51'),
(72, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 03:54:28', '2026-04-20 03:54:28'),
(73, 2, 2, 12, NULL, 'sign_in', 'saif: Sign In', NULL, '2026-04-20 09:40:25', '2026-04-20 09:40:25'),
(74, 2, 2, 12, NULL, 'sign_out', 'saif: Sign Out', NULL, '2026-04-20 09:42:27', '2026-04-20 09:42:27'),
(75, 2, 2, 12, NULL, 'sign_out', 'saif: Sign Out', NULL, '2026-04-20 09:43:37', '2026-04-20 09:43:37'),
(76, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 13:42:17', '2026-04-20 13:42:17'),
(77, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 13:42:25', '2026-04-20 13:42:25'),
(78, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 13:46:01', '2026-04-20 13:46:01'),
(79, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 13:46:34', '2026-04-20 13:46:34'),
(80, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 13:57:00', '2026-04-20 13:57:00'),
(81, 2, 2, 12, NULL, 'sign_in', 'test test: Sign In', NULL, '2026-04-20 13:59:36', '2026-04-20 13:59:36'),
(82, 2, 2, 12, NULL, 'sign_out', 'test test: Sign Out', NULL, '2026-04-20 13:59:59', '2026-04-20 13:59:59'),
(83, 3, 3, 14, NULL, 'sign_in', 'yanki chreiber: Sign In', NULL, '2026-04-20 14:02:47', '2026-04-20 14:02:47'),
(84, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-20 14:03:06', '2026-04-20 14:03:06'),
(85, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-20 14:03:17', '2026-04-20 14:03:17'),
(86, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-20 14:03:27', '2026-04-20 14:03:27'),
(87, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-20 14:03:28', '2026-04-20 14:03:28'),
(88, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-20 14:03:28', '2026-04-20 14:03:28'),
(89, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-20 14:03:32', '2026-04-20 14:03:32'),
(90, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-20 14:04:10', '2026-04-20 14:04:10'),
(91, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-20 14:04:11', '2026-04-20 14:04:11'),
(92, 3, 3, 14, NULL, 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-04-20 14:04:13', '2026-04-20 14:04:13'),
(94, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:04:29', '2026-04-20 14:04:29'),
(95, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 14:04:31', '2026-04-20 14:04:31'),
(96, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:04:35', '2026-04-20 14:04:35'),
(97, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:04:36', '2026-04-20 14:04:36'),
(98, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:04:36', '2026-04-20 14:04:36'),
(99, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:04:38', '2026-04-20 14:04:38'),
(100, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:04:38', '2026-04-20 14:04:38'),
(101, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:04:44', '2026-04-20 14:04:44'),
(102, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:04:59', '2026-04-20 14:04:59'),
(103, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:00', '2026-04-20 14:05:00'),
(104, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:00', '2026-04-20 14:05:00'),
(105, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:01', '2026-04-20 14:05:01'),
(106, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:07', '2026-04-20 14:05:07'),
(107, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:07', '2026-04-20 14:05:07'),
(108, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:07', '2026-04-20 14:05:07'),
(109, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:08', '2026-04-20 14:05:08'),
(110, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:08', '2026-04-20 14:05:08'),
(111, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:08', '2026-04-20 14:05:08'),
(112, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:09', '2026-04-20 14:05:09'),
(113, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:10', '2026-04-20 14:05:10'),
(114, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:10', '2026-04-20 14:05:10'),
(115, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:10', '2026-04-20 14:05:10'),
(116, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:10', '2026-04-20 14:05:10'),
(117, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:11', '2026-04-20 14:05:11'),
(118, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:05:11', '2026-04-20 14:05:11'),
(119, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:07:06', '2026-04-20 14:07:06'),
(120, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:07:07', '2026-04-20 14:07:07'),
(121, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 14:08:13', '2026-04-20 14:08:13'),
(122, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:08:17', '2026-04-20 14:08:17'),
(123, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 14:13:10', '2026-04-20 14:13:10'),
(124, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:13:15', '2026-04-20 14:13:15'),
(125, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:22:21', '2026-04-20 14:22:21'),
(126, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 14:23:22', '2026-04-20 14:23:22'),
(127, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 17:14:57', '2026-04-20 17:14:57'),
(128, 3, 3, 14, NULL, 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-20 17:16:20', '2026-04-20 17:16:20'),
(129, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 19:07:18', '2026-04-20 19:07:18'),
(130, 3, 3, 14, NULL, 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 19:17:07', '2026-04-20 19:17:07'),
(131, 3, 3, 14, '2026-04-20 08:51:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-20 23:50:40', '2026-04-20 23:50:40'),
(132, 3, 3, 14, '2026-04-21 17:15:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-21 17:15:59', '2026-04-21 17:15:59'),
(133, 3, 3, 14, '2026-04-21 13:27:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-21 17:27:43', '2026-04-21 17:27:43'),
(134, 3, 3, 14, '2026-04-21 13:29:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-21 17:29:05', '2026-04-21 17:29:05'),
(135, 3, 3, 14, '2026-04-22 13:03:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-22 17:03:07', '2026-04-22 17:03:07'),
(136, 3, 3, 14, '2026-04-22 13:05:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-22 17:05:14', '2026-04-22 17:05:14'),
(137, 3, 3, 14, '2026-04-22 17:30:00', 'sign_in', 'yanki chreiber: Sign In', NULL, '2026-04-22 21:30:46', '2026-04-22 21:30:46'),
(138, 3, 3, 14, '2026-04-23 09:20:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-23 13:20:24', '2026-04-23 13:20:24'),
(139, 3, 3, 14, '2026-04-23 09:22:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-23 13:22:16', '2026-04-23 13:22:16'),
(145, 3, 3, 14, '2026-04-24 09:49:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-24 13:49:16', '2026-04-24 13:49:16'),
(146, 3, 3, 14, '2026-04-24 09:50:00', 'sign_in', 'Skjx: Sign In', NULL, '2026-04-24 13:50:41', '2026-04-24 13:50:41'),
(147, 3, 3, 14, '2026-04-24 09:50:00', 'sign_out', 'Skjx: Sign Out', NULL, '2026-04-24 13:50:58', '2026-04-24 13:50:58'),
(148, 3, 3, 14, '2026-04-24 09:54:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-24 13:54:09', '2026-04-24 13:54:09'),
(149, 3, 3, 14, '2026-04-24 09:54:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-24 13:54:52', '2026-04-24 13:54:52'),
(150, 3, 3, 14, '2026-04-24 09:57:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-24 13:57:19', '2026-04-24 13:57:19'),
(151, 3, 3, 14, '2026-04-24 10:01:00', 'sign_in', 'axWQEVG: Sign In', NULL, '2026-04-24 14:02:02', '2026-04-24 14:02:02'),
(152, 3, 3, 14, '2026-04-24 10:03:00', 'sign_out', 'axWQEVG: Sign Out', NULL, '2026-04-24 14:03:05', '2026-04-24 14:03:05'),
(153, 3, 3, 14, '2026-04-24 10:03:00', 'sign_out', 'axWQEVG: Sign Out', NULL, '2026-04-24 14:03:07', '2026-04-24 14:03:07'),
(154, 3, 3, 14, '2026-04-24 10:04:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-24 14:04:16', '2026-04-24 14:04:16'),
(155, 3, 3, 14, '2026-04-24 10:06:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-24 14:06:35', '2026-04-24 14:06:35'),
(156, 3, 3, 14, '2026-04-26 00:49:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-26 04:49:37', '2026-04-26 04:49:37'),
(157, 3, 3, 14, '2026-04-26 13:08:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-26 17:08:47', '2026-04-26 17:08:47'),
(171, 3, 3, 14, '2026-04-27 09:10:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-27 13:10:31', '2026-04-27 13:10:31'),
(172, 3, 3, 14, '2026-04-27 09:10:00', 'sign_in', 'axWQEVG: Sign In', NULL, '2026-04-27 13:10:38', '2026-04-27 13:10:38'),
(173, 3, 3, 14, '2026-04-27 09:10:00', 'sign_in', 'axWQEVG: Sign In', NULL, '2026-04-27 13:10:56', '2026-04-27 13:10:56'),
(174, 3, 3, 14, '2026-04-27 09:11:00', 'sign_in', 'Skjx: Sign In', NULL, '2026-04-27 13:11:04', '2026-04-27 13:11:04'),
(175, 3, 3, 14, '2026-04-27 09:11:00', 'sign_in', 'axWQEVG: Sign In', NULL, '2026-04-27 13:11:23', '2026-04-27 13:11:23'),
(180, 3, 3, 14, '2026-04-27 15:40:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-27 19:40:56', '2026-04-27 19:40:56'),
(181, 3, 3, 14, '2026-04-28 10:27:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-28 14:27:20', '2026-04-28 14:27:20'),
(182, 3, 3, 14, '2026-04-28 10:28:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-28 14:28:10', '2026-04-28 14:28:10'),
(183, 3, 3, 14, '2026-04-28 10:28:00', 'sign_out', 'axWQEVG: Sign Out', NULL, '2026-04-28 14:28:13', '2026-04-28 14:28:13'),
(184, 3, 3, 14, '2026-04-28 10:28:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-04-28 14:28:22', '2026-04-28 14:28:22'),
(185, 2, 2, 12, '2026-04-29 04:56:00', 'sign_in', 'huzaifa: Sign In', NULL, '2026-04-29 14:56:58', '2026-04-29 14:56:58'),
(186, 2, 2, 12, '2026-04-29 04:57:00', 'sign_out', 'huzaifa: Sign Out', NULL, '2026-04-29 14:57:55', '2026-04-29 14:57:55'),
(187, 2, 2, 12, '2026-04-29 05:13:00', 'sign_in', 'saif: Sign In', NULL, '2026-04-29 15:13:14', '2026-04-29 15:13:14'),
(188, 3, 3, 14, '2026-04-29 14:48:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-29 18:48:44', '2026-04-29 18:48:44'),
(189, 3, 3, 14, '2026-04-29 14:48:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-04-29 18:48:53', '2026-04-29 18:48:53'),
(190, 3, 3, 14, '2026-05-01 10:46:00', 'sign_in', 'Skjx: Sign In', NULL, '2026-05-01 14:46:40', '2026-05-01 14:46:40'),
(191, 3, 3, 14, '2026-05-01 10:46:00', 'sign_in', 'Skjx: Sign In', NULL, '2026-05-01 14:46:44', '2026-05-01 14:46:44'),
(192, 3, 3, 14, '2026-05-01 10:47:00', 'sign_out', 'Skjx: Sign Out', NULL, '2026-05-01 14:47:08', '2026-05-01 14:47:08'),
(193, 3, 3, 14, '2026-05-01 10:47:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-05-01 14:47:36', '2026-05-01 14:47:36'),
(194, 3, 3, 14, '2026-05-01 10:47:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-05-01 14:47:38', '2026-05-01 14:47:38'),
(195, 3, 3, 14, '2026-05-01 10:47:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-05-01 14:47:39', '2026-05-01 14:47:39'),
(196, 2, 2, 12, '2026-05-05 07:49:00', 'sign_in', 'huzaifa, saif: Sign In', NULL, '2026-05-05 17:49:06', '2026-05-05 17:49:06'),
(197, 2, 2, 12, '2026-05-05 07:52:00', 'sign_out', 'huzaifa, saif: Sign Out', NULL, '2026-05-05 17:52:46', '2026-05-05 17:52:46'),
(198, 2, 2, 12, '2026-05-05 07:55:00', 'sign_in', 'huzaifa, saif: Sign In', NULL, '2026-05-05 17:55:08', '2026-05-05 17:55:08'),
(199, 3, 3, 14, '2026-05-05 18:27:00', 'sign_in', 'axWQEVG, Eliezer Marelus: Sign In', NULL, '2026-05-05 22:27:51', '2026-05-05 22:27:51'),
(200, 3, 3, 14, '2026-05-05 18:27:00', 'sign_in', 'Skjx, yanki chreiber: Sign In', NULL, '2026-05-05 22:27:59', '2026-05-05 22:27:59'),
(201, 3, 3, 14, '2026-05-05 18:28:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-05 22:28:08', '2026-05-05 22:28:08'),
(202, 3, 3, 14, '2026-05-06 12:05:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx: Sign In', NULL, '2026-05-06 16:06:03', '2026-05-06 16:06:03'),
(203, 3, 3, 14, '2026-05-06 12:10:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx: Sign Out', NULL, '2026-05-06 16:10:33', '2026-05-06 16:10:33'),
(204, 3, 3, 14, '2026-05-06 12:29:00', 'sign_in', 'axWQEVG, Eliezer Marelus, yanki chreiber: Sign In', NULL, '2026-05-06 16:29:28', '2026-05-06 16:29:28'),
(205, 3, 3, 14, '2026-05-06 12:29:00', 'sign_out', 'axWQEVG, Eliezer Marelus, yanki chreiber: Sign Out', NULL, '2026-05-06 16:29:34', '2026-05-06 16:29:34'),
(206, 2, 2, 12, '2026-05-06 06:30:00', 'sign_in', 'huzaifa: Sign In', NULL, '2026-05-06 16:30:15', '2026-05-06 16:30:15'),
(207, 2, 2, 12, '2026-05-06 06:30:00', 'sign_out', 'huzaifa: Sign Out', NULL, '2026-05-06 16:30:31', '2026-05-06 16:30:31'),
(208, 2, 2, 12, '2026-05-06 06:32:00', 'sign_in', 'huzaifa: Sign In', NULL, '2026-05-06 16:32:59', '2026-05-06 16:32:59'),
(209, 3, 3, 14, '2026-05-06 12:41:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-05-06 16:41:31', '2026-05-06 16:41:31'),
(210, 3, 3, 14, '2026-05-06 12:41:00', 'sign_in', 'axWQEVG, Skjx, yanki chreiber: Sign In', NULL, '2026-05-06 16:41:36', '2026-05-06 16:41:36'),
(211, 3, 3, 14, '2026-05-06 12:44:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-06 16:44:26', '2026-05-06 16:44:26'),
(212, 3, 3, 14, '2026-05-06 13:01:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-06 17:01:55', '2026-05-06 17:01:55'),
(213, 3, 3, 14, '2026-05-06 13:01:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-06 17:01:59', '2026-05-06 17:01:59'),
(238, 3, 3, 14, '2026-05-10 15:45:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-05-10 19:45:29', '2026-05-10 19:45:29'),
(239, 3, 3, 14, '2026-05-10 15:46:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-05-10 19:46:21', '2026-05-10 19:46:21'),
(240, 3, 3, 14, '2026-05-10 16:39:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx: Sign In', NULL, '2026-05-10 20:39:32', '2026-05-10 20:39:32'),
(246, 2, 2, 12, '2026-05-11 06:19:00', 'sign_in', 'huzaifa: Sign In', NULL, '2026-05-11 10:19:43', '2026-05-11 10:19:43'),
(248, 2, 2, 12, '2026-05-11 16:09:00', 'sign_out', 'huzaifa: Sign Out', NULL, '2026-05-11 20:09:52', '2026-05-11 20:09:52'),
(249, 3, 3, 14, '2026-05-11 16:18:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-11 20:18:45', '2026-05-11 20:18:45'),
(250, 3, 3, 14, '2026-05-11 16:20:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-11 20:20:05', '2026-05-11 20:20:05'),
(251, 3, 3, 14, '2026-05-11 16:51:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-11 20:51:30', '2026-05-11 20:51:30'),
(252, 3, 3, 14, '2026-05-11 16:54:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-11 20:54:39', '2026-05-11 20:54:39'),
(253, 3, 3, 14, '2026-05-11 18:21:00', 'sign_in', 'axWQEVG, Skjx, yanki chreiber: Sign In', NULL, '2026-05-11 22:21:44', '2026-05-11 22:21:44'),
(254, 3, 3, 14, '2026-05-11 18:21:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-05-11 22:21:48', '2026-05-11 22:21:48'),
(255, 3, 3, 14, '2026-05-11 18:27:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-05-11 22:27:31', '2026-05-11 22:27:31'),
(256, 3, 3, 14, '2026-05-11 18:30:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-05-11 22:30:25', '2026-05-11 23:00:17'),
(257, 2, 2, 12, '2026-05-11 18:49:00', 'sign_in', 'huzaifa, saif, test test: Sign In', NULL, '2026-05-11 22:49:31', '2026-05-11 22:49:31'),
(258, 3, 3, 14, '2026-05-11 20:31:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-05-12 00:31:41', '2026-05-12 00:31:41'),
(259, 3, 3, 14, '2026-05-11 20:31:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-12 00:31:49', '2026-05-12 00:31:49'),
(260, 3, 3, 14, '2026-05-11 20:33:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-12 00:33:18', '2026-05-12 00:33:18'),
(261, 3, 3, 14, '2026-05-11 20:33:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-12 00:33:42', '2026-05-12 00:33:42'),
(262, 18, 17, 35, '2026-05-12 11:48:00', 'sign_in', 'geli: Sign In', NULL, '2026-05-12 15:48:48', '2026-05-12 15:48:48'),
(263, 18, 17, 35, '2026-05-12 11:50:00', 'sign_in', 'shulem: Sign In', NULL, '2026-05-12 15:50:32', '2026-05-12 15:50:32'),
(264, 18, 17, 35, '2026-05-12 11:56:00', 'sign_out', 'geli: Sign Out', NULL, '2026-05-12 15:56:42', '2026-05-12 15:56:42'),
(265, 3, 3, 14, '2026-05-12 12:09:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', 'he come late', '2026-05-12 16:09:47', '2026-05-12 16:09:47'),
(266, 18, 17, 35, '2026-05-12 12:13:00', 'sign_out', 'shulem: Sign Out', NULL, '2026-05-12 16:13:53', '2026-05-12 16:13:53'),
(267, 3, 3, 14, '2026-05-12 12:16:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx: Sign Out', NULL, '2026-05-12 16:16:37', '2026-05-12 16:16:37'),
(268, 3, 3, 14, '2026-05-12 12:16:00', 'sign_out', 'yanki chreiber: Sign Out', 'very not good  ?', '2026-05-12 16:16:59', '2026-05-12 16:16:59'),
(269, 3, 3, 14, '2026-05-12 14:33:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-12 18:33:56', '2026-05-12 18:33:56'),
(285, 3, 3, 14, '2026-05-17 13:18:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-17 17:18:52', '2026-05-17 17:18:52'),
(286, 3, 3, 14, '2026-05-17 14:44:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-17 18:44:07', '2026-05-17 18:44:07'),
(287, 3, 3, 14, '2026-05-17 14:46:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-17 18:46:07', '2026-05-17 18:46:07'),
(288, 3, 3, 14, '2026-05-17 14:47:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-17 18:47:16', '2026-05-17 18:47:16'),
(289, 3, 3, 14, '2026-05-17 14:48:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-17 18:48:52', '2026-05-17 18:48:52'),
(290, 3, 3, 14, '2026-05-17 15:21:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-17 19:21:52', '2026-05-17 19:21:52'),
(291, 3, 3, 14, '2026-05-17 20:19:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-18 00:19:47', '2026-05-18 00:19:47'),
(292, 3, 3, 14, '2026-05-18 11:01:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-18 15:01:39', '2026-05-18 15:01:39'),
(293, 3, 3, 14, '2026-05-18 11:06:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-18 15:06:39', '2026-05-18 15:06:39'),
(294, 3, 3, 14, '2026-05-18 11:38:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-18 15:39:01', '2026-05-18 15:39:01'),
(295, 2, 2, 12, '2026-05-18 13:45:00', 'sign_in', 'huzaifa: Sign In', NULL, '2026-05-18 17:45:17', '2026-05-18 17:45:17'),
(296, 2, 2, 12, '2026-05-18 13:45:00', 'sign_out', 'huzaifa: Sign Out', NULL, '2026-05-18 17:45:49', '2026-05-18 17:45:49'),
(297, 2, 2, 12, '2026-05-18 13:46:00', 'sign_in', 'huzaifa: Sign In', NULL, '2026-05-18 17:46:55', '2026-05-18 17:46:55'),
(298, 2, 2, 12, '2026-05-18 13:47:00', 'sign_out', 'huzaifa: Sign Out', NULL, '2026-05-18 17:47:09', '2026-05-18 17:47:09'),
(299, 3, 3, 14, '2026-05-18 14:16:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-18 18:16:52', '2026-05-18 18:16:52'),
(300, 3, 3, 14, '2026-05-18 17:40:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-18 21:40:22', '2026-05-18 21:40:22'),
(301, 3, 3, 14, '2026-05-18 17:42:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-18 21:42:34', '2026-05-18 21:42:34'),
(310, 18, 18, 35, '2026-05-19 20:44:00', 'sign_in', 'Yitzchok: Sign In', NULL, '2026-05-20 00:44:20', '2026-05-20 00:44:20'),
(311, 18, 17, 35, '2026-05-19 20:51:00', 'sign_in', 'geli: Sign In', NULL, '2026-05-20 00:51:09', '2026-05-20 00:51:09'),
(312, 18, 17, 35, '2026-05-19 20:51:00', 'sign_in', 'shulem: Sign In', NULL, '2026-05-20 00:51:13', '2026-05-20 00:51:13'),
(313, 18, 17, 38, '2026-05-20 13:19:00', 'sign_in', 'shulem: Sign In', NULL, '2026-05-20 17:19:57', '2026-05-20 17:19:57'),
(314, 18, 18, 38, '2026-05-20 13:19:00', 'sign_in', 'Yitzchok: Sign In', NULL, '2026-05-20 17:19:57', '2026-05-20 17:19:57'),
(315, 2, 2, 12, '2026-05-26 10:54:00', 'sign_in', 'huzaifa: Sign In', NULL, '2026-05-26 14:54:17', '2026-05-26 14:54:17'),
(316, 18, 17, 35, '2026-05-26 11:52:00', 'sign_in', 'geli: Sign In', NULL, '2026-05-26 15:52:22', '2026-05-26 15:52:22'),
(317, 18, 17, 35, '2026-05-26 12:19:00', 'sign_in', 'shulem: Sign In', NULL, '2026-05-26 16:19:41', '2026-05-26 16:19:41'),
(318, 18, 18, 35, '2026-05-26 12:19:00', 'sign_in', 'Yitzchok: Sign In', NULL, '2026-05-26 16:19:51', '2026-05-26 16:19:51'),
(319, 18, 17, 35, '2026-05-26 12:19:00', 'sign_out', 'geli, shulem: Sign Out', NULL, '2026-05-26 16:19:57', '2026-05-26 16:19:57'),
(320, 18, 18, 35, '2026-05-26 12:19:00', 'sign_out', 'Yitzchok: Sign Out', NULL, '2026-05-26 16:20:00', '2026-05-26 16:20:00'),
(321, 3, 3, 14, '2026-05-26 12:58:00', 'sign_in', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In', NULL, '2026-05-26 16:58:17', '2026-05-26 16:58:17'),
(322, 18, 17, 40, '2026-05-26 13:00:00', 'sign_in', 'geli, shulem: Sign In', NULL, '2026-05-26 17:00:17', '2026-05-26 17:00:17'),
(323, 18, 18, 40, '2026-05-26 13:00:00', 'sign_in', 'Yitzchok: Sign In', NULL, '2026-05-26 17:00:17', '2026-05-26 17:00:17'),
(324, 18, 17, 40, '2026-05-26 13:00:00', 'sign_out', 'geli, shulem: Sign Out', NULL, '2026-05-26 17:00:24', '2026-05-26 17:00:24'),
(325, 18, 18, 40, '2026-05-26 13:00:00', 'sign_out', 'Yitzchok: Sign Out', NULL, '2026-05-26 17:00:27', '2026-05-26 17:00:27'),
(326, 3, 3, 14, '2026-05-26 13:02:00', 'sign_out', 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out', NULL, '2026-05-26 17:02:14', '2026-05-26 17:02:14'),
(327, 18, 17, 35, '2026-05-26 23:25:00', 'sign_in', 'geli: Sign In', NULL, '2026-05-27 03:25:58', '2026-05-27 03:25:58'),
(328, 18, 17, 35, '2026-05-26 23:54:00', 'sign_out', 'geli: Sign Out', NULL, '2026-05-27 03:54:06', '2026-05-27 03:54:06'),
(329, 18, 18, 40, '2026-05-27 13:41:00', 'sign_in', 'Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In', NULL, '2026-05-27 17:42:00', '2026-05-27 17:42:00'),
(330, 18, 17, 40, '2026-05-27 13:41:00', 'sign_in', 'geli: Sign In', NULL, '2026-05-27 17:42:00', '2026-05-27 17:42:00'),
(331, 18, 18, 40, '2026-05-27 13:42:00', 'sign_out', 'Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign Out', NULL, '2026-05-27 17:42:05', '2026-05-27 17:42:05'),
(332, 18, 17, 40, '2026-05-27 13:42:00', 'sign_out', 'geli: Sign Out', NULL, '2026-05-27 17:42:06', '2026-05-27 17:42:06'),
(333, 3, 3, 14, '2026-06-02 01:51:00', 'sign_in', 'Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In', NULL, '2026-06-02 05:51:52', '2026-06-02 05:51:52'),
(334, 3, 3, 14, '2026-06-02 01:52:00', 'sign_out', 'Eliezer Marelus, moishi marelus, yanki chreiber...: Sign Out', NULL, '2026-06-02 05:52:40', '2026-06-02 05:52:40'),
(335, 18, 18, 35, '2026-06-07 01:52:00', 'sign_in', 'Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In', NULL, '2026-06-07 05:52:34', '2026-06-07 05:52:34'),
(336, 18, 17, 35, '2026-06-07 01:52:00', 'sign_in', 'geli: Sign In', NULL, '2026-06-07 05:52:34', '2026-06-07 05:52:34'),
(337, 18, 18, 35, '2026-06-07 02:24:00', 'sign_out', 'Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign Out', NULL, '2026-06-07 06:24:45', '2026-06-07 06:24:45'),
(338, 18, 17, 35, '2026-06-07 02:24:00', 'sign_out', 'geli: Sign Out', NULL, '2026-06-07 06:24:46', '2026-06-07 06:24:46'),
(339, 3, 3, 14, '2026-06-07 14:22:00', 'sign_in', 'Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In', NULL, '2026-06-07 18:22:21', '2026-06-07 18:22:21'),
(340, 18, 18, 35, '2026-06-09 12:16:00', 'sign_in', 'Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In', NULL, '2026-06-09 16:16:52', '2026-06-09 16:16:52'),
(341, 18, 17, 35, '2026-06-09 12:16:00', 'sign_in', 'geli: Sign In', NULL, '2026-06-09 16:16:52', '2026-06-09 16:16:52'),
(342, 18, 17, 35, '2026-06-10 16:40:00', 'sign_in', 'geli: Sign In', NULL, '2026-06-10 20:40:40', '2026-06-10 20:40:40'),
(343, 18, 18, 35, '2026-06-10 22:41:00', 'sign_in', 'Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In', NULL, '2026-06-11 02:41:17', '2026-06-11 02:41:17'),
(344, 3, 3, 14, '2026-06-14 22:50:00', 'sign_in', 'moishi marelus: Sign In', NULL, '2026-06-15 02:50:54', '2026-06-15 02:50:54'),
(345, 3, 3, 14, '2026-06-14 22:51:00', 'sign_in', 'yanki chreiber: Sign In', NULL, '2026-06-15 02:51:21', '2026-06-15 02:51:21'),
(346, 3, 3, 14, '2026-06-14 22:52:00', 'sign_out', 'moishi marelus, yanki chreiber: Sign Out', NULL, '2026-06-15 02:52:34', '2026-06-15 02:52:34'),
(347, 3, 3, 14, '2026-06-14 23:02:00', 'sign_in', 'moishi marelus: Sign In', NULL, '2026-06-15 03:02:28', '2026-06-15 03:02:28'),
(348, 3, 3, 14, '2026-06-14 23:03:00', 'sign_out', 'moishi marelus: Sign Out', NULL, '2026-06-15 03:03:23', '2026-06-15 03:03:23'),
(349, 3, 3, 14, '2026-06-14 23:05:00', 'sign_in', 'Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In', NULL, '2026-06-15 03:05:39', '2026-06-15 03:05:39'),
(350, 3, 3, 14, '2026-06-14 23:06:00', 'sign_out', 'Eliezer Marelus, moishi marelus, yanki chreiber...: Sign Out', NULL, '2026-06-15 03:06:37', '2026-06-15 03:06:37'),
(351, 3, 3, 14, '2026-06-14 23:06:00', 'sign_in', 'Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In', NULL, '2026-06-15 03:06:52', '2026-06-15 03:06:52'),
(352, 23, 19, 45, '2026-06-17 01:11:00', 'sign_in', 'chaim silbiger: Sign In', NULL, '2026-06-17 05:10:49', '2026-06-17 05:10:49'),
(353, 23, 19, 45, '2026-06-17 01:12:00', 'sign_out', 'chaim silbiger: Sign Out', NULL, '2026-06-17 05:12:09', '2026-06-17 05:12:09'),
(354, 23, 19, 45, '2026-06-24 20:11:00', 'sign_in', 'chaim silbiger: Sign In', NULL, '2026-06-25 00:11:34', '2026-06-25 00:11:34'),
(355, 3, 3, 14, '2026-07-02 13:15:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-07-02 17:15:30', '2026-07-02 17:15:30'),
(356, 3, 3, 14, '2026-07-02 18:32:00', 'sign_in', 'moishi marelus, yanki chreiber, yossi khane: Sign In', NULL, '2026-07-02 22:32:15', '2026-07-02 22:32:15'),
(357, 3, 3, 14, '2026-07-02 18:32:00', 'sign_out', 'Eliezer Marelus, moishi marelus, yanki chreiber...: Sign Out', NULL, '2026-07-02 22:32:25', '2026-07-02 22:32:25'),
(359, 3, 3, 14, '2026-07-06 11:51:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-07-06 15:51:25', '2026-07-06 15:51:25'),
(360, 3, 3, 14, '2026-07-06 12:19:00', 'sign_in', 'moishi marelus: Sign In', NULL, '2026-07-06 16:19:55', '2026-07-06 16:19:55'),
(361, 3, 3, 14, '2026-07-07 09:44:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-07-07 13:44:30', '2026-07-07 13:44:30'),
(362, 3, 3, 14, '2026-07-08 19:42:31', 'sign_in', NULL, NULL, '2026-07-08 23:42:32', '2026-07-08 23:42:32'),
(363, 3, 3, 14, '2026-07-09 10:01:00', 'sign_in', 'Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In', NULL, '2026-07-09 14:01:16', '2026-07-09 14:01:16'),
(364, 18, 18, 35, '2026-07-09 11:31:00', 'sign_in', 'Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In', NULL, '2026-07-09 15:31:50', '2026-07-09 15:31:50'),
(365, 18, 17, 35, '2026-07-09 11:31:00', 'sign_in', 'geli: Sign In', NULL, '2026-07-09 15:31:50', '2026-07-09 15:31:50'),
(366, 3, 3, 14, '2026-07-09 11:53:34', 'sign_in', NULL, NULL, '2026-07-09 15:53:36', '2026-07-09 15:53:36'),
(367, 3, 3, 14, '2026-07-09 13:04:37', 'sign_in', NULL, NULL, '2026-07-09 17:04:51', '2026-07-09 17:04:51'),
(368, 3, 3, 14, '2026-07-13 18:09:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-07-13 22:09:35', '2026-07-13 22:09:35'),
(369, 3, 3, 14, '2026-07-13 18:10:00', 'sign_in', 'moishi marelus: Sign In', NULL, '2026-07-13 22:10:31', '2026-07-13 22:10:31'),
(370, 3, 3, 14, '2026-07-14 17:47:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-07-14 21:48:00', '2026-07-14 21:48:00'),
(371, 3, 3, 14, '2026-07-14 17:48:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-07-14 21:48:31', '2026-07-14 21:48:31'),
(372, 3, 3, 14, '2026-07-14 17:48:00', 'sign_out', 'Eliezer Marelus: Sign Out', NULL, '2026-07-14 21:49:08', '2026-07-14 21:49:08'),
(373, 3, 3, 14, '2026-09-07 19:25:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-09-07 23:25:12', '2026-09-07 23:25:12'),
(374, 3, 3, 14, '2026-09-07 19:52:00', 'sign_in', 'yossi khane: Sign In', NULL, '2026-09-07 23:52:46', '2026-09-07 23:52:46'),
(375, 3, 3, 14, '2026-09-10 15:07:00', 'sign_in', 'moishi marelus: Sign In', NULL, '2026-09-10 19:07:34', '2026-09-10 19:07:34'),
(376, 3, 3, 14, '2026-09-10 15:07:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-09-10 19:07:49', '2026-09-10 19:07:49'),
(378, 3, 3, 14, '2026-09-11 10:41:00', 'sign_in', 'Eliezer Marelus: Sign In', NULL, '2026-09-11 14:41:40', '2026-09-11 14:41:40'),
(379, 2, 2, 12, '2026-09-16 08:32:00', 'sign_in', 'saif: Sign In', NULL, '2026-09-16 12:32:51', '2026-09-16 12:32:51'),
(380, 3, 3, 14, '2026-09-17 10:31:00', 'sign_in', 'Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In', NULL, '2026-09-17 14:31:50', '2026-09-17 14:31:50'),
(381, 3, 3, 14, '2026-09-17 10:31:00', 'sign_out', 'Eliezer Marelus, yanki chreiber: Sign Out', NULL, '2026-09-17 14:31:58', '2026-09-17 14:31:58'),
(382, 18, 17, 35, '2026-09-17 14:41:00', 'sign_in', 'geli: Sign In', NULL, '2026-09-17 18:41:36', '2026-09-17 18:41:36'),
(383, 3, 3, 14, '2026-09-23 21:30:00', 'sign_in', 'yanki chreiber: Sign In', NULL, '2026-09-24 01:30:40', '2026-09-24 01:30:40'),
(384, 3, 3, 14, '2026-09-23 21:32:00', 'sign_out', 'yanki chreiber: Sign Out', NULL, '2026-09-24 01:32:28', '2026-09-24 01:32:28'),
(385, 3, 3, 14, '2026-09-23 21:42:00', 'sign_in', 'yanki chreiber: Sign In', NULL, '2026-09-24 01:42:08', '2026-09-24 01:42:08'),
(386, 2, 2, 12, '2026-09-24 10:15:00', 'sign_in', 'huzaifa a: Sign In', NULL, '2026-09-24 14:15:52', '2026-09-24 14:15:52'),
(387, 18, 18, 35, '2026-09-24 12:00:00', 'sign_in', 'Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In', NULL, '2026-09-24 16:00:53', '2026-09-24 16:00:53'),
(388, 18, 17, 35, '2026-09-24 12:00:00', 'sign_in', 'geli: Sign In', NULL, '2026-09-24 16:00:54', '2026-09-24 16:00:54'),
(389, 3, 3, 14, '2026-10-11 20:53:53', 'sign_in', NULL, NULL, '2026-10-12 00:53:53', '2026-10-12 00:53:53'),
(390, 18, 18, 35, '2026-10-12 12:00:20', 'sign_in', NULL, NULL, '2026-10-12 16:00:20', '2026-10-12 16:00:20'),
(391, 2, 2, 12, '2026-10-13 12:50:00', 'sign_in', NULL, NULL, '2026-10-13 07:50:40', '2026-10-13 07:50:40'),
(392, 2, 2, 12, '2026-10-14 10:38:00', 'sign_in', NULL, NULL, '2026-10-14 05:38:53', '2026-10-14 05:38:53'),
(393, 2, 2, 12, '2026-10-14 10:38:00', 'sign_in', 'Hjh', NULL, '2026-10-14 05:39:07', '2026-10-14 05:39:07');

-- --------------------------------------------------------

--
-- Table structure for table `sign_child`
--

DROP TABLE IF EXISTS `sign_child`;
CREATE TABLE IF NOT EXISTS `sign_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `sign_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sign_child_sign_id_foreign` (`sign_id`),
  KEY `sign_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=663 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sign_child`
--

INSERT INTO `sign_child` (`id`, `sign_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-03-20 15:36:03', '2026-03-20 15:36:03'),
(2, 2, 1, '2026-03-22 10:34:20', '2026-03-22 10:34:20'),
(3, 2, 2, '2026-03-22 10:34:20', '2026-03-22 10:34:20'),
(4, 3, 3, '2026-03-26 16:49:46', '2026-03-26 16:49:46'),
(5, 4, 3, '2026-03-26 16:49:57', '2026-03-26 16:49:57'),
(6, 5, 3, '2026-03-26 16:51:17', '2026-03-26 16:51:17'),
(7, 6, 3, '2026-03-26 16:52:00', '2026-03-26 16:52:00'),
(8, 7, 3, '2026-03-27 16:52:18', '2026-03-27 16:52:18'),
(9, 8, 3, '2026-03-27 16:52:29', '2026-03-27 16:52:29'),
(10, 9, 3, '2026-03-28 17:07:53', '2026-03-28 17:07:53'),
(11, 10, 3, '2026-03-29 01:46:56', '2026-03-29 01:46:56'),
(12, 11, 3, '2026-03-29 01:47:09', '2026-03-29 01:47:09'),
(13, 12, 3, '2026-03-31 12:01:42', '2026-03-31 12:01:42'),
(14, 13, 3, '2026-03-31 12:02:31', '2026-03-31 12:02:31'),
(15, 14, 2, '2026-03-31 13:23:51', '2026-03-31 13:23:51'),
(16, 15, 2, '2026-03-31 13:25:08', '2026-03-31 13:25:08'),
(17, 16, 2, '2026-03-31 13:25:10', '2026-03-31 13:25:10'),
(18, 17, 2, '2026-03-31 13:25:10', '2026-03-31 13:25:10'),
(19, 18, 2, '2026-04-01 15:27:55', '2026-04-01 15:27:55'),
(20, 19, 2, '2026-04-01 15:27:57', '2026-04-01 15:27:57'),
(21, 20, 2, '2026-04-01 15:28:04', '2026-04-01 15:28:04'),
(28, 27, 3, '2026-04-02 11:07:07', '2026-04-02 11:07:07'),
(29, 28, 3, '2026-04-02 11:09:15', '2026-04-02 11:09:15'),
(30, 29, 3, '2026-04-02 11:10:08', '2026-04-02 11:10:08'),
(31, 30, 3, '2026-04-02 11:11:48', '2026-04-02 11:11:48'),
(32, 31, 3, '2026-04-02 11:14:08', '2026-04-02 11:14:08'),
(33, 32, 3, '2026-04-02 11:15:53', '2026-04-02 11:15:53'),
(34, 33, 3, '2026-04-02 11:15:57', '2026-04-02 11:15:57'),
(35, 34, 3, '2026-04-02 11:16:37', '2026-04-02 11:16:37'),
(36, 35, 1, '2026-04-13 14:25:03', '2026-04-13 14:25:03'),
(37, 35, 2, '2026-04-13 14:25:03', '2026-04-13 14:25:03'),
(38, 36, 2, '2026-04-13 14:28:33', '2026-04-13 14:28:33'),
(39, 37, 2, '2026-04-13 14:28:35', '2026-04-13 14:28:35'),
(40, 38, 2, '2026-04-13 14:28:35', '2026-04-13 14:28:35'),
(41, 39, 2, '2026-04-13 14:28:46', '2026-04-13 14:28:46'),
(42, 40, 2, '2026-04-13 14:28:48', '2026-04-13 14:28:48'),
(43, 41, 2, '2026-04-13 14:28:56', '2026-04-13 14:28:56'),
(44, 42, 2, '2026-04-13 14:28:58', '2026-04-13 14:28:58'),
(45, 43, 4, '2026-04-13 15:32:07', '2026-04-13 15:32:07'),
(46, 44, 4, '2026-04-13 15:33:03', '2026-04-13 15:33:03'),
(47, 45, 4, '2026-04-13 15:33:32', '2026-04-13 15:33:32'),
(48, 46, 4, '2026-04-13 15:33:33', '2026-04-13 15:33:33'),
(49, 47, 2, '2026-04-16 16:16:15', '2026-04-16 16:16:15'),
(50, 48, 2, '2026-04-16 16:16:57', '2026-04-16 16:16:57'),
(51, 49, 2, '2026-04-16 16:17:33', '2026-04-16 16:17:33'),
(52, 50, 4, '2026-04-16 16:18:59', '2026-04-16 16:18:59'),
(53, 51, 4, '2026-04-16 16:19:50', '2026-04-16 16:19:50'),
(54, 52, 4, '2026-04-16 16:19:52', '2026-04-16 16:19:52'),
(55, 53, 2, '2026-04-17 14:08:27', '2026-04-17 14:08:27'),
(56, 54, 2, '2026-04-17 14:09:19', '2026-04-17 14:09:19'),
(57, 55, 2, '2026-04-17 14:09:32', '2026-04-17 14:09:32'),
(58, 56, 2, '2026-04-17 14:09:34', '2026-04-17 14:09:34'),
(59, 57, 1, '2026-04-17 14:36:16', '2026-04-17 14:36:16'),
(60, 58, 5, '2026-04-18 12:18:31', '2026-04-18 12:18:31'),
(63, 61, 5, '2026-04-18 13:38:04', '2026-04-18 13:38:04'),
(64, 62, 2, '2026-04-19 03:13:45', '2026-04-19 03:13:45'),
(65, 63, 2, '2026-04-19 03:14:15', '2026-04-19 03:14:15'),
(66, 64, 2, '2026-04-19 03:14:17', '2026-04-19 03:14:17'),
(67, 65, 2, '2026-04-19 03:14:17', '2026-04-19 03:14:17'),
(68, 66, 2, '2026-04-19 19:01:37', '2026-04-19 19:01:37'),
(69, 67, 2, '2026-04-19 19:02:37', '2026-04-19 19:02:37'),
(70, 68, 4, '2026-04-20 00:38:43', '2026-04-20 00:38:43'),
(71, 69, 2, '2026-04-20 00:40:36', '2026-04-20 00:40:36'),
(72, 70, 2, '2026-04-20 00:40:38', '2026-04-20 00:40:38'),
(73, 71, 2, '2026-04-20 00:41:51', '2026-04-20 00:41:51'),
(74, 72, 2, '2026-04-20 03:54:28', '2026-04-20 03:54:28'),
(75, 73, 5, '2026-04-20 09:40:25', '2026-04-20 09:40:25'),
(76, 74, 5, '2026-04-20 09:42:27', '2026-04-20 09:42:27'),
(77, 75, 5, '2026-04-20 09:43:37', '2026-04-20 09:43:37'),
(78, 76, 2, '2026-04-20 13:42:17', '2026-04-20 13:42:17'),
(79, 77, 2, '2026-04-20 13:42:25', '2026-04-20 13:42:25'),
(80, 78, 2, '2026-04-20 13:46:01', '2026-04-20 13:46:01'),
(81, 79, 2, '2026-04-20 13:46:34', '2026-04-20 13:46:34'),
(82, 80, 2, '2026-04-20 13:57:00', '2026-04-20 13:57:00'),
(83, 81, 8, '2026-04-20 13:59:36', '2026-04-20 13:59:36'),
(84, 82, 8, '2026-04-20 13:59:59', '2026-04-20 13:59:59'),
(85, 83, 4, '2026-04-20 14:02:47', '2026-04-20 14:02:47'),
(86, 84, 4, '2026-04-20 14:03:06', '2026-04-20 14:03:06'),
(87, 85, 4, '2026-04-20 14:03:17', '2026-04-20 14:03:17'),
(88, 86, 4, '2026-04-20 14:03:27', '2026-04-20 14:03:27'),
(89, 87, 4, '2026-04-20 14:03:28', '2026-04-20 14:03:28'),
(90, 88, 4, '2026-04-20 14:03:28', '2026-04-20 14:03:28'),
(91, 89, 4, '2026-04-20 14:03:32', '2026-04-20 14:03:32'),
(92, 90, 4, '2026-04-20 14:04:10', '2026-04-20 14:04:10'),
(93, 91, 4, '2026-04-20 14:04:11', '2026-04-20 14:04:11'),
(94, 92, 4, '2026-04-20 14:04:13', '2026-04-20 14:04:13'),
(96, 94, 2, '2026-04-20 14:04:29', '2026-04-20 14:04:29'),
(97, 95, 2, '2026-04-20 14:04:31', '2026-04-20 14:04:31'),
(98, 96, 2, '2026-04-20 14:04:35', '2026-04-20 14:04:35'),
(99, 97, 2, '2026-04-20 14:04:36', '2026-04-20 14:04:36'),
(100, 98, 2, '2026-04-20 14:04:36', '2026-04-20 14:04:36'),
(101, 99, 2, '2026-04-20 14:04:38', '2026-04-20 14:04:38'),
(102, 100, 2, '2026-04-20 14:04:38', '2026-04-20 14:04:38'),
(103, 101, 2, '2026-04-20 14:04:44', '2026-04-20 14:04:44'),
(104, 102, 2, '2026-04-20 14:04:59', '2026-04-20 14:04:59'),
(105, 103, 2, '2026-04-20 14:05:00', '2026-04-20 14:05:00'),
(106, 104, 2, '2026-04-20 14:05:00', '2026-04-20 14:05:00'),
(107, 105, 2, '2026-04-20 14:05:01', '2026-04-20 14:05:01'),
(108, 106, 2, '2026-04-20 14:05:07', '2026-04-20 14:05:07'),
(109, 107, 2, '2026-04-20 14:05:07', '2026-04-20 14:05:07'),
(110, 108, 2, '2026-04-20 14:05:07', '2026-04-20 14:05:07'),
(111, 109, 2, '2026-04-20 14:05:08', '2026-04-20 14:05:08'),
(112, 110, 2, '2026-04-20 14:05:08', '2026-04-20 14:05:08'),
(113, 111, 2, '2026-04-20 14:05:08', '2026-04-20 14:05:08'),
(114, 112, 2, '2026-04-20 14:05:09', '2026-04-20 14:05:09'),
(115, 113, 2, '2026-04-20 14:05:10', '2026-04-20 14:05:10'),
(116, 114, 2, '2026-04-20 14:05:10', '2026-04-20 14:05:10'),
(117, 115, 2, '2026-04-20 14:05:10', '2026-04-20 14:05:10'),
(118, 116, 2, '2026-04-20 14:05:10', '2026-04-20 14:05:10'),
(119, 117, 2, '2026-04-20 14:05:11', '2026-04-20 14:05:11'),
(120, 118, 2, '2026-04-20 14:05:11', '2026-04-20 14:05:11'),
(121, 119, 2, '2026-04-20 14:07:06', '2026-04-20 14:07:06'),
(122, 120, 2, '2026-04-20 14:07:07', '2026-04-20 14:07:07'),
(123, 121, 2, '2026-04-20 14:08:13', '2026-04-20 14:08:13'),
(124, 122, 2, '2026-04-20 14:08:17', '2026-04-20 14:08:17'),
(125, 123, 2, '2026-04-20 14:13:10', '2026-04-20 14:13:10'),
(126, 124, 2, '2026-04-20 14:13:15', '2026-04-20 14:13:15'),
(127, 125, 2, '2026-04-20 14:22:21', '2026-04-20 14:22:21'),
(128, 126, 2, '2026-04-20 14:23:22', '2026-04-20 14:23:22'),
(129, 127, 2, '2026-04-20 17:14:57', '2026-04-20 17:14:57'),
(130, 128, 2, '2026-04-20 17:16:20', '2026-04-20 17:16:20'),
(131, 129, 2, '2026-04-20 19:07:18', '2026-04-20 19:07:18'),
(132, 130, 2, '2026-04-20 19:17:07', '2026-04-20 19:17:07'),
(133, 131, 2, '2026-04-20 23:50:40', '2026-04-20 23:50:40'),
(134, 132, 2, '2026-04-21 17:15:59', '2026-04-21 17:15:59'),
(135, 133, 2, '2026-04-21 17:27:43', '2026-04-21 17:27:43'),
(136, 134, 2, '2026-04-21 17:29:05', '2026-04-21 17:29:05'),
(137, 135, 2, '2026-04-22 17:03:07', '2026-04-22 17:03:07'),
(138, 136, 2, '2026-04-22 17:05:14', '2026-04-22 17:05:14'),
(139, 137, 4, '2026-04-22 21:30:46', '2026-04-22 21:30:46'),
(140, 138, 2, '2026-04-23 13:20:24', '2026-04-23 13:20:24'),
(141, 139, 2, '2026-04-23 13:22:16', '2026-04-23 13:22:16'),
(147, 145, 2, '2026-04-24 13:49:16', '2026-04-24 13:49:16'),
(148, 146, 1, '2026-04-24 13:50:41', '2026-04-24 13:50:41'),
(149, 147, 1, '2026-04-24 13:50:58', '2026-04-24 13:50:58'),
(150, 148, 2, '2026-04-24 13:54:09', '2026-04-24 13:54:09'),
(151, 149, 2, '2026-04-24 13:54:52', '2026-04-24 13:54:52'),
(152, 150, 2, '2026-04-24 13:57:19', '2026-04-24 13:57:19'),
(153, 151, 13, '2026-04-24 14:02:02', '2026-04-24 14:02:02'),
(154, 152, 13, '2026-04-24 14:03:05', '2026-04-24 14:03:05'),
(155, 153, 13, '2026-04-24 14:03:07', '2026-04-24 14:03:07'),
(156, 154, 2, '2026-04-24 14:04:16', '2026-04-24 14:04:16'),
(157, 155, 2, '2026-04-24 14:06:35', '2026-04-24 14:06:35'),
(158, 156, 2, '2026-04-26 04:49:37', '2026-04-26 04:49:37'),
(159, 157, 2, '2026-04-26 17:08:47', '2026-04-26 17:08:47'),
(173, 171, 2, '2026-04-27 13:10:31', '2026-04-27 13:10:31'),
(174, 172, 13, '2026-04-27 13:10:38', '2026-04-27 13:10:38'),
(175, 173, 13, '2026-04-27 13:10:56', '2026-04-27 13:10:56'),
(176, 174, 1, '2026-04-27 13:11:04', '2026-04-27 13:11:04'),
(177, 175, 13, '2026-04-27 13:11:23', '2026-04-27 13:11:23'),
(182, 180, 2, '2026-04-27 19:40:56', '2026-04-27 19:40:56'),
(183, 181, 2, '2026-04-28 14:27:20', '2026-04-28 14:27:20'),
(184, 182, 2, '2026-04-28 14:28:10', '2026-04-28 14:28:10'),
(185, 183, 13, '2026-04-28 14:28:13', '2026-04-28 14:28:13'),
(186, 184, 2, '2026-04-28 14:28:22', '2026-04-28 14:28:22'),
(187, 185, 3, '2026-04-29 14:56:58', '2026-04-29 14:56:58'),
(188, 186, 3, '2026-04-29 14:57:55', '2026-04-29 14:57:55'),
(189, 187, 5, '2026-04-29 15:13:14', '2026-04-29 15:13:14'),
(190, 188, 2, '2026-04-29 18:48:44', '2026-04-29 18:48:44'),
(191, 189, 2, '2026-04-29 18:48:53', '2026-04-29 18:48:53'),
(192, 190, 1, '2026-05-01 14:46:40', '2026-05-01 14:46:40'),
(193, 191, 1, '2026-05-01 14:46:44', '2026-05-01 14:46:44'),
(194, 192, 1, '2026-05-01 14:47:08', '2026-05-01 14:47:08'),
(195, 193, 2, '2026-05-01 14:47:36', '2026-05-01 14:47:36'),
(196, 194, 2, '2026-05-01 14:47:38', '2026-05-01 14:47:38'),
(197, 195, 2, '2026-05-01 14:47:39', '2026-05-01 14:47:39'),
(198, 196, 3, '2026-05-05 17:49:06', '2026-05-05 17:49:06'),
(199, 196, 5, '2026-05-05 17:49:06', '2026-05-05 17:49:06'),
(200, 197, 3, '2026-05-05 17:52:46', '2026-05-05 17:52:46'),
(201, 197, 5, '2026-05-05 17:52:46', '2026-05-05 17:52:46'),
(202, 198, 3, '2026-05-05 17:55:08', '2026-05-05 17:55:08'),
(203, 198, 5, '2026-05-05 17:55:08', '2026-05-05 17:55:08'),
(204, 199, 2, '2026-05-05 22:27:51', '2026-05-05 22:27:51'),
(205, 199, 13, '2026-05-05 22:27:51', '2026-05-05 22:27:51'),
(206, 200, 1, '2026-05-05 22:27:59', '2026-05-05 22:27:59'),
(207, 200, 4, '2026-05-05 22:27:59', '2026-05-05 22:27:59'),
(208, 201, 1, '2026-05-05 22:28:08', '2026-05-05 22:28:08'),
(209, 201, 2, '2026-05-05 22:28:08', '2026-05-05 22:28:08'),
(210, 201, 4, '2026-05-05 22:28:08', '2026-05-05 22:28:08'),
(211, 201, 13, '2026-05-05 22:28:08', '2026-05-05 22:28:08'),
(212, 202, 1, '2026-05-06 16:06:03', '2026-05-06 16:06:03'),
(213, 202, 2, '2026-05-06 16:06:03', '2026-05-06 16:06:03'),
(214, 202, 13, '2026-05-06 16:06:03', '2026-05-06 16:06:03'),
(215, 203, 1, '2026-05-06 16:10:33', '2026-05-06 16:10:33'),
(216, 203, 2, '2026-05-06 16:10:33', '2026-05-06 16:10:33'),
(217, 203, 13, '2026-05-06 16:10:33', '2026-05-06 16:10:33'),
(218, 204, 2, '2026-05-06 16:29:28', '2026-05-06 16:29:28'),
(219, 204, 4, '2026-05-06 16:29:28', '2026-05-06 16:29:28'),
(220, 204, 13, '2026-05-06 16:29:28', '2026-05-06 16:29:28'),
(221, 205, 2, '2026-05-06 16:29:34', '2026-05-06 16:29:34'),
(222, 205, 4, '2026-05-06 16:29:34', '2026-05-06 16:29:34'),
(223, 205, 13, '2026-05-06 16:29:34', '2026-05-06 16:29:34'),
(224, 206, 3, '2026-05-06 16:30:15', '2026-05-06 16:30:15'),
(225, 207, 3, '2026-05-06 16:30:31', '2026-05-06 16:30:31'),
(226, 208, 3, '2026-05-06 16:32:59', '2026-05-06 16:32:59'),
(227, 209, 2, '2026-05-06 16:41:31', '2026-05-06 16:41:31'),
(228, 210, 1, '2026-05-06 16:41:36', '2026-05-06 16:41:36'),
(229, 210, 4, '2026-05-06 16:41:36', '2026-05-06 16:41:36'),
(230, 210, 13, '2026-05-06 16:41:36', '2026-05-06 16:41:36'),
(231, 211, 1, '2026-05-06 16:44:26', '2026-05-06 16:44:26'),
(232, 211, 2, '2026-05-06 16:44:26', '2026-05-06 16:44:26'),
(233, 211, 4, '2026-05-06 16:44:26', '2026-05-06 16:44:26'),
(234, 211, 13, '2026-05-06 16:44:26', '2026-05-06 16:44:26'),
(235, 212, 1, '2026-05-06 17:01:55', '2026-05-06 17:01:55'),
(236, 212, 2, '2026-05-06 17:01:55', '2026-05-06 17:01:55'),
(237, 212, 4, '2026-05-06 17:01:55', '2026-05-06 17:01:55'),
(238, 212, 13, '2026-05-06 17:01:55', '2026-05-06 17:01:55'),
(239, 213, 1, '2026-05-06 17:01:59', '2026-05-06 17:01:59'),
(240, 213, 2, '2026-05-06 17:01:59', '2026-05-06 17:01:59'),
(241, 213, 4, '2026-05-06 17:01:59', '2026-05-06 17:01:59'),
(242, 213, 13, '2026-05-06 17:01:59', '2026-05-06 17:01:59'),
(273, 238, 2, '2026-05-10 19:45:29', '2026-05-10 19:45:29'),
(274, 239, 2, '2026-05-10 19:46:21', '2026-05-10 19:46:21'),
(275, 240, 1, '2026-05-10 20:39:32', '2026-05-10 20:39:32'),
(276, 240, 2, '2026-05-10 20:39:32', '2026-05-10 20:39:32'),
(277, 240, 13, '2026-05-10 20:39:32', '2026-05-10 20:39:32'),
(285, 246, 3, '2026-05-11 10:19:43', '2026-05-11 10:19:43'),
(290, 248, 3, '2026-05-11 20:09:52', '2026-05-11 20:09:52'),
(291, 249, 1, '2026-05-11 20:18:45', '2026-05-11 20:18:45'),
(292, 249, 2, '2026-05-11 20:18:45', '2026-05-11 20:18:45'),
(293, 249, 4, '2026-05-11 20:18:45', '2026-05-11 20:18:45'),
(294, 249, 13, '2026-05-11 20:18:45', '2026-05-11 20:18:45'),
(295, 250, 1, '2026-05-11 20:20:05', '2026-05-11 20:20:05'),
(296, 250, 2, '2026-05-11 20:20:05', '2026-05-11 20:20:05'),
(297, 250, 4, '2026-05-11 20:20:05', '2026-05-11 20:20:05'),
(298, 250, 13, '2026-05-11 20:20:05', '2026-05-11 20:20:05'),
(299, 251, 1, '2026-05-11 20:51:30', '2026-05-11 20:51:30'),
(300, 251, 2, '2026-05-11 20:51:30', '2026-05-11 20:51:30'),
(301, 251, 4, '2026-05-11 20:51:30', '2026-05-11 20:51:30'),
(302, 251, 13, '2026-05-11 20:51:30', '2026-05-11 20:51:30'),
(303, 252, 1, '2026-05-11 20:54:39', '2026-05-11 20:54:39'),
(304, 252, 2, '2026-05-11 20:54:39', '2026-05-11 20:54:39'),
(305, 252, 4, '2026-05-11 20:54:39', '2026-05-11 20:54:39'),
(306, 252, 13, '2026-05-11 20:54:39', '2026-05-11 20:54:39'),
(307, 253, 1, '2026-05-11 22:21:44', '2026-05-11 22:21:44'),
(308, 253, 4, '2026-05-11 22:21:44', '2026-05-11 22:21:44'),
(309, 253, 13, '2026-05-11 22:21:44', '2026-05-11 22:21:44'),
(310, 254, 2, '2026-05-11 22:21:48', '2026-05-11 22:21:48'),
(311, 255, 2, '2026-05-11 22:27:31', '2026-05-11 22:27:31'),
(315, 257, 3, '2026-05-11 22:49:31', '2026-05-11 22:49:31'),
(316, 257, 5, '2026-05-11 22:49:31', '2026-05-11 22:49:31'),
(317, 257, 8, '2026-05-11 22:49:31', '2026-05-11 22:49:31'),
(318, 256, 2, '2026-05-11 23:00:17', '2026-05-11 23:00:17'),
(319, 258, 2, '2026-05-12 00:31:41', '2026-05-12 00:31:41'),
(320, 259, 1, '2026-05-12 00:31:49', '2026-05-12 00:31:49'),
(321, 259, 2, '2026-05-12 00:31:49', '2026-05-12 00:31:49'),
(322, 259, 4, '2026-05-12 00:31:49', '2026-05-12 00:31:49'),
(323, 259, 13, '2026-05-12 00:31:49', '2026-05-12 00:31:49'),
(324, 260, 1, '2026-05-12 00:33:18', '2026-05-12 00:33:18'),
(325, 260, 2, '2026-05-12 00:33:18', '2026-05-12 00:33:18'),
(326, 260, 4, '2026-05-12 00:33:18', '2026-05-12 00:33:18'),
(327, 260, 13, '2026-05-12 00:33:18', '2026-05-12 00:33:18'),
(328, 261, 1, '2026-05-12 00:33:42', '2026-05-12 00:33:42'),
(329, 261, 2, '2026-05-12 00:33:42', '2026-05-12 00:33:42'),
(330, 261, 4, '2026-05-12 00:33:42', '2026-05-12 00:33:42'),
(331, 261, 13, '2026-05-12 00:33:42', '2026-05-12 00:33:42'),
(332, 262, 14, '2026-05-12 15:48:48', '2026-05-12 15:48:48'),
(334, 264, 14, '2026-05-12 15:56:42', '2026-05-12 15:56:42'),
(335, 265, 1, '2026-05-12 16:09:47', '2026-05-12 16:09:47'),
(336, 265, 2, '2026-05-12 16:09:47', '2026-05-12 16:09:47'),
(337, 265, 4, '2026-05-12 16:09:47', '2026-05-12 16:09:47'),
(338, 265, 13, '2026-05-12 16:09:47', '2026-05-12 16:09:47'),
(340, 267, 1, '2026-05-12 16:16:37', '2026-05-12 16:16:37'),
(341, 267, 2, '2026-05-12 16:16:37', '2026-05-12 16:16:37'),
(342, 267, 13, '2026-05-12 16:16:37', '2026-05-12 16:16:37'),
(343, 268, 4, '2026-05-12 16:16:59', '2026-05-12 16:16:59'),
(344, 269, 1, '2026-05-12 18:33:56', '2026-05-12 18:33:56'),
(345, 269, 2, '2026-05-12 18:33:56', '2026-05-12 18:33:56'),
(346, 269, 4, '2026-05-12 18:33:56', '2026-05-12 18:33:56'),
(347, 269, 13, '2026-05-12 18:33:56', '2026-05-12 18:33:56'),
(363, 285, 1, '2026-05-17 17:18:52', '2026-05-17 17:18:52'),
(364, 285, 2, '2026-05-17 17:18:52', '2026-05-17 17:18:52'),
(365, 285, 4, '2026-05-17 17:18:52', '2026-05-17 17:18:52'),
(366, 285, 13, '2026-05-17 17:18:52', '2026-05-17 17:18:52'),
(367, 286, 1, '2026-05-17 18:44:07', '2026-05-17 18:44:07'),
(368, 286, 2, '2026-05-17 18:44:07', '2026-05-17 18:44:07'),
(369, 286, 4, '2026-05-17 18:44:07', '2026-05-17 18:44:07'),
(370, 286, 13, '2026-05-17 18:44:07', '2026-05-17 18:44:07'),
(371, 287, 1, '2026-05-17 18:46:07', '2026-05-17 18:46:07'),
(372, 287, 2, '2026-05-17 18:46:07', '2026-05-17 18:46:07'),
(373, 287, 4, '2026-05-17 18:46:07', '2026-05-17 18:46:07'),
(374, 287, 13, '2026-05-17 18:46:07', '2026-05-17 18:46:07'),
(375, 288, 1, '2026-05-17 18:47:16', '2026-05-17 18:47:16'),
(376, 288, 2, '2026-05-17 18:47:16', '2026-05-17 18:47:16'),
(377, 288, 4, '2026-05-17 18:47:16', '2026-05-17 18:47:16'),
(378, 288, 13, '2026-05-17 18:47:16', '2026-05-17 18:47:16'),
(379, 289, 1, '2026-05-17 18:48:52', '2026-05-17 18:48:52'),
(380, 289, 2, '2026-05-17 18:48:52', '2026-05-17 18:48:52'),
(381, 289, 4, '2026-05-17 18:48:52', '2026-05-17 18:48:52'),
(382, 289, 13, '2026-05-17 18:48:52', '2026-05-17 18:48:52'),
(383, 290, 1, '2026-05-17 19:21:52', '2026-05-17 19:21:52'),
(384, 290, 2, '2026-05-17 19:21:52', '2026-05-17 19:21:52'),
(385, 290, 4, '2026-05-17 19:21:52', '2026-05-17 19:21:52'),
(386, 290, 13, '2026-05-17 19:21:52', '2026-05-17 19:21:52'),
(387, 291, 1, '2026-05-18 00:19:47', '2026-05-18 00:19:47'),
(388, 291, 2, '2026-05-18 00:19:47', '2026-05-18 00:19:47'),
(389, 291, 4, '2026-05-18 00:19:47', '2026-05-18 00:19:47'),
(390, 291, 13, '2026-05-18 00:19:47', '2026-05-18 00:19:47'),
(391, 292, 1, '2026-05-18 15:01:39', '2026-05-18 15:01:39'),
(392, 292, 2, '2026-05-18 15:01:39', '2026-05-18 15:01:39'),
(393, 292, 4, '2026-05-18 15:01:39', '2026-05-18 15:01:39'),
(394, 292, 13, '2026-05-18 15:01:39', '2026-05-18 15:01:39'),
(395, 293, 1, '2026-05-18 15:06:39', '2026-05-18 15:06:39'),
(396, 293, 2, '2026-05-18 15:06:39', '2026-05-18 15:06:39'),
(397, 293, 4, '2026-05-18 15:06:39', '2026-05-18 15:06:39'),
(398, 293, 13, '2026-05-18 15:06:39', '2026-05-18 15:06:39'),
(399, 294, 1, '2026-05-18 15:39:01', '2026-05-18 15:39:01'),
(400, 294, 2, '2026-05-18 15:39:01', '2026-05-18 15:39:01'),
(401, 294, 4, '2026-05-18 15:39:01', '2026-05-18 15:39:01'),
(402, 294, 13, '2026-05-18 15:39:01', '2026-05-18 15:39:01'),
(403, 295, 3, '2026-05-18 17:45:17', '2026-05-18 17:45:17'),
(404, 296, 3, '2026-05-18 17:45:49', '2026-05-18 17:45:49'),
(405, 297, 3, '2026-05-18 17:46:55', '2026-05-18 17:46:55'),
(406, 298, 3, '2026-05-18 17:47:09', '2026-05-18 17:47:09'),
(407, 299, 1, '2026-05-18 18:16:52', '2026-05-18 18:16:52'),
(408, 299, 2, '2026-05-18 18:16:52', '2026-05-18 18:16:52'),
(409, 299, 4, '2026-05-18 18:16:52', '2026-05-18 18:16:52'),
(410, 299, 13, '2026-05-18 18:16:52', '2026-05-18 18:16:52'),
(411, 300, 1, '2026-05-18 21:40:22', '2026-05-18 21:40:22'),
(412, 300, 2, '2026-05-18 21:40:22', '2026-05-18 21:40:22'),
(413, 300, 4, '2026-05-18 21:40:22', '2026-05-18 21:40:22'),
(414, 300, 13, '2026-05-18 21:40:22', '2026-05-18 21:40:22'),
(415, 301, 1, '2026-05-18 21:42:34', '2026-05-18 21:42:34'),
(416, 301, 2, '2026-05-18 21:42:34', '2026-05-18 21:42:34'),
(417, 301, 4, '2026-05-18 21:42:34', '2026-05-18 21:42:34'),
(418, 301, 13, '2026-05-18 21:42:34', '2026-05-18 21:42:34'),
(428, 311, 14, '2026-05-20 00:51:09', '2026-05-20 00:51:09'),
(432, 315, 3, '2026-05-26 14:54:17', '2026-05-26 14:54:17'),
(433, 316, 14, '2026-05-26 15:52:22', '2026-05-26 15:52:22'),
(436, 319, 14, '2026-05-26 16:19:57', '2026-05-26 16:19:57'),
(439, 321, 1, '2026-05-26 16:58:17', '2026-05-26 16:58:17'),
(440, 321, 2, '2026-05-26 16:58:17', '2026-05-26 16:58:17'),
(441, 321, 4, '2026-05-26 16:58:17', '2026-05-26 16:58:17'),
(442, 321, 13, '2026-05-26 16:58:17', '2026-05-26 16:58:17'),
(443, 322, 14, '2026-05-26 17:00:17', '2026-05-26 17:00:17'),
(446, 324, 14, '2026-05-26 17:00:24', '2026-05-26 17:00:24'),
(449, 326, 1, '2026-05-26 17:02:14', '2026-05-26 17:02:14'),
(450, 326, 2, '2026-05-26 17:02:14', '2026-05-26 17:02:14'),
(451, 326, 4, '2026-05-26 17:02:14', '2026-05-26 17:02:14'),
(452, 326, 13, '2026-05-26 17:02:14', '2026-05-26 17:02:14'),
(453, 327, 14, '2026-05-27 03:25:58', '2026-05-27 03:25:58'),
(454, 328, 14, '2026-05-27 03:54:06', '2026-05-27 03:54:06'),
(455, 329, 17, '2026-05-27 17:42:00', '2026-05-27 17:42:00'),
(456, 329, 18, '2026-05-27 17:42:00', '2026-05-27 17:42:00'),
(457, 329, 19, '2026-05-27 17:42:00', '2026-05-27 17:42:00'),
(458, 330, 14, '2026-05-27 17:42:00', '2026-05-27 17:42:00'),
(459, 331, 17, '2026-05-27 17:42:05', '2026-05-27 17:42:05'),
(460, 331, 18, '2026-05-27 17:42:05', '2026-05-27 17:42:05'),
(461, 331, 19, '2026-05-27 17:42:05', '2026-05-27 17:42:05'),
(462, 332, 14, '2026-05-27 17:42:06', '2026-05-27 17:42:06'),
(463, 333, 1, '2026-06-02 05:51:52', '2026-06-02 05:51:52'),
(464, 333, 2, '2026-06-02 05:51:52', '2026-06-02 05:51:52'),
(465, 333, 4, '2026-06-02 05:51:52', '2026-06-02 05:51:52'),
(466, 333, 13, '2026-06-02 05:51:52', '2026-06-02 05:51:52'),
(467, 334, 1, '2026-06-02 05:52:40', '2026-06-02 05:52:40'),
(468, 334, 2, '2026-06-02 05:52:40', '2026-06-02 05:52:40'),
(469, 334, 4, '2026-06-02 05:52:40', '2026-06-02 05:52:40'),
(470, 334, 13, '2026-06-02 05:52:40', '2026-06-02 05:52:40'),
(471, 335, 17, '2026-06-07 05:52:34', '2026-06-07 05:52:34'),
(472, 335, 18, '2026-06-07 05:52:34', '2026-06-07 05:52:34'),
(473, 335, 19, '2026-06-07 05:52:34', '2026-06-07 05:52:34'),
(474, 336, 14, '2026-06-07 05:52:34', '2026-06-07 05:52:34'),
(475, 337, 17, '2026-06-07 06:24:45', '2026-06-07 06:24:45'),
(476, 337, 18, '2026-06-07 06:24:45', '2026-06-07 06:24:45'),
(477, 337, 19, '2026-06-07 06:24:45', '2026-06-07 06:24:45'),
(478, 338, 14, '2026-06-07 06:24:46', '2026-06-07 06:24:46'),
(479, 339, 1, '2026-06-07 18:22:21', '2026-06-07 18:22:21'),
(480, 339, 2, '2026-06-07 18:22:21', '2026-06-07 18:22:21'),
(481, 339, 4, '2026-06-07 18:22:21', '2026-06-07 18:22:21'),
(482, 339, 13, '2026-06-07 18:22:21', '2026-06-07 18:22:21'),
(483, 340, 17, '2026-06-09 16:16:52', '2026-06-09 16:16:52'),
(484, 340, 18, '2026-06-09 16:16:52', '2026-06-09 16:16:52'),
(485, 340, 19, '2026-06-09 16:16:52', '2026-06-09 16:16:52'),
(486, 341, 14, '2026-06-09 16:16:52', '2026-06-09 16:16:52'),
(487, 342, 14, '2026-06-10 20:40:40', '2026-06-10 20:40:40'),
(488, 343, 17, '2026-06-11 02:41:17', '2026-06-11 02:41:17'),
(489, 343, 18, '2026-06-11 02:41:17', '2026-06-11 02:41:17'),
(490, 343, 19, '2026-06-11 02:41:17', '2026-06-11 02:41:17'),
(491, 344, 13, '2026-06-15 02:50:54', '2026-06-15 02:50:54'),
(492, 345, 4, '2026-06-15 02:51:21', '2026-06-15 02:51:21'),
(493, 346, 4, '2026-06-15 02:52:34', '2026-06-15 02:52:34'),
(494, 346, 13, '2026-06-15 02:52:34', '2026-06-15 02:52:34'),
(495, 347, 13, '2026-06-15 03:02:28', '2026-06-15 03:02:28'),
(496, 348, 13, '2026-06-15 03:03:23', '2026-06-15 03:03:23'),
(497, 349, 1, '2026-06-15 03:05:39', '2026-06-15 03:05:39'),
(498, 349, 2, '2026-06-15 03:05:39', '2026-06-15 03:05:39'),
(499, 349, 4, '2026-06-15 03:05:39', '2026-06-15 03:05:39'),
(500, 349, 13, '2026-06-15 03:05:39', '2026-06-15 03:05:39'),
(501, 350, 1, '2026-06-15 03:06:37', '2026-06-15 03:06:37'),
(502, 350, 2, '2026-06-15 03:06:37', '2026-06-15 03:06:37'),
(503, 350, 4, '2026-06-15 03:06:37', '2026-06-15 03:06:37'),
(504, 350, 13, '2026-06-15 03:06:37', '2026-06-15 03:06:37'),
(505, 351, 1, '2026-06-15 03:06:52', '2026-06-15 03:06:52'),
(506, 351, 2, '2026-06-15 03:06:52', '2026-06-15 03:06:52'),
(507, 351, 4, '2026-06-15 03:06:52', '2026-06-15 03:06:52'),
(508, 351, 13, '2026-06-15 03:06:52', '2026-06-15 03:06:52'),
(509, 352, 20, '2026-06-17 05:10:49', '2026-06-17 05:10:49'),
(510, 353, 20, '2026-06-17 05:12:09', '2026-06-17 05:12:09'),
(511, 354, 20, '2026-06-25 00:11:34', '2026-06-25 00:11:34'),
(512, 355, 2, '2026-07-02 17:15:30', '2026-07-02 17:15:30'),
(513, 356, 1, '2026-07-02 22:32:15', '2026-07-02 22:32:15'),
(514, 356, 4, '2026-07-02 22:32:15', '2026-07-02 22:32:15'),
(515, 356, 13, '2026-07-02 22:32:15', '2026-07-02 22:32:15'),
(516, 357, 1, '2026-07-02 22:32:25', '2026-07-02 22:32:25'),
(517, 357, 2, '2026-07-02 22:32:25', '2026-07-02 22:32:25'),
(518, 357, 4, '2026-07-02 22:32:25', '2026-07-02 22:32:25'),
(519, 357, 13, '2026-07-02 22:32:25', '2026-07-02 22:32:25'),
(521, 359, 2, '2026-07-06 15:51:25', '2026-07-06 15:51:25'),
(522, 360, 13, '2026-07-06 16:19:55', '2026-07-06 16:19:55'),
(523, 361, 2, '2026-07-07 13:44:30', '2026-07-07 13:44:30'),
(524, 362, 2, '2026-07-08 23:42:32', '2026-07-08 23:42:32'),
(525, 363, 1, '2026-07-09 14:01:16', '2026-07-09 14:01:16'),
(526, 363, 2, '2026-07-09 14:01:16', '2026-07-09 14:01:16'),
(527, 363, 4, '2026-07-09 14:01:16', '2026-07-09 14:01:16'),
(528, 363, 13, '2026-07-09 14:01:16', '2026-07-09 14:01:16'),
(529, 364, 17, '2026-07-09 15:31:50', '2026-07-09 15:31:50'),
(530, 364, 18, '2026-07-09 15:31:50', '2026-07-09 15:31:50'),
(531, 364, 19, '2026-07-09 15:31:50', '2026-07-09 15:31:50'),
(532, 365, 14, '2026-07-09 15:31:50', '2026-07-09 15:31:50'),
(533, 366, 2, '2026-07-09 15:53:36', '2026-07-09 15:53:36'),
(534, 366, 13, '2026-07-09 15:53:36', '2026-07-09 15:53:36'),
(535, 367, 1, '2026-07-09 17:04:51', '2026-07-09 17:04:51'),
(536, 367, 2, '2026-07-09 17:04:51', '2026-07-09 17:04:51'),
(537, 367, 4, '2026-07-09 17:04:51', '2026-07-09 17:04:51'),
(538, 367, 13, '2026-07-09 17:04:51', '2026-07-09 17:04:51'),
(539, 368, 2, '2026-07-13 22:09:35', '2026-07-13 22:09:35'),
(540, 369, 13, '2026-07-13 22:10:31', '2026-07-13 22:10:31'),
(541, 370, 2, '2026-07-14 21:48:00', '2026-07-14 21:48:00'),
(542, 371, 2, '2026-07-14 21:48:31', '2026-07-14 21:48:31'),
(543, 372, 2, '2026-07-14 21:49:08', '2026-07-14 21:49:08'),
(544, 373, 2, '2026-09-07 23:25:12', '2026-09-07 23:25:12'),
(545, 374, 1, '2026-09-07 23:52:46', '2026-09-07 23:52:46'),
(546, 375, 13, '2026-09-10 19:07:34', '2026-09-10 19:07:34'),
(547, 376, 2, '2026-09-10 19:07:49', '2026-09-10 19:07:49'),
(549, 378, 2, '2026-09-11 14:41:40', '2026-09-11 14:41:40'),
(550, 379, 5, '2026-09-16 12:32:51', '2026-09-16 12:32:51'),
(551, 380, 1, '2026-09-17 14:31:50', '2026-09-17 14:31:50'),
(552, 380, 2, '2026-09-17 14:31:50', '2026-09-17 14:31:50'),
(553, 380, 4, '2026-09-17 14:31:50', '2026-09-17 14:31:50'),
(554, 380, 13, '2026-09-17 14:31:50', '2026-09-17 14:31:50'),
(555, 381, 2, '2026-09-17 14:31:58', '2026-09-17 14:31:58'),
(556, 381, 4, '2026-09-17 14:31:58', '2026-09-17 14:31:58'),
(557, 382, 14, '2026-09-17 18:41:36', '2026-09-17 18:41:36'),
(558, 383, 4, '2026-09-24 01:30:40', '2026-09-24 01:30:40'),
(559, 384, 4, '2026-09-24 01:32:28', '2026-09-24 01:32:28'),
(560, 385, 4, '2026-09-24 01:42:08', '2026-09-24 01:42:08'),
(561, 386, 3, '2026-09-24 14:15:52', '2026-09-24 14:15:52'),
(562, 387, 17, '2026-09-24 16:00:53', '2026-09-24 16:00:53'),
(563, 387, 18, '2026-09-24 16:00:53', '2026-09-24 16:00:53'),
(564, 387, 19, '2026-09-24 16:00:53', '2026-09-24 16:00:53'),
(565, 388, 14, '2026-09-24 16:00:54', '2026-09-24 16:00:54'),
(566, 389, 2, '2026-10-12 00:53:53', '2026-10-12 00:53:53'),
(567, 390, 17, '2026-10-12 16:00:20', '2026-10-12 16:00:20'),
(568, 390, 18, '2026-10-12 16:00:20', '2026-10-12 16:00:20'),
(569, 390, 19, '2026-10-12 16:00:20', '2026-10-12 16:00:20'),
(570, 391, 3, '2026-10-13 07:50:40', '2026-10-13 07:50:40'),
(571, 392, 3, '2026-10-14 05:38:53', '2026-10-14 05:38:53'),
(572, 393, 3, '2026-10-14 05:39:07', '2026-10-14 05:39:07');

-- --------------------------------------------------------

--
-- Table structure for table `sleeps`
--

DROP TABLE IF EXISTS `sleeps`;
CREATE TABLE IF NOT EXISTS `sleeps` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `sleep_date` datetime DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED NOT NULL DEFAULT '0',
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sleeps_nursery_id_foreign` (`nursery_id`),
  KEY `sleeps_room_id_foreign` (`room_id`),
  KEY `sleeps_user_id_foreign` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=160 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sleeps`
--

INSERT INTO `sleeps` (`id`, `nursery_id`, `room_id`, `user_id`, `sleep_date`, `start_time`, `end_time`, `duration_minutes`, `note`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, '2026-03-20 15:15:10', NULL, '2026-04-21 17:19:00', 46203, NULL, '2026-03-20 15:15:10', '2026-04-21 17:19:10'),
(2, 3, 3, 14, '2026-03-20 15:15:22', NULL, '2026-04-21 17:19:00', 46203, NULL, '2026-03-20 15:15:22', '2026-04-21 17:19:10'),
(3, 3, 3, 14, '2026-03-22 00:01:11', NULL, '2026-04-21 17:19:00', 44237, NULL, '2026-03-22 00:01:11', '2026-04-21 17:19:10'),
(4, 3, 3, 14, '2026-03-29 01:35:05', NULL, '2026-04-21 17:14:00', 34058, NULL, '2026-03-29 01:35:05', '2026-04-21 17:14:56'),
(5, 2, 2, 12, NULL, NULL, NULL, 540, NULL, '2026-04-02 11:16:21', '2026-04-02 11:16:21'),
(6, 3, 3, 14, '2026-04-13 14:28:06', NULL, '2026-04-21 17:14:00', 11685, NULL, '2026-04-13 14:28:06', '2026-04-21 17:14:56'),
(7, 3, 3, 14, '2026-04-20 00:39:10', NULL, '2026-04-21 17:14:00', 2434, NULL, '2026-04-20 00:39:10', '2026-04-21 17:14:56'),
(9, 3, 3, 14, NULL, NULL, '2026-04-20 23:43:00', 0, NULL, '2026-04-20 00:40:25', '2026-04-20 00:40:25'),
(10, 3, 3, 14, NULL, '2026-04-20 10:01:00', '2026-04-20 04:02:00', 0, NULL, '2026-04-20 03:58:16', '2026-04-20 03:58:16'),
(11, 3, 3, 14, NULL, '2026-04-20 03:01:00', '2026-04-20 04:58:00', 127, NULL, '2026-04-20 03:59:00', '2026-04-20 03:59:00'),
(12, 3, 3, 14, '2026-04-20 19:17:34', NULL, '2026-04-21 17:14:00', 1316, NULL, '2026-04-20 19:17:34', '2026-04-21 17:14:56'),
(13, 3, 3, 14, '2026-04-20 19:18:12', NULL, '2026-04-21 17:14:00', 1315, NULL, '2026-04-20 19:18:12', '2026-04-21 17:14:56'),
(14, 3, 3, 14, '2026-04-20 19:18:30', NULL, '2026-04-21 17:14:00', 1315, NULL, '2026-04-20 19:18:30', '2026-04-21 17:14:56'),
(15, 3, 3, 14, '2026-04-20 23:52:58', NULL, '2026-04-21 17:14:00', 1041, NULL, '2026-04-20 23:52:58', '2026-04-21 17:14:56'),
(16, 3, 3, 14, NULL, NULL, '2026-04-20 20:53:00', 0, NULL, '2026-04-20 23:53:15', '2026-04-20 23:53:15'),
(17, 3, 3, 14, '2026-04-21 17:14:00', '2026-04-21 17:14:00', '2026-04-21 17:14:00', 0, NULL, '2026-04-21 17:15:03', '2026-04-21 17:15:03'),
(18, 3, 3, 14, '2026-04-21 17:15:00', '2026-04-21 17:15:00', '2026-04-21 17:15:00', 0, NULL, '2026-04-21 17:15:17', '2026-04-21 17:15:17'),
(19, 3, 3, 14, '2026-04-21 17:15:00', '2026-04-21 17:15:00', '2026-04-21 17:15:00', 0, NULL, '2026-04-21 17:15:17', '2026-04-21 17:15:17'),
(20, 3, 3, 14, '2026-04-21 17:15:00', '2026-04-21 17:15:00', '2026-04-21 17:16:00', 1, NULL, '2026-04-21 17:16:06', '2026-04-21 17:16:06'),
(21, 3, 3, 14, '2026-04-21 17:16:00', '2026-04-21 17:16:00', '2026-04-21 17:16:00', 0, NULL, '2026-04-21 17:16:27', '2026-04-21 17:16:27'),
(22, 3, 3, 14, '2026-04-21 17:16:00', '2026-04-21 17:16:00', '2026-04-21 17:16:00', 0, NULL, '2026-04-21 17:16:53', '2026-04-21 17:16:53'),
(23, 3, 3, 14, '2026-04-21 17:18:00', '2026-04-21 17:18:00', '2026-04-21 17:21:00', 3, NULL, '2026-04-21 17:18:36', '2026-04-21 17:18:48'),
(24, 3, 3, 14, '2026-04-21 17:18:00', '2026-04-21 17:18:00', '2026-04-21 17:18:00', 0, NULL, '2026-04-21 17:18:52', '2026-04-21 17:18:52'),
(25, 3, 3, 14, '2026-04-21 17:19:00', '2026-04-21 17:19:00', '2026-04-21 17:19:00', 0, NULL, '2026-04-21 17:19:19', '2026-04-21 17:19:19'),
(26, 3, 3, 14, '2026-04-21 17:19:00', '2026-04-21 17:19:00', '2026-04-21 17:22:00', 3, NULL, '2026-04-21 17:19:32', '2026-04-21 17:19:32'),
(27, 3, 3, 14, '2026-04-21 17:19:00', '2026-04-21 17:19:00', '2026-04-21 17:19:00', 0, NULL, '2026-04-21 17:19:36', '2026-04-21 17:19:36'),
(28, 3, 3, 14, '2026-04-21 17:22:00', '2026-04-21 17:22:00', '2026-04-21 17:25:00', 3, NULL, '2026-04-21 17:22:03', '2026-04-21 17:25:19'),
(29, 3, 3, 14, '2026-04-21 17:19:00', '2026-04-21 17:19:00', '2026-04-21 17:24:00', 5, NULL, '2026-04-21 17:24:49', '2026-04-21 17:24:49'),
(30, 3, 3, 14, '2026-04-21 17:24:00', '2026-04-21 17:24:00', '2026-04-21 17:24:00', 0, NULL, '2026-04-21 17:25:00', '2026-04-21 17:25:00'),
(31, 3, 3, 14, '2026-04-21 17:25:00', '2026-04-21 17:25:00', '2026-04-21 17:25:00', 0, NULL, '2026-04-21 17:25:37', '2026-04-21 17:25:37'),
(32, 3, 3, 14, '2026-04-21 13:27:00', '2026-04-21 13:27:00', '2026-04-21 13:27:00', 0, NULL, '2026-04-21 17:27:53', '2026-04-21 17:27:58'),
(33, 3, 3, 14, '2026-04-21 13:27:00', '2026-04-21 13:27:00', '2026-04-21 13:28:00', 1, NULL, '2026-04-21 17:28:15', '2026-04-21 17:28:15'),
(34, 3, 3, 14, '2026-04-21 13:28:00', '2026-04-21 13:28:00', '2026-04-21 13:28:00', 0, NULL, '2026-04-21 17:28:38', '2026-04-21 17:28:38'),
(35, 3, 3, 14, '2026-04-21 13:28:00', '2026-04-21 13:28:00', '2026-04-21 13:28:00', 0, NULL, '2026-04-21 17:28:49', '2026-04-21 17:28:49'),
(36, 3, 3, 14, '2026-04-21 13:28:00', '2026-04-21 13:28:00', '2026-04-21 13:28:00', 0, NULL, '2026-04-21 17:28:55', '2026-04-21 17:28:55'),
(37, 3, 3, 14, '2026-04-21 13:37:00', '2026-04-21 13:37:00', '2026-04-21 13:38:00', 1, NULL, '2026-04-21 17:37:40', '2026-04-21 17:38:12'),
(38, 3, 3, 14, '2026-04-21 13:39:00', '2026-04-21 13:39:00', '2026-04-21 13:39:00', 0, NULL, '2026-04-21 17:39:20', '2026-04-21 17:39:20'),
(39, 3, 3, 14, '2026-04-21 13:39:00', '2026-04-21 13:39:00', '2026-04-21 13:40:00', 1, NULL, '2026-04-21 17:40:16', '2026-04-21 17:40:16'),
(40, 3, 3, 14, '2026-04-21 13:40:00', '2026-04-21 13:40:00', '2026-04-21 13:40:00', 0, NULL, '2026-04-21 17:40:35', '2026-04-21 17:40:35'),
(41, 3, 3, 14, '2026-04-21 13:40:00', '2026-04-21 13:40:00', '2026-04-21 13:40:00', 0, NULL, '2026-04-21 17:40:42', '2026-04-21 17:40:42'),
(42, 3, 3, 14, '2026-04-21 13:40:00', '2026-04-21 13:40:00', '2026-04-21 13:40:00', 0, NULL, '2026-04-21 17:40:46', '2026-04-21 17:40:46'),
(43, 2, 2, 12, '2026-04-21 07:45:00', '2026-04-21 07:45:00', '2026-04-21 07:45:00', 0, NULL, '2026-04-21 17:45:47', '2026-04-21 17:46:48'),
(44, 2, 2, 12, '2026-04-21 07:47:00', '2026-04-21 07:47:00', '2026-04-21 07:47:00', 0, NULL, '2026-04-21 17:47:37', '2026-04-21 17:47:41'),
(45, 2, 2, 12, '2026-04-21 07:47:00', '2026-04-21 07:47:00', '2026-04-21 07:47:00', 0, NULL, '2026-04-21 17:47:45', '2026-04-21 17:47:45'),
(46, 2, 2, 12, '2026-04-21 07:48:00', '2026-04-21 07:48:00', '2026-04-21 07:48:00', 0, NULL, '2026-04-21 17:48:21', '2026-04-21 17:48:25'),
(47, 2, 2, 12, '2026-04-21 07:48:00', '2026-04-21 07:48:00', '2026-04-21 07:48:00', 0, NULL, '2026-04-21 17:48:28', '2026-04-21 17:48:28'),
(48, 2, 2, 12, '2026-04-21 07:48:00', '2026-04-21 07:48:00', '2026-04-21 07:48:00', 0, NULL, '2026-04-21 17:48:45', '2026-04-21 17:48:45'),
(49, 2, 2, 12, '2026-04-21 07:48:00', '2026-04-21 07:48:00', '2026-04-21 07:48:00', 0, NULL, '2026-04-21 17:48:52', '2026-04-21 17:48:52'),
(50, 2, 2, 12, '2026-04-21 07:48:00', '2026-04-21 07:48:00', '2026-04-21 07:49:00', 1, NULL, '2026-04-21 17:49:03', '2026-04-21 17:49:03'),
(51, 2, 2, 12, '2026-04-21 07:50:00', '2026-04-21 07:50:00', '2026-04-21 07:50:00', 0, NULL, '2026-04-21 17:50:12', '2026-04-21 17:50:18'),
(52, 2, 2, 12, '2026-04-21 07:50:00', '2026-04-21 07:50:00', '2026-04-21 07:50:00', 0, NULL, '2026-04-21 17:50:23', '2026-04-21 17:50:23'),
(53, 2, 2, 12, '2026-04-21 07:50:00', '2026-04-21 07:50:00', '2026-04-21 07:54:00', 4, NULL, '2026-04-21 17:50:37', '2026-04-21 17:50:37'),
(54, 2, 2, 12, '2026-04-21 07:50:00', '2026-04-21 07:50:00', '2026-04-21 07:50:00', 0, NULL, '2026-04-21 17:50:49', '2026-04-21 17:50:49'),
(55, 2, 2, 12, '2026-04-22 00:35:00', '2026-04-22 00:35:00', '2026-04-22 00:36:00', 1, NULL, '2026-04-22 10:36:01', '2026-04-22 10:36:09'),
(56, 2, 2, 12, '2026-04-22 00:36:00', '2026-04-22 00:36:00', '2026-04-22 00:36:00', 0, NULL, '2026-04-22 10:36:13', '2026-04-22 10:36:18'),
(57, 2, 2, 12, '2026-04-22 00:36:00', '2026-04-22 00:36:00', '2026-04-22 00:36:00', 0, NULL, '2026-04-22 10:36:22', '2026-04-22 10:36:27'),
(58, 2, 2, 12, '2026-04-22 00:36:00', '2026-04-22 00:36:00', '2026-04-22 00:37:00', 1, NULL, '2026-04-22 10:37:11', '2026-04-22 10:37:16'),
(59, 2, 2, 12, '2026-04-22 00:37:00', '2026-04-22 00:37:00', '2026-04-22 00:49:00', 12, NULL, '2026-04-22 10:49:15', '2026-04-22 10:52:19'),
(60, 2, 2, 12, '2026-04-22 00:52:00', '2026-04-22 00:52:00', '2026-04-22 00:52:00', 0, NULL, '2026-04-22 10:52:26', '2026-04-22 10:52:31'),
(61, 3, 3, 14, '2026-04-22 13:03:00', '2026-04-22 13:03:00', '2026-04-22 13:03:00', 0, NULL, '2026-04-22 17:03:22', '2026-04-22 17:03:36'),
(62, 3, 3, 14, '2026-04-22 13:04:00', '2026-04-22 13:04:00', '2026-04-22 13:05:00', 1, NULL, '2026-04-22 17:04:05', '2026-04-22 17:05:05'),
(63, 3, 3, 14, '2026-04-22 18:50:00', '2026-04-22 18:50:00', '2026-04-22 18:51:00', 1, NULL, '2026-04-22 22:51:15', '2026-04-22 22:52:21'),
(64, 3, 3, 14, '2026-04-22 18:51:00', '2026-04-22 18:51:00', '2026-04-22 18:52:00', 1, NULL, '2026-04-22 22:51:44', '2026-04-22 22:52:47'),
(67, 3, 3, 14, '2026-04-24 09:50:00', '2026-04-24 09:50:00', '2026-04-24 09:50:00', 0, NULL, '2026-04-24 13:50:48', '2026-04-24 13:55:50'),
(68, 3, 3, 14, '2026-04-24 09:55:00', '2026-04-24 09:55:00', '2026-04-24 09:56:00', 1, NULL, '2026-04-24 13:55:59', '2026-04-24 13:57:15'),
(69, 3, 3, 14, '2026-04-24 10:04:00', '2026-04-24 10:04:00', '2026-04-24 10:04:00', 0, NULL, '2026-04-24 14:04:23', '2026-04-24 14:07:21'),
(76, 3, 3, 14, '2026-04-28 10:27:00', '2026-04-28 10:27:00', '2026-04-28 10:28:00', 1, NULL, '2026-04-28 14:27:52', '2026-04-28 14:28:03'),
(77, 2, 2, 12, '2026-04-29 04:57:00', '2026-04-29 04:57:00', '2026-04-29 04:57:00', 0, NULL, '2026-04-29 14:57:09', '2026-04-29 14:57:17'),
(78, 3, 3, 14, '2026-05-06 12:06:00', '2026-05-06 12:06:00', '2026-05-06 12:10:00', 244, NULL, '2026-05-06 16:06:53', '2026-05-06 16:10:03'),
(79, 3, 3, 14, '2026-05-06 12:06:00', '2026-05-06 12:06:00', '2026-05-06 12:10:00', 244, NULL, '2026-05-06 16:06:53', '2026-05-06 16:10:13'),
(80, 3, 3, 14, '2026-05-06 12:07:00', '2026-05-06 12:07:00', '2026-05-06 12:43:00', 276, NULL, '2026-05-06 16:07:22', '2026-05-06 16:43:56'),
(81, 3, 3, 14, '2026-05-06 12:42:00', '2026-05-06 12:42:00', '2026-05-06 12:43:00', 241, NULL, '2026-05-06 16:42:10', '2026-05-06 16:43:56'),
(82, 3, 3, 14, '2026-05-06 12:42:00', '2026-05-06 12:42:00', '2026-05-06 12:43:00', 241, NULL, '2026-05-06 16:42:10', '2026-05-06 16:43:56'),
(97, 3, 3, 14, '2026-05-10 16:39:00', '2026-05-10 16:39:00', NULL, 0, NULL, '2026-05-10 20:39:38', '2026-05-10 20:39:38'),
(98, 3, 3, 14, '2026-05-10 16:39:00', '2026-05-10 16:39:00', '2026-05-10 16:39:00', 240, NULL, '2026-05-10 20:39:38', '2026-05-10 20:39:52'),
(99, 3, 3, 14, '2026-05-10 16:39:00', '2026-05-10 16:39:00', '2026-05-10 16:39:00', 240, NULL, '2026-05-10 20:39:38', '2026-05-10 20:39:52'),
(100, 3, 3, 14, '2026-05-10 16:40:00', '2026-05-10 16:40:00', '2026-05-10 17:19:00', 279, NULL, '2026-05-10 20:40:01', '2026-05-10 21:19:44'),
(101, 3, 3, 14, '2026-05-10 17:19:00', '2026-05-10 17:19:00', '2026-05-10 17:19:00', 240, NULL, '2026-05-10 21:19:40', '2026-05-10 21:19:44'),
(102, 3, 3, 14, '2026-05-11 16:19:00', '2026-05-11 16:19:00', '2026-05-11 16:19:00', 240, NULL, '2026-05-11 20:19:39', '2026-05-11 20:19:43'),
(103, 3, 3, 14, '2026-05-11 16:51:00', '2026-05-11 16:51:00', '2026-05-11 16:53:00', 242, NULL, '2026-05-11 20:51:39', '2026-05-11 20:53:45'),
(104, 3, 3, 14, '2026-05-11 16:51:00', '2026-05-11 16:51:00', '2026-05-11 16:53:00', 242, NULL, '2026-05-11 20:51:39', '2026-05-11 20:53:45'),
(105, 3, 3, 14, '2026-05-11 16:51:00', '2026-05-11 16:51:00', '2026-05-11 16:54:00', 243, NULL, '2026-05-11 20:51:39', '2026-05-11 20:54:11'),
(106, 3, 3, 14, '2026-05-11 16:51:00', '2026-05-11 16:51:00', '2026-05-11 16:53:00', 242, NULL, '2026-05-11 20:51:39', '2026-05-11 20:53:45'),
(107, 3, 3, 14, '2026-05-11 18:23:00', '2026-05-11 18:23:00', '2026-05-11 18:24:00', 241, NULL, '2026-05-11 22:24:00', '2026-05-11 22:24:39'),
(108, 3, 3, 14, '2026-05-11 18:24:00', '2026-05-11 18:24:00', '2026-05-11 18:24:00', 240, NULL, '2026-05-11 22:24:04', '2026-05-11 22:24:23'),
(109, 18, 17, 35, '2026-05-12 11:52:00', '2026-05-12 11:52:00', '2026-05-12 11:53:00', 241, NULL, '2026-05-12 15:53:29', '2026-05-12 15:53:49'),
(110, 3, 3, 14, '2026-05-12 12:10:00', '2026-05-12 12:10:00', NULL, 0, NULL, '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(111, 3, 3, 14, '2026-05-12 12:10:00', '2026-05-12 12:10:00', NULL, 0, NULL, '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(112, 3, 3, 14, '2026-05-12 12:10:00', '2026-05-12 12:10:00', NULL, 0, NULL, '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(113, 3, 3, 14, '2026-05-12 12:10:00', '2026-05-12 12:10:00', NULL, 0, NULL, '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(115, 3, 3, 14, '2026-05-17 15:20:00', '2026-05-17 15:20:00', '2026-05-17 15:21:00', 241, NULL, '2026-05-17 19:20:45', '2026-05-17 19:21:21'),
(116, 3, 3, 14, '2026-05-17 15:20:00', '2026-05-17 15:20:00', '2026-05-17 15:21:00', 241, NULL, '2026-05-17 19:20:45', '2026-05-17 19:21:21'),
(117, 3, 3, 14, '2026-05-17 15:20:00', '2026-05-17 15:20:00', '2026-05-17 15:21:00', 241, NULL, '2026-05-17 19:20:45', '2026-05-17 19:21:21'),
(118, 3, 3, 14, '2026-05-17 15:20:00', '2026-05-17 15:20:00', '2026-05-17 15:21:00', 241, NULL, '2026-05-17 19:20:45', '2026-05-17 19:21:21'),
(119, 3, 3, 14, '2026-05-18 11:03:00', '2026-05-18 11:03:00', '2026-05-18 11:04:00', 241, NULL, '2026-05-18 15:03:03', '2026-05-18 15:04:57'),
(120, 3, 3, 14, '2026-05-18 11:03:00', '2026-05-18 11:03:00', '2026-05-18 11:04:00', 241, NULL, '2026-05-18 15:03:03', '2026-05-18 15:04:57'),
(121, 3, 3, 14, '2026-05-18 11:03:00', '2026-05-18 11:03:00', '2026-05-18 11:04:00', 241, NULL, '2026-05-18 15:03:03', '2026-05-18 15:04:57'),
(122, 3, 3, 14, '2026-05-18 11:03:00', '2026-05-18 11:03:00', '2026-05-18 11:04:00', 241, NULL, '2026-05-18 15:03:03', '2026-05-18 15:04:57'),
(123, 3, 3, 14, '2026-05-18 17:40:00', '2026-05-18 17:40:00', '2026-05-18 17:42:00', 242, NULL, '2026-05-18 21:40:47', '2026-05-18 21:42:16'),
(124, 3, 3, 14, '2026-05-18 17:40:00', '2026-05-18 17:40:00', '2026-05-18 17:42:00', 242, NULL, '2026-05-18 21:40:47', '2026-05-18 21:42:16'),
(125, 3, 3, 14, '2026-05-18 17:40:00', '2026-05-18 17:40:00', '2026-05-18 17:42:00', 242, NULL, '2026-05-18 21:40:47', '2026-05-18 21:42:16'),
(126, 3, 3, 14, '2026-05-18 17:40:00', '2026-05-18 17:40:00', '2026-05-18 17:42:00', 242, NULL, '2026-05-18 21:40:47', '2026-05-18 21:42:16'),
(127, 18, 18, 35, '2026-05-19 20:45:00', '2026-05-19 20:45:00', NULL, 122, NULL, '2026-05-20 00:46:01', '2026-05-20 00:46:01'),
(128, 3, 3, 14, '2026-05-26 12:58:00', '2026-05-26 12:58:00', '2026-05-26 12:59:00', 241, NULL, '2026-05-26 16:58:32', '2026-05-26 17:01:37'),
(129, 3, 3, 14, '2026-05-26 12:58:00', '2026-05-26 12:58:00', '2026-05-26 12:59:00', 241, NULL, '2026-05-26 16:58:32', '2026-05-26 17:01:37'),
(130, 3, 3, 14, '2026-05-26 12:58:00', '2026-05-26 12:58:00', '2026-05-26 12:59:00', 241, NULL, '2026-05-26 16:58:32', '2026-05-26 17:01:37'),
(131, 3, 3, 14, '2026-05-26 12:58:00', '2026-05-26 12:58:00', '2026-05-26 12:59:00', 241, NULL, '2026-05-26 16:58:32', '2026-05-26 17:01:37'),
(132, 18, 17, 35, '2026-05-26 23:38:00', '2026-05-26 23:38:00', NULL, 0, NULL, '2026-05-27 03:38:54', '2026-05-27 03:38:54'),
(133, 3, 3, 14, '2026-06-02 01:52:00', '2026-06-02 01:52:00', '2026-06-02 01:52:00', 240, NULL, '2026-06-02 05:52:18', '2026-06-02 05:52:29'),
(134, 3, 3, 14, '2026-06-02 01:52:00', '2026-06-02 01:52:00', '2026-06-02 01:52:00', 240, NULL, '2026-06-02 05:52:18', '2026-06-02 05:52:29'),
(135, 3, 3, 14, '2026-06-02 01:52:00', '2026-06-02 01:52:00', '2026-06-02 01:52:00', 240, NULL, '2026-06-02 05:52:18', '2026-06-02 05:52:29'),
(136, 18, 17, 35, '2026-06-07 02:12:00', '2026-06-07 02:12:00', '2026-06-07 02:12:00', 240, NULL, '2026-06-07 06:12:30', '2026-06-07 06:12:37'),
(137, 18, 18, 35, '2026-06-07 02:12:00', '2026-06-07 02:12:00', '2026-06-07 02:12:00', 240, NULL, '2026-06-07 06:12:30', '2026-06-07 06:12:37'),
(138, 3, 3, 14, '2026-06-14 22:52:00', '2026-06-14 22:52:00', '2026-06-14 22:52:00', 240, NULL, '2026-06-15 02:52:02', '2026-06-15 02:52:23'),
(139, 3, 3, 14, '2026-06-14 23:05:00', '2026-06-14 23:05:00', NULL, 0, NULL, '2026-06-15 03:05:43', '2026-06-15 03:05:43'),
(140, 23, 19, 45, '2026-06-17 01:11:00', '2026-06-17 01:11:00', '2026-06-17 01:11:00', 240, NULL, '2026-06-17 05:11:20', '2026-06-17 05:11:25'),
(141, 3, 3, 14, '2026-07-06 11:51:00', '2026-07-06 11:51:00', NULL, 0, NULL, '2026-07-06 15:51:27', '2026-07-06 15:51:27'),
(142, 3, 3, 14, '2026-07-07 09:44:00', '2026-07-07 09:44:00', '2026-07-07 12:48:00', 424, NULL, '2026-07-07 13:44:33', '2026-07-07 16:48:13'),
(143, 3, 3, 14, '2026-07-07 14:18:00', '2026-07-07 14:18:00', NULL, 0, NULL, '2026-07-07 18:18:19', '2026-07-07 18:18:19'),
(144, 3, 3, 14, '2026-07-09 10:01:00', '2026-07-09 10:01:00', NULL, 0, NULL, '2026-07-09 14:01:21', '2026-07-09 14:01:21'),
(145, 18, 17, 35, '2026-07-09 11:32:00', '2026-07-09 11:32:00', '2026-07-09 11:32:00', 240, NULL, '2026-07-09 15:32:31', '2026-07-09 15:33:01'),
(146, 18, 18, 35, '2026-07-09 11:32:00', '2026-07-09 11:32:00', NULL, 0, NULL, '2026-07-09 15:32:33', '2026-07-09 15:32:33'),
(147, 3, 3, 14, '2026-07-14 17:48:00', '2026-07-14 17:48:00', NULL, 0, NULL, '2026-07-14 21:48:16', '2026-07-14 21:48:16'),
(148, 3, 3, 14, '2026-09-23 21:30:00', '2026-09-23 21:30:00', '2026-09-23 21:31:00', 241, NULL, '2026-09-24 01:30:59', '2026-09-24 01:31:05'),
(149, 3, 3, 14, '2026-09-23 21:31:00', '2026-09-23 21:31:00', '2026-09-23 21:31:00', 240, NULL, '2026-09-24 01:31:12', '2026-09-24 01:31:32');

-- --------------------------------------------------------

--
-- Table structure for table `sleep_child`
--

DROP TABLE IF EXISTS `sleep_child`;
CREATE TABLE IF NOT EXISTS `sleep_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `sleep_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sleep_child_sleep_id_foreign` (`sleep_id`),
  KEY `sleep_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=160 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sleep_child`
--

INSERT INTO `sleep_child` (`id`, `sleep_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-03-20 15:15:10', '2026-03-20 15:15:10'),
(2, 2, 1, '2026-03-20 15:15:22', '2026-03-20 15:15:22'),
(3, 3, 1, '2026-03-22 00:01:11', '2026-03-22 00:01:11'),
(4, 4, 2, '2026-03-29 01:35:05', '2026-03-29 01:35:05'),
(5, 5, 3, '2026-04-02 11:16:21', '2026-04-02 11:16:21'),
(6, 6, 2, '2026-04-13 14:28:06', '2026-04-13 14:28:06'),
(7, 7, 2, '2026-04-20 00:39:10', '2026-04-20 00:39:10'),
(9, 9, 2, '2026-04-20 00:40:25', '2026-04-20 00:40:25'),
(10, 10, 2, '2026-04-20 03:58:16', '2026-04-20 03:58:16'),
(11, 11, 2, '2026-04-20 03:59:00', '2026-04-20 03:59:00'),
(12, 12, 2, '2026-04-20 19:17:34', '2026-04-20 19:17:34'),
(13, 13, 2, '2026-04-20 19:18:12', '2026-04-20 19:18:12'),
(14, 14, 2, '2026-04-20 19:18:30', '2026-04-20 19:18:30'),
(15, 15, 2, '2026-04-20 23:52:58', '2026-04-20 23:52:58'),
(16, 16, 2, '2026-04-20 23:53:15', '2026-04-20 23:53:15'),
(17, 17, 2, '2026-04-21 17:15:03', '2026-04-21 17:15:03'),
(18, 18, 2, '2026-04-21 17:15:17', '2026-04-21 17:15:17'),
(19, 19, 2, '2026-04-21 17:15:17', '2026-04-21 17:15:17'),
(20, 20, 2, '2026-04-21 17:16:06', '2026-04-21 17:16:06'),
(21, 21, 2, '2026-04-21 17:16:27', '2026-04-21 17:16:27'),
(22, 22, 2, '2026-04-21 17:16:53', '2026-04-21 17:16:53'),
(23, 23, 4, '2026-04-21 17:18:36', '2026-04-21 17:18:36'),
(24, 24, 2, '2026-04-21 17:18:52', '2026-04-21 17:18:52'),
(25, 25, 1, '2026-04-21 17:19:19', '2026-04-21 17:19:19'),
(26, 26, 1, '2026-04-21 17:19:32', '2026-04-21 17:19:32'),
(27, 27, 1, '2026-04-21 17:19:36', '2026-04-21 17:19:36'),
(28, 28, 2, '2026-04-21 17:22:03', '2026-04-21 17:22:03'),
(29, 29, 1, '2026-04-21 17:24:49', '2026-04-21 17:24:49'),
(30, 30, 4, '2026-04-21 17:25:00', '2026-04-21 17:25:00'),
(31, 31, 1, '2026-04-21 17:25:37', '2026-04-21 17:25:37'),
(32, 32, 2, '2026-04-21 17:27:53', '2026-04-21 17:27:53'),
(33, 33, 4, '2026-04-21 17:28:15', '2026-04-21 17:28:15'),
(34, 34, 4, '2026-04-21 17:28:38', '2026-04-21 17:28:38'),
(35, 35, 4, '2026-04-21 17:28:49', '2026-04-21 17:28:49'),
(36, 36, 4, '2026-04-21 17:28:55', '2026-04-21 17:28:55'),
(37, 37, 2, '2026-04-21 17:37:40', '2026-04-21 17:37:40'),
(38, 38, 4, '2026-04-21 17:39:20', '2026-04-21 17:39:20'),
(39, 39, 4, '2026-04-21 17:40:16', '2026-04-21 17:40:16'),
(40, 40, 4, '2026-04-21 17:40:35', '2026-04-21 17:40:35'),
(41, 41, 4, '2026-04-21 17:40:42', '2026-04-21 17:40:42'),
(42, 42, 4, '2026-04-21 17:40:46', '2026-04-21 17:40:46'),
(43, 43, 3, '2026-04-21 17:45:47', '2026-04-21 17:45:47'),
(44, 44, 5, '2026-04-21 17:47:37', '2026-04-21 17:47:37'),
(45, 45, 3, '2026-04-21 17:47:45', '2026-04-21 17:47:45'),
(46, 46, 3, '2026-04-21 17:48:21', '2026-04-21 17:48:21'),
(47, 47, 3, '2026-04-21 17:48:28', '2026-04-21 17:48:28'),
(48, 48, 3, '2026-04-21 17:48:45', '2026-04-21 17:48:45'),
(49, 49, 3, '2026-04-21 17:48:52', '2026-04-21 17:48:52'),
(50, 50, 8, '2026-04-21 17:49:03', '2026-04-21 17:49:03'),
(51, 51, 3, '2026-04-21 17:50:12', '2026-04-21 17:50:12'),
(52, 52, 3, '2026-04-21 17:50:23', '2026-04-21 17:50:23'),
(53, 53, 3, '2026-04-21 17:50:37', '2026-04-21 17:50:37'),
(54, 54, 3, '2026-04-21 17:50:49', '2026-04-21 17:50:49'),
(55, 55, 3, '2026-04-22 10:36:01', '2026-04-22 10:36:01'),
(56, 56, 3, '2026-04-22 10:36:13', '2026-04-22 10:36:13'),
(57, 57, 3, '2026-04-22 10:36:22', '2026-04-22 10:36:22'),
(58, 58, 3, '2026-04-22 10:37:11', '2026-04-22 10:37:11'),
(59, 59, 3, '2026-04-22 10:49:15', '2026-04-22 10:49:15'),
(60, 60, 3, '2026-04-22 10:52:26', '2026-04-22 10:52:26'),
(61, 61, 2, '2026-04-22 17:03:22', '2026-04-22 17:03:22'),
(62, 62, 2, '2026-04-22 17:04:05', '2026-04-22 17:04:05'),
(63, 63, 4, '2026-04-22 22:51:15', '2026-04-22 22:51:15'),
(64, 64, 2, '2026-04-22 22:51:44', '2026-04-22 22:51:44'),
(67, 67, 2, '2026-04-24 13:50:48', '2026-04-24 13:50:48'),
(68, 68, 2, '2026-04-24 13:55:59', '2026-04-24 13:55:59'),
(69, 69, 2, '2026-04-24 14:04:23', '2026-04-24 14:04:23'),
(76, 76, 2, '2026-04-28 14:27:52', '2026-04-28 14:27:52'),
(77, 77, 3, '2026-04-29 14:57:09', '2026-04-29 14:57:09'),
(78, 78, 2, '2026-05-06 16:06:53', '2026-05-06 16:06:53'),
(79, 79, 13, '2026-05-06 16:06:53', '2026-05-06 16:06:53'),
(80, 80, 1, '2026-05-06 16:07:22', '2026-05-06 16:07:22'),
(81, 81, 2, '2026-05-06 16:42:10', '2026-05-06 16:42:10'),
(82, 82, 13, '2026-05-06 16:42:10', '2026-05-06 16:42:10'),
(97, 97, 1, '2026-05-10 20:39:38', '2026-05-10 20:39:38'),
(98, 98, 2, '2026-05-10 20:39:38', '2026-05-10 20:39:38'),
(99, 99, 13, '2026-05-10 20:39:38', '2026-05-10 20:39:38'),
(100, 100, 2, '2026-05-10 20:40:01', '2026-05-10 20:40:01'),
(101, 101, 13, '2026-05-10 21:19:40', '2026-05-10 21:19:40'),
(102, 102, 2, '2026-05-11 20:19:39', '2026-05-11 20:19:39'),
(103, 103, 1, '2026-05-11 20:51:39', '2026-05-11 20:51:39'),
(104, 104, 2, '2026-05-11 20:51:39', '2026-05-11 20:51:39'),
(105, 105, 4, '2026-05-11 20:51:39', '2026-05-11 20:51:39'),
(106, 106, 13, '2026-05-11 20:51:39', '2026-05-11 20:51:39'),
(107, 107, 2, '2026-05-11 22:24:00', '2026-05-11 22:24:00'),
(108, 108, 4, '2026-05-11 22:24:04', '2026-05-11 22:24:04'),
(109, 109, 14, '2026-05-12 15:53:29', '2026-05-12 15:53:29'),
(110, 110, 1, '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(111, 111, 2, '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(112, 112, 4, '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(113, 113, 13, '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(115, 115, 1, '2026-05-17 19:20:45', '2026-05-17 19:20:45'),
(116, 116, 2, '2026-05-17 19:20:45', '2026-05-17 19:20:45'),
(117, 117, 4, '2026-05-17 19:20:45', '2026-05-17 19:20:45'),
(118, 118, 13, '2026-05-17 19:20:45', '2026-05-17 19:20:45'),
(119, 119, 1, '2026-05-18 15:03:03', '2026-05-18 15:03:03'),
(120, 120, 2, '2026-05-18 15:03:03', '2026-05-18 15:03:03'),
(121, 121, 4, '2026-05-18 15:03:03', '2026-05-18 15:03:03'),
(122, 122, 13, '2026-05-18 15:03:03', '2026-05-18 15:03:03'),
(123, 123, 1, '2026-05-18 21:40:47', '2026-05-18 21:40:47'),
(124, 124, 2, '2026-05-18 21:40:47', '2026-05-18 21:40:47'),
(125, 125, 4, '2026-05-18 21:40:47', '2026-05-18 21:40:47'),
(126, 126, 13, '2026-05-18 21:40:47', '2026-05-18 21:40:47'),
(128, 128, 1, '2026-05-26 16:58:32', '2026-05-26 16:58:32'),
(129, 129, 2, '2026-05-26 16:58:32', '2026-05-26 16:58:32'),
(130, 130, 4, '2026-05-26 16:58:32', '2026-05-26 16:58:32'),
(131, 131, 13, '2026-05-26 16:58:32', '2026-05-26 16:58:32'),
(132, 132, 14, '2026-05-27 03:38:54', '2026-05-27 03:38:54'),
(133, 133, 2, '2026-06-02 05:52:18', '2026-06-02 05:52:18'),
(134, 134, 4, '2026-06-02 05:52:18', '2026-06-02 05:52:18'),
(135, 135, 13, '2026-06-02 05:52:18', '2026-06-02 05:52:18'),
(136, 136, 14, '2026-06-07 06:12:30', '2026-06-07 06:12:30'),
(137, 137, 19, '2026-06-07 06:12:30', '2026-06-07 06:12:30'),
(138, 138, 13, '2026-06-15 02:52:02', '2026-06-15 02:52:02'),
(139, 139, 13, '2026-06-15 03:05:43', '2026-06-15 03:05:43'),
(140, 140, 20, '2026-06-17 05:11:20', '2026-06-17 05:11:20'),
(141, 141, 2, '2026-07-06 15:51:27', '2026-07-06 15:51:27'),
(142, 142, 2, '2026-07-07 13:44:33', '2026-07-07 13:44:33'),
(143, 143, 2, '2026-07-07 18:18:19', '2026-07-07 18:18:19'),
(144, 144, 2, '2026-07-09 14:01:21', '2026-07-09 14:01:21'),
(145, 145, 14, '2026-07-09 15:32:31', '2026-07-09 15:32:31'),
(146, 146, 19, '2026-07-09 15:32:33', '2026-07-09 15:32:33'),
(147, 147, 2, '2026-07-14 21:48:16', '2026-07-14 21:48:16'),
(148, 148, 4, '2026-09-24 01:30:59', '2026-09-24 01:30:59'),
(149, 149, 4, '2026-09-24 01:31:12', '2026-09-24 01:31:12');

-- --------------------------------------------------------

--
-- Table structure for table `solids`
--

DROP TABLE IF EXISTS `solids`;
CREATE TABLE IF NOT EXISTS `solids` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration_minutes` int UNSIGNED NOT NULL DEFAULT '0',
  `solid_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `food_item` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity_amount` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity_unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `menu_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reaction` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `solids_nursery_id_foreign` (`nursery_id`),
  KEY `solids_room_id_foreign` (`room_id`),
  KEY `solids_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `solids`
--

INSERT INTO `solids` (`id`, `nursery_id`, `room_id`, `user_id`, `start_time`, `end_time`, `duration_minutes`, `solid_type`, `food_item`, `quantity_amount`, `quantity_unit`, `menu_type`, `reaction`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(1, 3, 3, 14, NULL, NULL, 0, 'dessert', NULL, 'little', 'oz', NULL, NULL, 'Eliezer Marelus ate dessert', NULL, '[]', '2026-04-13 14:31:14', '2026-04-13 14:31:14'),
(2, 3, 3, 14, NULL, NULL, 0, 'refused_food', NULL, 'little', NULL, 'breakfast', 'happy', 'Eliezer Marelus ate Refused food', NULL, '[]', '2026-04-19 19:02:03', '2026-04-19 19:02:03'),
(3, 3, 3, 14, '2026-04-22 18:48:00', '2026-04-22 18:48:00', 0, 'ate_snack', NULL, 'most', NULL, 'dinner', 'okay', 'Eliezer Marelus ate Ate Snack', NULL, '[]', '2026-04-22 22:55:58', '2026-04-22 22:55:58'),
(4, 3, 3, 14, '2026-04-22 18:48:00', '2026-04-22 18:48:00', 0, 'ate_snack', NULL, 'most', NULL, 'dinner', 'okay', 'Eliezer Marelus ate Ate Snack', NULL, '[]', '2026-04-22 22:55:58', '2026-04-22 22:55:58'),
(5, 3, 3, 14, '2026-04-24 09:49:00', '2026-04-24 09:49:00', 0, 'ate_snack', NULL, '5', 'oz', 'breakfast', NULL, 'Eliezer Marelus ate Ate Snack', NULL, '[]', '2026-04-24 13:55:44', '2026-04-24 13:55:44'),
(7, 2, 2, 12, '2026-05-05 07:55:00', '2026-05-05 07:55:00', 0, 'ate_food', NULL, '23', 'oz', 'am_snack', NULL, 'huzaifa, saif ate Food', NULL, '[]', '2026-05-05 17:55:19', '2026-05-05 17:55:19'),
(8, 2, 2, 12, '2026-05-11 06:19:00', '2026-05-11 06:19:00', 0, 'ate_food', NULL, NULL, NULL, NULL, NULL, 'huzaifa ate Ate Food', NULL, '[\"uploads\\/solid-images\\/solid_6a0167e6ae6478.33890145.png\"]', '2026-05-11 10:23:50', '2026-05-11 10:23:50'),
(9, 3, 3, 14, '2026-05-11 16:51:00', '2026-05-11 16:51:00', 0, 'ate_snack', NULL, NULL, NULL, NULL, NULL, 'axWQEVG, Eliezer Marelus, Skjx, yanki chreiber ate Ate Snack', NULL, '[]', '2026-05-11 20:54:34', '2026-05-11 20:54:34'),
(11, 18, 17, 35, '2026-05-26 23:31:00', '2026-05-26 23:31:00', 0, 'ate_food', NULL, NULL, 'tbsp', 'lunch', 'happy', 'geli ate Food', NULL, '[]', '2026-05-27 03:40:42', '2026-05-27 03:40:42'),
(12, 3, 3, 14, '2026-06-14 23:03:00', '2026-06-14 23:03:00', 0, 'refused_food', NULL, NULL, NULL, 'am_snack', 'sad', 'Eliezer Marelus refused food', NULL, '[]', '2026-06-15 03:06:30', '2026-06-15 03:06:30'),
(13, 3, 3, 14, '2026-07-13 18:09:00', '2026-07-13 18:09:00', 0, 'cereal', NULL, NULL, 'piece(s)', NULL, NULL, 'Eliezer Marelus ate cereal', NULL, '[]', '2026-07-13 22:10:12', '2026-07-13 22:10:12'),
(14, 3, 3, 14, '2026-07-13 18:10:00', '2026-07-13 18:10:00', 0, 'veggie', NULL, NULL, NULL, NULL, 'okay', 'Eliezer Marelus ate veggies', NULL, '[]', '2026-07-13 22:11:59', '2026-07-13 22:11:59'),
(15, 3, 3, 14, '2026-09-23 21:30:00', '2026-09-23 21:30:00', 0, 'fruit', NULL, NULL, NULL, NULL, NULL, 'yanki chreiber ate fruits', NULL, '[]', '2026-09-24 01:30:53', '2026-09-24 01:30:53');

-- --------------------------------------------------------

--
-- Table structure for table `solid_child`
--

DROP TABLE IF EXISTS `solid_child`;
CREATE TABLE IF NOT EXISTS `solid_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `solid_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `solid_child_solid_id_child_id_unique` (`solid_id`,`child_id`),
  KEY `solid_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `solid_child`
--

INSERT INTO `solid_child` (`id`, `solid_id`, `child_id`, `created_at`, `updated_at`) VALUES
(1, 1, 2, '2026-04-13 14:31:14', '2026-04-13 14:31:14'),
(2, 2, 2, '2026-04-19 19:02:03', '2026-04-19 19:02:03'),
(3, 4, 2, '2026-04-22 22:55:58', '2026-04-22 22:55:58'),
(4, 3, 2, '2026-04-22 22:55:58', '2026-04-22 22:55:58'),
(5, 5, 2, '2026-04-24 13:55:44', '2026-04-24 13:55:44'),
(7, 7, 3, '2026-05-05 17:55:19', '2026-05-05 17:55:19'),
(8, 7, 5, '2026-05-05 17:55:19', '2026-05-05 17:55:19'),
(9, 8, 3, '2026-05-11 10:23:50', '2026-05-11 10:23:50'),
(10, 9, 1, '2026-05-11 20:54:34', '2026-05-11 20:54:34'),
(11, 9, 2, '2026-05-11 20:54:34', '2026-05-11 20:54:34'),
(12, 9, 4, '2026-05-11 20:54:34', '2026-05-11 20:54:34'),
(13, 9, 13, '2026-05-11 20:54:34', '2026-05-11 20:54:34'),
(15, 11, 14, '2026-05-27 03:40:42', '2026-05-27 03:40:42'),
(16, 12, 2, '2026-06-15 03:06:30', '2026-06-15 03:06:30'),
(17, 13, 2, '2026-07-13 22:10:12', '2026-07-13 22:10:12'),
(18, 14, 2, '2026-07-13 22:11:59', '2026-07-13 22:11:59'),
(19, 15, 4, '2026-09-24 01:30:53', '2026-09-24 01:30:53');

-- --------------------------------------------------------

--
-- Table structure for table `staff_action_logs`
--

DROP TABLE IF EXISTS `staff_action_logs`;
CREATE TABLE IF NOT EXISTS `staff_action_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint UNSIGNED DEFAULT NULL,
  `child_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `occurred_at` datetime DEFAULT NULL,
  `meta` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sal_nursery_time_idx` (`nursery_id`,`occurred_at`),
  KEY `sal_nursery_user_time_idx` (`nursery_id`,`user_id`,`occurred_at`),
  KEY `sal_room_fk` (`room_id`),
  KEY `sal_user_fk` (`user_id`)
) ;

--
-- Dumping data for table `staff_action_logs`
--

INSERT INTO `staff_action_logs` (`id`, `nursery_id`, `user_id`, `room_id`, `action`, `entity_type`, `entity_id`, `child_ids`, `occurred_at`, `meta`, `created_at`, `updated_at`) VALUES
(1, 2, 12, 2, 'created', 'sign', 9, '[3]', '2026-03-28 17:07:53', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-03-28 17:07:56', '2026-03-28 17:07:56'),
(2, 3, 14, 3, 'created', 'sleep', 4, '[2]', '2026-03-29 01:35:05', '{\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-03-29 01:35:05', '2026-03-29 01:35:05'),
(3, 3, 14, 3, 'created', 'cup', 1, '[2]', '2026-03-29 01:37:36', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of Milk\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-03-29 01:37:36', '2026-03-29 01:37:36'),
(4, 2, 12, 2, 'created', 'sign', 10, '[3]', '2026-03-29 01:46:56', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"_v\":1}', '2026-03-29 01:46:58', '2026-03-29 01:46:58'),
(5, 2, 12, 2, 'created', 'diary', 1, '[3]', '2026-03-29 01:47:03', '{\"title\":\"test\",\"note\":\"test\",\"_v\":1}', '2026-03-29 01:47:03', '2026-03-29 01:47:03'),
(6, 2, 12, 2, 'created', 'sign', 11, '[3]', '2026-03-29 01:47:09', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-03-29 01:47:11', '2026-03-29 01:47:11'),
(7, 2, 12, 2, 'created', 'sign', 12, '[3]', '2026-03-31 12:01:42', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"_v\":1}', '2026-03-31 12:01:44', '2026-03-31 12:01:44'),
(8, 2, 12, 2, 'created', 'sign', 13, '[3]', '2026-03-31 12:02:31', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-03-31 12:02:33', '2026-03-31 12:02:33'),
(9, 3, 14, 3, 'created', 'message', 1, '[2]', '2026-03-31 13:05:22', '{\"body\":\"tg\",\"_v\":1}', '2026-03-31 13:05:22', '2026-03-31 13:05:22'),
(10, 3, 14, 3, 'created', 'bottle', 3, '[2]', '2026-03-31 13:23:31', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk\",\"_v\":1}', '2026-03-31 13:23:31', '2026-03-31 13:23:31'),
(11, 3, 14, 3, 'created', 'sign', 14, '[2]', '2026-03-31 13:23:51', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-03-31 13:23:51', '2026-03-31 13:23:51'),
(12, 3, 14, 3, 'created', 'sign', 15, '[2]', '2026-03-31 13:25:08', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-03-31 13:25:10', '2026-03-31 13:25:10'),
(13, 3, 14, 3, 'created', 'sign', 16, '[2]', '2026-03-31 13:25:10', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-03-31 13:25:12', '2026-03-31 13:25:12'),
(14, 3, 14, 3, 'created', 'sign', 17, '[2]', '2026-03-31 13:25:10', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"_v\":1}', '2026-03-31 13:25:12', '2026-03-31 13:25:12'),
(15, 3, 14, 3, 'created', 'sign', 18, '[2]', '2026-04-01 15:27:55', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"_v\":1}', '2026-04-01 15:27:57', '2026-04-01 15:27:57'),
(16, 3, 14, 3, 'created', 'sign', 19, '[2]', '2026-04-01 15:27:57', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"_v\":1}', '2026-04-01 15:27:58', '2026-04-01 15:27:58'),
(17, 3, 14, 3, 'created', 'sign', 20, '[2]', '2026-04-01 15:28:04', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-01 15:28:05', '2026-04-01 15:28:05'),
(18, 2, 12, 2, 'created', 'sign', 23, '[3]', '2026-04-01 17:38:18', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-01 17:38:20', '2026-04-01 17:38:20'),
(19, 2, 12, 2, 'deleted', 'sign', 23, '[3]', '2026-04-01 17:38:18', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-01 17:38:27', '2026-04-01 17:38:27'),
(20, 2, 12, 2, 'deleted', 'sign', 21, '[3]', '2026-04-01 17:24:40', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-01 17:38:29', '2026-04-01 17:38:29'),
(21, 2, 12, 2, 'deleted', 'sign', 22, '[3]', '2026-04-01 17:25:09', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-01 17:38:32', '2026-04-01 17:38:32'),
(22, 2, 12, 2, 'deleted', 'sign', 26, '[3]', '2026-04-02 11:03:54', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-02 11:05:44', '2026-04-02 11:05:44'),
(23, 2, 12, 2, 'deleted', 'sign', 25, '[3]', '2026-04-02 11:01:40', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-02 11:05:46', '2026-04-02 11:05:46'),
(24, 2, 12, 2, 'deleted', 'sign', 24, '[3]', '2026-04-02 10:45:53', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-02 11:05:49', '2026-04-02 11:05:49'),
(25, 2, 12, 2, 'created', 'sign', 27, '[3]', '2026-04-02 11:07:07', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-02 11:07:10', '2026-04-02 11:07:10'),
(26, 2, 12, 2, 'created', 'sign', 28, '[3]', '2026-04-02 11:09:15', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-02 11:09:20', '2026-04-02 11:09:20'),
(27, 2, 12, 2, 'created', 'sign', 29, '[3]', '2026-04-02 11:10:08', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-02 11:10:25', '2026-04-02 11:10:25'),
(28, 2, 12, 2, 'created', 'sign', 30, '[3]', '2026-04-02 11:11:48', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-02 11:11:59', '2026-04-02 11:11:59'),
(29, 2, 12, 2, 'created', 'sign', 31, '[3]', '2026-04-02 11:14:08', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-02 11:14:11', '2026-04-02 11:14:11'),
(30, 2, 12, 2, 'created', 'sign', 32, '[3]', '2026-04-02 11:15:53', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"_v\":1}', '2026-04-02 11:15:57', '2026-04-02 11:15:57'),
(31, 2, 12, 2, 'created', 'sign', 33, '[3]', '2026-04-02 11:15:57', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"_v\":1}', '2026-04-02 11:16:00', '2026-04-02 11:16:00'),
(32, 2, 12, 2, 'created', 'activity', 2, '[3]', '2026-04-02 11:16:16', '{\"type\":\"playing_alone\",\"note\":\"huzaifa is playing alone\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-02 11:16:16', '2026-04-02 11:16:16'),
(33, 2, 12, 2, 'created', 'sleep', 5, '[3]', '2026-04-02 11:16:21', '{\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-02 11:16:21', '2026-04-02 11:16:21'),
(34, 2, 12, 2, 'created', 'sign', 34, '[3]', '2026-04-02 11:16:37', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"_v\":1}', '2026-04-02 11:16:39', '2026-04-02 11:16:39'),
(35, 3, 14, 3, 'created', 'sign', 35, '[1,2]', '2026-04-13 14:25:03', '{\"sign_type\":\"sign_in\",\"note\":\"<name>: Sign In\",\"_v\":1}', '2026-04-13 14:25:03', '2026-04-13 14:25:03'),
(36, 3, 14, 3, 'created', 'bottle', 4, '[2]', '2026-04-13 14:27:33', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk (3h 4m) \\u00e2\\u02dc\\u00b9\",\"_v\":1}', '2026-04-13 14:27:33', '2026-04-13 14:27:33'),
(37, 3, 14, 3, 'created', 'sleep', 6, '[2]', '2026-04-13 14:28:06', '{\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-13 14:28:06', '2026-04-13 14:28:06'),
(38, 3, 14, 3, 'created', 'sign', 36, '[2]', '2026-04-13 14:28:33', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-13 14:28:35', '2026-04-13 14:28:35'),
(39, 3, 14, 3, 'created', 'sign', 37, '[2]', '2026-04-13 14:28:35', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-13 14:28:37', '2026-04-13 14:28:37'),
(40, 3, 14, 3, 'created', 'sign', 38, '[2]', '2026-04-13 14:28:35', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-13 14:28:37', '2026-04-13 14:28:37'),
(41, 3, 14, 3, 'created', 'sign', 39, '[2]', '2026-04-13 14:28:46', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-13 14:28:48', '2026-04-13 14:28:48'),
(42, 3, 14, 3, 'created', 'sign', 40, '[2]', '2026-04-13 14:28:48', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-13 14:28:50', '2026-04-13 14:28:50'),
(43, 3, 14, 3, 'created', 'sign', 41, '[2]', '2026-04-13 14:28:56', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-13 14:28:57', '2026-04-13 14:28:57'),
(44, 3, 14, 3, 'created', 'sign', 42, '[2]', '2026-04-13 14:28:58', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-13 14:28:59', '2026-04-13 14:28:59'),
(45, 3, 14, 3, 'created', 'solid', 1, '[2]', '2026-04-13 14:31:14', '{\"type\":\"dessert\",\"quantity\":\"little\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus ate dessert\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-13 14:31:14', '2026-04-13 14:31:14'),
(46, 3, 14, 3, 'created', 'bottle', 5, '[4]', '2026-04-13 15:31:33', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"yanki chreiber drank 10 oz of milk (5h 4m)\",\"_v\":1}', '2026-04-13 15:31:33', '2026-04-13 15:31:33'),
(47, 3, 14, 3, 'created', 'bottle', 6, '[4]', '2026-04-13 15:32:00', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"yanki chreiber drank 10 oz of milk (5h 4m)\",\"_v\":1}', '2026-04-13 15:32:00', '2026-04-13 15:32:00'),
(48, 3, 14, 3, 'created', 'bottle', 7, '[4]', '2026-04-13 15:32:03', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"yanki chreiber drank 10 oz of milk (5h 4m)\",\"_v\":1}', '2026-04-13 15:32:03', '2026-04-13 15:32:03'),
(49, 3, 14, 3, 'created', 'bottle', 8, '[4]', '2026-04-13 15:32:05', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"yanki chreiber drank 10 oz of milk (5h 4m)\",\"_v\":1}', '2026-04-13 15:32:05', '2026-04-13 15:32:05'),
(50, 3, 14, 3, 'created', 'bottle', 9, '[4]', '2026-04-13 15:32:05', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"yanki chreiber drank 10 oz of milk (5h 4m)\",\"_v\":1}', '2026-04-13 15:32:05', '2026-04-13 15:32:05'),
(51, 3, 14, 3, 'created', 'bottle', 10, '[4]', '2026-04-13 15:32:05', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"yanki chreiber drank 10 oz of milk (5h 4m)\",\"_v\":1}', '2026-04-13 15:32:05', '2026-04-13 15:32:05'),
(52, 3, 14, 3, 'created', 'sign', 43, '[4]', '2026-04-13 15:32:07', '{\"sign_type\":\"sign_in\",\"note\":\"yanki chreiber: Sign In\",\"_v\":1}', '2026-04-13 15:32:07', '2026-04-13 15:32:07'),
(53, 3, 14, 3, 'created', 'sign', 44, '[4]', '2026-04-13 15:33:03', '{\"sign_type\":\"sign_in\",\"note\":\"yanki chreiber: Sign In\",\"_v\":1}', '2026-04-13 15:33:03', '2026-04-13 15:33:03'),
(54, 3, 14, 3, 'created', 'message', 2, '[4]', '2026-04-13 15:33:11', '{\"body\":\"jnhhvgh\",\"_v\":1}', '2026-04-13 15:33:11', '2026-04-13 15:33:11'),
(55, 3, 14, 3, 'created', 'diaper', 1, '[2]', '2026-04-13 15:33:26', '{\"type\":\"bm\",\"quantity\":\"small\",\"note\":\"Eliezer Marelus had a BM diaper\",\"_v\":1}', '2026-04-13 15:33:26', '2026-04-13 15:33:26'),
(56, 3, 14, 3, 'created', 'diaper', 2, '[2]', '2026-04-13 15:33:31', '{\"type\":\"bm\",\"quantity\":\"small\",\"note\":\"Eliezer Marelus had a BM diaper\",\"_v\":1}', '2026-04-13 15:33:31', '2026-04-13 15:33:31'),
(57, 3, 14, 3, 'created', 'sign', 45, '[4]', '2026-04-13 15:33:32', '{\"sign_type\":\"sign_out\",\"note\":\"yanki chreiber: Sign Out\",\"_v\":1}', '2026-04-13 15:33:34', '2026-04-13 15:33:34'),
(58, 3, 14, 3, 'created', 'sign', 46, '[4]', '2026-04-13 15:33:33', '{\"sign_type\":\"sign_out\",\"note\":\"yanki chreiber: Sign Out\",\"_v\":1}', '2026-04-13 15:33:35', '2026-04-13 15:33:35'),
(59, 3, 14, 3, 'created', 'bottle', 11, '[1]', '2026-04-13 16:03:17', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:17', '2026-04-13 16:03:17'),
(60, 3, 14, 3, 'created', 'bottle', 12, '[1]', '2026-04-13 16:03:39', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:39', '2026-04-13 16:03:39'),
(61, 3, 14, 3, 'created', 'bottle', 13, '[1]', '2026-04-13 16:03:40', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:40', '2026-04-13 16:03:40'),
(62, 3, 14, 3, 'created', 'bottle', 14, '[1]', '2026-04-13 16:03:40', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:40', '2026-04-13 16:03:40'),
(63, 3, 14, 3, 'created', 'bottle', 15, '[1]', '2026-04-13 16:03:40', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:40', '2026-04-13 16:03:40'),
(64, 3, 14, 3, 'created', 'bottle', 16, '[1]', '2026-04-13 16:03:41', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:41', '2026-04-13 16:03:41'),
(65, 3, 14, 3, 'created', 'bottle', 17, '[1]', '2026-04-13 16:03:41', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:41', '2026-04-13 16:03:41'),
(66, 3, 14, 3, 'created', 'bottle', 18, '[1]', '2026-04-13 16:03:42', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:42', '2026-04-13 16:03:42'),
(67, 3, 14, 3, 'created', 'bottle', 19, '[1]', '2026-04-13 16:03:42', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:42', '2026-04-13 16:03:42'),
(68, 3, 14, 3, 'created', 'bottle', 20, '[1]', '2026-04-13 16:03:42', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx drank 10 oz of milk\",\"_v\":1}', '2026-04-13 16:03:42', '2026-04-13 16:03:42'),
(69, 2, 12, 2, 'created', 'message', 3, '[3]', '2026-04-14 15:58:44', '{\"body\":\"sds\",\"_v\":1}', '2026-04-14 15:58:44', '2026-04-14 15:58:44'),
(70, 3, 14, 3, 'created', 'sign', 47, '[2]', '2026-04-16 16:16:15', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"_v\":1}', '2026-04-16 16:16:15', '2026-04-16 16:16:15'),
(71, 3, 14, 3, 'created', 'diaper', 3, '[2]', '2026-04-16 16:16:42', '{\"type\":\"bm\",\"quantity\":\"small\",\"note\":\"Eliezer Marelus had a BM diaper\",\"_v\":1}', '2026-04-16 16:16:42', '2026-04-16 16:16:42'),
(72, 3, 14, 3, 'created', 'sign', 48, '[2]', '2026-04-16 16:16:57', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"_v\":1}', '2026-04-16 16:16:57', '2026-04-16 16:16:57'),
(73, 3, 14, 3, 'created', 'sign', 49, '[2]', '2026-04-16 16:17:33', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-16 16:17:36', '2026-04-16 16:17:36'),
(74, 3, 14, 3, 'created', 'sign', 50, '[4]', '2026-04-16 16:18:59', '{\"sign_type\":\"sign_in\",\"note\":\"yanki chreiber: Sign In\",\"_v\":1}', '2026-04-16 16:18:59', '2026-04-16 16:18:59'),
(75, 3, 14, 3, 'created', 'diaper', 4, '[4]', '2026-04-16 16:19:25', '{\"type\":\"bm_wet\",\"quantity\":\"small\",\"note\":\"yanki chreiber had a BM and wet diaper\",\"_v\":1}', '2026-04-16 16:19:25', '2026-04-16 16:19:25'),
(76, 3, 14, 3, 'created', 'sign', 51, '[4]', '2026-04-16 16:19:50', '{\"sign_type\":\"sign_out\",\"note\":\"yanki chreiber: Sign Out\",\"_v\":1}', '2026-04-16 16:19:52', '2026-04-16 16:19:52'),
(77, 3, 14, 3, 'created', 'sign', 52, '[4]', '2026-04-16 16:19:52', '{\"sign_type\":\"sign_out\",\"note\":\"yanki chreiber: Sign Out\",\"_v\":1}', '2026-04-16 16:19:54', '2026-04-16 16:19:54'),
(78, 3, 14, 3, 'created', 'sign', 53, '[2]', '2026-04-17 14:08:27', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"_v\":1}', '2026-04-17 14:08:27', '2026-04-17 14:08:27'),
(79, 3, 14, 3, 'created', 'message', 4, '[2]', '2026-04-17 14:09:05', '{\"body\":\"jkjfhdfbhef\",\"_v\":1}', '2026-04-17 14:09:05', '2026-04-17 14:09:05'),
(80, 3, 14, 3, 'created', 'message', 5, '[2]', '2026-04-17 14:09:10', '{\"body\":\"jkjfhdfbhef\",\"_v\":1}', '2026-04-17 14:09:10', '2026-04-17 14:09:10'),
(81, 3, 14, 3, 'created', 'message', 6, '[2]', '2026-04-17 14:09:16', '{\"body\":\"jkjfhdfbhef\",\"_v\":1}', '2026-04-17 14:09:16', '2026-04-17 14:09:16'),
(82, 3, 14, 3, 'created', 'message', 7, '[2]', '2026-04-17 14:09:19', '{\"body\":\"jkjfhdfbhef\",\"_v\":1}', '2026-04-17 14:09:19', '2026-04-17 14:09:19'),
(83, 3, 14, 3, 'created', 'sign', 54, '[2]', '2026-04-17 14:09:19', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"_v\":1}', '2026-04-17 14:09:19', '2026-04-17 14:09:19'),
(84, 3, 14, 3, 'created', 'message', 8, '[2]', '2026-04-17 14:09:23', '{\"body\":\"jkjfhdfbhef\",\"_v\":1}', '2026-04-17 14:09:23', '2026-04-17 14:09:23'),
(85, 3, 14, 3, 'created', 'sign', 55, '[2]', '2026-04-17 14:09:32', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-17 14:09:34', '2026-04-17 14:09:34'),
(86, 3, 14, 3, 'created', 'sign', 56, '[2]', '2026-04-17 14:09:34', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"_v\":1}', '2026-04-17 14:09:35', '2026-04-17 14:09:35'),
(87, 3, 14, 3, 'created', 'sign', 57, '[1]', '2026-04-17 14:36:16', '{\"sign_type\":\"sign_in\",\"note\":\"Skjx: Sign In\",\"_v\":1}', '2026-04-17 14:36:16', '2026-04-17 14:36:16'),
(88, 2, 12, 2, 'created', 'sign', 58, '[5]', '2026-04-18 12:18:31', '{\"sign_type\":\"sign_in\",\"note\":\"saif: Sign In\",\"_v\":1}', '2026-04-18 12:18:31', '2026-04-18 12:18:31'),
(89, 2, 12, 2, 'created', 'message', 9, '[5]', '2026-04-18 12:18:52', '{\"body\":\"sss\",\"_v\":1}', '2026-04-18 12:18:52', '2026-04-18 12:18:52'),
(90, 2, 12, 2, 'created', 'bottle', 21, '[5]', '2026-04-18 12:19:50', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"saif drank 10 oz of milk \\u00f0\\u0178\\u2122\\u201a\",\"_v\":1}', '2026-04-18 12:19:50', '2026-04-18 12:19:50'),
(91, 2, 12, 2, 'created', 'sign', 59, '[5]', '2026-04-18 12:52:38', '{\"sign_type\":\"sign_out\",\"note\":\"saif: Sign Out\",\"_v\":1}', '2026-04-18 12:52:41', '2026-04-18 12:52:41'),
(92, 2, 12, 2, 'deleted', 'sign', 59, '[5]', '2026-04-18 12:52:38', '{\"sign_type\":\"sign_out\",\"note\":\"saif: Sign Out\",\"_v\":1}', '2026-04-18 13:17:41', '2026-04-18 13:17:41'),
(93, 2, 12, 2, 'created', 'sign', 60, '[5]', '2026-04-18 13:17:49', '{\"sign_type\":\"sign_out\",\"note\":\"saif: Sign Out\",\"_v\":1}', '2026-04-18 13:17:52', '2026-04-18 13:17:52'),
(94, 2, 12, 2, 'updated', 'bottle', 21, '[5]', '2026-04-18 12:19:00', '{\"type\":\"milk\",\"quantity\":\"10.00\",\"unit\":\"oz\",\"note\":\"saif drank 10.00 oz of milk \\u00f0\\u0178\\u2122\\u201a\",\"_v\":1}', '2026-04-18 13:20:29', '2026-04-18 13:20:29'),
(95, 2, 12, 2, 'deleted', 'sign', 60, '[5]', '2026-04-18 13:17:49', '{\"sign_type\":\"sign_out\",\"note\":\"saif: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-18 13:36:19', '2026-04-18 13:36:19'),
(96, 2, 12, 2, 'deleted', 'bottle', 21, '[5]', '2026-04-18 12:19:00', '{\"type\":\"milk\",\"quantity\":\"10.00\",\"unit\":\"oz\",\"note\":\"saif drank 10.00 oz of milk \\u00f0\\u0178\\u2122\\u201a\",\"extra_note\":\"husnain\",\"_v\":1}', '2026-04-18 13:36:23', '2026-04-18 13:36:23'),
(97, 2, 12, 2, 'deleted', 'message', 9, '[5]', '2026-04-18 12:18:52', '{\"body\":\"sss\",\"_v\":1}', '2026-04-18 13:36:26', '2026-04-18 13:36:26'),
(98, 2, 12, 2, 'created', 'message', 10, '[5]', '2026-04-18 13:36:44', '{\"body\":\"is ok?\",\"_v\":1}', '2026-04-18 13:36:44', '2026-04-18 13:36:44'),
(99, 2, 12, 2, 'created', 'bottle', 22, '[5]', '2026-04-18 13:37:56', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"saif drank 10 oz of milk\",\"extra_note\":\"hot milk\",\"_v\":1}', '2026-04-18 13:37:56', '2026-04-18 13:37:56'),
(100, 2, 12, 2, 'created', 'sign', 61, '[5]', '2026-04-18 13:38:04', '{\"sign_type\":\"sign_out\",\"note\":\"saif: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-18 13:38:07', '2026-04-18 13:38:07'),
(101, 3, 14, 3, 'created', 'sign', 62, '[2]', '2026-04-19 03:13:45', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-19 03:13:46', '2026-04-19 03:13:46'),
(102, 3, 14, 3, 'created', 'bottle', 23, '[2]', '2026-04-19 03:14:05', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk (3h 4m)\",\"extra_note\":null,\"_v\":1}', '2026-04-19 03:14:05', '2026-04-19 03:14:05'),
(103, 3, 14, 3, 'created', 'sign', 63, '[2]', '2026-04-19 03:14:15', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-19 03:14:17', '2026-04-19 03:14:17'),
(104, 3, 14, 3, 'created', 'sign', 64, '[2]', '2026-04-19 03:14:17', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-19 03:14:18', '2026-04-19 03:14:18'),
(105, 3, 14, 3, 'created', 'sign', 65, '[2]', '2026-04-19 03:14:17', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-19 03:14:19', '2026-04-19 03:14:19'),
(106, 3, 14, 3, 'created', 'sign', 66, '[2]', '2026-04-19 19:01:37', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-19 19:01:37', '2026-04-19 19:01:37'),
(107, 3, 14, 3, 'created', 'bottle', 24, '[2]', '2026-04-19 19:01:45', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk\",\"extra_note\":null,\"_v\":1}', '2026-04-19 19:01:45', '2026-04-19 19:01:45'),
(108, 3, 14, 3, 'created', 'diaper', 5, '[2]', '2026-04-19 19:01:53', '{\"type\":\"bm\",\"quantity\":\"small\",\"note\":\"Eliezer Marelus had a BM diaper\",\"extra_note\":null,\"_v\":1}', '2026-04-19 19:01:53', '2026-04-19 19:01:53'),
(109, 3, 14, 3, 'created', 'solid', 2, '[2]', '2026-04-19 19:02:03', '{\"type\":\"refused_food\",\"quantity\":\"little\",\"unit\":null,\"note\":\"Eliezer Marelus ate Refused food\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-19 19:02:03', '2026-04-19 19:02:03'),
(110, 3, 14, 3, 'created', 'cup', 2, '[2]', '2026-04-19 19:02:26', '{\"type\":\"juice\",\"quantity\":\"10\",\"unit\":\"ml\",\"note\":\"Eliezer Marelus drank 10 ml of juice\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-19 19:02:26', '2026-04-19 19:02:26'),
(111, 3, 14, 3, 'created', 'cup', 3, '[2]', '2026-04-19 19:02:32', '{\"type\":\"juice\",\"quantity\":\"10\",\"unit\":\"ml\",\"note\":\"Eliezer Marelus drank 10 ml of juice\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-19 19:02:32', '2026-04-19 19:02:32'),
(112, 3, 14, 3, 'created', 'cup', 4, '[2]', '2026-04-19 19:02:33', '{\"type\":\"juice\",\"quantity\":\"10\",\"unit\":\"ml\",\"note\":\"Eliezer Marelus drank 10 ml of juice\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-19 19:02:33', '2026-04-19 19:02:33'),
(113, 3, 14, 3, 'created', 'sign', 67, '[2]', '2026-04-19 19:02:37', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":\"lovley\",\"_v\":1}', '2026-04-19 19:02:40', '2026-04-19 19:02:40'),
(114, 3, 14, 3, 'created', 'sign', 68, '[4]', '2026-04-20 00:38:43', '{\"sign_type\":\"sign_in\",\"note\":\"yanki chreiber: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 00:38:43', '2026-04-20 00:38:43'),
(115, 3, 14, 3, 'created', 'bottle', 25, '[2]', '2026-04-20 00:38:54', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk\",\"extra_note\":null,\"_v\":1}', '2026-04-20 00:38:54', '2026-04-20 00:38:54'),
(116, 3, 14, 3, 'created', 'sleep', 7, '[2]', '2026-04-20 00:39:10', '{\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-20 00:39:10', '2026-04-20 00:39:10'),
(117, 3, 14, 3, 'created', 'sleep', 8, '[2]', '2026-04-20 23:42:00', '{\"note\":null,\"start_time\":\"2026-04-20T18:42:00.000000Z\",\"end_time\":\"2026-04-20T18:43:00.000000Z\",\"_v\":1}', '2026-04-20 00:40:09', '2026-04-20 00:40:09'),
(118, 3, 14, 3, 'created', 'sleep', 9, '[2]', '2026-04-20 00:40:25', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-20T18:43:00.000000Z\",\"_v\":1}', '2026-04-20 00:40:25', '2026-04-20 00:40:25'),
(119, 3, 14, 3, 'created', 'sign', 69, '[2]', '2026-04-20 00:40:36', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 00:40:39', '2026-04-20 00:40:39'),
(120, 3, 14, 3, 'created', 'sign', 70, '[2]', '2026-04-20 00:40:38', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 00:40:40', '2026-04-20 00:40:40'),
(121, 3, 14, 3, 'created', 'sign', 71, '[2]', '2026-04-20 00:41:51', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 00:41:53', '2026-04-20 00:41:53'),
(122, 3, 14, 3, 'created', 'sign', 72, '[2]', '2026-04-20 03:54:28', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 03:54:28', '2026-04-20 03:54:28'),
(123, 3, 14, 3, 'created', 'sleep', 10, '[2]', '2026-04-20 10:01:00', '{\"note\":null,\"start_time\":\"2026-04-20T05:01:00.000000Z\",\"end_time\":\"2026-04-19T23:02:00.000000Z\",\"_v\":1}', '2026-04-20 03:58:16', '2026-04-20 03:58:16'),
(124, 3, 14, 3, 'created', 'sleep', 11, '[2]', '2026-04-20 03:01:00', '{\"note\":null,\"start_time\":\"2026-04-19T22:01:00.000000Z\",\"end_time\":\"2026-04-19T23:58:00.000000Z\",\"_v\":1}', '2026-04-20 03:59:00', '2026-04-20 03:59:00'),
(125, 2, 12, 2, 'created', 'sign', 73, '[5]', '2026-04-20 09:40:25', '{\"sign_type\":\"sign_in\",\"note\":\"saif: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 09:40:25', '2026-04-20 09:40:25'),
(126, 2, 12, 2, 'created', 'message', 11, '[5]', '2026-04-20 09:42:21', '{\"body\":\"rty\",\"_v\":1}', '2026-04-20 09:42:21', '2026-04-20 09:42:21'),
(127, 3, 14, 3, 'created', 'sign', 76, '[2]', '2026-04-20 13:42:17', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 13:42:17', '2026-04-20 13:42:17'),
(128, 3, 14, 3, 'created', 'sign', 77, '[2]', '2026-04-20 13:42:25', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 13:42:28', '2026-04-20 13:42:28'),
(129, 3, 14, 3, 'created', 'sign', 78, '[2]', '2026-04-20 13:46:01', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 13:46:01', '2026-04-20 13:46:01'),
(130, 3, 14, 3, 'created', 'bottle', 26, '[2]', '2026-04-20 13:46:23', '{\"type\":\"water\",\"quantity\":\"10\",\"unit\":\"ml\",\"note\":\"Eliezer Marelus drank 10 ml of water \\u00f0\\u0178\\u2122\\u201a\",\"extra_note\":null,\"_v\":1}', '2026-04-20 13:46:23', '2026-04-20 13:46:23'),
(131, 3, 14, 3, 'created', 'sign', 79, '[2]', '2026-04-20 13:46:34', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 13:46:36', '2026-04-20 13:46:36'),
(132, 3, 14, 3, 'created', 'sign', 80, '[2]', '2026-04-20 13:57:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 13:57:00', '2026-04-20 13:57:00'),
(133, 3, 14, 3, 'created', 'bottle', 27, '[2]', '2026-04-20 11:58:00', '{\"type\":\"water\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of water (2h 1m)\",\"extra_note\":null,\"_v\":1}', '2026-04-20 13:57:32', '2026-04-20 13:57:32'),
(134, 2, 12, 2, 'created', 'sign', 81, '[8]', '2026-04-20 13:59:36', '{\"sign_type\":\"sign_in\",\"note\":\"test test: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 13:59:36', '2026-04-20 13:59:36'),
(135, 2, 12, 2, 'created', 'message', 12, '[8]', '2026-04-20 13:59:42', '{\"body\":\"sdf\",\"_v\":1}', '2026-04-20 13:59:42', '2026-04-20 13:59:42'),
(136, 3, 14, 3, 'created', 'sign', 83, '[4]', '2026-04-20 14:02:47', '{\"sign_type\":\"sign_in\",\"note\":\"yanki chreiber: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:02:47', '2026-04-20 14:02:47'),
(137, 3, 14, 3, 'created', 'bottle', 28, '[4]', '2026-04-20 11:03:00', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"yanki chreiber drank 10 oz of milk (1h 2m)\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:03:00', '2026-04-20 14:03:00'),
(138, 3, 14, 3, 'deleted', 'sleep', 8, '[2]', '2026-04-20 23:42:00', '{\"note\":null,\"start_time\":\"2026-04-20T18:42:00.000000Z\",\"end_time\":\"2026-04-20T18:43:00.000000Z\",\"_v\":1}', '2026-04-20 14:04:24', '2026-04-20 14:04:24'),
(139, 3, 14, 3, 'deleted', 'sign', 93, '[4]', '2026-04-20 14:04:14', '{\"sign_type\":\"sign_out\",\"note\":\"yanki chreiber: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:04:26', '2026-04-20 14:04:26'),
(140, 3, 14, 3, 'created', 'sign', 95, '[2]', '2026-04-20 14:04:31', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:04:31', '2026-04-20 14:04:31'),
(141, 3, 14, 3, 'created', 'sign', 119, '[2]', '2026-04-20 14:07:06', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:07:08', '2026-04-20 14:07:08'),
(142, 3, 14, 3, 'created', 'sign', 120, '[2]', '2026-04-20 14:07:07', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:07:09', '2026-04-20 14:07:09'),
(143, 3, 14, 3, 'created', 'sign', 121, '[2]', '2026-04-20 14:08:13', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:08:13', '2026-04-20 14:08:13'),
(144, 3, 14, 3, 'created', 'sign', 122, '[2]', '2026-04-20 14:08:17', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:08:19', '2026-04-20 14:08:19'),
(145, 3, 14, 3, 'created', 'sign', 123, '[2]', '2026-04-20 14:13:10', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:13:10', '2026-04-20 14:13:10'),
(146, 3, 14, 3, 'created', 'sign', 124, '[2]', '2026-04-20 14:13:15', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:13:18', '2026-04-20 14:13:18'),
(147, 3, 14, 3, 'created', 'sign', 125, '[2]', '2026-04-20 14:22:21', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 14:22:24', '2026-04-20 14:22:24'),
(148, 3, 14, 3, 'created', 'sign', 127, '[2]', '2026-04-20 17:14:57', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 17:14:57', '2026-04-20 17:14:57'),
(149, 3, 14, 3, 'created', 'bottle', 29, '[2]', '2026-04-20 17:15:18', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk\",\"extra_note\":null,\"_v\":1}', '2026-04-20 17:15:18', '2026-04-20 17:15:18'),
(150, 3, 14, 3, 'created', 'photo', 1, '[2]', '2026-04-20 17:16:13', '{\"title\":\"Eie\",\"_v\":1}', '2026-04-20 17:16:13', '2026-04-20 17:16:13'),
(151, 3, 14, 3, 'created', 'sign', 128, '[2]', '2026-04-20 17:16:20', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-20 17:16:23', '2026-04-20 17:16:23'),
(152, 3, 14, 3, 'created', 'bottle', 30, '[2]', '2026-04-20 19:07:08', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk\",\"extra_note\":null,\"_v\":1}', '2026-04-20 19:07:08', '2026-04-20 19:07:08'),
(153, 3, 14, 3, 'created', 'sign', 129, '[2]', '2026-04-20 19:07:18', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 19:07:18', '2026-04-20 19:07:18'),
(154, 3, 14, 3, 'created', 'sign', 130, '[2]', '2026-04-20 19:17:07', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 19:17:07', '2026-04-20 19:17:07'),
(155, 3, 14, 3, 'created', 'sleep', 12, '[2]', '2026-04-20 19:17:34', '{\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-20 19:17:34', '2026-04-20 19:17:34'),
(156, 3, 14, 3, 'created', 'sleep', 13, '[2]', '2026-04-20 19:18:12', '{\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-20 19:18:12', '2026-04-20 19:18:12'),
(157, 3, 14, 3, 'created', 'sleep', 14, '[2]', '2026-04-20 19:18:30', '{\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-20 19:18:30', '2026-04-20 19:18:30'),
(158, 3, 14, 3, 'created', 'sign', 131, '[2]', '2026-04-20 08:51:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-20 23:50:40', '2026-04-20 23:50:40'),
(159, 3, 14, 3, 'created', 'sleep', 15, '[2]', '2026-04-20 23:52:58', '{\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-04-20 23:52:58', '2026-04-20 23:52:58'),
(160, 3, 14, 3, 'created', 'sleep', 16, '[2]', '2026-04-20 23:53:15', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-20T15:53:00.000000Z\",\"_v\":1}', '2026-04-20 23:53:15', '2026-04-20 23:53:15'),
(161, 3, 14, 3, 'updated', 'sleep', 4, '[2]', '2026-03-29 01:35:05', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:14:00.000000Z\",\"_v\":1}', '2026-04-21 17:14:56', '2026-04-21 17:14:56'),
(162, 3, 14, 3, 'updated', 'sleep', 6, '[2]', '2026-04-13 14:28:06', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:14:00.000000Z\",\"_v\":1}', '2026-04-21 17:14:56', '2026-04-21 17:14:56'),
(163, 3, 14, 3, 'updated', 'sleep', 7, '[2]', '2026-04-20 00:39:10', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:14:00.000000Z\",\"_v\":1}', '2026-04-21 17:14:56', '2026-04-21 17:14:56'),
(164, 3, 14, 3, 'updated', 'sleep', 12, '[2]', '2026-04-20 19:17:34', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:14:00.000000Z\",\"_v\":1}', '2026-04-21 17:14:56', '2026-04-21 17:14:56'),
(165, 3, 14, 3, 'updated', 'sleep', 13, '[2]', '2026-04-20 19:18:12', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:14:00.000000Z\",\"_v\":1}', '2026-04-21 17:14:56', '2026-04-21 17:14:56'),
(166, 3, 14, 3, 'updated', 'sleep', 14, '[2]', '2026-04-20 19:18:30', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:14:00.000000Z\",\"_v\":1}', '2026-04-21 17:14:56', '2026-04-21 17:14:56'),
(167, 3, 14, 3, 'updated', 'sleep', 15, '[2]', '2026-04-20 23:52:58', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:14:00.000000Z\",\"_v\":1}', '2026-04-21 17:14:56', '2026-04-21 17:14:56'),
(168, 3, 14, 3, 'created', 'sleep', 17, '[2]', '2026-04-21 17:14:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:14:00.000000Z\",\"end_time\":\"2026-04-21T12:14:00.000000Z\",\"_v\":1}', '2026-04-21 17:15:03', '2026-04-21 17:15:03'),
(169, 3, 14, 3, 'created', 'sleep', 18, '[2]', '2026-04-21 17:15:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:15:00.000000Z\",\"end_time\":\"2026-04-21T12:15:00.000000Z\",\"_v\":1}', '2026-04-21 17:15:17', '2026-04-21 17:15:17'),
(170, 3, 14, 3, 'created', 'sleep', 19, '[2]', '2026-04-21 17:15:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:15:00.000000Z\",\"end_time\":\"2026-04-21T12:15:00.000000Z\",\"_v\":1}', '2026-04-21 17:15:17', '2026-04-21 17:15:17'),
(171, 3, 14, 3, 'created', 'sign', 132, '[2]', '2026-04-21 17:15:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-21 17:16:02', '2026-04-21 17:16:02'),
(172, 3, 14, 3, 'created', 'sleep', 20, '[2]', '2026-04-21 17:15:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:15:00.000000Z\",\"end_time\":\"2026-04-21T12:16:00.000000Z\",\"_v\":1}', '2026-04-21 17:16:06', '2026-04-21 17:16:06'),
(173, 3, 14, 3, 'created', 'sleep', 21, '[2]', '2026-04-21 17:16:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:16:00.000000Z\",\"end_time\":\"2026-04-21T12:16:00.000000Z\",\"_v\":1}', '2026-04-21 17:16:27', '2026-04-21 17:16:27'),
(174, 3, 14, 3, 'created', 'sleep', 22, '[2]', '2026-04-21 17:16:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:16:00.000000Z\",\"end_time\":\"2026-04-21T12:16:00.000000Z\",\"_v\":1}', '2026-04-21 17:16:53', '2026-04-21 17:16:53'),
(175, 3, 14, 3, 'created', 'sleep', 23, '[4]', '2026-04-21 17:18:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:18:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-21 17:18:36', '2026-04-21 17:18:36'),
(176, 3, 14, 3, 'updated', 'sleep', 23, '[4]', '2026-04-21 17:18:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:18:00.000000Z\",\"end_time\":\"2026-04-21T12:21:00.000000Z\",\"_v\":1}', '2026-04-21 17:18:48', '2026-04-21 17:18:48'),
(177, 3, 14, 3, 'created', 'sleep', 24, '[2]', '2026-04-21 17:18:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:18:00.000000Z\",\"end_time\":\"2026-04-21T12:18:00.000000Z\",\"_v\":1}', '2026-04-21 17:18:52', '2026-04-21 17:18:52'),
(178, 3, 14, 3, 'updated', 'sleep', 1, '[1]', '2026-03-20 15:15:10', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:19:00.000000Z\",\"_v\":1}', '2026-04-21 17:19:10', '2026-04-21 17:19:10'),
(179, 3, 14, 3, 'updated', 'sleep', 2, '[1]', '2026-03-20 15:15:22', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:19:00.000000Z\",\"_v\":1}', '2026-04-21 17:19:10', '2026-04-21 17:19:10'),
(180, 3, 14, 3, 'updated', 'sleep', 3, '[1]', '2026-03-22 00:01:11', '{\"note\":null,\"start_time\":null,\"end_time\":\"2026-04-21T12:19:00.000000Z\",\"_v\":1}', '2026-04-21 17:19:10', '2026-04-21 17:19:10'),
(181, 3, 14, 3, 'created', 'sleep', 25, '[1]', '2026-04-21 17:19:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:19:00.000000Z\",\"end_time\":\"2026-04-21T12:19:00.000000Z\",\"_v\":1}', '2026-04-21 17:19:19', '2026-04-21 17:19:19'),
(182, 3, 14, 3, 'created', 'sleep', 26, '[1]', '2026-04-21 17:19:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:19:00.000000Z\",\"end_time\":\"2026-04-21T12:22:00.000000Z\",\"_v\":1}', '2026-04-21 17:19:32', '2026-04-21 17:19:32'),
(183, 3, 14, 3, 'created', 'sleep', 27, '[1]', '2026-04-21 17:19:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:19:00.000000Z\",\"end_time\":\"2026-04-21T12:19:00.000000Z\",\"_v\":1}', '2026-04-21 17:19:36', '2026-04-21 17:19:36'),
(184, 3, 14, 3, 'created', 'message', 13, '[2]', '2026-04-21 17:17:00', '{\"body\":\"Very bad behavior\",\"_v\":1}', '2026-04-21 17:20:38', '2026-04-21 17:20:38'),
(185, 3, 14, 3, 'created', 'bottle', 31, '[2]', '2026-04-21 17:17:00', '{\"type\":\"water\",\"quantity\":\"20\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 20 oz of milk \\u00f0\\u0178\\u2122\\u201a\",\"extra_note\":null,\"_v\":1}', '2026-04-21 17:21:04', '2026-04-21 17:21:04'),
(186, 3, 14, 3, 'created', 'diaper', 6, '[2]', '2026-04-21 17:17:00', '{\"type\":\"wet\",\"quantity\":\"small\",\"note\":\"Eliezer Marelus had a wet diaper\",\"extra_note\":null,\"_v\":1}', '2026-04-21 17:21:36', '2026-04-21 17:21:36'),
(187, 3, 14, 3, 'created', 'sleep', 28, '[2]', '2026-04-21 17:22:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:22:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-21 17:22:03', '2026-04-21 17:22:03'),
(188, 3, 14, 3, 'created', 'sleep', 29, '[1]', '2026-04-21 17:19:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:19:00.000000Z\",\"end_time\":\"2026-04-21T12:24:00.000000Z\",\"_v\":1}', '2026-04-21 17:24:49', '2026-04-21 17:24:49'),
(189, 3, 14, 3, 'created', 'sleep', 30, '[4]', '2026-04-21 17:24:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:24:00.000000Z\",\"end_time\":\"2026-04-21T12:24:00.000000Z\",\"_v\":1}', '2026-04-21 17:25:00', '2026-04-21 17:25:00'),
(190, 3, 14, 3, 'updated', 'sleep', 28, '[2]', '2026-04-21 17:22:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:22:00.000000Z\",\"end_time\":\"2026-04-21T12:25:00.000000Z\",\"_v\":1}', '2026-04-21 17:25:19', '2026-04-21 17:25:19'),
(191, 3, 14, 3, 'created', 'sleep', 31, '[1]', '2026-04-21 17:25:00', '{\"note\":null,\"start_time\":\"2026-04-21T12:25:00.000000Z\",\"end_time\":\"2026-04-21T12:25:00.000000Z\",\"_v\":1}', '2026-04-21 17:25:37', '2026-04-21 17:25:37'),
(192, 3, 14, 3, 'created', 'sign', 133, '[2]', '2026-04-21 13:27:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-21 17:27:43', '2026-04-21 17:27:43'),
(193, 3, 14, 3, 'created', 'sleep', 32, '[2]', '2026-04-21 13:27:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:27:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-21 17:27:53', '2026-04-21 17:27:53'),
(194, 3, 14, 3, 'updated', 'sleep', 32, '[2]', '2026-04-21 13:27:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:27:00.000000Z\",\"end_time\":\"2026-04-21T08:27:00.000000Z\",\"_v\":1}', '2026-04-21 17:27:58', '2026-04-21 17:27:58'),
(195, 3, 14, 3, 'created', 'sleep', 33, '[4]', '2026-04-21 13:27:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:27:00.000000Z\",\"end_time\":\"2026-04-21T08:28:00.000000Z\",\"_v\":1}', '2026-04-21 17:28:15', '2026-04-21 17:28:15'),
(196, 3, 14, 3, 'created', 'sleep', 34, '[4]', '2026-04-21 13:28:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:28:00.000000Z\",\"end_time\":\"2026-04-21T08:28:00.000000Z\",\"_v\":1}', '2026-04-21 17:28:38', '2026-04-21 17:28:38'),
(197, 3, 14, 3, 'created', 'sleep', 35, '[4]', '2026-04-21 13:28:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:28:00.000000Z\",\"end_time\":\"2026-04-21T08:28:00.000000Z\",\"_v\":1}', '2026-04-21 17:28:49', '2026-04-21 17:28:49'),
(198, 3, 14, 3, 'created', 'sleep', 36, '[4]', '2026-04-21 13:28:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:28:00.000000Z\",\"end_time\":\"2026-04-21T08:28:00.000000Z\",\"_v\":1}', '2026-04-21 17:28:55', '2026-04-21 17:28:55'),
(199, 3, 14, 3, 'created', 'sign', 134, '[2]', '2026-04-21 13:29:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-21 17:29:07', '2026-04-21 17:29:07'),
(200, 3, 14, 3, 'created', 'sleep', 37, '[2]', '2026-04-21 13:37:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:37:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-21 17:37:40', '2026-04-21 17:37:40'),
(201, 3, 14, 3, 'updated', 'sleep', 37, '[2]', '2026-04-21 13:37:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:37:00.000000Z\",\"end_time\":\"2026-04-21T08:38:00.000000Z\",\"_v\":1}', '2026-04-21 17:38:12', '2026-04-21 17:38:12'),
(202, 3, 14, 3, 'created', 'sleep', 38, '[4]', '2026-04-21 13:39:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:39:00.000000Z\",\"end_time\":\"2026-04-21T08:39:00.000000Z\",\"_v\":1}', '2026-04-21 17:39:20', '2026-04-21 17:39:20'),
(203, 3, 14, 3, 'created', 'potty', 1, '[2]', '2026-04-21 13:36:00', '{\"note\":\"Eliezer Marelus: Potty\",\"extra_note\":null,\"start_time\":\"2026-04-21T08:36:00.000000Z\",\"end_time\":\"2026-04-21T08:36:00.000000Z\",\"_v\":1}', '2026-04-21 17:39:52', '2026-04-21 17:39:52'),
(204, 3, 14, 3, 'created', 'sleep', 39, '[4]', '2026-04-21 13:39:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:39:00.000000Z\",\"end_time\":\"2026-04-21T08:40:00.000000Z\",\"_v\":1}', '2026-04-21 17:40:16', '2026-04-21 17:40:16'),
(205, 3, 14, 3, 'created', 'sleep', 40, '[4]', '2026-04-21 13:40:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:40:00.000000Z\",\"end_time\":\"2026-04-21T08:40:00.000000Z\",\"_v\":1}', '2026-04-21 17:40:35', '2026-04-21 17:40:35'),
(206, 3, 14, 3, 'created', 'sleep', 41, '[4]', '2026-04-21 13:40:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:40:00.000000Z\",\"end_time\":\"2026-04-21T08:40:00.000000Z\",\"_v\":1}', '2026-04-21 17:40:42', '2026-04-21 17:40:42'),
(207, 3, 14, 3, 'created', 'sleep', 42, '[4]', '2026-04-21 13:40:00', '{\"note\":null,\"start_time\":\"2026-04-21T08:40:00.000000Z\",\"end_time\":\"2026-04-21T08:40:00.000000Z\",\"_v\":1}', '2026-04-21 17:40:46', '2026-04-21 17:40:46'),
(208, 2, 12, 2, 'created', 'sleep', 43, '[3]', '2026-04-21 07:45:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:45:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-21 17:45:47', '2026-04-21 17:45:47'),
(209, 2, 12, 2, 'updated', 'sleep', 43, '[3]', '2026-04-21 07:45:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:45:00.000000Z\",\"end_time\":\"2026-04-21T02:45:00.000000Z\",\"_v\":1}', '2026-04-21 17:46:48', '2026-04-21 17:46:48'),
(210, 2, 12, 2, 'created', 'sleep', 44, '[5]', '2026-04-21 07:47:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:47:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-21 17:47:37', '2026-04-21 17:47:37'),
(211, 2, 12, 2, 'updated', 'sleep', 44, '[5]', '2026-04-21 07:47:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:47:00.000000Z\",\"end_time\":\"2026-04-21T02:47:00.000000Z\",\"_v\":1}', '2026-04-21 17:47:41', '2026-04-21 17:47:41'),
(212, 2, 12, 2, 'created', 'sleep', 45, '[3]', '2026-04-21 07:47:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:47:00.000000Z\",\"end_time\":\"2026-04-21T02:47:00.000000Z\",\"_v\":1}', '2026-04-21 17:47:45', '2026-04-21 17:47:45'),
(213, 2, 12, 2, 'created', 'sleep', 46, '[3]', '2026-04-21 07:48:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:48:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-21 17:48:21', '2026-04-21 17:48:21'),
(214, 2, 12, 2, 'updated', 'sleep', 46, '[3]', '2026-04-21 07:48:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:48:00.000000Z\",\"end_time\":\"2026-04-21T02:48:00.000000Z\",\"_v\":1}', '2026-04-21 17:48:25', '2026-04-21 17:48:25'),
(215, 2, 12, 2, 'created', 'sleep', 47, '[3]', '2026-04-21 07:48:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:48:00.000000Z\",\"end_time\":\"2026-04-21T02:48:00.000000Z\",\"_v\":1}', '2026-04-21 17:48:28', '2026-04-21 17:48:28'),
(216, 2, 12, 2, 'created', 'sleep', 48, '[3]', '2026-04-21 07:48:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:48:00.000000Z\",\"end_time\":\"2026-04-21T02:48:00.000000Z\",\"_v\":1}', '2026-04-21 17:48:45', '2026-04-21 17:48:45'),
(217, 2, 12, 2, 'created', 'sleep', 49, '[3]', '2026-04-21 07:48:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:48:00.000000Z\",\"end_time\":\"2026-04-21T02:48:00.000000Z\",\"_v\":1}', '2026-04-21 17:48:52', '2026-04-21 17:48:52'),
(218, 2, 12, 2, 'created', 'sleep', 50, '[8]', '2026-04-21 07:48:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:48:00.000000Z\",\"end_time\":\"2026-04-21T02:49:00.000000Z\",\"_v\":1}', '2026-04-21 17:49:03', '2026-04-21 17:49:03'),
(219, 2, 12, 2, 'created', 'sleep', 51, '[3]', '2026-04-21 07:50:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:50:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-21 17:50:12', '2026-04-21 17:50:12'),
(220, 2, 12, 2, 'updated', 'sleep', 51, '[3]', '2026-04-21 07:50:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:50:00.000000Z\",\"end_time\":\"2026-04-21T02:50:00.000000Z\",\"_v\":1}', '2026-04-21 17:50:18', '2026-04-21 17:50:18'),
(221, 2, 12, 2, 'created', 'sleep', 52, '[3]', '2026-04-21 07:50:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:50:00.000000Z\",\"end_time\":\"2026-04-21T02:50:00.000000Z\",\"_v\":1}', '2026-04-21 17:50:23', '2026-04-21 17:50:23'),
(222, 2, 12, 2, 'created', 'sleep', 53, '[3]', '2026-04-21 07:50:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:50:00.000000Z\",\"end_time\":\"2026-04-21T02:54:00.000000Z\",\"_v\":1}', '2026-04-21 17:50:37', '2026-04-21 17:50:37'),
(223, 2, 12, 2, 'created', 'sleep', 54, '[3]', '2026-04-21 07:50:00', '{\"note\":null,\"start_time\":\"2026-04-21T02:50:00.000000Z\",\"end_time\":\"2026-04-21T02:50:00.000000Z\",\"_v\":1}', '2026-04-21 17:50:49', '2026-04-21 17:50:49'),
(224, 2, 12, 2, 'created', 'sleep', 55, '[3]', '2026-04-22 00:35:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:35:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 10:36:01', '2026-04-22 10:36:01'),
(225, 2, 12, 2, 'updated', 'sleep', 55, '[3]', '2026-04-22 00:35:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:35:00.000000Z\",\"end_time\":\"2026-04-21T19:36:00.000000Z\",\"_v\":1}', '2026-04-22 10:36:09', '2026-04-22 10:36:09'),
(226, 2, 12, 2, 'created', 'sleep', 56, '[3]', '2026-04-22 00:36:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:36:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 10:36:13', '2026-04-22 10:36:13'),
(227, 2, 12, 2, 'updated', 'sleep', 56, '[3]', '2026-04-22 00:36:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:36:00.000000Z\",\"end_time\":\"2026-04-21T19:36:00.000000Z\",\"_v\":1}', '2026-04-22 10:36:18', '2026-04-22 10:36:18'),
(228, 2, 12, 2, 'created', 'sleep', 57, '[3]', '2026-04-22 00:36:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:36:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 10:36:22', '2026-04-22 10:36:22'),
(229, 2, 12, 2, 'updated', 'sleep', 57, '[3]', '2026-04-22 00:36:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:36:00.000000Z\",\"end_time\":\"2026-04-21T19:36:00.000000Z\",\"_v\":1}', '2026-04-22 10:36:27', '2026-04-22 10:36:27'),
(230, 2, 12, 2, 'created', 'sleep', 58, '[3]', '2026-04-22 00:36:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:36:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 10:37:11', '2026-04-22 10:37:11'),
(231, 2, 12, 2, 'updated', 'sleep', 58, '[3]', '2026-04-22 00:36:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:36:00.000000Z\",\"end_time\":\"2026-04-21T19:37:00.000000Z\",\"_v\":1}', '2026-04-22 10:37:16', '2026-04-22 10:37:16'),
(232, 2, 12, 2, 'created', 'sleep', 59, '[3]', '2026-04-22 00:37:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:37:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 10:49:15', '2026-04-22 10:49:15'),
(233, 2, 12, 2, 'updated', 'sleep', 59, '[3]', '2026-04-22 00:37:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:37:00.000000Z\",\"end_time\":\"2026-04-21T19:49:00.000000Z\",\"_v\":1}', '2026-04-22 10:52:19', '2026-04-22 10:52:19'),
(234, 2, 12, 2, 'created', 'sleep', 60, '[3]', '2026-04-22 00:52:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:52:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 10:52:26', '2026-04-22 10:52:26');
INSERT INTO `staff_action_logs` (`id`, `nursery_id`, `user_id`, `room_id`, `action`, `entity_type`, `entity_id`, `child_ids`, `occurred_at`, `meta`, `created_at`, `updated_at`) VALUES
(235, 2, 12, 2, 'updated', 'sleep', 60, '[3]', '2026-04-22 00:52:00', '{\"note\":null,\"start_time\":\"2026-04-21T19:52:00.000000Z\",\"end_time\":\"2026-04-21T19:52:00.000000Z\",\"_v\":1}', '2026-04-22 10:52:31', '2026-04-22 10:52:31'),
(236, 3, 14, 3, 'created', 'sign', 135, '[2]', '2026-04-22 13:03:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-22 17:03:07', '2026-04-22 17:03:07'),
(237, 3, 14, 3, 'created', 'sleep', 61, '[2]', '2026-04-22 13:03:00', '{\"note\":null,\"start_time\":\"2026-04-22T08:03:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 17:03:22', '2026-04-22 17:03:22'),
(238, 3, 14, 3, 'updated', 'sleep', 61, '[2]', '2026-04-22 13:03:00', '{\"note\":null,\"start_time\":\"2026-04-22T08:03:00.000000Z\",\"end_time\":\"2026-04-22T08:03:00.000000Z\",\"_v\":1}', '2026-04-22 17:03:36', '2026-04-22 17:03:36'),
(239, 3, 14, 3, 'created', 'sleep', 62, '[2]', '2026-04-22 13:04:00', '{\"note\":null,\"start_time\":\"2026-04-22T08:04:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 17:04:05', '2026-04-22 17:04:05'),
(240, 3, 14, 3, 'updated', 'sleep', 62, '[2]', '2026-04-22 13:04:00', '{\"note\":null,\"start_time\":\"2026-04-22T08:04:00.000000Z\",\"end_time\":\"2026-04-22T08:05:00.000000Z\",\"_v\":1}', '2026-04-22 17:05:05', '2026-04-22 17:05:05'),
(241, 3, 14, 3, 'created', 'sign', 136, '[2]', '2026-04-22 13:05:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-22 17:05:16', '2026-04-22 17:05:16'),
(242, 3, 14, 3, 'created', 'sign', 137, '[4]', '2026-04-22 17:30:00', '{\"sign_type\":\"sign_in\",\"note\":\"yanki chreiber: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-22 21:30:47', '2026-04-22 21:30:47'),
(243, 3, 14, 3, 'created', 'message', 14, '[4]', '2026-04-22 17:30:00', '{\"body\":\"Coloured on the wall\",\"_v\":1}', '2026-04-22 21:31:34', '2026-04-22 21:31:34'),
(244, 3, 14, 3, 'created', 'bottle', 32, '[2]', '2026-04-22 17:30:00', '{\"type\":\"formula\",\"quantity\":\"20\",\"unit\":\"ml\",\"note\":\"Eliezer Marelus drank 20 ml of formula \\u00f0\\u0178\\u2122\\u201a\",\"extra_note\":null,\"_v\":1}', '2026-04-22 21:33:33', '2026-04-22 21:33:33'),
(245, 3, 14, 3, 'created', 'diaper', 7, '[4]', '2026-04-22 17:30:00', '{\"type\":\"wet\",\"quantity\":\"medium\",\"note\":\"yanki chreiber had a wet diaper\",\"extra_note\":null,\"_v\":1}', '2026-04-22 21:37:11', '2026-04-22 21:37:11'),
(246, 3, 14, 3, 'created', 'activity', 3, '[2]', '2026-04-22 18:48:00', '{\"type\":\"rolling_over\",\"note\":\"Eliezer Marelus is rolling over\",\"extra_note\":null,\"start_time\":\"2026-04-22T13:48:00.000000Z\",\"end_time\":\"2026-04-22T13:48:00.000000Z\",\"_v\":1}', '2026-04-22 22:48:51', '2026-04-22 22:48:51'),
(247, 3, 14, 3, 'created', 'photo', 2, '[2]', '2026-04-22 18:48:00', '{\"title\":null,\"_v\":1}', '2026-04-22 22:51:15', '2026-04-22 22:51:15'),
(248, 3, 14, 3, 'created', 'sleep', 63, '[4]', '2026-04-22 18:50:00', '{\"note\":null,\"start_time\":\"2026-04-22T13:50:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 22:51:15', '2026-04-22 22:51:15'),
(249, 3, 14, 3, 'created', 'photo', 3, '[2]', '2026-04-22 18:48:00', '{\"title\":null,\"_v\":1}', '2026-04-22 22:51:43', '2026-04-22 22:51:43'),
(250, 3, 14, 3, 'created', 'sleep', 64, '[2]', '2026-04-22 18:51:00', '{\"note\":null,\"start_time\":\"2026-04-22T13:51:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-22 22:51:44', '2026-04-22 22:51:44'),
(251, 3, 14, 3, 'updated', 'sleep', 63, '[4]', '2026-04-22 18:50:00', '{\"note\":null,\"start_time\":\"2026-04-22T13:50:00.000000Z\",\"end_time\":\"2026-04-22T13:51:00.000000Z\",\"_v\":1}', '2026-04-22 22:52:21', '2026-04-22 22:52:21'),
(252, 3, 14, 3, 'updated', 'sleep', 64, '[2]', '2026-04-22 18:51:00', '{\"note\":null,\"start_time\":\"2026-04-22T13:51:00.000000Z\",\"end_time\":\"2026-04-22T13:52:00.000000Z\",\"_v\":1}', '2026-04-22 22:52:47', '2026-04-22 22:52:47'),
(253, 3, 14, 3, 'created', 'solid', 4, '[2]', '2026-04-22 18:48:00', '{\"type\":\"ate_snack\",\"quantity\":\"most\",\"unit\":null,\"note\":\"Eliezer Marelus ate Ate Snack\",\"extra_note\":null,\"start_time\":\"2026-04-22T13:48:00.000000Z\",\"end_time\":\"2026-04-22T13:48:00.000000Z\",\"_v\":1}', '2026-04-22 22:55:58', '2026-04-22 22:55:58'),
(254, 3, 14, 3, 'created', 'solid', 3, '[2]', '2026-04-22 18:48:00', '{\"type\":\"ate_snack\",\"quantity\":\"most\",\"unit\":null,\"note\":\"Eliezer Marelus ate Ate Snack\",\"extra_note\":null,\"start_time\":\"2026-04-22T13:48:00.000000Z\",\"end_time\":\"2026-04-22T13:48:00.000000Z\",\"_v\":1}', '2026-04-22 22:55:58', '2026-04-22 22:55:58'),
(255, 3, 14, 3, 'created', 'sign', 138, '[2]', '2026-04-23 09:20:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-23 13:20:24', '2026-04-23 13:20:24'),
(256, 3, 14, 3, 'created', 'diaper', 8, '[2]', '2026-04-23 09:20:00', '{\"type\":\"bm\",\"quantity\":\"small\",\"note\":\"Eliezer Marelus had a BM diaper\",\"extra_note\":null,\"_v\":1}', '2026-04-23 13:20:53', '2026-04-23 13:20:53'),
(257, 3, 14, 3, 'created', 'bottle', 33, '[2]', '2026-04-23 09:20:00', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk\",\"extra_note\":null,\"_v\":1}', '2026-04-23 13:21:16', '2026-04-23 13:21:16'),
(258, 3, 14, 3, 'created', 'sign', 139, '[2]', '2026-04-23 09:22:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-23 13:22:18', '2026-04-23 13:22:18'),
(273, 3, 14, 3, 'created', 'sign', 145, '[2]', '2026-04-24 09:49:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-24 13:49:16', '2026-04-24 13:49:16'),
(274, 3, 14, 3, 'created', 'bottle', 36, '[2]', '2026-04-24 09:49:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk\",\"extra_note\":null,\"_v\":1}', '2026-04-24 13:49:35', '2026-04-24 13:49:35'),
(275, 3, 14, 3, 'created', 'message', 17, '[2]', '2026-04-24 09:49:00', '{\"body\":\"lovely\",\"_v\":1}', '2026-04-24 13:49:51', '2026-04-24 13:49:51'),
(276, 3, 14, 3, 'created', 'diaper', 10, '[2]', '2026-04-24 09:49:00', '{\"type\":\"bm_wet\",\"quantity\":\"small\",\"note\":\"Eliezer Marelus had a BM and wet diaper\",\"extra_note\":\"very good\",\"_v\":1}', '2026-04-24 13:50:17', '2026-04-24 13:50:17'),
(277, 3, 14, 3, 'created', 'sleep', 66, '[1]', '2026-04-24 09:50:00', '{\"note\":null,\"start_time\":\"2026-04-24T04:50:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-24 13:50:29', '2026-04-24 13:50:29'),
(278, 3, 14, 3, 'deleted', 'sleep', 66, '[1]', '2026-04-24 09:50:00', '{\"note\":null,\"start_time\":\"2026-04-24T04:50:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-24 13:50:36', '2026-04-24 13:50:36'),
(279, 3, 14, 3, 'created', 'sign', 146, '[1]', '2026-04-24 09:50:00', '{\"sign_type\":\"sign_in\",\"note\":\"Skjx: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-24 13:50:41', '2026-04-24 13:50:41'),
(280, 3, 14, 3, 'created', 'sleep', 67, '[2]', '2026-04-24 09:50:00', '{\"note\":null,\"start_time\":\"2026-04-24T04:50:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-24 13:50:48', '2026-04-24 13:50:48'),
(281, 3, 14, 3, 'created', 'sign', 147, '[1]', '2026-04-24 09:50:00', '{\"sign_type\":\"sign_out\",\"note\":\"Skjx: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-24 13:50:58', '2026-04-24 13:50:58'),
(282, 3, 14, 3, 'created', 'sign', 148, '[2]', '2026-04-24 09:54:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-24 13:54:12', '2026-04-24 13:54:12'),
(283, 3, 14, 3, 'created', 'sign', 149, '[2]', '2026-04-24 09:54:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-24 13:54:52', '2026-04-24 13:54:52'),
(284, 3, 14, 3, 'created', 'activity', 6, '[2]', '2026-04-24 09:49:00', '{\"type\":\"tummy_time\",\"note\":\"Eliezer Marelus is tummy time\",\"extra_note\":null,\"start_time\":\"2026-04-24T04:49:00.000000Z\",\"end_time\":\"2026-04-24T04:49:00.000000Z\",\"_v\":1}', '2026-04-24 13:55:02', '2026-04-24 13:55:02'),
(285, 3, 14, 3, 'created', 'potty', 2, '[2]', '2026-04-24 09:49:00', '{\"note\":\"Eliezer Marelus: Potty\",\"extra_note\":null,\"start_time\":\"2026-04-24T04:49:00.000000Z\",\"end_time\":\"2026-04-24T04:49:00.000000Z\",\"_v\":1}', '2026-04-24 13:55:12', '2026-04-24 13:55:12'),
(286, 3, 14, 3, 'created', 'solid', 5, '[2]', '2026-04-24 09:49:00', '{\"type\":\"ate_snack\",\"menu_type\":\"breakfast\",\"reaction\":null,\"quantity\":\"5\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus ate Ate Snack\",\"extra_note\":null,\"start_time\":\"2026-04-24T04:49:00.000000Z\",\"end_time\":\"2026-04-24T04:49:00.000000Z\",\"_v\":1}', '2026-04-24 13:55:44', '2026-04-24 13:55:44'),
(287, 3, 14, 3, 'updated', 'sleep', 67, '[2]', '2026-04-24 09:50:00', '{\"note\":null,\"start_time\":\"2026-04-24T04:50:00.000000Z\",\"end_time\":\"2026-04-24T04:50:00.000000Z\",\"_v\":1}', '2026-04-24 13:55:50', '2026-04-24 13:55:50'),
(288, 3, 14, 3, 'created', 'sleep', 68, '[2]', '2026-04-24 09:55:00', '{\"note\":null,\"start_time\":\"2026-04-24T04:55:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-24 13:55:59', '2026-04-24 13:55:59'),
(289, 3, 14, 3, 'updated', 'sleep', 68, '[2]', '2026-04-24 09:55:00', '{\"note\":null,\"start_time\":\"2026-04-24T04:55:00.000000Z\",\"end_time\":\"2026-04-24T04:56:00.000000Z\",\"_v\":1}', '2026-04-24 13:57:15', '2026-04-24 13:57:15'),
(290, 3, 14, 3, 'created', 'sign', 150, '[2]', '2026-04-24 09:57:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-24 13:57:22', '2026-04-24 13:57:22'),
(291, 3, 14, 3, 'created', 'sign', 151, '[13]', '2026-04-24 10:01:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-24 14:02:02', '2026-04-24 14:02:02'),
(292, 3, 14, 3, 'created', 'sign', 152, '[13]', '2026-04-24 10:03:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-24 14:03:07', '2026-04-24 14:03:07'),
(293, 3, 14, 3, 'created', 'sign', 153, '[13]', '2026-04-24 10:03:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-24 14:03:09', '2026-04-24 14:03:09'),
(294, 3, 14, 3, 'created', 'sign', 154, '[2]', '2026-04-24 10:04:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-24 14:04:16', '2026-04-24 14:04:16'),
(295, 3, 14, 3, 'created', 'sleep', 69, '[2]', '2026-04-24 10:04:00', '{\"note\":null,\"start_time\":\"2026-04-24T05:04:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-24 14:04:23', '2026-04-24 14:04:23'),
(296, 3, 14, 3, 'created', 'sign', 155, '[2]', '2026-04-24 10:06:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-24 14:06:37', '2026-04-24 14:06:37'),
(297, 3, 14, 3, 'updated', 'sleep', 69, '[2]', '2026-04-24 10:04:00', '{\"note\":null,\"start_time\":\"2026-04-24T05:04:00.000000Z\",\"end_time\":\"2026-04-24T05:04:00.000000Z\",\"_v\":1}', '2026-04-24 14:07:21', '2026-04-24 14:07:21'),
(298, 3, 14, 3, 'created', 'sign', 156, '[2]', '2026-04-26 00:49:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-26 04:49:37', '2026-04-26 04:49:37'),
(299, 3, 14, 3, 'created', 'sign', 157, '[2]', '2026-04-26 13:08:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-26 17:08:49', '2026-04-26 17:08:49'),
(324, 3, 14, 3, 'created', 'sign', 171, '[2]', '2026-04-27 09:10:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-27 13:10:31', '2026-04-27 13:10:31'),
(325, 3, 14, 3, 'created', 'sign', 172, '[13]', '2026-04-27 09:10:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-27 13:10:38', '2026-04-27 13:10:38'),
(326, 3, 14, 3, 'created', 'sign', 173, '[13]', '2026-04-27 09:10:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-27 13:10:56', '2026-04-27 13:10:56'),
(327, 3, 14, 3, 'created', 'sign', 174, '[1]', '2026-04-27 09:11:00', '{\"sign_type\":\"sign_in\",\"note\":\"Skjx: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-27 13:11:04', '2026-04-27 13:11:04'),
(328, 3, 14, 3, 'created', 'sign', 175, '[13]', '2026-04-27 09:11:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-27 13:11:23', '2026-04-27 13:11:23'),
(340, 3, 14, 3, 'created', 'sign', 180, '[2]', '2026-04-27 15:40:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-27 19:40:56', '2026-04-27 19:40:56'),
(341, 3, 14, 3, 'created', 'message', 19, '[13]', '2026-04-27 15:24:00', '{\"body\":\"Cfd\",\"_v\":1}', '2026-04-27 19:41:30', '2026-04-27 19:41:30'),
(342, 3, 14, 3, 'created', 'message', 20, '[13]', '2026-04-27 15:24:00', '{\"body\":\"Cfd\",\"_v\":1}', '2026-04-27 19:41:31', '2026-04-27 19:41:31'),
(343, 3, 14, 3, 'created', 'message', 21, '[13]', '2026-04-27 15:24:00', '{\"body\":\"Cfd\",\"_v\":1}', '2026-04-27 19:41:32', '2026-04-27 19:41:32'),
(344, 3, 14, 3, 'created', 'sign', 181, '[2]', '2026-04-28 10:27:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-28 14:27:20', '2026-04-28 14:27:20'),
(345, 3, 14, 3, 'created', 'bottle', 43, '[2]', '2026-04-28 10:27:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk\",\"extra_note\":null,\"_v\":1}', '2026-04-28 14:27:41', '2026-04-28 14:27:41'),
(346, 3, 14, 3, 'created', 'diaper', 12, '[13]', '2026-04-28 10:27:00', '{\"type\":\"bm_wet\",\"quantity\":null,\"note\":\"axWQEVG had a BM and wet diaper\",\"extra_note\":null,\"_v\":1}', '2026-04-28 14:27:46', '2026-04-28 14:27:46'),
(347, 3, 14, 3, 'created', 'sleep', 76, '[2]', '2026-04-28 10:27:00', '{\"note\":null,\"start_time\":\"2026-04-28T05:27:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-28 14:27:52', '2026-04-28 14:27:52'),
(348, 3, 14, 3, 'updated', 'sleep', 76, '[2]', '2026-04-28 10:27:00', '{\"note\":null,\"start_time\":\"2026-04-28T05:27:00.000000Z\",\"end_time\":\"2026-04-28T05:28:00.000000Z\",\"_v\":1}', '2026-04-28 14:28:03', '2026-04-28 14:28:03'),
(349, 3, 14, 3, 'created', 'sign', 182, '[2]', '2026-04-28 10:28:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-28 14:28:13', '2026-04-28 14:28:13'),
(350, 3, 14, 3, 'created', 'sign', 183, '[13]', '2026-04-28 10:28:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-28 14:28:15', '2026-04-28 14:28:15'),
(351, 3, 14, 3, 'created', 'sign', 184, '[2]', '2026-04-28 10:28:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-28 14:28:24', '2026-04-28 14:28:24'),
(352, 2, 12, 2, 'created', 'sign', 185, '[3]', '2026-04-29 04:56:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-29 14:56:58', '2026-04-29 14:56:58'),
(353, 2, 12, 2, 'created', 'sleep', 77, '[3]', '2026-04-29 04:57:00', '{\"note\":null,\"start_time\":\"2026-04-28T23:57:00.000000Z\",\"end_time\":null,\"_v\":1}', '2026-04-29 14:57:09', '2026-04-29 14:57:09'),
(354, 2, 12, 2, 'updated', 'sleep', 77, '[3]', '2026-04-29 04:57:00', '{\"note\":null,\"start_time\":\"2026-04-28T23:57:00.000000Z\",\"end_time\":\"2026-04-28T23:57:00.000000Z\",\"_v\":1}', '2026-04-29 14:57:17', '2026-04-29 14:57:17'),
(355, 2, 12, 2, 'created', 'sign', 186, '[3]', '2026-04-29 04:57:00', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-04-29 14:57:57', '2026-04-29 14:57:57'),
(356, 2, 12, 2, 'created', 'sign', 187, '[5]', '2026-04-29 05:13:00', '{\"sign_type\":\"sign_in\",\"note\":\"saif: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-29 15:13:14', '2026-04-29 15:13:14'),
(357, 2, 12, 2, 'created', 'cup', 5, '[3]', '2026-04-29 05:12:00', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"huzaifa drank 10 oz of milk\",\"extra_note\":null,\"start_time\":\"2026-04-29T00:12:00.000000Z\",\"end_time\":\"2026-04-29T00:12:00.000000Z\",\"_v\":1}', '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(358, 2, 12, 2, 'created', 'cup', 6, '[3]', '2026-04-29 05:12:00', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"huzaifa drank 10 oz of milk\",\"extra_note\":null,\"start_time\":\"2026-04-29T00:12:00.000000Z\",\"end_time\":\"2026-04-29T00:12:00.000000Z\",\"_v\":1}', '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(359, 2, 12, 2, 'created', 'cup', 7, '[3]', '2026-04-29 05:12:00', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"huzaifa drank 10 oz of milk\",\"extra_note\":null,\"start_time\":\"2026-04-29T00:12:00.000000Z\",\"end_time\":\"2026-04-29T00:12:00.000000Z\",\"_v\":1}', '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(360, 2, 12, 2, 'created', 'cup', 8, '[3]', '2026-04-29 05:12:00', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"huzaifa drank 10 oz of milk\",\"extra_note\":null,\"start_time\":\"2026-04-29T00:12:00.000000Z\",\"end_time\":\"2026-04-29T00:12:00.000000Z\",\"_v\":1}', '2026-04-29 15:15:18', '2026-04-29 15:15:18'),
(361, 3, 14, 3, 'created', 'sign', 188, '[2]', '2026-04-29 14:48:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-29 18:48:44', '2026-04-29 18:48:44'),
(362, 3, 14, 3, 'created', 'sign', 189, '[2]', '2026-04-29 14:48:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-04-29 18:48:53', '2026-04-29 18:48:53'),
(363, 3, 14, 3, 'created', 'sign', 190, '[1]', '2026-05-01 10:46:00', '{\"sign_type\":\"sign_in\",\"note\":\"Skjx: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-05-01 14:46:40', '2026-05-01 14:46:40'),
(364, 3, 14, 3, 'created', 'sign', 191, '[1]', '2026-05-01 10:46:00', '{\"sign_type\":\"sign_in\",\"note\":\"Skjx: Sign In\",\"extra_note\":null,\"_v\":1}', '2026-05-01 14:46:44', '2026-05-01 14:46:44'),
(365, 3, 14, 3, 'created', 'message', 22, '[2]', '2026-05-01 10:46:00', '{\"body\":\"ghth\",\"_v\":1}', '2026-05-01 14:46:52', '2026-05-01 14:46:52'),
(366, 3, 14, 3, 'created', 'sign', 192, '[1]', '2026-05-01 10:47:00', '{\"sign_type\":\"sign_out\",\"note\":\"Skjx: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-05-01 14:47:08', '2026-05-01 14:47:08'),
(367, 3, 14, 3, 'created', 'sign', 193, '[2]', '2026-05-01 10:47:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-05-01 14:47:39', '2026-05-01 14:47:39'),
(368, 3, 14, 3, 'created', 'sign', 194, '[2]', '2026-05-01 10:47:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-05-01 14:47:40', '2026-05-01 14:47:40'),
(369, 3, 14, 3, 'created', 'sign', 195, '[2]', '2026-05-01 10:47:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"_v\":1}', '2026-05-01 14:47:41', '2026-05-01 14:47:41'),
(370, 2, 12, 2, 'created', 'sign', 196, '[3,5]', '2026-05-05 07:49:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa, saif: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 17:49:06', '2026-05-05 17:49:06'),
(371, 2, 12, 2, 'created', 'bottle', 44, '[3,5]', '2026-05-05 07:49:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"huzaifa, saif drank 10 oz of milk\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 17:49:41', '2026-05-05 17:49:41'),
(372, 2, 12, 2, 'created', 'need', 3, '[3,5]', '2026-05-05 17:50:30', '{\"summary\":\"Body: Items: milk, bib, blankie | Note: Need: Milk, Bib, Blankie\",\"note\":\"Need: Milk, Bib, Blankie\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 17:50:30', '2026-05-05 17:50:30'),
(373, 2, 12, 2, 'created', 'observation', 3, '[3,5]', '2026-05-05 07:48:00', '{\"summary\":\"Title: terstqweqwe | Body: Topics: Not Assessed | Note: test\",\"title\":\"terstqweqwe\",\"note\":\"test\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 17:50:42', '2026-05-05 17:50:42'),
(374, 2, 12, 2, 'created', 'pumping', 2, '[3,5]', '2026-05-05 07:48:00', '{\"summary\":\"Qty: 10.00 oz | Type: Both | Body: Bottle label: asdsad | Note: 10 oz Expressed\",\"type\":\"Both\",\"quantity\":\"10.00\",\"unit\":\"oz\",\"note\":\"10 oz Expressed\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 17:50:47', '2026-05-05 17:50:47'),
(375, 2, 12, 2, 'created', 'sign', 197, '[3,5]', '2026-05-05 07:52:00', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa, saif: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 17:52:46', '2026-05-05 17:52:46'),
(376, 2, 12, 2, 'created', 'sign', 198, '[3,5]', '2026-05-05 07:55:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa, saif: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 17:55:08', '2026-05-05 17:55:08'),
(377, 2, 12, 2, 'created', 'solid', 7, '[3,5]', '2026-05-05 07:55:00', '{\"type\":\"ate_food\",\"menu_type\":\"am_snack\",\"reaction\":null,\"quantity\":\"23\",\"unit\":\"oz\",\"note\":\"huzaifa, saif ate Food\",\"extra_note\":null,\"start_time\":\"2026-05-05 07:55:00\",\"end_time\":\"2026-05-05 07:55:00\",\"_v\":1}', '2026-05-05 17:55:19', '2026-05-05 17:55:19'),
(378, 3, 14, 3, 'created', 'sign', 199, '[2,13]', '2026-05-05 18:27:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 22:27:51', '2026-05-05 22:27:51'),
(379, 3, 14, 3, 'created', 'sign', 200, '[1,4]', '2026-05-05 18:27:00', '{\"sign_type\":\"sign_in\",\"note\":\"Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 22:27:59', '2026-05-05 22:27:59'),
(380, 3, 14, 3, 'created', 'sign', 201, '[1,2,4,13]', '2026-05-05 18:28:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-05 22:28:08', '2026-05-05 22:28:08'),
(381, 3, 14, 3, 'created', 'sign', 202, '[1,2,13]', '2026-05-06 12:05:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:06:03', '2026-05-06 16:06:03'),
(382, 3, 14, 3, 'created', 'message', 23, '[2,13]', '2026-05-06 12:05:00', '{\"body\":\"rgrggbgtb t\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:06:22', '2026-05-06 16:06:22'),
(383, 3, 14, 3, 'created', 'sleep', 78, '[2]', '2026-05-06 12:06:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:06:00\",\"end_time\":null,\"_v\":1}', '2026-05-06 16:06:53', '2026-05-06 16:06:53'),
(384, 3, 14, 3, 'created', 'sleep', 79, '[13]', '2026-05-06 12:06:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:06:00\",\"end_time\":null,\"_v\":1}', '2026-05-06 16:06:53', '2026-05-06 16:06:53'),
(385, 3, 14, 3, 'created', 'sleep', 80, '[1]', '2026-05-06 12:07:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:07:00\",\"end_time\":null,\"_v\":1}', '2026-05-06 16:07:22', '2026-05-06 16:07:22'),
(386, 3, 14, 3, 'updated', 'sleep', 78, '[2]', '2026-05-06 12:10:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:06:00\",\"end_time\":\"2026-05-06 12:10:00\",\"_v\":1}', '2026-05-06 16:10:03', '2026-05-06 16:10:03'),
(387, 3, 14, 3, 'updated', 'sleep', 79, '[13]', '2026-05-06 12:10:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:06:00\",\"end_time\":\"2026-05-06 12:10:00\",\"_v\":1}', '2026-05-06 16:10:13', '2026-05-06 16:10:13'),
(388, 3, 14, 3, 'created', 'bottle', 45, '[2]', '2026-05-06 12:09:00', '{\"type\":\"water\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of water\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:10:22', '2026-05-06 16:10:22'),
(389, 3, 14, 3, 'created', 'sign', 203, '[1,2,13]', '2026-05-06 12:10:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:10:33', '2026-05-06 16:10:33'),
(390, 3, 14, 3, 'created', 'sign', 204, '[2,4,13]', '2026-05-06 12:29:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:29:28', '2026-05-06 16:29:28'),
(391, 3, 14, 3, 'created', 'sign', 205, '[2,4,13]', '2026-05-06 12:29:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:29:34', '2026-05-06 16:29:34'),
(392, 2, 12, 2, 'created', 'sign', 206, '[3]', '2026-05-06 06:30:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:30:15', '2026-05-06 16:30:15'),
(393, 2, 12, 2, 'created', 'message', 24, '[3]', '2026-05-06 06:30:00', '{\"body\":\"testsdf sdf sdf\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:30:25', '2026-05-06 16:30:25'),
(394, 2, 12, 2, 'created', 'sign', 207, '[3]', '2026-05-06 06:30:00', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:30:31', '2026-05-06 16:30:31'),
(395, 2, 12, 2, 'created', 'sign', 208, '[3]', '2026-05-06 06:32:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:32:59', '2026-05-06 16:32:59'),
(396, 3, 14, 3, 'created', 'sign', 209, '[2]', '2026-05-06 12:41:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:41:31', '2026-05-06 16:41:31'),
(397, 3, 14, 3, 'created', 'sign', 210, '[1,4,13]', '2026-05-06 12:41:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:41:36', '2026-05-06 16:41:36'),
(398, 3, 14, 3, 'created', 'sleep', 81, '[2]', '2026-05-06 12:42:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:42:00\",\"end_time\":null,\"_v\":1}', '2026-05-06 16:42:10', '2026-05-06 16:42:10'),
(399, 3, 14, 3, 'created', 'sleep', 82, '[13]', '2026-05-06 12:42:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:42:00\",\"end_time\":null,\"_v\":1}', '2026-05-06 16:42:10', '2026-05-06 16:42:10'),
(400, 3, 14, 3, 'updated', 'sleep', 80, '[1]', '2026-05-06 12:43:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:07:00\",\"end_time\":\"2026-05-06 12:43:00\",\"_v\":1}', '2026-05-06 16:43:56', '2026-05-06 16:43:56'),
(401, 3, 14, 3, 'updated', 'sleep', 81, '[2]', '2026-05-06 12:43:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:42:00\",\"end_time\":\"2026-05-06 12:43:00\",\"_v\":1}', '2026-05-06 16:43:56', '2026-05-06 16:43:56'),
(402, 3, 14, 3, 'updated', 'sleep', 82, '[13]', '2026-05-06 12:43:00', '{\"note\":null,\"start_time\":\"2026-05-06 12:42:00\",\"end_time\":\"2026-05-06 12:43:00\",\"_v\":1}', '2026-05-06 16:43:56', '2026-05-06 16:43:56'),
(403, 3, 14, 3, 'created', 'sign', 211, '[1,2,4,13]', '2026-05-06 12:44:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 16:44:26', '2026-05-06 16:44:26'),
(404, 3, 14, 3, 'created', 'sign', 212, '[1,2,4,13]', '2026-05-06 13:01:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 17:01:55', '2026-05-06 17:01:55'),
(405, 3, 14, 3, 'created', 'sign', 213, '[1,2,4,13]', '2026-05-06 13:01:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-06 17:01:59', '2026-05-06 17:01:59'),
(466, 3, 14, 3, 'created', 'sign', 238, '[2]', '2026-05-10 15:45:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-10 19:45:29', '2026-05-10 19:45:29'),
(467, 3, 14, 3, 'created', 'bottle', 49, '[2]', '2026-05-10 15:45:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of milk\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-10 19:45:43', '2026-05-10 19:45:43'),
(468, 3, 14, 3, 'created', 'sign', 239, '[2]', '2026-05-10 15:46:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-10 19:46:21', '2026-05-10 19:46:21'),
(473, 3, 14, 3, 'created', 'sign', 240, '[1,2,13]', '2026-05-10 16:39:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-10 20:39:32', '2026-05-10 20:39:32'),
(474, 3, 14, 3, 'created', 'sleep', 97, '[1]', '2026-05-10 16:39:00', '{\"note\":null,\"start_time\":\"2026-05-10 16:39:00\",\"end_time\":null,\"_v\":1}', '2026-05-10 20:39:38', '2026-05-10 20:39:38'),
(475, 3, 14, 3, 'created', 'sleep', 98, '[2]', '2026-05-10 16:39:00', '{\"note\":null,\"start_time\":\"2026-05-10 16:39:00\",\"end_time\":null,\"_v\":1}', '2026-05-10 20:39:38', '2026-05-10 20:39:38'),
(476, 3, 14, 3, 'created', 'sleep', 99, '[13]', '2026-05-10 16:39:00', '{\"note\":null,\"start_time\":\"2026-05-10 16:39:00\",\"end_time\":null,\"_v\":1}', '2026-05-10 20:39:38', '2026-05-10 20:39:38'),
(477, 3, 14, 3, 'updated', 'sleep', 98, '[2]', '2026-05-10 16:39:00', '{\"note\":null,\"start_time\":\"2026-05-10 16:39:00\",\"end_time\":\"2026-05-10 16:39:00\",\"_v\":1}', '2026-05-10 20:39:52', '2026-05-10 20:39:52'),
(478, 3, 14, 3, 'updated', 'sleep', 99, '[13]', '2026-05-10 16:39:00', '{\"note\":null,\"start_time\":\"2026-05-10 16:39:00\",\"end_time\":\"2026-05-10 16:39:00\",\"_v\":1}', '2026-05-10 20:39:52', '2026-05-10 20:39:52'),
(479, 3, 14, 3, 'created', 'sleep', 100, '[2]', '2026-05-10 16:40:00', '{\"note\":null,\"start_time\":\"2026-05-10 16:40:00\",\"end_time\":null,\"_v\":1}', '2026-05-10 20:40:01', '2026-05-10 20:40:01'),
(500, 3, 14, 3, 'created', 'sleep', 101, '[13]', '2026-05-10 17:19:00', '{\"note\":null,\"start_time\":\"2026-05-10 17:19:00\",\"end_time\":null,\"_v\":1}', '2026-05-10 21:19:40', '2026-05-10 21:19:40'),
(501, 3, 14, 3, 'updated', 'sleep', 100, '[2]', '2026-05-10 17:19:00', '{\"note\":null,\"start_time\":\"2026-05-10 16:40:00\",\"end_time\":\"2026-05-10 17:19:00\",\"_v\":1}', '2026-05-10 21:19:44', '2026-05-10 21:19:44'),
(502, 3, 14, 3, 'updated', 'sleep', 101, '[13]', '2026-05-10 17:19:00', '{\"note\":null,\"start_time\":\"2026-05-10 17:19:00\",\"end_time\":\"2026-05-10 17:19:00\",\"_v\":1}', '2026-05-10 21:19:44', '2026-05-10 21:19:44'),
(510, 2, 12, 2, 'created', 'sign', 246, '[3]', '2026-05-11 06:19:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 10:19:43', '2026-05-11 10:19:43'),
(511, 2, 12, 2, 'created', 'message', 31, '[3]', '2026-05-11 06:19:00', '{\"body\":\"dsdf\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 10:20:04', '2026-05-11 10:20:04'),
(512, 2, 12, 2, 'created', 'bottle', 50, '[3]', '2026-05-11 06:19:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"huzaifa drank 10 oz of milk\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 10:20:25', '2026-05-11 10:20:25'),
(513, 2, 12, 2, 'created', 'diaper', 14, '[3]', '2026-05-11 06:19:00', '{\"type\":\"bm\",\"quantity\":null,\"note\":\"huzaifa had a BM diaper\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 10:20:48', '2026-05-11 10:20:48'),
(514, 2, 12, 2, 'created', 'activity', 11, '[3]', '2026-05-11 06:19:00', '{\"type\":\"playing_alone\",\"note\":\"huzaifa is playing alone\",\"extra_note\":null,\"start_time\":\"2026-05-11 06:19:00\",\"end_time\":\"2026-05-11 06:19:00\",\"_v\":1}', '2026-05-11 10:21:40', '2026-05-11 10:21:40'),
(515, 2, 12, 2, 'created', 'photo', 7, '[3]', '2026-05-11 06:19:00', '{\"title\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 10:22:03', '2026-05-11 10:22:03'),
(516, 2, 12, 2, 'created', 'diary', 3, '[3]', '2026-05-11 06:19:00', '{\"title\":null,\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 10:22:17', '2026-05-11 10:22:17'),
(517, 2, 12, 2, 'created', 'diary', 4, '[3]', '2026-05-11 06:22:00', '{\"title\":null,\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 10:22:48', '2026-05-11 10:22:48'),
(518, 2, 12, 2, 'created', 'solid', 8, '[3]', '2026-05-11 06:19:00', '{\"type\":\"ate_food\",\"menu_type\":null,\"reaction\":null,\"quantity\":null,\"unit\":null,\"note\":\"huzaifa ate Ate Food\",\"extra_note\":null,\"start_time\":\"2026-05-11 06:19:00\",\"end_time\":\"2026-05-11 06:19:00\",\"_v\":1}', '2026-05-11 10:23:50', '2026-05-11 10:23:50'),
(519, 2, 12, 2, 'created', 'potty', 4, '[3]', '2026-05-11 06:19:00', '{\"note\":\"huzaifa: Potty\",\"extra_note\":null,\"start_time\":\"2026-05-11 06:19:00\",\"end_time\":\"2026-05-11 06:19:00\",\"_v\":1}', '2026-05-11 10:24:05', '2026-05-11 10:24:05'),
(520, 2, 12, 2, 'created', 'cup', 9, '[3]', '2026-05-11 06:35:00', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"huzaifa drank 10 oz of milk\",\"extra_note\":null,\"start_time\":\"2026-05-11 06:35:00\",\"end_time\":\"2026-05-11 06:35:00\",\"_v\":1}', '2026-05-11 10:43:38', '2026-05-11 10:43:38'),
(521, 2, 12, 2, 'created', 'mood', 5, '[3]', '2026-05-11 06:35:00', '{\"summary\":\"Type: happy | Reaction: happy | Note: huzaifa is Happy\",\"type\":\"happy\",\"reaction\":\"happy\",\"note\":\"huzaifa is Happy\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 10:43:57', '2026-05-11 10:43:57'),
(522, 2, 12, 2, 'created', 'milestone', 3, '[3]', '2026-05-11 06:35:00', '{\"summary\":\"Type: born | Note: huzaifa Born\",\"type\":\"born\",\"note\":\"huzaifa Born\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 10:44:13', '2026-05-11 10:44:13'),
(526, 2, 12, 2, 'created', 'sign', 248, '[3]', '2026-05-11 16:09:00', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 20:09:52', '2026-05-11 20:09:52'),
(528, 3, 14, 3, 'created', 'sign', 249, '[1,2,4,13]', '2026-05-11 16:18:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 20:18:45', '2026-05-11 20:18:45'),
(529, 3, 14, 3, 'created', 'diaper', 15, '[1,2,4,13]', '2026-05-11 16:18:00', '{\"type\":\"bm\",\"quantity\":\"small\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber had a BM diaper\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 20:19:35', '2026-05-11 20:19:35'),
(530, 3, 14, 3, 'created', 'sleep', 102, '[2]', '2026-05-11 16:19:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:19:00\",\"end_time\":null,\"_v\":1}', '2026-05-11 20:19:39', '2026-05-11 20:19:39'),
(531, 3, 14, 3, 'updated', 'sleep', 102, '[2]', '2026-05-11 16:19:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:19:00\",\"end_time\":\"2026-05-11 16:19:00\",\"_v\":1}', '2026-05-11 20:19:43', '2026-05-11 20:19:43'),
(532, 3, 14, 3, 'created', 'sign', 250, '[1,2,4,13]', '2026-05-11 16:20:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 20:20:05', '2026-05-11 20:20:05'),
(533, 3, 14, 3, 'created', 'sign', 251, '[1,2,4,13]', '2026-05-11 16:51:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 20:51:30', '2026-05-11 20:51:30'),
(534, 3, 14, 3, 'created', 'sleep', 103, '[1]', '2026-05-11 16:51:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:51:00\",\"end_time\":null,\"_v\":1}', '2026-05-11 20:51:39', '2026-05-11 20:51:39'),
(535, 3, 14, 3, 'created', 'sleep', 104, '[2]', '2026-05-11 16:51:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:51:00\",\"end_time\":null,\"_v\":1}', '2026-05-11 20:51:39', '2026-05-11 20:51:39'),
(536, 3, 14, 3, 'created', 'sleep', 105, '[4]', '2026-05-11 16:51:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:51:00\",\"end_time\":null,\"_v\":1}', '2026-05-11 20:51:39', '2026-05-11 20:51:39'),
(537, 3, 14, 3, 'created', 'sleep', 106, '[13]', '2026-05-11 16:51:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:51:00\",\"end_time\":null,\"_v\":1}', '2026-05-11 20:51:39', '2026-05-11 20:51:39'),
(538, 3, 14, 3, 'updated', 'sleep', 103, '[1]', '2026-05-11 16:53:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:51:00\",\"end_time\":\"2026-05-11 16:53:00\",\"_v\":1}', '2026-05-11 20:53:45', '2026-05-11 20:53:45'),
(539, 3, 14, 3, 'updated', 'sleep', 104, '[2]', '2026-05-11 16:53:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:51:00\",\"end_time\":\"2026-05-11 16:53:00\",\"_v\":1}', '2026-05-11 20:53:45', '2026-05-11 20:53:45'),
(540, 3, 14, 3, 'updated', 'sleep', 106, '[13]', '2026-05-11 16:53:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:51:00\",\"end_time\":\"2026-05-11 16:53:00\",\"_v\":1}', '2026-05-11 20:53:45', '2026-05-11 20:53:45'),
(541, 3, 14, 3, 'updated', 'sleep', 105, '[4]', '2026-05-11 16:54:00', '{\"note\":null,\"start_time\":\"2026-05-11 16:51:00\",\"end_time\":\"2026-05-11 16:54:00\",\"_v\":1}', '2026-05-11 20:54:11', '2026-05-11 20:54:11'),
(542, 3, 14, 3, 'created', 'bottle', 51, '[1,2,4,13]', '2026-05-11 16:51:00', '{\"type\":\"juice\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 10 oz of juice\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 20:54:23', '2026-05-11 20:54:23'),
(543, 3, 14, 3, 'created', 'solid', 9, '[1,2,4,13]', '2026-05-11 16:51:00', '{\"type\":\"ate_snack\",\"menu_type\":null,\"reaction\":null,\"quantity\":null,\"unit\":null,\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber ate Ate Snack\",\"extra_note\":null,\"start_time\":\"2026-05-11 16:51:00\",\"end_time\":\"2026-05-11 16:51:00\",\"_v\":1}', '2026-05-11 20:54:34', '2026-05-11 20:54:34'),
(544, 3, 14, 3, 'created', 'sign', 252, '[1,2,4,13]', '2026-05-11 16:54:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 20:54:39', '2026-05-11 20:54:39'),
(545, 3, 14, 3, 'created', 'sign', 253, '[1,4,13]', '2026-05-11 18:21:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:21:44', '2026-05-11 22:21:44'),
(546, 3, 14, 3, 'created', 'sign', 254, '[2]', '2026-05-11 18:21:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:21:48', '2026-05-11 22:21:48'),
(547, 3, 14, 3, 'created', 'bottle', 52, '[2]', '2026-05-11 18:21:00', '{\"type\":\"formula\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of formula\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:22:00', '2026-05-11 22:22:00'),
(548, 3, 14, 3, 'created', 'bottle', 53, '[1,4]', '2026-05-11 18:22:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Skjx, yanki chreiber drank 10 oz of milk\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:22:11', '2026-05-11 22:22:11'),
(549, 3, 14, 3, 'created', 'bottle', 54, '[13]', '2026-05-11 18:22:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"axWQEVG drank 10 oz of milk\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:22:15', '2026-05-11 22:22:15'),
(550, 3, 14, 3, 'created', 'sleep', 107, '[2]', '2026-05-11 18:23:00', '{\"note\":null,\"start_time\":\"2026-05-11 18:23:00\",\"end_time\":null,\"_v\":1}', '2026-05-11 22:24:00', '2026-05-11 22:24:00'),
(551, 3, 14, 3, 'created', 'sleep', 108, '[4]', '2026-05-11 18:24:00', '{\"note\":null,\"start_time\":\"2026-05-11 18:24:00\",\"end_time\":null,\"_v\":1}', '2026-05-11 22:24:04', '2026-05-11 22:24:04'),
(552, 3, 14, 3, 'updated', 'sleep', 108, '[4]', '2026-05-11 18:24:00', '{\"note\":null,\"start_time\":\"2026-05-11 18:24:00\",\"end_time\":\"2026-05-11 18:24:00\",\"_v\":1}', '2026-05-11 22:24:23', '2026-05-11 22:24:23'),
(553, 3, 14, 3, 'updated', 'sleep', 107, '[2]', '2026-05-11 18:24:00', '{\"note\":null,\"start_time\":\"2026-05-11 18:23:00\",\"end_time\":\"2026-05-11 18:24:00\",\"_v\":1}', '2026-05-11 22:24:39', '2026-05-11 22:24:39'),
(554, 3, 14, 3, 'created', 'observation', 5, '[2]', '2026-05-11 18:21:00', '{\"summary\":\"Title: very not good | Body: Topics: Proficient | Note: dvfbfbfbfbfb\",\"title\":\"very not good\",\"note\":\"dvfbfbfbfbfb\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:27:21', '2026-05-11 22:27:21'),
(555, 3, 14, 3, 'created', 'sign', 255, '[2]', '2026-05-11 18:27:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:27:31', '2026-05-11 22:27:31'),
(556, 3, 14, 3, 'created', 'sign', 256, '[1,4,13]', '2026-05-11 18:30:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:30:25', '2026-05-11 22:30:25'),
(557, 2, 12, 2, 'created', 'sign', 257, '[3,5,8]', '2026-05-11 18:49:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa, saif, test test: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:49:31', '2026-05-11 22:49:31'),
(558, 2, 12, 2, 'created', 'cup', 10, '[3]', '2026-05-11 18:49:00', '{\"type\":\"milk\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"huzaifa drank 10 oz of milk\",\"extra_note\":null,\"start_time\":\"2026-05-11 18:49:00\",\"end_time\":\"2026-05-11 18:49:00\",\"_v\":1}', '2026-05-11 22:51:29', '2026-05-11 22:51:29'),
(559, 2, 12, 2, 'created', 'health', 2, '[5]', '2026-05-11 18:53:00', '{\"type\":\"coughing\",\"note\":\"saif is coughing\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 22:53:28', '2026-05-11 22:53:28'),
(560, 3, 14, 3, 'updated', 'sign', 256, '[2]', '2026-05-11 18:30:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-11 23:00:17', '2026-05-11 23:00:17'),
(561, 3, 14, 3, 'created', 'sign', 258, '[2]', '2026-05-11 20:31:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 00:31:41', '2026-05-12 00:31:41'),
(562, 3, 14, 3, 'created', 'sign', 259, '[1,2,4,13]', '2026-05-11 20:31:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 00:31:49', '2026-05-12 00:31:49'),
(563, 3, 14, 3, 'created', 'sign', 260, '[1,2,4,13]', '2026-05-11 20:33:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 00:33:18', '2026-05-12 00:33:18'),
(564, 3, 14, 3, 'created', 'bottle', 55, '[1,2,4,13]', '2026-05-11 20:33:00', '{\"type\":\"water\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 10 oz of water\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 00:33:28', '2026-05-12 00:33:28'),
(565, 3, 14, 3, 'created', 'sign', 261, '[1,2,4,13]', '2026-05-11 20:33:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 00:33:42', '2026-05-12 00:33:42'),
(566, 18, 35, 17, 'created', 'sign', 262, '[14]', '2026-05-12 11:48:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 15:48:48', '2026-05-12 15:48:48'),
(567, 18, 35, 17, 'created', 'sign', 263, '[15]', '2026-05-12 11:50:00', '{\"sign_type\":\"sign_in\",\"note\":\"shulem: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 15:50:32', '2026-05-12 15:50:32'),
(568, 18, 35, 17, 'created', 'sleep', 109, '[14]', '2026-05-12 11:52:00', '{\"note\":null,\"start_time\":\"2026-05-12 11:52:00\",\"end_time\":null,\"_v\":1}', '2026-05-12 15:53:29', '2026-05-12 15:53:29'),
(569, 18, 35, 17, 'updated', 'sleep', 109, '[14]', '2026-05-12 11:53:00', '{\"note\":null,\"start_time\":\"2026-05-12 11:52:00\",\"end_time\":\"2026-05-12 11:53:00\",\"_v\":1}', '2026-05-12 15:53:49', '2026-05-12 15:53:49'),
(570, 18, 35, 17, 'created', 'diary', 5, '[14]', '2026-05-12 11:54:00', '{\"title\":null,\"note\":\"ate nicely breakfast\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 15:55:03', '2026-05-12 15:55:03'),
(571, 18, 35, 17, 'created', 'sign', 264, '[14]', '2026-05-12 11:56:00', '{\"sign_type\":\"sign_out\",\"note\":\"geli: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 15:56:42', '2026-05-12 15:56:42'),
(572, 3, 14, 3, 'created', 'sign', 265, '[1,2,4,13]', '2026-05-12 12:09:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":\"he come late\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 16:09:47', '2026-05-12 16:09:47'),
(573, 3, 14, 3, 'created', 'message', 32, '[2]', '2026-05-12 12:09:00', '{\"body\":\"not good\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 16:10:03', '2026-05-12 16:10:03'),
(574, 3, 14, 3, 'created', 'bottle', 56, '[2]', '2026-05-12 12:09:00', '{\"type\":\"water\",\"reaction\":\"sad\",\"quantity\":\"107\",\"unit\":\"ml\",\"note\":\"Eliezer Marelus drank 107 ml of water \\u2639\\ufe0f\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 16:10:34', '2026-05-12 16:10:34'),
(575, 3, 14, 3, 'created', 'sleep', 110, '[1]', '2026-05-12 12:10:00', '{\"note\":null,\"start_time\":\"2026-05-12 12:10:00\",\"end_time\":null,\"_v\":1}', '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(576, 3, 14, 3, 'created', 'sleep', 111, '[2]', '2026-05-12 12:10:00', '{\"note\":null,\"start_time\":\"2026-05-12 12:10:00\",\"end_time\":null,\"_v\":1}', '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(577, 3, 14, 3, 'created', 'sleep', 112, '[4]', '2026-05-12 12:10:00', '{\"note\":null,\"start_time\":\"2026-05-12 12:10:00\",\"end_time\":null,\"_v\":1}', '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(578, 3, 14, 3, 'created', 'sleep', 113, '[13]', '2026-05-12 12:10:00', '{\"note\":null,\"start_time\":\"2026-05-12 12:10:00\",\"end_time\":null,\"_v\":1}', '2026-05-12 16:10:50', '2026-05-12 16:10:50'),
(579, 18, 35, 17, 'created', 'sign', 266, '[15]', '2026-05-12 12:13:00', '{\"sign_type\":\"sign_out\",\"note\":\"shulem: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 16:13:53', '2026-05-12 16:13:53'),
(580, 3, 14, 3, 'created', 'sign', 267, '[1,2,13]', '2026-05-12 12:16:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 16:16:37', '2026-05-12 16:16:37'),
(581, 3, 14, 3, 'created', 'sign', 268, '[4]', '2026-05-12 12:16:00', '{\"sign_type\":\"sign_out\",\"note\":\"yanki chreiber: Sign Out\",\"extra_note\":\"very not good  ?\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 16:16:59', '2026-05-12 16:16:59'),
(582, 3, 14, 3, 'created', 'sign', 269, '[1,2,4,13]', '2026-05-12 14:33:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 18:33:56', '2026-05-12 18:33:56'),
(583, 3, 14, 3, 'created', 'observation', 6, '[2]', '2026-05-12 14:32:00', '{\"summary\":\"Body: Topics: Not Observed | Note: Jcv\",\"title\":null,\"note\":\"Jcv\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 18:36:48', '2026-05-12 18:36:48');
INSERT INTO `staff_action_logs` (`id`, `nursery_id`, `user_id`, `room_id`, `action`, `entity_type`, `entity_id`, `child_ids`, `occurred_at`, `meta`, `created_at`, `updated_at`) VALUES
(584, 3, 14, 3, 'created', 'observation', 7, '[2]', '2026-05-12 14:32:00', '{\"summary\":\"Body: Topics: Not Observed | Note: Jcv\",\"title\":null,\"note\":\"Jcv\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 18:37:09', '2026-05-12 18:37:09'),
(585, 3, 14, 3, 'created', 'observation', 8, '[2]', '2026-05-12 14:32:00', '{\"summary\":\"Body: Topics: Not Observed | Note: Jcv\",\"title\":null,\"note\":\"Jcv\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-12 18:37:14', '2026-05-12 18:37:14'),
(631, 3, 14, 3, 'created', 'sign', 285, '[1,2,4,13]', '2026-05-17 13:18:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-17 17:18:52', '2026-05-17 17:18:52'),
(632, 3, 14, 3, 'created', 'sign', 286, '[1,2,4,13]', '2026-05-17 14:44:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-17 18:44:07', '2026-05-17 18:44:07'),
(633, 3, 14, 3, 'created', 'sign', 287, '[1,2,4,13]', '2026-05-17 14:46:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-17 18:46:07', '2026-05-17 18:46:07'),
(634, 3, 14, 3, 'created', 'sign', 288, '[1,2,4,13]', '2026-05-17 14:47:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-17 18:47:16', '2026-05-17 18:47:16'),
(635, 3, 14, 3, 'created', 'sign', 289, '[1,2,4,13]', '2026-05-17 14:48:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-17 18:48:52', '2026-05-17 18:48:52'),
(636, 3, 14, 3, 'created', 'sleep', 115, '[1]', '2026-05-17 15:20:00', '{\"note\":null,\"start_time\":\"2026-05-17 15:20:00\",\"end_time\":null,\"_v\":1}', '2026-05-17 19:20:45', '2026-05-17 19:20:45'),
(637, 3, 14, 3, 'created', 'sleep', 116, '[2]', '2026-05-17 15:20:00', '{\"note\":null,\"start_time\":\"2026-05-17 15:20:00\",\"end_time\":null,\"_v\":1}', '2026-05-17 19:20:45', '2026-05-17 19:20:45'),
(638, 3, 14, 3, 'created', 'sleep', 117, '[4]', '2026-05-17 15:20:00', '{\"note\":null,\"start_time\":\"2026-05-17 15:20:00\",\"end_time\":null,\"_v\":1}', '2026-05-17 19:20:45', '2026-05-17 19:20:45'),
(639, 3, 14, 3, 'created', 'sleep', 118, '[13]', '2026-05-17 15:20:00', '{\"note\":null,\"start_time\":\"2026-05-17 15:20:00\",\"end_time\":null,\"_v\":1}', '2026-05-17 19:20:45', '2026-05-17 19:20:45'),
(640, 3, 14, 3, 'updated', 'sleep', 115, '[1]', '2026-05-17 15:21:00', '{\"note\":null,\"start_time\":\"2026-05-17 15:20:00\",\"end_time\":\"2026-05-17 15:21:00\",\"_v\":1}', '2026-05-17 19:21:21', '2026-05-17 19:21:21'),
(641, 3, 14, 3, 'updated', 'sleep', 116, '[2]', '2026-05-17 15:21:00', '{\"note\":null,\"start_time\":\"2026-05-17 15:20:00\",\"end_time\":\"2026-05-17 15:21:00\",\"_v\":1}', '2026-05-17 19:21:21', '2026-05-17 19:21:21'),
(642, 3, 14, 3, 'updated', 'sleep', 117, '[4]', '2026-05-17 15:21:00', '{\"note\":null,\"start_time\":\"2026-05-17 15:20:00\",\"end_time\":\"2026-05-17 15:21:00\",\"_v\":1}', '2026-05-17 19:21:21', '2026-05-17 19:21:21'),
(643, 3, 14, 3, 'updated', 'sleep', 118, '[13]', '2026-05-17 15:21:00', '{\"note\":null,\"start_time\":\"2026-05-17 15:20:00\",\"end_time\":\"2026-05-17 15:21:00\",\"_v\":1}', '2026-05-17 19:21:21', '2026-05-17 19:21:21'),
(644, 3, 14, 3, 'created', 'sign', 290, '[1,2,4,13]', '2026-05-17 15:21:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-17 19:21:52', '2026-05-17 19:21:52'),
(645, 3, 14, 3, 'created', 'sign', 291, '[1,2,4,13]', '2026-05-17 20:19:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 00:19:47', '2026-05-18 00:19:47'),
(646, 3, 14, 3, 'created', 'sign', 292, '[1,2,4,13]', '2026-05-18 11:01:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 15:01:39', '2026-05-18 15:01:39'),
(647, 3, 14, 3, 'created', 'bottle', 58, '[1,2,4,13]', '2026-05-18 10:47:00', '{\"type\":\"milk\",\"reaction\":\"sad\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 10 oz of Milk \\u2639\\ufe0f\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 15:02:49', '2026-05-18 15:02:49'),
(648, 3, 14, 3, 'created', 'sleep', 119, '[1]', '2026-05-18 11:03:00', '{\"note\":null,\"start_time\":\"2026-05-18 11:03:00\",\"end_time\":null,\"_v\":1}', '2026-05-18 15:03:03', '2026-05-18 15:03:03'),
(649, 3, 14, 3, 'created', 'sleep', 120, '[2]', '2026-05-18 11:03:00', '{\"note\":null,\"start_time\":\"2026-05-18 11:03:00\",\"end_time\":null,\"_v\":1}', '2026-05-18 15:03:03', '2026-05-18 15:03:03'),
(650, 3, 14, 3, 'created', 'sleep', 121, '[4]', '2026-05-18 11:03:00', '{\"note\":null,\"start_time\":\"2026-05-18 11:03:00\",\"end_time\":null,\"_v\":1}', '2026-05-18 15:03:03', '2026-05-18 15:03:03'),
(651, 3, 14, 3, 'created', 'sleep', 122, '[13]', '2026-05-18 11:03:00', '{\"note\":null,\"start_time\":\"2026-05-18 11:03:00\",\"end_time\":null,\"_v\":1}', '2026-05-18 15:03:03', '2026-05-18 15:03:03'),
(652, 3, 14, 3, 'updated', 'sleep', 119, '[1]', '2026-05-18 11:04:00', '{\"note\":null,\"start_time\":\"2026-05-18 11:03:00\",\"end_time\":\"2026-05-18 11:04:00\",\"_v\":1}', '2026-05-18 15:04:57', '2026-05-18 15:04:57'),
(653, 3, 14, 3, 'updated', 'sleep', 120, '[2]', '2026-05-18 11:04:00', '{\"note\":null,\"start_time\":\"2026-05-18 11:03:00\",\"end_time\":\"2026-05-18 11:04:00\",\"_v\":1}', '2026-05-18 15:04:57', '2026-05-18 15:04:57'),
(654, 3, 14, 3, 'updated', 'sleep', 121, '[4]', '2026-05-18 11:04:00', '{\"note\":null,\"start_time\":\"2026-05-18 11:03:00\",\"end_time\":\"2026-05-18 11:04:00\",\"_v\":1}', '2026-05-18 15:04:57', '2026-05-18 15:04:57'),
(655, 3, 14, 3, 'updated', 'sleep', 122, '[13]', '2026-05-18 11:04:00', '{\"note\":null,\"start_time\":\"2026-05-18 11:03:00\",\"end_time\":\"2026-05-18 11:04:00\",\"_v\":1}', '2026-05-18 15:04:57', '2026-05-18 15:04:57'),
(656, 3, 14, 3, 'created', 'diaper', 17, '[1,2,4,13]', '2026-05-18 10:47:00', '{\"type\":\"bm\",\"quantity\":null,\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber had a BM diaper\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 15:06:29', '2026-05-18 15:06:29'),
(657, 3, 14, 3, 'created', 'sign', 293, '[1,2,4,13]', '2026-05-18 11:06:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 15:06:39', '2026-05-18 15:06:39'),
(658, 3, 14, 3, 'created', 'sign', 294, '[1,2,4,13]', '2026-05-18 11:38:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 15:39:01', '2026-05-18 15:39:01'),
(659, 2, 12, 2, 'created', 'sign', 295, '[3]', '2026-05-18 13:45:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 17:45:17', '2026-05-18 17:45:17'),
(660, 2, 12, 2, 'created', 'sign', 296, '[3]', '2026-05-18 13:45:00', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 17:45:49', '2026-05-18 17:45:49'),
(661, 2, 12, 2, 'created', 'sign', 297, '[3]', '2026-05-18 13:46:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 17:46:55', '2026-05-18 17:46:55'),
(662, 2, 12, 2, 'created', 'sign', 298, '[3]', '2026-05-18 13:47:00', '{\"sign_type\":\"sign_out\",\"note\":\"huzaifa: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 17:47:09', '2026-05-18 17:47:09'),
(663, 3, 14, 3, 'created', 'message', 38, '[1,2,4,13]', '2026-05-18 14:16:00', '{\"body\":\"lzer is good\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 18:16:47', '2026-05-18 18:16:47'),
(664, 3, 14, 3, 'created', 'sign', 299, '[1,2,4,13]', '2026-05-18 14:16:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 18:16:52', '2026-05-18 18:16:52'),
(665, 3, 14, 3, 'created', 'sign', 300, '[1,2,4,13]', '2026-05-18 17:40:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 21:40:22', '2026-05-18 21:40:22'),
(666, 3, 14, 3, 'created', 'bottle', 59, '[1,2,4,13]', '2026-05-18 17:40:00', '{\"type\":\"formula\",\"reaction\":\"sad\",\"quantity\":\"10\",\"unit\":\"ml\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 10 ml of Formula \\u2639\\ufe0f\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 21:40:42', '2026-05-18 21:40:42'),
(667, 3, 14, 3, 'created', 'sleep', 123, '[1]', '2026-05-18 17:40:00', '{\"note\":null,\"start_time\":\"2026-05-18 17:40:00\",\"end_time\":null,\"_v\":1}', '2026-05-18 21:40:47', '2026-05-18 21:40:47'),
(668, 3, 14, 3, 'created', 'sleep', 124, '[2]', '2026-05-18 17:40:00', '{\"note\":null,\"start_time\":\"2026-05-18 17:40:00\",\"end_time\":null,\"_v\":1}', '2026-05-18 21:40:47', '2026-05-18 21:40:47'),
(669, 3, 14, 3, 'created', 'sleep', 125, '[4]', '2026-05-18 17:40:00', '{\"note\":null,\"start_time\":\"2026-05-18 17:40:00\",\"end_time\":null,\"_v\":1}', '2026-05-18 21:40:47', '2026-05-18 21:40:47'),
(670, 3, 14, 3, 'created', 'sleep', 126, '[13]', '2026-05-18 17:40:00', '{\"note\":null,\"start_time\":\"2026-05-18 17:40:00\",\"end_time\":null,\"_v\":1}', '2026-05-18 21:40:47', '2026-05-18 21:40:47'),
(671, 3, 14, 3, 'updated', 'sleep', 123, '[1]', '2026-05-18 17:42:00', '{\"note\":null,\"start_time\":\"2026-05-18 17:40:00\",\"end_time\":\"2026-05-18 17:42:00\",\"_v\":1}', '2026-05-18 21:42:16', '2026-05-18 21:42:16'),
(672, 3, 14, 3, 'updated', 'sleep', 124, '[2]', '2026-05-18 17:42:00', '{\"note\":null,\"start_time\":\"2026-05-18 17:40:00\",\"end_time\":\"2026-05-18 17:42:00\",\"_v\":1}', '2026-05-18 21:42:16', '2026-05-18 21:42:16'),
(673, 3, 14, 3, 'updated', 'sleep', 125, '[4]', '2026-05-18 17:42:00', '{\"note\":null,\"start_time\":\"2026-05-18 17:40:00\",\"end_time\":\"2026-05-18 17:42:00\",\"_v\":1}', '2026-05-18 21:42:16', '2026-05-18 21:42:16'),
(674, 3, 14, 3, 'updated', 'sleep', 126, '[13]', '2026-05-18 17:42:00', '{\"note\":null,\"start_time\":\"2026-05-18 17:40:00\",\"end_time\":\"2026-05-18 17:42:00\",\"_v\":1}', '2026-05-18 21:42:16', '2026-05-18 21:42:16'),
(675, 3, 14, 3, 'created', 'sign', 301, '[1,2,4,13]', '2026-05-18 17:42:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-18 21:42:34', '2026-05-18 21:42:34'),
(687, 18, 35, 18, 'created', 'sign', 310, '[16]', '2026-05-19 20:44:00', '{\"sign_type\":\"sign_in\",\"note\":\"Yitzchok: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-20 00:44:20', '2026-05-20 00:44:20'),
(688, 18, 35, 18, 'created', 'sleep', 127, '[16]', '2026-05-19 20:45:00', '{\"note\":null,\"start_time\":\"2026-05-19 20:45:00\",\"end_time\":null,\"_v\":1}', '2026-05-20 00:46:01', '2026-05-20 00:46:01'),
(689, 18, 35, 17, 'created', 'sign', 311, '[14]', '2026-05-19 20:51:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-20 00:51:09', '2026-05-20 00:51:09'),
(690, 18, 35, 17, 'created', 'sign', 312, '[15]', '2026-05-19 20:51:00', '{\"sign_type\":\"sign_in\",\"note\":\"shulem: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-20 00:51:13', '2026-05-20 00:51:13'),
(691, 18, 35, 17, 'created', 'bottle', 60, '[14,15]', '2026-05-19 20:47:00', '{\"type\":\"juice\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"geli, shulem drank 10 oz of Juice\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-20 00:51:20', '2026-05-20 00:51:20'),
(692, 18, 38, 17, 'created', 'sign', 313, '[15]', '2026-05-20 13:19:00', '{\"sign_type\":\"sign_in\",\"note\":\"shulem: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-20 17:19:57', '2026-05-20 17:19:57'),
(693, 18, 38, 18, 'created', 'sign', 314, '[16]', '2026-05-20 13:19:00', '{\"sign_type\":\"sign_in\",\"note\":\"Yitzchok: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-20 17:19:57', '2026-05-20 17:19:57'),
(694, 18, 38, 18, 'created', 'observation', 9, '[16]', '2026-05-20 13:21:00', '{\"summary\":\"Body: Topics: Developing\",\"title\":null,\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-20 17:22:53', '2026-05-20 17:22:53'),
(695, 2, 12, 2, 'created', 'sign', 315, '[3]', '2026-05-26 10:54:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 14:54:17', '2026-05-26 14:54:17'),
(696, 2, 12, 2, 'created', 'message', 42, '[3]', '2026-05-26 10:54:00', '{\"body\":\"daf\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 14:54:23', '2026-05-26 14:54:23'),
(697, 18, 35, 17, 'created', 'sign', 316, '[14]', '2026-05-26 11:52:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 15:52:22', '2026-05-26 15:52:22'),
(698, 18, 35, 17, 'created', 'sign', 317, '[15]', '2026-05-26 12:19:00', '{\"sign_type\":\"sign_in\",\"note\":\"shulem: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 16:19:41', '2026-05-26 16:19:41'),
(699, 18, 35, 18, 'created', 'sign', 318, '[16]', '2026-05-26 12:19:00', '{\"sign_type\":\"sign_in\",\"note\":\"Yitzchok: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 16:19:51', '2026-05-26 16:19:51'),
(700, 18, 35, 17, 'created', 'sign', 319, '[14,15]', '2026-05-26 12:19:00', '{\"sign_type\":\"sign_out\",\"note\":\"geli, shulem: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 16:19:57', '2026-05-26 16:19:57'),
(701, 18, 35, 18, 'created', 'sign', 320, '[16]', '2026-05-26 12:19:00', '{\"sign_type\":\"sign_out\",\"note\":\"Yitzchok: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 16:20:00', '2026-05-26 16:20:00'),
(702, 3, 14, 3, 'created', 'sign', 321, '[1,2,4,13]', '2026-05-26 12:58:00', '{\"sign_type\":\"sign_in\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 16:58:17', '2026-05-26 16:58:17'),
(703, 3, 14, 3, 'created', 'message', 43, '[2,13]', '2026-05-26 12:58:00', '{\"body\":\"efewf\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 16:58:22', '2026-05-26 16:58:22'),
(704, 3, 14, 3, 'created', 'sleep', 128, '[1]', '2026-05-26 12:58:00', '{\"note\":null,\"start_time\":\"2026-05-26 12:58:00\",\"end_time\":null,\"_v\":1}', '2026-05-26 16:58:32', '2026-05-26 16:58:32'),
(705, 3, 14, 3, 'created', 'sleep', 129, '[2]', '2026-05-26 12:58:00', '{\"note\":null,\"start_time\":\"2026-05-26 12:58:00\",\"end_time\":null,\"_v\":1}', '2026-05-26 16:58:32', '2026-05-26 16:58:32'),
(706, 3, 14, 3, 'created', 'sleep', 130, '[4]', '2026-05-26 12:58:00', '{\"note\":null,\"start_time\":\"2026-05-26 12:58:00\",\"end_time\":null,\"_v\":1}', '2026-05-26 16:58:32', '2026-05-26 16:58:32'),
(707, 3, 14, 3, 'created', 'sleep', 131, '[13]', '2026-05-26 12:58:00', '{\"note\":null,\"start_time\":\"2026-05-26 12:58:00\",\"end_time\":null,\"_v\":1}', '2026-05-26 16:58:32', '2026-05-26 16:58:32'),
(708, 18, 40, 17, 'created', 'sign', 322, '[14,15]', '2026-05-26 13:00:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli, shulem: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 17:00:17', '2026-05-26 17:00:17'),
(709, 18, 40, 18, 'created', 'sign', 323, '[16]', '2026-05-26 13:00:00', '{\"sign_type\":\"sign_in\",\"note\":\"Yitzchok: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 17:00:17', '2026-05-26 17:00:17'),
(710, 18, 40, 17, 'created', 'sign', 324, '[14,15]', '2026-05-26 13:00:00', '{\"sign_type\":\"sign_out\",\"note\":\"geli, shulem: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 17:00:24', '2026-05-26 17:00:24'),
(711, 18, 40, 18, 'created', 'sign', 325, '[16]', '2026-05-26 13:00:00', '{\"sign_type\":\"sign_out\",\"note\":\"Yitzchok: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 17:00:27', '2026-05-26 17:00:27'),
(712, 3, 14, 3, 'updated', 'sleep', 128, '[1]', '2026-05-26 12:59:00', '{\"note\":null,\"start_time\":\"2026-05-26 12:58:00\",\"end_time\":\"2026-05-26 12:59:00\",\"_v\":1}', '2026-05-26 17:01:37', '2026-05-26 17:01:37'),
(713, 3, 14, 3, 'updated', 'sleep', 129, '[2]', '2026-05-26 12:59:00', '{\"note\":null,\"start_time\":\"2026-05-26 12:58:00\",\"end_time\":\"2026-05-26 12:59:00\",\"_v\":1}', '2026-05-26 17:01:37', '2026-05-26 17:01:37'),
(714, 3, 14, 3, 'updated', 'sleep', 130, '[4]', '2026-05-26 12:59:00', '{\"note\":null,\"start_time\":\"2026-05-26 12:58:00\",\"end_time\":\"2026-05-26 12:59:00\",\"_v\":1}', '2026-05-26 17:01:37', '2026-05-26 17:01:37'),
(715, 3, 14, 3, 'updated', 'sleep', 131, '[13]', '2026-05-26 12:59:00', '{\"note\":null,\"start_time\":\"2026-05-26 12:58:00\",\"end_time\":\"2026-05-26 12:59:00\",\"_v\":1}', '2026-05-26 17:01:37', '2026-05-26 17:01:37'),
(716, 3, 14, 3, 'created', 'bottle', 61, '[1,2,4,13]', '2026-05-26 12:58:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"252\",\"unit\":\"oz\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber drank 252 oz of Milk\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 17:02:09', '2026-05-26 17:02:09'),
(717, 3, 14, 3, 'created', 'sign', 326, '[1,2,4,13]', '2026-05-26 13:02:00', '{\"sign_type\":\"sign_out\",\"note\":\"axWQEVG, Eliezer Marelus, Skjx, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-26 17:02:14', '2026-05-26 17:02:14'),
(718, 18, 35, 17, 'created', 'sign', 327, '[14]', '2026-05-26 23:25:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:25:58', '2026-05-27 03:25:58'),
(719, 18, 35, 17, 'created', 'behavior', 6, '[14]', '2026-05-26 23:31:00', '{\"summary\":\"Type: excellent | Note: Behavior: Excellent\",\"type\":\"excellent\",\"note\":\"Behavior: Excellent\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:32:41', '2026-05-27 03:32:41'),
(720, 18, 35, 17, 'created', 'observation', 10, '[14]', '2026-05-26 23:31:00', '{\"summary\":\"Title: Gave away toy | Body: Topics: Developing, Not Mastered\",\"title\":\"Gave away toy\",\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:34:04', '2026-05-27 03:34:04'),
(721, 18, 35, 17, 'created', 'name_to_face', 4, '[14]', '2026-05-26 23:32:00', '{\"summary\":\"Type: In room children | Body: Locations: Room, Playground\",\"type\":\"In room children\",\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:34:38', '2026-05-27 03:34:38'),
(722, 18, 35, 17, 'created', 'need', 5, '[14]', '2026-05-27 03:35:04', '{\"summary\":\"Body: Items: diaper_cream | Note: Need: Diaper Cream\",\"note\":\"Need: Diaper Cream\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:35:04', '2026-05-27 03:35:04'),
(723, 18, 35, 17, 'created', 'incident_report', 4, '[14]', '2026-05-26 23:31:00', '{\"summary\":\"Title: Fell | Note: Got bruise\",\"title\":\"Fell\",\"note\":\"Got bruise\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:36:00', '2026-05-27 03:36:00'),
(724, 18, 35, 17, 'created', 'milestone', 4, '[14]', '2026-05-26 23:31:00', '{\"summary\":\"Type: plays_peekaboo | Note: geli plays peekaboo\",\"type\":\"plays_peekaboo\",\"note\":\"geli plays peekaboo\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:36:25', '2026-05-27 03:36:25'),
(725, 18, 35, 17, 'created', 'message', 44, '[14]', '2026-05-26 23:31:00', '{\"body\":\"Was adorable and reso\\r\\nnsiblr\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:36:59', '2026-05-27 03:36:59'),
(726, 18, 35, 17, 'created', 'bottle', 62, '[14]', '2026-05-26 23:31:00', '{\"type\":\"milk\",\"reaction\":\"happy\",\"quantity\":\"25\",\"unit\":\"ml\",\"note\":\"geli drank 25 ml of Milk (15m) \\ud83d\\ude0a\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:38:10', '2026-05-27 03:38:10'),
(727, 18, 35, 17, 'created', 'diaper', 18, '[14]', '2026-05-26 23:31:00', '{\"type\":\"bm_wet\",\"quantity\":\"small\",\"note\":\"geli had a BM and wet diaper\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:38:32', '2026-05-27 03:38:32'),
(728, 18, 35, 17, 'created', 'sleep', 132, '[14]', '2026-05-26 23:38:00', '{\"note\":null,\"start_time\":\"2026-05-26 23:38:00\",\"end_time\":null,\"_v\":1}', '2026-05-27 03:38:54', '2026-05-27 03:38:54'),
(729, 18, 35, 17, 'created', 'activity', 15, '[14]', '2026-05-26 23:31:00', '{\"type\":\"playing_in_the_sandbox\",\"note\":\"geli is playing in the sandbox\",\"extra_note\":null,\"start_time\":\"2026-05-26 23:31:00\",\"end_time\":\"2026-05-26 23:31:00\",\"_v\":1}', '2026-05-27 03:39:21', '2026-05-27 03:39:21'),
(730, 18, 35, 17, 'created', 'photo', 8, '[14]', '2026-05-26 23:31:00', '{\"title\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:39:39', '2026-05-27 03:39:39'),
(731, 18, 35, 17, 'created', 'diary', 7, '[14]', '2026-05-26 23:31:00', '{\"title\":null,\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:40:06', '2026-05-27 03:40:06'),
(732, 18, 35, 17, 'created', 'solid', 11, '[14]', '2026-05-26 23:31:00', '{\"type\":\"ate_food\",\"menu_type\":\"lunch\",\"reaction\":\"happy\",\"quantity\":null,\"unit\":\"tbsp\",\"note\":\"geli ate Food\",\"extra_note\":null,\"start_time\":\"2026-05-26 23:31:00\",\"end_time\":\"2026-05-26 23:31:00\",\"_v\":1}', '2026-05-27 03:40:42', '2026-05-27 03:40:42'),
(733, 18, 35, 17, 'created', 'sign', 328, '[14]', '2026-05-26 23:54:00', '{\"sign_type\":\"sign_out\",\"note\":\"geli: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 03:54:06', '2026-05-27 03:54:06'),
(734, 18, 40, 18, 'created', 'sign', 329, '[17,18,19]', '2026-05-27 13:41:00', '{\"sign_type\":\"sign_in\",\"note\":\"Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 17:42:00', '2026-05-27 17:42:00'),
(735, 18, 40, 17, 'created', 'sign', 330, '[14]', '2026-05-27 13:41:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 17:42:00', '2026-05-27 17:42:00'),
(736, 18, 40, 18, 'created', 'sign', 331, '[17,18,19]', '2026-05-27 13:42:00', '{\"sign_type\":\"sign_out\",\"note\":\"Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 17:42:05', '2026-05-27 17:42:05'),
(737, 18, 40, 17, 'created', 'sign', 332, '[14]', '2026-05-27 13:42:00', '{\"sign_type\":\"sign_out\",\"note\":\"geli: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-05-27 17:42:06', '2026-05-27 17:42:06'),
(738, 3, 14, 3, 'created', 'sign', 333, '[1,2,4,13]', '2026-06-02 01:51:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-02 05:51:52', '2026-06-02 05:51:52'),
(739, 3, 14, 3, 'created', 'bottle', 63, '[2]', '2026-06-02 01:51:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of Milk\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-02 05:52:05', '2026-06-02 05:52:05'),
(740, 3, 14, 3, 'created', 'sleep', 133, '[2]', '2026-06-02 01:52:00', '{\"note\":null,\"start_time\":\"2026-06-02 01:52:00\",\"end_time\":null,\"_v\":1}', '2026-06-02 05:52:18', '2026-06-02 05:52:18'),
(741, 3, 14, 3, 'created', 'sleep', 134, '[4]', '2026-06-02 01:52:00', '{\"note\":null,\"start_time\":\"2026-06-02 01:52:00\",\"end_time\":null,\"_v\":1}', '2026-06-02 05:52:18', '2026-06-02 05:52:18'),
(742, 3, 14, 3, 'created', 'sleep', 135, '[13]', '2026-06-02 01:52:00', '{\"note\":null,\"start_time\":\"2026-06-02 01:52:00\",\"end_time\":null,\"_v\":1}', '2026-06-02 05:52:18', '2026-06-02 05:52:18'),
(743, 3, 14, 3, 'updated', 'sleep', 133, '[2]', '2026-06-02 01:52:00', '{\"note\":null,\"start_time\":\"2026-06-02 01:52:00\",\"end_time\":\"2026-06-02 01:52:00\",\"_v\":1}', '2026-06-02 05:52:29', '2026-06-02 05:52:29'),
(744, 3, 14, 3, 'updated', 'sleep', 134, '[4]', '2026-06-02 01:52:00', '{\"note\":null,\"start_time\":\"2026-06-02 01:52:00\",\"end_time\":\"2026-06-02 01:52:00\",\"_v\":1}', '2026-06-02 05:52:29', '2026-06-02 05:52:29'),
(745, 3, 14, 3, 'updated', 'sleep', 135, '[13]', '2026-06-02 01:52:00', '{\"note\":null,\"start_time\":\"2026-06-02 01:52:00\",\"end_time\":\"2026-06-02 01:52:00\",\"_v\":1}', '2026-06-02 05:52:29', '2026-06-02 05:52:29'),
(746, 3, 14, 3, 'created', 'sign', 334, '[1,2,4,13]', '2026-06-02 01:52:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber...: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-02 05:52:40', '2026-06-02 05:52:40'),
(747, 18, 35, 18, 'created', 'sign', 335, '[17,18,19]', '2026-06-07 01:52:00', '{\"sign_type\":\"sign_in\",\"note\":\"Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 05:52:34', '2026-06-07 05:52:34'),
(748, 18, 35, 17, 'created', 'sign', 336, '[14]', '2026-06-07 01:52:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 05:52:34', '2026-06-07 05:52:34'),
(749, 18, 35, 17, 'created', 'message', 45, '[14]', '2026-06-07 02:10:00', '{\"body\":\"Fill out forms\",\"staff_only\":true,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:11:03', '2026-06-07 06:11:03'),
(750, 18, 35, 17, 'created', 'bottle', 64, '[14]', '2026-06-07 02:11:00', '{\"type\":\"formula\",\"reaction\":\"happy\",\"quantity\":\"50\",\"unit\":\"ml\",\"note\":\"geli drank 50 ml of Formula \\ud83d\\ude0a\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:12:15', '2026-06-07 06:12:15'),
(751, 18, 35, 17, 'created', 'sleep', 136, '[14]', '2026-06-07 02:12:00', '{\"note\":null,\"start_time\":\"2026-06-07 02:12:00\",\"end_time\":null,\"_v\":1}', '2026-06-07 06:12:30', '2026-06-07 06:12:30'),
(752, 18, 35, 18, 'created', 'sleep', 137, '[19]', '2026-06-07 02:12:00', '{\"note\":null,\"start_time\":\"2026-06-07 02:12:00\",\"end_time\":null,\"_v\":1}', '2026-06-07 06:12:30', '2026-06-07 06:12:30'),
(753, 18, 35, 17, 'updated', 'sleep', 136, '[14]', '2026-06-07 02:12:00', '{\"note\":null,\"start_time\":\"2026-06-07 02:12:00\",\"end_time\":\"2026-06-07 02:12:00\",\"_v\":1}', '2026-06-07 06:12:37', '2026-06-07 06:12:37'),
(754, 18, 35, 18, 'updated', 'sleep', 137, '[19]', '2026-06-07 02:12:00', '{\"note\":null,\"start_time\":\"2026-06-07 02:12:00\",\"end_time\":\"2026-06-07 02:12:00\",\"_v\":1}', '2026-06-07 06:12:37', '2026-06-07 06:12:37'),
(755, 18, 35, 17, 'created', 'activity', 16, '[14]', '2026-06-07 02:11:00', '{\"type\":\"playing_in_the_sandbox\",\"note\":\"geli, Mutty  Friedman are playing in the sandbox\",\"extra_note\":null,\"start_time\":\"2026-06-07 02:11:00\",\"end_time\":\"2026-06-07 02:11:00\",\"_v\":1}', '2026-06-07 06:12:57', '2026-06-07 06:12:57'),
(756, 18, 35, 18, 'created', 'activity', 17, '[19]', '2026-06-07 02:11:00', '{\"type\":\"playing_in_the_sandbox\",\"note\":\"geli, Mutty  Friedman are playing in the sandbox\",\"extra_note\":null,\"start_time\":\"2026-06-07 02:11:00\",\"end_time\":\"2026-06-07 02:11:00\",\"_v\":1}', '2026-06-07 06:12:57', '2026-06-07 06:12:57'),
(757, 18, 35, 17, 'created', 'diary', 8, '[14]', '2026-06-07 02:11:00', '{\"title\":null,\"note\":\"Very nice play\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:13:23', '2026-06-07 06:13:23'),
(758, 18, 35, 17, 'created', 'photo', 9, '[14]', '2026-06-07 02:14:00', '{\"title\":\"Fd\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:15:22', '2026-06-07 06:15:22'),
(759, 18, 35, 17, 'created', 'temperature', 2, '[14]', '2026-06-07 02:14:00', '{\"quantity\":\"38.3\",\"unit\":\"c\",\"note\":\"Temperature: 38.3 C\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:15:53', '2026-06-07 06:15:53'),
(760, 18, 35, 17, 'created', 'teething', 4, '[14]', '2026-06-07 02:14:00', '{\"title\":\"Upper Central Incisor (Right)\",\"type\":\"Erupted\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:16:35', '2026-06-07 06:16:35'),
(761, 18, 35, 17, 'created', 'need', 6, '[14]', '2026-06-07 06:16:46', '{\"summary\":\"Body: Items: formula, blanket | Note: Need: Formula, Blanket\",\"note\":\"Need: Formula, Blanket\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:16:46', '2026-06-07 06:16:46'),
(762, 18, 35, 18, 'created', 'behavior', 7, '[19]', '2026-06-07 02:14:00', '{\"summary\":\"Type: good | Note: Behavior: Good\",\"type\":\"good\",\"note\":\"Behavior: Good\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:16:57', '2026-06-07 06:16:57'),
(763, 18, 35, 17, 'created', 'health', 4, '[14]', '2026-06-07 02:14:00', '{\"type\":\"vomit,fever\",\"note\":\"geli: Vomit, Fever\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:17:21', '2026-06-07 06:17:21'),
(764, 18, 35, 17, 'created', 'medicine', 2, '[14]', '2026-06-07 02:14:00', '{\"type\":\"Nurofen\",\"quantity\":\"1\",\"unit\":\"teaspoon(s)\",\"note\":null,\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:18:16', '2026-06-07 06:18:16'),
(765, 18, 35, 18, 'created', 'vaccine', 4, '[19]', '2026-06-07 02:14:00', '{\"type\":\"Hib\",\"reaction\":\"smile\",\"note\":null,\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:18:56', '2026-06-07 06:18:56'),
(766, 18, 35, 17, 'created', 'health', 5, '[14]', '2026-06-07 02:17:00', '{\"type\":\"scratching\",\"note\":\"geli: Scratching\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:20:22', '2026-06-07 06:20:22'),
(767, 18, 35, 18, 'created', 'name_to_face', 5, '[18]', '2026-06-07 02:14:00', '{\"summary\":\"Type: All children | Body: Locations: Room, Playground | Note: What\",\"type\":\"All children\",\"note\":\"What\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:21:53', '2026-06-07 06:21:53'),
(768, 18, 35, 17, 'created', 'observation', 11, '[14]', '2026-06-07 02:14:00', '{\"summary\":\"Title: Fs | Body: Topics: Not Mastered\",\"title\":\"Fs\",\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:22:32', '2026-06-07 06:22:32'),
(769, 18, 35, 17, 'created', 'potty', 6, '[14]', '2026-06-07 02:14:00', '{\"note\":\"geli: Potty\",\"extra_note\":null,\"start_time\":\"2026-06-07 02:14:00\",\"end_time\":\"2026-06-07 02:14:00\",\"_v\":1}', '2026-06-07 06:23:08', '2026-06-07 06:23:08'),
(770, 18, 35, 17, 'created', 'diary', 9, '[14]', '2026-06-07 02:14:00', '{\"title\":\"Went shopping\",\"note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:23:36', '2026-06-07 06:23:36'),
(771, 18, 35, 17, 'created', 'incident_report', 5, '[14]', '2026-06-07 02:14:00', '{\"summary\":\"Title: GG | Note: GG\",\"title\":\"GG\",\"note\":\"GG\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:24:35', '2026-06-07 06:24:35'),
(772, 18, 35, 18, 'created', 'sign', 337, '[17,18,19]', '2026-06-07 02:24:00', '{\"sign_type\":\"sign_out\",\"note\":\"Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:24:45', '2026-06-07 06:24:45'),
(773, 18, 35, 17, 'created', 'sign', 338, '[14]', '2026-06-07 02:24:00', '{\"sign_type\":\"sign_out\",\"note\":\"geli: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 06:24:46', '2026-06-07 06:24:46'),
(774, 3, 14, 3, 'created', 'sign', 339, '[1,2,4,13]', '2026-06-07 14:22:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-07 18:22:21', '2026-06-07 18:22:21'),
(775, 18, 35, 18, 'created', 'sign', 340, '[17,18,19]', '2026-06-09 12:16:00', '{\"sign_type\":\"sign_in\",\"note\":\"Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-09 16:16:52', '2026-06-09 16:16:52'),
(776, 18, 35, 17, 'created', 'sign', 341, '[14]', '2026-06-09 12:16:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-09 16:16:52', '2026-06-09 16:16:52'),
(777, 18, 35, 17, 'created', 'sign', 342, '[14]', '2026-06-10 16:40:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-10 20:40:40', '2026-06-10 20:40:40'),
(778, 18, 35, 17, 'created', 'photo', 10, '[14]', '2026-06-10 16:40:00', '{\"title\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-10 20:42:44', '2026-06-10 20:42:44'),
(779, 18, 35, 18, 'created', 'sign', 343, '[17,18,19]', '2026-06-10 22:41:00', '{\"sign_type\":\"sign_in\",\"note\":\"Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-11 02:41:17', '2026-06-11 02:41:17'),
(780, 3, 14, 3, 'created', 'sign', 344, '[13]', '2026-06-14 22:50:00', '{\"sign_type\":\"sign_in\",\"note\":\"moishi marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 02:50:54', '2026-06-15 02:50:54'),
(781, 3, 14, 3, 'created', 'sign', 345, '[4]', '2026-06-14 22:51:00', '{\"sign_type\":\"sign_in\",\"note\":\"yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 02:51:21', '2026-06-15 02:51:21'),
(782, 3, 14, 3, 'created', 'bottle', 65, '[13]', '2026-06-14 22:50:00', '{\"type\":\"water\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"moishi marelus drank 10 oz of Water\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 02:51:49', '2026-06-15 02:51:49'),
(783, 3, 14, 3, 'created', 'sleep', 138, '[13]', '2026-06-14 22:52:00', '{\"note\":null,\"start_time\":\"2026-06-14 22:52:00\",\"end_time\":null,\"_v\":1}', '2026-06-15 02:52:02', '2026-06-15 02:52:02'),
(784, 3, 14, 3, 'updated', 'sleep', 138, '[13]', '2026-06-14 22:52:00', '{\"note\":null,\"start_time\":\"2026-06-14 22:52:00\",\"end_time\":\"2026-06-14 22:52:00\",\"_v\":1}', '2026-06-15 02:52:23', '2026-06-15 02:52:23'),
(785, 3, 14, 3, 'created', 'sign', 346, '[4,13]', '2026-06-14 22:52:00', '{\"sign_type\":\"sign_out\",\"note\":\"moishi marelus, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 02:52:34', '2026-06-15 02:52:34'),
(786, 3, 14, 3, 'created', 'sign', 347, '[13]', '2026-06-14 23:02:00', '{\"sign_type\":\"sign_in\",\"note\":\"moishi marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:02:28', '2026-06-15 03:02:28'),
(787, 3, 14, 3, 'created', 'need', 7, '[13]', '2026-06-15 03:03:04', '{\"summary\":\"Body: Items: clothes, pacifier | Note: Need: Clothes, Pacifier\",\"note\":\"Need: Clothes, Pacifier\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:03:04', '2026-06-15 03:03:04'),
(788, 3, 14, 3, 'created', 'milestone', 5, '[13]', '2026-06-14 23:01:00', '{\"summary\":\"Type: plays_peekaboo | Note: moishi marelus plays peekaboo\",\"type\":\"plays_peekaboo\",\"note\":\"moishi marelus plays peekaboo\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:03:14', '2026-06-15 03:03:14'),
(789, 3, 14, 3, 'created', 'sign', 348, '[13]', '2026-06-14 23:03:00', '{\"sign_type\":\"sign_out\",\"note\":\"moishi marelus: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:03:23', '2026-06-15 03:03:23'),
(790, 3, 14, 3, 'created', 'sign', 349, '[1,2,4,13]', '2026-06-14 23:05:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:05:39', '2026-06-15 03:05:39'),
(791, 3, 14, 3, 'created', 'sleep', 139, '[13]', '2026-06-14 23:05:00', '{\"note\":null,\"start_time\":\"2026-06-14 23:05:00\",\"end_time\":null,\"_v\":1}', '2026-06-15 03:05:43', '2026-06-15 03:05:43'),
(792, 3, 14, 3, 'created', 'bottle', 66, '[2]', '2026-06-14 23:03:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of Milk\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:06:00', '2026-06-15 03:06:00'),
(793, 3, 14, 3, 'created', 'health', 6, '[1,2,4,13]', '2026-06-14 23:03:00', '{\"type\":\"stuffy_nose\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber, yossi khane: Stuffy nose\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:06:15', '2026-06-15 03:06:15'),
(794, 3, 14, 3, 'created', 'solid', 12, '[2]', '2026-06-14 23:03:00', '{\"type\":\"refused_food\",\"menu_type\":\"am_snack\",\"reaction\":\"sad\",\"quantity\":null,\"unit\":null,\"note\":\"Eliezer Marelus refused food\",\"extra_note\":null,\"start_time\":\"2026-06-14 23:03:00\",\"end_time\":\"2026-06-14 23:03:00\",\"_v\":1}', '2026-06-15 03:06:30', '2026-06-15 03:06:30'),
(795, 3, 14, 3, 'created', 'sign', 350, '[1,2,4,13]', '2026-06-14 23:06:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber...: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:06:37', '2026-06-15 03:06:37'),
(796, 3, 14, 3, 'created', 'sign', 351, '[1,2,4,13]', '2026-06-14 23:06:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:06:52', '2026-06-15 03:06:52'),
(797, 3, 14, 3, 'created', 'message', 46, '[2]', '2026-06-14 23:08:00', '{\"body\":\"iguigig\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:08:34', '2026-06-15 03:08:34'),
(798, 3, 14, 3, 'created', 'message', 47, '[2]', '2026-06-14 23:03:00', '{\"body\":\"Ghhg\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:08:44', '2026-06-15 03:08:44'),
(799, 3, 14, 3, 'created', 'message', 48, '[2]', '2026-06-14 23:03:00', '{\"body\":\"Ghhg\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:09:00', '2026-06-15 03:09:00'),
(800, 3, 14, 3, 'created', 'message', 49, '[2]', '2026-06-14 23:03:00', '{\"body\":\"Ghhg\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:09:01', '2026-06-15 03:09:01'),
(801, 3, 14, 3, 'created', 'message', 50, '[2]', '2026-06-14 23:03:00', '{\"body\":\"Ghhg\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:09:02', '2026-06-15 03:09:02'),
(802, 3, 14, 3, 'created', 'activity', 18, '[2]', '2026-06-14 23:03:00', '{\"type\":\"playing_alone\",\"note\":\"Eliezer Marelus is playing alone\",\"extra_note\":null,\"start_time\":\"2026-06-14 23:03:00\",\"end_time\":\"2026-06-14 23:03:00\",\"_v\":1}', '2026-06-15 03:09:08', '2026-06-15 03:09:08'),
(803, 3, 14, 3, 'created', 'bottle', 67, '[2]', '2026-06-14 23:06:00', '{\"type\":\"milk\",\"reaction\":null,\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"Eliezer Marelus drank 10 oz of Milk\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-15 03:09:10', '2026-06-15 03:09:10'),
(804, 23, 45, 19, 'created', 'sign', 352, '[20]', '2026-06-17 01:11:00', '{\"sign_type\":\"sign_in\",\"note\":\"chaim silbiger: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-17 05:10:49', '2026-06-17 05:10:49'),
(805, 23, 45, 19, 'created', 'bottle', 68, '[20]', '2026-06-17 01:11:00', '{\"type\":\"milk\",\"reaction\":\"smile\",\"quantity\":\"10\",\"unit\":\"oz\",\"note\":\"chaim silbiger drank 10 oz of Milk (9h ) \\ud83d\\ude42\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-17 05:11:15', '2026-06-17 05:11:15'),
(806, 23, 45, 19, 'created', 'sleep', 140, '[20]', '2026-06-17 01:11:00', '{\"note\":null,\"start_time\":\"2026-06-17 01:11:00\",\"end_time\":null,\"_v\":1}', '2026-06-17 05:11:20', '2026-06-17 05:11:20'),
(807, 23, 45, 19, 'updated', 'sleep', 140, '[20]', '2026-06-17 01:11:00', '{\"note\":null,\"start_time\":\"2026-06-17 01:11:00\",\"end_time\":\"2026-06-17 01:11:00\",\"_v\":1}', '2026-06-17 05:11:25', '2026-06-17 05:11:25'),
(808, 23, 45, 19, 'created', 'teething', 5, '[20]', '2026-06-17 01:11:00', '{\"title\":\"Upper Lateral Incisor (Right)\",\"type\":\"Erupted\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-17 05:11:58', '2026-06-17 05:11:58'),
(809, 23, 45, 19, 'created', 'sign', 353, '[20]', '2026-06-17 01:12:00', '{\"sign_type\":\"sign_out\",\"note\":\"chaim silbiger: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-17 05:12:09', '2026-06-17 05:12:09'),
(810, 23, 45, 19, 'created', 'sign', 354, '[20]', '2026-06-24 20:11:00', '{\"sign_type\":\"sign_in\",\"note\":\"chaim silbiger: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-25 00:11:34', '2026-06-25 00:11:34'),
(811, 23, 45, 19, 'created', 'message', 51, '[20]', '2026-06-24 20:11:00', '{\"body\":\"95652565415416459+6\",\"staff_only\":true,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-06-25 00:11:48', '2026-06-25 00:11:48'),
(812, 3, 14, 3, 'created', 'sign', 355, '[2]', '2026-07-02 13:15:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-02 17:15:30', '2026-07-02 17:15:30'),
(813, 3, 14, 3, 'created', 'sign', 356, '[1,4,13]', '2026-07-02 18:32:00', '{\"sign_type\":\"sign_in\",\"note\":\"moishi marelus, yanki chreiber, yossi khane: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-02 22:32:15', '2026-07-02 22:32:15'),
(814, 3, 14, 3, 'created', 'sign', 357, '[1,2,4,13]', '2026-07-02 18:32:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber...: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-02 22:32:25', '2026-07-02 22:32:25'),
(819, 3, 14, 3, 'created', 'sign', 359, '[2]', '2026-07-06 11:51:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-06 15:51:25', '2026-07-06 15:51:25'),
(820, 3, 14, 3, 'created', 'sleep', 141, '[2]', '2026-07-06 11:51:00', '{\"note\":null,\"start_time\":\"2026-07-06 11:51:00\",\"end_time\":null,\"_v\":1}', '2026-07-06 15:51:27', '2026-07-06 15:51:27'),
(821, 3, 14, 3, 'created', 'sign', 360, '[13]', '2026-07-06 12:19:00', '{\"sign_type\":\"sign_in\",\"note\":\"moishi marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-06 16:19:55', '2026-07-06 16:19:55'),
(822, 3, 14, 3, 'created', 'sign', 361, '[2]', '2026-07-07 09:44:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-07 13:44:30', '2026-07-07 13:44:30'),
(823, 3, 14, 3, 'created', 'sleep', 142, '[2]', '2026-07-07 09:44:00', '{\"note\":null,\"start_time\":\"2026-07-07 09:44:00\",\"end_time\":null,\"_v\":1}', '2026-07-07 13:44:33', '2026-07-07 13:44:33'),
(824, 3, 14, 3, 'updated', 'sleep', 142, '[2]', '2026-07-07 12:48:00', '{\"note\":null,\"start_time\":\"2026-07-07 09:44:00\",\"end_time\":\"2026-07-07 12:48:00\",\"_v\":1}', '2026-07-07 16:48:13', '2026-07-07 16:48:13'),
(825, 3, 14, 3, 'created', 'sleep', 143, '[2]', '2026-07-07 14:18:00', '{\"note\":null,\"start_time\":\"2026-07-07 14:18:00\",\"end_time\":null,\"_v\":1}', '2026-07-07 18:18:19', '2026-07-07 18:18:19'),
(826, 3, 14, 3, 'created', 'attendance', 362, '[2]', '2026-07-08 19:42:31', '{\"source\":\"mobile\"}', '2026-07-08 23:42:32', '2026-07-08 23:42:32'),
(827, 3, 14, 3, 'created', 'bottles', 69, '[2]', '2026-07-08 19:42:36', '{\"source\":\"mobile\"}', '2026-07-08 23:43:01', '2026-07-08 23:43:01'),
(828, 3, 14, 3, 'created', 'sign', 363, '[1,2,4,13]', '2026-07-09 10:01:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-09 14:01:16', '2026-07-09 14:01:16'),
(829, 3, 14, 3, 'created', 'sleep', 144, '[2]', '2026-07-09 10:01:00', '{\"note\":null,\"start_time\":\"2026-07-09 10:01:00\",\"end_time\":null,\"_v\":1}', '2026-07-09 14:01:21', '2026-07-09 14:01:21'),
(830, 18, 35, 18, 'created', 'sign', 364, '[17,18,19]', '2026-07-09 11:31:00', '{\"sign_type\":\"sign_in\",\"note\":\"Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-09 15:31:50', '2026-07-09 15:31:50'),
(831, 18, 35, 17, 'created', 'sign', 365, '[14]', '2026-07-09 11:31:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-09 15:31:50', '2026-07-09 15:31:50'),
(832, 18, 35, 17, 'created', 'sleep', 145, '[14]', '2026-07-09 11:32:00', '{\"note\":null,\"start_time\":\"2026-07-09 11:32:00\",\"end_time\":null,\"_v\":1}', '2026-07-09 15:32:31', '2026-07-09 15:32:31'),
(833, 18, 35, 18, 'created', 'sleep', 146, '[19]', '2026-07-09 11:32:00', '{\"note\":null,\"start_time\":\"2026-07-09 11:32:00\",\"end_time\":null,\"_v\":1}', '2026-07-09 15:32:33', '2026-07-09 15:32:33'),
(834, 18, 35, 17, 'updated', 'sleep', 145, '[14]', '2026-07-09 11:32:00', '{\"note\":null,\"start_time\":\"2026-07-09 11:32:00\",\"end_time\":\"2026-07-09 11:32:00\",\"_v\":1}', '2026-07-09 15:33:01', '2026-07-09 15:33:01'),
(835, 3, 14, 3, 'created', 'attendance', 366, '[2,13]', '2026-07-09 11:53:34', '{\"source\":\"mobile\"}', '2026-07-09 15:53:36', '2026-07-09 15:53:36'),
(836, 3, 14, 3, 'created', 'diapers', 19, '[4]', '2026-07-09 11:53:38', '{\"source\":\"mobile\"}', '2026-07-09 15:53:48', '2026-07-09 15:53:48'),
(837, 3, 14, 3, 'created', 'attendance', 367, '[1,2,4,13]', '2026-07-09 13:04:37', '{\"source\":\"mobile\"}', '2026-07-09 17:04:51', '2026-07-09 17:04:51'),
(838, 3, 14, 3, 'created', 'diaries', 10, '[13]', '2026-07-09 13:06:31', '{\"source\":\"mobile\"}', '2026-07-09 17:06:44', '2026-07-09 17:06:44'),
(839, 3, 14, 3, 'created', 'sign', 368, '[2]', '2026-07-13 18:09:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-13 22:09:35', '2026-07-13 22:09:35'),
(840, 3, 14, 3, 'created', 'message', 52, '[2]', '2026-07-13 18:09:00', '{\"body\":\"yifrj,yhkygiyj\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-13 22:09:48', '2026-07-13 22:09:48'),
(841, 3, 14, 3, 'created', 'solid', 13, '[2]', '2026-07-13 18:09:00', '{\"type\":\"cereal\",\"menu_type\":null,\"reaction\":null,\"quantity\":null,\"unit\":\"piece(s)\",\"note\":\"Eliezer Marelus ate cereal\",\"extra_note\":null,\"start_time\":\"2026-07-13 18:09:00\",\"end_time\":\"2026-07-13 18:09:00\",\"_v\":1}', '2026-07-13 22:10:12', '2026-07-13 22:10:12'),
(842, 3, 14, 3, 'created', 'sign', 369, '[13]', '2026-07-13 18:10:00', '{\"sign_type\":\"sign_in\",\"note\":\"moishi marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-13 22:10:31', '2026-07-13 22:10:31');
INSERT INTO `staff_action_logs` (`id`, `nursery_id`, `user_id`, `room_id`, `action`, `entity_type`, `entity_id`, `child_ids`, `occurred_at`, `meta`, `created_at`, `updated_at`) VALUES
(843, 3, 14, 3, 'created', 'activity', 20, '[2,13]', '2026-07-13 18:09:00', '{\"type\":\"playing_in_the_sandbox\",\"note\":\"Eliezer Marelus, moishi marelus are playing in the sandbox\",\"extra_note\":null,\"start_time\":\"2026-07-13 18:09:00\",\"end_time\":\"2026-07-13 18:09:00\",\"_v\":1}', '2026-07-13 22:11:15', '2026-07-13 22:11:15'),
(844, 3, 14, 3, 'created', 'solid', 14, '[2]', '2026-07-13 18:10:00', '{\"type\":\"veggie\",\"menu_type\":null,\"reaction\":\"okay\",\"quantity\":null,\"unit\":null,\"note\":\"Eliezer Marelus ate veggies\",\"extra_note\":null,\"start_time\":\"2026-07-13 18:10:00\",\"end_time\":\"2026-07-13 18:10:00\",\"_v\":1}', '2026-07-13 22:11:59', '2026-07-13 22:11:59'),
(845, 3, 14, 3, 'created', 'incident_report', 6, '[13]', '2026-07-13 18:09:00', '{\"summary\":\"Note: fukhj\",\"title\":null,\"note\":\"fukhj\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-13 22:12:13', '2026-07-13 22:12:13'),
(846, 3, 14, 3, 'created', 'sign', 370, '[2]', '2026-07-14 17:47:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-14 21:48:00', '2026-07-14 21:48:00'),
(847, 3, 14, 3, 'created', 'sleep', 147, '[2]', '2026-07-14 17:48:00', '{\"note\":null,\"start_time\":\"2026-07-14 17:48:00\",\"end_time\":null,\"_v\":1}', '2026-07-14 21:48:16', '2026-07-14 21:48:16'),
(848, 3, 14, 3, 'created', 'sign', 371, '[2]', '2026-07-14 17:48:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-14 21:48:31', '2026-07-14 21:48:31'),
(849, 3, 14, 3, 'created', 'sign', 372, '[2]', '2026-07-14 17:48:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-07-14 21:49:08', '2026-07-14 21:49:08'),
(850, 3, 14, 3, 'created', 'sign', 373, '[2]', '2026-09-07 19:25:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-07 23:25:12', '2026-09-07 23:25:12'),
(851, 3, 14, 3, 'created', 'sign', 374, '[1]', '2026-09-07 19:52:00', '{\"sign_type\":\"sign_in\",\"note\":\"yossi khane: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-07 23:52:46', '2026-09-07 23:52:46'),
(852, 3, 14, 3, 'created', 'sign', 375, '[13]', '2026-09-10 15:07:00', '{\"sign_type\":\"sign_in\",\"note\":\"moishi marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-10 19:07:34', '2026-09-10 19:07:34'),
(853, 3, 14, 3, 'created', 'sign', 376, '[2]', '2026-09-10 15:07:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-10 19:07:49', '2026-09-10 19:07:49'),
(856, 3, 14, 3, 'created', 'sign', 378, '[2]', '2026-09-11 10:41:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-11 14:41:40', '2026-09-11 14:41:40'),
(857, 2, 12, 2, 'created', 'sign', 379, '[5]', '2026-09-16 08:32:00', '{\"sign_type\":\"sign_in\",\"note\":\"saif: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-16 12:32:51', '2026-09-16 12:32:51'),
(858, 3, 14, 3, 'created', 'sign', 380, '[1,2,4,13]', '2026-09-17 10:31:00', '{\"sign_type\":\"sign_in\",\"note\":\"Eliezer Marelus, moishi marelus, yanki chreiber...: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-17 14:31:50', '2026-09-17 14:31:50'),
(859, 3, 14, 3, 'created', 'sign', 381, '[2,4]', '2026-09-17 10:31:00', '{\"sign_type\":\"sign_out\",\"note\":\"Eliezer Marelus, yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-17 14:31:58', '2026-09-17 14:31:58'),
(860, 18, 35, 17, 'created', 'sign', 382, '[14]', '2026-09-17 14:41:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-17 18:41:36', '2026-09-17 18:41:36'),
(861, 3, 14, 3, 'created', 'sign', 383, '[4]', '2026-09-23 21:30:00', '{\"sign_type\":\"sign_in\",\"note\":\"yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 01:30:40', '2026-09-24 01:30:40'),
(862, 3, 14, 3, 'created', 'solid', 15, '[4]', '2026-09-23 21:30:00', '{\"type\":\"fruit\",\"menu_type\":null,\"reaction\":null,\"quantity\":null,\"unit\":null,\"note\":\"yanki chreiber ate fruits\",\"extra_note\":null,\"start_time\":\"2026-09-23 21:30:00\",\"end_time\":\"2026-09-23 21:30:00\",\"_v\":1}', '2026-09-24 01:30:53', '2026-09-24 01:30:53'),
(863, 3, 14, 3, 'created', 'sleep', 148, '[4]', '2026-09-23 21:30:00', '{\"note\":null,\"start_time\":\"2026-09-23 21:30:00\",\"end_time\":null,\"_v\":1}', '2026-09-24 01:30:59', '2026-09-24 01:30:59'),
(864, 3, 14, 3, 'updated', 'sleep', 148, '[4]', '2026-09-23 21:31:00', '{\"note\":null,\"start_time\":\"2026-09-23 21:30:00\",\"end_time\":\"2026-09-23 21:31:00\",\"_v\":1}', '2026-09-24 01:31:05', '2026-09-24 01:31:05'),
(865, 3, 14, 3, 'created', 'sleep', 149, '[4]', '2026-09-23 21:31:00', '{\"note\":null,\"start_time\":\"2026-09-23 21:31:00\",\"end_time\":null,\"_v\":1}', '2026-09-24 01:31:12', '2026-09-24 01:31:12'),
(866, 3, 14, 3, 'updated', 'sleep', 149, '[4]', '2026-09-23 21:31:00', '{\"note\":null,\"start_time\":\"2026-09-23 21:31:00\",\"end_time\":\"2026-09-23 21:31:00\",\"_v\":1}', '2026-09-24 01:31:32', '2026-09-24 01:31:32'),
(867, 3, 14, 3, 'created', 'incident_report', 7, '[4]', '2026-09-23 21:30:00', '{\"summary\":\"Note: lowdkwd\",\"title\":null,\"note\":\"lowdkwd\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 01:31:56', '2026-09-24 01:31:56'),
(868, 3, 14, 3, 'created', 'sign', 384, '[4]', '2026-09-23 21:32:00', '{\"sign_type\":\"sign_out\",\"note\":\"yanki chreiber: Sign Out\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 01:32:28', '2026-09-24 01:32:28'),
(869, 3, 14, 3, 'created', 'sign', 385, '[4]', '2026-09-23 21:42:00', '{\"sign_type\":\"sign_in\",\"note\":\"yanki chreiber: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 01:42:08', '2026-09-24 01:42:08'),
(870, 2, 12, 2, 'created', 'sign', 386, '[3]', '2026-09-24 10:15:00', '{\"sign_type\":\"sign_in\",\"note\":\"huzaifa a: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 14:15:52', '2026-09-24 14:15:52'),
(871, 2, 12, 2, 'created', 'incident_report', 8, '[3]', '2026-09-24 10:15:00', '{\"summary\":\"Title: sss | Note: as\",\"title\":\"sss\",\"note\":\"as\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 14:16:05', '2026-09-24 14:16:05'),
(872, 2, 12, 2, 'closed', 'incident_report', 8, '[3]', '2026-09-24 10:15:00', '{\"title\":\"sss\",\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 14:38:06', '2026-09-24 14:38:06'),
(873, 18, 35, 18, 'created', 'sign', 387, '[17,18,19]', '2026-09-24 12:00:00', '{\"sign_type\":\"sign_in\",\"note\":\"Esty Hertz, Esty Prushinowski, Mutty  Friedman: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 16:00:53', '2026-09-24 16:00:53'),
(874, 18, 35, 17, 'created', 'sign', 388, '[14]', '2026-09-24 12:00:00', '{\"sign_type\":\"sign_in\",\"note\":\"geli: Sign In\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 16:00:54', '2026-09-24 16:00:54'),
(875, 18, 35, 18, 'created', 'diaper', 20, '[18]', '2026-09-24 12:00:00', '{\"type\":\"bm\",\"quantity\":null,\"note\":\"Esty Hertz had a BM diaper\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-09-24 16:01:09', '2026-09-24 16:01:09'),
(876, 3, 14, 3, 'created', 'attendance', 389, '[2]', '2026-10-11 20:53:53', '{\"source\":\"mobile\"}', '2026-10-12 00:53:53', '2026-10-12 00:53:53'),
(877, 3, 14, 3, 'created', 'incident-reports', 9, '[2]', '2026-10-11 20:54:54', '{\"source\":\"mobile\"}', '2026-10-12 00:54:59', '2026-10-12 00:54:59'),
(878, 18, 35, 18, 'created', 'attendance', 390, '[17,18,19]', '2026-10-12 12:00:20', '{\"source\":\"mobile\"}', '2026-10-12 16:00:20', '2026-10-12 16:00:20'),
(879, 18, 35, 18, 'created', 'baths', 3, '[17]', '2026-10-12 12:05:59', '{\"source\":\"mobile\"}', '2026-10-12 16:06:09', '2026-10-12 16:06:09'),
(880, 18, 35, 18, 'created', 'observations', 12, '[18]', '2026-10-12 12:06:33', '{\"source\":\"mobile\"}', '2026-10-12 16:06:42', '2026-10-12 16:06:42'),
(881, 2, 12, 2, 'created', 'sign', 391, '[3]', '2026-10-13 12:50:00', '{\"sign_type\":\"sign_in\",\"note\":null,\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-10-13 07:50:40', '2026-10-13 07:50:40'),
(882, 2, 12, NULL, 'created', 'message', 53, '[3]', '2026-10-13 15:00:00', '{\"body\":\"Jfuf\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-10-13 10:00:55', '2026-10-13 10:00:55'),
(883, 2, 12, 2, 'created', 'sign', 392, '[3]', '2026-10-14 10:38:00', '{\"sign_type\":\"sign_in\",\"note\":null,\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-10-14 05:38:53', '2026-10-14 05:38:53'),
(884, 2, 12, 2, 'created', 'sign', 393, '[3]', '2026-10-14 10:38:00', '{\"sign_type\":\"sign_in\",\"note\":\"Hjh\",\"extra_note\":null,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-10-14 05:39:07', '2026-10-14 05:39:07'),
(885, 2, 12, NULL, 'created', 'message', 54, '[3]', '2026-10-14 12:33:00', '{\"body\":\"Hh\",\"staff_only\":false,\"start_time\":null,\"end_time\":null,\"_v\":1}', '2026-10-14 07:33:39', '2026-10-14 07:33:39');

-- --------------------------------------------------------

--
-- Table structure for table `staff_attendance_sessions`
--

DROP TABLE IF EXISTS `staff_attendance_sessions`;
CREATE TABLE IF NOT EXISTS `staff_attendance_sessions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `staff_user_id` bigint UNSIGNED NOT NULL,
  `recorded_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `session_date` date NOT NULL,
  `period` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sequence` int UNSIGNED NOT NULL DEFAULT '1',
  `checked_in_at` datetime DEFAULT NULL,
  `checked_out_at` datetime DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_attendance_unique_staff_day_period_seq` (`staff_user_id`,`session_date`,`period`,`sequence`),
  KEY `staff_attendance_sessions_nursery_id_session_date_period_index` (`nursery_id`,`session_date`,`period`),
  KEY `staff_attendance_staff_user_fk_idx` (`staff_user_id`),
  KEY `staff_attendance_sessions_recorded_by_user_id_foreign` (`recorded_by_user_id`),
  KEY `staff_attendance_sessions_room_id_foreign` (`room_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_attendance_sessions`
--

INSERT INTO `staff_attendance_sessions` (`id`, `nursery_id`, `room_id`, `staff_user_id`, `recorded_by_user_id`, `session_date`, `period`, `sequence`, `checked_in_at`, `checked_out_at`, `note`, `created_at`, `updated_at`) VALUES
(1, 18, 17, 38, 35, '2026-07-06', 'am', 1, '2026-07-06 17:51:16', NULL, NULL, '2026-07-06 17:51:16', '2026-07-06 17:51:16'),
(2, 18, 17, 38, 35, '2026-10-08', 'am', 1, '2026-10-08 18:45:17', NULL, NULL, '2026-10-08 18:45:17', '2026-10-08 18:45:17');

-- --------------------------------------------------------

--
-- Table structure for table `staff_contracts`
--

DROP TABLE IF EXISTS `staff_contracts`;
CREATE TABLE IF NOT EXISTS `staff_contracts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `staff_id` bigint UNSIGNED NOT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `employee_address` text COLLATE utf8mb4_unicode_ci,
  `mobile_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `national_insurance_number` text COLLATE utf8mb4_unicode_ci,
  `dbs_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employment_start_date` date DEFAULT NULL,
  `job_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `working_hours` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `total_hours_per_week` decimal(8,2) DEFAULT NULL,
  `payment_per_hour` decimal(10,2) DEFAULT NULL,
  `weekly_total` decimal(10,2) DEFAULT NULL,
  `monthly_wage` decimal(10,2) DEFAULT NULL,
  `bank_account_holder` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_address` text COLLATE utf8mb4_unicode_ci,
  `bank_account_number` text COLLATE utf8mb4_unicode_ci,
  `bank_sort_code` text COLLATE utf8mb4_unicode_ci,
  `payment_consent` tinyint(1) NOT NULL DEFAULT '0',
  `holiday_terms_accepted` tinyint(1) NOT NULL DEFAULT '0',
  `key_worker_terms_accepted` tinyint(1) NOT NULL DEFAULT '0',
  `own_child_clause_applies` tinyint(1) NOT NULL DEFAULT '0',
  `custom_terms` text COLLATE utf8mb4_unicode_ci,
  `employee_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employee_signed_on` date DEFAULT NULL,
  `employer_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employer_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `employer_signed_on` date DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_contracts_staff_id_unique` (`staff_id`),
  KEY `staff_contracts_created_by_foreign` (`created_by`),
  KEY `staff_contracts_nursery_id_status_index` (`nursery_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_documents`
--

DROP TABLE IF EXISTS `staff_documents`;
CREATE TABLE IF NOT EXISTS `staff_documents` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `staff_id` bigint UNSIGNED NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_date` date DEFAULT NULL,
  `expires_at` date DEFAULT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_documents_staff_id_foreign` (`staff_id`),
  KEY `staff_documents_nursery_id_category_index` (`nursery_id`,`category`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_documents`
--

INSERT INTO `staff_documents` (`id`, `nursery_id`, `staff_id`, `category`, `title`, `document_date`, `expires_at`, `file_path`, `original_name`, `mime_type`, `created_at`, `updated_at`) VALUES
(1, 18, 38, 'dbs', 'dbs', NULL, NULL, 'uploads/staff-documents/18/38/e5605e52-b587-439a-91bb-5dc15affbd0b.jpg', 'IMG_6606.JPG', 'image/jpeg', '2026-09-09 18:50:27', '2026-09-09 18:50:27'),
(2, 18, 38, 'dbs', 'certificate', NULL, NULL, 'uploads/staff-documents/18/38/8147a2f1-f6b8-4e5c-aeed-4bc564efa798.pdf', 'esty-hertz-profile-form (1).pdf', 'application/pdf', '2026-09-24 16:14:43', '2026-09-24 16:14:43');

-- --------------------------------------------------------

--
-- Table structure for table `staff_invitations`
--

DROP TABLE IF EXISTS `staff_invitations`;
CREATE TABLE IF NOT EXISTS `staff_invitations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `invited_by` bigint UNSIGNED NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rooms` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `accepted_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_invitations_token_unique` (`token`),
  KEY `staff_invitations_nursery_id_foreign` (`nursery_id`),
  KEY `staff_invitations_invited_by_foreign` (`invited_by`)
) ;

--
-- Dumping data for table `staff_invitations`
--

INSERT INTO `staff_invitations` (`id`, `nursery_id`, `invited_by`, `email`, `token`, `rooms`, `accepted_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 2, 12, 'wetrioblog@gmail.com', 'd27daa107852fbd2fb671e36bb345b8181961be089058611715470f5e2faac67', '[2]', '2026-03-20 14:50:08', '2026-03-27 14:49:14', '2026-03-20 14:49:14', '2026-03-20 14:50:08'),
(9, 18, 35, 'chumischwartz25@gmail.com', '79305f18c62ea8453050b39b5859b98583d9ea7620f3142831659b4f115d0be0', '[17]', '2026-05-20 17:17:48', '2026-05-27 17:17:18', '2026-05-20 17:17:18', '2026-05-20 17:17:48'),
(13, 18, 35, 'littlestars1490@gmail.com', '8b770d58da6af7a0579b6a03d1695837beb1caf099460b786a4b56baa40bc2c9', '[18]', '2026-05-26 16:59:13', '2026-06-02 16:03:34', '2026-05-26 16:03:34', '2026-05-26 16:59:13'),
(14, 18, 35, 'miriamheimlich18@gmail.com', '960a942f65281f94b85e82e0348ff1432743e5fbe533b35ffd22efe096bb8fbd', '[17,18]', '2026-06-03 18:42:22', '2026-06-10 16:55:06', '2026-06-03 16:55:06', '2026-06-03 18:42:22');

-- --------------------------------------------------------

--
-- Table structure for table `staff_references`
--

DROP TABLE IF EXISTS `staff_references`;
CREATE TABLE IF NOT EXISTS `staff_references` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `staff_id` bigint UNSIGNED NOT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `reference_number` tinyint UNSIGNED NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `candidate_position` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referee_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referee_job_organisation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `relationship_to_candidate` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referee_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referee_phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `known_duration` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reliability_attendance` text COLLATE utf8mb4_unicode_ci,
  `professionalism_attitude` text COLLATE utf8mb4_unicode_ci,
  `children_colleagues` text COLLATE utf8mb4_unicode_ci,
  `suitability_role` text COLLATE utf8mb4_unicode_ci,
  `safeguarding_concern` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `safeguarding_details` text COLLATE utf8mb4_unicode_ci,
  `recommendation` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referee_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referee_signed_on` date DEFAULT NULL,
  `received` tinyint(1) NOT NULL DEFAULT '0',
  `checked_by` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checked_on` date DEFAULT NULL,
  `outcome` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `office_notes` text COLLATE utf8mb4_unicode_ci,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_references_staff_id_reference_number_unique` (`staff_id`,`reference_number`),
  KEY `staff_references_created_by_foreign` (`created_by`),
  KEY `staff_references_nursery_id_status_index` (`nursery_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teethings`
--

DROP TABLE IF EXISTS `teethings`;
CREATE TABLE IF NOT EXISTS `teethings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `tooth_key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tooth_label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `erupted` tinyint(1) NOT NULL DEFAULT '0',
  `lost` tinyint(1) NOT NULL DEFAULT '0',
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teethings_nursery_id_foreign` (`nursery_id`),
  KEY `teethings_room_id_foreign` (`room_id`),
  KEY `teethings_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `teethings`
--

INSERT INTO `teethings` (`id`, `nursery_id`, `room_id`, `user_id`, `tooth_key`, `tooth_label`, `recorded_at`, `erupted`, `lost`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(4, 18, 17, 35, 'upper_right_central_incisor', 'Upper Central Incisor (Right)', '2026-06-07 02:14:00', 1, 1, NULL, '[]', '2026-06-07 06:16:35', '2026-06-07 06:16:35'),
(5, 23, 19, 45, 'upper_right_lateral_incisor', 'Upper Lateral Incisor (Right)', '2026-06-17 01:11:00', 1, 0, NULL, '[]', '2026-06-17 05:11:58', '2026-06-17 05:11:58');

-- --------------------------------------------------------

--
-- Table structure for table `teething_child`
--

DROP TABLE IF EXISTS `teething_child`;
CREATE TABLE IF NOT EXISTS `teething_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `teething_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teething_child_teething_id_child_id_unique` (`teething_id`,`child_id`),
  KEY `teething_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teething_child`
--

INSERT INTO `teething_child` (`id`, `teething_id`, `child_id`, `created_at`, `updated_at`) VALUES
(4, 4, 14, NULL, NULL),
(5, 5, 20, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `temperatures`
--

DROP TABLE IF EXISTS `temperatures`;
CREATE TABLE IF NOT EXISTS `temperatures` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `value` decimal(5,1) DEFAULT NULL,
  `unit` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `staff_only` tinyint(1) NOT NULL DEFAULT '0',
  `private_notes` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `temperatures_nursery_id_foreign` (`nursery_id`),
  KEY `temperatures_room_id_foreign` (`room_id`),
  KEY `temperatures_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `temperatures`
--

INSERT INTO `temperatures` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `value`, `unit`, `note`, `extra_note`, `staff_only`, `private_notes`, `image_paths`, `created_at`, `updated_at`) VALUES
(2, 18, 17, 35, '2026-06-07 02:14:00', 38.3, 'c', 'Temperature: 38.3 C', NULL, 0, 'Had temo', '[]', '2026-06-07 06:15:53', '2026-06-07 06:15:53');

-- --------------------------------------------------------

--
-- Table structure for table `temperature_child`
--

DROP TABLE IF EXISTS `temperature_child`;
CREATE TABLE IF NOT EXISTS `temperature_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `temperature_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `temperature_child_temperature_id_child_id_unique` (`temperature_id`,`child_id`),
  KEY `temperature_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `temperature_child`
--

INSERT INTO `temperature_child` (`id`, `temperature_id`, `child_id`, `created_at`, `updated_at`) VALUES
(2, 2, 14, '2026-06-07 06:15:53', '2026-06-07 06:15:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED DEFAULT NULL,
  `payment_link_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'nursery',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dbs_expiry_date` date DEFAULT NULL,
  `training_certificate_expiry_date` date DEFAULT NULL,
  `staff_profile_details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_nursery_id_foreign` (`nursery_id`),
  KEY `users_payment_link_id_foreign` (`payment_link_id`)
) ENGINE=InnoDB AUTO_INCREMENT=710 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nursery_id`, `payment_link_id`, `name`, `email`, `email_verified_at`, `password`, `role`, `remember_token`, `profile_image_path`, `dbs_expiry_date`, `training_certificate_expiry_date`, `staff_profile_details`, `created_at`, `updated_at`) VALUES
(1, NULL, NULL, 'Super Admin', 'superadmin@gmail.com', '2026-03-11 06:17:31', '$2y$10$zJR0xgf65ELn9HxLX/SX9Oib0publpzlcQ2eP76FWA2EGtmkzbBd6', 'super_admin', 'Gwraj7N0idALsYVt9iihOf0BL7dbP17KFcYmepIVtmMNamgO54gWzqhQPbEu', NULL, NULL, NULL, NULL, '2026-03-11 06:17:31', '2026-04-13 15:36:55'),
(11, 1, NULL, 'Abdul', 'affankhalid222@gmail.com', '2026-03-20 14:43:37', '$2y$10$kmZJQ.34IZUJ4JJhyh5Tc.Mx/tBMgI/iGQy4C1sslsffLxe5fnrae', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-03-20 14:43:11', '2026-03-20 14:44:17'),
(12, 2, NULL, 'huzaifa', 'huzaifaahmed34@gmail.com', '2026-03-20 14:48:28', '$2y$10$Wq4IfZQcpt.Ixtz/gFz2GuTcKdnwE2XlbxoOcVSBfeZTR0a5yQ.U.', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-03-20 14:48:13', '2026-09-24 12:36:13'),
(13, 2, NULL, 'sami', 'wetrioblog@gmail.com', '2026-03-20 14:50:31', '$2y$10$2HKAW307NUAOn6.4q.upYOC71k/PQ1EKfEgcPI5Dn8pd3AJLtnPNu', 'staff', NULL, NULL, NULL, NULL, NULL, '2026-03-20 14:50:08', '2026-03-20 14:50:31'),
(14, 3, NULL, 'Eliezer Marelus', 'ezmarelus@gmail.com', '2026-03-20 15:03:13', '$2y$10$Spr1tjzzntPqVl0b5klIxuZ4h.DvUaewqAurKdS0IRVKOhsOg67tG', 'nursery', 'mycpnivK0Dy1vr4ikvAwUnaqkjW8lgsLLoGsNT331umsrqHd0CEdfOHC6v00', 'uploads/user-avatars/avatar_6a02194aaf9b41.41567365.jpg', NULL, NULL, NULL, '2026-03-20 15:02:20', '2026-05-11 23:00:42'),
(15, 4, NULL, 'asdq', 'huzaifa.fiverr.ahmed@gmail.com', '2026-04-10 15:22:17', '$2y$10$FUUeriNb1wX6HUbFBFOlZOuVOpj5qaNsZAsJOTKaBn9P50HfEC6vW', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-04-10 15:21:49', '2026-04-10 15:22:41'),
(17, 5, NULL, 'lezermarel', 'lezermarelus@gmail.com', '2026-04-10 15:41:24', '$2y$10$3ZoxVaY7mRvdfaBnAveaHeeyoOBeSgNZ7PMpri.Qri12d1kmidZKO', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-04-10 15:34:04', '2026-04-10 15:42:02'),
(20, NULL, NULL, 'Test Testing', 'test@testing.com', NULL, '$2y$10$wwYj4MBehPVpGERkddDVdexw9imOVDabV09Dgwiyr2/zY17BOQnK2', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-04-17 02:31:34', '2026-04-17 02:31:34'),
(23, NULL, NULL, 'The playroom', 'theplayroomn15@gmail.com', NULL, '$2y$10$Lsa0vquELicQ9PY7dspbAuIO0yYKgVExgVAOsMkZpR8v.y4T.AhMW', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-04-17 19:57:38', '2026-04-17 19:57:38'),
(26, NULL, NULL, 'Janiel', 'qualitystudies.org@gmail.com', '2026-04-26 18:40:18', '$2y$10$BcLk4v2yBAmK3bx2oL9W2O3m86sqPfRgPGmqBDX8VasldtbrOeLKa', 'staff', NULL, NULL, NULL, NULL, NULL, '2026-04-26 18:38:15', '2026-04-26 18:40:18'),
(32, 15, NULL, 'test test', 'my.user.web.mail.999@gmail.com', '2026-05-09 14:25:01', '$2y$10$OB.h2XSmrzNaIvG5QGCeSuNP3xfpJ4ck6vrzYszVaHCQRZDdSdE/m', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-05-09 14:24:29', '2026-05-09 14:25:10'),
(34, 17, NULL, 'Husnain Rasheed', 'husnainrasheed788@gmail.com', '2026-05-11 15:12:43', '$2y$10$Vby0e21R.NIeR8fpAWp/kORgVjSa83xb.7QpP85mexnRXtAT9b.kS', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-05-11 15:10:20', '2026-05-11 15:13:02'),
(35, 18, NULL, 'chumi scheiner', 'c.scheiner9403@gmail.com', '2026-05-12 15:30:18', '$2y$10$TYOoB5TJJKU7NUb3Kla6yeEUfXJSWQIRE2AHcCoBHX8nu286RERKS', 'nursery', 'JfDCbVXJt6fNAmAcMmogCEYhHnfQVynfFA8B88S1I5t7AGWGXVXQ8jsozQmq', NULL, NULL, NULL, NULL, '2026-05-12 15:29:58', '2026-05-12 15:35:13'),
(38, 18, NULL, 'chumi', 'chumischwartz25@gmail.com', '2026-05-20 17:18:36', '$2y$10$6pv1N4GEDBl1.1IyqFrzHu1uAIcqhbvmE.r1DtPxkC2P9DeEXZA2i', 'staff', NULL, NULL, NULL, NULL, NULL, '2026-05-20 17:17:48', '2026-05-20 17:18:36'),
(39, NULL, NULL, 'Duvid S Israel', 'shulemisreal@gmail.com', NULL, '$2y$10$tWm1V1HoZ0qTSL2cr0A0G.Qr5FvJEZA9V0znqgUcNSb6s9weqPtVq', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-05-26 00:33:20', '2026-05-26 00:33:20'),
(40, 18, NULL, 'H Neuschloss', 'littlestars1490@gmail.com', '2026-05-26 16:59:46', '$2y$10$eQj/kYIrSmVuQtf3TkrCVOCMvAlqYGWxizyJFuDp.7cMFkhXKVd6O', 'staff', NULL, NULL, NULL, NULL, NULL, '2026-05-26 16:59:13', '2026-05-26 16:59:46'),
(41, 18, NULL, 'Miriam', 'miriamheimlich18@gmail.com', '2026-06-03 22:13:49', '$2y$10$Ve6QVDZlXVx1RMv2Zn0K4OSCHC2TXj3a7yytrBriF.gj3eJHqgsqq', 'staff', 'vkG20nSnJyZjrdGpfQ1gF00VAp1SshZzzwmzklO0iUhSRm5kKLZYIL1CrIXf', NULL, NULL, NULL, NULL, '2026-06-03 18:42:22', '2026-06-03 22:13:49'),
(42, 20, NULL, 'esther niederman', 'estnider@gmail.com', '2026-06-04 13:59:19', '$2y$10$SPjiMdEDxY2sWLAL4e90Ve6cIAaOLM.37l9Veu0LrTt63i.JtPgQ6', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-06-04 13:59:03', '2026-06-04 14:09:48'),
(43, 21, NULL, 'TEST', '1565city@gmail.com', '2026-06-07 14:35:12', '$2y$10$l6xsZ3a7LBixHO/f.4ZXBe07F/yHS5/6SlU6xoH3XPy.hcKUnMK7S', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-06-07 14:33:12', '2026-06-07 14:37:28'),
(44, 22, NULL, 'ezmarel', 'officebobov@gmail.com', '2026-06-16 14:50:45', '$2y$10$PGoCe5GBDWDQuLDsLY2QEOqNeJVgAKmD60LTtu4TnfTeLkq3Wuce2', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-06-16 14:50:15', '2026-06-16 14:51:09'),
(45, 23, NULL, 'chaim silbiger', 'nychakas@gmail.com', '2026-06-17 05:05:58', '$2y$10$BLru9B3ciBj35Z57JI0fcuFCFvdDZGmP.TDasicq0TSWhHO8uTs9S', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-06-17 05:05:42', '2026-06-17 05:09:15'),
(46, NULL, NULL, 'Hinda Neuschloss', 'embosswithclass@gmail.com', NULL, '$2y$10$NMQK/xQLPFMI9UOxN7jU2eEAHetd6UcaqizpqJxOAC1xHYWxyRCPy', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-07-13 16:00:02', '2026-07-13 16:00:02'),
(47, NULL, NULL, 'Hinda Neuschloss', 'hneuschloss@gmail.com', NULL, '$2y$10$1pWR56l3ugelaS7FWBKNt.mwC5mmaNDjVK88OQlUCcg6A1uwnCom6', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-07-13 16:00:31', '2026-07-13 16:00:31'),
(48, NULL, NULL, 'Hinda Neuschloss', 'zl07312055283@gmail.com', NULL, '$2y$10$PB6gL4Wrg.WKQpy8DC8Bee7UcpxjqeH4vhIUVNdPol4kaRTqRv6Au', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-07-13 16:01:21', '2026-07-13 16:01:21'),
(49, NULL, NULL, 'Sunny Tots Nursery', 'sunnytotsoffice@gmail.com', NULL, '$2y$10$GhG6XKjGRnuabP0kWZQ3weysdqTvkVVTlvzYilIjgcD4/aq5DfnR.', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-07-16 02:15:06', '2026-07-16 02:15:06'),
(50, NULL, NULL, 'Sunny Tots Nursery', 'sunnytotsnursery@gmail.com', NULL, '$2y$10$RfESRXekf6wiIcK8K/g/9.p1EDN6Iyd4FJ/vZpOlp/rGJe0LELOAK', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-07-16 02:15:46', '2026-07-16 02:15:46'),
(51, NULL, NULL, 'Perela spring', 'chaimsprung29@gmail.com', NULL, '$2y$10$1RR5mOBa2GZ4SDMoFfBnWOzNDnY8n0YZfuI/eM9fCC4eoYCshnpEK', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-07-20 16:13:09', '2026-07-20 16:13:09'),
(52, NULL, NULL, 'emily holness', 'emily180598paige@gmail.com', NULL, '$2y$10$RAuU6NX85E.y5nNvfeI5duWNtqUFc.klsm2kaWD.LZRoB9KXibxrK', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-09-18 16:43:26', '2026-09-18 16:43:26'),
(55, NULL, NULL, 'Maxine Taylor', 'm.taylor170474@ntlworld.com', NULL, '$2y$10$L88GiOXRpyObivGsvMNbne/YusSUXlF8pjWxZ5EasvJzf.DJZocF6', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-09-23 17:43:17', '2026-09-23 17:43:17'),
(56, NULL, NULL, 'jankel', 'a07805154729@gmail.com', NULL, '$2y$10$ybg3FwOgO4J0C0v2VGuOvO99oLZr9IfLjbcmtbBq1YExotS3lkTGO', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-09-23 17:45:39', '2026-09-23 17:45:39'),
(57, NULL, NULL, 'jankel', 'chaimsheltorha1@gmail.com', NULL, '$2y$10$9DPJI90cCSMHXQyG8kgBA.aTLNgWAnkY9pGgRBBPOOG6.Vaeww3ge', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-09-23 17:46:33', '2026-09-23 17:46:33'),
(58, NULL, NULL, 'hanbd', 'mordkupczyklondon@gmail.com', NULL, '$2y$10$caXfftqux5jRk0vZx3qfXO2VqoiAXWU0rI2VJbs2y2vmEtYP/AiM6', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-09-23 17:49:32', '2026-09-23 17:49:32'),
(59, NULL, NULL, 'maxine', 'snsdaycare@yahoo.com', NULL, '$2y$10$OAWJV8..c6DvGhG82TarbOmV3hauOQNzFx9omAuESF9FdZRypvWlq', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-09-23 18:08:49', '2026-09-23 18:08:49'),
(61, NULL, NULL, 'test test', 'husnainrasheed888@gmail.com', '2026-09-24 14:40:02', '$2y$10$BDACIwyY4ojv8PJ3spaTH.BjjHfN3ahAEyj0JJ/IY1QCgK80NYmLi', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-09-24 14:39:39', '2026-09-24 14:40:02'),
(62, 18, NULL, 'shani', 'chumischeiner@gmail.com', '2026-09-24 16:11:01', '$2y$10$KmWMy5HBckX8/9t4kh/ExuLEIiXwTkZAeQKxTKsqPju8CZLTAUGtK', 'staff', NULL, NULL, NULL, NULL, '{\"phone\":\"07847739403\",\"job_title\":\"keyworker\",\"start_date\":null}', '2026-09-24 16:11:01', '2026-09-24 16:11:01'),
(64, NULL, NULL, 'malka lipschitz', 'yankifried@gmail.com', '2026-10-06 16:29:51', '$2y$10$pNoUPZzJh.VzhFRFQNKbfeUHGHbYtRmdmgBytkogAd8j3aV2NZUyi', 'nursery', NULL, NULL, NULL, NULL, NULL, '2026-10-06 16:28:46', '2026-10-06 16:29:51');

-- --------------------------------------------------------

--
-- Table structure for table `vaccines`
--

DROP TABLE IF EXISTS `vaccines`;
CREATE TABLE IF NOT EXISTS `vaccines` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `vaccine` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reaction` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vaccines_nursery_id_foreign` (`nursery_id`),
  KEY `vaccines_room_id_foreign` (`room_id`),
  KEY `vaccines_user_id_foreign` (`user_id`)
) ;

--
-- Dumping data for table `vaccines`
--

INSERT INTO `vaccines` (`id`, `nursery_id`, `room_id`, `user_id`, `recorded_at`, `vaccine`, `reaction`, `note`, `extra_note`, `image_paths`, `created_at`, `updated_at`) VALUES
(4, 18, 18, 35, '2026-06-07 02:14:00', 'Hib', 'smile', NULL, NULL, '[]', '2026-06-07 06:18:56', '2026-06-07 06:18:56');

-- --------------------------------------------------------

--
-- Table structure for table `vaccine_child`
--

DROP TABLE IF EXISTS `vaccine_child`;
CREATE TABLE IF NOT EXISTS `vaccine_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `vaccine_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vaccine_child_vaccine_id_child_id_unique` (`vaccine_id`,`child_id`),
  KEY `vaccine_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vaccine_child`
--

INSERT INTO `vaccine_child` (`id`, `vaccine_id`, `child_id`, `created_at`, `updated_at`) VALUES
(4, 4, 19, '2026-06-07 06:18:56', '2026-06-07 06:18:56');

-- --------------------------------------------------------

--
-- Table structure for table `weekly_plans`
--

DROP TABLE IF EXISTS `weekly_plans`;
CREATE TABLE IF NOT EXISTS `weekly_plans` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `week_start_date` date NOT NULL,
  `share_token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wp_nursery_week_uniq` (`nursery_id`,`week_start_date`),
  UNIQUE KEY `wp_share_token_uniq` (`share_token`),
  KEY `wp_nursery_week_idx` (`nursery_id`,`week_start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `weekly_plans`
--

INSERT INTO `weekly_plans` (`id`, `nursery_id`, `week_start_date`, `share_token`, `created_at`, `updated_at`) VALUES
(1, 2, '2026-03-23', '7GbUvtoI6YIncff2lqqPiaYy0KzuutSVObJBeCqCBovbhcrr', '2026-03-27 12:03:50', '2026-03-27 12:05:04'),
(2, 2, '2026-03-02', NULL, '2026-03-27 12:05:36', '2026-03-27 12:05:36'),
(3, 3, '2026-03-23', NULL, '2026-03-27 16:40:13', '2026-03-27 16:40:13'),
(4, 2, '2026-03-30', NULL, '2026-03-30 12:26:17', '2026-03-30 12:26:17'),
(5, 3, '2026-03-30', NULL, '2026-03-31 04:25:02', '2026-03-31 04:25:02'),
(6, 2, '2026-03-16', NULL, '2026-03-31 12:00:48', '2026-03-31 12:00:48'),
(7, 4, '2026-04-06', NULL, '2026-04-10 15:23:16', '2026-04-10 15:23:16'),
(8, 3, '2026-04-13', NULL, '2026-04-13 16:22:32', '2026-04-13 16:22:32'),
(9, 3, '2026-04-20', NULL, '2026-04-20 19:08:05', '2026-04-20 19:08:05'),
(10, 2, '2026-04-20', NULL, '2026-04-21 17:11:27', '2026-04-21 17:11:27'),
(13, 3, '2026-04-27', NULL, '2026-05-01 14:46:58', '2026-05-01 14:46:58'),
(14, 3, '2026-05-04', NULL, '2026-05-06 16:11:00', '2026-05-06 16:11:00'),
(15, 18, '2026-05-11', NULL, '2026-05-12 15:40:27', '2026-05-12 15:40:27'),
(16, 3, '2026-05-11', NULL, '2026-05-12 16:21:33', '2026-05-12 16:21:33'),
(17, 18, '2026-05-18', NULL, '2026-05-20 00:06:47', '2026-05-20 00:06:47'),
(18, 18, '2026-05-25', 'aowVWHFPgWIIkXtwDsGZ0OtEzLYi3CZb90xK1t1fvnKuD66S', '2026-05-26 16:04:34', '2026-05-26 16:05:45'),
(19, 3, '2026-05-25', NULL, '2026-05-27 17:32:41', '2026-05-27 17:32:41'),
(20, 18, '2026-06-01', 'i1fp3rKLUd4ZnZ9Tm3d8q1jdjm6wj8HtmYYetoiYl9sbZJ8f', '2026-06-03 16:53:50', '2026-06-07 06:08:07'),
(21, 20, '2026-06-01', NULL, '2026-06-04 14:10:04', '2026-06-04 14:10:04'),
(22, 18, '2026-06-08', 'LOLRix6DkYPr3MKNAtN5FEZ2fBRh4cFJZV3LeEufhQ0845Vk', '2026-06-07 06:00:45', '2026-06-07 06:32:01'),
(23, 21, '2026-06-01', NULL, '2026-06-07 14:38:04', '2026-06-07 14:38:04'),
(24, 3, '2026-06-01', NULL, '2026-06-07 18:21:27', '2026-06-07 18:21:27'),
(25, 18, '2026-06-15', NULL, '2026-06-09 18:27:14', '2026-06-09 18:27:14'),
(26, 3, '2026-06-15', NULL, '2026-06-15 02:56:45', '2026-06-15 02:56:45'),
(27, 3, '2026-06-22', NULL, '2026-06-22 15:16:16', '2026-06-22 15:16:16'),
(28, 18, '2026-06-22', NULL, '2026-06-22 17:32:39', '2026-06-22 17:32:39'),
(29, 2, '2026-06-29', NULL, '2026-07-02 12:00:40', '2026-07-02 12:00:40'),
(30, 3, '2026-06-29', NULL, '2026-07-03 01:05:24', '2026-07-03 01:05:24'),
(31, 18, '2026-07-06', NULL, '2026-07-06 17:52:12', '2026-07-06 17:52:12'),
(32, 18, '2026-07-13', NULL, '2026-07-13 16:15:52', '2026-07-13 16:15:52'),
(33, 18, '2026-07-20', NULL, '2026-07-20 15:08:38', '2026-07-20 15:08:38'),
(34, 18, '2026-09-07', NULL, '2026-09-08 18:54:59', '2026-09-08 18:54:59'),
(35, 2, '2026-09-21', NULL, '2026-09-23 04:11:28', '2026-09-23 04:11:28'),
(36, 18, '2026-09-21', NULL, '2026-09-24 16:17:28', '2026-09-24 16:17:28'),
(37, 18, '2026-10-12', NULL, '2026-10-12 16:05:05', '2026-10-12 16:05:05');

-- --------------------------------------------------------

--
-- Table structure for table `weekly_plan_categories`
--

DROP TABLE IF EXISTS `weekly_plan_categories`;
CREATE TABLE IF NOT EXISTS `weekly_plan_categories` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `weekly_plan_id` bigint UNSIGNED DEFAULT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wpc_plan_title_uniq` (`weekly_plan_id`,`title`),
  KEY `wpc_nursery_sort_idx` (`nursery_id`,`sort_order`),
  KEY `wpc_plan_sort_idx` (`weekly_plan_id`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=176 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `weekly_plan_categories`
--

INSERT INTO `weekly_plan_categories` (`id`, `nursery_id`, `weekly_plan_id`, `title`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 2, 4, 'vStories and Rhymes 1231', 0, 1, '2026-03-27 12:03:50', '2026-03-30 12:26:37'),
(2, 2, 4, 'Movement', 1, 1, '2026-03-27 12:03:50', '2026-03-27 12:03:50'),
(3, 2, 4, 'Messy Play', 2, 1, '2026-03-27 12:03:50', '2026-03-27 12:03:50'),
(4, 2, 4, 'Sensory Play', 3, 1, '2026-03-27 12:03:50', '2026-03-27 12:03:50'),
(5, 2, 4, 'Outdoor/Nature', 4, 1, '2026-03-27 12:03:50', '2026-03-27 12:03:50'),
(6, 3, 5, 'Stories and Rhymes', 0, 1, '2026-03-27 16:40:13', '2026-03-27 16:40:13'),
(7, 3, 5, 'Movement', 1, 1, '2026-03-27 16:40:13', '2026-03-27 16:40:13'),
(8, 3, 5, 'Messy Play', 2, 1, '2026-03-27 16:40:13', '2026-03-27 16:40:13'),
(9, 3, 5, 'Sensory Play', 3, 1, '2026-03-27 16:40:13', '2026-03-27 16:40:13'),
(10, 3, 5, 'Outdoor/Nature', 4, 1, '2026-03-27 16:40:13', '2026-03-27 16:40:13'),
(11, 2, 4, 'Hh', 5, 1, '2026-03-31 11:23:08', '2026-03-31 11:23:08'),
(12, 2, 1, 'Heading 1', 0, 1, '2026-03-31 11:23:15', '2026-03-31 11:23:15'),
(13, 2, 1, 'Heading 2', 1, 1, '2026-03-31 11:23:15', '2026-03-31 11:23:15'),
(14, 2, 1, 'Heading 3', 2, 1, '2026-03-31 11:23:15', '2026-03-31 11:23:15'),
(15, 2, 1, 'Heading 4', 3, 1, '2026-03-31 11:23:15', '2026-03-31 11:23:15'),
(16, 2, 1, 'Heading 5', 4, 1, '2026-03-31 11:23:15', '2026-03-31 11:23:15'),
(17, 2, 4, 'Tt', 6, 1, '2026-03-31 11:23:55', '2026-03-31 11:23:55'),
(18, 2, 6, 'Heading 1', 0, 1, '2026-03-31 12:00:48', '2026-03-31 12:00:48'),
(19, 2, 6, 'Heading 2', 1, 1, '2026-03-31 12:00:48', '2026-03-31 12:00:48'),
(20, 2, 6, 'Heading 3', 2, 1, '2026-03-31 12:00:48', '2026-03-31 12:00:48'),
(21, 2, 6, 'Heading 4', 3, 1, '2026-03-31 12:00:48', '2026-03-31 12:00:48'),
(22, 2, 6, 'Heading 5', 4, 1, '2026-03-31 12:00:48', '2026-03-31 12:00:48'),
(23, 4, 7, 'Heading 1', 0, 1, '2026-04-10 15:23:16', '2026-04-10 15:23:16'),
(24, 4, 7, 'Heading 2', 1, 1, '2026-04-10 15:23:16', '2026-04-10 15:23:16'),
(25, 4, 7, 'Heading 3', 2, 1, '2026-04-10 15:23:16', '2026-04-10 15:23:16'),
(26, 4, 7, 'Heading 4', 3, 1, '2026-04-10 15:23:16', '2026-04-10 15:23:16'),
(27, 4, 7, 'Heading 5', 4, 1, '2026-04-10 15:23:16', '2026-04-10 15:23:16'),
(28, 3, 8, 'Heading 1', 0, 1, '2026-04-13 16:22:32', '2026-04-13 16:22:32'),
(29, 3, 8, 'Heading 2', 1, 1, '2026-04-13 16:22:32', '2026-04-13 16:22:32'),
(30, 3, 8, 'Heading 3', 2, 1, '2026-04-13 16:22:32', '2026-04-13 16:22:32'),
(31, 3, 8, 'Heading 4', 3, 1, '2026-04-13 16:22:32', '2026-04-13 16:22:32'),
(32, 3, 8, 'Heading 5', 4, 1, '2026-04-13 16:22:32', '2026-04-13 16:22:32'),
(33, 3, 9, 'Heading 1', 0, 1, '2026-04-20 19:08:05', '2026-04-20 19:08:05'),
(34, 3, 9, 'Heading 2', 1, 1, '2026-04-20 19:08:05', '2026-04-20 19:08:05'),
(35, 3, 9, 'Heading 3', 2, 1, '2026-04-20 19:08:05', '2026-04-20 19:08:05'),
(36, 3, 9, 'Heading 4', 3, 1, '2026-04-20 19:08:05', '2026-04-20 19:08:05'),
(37, 3, 9, 'Heading 5', 4, 1, '2026-04-20 19:08:05', '2026-04-20 19:08:05'),
(38, 2, 10, 'Heading 1', 0, 1, '2026-04-21 17:11:27', '2026-04-21 17:11:27'),
(39, 2, 10, 'Heading 2', 1, 1, '2026-04-21 17:11:27', '2026-04-21 17:11:27'),
(40, 2, 10, 'Heading 3', 2, 1, '2026-04-21 17:11:27', '2026-04-21 17:11:27'),
(41, 2, 10, 'Heading 4', 3, 1, '2026-04-21 17:11:27', '2026-04-21 17:11:27'),
(42, 2, 10, 'Heading 5', 4, 1, '2026-04-21 17:11:27', '2026-04-21 17:11:27'),
(53, 3, 13, 'Heading 1', 0, 1, '2026-05-01 14:46:58', '2026-05-01 14:46:58'),
(54, 3, 13, 'Heading 2', 1, 1, '2026-05-01 14:46:58', '2026-05-01 14:46:58'),
(55, 3, 13, 'Heading 3', 2, 1, '2026-05-01 14:46:58', '2026-05-01 14:46:58'),
(56, 3, 13, 'Heading 4', 3, 1, '2026-05-01 14:46:58', '2026-05-01 14:46:58'),
(57, 3, 13, 'Heading 5', 4, 1, '2026-05-01 14:46:58', '2026-05-01 14:46:58'),
(58, 3, 14, 'Heading 1', 0, 1, '2026-05-06 16:11:00', '2026-05-06 16:11:00'),
(59, 3, 14, 'Heading 2', 1, 1, '2026-05-06 16:11:00', '2026-05-06 16:11:00'),
(60, 3, 14, 'Heading 3', 2, 1, '2026-05-06 16:11:00', '2026-05-06 16:11:00'),
(61, 3, 14, 'Heading 4', 3, 1, '2026-05-06 16:11:00', '2026-05-06 16:11:00'),
(62, 3, 14, 'Heading 5', 4, 1, '2026-05-06 16:11:00', '2026-05-06 16:11:00'),
(63, 18, 15, 'Heading 1', 0, 1, '2026-05-12 15:40:27', '2026-05-12 15:40:27'),
(64, 18, 15, 'Heading 2', 1, 1, '2026-05-12 15:40:27', '2026-05-12 15:40:27'),
(65, 18, 15, 'Heading 3', 2, 1, '2026-05-12 15:40:27', '2026-05-12 15:40:27'),
(66, 18, 15, 'Heading 4', 3, 1, '2026-05-12 15:40:27', '2026-05-12 15:40:27'),
(67, 18, 15, 'Heading 5', 4, 1, '2026-05-12 15:40:27', '2026-05-12 15:40:27'),
(68, 3, 16, 'learn', 0, 1, '2026-05-12 16:21:33', '2026-05-12 16:23:57'),
(69, 3, 16, 'Heading 2', 1, 1, '2026-05-12 16:21:33', '2026-05-12 16:23:48'),
(70, 3, 16, 'Heading 3', 2, 1, '2026-05-12 16:21:33', '2026-05-12 16:23:48'),
(71, 3, 16, 'Heading 4', 3, 1, '2026-05-12 16:21:33', '2026-05-12 16:23:48'),
(72, 3, 16, 'Heading 5', 4, 1, '2026-05-12 16:21:33', '2026-05-12 16:23:48'),
(73, 3, 16, 'food', 5, 1, '2026-05-12 16:23:39', '2026-05-12 16:23:48'),
(74, 18, 17, 'Breakfast', 0, 1, '2026-05-20 00:06:47', '2026-05-20 00:26:18'),
(75, 18, 17, 'Heading 2', 1, 1, '2026-05-20 00:06:47', '2026-05-20 00:06:47'),
(76, 18, 17, 'Heading 3', 2, 1, '2026-05-20 00:06:47', '2026-05-20 00:06:47'),
(77, 18, 17, 'Heading 4', 3, 1, '2026-05-20 00:06:47', '2026-05-20 00:06:47'),
(78, 18, 17, 'Heading 5', 4, 1, '2026-05-20 00:06:47', '2026-05-20 00:06:47'),
(79, 18, 18, 'Heading 1', 0, 1, '2026-05-26 16:04:34', '2026-05-26 16:04:34'),
(80, 18, 18, 'Heading 2', 1, 1, '2026-05-26 16:04:34', '2026-05-26 16:04:34'),
(81, 18, 18, 'Heading 3', 2, 1, '2026-05-26 16:04:34', '2026-05-26 16:04:34'),
(82, 18, 18, 'Heading 4', 3, 1, '2026-05-26 16:04:34', '2026-05-26 16:04:34'),
(83, 18, 18, 'Heading 5', 4, 1, '2026-05-26 16:04:34', '2026-05-26 16:04:34'),
(84, 3, 19, 'Heading 1', 0, 1, '2026-05-27 17:32:41', '2026-05-27 17:32:41'),
(85, 3, 19, 'Heading 2', 1, 1, '2026-05-27 17:32:41', '2026-05-27 17:32:41'),
(86, 3, 19, 'Heading 3', 2, 1, '2026-05-27 17:32:41', '2026-05-27 17:32:41'),
(87, 3, 19, 'Heading 4', 3, 1, '2026-05-27 17:32:41', '2026-05-27 17:32:41'),
(88, 3, 19, 'Heading 5', 4, 1, '2026-05-27 17:32:41', '2026-05-27 17:32:41'),
(89, 18, 20, 'Breakfast', 0, 1, '2026-06-03 16:53:50', '2026-06-07 06:05:44'),
(90, 18, 20, 'Story', 1, 1, '2026-06-03 16:53:50', '2026-06-07 06:07:47'),
(91, 18, 20, 'Heading 3', 2, 1, '2026-06-03 16:53:50', '2026-06-03 16:53:50'),
(92, 18, 20, 'Head', 3, 1, '2026-06-03 16:53:50', '2026-06-07 06:06:30'),
(94, 20, 21, 'Heading 1', 0, 1, '2026-06-04 14:10:04', '2026-06-04 14:10:04'),
(95, 20, 21, 'Heading 2', 1, 1, '2026-06-04 14:10:04', '2026-06-04 14:10:04'),
(96, 20, 21, 'Heading 3', 2, 1, '2026-06-04 14:10:04', '2026-06-04 14:10:04'),
(97, 20, 21, 'Heading 4', 3, 1, '2026-06-04 14:10:04', '2026-06-04 14:10:04'),
(98, 20, 21, 'Heading 5', 4, 1, '2026-06-04 14:10:04', '2026-06-04 14:10:04'),
(99, 18, 22, 'Heading 1', 0, 1, '2026-06-07 06:00:45', '2026-06-07 06:00:45'),
(100, 18, 22, 'Heading 2', 1, 1, '2026-06-07 06:00:45', '2026-06-07 06:00:45'),
(101, 18, 22, 'Heading 3', 2, 1, '2026-06-07 06:00:45', '2026-06-07 06:00:45'),
(102, 18, 22, 'Heading 4', 3, 1, '2026-06-07 06:00:45', '2026-06-07 06:00:45'),
(103, 18, 22, 'Heading 5', 4, 1, '2026-06-07 06:00:45', '2026-06-07 06:00:45'),
(106, 21, 23, 'Heading 1', 0, 1, '2026-06-07 14:38:04', '2026-06-07 14:38:04'),
(107, 21, 23, 'Heading 2', 1, 1, '2026-06-07 14:38:04', '2026-06-07 14:38:04'),
(108, 21, 23, 'Heading 3', 2, 1, '2026-06-07 14:38:04', '2026-06-07 14:38:04'),
(109, 21, 23, 'Heading 4', 3, 1, '2026-06-07 14:38:04', '2026-06-07 14:38:04'),
(110, 21, 23, 'Heading 5', 4, 1, '2026-06-07 14:38:04', '2026-06-07 14:38:04'),
(111, 3, 24, 'Heading 1', 0, 1, '2026-06-07 18:21:27', '2026-06-07 18:21:27'),
(112, 3, 24, 'Heading 2', 1, 1, '2026-06-07 18:21:27', '2026-06-07 18:21:27'),
(113, 3, 24, 'Heading 3', 2, 1, '2026-06-07 18:21:27', '2026-06-07 18:21:27'),
(114, 3, 24, 'Heading 4', 3, 1, '2026-06-07 18:21:27', '2026-06-07 18:21:27'),
(115, 3, 24, 'Heading 5', 4, 1, '2026-06-07 18:21:27', '2026-06-07 18:21:27'),
(116, 18, 25, 'Heading 1', 0, 1, '2026-06-09 18:27:14', '2026-06-09 18:27:14'),
(117, 18, 25, 'Heading 2', 1, 1, '2026-06-09 18:27:14', '2026-06-09 18:27:14'),
(118, 18, 25, 'Heading 3', 2, 1, '2026-06-09 18:27:14', '2026-06-09 18:27:14'),
(119, 18, 25, 'Heading 4', 3, 1, '2026-06-09 18:27:14', '2026-06-09 18:27:14'),
(120, 18, 25, 'Heading 5', 4, 1, '2026-06-09 18:27:14', '2026-06-09 18:27:14'),
(121, 3, 26, 'Heading 1', 0, 1, '2026-06-15 02:56:45', '2026-06-15 02:56:45'),
(122, 3, 26, 'Heading 2', 1, 1, '2026-06-15 02:56:45', '2026-06-15 02:56:45'),
(123, 3, 26, 'Heading 3', 2, 1, '2026-06-15 02:56:45', '2026-06-15 02:56:45'),
(124, 3, 26, 'Heading 4', 3, 1, '2026-06-15 02:56:45', '2026-06-15 02:56:45'),
(125, 3, 26, 'Heading 5', 4, 1, '2026-06-15 02:56:45', '2026-06-15 02:56:45'),
(126, 3, 27, 'Heading 1', 0, 1, '2026-06-22 15:16:16', '2026-06-22 15:16:16'),
(127, 3, 27, 'Heading 2', 1, 1, '2026-06-22 15:16:16', '2026-06-22 15:16:16'),
(128, 3, 27, 'Heading 3', 2, 1, '2026-06-22 15:16:16', '2026-06-22 15:16:16'),
(129, 3, 27, 'Heading 4', 3, 1, '2026-06-22 15:16:16', '2026-06-22 15:16:16'),
(130, 3, 27, 'Heading 5', 4, 1, '2026-06-22 15:16:16', '2026-06-22 15:16:16'),
(131, 18, 28, 'Heading 1', 0, 1, '2026-06-22 17:32:39', '2026-06-22 17:32:39'),
(132, 18, 28, 'Heading 2', 1, 1, '2026-06-22 17:32:39', '2026-06-22 17:32:39'),
(133, 18, 28, 'Heading 3', 2, 1, '2026-06-22 17:32:39', '2026-06-22 17:32:39'),
(134, 18, 28, 'Heading 4', 3, 1, '2026-06-22 17:32:39', '2026-06-22 17:32:39'),
(135, 18, 28, 'Heading 5', 4, 1, '2026-06-22 17:32:39', '2026-06-22 17:32:39'),
(136, 2, 29, 'Heading 1', 0, 1, '2026-07-02 12:00:40', '2026-07-02 12:00:40'),
(137, 2, 29, 'Heading 2', 1, 1, '2026-07-02 12:00:40', '2026-07-02 12:00:40'),
(138, 2, 29, 'Heading 3', 2, 1, '2026-07-02 12:00:40', '2026-07-02 12:00:40'),
(139, 2, 29, 'Heading 4', 3, 1, '2026-07-02 12:00:40', '2026-07-02 12:00:40'),
(140, 2, 29, 'Heading 5', 4, 1, '2026-07-02 12:00:40', '2026-07-02 12:00:40'),
(141, 3, 30, 'Heading 1', 0, 1, '2026-07-03 01:05:24', '2026-07-03 01:05:24'),
(142, 3, 30, 'Heading 2', 1, 1, '2026-07-03 01:05:24', '2026-07-03 01:05:24'),
(143, 3, 30, 'Heading 3', 2, 1, '2026-07-03 01:05:24', '2026-07-03 01:05:24'),
(144, 3, 30, 'Heading 4', 3, 1, '2026-07-03 01:05:24', '2026-07-03 01:05:24'),
(145, 3, 30, 'Heading 5', 4, 1, '2026-07-03 01:05:24', '2026-07-03 01:05:24'),
(146, 18, 31, 'Heading 1', 0, 1, '2026-07-06 17:52:12', '2026-07-06 17:52:12'),
(147, 18, 31, 'Heading 2', 1, 1, '2026-07-06 17:52:12', '2026-07-06 17:52:12'),
(148, 18, 31, 'Heading 3', 2, 1, '2026-07-06 17:52:12', '2026-07-06 17:52:12'),
(149, 18, 31, 'Heading 4', 3, 1, '2026-07-06 17:52:12', '2026-07-06 17:52:12'),
(150, 18, 31, 'Heading 5', 4, 1, '2026-07-06 17:52:12', '2026-07-06 17:52:12'),
(151, 18, 32, 'Heading 1', 0, 1, '2026-07-13 16:15:52', '2026-07-13 16:15:52'),
(152, 18, 32, 'Heading 2', 1, 1, '2026-07-13 16:15:52', '2026-07-13 16:15:52'),
(153, 18, 32, 'Heading 3', 2, 1, '2026-07-13 16:15:52', '2026-07-13 16:15:52'),
(154, 18, 32, 'Heading 4', 3, 1, '2026-07-13 16:15:52', '2026-07-13 16:15:52'),
(155, 18, 32, 'Heading 5', 4, 1, '2026-07-13 16:15:52', '2026-07-13 16:15:52'),
(156, 18, 33, 'Heading 1', 0, 1, '2026-07-20 15:08:38', '2026-07-20 15:08:38'),
(157, 18, 33, 'Heading 2', 1, 1, '2026-07-20 15:08:38', '2026-07-20 15:08:38'),
(158, 18, 33, 'Heading 3', 2, 1, '2026-07-20 15:08:38', '2026-07-20 15:08:38'),
(159, 18, 33, 'Heading 4', 3, 1, '2026-07-20 15:08:38', '2026-07-20 15:08:38'),
(160, 18, 33, 'Heading 5', 4, 1, '2026-07-20 15:08:38', '2026-07-20 15:08:38'),
(161, 18, 34, 'Heading 1', 0, 1, '2026-09-08 18:54:59', '2026-09-08 18:54:59'),
(162, 18, 34, 'Heading 2', 1, 1, '2026-09-08 18:54:59', '2026-09-08 18:54:59'),
(163, 18, 34, 'Heading 3', 2, 1, '2026-09-08 18:54:59', '2026-09-08 18:54:59'),
(164, 18, 34, 'Heading 4', 3, 1, '2026-09-08 18:54:59', '2026-09-08 18:54:59'),
(165, 18, 34, 'Heading 5', 4, 1, '2026-09-08 18:54:59', '2026-09-08 18:54:59'),
(166, 2, 35, 'Heading 1', 0, 1, '2026-09-23 04:11:28', '2026-09-23 04:11:28'),
(167, 2, 35, 'Heading 2', 1, 1, '2026-09-23 04:11:28', '2026-09-23 04:11:28'),
(168, 2, 35, 'Heading 3', 2, 1, '2026-09-23 04:11:28', '2026-09-23 04:11:28'),
(169, 2, 35, 'Heading 4', 3, 1, '2026-09-23 04:11:28', '2026-09-23 04:11:28'),
(170, 2, 35, 'Heading 5', 4, 1, '2026-09-23 04:11:28', '2026-09-23 04:11:28'),
(171, 18, 36, 'Heading 1', 0, 1, '2026-09-24 16:17:28', '2026-09-24 16:17:28'),
(172, 18, 36, 'Heading 2', 1, 1, '2026-09-24 16:17:28', '2026-09-24 16:17:28'),
(173, 18, 36, 'Heading 3', 2, 1, '2026-09-24 16:17:28', '2026-09-24 16:17:28'),
(174, 18, 36, 'Heading 4', 3, 1, '2026-09-24 16:17:28', '2026-09-24 16:17:28'),
(175, 18, 36, 'Heading 5', 4, 1, '2026-09-24 16:17:28', '2026-09-24 16:17:28');

-- --------------------------------------------------------

--
-- Table structure for table `weekly_plan_cells`
--

DROP TABLE IF EXISTS `weekly_plan_cells`;
CREATE TABLE IF NOT EXISTS `weekly_plan_cells` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `weekly_plan_id` bigint UNSIGNED NOT NULL,
  `day_of_week` tinyint UNSIGNED NOT NULL,
  `weekly_plan_category_id` bigint UNSIGNED NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci,
  `learning_areas` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `activity` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `custom_activity` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsible_user_id` bigint UNSIGNED DEFAULT NULL,
  `updated_by_user_id` bigint UNSIGNED DEFAULT NULL,
  `updated_at_time` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wpcell_uniq` (`weekly_plan_id`,`day_of_week`,`weekly_plan_category_id`),
  KEY `wpcell_nursery_plan_idx` (`nursery_id`,`weekly_plan_id`),
  KEY `wpcell_cat_fk` (`weekly_plan_category_id`),
  KEY `wpcell_resp_fk` (`responsible_user_id`),
  KEY `wpcell_updby_fk` (`updated_by_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=216 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `weekly_plan_cells`
--

INSERT INTO `weekly_plan_cells` (`id`, `nursery_id`, `weekly_plan_id`, `day_of_week`, `weekly_plan_category_id`, `content`, `learning_areas`, `activity`, `custom_activity`, `responsible_user_id`, `updated_by_user_id`, `updated_at_time`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 1, 1, 'we will work on', NULL, NULL, NULL, 13, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(2, 2, 1, 1, 2, 'always', NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(3, 2, 1, 1, 3, 'qweqwe', NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(4, 2, 1, 1, 4, 'qwewq', NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(5, 2, 1, 1, 5, 'wqeqw', NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(6, 2, 1, 2, 1, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(7, 2, 1, 2, 2, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(8, 2, 1, 2, 3, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(9, 2, 1, 2, 4, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(10, 2, 1, 2, 5, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(11, 2, 1, 3, 1, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(12, 2, 1, 3, 2, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(13, 2, 1, 3, 3, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(14, 2, 1, 3, 4, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(15, 2, 1, 3, 5, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(16, 2, 1, 4, 1, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(17, 2, 1, 4, 2, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(18, 2, 1, 4, 3, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(19, 2, 1, 4, 4, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(20, 2, 1, 4, 5, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(21, 2, 1, 5, 1, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(22, 2, 1, 5, 2, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(23, 2, 1, 5, 3, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(24, 2, 1, 5, 4, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(25, 2, 1, 5, 5, NULL, NULL, NULL, NULL, NULL, 12, '2026-03-27 12:04:36', '2026-03-27 12:04:36', '2026-03-27 12:04:36'),
(51, 3, 16, 1, 68, 'we will give foosd', NULL, NULL, NULL, 14, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(52, 3, 16, 1, 69, 'we will go in parjl', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(53, 3, 16, 1, 70, 'wuolmksanf', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(54, 3, 16, 1, 71, 'reagreg', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(55, 3, 16, 1, 72, 'fet43t43e', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(56, 3, 16, 2, 68, 't4e3t43qtg', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(57, 3, 16, 2, 69, 'et43qt43qt', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(58, 3, 16, 2, 70, 'e', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(59, 3, 16, 2, 71, 'rt43t43t', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(60, 3, 16, 2, 72, 'werfwert43rt3', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(61, 3, 16, 3, 68, 'wer43qt43t', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(62, 3, 16, 3, 69, 'ert43t432', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(63, 3, 16, 3, 70, 'ret43t43', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(64, 3, 16, 3, 71, 'f43t14', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(65, 3, 16, 3, 72, '43rt43t43', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(66, 3, 16, 4, 68, 'ret243t43', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(67, 3, 16, 4, 69, 'r343t', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(68, 3, 16, 4, 70, 'wert43rt43', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(69, 3, 16, 4, 71, 'erf43rt43', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(70, 3, 16, 4, 72, 'er43rt43', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(71, 3, 16, 5, 68, '4t435t', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(72, 3, 16, 5, 69, 'wer43r', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(73, 3, 16, 5, 70, 'e34r2431r', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(74, 3, 16, 5, 71, 'wert143r', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(75, 3, 16, 5, 72, 'w32rt243r', NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:22:22', '2026-05-12 16:24:03'),
(76, 3, 16, 1, 73, NULL, NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:24:03', '2026-05-12 16:24:03'),
(77, 3, 16, 2, 73, NULL, NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:24:03', '2026-05-12 16:24:03'),
(78, 3, 16, 3, 73, NULL, NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:24:03', '2026-05-12 16:24:03'),
(79, 3, 16, 4, 73, NULL, NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:24:03', '2026-05-12 16:24:03'),
(80, 3, 16, 5, 73, NULL, NULL, NULL, NULL, NULL, 14, '2026-05-12 16:24:03', '2026-05-12 16:24:03', '2026-05-12 16:24:03'),
(81, 18, 18, 1, 79, 'Sand', NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(82, 18, 18, 1, 80, 'milk', NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(83, 18, 18, 1, 81, 'dadf', NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(84, 18, 18, 1, 82, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(85, 18, 18, 1, 83, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(86, 18, 18, 2, 79, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(87, 18, 18, 2, 80, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(88, 18, 18, 2, 81, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(89, 18, 18, 2, 82, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(90, 18, 18, 2, 83, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(91, 18, 18, 3, 79, 'Jlfljc', NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(92, 18, 18, 3, 80, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(93, 18, 18, 3, 81, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(94, 18, 18, 3, 82, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(95, 18, 18, 3, 83, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(96, 18, 18, 4, 79, 'Fy', NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(97, 18, 18, 4, 80, 'F', NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(98, 18, 18, 4, 81, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(99, 18, 18, 4, 82, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(100, 18, 18, 4, 83, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(101, 18, 18, 5, 79, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(102, 18, 18, 5, 80, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(103, 18, 18, 5, 81, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(104, 18, 18, 5, 82, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(105, 18, 18, 5, 83, NULL, NULL, NULL, NULL, NULL, 40, '2026-05-26 17:01:52', '2026-05-26 16:30:24', '2026-05-26 17:01:52'),
(106, 18, 22, 1, 99, 'A', NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(107, 18, 22, 1, 100, 'B', NULL, NULL, NULL, 38, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(108, 18, 22, 1, 101, 'C', NULL, NULL, NULL, 38, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(109, 18, 22, 1, 102, 'D', NULL, NULL, NULL, 40, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(110, 18, 22, 1, 103, NULL, NULL, NULL, NULL, 38, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(111, 18, 22, 2, 99, 'Bh', NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(112, 18, 22, 2, 100, 'GG', NULL, NULL, NULL, 38, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(113, 18, 22, 2, 101, 'CRM', NULL, NULL, NULL, 40, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(114, 18, 22, 2, 102, 'Hmmm oh', NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(115, 18, 22, 2, 103, 'But', NULL, NULL, NULL, 40, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(116, 18, 22, 3, 99, 'Rthh', NULL, NULL, NULL, 38, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(117, 18, 22, 3, 100, 'Dh', NULL, NULL, NULL, 35, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(118, 18, 22, 3, 101, 'Ch', NULL, NULL, NULL, 35, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(119, 18, 22, 3, 102, 'Shopping', NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(120, 18, 22, 3, 103, 'No', NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(121, 18, 22, 4, 99, 'Check', NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(122, 18, 22, 4, 100, NULL, NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(123, 18, 22, 4, 101, 'The', NULL, NULL, NULL, 35, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(124, 18, 22, 4, 102, 'Dad', NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(125, 18, 22, 4, 103, 'Nx', NULL, NULL, NULL, 38, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(126, 18, 22, 5, 99, 'The', NULL, NULL, NULL, 35, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(127, 18, 22, 5, 100, 'Free', NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(128, 18, 22, 5, 101, 'Get', NULL, NULL, NULL, 35, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(129, 18, 22, 5, 102, 'The', NULL, NULL, NULL, 41, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(130, 18, 22, 5, 103, 'The', NULL, NULL, NULL, 35, 35, '2026-06-09 18:28:00', '2026-06-07 06:01:03', '2026-06-09 18:28:00'),
(131, 18, 20, 1, 89, 'Cereal', NULL, NULL, NULL, 35, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(132, 18, 20, 1, 90, 'Hd', NULL, NULL, NULL, 38, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(133, 18, 20, 1, 91, 'The', NULL, NULL, NULL, 38, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(134, 18, 20, 1, 92, 'H', NULL, NULL, NULL, 41, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(138, 18, 20, 2, 89, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(139, 18, 20, 2, 90, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(140, 18, 20, 2, 91, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(141, 18, 20, 2, 92, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(145, 18, 20, 3, 89, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(146, 18, 20, 3, 90, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(147, 18, 20, 3, 91, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(148, 18, 20, 3, 92, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(152, 18, 20, 4, 89, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(153, 18, 20, 4, 90, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(154, 18, 20, 4, 91, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(155, 18, 20, 4, 92, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(159, 18, 20, 5, 89, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(160, 18, 20, 5, 90, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(161, 18, 20, 5, 91, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(162, 18, 20, 5, 92, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-07 06:29:02', '2026-06-07 06:09:09', '2026-06-07 06:29:02'),
(166, 18, 25, 1, 116, 'https://nurseryflow.org/weekly-plan/share/LOLRix6DkYPr3MKNAtN5FEZ2fBRh4cFJZV3LeEufhQ0845Vk', NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(167, 18, 25, 1, 117, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(168, 18, 25, 1, 118, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(169, 18, 25, 1, 119, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(170, 18, 25, 1, 120, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(171, 18, 25, 2, 116, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(172, 18, 25, 2, 117, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(173, 18, 25, 2, 118, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(174, 18, 25, 2, 119, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(175, 18, 25, 2, 120, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(176, 18, 25, 3, 116, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(177, 18, 25, 3, 117, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(178, 18, 25, 3, 118, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(179, 18, 25, 3, 119, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(180, 18, 25, 3, 120, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(181, 18, 25, 4, 116, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(182, 18, 25, 4, 117, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(183, 18, 25, 4, 118, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(184, 18, 25, 4, 119, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(185, 18, 25, 4, 120, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(186, 18, 25, 5, 116, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(187, 18, 25, 5, 117, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(188, 18, 25, 5, 118, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(189, 18, 25, 5, 119, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(190, 18, 25, 5, 120, NULL, NULL, NULL, NULL, NULL, 35, '2026-06-09 18:30:12', '2026-06-09 18:30:12', '2026-06-09 18:30:12'),
(191, 18, 33, 1, 158, NULL, '[\"Mathematics\",\"Expressive arts and design\"]', 'circle_time', NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(192, 18, 33, 1, 156, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(193, 18, 33, 1, 157, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(194, 18, 33, 1, 159, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(195, 18, 33, 1, 160, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(196, 18, 33, 2, 156, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(197, 18, 33, 2, 157, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(198, 18, 33, 2, 158, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(199, 18, 33, 2, 159, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(200, 18, 33, 2, 160, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(201, 18, 33, 3, 156, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(202, 18, 33, 3, 157, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(203, 18, 33, 3, 158, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(204, 18, 33, 3, 159, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(205, 18, 33, 3, 160, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(206, 18, 33, 4, 156, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(207, 18, 33, 4, 157, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(208, 18, 33, 4, 158, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(209, 18, 33, 4, 159, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(210, 18, 33, 4, 160, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(211, 18, 33, 5, 156, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(212, 18, 33, 5, 157, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(213, 18, 33, 5, 158, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(214, 18, 33, 5, 159, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21'),
(215, 18, 33, 5, 160, NULL, '[]', NULL, NULL, NULL, 35, '2026-07-20 15:10:21', '2026-07-20 15:10:21', '2026-07-20 15:10:21');

-- --------------------------------------------------------

--
-- Table structure for table `weekly_plan_slots`
--

DROP TABLE IF EXISTS `weekly_plan_slots`;
CREATE TABLE IF NOT EXISTS `weekly_plan_slots` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `weekly_plan_id` bigint UNSIGNED NOT NULL,
  `day_of_week` tinyint UNSIGNED NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wps_plan_day_sort_idx` (`weekly_plan_id`,`day_of_week`,`sort_order`),
  KEY `wps_nursery_plan_idx` (`nursery_id`,`weekly_plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `weekly_plan_slot_user`
--

DROP TABLE IF EXISTS `weekly_plan_slot_user`;
CREATE TABLE IF NOT EXISTS `weekly_plan_slot_user` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `weekly_plan_slot_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wpsu_slot_user_uniq` (`weekly_plan_slot_id`,`user_id`),
  KEY `wpsu_user_fk` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `weights`
--

DROP TABLE IF EXISTS `weights`;
CREATE TABLE IF NOT EXISTS `weights` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `nursery_id` bigint UNSIGNED NOT NULL,
  `room_id` bigint UNSIGNED DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `recorded_at` datetime DEFAULT NULL,
  `value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra_note` text COLLATE utf8mb4_unicode_ci,
  `image_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `weights_nursery_id_foreign` (`nursery_id`),
  KEY `weights_room_id_foreign` (`room_id`),
  KEY `weights_user_id_foreign` (`user_id`)
) ;

-- --------------------------------------------------------

--
-- Table structure for table `weight_child`
--

DROP TABLE IF EXISTS `weight_child`;
CREATE TABLE IF NOT EXISTS `weight_child` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `weight_id` bigint UNSIGNED NOT NULL,
  `child_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `weight_child_weight_id_child_id_unique` (`weight_id`,`child_id`),
  KEY `weight_child_child_id_foreign` (`child_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activities`
--
ALTER TABLE `activities`
  ADD CONSTRAINT `activities_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `activities_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `activities_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `activity_child`
--
ALTER TABLE `activity_child`
  ADD CONSTRAINT `activity_child_activity_id_foreign` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `activity_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `app_settings`
--
ALTER TABLE `app_settings`
  ADD CONSTRAINT `app_settings_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance_dispatch_logs`
--
ALTER TABLE `attendance_dispatch_logs`
  ADD CONSTRAINT `attendance_dispatch_logs_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `attendance_dispatch_logs_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `behaviors`
--
ALTER TABLE `behaviors`
  ADD CONSTRAINT `behaviors_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `behaviors_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `behaviors_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `behavior_child`
--
ALTER TABLE `behavior_child`
  ADD CONSTRAINT `behavior_child_behavior_id_foreign` FOREIGN KEY (`behavior_id`) REFERENCES `behaviors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `behavior_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bottles`
--
ALTER TABLE `bottles`
  ADD CONSTRAINT `bottles_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bottles_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bottles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bottle_child`
--
ALTER TABLE `bottle_child`
  ADD CONSTRAINT `bottle_child_bottle_id_foreign` FOREIGN KEY (`bottle_id`) REFERENCES `bottles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bottle_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD CONSTRAINT `calendar_events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `calendar_events_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `children`
--
ALTER TABLE `children`
  ADD CONSTRAINT `children_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `children_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `child_attendance_sessions`
--
ALTER TABLE `child_attendance_sessions`
  ADD CONSTRAINT `child_attendance_sessions_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `child_attendance_sessions_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `child_attendance_sessions_recorded_by_user_id_foreign` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `child_attendance_sessions_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `child_doctors`
--
ALTER TABLE `child_doctors`
  ADD CONSTRAINT `child_doctors_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `child_menu_plans`
--
ALTER TABLE `child_menu_plans`
  ADD CONSTRAINT `child_menu_plans_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `child_menu_plans_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `child_outing`
--
ALTER TABLE `child_outing`
  ADD CONSTRAINT `child_outing_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `child_outing_outing_id_foreign` FOREIGN KEY (`outing_id`) REFERENCES `outings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `child_progress_reviews`
--
ALTER TABLE `child_progress_reviews`
  ADD CONSTRAINT `child_progress_reviews_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `child_progress_reviews_key_person_id_foreign` FOREIGN KEY (`key_person_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `child_progress_reviews_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `child_progress_reviews_reviewer_id_foreign` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `child_required_items`
--
ALTER TABLE `child_required_items`
  ADD CONSTRAINT `child_required_items_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `child_required_item_files`
--
ALTER TABLE `child_required_item_files`
  ADD CONSTRAINT `child_required_item_files_child_required_item_id_foreign` FOREIGN KEY (`child_required_item_id`) REFERENCES `child_required_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `compliance_policies`
--
ALTER TABLE `compliance_policies`
  ADD CONSTRAINT `compliance_policies_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_policies_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_policies_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `compliance_policy_versions`
--
ALTER TABLE `compliance_policy_versions`
  ADD CONSTRAINT `compliance_policy_versions_compliance_policy_id_foreign` FOREIGN KEY (`compliance_policy_id`) REFERENCES `compliance_policies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `compliance_policy_versions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `compliance_risk_assessments`
--
ALTER TABLE `compliance_risk_assessments`
  ADD CONSTRAINT `compliance_risk_assessments_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_risk_assessments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_risk_assessments_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `compliance_risk_assessment_items`
--
ALTER TABLE `compliance_risk_assessment_items`
  ADD CONSTRAINT `compliance_risk_assessment_items_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `compliance_risk_item_assessment_fk` FOREIGN KEY (`compliance_risk_assessment_id`) REFERENCES `compliance_risk_assessments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cups`
--
ALTER TABLE `cups`
  ADD CONSTRAINT `cups_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cups_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `cups_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `cup_child`
--
ALTER TABLE `cup_child`
  ADD CONSTRAINT `cup_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cup_child_cup_id_foreign` FOREIGN KEY (`cup_id`) REFERENCES `cups` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `daily_schedules`
--
ALTER TABLE `daily_schedules`
  ADD CONSTRAINT `ds_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `daily_schedule_slots`
--
ALTER TABLE `daily_schedule_slots`
  ADD CONSTRAINT `dss_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dss_schedule_fk` FOREIGN KEY (`daily_schedule_id`) REFERENCES `daily_schedules` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `daily_schedule_slot_user`
--
ALTER TABLE `daily_schedule_slot_user`
  ADD CONSTRAINT `dssu_slot_fk` FOREIGN KEY (`daily_schedule_slot_id`) REFERENCES `daily_schedule_slots` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `dssu_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `device_tokens`
--
ALTER TABLE `device_tokens`
  ADD CONSTRAINT `device_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `diapers`
--
ALTER TABLE `diapers`
  ADD CONSTRAINT `diapers_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `diapers_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `diapers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `diaper_child`
--
ALTER TABLE `diaper_child`
  ADD CONSTRAINT `diaper_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `diaper_child_diaper_id_foreign` FOREIGN KEY (`diaper_id`) REFERENCES `diapers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `diaries`
--
ALTER TABLE `diaries`
  ADD CONSTRAINT `diaries_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `diaries_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `diaries_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `diary_child`
--
ALTER TABLE `diary_child`
  ADD CONSTRAINT `diary_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `diary_child_diary_id_foreign` FOREIGN KEY (`diary_id`) REFERENCES `diaries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_visits`
--
ALTER TABLE `doctor_visits`
  ADD CONSTRAINT `doctor_visits_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctor_visits_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `doctor_visits_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `doctor_visit_child`
--
ALTER TABLE `doctor_visit_child`
  ADD CONSTRAINT `doctor_visit_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctor_visit_child_doctor_visit_id_foreign` FOREIGN KEY (`doctor_visit_id`) REFERENCES `doctor_visits` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `documents_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `documents_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `document_child`
--
ALTER TABLE `document_child`
  ADD CONSTRAINT `document_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `document_child_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `fire_drills`
--
ALTER TABLE `fire_drills`
  ADD CONSTRAINT `fire_drill_action_completed_by_fk` FOREIGN KEY (`action_completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fire_drills_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fire_drills_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `fire_evacuation_map_versions`
--
ALTER TABLE `fire_evacuation_map_versions`
  ADD CONSTRAINT `fire_evacuation_map_versions_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fire_evacuation_map_versions_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fire_evacuation_map_versions_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `fire_plans`
--
ALTER TABLE `fire_plans`
  ADD CONSTRAINT `fire_plans_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fire_plans_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `fire_risk_assessments`
--
ALTER TABLE `fire_risk_assessments`
  ADD CONSTRAINT `fire_risk_assessments_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fire_risk_assessments_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `fire_risk_assessment_items`
--
ALTER TABLE `fire_risk_assessment_items`
  ADD CONSTRAINT `fire_risk_item_assessment_fk` FOREIGN KEY (`fire_risk_assessment_id`) REFERENCES `fire_risk_assessments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `head_sizes`
--
ALTER TABLE `head_sizes`
  ADD CONSTRAINT `head_sizes_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `head_sizes_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `head_sizes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `head_size_child`
--
ALTER TABLE `head_size_child`
  ADD CONSTRAINT `head_size_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `head_size_child_head_size_id_foreign` FOREIGN KEY (`head_size_id`) REFERENCES `head_sizes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `healths`
--
ALTER TABLE `healths`
  ADD CONSTRAINT `healths_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `healths_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `healths_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `health_child`
--
ALTER TABLE `health_child`
  ADD CONSTRAINT `health_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `health_child_health_id_foreign` FOREIGN KEY (`health_id`) REFERENCES `healths` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `heights`
--
ALTER TABLE `heights`
  ADD CONSTRAINT `heights_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `heights_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `heights_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `height_child`
--
ALTER TABLE `height_child`
  ADD CONSTRAINT `height_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `height_child_height_id_foreign` FOREIGN KEY (`height_id`) REFERENCES `heights` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `home_customizations`
--
ALTER TABLE `home_customizations`
  ADD CONSTRAINT `home_customizations_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `home_customizations_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `home_customizations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `incident_reports`
--
ALTER TABLE `incident_reports`
  ADD CONSTRAINT `incident_reports_closed_by_foreign` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `incident_reports_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `incident_reports_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `incident_reports_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `incident_report_child`
--
ALTER TABLE `incident_report_child`
  ADD CONSTRAINT `incident_report_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `incident_report_child_incident_report_id_foreign` FOREIGN KEY (`incident_report_id`) REFERENCES `incident_reports` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lessons`
--
ALTER TABLE `lessons`
  ADD CONSTRAINT `lessons_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lessons_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `lessons_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lesson_child`
--
ALTER TABLE `lesson_child`
  ADD CONSTRAINT `lesson_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lesson_child_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lesson_plans`
--
ALTER TABLE `lesson_plans`
  ADD CONSTRAINT `lesson_plans_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lesson_plans_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `lesson_plan_courses`
--
ALTER TABLE `lesson_plan_courses`
  ADD CONSTRAINT `lesson_plan_courses_lesson_plan_id_foreign` FOREIGN KEY (`lesson_plan_id`) REFERENCES `lesson_plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lesson_plan_room`
--
ALTER TABLE `lesson_plan_room`
  ADD CONSTRAINT `lesson_plan_room_lesson_plan_id_foreign` FOREIGN KEY (`lesson_plan_id`) REFERENCES `lesson_plans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lesson_plan_room_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `low_stock_catalog_items`
--
ALTER TABLE `low_stock_catalog_items`
  ADD CONSTRAINT `low_stock_catalog_items_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `low_stock_items`
--
ALTER TABLE `low_stock_items`
  ADD CONSTRAINT `low_stock_items_low_stock_list_id_foreign` FOREIGN KEY (`low_stock_list_id`) REFERENCES `low_stock_lists` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `low_stock_lists`
--
ALTER TABLE `low_stock_lists`
  ADD CONSTRAINT `low_stock_lists_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `low_stock_lists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `medicines`
--
ALTER TABLE `medicines`
  ADD CONSTRAINT `medicines_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medicines_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `medicines_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `medicine_child`
--
ALTER TABLE `medicine_child`
  ADD CONSTRAINT `medicine_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medicine_child_medicine_id_foreign` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `medicine_reminders`
--
ALTER TABLE `medicine_reminders`
  ADD CONSTRAINT `medicine_reminders_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medicine_reminders_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `medicine_reminders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `medicine_reminder_child`
--
ALTER TABLE `medicine_reminder_child`
  ADD CONSTRAINT `medicine_reminder_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medicine_reminder_child_medicine_reminder_id_foreign` FOREIGN KEY (`medicine_reminder_id`) REFERENCES `medicine_reminders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `message_child`
--
ALTER TABLE `message_child`
  ADD CONSTRAINT `message_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `message_child_message_id_foreign` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `milestones`
--
ALTER TABLE `milestones`
  ADD CONSTRAINT `milestones_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `milestones_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `milestones_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `milestone_child`
--
ALTER TABLE `milestone_child`
  ADD CONSTRAINT `milestone_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `milestone_child_milestone_id_foreign` FOREIGN KEY (`milestone_id`) REFERENCES `milestones` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `moods`
--
ALTER TABLE `moods`
  ADD CONSTRAINT `moods_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `moods_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `moods_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mood_child`
--
ALTER TABLE `mood_child`
  ADD CONSTRAINT `mood_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `mood_child_mood_id_foreign` FOREIGN KEY (`mood_id`) REFERENCES `moods` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `name_to_faces`
--
ALTER TABLE `name_to_faces`
  ADD CONSTRAINT `name_to_faces_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `name_to_faces_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `name_to_faces_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `name_to_face_child`
--
ALTER TABLE `name_to_face_child`
  ADD CONSTRAINT `name_to_face_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `name_to_face_child_name_to_face_id_foreign` FOREIGN KEY (`name_to_face_id`) REFERENCES `name_to_faces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `needs`
--
ALTER TABLE `needs`
  ADD CONSTRAINT `needs_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `needs_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `needs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `need_child`
--
ALTER TABLE `need_child`
  ADD CONSTRAINT `need_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `need_child_need_id_foreign` FOREIGN KEY (`need_id`) REFERENCES `needs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `nurseries`
--
ALTER TABLE `nurseries`
  ADD CONSTRAINT `nurseries_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `observations`
--
ALTER TABLE `observations`
  ADD CONSTRAINT `observations_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `observations_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `observations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `observation_child`
--
ALTER TABLE `observation_child`
  ADD CONSTRAINT `observation_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `observation_child_observation_id_foreign` FOREIGN KEY (`observation_id`) REFERENCES `observations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `outings`
--
ALTER TABLE `outings`
  ADD CONSTRAINT `outings_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `outings_risk_assessment_item_id_foreign` FOREIGN KEY (`risk_assessment_item_id`) REFERENCES `risk_assessment_items` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `outings_staff_in_charge_id_foreign` FOREIGN KEY (`staff_in_charge_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_links`
--
ALTER TABLE `payment_links`
  ADD CONSTRAINT `payment_links_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `photos`
--
ALTER TABLE `photos`
  ADD CONSTRAINT `photos_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `photos_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `photos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `photo_child`
--
ALTER TABLE `photo_child`
  ADD CONSTRAINT `photo_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `photo_child_photo_id_foreign` FOREIGN KEY (`photo_id`) REFERENCES `photos` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `photo_pdf_drafts`
--
ALTER TABLE `photo_pdf_drafts`
  ADD CONSTRAINT `photo_pdf_drafts_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `photo_pdf_drafts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `photo_pdf_histories`
--
ALTER TABLE `photo_pdf_histories`
  ADD CONSTRAINT `photo_pdf_histories_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `photo_pdf_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `potties`
--
ALTER TABLE `potties`
  ADD CONSTRAINT `potties_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `potties_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `potties_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `potty_child`
--
ALTER TABLE `potty_child`
  ADD CONSTRAINT `potty_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `potty_child_potty_id_foreign` FOREIGN KEY (`potty_id`) REFERENCES `potties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `risk_assessment_checks`
--
ALTER TABLE `risk_assessment_checks`
  ADD CONSTRAINT `risk_assessment_checks_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `risk_assessment_checks_risk_assessment_item_id_foreign` FOREIGN KEY (`risk_assessment_item_id`) REFERENCES `risk_assessment_items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `risk_assessment_checks_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `risk_assessment_daily_entries`
--
ALTER TABLE `risk_assessment_daily_entries`
  ADD CONSTRAINT `ra_de_completed_by_fk` FOREIGN KEY (`completed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ra_de_item_fk` FOREIGN KEY (`risk_assessment_item_id`) REFERENCES `risk_assessment_items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ra_de_log_fk` FOREIGN KEY (`risk_assessment_daily_log_id`) REFERENCES `risk_assessment_daily_logs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ra_de_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `risk_assessment_daily_logs`
--
ALTER TABLE `risk_assessment_daily_logs`
  ADD CONSTRAINT `ra_dl_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ra_dl_room_fk` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `risk_assessment_items`
--
ALTER TABLE `risk_assessment_items`
  ADD CONSTRAINT `risk_assessment_items_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `rooms_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `room_user`
--
ALTER TABLE `room_user`
  ADD CONSTRAINT `room_user_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `room_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `safeguarding_concerns`
--
ALTER TABLE `safeguarding_concerns`
  ADD CONSTRAINT `safeguarding_concerns_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `safeguarding_concerns_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `safeguarding_concerns_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `signs`
--
ALTER TABLE `signs`
  ADD CONSTRAINT `signs_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `signs_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `signs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sign_child`
--
ALTER TABLE `sign_child`
  ADD CONSTRAINT `sign_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sign_child_sign_id_foreign` FOREIGN KEY (`sign_id`) REFERENCES `signs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sleeps`
--
ALTER TABLE `sleeps`
  ADD CONSTRAINT `sleeps_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sleeps_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sleeps_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sleep_child`
--
ALTER TABLE `sleep_child`
  ADD CONSTRAINT `sleep_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sleep_child_sleep_id_foreign` FOREIGN KEY (`sleep_id`) REFERENCES `sleeps` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `solids`
--
ALTER TABLE `solids`
  ADD CONSTRAINT `solids_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `solids_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `solids_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `solid_child`
--
ALTER TABLE `solid_child`
  ADD CONSTRAINT `solid_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `solid_child_solid_id_foreign` FOREIGN KEY (`solid_id`) REFERENCES `solids` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_action_logs`
--
ALTER TABLE `staff_action_logs`
  ADD CONSTRAINT `sal_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sal_room_fk` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sal_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_attendance_sessions`
--
ALTER TABLE `staff_attendance_sessions`
  ADD CONSTRAINT `staff_attendance_sessions_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `staff_attendance_sessions_recorded_by_user_id_foreign` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `staff_attendance_sessions_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `staff_attendance_sessions_staff_user_id_foreign` FOREIGN KEY (`staff_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_contracts`
--
ALTER TABLE `staff_contracts`
  ADD CONSTRAINT `staff_contracts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `staff_contracts_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `staff_contracts_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_documents`
--
ALTER TABLE `staff_documents`
  ADD CONSTRAINT `staff_documents_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `staff_documents_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_invitations`
--
ALTER TABLE `staff_invitations`
  ADD CONSTRAINT `staff_invitations_invited_by_foreign` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `staff_invitations_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_references`
--
ALTER TABLE `staff_references`
  ADD CONSTRAINT `staff_references_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `staff_references_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `staff_references_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teethings`
--
ALTER TABLE `teethings`
  ADD CONSTRAINT `teethings_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teethings_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `teethings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teething_child`
--
ALTER TABLE `teething_child`
  ADD CONSTRAINT `teething_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teething_child_teething_id_foreign` FOREIGN KEY (`teething_id`) REFERENCES `teethings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `temperatures`
--
ALTER TABLE `temperatures`
  ADD CONSTRAINT `temperatures_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `temperatures_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `temperatures_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `temperature_child`
--
ALTER TABLE `temperature_child`
  ADD CONSTRAINT `temperature_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `temperature_child_temperature_id_foreign` FOREIGN KEY (`temperature_id`) REFERENCES `temperatures` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_payment_link_id_foreign` FOREIGN KEY (`payment_link_id`) REFERENCES `payment_links` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `vaccines`
--
ALTER TABLE `vaccines`
  ADD CONSTRAINT `vaccines_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vaccines_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vaccines_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `vaccine_child`
--
ALTER TABLE `vaccine_child`
  ADD CONSTRAINT `vaccine_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vaccine_child_vaccine_id_foreign` FOREIGN KEY (`vaccine_id`) REFERENCES `vaccines` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `weekly_plans`
--
ALTER TABLE `weekly_plans`
  ADD CONSTRAINT `wp_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `weekly_plan_categories`
--
ALTER TABLE `weekly_plan_categories`
  ADD CONSTRAINT `wpc_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wpc_plan_fk` FOREIGN KEY (`weekly_plan_id`) REFERENCES `weekly_plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `weekly_plan_cells`
--
ALTER TABLE `weekly_plan_cells`
  ADD CONSTRAINT `wpcell_cat_fk` FOREIGN KEY (`weekly_plan_category_id`) REFERENCES `weekly_plan_categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wpcell_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wpcell_plan_fk` FOREIGN KEY (`weekly_plan_id`) REFERENCES `weekly_plans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wpcell_resp_fk` FOREIGN KEY (`responsible_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `wpcell_updby_fk` FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `weekly_plan_slots`
--
ALTER TABLE `weekly_plan_slots`
  ADD CONSTRAINT `wps_nursery_fk` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wps_plan_fk` FOREIGN KEY (`weekly_plan_id`) REFERENCES `weekly_plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `weekly_plan_slot_user`
--
ALTER TABLE `weekly_plan_slot_user`
  ADD CONSTRAINT `wpsu_slot_fk` FOREIGN KEY (`weekly_plan_slot_id`) REFERENCES `weekly_plan_slots` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wpsu_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `weights`
--
ALTER TABLE `weights`
  ADD CONSTRAINT `weights_nursery_id_foreign` FOREIGN KEY (`nursery_id`) REFERENCES `nurseries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weights_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `weights_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `weight_child`
--
ALTER TABLE `weight_child`
  ADD CONSTRAINT `weight_child_child_id_foreign` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `weight_child_weight_id_foreign` FOREIGN KEY (`weight_id`) REFERENCES `weights` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
