-- Employee Attendance Record System (EARS)
-- Cloudflare D1 / SQLite Schema & Seed Data

CREATE TABLE IF NOT EXISTS `ears_employee` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `employee_no` TEXT NOT NULL UNIQUE,
  `firstname` TEXT NOT NULL,
  `middlename` TEXT NOT NULL DEFAULT '',
  `lastname` TEXT NOT NULL,
  `department` TEXT NOT NULL,
  `position` TEXT NOT NULL
);

INSERT OR IGNORE INTO `ears_employee` (`id`, `employee_no`, `firstname`, `middlename`, `lastname`, `department`, `position`) VALUES
(2, '2020-3438', 'Mario', '', 'Speedwagon', 'IT', 'Programmer'),
(3, '2020-5819', 'John', '', 'Smith', 'IT', 'Programmer'),
(5, '2020-2677', 'Paige', '', 'Turner', 'IT', 'Admin'),
(6, '2020-3002', 'Bob', '', 'Frapples', 'HR', 'Staff');

CREATE TABLE IF NOT EXISTS `ears_attendance` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `employee_id` INTEGER NOT NULL,
  `log_type` INTEGER NOT NULL,
  `datetime_log` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS `idx_ears_attendance_employee` ON `ears_attendance` (`employee_id`);

INSERT OR IGNORE INTO `ears_attendance` (`id`, `employee_id`, `log_type`, `datetime_log`, `date_updated`) VALUES
(1, 2, 1, '2026-12-01 09:00:00', '2026-12-01 09:00:00'),
(2, 2, 2, '2026-12-01 12:00:00', '2026-12-01 12:00:00'),
(3, 3, 1, '2026-12-01 09:05:00', '2026-12-01 09:05:00');

CREATE TABLE IF NOT EXISTS `ears_users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `username` TEXT NOT NULL UNIQUE,
  `password` TEXT NOT NULL,
  `firstname` TEXT NOT NULL,
  `lastname` TEXT NOT NULL
);

INSERT OR IGNORE INTO `ears_users` (`id`, `username`, `password`, `firstname`, `lastname`) VALUES
(1, 'admin', 'admin123', 'Admin', 'Administrator'),
(2, 'Sample', 'sample123', 'Sample', 'Sample');
