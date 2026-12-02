CREATE TABLE IF NOT EXISTS `report_upload_files` (
  `section` varchar(100) NOT NULL,
  `report_period` char(7) NOT NULL,
  `has_upload` tinyint(1) NOT NULL DEFAULT 0,
  `locked` tinyint(1) NOT NULL DEFAULT 0,
  `filename` varchar(255) DEFAULT NULL,
  `uploaded_by` varchar(150) DEFAULT NULL,
  `uploaded_at` datetime DEFAULT NULL,
  `unlocked_by` varchar(150) DEFAULT NULL,
  `unlocked_at` datetime DEFAULT NULL,
  `revision` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`section`,`report_period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `report_upload_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `section` varchar(100) NOT NULL,
  `report_period` char(7) NOT NULL,
  `action` varchar(20) NOT NULL,
  `actor` varchar(150) NOT NULL,
  `filename` varchar(255) DEFAULT NULL,
  `happened_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `upload_event_period` (`report_period`,`section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `report_upload_sessions` (
  `token_hash` char(64) NOT NULL,
  `username` varchar(150) NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
