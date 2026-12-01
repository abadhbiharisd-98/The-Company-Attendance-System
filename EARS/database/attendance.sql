-- Employee Attendance Record System (EARS)
-- Upgraded SQL Schema & Seed Data for Aiven Cloud MySQL 8+ (sql_require_primary_key=ON compatible)
-- Uses dedicated `ears_` table prefix so shared Aiven `defaultdb` tables are never overwritten.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for table `ears_employee`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `ears_employee` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_no` varchar(100) NOT NULL,
  `firstname` varchar(50) NOT NULL,
  `middlename` varchar(20) NOT NULL DEFAULT '',
  `lastname` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `position` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ears_employee_no` (`employee_no`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `ears_employee`
INSERT IGNORE INTO `ears_employee` (`id`, `employee_no`, `firstname`, `middlename`, `lastname`, `department`, `position`) VALUES
(2, '2020-3438', 'Mario', '', 'Speedwagon', 'IT', 'Programmer'),
(3, '2020-5819', 'John', '', 'Smith', 'IT', 'Programmer'),
(5, '2020-2677', 'Paige', '', 'Turner', 'IT', 'Admin'),
(6, '2020-3002', 'Bob', '', 'Frapples', 'HR', 'Staff');

-- --------------------------------------------------------
-- Table structure for table `ears_attendance`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `ears_attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `log_type` tinyint(1) NOT NULL COMMENT '1 = AM IN, 2 = AM OUT, 3 = PM IN, 4 = PM OUT',
  `datetime_log` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ears_attendance_employee` (`employee_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample attendance logs
INSERT IGNORE INTO `ears_attendance` (`id`, `employee_id`, `log_type`, `datetime_log`, `date_updated`) VALUES
(1, 2, 1, '2026-12-01 09:00:00', '2026-12-01 09:00:00'),
(2, 2, 2, '2026-12-01 12:00:00', '2026-12-01 12:00:00'),
(3, 3, 1, '2026-12-01 09:05:00', '2026-12-01 09:05:00');

-- --------------------------------------------------------
-- Table structure for table `ears_users`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `ears_users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(30) NOT NULL,
  `password` varchar(100) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ears_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `ears_users`
INSERT IGNORE INTO `ears_users` (`id`, `username`, `password`, `firstname`, `lastname`) VALUES
(1, 'admin', 'admin123', 'Admin', 'Administrator'),
(2, 'Sample', 'sample123', 'Sample', 'Sample');

SET FOREIGN_KEY_CHECKS = 1;
