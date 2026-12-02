CREATE TABLE IF NOT EXISTS `branch availability` (
  `report_period` char(7) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `base64` longtext NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`report_period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
