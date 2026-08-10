USE `umkm_insight`;

CREATE TABLE IF NOT EXISTS `integration_subjects` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `source` VARCHAR(50) NOT NULL,
  `external_subject_id` VARCHAR(191) NOT NULL,
  `user_id` INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_integration_subject` (`source`, `external_subject_id`),
  CONSTRAINT `fk_integration_subject_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `integration_events` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `source` VARCHAR(50) NOT NULL,
  `event_id` VARCHAR(191) NOT NULL,
  `event_type` VARCHAR(100) NOT NULL,
  `subject_id` VARCHAR(191) NULL,
  `source_reference` VARCHAR(191) NULL,
  `occurred_at` DATETIME NOT NULL,
  `payload_hash` CHAR(64) NOT NULL,
  `payload` JSON NOT NULL,
  `received_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `processed_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_integration_event` (`source`, `event_id`),
  KEY `idx_integration_event_reference` (`source_reference`),
  KEY `idx_integration_event_occurred` (`occurred_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
