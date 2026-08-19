-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 19, 2026 at 08:53 AM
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
-- Database: `student_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `advisers`
--

CREATE TABLE `advisers` (
  `id` int(11) NOT NULL,
  `teacher_name` varchar(255) NOT NULL,
  `grade` varchar(100) NOT NULL,
  `pin` varchar(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `advisers`
--

INSERT INTO `advisers` (`id`, `teacher_name`, `grade`, `pin`) VALUES
(1, 'Zsyza Dungog', 'Grade-12', '123456'),
(2, 'andrey', 'Grade-12', '321654'),
(3, 'Rinzbryan', 'Grade-12', '123456'),
(4, 'Yishoah', 'Grade-12', '12345');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `status` varchar(20) NOT NULL,
  `date` date NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `status`, `date`, `timestamp`) VALUES
(1, 7, 'Present', '2026-08-06', '2026-08-06 03:47:52'),
(6, 19, 'Present', '2026-08-06', '2026-08-06 11:28:45'),
(7, 1, 'Present', '2026-08-06', '2026-08-06 13:08:41'),
(13, 31, 'Present', '2026-08-07', '2026-08-07 10:41:30');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_log`
--

CREATE TABLE `attendance_log` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `attendance_date` date DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Present',
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_log`
--

INSERT INTO `attendance_log` (`id`, `student_id`, `attendance_date`, `status`, `timestamp`) VALUES
(0, 7, '2026-08-03', 'Present', '2026-08-03 08:58:41'),
(0, 9, '2026-08-03', 'Present', '2026-08-03 09:09:05'),
(0, 12, '2026-08-03', 'Present', '2026-08-03 09:15:07'),
(0, 13, '2026-08-03', 'Present', '2026-08-03 10:08:17'),
(0, 15, '2026-08-03', 'Present', '2026-08-03 10:24:21'),
(0, 17, '2026-08-06', 'Present', '2026-08-06 03:28:12'),
(0, 17, '2026-08-06', 'Present', '2026-08-06 03:28:26'),
(0, 17, '2026-08-06', 'Present', '2026-08-06 03:28:44'),
(0, 17, '2026-08-06', 'Present', '2026-08-06 03:31:20'),
(0, 17, '2026-08-06', 'Present', '2026-08-06 03:31:26'),
(0, 17, '2026-08-06', 'Present', '2026-08-06 03:34:32'),
(0, 17, '2026-08-06', 'Present', '2026-08-06 03:34:46'),
(0, 17, '2026-08-06', 'Present', '2026-08-06 03:40:07'),
(0, 18, '2026-08-06', 'Present', '2026-08-06 03:41:47'),
(0, 7, '2026-08-06', 'Present', '2026-08-06 03:47:52'),
(0, 19, '2026-08-06', 'Present', '2026-08-06 04:36:08'),
(0, 19, '2026-08-06', 'Present', '2026-08-06 10:49:28'),
(0, 19, '2026-08-06', 'Present', '2026-08-06 10:49:54'),
(0, 19, '2026-08-06', 'Present', '2026-08-06 11:01:00'),
(0, 19, '2026-08-06', 'Present', '2026-08-06 11:28:45'),
(0, 31, '2026-08-07', 'Present', '2026-08-07 06:39:22'),
(0, 31, '2026-08-07', 'Present', '2026-08-07 10:41:30');

-- --------------------------------------------------------

--
-- Table structure for table `section`
--

CREATE TABLE `section` (
  `id` int(11) NOT NULL,
  `section_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `admin` varchar(100) DEFAULT NULL,
  `adviser_id` int(11) DEFAULT NULL,
  `advisers` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `section`
--

INSERT INTO `section` (`id`, `section_name`, `created_at`, `admin`, `adviser_id`, `advisers`) VALUES
(37, 'PASSCODE', '2026-08-06 23:30:25', NULL, 1, 0),
(38, 'Bwisit 12', '2026-08-07 07:59:28', NULL, 4, 0),
(39, 'CSSCODES', '2026-08-07 10:52:21', NULL, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `id` int(11) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `middle_initial` varchar(10) DEFAULT NULL,
  `section` varchar(50) NOT NULL,
  `status` varchar(20) DEFAULT 'Present',
  `time_in` datetime NOT NULL,
  `registration_stage` varchar(20) DEFAULT 'Staging',
  `section_id` int(11) DEFAULT NULL,
  `admin` varchar(100) DEFAULT NULL,
  `adviser_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`id`, `last_name`, `first_name`, `middle_initial`, `section`, `status`, `time_in`, `registration_stage`, `section_id`, `admin`, `adviser_id`) VALUES
(7, 'ANDERSON', 'ANNA', '', 'PASSCODE', 'Present', '2026-08-06 05:47:52', 'Staging', NULL, NULL, NULL),
(8, 'SHUG', 'ARNOLD', '', 'PASSCODE', 'Present', '2026-07-24 18:32:43', 'Staging', NULL, NULL, NULL),
(9, 'HENRY', 'STEVENSON', '', 'PASSCODE', 'Present', '2026-08-03 11:09:05', 'Staging', NULL, NULL, NULL),
(10, 'POTTER', 'HARRY', '', 'PASSCODE', 'Present', '2026-07-24 18:33:10', 'Staging', NULL, NULL, NULL),
(11, 'Aldiano', 'Charles', '', 'PORR', 'Present', '2026-07-31 17:13:40', 'Staging', NULL, NULL, NULL),
(12, 'Aldiano', 'Charles', '', 'TYYY', 'Present', '2026-08-03 11:15:07', 'Staging', NULL, NULL, NULL),
(13, 'Aldiano', 'Charles', '', 'ad', 'Present', '2026-08-03 12:08:17', 'Staging', NULL, NULL, NULL),
(14, 'dwa', 'daw', '', 'dad', 'Present', '2026-08-03 18:07:40', 'Staging', NULL, NULL, NULL),
(15, 'Aldiano', 'Charles', '', 'wad', 'Present', '2026-08-03 12:24:21', 'Staging', NULL, NULL, NULL),
(16, 'dey', 'jacobn', '', 'dwa', 'Present', '2026-08-03 18:23:07', 'Staging', NULL, NULL, NULL),
(17, 'Aldiano', 'Charles', '', 'awd', 'Present', '2026-08-06 05:40:07', 'Staging', NULL, NULL, NULL),
(18, 'daw', 'dwa', '', 'awd', 'Present', '2026-08-06 05:41:47', 'Staging', NULL, NULL, NULL),
(19, 'dwa', 'daw', '', 'PORR', 'Present', '2026-08-06 13:28:45', 'Staging', NULL, NULL, 14),
(20, 'fdg', 'fdg', '', 'PORR', 'Present', '2026-08-06 12:33:20', 'Staging', NULL, NULL, 14),
(21, 'sds', 'sds', '', 'wad', 'Present', '2026-08-06 12:34:19', 'Staging', NULL, NULL, 8),
(22, 'yu', 'yu', '', 'efse', 'Present', '2026-08-06 18:47:40', 'Staging', NULL, NULL, 14),
(26, 'dungog', 'zsyza', '', '', 'Present', '2026-08-07 07:30:13', 'Staging', NULL, NULL, 1),
(31, 'dungog', 'zsyza', '', 'PASSCODE', 'Present', '2026-08-07 12:41:30', 'Staging', NULL, NULL, 1),
(32, 'dungog', 'zsyza', '', 'PASSCODE', 'Present', '2026-08-07 18:40:53', 'Staging', NULL, NULL, 1),
(33, 'cana', 'peter', '', 'PASSCODE', 'Present', '2026-08-07 18:51:32', 'Staging', NULL, NULL, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advisers`
--
ALTER TABLE `advisers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `attendance_log`
--
ALTER TABLE `attendance_log`
  ADD KEY `fk_attlog_student` (`student_id`);

--
-- Indexes for table `section`
--
ALTER TABLE `section`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `section_name` (`section_name`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_student_section` (`section_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advisers`
--
ALTER TABLE `advisers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `section`
--
ALTER TABLE `section`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `student`
--
ALTER TABLE `student`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance_log`
--
ALTER TABLE `attendance_log`
  ADD CONSTRAINT `fk_attlog_student` FOREIGN KEY (`student_id`) REFERENCES `student` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student`
--
ALTER TABLE `student`
  ADD CONSTRAINT `fk_student_section` FOREIGN KEY (`section_id`) REFERENCES `section` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
