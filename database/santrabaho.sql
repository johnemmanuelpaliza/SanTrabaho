-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql202.infinityfree.com
-- Generation Time: Dec 02, 2026 at 01:30 AM
-- Server version: 11.4.14-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_42969728_santrabaho`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `fname` varchar(100) NOT NULL,
  `lname` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','staff_admin') NOT NULL DEFAULT 'staff_admin',
  `assigned_module` enum('verification','job_approval','referrals','general') DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `fname`, `lname`, `email`, `password`, `role`, `assigned_module`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'PESO', 'Manager', 'admin@pesosantarosa.gov.ph', '$2y$10$Xsi6s5YlvX2USRJJq1qWL.AloPO1RS5a/Tu3XsdhGTU9keYEQS3r6', 'super_admin', NULL, 1, NULL, '2026-07-04 15:59:36', '2026-08-13 09:18:21'),
(4, 'Nikko', 'Fadul', '1-230296@asiatech.edu.ph', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', 'staff_admin', 'referrals', 1, 1, '2026-10-02 04:58:16', '2026-10-06 02:17:08'),
(5, 'John Emmanuel', 'Paliza', 'emman.atienza@ymail.com', '$2y$12$lAPpd.L6I0.Qh.l6W16jDOzWlYCCVJY408IEd4gpPTUxkxKv1MhBu', 'staff_admin', 'verification', 1, 1, '2026-10-02 05:06:15', '2026-10-02 05:06:15');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `poster_image` varchar(255) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `message`, `poster_image`, `start_date`, `end_date`, `created_by`, `created_at`, `updated_at`) VALUES
(3, 'Robinson Santa Rosa Job Fair 2026', 'Whether you are a recent graduate, looking to switch industries, or searching for your next leadership role, this event connects you directly with top employers who are hiring right now.', 'uploads/announcements/e55e10ed3544c5afafaf8dc80514d4d8.jpg', '2026-11-23', '2026-11-23', 1, '2026-10-05 04:56:08', '2026-10-05 04:56:08'),
(4, 'Santa Rosa Mega Job Fair 2026', 'This premier recruitment event serves as a strategic bridge connecting highly qualified professionals with leading organizations seeking top-tier talent. Designed to streamline the hiring process, the event provides an efficient environment for corporate networking, talent acquisition, and professional advancement.', 'uploads/announcements/156a8ae11aa0cb686ec376f18d18515c.jpg', '2026-11-30', '2026-11-30', 1, '2026-10-05 04:58:24', '2026-10-05 04:58:24'),
(5, 'Sta Rosa Job Fair', 'Santa Rosa Job Fair!!!', NULL, '2026-12-12', '2026-12-12', 1, '2026-10-23 08:07:13', '2026-11-03 06:58:56');

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(10) UNSIGNED NOT NULL,
  `job_id` int(10) UNSIGNED NOT NULL,
  `jobseeker_id` int(10) UNSIGNED NOT NULL,
  `source` enum('direct','peso_referral') NOT NULL DEFAULT 'direct',
  `status` enum('referral_pending','pending','under_review','shortlisted','interview','hired','rejected','declined') NOT NULL DEFAULT 'pending',
  `status_reason` text DEFAULT NULL,
  `rejection_reasons` text DEFAULT NULL,
  `interview_at` datetime DEFAULT NULL,
  `interview_location` varchar(255) DEFAULT NULL,
  `interview_notes` text DEFAULT NULL,
  `cover_letter` text DEFAULT NULL,
  `resume_path` varchar(500) DEFAULT NULL,
  `match_score` tinyint(3) UNSIGNED DEFAULT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `job_id`, `jobseeker_id`, `source`, `status`, `status_reason`, `rejection_reasons`, `interview_at`, `interview_location`, `interview_notes`, `cover_letter`, `resume_path`, `match_score`, `applied_at`, `updated_at`) VALUES
(9, 30, 131, 'peso_referral', 'referral_pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-09-26 01:30:01', '2026-09-26 01:30:01'),
(10, 13, 304, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-02 04:45:51', '2026-10-02 04:45:51'),
(11, 30, 304, 'direct', 'interview', NULL, NULL, '2026-10-20 10:10:00', 'Google Meet Link', 'Bring a printed resume.\nAddress: Barangay Kanluran, Balibago Street, 2FA Building 2nd floor.\n\nPlease be on time. Thank you.', NULL, NULL, NULL, '2026-10-02 04:46:19', '2026-10-10 13:18:15'),
(17, 24, 309, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, 'uploads/jobseeker_resumes/309/489bd7490383c3dd969cdec69d6786ff.pdf', NULL, '2026-10-04 14:08:35', '2026-10-04 14:08:35'),
(19, 26, 26, 'peso_referral', 'referral_pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-05 00:57:43', '2026-10-05 00:57:43'),
(20, 25, 312, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-05 04:40:31', '2026-10-05 04:40:31'),
(25, 25, 316, 'peso_referral', 'shortlisted', 'For testing purposes.', NULL, '2026-10-24 08:20:00', 'HR Office 2F', 'Please report to the HR Office, 2nd Floor, Company Building, Santa Rosa City, Laguna at 9:00 AM. Look for Ms. Jane Doe. Kindly bring a printed copy of your SanTrabaho Profile, a valid ID, and your updated Resume. Smart casual attire is required.', NULL, NULL, NULL, '2026-10-05 06:38:34', '2026-10-18 12:15:55'),
(26, 29, 316, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-05 06:50:24', '2026-10-05 06:50:24'),
(30, 5, 322, 'direct', 'shortlisted', 'fdsfgsdfg', NULL, NULL, NULL, NULL, NULL, 'uploads/jobseeker_resumes/322/1fa33de57c2b5942e2a9d3a0fe7d9a13.pdf', 80, '2026-10-10 15:53:43', '2026-10-26 07:59:48'),
(31, 38, 308, 'direct', 'hired', 'You\'re Hired! Congratulations! You\'ve passed the interview. Please expect an onboarding email for further details.', NULL, '2026-10-15 13:30:00', 'HR Office, Villa Fria Compound, Brgy. Pulong Sta. Cruz', 'Bring a printed resume\nWear presentable attire', NULL, 'uploads/jobseeker_resumes/308/9f127d194a97ee7baeff97768023a525.pdf', 60, '2026-10-15 05:00:08', '2026-10-15 05:07:57'),
(32, 38, 242, 'peso_referral', 'referral_pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-16 02:16:25', '2026-10-16 02:16:25'),
(33, 3, 327, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 66, '2026-10-16 09:48:22', '2026-10-16 09:48:22'),
(34, 4, 328, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, '2026-10-20 13:47:26', '2026-10-20 13:47:26'),
(35, 41, 77, 'peso_referral', 'referral_pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-23 08:00:36', '2026-10-23 08:00:36'),
(36, 44, 308, 'direct', 'hired', 'Candidate successfully hired. Start date is finalized for [Date]. Informing the IT team to begin provisioning their laptop and creating system credentials.', NULL, '2026-12-01 12:30:00', 'HR Office, PNJ Building, Ntnl. Rd., Brgy. Tagapo, Santa Rosa, Laguna', NULL, NULL, 'uploads/jobseeker_resumes/308/9f127d194a97ee7baeff97768023a525.pdf', 66, '2026-11-03 06:36:29', '2026-11-03 06:45:00'),
(37, 44, 331, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 18, '2026-11-04 15:20:58', '2026-11-04 15:20:58'),
(38, 44, 332, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6, '2026-11-04 15:30:57', '2026-11-04 15:30:57'),
(39, 44, 333, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 18, '2026-11-04 15:34:47', '2026-11-04 15:34:47'),
(40, 44, 193, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 88, '2026-11-03 16:52:54', '2026-11-04 15:38:03'),
(41, 44, 62, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 27, '2026-11-03 11:52:24', '2026-11-04 15:38:03'),
(42, 44, 147, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 20, '2026-11-03 17:19:52', '2026-11-04 15:38:03'),
(43, 44, 327, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 39, '2026-11-04 03:12:44', '2026-11-04 15:38:03'),
(44, 44, 46, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 60, '2026-11-04 02:56:44', '2026-11-04 15:38:03'),
(45, 44, 16, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 92, '2026-11-03 16:16:57', '2026-11-04 15:38:03'),
(46, 44, 28, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 4, '2026-11-03 10:31:40', '2026-11-04 15:38:03'),
(47, 44, 24, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 63, '2026-11-04 00:56:03', '2026-11-04 15:38:03'),
(48, 44, 213, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 48, '2026-11-03 17:06:56', '2026-11-04 15:38:03'),
(49, 44, 9, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 51, '2026-11-03 16:40:56', '2026-11-04 15:38:03'),
(50, 44, 41, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 35, '2026-11-03 23:15:34', '2026-11-04 15:38:03'),
(51, 44, 226, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, '2026-11-03 13:14:17', '2026-11-04 15:38:03'),
(52, 44, 86, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 20, '2026-11-03 13:38:18', '2026-11-04 15:38:03'),
(53, 44, 66, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 72, '2026-11-04 04:06:07', '2026-11-04 15:38:03'),
(54, 44, 107, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 78, '2026-11-03 21:31:42', '2026-11-04 15:38:03'),
(55, 44, 51, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 40, '2026-11-03 16:27:39', '2026-11-04 15:38:03'),
(56, 44, 127, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 63, '2026-11-03 07:06:59', '2026-11-04 15:38:03'),
(57, 44, 237, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 27, '2026-11-03 14:04:13', '2026-11-04 15:38:03'),
(58, 44, 316, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 58, '2026-11-03 08:04:08', '2026-11-04 15:38:03'),
(59, 44, 103, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 58, '2026-11-04 01:54:05', '2026-11-04 15:38:03'),
(60, 44, 194, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 80, '2026-11-04 05:50:51', '2026-11-04 15:38:03'),
(61, 44, 105, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 87, '2026-11-04 03:39:36', '2026-11-04 15:38:03'),
(62, 44, 137, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 26, '2026-11-04 09:55:10', '2026-11-04 15:38:03'),
(63, 44, 85, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 19, '2026-11-04 09:38:36', '2026-11-04 15:38:03'),
(64, 44, 117, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 34, '2026-11-04 03:37:19', '2026-11-04 15:38:03'),
(65, 44, 205, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 81, '2026-11-04 02:48:23', '2026-11-04 15:38:03'),
(66, 44, 167, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 27, '2026-11-03 09:57:12', '2026-11-04 15:38:03'),
(67, 44, 240, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 86, '2026-11-04 06:24:54', '2026-11-04 15:38:03'),
(68, 44, 1, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 79, '2026-11-03 15:18:34', '2026-11-04 15:38:03'),
(69, 44, 47, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 27, '2026-11-03 16:22:18', '2026-11-04 15:38:03'),
(71, 44, 334, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6, '2026-11-04 15:39:08', '2026-11-04 15:39:08'),
(72, 44, 335, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 18, '2026-11-04 15:44:42', '2026-11-04 15:44:42'),
(73, 44, 336, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 6, '2026-11-04 15:48:18', '2026-11-04 15:48:18'),
(74, 44, 337, 'direct', 'pending', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 18, '2026-11-04 15:50:40', '2026-11-04 15:50:40'),
(79, 46, 305, 'direct', 'rejected', 'Application Status: Assistant Pastry Baker — The Daily Slice Pastry Shop & Cafe\nDear Applicant, thank you for applying for the Assistant Pastry Baker position at The Daily Slice Pastry Shop & Cafe through the SanTrabaho placement system. After a careful review of all applicants, we regret to inform you that we will not be moving forward with your application at this time as we have selected candidates whose specific experience more closely matches our immediate operational demands.', '{\"reasons\":[\"incomplete\"],\"gaps\":{\"missing_skills\":[\"Communication Skills\",\"Food Handling\"],\"education\":{\"required\":\"Vocational\",\"current\":\"High School\"},\"experience\":null}}', NULL, NULL, NULL, NULL, 'uploads/jobseeker_resumes/305/6223f9c23a76e66feeb7256dd7843180.pdf', 53, '2026-11-07 16:05:36', '2026-11-07 16:10:03'),
(80, 46, 38, 'direct', 'interview', 'asdfasdf', NULL, '2026-11-27 00:17:00', 'Google M', 'asdf', NULL, NULL, 100, '2026-11-07 16:16:44', '2026-11-07 16:41:16');

-- --------------------------------------------------------

--
-- Table structure for table `application_status_history`
--

CREATE TABLE `application_status_history` (
  `id` int(10) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `changed_by` int(10) UNSIGNED DEFAULT NULL,
  `changed_by_role` enum('employer','admin') DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `application_status_history`
--

INSERT INTO `application_status_history` (`id`, `application_id`, `old_status`, `new_status`, `changed_by`, `changed_by_role`, `remarks`, `changed_at`) VALUES
(1, 11, 'pending', 'under_review', 9, 'employer', NULL, '2026-10-10 13:15:25'),
(2, 11, 'under_review', 'shortlisted', 9, 'employer', NULL, '2026-10-10 13:15:57'),
(3, 11, 'shortlisted', 'interview', 9, 'employer', NULL, '2026-10-10 13:18:15'),
(4, 25, 'pending', 'under_review', 8, 'employer', NULL, '2026-10-10 13:22:02'),
(5, 25, 'under_review', 'shortlisted', 8, 'employer', NULL, '2026-10-10 13:22:12'),
(6, 25, 'shortlisted', 'interview', 8, 'employer', NULL, '2026-10-10 13:22:44'),
(11, 31, 'pending', 'under_review', 17, 'employer', 'Your application is currently being reviewed by our team. Your application status will be updated shortly. Thank you!', '2026-10-15 05:02:23'),
(12, 31, 'under_review', 'shortlisted', 17, 'employer', NULL, '2026-10-15 05:02:49'),
(13, 31, 'shortlisted', 'interview', 17, 'employer', NULL, '2026-10-15 05:05:31'),
(14, 31, 'interview', 'hired', 17, 'employer', 'You\'re Hired! Congratulations! You\'ve passed the interview. Please expect an onboarding email for further details.', '2026-10-15 05:07:57'),
(15, 25, 'pending', 'under_review', 8, 'employer', 'Document verification ongoing. Checking employment history and educational background.', '2026-10-15 22:19:02'),
(16, 25, 'under_review', 'shortlisted', 8, 'employer', 'Passed initial screening. Candidate selected for the next round of evaluation.', '2026-10-15 22:19:37'),
(17, 25, 'shortlisted', 'interview', 8, 'employer', NULL, '2026-10-15 22:20:04'),
(18, 25, 'interview', 'hired', 8, 'employer', 'Employment contract signed. Onboarding process initiated. Target start date: November 20, 2026 at 12:00PM. Congrats!', '2026-10-15 22:20:57'),
(19, 25, 'hired', 'shortlisted', 8, 'employer', 'For testing purposes.', '2026-10-18 12:15:55'),
(20, 30, 'pending', 'under_review', 2, 'employer', 'asdasd', '2026-10-26 07:58:58'),
(21, 30, 'under_review', 'shortlisted', 2, 'employer', 'fdsfgsdfg', '2026-10-26 07:59:48'),
(22, 36, 'pending', 'under_review', 20, 'employer', 'Resume successfully received and initial screening complete. Candidate meets the basic required qualifications for the IT Assistant role. Profile passed to the hiring manager for a deeper technical review.', '2026-11-03 06:38:31'),
(23, 36, 'under_review', 'shortlisted', 20, 'employer', NULL, '2026-11-03 06:40:44'),
(24, 36, 'shortlisted', 'interview', 20, 'employer', NULL, '2026-11-03 06:42:46'),
(25, 36, 'interview', 'hired', 20, 'employer', 'Candidate successfully hired. Start date is finalized for [Date]. Informing the IT team to begin provisioning their laptop and creating system credentials.', '2026-11-03 06:45:00'),
(38, 79, 'pending', 'rejected', 21, 'employer', 'Application Status: Assistant Pastry Baker — The Daily Slice Pastry Shop & Cafe\nDear Applicant, thank you for applying for the Assistant Pastry Baker position at The Daily Slice Pastry Shop & Cafe through the SanTrabaho placement system. After a careful review of all applicants, we regret to inform you that we will not be moving forward with your application at this time as we have selected candidates whose specific experience more closely matches our immediate operational demands.', '2026-11-07 16:10:03'),
(39, 80, 'pending', 'under_review', 21, 'employer', 'as', '2026-11-07 16:17:34'),
(40, 80, 'under_review', 'shortlisted', 21, 'employer', 'asdfasd', '2026-11-07 16:17:43'),
(41, 80, 'shortlisted', 'interview', 21, 'employer', NULL, '2026-11-07 16:18:07'),
(42, 80, 'interview', 'hired', 21, 'employer', 'asdfasdf', '2026-11-07 16:18:19');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(10) UNSIGNED NOT NULL,
  `admin_name` varchar(201) NOT NULL,
  `admin_role` enum('super_admin','staff_admin') NOT NULL,
  `module` enum('verification','job_approval','referrals','general') NOT NULL,
  `action` varchar(50) NOT NULL,
  `target_type` varchar(30) NOT NULL,
  `target_id` int(10) UNSIGNED DEFAULT NULL,
  `target_label` varchar(255) DEFAULT NULL,
  `description` varchar(500) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `admin_id`, `admin_name`, `admin_role`, `module`, `action`, `target_type`, `target_id`, `target_label`, `description`, `ip_address`, `created_at`) VALUES
(1, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-07 02:58:07'),
(2, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-10 13:10:45'),
(3, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-10 13:13:42'),
(4, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-10 13:21:07'),
(5, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-10 15:03:19'),
(6, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '203.189.116.236', '2026-10-12 03:58:22'),
(7, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '122.53.56.228', '2026-10-14 04:58:33'),
(8, 4, 'Nikko Fadul', 'staff_admin', 'general', 'auth.login', 'admin', 4, 'Nikko Fadul', 'Logged in to the PESO Staff Portal', '122.53.56.228', '2026-10-14 05:02:20'),
(9, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '122.53.56.228', '2026-10-14 05:11:55'),
(10, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '122.53.56.228', '2026-10-15 04:13:37'),
(11, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 24, 'barangay_certificate', 'Approved document \"barangay_certificate\" of Villa Fria Howling Services Co.', '122.53.56.228', '2026-10-15 04:42:34'),
(12, 1, 'PESO Manager', 'super_admin', 'verification', 'employer.approve', 'employer', 17, 'Villa Fria Howling Services Co.', 'Approved employer verification', '122.53.56.228', '2026-10-15 04:42:45'),
(13, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.approve', 'job', 38, 'Truck Driver', 'Approved job posting', '122.53.56.228', '2026-10-15 04:58:49'),
(14, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-15 12:56:50'),
(15, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.delete', 'requirement', 27, 'BIR', 'Deleted document requirement \"BIR\"', '112.208.184.69', '2026-10-15 12:58:16'),
(16, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.delete', 'requirement', 27, NULL, 'Deleted document requirement', '112.208.184.69', '2026-10-15 12:58:17'),
(17, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.create', 'requirement', 35, 'BIR Certificate', 'Added document requirement \"BIR Certificate\"', '112.208.184.69', '2026-10-15 12:59:21'),
(18, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.create', 'requirement', 36, 'Business Permit', 'Added document requirement \"Business Permit\"', '112.208.184.69', '2026-10-15 12:59:43'),
(19, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.create', 'requirement', 37, 'SEC Registration', 'Added document requirement \"SEC Registration\"', '112.208.184.69', '2026-10-15 12:59:58'),
(20, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 27, 'bir_certificate', 'Approved document \"bir_certificate\" of Santa Rosa Manufacturing Inc.', '112.208.184.69', '2026-10-15 13:57:35'),
(21, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 25, 'business_permit', 'Approved document \"business_permit\" of Santa Rosa Manufacturing Inc.', '112.208.184.69', '2026-10-15 13:57:38'),
(22, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 26, 'sec_registration', 'Approved document \"sec_registration\" of Santa Rosa Manufacturing Inc.', '112.208.184.69', '2026-10-15 13:57:41'),
(23, 1, 'PESO Manager', 'super_admin', 'verification', 'employer.approve', 'employer', 18, 'Santa Rosa Manufacturing Inc.', 'Approved employer verification', '112.208.184.69', '2026-10-15 13:57:43'),
(24, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '149.30.139.199', '2026-10-15 15:11:53'),
(25, 1, 'PESO Manager', 'super_admin', 'verification', 'document.reject', 'document', 14, 'barangay_certificate', 'Rejected document \"barangay_certificate\" of Golden Skillet Ware hub', '149.30.139.199', '2026-10-15 15:36:06'),
(26, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-15 21:17:58'),
(27, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-15 21:21:54'),
(28, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '149.30.139.199', '2026-10-15 23:48:39'),
(29, 1, 'PESO Manager', 'super_admin', 'verification', 'employer.approve', 'employer', 19, 'FoodTrip Star', 'Approved employer verification', '175.158.218.221', '2026-10-16 02:03:56'),
(30, 1, 'PESO Manager', 'super_admin', 'referrals', 'referral.create', 'referral', 32, 'Dolores Villegas → Truck Driver', 'Referred a jobseeker to a job posting', '175.158.218.221', '2026-10-16 02:16:25'),
(31, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-18 12:12:14'),
(32, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '203.189.116.236', '2026-10-23 07:49:57'),
(33, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.create', 'requirement', 38, 'BIR', 'Added document requirement \"BIR\"', '203.189.116.236', '2026-10-23 07:51:03'),
(34, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.create', 'requirement', 39, 'DTI Certificate', 'Added document requirement \"DTI Certificate\"', '203.189.116.236', '2026-10-23 07:51:22'),
(35, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.create', 'requirement', 40, 'Business Permit', 'Added document requirement \"Business Permit\"', '203.189.116.236', '2026-10-23 07:51:29'),
(36, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '203.189.116.236', '2026-10-23 07:57:57'),
(37, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.approve', 'job', 41, 'Assistant Mechanic', 'Approved job posting', '203.189.116.236', '2026-10-23 07:58:20'),
(38, 1, 'PESO Manager', 'super_admin', 'referrals', 'referral.create', 'referral', 35, 'Arvin Adriano → Assistant Mechanic', 'Referred a jobseeker to a job posting', '203.189.116.236', '2026-10-23 08:00:36'),
(39, 1, 'PESO Manager', 'super_admin', 'general', 'announcement.create', 'announcement', 5, 'Sta Rosa Job Fair', 'Created announcement', '203.189.116.236', '2026-10-23 08:07:13'),
(40, 1, 'PESO Manager', 'super_admin', 'general', 'announcement.update', 'announcement', 5, 'Sta Rosa Job Fair', 'Updated announcement', '203.189.116.236', '2026-10-23 08:08:26'),
(41, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.approve', 'job', 39, 'Production Operator', 'Approved job posting', '203.189.116.236', '2026-10-23 08:09:12'),
(42, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-24 15:52:35'),
(43, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-25 03:23:43'),
(44, 5, 'John Emmanuel Paliza', 'staff_admin', 'general', 'auth.lockout', 'admin', 5, 'John Emmanuel Paliza', 'Account temporarily locked after repeated failed login attempts', '112.208.184.69', '2026-10-25 03:25:39'),
(45, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '112.208.184.69', '2026-10-25 03:34:56'),
(46, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-25 09:55:34'),
(47, 1, 'PESO Manager', 'super_admin', 'general', 'skill.create', 'skill', 29, 'Test', 'Added skill \"Test\"', '112.208.184.69', '2026-10-25 13:09:17'),
(48, 1, 'PESO Manager', 'super_admin', 'general', 'skill.delete', 'skill', 29, 'Test', 'Deleted unused skill \"Test\"', '112.208.184.69', '2026-10-25 13:09:27'),
(49, 1, 'PESO Manager', 'super_admin', 'general', 'skill.create', 'skill', 30, 'Coding', 'Added skill \"Coding\"', '112.208.184.69', '2026-10-25 13:12:22'),
(50, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '112.208.184.69', '2026-10-25 14:34:53'),
(51, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-25 14:35:21'),
(52, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.reject', 'job', 42, 'IT Assistant', 'Rejected job posting. Reason: No banner', '112.208.184.69', '2026-10-25 15:00:47'),
(53, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '203.189.116.236', '2026-10-26 06:36:34'),
(54, 1, 'PESO Manager', 'super_admin', 'general', 'skill.create', 'skill', 31, 'adfasdf', 'Added skill \"adfasdf\"', '203.189.116.236', '2026-10-26 06:41:51'),
(55, 1, 'PESO Manager', 'super_admin', 'general', 'skill.delete', 'skill', 31, 'adfasdf', 'Deleted unused skill \"adfasdf\"', '203.189.116.236', '2026-10-26 06:42:02'),
(56, 5, 'John Emmanuel Paliza', 'staff_admin', 'general', 'auth.lockout', 'admin', 5, 'John Emmanuel Paliza', 'Account temporarily locked after repeated failed login attempts', '203.189.116.236', '2026-10-26 06:44:06'),
(57, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '175.158.218.160', '2026-10-26 07:52:57'),
(58, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '175.158.218.160', '2026-10-26 07:54:01'),
(59, 1, 'PESO Manager', 'super_admin', 'general', 'report.download', 'report', NULL, 'LMI Report', 'Downloaded LMI Report (2026-10-01 to 2026-10-26)', '175.158.218.160', '2026-10-26 08:00:40'),
(60, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '131.226.104.51', '2026-10-26 09:18:22'),
(61, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.approve', 'job', 43, 'IT Assistant', 'Approved job posting', '131.226.104.51', '2026-10-26 09:20:12'),
(62, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '131.226.104.51', '2026-10-26 09:21:57'),
(63, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '131.226.104.51', '2026-10-26 09:22:23'),
(64, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '131.226.104.51', '2026-10-26 09:22:39'),
(65, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '131.226.104.51', '2026-10-26 09:30:27'),
(66, 1, 'PESO Manager', 'super_admin', 'general', 'report.download', 'report', NULL, 'LMI Report', 'Downloaded LMI Report (2026-10-01 to 2026-10-26)', '131.226.104.51', '2026-10-26 09:30:43'),
(67, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '149.30.139.199', '2026-10-28 06:53:14'),
(68, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-10-29 01:57:21'),
(69, 1, 'PESO Manager', 'super_admin', 'general', 'report.download', 'report', NULL, 'LMI Report', 'Downloaded LMI Report (2026-10-01 to 2026-10-28)', '112.208.184.69', '2026-10-29 01:58:36'),
(70, 1, 'PESO Manager', 'super_admin', 'general', 'report.download', 'report', NULL, 'LMI Report', 'Downloaded LMI Report (2026-10-01 to 2026-10-29)', '112.208.184.69', '2026-10-29 02:05:21'),
(71, 1, 'PESO Manager', 'super_admin', 'general', 'report.download', 'report', NULL, 'LMI Report', 'Downloaded LMI Report (2026-10-01 to 2026-10-29)', '112.208.184.69', '2026-10-29 02:07:01'),
(72, 1, 'PESO Manager', 'super_admin', 'general', 'report.download', 'report', NULL, 'LMI Report', 'Downloaded LMI Report (2026-10-01 to 2026-10-29)', '112.208.184.69', '2026-10-29 02:10:34'),
(73, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '112.208.184.69', '2026-10-29 04:32:26'),
(74, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-11-01 23:17:25'),
(75, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '122.53.56.228', '2026-11-03 06:02:33'),
(76, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 28, 'barangay_certificate', 'Approved document \"barangay_certificate\" of PNJ Innovations', '122.53.56.228', '2026-11-03 06:05:05'),
(77, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 29, 'bir', 'Approved document \"bir\" of PNJ Innovations', '122.53.56.228', '2026-11-03 06:05:09'),
(78, 1, 'PESO Manager', 'super_admin', 'verification', 'employer.approve', 'employer', 20, 'PNJ Innovations', 'Approved employer verification', '122.53.56.228', '2026-11-03 06:05:36'),
(79, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.approve', 'job', 44, 'IT Support', 'Approved job posting', '122.53.56.228', '2026-11-03 06:15:32'),
(80, 1, 'PESO Manager', 'super_admin', 'general', 'announcement.update', 'announcement', 5, 'Sta Rosa Job Fair', 'Updated announcement', '122.53.56.228', '2026-11-03 06:58:56'),
(81, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-11-03 15:11:33'),
(82, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '112.208.184.69', '2026-11-03 15:20:07'),
(83, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-11-03 15:23:19'),
(84, 1, 'PESO Manager', 'super_admin', 'general', 'report.download', 'report', NULL, 'LMI Report', 'Downloaded LMI Report (2026-10-01 to 2026-11-04)', '112.208.184.69', '2026-11-03 21:51:05'),
(85, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.207.215.219', '2026-11-04 05:21:08'),
(86, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.207.215.219', '2026-11-04 06:09:25'),
(87, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.delete', 'requirement', 32, 'BIR Registration', 'Deleted document requirement \"BIR Registration\"', '112.207.215.219', '2026-11-04 06:10:50'),
(88, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-11-04 15:13:24'),
(89, 1, 'PESO Manager', 'super_admin', 'verification', 'logo.approve', 'employer', 20, 'PNJ Innovations', 'Approved company logo', '112.208.184.69', '2026-11-04 15:25:05'),
(90, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '131.226.102.37', '2026-11-05 00:27:05'),
(91, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '131.226.102.37', '2026-11-05 00:27:38'),
(92, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '131.226.102.101', '2026-11-05 01:38:00'),
(93, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.create', 'requirement', 41, 'BIR Certificate', 'Added document requirement \"BIR Certificate\"', '131.226.102.101', '2026-11-05 01:40:10'),
(94, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.create', 'requirement', 42, 'DTI Certificate', 'Added document requirement \"DTI Certificate\"', '131.226.102.101', '2026-11-05 01:40:20'),
(95, 1, 'PESO Manager', 'super_admin', 'verification', 'requirement.create', 'requirement', 43, 'Business Permit', 'Added document requirement \"Business Permit\"', '131.226.102.101', '2026-11-05 01:40:29'),
(96, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 30, 'barangay_certificate', 'Approved document \"barangay_certificate\" of The Daily Slice Pastry Shop & Cafe', '131.226.102.101', '2026-11-05 01:51:00'),
(97, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 31, 'bir_certificate', 'Approved document \"bir_certificate\" of The Daily Slice Pastry Shop & Cafe', '131.226.102.101', '2026-11-05 01:51:04'),
(98, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 32, 'business_permit', 'Approved document \"business_permit\" of The Daily Slice Pastry Shop & Cafe', '131.226.102.101', '2026-11-05 01:51:13'),
(99, 1, 'PESO Manager', 'super_admin', 'verification', 'document.approve', 'document', 33, 'dti_certificate', 'Approved document \"dti_certificate\" of The Daily Slice Pastry Shop & Cafe', '131.226.102.101', '2026-11-05 01:51:30'),
(100, 1, 'PESO Manager', 'super_admin', 'verification', 'employer.approve', 'employer', 21, 'The Daily Slice Pastry Shop & Cafe', 'Approved employer verification', '131.226.102.101', '2026-11-05 01:51:45'),
(101, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.approve', 'job', 45, 'Assistant Pastry Baker', 'Approved job posting', '131.226.102.101', '2026-11-05 01:56:46'),
(102, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.approve', 'job', 45, 'Assistant Pastry Baker', 'Approved job posting', '131.226.102.101', '2026-11-05 02:17:37'),
(103, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '131.226.102.101', '2026-11-05 02:44:14'),
(104, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-11-07 16:04:40'),
(105, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.approve', 'job', 46, 'Assistant Pastry Baker', 'Approved job posting', '112.208.184.69', '2026-11-07 16:04:50'),
(106, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '104.28.194.104', '2026-11-08 06:28:53'),
(107, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-11-09 01:02:48'),
(108, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '112.208.184.69', '2026-11-09 01:04:14');
INSERT INTO `audit_logs` (`id`, `admin_id`, `admin_name`, `admin_role`, `module`, `action`, `target_type`, `target_id`, `target_label`, `description`, `ip_address`, `created_at`) VALUES
(109, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.207.215.219', '2026-11-10 09:35:56'),
(110, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.184.69', '2026-11-10 15:38:54'),
(111, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '131.226.107.210', '2026-11-17 05:39:23'),
(112, 1, 'PESO Manager', 'super_admin', 'job_approval', 'job.approve', 'job', 47, 'Try', 'Approved job posting', '131.226.107.210', '2026-11-17 05:40:34'),
(113, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '131.226.107.210', '2026-11-17 05:40:38'),
(114, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '122.53.56.228', '2026-11-18 04:26:19'),
(115, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.189.93', '2026-11-30 02:32:07'),
(116, 1, 'PESO Manager', 'super_admin', 'general', 'auth.logout', 'admin', 1, 'PESO Manager', 'Logged out of the PESO Staff Portal', '112.208.189.93', '2026-11-30 07:17:12'),
(117, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.189.93', '2026-11-30 07:18:24'),
(118, 1, 'PESO Manager', 'super_admin', 'general', 'auth.login', 'admin', 1, 'PESO Manager', 'Logged in to the PESO Staff Portal', '112.208.189.93', '2026-11-30 10:18:19'),
(119, 1, 'PESO Manager', 'super_admin', 'general', 'report.download', 'report', NULL, 'LMI Report', 'Downloaded LMI Report (2026-11-01 to 2026-11-30)', '112.208.189.93', '2026-11-30 10:18:57');

-- --------------------------------------------------------

--
-- Table structure for table `employers`
--

CREATE TABLE `employers` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `industry` varchar(100) NOT NULL,
  `business_address` varchar(255) NOT NULL,
  `tin_business_reg` varchar(100) DEFAULT NULL,
  `company_website` varchar(255) DEFAULT NULL,
  `pending_changes` text DEFAULT NULL,
  `contact_person` varchar(150) NOT NULL,
  `contact_position` varchar(100) DEFAULT NULL,
  `contact` varchar(15) NOT NULL,
  `contact_email` varchar(255) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `pending_logo_path` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `verification_status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `verification_remarks` text DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `account_status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `is_profile_complete` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employers`
--

INSERT INTO `employers` (`id`, `company_name`, `industry`, `business_address`, `tin_business_reg`, `company_website`, `pending_changes`, `contact_person`, `contact_position`, `contact`, `contact_email`, `logo_path`, `pending_logo_path`, `email`, `password`, `google_id`, `verification_status`, `verification_remarks`, `is_verified`, `account_status`, `is_profile_complete`, `created_at`, `updated_at`) VALUES
(1, 'Laguna Prime BPO Solutions Inc.', 'IT / BPO / Professional Services', '3F Rosal Business Center, Santa Rosa-Tagaytay Road, Brgy. Balibago, Santa Rosa, Laguna', '614-624-762-000', NULL, NULL, 'Patricia Andaya', 'HR Manager', '09183998698', 'recruitment@lagunaprimebpo.com', 'uploads/employer_logos/1/a73fd89d38de243d9220bdd812c4d46e.jfif', NULL, 'hr@lagunaprimebpo.com', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-07-08 01:15:00', '2026-10-03 02:21:45'),
(2, 'Pixelforge Digital Studio', 'IT / BPO / Professional Services', 'Unit 204, Mabini Corporate Plaza, National Highway, Brgy. Tagapo, Santa Rosa, Laguna', '869-891-700-000', NULL, NULL, 'Rafael Villareal', 'Managing Director', '09563091141', 'recruitment@pixelforgestudio.ph', 'uploads/employer_logos/2/1aa316c59607a856271ea0d50c5fc531.jfif', NULL, 'hr@pixelforgestudio.ph', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-07-19 06:40:00', '2026-10-03 02:24:05'),
(3, 'MabuhayMart Supermarket Corp.', 'Retail / Wholesale / Trading', 'Manila South Road, Brgy. Dila, Santa Rosa, Laguna', '934-801-602-000', NULL, NULL, 'Rowena Dimaculangan', 'HR Supervisor', '09955364556', 'recruitment@mabuhaymart.com.ph', 'uploads/employer_logos/3/3d1cba6f5177c4fb9d86cc87c6696dd1.jfif', NULL, 'hr@mabuhaymart.com.ph', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-07-12 02:05:00', '2026-10-03 02:25:43'),
(4, 'Casa Rosa Hotel & Restaurant', 'Food & Beverage / Hospitality', 'Old National Highway, Brgy. Pulong Santa Cruz, Santa Rosa, Laguna', '753-178-840-000', NULL, NULL, 'Jocelyn Baltazar', 'HR Officer', '09351884472', 'recruitment@casarosahotel.com.ph', 'uploads/employer_logos/4/01f3d523d492269e175d8c9a42ca5b3b.jfif', NULL, 'hr@casarosahotel.com.ph', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-07-25 03:30:00', '2026-10-03 02:26:35'),
(5, 'Sinag Builders & Engineering Corp.', 'Construction / Engineering', 'Lot 12 Blk 3, Industrial Road, Brgy. Don Jose, Santa Rosa, Laguna', '833-691-416-000', NULL, NULL, 'Engr. Ronaldo Salazar', 'Project Manager', '09175576169', 'recruitment@sinagbuilders.com.ph', 'uploads/employer_logos/5/e9d0c7cabf554edd11cdeaa5b4613b83.jfif', NULL, 'hr@sinagbuilders.com.ph', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-08-02 00:50:00', '2026-10-03 17:55:01'),
(6, 'Laguna Life Care Medical Center', 'Healthcare / Medical Services', 'Rizal Boulevard, Brgy. Dita, Santa Rosa, Laguna', '988-219-535-000', NULL, NULL, 'Marites Evangelista', 'HR Head', '09669768469', 'recruitment@lagunalifecare.com.ph', 'uploads/employer_logos/6/332475dd7466d1608640151023e9497d.jfif', NULL, 'hr@lagunalifecare.com.ph', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-08-06 05:20:00', '2026-10-03 02:28:53'),
(7, 'Bright Horizon Learning Academy', 'Education / Academe', 'Sampaguita St., Brgy. Malitlit, Santa Rosa, Laguna', '630-924-125-000', NULL, NULL, 'Dr. Elena Marasigan', 'School Administrator', '09773208196', 'recruitment@brighthorizon.edu.ph', 'uploads/employer_logos/7/ec98b25af18e91daa993b8791f59357a.jfif', NULL, 'hr@brighthorizon.edu.ph', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-08-11 01:45:00', '2026-10-03 02:30:10'),
(8, 'Pinoy WorkForce Manpower Services', 'Local Private Manpower Agency', '2F Villareal Building, Brgy. Sinalhan, Santa Rosa, Laguna', '593-334-970-000', NULL, NULL, 'Noel Panganiban', 'Recruitment Manager', '09187784864', 'recruitment@pinoyworkforce.com.ph', 'uploads/employer_logos/8/c59b851f0234eebcea92d3db0a121f95.jfif', NULL, 'hr@pinoyworkforce.com.ph', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-07-15 07:10:00', '2026-10-03 02:31:53'),
(9, 'Silangan Precision Manufacturing Corp.', 'Others', 'Lot 5, Phase 2, Silangan Industrial Estate, Brgy. Don Jose, Santa Rosa, Laguna', '613-815-590-000', NULL, NULL, 'Angelica Tolentino', 'HR & Admin Manager', '09456344002', 'recruitment@silangan-precision.com.ph', 'uploads/employer_logos/9/cc9f14a9c02f5db417e744f1e9a3fe01.jfif', NULL, 'hr@silangan-precision.com.ph', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-07-30 02:25:00', '2026-10-03 02:33:27'),
(10, 'Kalayaan Hardware & Trading', 'Retail / Wholesale / Trading', 'Blk 8 Lot 3, Mabuhay Homes, Brgy. Caingin, Santa Rosa, Laguna', '771-711-569-000', NULL, NULL, 'Danilo Macalintal', 'Owner', '09667534778', 'kalayaanhardware.sta.rosa@gmail.com', NULL, NULL, 'kalayaanhardware.sta.rosa@gmail.com', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'verified', NULL, 1, 'active', 1, '2026-09-14 08:35:00', '2026-10-05 04:35:14'),
(12, 'Golden Skillet Ware hub', 'Food & Beverage / Hospitality', 'Brgy. Tagapo', '123456789', NULL, NULL, 'Johnny', 'All Around', '09123456789', 'johnny.sins@gmail.com', 'uploads/employer_logos/12/40d22bbaf8ddeb0466ecbc4897a97bdd.jpg', NULL, 'itsaussiegomez@gmail.com', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 'pending', NULL, 1, 'active', 0, '2026-10-02 05:13:58', '2026-10-06 02:41:12'),
(14, 'Dela Paz Manufacturing Inc.', 'Construction / Engineering', 'Barangay Pooc', '0234-2345-4567-4231', NULL, NULL, 'Jisocof', 'HR Manager', '09283734859', 'jisocof587@abowned.com', NULL, NULL, 'jisocof587@abowned.com', '$2y$12$iPneOvk722m3cInEGmJgUOUgh1UoElUE.9tWOspgmPyRhv82PYtqm', NULL, 'verified', NULL, 1, 'active', 0, '2026-10-04 01:28:04', '2026-10-05 04:34:48'),
(15, 'Villa fria hauling services', 'Others', 'Brgy Pulong Sta Cruz, filsyn compound', '811-931-149-00000', 'Nothing', NULL, 'Richelle Batayon', 'Chief Operator', '09150741875', 'richellebatayon713@gmail.com', NULL, NULL, 'richellebatayon713@gmail.com', '$2y$12$NPZUMwpMDLkMcnC72lNZqe7/BzehOsENo0ufAXydIHqWZ037aPtQ6', NULL, 'verified', NULL, 1, 'active', 0, '2026-10-05 01:32:40', '2026-10-05 04:34:55'),
(17, 'Villa Fria Howling Services Co.', 'Others', 'Bel Air, Pulong Sta. Cruz, City of Santa Rosa, Laguna, 4026', '000-123-456-789', 'villafriaco.com', NULL, 'Patrick Claud', 'HR Representative', '09121567943', 'hr.pjclaud@gmail.com', NULL, NULL, '1-230296@asiatech.edu.ph', '$2y$12$o/2HB/tS9dgeMoK5G0PRuuyO6rOts3JMyzdtZ9iDlQyvdv76ygjsS', NULL, 'verified', NULL, 1, 'active', 0, '2026-10-15 04:28:20', '2026-10-15 04:42:45'),
(18, 'Santa Rosa Manufacturing Inc.', 'Manufacturing', 'Barangay Tagapo, Santa Rosa Laguna', '0000-1230-4560-0000', 'www.santra.com.ph', NULL, 'John Doe', 'HR Manager', '09498987968', 'sadoci3084@iconcubic.com', NULL, NULL, 'sadoci3084@iconcubic.com', '$2y$12$NF9glYqAYqoXZJe8lVG.AergAt33TRfsHAOI35xaJxFN7fWhWTNgu', NULL, 'verified', NULL, 1, 'active', 0, '2026-10-15 12:21:03', '2026-10-15 13:57:43'),
(19, 'FoodTrip Star', 'Food & Beverage / Hospitality', 'Golden CIty, Dila, Sta.Rosa', '123456789159', NULL, NULL, 'Patrick John B. Claud', 'Owner', '09701123541', 'patrickjohnbclaud@gmail.com', NULL, NULL, '1-230348@asiatech.edu.ph', '$2y$12$Ps0Vz5f68QcORSimvSeGV.rEDsld1koLQnWcHC2VJV9rt0vfj.xZO', NULL, 'verified', NULL, 1, 'active', 0, '2026-10-15 23:40:52', '2026-10-16 02:03:56'),
(20, 'PNJ Innovations', 'IT / BPO / Professional Services', 'Brgy. Tagapo, Santa Rosa City, Laguna, 4026', '123 123 1245', NULL, NULL, 'Nikko Fadul', 'IT Support', '09123456789', 'nikkofadul13@gmail.com', 'uploads/employer_logos/20/ce346f66c59eeb5c2a5a70dabe741bc7.jpg', NULL, 'nikkofadul13@gmail.com', '$2y$12$BYflX.9xsuIZ21aLh2RjgOZWaWgHS9ltpoewRmhJdEfBWXP0BG0/S', NULL, 'verified', NULL, 1, 'active', 0, '2026-11-03 05:54:43', '2026-11-04 15:25:05'),
(21, 'The Daily Slice Pastry Shop & Cafe', 'Food & Beverage / Hospitality', 'Ground Floor, Solenad 3, Nuvali, Brgy. Don Jose, Santa Rosa City, Laguna', '123-456-789-000', 'thedailyslice.com', NULL, 'John Doe', 'HR Operation Manager', '09171234567', 'martylex7@gmail.com', NULL, NULL, 'martylex7@gmail.com', '$2y$12$bikETnYZ6s7qeq.ETqBPju.0sULCAb53pacZXByAb4aNFIID.H0EK', NULL, 'verified', NULL, 1, 'active', 0, '2026-11-05 01:48:43', '2026-11-05 01:51:45');

-- --------------------------------------------------------

--
-- Table structure for table `employer_documents`
--

CREATE TABLE `employer_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `employer_id` int(10) UNSIGNED NOT NULL,
  `uploaded_by` enum('employer','admin') NOT NULL DEFAULT 'employer',
  `document_type` varchar(100) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_size` int(10) UNSIGNED NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employer_documents`
--

INSERT INTO `employer_documents` (`id`, `employer_id`, `uploaded_by`, `document_type`, `file_path`, `file_name`, `file_size`, `status`, `remarks`, `uploaded_at`, `reviewed_at`, `reviewed_by`) VALUES
(14, 12, 'employer', 'barangay_certificate', 'uploads/employer_docs/12/barangay_certificate_1790918260.pdf', 'PatrickClaud_RESUME.docx.pdf', 77256, 'pending', NULL, '2026-10-02 05:17:41', '2026-10-15 15:36:06', 1),
(15, 12, 'employer', 'fda_certificate', 'uploads/employer_docs/12/fda_certificate_1790918262.pdf', 'PatrickClaud_RESUME.docx.pdf', 77256, 'approved', NULL, '2026-10-02 05:17:43', '2026-10-02 05:19:18', 1),
(16, 12, 'employer', 'nfa_rice', 'uploads/employer_docs/12/nfa_rice_1790918262.pdf', 'PatrickClaud_RESUME.docx.pdf', 77256, 'approved', NULL, '2026-10-02 05:17:43', '2026-10-02 05:19:36', 1),
(20, 12, 'employer', 'bir', 'uploads/employer_docs/12/bir_1790922306.pdf', 'PatrickClaud_RESUME.docx.pdf', 77256, 'pending', NULL, '2026-10-02 06:25:08', NULL, NULL),
(21, 12, 'employer', 'pampadulas', 'uploads/employer_docs/12/pampadulas_1790922407.pdf', 'PatrickClaud_RESUME.docx.pdf', 77256, 'pending', NULL, '2026-10-02 06:26:48', NULL, NULL),
(24, 17, 'employer', 'barangay_certificate', 'uploads/employer_docs/17/barangay_certificate_1792039337.pdf', 'Sample PDF requirement.pdf', 15043, 'approved', NULL, '2026-10-15 04:42:19', '2026-10-15 04:42:34', 1),
(25, 18, 'employer', 'business_permit', 'uploads/employer_docs/18/business_permit_1792069783.pdf', 'Business Permit.pdf', 63044, 'approved', NULL, '2026-10-15 13:09:43', '2026-10-15 13:57:38', 1),
(26, 18, 'employer', 'sec_registration', 'uploads/employer_docs/18/sec_registration_1792069783.pdf', 'SEC Registration.pdf', 63044, 'approved', NULL, '2026-10-15 13:09:43', '2026-10-15 13:57:41', 1),
(27, 18, 'employer', 'bir_certificate', 'uploads/employer_docs/18/bir_certificate_1792069783.pdf', 'BIR Certificate.pdf', 63044, 'approved', NULL, '2026-10-15 13:09:43', '2026-10-15 13:57:35', 1),
(28, 20, 'employer', 'barangay_certificate', 'uploads/employer_docs/20/barangay_certificate_1793685564.pdf', 'Sample Requirements.pdf', 1202, 'approved', NULL, '2026-11-03 05:59:25', '2026-11-03 06:05:05', 1),
(29, 20, 'employer', 'bir', 'uploads/employer_docs/20/bir_1793685564.pdf', 'Sample Requirements.pdf', 1202, 'approved', NULL, '2026-11-03 05:59:25', '2026-11-03 06:05:09', 1),
(30, 21, 'employer', 'barangay_certificate', 'uploads/employer_docs/21/barangay_certificate_1793843416.pdf', 'Barangay Clearance Certificate.pdf', 225790, 'approved', NULL, '2026-11-05 01:50:18', '2026-11-05 01:51:00', 1),
(31, 21, 'employer', 'bir_certificate', 'uploads/employer_docs/21/bir_certificate_1793843416.pdf', 'BIR Certificate of Registration.pdf', 134562, 'approved', NULL, '2026-11-05 01:50:18', '2026-11-05 01:51:04', 1),
(32, 21, 'employer', 'business_permit', 'uploads/employer_docs/21/business_permit_1793843416.pdf', 'Business Permit (Mayor\'s Permit).pdf', 149087, 'approved', NULL, '2026-11-05 01:50:17', '2026-11-05 01:51:13', 1),
(33, 21, 'employer', 'dti_certificate', 'uploads/employer_docs/21/dti_certificate_1793843416.pdf', 'DTI Certificate of Business Name Registration.pdf', 182897, 'approved', NULL, '2026-11-05 01:50:17', '2026-11-05 01:51:30', 1);

-- --------------------------------------------------------

--
-- Table structure for table `employer_document_requirements`
--

CREATE TABLE `employer_document_requirements` (
  `id` int(10) UNSIGNED NOT NULL,
  `org_type` varchar(100) DEFAULT NULL,
  `applies_to_all` tinyint(1) NOT NULL DEFAULT 0,
  `document_name` varchar(255) NOT NULL,
  `document_key` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employer_document_requirements`
--

INSERT INTO `employer_document_requirements` (`id`, `org_type`, `applies_to_all`, `document_name`, `document_key`, `description`, `is_required`, `created_by`, `created_at`) VALUES
(4, 'Retail Manufacturing', 0, 'Barangay Certificate', '', 'For barangay verification.', 1, 1, '2026-08-16 17:11:40'),
(15, 'Retail / Wholesale / Trading', 1, 'Barangay Certificate', 'barangay_certificate', NULL, 1, 1, '2026-08-17 04:01:23'),
(17, 'Food & Beverage / Hospitality', 1, 'Barangay Certificate', 'barangay_certificate', NULL, 1, 1, '2026-08-17 04:01:23'),
(18, 'Construction / Engineering', 1, 'Barangay Certificate', 'barangay_certificate', NULL, 1, 1, '2026-08-17 04:01:23'),
(19, 'Healthcare / Medical Services', 1, 'Barangay Certificate', 'barangay_certificate', NULL, 1, 1, '2026-08-17 04:01:23'),
(20, 'Education / Academe', 1, 'Barangay Certificate', 'barangay_certificate', NULL, 1, 1, '2026-08-17 04:01:23'),
(22, 'Local Private Manpower Agency', 1, 'Barangay Certificate', 'barangay_certificate', NULL, 1, 1, '2026-08-17 04:01:23'),
(23, 'Overseas Recruitment Agency', 1, 'Barangay Certificate', 'barangay_certificate', NULL, 1, 1, '2026-08-17 04:01:23'),
(24, 'Others', 1, 'Barangay Certificate', 'barangay_certificate', NULL, 1, 1, '2026-08-17 04:01:23'),
(25, 'IT / BPO / Professional Services', 0, 'Barangay Certificate', 'barangay_certificate', 'For Barangay Address Verification Purposes', 1, 1, '2026-08-17 15:48:35'),
(26, 'IT / BPO / Professional Services', 0, 'BIR', 'bir', NULL, 1, 1, '2026-08-17 15:48:39'),
(35, 'Manufacturing', 0, 'BIR Certificate', 'bir_certificate', 'Official tax document certifying that the company is registered with the government for tax compliance and legal invoicing.', 1, 1, '2026-10-15 12:59:21'),
(36, 'Manufacturing', 0, 'Business Permit', 'business_permit', 'Document issued by the Local Government Unit (LGU) authorizing the company to legally operate its factory within the city or municipality.', 1, 1, '2026-10-15 12:59:43'),
(37, 'Manufacturing', 0, 'SEC Registration', 'sec_registration', 'Certificate that proves a company is legally registered as a corporation or partnership in the Philippines.', 1, 1, '2026-10-15 12:59:58'),
(38, 'Others', 0, 'BIR', 'bir', NULL, 1, 1, '2026-10-23 07:51:03'),
(39, 'Others', 0, 'DTI Certificate', 'dti_certificate', NULL, 1, 1, '2026-10-23 07:51:22'),
(40, 'Others', 0, 'Business Permit', 'business_permit', NULL, 1, 1, '2026-10-23 07:51:29'),
(41, 'Food & Beverage / Hospitality', 0, 'BIR Certificate', 'bir_certificate', NULL, 1, 1, '2026-11-05 01:40:10'),
(42, 'Food & Beverage / Hospitality', 0, 'DTI Certificate', 'dti_certificate', NULL, 1, 1, '2026-11-05 01:40:20'),
(43, 'Food & Beverage / Hospitality', 0, 'Business Permit', 'business_permit', NULL, 1, 1, '2026-11-05 01:40:29');

-- --------------------------------------------------------

--
-- Table structure for table `jobseekers`
--

CREATE TABLE `jobseekers` (
  `id` int(10) UNSIGNED NOT NULL,
  `fname` varchar(100) NOT NULL,
  `lname` varchar(100) NOT NULL,
  `mname` varchar(100) DEFAULT NULL,
  `suffix` varchar(20) DEFAULT NULL,
  `bdate` date DEFAULT NULL,
  `gender` enum('Male','Female') DEFAULT NULL,
  `street` varchar(255) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `contact` varchar(15) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `account_status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `is_profile_complete` tinyint(1) NOT NULL DEFAULT 0,
  `education_level` enum('High School','Vocational','College Level','Bachelor''s Degree','Master''s Degree') NOT NULL DEFAULT 'High School',
  `experience_years` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `resume_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jobseekers`
--

INSERT INTO `jobseekers` (`id`, `fname`, `lname`, `mname`, `suffix`, `bdate`, `gender`, `street`, `barangay`, `city`, `province`, `contact`, `email`, `password`, `google_id`, `is_verified`, `account_status`, `is_profile_complete`, `education_level`, `experience_years`, `resume_path`, `created_at`, `updated_at`) VALUES
(1, 'Romeo', 'Gatdula', 'Macasaet', NULL, '2004-08-05', 'Male', 'Purok 7, Masagana St.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09290911417', 'romeo.gatdula04@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 4, NULL, '2026-09-10 06:28:56', '2026-09-14 20:28:56'),
(2, 'Jan Carlo', 'Macasaet', 'Quizon', NULL, '2005-04-26', 'Male', 'Purok 4, Mabuhay St.', 'Macabling', 'Santa Rosa', 'Laguna', '09999768469', 'macasaet.jancarlo2005@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-09-13 02:15:17', '2026-09-16 01:46:17'),
(3, 'Maricel', 'Navarro', 'Bernardo', NULL, '1993-01-28', 'Female', '246 Kalayaan St.', 'Dita', 'Santa Rosa', 'Laguna', '09553440029', 'navarro.maricel93@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 4, NULL, '2026-09-02 05:19:10', '2026-09-06 19:42:10'),
(4, 'Erwin', 'De Guzman', 'Hizon', NULL, '2005-05-25', 'Male', '100 Maligaya St.', 'Kanluran', 'Santa Rosa', 'Laguna', '09217010798', 'erwin.deguzman@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-28 22:25:09', '2026-09-01 13:15:09'),
(5, 'Raymond', 'Valdez', 'Salazar', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09633601610', 'rvaldez83@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-20 08:33:49', '2026-08-20 08:33:49'),
(6, 'Elaine', 'Navarro', 'Buenaventura', NULL, '1989-07-21', 'Female', '36 Kalayaan St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09183208073', 'navarro.elaine@gmail.com', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-09-12 12:01:11', '2026-10-03 16:42:53'),
(7, 'Grace', 'Panganiban', 'Dimaculangan', NULL, '1995-02-16', 'Female', 'Purok 7, Narra St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09203301756', 'grace_panganiban@hotmail.com', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-08-25 05:55:42', '2026-10-03 16:38:18'),
(8, 'Carlo', 'Hernandez', 'Abad', NULL, '1999-08-18', 'Male', 'Blk 11 Lot 6, Mabuhay Homes', 'Aplaya', 'Santa Rosa', 'Laguna', '09351064600', 'carlo.hernandez@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-09-05 22:28:56', '2026-09-07 17:33:56'),
(9, 'Adrianne', 'Soriano', 'Zamora', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09365414659', 'adrianne.soriano70@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-07-28 12:48:54', '2026-07-28 12:48:54'),
(10, 'Zenaida', 'Macasaet', 'Macaraeg', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09778642300', 'zmacasaet96@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-27 04:38:09', '2026-08-27 04:38:09'),
(11, 'Rico', 'Ocampo', 'Hizon', NULL, '1995-10-20', 'Male', '87 Mabuhay Ext.', 'Banay-banay', 'Cabuyao', 'Laguna', '09216538453', 'rocampo95@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 1, NULL, '2026-08-25 04:41:12', '2026-08-26 06:25:12'),
(12, 'Ana Marie', 'Ocampo', 'Castillo', NULL, '1996-12-01', 'Female', 'Purok 6, Mahogany St.', 'Macabling', 'Santa Rosa', 'Laguna', '09660668828', 'anamarie.ocampo@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 1, NULL, '2026-08-26 00:28:07', '2026-08-26 22:41:07'),
(13, 'Ace', 'Zabala', NULL, NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09208051543', 'ace_zabala2002@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-09-07 01:29:53', '2026-09-07 01:29:53'),
(14, 'Felicia', 'Navarro', 'Faustino', NULL, '1996-09-05', 'Female', '64 Mahogany Ext.', 'Balibago', 'Santa Rosa', 'Laguna', '09353256885', 'fnavarro96@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 8, NULL, '2026-08-30 02:39:40', '2026-09-03 10:20:40'),
(15, 'Dominic', 'Cabrera', 'Navarro', NULL, '1997-08-08', 'Male', 'Blk 19 Lot 15, Palm Grove Subd.', 'Dita', 'Santa Rosa', 'Laguna', '09540856517', 'dominic_cabrera@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-01 22:38:55', '2026-08-03 11:10:55'),
(16, 'Francine', 'Carandang', NULL, NULL, '1997-03-08', 'Female', 'Blk 21 Lot 12, Greenfields Subd.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09653801253', 'carandang.francine1997@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-22 12:49:49', '2026-08-25 21:19:49'),
(17, 'Jerome', 'Nepomuceno', 'Manalo', NULL, '1996-03-15', 'Male', 'Purok 1, Sto. Nino St.', 'Ibaba', 'Santa Rosa', 'Laguna', '09210754735', 'jnepomuceno96@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-31 05:52:15', '2026-09-03 22:04:15'),
(18, 'Giselle', 'Magsino', 'Latoza', NULL, '1979-01-31', 'Female', '312 Sampaguita St.', 'Ibaba', 'Santa Rosa', 'Laguna', '09177336882', 'giselle_magsino28@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 10, NULL, '2026-09-06 05:42:11', '2026-09-09 22:38:11'),
(19, 'Vergel', 'Fernandez', 'Concepcion', NULL, '1987-02-22', 'Male', '235 Quezon St.', 'Macabling', 'Santa Rosa', 'Laguna', '09270226978', 'vergel.fernandez@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-17 04:29:11', '2026-08-18 00:27:11'),
(20, 'Fatima', 'Bautista', 'Domingo', NULL, '2003-05-01', 'Female', '254 Sampaguita St.', 'Caingin', 'Santa Rosa', 'Laguna', '09532866753', 'fbautista03@hotmail.com', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-05 03:48:34', '2026-10-03 16:40:30'),
(21, 'Hazel', 'Zamora', NULL, NULL, '1997-02-16', 'Female', 'Blk 12 Lot 16, Villa Rosa Subd.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09202835769', 'hazel_zamora1997@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 2, NULL, '2026-08-13 12:26:41', '2026-08-18 05:17:41'),
(22, 'Oscar', 'Alvarez', 'Panganiban', NULL, '1972-05-24', 'Male', '87 Narra St.', 'Balibago', 'Santa Rosa', 'Laguna', '09170198152', 'oalvarez@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-22 04:11:20', '2026-08-27 00:06:20'),
(23, 'Ariel', 'Catapang', 'Dimalanta', NULL, '2002-10-09', 'Male', 'Blk 25 Lot 14, Bayanihan Village', 'Aplaya', 'Santa Rosa', 'Laguna', '09175982819', 'acatapang2002@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 4, NULL, '2026-07-27 05:09:28', '2026-07-29 11:58:28'),
(24, 'Oscar', 'Cabrera', 'Castillo', NULL, '2003-08-11', 'Male', 'Blk 29 Lot 23, Hillcrest Subd.', 'Macabling', 'Santa Rosa', 'Laguna', '09630370412', 'oscar.cabrera@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-07-22 22:36:55', '2026-07-26 22:21:55'),
(25, 'Raymond', 'Ilagan', 'Salvador', NULL, '2005-07-03', 'Male', 'Blk 18 Lot 7, Garden Heights', 'Caingin', 'Santa Rosa', 'Laguna', '09985642710', 'rilagan@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 0, NULL, '2026-09-04 00:54:25', '2026-09-08 23:50:25'),
(26, 'Orlando', 'Faustino', 'Dela Cruz', NULL, '2003-09-06', 'Male', 'Blk 10 Lot 20, Bayanihan Village', 'Pooc', 'Santa Rosa', 'Laguna', '09779248005', 'orlandofaustino03@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 4, NULL, '2026-08-26 08:38:47', '2026-08-29 05:20:47'),
(27, 'Bea', 'Umali', 'Cruz', NULL, '2007-04-05', 'Female', 'Blk 27 Lot 11, Hillcrest Subd.', 'Macabling', 'Santa Rosa', 'Laguna', '09991647744', 'umali.bea2007@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-26 13:55:13', '2026-08-26 18:10:13'),
(28, 'Reynaldo', 'Panganiban', 'Baltazar', NULL, '1997-06-26', 'Male', '90 Mabuhay St.', 'Ibaba', 'Santa Rosa', 'Laguna', '09360934269', 'reynaldopanganiban97@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 2, NULL, '2026-09-03 05:15:15', '2026-09-06 03:29:15'),
(29, 'Rose Ann', 'Dela Cruz', 'Vergara', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09659650133', 'roseanndelacruz1986@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-22 03:01:14', '2026-08-22 03:01:14'),
(30, 'Carlo', 'Aquino', 'Navarro', NULL, '2000-04-22', 'Male', 'Purok 7, Acacia St.', 'Balibago', 'Santa Rosa', 'Laguna', '09772761138', 'aquino.carlo2000@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 0, NULL, '2026-09-11 22:52:15', '2026-09-12 12:32:15'),
(31, 'Marites', 'Adriano', 'Alvarez', NULL, '2001-04-18', 'Female', '128 Maligaya St.', 'Dila', 'Santa Rosa', 'Laguna', '09205202994', 'madriano@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-27 11:42:49', '2026-08-30 18:40:49'),
(32, 'Oscar', 'Villegas', 'Oliveros', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09364419303', 'oscar_villegas77@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-12 23:19:40', '2026-08-12 23:19:40'),
(33, 'Adrianne', 'Maranan', 'Macalintal', NULL, '1971-05-11', 'Female', '180 Narra St.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09997056709', 'adrianne.maranan91@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-18 03:34:08', '2026-08-20 08:04:08'),
(34, 'Kevin', 'San Jose', 'Yap', NULL, '1993-08-12', 'Male', 'Blk 3 Lot 4, Greenfields Subd.', 'Malitlit', 'Santa Rosa', 'Laguna', '09666027804', 'sanjose.kevin1993@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-08-11 12:10:56', '2026-08-13 00:46:56'),
(35, 'Tessa', 'Umali', 'Adriano', NULL, '2000-11-09', 'Female', '78 Sampaguita St.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09452401376', 'tessa.umali00@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-07-25 11:00:00', '2026-07-28 14:30:00'),
(36, 'Neil', 'Valdez', 'Dimaculangan', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09611929480', 'neil_valdez@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-07-31 04:22:12', '2026-07-31 04:22:12'),
(37, 'Nathaniel', 'Marasigan', 'De Leon', NULL, '2005-11-28', 'Male', 'Blk 14 Lot 3, Lakeview Homes', 'Kanluran', 'Santa Rosa', 'Laguna', '09753800530', 'nmarasigan13@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-09-01 00:40:44', '2026-09-02 06:38:44'),
(38, 'Felix', 'Bondoc', 'Latoza', NULL, '1993-03-17', 'Male', 'Purok 7, Rizal St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09557090727', 'bondoc.felix16@hotmail.com', '$2y$10$Spyt3U22o1YEMvSWdws/kOKFykNchCuojKwxICaZ1vey4WOA6gxea', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-04 14:43:50', '2026-11-04 16:20:17'),
(39, 'Rose Ann', 'Macasaet', 'Pascual', NULL, '1999-02-15', 'Female', '189 Sampaguita St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09678997453', 'rmacasaet@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-05 13:23:58', '2026-08-09 23:06:58'),
(40, 'Lyka', 'Flores', 'Corpuz', NULL, '1996-09-12', 'Female', '215 Bonifacio St.', 'Macabling', 'Santa Rosa', 'Laguna', '09204108235', 'lyka_flores@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 5, NULL, '2026-08-02 01:17:10', '2026-08-06 11:20:10'),
(41, 'Ana', 'Aguilar', 'Flores', NULL, '2004-09-09', 'Female', 'Purok 6, Mabini St.', 'Balibago', 'Santa Rosa', 'Laguna', '09755200700', 'ana_aguilar04@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-04 02:37:29', '2026-08-05 08:34:29'),
(42, 'Bernadette', 'De Guzman', 'Villanueva', NULL, '1974-10-31', 'Female', 'Blk 1 Lot 8, Garden Heights', 'Balibago', 'Santa Rosa', 'Laguna', '09290040300', 'bdeguzman74@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-07-26 02:17:59', '2026-07-28 02:21:59'),
(43, 'Manuel', 'San Jose', 'Lopez', NULL, '2000-06-03', 'Male', '261 Bonifacio St.', 'Caingin', 'Santa Rosa', 'Laguna', '09973370271', 'manuel_sanjose@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-09-06 23:25:33', '2026-09-10 09:17:33'),
(44, 'Danica', 'Hernandez', 'Magsino', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09284812417', 'danicahernandez49@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-16 06:11:32', '2026-08-16 06:11:32'),
(45, 'Vicente', 'Bautista', 'Vergara', NULL, '1999-09-17', 'Male', 'Blk 6 Lot 17, Lakeview Homes', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09560950601', 'vicente_bautista1999@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-08-20 02:43:03', '2026-08-20 10:14:03'),
(46, 'Wendy', 'Latoza', 'Abad', NULL, '2003-05-20', 'Female', '330 Mabuhay St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09211961213', 'wendy_latoza03@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-17 03:42:08', '2026-08-19 09:23:08'),
(47, 'Danica', 'Alcantara', NULL, NULL, '1975-11-22', 'Female', '249 Bonifacio St.', 'Dita', 'Santa Rosa', 'Laguna', '09977112433', 'dalcantara75@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-08-17 06:00:13', '2026-08-17 08:15:13'),
(48, 'Ricardo', 'Aguilar', 'Perez', NULL, '2002-11-21', 'Male', '60 Mabuhay St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09284190823', 'ricardo_aguilar@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-31 00:12:03', '2026-09-01 01:30:03'),
(49, 'Jessa', 'Enriquez', 'Lacson', NULL, '2005-09-28', 'Female', '147 Del Pilar St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09352764129', 'enriquez.jessa40@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 1, NULL, '2026-09-18 00:35:40', '2026-09-20 16:30:00'),
(50, 'Gloria', 'Cruz', 'Salvador', NULL, '1992-04-20', 'Female', 'Blk 17 Lot 15, Bayanihan Village', 'Don Jose', 'Santa Rosa', 'Laguna', '09276877109', 'gloria_cruz52@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 0, NULL, '2026-07-19 05:25:30', '2026-07-20 14:49:30'),
(51, 'Christopher', 'Villegas', 'De Leon', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09773962209', 'christopher_villegas04@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-21 09:42:53', '2026-08-21 09:42:53'),
(52, 'Jasper', 'Padilla', 'Faustino', NULL, '2003-11-26', 'Male', '81 Maligaya Ext.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09672984427', 'jasper_padilla@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-08-08 22:20:26', '2026-08-13 18:08:26'),
(53, 'Renz', 'Abad', 'Adriano', NULL, '2003-03-31', 'Male', '310 Kalayaan St.', 'Pulo', 'Cabuyao', 'Laguna', '09562521899', 'renz.abad@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-08-17 08:56:19', '2026-08-20 17:36:19'),
(54, 'Jomar', 'Padilla', 'Enriquez', NULL, '1989-08-14', 'Male', '88 Acacia St.', 'Caingin', 'Santa Rosa', 'Laguna', '09545798371', 'padilla.jomar89@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-30 12:44:17', '2026-09-03 15:01:17'),
(55, 'Princess', 'Ocampo', 'Quizon', NULL, '2003-06-21', 'Female', '267 Acacia St.', 'Balibago', 'Santa Rosa', 'Laguna', '09204810133', 'princess.ocampo03@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 4, NULL, '2026-08-04 06:54:14', '2026-08-07 04:49:14'),
(56, 'Angelo', 'Aquino', 'Carandang', NULL, '1977-04-03', 'Male', '343 Rosal St.', 'Pooc', 'Santa Rosa', 'Laguna', '09672102549', 'angelo.aquino1977@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-28 05:15:50', '2026-09-01 22:03:50'),
(57, 'Albert', 'Macaraeg', 'Enriquez', NULL, '2004-05-06', 'Male', 'Purok 3, Del Pilar St.', 'Macabling', 'Santa Rosa', 'Laguna', '09357448059', 'amacaraeg2004@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 4, NULL, '2026-09-09 05:34:16', '2026-09-13 11:56:16'),
(58, 'Mary Grace', 'Abad', 'Ignacio', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09276698143', 'marygraceabad00@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-07-16 07:11:00', '2026-07-16 07:11:00'),
(59, 'Abigail', 'Panganiban', 'Oliveros', NULL, '2003-10-29', 'Female', 'Blk 14 Lot 3, Lakeview Homes', 'Don Jose', 'Santa Rosa', 'Laguna', '09754069563', 'abigail.panganiban@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 2, NULL, '2026-08-31 09:53:00', '2026-09-04 17:41:00'),
(60, 'Julius', 'Fernandez', 'Corpuz', NULL, '2001-12-06', 'Male', 'Blk 11 Lot 5, Southville Subd.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09650257978', 'julius.fernandez01@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 5, NULL, '2026-09-13 00:31:11', '2026-09-17 10:10:11'),
(61, 'Sarah', 'Reyes', 'Latoza', NULL, '2003-12-28', 'Female', '328 Maligaya St.', 'Don Jose', 'Santa Rosa', 'Laguna', '09610887853', 'sarah.reyes@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-19 05:01:12', '2026-08-22 04:12:12');
INSERT INTO `jobseekers` (`id`, `fname`, `lname`, `mname`, `suffix`, `bdate`, `gender`, `street`, `barangay`, `city`, `province`, `contact`, `email`, `password`, `google_id`, `is_verified`, `account_status`, `is_profile_complete`, `education_level`, `experience_years`, `resume_path`, `created_at`, `updated_at`) VALUES
(62, 'Jose', 'Andrada', 'Adriano', NULL, '2002-03-08', 'Male', '260 Acacia St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09954579101', 'andrada.jose2002@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-08-03 08:45:24', '2026-08-05 21:43:24'),
(63, 'Karen', 'Magsino', 'Navarro', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09194732312', 'kmagsino@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-09-08 01:57:11', '2026-09-08 01:57:11'),
(64, 'Jomar', 'Alvarez', 'Reyes', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09363359183', 'jomar_alvarez13@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-10 00:59:55', '2026-08-10 00:59:55'),
(65, 'Mariel', 'Maranan', 'Bondoc', NULL, '1976-09-10', 'Female', 'Blk 12 Lot 3, Greenfields Subd.', 'Dila', 'Santa Rosa', 'Laguna', '09776269583', 'mmaranan1976@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 1, NULL, '2026-08-30 23:35:32', '2026-09-03 01:16:32'),
(66, 'Helen', 'Flores', 'Zabala', NULL, '2002-08-09', 'Female', 'Blk 12 Lot 11, Hillcrest Subd.', 'Aplaya', 'Santa Rosa', 'Laguna', '09982234888', 'helenflores@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-22 10:11:18', '2026-08-25 09:33:18'),
(67, 'Mary Joy', 'Sarmiento', 'Santos', NULL, '2003-11-26', 'Female', 'Purok 3, Rosal St.', 'Pooc', 'Santa Rosa', 'Laguna', '09994474451', 'maryjoy_sarmiento73@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-03 07:17:52', '2026-08-06 18:28:52'),
(68, 'Sherwin', 'Umali', 'Domingo', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09185183761', 'sherwinumali@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-13 08:15:29', '2026-08-13 08:15:29'),
(69, 'Gerald', 'Ocampo', 'Catapang', NULL, '1993-04-06', 'Male', 'Purok 3, Quezon St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09614368043', 'gerald.ocampo6@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 2, NULL, '2026-08-29 15:17:28', '2026-08-30 09:57:28'),
(70, 'Francine', 'Tolentino', 'Ilagan', NULL, '1984-10-02', 'Female', '178 Sampaguita St.', 'Macabling', 'Santa Rosa', 'Laguna', '09633299077', 'francine.tolentino@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 4, NULL, '2026-09-15 09:34:45', '2026-09-17 14:43:45'),
(71, 'Bernadette', 'Tanada', 'Hizon', NULL, '2004-08-27', 'Female', '97 Mahogany St.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09213659660', 'bernadettetanada2004@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 1, NULL, '2026-07-26 08:51:53', '2026-07-27 23:27:53'),
(72, 'Cedric', 'Dela Cruz', 'Domingo', 'Jr.', '2004-11-09', 'Male', 'Purok 2, Sampaguita St.', 'Aplaya', 'Santa Rosa', 'Laguna', '09207820540', 'cdelacruz@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-07-15 06:11:12', '2026-07-19 06:51:12'),
(73, 'Maricel', 'Villegas', 'Dimaculangan', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09564726001', 'maricelvillegas@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-20 01:18:56', '2026-08-20 01:18:56'),
(74, 'Norma', 'Zamora', 'Andrada', NULL, '1993-12-31', 'Female', 'Blk 17 Lot 22, Mabuhay Homes', 'Macabling', 'Santa Rosa', 'Laguna', '09179937974', 'norma_zamora@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'suspended', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-08 02:11:08', '2026-08-12 12:49:08'),
(75, 'Marvin', 'Ulep', 'Ilagan', NULL, '1994-01-29', 'Male', '245 Maligaya St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09298653519', 'marvin.ulep94@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 10, NULL, '2026-07-25 00:45:40', '2026-07-27 18:28:40'),
(76, 'Kenneth', 'Rivera', 'Gonzales', NULL, '2004-08-25', 'Male', 'Purok 6, Sto. Nino St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09365492845', 'kennethrivera@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-06 08:47:05', '2026-08-08 05:33:05'),
(77, 'Arvin', 'Adriano', 'Castillo', NULL, '1996-04-06', 'Male', '10 Rizal Ext.', 'Malusak', 'Santa Rosa', 'Laguna', '09358103524', 'adriano.arvin96@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 7, NULL, '2026-08-30 06:42:30', '2026-09-02 01:49:30'),
(78, 'Nathalie', 'Castillo', NULL, NULL, '2000-11-29', 'Female', 'Blk 12 Lot 9, Hillcrest Subd.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09611237628', 'castillo.nathalie@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-09-11 03:01:25', '2026-09-13 09:51:25'),
(79, 'James', 'Flores', 'Castillo', NULL, '1995-04-29', 'Male', '73 Rosal Ext.', 'Don Jose', 'Santa Rosa', 'Laguna', '09952825070', 'james.flores95@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-14 01:20:55', '2026-08-14 19:46:55'),
(80, 'Jun', 'San Jose', 'Aguilar', 'Jr.', '1983-06-25', 'Male', '96 Sampaguita Ext.', 'Tagapo', 'Santa Rosa', 'Laguna', '09289285100', 'junsanjose73@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-07-28 12:07:45', '2026-07-30 02:08:45'),
(81, 'Sherwin', 'Baltazar', 'Padilla', NULL, '1990-08-01', 'Male', '61 Luna St.', 'Aplaya', 'Santa Rosa', 'Laguna', '09981168728', 'sbaltazar@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-09-07 01:00:44', '2026-09-07 11:04:44'),
(82, 'Helen', 'Nepomuceno', 'Delos Santos', NULL, '1992-03-09', 'Female', '113 Mahogany St.', 'Aplaya', 'Santa Rosa', 'Laguna', '09299491190', 'nepomuceno.helen@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-28 09:24:24', '2026-08-28 14:07:24'),
(83, 'Miguel', 'De Leon', 'Carandang', NULL, '1992-04-08', 'Male', '80 Rizal St.', 'Dila', 'Santa Rosa', 'Laguna', '09284076415', 'migueldeleon1992@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-08-12 13:37:23', '2026-08-13 09:37:23'),
(84, 'Lovely', 'Garcia', 'Reyes', NULL, '2000-03-16', 'Female', 'Blk 15 Lot 5, Hillcrest Subd.', 'Ibaba', 'Santa Rosa', 'Laguna', '09207224599', 'lgarcia@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-09-02 15:02:41', '2026-09-03 03:38:41'),
(85, 'Kristine', 'Zabala', 'Ignacio', NULL, '2007-04-11', 'Female', '28 Quezon Ext.', 'Malitlit', 'Santa Rosa', 'Laguna', '09359656799', 'kzabala@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-07-27 09:07:36', '2026-07-27 14:42:36'),
(86, 'Kathleen', 'Garcia', 'Ocampo', NULL, '2001-01-09', 'Female', 'Purok 4, Acacia St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09187773944', 'kathleen.garcia@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-09 00:49:35', '2026-08-13 00:35:35'),
(87, 'Ian', 'Baltazar', 'Lopez', NULL, '2003-03-15', 'Male', 'Blk 13 Lot 8, Mabuhay Homes', 'Aplaya', 'Santa Rosa', 'Laguna', '09534626857', 'ianbaltazar@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-07-27 14:23:18', '2026-07-30 05:21:18'),
(88, 'Ace', 'Adriano', 'Mercado', NULL, '1995-03-23', 'Male', 'Blk 14 Lot 17, Southville Subd.', 'Macabling', 'Santa Rosa', 'Laguna', '09653427556', 'ace.adriano@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-07-18 04:55:30', '2026-07-19 09:53:30'),
(89, 'Arnel', 'Ramos', 'Magsino', NULL, '2005-12-17', 'Male', '331 Quezon St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09992853959', 'arnel_ramos@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-08-05 03:05:03', '2026-08-05 10:19:03'),
(90, 'Sherwin', 'Gonzales', 'Dimaculangan', NULL, '1988-11-07', 'Male', 'Purok 2, Acacia St.', 'Caingin', 'Santa Rosa', 'Laguna', '09959654620', 'sgonzales42@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-08-27 23:16:01', '2026-08-29 05:20:01'),
(91, 'Lea', 'Quizon', 'Maranan', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09548636780', 'lea.quizon55@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-11 11:25:51', '2026-08-11 11:25:51'),
(92, 'Nerissa', 'Jimenez', 'Gatdula', NULL, '1999-08-26', 'Female', 'Blk 11 Lot 23, Villa Rosa Subd.', 'Market Area', 'Santa Rosa', 'Laguna', '09359007514', 'nerissajimenez@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-24 09:04:40', '2026-08-26 03:26:40'),
(93, 'Angelica', 'Enriquez', 'Castillo', NULL, '1993-06-09', 'Female', '50 Narra St.', 'Pooc', 'Santa Rosa', 'Laguna', '09453025441', 'angelicaenriquez@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 1, NULL, '2026-08-12 22:29:48', '2026-08-16 05:45:48'),
(94, 'Rachelle', 'Lacson', 'Tanada', NULL, '2003-03-02', 'Female', 'Purok 5, Masagana St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09759486402', 'lacson.rachelle@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-09-15 04:22:14', '2026-09-18 03:12:14'),
(95, 'Jenelyn', 'Yap', 'Tanada', NULL, '2007-10-03', 'Female', 'Purok 7, Kalayaan St.', 'Pooc', 'Santa Rosa', 'Laguna', '09458461957', 'jenelynyap2007@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-24 03:36:50', '2026-08-27 15:33:50'),
(96, 'Angelica', 'Cabrera', 'Bondoc', NULL, '2002-02-01', 'Female', '140 Bonifacio St.', 'Balibago', 'Santa Rosa', 'Laguna', '09537438903', 'angelicacabrera@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-07-17 23:56:17', '2026-07-20 20:08:17'),
(97, 'Darwin', 'Ignacio', 'Salvador', NULL, '1993-10-10', 'Male', '19 Ilang-Ilang St.', 'Dila', 'Santa Rosa', 'Laguna', '09615540819', 'dignacio93@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-06 06:28:47', '2026-08-06 23:25:47'),
(98, 'Giselle', 'Hernandez', 'Enriquez', NULL, '1995-06-30', 'Female', '2 Sampaguita St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09352304054', 'giselle.hernandez95@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-30 23:27:33', '2026-09-02 09:04:33'),
(99, 'Wendy', 'Aguilar', 'Dimalanta', NULL, '2005-09-12', 'Female', '87 Quezon St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09672579081', 'aguilar.wendy05@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 3, NULL, '2026-09-12 12:45:23', '2026-09-14 11:27:23'),
(100, 'Ismael', 'Dela Cruz', 'Aguilar', NULL, '1997-12-26', 'Male', 'Blk 9 Lot 8, Mabuhay Homes', 'Pooc', 'Santa Rosa', 'Laguna', '09362531201', 'idelacruz@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-10 14:34:43', '2026-08-12 10:02:43'),
(101, 'Manuel', 'Valdez', 'Macaraeg', NULL, '2007-12-20', 'Male', '301 Mabini St.', 'Caingin', 'Santa Rosa', 'Laguna', '09563046523', 'manuel_valdez@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-09 00:54:02', '2026-08-12 09:17:02'),
(102, 'Bernard', 'Rabago', 'Hizon', NULL, '2002-02-27', 'Male', '192 Rosal St.', 'Caingin', 'Santa Rosa', 'Laguna', '09544604889', 'rabago.bernard02@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-07-24 05:28:33', '2026-07-26 09:24:33'),
(103, 'Hazel', 'Dimaculangan', 'Panganiban', NULL, '1996-07-13', 'Female', '221 Rizal St.', 'Banay-banay', 'Cabuyao', 'Laguna', '09271331114', 'hdimaculangan1996@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-29 04:11:55', '2026-08-29 17:49:55'),
(104, 'Bianca', 'Dizon', 'Sarmiento', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09171391412', 'biancadizon20@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-09-15 02:57:18', '2026-09-15 02:57:18'),
(105, 'Jhon', 'Macasaet', 'Domingo', NULL, '1993-05-12', 'Male', 'Purok 1, Sto. Nino St.', 'Macabling', 'Santa Rosa', 'Laguna', '09996134207', 'macasaet.jhon1993@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-22 04:50:01', '2026-08-24 22:10:01'),
(106, 'Imelda', 'Oliveros', 'Rivera', NULL, '1998-03-19', 'Female', '192 Mahogany St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09366443329', 'ioliveros@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 4, NULL, '2026-08-11 04:47:36', '2026-08-11 21:16:36'),
(107, 'John', 'Tomas', 'Soriano', NULL, '1997-10-11', 'Male', '271 Maligaya St.', 'Dita', 'Santa Rosa', 'Laguna', '09559415536', 'johntomas44@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-17 00:27:25', '2026-08-20 19:03:25'),
(108, 'Norma', 'Lopez', 'Aquino', NULL, '1982-06-11', 'Female', '180 Bonifacio St.', 'Market Area', 'Santa Rosa', 'Laguna', '09178828325', 'norma_lopez1982@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 11, NULL, '2026-08-10 10:03:54', '2026-08-11 01:48:54'),
(109, 'Lovely', 'Tomas', 'Marasigan', NULL, '1995-08-22', 'Female', 'Blk 17 Lot 17, Greenfields Subd.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09978190637', 'tomas.lovely@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-15 03:54:47', '2026-08-18 13:03:47'),
(110, 'Gemma', 'Santos', 'Buenaventura', NULL, '1988-05-05', 'Female', 'Blk 29 Lot 8, Villa Rosa Subd.', 'Malitlit', 'Santa Rosa', 'Laguna', '09458385153', 'gsantos@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 6, NULL, '2026-08-01 07:02:41', '2026-08-05 10:22:41'),
(111, 'Dominic', 'Zamora', 'Bondoc', NULL, '2003-12-17', 'Male', '42 Acacia St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09367850421', 'dominic.zamora@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-08-25 15:26:12', '2026-08-26 11:05:12'),
(112, 'Albert', 'Baltazar', 'Guevarra', NULL, '2002-12-30', 'Male', '35 Mabuhay St.', 'Dila', 'Santa Rosa', 'Laguna', '09562524068', 'baltazar.albert@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-24 00:35:33', '2026-08-24 02:22:33'),
(113, 'Juan Miguel', 'Tomas', 'Fernandez', NULL, '2005-08-07', 'Male', '181 Masagana St.', 'Balibago', 'Santa Rosa', 'Laguna', '09543375578', 'juanmiguel_tomas@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-07-25 00:32:30', '2026-07-29 08:13:30'),
(114, 'Efren', 'Salazar', 'Dimaculangan', NULL, '1984-06-06', 'Male', '248 Narra St.', 'Pooc', 'Santa Rosa', 'Laguna', '09170240944', 'efren.salazar84@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 2, NULL, '2026-07-23 00:56:12', '2026-07-26 16:27:12'),
(115, 'Princess', 'Baltazar', 'Dela Cruz', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09674168370', 'princess_baltazar2000@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-27 06:34:26', '2026-08-27 06:34:26'),
(116, 'Raymond', 'Alcantara', 'Zabala', NULL, '1992-03-17', 'Male', 'Blk 6 Lot 14, Southville Subd.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09363245155', 'alcantara.raymond@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 2, NULL, '2026-08-02 07:51:03', '2026-08-06 04:52:03'),
(117, 'Lyka', 'Cabrera', 'Aguilar', NULL, '1992-01-14', 'Female', 'Purok 1, Rosal St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09530847238', 'cabrera.lyka@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-05 09:01:06', '2026-08-06 02:30:06'),
(118, 'Vicente', 'Faustino', 'Adriano', NULL, '2006-03-29', 'Male', '236 Del Pilar St.', 'Dita', 'Santa Rosa', 'Laguna', '09198787012', 'vfaustino@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 1, NULL, '2026-09-20 02:42:01', '2026-09-20 16:30:00'),
(119, 'Fatima', 'Legaspi', 'Mendoza', NULL, '2004-05-24', 'Female', 'Blk 3 Lot 21, Greenfields Subd.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09952799315', 'fatimalegaspi@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 4, NULL, '2026-08-17 05:42:08', '2026-08-20 21:45:08'),
(120, 'Allan', 'Evangelista', 'Castillo', NULL, '2000-12-29', 'Male', 'Purok 1, Mabuhay St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09564074078', 'evangelista.allan2000@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-04 10:51:08', '2026-08-07 05:55:08'),
(121, 'Michael', 'Domingo', 'Evangelista', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09175764180', 'michael.domingo26@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-07-29 05:48:58', '2026-07-29 05:48:58'),
(122, 'Miguel', 'Villanueva', 'Magsino', 'Jr.', '2006-11-23', 'Male', '206 Masagana St.', 'Dila', 'Santa Rosa', 'Laguna', '09355370867', 'miguelvillanueva@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-17 04:03:17', '2026-08-17 05:49:17');
INSERT INTO `jobseekers` (`id`, `fname`, `lname`, `mname`, `suffix`, `bdate`, `gender`, `street`, `barangay`, `city`, `province`, `contact`, `email`, `password`, `google_id`, `is_verified`, `account_status`, `is_profile_complete`, `education_level`, `experience_years`, `resume_path`, `created_at`, `updated_at`) VALUES
(123, 'Irene', 'Bernardo', 'Catapang', NULL, '1993-08-15', 'Female', '73 Mabini St.', 'Labas', 'Santa Rosa', 'Laguna', '09662264103', 'ibernardo93@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 2, NULL, '2026-08-06 14:44:43', '2026-08-10 22:11:43'),
(124, 'Neil', 'Concepcion', 'Garcia', NULL, '2002-10-05', 'Male', 'Blk 4 Lot 4, Southville Subd.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09216352318', 'neil.concepcion2002@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 1, NULL, '2026-08-09 04:23:12', '2026-08-09 09:30:12'),
(125, 'Sheila', 'Ocampo', 'Faustino', NULL, '2004-03-07', 'Female', '50 Luna St.', 'Ibaba', 'Santa Rosa', 'Laguna', '09995512629', 'socampo53@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-09-13 03:14:42', '2026-09-15 02:16:42'),
(126, 'Angela', 'Oliveros', 'Lopez', NULL, '2006-01-26', 'Female', 'Blk 3 Lot 6, Southville Subd.', 'Don Jose', 'Santa Rosa', 'Laguna', '09977360735', 'aoliveros@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-08-04 15:53:38', '2026-08-06 00:09:38'),
(127, 'Ian', 'Macasaet', 'Hernandez', NULL, '1993-03-03', 'Male', '142 Mabini St.', 'Don Jose', 'Santa Rosa', 'Laguna', '09179492389', 'ian_macasaet93@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 1, NULL, '2026-08-18 04:21:37', '2026-08-22 10:58:37'),
(128, 'Nelson', 'Catapang', 'Mendoza', NULL, '2006-05-10', 'Male', 'Purok 3, Luna St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09955374183', 'catapang.nelson@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-08-21 09:59:16', '2026-08-26 02:03:16'),
(129, 'Cedric', 'Abad', NULL, NULL, '1998-09-28', 'Male', 'Blk 11 Lot 24, Garden Heights', 'Macabling', 'Santa Rosa', 'Laguna', '09217581478', 'cedricabad1998@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 4, NULL, '2026-09-06 04:11:47', '2026-09-08 08:26:47'),
(130, 'Nerissa', 'Tomas', 'Dela Cruz', NULL, '1979-10-04', 'Female', 'Blk 17 Lot 16, Garden Heights', 'Kanluran', 'Santa Rosa', 'Laguna', '09991158560', 'ntomas@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-09-15 23:55:16', '2026-09-18 07:39:16'),
(131, 'Noel', 'Delos Santos', 'Santos', NULL, '1997-10-19', 'Male', 'Blk 27 Lot 6, Garden Heights', 'Dita', 'Santa Rosa', 'Laguna', '09282669757', 'noel_delossantos@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 0, NULL, '2026-08-14 05:08:38', '2026-08-14 22:03:38'),
(132, 'Sheila', 'Ramos', 'Macasaet', NULL, '1981-10-31', 'Female', 'Blk 15 Lot 18, Villa Rosa Subd.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09952474071', 'sheila_ramos@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 3, NULL, '2026-07-28 14:06:03', '2026-07-30 04:54:03'),
(133, 'Nicole', 'Macasaet', 'Salvador', NULL, '2002-05-12', 'Female', 'Blk 19 Lot 10, Hillcrest Subd.', 'Caingin', 'Santa Rosa', 'Laguna', '09354578609', 'nmacasaet@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-10 11:48:05', '2026-08-14 01:33:05'),
(134, 'Erwin', 'Gonzales', 'Bondoc', NULL, '1998-08-19', 'Male', 'Purok 6, Ilang-Ilang St.', 'Don Jose', 'Santa Rosa', 'Laguna', '09661389001', 'erwingonzales1998@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-29 06:09:18', '2026-08-29 07:30:18'),
(135, 'Maria Lourdes', 'San Jose', 'De Guzman', NULL, '1988-11-20', 'Female', 'Blk 24 Lot 14, Lakeview Homes', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09975556584', 'sanjose.marialourdes@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-09-06 01:40:31', '2026-09-08 10:26:31'),
(136, 'Renz', 'Dizon', 'Carandang', NULL, '1999-07-19', 'Male', 'Blk 29 Lot 7, Greenfields Subd.', 'Balibago', 'Santa Rosa', 'Laguna', '09551596998', 'renz.dizon1999@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 3, NULL, '2026-09-07 14:03:04', '2026-09-07 19:23:04'),
(137, 'Denise', 'Dimaculangan', 'Nepomuceno', NULL, '2002-08-05', 'Female', 'Blk 27 Lot 21, Southville Subd.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09350554763', 'denisedimaculangan46@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 1, NULL, '2026-09-07 03:57:50', '2026-09-09 03:28:50'),
(138, 'Ronaldo', 'Dimaculangan', 'Villanueva', NULL, '2003-10-04', 'Male', 'Blk 7 Lot 17, Mabuhay Homes', 'Don Jose', 'Santa Rosa', 'Laguna', '09637145776', 'ronaldo.dimaculangan03@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 1, NULL, '2026-08-27 05:22:25', '2026-08-29 15:52:25'),
(139, 'Ricardo', 'Guevarra', 'Dimalanta', NULL, '2000-08-11', 'Male', '130 Sampaguita St.', 'Dila', 'Santa Rosa', 'Laguna', '09992934899', 'ricardoguevarra2000@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 0, NULL, '2026-07-29 11:23:13', '2026-08-02 07:50:13'),
(140, 'Gabriel', 'Alvarez', 'Ilagan', NULL, '1993-08-29', 'Male', '6 Luna St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09981106319', 'alvarez.gabriel@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 0, NULL, '2026-08-01 12:03:46', '2026-08-02 19:31:46'),
(141, 'Liza', 'Oliveros', 'Villanueva', NULL, '2001-09-10', 'Female', '177 Acacia St.', 'Dita', 'Santa Rosa', 'Laguna', '09186108181', 'liza_oliveros01@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-29 03:49:48', '2026-09-02 06:43:48'),
(142, 'Bianca', 'Macaraeg', 'Maranan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09286277009', 'bianca.macaraeg@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-19 04:13:19', '2026-08-19 04:13:19'),
(143, 'Stephanie', 'Jimenez', 'Mendoza', NULL, '1996-11-14', 'Female', 'Blk 18 Lot 8, Southville Subd.', 'Macabling', 'Santa Rosa', 'Laguna', '09272526536', 'stephanie_jimenez45@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'suspended', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-29 07:42:26', '2026-09-02 07:00:26'),
(144, 'Ma. Theresa', 'Tomas', 'Torres', NULL, '1986-07-10', 'Female', '102 Sampaguita St.', 'Ibaba', 'Santa Rosa', 'Laguna', '09677743298', 'matheresa_tomas31@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'suspended', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-04 02:51:30', '2026-08-08 14:38:30'),
(145, 'Nina', 'Cabrera', 'Rivera', NULL, '2004-04-16', 'Female', '330 Del Pilar St.', 'Dita', 'Santa Rosa', 'Laguna', '09198522136', 'cabrera.nina04@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 1, NULL, '2026-09-12 15:57:09', '2026-09-17 10:27:09'),
(146, 'Trisha', 'Evangelista', 'Dela Cruz', NULL, '2006-09-30', 'Female', 'Purok 1, Del Pilar St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09294242693', 'trisha.evangelista@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 0, NULL, '2026-08-28 05:20:46', '2026-08-31 18:59:46'),
(147, 'Benedict', 'Castillo', 'Dimaculangan', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09563360139', 'benedictcastillo@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-09-12 05:14:33', '2026-09-12 05:14:33'),
(148, 'Karl', 'Oliveros', 'Aquino', NULL, '2003-03-30', 'Male', 'Blk 5 Lot 13, Southville Subd.', 'Malitlit', 'Santa Rosa', 'Laguna', '09180628543', 'oliveros.karl@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-09-02 01:07:18', '2026-09-02 18:02:18'),
(149, 'Vincent', 'Andrada', 'Concepcion', NULL, '1992-01-12', 'Male', 'Blk 28 Lot 5, Hillcrest Subd.', 'Aplaya', 'Santa Rosa', 'Laguna', '09188736135', 'vincent_andrada@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-08-05 01:35:43', '2026-08-07 11:48:43'),
(150, 'Rommel', 'Tanada', NULL, NULL, '2006-12-04', 'Male', '263 Masagana St.', 'Pooc', 'Santa Rosa', 'Laguna', '09350760400', 'rommel_tanada2006@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-09-01 04:10:08', '2026-09-05 18:49:08'),
(151, 'Nelson', 'Macaraeg', 'Ignacio', NULL, '1995-11-15', 'Male', 'Purok 1, Sampaguita St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09367122807', 'nelson.macaraeg57@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 7, NULL, '2026-08-23 12:50:19', '2026-08-28 12:19:19'),
(152, 'Marvin', 'Del Rosario', 'Reyes', NULL, '2001-07-20', 'Male', 'Blk 2 Lot 14, Garden Heights', 'Pooc', 'Santa Rosa', 'Laguna', '09991795532', 'marvin.delrosario@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-12 03:11:42', '2026-08-12 05:55:42'),
(153, 'Erwin', 'Guevarra', 'Evangelista', NULL, '1994-01-25', 'Male', 'Purok 5, Bonifacio St.', 'Bucal', 'Calamba', 'Laguna', '09275117235', 'erwin.guevarra94@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 4, NULL, '2026-08-24 11:13:55', '2026-08-25 13:56:55'),
(154, 'Yvonne', 'Ramos', 'Domingo', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09531942373', 'yvonne.ramos2000@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-09-02 00:09:09', '2026-09-02 00:09:09'),
(155, 'Rose Ann', 'Padilla', 'Tolentino', NULL, '2003-02-06', 'Female', 'Purok 6, Mabini St.', 'Malusak', 'Santa Rosa', 'Laguna', '09610487418', 'roseannpadilla@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 4, NULL, '2026-08-27 14:08:37', '2026-08-31 04:21:37'),
(156, 'Rolando', 'Adriano', 'Latoza', NULL, '2003-08-12', 'Male', '142 Ilang-Ilang St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09989903852', 'radriano68@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-09-02 06:09:21', '2026-09-03 02:32:21'),
(157, 'Janine', 'Macalintal', 'Morales', NULL, '1991-02-20', 'Female', 'Blk 7 Lot 1, Mabuhay Homes', 'Malitlit', 'Santa Rosa', 'Laguna', '09202773073', 'jmacalintal91@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 2, NULL, '2026-09-03 07:31:06', '2026-09-04 06:19:06'),
(158, 'Mario', 'Gonzales', NULL, NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09177941756', 'mariogonzales85@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-07-23 03:06:42', '2026-07-23 03:06:42'),
(159, 'Jasper', 'Nepomuceno', 'Panganiban', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09653532501', 'nepomuceno.jasper56@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-14 08:52:55', '2026-08-14 08:52:55'),
(160, 'Andrea', 'Hernandez', 'Nepomuceno', NULL, '2004-03-15', 'Female', 'Blk 24 Lot 3, Greenfields Subd.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09667424255', 'andrea_hernandez@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-09-03 14:23:50', '2026-09-06 03:26:50'),
(161, 'Alvin', 'Lacson', 'Oliveros', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09530351086', 'alacson84@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-22 04:36:00', '2026-08-22 04:36:00'),
(162, 'Jan Carlo', 'Mendoza', 'Villegas', NULL, '2002-03-12', 'Male', 'Purok 4, Del Pilar St.', 'Pulo', 'Cabuyao', 'Laguna', '09667055558', 'mendoza.jancarlo02@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-09-07 02:37:55', '2026-09-07 13:15:55'),
(163, 'Albert', 'Hizon', 'Guevarra', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09277866385', 'albert.hizon@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-16 12:55:41', '2026-08-16 12:55:41'),
(164, 'Angelica', 'Catapang', 'Aguilar', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09772902806', 'angelica.catapang@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-07-31 13:13:11', '2026-07-31 13:13:11'),
(165, 'Bianca', 'Adriano', 'Carandang', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09539172404', 'bianca_adriano@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-07-16 06:07:49', '2026-07-16 06:07:49'),
(166, 'Nestor', 'Reyes', 'Vergara', NULL, '1991-04-21', 'Male', '314 Bonifacio St.', 'Market Area', 'Santa Rosa', 'Laguna', '09678799151', 'nestor.reyes1991@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-07-17 23:36:11', '2026-07-18 12:25:11'),
(167, 'Sheila', 'Vergara', 'Dela Cruz', NULL, '2005-02-04', 'Female', '85 Narra Ext.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09282658995', 'svergara2005@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-12 02:26:10', '2026-08-17 00:24:10'),
(168, 'Noel', 'Salazar', 'De Leon', NULL, '1997-05-31', 'Male', '54 Del Pilar Ext.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09561244395', 'noelsalazar@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-09-01 09:16:06', '2026-09-03 11:35:06'),
(169, 'Adrianne', 'Ramos', 'Reyes', NULL, '2005-05-29', 'Female', '275 Mabini St.', 'Balibago', 'Santa Rosa', 'Laguna', '09534811335', 'ramos.adrianne@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 2, NULL, '2026-08-28 10:49:37', '2026-09-01 07:23:37'),
(170, 'Ariel', 'Bautista', 'Bautista', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09568482991', 'abautista96@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-20 14:07:07', '2026-08-20 14:07:07'),
(171, 'Kevin', 'Navarro', 'Perez', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09973653546', 'kevin.navarro16@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-30 09:45:15', '2026-08-30 09:45:15'),
(172, 'Carlo', 'Villegas', 'Jimenez', NULL, '2001-12-15', 'Male', 'Blk 21 Lot 4, Southville Subd.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09631149623', 'cvillegas01@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-07-28 07:08:33', '2026-07-29 02:37:33'),
(173, 'Grace', 'San Jose', 'Andrada', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09294763668', 'gracesanjose@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-08 12:52:48', '2026-08-08 12:52:48'),
(174, 'Charlene', 'Aquino', 'Corpuz', NULL, '1989-11-26', 'Female', '205 Luna St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09171660180', 'aquino.charlene@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 3, NULL, '2026-09-08 03:58:29', '2026-09-10 08:45:29'),
(175, 'Arvin', 'Legaspi', 'Rabago', NULL, '2000-06-01', 'Male', 'Blk 17 Lot 23, Bayanihan Village', 'Don Jose', 'Santa Rosa', 'Laguna', '09542732142', 'arvinlegaspi85@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-21 07:02:34', '2026-08-22 02:15:34'),
(176, 'Jhoanna', 'Castillo', 'Salazar', NULL, '2002-07-17', 'Female', '1 Ilang-Ilang St.', 'Pooc', 'Santa Rosa', 'Laguna', '09289572806', 'jhoannacastillo@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-09-04 03:24:25', '2026-09-06 14:37:25'),
(177, 'James', 'Carandang', 'Navarro', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09987028940', 'jamescarandang67@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-04 14:46:27', '2026-08-04 14:46:27'),
(178, 'Christopher', 'Rivera', 'Panganiban', NULL, '1996-06-30', 'Male', '194 Ilang-Ilang St.', 'Balibago', 'Santa Rosa', 'Laguna', '09187669778', 'christopher.rivera1996@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-08-25 01:38:00', '2026-08-26 07:51:00'),
(179, 'Glenn', 'Reyes', 'Hernandez', NULL, '2001-11-15', 'Male', 'Blk 4 Lot 3, Southville Subd.', 'Dila', 'Santa Rosa', 'Laguna', '09214146804', 'glennreyes@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-09-04 07:01:03', '2026-09-08 12:20:03'),
(180, 'Jo Ann', 'Aguilar', 'Magsino', NULL, '1976-10-08', 'Female', 'Purok 6, Sampaguita St.', 'Labas', 'Santa Rosa', 'Laguna', '09186162621', 'joannaguilar40@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-09-09 07:12:28', '2026-09-13 11:11:28'),
(181, 'Joshua', 'Panganiban', 'Dizon', NULL, '1981-03-01', 'Male', '324 Mabini St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09273187216', 'joshuapanganiban1981@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 3, NULL, '2026-07-29 13:10:04', '2026-08-02 05:41:04'),
(182, 'Zenaida', 'Concepcion', 'Rabago', NULL, '1998-11-05', 'Female', '61 Ilang-Ilang Ext.', 'Caingin', 'Santa Rosa', 'Laguna', '09979017057', 'zenaidaconcepcion@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-08 04:57:15', '2026-08-08 09:43:15'),
(183, 'Lester', 'Alcantara', 'Lopez', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09951232946', 'lester_alcantara@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-07-29 23:38:08', '2026-07-29 23:38:08');
INSERT INTO `jobseekers` (`id`, `fname`, `lname`, `mname`, `suffix`, `bdate`, `gender`, `street`, `barangay`, `city`, `province`, `contact`, `email`, `password`, `google_id`, `is_verified`, `account_status`, `is_profile_complete`, `education_level`, `experience_years`, `resume_path`, `created_at`, `updated_at`) VALUES
(184, 'Rodel', 'Ocampo', 'Santos', NULL, '2000-01-19', 'Male', '149 Mabini St.', 'Dila', 'Santa Rosa', 'Laguna', '09455491953', 'ocampo.rodel00@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-18 03:59:21', '2026-08-19 03:25:21'),
(185, 'Allan', 'Guevarra', 'Rabago', NULL, '1996-05-07', 'Male', '246 Mabuhay St.', 'Dita', 'Santa Rosa', 'Laguna', '09654118790', 'allanguevarra96@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 2, NULL, '2026-08-15 12:54:52', '2026-08-18 05:44:52'),
(186, 'Jeffrey', 'Tomas', 'Bondoc', NULL, '2006-10-12', 'Male', 'Blk 24 Lot 2, Lakeview Homes', 'Marinig', 'Cabuyao', 'Laguna', '09652485995', 'jtomas06@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'suspended', 1, 'Vocational', 0, NULL, '2026-08-27 03:20:42', '2026-08-28 02:19:42'),
(187, 'Raymond', 'Dizon', NULL, NULL, '2002-11-17', 'Male', 'Blk 15 Lot 19, Sunrise Homes', 'Halang', 'Calamba', 'Laguna', '09293512366', 'dizon.raymond@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 3, NULL, '2026-09-09 01:04:05', '2026-09-11 09:22:05'),
(188, 'Mark Anthony', 'Perez', 'Aguilar', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09980154650', 'mperez41@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-09-12 03:55:52', '2026-09-12 03:55:52'),
(189, 'Orlando', 'Zamora', 'Umali', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09181405144', 'ozamora1995@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-03 08:17:03', '2026-08-03 08:17:03'),
(190, 'Jay-R', 'Padilla', 'Villegas', 'Jr.', '1995-01-29', 'Male', 'Blk 15 Lot 15, Southville Subd.', 'Macabling', 'Santa Rosa', 'Laguna', '09280548310', 'jayrpadilla@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'suspended', 1, 'Bachelor\'s Degree', 1, NULL, '2026-09-07 08:17:14', '2026-09-08 04:17:14'),
(191, 'Mylene', 'Ilagan', 'Buenaventura', NULL, '2008-02-22', 'Female', 'Blk 28 Lot 12, Villa Rosa Subd.', 'Caingin', 'Santa Rosa', 'Laguna', '09194471217', 'ilagan.mylene@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-16 13:20:16', '2026-08-18 05:07:16'),
(192, 'Ryan', 'Villanueva', 'Enriquez', NULL, '2002-01-11', 'Male', '284 Mahogany St.', 'Halang', 'Calamba', 'Laguna', '09367220136', 'ryan_villanueva@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-07-25 08:37:44', '2026-07-26 21:48:44'),
(193, 'Rhodora', 'Bernardo', 'Guevarra', NULL, '1996-07-26', 'Female', '36 Mabuhay St.', 'Aplaya', 'Santa Rosa', 'Laguna', '09750358469', 'rhodorabernardo@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-08 07:24:48', '2026-08-11 05:19:48'),
(194, 'Efren', 'Macaraeg', 'Navarro', 'III', '2007-05-09', 'Male', 'Blk 18 Lot 12, Mabuhay Homes', 'Caingin', 'Santa Rosa', 'Laguna', '09458071699', 'efrenmacaraeg73@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-28 07:38:08', '2026-08-31 06:01:08'),
(195, 'Hannah', 'Zabala', 'Malabanan', NULL, '1975-07-25', 'Female', 'Purok 6, Sampaguita St.', 'Dila', 'Santa Rosa', 'Laguna', '09557128340', 'hannah_zabala@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 4, NULL, '2026-07-17 05:10:16', '2026-07-20 09:29:16'),
(196, 'Imelda', 'Ignacio', 'Flores', NULL, '1972-06-05', 'Female', '4 Sto. Nino Ext.', 'Don Jose', 'Santa Rosa', 'Laguna', '09350967096', 'imelda.ignacio47@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-01 14:22:41', '2026-08-02 11:44:41'),
(197, 'Jo Ann', 'Gatdula', 'Rivera', NULL, '2003-06-02', 'Female', '222 Mabini St.', 'Market Area', 'Santa Rosa', 'Laguna', '09775766946', 'gatdula.joann@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 4, NULL, '2026-08-03 23:01:50', '2026-08-08 22:47:50'),
(198, 'Rommel', 'Bautista', 'Tanada', NULL, '1988-07-14', 'Male', 'Purok 7, Luna St.', 'Dila', 'Santa Rosa', 'Laguna', '09663365531', 'rommel_bautista1988@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-17 08:54:31', '2026-08-18 01:34:31'),
(199, 'Wilfredo', 'Vergara', 'Macaraeg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09752690656', 'wvergara91@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-26 06:17:52', '2026-08-26 06:17:52'),
(200, 'Jose', 'Vergara', 'Villanueva', NULL, '1998-09-09', 'Male', 'Blk 13 Lot 21, Sunrise Homes', 'Marinig', 'Cabuyao', 'Laguna', '09993887135', 'vergara.jose1998@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 2, NULL, '2026-09-04 15:41:05', '2026-09-07 18:25:05'),
(201, 'Liza', 'Hernandez', 'Sarmiento', NULL, '2002-02-15', 'Female', '105 Masagana St.', 'Dila', 'Santa Rosa', 'Laguna', '09533133384', 'lhernandez2002@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-09-05 03:00:54', '2026-09-08 00:41:54'),
(202, 'Jose Mari', 'Bernardo', 'Corpuz', NULL, '2006-06-19', 'Male', 'Purok 2, Ilang-Ilang St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09563853616', 'josemari_bernardo67@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-20 01:56:46', '2026-08-23 20:44:46'),
(203, 'Monica', 'Magsino', 'Yap', NULL, '1982-08-23', 'Female', '24 Luna St.', 'Caingin', 'Santa Rosa', 'Laguna', '09201521933', 'monica_magsino@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-07-18 15:22:30', '2026-07-22 03:03:30'),
(204, 'Monica', 'Ulep', 'Umali', NULL, '1998-06-13', 'Female', 'Blk 27 Lot 13, Lakeview Homes', 'Sinalhan', 'Santa Rosa', 'Laguna', '09564561110', 'monica_ulep1998@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 3, NULL, '2026-07-31 06:35:44', '2026-08-02 16:25:44'),
(205, 'Francine', 'Santiago', 'Delos Santos', NULL, '1981-03-10', 'Female', '331 Luna St.', 'Balibago', 'Santa Rosa', 'Laguna', '09531605052', 'fsantiago28@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-09-04 00:31:28', '2026-09-08 05:35:28'),
(206, 'Clarence', 'Delos Santos', 'Dizon', 'Jr.', '2000-06-24', 'Male', '305 Sto. Nino St.', 'Labas', 'Santa Rosa', 'Laguna', '09568660266', 'clarencedelossantos2000@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 5, NULL, '2026-08-31 15:10:13', '2026-09-01 20:47:13'),
(207, 'Jocelyn', 'Catapang', 'Dimaculangan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09204349269', 'catapang.jocelyn98@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-07-29 00:15:17', '2026-07-29 00:15:17'),
(208, 'Wilfredo', 'Torres', 'Guevarra', NULL, '1994-07-02', 'Male', '62 Masagana St.', 'Labas', 'Santa Rosa', 'Laguna', '09558644569', 'wilfredo.torres94@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 6, NULL, '2026-08-03 06:37:55', '2026-08-06 00:37:55'),
(209, 'Warren', 'Malabanan', 'Macalintal', NULL, '1990-07-03', 'Male', '242 Del Pilar St.', 'Sala', 'Cabuyao', 'Laguna', '09175076059', 'malabanan.warren@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-14 11:48:20', '2026-08-17 01:41:20'),
(210, 'Belle', 'Garcia', 'Fernandez', NULL, '2004-12-23', 'Female', '164 Maligaya St.', 'Pooc', 'Santa Rosa', 'Laguna', '09775922495', 'garcia.belle04@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-05 11:11:06', '2026-08-06 04:17:06'),
(211, 'Pedro', 'Macasaet', 'Cruz', NULL, '2002-07-25', 'Male', 'Blk 28 Lot 20, Greenfields Subd.', 'Tagapo', 'Santa Rosa', 'Laguna', '09751287673', 'pmacasaet02@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-21 08:06:08', '2026-08-22 21:20:08'),
(212, 'Mario', 'Nepomuceno', 'De Leon', NULL, '2003-02-04', 'Male', '198 Mabini St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09192332931', 'mario.nepomuceno03@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-09-02 04:41:16', '2026-09-04 14:09:16'),
(213, 'Ma. Cristina', 'Santiago', 'Mercado', NULL, '2002-12-22', 'Female', 'Blk 22 Lot 6, Garden Heights', 'Tagapo', 'Santa Rosa', 'Laguna', '09753633370', 'santiago.macristina81@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 1, NULL, '2026-07-20 15:15:28', '2026-07-23 02:36:28'),
(214, 'Jonathan', 'Lopez', 'Alvarez', NULL, '1999-12-06', 'Male', '282 Mabini St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09297943450', 'jonathan_lopez1999@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 4, NULL, '2026-08-07 22:03:06', '2026-08-12 14:01:06'),
(215, 'Rhodora', 'Panganiban', 'Corpuz', NULL, '2002-07-01', 'Female', '237 Sampaguita St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09654573604', 'rpanganiban@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 2, NULL, '2026-08-30 05:47:55', '2026-08-31 15:42:55'),
(216, 'Pedro', 'Zabala', 'Gatdula', NULL, '1993-03-30', 'Male', '157 Rosal St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09533745155', 'pedro.zabala@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-25 15:25:51', '2026-08-25 18:34:51'),
(217, 'Jose Mari', 'Rivera', 'Buenaventura', NULL, '2000-02-09', 'Male', '121 Mabini St.', 'Caingin', 'Santa Rosa', 'Laguna', '09547884665', 'jrivera00@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-08-19 14:39:50', '2026-08-22 14:17:50'),
(218, 'Aldrin', 'Macasaet', 'Abad', 'III', '1972-09-27', 'Male', 'Purok 3, Sto. Nino St.', 'Malamig', 'Binan', 'Laguna', '09777086652', 'aldrin_macasaet@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 3, NULL, '2026-08-08 01:20:25', '2026-08-11 06:37:25'),
(219, 'Patricia', 'Buenaventura', 'Vergara', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09297073166', 'patricia.buenaventura51@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-09 02:51:22', '2026-08-09 02:51:22'),
(220, 'Miguel', 'Macasaet', 'Bernardo', NULL, '1993-10-22', 'Male', '87 Sampaguita Ext.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09208525736', 'miguel_macasaet93@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 5, NULL, '2026-08-24 01:17:38', '2026-08-26 16:31:38'),
(221, 'Anthony', 'Latoza', 'Bernardo', NULL, '1976-01-20', 'Male', 'Blk 16 Lot 6, Villa Rosa Subd.', 'Dita', 'Santa Rosa', 'Laguna', '09273440796', 'anthony_latoza@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-09-03 04:30:11', '2026-09-04 09:13:11'),
(222, 'Joy', 'Santos', 'Zabala', NULL, '1992-08-11', 'Female', '343 Mahogany St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09271768085', 'joy_santos43@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-26 10:20:24', '2026-08-30 19:50:24'),
(223, 'Olivia', 'De Leon', 'Ignacio', NULL, '1995-01-22', 'Female', 'Purok 7, Mahogany St.', 'Dila', 'Santa Rosa', 'Laguna', '09354049313', 'odeleon95@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 3, NULL, '2026-08-01 11:22:10', '2026-08-04 12:46:10'),
(224, 'Nicole', 'Mercado', 'Andrada', NULL, '1972-09-12', 'Female', '336 Quezon St.', 'Market Area', 'Santa Rosa', 'Laguna', '09201837755', 'nicolemercado1972@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-08-21 04:28:13', '2026-08-24 21:27:13'),
(225, 'Rowel', 'Del Rosario', 'Catapang', NULL, '2004-08-14', 'Male', '234 Masagana St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09298720761', 'rowel_delrosario80@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 3, NULL, '2026-09-07 00:03:32', '2026-09-10 05:28:32'),
(226, 'Eduardo', 'Mendoza', 'Vergara', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09533002946', 'eduardo_mendoza50@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-07-21 01:14:29', '2026-07-21 01:14:29'),
(227, 'Vicente', 'Faustino', 'Enriquez', NULL, '2003-07-27', 'Male', 'Blk 3 Lot 19, Greenfields Subd.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09958995335', 'vicentefaustino03@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-09-19 05:24:36', '2026-09-20 16:30:00'),
(228, 'Harold', 'Torres', 'Ocampo', NULL, '2004-09-20', 'Male', 'Blk 8 Lot 25, Bayanihan Village', 'Sinalhan', 'Santa Rosa', 'Laguna', '09350551224', 'haroldtorres2004@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-09-09 09:06:39', '2026-09-10 01:35:39'),
(229, 'Noel', 'Zabala', 'Panganiban', NULL, '1993-11-28', 'Male', '204 Acacia St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09186826006', 'noel_zabala@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 0, NULL, '2026-08-04 04:19:27', '2026-08-08 15:51:27'),
(230, 'Ofelia', 'Oliveros', 'Macasaet', NULL, '1991-01-21', 'Female', '346 Sampaguita St.', 'Caingin', 'Santa Rosa', 'Laguna', '09661064313', 'ofeliaoliveros@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 5, NULL, '2026-08-03 03:31:39', '2026-08-06 15:02:39'),
(231, 'Christine', 'Rabago', 'Ilagan', NULL, '1999-02-20', 'Female', 'Blk 15 Lot 12, Garden Heights', 'Dita', 'Santa Rosa', 'Laguna', '09271931004', 'rabago.christine1999@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 5, NULL, '2026-08-15 22:26:26', '2026-08-18 23:43:26'),
(232, 'Reynaldo', 'Domingo', 'Abad', NULL, '1975-09-26', 'Male', 'Blk 23 Lot 3, Garden Heights', 'Balibago', 'Santa Rosa', 'Laguna', '09294804534', 'reynaldo.domingo1975@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-08-03 00:42:27', '2026-08-06 07:08:27'),
(233, 'Norma', 'Dimalanta', 'Macaraeg', NULL, '1984-09-17', 'Female', 'Blk 19 Lot 14, Villa Rosa Subd.', 'Macabling', 'Santa Rosa', 'Laguna', '09616110435', 'norma_dimalanta@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 4, NULL, '2026-08-02 09:16:19', '2026-08-06 20:16:19'),
(234, 'Nelson', 'Valdez', 'Zamora', NULL, '2007-11-17', 'Male', '80 Rizal Ext.', 'Macabling', 'Santa Rosa', 'Laguna', '09566468615', 'nelsonvaldez87@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-08-26 09:29:07', '2026-08-30 03:05:07'),
(235, 'Sheila', 'Dizon', 'Faustino', NULL, '1989-01-04', 'Female', '63 Del Pilar St.', 'Pooc', 'Santa Rosa', 'Laguna', '09563080669', 'sheiladizon1989@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 3, NULL, '2026-09-17 09:27:40', '2026-09-20 12:32:40'),
(236, 'Jeffrey', 'Delos Santos', 'Dizon', NULL, '1992-11-27', 'Male', 'Blk 27 Lot 5, Mabuhay Homes', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09670218298', 'jdelossantos@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-08-26 03:28:09', '2026-08-28 00:25:09'),
(237, 'Rico', 'Guevarra', 'Mercado', NULL, '1996-03-01', 'Male', '102 Masagana St.', 'Labas', 'Santa Rosa', 'Laguna', '09281683269', 'rico.guevarra@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-09-09 06:25:40', '2026-09-10 17:56:40'),
(238, 'Leo', 'Alvarez', 'Ramos', NULL, '1975-12-11', 'Male', '206 Sampaguita St.', 'Dita', 'Santa Rosa', 'Laguna', '09758936357', 'leo.alvarez84@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-06 09:28:39', '2026-08-09 09:50:39'),
(239, 'Teddy', 'Dimaculangan', 'San Jose', NULL, '1994-10-29', 'Male', '38 Ilang-Ilang St.', 'Macabling', 'Santa Rosa', 'Laguna', '09364940201', 'teddydimaculangan1994@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 1, NULL, '2026-08-28 01:11:41', '2026-09-01 09:51:41'),
(240, 'Jocelyn', 'De Guzman', 'Morales', NULL, '2008-01-26', 'Female', 'Blk 18 Lot 15, Sunrise Homes', 'Aplaya', 'Santa Rosa', 'Laguna', '09453623374', 'jocelyndeguzman@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-07-26 11:16:16', '2026-07-28 16:30:16'),
(241, 'Vicente', 'Dela Cruz', 'Andrada', NULL, '2004-10-10', 'Male', 'Blk 12 Lot 13, Villa Rosa Subd.', 'Tagapo', 'Santa Rosa', 'Laguna', '09996283433', 'vicente.delacruz04@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-14 03:25:37', '2026-08-17 12:01:37'),
(242, 'Dolores', 'Villegas', 'Santiago', NULL, '1998-08-11', 'Female', 'Blk 9 Lot 7, Garden Heights', 'Macabling', 'Santa Rosa', 'Laguna', '09213037652', 'dvillegas@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 6, NULL, '2026-09-14 10:44:01', '2026-09-16 12:12:01'),
(243, 'Rachelle', 'Castillo', 'Panganiban', NULL, '1995-09-09', 'Female', 'Blk 12 Lot 11, Sunrise Homes', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09282035142', 'rachelle.castillo1995@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-31 04:54:48', '2026-09-05 03:17:48');
INSERT INTO `jobseekers` (`id`, `fname`, `lname`, `mname`, `suffix`, `bdate`, `gender`, `street`, `barangay`, `city`, `province`, `contact`, `email`, `password`, `google_id`, `is_verified`, `account_status`, `is_profile_complete`, `education_level`, `experience_years`, `resume_path`, `created_at`, `updated_at`) VALUES
(244, 'Adrianne', 'Malabanan', 'Latoza', NULL, '2002-11-16', 'Female', '78 Bonifacio St.', 'Dita', 'Santa Rosa', 'Laguna', '09564351406', 'adrianne_malabanan98@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-07-27 09:37:28', '2026-08-01 07:47:28'),
(245, 'Jomar', 'Sarmiento', 'Ocampo', 'Sr.', '2001-01-01', 'Male', 'Blk 28 Lot 11, Bayanihan Village', 'Balibago', 'Santa Rosa', 'Laguna', '09778534331', 'sarmiento.jomar2001@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-08-15 23:36:01', '2026-08-16 15:14:01'),
(246, 'Rommel', 'Hernandez', 'Zamora', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09662034238', 'rhernandez1998@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-09-12 14:18:19', '2026-09-12 14:18:19'),
(247, 'Francine', 'Ocampo', 'Maranan', NULL, '2000-07-09', 'Female', '228 Acacia St.', 'Pooc', 'Santa Rosa', 'Laguna', '09561612039', 'ocampo.francine00@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 4, NULL, '2026-07-26 00:48:01', '2026-07-30 07:30:01'),
(248, 'Anthony', 'Navarro', 'Dimaculangan', NULL, '1998-03-28', 'Male', 'Blk 22 Lot 15, Mabuhay Homes', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09635542608', 'navarro.anthony1998@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 4, NULL, '2026-08-19 09:16:03', '2026-08-20 02:43:03'),
(249, 'Rey', 'Malabanan', 'Salvador', 'Jr.', NULL, NULL, NULL, NULL, NULL, NULL, '09567986231', 'rey.malabanan@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-07-21 14:00:36', '2026-07-21 14:00:36'),
(250, 'Norma', 'Jimenez', 'Cabrera', NULL, '2000-10-09', 'Female', 'Purok 2, Mabini St.', 'Platero', 'Binan', 'Laguna', '09997515490', 'normajimenez@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-30 02:12:35', '2026-09-01 08:51:35'),
(251, 'Adrianne', 'Evangelista', 'Manalo', NULL, '1994-04-01', 'Female', '217 Maligaya St.', 'Pooc', 'Santa Rosa', 'Laguna', '09291280220', 'adrianne_evangelista1994@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 2, NULL, '2026-08-29 22:30:04', '2026-08-31 11:27:04'),
(252, 'Olivia', 'Padilla', 'Corpuz', NULL, '1991-11-29', 'Female', '178 Sampaguita St.', 'Kanluran', 'Santa Rosa', 'Laguna', '09672484909', 'olivia.padilla@hotmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 4, NULL, '2026-07-25 05:28:51', '2026-07-26 01:25:51'),
(253, 'Stephanie', 'Ilagan', 'De Leon', NULL, '1989-03-27', 'Female', 'Blk 21 Lot 24, Garden Heights', 'Macabling', 'Santa Rosa', 'Laguna', '09451507077', 'stephanie_ilagan11@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-12 22:16:22', '2026-08-17 02:56:22'),
(254, 'Ismael', 'Lopez', 'Mercado', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09286766383', 'ilopez@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-22 04:46:51', '2026-08-22 04:46:51'),
(255, 'Ronaldo', 'Malabanan', 'Fernandez', NULL, '2005-03-14', 'Male', 'Blk 28 Lot 19, Mabuhay Homes', 'Kanluran', 'Santa Rosa', 'Laguna', '09974810038', 'rmalabanan2005@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-08-06 05:13:41', '2026-08-06 21:10:41'),
(256, 'Vicente', 'Buenaventura', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09618462464', 'vbuenaventura@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-09-04 22:52:34', '2026-09-04 22:52:34'),
(257, 'Orlando', 'Ramos', 'Rosales', NULL, '2005-10-02', 'Male', '69 Maligaya Ext.', 'Macabling', 'Santa Rosa', 'Laguna', '09551674249', 'orlando.ramos@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 0, NULL, '2026-08-29 14:08:17', '2026-09-03 01:05:17'),
(258, 'Mark', 'Catapang', 'Umali', NULL, '1997-01-17', 'Male', 'Purok 2, Sampaguita St.', 'Balibago', 'Santa Rosa', 'Laguna', '09181872079', 'markcatapang1997@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-09-07 03:44:03', '2026-09-09 16:48:03'),
(259, 'Teresita', 'Gatdula', 'Pascual', NULL, '1979-06-27', 'Female', '41 Rosal St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09296216287', 'gatdula.teresita@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-08-11 10:19:04', '2026-08-15 21:04:04'),
(260, 'Jhoanna', 'Mendoza', 'Cabrera', NULL, '1995-11-01', 'Female', '133 Luna St.', 'Parian', 'Calamba', 'Laguna', '09754555790', 'jhoannamendoza95@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 11, NULL, '2026-08-10 22:10:21', '2026-08-14 00:23:21'),
(261, 'Michael', 'Rabago', 'Salvador', NULL, '1989-08-20', 'Male', '27 Mahogany St.', 'Labas', 'Santa Rosa', 'Laguna', '09270137304', 'rabago.michael@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-07-17 01:59:01', '2026-07-18 02:07:01'),
(262, 'Isabel', 'Marasigan', 'Jimenez', NULL, '2007-07-15', 'Female', '5 Acacia Ext.', 'Macabling', 'Santa Rosa', 'Laguna', '09177563393', 'isabelmarasigan96@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 0, NULL, '2026-08-04 02:22:50', '2026-08-04 05:22:50'),
(263, 'Teresita', 'Catapang', 'Manalo', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09186435683', 'tcatapang2002@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'suspended', 0, 'High School', 0, NULL, '2026-09-06 12:16:57', '2026-09-06 12:16:57'),
(264, 'Vergel', 'Aquino', 'Morales', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09556912414', 'vergelaquino42@icloud.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-08-03 02:03:35', '2026-08-03 02:03:35'),
(265, 'Gerald', 'Garcia', 'Morales', NULL, '2005-05-22', 'Male', '108 Rizal St.', 'Caingin', 'Santa Rosa', 'Laguna', '09974017082', 'gerald.garcia@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 2, NULL, '2026-07-14 15:54:33', '2026-07-15 20:06:33'),
(266, 'Rowel', 'Bautista', 'Garcia', NULL, '1985-01-17', 'Male', 'Blk 5 Lot 24, Villa Rosa Subd.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09209735380', 'rowel.bautista@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-24 03:03:48', '2026-08-26 01:36:48'),
(267, 'Wilfredo', 'Ulep', 'Cruz', NULL, NULL, 'Male', NULL, NULL, NULL, NULL, '09980200037', 'wulep03@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-09-02 03:41:57', '2026-09-02 03:41:57'),
(268, 'Christopher', 'Catapang', 'Dimalanta', 'Jr.', '2006-05-29', 'Male', '273 Kalayaan St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09558412523', 'christophercatapang@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-08-05 06:46:25', '2026-08-06 11:04:25'),
(269, 'Jennifer', 'Castillo', 'Salvador', NULL, '1986-10-05', 'Female', '92 Rosal St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09363502328', 'jennifercastillo86@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-08-04 08:53:27', '2026-08-09 08:30:27'),
(270, 'Erica', 'Macasaet', 'Faustino', NULL, '2001-06-07', 'Female', 'Purok 2, Kalayaan St.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09565472180', 'ericamacasaet@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-09-01 09:43:45', '2026-09-04 15:32:45'),
(271, 'Norma', 'Garcia', 'Maranan', NULL, '2000-07-30', 'Female', '261 Acacia St.', 'Malitlit', 'Santa Rosa', 'Laguna', '09281069511', 'norma.garcia@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Master\'s Degree', 1, NULL, '2026-08-23 10:29:37', '2026-08-23 18:50:37'),
(272, 'Thelma', 'Jimenez', 'Rosales', NULL, '1994-11-10', 'Female', '112 Rosal St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09754532278', 'thelmajimenez88@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-09-02 02:41:55', '2026-09-06 04:53:55'),
(273, 'Francine', 'Macaraeg', 'Malabanan', NULL, '1984-03-15', 'Female', 'Purok 3, Mabuhay St.', 'Platero', 'Binan', 'Laguna', '09361114246', 'francine_macaraeg@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 5, NULL, '2026-08-18 04:58:18', '2026-08-21 20:42:18'),
(274, 'Hernan', 'Andrada', 'Latoza', NULL, '2002-07-12', 'Male', 'Blk 23 Lot 3, Sunrise Homes', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09970469931', 'hernan.andrada2002@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-16 12:05:37', '2026-08-20 21:03:37'),
(275, 'Abigail', 'Reyes', 'Vergara', NULL, '2007-09-03', 'Female', 'Purok 7, Rizal St.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09284252292', 'abigailreyes2007@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 1, NULL, '2026-07-26 07:23:12', '2026-07-27 11:24:12'),
(276, 'Danica', 'Ilagan', 'Jimenez', NULL, '1992-10-03', 'Female', 'Blk 7 Lot 22, Southville Subd.', 'Macabling', 'Santa Rosa', 'Laguna', '09353728500', 'danica.ilagan@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-17 23:31:13', '2026-08-19 16:05:13'),
(277, 'Ma. Cristina', 'Sarmiento', 'Jimenez', NULL, '1972-03-27', 'Female', '286 Quezon St.', 'Don Jose', 'Santa Rosa', 'Laguna', '09755665560', 'macristina.sarmiento36@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 2, NULL, '2026-08-19 01:58:27', '2026-08-19 06:08:27'),
(278, 'Francis', 'Faustino', 'Umali', NULL, '1981-10-01', 'Male', '252 Narra St.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09283680819', 'francisfaustino@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 3, NULL, '2026-09-03 13:28:17', '2026-09-04 13:44:17'),
(279, 'Thelma', 'Tolentino', 'Faustino', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '09676677943', 'thelmatolentino02@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-07-24 14:19:55', '2026-07-24 14:19:55'),
(280, 'Vilma', 'Buenaventura', NULL, NULL, '2001-05-20', 'Female', 'Blk 13 Lot 11, Greenfields Subd.', 'Pulong Santa Cruz', 'Santa Rosa', 'Laguna', '09993975201', 'vilmabuenaventura@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-25 12:13:01', '2026-08-29 20:33:01'),
(281, 'Bernard', 'Hernandez', 'Faustino', NULL, '2007-03-18', 'Male', 'Blk 12 Lot 7, Palm Grove Subd.', 'Langkiwa', 'Binan', 'Laguna', '09987284797', 'bernardhernandez@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 0, NULL, '2026-08-11 00:12:09', '2026-08-15 15:49:09'),
(282, 'Hernan', 'Cabrera', 'Bernardo', NULL, '2004-06-04', 'Male', '140 Kalayaan St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09553217263', 'cabrera.hernan04@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 4, NULL, '2026-08-23 22:40:29', '2026-08-26 03:48:29'),
(283, 'Hannah', 'Quizon', 'Cruz', NULL, '2005-07-30', 'Female', 'Purok 5, Ilang-Ilang St.', 'Santo Domingo', 'Santa Rosa', 'Laguna', '09758175942', 'quizon.hannah41@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 3, NULL, '2026-08-30 23:40:06', '2026-09-04 15:16:06'),
(284, 'Norma', 'Buenaventura', 'Vergara', NULL, '1985-07-03', 'Female', '329 Mabuhay St.', 'Tagapo', 'Santa Rosa', 'Laguna', '09651321636', 'norma_buenaventura@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-07-24 14:00:01', '2026-07-27 11:10:01'),
(285, 'Christopher', 'Soriano', 'Pascual', NULL, '2001-10-26', 'Male', 'Blk 8 Lot 13, Bayanihan Village', 'Sinalhan', 'Santa Rosa', 'Laguna', '09197403475', 'christophersoriano91@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-25 03:13:26', '2026-08-28 20:28:26'),
(286, 'Sarah', 'Santiago', 'Garcia', NULL, '2006-02-22', 'Female', '75 Mahogany St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09976221855', 'ssantiago06@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 2, NULL, '2026-07-13 00:52:21', '2026-07-13 17:32:21'),
(287, 'John Carlo', 'Garcia', 'Macasaet', NULL, '1984-07-25', 'Male', 'Purok 5, Bonifacio St.', 'Sinalhan', 'Santa Rosa', 'Laguna', '09550417910', 'johncarlogarcia@yahoo.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 5, NULL, '2026-07-24 09:50:02', '2026-07-24 20:47:02'),
(288, 'Elaine', 'Hernandez', 'Umali', NULL, '2003-10-13', 'Female', '38 Ilang-Ilang Ext.', 'Balibago', 'Santa Rosa', 'Laguna', '09953284221', 'ehernandez@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'High School', 0, NULL, '2026-07-28 09:16:27', '2026-07-28 13:11:27'),
(289, 'Charlene', 'Fernandez', 'Malabanan', NULL, '1993-05-02', 'Female', 'Blk 17 Lot 21, Southville Subd.', 'Kanluran', 'Santa Rosa', 'Laguna', '09360688820', 'charlenefernandez@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-09-06 02:17:18', '2026-09-08 23:34:18'),
(290, 'Jayson', 'Yap', 'Tanada', NULL, '2000-11-14', 'Male', 'Blk 29 Lot 12, Sunrise Homes', 'Macabling', 'Santa Rosa', 'Laguna', '09217527139', 'yap.jayson@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 3, NULL, '2026-08-16 12:38:17', '2026-08-17 17:51:17'),
(291, 'Kevin', 'Navarro', 'Manalo', NULL, '2000-03-21', 'Male', 'Blk 25 Lot 15, Bayanihan Village', 'Macabling', 'Santa Rosa', 'Laguna', '09679893470', 'kevin_navarro40@outlook.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 2, NULL, '2026-07-22 14:54:52', '2026-07-27 04:40:52'),
(292, 'Irene', 'Santiago', 'Villegas', NULL, '1993-08-31', 'Female', 'Purok 4, Kalayaan St.', 'Dila', 'Santa Rosa', 'Laguna', '09531552563', 'isantiago1993@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'College Level', 1, NULL, '2026-08-09 13:30:44', '2026-08-12 05:53:44'),
(293, 'Sarah', 'Dizon', 'Pascual', NULL, '2005-04-30', 'Female', '254 Mahogany St.', 'Don Jose', 'Santa Rosa', 'Laguna', '09195535652', 'sdizon91@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-26 02:00:44', '2026-08-30 18:16:44'),
(294, 'Marites', 'Villanueva', 'Ulep', NULL, '2006-02-23', 'Female', 'Blk 9 Lot 23, Lakeview Homes', 'Aplaya', 'Santa Rosa', 'Laguna', '09181361324', 'marites.villanueva@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 1, NULL, '2026-08-12 07:51:18', '2026-08-14 23:58:18'),
(295, 'Imelda', 'Macasaet', 'Cruz', NULL, '1992-09-05', 'Female', '221 Acacia St.', 'Banay-banay', 'Cabuyao', 'Laguna', '09299186033', 'imelda.macasaet@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 1, NULL, '2026-08-26 01:17:09', '2026-08-29 16:17:09'),
(296, 'Maria', 'Valdez', 'Lopez', NULL, NULL, 'Female', NULL, NULL, NULL, NULL, '09183960443', 'mariavaldez02@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-08-29 04:29:30', '2026-08-29 04:29:30'),
(297, 'Ricardo', 'Villegas', 'Lacson', NULL, '1984-09-14', 'Male', 'Blk 22 Lot 25, Garden Heights', 'Labas', 'Santa Rosa', 'Laguna', '09548313246', 'ricardo_villegas75@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 1, NULL, '2026-08-08 15:29:04', '2026-08-11 07:52:04'),
(298, 'Helen', 'Faustino', 'Sarmiento', NULL, '2004-02-14', 'Female', '1 Maligaya St.', 'Macabling', 'Santa Rosa', 'Laguna', '09614167466', 'helen.faustino27@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-28 05:07:34', '2026-09-01 18:03:34'),
(299, 'Mylene', 'Reyes', 'Santos', NULL, '2000-04-07', 'Female', '174 Acacia St.', 'Labas', 'Santa Rosa', 'Laguna', '09216415574', 'mreyes93@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Bachelor\'s Degree', 0, NULL, '2026-08-29 04:49:26', '2026-09-02 23:45:26'),
(300, 'Maricel', 'Malabanan', 'Castillo', NULL, '2003-02-15', 'Female', '276 Narra St.', 'Dita', 'Santa Rosa', 'Laguna', '09773261445', 'maricel.malabanan@gmail.com', '$2y$10$WDSCEMRNyYefXtV7kyjqDOWMJ1EawsOuG0VtrpwNsif4WPDTwgAr2', NULL, 1, 'active', 1, 'Vocational', 4, NULL, '2026-08-24 23:12:07', '2026-08-28 19:23:07'),
(303, 'Ghislaine', 'Nuarin', NULL, NULL, '2005-05-05', 'Female', NULL, NULL, 'City of Santa Rosa', 'Laguna', '09455289636', 'luvgiyao@gmail.com', '$2y$12$Cp7wZmskT3Lp62L/qDGl7eXcnFzMbovOAmt7rLMaYA2LnOX11UrIO', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-02 01:41:13', '2026-10-02 01:41:48'),
(304, 'Patrick', 'Claud', 'Batayon', NULL, '2005-03-09', 'Male', '113 National', NULL, 'City of Cabuyao', 'Laguna', '09487013848', '1-230348@asiatech.edu.ph', '$2y$12$8759CfnKuopmvEnVAEjyJeHacBI/2xbR.6wy0Jm/Gs1kwIylX1YQC', NULL, 1, 'active', 0, 'High School', 0, 'uploads/jobseeker_resumes/304/e5248c411ea9580b4d97375560f935e7.pdf', '2026-10-02 04:41:06', '2026-10-02 04:46:40'),
(305, 'John Emmanuel Alnas', 'Paliza', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1-230480@asiatech.edu.ph', NULL, '104818508139753862384', 1, 'active', 0, 'High School', 0, 'uploads/jobseeker_resumes/305/6223f9c23a76e66feeb7256dd7843180.pdf', '2026-10-03 19:32:05', '2026-10-04 05:48:24');
INSERT INTO `jobseekers` (`id`, `fname`, `lname`, `mname`, `suffix`, `bdate`, `gender`, `street`, `barangay`, `city`, `province`, `contact`, `email`, `password`, `google_id`, `is_verified`, `account_status`, `is_profile_complete`, `education_level`, `experience_years`, `resume_path`, `created_at`, `updated_at`) VALUES
(306, 'Ragafa', 'Hudzer', NULL, NULL, '2002-02-13', 'Male', NULL, NULL, 'Lope De Vega', 'Northern Samar', '09198736475', 'ragafa8010@hudzer.com', '$2y$12$wW2qEs7nP8XwVHQ7j0RNRODlgSZ.oY8SPaukXneIffn0xfbpFNs8m', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-04 01:23:47', '2026-10-04 01:24:03'),
(307, 'John', 'Paliza', 'Emmanuel Alnas', NULL, '2003-02-26', 'Male', 'Celina Plains Subdivision', NULL, 'Mogpog', 'Marinduque', '09498987928', '1-230480@gmail.com', '$2y$12$P6SzN0b0JcBn5c6hL7aDceTHNK999cHL8k7mIOvfTTUkQUgC7.v1y', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-10-04 04:28:54', '2026-10-04 04:28:54'),
(308, 'Nikko', 'Fadul', 'Baldomino', NULL, '2005-11-20', 'Male', NULL, NULL, 'City of Santa Rosa', 'Laguna', '09187919027', '1-230296@asiatech.edu.ph', '$2y$12$jFnTBjpIiQu42MF6mJDj6.s3h4TT2Zd4f8EYfTHihrTkBLXTqOcZW', NULL, 1, 'active', 0, 'High School', 0, 'uploads/jobseeker_resumes/308/9f127d194a97ee7baeff97768023a525.pdf', '2026-10-04 11:17:40', '2026-10-15 04:38:22'),
(309, 'Joshua', 'Buena', 'Concina', NULL, '2002-02-08', 'Male', 'Blk 58 Lot 73 Southville 1 Phase 12 Brgy Niugan City Of Cabuyao Laguna', NULL, 'City of Cabuyao', 'Laguna', '09354875424', 'buenajoshua2@gmail.com', '$2y$12$8WWWEDXOVlWUk2/1xSqf4uxM0mlvMi.a9Oo28GoQGNMkg5q.nw9KW', NULL, 1, 'active', 0, 'High School', 0, 'uploads/jobseeker_resumes/309/489bd7490383c3dd969cdec69d6786ff.pdf', '2026-10-04 13:57:25', '2026-10-04 14:05:23'),
(310, 'Berjohn Dominic', 'Sison', NULL, NULL, '2003-01-04', 'Male', NULL, NULL, 'City of Manila', 'NCR', '09663813440', 'sisonberjohn143@gmail.com', '$2y$12$cq5mcw6uYpXSb02H943Eo.34S3fBC9MY1vXF4arbzGlWczY1KXScy', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-04 14:05:43', '2026-10-04 14:08:22'),
(311, 'Junmar', 'Fajardo', NULL, NULL, '1989-11-17', 'Male', NULL, NULL, 'Pinamungajan', 'Cebu', '09652238320', 'kesodebola420@gmail.com', '$2y$12$uJ1mI9rFpxwlgvuQjixGIO7vHfB1VJnSbc5teCsqRUTOeMg66ABH2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-04 14:43:41', '2026-10-04 14:44:01'),
(312, 'harvey', 'lacdoo', NULL, NULL, '2005-06-17', 'Male', NULL, NULL, 'City of Santa Rosa', 'Laguna', '09193727183', '1-230230@asiatech.edu.ph', '$2y$12$4UMjK7lwAaQ0Gxib8J1zJ.u1TdsxN4LtZFsy8jFnoRsRdRPy7JDg2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-05 04:38:41', '2026-10-05 04:39:20'),
(313, ' kristan Rain Gayon ', 'Amante', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1-230370@asiatech.edu.ph', '$2y$12$7H3nW8bLEIA5.4MB3O7WIelU6GjGnvPC1yw0rM8xYOsgVwiExe82O', '104052664620956062740', 1, 'active', 0, 'High School', 0, NULL, '2026-10-05 05:13:16', '2026-10-05 05:14:18'),
(314, 'Jeysi', 'Madara', NULL, 'III', '2004-10-27', 'Male', 'carlton', NULL, 'Oas', 'Albay', '09123725672', '1-230137@asiatech.edu.ph', '$2y$12$mniHIWNPij3aKhhBgfovM.hf.rN46oAyclifw9O8kjIanmbVCI.zy', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-05 05:34:25', '2026-10-05 05:34:58'),
(315, 'Janna', 'Alejandrino', NULL, NULL, '2005-04-23', 'Female', NULL, NULL, 'City of Santa Rosa', 'Laguna', '09495929012', 'jannamaealejandrino421@gmail.com', '$2y$12$pVRk70j.X5UlgpZcL7ZGT.NW/OiG.zJQhgPZn7K0g6QNCzkMlmuw2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-05 05:54:57', '2026-10-05 05:56:07'),
(316, 'CARL VINCENT BELISTA ', 'BALOLO', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '1-230400@asiatech.edu.ph', NULL, '111567892376883810936', 1, 'active', 0, 'High School', 0, NULL, '2026-10-05 06:31:19', '2026-10-05 06:31:19'),
(317, 'Juan', 'Bisaya', NULL, NULL, '2005-01-13', 'Male', 'puno ng saging', NULL, 'Limasawa', 'Southern Leyte', '09222555100', 'juanbisaya@gmail.com', '$2y$12$5UhqvhRg3CywNTsVGh9wvepc4.n46/epsiN5x1siYfMvHoGAMpG2u', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-10-05 07:15:34', '2026-10-05 07:15:34'),
(318, 'Juan', 'Bisaya', NULL, NULL, '2000-01-13', 'Male', 'puno ng saging', NULL, 'Limasawa', 'Southern Leyte', '09222555100', 'bisayajuan459@gmail.com', '$2y$12$rsSpcsIFH6QRUehnRi9dLeF2CB5K7kfEkTl02Jdk4vqGLZ7002.He', NULL, 1, 'active', 0, 'High School', 0, 'uploads/jobseeker_resumes/318/af3c08e762db9c4c8305e99a18d8b359.pdf', '2026-10-05 07:19:46', '2026-10-05 07:22:50'),
(319, 'Elle', 'Liwag', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'princessleidel@gmail.com', '$2y$12$aSLVGSWy7ThyEPnMKxbdmeQzwqnNkc4MsYDd1d0N3dlMrHuGHKuQ6', '104064698618476012097', 1, 'active', 0, 'High School', 0, NULL, '2026-10-05 07:32:39', '2026-10-05 07:34:58'),
(320, 'Patrickjohn', 'Claud', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'patrickjohnclaud09@gmail.com', NULL, '117449366582777276865', 1, 'active', 0, 'High School', 0, 'uploads/jobseeker_resumes/320/be5b697a24c3f4b7cf3d9f4cb3db7f83.pdf', '2026-10-06 13:08:31', '2026-10-06 13:37:53'),
(321, 'Rein', 'Mane', NULL, NULL, '2005-01-11', 'Male', 'SAsturifrituoogu', NULL, 'City of Santa Rosa', 'Laguna', '09686410058', 'reinmane11@gmail.com', '$2y$12$f77tt6czgyRUtOfEQO/.Mu7g0vTn4eZ1iEi8Tmo60ELs8zpPrcZRK', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-08 09:12:28', '2026-10-08 09:15:54'),
(322, 'Abcde', 'Austria', 'Lamata', NULL, '2003-08-10', 'Male', '103 Dita', NULL, 'City of Santa Rosa', 'Laguna', '09154872134', 'abcdeparallelqt@gmail.com', '$2y$12$PrdMoA54VdNr4./R8CZGVObGyhe0V/I6Gbp2DWU8NdHmN9bIGpUra', NULL, 1, 'active', 0, 'High School', 0, 'uploads/jobseeker_resumes/322/1fa33de57c2b5942e2a9d3a0fe7d9a13.pdf', '2026-10-10 15:51:24', '2026-10-10 15:52:25'),
(323, 'Rowil jade', 'Verula', NULL, NULL, '2001-08-05', 'Male', 'BLK.1,lot.E,ph.1,Maja Village', NULL, 'City of Santa Rosa', 'Laguna', '09384313600', 'jadeverula72@gmail.com', '$2y$12$dJl1D8i5gve/NfaOqlwMueyI3I3VWgqpRU0eRJLHlRBeKer0ihA02', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-10-10 16:09:40', '2026-10-10 16:09:40'),
(324, 'Rowil jade', 'Verula', NULL, NULL, '2001-08-05', 'Male', 'Phase.1,Maja village', NULL, 'City of Santa Rosa', 'Laguna', '09384313600', 'kenzuken405@gmail.com', '$2y$12$futTT.Smc4f4TP3eVViWpuVkJ15JfrMUnoLaw.qIxi0Vzb9Na3fV6', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-10-10 16:14:47', '2026-10-10 16:14:47'),
(325, 'John Marc', 'Edano', NULL, NULL, '2001-11-12', 'Male', 'Block 85 Lot 27 Paoay St.', NULL, 'City of Cabuyao', 'Laguna', '09549953056', 'johnmarcedano432@gmail.com', '$2y$12$kPKnwNLvtEZvGX6hKwoAjOUGWYsPbutAgYEzNYubkp269IkUOrADq', NULL, 0, 'active', 0, 'High School', 0, NULL, '2026-10-10 18:48:06', '2026-10-10 18:48:06'),
(326, 'Juan', 'Dela Cara', 'Batayon', NULL, '2000-03-09', 'Male', '123 National Highway, Dita', NULL, 'City of Santa Rosa', 'Laguna', '09123489456', 'josephsdinulos18@gmail.com', '$2y$12$c4f3v0R92dTn7LHqPOi4BOSJZj1SHraFu6.HyYWp3Z.iCMjM7QKiO', NULL, 1, 'active', 0, 'High School', 0, 'uploads/jobseeker_resumes/326/2367f127063966134637398e7f37cc88.pdf', '2026-10-15 23:45:25', '2026-10-15 23:47:25'),
(327, 'Mark Jelo', 'Bermas', 'Barrera', NULL, '2002-10-07', 'Male', NULL, NULL, 'City of Santa Rosa', 'Laguna', '09537703374', 'bermasjelo@gmail.com', '$2y$12$EiMlua2oQ0XFkmQGpokx0OUkVOeM/WbB95PkuH/AGpvkmlbaeNlSq', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-16 09:43:59', '2026-10-16 09:44:36'),
(328, 'xin', 'dydx', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'dydxxin@gmail.com', NULL, '100908540280515029358', 1, 'active', 0, 'High School', 0, NULL, '2026-10-20 13:46:54', '2026-10-20 13:46:54'),
(329, 'James Daniel', 'Adarbe', NULL, NULL, '2005-06-07', 'Male', 'Alfonso Homes 2, Brgy. Sinalhan', NULL, 'City of Santa Rosa', 'Laguna', '09663746050', 'jamesadarbe98@gmail.com', '$2y$12$/uVo1StS3BX6R2m7BV1V.ucdd5gJDugqg/1U1w4t9Llp3SaZjnJly', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-10-20 16:35:53', '2026-10-20 16:36:41'),
(330, 'Diana Marie', 'Landoy', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'dlandoy73@gmail.com', '$2y$12$gNjcFSG.B/nc5r4UT9MuNOeOypJJPusT47ZhvoJ43HKZFtngglFQa', '106936953907957771839', 1, 'active', 0, 'High School', 0, NULL, '2026-10-24 12:39:24', '2026-10-24 12:40:04'),
(331, 'Aussie', 'Gomez', NULL, NULL, '2005-03-09', 'Female', '123 National Highway', NULL, 'City of Cabuyao', 'Laguna', '09712345678', 'itsaussiegomez@gmail.com', '$2y$12$ADD2myFYiMxh6D.lkDEXfOMAD9.S0c1e2XudQkPHs4saQfibeaha2', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-11-04 15:17:21', '2026-11-04 15:17:45'),
(332, 'Camille', 'Dinulos', 'Pajo', NULL, '2004-03-24', 'Female', '123 Andres Bonifacio', NULL, 'City of Cabuyao', 'Laguna', '09487895213', 'cpdinulos@calambadoctorscollege.edu.ph', '$2y$12$sRNj2.EN8uoM8ZRkIaXcH.djTbz7lGz1ylQPQP/9IYMp5D0FsXHym', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-11-04 15:29:03', '2026-11-04 15:29:43'),
(333, 'Andrei', 'Hereyo', 'Daliyah', NULL, '2000-03-08', 'Male', '212', NULL, 'City of Santa Rosa', 'Laguna', '09458912365', 'daliyanpleaselang@gmail.com', '$2y$12$c6tmHrS8UlnhWSt65u4fU.NL0hZkpQlqY4Cgr38VqlI6m6eihXILu', NULL, 1, 'active', 0, 'High School', 0, 'uploads/jobseeker_resumes/333/0d9523cf7add01b7604f989f5f5f2153.pdf', '2026-11-04 15:33:26', '2026-11-05 02:02:56'),
(334, 'Patrick', 'Dela Hoya', 'Claude', NULL, '2002-03-09', 'Male', '546', NULL, 'City of San Pedro', 'Laguna', '09235894563', 'pijeyclaud@gmail.com', '$2y$12$XR/XX5F0SPvlMnYUn.6DveenevJSyl/eJAYmUygj9545FuO1oV3ue', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-11-04 15:37:13', '2026-11-04 15:37:28'),
(335, 'Pijey', 'Poe', 'Batayon', NULL, '2001-03-25', 'Male', NULL, NULL, 'City of Biñan', 'Laguna', '09256878362', 'pijeypo@gmail.com', '$2y$12$KTiuqSlbcRBlmnUeYH3uve1EWgmwINXUa1Hqu8Zqi.glzv.jz/RM6', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-11-04 15:41:56', '2026-11-04 15:44:01'),
(336, 'Salome', 'Paloma', 'Salve', NULL, '2002-12-12', 'Female', NULL, NULL, 'City of San Pedro', 'Laguna', '09257835491', 'itsalomepaloma@gmail.com', '$2y$12$xGcbjFDucUgV4JHgl50vg.AOVFZhPOGydmB1mRxgqTgjdHdfg1m56', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-11-04 15:47:14', '2026-11-04 15:47:30'),
(337, 'Dae', 'Babye', NULL, NULL, NULL, NULL, '155', NULL, 'City of Santa Rosa', 'Laguna', '09483649521', 'babyedae@gmail.com', NULL, '104419844841091754287', 1, 'active', 0, 'High School', 0, NULL, '2026-11-04 15:48:53', '2026-11-04 15:50:05'),
(338, 'ANDREA THERESE', 'LORESTO', 'TARACINA', NULL, '2002-07-12', 'Female', 'KANLURAN ST.', NULL, 'City of Santa Rosa', 'Laguna', '09551789666', 'andrealoresto12@gmail.com', '$2y$12$0.Vmz3o5lrs02Lu3UYkLS.wPNI6RMtmm7wSEGA0ChguVax7a4IZB6', NULL, 1, 'active', 0, 'High School', 0, NULL, '2026-11-05 00:13:32', '2026-11-05 00:14:22');

-- --------------------------------------------------------

--
-- Table structure for table `jobseeker_skills`
--

CREATE TABLE `jobseeker_skills` (
  `id` int(10) UNSIGNED NOT NULL,
  `jobseeker_id` int(10) UNSIGNED NOT NULL,
  `skill_id` int(10) UNSIGNED DEFAULT NULL,
  `skill_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jobseeker_skills`
--

INSERT INTO `jobseeker_skills` (`id`, `jobseeker_id`, `skill_id`, `skill_name`) VALUES
(9, 1, 24, 'Machine Operation'),
(10, 1, 25, 'Forklift Operation'),
(11, 1, 11, 'Welding'),
(12, 1, 26, 'Warehouse Operations'),
(13, 2, 2, 'Microsoft Excel'),
(14, 2, 20, 'Graphic Design'),
(15, 3, 24, 'Machine Operation'),
(16, 3, 25, 'Forklift Operation'),
(17, 3, 26, 'Warehouse Operations'),
(18, 3, 10, 'Inventory Management'),
(19, 4, 5, 'Communication Skills'),
(20, 4, 10, 'Inventory Management'),
(21, 6, 19, 'Teaching'),
(22, 6, 1, 'Microsoft Word'),
(23, 7, 5, 'Communication Skills'),
(24, 7, 9, 'Cashiering'),
(25, 7, 4, 'Customer Service'),
(26, 7, 10, 'Inventory Management'),
(27, 8, 8, 'Data Entry'),
(28, 8, 2, 'Microsoft Excel'),
(29, 8, 22, 'Programming'),
(30, 11, 10, 'Inventory Management'),
(31, 11, 6, 'Sales'),
(32, 11, 9, 'Cashiering'),
(33, 12, 23, 'Technical Support'),
(34, 12, 8, 'Data Entry'),
(35, 12, 21, 'Web Development'),
(36, 14, 10, 'Inventory Management'),
(37, 14, 25, 'Forklift Operation'),
(38, 14, 14, 'Driving (Professional License)'),
(39, 14, 4, 'Customer Service'),
(40, 15, 18, 'Nursing Care'),
(41, 15, 4, 'Customer Service'),
(42, 15, 1, 'Microsoft Word'),
(43, 16, 18, 'Nursing Care'),
(44, 16, 4, 'Customer Service'),
(45, 17, 19, 'Teaching'),
(46, 17, 1, 'Microsoft Word'),
(47, 17, 3, 'Microsoft PowerPoint'),
(48, 17, 5, 'Communication Skills'),
(49, 18, 11, 'Welding'),
(50, 18, 26, 'Warehouse Operations'),
(51, 18, 24, 'Machine Operation'),
(52, 19, 19, 'Teaching'),
(53, 19, 5, 'Communication Skills'),
(54, 19, 1, 'Microsoft Word'),
(55, 20, 19, 'Teaching'),
(56, 20, 3, 'Microsoft PowerPoint'),
(57, 20, 5, 'Communication Skills'),
(58, 20, 4, 'Customer Service'),
(59, 21, 1, 'Microsoft Word'),
(60, 21, 8, 'Data Entry'),
(61, 21, 7, 'Bookkeeping'),
(62, 21, 4, 'Customer Service'),
(63, 21, 5, 'Communication Skills'),
(64, 22, 9, 'Cashiering'),
(65, 22, 5, 'Communication Skills'),
(66, 23, 18, 'Nursing Care'),
(67, 23, 5, 'Communication Skills'),
(68, 24, 19, 'Teaching'),
(69, 24, 3, 'Microsoft PowerPoint'),
(70, 25, 13, 'Carpentry'),
(71, 25, 12, 'Electrical Wiring'),
(72, 25, 28, 'Plumbing'),
(73, 25, 11, 'Welding'),
(74, 25, 1, 'Microsoft Word'),
(75, 26, 14, 'Driving (Professional License)'),
(76, 26, 27, 'Security Services'),
(77, 26, 10, 'Inventory Management'),
(78, 27, 4, 'Customer Service'),
(79, 27, 10, 'Inventory Management'),
(80, 27, 6, 'Sales'),
(81, 27, 9, 'Cashiering'),
(82, 27, 5, 'Communication Skills'),
(83, 28, 10, 'Inventory Management'),
(84, 28, 9, 'Cashiering'),
(85, 28, 4, 'Customer Service'),
(86, 30, 25, 'Forklift Operation'),
(87, 30, 27, 'Security Services'),
(88, 30, 14, 'Driving (Professional License)'),
(89, 30, 1, 'Microsoft Word'),
(90, 31, 4, 'Customer Service'),
(91, 31, 17, 'Housekeeping'),
(92, 31, 16, 'Food Handling'),
(93, 33, 4, 'Customer Service'),
(94, 33, 6, 'Sales'),
(95, 33, 10, 'Inventory Management'),
(96, 33, 5, 'Communication Skills'),
(97, 34, 15, 'Cooking'),
(98, 34, 4, 'Customer Service'),
(99, 34, 17, 'Housekeeping'),
(100, 34, 16, 'Food Handling'),
(101, 34, 9, 'Cashiering'),
(102, 35, 1, 'Microsoft Word'),
(103, 35, 8, 'Data Entry'),
(104, 35, 3, 'Microsoft PowerPoint'),
(105, 37, 3, 'Microsoft PowerPoint'),
(106, 37, 7, 'Bookkeeping'),
(107, 37, 5, 'Communication Skills'),
(108, 37, 4, 'Customer Service'),
(109, 38, 11, 'Welding'),
(110, 38, 24, 'Machine Operation'),
(111, 38, 13, 'Carpentry'),
(112, 38, 12, 'Electrical Wiring'),
(113, 39, 5, 'Communication Skills'),
(114, 39, 4, 'Customer Service'),
(115, 39, 7, 'Bookkeeping'),
(116, 39, 1, 'Microsoft Word'),
(117, 40, 9, 'Cashiering'),
(118, 40, 16, 'Food Handling'),
(119, 40, 17, 'Housekeeping'),
(120, 40, 1, 'Microsoft Word'),
(121, 41, 2, 'Microsoft Excel'),
(122, 41, 1, 'Microsoft Word'),
(123, 41, 8, 'Data Entry'),
(124, 42, 1, 'Microsoft Word'),
(125, 42, 4, 'Customer Service'),
(126, 42, 2, 'Microsoft Excel'),
(127, 43, 5, 'Communication Skills'),
(128, 43, 1, 'Microsoft Word'),
(129, 43, 4, 'Customer Service'),
(130, 45, 27, 'Security Services'),
(131, 45, 26, 'Warehouse Operations'),
(132, 46, 18, 'Nursing Care'),
(133, 46, 4, 'Customer Service'),
(134, 46, 5, 'Communication Skills'),
(135, 46, 1, 'Microsoft Word'),
(136, 47, 27, 'Security Services'),
(137, 47, 14, 'Driving (Professional License)'),
(138, 47, 10, 'Inventory Management'),
(139, 47, 5, 'Communication Skills'),
(140, 48, 4, 'Customer Service'),
(141, 48, 3, 'Microsoft PowerPoint'),
(142, 49, 26, 'Warehouse Operations'),
(143, 49, 10, 'Inventory Management'),
(144, 50, 10, 'Inventory Management'),
(145, 50, 26, 'Warehouse Operations'),
(146, 52, 10, 'Inventory Management'),
(147, 52, 11, 'Welding'),
(148, 52, 26, 'Warehouse Operations'),
(149, 53, 10, 'Inventory Management'),
(150, 53, 6, 'Sales'),
(151, 53, 5, 'Communication Skills'),
(152, 53, 4, 'Customer Service'),
(153, 54, 4, 'Customer Service'),
(154, 54, 1, 'Microsoft Word'),
(155, 55, 17, 'Housekeeping'),
(156, 55, 4, 'Customer Service'),
(157, 55, 5, 'Communication Skills'),
(158, 56, 2, 'Microsoft Excel'),
(159, 56, 8, 'Data Entry'),
(160, 57, 26, 'Warehouse Operations'),
(161, 57, 27, 'Security Services'),
(162, 59, 5, 'Communication Skills'),
(163, 59, 8, 'Data Entry'),
(164, 60, 4, 'Customer Service'),
(165, 60, 17, 'Housekeeping'),
(166, 60, 15, 'Cooking'),
(167, 61, 8, 'Data Entry'),
(168, 61, 23, 'Technical Support'),
(169, 61, 5, 'Communication Skills'),
(170, 62, 4, 'Customer Service'),
(171, 62, 5, 'Communication Skills'),
(172, 62, 6, 'Sales'),
(173, 65, 8, 'Data Entry'),
(174, 65, 2, 'Microsoft Excel'),
(175, 65, 23, 'Technical Support'),
(176, 66, 4, 'Customer Service'),
(177, 66, 8, 'Data Entry'),
(178, 67, 2, 'Microsoft Excel'),
(179, 67, 22, 'Programming'),
(180, 67, 20, 'Graphic Design'),
(181, 67, 4, 'Customer Service'),
(182, 69, 1, 'Microsoft Word'),
(183, 69, 8, 'Data Entry'),
(184, 69, 2, 'Microsoft Excel'),
(185, 69, 4, 'Customer Service'),
(186, 69, 3, 'Microsoft PowerPoint'),
(187, 70, 5, 'Communication Skills'),
(188, 70, 4, 'Customer Service'),
(189, 70, 7, 'Bookkeeping'),
(190, 71, 12, 'Electrical Wiring'),
(191, 71, 24, 'Machine Operation'),
(192, 71, 28, 'Plumbing'),
(193, 71, 13, 'Carpentry'),
(194, 72, 19, 'Teaching'),
(195, 72, 3, 'Microsoft PowerPoint'),
(196, 72, 1, 'Microsoft Word'),
(197, 74, 18, 'Nursing Care'),
(198, 74, 1, 'Microsoft Word'),
(199, 74, 5, 'Communication Skills'),
(200, 75, 11, 'Welding'),
(201, 75, 10, 'Inventory Management'),
(202, 75, 25, 'Forklift Operation'),
(203, 76, 5, 'Communication Skills'),
(204, 76, 4, 'Customer Service'),
(205, 76, 1, 'Microsoft Word'),
(206, 76, 8, 'Data Entry'),
(207, 77, 8, 'Data Entry'),
(208, 77, 20, 'Graphic Design'),
(209, 77, 23, 'Technical Support'),
(210, 77, 21, 'Web Development'),
(211, 77, 2, 'Microsoft Excel'),
(212, 78, 4, 'Customer Service'),
(213, 78, 5, 'Communication Skills'),
(214, 78, 6, 'Sales'),
(215, 78, 1, 'Microsoft Word'),
(216, 79, 7, 'Bookkeeping'),
(217, 79, 4, 'Customer Service'),
(218, 80, 4, 'Customer Service'),
(219, 80, 10, 'Inventory Management'),
(220, 80, 5, 'Communication Skills'),
(221, 80, 9, 'Cashiering'),
(222, 81, 8, 'Data Entry'),
(223, 81, 22, 'Programming'),
(224, 81, 20, 'Graphic Design'),
(225, 81, 23, 'Technical Support'),
(226, 82, 22, 'Programming'),
(227, 82, 23, 'Technical Support'),
(228, 82, 8, 'Data Entry'),
(229, 83, 14, 'Driving (Professional License)'),
(230, 83, 10, 'Inventory Management'),
(231, 83, 25, 'Forklift Operation'),
(232, 83, 26, 'Warehouse Operations'),
(233, 83, 1, 'Microsoft Word'),
(234, 84, 1, 'Microsoft Word'),
(235, 84, 7, 'Bookkeeping'),
(236, 84, 2, 'Microsoft Excel'),
(237, 84, 5, 'Communication Skills'),
(238, 84, 3, 'Microsoft PowerPoint'),
(239, 85, 26, 'Warehouse Operations'),
(240, 85, 25, 'Forklift Operation'),
(241, 85, 11, 'Welding'),
(242, 86, 19, 'Teaching'),
(243, 86, 1, 'Microsoft Word'),
(244, 87, 4, 'Customer Service'),
(245, 87, 9, 'Cashiering'),
(246, 87, 10, 'Inventory Management'),
(247, 88, 11, 'Welding'),
(248, 88, 10, 'Inventory Management'),
(249, 89, 16, 'Food Handling'),
(250, 89, 4, 'Customer Service'),
(251, 90, 16, 'Food Handling'),
(252, 90, 4, 'Customer Service'),
(253, 90, 17, 'Housekeeping'),
(254, 92, 8, 'Data Entry'),
(255, 92, 4, 'Customer Service'),
(256, 92, 7, 'Bookkeeping'),
(257, 93, 19, 'Teaching'),
(258, 93, 3, 'Microsoft PowerPoint'),
(259, 94, 25, 'Forklift Operation'),
(260, 94, 14, 'Driving (Professional License)'),
(261, 94, 10, 'Inventory Management'),
(262, 94, 1, 'Microsoft Word'),
(263, 95, 10, 'Inventory Management'),
(264, 95, 5, 'Communication Skills'),
(265, 96, 20, 'Graphic Design'),
(266, 96, 21, 'Web Development'),
(267, 96, 23, 'Technical Support'),
(268, 97, 5, 'Communication Skills'),
(269, 97, 1, 'Microsoft Word'),
(270, 97, 3, 'Microsoft PowerPoint'),
(271, 97, 7, 'Bookkeeping'),
(272, 98, 4, 'Customer Service'),
(273, 98, 2, 'Microsoft Excel'),
(274, 99, 10, 'Inventory Management'),
(275, 99, 25, 'Forklift Operation'),
(276, 99, 14, 'Driving (Professional License)'),
(277, 100, 8, 'Data Entry'),
(278, 100, 21, 'Web Development'),
(279, 100, 2, 'Microsoft Excel'),
(280, 101, 8, 'Data Entry'),
(281, 101, 4, 'Customer Service'),
(282, 101, 2, 'Microsoft Excel'),
(283, 102, 4, 'Customer Service'),
(284, 102, 9, 'Cashiering'),
(285, 102, 10, 'Inventory Management'),
(286, 103, 18, 'Nursing Care'),
(287, 103, 4, 'Customer Service'),
(288, 103, 5, 'Communication Skills'),
(289, 105, 10, 'Inventory Management'),
(290, 105, 5, 'Communication Skills'),
(291, 105, 9, 'Cashiering'),
(292, 105, 6, 'Sales'),
(293, 106, 23, 'Technical Support'),
(294, 106, 20, 'Graphic Design'),
(295, 106, 21, 'Web Development'),
(296, 106, 1, 'Microsoft Word'),
(297, 107, 20, 'Graphic Design'),
(298, 107, 8, 'Data Entry'),
(299, 107, 22, 'Programming'),
(300, 107, 2, 'Microsoft Excel'),
(301, 108, 26, 'Warehouse Operations'),
(302, 108, 25, 'Forklift Operation'),
(303, 108, 10, 'Inventory Management'),
(304, 108, 24, 'Machine Operation'),
(305, 108, 5, 'Communication Skills'),
(306, 109, 8, 'Data Entry'),
(307, 109, 4, 'Customer Service'),
(308, 109, 7, 'Bookkeeping'),
(309, 110, 18, 'Nursing Care'),
(310, 110, 5, 'Communication Skills'),
(311, 110, 4, 'Customer Service'),
(312, 110, 1, 'Microsoft Word'),
(313, 111, 16, 'Food Handling'),
(314, 111, 9, 'Cashiering'),
(315, 111, 17, 'Housekeeping'),
(316, 111, 1, 'Microsoft Word'),
(317, 112, 6, 'Sales'),
(318, 112, 9, 'Cashiering'),
(319, 112, 10, 'Inventory Management'),
(320, 112, 5, 'Communication Skills'),
(321, 113, 23, 'Technical Support'),
(322, 113, 22, 'Programming'),
(323, 113, 20, 'Graphic Design'),
(324, 114, 10, 'Inventory Management'),
(325, 114, 6, 'Sales'),
(326, 116, 18, 'Nursing Care'),
(327, 116, 1, 'Microsoft Word'),
(328, 116, 4, 'Customer Service'),
(329, 116, 5, 'Communication Skills'),
(330, 117, 9, 'Cashiering'),
(331, 117, 16, 'Food Handling'),
(332, 117, 4, 'Customer Service'),
(333, 118, 10, 'Inventory Management'),
(334, 118, 4, 'Customer Service'),
(335, 118, 9, 'Cashiering'),
(336, 119, 16, 'Food Handling'),
(337, 119, 9, 'Cashiering'),
(338, 119, 15, 'Cooking'),
(339, 120, 1, 'Microsoft Word'),
(340, 120, 3, 'Microsoft PowerPoint'),
(341, 122, 5, 'Communication Skills'),
(342, 122, 10, 'Inventory Management'),
(343, 122, 6, 'Sales'),
(344, 122, 9, 'Cashiering'),
(345, 123, 14, 'Driving (Professional License)'),
(346, 123, 10, 'Inventory Management'),
(347, 124, 10, 'Inventory Management'),
(348, 124, 5, 'Communication Skills'),
(349, 124, 4, 'Customer Service'),
(350, 125, 1, 'Microsoft Word'),
(351, 125, 5, 'Communication Skills'),
(352, 125, 7, 'Bookkeeping'),
(353, 126, 10, 'Inventory Management'),
(354, 126, 25, 'Forklift Operation'),
(355, 127, 19, 'Teaching'),
(356, 127, 2, 'Microsoft Excel'),
(357, 127, 1, 'Microsoft Word'),
(358, 128, 10, 'Inventory Management'),
(359, 128, 4, 'Customer Service'),
(360, 128, 5, 'Communication Skills'),
(361, 128, 9, 'Cashiering'),
(362, 128, 6, 'Sales'),
(363, 129, 13, 'Carpentry'),
(364, 129, 11, 'Welding'),
(365, 129, 24, 'Machine Operation'),
(366, 130, 19, 'Teaching'),
(367, 130, 1, 'Microsoft Word'),
(368, 130, 3, 'Microsoft PowerPoint'),
(369, 130, 2, 'Microsoft Excel'),
(370, 130, 5, 'Communication Skills'),
(371, 131, 28, 'Plumbing'),
(372, 131, 13, 'Carpentry'),
(373, 131, 12, 'Electrical Wiring'),
(374, 131, 24, 'Machine Operation'),
(375, 132, 15, 'Cooking'),
(376, 132, 9, 'Cashiering'),
(377, 133, 22, 'Programming'),
(378, 133, 23, 'Technical Support'),
(379, 133, 8, 'Data Entry'),
(380, 133, 2, 'Microsoft Excel'),
(381, 133, 21, 'Web Development'),
(382, 134, 4, 'Customer Service'),
(383, 134, 15, 'Cooking'),
(384, 134, 17, 'Housekeeping'),
(385, 135, 18, 'Nursing Care'),
(386, 135, 5, 'Communication Skills'),
(387, 135, 4, 'Customer Service'),
(388, 135, 1, 'Microsoft Word'),
(389, 136, 17, 'Housekeeping'),
(390, 136, 16, 'Food Handling'),
(391, 136, 15, 'Cooking'),
(392, 136, 5, 'Communication Skills'),
(393, 137, 26, 'Warehouse Operations'),
(394, 137, 27, 'Security Services'),
(395, 137, 10, 'Inventory Management'),
(396, 138, 10, 'Inventory Management'),
(397, 138, 24, 'Machine Operation'),
(398, 138, 26, 'Warehouse Operations'),
(399, 138, 5, 'Communication Skills'),
(400, 139, 5, 'Communication Skills'),
(401, 139, 10, 'Inventory Management'),
(402, 139, 4, 'Customer Service'),
(403, 140, 19, 'Teaching'),
(404, 140, 5, 'Communication Skills'),
(405, 140, 3, 'Microsoft PowerPoint'),
(406, 141, 7, 'Bookkeeping'),
(407, 141, 2, 'Microsoft Excel'),
(408, 141, 5, 'Communication Skills'),
(409, 141, 8, 'Data Entry'),
(410, 141, 4, 'Customer Service'),
(411, 143, 4, 'Customer Service'),
(412, 143, 1, 'Microsoft Word'),
(413, 143, 8, 'Data Entry'),
(414, 144, 16, 'Food Handling'),
(415, 144, 4, 'Customer Service'),
(416, 144, 9, 'Cashiering'),
(417, 144, 15, 'Cooking'),
(418, 145, 13, 'Carpentry'),
(419, 145, 11, 'Welding'),
(420, 145, 12, 'Electrical Wiring'),
(421, 145, 24, 'Machine Operation'),
(422, 145, 5, 'Communication Skills'),
(423, 146, 12, 'Electrical Wiring'),
(424, 146, 28, 'Plumbing'),
(425, 146, 24, 'Machine Operation'),
(426, 146, 1, 'Microsoft Word'),
(427, 148, 3, 'Microsoft PowerPoint'),
(428, 148, 2, 'Microsoft Excel'),
(429, 148, 4, 'Customer Service'),
(430, 149, 6, 'Sales'),
(431, 149, 9, 'Cashiering'),
(432, 150, 10, 'Inventory Management'),
(433, 150, 25, 'Forklift Operation'),
(434, 150, 11, 'Welding'),
(435, 150, 24, 'Machine Operation'),
(436, 150, 26, 'Warehouse Operations'),
(437, 151, 11, 'Welding'),
(438, 151, 13, 'Carpentry'),
(439, 151, 12, 'Electrical Wiring'),
(440, 151, 24, 'Machine Operation'),
(441, 151, 28, 'Plumbing'),
(442, 152, 17, 'Housekeeping'),
(443, 152, 16, 'Food Handling'),
(444, 152, 9, 'Cashiering'),
(445, 152, 4, 'Customer Service'),
(446, 152, 5, 'Communication Skills'),
(447, 153, 19, 'Teaching'),
(448, 153, 2, 'Microsoft Excel'),
(449, 153, 5, 'Communication Skills'),
(450, 153, 1, 'Microsoft Word'),
(451, 155, 2, 'Microsoft Excel'),
(452, 155, 7, 'Bookkeeping'),
(453, 156, 9, 'Cashiering'),
(454, 156, 5, 'Communication Skills'),
(455, 156, 6, 'Sales'),
(456, 156, 10, 'Inventory Management'),
(457, 156, 4, 'Customer Service'),
(458, 157, 19, 'Teaching'),
(459, 157, 2, 'Microsoft Excel'),
(460, 157, 5, 'Communication Skills'),
(461, 160, 7, 'Bookkeeping'),
(462, 160, 1, 'Microsoft Word'),
(463, 160, 5, 'Communication Skills'),
(464, 160, 2, 'Microsoft Excel'),
(465, 162, 1, 'Microsoft Word'),
(466, 162, 7, 'Bookkeeping'),
(467, 162, 4, 'Customer Service'),
(468, 166, 10, 'Inventory Management'),
(469, 166, 26, 'Warehouse Operations'),
(470, 166, 11, 'Welding'),
(471, 167, 13, 'Carpentry'),
(472, 167, 28, 'Plumbing'),
(473, 168, 19, 'Teaching'),
(474, 168, 5, 'Communication Skills'),
(475, 168, 2, 'Microsoft Excel'),
(476, 168, 3, 'Microsoft PowerPoint'),
(477, 169, 9, 'Cashiering'),
(478, 169, 6, 'Sales'),
(479, 169, 10, 'Inventory Management'),
(480, 169, 4, 'Customer Service'),
(481, 172, 21, 'Web Development'),
(482, 172, 20, 'Graphic Design'),
(483, 172, 8, 'Data Entry'),
(484, 172, 2, 'Microsoft Excel'),
(485, 172, 1, 'Microsoft Word'),
(486, 174, 25, 'Forklift Operation'),
(487, 174, 24, 'Machine Operation'),
(488, 174, 10, 'Inventory Management'),
(489, 175, 23, 'Technical Support'),
(490, 175, 22, 'Programming'),
(491, 175, 21, 'Web Development'),
(492, 176, 22, 'Programming'),
(493, 176, 8, 'Data Entry'),
(494, 178, 25, 'Forklift Operation'),
(495, 178, 10, 'Inventory Management'),
(496, 179, 20, 'Graphic Design'),
(497, 179, 23, 'Technical Support'),
(498, 179, 2, 'Microsoft Excel'),
(499, 179, 22, 'Programming'),
(500, 180, 18, 'Nursing Care'),
(501, 180, 4, 'Customer Service'),
(502, 180, 5, 'Communication Skills'),
(503, 181, 26, 'Warehouse Operations'),
(504, 181, 24, 'Machine Operation'),
(505, 181, 11, 'Welding'),
(506, 181, 5, 'Communication Skills'),
(507, 182, 21, 'Web Development'),
(508, 182, 2, 'Microsoft Excel'),
(509, 182, 22, 'Programming'),
(510, 182, 23, 'Technical Support'),
(511, 182, 5, 'Communication Skills'),
(512, 184, 5, 'Communication Skills'),
(513, 184, 4, 'Customer Service'),
(514, 184, 7, 'Bookkeeping'),
(515, 185, 26, 'Warehouse Operations'),
(516, 185, 10, 'Inventory Management'),
(517, 185, 25, 'Forklift Operation'),
(518, 186, 17, 'Housekeeping'),
(519, 186, 16, 'Food Handling'),
(520, 186, 9, 'Cashiering'),
(521, 187, 20, 'Graphic Design'),
(522, 187, 22, 'Programming'),
(523, 187, 21, 'Web Development'),
(524, 190, 7, 'Bookkeeping'),
(525, 190, 8, 'Data Entry'),
(526, 190, 5, 'Communication Skills'),
(527, 190, 2, 'Microsoft Excel'),
(528, 190, 4, 'Customer Service'),
(529, 191, 10, 'Inventory Management'),
(530, 191, 5, 'Communication Skills'),
(531, 191, 6, 'Sales'),
(532, 192, 10, 'Inventory Management'),
(533, 192, 6, 'Sales'),
(534, 192, 9, 'Cashiering'),
(535, 192, 4, 'Customer Service'),
(536, 193, 1, 'Microsoft Word'),
(537, 193, 7, 'Bookkeeping'),
(538, 194, 16, 'Food Handling'),
(539, 194, 17, 'Housekeeping'),
(540, 194, 15, 'Cooking'),
(541, 195, 16, 'Food Handling'),
(542, 195, 4, 'Customer Service'),
(543, 195, 17, 'Housekeeping'),
(544, 196, 1, 'Microsoft Word'),
(545, 196, 5, 'Communication Skills'),
(546, 196, 2, 'Microsoft Excel'),
(547, 197, 28, 'Plumbing'),
(548, 197, 24, 'Machine Operation'),
(549, 197, 11, 'Welding'),
(550, 197, 13, 'Carpentry'),
(551, 198, 1, 'Microsoft Word'),
(552, 198, 8, 'Data Entry'),
(553, 198, 4, 'Customer Service'),
(554, 200, 5, 'Communication Skills'),
(555, 200, 4, 'Customer Service'),
(556, 200, 2, 'Microsoft Excel'),
(557, 201, 25, 'Forklift Operation'),
(558, 201, 14, 'Driving (Professional License)'),
(559, 201, 10, 'Inventory Management'),
(560, 201, 5, 'Communication Skills'),
(561, 202, 4, 'Customer Service'),
(562, 202, 6, 'Sales'),
(563, 202, 9, 'Cashiering'),
(564, 202, 10, 'Inventory Management'),
(565, 202, 1, 'Microsoft Word'),
(566, 203, 19, 'Teaching'),
(567, 203, 2, 'Microsoft Excel'),
(568, 203, 3, 'Microsoft PowerPoint'),
(569, 204, 10, 'Inventory Management'),
(570, 204, 9, 'Cashiering'),
(571, 204, 4, 'Customer Service'),
(572, 204, 6, 'Sales'),
(573, 204, 5, 'Communication Skills'),
(574, 205, 18, 'Nursing Care'),
(575, 205, 5, 'Communication Skills'),
(576, 205, 1, 'Microsoft Word'),
(577, 206, 5, 'Communication Skills'),
(578, 206, 8, 'Data Entry'),
(579, 208, 5, 'Communication Skills'),
(580, 208, 6, 'Sales'),
(581, 208, 9, 'Cashiering'),
(582, 209, 25, 'Forklift Operation'),
(583, 209, 10, 'Inventory Management'),
(584, 209, 26, 'Warehouse Operations'),
(585, 210, 18, 'Nursing Care'),
(586, 210, 4, 'Customer Service'),
(587, 211, 4, 'Customer Service'),
(588, 211, 5, 'Communication Skills'),
(589, 212, 9, 'Cashiering'),
(590, 212, 17, 'Housekeeping'),
(591, 212, 15, 'Cooking'),
(592, 212, 4, 'Customer Service'),
(593, 213, 25, 'Forklift Operation'),
(594, 213, 10, 'Inventory Management'),
(595, 213, 24, 'Machine Operation'),
(596, 214, 22, 'Programming'),
(597, 214, 21, 'Web Development'),
(598, 214, 8, 'Data Entry'),
(599, 214, 2, 'Microsoft Excel'),
(600, 214, 23, 'Technical Support'),
(601, 215, 11, 'Welding'),
(602, 215, 28, 'Plumbing'),
(603, 215, 24, 'Machine Operation'),
(604, 216, 18, 'Nursing Care'),
(605, 216, 4, 'Customer Service'),
(606, 216, 1, 'Microsoft Word'),
(607, 217, 10, 'Inventory Management'),
(608, 217, 25, 'Forklift Operation'),
(609, 217, 24, 'Machine Operation'),
(610, 218, 5, 'Communication Skills'),
(611, 218, 10, 'Inventory Management'),
(612, 218, 6, 'Sales'),
(613, 218, 4, 'Customer Service'),
(614, 220, 5, 'Communication Skills'),
(615, 220, 6, 'Sales'),
(616, 220, 10, 'Inventory Management'),
(617, 220, 9, 'Cashiering'),
(618, 220, 4, 'Customer Service'),
(619, 221, 4, 'Customer Service'),
(620, 221, 5, 'Communication Skills'),
(621, 221, 2, 'Microsoft Excel'),
(622, 222, 21, 'Web Development'),
(623, 222, 20, 'Graphic Design'),
(624, 222, 8, 'Data Entry'),
(625, 223, 5, 'Communication Skills'),
(626, 223, 1, 'Microsoft Word'),
(627, 223, 3, 'Microsoft PowerPoint'),
(628, 223, 8, 'Data Entry'),
(629, 223, 4, 'Customer Service'),
(630, 224, 14, 'Driving (Professional License)'),
(631, 224, 25, 'Forklift Operation'),
(632, 225, 26, 'Warehouse Operations'),
(633, 225, 10, 'Inventory Management'),
(634, 225, 5, 'Communication Skills');
INSERT INTO `jobseeker_skills` (`id`, `jobseeker_id`, `skill_id`, `skill_name`) VALUES
(635, 227, 27, 'Security Services'),
(636, 227, 25, 'Forklift Operation'),
(637, 227, 10, 'Inventory Management'),
(638, 228, 5, 'Communication Skills'),
(639, 228, 10, 'Inventory Management'),
(640, 228, 4, 'Customer Service'),
(641, 229, 17, 'Housekeeping'),
(642, 229, 9, 'Cashiering'),
(643, 229, 15, 'Cooking'),
(644, 229, 4, 'Customer Service'),
(645, 230, 4, 'Customer Service'),
(646, 230, 17, 'Housekeeping'),
(647, 230, 9, 'Cashiering'),
(648, 231, 7, 'Bookkeeping'),
(649, 231, 1, 'Microsoft Word'),
(650, 231, 4, 'Customer Service'),
(651, 232, 24, 'Machine Operation'),
(652, 232, 28, 'Plumbing'),
(653, 232, 12, 'Electrical Wiring'),
(654, 232, 11, 'Welding'),
(655, 233, 13, 'Carpentry'),
(656, 233, 12, 'Electrical Wiring'),
(657, 233, 28, 'Plumbing'),
(658, 234, 11, 'Welding'),
(659, 234, 25, 'Forklift Operation'),
(660, 234, 10, 'Inventory Management'),
(661, 235, 12, 'Electrical Wiring'),
(662, 235, 11, 'Welding'),
(663, 236, 10, 'Inventory Management'),
(664, 236, 27, 'Security Services'),
(665, 236, 25, 'Forklift Operation'),
(666, 236, 14, 'Driving (Professional License)'),
(667, 237, 10, 'Inventory Management'),
(668, 237, 9, 'Cashiering'),
(669, 237, 4, 'Customer Service'),
(670, 237, 5, 'Communication Skills'),
(671, 238, 10, 'Inventory Management'),
(672, 238, 4, 'Customer Service'),
(673, 239, 9, 'Cashiering'),
(674, 239, 15, 'Cooking'),
(675, 239, 1, 'Microsoft Word'),
(676, 240, 25, 'Forklift Operation'),
(677, 240, 26, 'Warehouse Operations'),
(678, 240, 4, 'Customer Service'),
(679, 241, 21, 'Web Development'),
(680, 241, 20, 'Graphic Design'),
(681, 242, 27, 'Security Services'),
(682, 242, 14, 'Driving (Professional License)'),
(683, 242, 25, 'Forklift Operation'),
(684, 242, 10, 'Inventory Management'),
(685, 242, 26, 'Warehouse Operations'),
(686, 243, 19, 'Teaching'),
(687, 243, 1, 'Microsoft Word'),
(688, 243, 5, 'Communication Skills'),
(689, 244, 27, 'Security Services'),
(690, 244, 26, 'Warehouse Operations'),
(691, 244, 10, 'Inventory Management'),
(692, 244, 14, 'Driving (Professional License)'),
(693, 245, 14, 'Driving (Professional License)'),
(694, 245, 26, 'Warehouse Operations'),
(695, 245, 25, 'Forklift Operation'),
(696, 245, 10, 'Inventory Management'),
(697, 247, 14, 'Driving (Professional License)'),
(698, 247, 27, 'Security Services'),
(699, 247, 10, 'Inventory Management'),
(700, 248, 4, 'Customer Service'),
(701, 248, 2, 'Microsoft Excel'),
(702, 248, 7, 'Bookkeeping'),
(703, 250, 24, 'Machine Operation'),
(704, 250, 11, 'Welding'),
(705, 250, 12, 'Electrical Wiring'),
(706, 250, 28, 'Plumbing'),
(707, 250, 5, 'Communication Skills'),
(708, 251, 16, 'Food Handling'),
(709, 251, 4, 'Customer Service'),
(710, 251, 15, 'Cooking'),
(711, 252, 4, 'Customer Service'),
(712, 252, 17, 'Housekeeping'),
(713, 252, 9, 'Cashiering'),
(714, 252, 15, 'Cooking'),
(715, 252, 16, 'Food Handling'),
(716, 253, 5, 'Communication Skills'),
(717, 253, 6, 'Sales'),
(718, 253, 9, 'Cashiering'),
(719, 253, 10, 'Inventory Management'),
(720, 253, 4, 'Customer Service'),
(721, 255, 10, 'Inventory Management'),
(722, 255, 14, 'Driving (Professional License)'),
(723, 257, 24, 'Machine Operation'),
(724, 257, 26, 'Warehouse Operations'),
(725, 257, 25, 'Forklift Operation'),
(726, 257, 10, 'Inventory Management'),
(727, 258, 9, 'Cashiering'),
(728, 258, 6, 'Sales'),
(729, 258, 4, 'Customer Service'),
(730, 258, 5, 'Communication Skills'),
(731, 258, 10, 'Inventory Management'),
(732, 259, 9, 'Cashiering'),
(733, 259, 17, 'Housekeeping'),
(734, 260, 10, 'Inventory Management'),
(735, 260, 25, 'Forklift Operation'),
(736, 260, 5, 'Communication Skills'),
(737, 261, 14, 'Driving (Professional License)'),
(738, 261, 27, 'Security Services'),
(739, 261, 25, 'Forklift Operation'),
(740, 261, 10, 'Inventory Management'),
(741, 262, 8, 'Data Entry'),
(742, 262, 5, 'Communication Skills'),
(743, 262, 4, 'Customer Service'),
(744, 262, 1, 'Microsoft Word'),
(745, 265, 5, 'Communication Skills'),
(746, 265, 10, 'Inventory Management'),
(747, 265, 4, 'Customer Service'),
(748, 265, 6, 'Sales'),
(749, 266, 6, 'Sales'),
(750, 266, 10, 'Inventory Management'),
(751, 266, 5, 'Communication Skills'),
(752, 266, 4, 'Customer Service'),
(753, 266, 1, 'Microsoft Word'),
(754, 268, 24, 'Machine Operation'),
(755, 268, 26, 'Warehouse Operations'),
(756, 268, 10, 'Inventory Management'),
(757, 269, 4, 'Customer Service'),
(758, 269, 17, 'Housekeeping'),
(759, 269, 15, 'Cooking'),
(760, 270, 2, 'Microsoft Excel'),
(761, 270, 7, 'Bookkeeping'),
(762, 270, 5, 'Communication Skills'),
(763, 270, 3, 'Microsoft PowerPoint'),
(764, 270, 8, 'Data Entry'),
(765, 271, 23, 'Technical Support'),
(766, 271, 20, 'Graphic Design'),
(767, 271, 2, 'Microsoft Excel'),
(768, 272, 3, 'Microsoft PowerPoint'),
(769, 272, 8, 'Data Entry'),
(770, 272, 7, 'Bookkeeping'),
(771, 272, 4, 'Customer Service'),
(772, 272, 1, 'Microsoft Word'),
(773, 273, 26, 'Warehouse Operations'),
(774, 273, 10, 'Inventory Management'),
(775, 274, 18, 'Nursing Care'),
(776, 274, 4, 'Customer Service'),
(777, 274, 5, 'Communication Skills'),
(778, 274, 1, 'Microsoft Word'),
(779, 275, 11, 'Welding'),
(780, 275, 10, 'Inventory Management'),
(781, 275, 4, 'Customer Service'),
(782, 276, 23, 'Technical Support'),
(783, 276, 20, 'Graphic Design'),
(784, 276, 21, 'Web Development'),
(785, 277, 19, 'Teaching'),
(786, 277, 1, 'Microsoft Word'),
(787, 277, 5, 'Communication Skills'),
(788, 277, 3, 'Microsoft PowerPoint'),
(789, 277, 2, 'Microsoft Excel'),
(790, 278, 8, 'Data Entry'),
(791, 278, 5, 'Communication Skills'),
(792, 278, 2, 'Microsoft Excel'),
(793, 280, 8, 'Data Entry'),
(794, 280, 5, 'Communication Skills'),
(795, 280, 4, 'Customer Service'),
(796, 280, 1, 'Microsoft Word'),
(797, 281, 27, 'Security Services'),
(798, 281, 14, 'Driving (Professional License)'),
(799, 281, 26, 'Warehouse Operations'),
(800, 282, 26, 'Warehouse Operations'),
(801, 282, 25, 'Forklift Operation'),
(802, 282, 10, 'Inventory Management'),
(803, 283, 2, 'Microsoft Excel'),
(804, 283, 1, 'Microsoft Word'),
(805, 283, 5, 'Communication Skills'),
(806, 283, 4, 'Customer Service'),
(807, 283, 8, 'Data Entry'),
(808, 284, 8, 'Data Entry'),
(809, 284, 7, 'Bookkeeping'),
(810, 284, 4, 'Customer Service'),
(811, 284, 3, 'Microsoft PowerPoint'),
(812, 285, 5, 'Communication Skills'),
(813, 285, 2, 'Microsoft Excel'),
(814, 285, 8, 'Data Entry'),
(815, 286, 26, 'Warehouse Operations'),
(816, 286, 25, 'Forklift Operation'),
(817, 286, 10, 'Inventory Management'),
(818, 287, 5, 'Communication Skills'),
(819, 287, 9, 'Cashiering'),
(820, 287, 4, 'Customer Service'),
(821, 287, 10, 'Inventory Management'),
(822, 288, 25, 'Forklift Operation'),
(823, 288, 11, 'Welding'),
(824, 289, 4, 'Customer Service'),
(825, 289, 16, 'Food Handling'),
(826, 289, 9, 'Cashiering'),
(827, 289, 17, 'Housekeeping'),
(828, 290, 1, 'Microsoft Word'),
(829, 290, 7, 'Bookkeeping'),
(830, 290, 3, 'Microsoft PowerPoint'),
(831, 291, 25, 'Forklift Operation'),
(832, 291, 11, 'Welding'),
(833, 291, 10, 'Inventory Management'),
(834, 291, 26, 'Warehouse Operations'),
(835, 292, 26, 'Warehouse Operations'),
(836, 292, 25, 'Forklift Operation'),
(837, 292, 11, 'Welding'),
(838, 292, 10, 'Inventory Management'),
(839, 292, 24, 'Machine Operation'),
(840, 293, 7, 'Bookkeeping'),
(841, 293, 1, 'Microsoft Word'),
(842, 293, 4, 'Customer Service'),
(843, 294, 13, 'Carpentry'),
(844, 294, 24, 'Machine Operation'),
(845, 294, 12, 'Electrical Wiring'),
(846, 294, 28, 'Plumbing'),
(847, 295, 25, 'Forklift Operation'),
(848, 295, 24, 'Machine Operation'),
(849, 295, 10, 'Inventory Management'),
(850, 297, 7, 'Bookkeeping'),
(851, 297, 8, 'Data Entry'),
(852, 298, 8, 'Data Entry'),
(853, 298, 4, 'Customer Service'),
(854, 298, 2, 'Microsoft Excel'),
(855, 298, 5, 'Communication Skills'),
(856, 299, 7, 'Bookkeeping'),
(857, 299, 4, 'Customer Service'),
(858, 300, 24, 'Machine Operation'),
(859, 300, 28, 'Plumbing'),
(860, 300, 11, 'Welding'),
(861, 308, 5, 'Communication Skills'),
(865, 309, 17, 'Housekeeping'),
(866, 313, 15, 'Cooking'),
(867, 313, 5, 'Communication Skills'),
(868, 316, 25, 'Forklift Operation'),
(869, 316, 26, 'Warehouse Operations'),
(870, 320, 5, 'Communication Skills'),
(871, 320, 24, 'Machine Operation'),
(872, 322, 22, 'Programming'),
(873, 322, 21, 'Web Development'),
(874, 326, 16, 'Food Handling'),
(875, 326, 5, 'Communication Skills'),
(876, 327, 5, 'Communication Skills'),
(877, 327, 1, 'Microsoft Word'),
(878, 327, 3, 'Microsoft PowerPoint'),
(879, 327, 2, 'Microsoft Excel'),
(882, 305, 15, 'Cooking'),
(883, 305, 20, 'Graphic Design'),
(884, 308, 21, 'Web Development'),
(885, 308, 2, 'Microsoft Excel'),
(886, 308, 22, 'Programming'),
(887, 308, 23, 'Technical Support'),
(889, 308, 30, 'Coding'),
(893, 332, 15, 'Cooking'),
(894, 332, 17, 'Housekeeping'),
(895, 332, 18, 'Nursing Care'),
(899, 334, 20, 'Graphic Design'),
(900, 334, 27, 'Security Services'),
(901, 334, 26, 'Warehouse Operations'),
(902, 335, 23, 'Technical Support'),
(903, 336, 6, 'Sales'),
(904, 336, 3, 'Microsoft PowerPoint'),
(905, 337, 22, 'Programming'),
(906, 338, 19, 'Teaching'),
(907, 338, 1, 'Microsoft Word'),
(908, 338, 30, 'Coding'),
(909, 331, 16, 'Food Handling'),
(910, 331, 15, 'Cooking'),
(911, 331, 4, 'Customer Service'),
(912, 333, 15, 'Cooking'),
(913, 333, 4, 'Customer Service'),
(914, 333, 16, 'Food Handling'),
(915, 38, 15, 'Cooking'),
(916, 38, 5, 'Communication Skills'),
(917, 38, 16, 'Food Handling'),
(918, 38, 4, 'Customer Service');

-- --------------------------------------------------------

--
-- Table structure for table `job_postings`
--

CREATE TABLE `job_postings` (
  `id` int(10) UNSIGNED NOT NULL,
  `employer_id` int(10) UNSIGNED NOT NULL,
  `job_title` varchar(255) NOT NULL,
  `job_description` text NOT NULL,
  `qualifications` text NOT NULL,
  `education_level` enum('High School','Vocational','College Level','Bachelor''s Degree','Master''s Degree') NOT NULL DEFAULT 'High School',
  `min_experience_years` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `salary_min` decimal(10,2) DEFAULT NULL,
  `salary_max` decimal(10,2) DEFAULT NULL,
  `vacancies` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `employment_type` enum('Full-time','Part-time','Contract','Temporary','Internship') NOT NULL,
  `work_location` varchar(255) NOT NULL,
  `application_deadline` date NOT NULL,
  `poster_image` varchar(255) DEFAULT NULL,
  `status` enum('draft','pending','active','rejected','closed','expired','taken_down') NOT NULL DEFAULT 'pending',
  `admin_remarks` text DEFAULT NULL,
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `job_postings`
--

INSERT INTO `job_postings` (`id`, `employer_id`, `job_title`, `job_description`, `qualifications`, `education_level`, `min_experience_years`, `salary_min`, `salary_max`, `vacancies`, `employment_type`, `work_location`, `application_deadline`, `poster_image`, `status`, `admin_remarks`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Customer Service Representative (Voice Account)', 'Handle inbound calls for a US-based telecom account. Resolve billing and service concerns, document every interaction accurately, and meet quality and productivity targets.', '- At least 2nd-year college level or higher\r\n- Good spoken and written English\r\n- Willing to work night shift and rotating rest days\r\n- Fresh graduates are welcome to apply', 'College Level', 0, '18000.00', '24000.00', 25, 'Full-time', 'Brgy. Balibago, Santa Rosa, Laguna', '2031-12-02', NULL, 'active', NULL, 1, '2026-09-09 08:48:48', '2026-09-08 03:13:48', '2026-11-30 03:06:38'),
(2, 1, 'Technical Support Representative', 'Provide first-level troubleshooting for internet and device concerns through phone and chat. Escalate complex issues and keep customers updated until resolution.', '- College level or graduate of any IT-related course\r\n- With basic knowledge of networking and computer hardware\r\n- Strong communication skills\r\n- Willing to work on shifting schedule', 'College Level', 1, '20000.00', '27000.00', 10, 'Full-time', 'Brgy. Balibago, Santa Rosa, Laguna', '2031-11-18', NULL, 'active', NULL, 1, '2026-08-17 11:30:12', '2026-08-16 15:10:12', '2026-11-30 03:06:38'),
(3, 1, 'Back Office Data Encoder', 'Encode and validate customer records, prepare daily accuracy reports, and support the operations team with document processing. Day shift, Monday to Friday.', '- At least 2nd-year college level\r\n- Fast and accurate typing\r\n- Proficient in Microsoft Excel and Word\r\n- Detail-oriented and able to meet daily quotas', 'College Level', 0, '16000.00', '19000.00', 8, 'Full-time', 'Brgy. Balibago, Santa Rosa, Laguna', '2031-11-27', NULL, 'active', NULL, 1, '2026-08-21 01:20:50', '2026-08-19 18:36:50', '2026-11-30 03:06:38'),
(4, 1, 'Team Leader, Customer Support', 'Lead a team of 15 to 20 agents, coach for performance and quality, and prepare weekly performance reports for the operations manager.', '- Bachelor\'s degree in any course\r\n- At least 3 years of experience in a call center, with 1 year as team leader\r\n- Strong coaching and communication skills\r\n- Proficient in Excel and PowerPoint', 'Bachelor\'s Degree', 3, '32000.00', '42000.00', 2, 'Full-time', 'Brgy. Balibago, Santa Rosa, Laguna', '2031-11-15', NULL, 'active', NULL, 1, '2026-10-05 07:52:50', '2026-09-18 02:39:30', '2026-11-30 03:06:38'),
(5, 2, 'Junior Web Developer', 'Build and maintain websites and web applications for local and overseas clients. Work with senior developers on front-end and back-end tasks.', '- Bachelor\'s degree in IT, Computer Science, or related course\r\n- Knowledge of HTML, CSS, JavaScript, and PHP or a similar language\r\n- Portfolio or school projects required\r\n- Fresh graduates are welcome', 'Bachelor\'s Degree', 0, '22000.00', '30000.00', 2, 'Full-time', 'Brgy. Tagapo, Santa Rosa, Laguna', '2031-11-26', NULL, 'active', NULL, 1, '2026-09-07 12:55:45', '2026-09-07 06:14:45', '2026-11-30 03:06:38'),
(6, 2, 'Graphic Designer', 'Create social media graphics, brand materials, and web assets for clients. Coordinate with account managers on revisions and deadlines.', '- College level or graduate of a design-related course\r\n- Proficient in Adobe Photoshop and Illustrator or Canva\r\n- With portfolio\r\n- At least 1 year of experience is an advantage', 'College Level', 1, '18000.00', '25000.00', 1, 'Full-time', 'Brgy. Tagapo, Santa Rosa, Laguna', '2031-11-25', NULL, 'active', NULL, 1, '2026-09-09 05:48:08', '2026-09-08 04:42:08', '2026-11-30 03:06:38'),
(7, 2, 'IT Intern (Web Development)', 'Internship program for students in their final year. Assist the development team, learn the agency workflow, and work on real client tasks under supervision.', '- 3rd or 4th year IT or Computer Science student\r\n- Willing to render at least 300 hours\r\n- Basic knowledge of HTML, CSS, and JavaScript\r\n- Endorsement letter from school required', 'College Level', 0, '4000.00', '6000.00', 3, 'Internship', 'Brgy. Tagapo, Santa Rosa, Laguna', '2031-12-12', NULL, 'active', NULL, 1, '2026-09-04 10:40:42', '2026-09-03 23:12:42', '2026-11-30 03:06:38'),
(8, 3, 'Cashier', 'Process customer payments, issue receipts, and balance the cash drawer at the end of each shift. Provide friendly service at the checkout counter.', '- High school graduate or higher\r\n- Honest, trustworthy, and good with numbers\r\n- Willing to work on shifting schedules including weekends and holidays\r\n- With cashiering experience is an advantage', 'High School', 0, '14000.00', '16500.00', 12, 'Full-time', 'Brgy. Dila, Santa Rosa, Laguna', '2031-11-16', NULL, 'active', NULL, 1, '2026-08-19 13:51:03', '2026-08-19 11:23:03', '2026-11-30 03:06:38'),
(9, 3, 'Sales Associate / Merchandiser', 'Arrange and replenish products on the shelves, assist customers, and keep displays clean and updated according to store standards.', '- High school graduate or higher\r\n- Physically fit and can lift boxes\r\n- Customer-oriented and with a pleasing personality\r\n- Willing to be assigned to any department', 'High School', 0, '14000.00', '16000.00', 10, 'Full-time', 'Brgy. Dila, Santa Rosa, Laguna', '2031-11-15', NULL, 'active', NULL, 1, '2026-08-25 08:43:32', '2026-08-24 15:36:32', '2026-11-30 03:06:38'),
(10, 3, 'Inventory Clerk', 'Receive deliveries, check them against purchase orders, encode stock movements, and assist in monthly stock counts.', '- Vocational or college level\r\n- With experience in inventory or warehouse work\r\n- Basic computer skills\r\n- Organized and detail-oriented', 'Vocational', 1, '15000.00', '18000.00', 5, 'Full-time', 'Brgy. Dila, Santa Rosa, Laguna', '2031-11-15', NULL, 'active', NULL, 1, '2026-09-11 08:21:31', '2026-09-10 12:39:31', '2026-11-30 03:06:38'),
(11, 3, 'Weekend Cashier (Part-time)', 'Part-time cashier for Saturdays and Sundays. Ideal for students and those looking for extra income.', '- At least high school graduate\r\n- Available every Saturday and Sunday\r\n- At least 18 years old\r\n- Good with numbers', 'High School', 0, '8000.00', '10000.00', 6, 'Part-time', 'Brgy. Dila, Santa Rosa, Laguna', '2026-12-05', NULL, 'closed', NULL, 1, '2026-08-26 17:13:34', '2026-08-25 17:04:34', '2026-10-14 05:39:02'),
(12, 4, 'Line Cook', 'Prepare and cook dishes for the hotel restaurant according to standard recipes, maintain kitchen cleanliness, and follow food safety practices.', '- Culinary or Hotel and Restaurant Management graduate, or with NC II in Cookery\r\n- At least 1 year of kitchen experience\r\n- With updated health card\r\n- Willing to work on shifting schedules', 'Vocational', 1, '16000.00', '20000.00', 4, 'Full-time', 'Brgy. Pulong Santa Cruz, Santa Rosa, Laguna', '2031-11-26', NULL, 'active', NULL, 1, '2026-09-13 22:08:13', '2026-09-12 07:19:13', '2026-11-30 03:06:38'),
(13, 4, 'Housekeeping Attendant', 'Clean and prepare guest rooms and public areas, replenish supplies, and report maintenance concerns to the housekeeping supervisor.', '- High school graduate or higher\r\n- With or without experience; training will be provided\r\n- Physically fit, honest, and hardworking\r\n- With updated health card', 'High School', 0, '14500.00', '16500.00', 6, 'Full-time', 'Brgy. Pulong Santa Cruz, Santa Rosa, Laguna', '2031-11-30', NULL, 'active', NULL, 1, '2026-09-19 11:45:28', '2026-09-17 11:37:28', '2026-11-30 03:06:38'),
(14, 4, 'Front Desk Agent', 'Handle guest check-in and check-out, reservations, and inquiries. Coordinate with housekeeping and the restaurant to ensure a pleasant stay for guests.', '- College level or graduate of Tourism or Hospitality Management\r\n- Good communication skills in English and Filipino\r\n- At least 1 year of front desk experience\r\n- Presentable and customer-oriented', 'College Level', 1, '16000.00', '20000.00', 2, 'Full-time', 'Brgy. Pulong Santa Cruz, Santa Rosa, Laguna', '2031-09-07', NULL, 'expired', NULL, 1, '2026-08-16 01:32:56', '2026-08-14 16:55:56', '2026-11-30 03:06:38'),
(15, 5, 'Structural Welder', 'Perform structural welding for steel frames and support structures on ongoing commercial and industrial projects around Santa Rosa.', '- Vocational graduate or with NC II in Shielded Metal Arc Welding\r\n- At least 2 years of experience in structural welding\r\n- Able to read basic construction drawings\r\n- Willing to work at project sites', 'Vocational', 2, '19000.00', '25000.00', 5, 'Contract', 'Various project sites, Santa Rosa, Laguna', '2031-11-22', NULL, 'active', NULL, 1, '2026-09-14 23:24:45', '2026-09-13 00:52:45', '2026-11-30 03:06:38'),
(16, 5, 'Electrician', 'Install and maintain electrical wiring, panels, and lighting for building projects. Follow safety standards and the electrical plans.', '- Vocational graduate or with NC II in Electrical Installation and Maintenance\r\n- At least 2 years of experience in building wiring\r\n- Familiar with the Philippine Electrical Code\r\n- Willing to work at project sites', 'Vocational', 2, '18000.00', '24000.00', 3, 'Contract', 'Various project sites, Santa Rosa, Laguna', '2031-12-20', NULL, 'active', NULL, 1, '2026-08-20 07:04:18', '2026-08-19 02:22:18', '2026-11-30 03:06:38'),
(17, 5, 'Carpenter (Formworks)', 'Build and dismantle formworks, scaffolding, and wooden structures for concrete works on residential and commercial projects.', '- High school graduate or higher\r\n- At least 2 years of experience in construction carpentry\r\n- Can read and follow simple plans\r\n- Willing to work at project sites', 'High School', 2, '17000.00', '21000.00', 6, 'Contract', 'Various project sites, Santa Rosa, Laguna', '2026-10-17', NULL, 'closed', NULL, 1, '2026-08-26 00:13:36', '2026-08-25 02:41:36', '2026-09-01 14:45:19'),
(18, 5, 'Plumber', 'Install and repair water supply and drainage lines for building projects and assist in testing and commissioning.', '- Vocational graduate or with NC II in Plumbing\r\n- At least 2 years of experience in building plumbing\r\n- Willing to work at project sites', 'Vocational', 2, '18000.00', '23000.00', 2, 'Contract', 'Various project sites, Santa Rosa, Laguna', '2026-10-24', NULL, 'rejected', 'INCOMPLETE REQUIREMENTS', 1, '2026-10-06 13:52:41', '2026-09-20 03:44:05', '2026-10-06 13:52:41'),
(19, 6, 'Staff Nurse', 'Provide direct patient care in the medical-surgical ward, administer medications, monitor vital signs, and maintain accurate patient records.', '- Bachelor of Science in Nursing\r\n- Licensed Registered Nurse (PRC)\r\n- At least 1 year of hospital experience\r\n- Willing to work on rotating shifts', 'Bachelor\'s Degree', 1, '24000.00', '30000.00', 4, 'Full-time', 'Brgy. Dita, Santa Rosa, Laguna', '2031-11-11', NULL, 'active', NULL, 1, '2026-09-02 08:10:44', '2026-09-02 06:04:44', '2026-11-30 03:06:38'),
(20, 6, 'Nursing Aide', 'Assist nurses with patient hygiene, mobility, and feeding. Help keep the ward clean and orderly and transport patients within the hospital.', '- Vocational graduate or with NC II in Caregiving preferred\r\n- Fresh graduates are welcome\r\n- Compassionate and patient\r\n- Willing to work on shifting schedules', 'Vocational', 0, '14500.00', '17000.00', 5, 'Full-time', 'Brgy. Dita, Santa Rosa, Laguna', '2031-11-18', NULL, 'active', NULL, 1, '2026-08-18 19:26:21', '2026-08-18 13:33:21', '2026-11-30 03:06:38'),
(21, 6, 'Medical Records Clerk', 'Maintain and file patient records, encode admissions and discharges, and assist the records officer with retrieval requests.', '- At least 2nd-year college level\r\n- Basic knowledge of MS Word and Excel\r\n- Organized and can keep patient information confidential', 'College Level', 0, '10000.00', '12000.00', 2, 'Full-time', 'Brgy. Dita, Santa Rosa, Laguna', '2026-12-17', NULL, 'rejected', 'Offered salary is below the current regional minimum wage for Region IV-A (CALABARZON). Please revise the salary range and resubmit for review.', 1, '2026-09-08 06:29:04', '2026-09-08 03:28:04', '2026-10-15 04:06:39'),
(22, 7, 'Grade School Teacher', 'Teach Grade 1 to 6 subjects, prepare lesson plans and assessments, and coordinate regularly with parents on student progress.', '- Bachelor of Elementary Education or equivalent\r\n- Licensed Professional Teacher (LPT) or has passed the LET\r\n- Good communication and classroom management skills\r\n- Fresh graduates are welcome', 'Bachelor\'s Degree', 0, '19000.00', '25000.00', 3, 'Full-time', 'Brgy. Malitlit, Santa Rosa, Laguna', '2031-11-17', NULL, 'active', NULL, 1, '2026-09-08 01:19:31', '2026-09-07 02:36:31', '2026-11-30 03:06:38'),
(23, 7, 'Administrative Aide', 'Support the school registrar and administrator with filing, encoding, and preparing school documents.', '- At least 2nd-year college level\r\n- Proficient in Microsoft Office\r\n- Organized and reliable', 'College Level', 0, '15000.00', '17000.00', 1, 'Full-time', 'Brgy. Malitlit, Santa Rosa, Laguna', '2031-11-01', NULL, 'draft', NULL, NULL, NULL, '2026-09-16 17:33:23', '2026-11-30 03:06:38'),
(24, 8, 'Production Operator (Electronics)', 'Assemble and inspect electronic components on the production line of our client company located in Santa Rosa. Follow work instructions and quality standards.', '- High school graduate\r\n- Height and eyesight requirements may apply\r\n- Willing to work on shifting schedules\r\n- Fresh graduates are welcome; training will be provided', 'High School', 0, '16500.00', '18500.00', 40, 'Contract', 'Client factory, Santa Rosa, Laguna', '2031-11-17', NULL, 'active', NULL, 1, '2026-08-22 06:53:34', '2026-08-20 21:24:34', '2026-11-30 03:06:38'),
(25, 8, 'Forklift Operator', 'Operate forklifts to load, unload, and move materials within the client warehouse. Peak season assignment.', '- Vocational graduate or high school graduate\r\n- With valid forklift operator certification\r\n- At least 1 year of forklift experience\r\n- Willing to work on shifting schedules', 'Vocational', 1, '17500.00', '20000.00', 6, 'Temporary', 'Client warehouse, Santa Rosa, Laguna', '2031-11-25', NULL, 'active', NULL, 1, '2026-09-14 04:05:11', '2026-09-12 16:52:11', '2026-11-30 03:06:38'),
(26, 8, 'Security Guard', 'Provide security services at client premises, monitor entrances, conduct patrols, and prepare incident reports.', '- High school graduate\r\n- With valid security guard license\r\n- Physically and mentally fit\r\n- Willing to be assigned to any client post in Santa Rosa', 'High School', 0, '16000.00', '18500.00', 10, 'Contract', 'Client sites, Santa Rosa, Laguna', '2031-12-15', NULL, 'active', NULL, 1, '2026-09-15 05:43:50', '2026-09-14 06:14:50', '2026-11-30 03:06:38'),
(27, 8, 'Company Driver', 'Drive company vehicles for a client company, transport personnel and materials, and keep the vehicle clean and in good condition.', '- Vocational graduate or high school graduate\r\n- Valid professional driver\'s license\r\n- At least 2 years of driving experience\r\n- Knowledgeable of routes in Laguna and Metro Manila', 'Vocational', 2, '18000.00', '23000.00', 3, 'Contract', 'Client company, Santa Rosa, Laguna', '2031-09-13', NULL, 'expired', NULL, 1, '2026-08-16 17:42:40', '2026-08-14 19:57:40', '2026-11-30 03:06:38'),
(28, 9, 'CNC Machine Operator', 'Set up and operate CNC machines to produce precision metal parts, perform in-process inspection, and record production output.', '- Vocational graduate or with NC II in Machining\r\n- At least 1 year of experience in machine operation\r\n- Able to read basic technical drawings\r\n- Willing to work on shifting schedules', 'Vocational', 1, '18500.00', '23000.00', 8, 'Full-time', 'Brgy. Don Jose, Santa Rosa, Laguna', '2031-12-09', NULL, 'active', NULL, 1, '2026-09-03 13:15:06', '2026-09-03 09:03:06', '2026-11-30 03:06:38'),
(29, 9, 'Warehouse and Inventory Coordinator', 'Manage raw materials and finished goods inventory, coordinate deliveries, and prepare weekly stock reports for the plant manager.', '- At least college level in Business, Logistics, or Industrial Engineering\r\n- At least 2 years of experience in warehouse or inventory control\r\n- Proficient in Microsoft Excel', 'College Level', 2, '22000.00', '28000.00', 1, 'Full-time', 'Brgy. Don Jose, Santa Rosa, Laguna', '2031-12-20', NULL, 'active', NULL, 1, '2026-10-05 06:47:44', '2026-09-18 01:14:52', '2026-11-30 03:06:38'),
(30, 9, 'Maintenance Technician (Electrical)', 'Perform preventive and corrective maintenance on production machines and plant electrical systems to minimize downtime.', '- Vocational graduate or with NC II in Electrical Installation and Maintenance\r\n- At least 3 years of industrial maintenance experience\r\n- Can read electrical schematics\r\n- Willing to work on shifting schedules and be on call', 'Vocational', 3, '22000.00', '30000.00', 2, 'Full-time', 'Brgy. Don Jose, Santa Rosa, Laguna', '2031-11-20', NULL, 'active', NULL, 1, '2026-09-17 00:13:37', '2026-09-15 11:14:37', '2026-11-30 03:06:38'),
(38, 17, 'Truck Driver', 'Job Overview:\r\nVilla Fria Trucking is seeking reliable, safety-conscious Commercial Truck Drivers to join our growing fleet. You will be responsible for safely operating semi-trucks, delivering freight efficiently across assigned regional or long-haul routes, and ensuring timely service for our clients.\r\n\r\nKey Responsibilities\r\nSafely transport commercial cargo and freight over scheduled routes on time.   \r\nConduct mandatory pre-trip and post-trip vehicle inspections.   \r\nMaintain accurate electronic driver logs, route documentation, and compliance records per DOT standards.  \r\nCoordinate directly with fleet dispatch, warehouse managers, and logistics team members.   \r\nEnsure proper load securement and cargo safety throughout transit.', 'Requirements & QualificationsLicense: \r\nValid Class A Commercial Driver’s License (CDL-A).   \r\nExperience: Minimum 1–2 years of verifiable tractor-trailer driving experience.\r\nDriving Record: Clean motor vehicle record (MVR) with strong defensive driving skills.   \r\nFlexibility: Comfortable with overnight schedules, long-haul routes, and driving in varied weather conditions.   \r\nMedical: Valid DOT Medical Examiner’s Certificate and ability to pass standard drug/alcohol screenings.', 'High School', 1, '17000.00', '25000.00', 3, 'Full-time', 'Brgy. Pulong Sta. Cruz, Santa Rosa, Laguna', '2031-11-18', 'uploads/job_posters/5054ea76c2f5e6f486d1f24de2082456.jpg', 'active', NULL, 1, '2026-10-15 04:58:49', '2026-10-15 04:57:54', '2026-11-30 03:06:38'),
(39, 18, 'Production Operator', 'Responsible for operating factory machinery, performing quality checks on products, and maintaining a clean and safe workspace.', 'High school graduate, willing to work in shifts, and no experience required (training will be provided).', 'High School', 0, NULL, NULL, 5, 'Full-time', 'Barangay Balibago', '2031-10-30', NULL, 'active', NULL, 1, '2026-10-23 08:09:12', '2026-10-15 14:42:05', '2026-11-30 03:06:38'),
(41, 17, 'Assistant Mechanic', 'Mechanic', 'Mechanic for at least 5 years', 'High School', 1, '700.00', '15000.00', 2, 'Full-time', 'Brgy. Kanluran, Santa Rosa City', '2031-12-12', 'uploads/job_posters/9f9e198523c7a9545d9ff4308a6d6b41.jpg', 'active', NULL, 1, '2026-10-23 07:58:20', '2026-10-23 07:56:49', '2026-11-30 03:06:38');
INSERT INTO `job_postings` (`id`, `employer_id`, `job_title`, `job_description`, `qualifications`, `education_level`, `min_experience_years`, `salary_min`, `salary_max`, `vacancies`, `employment_type`, `work_location`, `application_deadline`, `poster_image`, `status`, `admin_remarks`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(42, 8, 'IT Assistant', 'We are seeking a detail-oriented and tech-savvy IT Assistant to join our growing IT department. In this role, you will be responsible for maintaining hardware and software, managing digital infrastructure, providing first-level desktop support, and assisting with network troubleshooting. The ideal candidate possesses a strong analytical mindset, a passion for technology, and excellent communication skills to assist both technical and non-technical staff.', '• Education: Bachelor’s degree in Computer Science, Information Technology, or a related field (equivalent certifications and hands-on experience also accepted).\r\n• Experience: 1–3 years of experience in an IT helpdesk, desktop support, or technician role.\r\n• Technical Proficiencies:\r\n	• Deep familiarity with Windows and macOS environments.\r\n	• Hands-on knowledge of cloud tools and productivity suites like Google Workspace and Microsoft 365.\r\n	• Basic understanding of Local Area Networks (LAN), firewalls, Active Directory, and hardware assembly.\r\n• Soft Skills: Active listening, strong problem-solving capabilities, adaptability, and high attention to detail.', 'College Level', 5, NULL, NULL, 10, 'Full-time', 'Purok 3, Brgy. Tagapo, City of Santa Rosa, Laguna, 4026', '2026-10-29', NULL, 'rejected', 'No banner', 1, '2026-10-25 15:00:47', '2026-10-25 15:00:15', '2026-10-25 15:00:47'),
(43, 8, 'IT Assistant', 'We are seeking a detail-oriented and tech-savvy IT Assistant to join our growing IT department. In this role, you will be responsible for maintaining hardware and software, managing digital infrastructure, providing first-level desktop support, and assisting with network troubleshooting. The ideal candidate possesses a strong analytical mindset, a passion for technology, and excellent communication skills to assist both technical and non-technical staff.', '• Education: Bachelor’s degree in Computer Science, Information Technology, or a related field (equivalent certifications and hands-on experience also accepted).\r\n• Experience: 1–3 years of experience in an IT helpdesk, desktop support, or technician role.\r\n• Technical Proficiencies:\r\n	• Deep familiarity with Windows and macOS environments.\r\n	• Hands-on knowledge of cloud tools and productivity suites like Google Workspace and Microsoft 365.\r\n	• Basic understanding of Local Area Networks (LAN), firewalls, Active Directory, and hardware assembly.\r\n• Soft Skills: Active listening, strong problem-solving capabilities, adaptability, and high attention to detail.', 'College Level', 1, NULL, NULL, 5, 'Full-time', 'Purok 3, Brgy. Tagapo, City of Santa Rosa, Laguna, 4026', '2031-10-30', 'uploads/job_posters/b070edde8aa8d0d10c86f5a0d3aaf166.png', 'active', NULL, 1, '2026-10-26 09:20:12', '2026-10-25 15:02:11', '2026-11-30 03:06:38'),
(44, 20, 'IT Support', 'We are seeking a detail-oriented and tech-savvy IT Assistant to join our growing IT department. In this role, you will be responsible for maintaining hardware and software, managing digital infrastructure, providing first-level desktop support, and assisting with network troubleshooting. The ideal candidate possesses a strong analytical mindset, a passion for technology, and excellent communication skills to assist both technical and non-technical staff', '• Education: Bachelor’s degree in Computer Science, Information Technology, or a related field (equivalent certifications and hands-on experience also accepted).\r\n• Experience: 1–3 years of experience in an IT helpdesk, desktop support, or technician role.\r\n• Technical Proficiencies:\r\n	• Deep familiarity with Windows and macOS environments.\r\n	• Hands-on knowledge of cloud tools and productivity suites like Google Workspace and Microsoft 365.\r\n	• Basic understanding of Local Area Networks (LAN), firewalls, Active Directory, and hardware assembly.\r\n• Soft Skills: Active listening, strong problem-solving capabilities, adaptability, and high attention to detail.', 'College Level', 1, '15000.00', '26000.00', 2, 'Full-time', 'Brgy. Tagapo, Santa Rosa City, Laguna', '2031-12-15', 'uploads/job_posters/2b7296b62680219ab11877134ef89c32.png', 'active', NULL, 1, '2026-11-03 06:15:32', '2026-11-03 06:12:09', '2026-11-30 03:06:38'),
(46, 21, 'Assistant Pastry Baker', 'Responsible for preparing high-quality pastries, cakes, and baked goods daily. Assists the Head Pastry Chef in dough mixing, baking, and decorating while ensuring strictly clean food safety standards.', 'With formal training in baking or culinary arts (TESDA NCII is a plus). Knowledgeable in food safety and handling procedures. Ability to work in a high-paced kitchen environment.', 'Vocational', 0, NULL, NULL, 1, 'Full-time', 'Balibago', '2031-11-25', NULL, 'active', NULL, 1, '2026-11-07 16:04:50', '2026-11-07 16:04:02', '2026-11-30 03:06:38');

-- --------------------------------------------------------

--
-- Table structure for table `job_skills`
--

CREATE TABLE `job_skills` (
  `id` int(10) UNSIGNED NOT NULL,
  `job_id` int(10) UNSIGNED NOT NULL,
  `skill_id` int(10) UNSIGNED DEFAULT NULL,
  `skill_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `job_skills`
--

INSERT INTO `job_skills` (`id`, `job_id`, `skill_id`, `skill_name`) VALUES
(4, 1, 4, 'Customer Service'),
(5, 1, 5, 'Communication Skills'),
(6, 1, 8, 'Data Entry'),
(7, 2, 23, 'Technical Support'),
(8, 2, 5, 'Communication Skills'),
(9, 2, 4, 'Customer Service'),
(10, 3, 8, 'Data Entry'),
(11, 3, 2, 'Microsoft Excel'),
(12, 3, 1, 'Microsoft Word'),
(13, 4, 5, 'Communication Skills'),
(14, 4, 4, 'Customer Service'),
(15, 4, 2, 'Microsoft Excel'),
(16, 4, 3, 'Microsoft PowerPoint'),
(17, 5, 21, 'Web Development'),
(18, 5, 22, 'Programming'),
(19, 6, 20, 'Graphic Design'),
(20, 6, 5, 'Communication Skills'),
(21, 7, 22, 'Programming'),
(22, 7, 21, 'Web Development'),
(23, 8, 9, 'Cashiering'),
(24, 8, 4, 'Customer Service'),
(25, 9, 6, 'Sales'),
(26, 9, 4, 'Customer Service'),
(27, 9, 10, 'Inventory Management'),
(28, 10, 10, 'Inventory Management'),
(29, 10, 26, 'Warehouse Operations'),
(30, 10, 8, 'Data Entry'),
(31, 11, 9, 'Cashiering'),
(32, 11, 4, 'Customer Service'),
(33, 12, 15, 'Cooking'),
(34, 12, 16, 'Food Handling'),
(35, 13, 17, 'Housekeeping'),
(36, 13, 4, 'Customer Service'),
(37, 14, 4, 'Customer Service'),
(38, 14, 5, 'Communication Skills'),
(39, 14, 1, 'Microsoft Word'),
(40, 15, 11, 'Welding'),
(41, 15, 24, 'Machine Operation'),
(42, 16, 12, 'Electrical Wiring'),
(43, 17, 13, 'Carpentry'),
(44, 18, 28, 'Plumbing'),
(45, 19, 18, 'Nursing Care'),
(46, 19, 5, 'Communication Skills'),
(47, 20, 18, 'Nursing Care'),
(48, 20, 5, 'Communication Skills'),
(49, 21, 8, 'Data Entry'),
(50, 21, 1, 'Microsoft Word'),
(51, 21, 2, 'Microsoft Excel'),
(52, 22, 19, 'Teaching'),
(53, 22, 5, 'Communication Skills'),
(54, 22, 3, 'Microsoft PowerPoint'),
(55, 23, 1, 'Microsoft Word'),
(56, 23, 2, 'Microsoft Excel'),
(57, 23, 8, 'Data Entry'),
(58, 24, 24, 'Machine Operation'),
(59, 25, 25, 'Forklift Operation'),
(60, 25, 26, 'Warehouse Operations'),
(61, 26, 27, 'Security Services'),
(62, 27, 14, 'Driving (Professional License)'),
(63, 28, 24, 'Machine Operation'),
(64, 29, 10, 'Inventory Management'),
(65, 29, 26, 'Warehouse Operations'),
(66, 29, 2, 'Microsoft Excel'),
(67, 30, 12, 'Electrical Wiring'),
(68, 30, 24, 'Machine Operation'),
(84, 38, 5, 'Communication Skills'),
(85, 38, 14, 'Driving (Professional License)'),
(86, 38, 26, 'Warehouse Operations'),
(87, 39, 5, 'Communication Skills'),
(88, 39, 24, 'Machine Operation'),
(91, 41, 23, 'Technical Support'),
(92, 42, 8, 'Data Entry'),
(93, 42, 3, 'Microsoft PowerPoint'),
(94, 43, 30, 'Coding'),
(95, 43, 10, 'Inventory Management'),
(96, 43, 3, 'Microsoft PowerPoint'),
(97, 44, 30, 'Coding'),
(98, 44, 2, 'Microsoft Excel'),
(99, 44, 22, 'Programming'),
(100, 44, 23, 'Technical Support'),
(101, 44, 21, 'Web Development'),
(105, 46, 5, 'Communication Skills'),
(106, 46, 15, 'Cooking'),
(107, 46, 16, 'Food Handling');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(191) NOT NULL,
  `user_type` enum('jobseeker','employer','admin') NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `email`, `user_type`, `ip_address`, `attempted_at`) VALUES
(12, 'hr@casarosahotel.com.ph', 'employer', '203.189.116.236', '2026-10-26 06:39:13'),
(13, 'hr@casarosahotel.com.ph', 'employer', '203.189.116.236', '2026-10-26 06:39:22'),
(14, 'hr@casarosahotel.com.ph', 'employer', '203.189.116.236', '2026-10-26 06:39:35'),
(15, 'hr@casarosahotel.com.ph', 'employer', '203.189.116.236', '2026-10-26 06:39:44'),
(16, 'hr@casarosahotel.com.ph', 'employer', '203.189.116.236', '2026-10-26 06:39:53'),
(18, 'emman.atienza@ymail.com', 'admin', '203.189.116.236', '2026-10-26 06:43:28'),
(19, 'emman.atienza@ymail.com', 'admin', '203.189.116.236', '2026-10-26 06:43:39'),
(20, 'emman.atienza@ymail.com', 'admin', '203.189.116.236', '2026-10-26 06:43:48'),
(21, 'emman.atienza@ymail.com', 'admin', '203.189.116.236', '2026-10-26 06:43:57'),
(22, 'emman.atienza@ymail.com', 'admin', '203.189.116.236', '2026-10-26 06:44:06'),
(23, 'andrealoresto12@gmail.com', 'jobseeker', '136.158.70.66', '2026-11-05 00:07:11'),
(24, '1-230348@asiatech.edu.ph', 'admin', '149.30.139.199', '2026-11-08 06:28:51'),
(25, '1-230348@asiatech.edu.ph', 'admin', '149.30.139.199', '2026-11-08 06:29:22');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `user_type` enum('jobseeker','employer','admin') NOT NULL,
  `type` enum('application_status','new_applicant','verification_approved','verification_rejected','job_approved','job_rejected','job_taken_down','document_review','logo_review','employer_registered','document_submitted','referral_response') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(500) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `user_type`, `type`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(169, 1, 'admin', 'document_submitted', 'Company Logo Submitted for Review', '\"Sinag Builders & Engineering Corp.\" uploaded a new profile picture/logo for PESO review.', '/admin/pages/employer-verification.php', 1, '2026-10-03 17:54:07'),
(170, 4, 'admin', 'document_submitted', 'Company Logo Submitted for Review', '\"Sinag Builders & Engineering Corp.\" uploaded a new profile picture/logo for PESO review.', '/admin/pages/employer-verification.php', 0, '2026-10-03 17:54:07'),
(171, 5, 'admin', 'document_submitted', 'Company Logo Submitted for Review', '\"Sinag Builders & Engineering Corp.\" uploaded a new profile picture/logo for PESO review.', '/admin/pages/employer-verification.php', 0, '2026-10-03 17:54:07'),
(172, 5, 'employer', '', 'Profile Picture Rejected', 'Your submitted profile picture was not approved by PESO. Reason: Profile doesn\'t match to the company Your profile picture has reverted to its previous state.', '/employer/pages/my-profile.php', 1, '2026-10-03 17:55:01'),
(173, 1, 'admin', 'employer_registered', 'New Employer Registration', '\"Dela Paz Manufacturing Inc.\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-04 01:28:04'),
(174, 4, 'admin', 'employer_registered', 'New Employer Registration', '\"Dela Paz Manufacturing Inc.\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-04 01:28:04'),
(175, 5, 'admin', 'employer_registered', 'New Employer Registration', '\"Dela Paz Manufacturing Inc.\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-04 01:28:04'),
(176, 8, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Security Guard\".', 'applicants.php', 0, '2026-10-04 11:19:30'),
(177, 8, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Production Operator (Electronics)\".', 'applicants.php', 0, '2026-10-04 14:08:35'),
(178, 13, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Mechanic\".', 'applicants.php', 0, '2026-10-04 14:45:42'),
(179, 1, 'admin', 'document_submitted', 'Re-review Requested', '\"OilyPans\" requested a re-review of their account verification.', '/admin/pages/employer-verification.php', 0, '2026-10-05 00:31:51'),
(180, 4, 'admin', 'document_submitted', 'Re-review Requested', '\"OilyPans\" requested a re-review of their account verification.', '/admin/pages/employer-verification.php', 0, '2026-10-05 00:31:51'),
(181, 5, 'admin', 'document_submitted', 'Re-review Requested', '\"OilyPans\" requested a re-review of their account verification.', '/admin/pages/employer-verification.php', 0, '2026-10-05 00:31:51'),
(182, 12, 'employer', 'verification_rejected', 'Account Verification Rejected', 'Upload the documents correctly', '/employer/pages/account-verification.php', 1, '2026-10-05 00:32:25'),
(183, 26, 'jobseeker', 'application_status', 'PESO Referral — Action Needed', 'PESO wants to refer you to \"Security Guard\" at Pinoy WorkForce Manpower Services. Please accept or decline this referral.', '/jobseeker/pages/my-applications.php', 0, '2026-10-05 00:57:43'),
(184, 1, 'admin', 'employer_registered', 'New Employer Registration', '\"Villa fria hauling services\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 1, '2026-10-05 01:32:40'),
(185, 4, 'admin', 'employer_registered', 'New Employer Registration', '\"Villa fria hauling services\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-05 01:32:40'),
(186, 5, 'admin', 'employer_registered', 'New Employer Registration', '\"Villa fria hauling services\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-05 01:32:40'),
(187, 14, 'employer', 'verification_approved', 'Account Verified', 'Your employer account has been verified by PESO. You can now post job vacancies.', '/employer/pages/account-verification.php', 0, '2026-10-05 04:34:48'),
(188, 15, 'employer', 'verification_approved', 'Account Verified', 'Your employer account has been verified by PESO. You can now post job vacancies.', '/employer/pages/account-verification.php', 0, '2026-10-05 04:34:55'),
(189, 10, 'employer', 'verification_approved', 'Account Verified', 'Your employer account has been verified by PESO. You can now post job vacancies.', '/employer/pages/account-verification.php', 0, '2026-10-05 04:35:14'),
(190, 8, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Forklift Operator\".', 'applicants.php', 0, '2026-10-05 04:40:31'),
(191, 13, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Mechanic\".', 'applicants.php', 0, '2026-10-05 04:41:15'),
(192, 312, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Mechanic\" has been marked as Hired. Note: Congrats!', '/jobseeker/pages/my-applications.php', 1, '2026-10-05 04:41:39'),
(193, 13, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Mechanic\".', 'applicants.php', 0, '2026-10-05 05:37:36'),
(194, 314, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Mechanic\" has been marked as Hired.', '/jobseeker/pages/my-applications.php', 1, '2026-10-05 05:37:46'),
(195, 13, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Mechanic\".', 'applicants.php', 0, '2026-10-05 05:56:52'),
(196, 315, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Assistant Mechanic\" is under review. Note: Walang Resume', '/jobseeker/pages/my-applications.php', 1, '2026-10-05 05:57:17'),
(197, 315, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Mechanic\" has been marked as Hired.', '/jobseeker/pages/my-applications.php', 1, '2026-10-05 05:57:32'),
(198, 13, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Mechanic\".', 'applicants.php', 0, '2026-10-05 06:31:55'),
(199, 316, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Mechanic\" has been marked as Hired.', '/jobseeker/pages/my-applications.php', 0, '2026-10-05 06:32:14'),
(200, 316, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Assistant Mechanic\" has been shortlisted. Note: ...', '/jobseeker/pages/my-applications.php', 0, '2026-10-05 06:32:32'),
(201, 316, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Mechanic\" has been marked as Hired.', '/jobseeker/pages/my-applications.php', 0, '2026-10-05 06:32:43'),
(202, 316, 'jobseeker', 'application_status', 'PESO Referral — Action Needed', 'PESO wants to refer you to \"Forklift Operator\" at Pinoy WorkForce Manpower Services. Please accept or decline this referral.', '/jobseeker/pages/my-applications.php', 1, '2026-10-05 06:38:34'),
(203, 8, 'employer', 'new_applicant', 'New Referral Accepted', 'A PESO-referred jobseeker accepted the referral for \"Forklift Operator\" and is now an applicant.', 'applicants.php', 0, '2026-10-05 06:38:50'),
(204, 1, 'admin', 'employer_registered', 'New Employer Registration', '\"Sta. Rosa Manufacturing\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-05 06:43:59'),
(205, 4, 'admin', 'employer_registered', 'New Employer Registration', '\"Sta. Rosa Manufacturing\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-05 06:43:59'),
(206, 5, 'admin', 'employer_registered', 'New Employer Registration', '\"Sta. Rosa Manufacturing\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-05 06:43:59'),
(207, 1, 'admin', 'document_submitted', 'Document Submitted', '\"Sta. Rosa Manufacturing\" submitted the \"bir\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-05 06:45:28'),
(208, 4, 'admin', 'document_submitted', 'Document Submitted', '\"Sta. Rosa Manufacturing\" submitted the \"bir\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-05 06:45:28'),
(209, 5, 'admin', 'document_submitted', 'Document Submitted', '\"Sta. Rosa Manufacturing\" submitted the \"bir\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-05 06:45:28'),
(210, 16, 'employer', 'document_review', 'Document Approved', 'Your \"bir\" document has been approved.', '/employer/pages/account-verification.php', 1, '2026-10-05 06:45:45'),
(211, 16, 'employer', 'verification_approved', 'Account Verified', 'Your employer account has been verified by PESO. You can now post job vacancies.', '/employer/pages/account-verification.php', 1, '2026-10-05 06:45:48'),
(212, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Sta. Rosa Manufacturing\" submitted a job posting (\"Production Staff\") for PESO approval.', '/admin/pages/job-approval.php', 1, '2026-10-05 06:47:25'),
(213, 4, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Sta. Rosa Manufacturing\" submitted a job posting (\"Production Staff\") for PESO approval.', '/admin/pages/job-approval.php', 1, '2026-10-05 06:47:25'),
(214, 5, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Sta. Rosa Manufacturing\" submitted a job posting (\"Production Staff\") for PESO approval.', '/admin/pages/job-approval.php', 0, '2026-10-05 06:47:25'),
(215, 9, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Warehouse and Inventory Coordinator\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-10-05 06:47:44'),
(216, 9, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Warehouse and Inventory Coordinator\".', 'applicants.php', 0, '2026-10-05 06:50:24'),
(217, 16, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Production Staff\" is now live.', '/employer/pages/manage-jobs.php', 1, '2026-10-05 06:51:42'),
(218, 16, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Production Staff\".', 'applicants.php', 1, '2026-10-05 06:51:53'),
(219, 316, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Production Staff\" has been marked as Hired.', '/jobseeker/pages/my-applications.php', 1, '2026-10-05 06:52:08'),
(220, 1, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Team Leader, Customer Support\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-10-05 07:52:50'),
(221, 1, 'admin', 'document_submitted', 'Re-review Requested', '\"Golden Skillet Ware hub\" requested a re-review of their account verification.', '/admin/pages/employer-verification.php', 0, '2026-10-06 02:41:12'),
(222, 4, 'admin', 'document_submitted', 'Re-review Requested', '\"Golden Skillet Ware hub\" requested a re-review of their account verification.', '/admin/pages/employer-verification.php', 1, '2026-10-06 02:41:12'),
(223, 5, 'admin', 'document_submitted', 'Re-review Requested', '\"Golden Skillet Ware hub\" requested a re-review of their account verification.', '/admin/pages/employer-verification.php', 0, '2026-10-06 02:41:12'),
(224, 13, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Mechanic\".', 'applicants.php', 1, '2026-10-06 13:18:21'),
(225, 304, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Assistant Mechanic\" has been shortlisted. Note: .', '/jobseeker/pages/my-applications.php', 0, '2026-10-06 13:19:35'),
(226, 304, 'jobseeker', 'application_status', 'Application Update', 'Your application for \"Assistant Mechanic\" was not selected.', '/jobseeker/pages/my-applications.php', 0, '2026-10-06 13:19:46'),
(227, 311, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Mechanic\" has been marked as Hired. Note: TAGA BUHAT NG MOTOR', '/jobseeker/pages/my-applications.php', 0, '2026-10-06 13:20:01'),
(228, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Fadul Garage\" submitted a job posting (\"Excel Professional\") for PESO approval.', '/admin/pages/job-approval.php', 1, '2026-10-06 13:24:18'),
(229, 4, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Fadul Garage\" submitted a job posting (\"Excel Professional\") for PESO approval.', '/admin/pages/job-approval.php', 0, '2026-10-06 13:24:18'),
(230, 5, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Fadul Garage\" submitted a job posting (\"Excel Professional\") for PESO approval.', '/admin/pages/job-approval.php', 0, '2026-10-06 13:24:18'),
(231, 13, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Mechanic\".', 'applicants.php', 0, '2026-10-06 13:38:19'),
(232, 320, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Mechanic\" has been marked as Hired. Note: Congrats', '/jobseeker/pages/my-applications.php', 1, '2026-10-06 13:39:55'),
(233, 5, 'employer', 'job_rejected', 'Job Posting Rejected', 'INCOMPLETE REQUIREMENTS', '/employer/pages/manage-jobs.php', 0, '2026-10-06 13:52:41'),
(234, 13, 'employer', 'job_rejected', 'Job Posting Rejected', 'asd', '/employer/pages/manage-jobs.php', 1, '2026-10-06 13:59:50'),
(235, 304, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Maintenance Technician (Electrical)\" is under review.', '/jobseeker/pages/my-applications.php', 0, '2026-10-10 13:15:25'),
(236, 304, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Maintenance Technician (Electrical)\" has been shortlisted.', '/jobseeker/pages/my-applications.php', 0, '2026-10-10 13:15:57'),
(237, 304, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"Maintenance Technician (Electrical)\" has been moved to Interview. Schedule: Oct 20, 2026 10:10 AM at Google Meet Link.', '/jobseeker/pages/my-applications.php', 0, '2026-10-10 13:18:15'),
(238, 316, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Forklift Operator\" is under review.', '/jobseeker/pages/my-applications.php', 0, '2026-10-10 13:22:02'),
(239, 316, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Forklift Operator\" has been shortlisted.', '/jobseeker/pages/my-applications.php', 0, '2026-10-10 13:22:12'),
(240, 316, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"Forklift Operator\" has been moved to Interview. Schedule: Oct 29, 2026 12:25 PM at Gmeet Link.', '/jobseeker/pages/my-applications.php', 0, '2026-10-10 13:22:44'),
(241, 2, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Junior Web Developer\".', 'applicants.php', 0, '2026-10-10 15:53:43'),
(242, 320, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Assistant Mechanic\" is under review.', '/jobseeker/pages/my-applications.php', 0, '2026-10-14 05:19:29'),
(243, 320, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Assistant Mechanic\" has been shortlisted.', '/jobseeker/pages/my-applications.php', 0, '2026-10-14 05:19:36'),
(244, 316, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Production Staff\" has been shortlisted. Note: asd', '/jobseeker/pages/my-applications.php', 0, '2026-10-14 15:04:42'),
(245, 316, 'jobseeker', 'application_status', 'Application Update', 'Your application for \"Production Staff\" was not selected. Note: ASD', '/jobseeker/pages/my-applications.php', 0, '2026-10-14 15:06:32'),
(246, 1, 'admin', 'employer_registered', 'New Employer Registration', '\"Villa Fria Howling Services Co.\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 04:28:20'),
(247, 5, 'admin', 'employer_registered', 'New Employer Registration', '\"Villa Fria Howling Services Co.\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 04:28:20'),
(248, 1, 'admin', 'document_submitted', 'Document Submitted', '\"Villa Fria Howling Services Co.\" submitted the \"barangay_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 04:42:19'),
(249, 5, 'admin', 'document_submitted', 'Document Submitted', '\"Villa Fria Howling Services Co.\" submitted the \"barangay_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 04:42:19'),
(250, 17, 'employer', 'document_review', 'Document Approved', 'Your \"barangay_certificate\" document has been approved.', '/employer/pages/account-verification.php', 1, '2026-10-15 04:42:34'),
(251, 17, 'employer', 'verification_approved', 'Account Verified', 'Your employer account has been verified by PESO. You can now post job vacancies.', '/employer/pages/account-verification.php', 1, '2026-10-15 04:42:45'),
(252, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Villa Fria Howling Services Co.\" submitted a job posting (\"Truck Driver\") for PESO approval.', '/admin/pages/job-approval.php', 0, '2026-10-15 04:57:54'),
(253, 17, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Truck Driver\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-10-15 04:58:49'),
(254, 17, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Truck Driver\".', 'applicants.php', 0, '2026-10-15 05:00:08'),
(255, 308, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Truck Driver\" is under review. Note: Your application is currently being reviewed by our team. Your application status will be updated shortly. Thank you!', '/jobseeker/pages/my-applications.php', 1, '2026-10-15 05:02:23'),
(256, 308, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Truck Driver\" has been shortlisted.', '/jobseeker/pages/my-applications.php', 1, '2026-10-15 05:02:49'),
(257, 308, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"Truck Driver\" has been moved to Interview. Schedule: Oct 15, 2026 1:30 PM at HR Office, Villa Fria Compound, Brgy. Pulong Sta. Cruz.', '/jobseeker/pages/my-applications.php', 0, '2026-10-15 05:05:31'),
(258, 308, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Truck Driver\" has been marked as Hired. Note: You\'re Hired! Congratulations! You\'ve passed the interview. Please expect an onboarding email for further details.', '/jobseeker/pages/my-applications.php', 0, '2026-10-15 05:07:57'),
(259, 1, 'admin', 'employer_registered', 'New Employer Registration', '\"Santa Rosa Manufacturing Inc.\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 12:21:03'),
(260, 5, 'admin', 'employer_registered', 'New Employer Registration', '\"Santa Rosa Manufacturing Inc.\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 12:21:03'),
(261, 1, 'admin', 'document_submitted', 'Document Submitted', '\"Santa Rosa Manufacturing Inc.\" submitted the \"business_permit\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 13:09:43');
INSERT INTO `notifications` (`id`, `user_id`, `user_type`, `type`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(262, 5, 'admin', 'document_submitted', 'Document Submitted', '\"Santa Rosa Manufacturing Inc.\" submitted the \"business_permit\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 13:09:43'),
(263, 1, 'admin', 'document_submitted', 'Document Submitted', '\"Santa Rosa Manufacturing Inc.\" submitted the \"sec_registration\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 13:09:43'),
(264, 5, 'admin', 'document_submitted', 'Document Submitted', '\"Santa Rosa Manufacturing Inc.\" submitted the \"sec_registration\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 13:09:43'),
(265, 1, 'admin', 'document_submitted', 'Document Submitted', '\"Santa Rosa Manufacturing Inc.\" submitted the \"bir_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 13:09:43'),
(266, 5, 'admin', 'document_submitted', 'Document Submitted', '\"Santa Rosa Manufacturing Inc.\" submitted the \"bir_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 13:09:43'),
(267, 18, 'employer', 'document_review', 'Document Approved', 'Your \"bir_certificate\" document has been approved.', '/employer/pages/account-verification.php', 0, '2026-10-15 13:57:35'),
(268, 18, 'employer', 'document_review', 'Document Approved', 'Your \"business_permit\" document has been approved.', '/employer/pages/account-verification.php', 0, '2026-10-15 13:57:38'),
(269, 18, 'employer', 'document_review', 'Document Approved', 'Your \"sec_registration\" document has been approved.', '/employer/pages/account-verification.php', 0, '2026-10-15 13:57:41'),
(270, 18, 'employer', 'verification_approved', 'Account Verified', 'Your employer account has been verified by PESO. You can now post job vacancies.', '/employer/pages/account-verification.php', 1, '2026-10-15 13:57:43'),
(271, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Santa Rosa Manufacturing Inc.\" submitted a job posting (\"Production Operator\") for PESO approval.', '/admin/pages/job-approval.php', 0, '2026-10-15 14:42:05'),
(272, 12, 'employer', 'document_review', 'Document Rejected', 'Your \"barangay_certificate\" document was rejected. Reason: Not specified', '/employer/pages/account-verification.php', 0, '2026-10-15 15:36:06'),
(273, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Sta. Rosa Manufacturing\" submitted a job posting (\"Waiter\") for PESO approval.', '/admin/pages/job-approval.php', 1, '2026-10-15 15:50:59'),
(274, 316, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Forklift Operator\" is under review. Note: Document verification ongoing. Checking employment history and educational background.', '/jobseeker/pages/my-applications.php', 0, '2026-10-15 22:19:02'),
(275, 316, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Forklift Operator\" has been shortlisted. Note: Passed initial screening. Candidate selected for the next round of evaluation.', '/jobseeker/pages/my-applications.php', 0, '2026-10-15 22:19:37'),
(276, 316, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"Forklift Operator\" has been moved to Interview. Schedule: Oct 24, 2026 8:20 AM at HR Office 2F.', '/jobseeker/pages/my-applications.php', 0, '2026-10-15 22:20:04'),
(277, 316, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Forklift Operator\" has been marked as Hired. Note: Employment contract signed. Onboarding process initiated. Target start date: November 20, 2026 at 12:00PM. Congrats!', '/jobseeker/pages/my-applications.php', 0, '2026-10-15 22:20:57'),
(278, 1, 'admin', 'employer_registered', 'New Employer Registration', '\"FoodTrip Star\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 23:40:52'),
(279, 5, 'admin', 'employer_registered', 'New Employer Registration', '\"FoodTrip Star\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-10-15 23:40:52'),
(280, 19, 'employer', 'verification_approved', 'Account Verified', 'Your employer account has been verified by PESO. You can now post job vacancies.', '/employer/pages/account-verification.php', 0, '2026-10-16 02:03:56'),
(281, 242, 'jobseeker', 'application_status', 'PESO Referral — Action Needed', 'PESO wants to refer you to \"Truck Driver\" at Villa Fria Howling Services Co.. Please accept or decline this referral.', '/jobseeker/pages/my-applications.php', 0, '2026-10-16 02:16:25'),
(282, 1, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Back Office Data Encoder\".', 'applicants.php', 0, '2026-10-16 09:48:22'),
(283, 316, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Forklift Operator\" has been shortlisted. Note: For testing purposes.', '/jobseeker/pages/my-applications.php', 0, '2026-10-18 12:15:55'),
(284, 1, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Team Leader, Customer Support\".', 'applicants.php', 0, '2026-10-20 13:47:26'),
(285, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Villa Fria Howling Services Co.\" submitted a job posting (\"Assistant Mechanic\") for PESO approval.', '/admin/pages/job-approval.php', 1, '2026-10-23 07:56:49'),
(286, 17, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Assistant Mechanic\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-10-23 07:58:20'),
(287, 77, 'jobseeker', 'application_status', 'PESO Referral — Action Needed', 'PESO wants to refer you to \"Assistant Mechanic\" at Villa Fria Howling Services Co.. Please accept or decline this referral.', '/jobseeker/pages/my-applications.php', 0, '2026-10-23 08:00:36'),
(288, 18, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Production Operator\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-10-23 08:09:12'),
(289, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Pinoy WorkForce Manpower Services\" submitted a job posting (\"IT Assistant\") for PESO approval.', '/admin/pages/job-approval.php', 1, '2026-10-25 15:00:15'),
(290, 8, 'employer', 'job_rejected', 'Job Posting Rejected', 'No banner', '/employer/pages/manage-jobs.php', 1, '2026-10-25 15:00:47'),
(291, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"Pinoy WorkForce Manpower Services\" submitted a job posting (\"IT Assistant\") for PESO approval.', '/admin/pages/job-approval.php', 1, '2026-10-25 15:02:11'),
(292, 322, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Junior Web Developer\" is under review. Note: asdasd', '/jobseeker/pages/my-applications.php', 0, '2026-10-26 07:58:58'),
(293, 322, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Junior Web Developer\" has been shortlisted. Note: fdsfgsdfg', '/jobseeker/pages/my-applications.php', 0, '2026-10-26 07:59:48'),
(294, 8, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"IT Assistant\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-10-26 09:20:12'),
(295, 1, 'admin', 'employer_registered', 'New Employer Registration', '\"PNJ Innovations\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-11-03 05:54:43'),
(296, 5, 'admin', 'employer_registered', 'New Employer Registration', '\"PNJ Innovations\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-11-03 05:54:43'),
(297, 1, 'admin', 'document_submitted', 'Document Submitted', '\"PNJ Innovations\" submitted the \"barangay_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-03 05:59:25'),
(298, 5, 'admin', 'document_submitted', 'Document Submitted', '\"PNJ Innovations\" submitted the \"barangay_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-03 05:59:25'),
(299, 1, 'admin', 'document_submitted', 'Document Submitted', '\"PNJ Innovations\" submitted the \"bir\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-03 05:59:25'),
(300, 5, 'admin', 'document_submitted', 'Document Submitted', '\"PNJ Innovations\" submitted the \"bir\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-03 05:59:25'),
(301, 20, 'employer', 'document_review', 'Document Approved', 'Your \"barangay_certificate\" document has been approved.', '/employer/pages/account-verification.php', 0, '2026-11-03 06:05:05'),
(302, 20, 'employer', 'document_review', 'Document Approved', 'Your \"bir\" document has been approved.', '/employer/pages/account-verification.php', 0, '2026-11-03 06:05:09'),
(303, 20, 'employer', 'verification_approved', 'Account Verified', 'Your employer account has been verified by PESO. You can now post job vacancies.', '/employer/pages/account-verification.php', 0, '2026-11-03 06:05:36'),
(304, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"PNJ Innovations\" submitted a job posting (\"IT Support \") for PESO approval.', '/admin/pages/job-approval.php', 0, '2026-11-03 06:12:09'),
(305, 20, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"IT Support\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-11-03 06:15:32'),
(306, 20, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"IT Support\".', 'applicants.php', 0, '2026-11-03 06:36:29'),
(307, 308, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"IT Support\" is under review. Note: Resume successfully received and initial screening complete. Candidate meets the basic required qualifications for the IT Assistant role. Profile passed to the hiring manager for a deeper technical review.', '/jobseeker/pages/my-applications.php', 1, '2026-11-03 06:38:31'),
(308, 308, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"IT Support\" has been shortlisted.', '/jobseeker/pages/my-applications.php', 0, '2026-11-03 06:40:44'),
(309, 308, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"IT Support\" has been moved to Interview. Schedule: Dec 1, 2026 12:30 PM at HR Office, PNJ Building, Ntnl. Rd., Brgy. Tagapo, Santa Rosa, Laguna.', '/jobseeker/pages/my-applications.php', 0, '2026-11-03 06:42:46'),
(310, 308, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"IT Support\" has been marked as Hired. Note: Candidate successfully hired. Start date is finalized for [Date]. Informing the IT team to begin provisioning their laptop and creating system credentials.', '/jobseeker/pages/my-applications.php', 0, '2026-11-03 06:45:00'),
(311, 20, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"IT Support\".', 'applicants.php', 0, '2026-11-04 15:20:58'),
(312, 1, 'admin', 'document_submitted', 'Company Logo Submitted for Review', '\"PNJ Innovations\" uploaded a new profile picture/logo for PESO review.', '/admin/pages/employer-verification.php', 0, '2026-11-04 15:24:53'),
(313, 5, 'admin', 'document_submitted', 'Company Logo Submitted for Review', '\"PNJ Innovations\" uploaded a new profile picture/logo for PESO review.', '/admin/pages/employer-verification.php', 0, '2026-11-04 15:24:53'),
(314, 20, 'employer', 'logo_review', 'Profile Picture Approved', 'Your new profile picture has been approved by PESO and is now live.', '/employer/pages/my-profile.php', 0, '2026-11-04 15:25:05'),
(315, 20, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"IT Support\".', 'applicants.php', 0, '2026-11-04 15:30:57'),
(316, 20, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"IT Support\".', 'applicants.php', 0, '2026-11-04 15:34:47'),
(317, 20, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"IT Support\".', 'applicants.php', 0, '2026-11-04 15:39:08'),
(318, 20, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"IT Support\".', 'applicants.php', 0, '2026-11-04 15:44:42'),
(319, 20, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"IT Support\".', 'applicants.php', 0, '2026-11-04 15:48:18'),
(320, 20, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"IT Support\".', 'applicants.php', 0, '2026-11-04 15:50:40'),
(321, 1, 'admin', 'employer_registered', 'New Employer Registration', '\"The Daily Slice Pastry Shop & Cafe\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:48:43'),
(322, 5, 'admin', 'employer_registered', 'New Employer Registration', '\"The Daily Slice Pastry Shop & Cafe\" has registered and is awaiting accreditation review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:48:43'),
(323, 1, 'admin', 'document_submitted', 'Document Submitted', '\"The Daily Slice Pastry Shop & Cafe\" submitted the \"barangay_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:16'),
(324, 5, 'admin', 'document_submitted', 'Document Submitted', '\"The Daily Slice Pastry Shop & Cafe\" submitted the \"barangay_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:16'),
(325, 1, 'admin', 'document_submitted', 'Document Submitted', '\"The Daily Slice Pastry Shop & Cafe\" submitted the \"bir_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:16'),
(326, 5, 'admin', 'document_submitted', 'Document Submitted', '\"The Daily Slice Pastry Shop & Cafe\" submitted the \"bir_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:16'),
(327, 1, 'admin', 'document_submitted', 'Document Submitted', '\"The Daily Slice Pastry Shop & Cafe\" submitted the \"business_permit\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:16'),
(328, 5, 'admin', 'document_submitted', 'Document Submitted', '\"The Daily Slice Pastry Shop & Cafe\" submitted the \"business_permit\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:16'),
(329, 1, 'admin', 'document_submitted', 'Document Submitted', '\"The Daily Slice Pastry Shop & Cafe\" submitted the \"dti_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:16'),
(330, 5, 'admin', 'document_submitted', 'Document Submitted', '\"The Daily Slice Pastry Shop & Cafe\" submitted the \"dti_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:16'),
(331, 1, 'admin', 'document_submitted', 'Document Resubmitted', '\"The Daily Slice Pastry Shop & Cafe\" resubmitted the \"dti_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:17'),
(332, 5, 'admin', 'document_submitted', 'Document Resubmitted', '\"The Daily Slice Pastry Shop & Cafe\" resubmitted the \"dti_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:17'),
(333, 1, 'admin', 'document_submitted', 'Document Resubmitted', '\"The Daily Slice Pastry Shop & Cafe\" resubmitted the \"business_permit\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:17'),
(334, 5, 'admin', 'document_submitted', 'Document Resubmitted', '\"The Daily Slice Pastry Shop & Cafe\" resubmitted the \"business_permit\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:17'),
(335, 1, 'admin', 'document_submitted', 'Document Resubmitted', '\"The Daily Slice Pastry Shop & Cafe\" resubmitted the \"bir_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:18'),
(336, 5, 'admin', 'document_submitted', 'Document Resubmitted', '\"The Daily Slice Pastry Shop & Cafe\" resubmitted the \"bir_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:18'),
(337, 1, 'admin', 'document_submitted', 'Document Resubmitted', '\"The Daily Slice Pastry Shop & Cafe\" resubmitted the \"barangay_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:18'),
(338, 5, 'admin', 'document_submitted', 'Document Resubmitted', '\"The Daily Slice Pastry Shop & Cafe\" resubmitted the \"barangay_certificate\" document for review.', '/admin/pages/employer-verification.php', 0, '2026-11-05 01:50:18'),
(339, 21, 'employer', 'document_review', 'Document Approved', 'Your \"barangay_certificate\" document has been approved.', '/employer/pages/account-verification.php', 0, '2026-11-05 01:51:00'),
(340, 21, 'employer', 'document_review', 'Document Approved', 'Your \"bir_certificate\" document has been approved.', '/employer/pages/account-verification.php', 0, '2026-11-05 01:51:04'),
(341, 21, 'employer', 'document_review', 'Document Approved', 'Your \"business_permit\" document has been approved.', '/employer/pages/account-verification.php', 0, '2026-11-05 01:51:13'),
(342, 21, 'employer', 'document_review', 'Document Approved', 'Your \"dti_certificate\" document has been approved.', '/employer/pages/account-verification.php', 0, '2026-11-05 01:51:30'),
(343, 21, 'employer', 'verification_approved', 'Account Verified', 'Your employer account has been verified by PESO. You can now post job vacancies.', '/employer/pages/account-verification.php', 0, '2026-11-05 01:51:45'),
(344, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"The Daily Slice Pastry Shop & Cafe\" submitted a job posting (\"Assistant Pastry Baker\") for PESO approval.', '/admin/pages/job-approval.php', 0, '2026-11-05 01:56:10'),
(345, 21, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Assistant Pastry Baker\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-11-05 01:56:46'),
(346, 21, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Pastry Baker\".', 'applicants.php', 0, '2026-11-05 02:01:27'),
(347, 21, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Pastry Baker\".', 'applicants.php', 0, '2026-11-05 02:03:36'),
(348, 21, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Pastry Baker\".', 'applicants.php', 0, '2026-11-05 02:05:12'),
(349, 38, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Assistant Pastry Baker\" is under review. Note: ghj', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:08:35'),
(350, 38, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Assistant Pastry Baker\" has been shortlisted. Note: Application Update: Assistant Pastry Baker at The Daily Slice Pastry Shop & Cafe\nDear Applicant, thank you for your interest in joining The Daily Slice Pastry Shop & Cafe through the SanTrabaho digital platform. We are pleased to inform you that your profile has been successfully shortlisted for the Assistant Pastry Baker position after an initial evaluation of your qualifications and skills matching. Our hiring team is currently conducting a final review of your structural credentials, and we will reach out to you shortly regarding the next phase of our local recruitment process.', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:09:32');
INSERT INTO `notifications` (`id`, `user_id`, `user_type`, `type`, `title`, `message`, `link`, `is_read`, `created_at`) VALUES
(351, 38, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"Assistant Pastry Baker\" has been moved to Interview. Schedule: Nov 26, 2026 10:09 AM at Google Meet.', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:11:08'),
(352, 331, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Assistant Pastry Baker\" is under review. Note: Application Update: Assistant Pastry Baker at The Daily Slice Pastry Shop & Cafe\nDear Applicant, thank you for your interest in joining The Daily Slice Pastry Shop & Cafe through the SanTrabaho digital platform. We are pleased to inform you that your profile has been successfully shortlisted for the Assistant Pastry Baker position after an initial evaluation of your qualifications and skills matching. Our hiring team is currently conducting a final review of your structural credentials, and we will reach out to you shortly regarding the next phase of our local recruitment process.', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:12:29'),
(353, 331, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Assistant Pastry Baker\" has been shortlisted. Note: Application Update: Assistant Pastry Baker at The Daily Slice Pastry Shop & Cafe\nDear Applicant, thank you for your interest in joining The Daily Slice Pastry Shop & Cafe through the SanTrabaho digital platform. We are pleased to inform you that your profile has been successfully shortlisted for the Assistant Pastry Baker position after an initial evaluation of your qualifications and skills matching. Our hiring team is currently conducting a final review of your structural credentials, and we will reach out to you shortly regarding the next phase of our local recruitment process.', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:12:36'),
(354, 331, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"Assistant Pastry Baker\" has been moved to Interview. Schedule: Nov 19, 2026 10:12 AM at Google Meet.', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:13:02'),
(355, 331, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Pastry Baker\" has been marked as Hired. Note: Job Offer: Assistant Pastry Baker — The Daily Slice Pastry Shop & Cafe\nDear Applicant, we are delighted to inform you that you have been officially selected and hired for the Assistant Pastry Baker position at The Daily Slice Pastry Shop & Cafe. Your structural match score and performance throughout the recruitment workflow demonstrated that you are highly qualified to join our culinary team. Kindly log in to your SanTrabaho account to review the formal onboarding details or visit our local establishment in Santa Rosa City to sign your employment contract. Congratulations!', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:14:53'),
(356, 38, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Pastry Baker\" has been marked as Hired. Note: qweg', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:15:37'),
(357, 333, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Assistant Pastry Baker\" is under review. Note: sdfgsdfg', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:15:47'),
(358, 333, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Assistant Pastry Baker\" has been shortlisted. Note: sdfgsdfg', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:15:56'),
(359, 333, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"Assistant Pastry Baker\" has been moved to Interview. Schedule: Nov 21, 2026 10:16 AM at agadg.', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:16:18'),
(360, 333, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Pastry Baker\" has been marked as Hired. Note: erggsdfg', '/jobseeker/pages/my-applications.php', 0, '2026-11-05 02:16:26'),
(361, 1, 'admin', 'document_submitted', 'Job Posting Edited — Needs Re-approval', '\"The Daily Slice Pastry Shop & Cafe\" edited the job posting \"Assistant Pastry Baker\" and it now requires PESO re-approval.', '/admin/pages/job-approval.php', 1, '2026-11-05 02:17:14'),
(362, 21, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Assistant Pastry Baker\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-11-05 02:17:37'),
(363, 21, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Pastry Baker\".', 'applicants.php', 0, '2026-11-05 02:18:55'),
(364, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"The Daily Slice Pastry Shop & Cafe\" submitted a job posting (\"Assistant Pastry Baker\") for PESO approval.', '/admin/pages/job-approval.php', 0, '2026-11-07 16:04:02'),
(365, 21, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Assistant Pastry Baker\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-11-07 16:04:50'),
(366, 21, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Pastry Baker\".', 'applicants.php', 0, '2026-11-07 16:05:36'),
(367, 305, 'jobseeker', 'application_status', 'Application Update', 'Your application for \"Assistant Pastry Baker\" was not selected. Reasons: Incomplete application/resume. Note: Application Status: Assistant Pastry Baker — The Daily Slice Pastry Shop & Cafe\nDear Applicant, thank you for applying for the Assistant Pastry Baker position at The Daily Slice Pastry Shop & Cafe through the SanTrabaho placement system. After a careful review of all applicants, we regret to inform you that we will not be moving forward with your application at this time as we have selected candidates whose specific experience more closely matches our immediate operational demands.', '/jobseeker/pages/my-applications.php', 1, '2026-11-07 16:10:03'),
(368, 21, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Assistant Pastry Baker\".', 'applicants.php', 0, '2026-11-07 16:16:44'),
(369, 38, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Assistant Pastry Baker\" is under review. Note: as', '/jobseeker/pages/my-applications.php', 0, '2026-11-07 16:17:34'),
(370, 38, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Assistant Pastry Baker\" has been shortlisted. Note: asdfasd', '/jobseeker/pages/my-applications.php', 0, '2026-11-07 16:17:43'),
(371, 38, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"Assistant Pastry Baker\" has been moved to Interview. Schedule: Nov 27, 2026 12:17 AM at Google M.', '/jobseeker/pages/my-applications.php', 0, '2026-11-07 16:18:07'),
(372, 38, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Assistant Pastry Baker\" has been marked as Hired. Note: asdfasdf', '/jobseeker/pages/my-applications.php', 0, '2026-11-07 16:18:19'),
(373, 1, 'admin', 'document_submitted', 'New Job Posting Pending Approval', '\"The Daily Slice Pastry Shop & Cafe\" submitted a job posting (\"Try\") for PESO approval.', '/admin/pages/job-approval.php', 0, '2026-11-17 05:40:10'),
(374, 21, 'employer', 'job_approved', 'Job Posting Approved', 'Your job posting \"Try\" is now live.', '/employer/pages/manage-jobs.php', 0, '2026-11-17 05:40:34'),
(375, 21, 'employer', 'new_applicant', 'New Applicant', 'A new applicant applied for \"Try\".', 'applicants.php', 0, '2026-11-17 05:41:59'),
(376, 331, 'jobseeker', 'application_status', 'Application Under Review', 'Your application for \"Try\" is under review. Note: asd', '/jobseeker/pages/my-applications.php', 0, '2026-11-17 05:42:32'),
(377, 331, 'jobseeker', 'application_status', 'You\'ve Been Shortlisted', 'Your application for \"Try\" has been shortlisted. Note: asd', '/jobseeker/pages/my-applications.php', 0, '2026-11-17 05:42:41'),
(378, 331, 'jobseeker', 'application_status', 'Interview Scheduled', 'Your application for \"Try\" has been moved to Interview. Schedule: Nov 12, 2027 9:00 AM at asd.', '/jobseeker/pages/my-applications.php', 0, '2026-11-17 05:43:54'),
(379, 331, 'jobseeker', 'application_status', 'Congratulations, You\'re Hired!', 'Your application for \"Try\" has been marked as Hired. Note: congrats', '/jobseeker/pages/my-applications.php', 1, '2026-11-17 05:44:09');

-- --------------------------------------------------------

--
-- Table structure for table `otp_codes`
--

CREATE TABLE `otp_codes` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `user_type` enum('jobseeker','employer','admin') NOT NULL,
  `code` varchar(6) NOT NULL,
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `otp_codes`
--

INSERT INTO `otp_codes` (`id`, `user_id`, `user_type`, `code`, `expires_at`, `is_used`, `created_at`) VALUES
(28, 302, 'jobseeker', '805330', '2026-09-30 08:16:39', 1, '2026-09-30 15:06:39'),
(29, 303, 'jobseeker', '357864', '2026-10-01 18:51:13', 1, '2026-10-02 01:41:13'),
(30, 304, 'jobseeker', '384812', '2026-10-01 21:51:06', 1, '2026-10-02 04:41:06'),
(31, 304, 'jobseeker', '459097', '2026-10-01 21:53:34', 1, '2026-10-02 04:43:34'),
(32, 12, 'employer', '534902', '2026-10-01 22:23:58', 1, '2026-10-02 05:13:58'),
(33, 12, 'employer', '282768', '2026-10-01 22:25:25', 1, '2026-10-02 05:15:25'),
(34, 13, 'employer', '488674', '2026-10-01 23:51:35', 1, '2026-10-02 06:41:35'),
(35, 306, 'jobseeker', '312028', '2026-10-03 18:33:47', 1, '2026-10-04 01:23:47'),
(36, 14, 'employer', '558705', '2026-10-03 18:38:04', 1, '2026-10-04 01:28:04'),
(37, 307, 'jobseeker', '018866', '2026-10-03 21:38:54', 0, '2026-10-04 04:28:54'),
(38, 308, 'jobseeker', '863956', '2026-10-04 04:27:40', 1, '2026-10-04 11:17:40'),
(39, 309, 'jobseeker', '537138', '2026-10-04 07:07:25', 1, '2026-10-04 13:57:25'),
(40, 310, 'jobseeker', '089854', '2026-10-04 07:15:43', 1, '2026-10-04 14:05:43'),
(41, 310, 'jobseeker', '442983', '2026-10-04 07:16:45', 1, '2026-10-04 14:06:45'),
(42, 311, 'jobseeker', '442924', '2026-10-04 07:53:41', 1, '2026-10-04 14:43:41'),
(43, 15, 'employer', '268065', '2026-10-04 18:42:40', 1, '2026-10-05 01:32:40'),
(44, 312, 'jobseeker', '071372', '2026-10-04 21:48:41', 1, '2026-10-05 04:38:41'),
(45, 314, 'jobseeker', '396309', '2026-10-04 22:44:25', 1, '2026-10-05 05:34:25'),
(46, 315, 'jobseeker', '165466', '2026-10-04 23:04:57', 1, '2026-10-05 05:54:57'),
(47, 16, 'employer', '639989', '2026-10-04 23:53:59', 1, '2026-10-05 06:43:59'),
(48, 317, 'jobseeker', '006989', '2026-10-05 00:25:34', 0, '2026-10-05 07:15:34'),
(49, 318, 'jobseeker', '927925', '2026-10-05 00:29:46', 1, '2026-10-05 07:19:46'),
(50, 321, 'jobseeker', '620856', '2026-10-08 02:22:28', 1, '2026-10-08 09:12:28'),
(51, 321, 'jobseeker', '930651', '2026-10-08 02:23:16', 1, '2026-10-08 09:13:16'),
(52, 321, 'jobseeker', '185255', '2026-10-08 02:24:46', 1, '2026-10-08 09:14:46'),
(53, 322, 'jobseeker', '817789', '2026-10-10 09:01:24', 1, '2026-10-10 15:51:24'),
(54, 323, 'jobseeker', '910766', '2026-10-10 09:19:40', 0, '2026-10-10 16:09:40'),
(55, 324, 'jobseeker', '170140', '2026-10-10 09:24:47', 1, '2026-10-10 16:14:47'),
(56, 324, 'jobseeker', '603567', '2026-10-10 09:25:30', 1, '2026-10-10 16:15:30'),
(57, 324, 'jobseeker', '763593', '2026-10-10 09:27:00', 0, '2026-10-10 16:17:00'),
(58, 325, 'jobseeker', '782896', '2026-10-10 11:58:06', 1, '2026-10-10 18:48:06'),
(59, 325, 'jobseeker', '112816', '2026-10-10 12:00:29', 0, '2026-10-10 18:50:29'),
(60, 16, 'employer', '858555', '2026-10-14 08:13:10', 1, '2026-10-14 15:03:10'),
(61, 17, 'employer', '741151', '2026-10-14 21:38:20', 1, '2026-10-15 04:28:20'),
(62, 18, 'employer', '431045', '2026-10-15 05:31:03', 1, '2026-10-15 12:21:03'),
(63, 19, 'employer', '467500', '2026-10-15 16:50:52', 1, '2026-10-15 23:40:52'),
(64, 326, 'jobseeker', '612339', '2026-10-15 16:55:25', 1, '2026-10-15 23:45:25'),
(65, 327, 'jobseeker', '433455', '2026-10-16 02:53:59', 1, '2026-10-16 09:43:59'),
(66, 329, 'jobseeker', '094741', '2026-10-20 09:45:53', 1, '2026-10-20 16:35:53'),
(67, 20, 'employer', '694100', '2026-11-03 14:04:43', 1, '2026-11-03 05:54:43'),
(68, 331, 'jobseeker', '181583', '2026-11-04 23:27:21', 1, '2026-11-04 15:17:21'),
(69, 332, 'jobseeker', '572083', '2026-11-04 23:39:03', 1, '2026-11-04 15:29:03'),
(70, 333, 'jobseeker', '268393', '2026-11-04 23:43:26', 1, '2026-11-04 15:33:26'),
(71, 334, 'jobseeker', '634585', '2026-11-04 23:47:13', 1, '2026-11-04 15:37:13'),
(72, 335, 'jobseeker', '690680', '2026-11-04 23:51:56', 1, '2026-11-04 15:41:56'),
(73, 335, 'jobseeker', '152735', '2026-11-04 23:53:50', 1, '2026-11-04 15:43:50'),
(74, 336, 'jobseeker', '525467', '2026-11-04 23:57:14', 1, '2026-11-04 15:47:14'),
(75, 338, 'jobseeker', '408288', '2026-11-05 08:23:32', 1, '2026-11-05 00:13:32'),
(76, 338, 'jobseeker', '203148', '2026-11-05 08:23:52', 1, '2026-11-05 00:13:52'),
(77, 21, 'employer', '397501', '2026-11-05 09:58:43', 1, '2026-11-05 01:48:43');

-- --------------------------------------------------------

--
-- Table structure for table `skills_master`
--

CREATE TABLE `skills_master` (
  `id` int(10) UNSIGNED NOT NULL,
  `skill_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `skills_master`
--

INSERT INTO `skills_master` (`id`, `skill_name`) VALUES
(7, 'Bookkeeping'),
(13, 'Carpentry'),
(9, 'Cashiering'),
(30, 'Coding'),
(5, 'Communication Skills'),
(15, 'Cooking'),
(4, 'Customer Service'),
(8, 'Data Entry'),
(14, 'Driving (Professional License)'),
(12, 'Electrical Wiring'),
(16, 'Food Handling'),
(25, 'Forklift Operation'),
(20, 'Graphic Design'),
(17, 'Housekeeping'),
(10, 'Inventory Management'),
(24, 'Machine Operation'),
(2, 'Microsoft Excel'),
(3, 'Microsoft PowerPoint'),
(1, 'Microsoft Word'),
(18, 'Nursing Care'),
(28, 'Plumbing'),
(22, 'Programming'),
(6, 'Sales'),
(27, 'Security Services'),
(19, 'Teaching'),
(23, 'Technical Support'),
(26, 'Warehouse Operations'),
(21, 'Web Development'),
(11, 'Welding');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_application` (`job_id`,`jobseeker_id`),
  ADD KEY `jobseeker_id` (`jobseeker_id`);

--
-- Indexes for table `application_status_history`
--
ALTER TABLE `application_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_admin` (`admin_id`),
  ADD KEY `idx_module` (`module`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `employers`
--
ALTER TABLE `employers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `google_id` (`google_id`);

--
-- Indexes for table `employer_documents`
--
ALTER TABLE `employer_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employer_id` (`employer_id`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `employer_document_requirements`
--
ALTER TABLE `employer_document_requirements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `jobseekers`
--
ALTER TABLE `jobseekers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `google_id` (`google_id`);

--
-- Indexes for table `jobseeker_skills`
--
ALTER TABLE `jobseeker_skills`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobseeker_id` (`jobseeker_id`),
  ADD KEY `fk_jsk_skill` (`skill_id`),
  ADD KEY `idx_jsk_skill_js` (`skill_id`,`jobseeker_id`);

--
-- Indexes for table `job_postings`
--
ALTER TABLE `job_postings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employer_id` (`employer_id`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `job_skills`
--
ALTER TABLE `job_skills`
  ADD PRIMARY KEY (`id`),
  ADD KEY `job_id` (`job_id`),
  ADD KEY `fk_jobsk_skill` (`skill_id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_type_time` (`user_type`,`email`,`attempted_at`),
  ADD KEY `idx_ip_time` (`ip_address`,`attempted_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `otp_codes`
--
ALTER TABLE `otp_codes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `skills_master`
--
ALTER TABLE `skills_master`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `skill_name` (`skill_name`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `application_status_history`
--
ALTER TABLE `application_status_history`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=120;

--
-- AUTO_INCREMENT for table `employers`
--
ALTER TABLE `employers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `employer_documents`
--
ALTER TABLE `employer_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `employer_document_requirements`
--
ALTER TABLE `employer_document_requirements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `jobseekers`
--
ALTER TABLE `jobseekers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=339;

--
-- AUTO_INCREMENT for table `jobseeker_skills`
--
ALTER TABLE `jobseeker_skills`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=919;

--
-- AUTO_INCREMENT for table `job_postings`
--
ALTER TABLE `job_postings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `job_skills`
--
ALTER TABLE `job_skills`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=110;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=380;

--
-- AUTO_INCREMENT for table `otp_codes`
--
ALTER TABLE `otp_codes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `skills_master`
--
ALTER TABLE `skills_master`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `job_postings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`jobseeker_id`) REFERENCES `jobseekers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `application_status_history`
--
ALTER TABLE `application_status_history`
  ADD CONSTRAINT `application_status_history_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employer_documents`
--
ALTER TABLE `employer_documents`
  ADD CONSTRAINT `employer_documents_ibfk_1` FOREIGN KEY (`employer_id`) REFERENCES `employers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employer_documents_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employer_document_requirements`
--
ALTER TABLE `employer_document_requirements`
  ADD CONSTRAINT `employer_document_requirements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `jobseeker_skills`
--
ALTER TABLE `jobseeker_skills`
  ADD CONSTRAINT `fk_jsk_skill` FOREIGN KEY (`skill_id`) REFERENCES `skills_master` (`id`),
  ADD CONSTRAINT `jobseeker_skills_ibfk_1` FOREIGN KEY (`jobseeker_id`) REFERENCES `jobseekers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `job_postings`
--
ALTER TABLE `job_postings`
  ADD CONSTRAINT `job_postings_ibfk_1` FOREIGN KEY (`employer_id`) REFERENCES `employers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `job_postings_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `job_skills`
--
ALTER TABLE `job_skills`
  ADD CONSTRAINT `fk_jobsk_skill` FOREIGN KEY (`skill_id`) REFERENCES `skills_master` (`id`),
  ADD CONSTRAINT `job_skills_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `job_postings` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
