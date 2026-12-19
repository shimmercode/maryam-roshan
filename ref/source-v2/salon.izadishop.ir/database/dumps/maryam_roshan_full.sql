/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19-11.8.6-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: maryam_roshan
-- ------------------------------------------------------
-- Server version	11.8.6-MariaDB-0+deb13u1 from Debian

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `ai_cache`
--

DROP TABLE IF EXISTS `ai_cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_cache` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cache_key` char(64) NOT NULL,
  `feature` varchar(60) NOT NULL,
  `payload_json` longtext NOT NULL,
  `hits` int(10) unsigned NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_aic_key` (`cache_key`),
  KEY `idx_aic_expiry` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_cache`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ai_cache` WRITE;
/*!40000 ALTER TABLE `ai_cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_cache` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ai_insights`
--

DROP TABLE IF EXISTS `ai_insights`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_insights` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `feature` varchar(60) NOT NULL,
  `entity_type` varchar(40) NOT NULL COMMENT 'customer|staff|branch|submission',
  `entity_id` bigint(20) unsigned NOT NULL,
  `title` varchar(190) DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `payload_json` longtext DEFAULT NULL COMMENT 'ساختار کامل خروجی',
  `confidence` decimal(5,2) DEFAULT NULL COMMENT 'درصد',
  `source` varchar(20) NOT NULL DEFAULT 'AI' COMMENT 'AI|RULES — با چه چیزی تولید شد',
  `model` varchar(80) DEFAULT NULL,
  `is_dismissed` tinyint(1) NOT NULL DEFAULT 0,
  `acted_at` datetime DEFAULT NULL,
  `acted_by` bigint(20) unsigned DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_aii_entity` (`entity_type`,`entity_id`,`feature`),
  KEY `idx_aii_feature` (`feature`,`created_at`),
  KEY `idx_aii_live` (`is_dismissed`,`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_insights`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ai_insights` WRITE;
/*!40000 ALTER TABLE `ai_insights` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_insights` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ai_requests`
--

DROP TABLE IF EXISTS `ai_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `feature` varchar(60) NOT NULL COMMENT 'offers|churn|insight|evaluation|call',
  `provider` varchar(40) NOT NULL,
  `model` varchar(80) NOT NULL,
  `entity_type` varchar(40) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `prompt_hash` char(64) NOT NULL,
  `prompt_tokens` int(10) unsigned NOT NULL DEFAULT 0,
  `output_tokens` int(10) unsigned NOT NULL DEFAULT 0,
  `total_tokens` int(10) unsigned NOT NULL DEFAULT 0,
  `cost_usd` decimal(10,6) NOT NULL DEFAULT 0.000000,
  `duration_ms` int(10) unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'OK' COMMENT 'OK|ERROR|CACHED|FALLBACK',
  `error_code` varchar(60) DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `cached` tinyint(1) NOT NULL DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `branch_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_air_feature` (`feature`,`created_at`),
  KEY `idx_air_status` (`status`,`created_at`),
  KEY `idx_air_entity` (`entity_type`,`entity_id`),
  KEY `idx_air_hash` (`prompt_hash`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_requests`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ai_requests` WRITE;
/*!40000 ALTER TABLE `ai_requests` DISABLE KEYS */;
INSERT INTO `ai_requests` VALUES
(1,'test','openai','gpt-4o-mini',NULL,NULL,'0d49459adc8bfedbaca777d9f86af14eac0786e2c7c00d7b2d9dc8362ece58d4',0,0,0,0.000000,336,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:01:51'),
(2,'offers','openai','gpt-4o-mini','customer',0,'088a03de65696b85a94a79f9940b893daf63a5feb1f8ac89080c3de70615a57c',0,0,0,0.000000,292,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:01:52'),
(3,'offers','openai','gpt-4o-mini','customer',1,'088a03de65696b85a94a79f9940b893daf63a5feb1f8ac89080c3de70615a57c',0,0,0,0.000000,224,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:03:52'),
(4,'offers','openai','gpt-4o-mini','customer',1,'088a03de65696b85a94a79f9940b893daf63a5feb1f8ac89080c3de70615a57c',0,0,0,0.000000,190,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:04:25'),
(5,'offers','openai','gpt-4o-mini','customer',1,'088a03de65696b85a94a79f9940b893daf63a5feb1f8ac89080c3de70615a57c',0,0,0,0.000000,275,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:04:56'),
(6,'offers','openai','gpt-4o-mini','customer',2,'a0388cd337985d5dfc4112d915164d0ad289a51fe5e1a24208c2f185c8946ce5',0,0,0,0.000000,112,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:04:56'),
(7,'offers','openai','gpt-4o-mini','customer',3,'d9e45b01b03e452c3b63ed8ff35f3f761d8af69526a8886105d83af6f93b5118',0,0,0,0.000000,163,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:04:56'),
(8,'offers','openai','gpt-4o-mini','customer',2,'9b5c069e28c357afe8117188294b9143b9f29b4241c17780640f0c8449f14e61',0,0,0,0.000000,121,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:04:56'),
(9,'offers','openai','gpt-4o-mini','customer',2,'9b5c069e28c357afe8117188294b9143b9f29b4241c17780640f0c8449f14e61',0,0,0,0.000000,122,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:05:40'),
(10,'offers','openai','gpt-4o-mini','customer',2,'9b5c069e28c357afe8117188294b9143b9f29b4241c17780640f0c8449f14e61',0,0,0,0.000000,240,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:06:15'),
(11,'test','openai','gpt-4o-mini',NULL,NULL,'0d49459adc8bfedbaca777d9f86af14eac0786e2c7c00d7b2d9dc8362ece58d4',0,0,0,0.000000,155,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:06:32'),
(12,'offers','openai','gpt-4o-mini','customer',0,'088a03de65696b85a94a79f9940b893daf63a5feb1f8ac89080c3de70615a57c',0,0,0,0.000000,136,'ERROR','AI_UNAUTHORIZED','کلید سرویس هوش مصنوعی پذیرفته نشد.',0,NULL,NULL,'2026-09-21 10:06:32');
/*!40000 ALTER TABLE `ai_requests` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `appointment_items`
--

DROP TABLE IF EXISTS `appointment_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointment_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `duration_minutes` smallint(5) unsigned NOT NULL DEFAULT 0,
  `quantity` tinyint(3) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_ai_appointment` (`appointment_id`),
  KEY `idx_ai_service` (`service_id`),
  CONSTRAINT `fk_ai_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ai_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointment_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `appointment_items` WRITE;
/*!40000 ALTER TABLE `appointment_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `appointment_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `appointment_reminders`
--

DROP TABLE IF EXISTS `appointment_reminders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointment_reminders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `channel` enum('SMS','EMAIL','INAPP') NOT NULL DEFAULT 'SMS',
  `scheduled_at` datetime NOT NULL,
  `sent_at` datetime DEFAULT NULL,
  `status` enum('PENDING','SENT','FAILED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `error` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ar_schedule` (`status`,`scheduled_at`),
  KEY `idx_ar_appointment` (`appointment_id`),
  CONSTRAINT `fk_ar_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointment_reminders`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `appointment_reminders` WRITE;
/*!40000 ALTER TABLE `appointment_reminders` DISABLE KEYS */;
/*!40000 ALTER TABLE `appointment_reminders` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `appointment_status_history`
--

DROP TABLE IF EXISTS `appointment_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointment_status_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `from_status` varchar(20) DEFAULT NULL,
  `to_status` varchar(20) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `changed_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ash_appointment` (`appointment_id`,`created_at`),
  CONSTRAINT `fk_ash_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointment_status_history`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `appointment_status_history` WRITE;
/*!40000 ALTER TABLE `appointment_status_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `appointment_status_history` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `staff_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `resource_id` int(10) unsigned DEFAULT NULL,
  `appointment_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `duration_minutes` smallint(5) unsigned NOT NULL DEFAULT 60,
  `buffer_minutes` smallint(5) unsigned NOT NULL DEFAULT 0,
  `status` enum('PENDING','CONFIRMED','CHECKED_IN','IN_PROGRESS','COMPLETED','CANCELLED','NO_SHOW') NOT NULL DEFAULT 'PENDING',
  `source` enum('ADMIN','ONLINE','PHONE','WALK_IN') NOT NULL DEFAULT 'ADMIN',
  `total_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `deposit_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` varchar(500) DEFAULT NULL,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `reminder_sent_at` datetime DEFAULT NULL,
  `invoice_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_app_code` (`code`),
  KEY `idx_app_staff_time` (`staff_id`,`appointment_date`,`start_time`),
  KEY `idx_app_customer` (`customer_id`,`appointment_date`),
  KEY `idx_app_branch_date` (`branch_id`,`appointment_date`),
  KEY `idx_app_status` (`status`,`appointment_date`),
  KEY `idx_app_range` (`starts_at`,`ends_at`),
  KEY `idx_app_resource` (`resource_id`,`appointment_date`),
  KEY `idx_app_reminder` (`reminder_sent_at`,`starts_at`),
  CONSTRAINT `fk_app_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_app_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_app_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_app_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointments`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `attendance`
--

DROP TABLE IF EXISTS `attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `work_date` date NOT NULL,
  `check_in` datetime DEFAULT NULL,
  `check_out` datetime DEFAULT NULL,
  `worked_minutes` smallint(5) unsigned NOT NULL DEFAULT 0,
  `late_minutes` smallint(5) unsigned NOT NULL DEFAULT 0,
  `status` enum('PRESENT','ABSENT','LATE','LEAVE','HOLIDAY') NOT NULL DEFAULT 'PRESENT',
  `notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_att` (`staff_id`,`work_date`),
  KEY `idx_att_date` (`work_date`),
  CONSTRAINT `fk_att_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `attendance` WRITE;
/*!40000 ALTER TABLE `attendance` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendance` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `entity` varchar(80) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`,`created_at`),
  KEY `idx_audit_entity` (`entity`,`entity_id`),
  KEY `idx_audit_action` (`action`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES
(1,1,'login','users',1,NULL,'{\"mobile\":\"09120000001\"}','127.0.0.1','curl/8.14.1','2026-09-21 13:33:52'),
(2,1,'login','users',1,NULL,'{\"mobile\":\"09120000001\"}','127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/153.0.8010.12 Safari/537.36','2026-09-21 13:35:36'),
(3,1,'AI_PING','ai',NULL,NULL,'{\"ok\":false,\"ms\":130}','127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/153.0.8010.12 Safari/537.36','2026-09-21 13:35:38'),
(4,1,'login','users',1,NULL,'{\"mobile\":\"09120000001\"}','127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/153.0.8010.12 Safari/537.36','2026-09-21 13:36:11'),
(5,1,'AI_PING','ai',NULL,NULL,'{\"ok\":false,\"ms\":167}','127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/153.0.8010.12 Safari/537.36','2026-09-21 13:36:13'),
(6,1,'FORM_SUBMISSION_CREATED','form_submissions',1,NULL,'{\"form_id\":1,\"staff_id\":1}','0.0.0.0','','2026-09-21 13:36:32'),
(7,1,'FORM_SUBMISSION_SAVED','form_submissions',1,'[]','{\"period_from\":null,\"period_to\":null,\"line\":null,\"discipline_1\":null,\"discipline_2\":null,\"competence_1\":null,\"competence_2\":2,\"competence_3\":null,\"training_1\":null,\"training_2\":null,\"marketing_1\":null,\"marketing_2\":null,\"marketing_3\":null,\"marketing_4\":null,\"performance_1\":null,\"performance_2\":null,\"performance_3\":null,\"performance_4\":null,\"performance_5\":null,\"special_management\":null,\"evaluator_internal\":null,\"evaluator_salon\":null,\"notes\":null}','0.0.0.0','','2026-09-21 13:36:32'),
(8,1,'FORM_SUBMISSION_SAVED','form_submissions',1,'{\"period_from\":null,\"period_to\":null,\"line\":null,\"discipline_1\":null,\"discipline_2\":null,\"competence_1\":null,\"competence_2\":2,\"competence_3\":null,\"training_1\":null,\"training_2\":null,\"marketing_1\":null,\"marketing_2\":null,\"marketing_3\":null,\"marketing_4\":null,\"performance_1\":null,\"performance_2\":null,\"performance_3\":null,\"performance_4\":null,\"performance_5\":null,\"special_management\":null,\"evaluator_internal\":null,\"evaluator_salon\":null,\"notes\":null}','{\"period_from\":\"2026-09-21\",\"period_to\":\"2026-09-21\",\"line\":\"مو\",\"discipline_1\":4,\"discipline_2\":2,\"competence_1\":2,\"competence_2\":2,\"competence_3\":2,\"training_1\":6,\"training_2\":6,\"marketing_1\":4,\"marketing_2\":4,\"marketing_3\":4,\"marketing_4\":4,\"performance_1\":6,\"performance_2\":4,\"performance_3\":4,\"performance_4\":6,\"performance_5\":4,\"special_management\":2.6666666666667,\"evaluator_internal\":null,\"evaluator_salon\":null,\"notes\":null}','0.0.0.0','','2026-09-21 13:36:32'),
(9,1,'FORM_STATUS_CHANGED','form_submissions',1,'{\"status\":\"DRAFT\"}','{\"status\":\"SUBMITTED\",\"comment\":null}','0.0.0.0','','2026-09-21 13:36:32'),
(10,1,'FORM_STATUS_CHANGED','form_submissions',1,'{\"status\":\"SUBMITTED\"}','{\"status\":\"UNDER_REVIEW\",\"comment\":null}','0.0.0.0','','2026-09-21 13:36:32'),
(11,1,'FORM_STATUS_CHANGED','form_submissions',1,'{\"status\":\"UNDER_REVIEW\"}','{\"status\":\"APPROVED\",\"comment\":null}','0.0.0.0','','2026-09-21 13:36:32'),
(12,1,'FORM_STATUS_CHANGED','form_submissions',1,'{\"status\":\"APPROVED\"}','{\"status\":\"ARCHIVED\",\"comment\":null}','0.0.0.0','','2026-09-21 13:36:32'),
(13,1,'FORM_SUBMISSION_CREATED','form_submissions',2,NULL,'{\"form_id\":1,\"staff_id\":1}','0.0.0.0','','2026-09-21 13:36:32'),
(14,1,'FORM_SUBMISSION_SAVED','form_submissions',2,'[]','{\"period_from\":\"2026-09-21\",\"period_to\":\"2026-09-21\",\"line\":\"مو\",\"discipline_1\":4,\"discipline_2\":2,\"competence_1\":2,\"competence_2\":2,\"competence_3\":2,\"training_1\":6,\"training_2\":6,\"marketing_1\":4,\"marketing_2\":4,\"marketing_3\":4,\"marketing_4\":4,\"performance_1\":6,\"performance_2\":4,\"performance_3\":4,\"performance_4\":6,\"performance_5\":4,\"special_management\":2.6666666666667,\"evaluator_internal\":null,\"evaluator_salon\":null,\"notes\":null}','0.0.0.0','','2026-09-21 13:36:32'),
(15,3,'FORM_STATUS_CHANGED','form_submissions',2,'{\"status\":\"IN_PROGRESS\"}','{\"status\":\"SUBMITTED\",\"comment\":null}','0.0.0.0','','2026-09-21 13:36:32'),
(16,1,'FORM_STATUS_CHANGED','form_submissions',2,'{\"status\":\"SUBMITTED\"}','{\"status\":\"UNDER_REVIEW\",\"comment\":null}','0.0.0.0','','2026-09-21 13:36:32'),
(17,1,'FORM_STATUS_CHANGED','form_submissions',2,'{\"status\":\"UNDER_REVIEW\"}','{\"status\":\"NEEDS_REVISION\",\"comment\":\"لطفاً بخش فروش را اصلاح کنید\"}','0.0.0.0','','2026-09-21 13:36:32'),
(18,3,'FORM_SUBMISSION_SAVED','form_submissions',2,'{\"period_from\":\"2026-09-21\",\"period_to\":\"2026-09-21\",\"line\":\"مو\",\"discipline_1\":4,\"discipline_2\":2,\"competence_1\":2,\"competence_2\":2,\"competence_3\":2,\"training_1\":6,\"training_2\":6,\"marketing_1\":4,\"marketing_2\":4,\"marketing_3\":4,\"marketing_4\":4,\"performance_1\":6,\"performance_2\":4,\"performance_3\":4,\"performance_4\":6,\"performance_5\":4,\"special_management\":2.6666666666667,\"evaluator_internal\":null,\"evaluator_salon\":null,\"notes\":null}','{\"period_from\":\"2026-09-21\",\"period_to\":\"2026-09-21\",\"line\":\"مو\",\"discipline_1\":4,\"discipline_2\":2,\"competence_1\":2,\"competence_2\":3,\"competence_3\":2,\"training_1\":6,\"training_2\":6,\"marketing_1\":4,\"marketing_2\":4,\"marketing_3\":4,\"marketing_4\":4,\"performance_1\":6,\"performance_2\":4,\"performance_3\":4,\"performance_4\":6,\"performance_5\":4,\"special_management\":2.6666666666667,\"evaluator_internal\":null,\"evaluator_salon\":null,\"notes\":null}','0.0.0.0','','2026-09-21 13:36:32');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `automation_actions`
--

DROP TABLE IF EXISTS `automation_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `automation_actions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `automation_id` int(10) unsigned NOT NULL,
  `action_type` enum('SEND_SMS','SEND_EMAIL','ADD_TAG','REMOVE_TAG','ADD_POINTS','CREATE_TASK','NOTIFY_ADMIN') NOT NULL,
  `template_id` int(10) unsigned DEFAULT NULL,
  `params` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`params`)),
  `delay_minutes` int(10) unsigned NOT NULL DEFAULT 0,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_aact_auto` (`automation_id`),
  CONSTRAINT `fk_aact_auto` FOREIGN KEY (`automation_id`) REFERENCES `automations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `automation_actions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `automation_actions` WRITE;
/*!40000 ALTER TABLE `automation_actions` DISABLE KEYS */;
INSERT INTO `automation_actions` VALUES
(1,1,'SEND_SMS',NULL,'{\"template\":\"APPOINTMENT_CONFIRMED\"}',0,1),
(2,2,'SEND_SMS',NULL,'{\"template\":\"BIRTHDAY\"}',0,1),
(3,2,'ADD_POINTS',NULL,'{\"points\":200,\"description\":\"هدیه تولد\"}',0,2),
(4,3,'SEND_SMS',NULL,'{\"template\":\"WIN_BACK\"}',0,1),
(5,3,'ADD_TAG',NULL,'{\"tag\":\"نیازمند پیگیری\"}',0,2);
/*!40000 ALTER TABLE `automation_actions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `automation_logs`
--

DROP TABLE IF EXISTS `automation_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `automation_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `automation_id` int(10) unsigned NOT NULL,
  `trigger_event` varchar(60) NOT NULL,
  `context` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`context`)),
  `matched` tinyint(1) NOT NULL DEFAULT 0,
  `actions_run` smallint(5) unsigned NOT NULL DEFAULT 0,
  `error` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_alog_auto` (`automation_id`,`created_at`),
  CONSTRAINT `fk_alog_auto` FOREIGN KEY (`automation_id`) REFERENCES `automations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `automation_logs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `automation_logs` WRITE;
/*!40000 ALTER TABLE `automation_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `automation_logs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `automation_rules`
--

DROP TABLE IF EXISTS `automation_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `automation_rules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `automation_id` int(10) unsigned NOT NULL,
  `field` varchar(60) NOT NULL,
  `operator` enum('EQ','NEQ','GT','GTE','LT','LTE','IN','CONTAINS') NOT NULL DEFAULT 'EQ',
  `value` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_arule_auto` (`automation_id`),
  CONSTRAINT `fk_arule_auto` FOREIGN KEY (`automation_id`) REFERENCES `automations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `automation_rules`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `automation_rules` WRITE;
/*!40000 ALTER TABLE `automation_rules` DISABLE KEYS */;
INSERT INTO `automation_rules` VALUES
(1,3,'days_since_last_visit','GTE','90'),
(2,3,'marketing_opt_in','EQ','1');
/*!40000 ALTER TABLE `automation_rules` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `automations`
--

DROP TABLE IF EXISTS `automations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `automations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `trigger_event` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `run_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_auto_trigger` (`trigger_event`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `automations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `automations` WRITE;
/*!40000 ALTER TABLE `automations` DISABLE KEYS */;
INSERT INTO `automations` VALUES
(1,'تأیید نوبت برای مشتری','appointment_created','ارسال پیامک تأیید بلافاصله پس از ثبت نوبت','ACTIVE',0,'2026-09-21 09:58:08'),
(2,'هدیه تولد مشتریان','birthday','ارسال پیام تبریک و افزودن امتیاز هدیه','ACTIVE',0,'2026-09-21 09:58:08'),
(3,'بازگشت مشتریان غیرفعال','customer_inactive','پیام تشویقی برای مشتریان بدون مراجعه در ۹۰ روز','ACTIVE',0,'2026-09-21 09:58:08');
/*!40000 ALTER TABLE `automations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `booking_rules`
--

DROP TABLE IF EXISTS `booking_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `booking_rules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `min_lead_minutes` smallint(5) unsigned NOT NULL DEFAULT 60,
  `max_advance_days` smallint(5) unsigned NOT NULL DEFAULT 60,
  `slot_step_minutes` smallint(5) unsigned NOT NULL DEFAULT 15,
  `cancellation_hours` smallint(5) unsigned NOT NULL DEFAULT 6,
  `allow_online_booking` tinyint(1) NOT NULL DEFAULT 1,
  `require_deposit` tinyint(1) NOT NULL DEFAULT 0,
  `deposit_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `work_start` time NOT NULL DEFAULT '09:00:00',
  `work_end` time NOT NULL DEFAULT '21:00:00',
  `buffer_minutes` smallint(5) unsigned NOT NULL DEFAULT 0,
  `max_concurrent_per_staff` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `block_double_booking` tinyint(1) NOT NULL DEFAULT 1,
  `auto_assign_specialist` tinyint(1) NOT NULL DEFAULT 0,
  `no_show_penalty_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_br_branch` (`branch_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_rules`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `booking_rules` WRITE;
/*!40000 ALTER TABLE `booking_rules` DISABLE KEYS */;
INSERT INTO `booking_rules` VALUES
(1,NULL,60,60,15,6,1,0,0.00,'09:00:00','21:00:00',0,1,1,0,0.00);
/*!40000 ALTER TABLE `booking_rules` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `branch_settings`
--

DROP TABLE IF EXISTS `branch_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `branch_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bs` (`branch_id`,`setting_key`),
  CONSTRAINT `fk_bs_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branch_settings`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `branch_settings` WRITE;
/*!40000 ALTER TABLE `branch_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `branch_settings` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `branches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(80) DEFAULT NULL,
  `province` varchar(80) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `opening_time` time NOT NULL DEFAULT '09:00:00',
  `closing_time` time NOT NULL DEFAULT '21:00:00',
  `working_days` varchar(20) NOT NULL DEFAULT '0,1,2,3,4,5',
  `manager_id` int(10) unsigned DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_branches_slug` (`slug`),
  KEY `idx_branches_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branches`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
INSERT INTO `branches` VALUES
(1,'شعبه مرکزی سعادت‌آباد','saadatabad','۰۲۱-۸۸۷۷۶۶۵۵','تهران، سعادت‌آباد، بلوار دریا، پلاک ۱۲۰','تهران','تهران',NULL,NULL,NULL,'09:00:00','21:00:00','0,1,2,3,4,5',NULL,'ACTIVE','2026-09-21 09:58:08','2026-09-21 09:58:08',NULL);
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `campaign_audiences`
--

DROP TABLE IF EXISTS `campaign_audiences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaign_audiences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `status` enum('PENDING','SENT','FAILED','SKIPPED') NOT NULL DEFAULT 'PENDING',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ca` (`campaign_id`,`customer_id`),
  KEY `fk_caud_customer` (`customer_id`),
  CONSTRAINT `fk_caud_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_caud_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaign_audiences`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `campaign_audiences` WRITE;
/*!40000 ALTER TABLE `campaign_audiences` DISABLE KEYS */;
/*!40000 ALTER TABLE `campaign_audiences` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `campaign_messages`
--

DROP TABLE IF EXISTS `campaign_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaign_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `channel` enum('SMS','EMAIL','INAPP') NOT NULL DEFAULT 'SMS',
  `recipient` varchar(150) NOT NULL,
  `body` text NOT NULL,
  `status` enum('PENDING','SENT','FAILED') NOT NULL DEFAULT 'PENDING',
  `error` varchar(255) DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cm_campaign` (`campaign_id`,`status`),
  CONSTRAINT `fk_cm_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaign_messages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `campaign_messages` WRITE;
/*!40000 ALTER TABLE `campaign_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `campaign_messages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `campaign_results`
--

DROP TABLE IF EXISTS `campaign_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaign_results` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` int(10) unsigned NOT NULL,
  `metric` varchar(50) NOT NULL,
  `value` decimal(14,2) NOT NULL DEFAULT 0.00,
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cres_campaign` (`campaign_id`),
  CONSTRAINT `fk_cres_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaign_results`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `campaign_results` WRITE;
/*!40000 ALTER TABLE `campaign_results` DISABLE KEYS */;
/*!40000 ALTER TABLE `campaign_results` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `campaigns`
--

DROP TABLE IF EXISTS `campaigns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `campaigns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `channel` enum('SMS','EMAIL','INAPP') NOT NULL DEFAULT 'SMS',
  `template_id` int(10) unsigned DEFAULT NULL,
  `message` text DEFAULT NULL,
  `segment_id` int(10) unsigned DEFAULT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `status` enum('DRAFT','SCHEDULED','RUNNING','COMPLETED','CANCELLED') NOT NULL DEFAULT 'DRAFT',
  `sent_count` int(10) unsigned NOT NULL DEFAULT 0,
  `failed_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_camp_status` (`status`,`scheduled_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `campaigns`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `campaigns` WRITE;
/*!40000 ALTER TABLE `campaigns` DISABLE KEYS */;
/*!40000 ALTER TABLE `campaigns` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `churn_predictions`
--

DROP TABLE IF EXISTS `churn_predictions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `churn_predictions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `risk_score` decimal(5,2) NOT NULL,
  `risk_level` enum('LOW','MEDIUM','HIGH','CRITICAL') NOT NULL DEFAULT 'LOW',
  `days_since_visit` int(10) unsigned DEFAULT NULL,
  `reasons` varchar(255) DEFAULT NULL,
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cpr_customer` (`customer_id`,`computed_at`),
  KEY `idx_cpr_level` (`risk_level`),
  KEY `idx_crm_chp_customer_time` (`customer_id`,`computed_at`),
  CONSTRAINT `fk_cpr_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `churn_predictions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `churn_predictions` WRITE;
/*!40000 ALTER TABLE `churn_predictions` DISABLE KEYS */;
/*!40000 ALTER TABLE `churn_predictions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `cohort_analysis`
--

DROP TABLE IF EXISTS `cohort_analysis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cohort_analysis` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cohort_period` char(7) NOT NULL,
  `period_offset` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `customers_count` int(10) unsigned NOT NULL DEFAULT 0,
  `retained_count` int(10) unsigned NOT NULL DEFAULT 0,
  `retention_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `revenue` decimal(14,2) NOT NULL DEFAULT 0.00,
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cohort` (`cohort_period`,`period_offset`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cohort_analysis`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cohort_analysis` WRITE;
/*!40000 ALTER TABLE `cohort_analysis` DISABLE KEYS */;
/*!40000 ALTER TABLE `cohort_analysis` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `commission_rules`
--

DROP TABLE IF EXISTS `commission_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `commission_rules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `scope` enum('GLOBAL','SERVICE','STAFF','BRANCH','CATEGORY') NOT NULL DEFAULT 'GLOBAL',
  `scope_id` int(10) unsigned DEFAULT NULL,
  `calc_type` enum('PERCENT','FIXED','TIERED') NOT NULL DEFAULT 'PERCENT',
  `value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tiers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tiers`)),
  `priority` tinyint(3) unsigned NOT NULL DEFAULT 10,
  `valid_from` date DEFAULT NULL,
  `valid_to` date DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cr_scope` (`scope`,`scope_id`,`status`),
  KEY `idx_cr_priority` (`priority`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commission_rules`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `commission_rules` WRITE;
/*!40000 ALTER TABLE `commission_rules` DISABLE KEYS */;
INSERT INTO `commission_rules` VALUES
(1,'کمیسیون پیش‌فرض خدمات','GLOBAL',NULL,'PERCENT',18.00,NULL,100,NULL,NULL,'ACTIVE','2026-09-21 09:58:08');
/*!40000 ALTER TABLE `commission_rules` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `commissions`
--

DROP TABLE IF EXISTS `commissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `commissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `invoice_id` bigint(20) unsigned DEFAULT NULL,
  `invoice_item_id` bigint(20) unsigned DEFAULT NULL,
  `service_id` int(10) unsigned DEFAULT NULL,
  `rule_id` int(10) unsigned DEFAULT NULL,
  `base_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `calc_type` enum('PERCENT','FIXED','TIERED') NOT NULL DEFAULT 'PERCENT',
  `calc_value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('PENDING','APPROVED','PAID','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `period` char(7) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_com_staff` (`staff_id`,`period`),
  KEY `idx_com_invoice` (`invoice_id`),
  KEY `idx_com_status` (`status`),
  CONSTRAINT `fk_com_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commissions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `commissions` WRITE;
/*!40000 ALTER TABLE `commissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `commissions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `communication_logs`
--

DROP TABLE IF EXISTS `communication_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `communication_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `channel` enum('SMS','EMAIL','INAPP','CALL') NOT NULL DEFAULT 'SMS',
  `direction` enum('OUT','IN') NOT NULL DEFAULT 'OUT',
  `recipient` varchar(150) DEFAULT NULL,
  `subject` varchar(180) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `status` enum('PENDING','SENT','FAILED','DELIVERED') NOT NULL DEFAULT 'SENT',
  `provider` varchar(40) DEFAULT NULL,
  `provider_ref` varchar(120) DEFAULT NULL,
  `error` varchar(255) DEFAULT NULL,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_comlog_customer` (`customer_id`,`created_at`),
  KEY `idx_comlog_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `communication_logs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `communication_logs` WRITE;
/*!40000 ALTER TABLE `communication_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `communication_logs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `subject` varchar(180) DEFAULT NULL,
  `message` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `status` enum('NEW','READ','REPLIED','ARCHIVED') NOT NULL DEFAULT 'NEW',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cm_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_addresses`
--

DROP TABLE IF EXISTS `customer_addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_addresses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `title` varchar(50) NOT NULL DEFAULT 'منزل',
  `province` varchar(80) DEFAULT NULL,
  `city` varchar(80) DEFAULT NULL,
  `address` varchar(255) NOT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ca_customer` (`customer_id`),
  CONSTRAINT `fk_ca_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_addresses`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_addresses` WRITE;
/*!40000 ALTER TABLE `customer_addresses` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_addresses` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_health_scores`
--

DROP TABLE IF EXISTS `customer_health_scores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_health_scores` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `score` tinyint(3) unsigned NOT NULL,
  `recency_score` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `frequency_score` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `monetary_score` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_chs_customer` (`customer_id`,`computed_at`),
  KEY `idx_crm_chs_customer_time` (`customer_id`,`computed_at`),
  CONSTRAINT `fk_chs_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_health_scores`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_health_scores` WRITE;
/*!40000 ALTER TABLE `customer_health_scores` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_health_scores` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_journey_entries`
--

DROP TABLE IF EXISTS `customer_journey_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_journey_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `first_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) DEFAULT NULL,
  `service_line` varchar(120) DEFAULT NULL,
  `source` varchar(120) DEFAULT NULL,
  `consulted_date` date DEFAULT NULL,
  `appointment_date` date DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `satisfaction_date` date DEFAULT NULL,
  `next_purchase_date` date DEFAULT NULL,
  `referred_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cje_staff` (`staff_id`),
  KEY `idx_cje_customer` (`customer_id`),
  CONSTRAINT `fk_cje_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cje_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_journey_entries`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_journey_entries` WRITE;
/*!40000 ALTER TABLE `customer_journey_entries` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_journey_entries` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_loyalty`
--

DROP TABLE IF EXISTS `customer_loyalty`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_loyalty` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `tier_id` int(10) unsigned DEFAULT NULL,
  `points_balance` int(11) NOT NULL DEFAULT 0,
  `points_earned` int(11) NOT NULL DEFAULT 0,
  `points_redeemed` int(11) NOT NULL DEFAULT 0,
  `tier_changed_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cl_customer` (`customer_id`),
  KEY `fk_cl_tier` (`tier_id`),
  CONSTRAINT `fk_cl_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cl_tier` FOREIGN KEY (`tier_id`) REFERENCES `loyalty_tiers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_loyalty`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_loyalty` WRITE;
/*!40000 ALTER TABLE `customer_loyalty` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_loyalty` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_management_reports`
--

DROP TABLE IF EXISTS `customer_management_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_management_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `line_name` varchar(120) NOT NULL,
  `period_from` date NOT NULL,
  `period_to` date NOT NULL,
  `prev_period_from` date DEFAULT NULL,
  `prev_period_to` date DEFAULT NULL,
  `total_customers` int(10) unsigned DEFAULT NULL,
  `total_customers_prev` int(10) unsigned DEFAULT NULL,
  `new_customers` int(10) unsigned DEFAULT NULL,
  `new_customers_prev` int(10) unsigned DEFAULT NULL,
  `returning_customers` int(10) unsigned DEFAULT NULL,
  `returning_customers_prev` int(10) unsigned DEFAULT NULL,
  `loyalty_percent` decimal(5,2) DEFAULT NULL,
  `loyalty_percent_prev` decimal(5,2) DEFAULT NULL,
  `sales_amount` decimal(14,2) DEFAULT NULL,
  `sales_amount_prev` decimal(14,2) DEFAULT NULL,
  `sales_count` int(10) unsigned DEFAULT NULL,
  `sales_count_prev` int(10) unsigned DEFAULT NULL,
  `salon_credit` decimal(14,2) DEFAULT NULL,
  `salon_credit_prev` decimal(14,2) DEFAULT NULL,
  `offer_amount` decimal(14,2) DEFAULT NULL,
  `offer_amount_prev` decimal(14,2) DEFAULT NULL,
  `offer_purchase` decimal(14,2) DEFAULT NULL,
  `offer_purchase_prev` decimal(14,2) DEFAULT NULL,
  `other_campaigns` varchar(255) DEFAULT NULL,
  `other_campaigns_prev` varchar(255) DEFAULT NULL,
  `rank_in_line` varchar(60) DEFAULT NULL,
  `rank_in_line_prev` varchar(60) DEFAULT NULL,
  `analysis` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cmr_staff` (`staff_id`,`period_to`),
  CONSTRAINT `fk_cmr_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_management_reports`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_management_reports` WRITE;
/*!40000 ALTER TABLE `customer_management_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_management_reports` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_notes`
--

DROP TABLE IF EXISTS `customer_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_notes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `note` text NOT NULL,
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cn_customer` (`customer_id`,`created_at`),
  CONSTRAINT `fk_cn_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_notes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_notes` WRITE;
/*!40000 ALTER TABLE `customer_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_notes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_profiles`
--

DROP TABLE IF EXISTS `customer_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_profiles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `skin_type` varchar(50) DEFAULT NULL,
  `hair_type` varchar(50) DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `medical_notes` text DEFAULT NULL,
  `preferences` text DEFAULT NULL,
  `occupation` varchar(80) DEFAULT NULL,
  `instagram` varchar(80) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cp_customer` (`customer_id`),
  CONSTRAINT `fk_cp_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_profiles`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_profiles` WRITE;
/*!40000 ALTER TABLE `customer_profiles` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_profiles` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_segments`
--

DROP TABLE IF EXISTS `customer_segments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_segments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `rules` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`rules`)),
  `is_dynamic` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cs_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_segments`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_segments` WRITE;
/*!40000 ALTER TABLE `customer_segments` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_segments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_tag_map`
--

DROP TABLE IF EXISTS `customer_tag_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_tag_map` (
  `customer_id` int(10) unsigned NOT NULL,
  `tag_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`customer_id`,`tag_id`),
  KEY `idx_ctm_tag` (`tag_id`),
  CONSTRAINT `fk_ctm_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ctm_tag` FOREIGN KEY (`tag_id`) REFERENCES `customer_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_tag_map`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_tag_map` WRITE;
/*!40000 ALTER TABLE `customer_tag_map` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_tag_map` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customer_tags`
--

DROP TABLE IF EXISTS `customer_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_tags` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `color` varchar(20) NOT NULL DEFAULT '#C9A227',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ct_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_tags`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customer_tags` WRITE;
/*!40000 ALTER TABLE `customer_tags` DISABLE KEYS */;
INSERT INTO `customer_tags` VALUES
(1,'مشتری وفادار','#c9a227','2026-09-21 09:58:08'),
(2,'حساسیت پوستی','#c0392b','2026-09-21 09:58:08'),
(3,'معرفی‌شده','#2c6fb5','2026-09-21 09:58:08'),
(4,'عروس','#a44861','2026-09-21 09:58:08'),
(5,'نیازمند پیگیری','#b7791f','2026-09-21 09:58:08');
/*!40000 ALTER TABLE `customer_tags` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `code` varchar(20) NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `gender` enum('FEMALE','MALE','OTHER') NOT NULL DEFAULT 'FEMALE',
  `birth_date` date DEFAULT NULL,
  `national_code` varchar(10) DEFAULT NULL,
  `preferred_branch_id` int(10) unsigned DEFAULT NULL,
  `preferred_staff_id` int(10) unsigned DEFAULT NULL,
  `source` varchar(50) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE','BLACKLIST') NOT NULL DEFAULT 'ACTIVE',
  `visits_count` int(10) unsigned NOT NULL DEFAULT 0,
  `total_spent` decimal(14,2) NOT NULL DEFAULT 0.00,
  `last_visit_at` datetime DEFAULT NULL,
  `first_visit_at` datetime DEFAULT NULL,
  `loyalty_points` int(11) NOT NULL DEFAULT 0,
  `loyalty_tier_id` int(10) unsigned DEFAULT NULL,
  `health_score` tinyint(3) unsigned NOT NULL DEFAULT 50,
  `churn_risk` decimal(5,2) NOT NULL DEFAULT 0.00,
  `marketing_opt_in` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_code` (`code`),
  UNIQUE KEY `uq_customers_mobile` (`mobile`),
  KEY `idx_customers_name` (`last_name`,`first_name`),
  KEY `idx_customers_status` (`status`),
  KEY `idx_customers_branch` (`preferred_branch_id`),
  KEY `idx_customers_lastvisit` (`last_visit_at`),
  KEY `idx_customers_tier` (`loyalty_tier_id`),
  KEY `fk_customers_user` (`user_id`),
  CONSTRAINT `fk_customers_branch` FOREIGN KEY (`preferred_branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_customers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES
(2,NULL,'CUS-0002','زهرا','کاظمی','09121110002',NULL,'FEMALE',NULL,NULL,1,NULL,NULL,'ACTIVE',0,0.00,NULL,NULL,0,NULL,50,0.00,1,NULL,'2025-09-21 13:30:07','2026-09-21 10:00:07',NULL),
(3,NULL,'CUS-0003','سارا','موسوی','09121110003',NULL,'FEMALE','1990-09-27',NULL,1,NULL,NULL,'ACTIVE',0,0.00,NULL,NULL,0,NULL,50,0.00,1,NULL,'2025-09-21 13:30:07','2026-09-21 10:00:07',NULL),
(4,NULL,'CUS-0004','نگار','حسینی','09121110004',NULL,'FEMALE',NULL,NULL,1,NULL,NULL,'ACTIVE',0,0.00,NULL,NULL,0,NULL,50,0.00,1,NULL,'2025-09-21 13:30:07','2026-09-21 10:00:07',NULL),
(5,NULL,'CUS-0005','الهام','نوری','09121110005',NULL,'FEMALE',NULL,NULL,1,NULL,NULL,'ACTIVE',0,0.00,NULL,NULL,0,NULL,50,0.00,1,NULL,'2025-09-21 13:30:07','2026-09-21 10:00:07',NULL),
(6,NULL,'CUS-0001','مریم','رضایی','09121110001',NULL,'FEMALE',NULL,NULL,1,NULL,NULL,'ACTIVE',0,0.00,NULL,NULL,0,NULL,50,0.00,1,NULL,'2025-09-21 13:30:57','2026-09-21 10:00:57',NULL);
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `daily_metrics`
--

DROP TABLE IF EXISTS `daily_metrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `daily_metrics` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `metric_date` date NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `revenue` decimal(14,2) NOT NULL DEFAULT 0.00,
  `invoices_count` int(10) unsigned NOT NULL DEFAULT 0,
  `appointments_count` int(10) unsigned NOT NULL DEFAULT 0,
  `completed_count` int(10) unsigned NOT NULL DEFAULT 0,
  `cancelled_count` int(10) unsigned NOT NULL DEFAULT 0,
  `no_show_count` int(10) unsigned NOT NULL DEFAULT 0,
  `new_customers` int(10) unsigned NOT NULL DEFAULT 0,
  `returning_customers` int(10) unsigned NOT NULL DEFAULT 0,
  `average_ticket` decimal(14,2) NOT NULL DEFAULT 0.00,
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dm` (`metric_date`,`branch_id`),
  KEY `idx_dm_date` (`metric_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `daily_metrics`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `daily_metrics` WRITE;
/*!40000 ALTER TABLE `daily_metrics` DISABLE KEYS */;
/*!40000 ALTER TABLE `daily_metrics` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `discount_codes`
--

DROP TABLE IF EXISTS `discount_codes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `discount_codes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `discount_id` int(10) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `usage_limit` int(10) unsigned DEFAULT NULL,
  `used_count` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dc_code` (`code`),
  KEY `fk_dc_discount` (`discount_id`),
  CONSTRAINT `fk_dc_discount` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discount_codes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `discount_codes` WRITE;
/*!40000 ALTER TABLE `discount_codes` DISABLE KEYS */;
/*!40000 ALTER TABLE `discount_codes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `discount_usages`
--

DROP TABLE IF EXISTS `discount_usages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `discount_usages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `discount_id` int(10) unsigned NOT NULL,
  `code_id` int(10) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `invoice_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_du_discount` (`discount_id`),
  KEY `idx_du_invoice` (`invoice_id`),
  CONSTRAINT `fk_du_discount` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discount_usages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `discount_usages` WRITE;
/*!40000 ALTER TABLE `discount_usages` DISABLE KEYS */;
/*!40000 ALTER TABLE `discount_usages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `discounts`
--

DROP TABLE IF EXISTS `discounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `discounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `type` enum('PERCENT','FIXED') NOT NULL DEFAULT 'PERCENT',
  `value` decimal(12,2) NOT NULL DEFAULT 0.00,
  `max_amount` decimal(12,2) DEFAULT NULL,
  `min_order` decimal(12,2) NOT NULL DEFAULT 0.00,
  `scope` enum('ALL','SERVICE','CATEGORY','CUSTOMER','TIER') NOT NULL DEFAULT 'ALL',
  `scope_id` int(10) unsigned DEFAULT NULL,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `usage_limit` int(10) unsigned DEFAULT NULL,
  `used_count` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_disc_status` (`status`,`starts_at`,`ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discounts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `discounts` WRITE;
/*!40000 ALTER TABLE `discounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `discounts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `documents`
--

DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `documents` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `category` varchar(30) NOT NULL DEFAULT 'other',
  `original_filename` varchar(255) NOT NULL,
  `stored_filename` varchar(255) NOT NULL,
  `mime_type` varchar(120) NOT NULL,
  `file_size` int(10) unsigned NOT NULL DEFAULT 0,
  `uploaded_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_documents_stored` (`stored_filename`),
  KEY `idx_documents_category` (`category`),
  KEY `fk_documents_user` (`uploaded_by`),
  CONSTRAINT `fk_documents_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documents`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `documents` WRITE;
/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `evaluation_actions`
--

DROP TABLE IF EXISTS `evaluation_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `evaluation_id` bigint(20) unsigned NOT NULL,
  `action` varchar(255) NOT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('OPEN','DONE','CANCELLED') NOT NULL DEFAULT 'OPEN',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ea_eval` (`evaluation_id`),
  CONSTRAINT `fk_ea_eval` FOREIGN KEY (`evaluation_id`) REFERENCES `performance_evaluations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evaluation_actions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `evaluation_actions` WRITE;
/*!40000 ALTER TABLE `evaluation_actions` DISABLE KEYS */;
/*!40000 ALTER TABLE `evaluation_actions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `evaluation_criteria`
--

DROP TABLE IF EXISTS `evaluation_criteria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_criteria` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `weight` decimal(5,2) NOT NULL DEFAULT 1.00,
  `source` enum('AUTO','MANUAL','SURVEY') NOT NULL DEFAULT 'MANUAL',
  `calculation` varchar(80) DEFAULT NULL,
  `max_score` tinyint(3) unsigned NOT NULL DEFAULT 100,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ec_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evaluation_criteria`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `evaluation_criteria` WRITE;
/*!40000 ALTER TABLE `evaluation_criteria` DISABLE KEYS */;
INSERT INTO `evaluation_criteria` VALUES
(1,'REVENUE','میزان فروش دوره',NULL,10.00,'AUTO','revenue',100,1,'ACTIVE'),
(2,'SERVICE_COUNT','تعداد خدمات ارائه‌شده',NULL,8.00,'AUTO','service_count',100,2,'ACTIVE'),
(3,'CUSTOMER_RATING','میانگین امتیاز مشتریان',NULL,10.00,'AUTO','rating',100,3,'ACTIVE'),
(4,'REBOOK_RATE','نرخ رزرو مجدد مشتریان',NULL,9.00,'AUTO','rebook_rate',100,4,'ACTIVE'),
(5,'RETENTION','حفظ مشتریان ثابت',NULL,8.00,'AUTO','retention',100,5,'ACTIVE'),
(6,'PUNCTUALITY','وقت‌شناسی و حضور به‌موقع',NULL,7.00,'AUTO','punctuality',100,6,'ACTIVE'),
(7,'UPSELL','فروش مکمل و محصولات',NULL,6.00,'AUTO','upsell',100,7,'ACTIVE'),
(8,'NO_SHOW_MGMT','مدیریت عدم حضور مشتری',NULL,5.00,'AUTO','no_show',100,8,'ACTIVE'),
(9,'HYGIENE','رعایت بهداشت و ایمنی',NULL,8.00,'MANUAL',NULL,100,9,'ACTIVE'),
(10,'TEAMWORK','کار تیمی و همکاری',NULL,6.00,'MANUAL',NULL,100,10,'ACTIVE'),
(11,'COMMUNICATION','مهارت ارتباط با مشتری',NULL,7.00,'MANUAL',NULL,100,11,'ACTIVE'),
(12,'SKILL_QUALITY','کیفیت فنی کار',NULL,10.00,'MANUAL',NULL,100,12,'ACTIVE'),
(13,'LEARNING','یادگیری و به‌روزرسانی مهارت',NULL,4.00,'MANUAL',NULL,100,13,'ACTIVE'),
(14,'DISCIPLINE','نظم و رعایت مقررات',NULL,5.00,'MANUAL',NULL,100,14,'ACTIVE'),
(15,'MATERIAL_USE','مصرف بهینه مواد',NULL,4.00,'AUTO','material_use',100,15,'ACTIVE'),
(16,'COMPLAINTS','تعداد شکایات ثبت‌شده',NULL,6.00,'AUTO','complaints',100,16,'ACTIVE'),
(17,'SURVEY_NPS','امتیاز نظرسنجی (NPS)',NULL,7.00,'SURVEY','nps',100,17,'ACTIVE');
/*!40000 ALTER TABLE `evaluation_criteria` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `evaluation_scores`
--

DROP TABLE IF EXISTS `evaluation_scores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_scores` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `evaluation_id` bigint(20) unsigned NOT NULL,
  `criterion_id` int(10) unsigned NOT NULL,
  `raw_score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `weighted_score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_es` (`evaluation_id`,`criterion_id`),
  KEY `fk_es_criterion` (`criterion_id`),
  CONSTRAINT `fk_es_criterion` FOREIGN KEY (`criterion_id`) REFERENCES `evaluation_criteria` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_es_eval` FOREIGN KEY (`evaluation_id`) REFERENCES `performance_evaluations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evaluation_scores`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `evaluation_scores` WRITE;
/*!40000 ALTER TABLE `evaluation_scores` DISABLE KEYS */;
/*!40000 ALTER TABLE `evaluation_scores` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `file_uploads`
--

DROP TABLE IF EXISTS `file_uploads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `file_uploads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `extension` varchar(10) NOT NULL,
  `size_bytes` int(10) unsigned NOT NULL DEFAULT 0,
  `entity_type` varchar(40) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `uploaded_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fu_stored` (`stored_name`),
  KEY `idx_fu_entity` (`entity_type`,`entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `file_uploads`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `file_uploads` WRITE;
/*!40000 ALTER TABLE `file_uploads` DISABLE KEYS */;
/*!40000 ALTER TABLE `file_uploads` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `forecasts`
--

DROP TABLE IF EXISTS `forecasts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forecasts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `metric` varchar(50) NOT NULL,
  `period` varchar(20) NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `predicted_value` decimal(16,2) NOT NULL DEFAULT 0.00,
  `actual_value` decimal(16,2) DEFAULT NULL,
  `method` varchar(40) NOT NULL DEFAULT 'MOVING_AVERAGE',
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_forecast` (`metric`,`period`,`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `forecasts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `forecasts` WRITE;
/*!40000 ALTER TABLE `forecasts` DISABLE KEYS */;
/*!40000 ALTER TABLE `forecasts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `form_submission_history`
--

DROP TABLE IF EXISTS `form_submission_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `form_submission_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `submission_id` bigint(20) unsigned NOT NULL,
  `action` varchar(40) NOT NULL,
  `from_status` varchar(20) DEFAULT NULL,
  `to_status` varchar(20) DEFAULT NULL,
  `comment` varchar(1000) DEFAULT NULL,
  `snapshot_json` longtext DEFAULT NULL,
  `actor_id` int(10) unsigned DEFAULT NULL,
  `actor_name` varchar(160) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fsh_submission` (`submission_id`,`created_at`),
  CONSTRAINT `fk_fsh_submission` FOREIGN KEY (`submission_id`) REFERENCES `form_submissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `form_submission_history`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `form_submission_history` WRITE;
/*!40000 ALTER TABLE `form_submission_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `form_submission_history` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `form_submissions`
--

DROP TABLE IF EXISTS `form_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `form_submissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `submission_no` varchar(30) NOT NULL,
  `form_id` int(10) unsigned NOT NULL,
  `version_id` bigint(20) unsigned NOT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `title` varchar(200) DEFAULT NULL,
  `data_json` longtext DEFAULT NULL,
  `computed_json` longtext DEFAULT NULL,
  `status` enum('DRAFT','IN_PROGRESS','SUBMITTED','UNDER_REVIEW','APPROVED','REJECTED','NEEDS_REVISION','ARCHIVED') NOT NULL DEFAULT 'DRAFT',
  `linked_type` varchar(40) DEFAULT NULL,
  `linked_id` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `submitted_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `approved_by` int(10) unsigned DEFAULT NULL,
  `review_comment` varchar(1000) DEFAULT NULL,
  `locked` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_submission_no` (`submission_no`),
  KEY `idx_fs_form` (`form_id`,`status`),
  KEY `idx_fs_staff` (`staff_id`,`status`),
  KEY `idx_fs_customer` (`customer_id`),
  KEY `idx_fs_status` (`status`,`created_at`),
  KEY `idx_fs_period` (`period_start`,`period_end`),
  KEY `idx_fs_linked` (`linked_type`,`linked_id`),
  KEY `fk_fs_version` (`version_id`),
  CONSTRAINT `fk_fs_form` FOREIGN KEY (`form_id`) REFERENCES `forms` (`id`),
  CONSTRAINT `fk_fs_version` FOREIGN KEY (`version_id`) REFERENCES `form_versions` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `form_submissions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `form_submissions` WRITE;
/*!40000 ALTER TABLE `form_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `form_submissions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `form_versions`
--

DROP TABLE IF EXISTS `form_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `form_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `form_id` int(10) unsigned NOT NULL,
  `version` smallint(5) unsigned NOT NULL,
  `schema_json` longtext NOT NULL,
  `change_note` varchar(400) DEFAULT NULL,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_form_version` (`form_id`,`version`),
  KEY `idx_fv_form` (`form_id`),
  CONSTRAINT `fk_fv_form` FOREIGN KEY (`form_id`) REFERENCES `forms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `form_versions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `form_versions` WRITE;
/*!40000 ALTER TABLE `form_versions` DISABLE KEYS */;
INSERT INTO `form_versions` VALUES
(1,1,1,'[\n {\n  \"key\": \"h_period\",\n  \"label\": \"مشخصات دوره\",\n  \"type\": \"heading\",\n  \"section\": \"مشخصات دوره\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"period_from\",\n  \"label\": \"از تاریخ\",\n  \"type\": \"date\",\n  \"section\": \"مشخصات دوره\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"period_to\",\n  \"label\": \"تا تاریخ\",\n  \"type\": \"date\",\n  \"section\": \"مشخصات دوره\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"line\",\n  \"label\": \"لاین زیبایی\",\n  \"type\": \"text\",\n  \"section\": \"مشخصات دوره\",\n  \"width\": \"third\",\n  \"required\": true,\n  \"help\": \"لاین تخصصی موضوع قرارداد\"\n },\n {\n  \"key\": \"discipline_1\",\n  \"label\": \"پوشش آراسته و مناسب فعالیت های زیبایی-وضعیت مناسب میکاپ/ناخن/مو/مژه در سالن-روحیه شاد و مثبت\",\n  \"type\": \"score\",\n  \"section\": \"انضباط حرفه ای\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 6,\n  \"weight\": 6,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2\"\n },\n {\n  \"key\": \"discipline_2\",\n  \"label\": \"رعایت نظافت عمومی و شخصی در محل کار-(محیط کار/ ابزار کار)\",\n  \"type\": \"score\",\n  \"section\": \"انضباط حرفه ای\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 3,\n  \"weight\": 3,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی\"\n },\n {\n  \"key\": \"competence_1\",\n  \"label\": \"توانایی تولید ایده ارزشمند و نوآوری در کار (خلاقیت و نوآوری)\",\n  \"type\": \"score\",\n  \"section\": \"شایستگی\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 3,\n  \"weight\": 3,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی\"\n },\n {\n  \"key\": \"competence_2\",\n  \"label\": \"رضایت مشتری(مشاوره حرفه ای به مشتری-کیفیت بالای خدمات-کیفیت بالای برخورد با مشتری)\",\n  \"type\": \"score\",\n  \"section\": \"شایستگی\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 3,\n  \"weight\": 3,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی\"\n },\n {\n  \"key\": \"competence_3\",\n  \"label\": \"نحوه برخورد، معاشرت، همکاری و تعامل با کلیه همکاران / مدیر داخلی سالن\",\n  \"type\": \"score\",\n  \"section\": \"شایستگی\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 3,\n  \"weight\": 3,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی\"\n },\n {\n  \"key\": \"training_1\",\n  \"label\": \"فعالیت اثربخش در لاین آموزش (ارایه تقویم آموزشی-معرفی هنرجو-تولید محتوای آموزشی)\",\n  \"type\": \"score\",\n  \"section\": \"آموزش و فراگیری\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 9,\n  \"weight\": 9,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 3\"\n },\n {\n  \"key\": \"training_2\",\n  \"label\": \"حضور در دوره های آموزشی جهت ارتقای مهارت های تخصصی (خودآموزی)\",\n  \"type\": \"score\",\n  \"section\": \"آموزش و فراگیری\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 9,\n  \"weight\": 9,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 3\"\n },\n {\n  \"key\": \"marketing_1\",\n  \"label\": \"مشارکت در کمپین های باشگاه مشتریان سالن\",\n  \"type\": \"score\",\n  \"section\": \"بازاریابی و برندسازی و تولید محتوا\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 6,\n  \"weight\": 6,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2\"\n },\n {\n  \"key\": \"marketing_2\",\n  \"label\": \"اقدام به بازاریابی شخصی(هر نوع تبلیغات موثر و به روز)\",\n  \"type\": \"score\",\n  \"section\": \"بازاریابی و برندسازی و تولید محتوا\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 6,\n  \"weight\": 6,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2\"\n },\n {\n  \"key\": \"marketing_3\",\n  \"label\": \"تولید محتوا و اشتراک گذاری محتوا با سالن (خلاقانه / نوآورانه / اثربخش)\",\n  \"type\": \"score\",\n  \"section\": \"بازاریابی و برندسازی و تولید محتوا\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 6,\n  \"weight\": 6,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2\"\n },\n {\n  \"key\": \"marketing_4\",\n  \"label\": \"فعالیت اثربخش در شبکه های اجتماعی با هدف جذب مشتری جدید و ارایه گزارش بازاریابی ماهیانه\",\n  \"type\": \"score\",\n  \"section\": \"بازاریابی و برندسازی و تولید محتوا\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 6,\n  \"weight\": 6,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2\"\n },\n {\n  \"key\": \"performance_1\",\n  \"label\": \"تعداد مشتریان جدید (عملکرد در جذب و افزایش تعداد مشتریان جدید از طرف پرسنل)\",\n  \"type\": \"score\",\n  \"section\": \"عملکرد پرسنل و مدیریت مشتریان\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 9,\n  \"weight\": 9,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 3\"\n },\n {\n  \"key\": \"performance_2\",\n  \"label\": \"وفادارسازی مشتریان (افزایش بازگشت مشتریان / کاهش مشتریان از دست رفته)\",\n  \"type\": \"score\",\n  \"section\": \"عملکرد پرسنل و مدیریت مشتریان\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 6,\n  \"weight\": 6,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2\"\n },\n {\n  \"key\": \"performance_3\",\n  \"label\": \"عملکرد مبلغ فروش خدمات (پیشرفت در فروش)\",\n  \"type\": \"score\",\n  \"section\": \"عملکرد پرسنل و مدیریت مشتریان\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 6,\n  \"weight\": 6,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2\"\n },\n {\n  \"key\": \"performance_4\",\n  \"label\": \"عملکرد توزیع مشتریان در سالن (گزارشات بازاریابی پورسانت / گزارشات پرسنل)\",\n  \"type\": \"score\",\n  \"section\": \"عملکرد پرسنل و مدیریت مشتریان\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 9,\n  \"weight\": 9,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 3\"\n },\n {\n  \"key\": \"performance_5\",\n  \"label\": \"رتبه و جایگاه (سهم فروش خدمات از لاین)\",\n  \"type\": \"score\",\n  \"section\": \"عملکرد پرسنل و مدیریت مشتریان\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 6,\n  \"weight\": 6,\n  \"help\": \"۰ ضعیف · ۱ متوسط · ۲ خوب · ۳ عالی — ضریب 2\"\n },\n {\n  \"key\": \"special_management\",\n  \"label\": \"امتیاز ویژه از دیدگاه مدیریت (4 امتیاز ویژه)\",\n  \"type\": \"score\",\n  \"section\": \"امتیاز ویژه\",\n  \"width\": \"full\",\n  \"required\": false,\n  \"min\": 0,\n  \"max\": 4,\n  \"weight\": 4,\n  \"help\": \"حداکثر ۴ امتیاز به تشخیص مدیریت\"\n },\n {\n  \"key\": \"evaluator_internal\",\n  \"label\": \"نظر مدیر داخلی\",\n  \"type\": \"textarea\",\n  \"section\": \"جمع‌بندی\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"evaluator_salon\",\n  \"label\": \"نظر مدیر سالن\",\n  \"type\": \"textarea\",\n  \"section\": \"جمع‌بندی\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"notes\",\n  \"label\": \"توضیحات\",\n  \"type\": \"textarea\",\n  \"section\": \"جمع‌بندی\",\n  \"width\": \"full\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',1,NULL,'2026-09-21 09:58:08'),
(2,2,1,'[\n {\n  \"key\": \"h_p\",\n  \"label\": \"دوره گزارش\",\n  \"type\": \"heading\",\n  \"section\": \"دوره\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"line\",\n  \"label\": \"لاین\",\n  \"type\": \"text\",\n  \"section\": \"دوره\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"period_from\",\n  \"label\": \"از تاریخ\",\n  \"type\": \"date\",\n  \"section\": \"دوره\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"period_to\",\n  \"label\": \"تا تاریخ\",\n  \"type\": \"date\",\n  \"section\": \"دوره\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"total_period_now\",\n  \"label\": \"تعداد مشتریان دوره\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"total_period_prev\",\n  \"label\": \"تعداد مشتریان دوره — دوره قبل\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"new_customers_now\",\n  \"label\": \"تعداد مشتریان جدید (عملکرد در افزایش تعداد مشتریان جدید)\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"new_customers_prev\",\n  \"label\": \"تعداد مشتریان جدید (عملکرد در افزایش تعداد مشتریان جدید) — دوره قبل\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"lost_reduction_now\",\n  \"label\": \"کاهش تعداد مشتریان از دست رفته (عملکرد در کسب رضایت مشتریان)\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"lost_reduction_prev\",\n  \"label\": \"کاهش تعداد مشتریان از دست رفته (عملکرد در کسب رضایت مشتریان) — دوره قبل\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"loyalty_now\",\n  \"label\": \"وفادارسازی مشتریان (بازگشت مشتریان / متوسط فاصله بین مراجعه)\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"loyalty_prev\",\n  \"label\": \"وفادارسازی مشتریان (بازگشت مشتریان / متوسط فاصله بین مراجعه) — دوره قبل\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"sales_count_now\",\n  \"label\": \"عملکرد تعداد فروش خدمات (تعداد فروش)\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"sales_count_prev\",\n  \"label\": \"عملکرد تعداد فروش خدمات (تعداد فروش) — دوره قبل\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"sales_amount_now\",\n  \"label\": \"عملکرد رقم فروش خدمات (رقم فروش)\",\n  \"type\": \"money\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"sales_amount_prev\",\n  \"label\": \"عملکرد رقم فروش خدمات (رقم فروش) — دوره قبل\",\n  \"type\": \"money\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"distribution_now\",\n  \"label\": \"عملکرد توزیع مشتریان در سالن (گزارشات پورسانت / گزارشات پرسنل)\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"distribution_prev\",\n  \"label\": \"عملکرد توزیع مشتریان در سالن (گزارشات پورسانت / گزارشات پرسنل) — دوره قبل\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"marketing_credit_now\",\n  \"label\": \"عملکرد در بازاریابی (اعتبار مشتریان / آفرها / هدایا)\",\n  \"type\": \"money\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"marketing_credit_prev\",\n  \"label\": \"عملکرد در بازاریابی (اعتبار مشتریان / آفرها / هدایا) — دوره قبل\",\n  \"type\": \"money\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"share_rank_now\",\n  \"label\": \"رتبه و جایگاه (سهم فروش خدمات از کل)\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"share_rank_prev\",\n  \"label\": \"رتبه و جایگاه (سهم فروش خدمات از کل) — دوره قبل\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"total_to_date_now\",\n  \"label\": \"تعداد کل مشتریان (تا دوره گزارش)\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"help\": \"دوره جاری\"\n },\n {\n  \"key\": \"total_to_date_prev\",\n  \"label\": \"تعداد کل مشتریان (تا دوره گزارش) — دوره قبل\",\n  \"type\": \"number\",\n  \"section\": \"شاخص‌ها\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"دوره قبل؛ برای مقایسه\"\n },\n {\n  \"key\": \"sales_growth\",\n  \"label\": \"رشد رقم فروش\",\n  \"type\": \"computed\",\n  \"section\": \"تحلیل\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"formula\": \"(sales_amount_now - sales_amount_prev) / sales_amount_prev * 100\",\n  \"help\": \"درصد — خودکار\"\n },\n {\n  \"key\": \"credit_allocated\",\n  \"label\": \"اعتبار تخصیص داده شده از بابت فروش\",\n  \"type\": \"money\",\n  \"section\": \"تحلیل\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0\n },\n {\n  \"key\": \"manager_result\",\n  \"label\": \"نتیجه عملکرد از دیدگاه مدیر سالن\",\n  \"type\": \"textarea\",\n  \"section\": \"تحلیل\",\n  \"width\": \"full\",\n  \"required\": false\n },\n {\n  \"key\": \"diagnosis\",\n  \"label\": \"عارضه‌یابی / اقدام\",\n  \"type\": \"textarea\",\n  \"section\": \"تحلیل\",\n  \"width\": \"full\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08'),
(3,3,1,'[\n {\n  \"key\": \"h_c\",\n  \"label\": \"مشخصات مشتری\",\n  \"type\": \"heading\",\n  \"section\": \"مشتری\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"customer\",\n  \"label\": \"مشتری\",\n  \"type\": \"customer\",\n  \"section\": \"مشتری\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"line\",\n  \"label\": \"لاین خدمات مشتری\",\n  \"type\": \"text\",\n  \"section\": \"مشتری\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"acquisition\",\n  \"label\": \"نحوه آشنایی\",\n  \"type\": \"select\",\n  \"section\": \"مشتری\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"options\": [\n   \"معرفی پرسنل\",\n   \"اینستاگرام\",\n   \"وب‌سایت\",\n   \"مراجعه حضوری\",\n   \"معرفی مشتری\",\n   \"تبلیغات\",\n   \"سایر\"\n  ]\n },\n {\n  \"key\": \"h_j\",\n  \"label\": \"مرحله سفر مشتری\",\n  \"type\": \"heading\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"consult_done\",\n  \"label\": \"مشاوره انجام شده\",\n  \"type\": \"checkbox\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"consult_date\",\n  \"label\": \"تاریخ مشاوره\",\n  \"type\": \"date\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"booking_date\",\n  \"label\": \"تاریخ نوبت‌دهی مشتری\",\n  \"type\": \"date\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"purchase_date\",\n  \"label\": \"تاریخ خرید مشتری\",\n  \"type\": \"date\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"satisfaction_date\",\n  \"label\": \"تاریخ کسب رضایت مشتری\",\n  \"type\": \"date\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"next_purchase_date\",\n  \"label\": \"نوبت خرید بعدی\",\n  \"type\": \"date\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"referred_to_manager\",\n  \"label\": \"ارجاع به مدیر داخلی جهت لاین دیگر\",\n  \"type\": \"checkbox\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"referral_date\",\n  \"label\": \"تاریخ ارجاع\",\n  \"type\": \"date\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"notes\",\n  \"label\": \"توضیحات (در خصوص مشاوره / توزیع مشتری و ...)\",\n  \"type\": \"textarea\",\n  \"section\": \"سفر مشتری\",\n  \"width\": \"full\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08'),
(4,4,1,'[\n {\n  \"key\": \"h_c\",\n  \"label\": \"مشخصات مشتری\",\n  \"type\": \"heading\",\n  \"section\": \"مشتری\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"customer\",\n  \"label\": \"مشتری\",\n  \"type\": \"customer\",\n  \"section\": \"مشتری\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"line\",\n  \"label\": \"لاین خدمات مشتری\",\n  \"type\": \"text\",\n  \"section\": \"مشتری\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"acquisition\",\n  \"label\": \"نحوه آشنایی\",\n  \"type\": \"select\",\n  \"section\": \"مشتری\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"options\": [\n   \"معرفی پرسنل\",\n   \"اینستاگرام\",\n   \"وب‌سایت\",\n   \"مراجعه حضوری\",\n   \"معرفی مشتری\",\n   \"تبلیغات\",\n   \"سایر\"\n  ]\n },\n {\n  \"key\": \"h_o\",\n  \"label\": \"مراحل آفر در لحظه\",\n  \"type\": \"heading\",\n  \"section\": \"آفر\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"offer_line_1\",\n  \"label\": \"لاین پیشنهادی ۱\",\n  \"type\": \"text\",\n  \"section\": \"آفر\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"offer_line_2\",\n  \"label\": \"لاین پیشنهادی ۲\",\n  \"type\": \"text\",\n  \"section\": \"آفر\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"offer_line_3\",\n  \"label\": \"لاین پیشنهادی ۳\",\n  \"type\": \"text\",\n  \"section\": \"آفر\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"booking_date\",\n  \"label\": \"تاریخ رزرو وقت\",\n  \"type\": \"date\",\n  \"section\": \"آفر\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"purchase_date\",\n  \"label\": \"تاریخ خرید مشتری\",\n  \"type\": \"date\",\n  \"section\": \"آفر\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"next_purchase_date\",\n  \"label\": \"تاریخ نوبت خرید بعدی\",\n  \"type\": \"date\",\n  \"section\": \"آفر\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"converted\",\n  \"label\": \"آفر به خرید تبدیل شد\",\n  \"type\": \"checkbox\",\n  \"section\": \"نتیجه\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"notes\",\n  \"label\": \"توضیحات\",\n  \"type\": \"textarea\",\n  \"section\": \"نتیجه\",\n  \"width\": \"full\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08'),
(5,5,1,'[\n {\n  \"key\": \"h_m\",\n  \"label\": \"مشخصات جلسه\",\n  \"type\": \"heading\",\n  \"section\": \"مشخصات جلسه\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"meeting_title\",\n  \"label\": \"نام صورتجلسه\",\n  \"type\": \"text\",\n  \"section\": \"مشخصات جلسه\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"default\": \"بررسی و ارزیابی عملکرد پرسنل\"\n },\n {\n  \"key\": \"meeting_date\",\n  \"label\": \"تاریخ جلسه\",\n  \"type\": \"date\",\n  \"section\": \"مشخصات جلسه\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"eval_period\",\n  \"label\": \"دوره ارزیابی\",\n  \"type\": \"text\",\n  \"section\": \"مشخصات جلسه\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"help\": \"مثال: تیر تا شهریور ۱۴۰۴\"\n },\n {\n  \"key\": \"linked_evaluation\",\n  \"label\": \"شناسه فرم ارزیابی مرتبط\",\n  \"type\": \"text\",\n  \"section\": \"مشخصات جلسه\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"help\": \"به‌صورت خودکار از فرم ارزیابی پر می‌شود\"\n },\n {\n  \"key\": \"h_att\",\n  \"label\": \"حاضرین جلسه\",\n  \"type\": \"heading\",\n  \"section\": \"حاضرین\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"party_first\",\n  \"label\": \"طرف اول قرارداد\",\n  \"type\": \"text\",\n  \"section\": \"حاضرین\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"default\": \"خانم مریم روشن\"\n },\n {\n  \"key\": \"party_second\",\n  \"label\": \"طرف دوم قرارداد\",\n  \"type\": \"staff\",\n  \"section\": \"حاضرین\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"marketing_manager\",\n  \"label\": \"مدیر بازاریابی و برندسازی\",\n  \"type\": \"text\",\n  \"section\": \"حاضرین\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"internal_manager\",\n  \"label\": \"مدیر داخلی سالن\",\n  \"type\": \"text\",\n  \"section\": \"حاضرین\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"h_a\",\n  \"label\": \"الف) شرح جلسه\",\n  \"type\": \"heading\",\n  \"section\": \"شرح جلسه\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"description\",\n  \"label\": \"شرح\",\n  \"type\": \"textarea\",\n  \"section\": \"شرح جلسه\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"strengths\",\n  \"label\": \"نقاط قوت\",\n  \"type\": \"textarea\",\n  \"section\": \"شرح جلسه\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"help\": \"کلیه راهکارها و راه‌حل‌ها آموزش داده شد\"\n },\n {\n  \"key\": \"weaknesses\",\n  \"label\": \"نقاط ضعف\",\n  \"type\": \"textarea\",\n  \"section\": \"شرح جلسه\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"help\": \"کلیه راهکارها و راه‌حل‌ها آموزش داده شد\"\n },\n {\n  \"key\": \"diagnosis_analysis\",\n  \"label\": \"تحلیل عارضه‌یابی / مطالعه موردی\",\n  \"type\": \"textarea\",\n  \"section\": \"شرح جلسه\",\n  \"width\": \"full\",\n  \"required\": false\n },\n {\n  \"key\": \"h_b\",\n  \"label\": \"ب) تصمیمات جلسه و تعهدات\",\n  \"type\": \"heading\",\n  \"section\": \"تصمیمات\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"eval_score\",\n  \"label\": \"امتیاز ارزیابی\",\n  \"type\": \"number\",\n  \"section\": \"تصمیمات\",\n  \"width\": \"third\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 100,\n  \"help\": \"از فرم ارزیابی منتقل می‌شود\"\n },\n {\n  \"key\": \"eval_outcome\",\n  \"label\": \"نتیجه عملکرد\",\n  \"type\": \"select\",\n  \"section\": \"تصمیمات\",\n  \"width\": \"third\",\n  \"required\": true,\n  \"options\": [\n   \"بسیار اثربخش\",\n   \"اثربخش\",\n   \"مطلوب\",\n   \"نیاز به عارضه‌یابی\",\n   \"نامطلوب\"\n  ]\n },\n {\n  \"key\": \"staff_rank\",\n  \"label\": \"رتبه پرسنل\",\n  \"type\": \"select\",\n  \"section\": \"تصمیمات\",\n  \"width\": \"third\",\n  \"required\": true,\n  \"options\": [\n   \"ممتاز\",\n   \"عالی\",\n   \"خوب\",\n   \"متوسط\",\n   \"ضعیف\"\n  ]\n },\n {\n  \"key\": \"actions\",\n  \"label\": \"اقدامات مطابق قرارداد\",\n  \"type\": \"textarea\",\n  \"section\": \"تصمیمات\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"help\": \"مطابق آیین‌نامه پیوست قرارداد\"\n },\n {\n  \"key\": \"actions_detail\",\n  \"label\": \"تشریح اقدامات\",\n  \"type\": \"textarea\",\n  \"section\": \"تصمیمات\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"decisions\",\n  \"label\": \"تصمیمات\",\n  \"type\": \"textarea\",\n  \"section\": \"تصمیمات\",\n  \"width\": \"full\",\n  \"required\": false\n },\n {\n  \"key\": \"notifications\",\n  \"label\": \"ابلاغیات\",\n  \"type\": \"textarea\",\n  \"section\": \"تصمیمات\",\n  \"width\": \"full\",\n  \"required\": false\n },\n {\n  \"key\": \"h_s\",\n  \"label\": \"امضاها\",\n  \"type\": \"heading\",\n  \"section\": \"امضا\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"sign_salon_manager\",\n  \"label\": \"امضا مدیر سالن\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"sign_internal_manager\",\n  \"label\": \"امضا مدیر داخلی\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"sign_staff\",\n  \"label\": \"امضا پرسنل\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"third\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08'),
(6,6,1,'[\n {\n  \"key\": \"h_p2\",\n  \"label\": \"ماده ۲ — مشخصات طرف دوم قرارداد\",\n  \"type\": \"heading\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"staff_member\",\n  \"label\": \"پرسنل (طرف دوم)\",\n  \"type\": \"staff\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"first_name\",\n  \"label\": \"نام\",\n  \"type\": \"text\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"last_name\",\n  \"label\": \"نام خانوادگی\",\n  \"type\": \"text\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"father_name\",\n  \"label\": \"نام پدر\",\n  \"type\": \"text\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"national_id\",\n  \"label\": \"شماره ملی\",\n  \"type\": \"text\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"id_number\",\n  \"label\": \"شماره شناسنامه\",\n  \"type\": \"text\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"birth_date\",\n  \"label\": \"تاریخ تولد\",\n  \"type\": \"date\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"phone\",\n  \"label\": \"شماره تماس\",\n  \"type\": \"text\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"address\",\n  \"label\": \"نشانی\",\n  \"type\": \"textarea\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"h_p3\",\n  \"label\": \"ماده ۳ — موضوع قرارداد\",\n  \"type\": \"heading\",\n  \"section\": \"موضوع و مدت\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"beauty_line\",\n  \"label\": \"حوزه (لاین زیبایی)\",\n  \"type\": \"text\",\n  \"section\": \"موضوع و مدت\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"help\": \"مشارکت در منافع حاصل از یک عدد صندلی در این لاین\"\n },\n {\n  \"key\": \"h_p4\",\n  \"label\": \"ماده ۴ — مدت قرارداد\",\n  \"type\": \"heading\",\n  \"section\": \"موضوع و مدت\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"contract_date\",\n  \"label\": \"تاریخ تنظیم قرارداد\",\n  \"type\": \"date\",\n  \"section\": \"موضوع و مدت\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"expiry_date\",\n  \"label\": \"تاریخ انقضا\",\n  \"type\": \"date\",\n  \"section\": \"موضوع و مدت\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"help\": \"پیش‌فرض: پانزدهم اسفند سال بعد — تمدید خودکار یک‌ساله مگر با اظهارنامه ۲۰ تا ۲۹ دی\"\n },\n {\n  \"key\": \"h_p6\",\n  \"label\": \"ماده ۶ — سهم طرفین\",\n  \"type\": \"heading\",\n  \"section\": \"سهم و مالیات\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"share_first\",\n  \"label\": \"سهم طرف اول (درصد)\",\n  \"type\": \"percent\",\n  \"section\": \"سهم و مالیات\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 100\n },\n {\n  \"key\": \"share_second\",\n  \"label\": \"سهم طرف دوم (درصد)\",\n  \"type\": \"percent\",\n  \"section\": \"سهم و مالیات\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 100\n },\n {\n  \"key\": \"share_check\",\n  \"label\": \"مجموع سهم طرفین\",\n  \"type\": \"computed\",\n  \"section\": \"سهم و مالیات\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"formula\": \"share_first + share_second\",\n  \"help\": \"باید دقیقاً ۱۰۰ باشد\"\n },\n {\n  \"key\": \"h_p7\",\n  \"label\": \"ماده ۷ — تقسیم منافع\",\n  \"type\": \"heading\",\n  \"section\": \"سهم و مالیات\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"settlement_day\",\n  \"label\": \"تاریخ تسویه ماهانه\",\n  \"type\": \"text\",\n  \"section\": \"سهم و مالیات\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"help\": \"روز/روزهای ماه بعد که تسویه انجام می‌شود\"\n },\n {\n  \"key\": \"h_p8\",\n  \"label\": \"ماده ۸ — سایر شروط\",\n  \"type\": \"heading\",\n  \"section\": \"شروط\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"tax_share_of_income\",\n  \"label\": \"قدرالسهم مالیات — درصد از حق‌السهم طرف دوم\",\n  \"type\": \"percent\",\n  \"section\": \"شروط\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"max\": 100\n },\n {\n  \"key\": \"tax_share_of_fund\",\n  \"label\": \"یا درصد از مبلغ کل صندوق طرف دوم\",\n  \"type\": \"percent\",\n  \"section\": \"شروط\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"max\": 100\n },\n {\n  \"key\": \"promissory_count\",\n  \"label\": \"تعداد فقره سفته\",\n  \"type\": \"number\",\n  \"section\": \"شروط\",\n  \"width\": \"third\",\n  \"required\": true,\n  \"min\": 0\n },\n {\n  \"key\": \"promissory_numbers\",\n  \"label\": \"شماره سفته‌ها\",\n  \"type\": \"textarea\",\n  \"section\": \"شروط\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"promissory_amount\",\n  \"label\": \"مبلغ سفته (تومان)\",\n  \"type\": \"money\",\n  \"section\": \"شروط\",\n  \"width\": \"third\",\n  \"required\": true,\n  \"min\": 0\n },\n {\n  \"key\": \"h_ack\",\n  \"label\": \"اقرار و امضا\",\n  \"type\": \"heading\",\n  \"section\": \"امضا\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"regulation_ack\",\n  \"label\": \"آیین‌نامه پیوست مطالعه و پذیرفته شد\",\n  \"type\": \"checkbox\",\n  \"section\": \"امضا\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"help\": \"آیین‌نامه جزء لاینفک قرارداد است — ماده ۱ و ماده ۵۰\"\n },\n {\n  \"key\": \"sign_first\",\n  \"label\": \"امضا طرف اول\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"sign_second\",\n  \"label\": \"امضا طرف دوم\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"half\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08'),
(7,7,1,'[\n {\n  \"key\": \"parent_contract\",\n  \"label\": \"قرارداد اصلی\",\n  \"type\": \"text\",\n  \"section\": \"مرجع\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"help\": \"شماره یا شناسه قرارداد مشارکت مربوطه\"\n },\n {\n  \"key\": \"staff_member\",\n  \"label\": \"پرسنل (طرف دوم)\",\n  \"type\": \"staff\",\n  \"section\": \"مرجع\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"addendum_date\",\n  \"label\": \"تاریخ الحاقیه\",\n  \"type\": \"date\",\n  \"section\": \"مرجع\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"effective_from\",\n  \"label\": \"تاریخ اجرا\",\n  \"type\": \"date\",\n  \"section\": \"مرجع\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"subject\",\n  \"label\": \"موضوع الحاقیه\",\n  \"type\": \"text\",\n  \"section\": \"مفاد\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"changed_articles\",\n  \"label\": \"مواد تغییریافته قرارداد\",\n  \"type\": \"textarea\",\n  \"section\": \"مفاد\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"help\": \"شماره ماده و متن جایگزین\"\n },\n {\n  \"key\": \"new_share_second\",\n  \"label\": \"سهم جدید طرف دوم (درصد)\",\n  \"type\": \"percent\",\n  \"section\": \"مفاد\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"max\": 100,\n  \"help\": \"در صورت تغییر درصد مشارکت\"\n },\n {\n  \"key\": \"reason\",\n  \"label\": \"علت / مستند\",\n  \"type\": \"textarea\",\n  \"section\": \"مفاد\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"help\": \"مثلاً نتیجه ارزیابی دوره و رتبه کسب‌شده\"\n },\n {\n  \"key\": \"sign_first\",\n  \"label\": \"امضا طرف اول\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"sign_second\",\n  \"label\": \"امضا طرف دوم\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"half\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08'),
(8,8,1,'[\n {\n  \"key\": \"staff_member\",\n  \"label\": \"پرسنل\",\n  \"type\": \"staff\",\n  \"section\": \"ابلاغ\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"version_label\",\n  \"label\": \"نسخه آیین‌نامه\",\n  \"type\": \"text\",\n  \"section\": \"ابلاغ\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"default\": \"آذر ۱۴۰۴\"\n },\n {\n  \"key\": \"ack_date\",\n  \"label\": \"تاریخ مطالعه و ابلاغ\",\n  \"type\": \"date\",\n  \"section\": \"ابلاغ\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"h_key\",\n  \"label\": \"مواد کلیدی مورد تأیید\",\n  \"type\": \"heading\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"ack_hours\",\n  \"label\": \"ماده ۴ و ۶ — ساعت فعالیت و اطلاع‌رسانی غیبت\",\n  \"type\": \"checkbox\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"ack_booking\",\n  \"label\": \"ماده ۱۲ و ۱۳ — هماهنگی نوبت فقط از طریق مدیر داخلی\",\n  \"type\": \"checkbox\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"ack_offsite\",\n  \"label\": \"ماده ۱۴ — ممنوعیت ارائه خدمات خارج از سالن\",\n  \"type\": \"checkbox\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"ack_home_visit\",\n  \"label\": \"ماده ۳۵ — ممنوعیت مراجعه به منزل مشتری\",\n  \"type\": \"checkbox\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"ack_confidentiality\",\n  \"label\": \"ماده ۳۶ — حفظ اسرار کاری تا دو سال پس از انحلال\",\n  \"type\": \"checkbox\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"ack_noncompete\",\n  \"label\": \"ماده ۳۷ — منع رقابت در مناطق تعیین‌شده\",\n  \"type\": \"checkbox\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"ack_evaluation\",\n  \"label\": \"ماده ۳۸ و ۳۹ — ارزیابی دوره‌ای، پاداش، جریمه و حق فسخ\",\n  \"type\": \"checkbox\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"ack_full\",\n  \"label\": \"کل آیین‌نامه مطالعه شد و مفاد آن پذیرفته است\",\n  \"type\": \"checkbox\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\",\n  \"required\": true,\n  \"help\": \"ماده ۵۰ — آیین‌نامه جزء لاینفک قرارداد است\"\n },\n {\n  \"key\": \"notes\",\n  \"label\": \"توضیحات\",\n  \"type\": \"textarea\",\n  \"section\": \"تأیید مواد\",\n  \"width\": \"full\",\n  \"required\": false\n },\n {\n  \"key\": \"sign_staff\",\n  \"label\": \"امضا پرسنل\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"half\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08'),
(9,9,1,'[\n {\n  \"key\": \"staff_member\",\n  \"label\": \"پرسنل (طرف دوم)\",\n  \"type\": \"staff\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"national_id\",\n  \"label\": \"شماره ملی\",\n  \"type\": \"text\",\n  \"section\": \"طرف دوم\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"beauty_line\",\n  \"label\": \"حوزه (لاین زیبایی)\",\n  \"type\": \"text\",\n  \"section\": \"موضوع\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"chair_code\",\n  \"label\": \"کد صندلی / فضا\",\n  \"type\": \"text\",\n  \"section\": \"موضوع\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"contract_date\",\n  \"label\": \"تاریخ تنظیم\",\n  \"type\": \"date\",\n  \"section\": \"مدت\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"expiry_date\",\n  \"label\": \"تاریخ انقضا\",\n  \"type\": \"date\",\n  \"section\": \"مدت\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"rent_amount\",\n  \"label\": \"مبلغ اجاره ماهانه (تومان)\",\n  \"type\": \"money\",\n  \"section\": \"مالی\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0\n },\n {\n  \"key\": \"payment_day\",\n  \"label\": \"روز پرداخت هر ماه\",\n  \"type\": \"number\",\n  \"section\": \"مالی\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 1,\n  \"max\": 31\n },\n {\n  \"key\": \"deposit\",\n  \"label\": \"مبلغ ودیعه (تومان)\",\n  \"type\": \"money\",\n  \"section\": \"مالی\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0\n },\n {\n  \"key\": \"promissory_amount\",\n  \"label\": \"مبلغ سفته تضمین (تومان)\",\n  \"type\": \"money\",\n  \"section\": \"مالی\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0\n },\n {\n  \"key\": \"regulation_ack\",\n  \"label\": \"آیین‌نامه پیوست مطالعه و پذیرفته شد\",\n  \"type\": \"checkbox\",\n  \"section\": \"امضا\",\n  \"width\": \"full\",\n  \"required\": true\n },\n {\n  \"key\": \"sign_first\",\n  \"label\": \"امضا طرف اول\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"sign_second\",\n  \"label\": \"امضا طرف دوم\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"half\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08'),
(10,10,1,'[\n {\n  \"key\": \"staff_member\",\n  \"label\": \"پرسنل\",\n  \"type\": \"staff\",\n  \"section\": \"دوره\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"period_from\",\n  \"label\": \"از تاریخ\",\n  \"type\": \"date\",\n  \"section\": \"دوره\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"period_to\",\n  \"label\": \"تا تاریخ\",\n  \"type\": \"date\",\n  \"section\": \"دوره\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"settlement_date\",\n  \"label\": \"تاریخ تسویه\",\n  \"type\": \"date\",\n  \"section\": \"دوره\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"h_in\",\n  \"label\": \"کارکرد دوره\",\n  \"type\": \"heading\",\n  \"section\": \"کارکرد\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"gross_turnover\",\n  \"label\": \"مبلغ کل صندوق (کارکرد ناخالص)\",\n  \"type\": \"money\",\n  \"section\": \"کارکرد\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0\n },\n {\n  \"key\": \"share_percent\",\n  \"label\": \"درصد سهم طرف دوم\",\n  \"type\": \"percent\",\n  \"section\": \"کارکرد\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 100\n },\n {\n  \"key\": \"share_amount\",\n  \"label\": \"سهم مشارکت طرف دوم\",\n  \"type\": \"computed\",\n  \"section\": \"کارکرد\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"formula\": \"gross_turnover * share_percent / 100\",\n  \"help\": \"خودکار\"\n },\n {\n  \"key\": \"h_ded\",\n  \"label\": \"کسورات\",\n  \"type\": \"heading\",\n  \"section\": \"کسورات\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"tax_amount\",\n  \"label\": \"قدرالسهم مالیات\",\n  \"type\": \"money\",\n  \"section\": \"کسورات\",\n  \"width\": \"third\",\n  \"required\": false,\n  \"min\": 0\n },\n {\n  \"key\": \"marketing_cost\",\n  \"label\": \"سهم هزینه بازاریابی و کمپین\",\n  \"type\": \"money\",\n  \"section\": \"کسورات\",\n  \"width\": \"third\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"ماده ۴۸ آیین‌نامه — به تناسب قدرالسهم\"\n },\n {\n  \"key\": \"materials_cost\",\n  \"label\": \"مواد مصرفی ویژه\",\n  \"type\": \"money\",\n  \"section\": \"کسورات\",\n  \"width\": \"third\",\n  \"required\": false,\n  \"min\": 0\n },\n {\n  \"key\": \"penalty_amount\",\n  \"label\": \"وجه التزام / جریمه\",\n  \"type\": \"money\",\n  \"section\": \"کسورات\",\n  \"width\": \"third\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"مطابق رتبه ارزیابی یا تخلف آیین‌نامه\"\n },\n {\n  \"key\": \"penalty_reason\",\n  \"label\": \"علت جریمه\",\n  \"type\": \"text\",\n  \"section\": \"کسورات\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"advance_paid\",\n  \"label\": \"پیش‌پرداخت‌های انجام‌شده\",\n  \"type\": \"money\",\n  \"section\": \"کسورات\",\n  \"width\": \"third\",\n  \"required\": false,\n  \"min\": 0\n },\n {\n  \"key\": \"h_bon\",\n  \"label\": \"اضافات\",\n  \"type\": \"heading\",\n  \"section\": \"اضافات\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"bonus_amount\",\n  \"label\": \"پاداش\",\n  \"type\": \"money\",\n  \"section\": \"اضافات\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"help\": \"مطابق رتبه ارزیابی دوره\"\n },\n {\n  \"key\": \"bonus_reason\",\n  \"label\": \"علت پاداش\",\n  \"type\": \"text\",\n  \"section\": \"اضافات\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"h_net\",\n  \"label\": \"مبلغ نهایی\",\n  \"type\": \"heading\",\n  \"section\": \"نتیجه\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"total_deductions\",\n  \"label\": \"جمع کسورات\",\n  \"type\": \"computed\",\n  \"section\": \"نتیجه\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"formula\": \"tax_amount + marketing_cost + materials_cost + penalty_amount + advance_paid\"\n },\n {\n  \"key\": \"net_payable\",\n  \"label\": \"مبلغ قابل پرداخت\",\n  \"type\": \"computed\",\n  \"section\": \"نتیجه\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"formula\": \"gross_turnover * share_percent / 100 - tax_amount - marketing_cost - materials_cost - penalty_amount - advance_paid + bonus_amount\",\n  \"help\": \"سهم مشارکت منهای کسورات به‌علاوه پاداش\"\n },\n {\n  \"key\": \"payment_method\",\n  \"label\": \"روش پرداخت\",\n  \"type\": \"select\",\n  \"section\": \"نتیجه\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"options\": [\n   \"کارت به کارت\",\n   \"واریز بانکی\",\n   \"نقدی\",\n   \"چک\"\n  ]\n },\n {\n  \"key\": \"payment_ref\",\n  \"label\": \"شماره پیگیری\",\n  \"type\": \"text\",\n  \"section\": \"نتیجه\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"notes\",\n  \"label\": \"توضیحات\",\n  \"type\": \"textarea\",\n  \"section\": \"نتیجه\",\n  \"width\": \"full\",\n  \"required\": false\n },\n {\n  \"key\": \"sign_first\",\n  \"label\": \"امضا طرف اول\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"sign_second\",\n  \"label\": \"امضا طرف دوم (تأیید تسویه)\",\n  \"type\": \"signature\",\n  \"section\": \"امضا\",\n  \"width\": \"half\",\n  \"required\": false\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08'),
(11,11,1,'[\n {\n  \"key\": \"first_name\",\n  \"label\": \"نام\",\n  \"type\": \"text\",\n  \"section\": \"مشخصات فردی\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"last_name\",\n  \"label\": \"نام خانوادگی\",\n  \"type\": \"text\",\n  \"section\": \"مشخصات فردی\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"father_name\",\n  \"label\": \"نام پدر\",\n  \"type\": \"text\",\n  \"section\": \"مشخصات فردی\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"national_id\",\n  \"label\": \"شماره ملی\",\n  \"type\": \"text\",\n  \"section\": \"مشخصات فردی\",\n  \"width\": \"third\",\n  \"required\": true\n },\n {\n  \"key\": \"birth_date\",\n  \"label\": \"تاریخ تولد\",\n  \"type\": \"date\",\n  \"section\": \"مشخصات فردی\",\n  \"width\": \"third\",\n  \"required\": false\n },\n {\n  \"key\": \"marital_status\",\n  \"label\": \"وضعیت تأهل\",\n  \"type\": \"select\",\n  \"section\": \"مشخصات فردی\",\n  \"width\": \"third\",\n  \"required\": false,\n  \"options\": [\n   \"مجرد\",\n   \"متأهل\"\n  ]\n },\n {\n  \"key\": \"mobile\",\n  \"label\": \"شماره تماس\",\n  \"type\": \"text\",\n  \"section\": \"مشخصات فردی\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"address\",\n  \"label\": \"نشانی\",\n  \"type\": \"textarea\",\n  \"section\": \"مشخصات فردی\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"h_prof\",\n  \"label\": \"اطلاعات حرفه‌ای\",\n  \"type\": \"heading\",\n  \"section\": \"حرفه\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"beauty_line\",\n  \"label\": \"لاین تخصصی درخواستی\",\n  \"type\": \"text\",\n  \"section\": \"حرفه\",\n  \"width\": \"half\",\n  \"required\": true\n },\n {\n  \"key\": \"experience_years\",\n  \"label\": \"سابقه کار (سال)\",\n  \"type\": \"number\",\n  \"section\": \"حرفه\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"min\": 0,\n  \"max\": 60\n },\n {\n  \"key\": \"previous_salons\",\n  \"label\": \"سوابق کاری (نام سالن و مدت)\",\n  \"type\": \"textarea\",\n  \"section\": \"حرفه\",\n  \"width\": \"full\",\n  \"required\": false\n },\n {\n  \"key\": \"certificates\",\n  \"label\": \"مدارک و گواهی‌نامه‌ها\",\n  \"type\": \"textarea\",\n  \"section\": \"حرفه\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"skills\",\n  \"label\": \"مهارت‌های تخصصی\",\n  \"type\": \"textarea\",\n  \"section\": \"حرفه\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"has_assistant\",\n  \"label\": \"دستیار دارد\",\n  \"type\": \"checkbox\",\n  \"section\": \"حرفه\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"help\": \"مسئولیت دستیار بر عهده طرف دوم است — ماده ۹ و ۱۰ آیین‌نامه\"\n },\n {\n  \"key\": \"instagram\",\n  \"label\": \"صفحه اینستاگرام کاری\",\n  \"type\": \"text\",\n  \"section\": \"حرفه\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"customer_base\",\n  \"label\": \"تعداد تقریبی مشتریان فعلی\",\n  \"type\": \"number\",\n  \"section\": \"حرفه\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0\n },\n {\n  \"key\": \"h_terms\",\n  \"label\": \"شرایط همکاری\",\n  \"type\": \"heading\",\n  \"section\": \"شرایط\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"cooperation_type\",\n  \"label\": \"نوع همکاری درخواستی\",\n  \"type\": \"select\",\n  \"section\": \"شرایط\",\n  \"width\": \"half\",\n  \"required\": true,\n  \"options\": [\n   \"مشارکت در منافع صندلی\",\n   \"اجاره صندلی\"\n  ]\n },\n {\n  \"key\": \"expected_share\",\n  \"label\": \"درصد سهم مورد انتظار\",\n  \"type\": \"percent\",\n  \"section\": \"شرایط\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"min\": 0,\n  \"max\": 100\n },\n {\n  \"key\": \"available_days\",\n  \"label\": \"روزهای حضور\",\n  \"type\": \"checklist\",\n  \"section\": \"شرایط\",\n  \"width\": \"full\",\n  \"required\": false,\n  \"options\": [\n   \"شنبه\",\n   \"یکشنبه\",\n   \"دوشنبه\",\n   \"سه‌شنبه\",\n   \"چهارشنبه\",\n   \"پنجشنبه\",\n   \"جمعه\"\n  ]\n },\n {\n  \"key\": \"start_date\",\n  \"label\": \"تاریخ آمادگی شروع\",\n  \"type\": \"date\",\n  \"section\": \"شرایط\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"resume_file\",\n  \"label\": \"رزومه / نمونه کار\",\n  \"type\": \"file\",\n  \"section\": \"شرایط\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"h_rev\",\n  \"label\": \"بررسی مدیریت\",\n  \"type\": \"heading\",\n  \"section\": \"بررسی\",\n  \"width\": \"full\"\n },\n {\n  \"key\": \"interview_date\",\n  \"label\": \"تاریخ مصاحبه\",\n  \"type\": \"date\",\n  \"section\": \"بررسی\",\n  \"width\": \"half\",\n  \"required\": false\n },\n {\n  \"key\": \"interview_result\",\n  \"label\": \"نتیجه مصاحبه\",\n  \"type\": \"textarea\",\n  \"section\": \"بررسی\",\n  \"width\": \"full\",\n  \"required\": false\n },\n {\n  \"key\": \"decision\",\n  \"label\": \"تصمیم\",\n  \"type\": \"select\",\n  \"section\": \"بررسی\",\n  \"width\": \"half\",\n  \"required\": false,\n  \"options\": [\n   \"تأیید و انعقاد قرارداد\",\n   \"رد درخواست\",\n   \"نیازمند بررسی بیشتر\"\n  ]\n }\n]','برگرفته از سند اصلی مجموعه',0,NULL,'2026-09-21 09:58:08');
/*!40000 ALTER TABLE `form_versions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `form_workflow_transitions`
--

DROP TABLE IF EXISTS `form_workflow_transitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `form_workflow_transitions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `form_id` int(10) unsigned DEFAULT NULL,
  `from_status` varchar(20) NOT NULL,
  `to_status` varchar(20) NOT NULL,
  `action_label` varchar(60) NOT NULL,
  `permission` varchar(60) DEFAULT NULL,
  `requires_comment` tinyint(1) NOT NULL DEFAULT 0,
  `owner_allowed` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` smallint(6) NOT NULL DEFAULT 100,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transition` (`form_id`,`from_status`,`to_status`),
  KEY `idx_fwt_from` (`from_status`,`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `form_workflow_transitions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `form_workflow_transitions` WRITE;
/*!40000 ALTER TABLE `form_workflow_transitions` DISABLE KEYS */;
INSERT INTO `form_workflow_transitions` VALUES
(1,NULL,'DRAFT','IN_PROGRESS','شروع تکمیل',NULL,0,1,10,1),
(2,NULL,'DRAFT','SUBMITTED','ارسال برای بررسی',NULL,0,1,20,1),
(3,NULL,'IN_PROGRESS','SUBMITTED','ارسال برای بررسی',NULL,0,1,20,1),
(4,NULL,'SUBMITTED','UNDER_REVIEW','شروع بررسی','forms.approve',0,0,30,1),
(5,NULL,'SUBMITTED','NEEDS_REVISION','نیازمند اصلاح','forms.approve',1,0,40,1),
(6,NULL,'UNDER_REVIEW','APPROVED','تأیید نهایی','forms.approve',0,0,50,1),
(7,NULL,'UNDER_REVIEW','REJECTED','رد فرم','forms.approve',1,0,60,1),
(8,NULL,'UNDER_REVIEW','NEEDS_REVISION','نیازمند اصلاح','forms.approve',1,0,70,1),
(9,NULL,'NEEDS_REVISION','DRAFT','بازگشت به پیش‌نویس',NULL,0,1,80,1),
(10,NULL,'REJECTED','DRAFT','بازگشایی','forms.approve',1,0,85,1),
(11,NULL,'APPROVED','ARCHIVED','بایگانی','forms.approve',0,0,90,1);
/*!40000 ALTER TABLE `form_workflow_transitions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `forms`
--

DROP TABLE IF EXISTS `forms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forms` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(60) NOT NULL,
  `title` varchar(160) NOT NULL,
  `description` varchar(600) DEFAULT NULL,
  `category` enum('EVALUATION','CONTRACT','HR','FINANCE','OPERATIONS','OTHER') NOT NULL DEFAULT 'OTHER',
  `subject_type` enum('STAFF','CUSTOMER','BRANCH','NONE') NOT NULL DEFAULT 'STAFF',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `allow_multiple` tinyint(1) NOT NULL DEFAULT 1,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 1,
  `fill_permission` varchar(60) DEFAULT NULL,
  `icon` varchar(40) DEFAULT NULL,
  `sort_order` smallint(6) NOT NULL DEFAULT 100,
  `current_version` smallint(5) unsigned NOT NULL DEFAULT 1,
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_forms_code` (`code`),
  KEY `idx_forms_category` (`category`,`is_active`),
  KEY `idx_forms_active` (`is_active`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `forms`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `forms` WRITE;
/*!40000 ALTER TABLE `forms` DISABLE KEYS */;
INSERT INTO `forms` VALUES
(1,'staff_performance_evaluation','فرم ارزیابی عملکرد پرسنل','نسخه ۶ (۱۴۰۴) — ۱۷ شاخص وزنی با مقیاس ۰ تا ۳؛ مجموع ۱۰۰ امتیاز. نتیجه به جدول امتیازبندی و رتبه‌بندی منتقل می‌شود.','EVALUATION','STAFF',1,1,1,NULL,'bi-clipboard-data',20,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(2,'customer_management_table','جدول مدیریت مشتریان','گزارش دوره‌ای پرسنل با مقایسه دوره جاری و دوره قبل؛ ورودی نخست زنجیره ارزیابی.','EVALUATION','STAFF',1,1,1,NULL,'bi-people',10,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(3,'customer_journey_report','گزارش سفر مشتریان پرسنل','ثبت مرحله‌به‌مرحله سفر هر مشتری: مشاوره، نوبت‌دهی، خرید، رضایت، نوبت بعدی و ارجاع بین لاین‌ها.','EVALUATION','STAFF',1,1,0,NULL,'bi-signpost-split',15,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(4,'instant_offer_form','فرم آفر در لحظه','ثبت آفر لحظه‌ای پرسنل به مشتری حاضر در سالن و پیگیری تبدیل آن به خرید.','OPERATIONS','STAFF',1,1,0,NULL,'bi-lightning-charge',30,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(5,'evaluation_meeting_minutes','صورتجلسه ارزیابی عملکرد پرسنل','جمع‌بندی جلسه ارزیابی، عارضه‌یابی، تصمیمات و ابلاغیات؛ حلقه پایانی زنجیره ارزیابی.','EVALUATION','STAFF',1,1,1,NULL,'bi-file-earmark-text',50,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(6,'chair_partnership_contract','قرارداد مشارکت در منافع صندلی','قرارداد اصلی همکاری (آذر ۱۴۰۴)؛ هسته بسته قراردادی به همراه الحاقیه و آیین‌نامه.','CONTRACT','STAFF',1,0,1,NULL,'bi-file-earmark-ruled',60,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(7,'contract_addendum','الحاقیه قرارداد','تغییر یا تکمیل مفاد قرارداد اصلی؛ همیشه به یک قرارداد متصل است.','CONTRACT','STAFF',1,1,1,NULL,'bi-file-earmark-plus',70,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(8,'salon_regulations','آیین‌نامه داخلی سالن','ابلاغ و تأیید آیین‌نامه داخلی (آذر ۱۴۰۴)؛ جزء لاینفک هر قرارداد است.','CONTRACT','STAFF',1,1,1,NULL,'bi-journal-check',80,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(9,'rental_contract','قرارداد اجاره','اجاره صندلی یا فضا با مبلغ ثابت ماهانه؛ مشمول همان آیین‌نامه داخلی.','CONTRACT','STAFF',1,0,1,NULL,'bi-building',90,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(10,'settlement_form','فرم تسویه حساب','تسویه دوره‌ای یا پایان همکاری؛ مبلغ نهایی به‌صورت خودکار از کارکرد، کسورات و پاداش محاسبه می‌شود.','FINANCE','STAFF',1,1,1,NULL,'bi-cash-stack',100,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(11,'job_application','فرم درخواست همکاری','نقطه ورود استخدام؛ در صورت تأیید به پرونده پرسنل و قرارداد تبدیل می‌شود.','HR','NONE',1,1,1,NULL,'bi-person-plus',110,1,NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL);
/*!40000 ALTER TABLE `forms` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `gallery_items`
--

DROP TABLE IF EXISTS `gallery_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `gallery_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `service_id` int(10) unsigned DEFAULT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `category` varchar(80) DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_gal_status` (`status`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `gallery_items` WRITE;
/*!40000 ALTER TABLE `gallery_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `gallery_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `goods_receipts`
--

DROP TABLE IF EXISTS `goods_receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `goods_receipts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `po_id` bigint(20) unsigned NOT NULL,
  `receipt_number` varchar(25) NOT NULL,
  `received_at` datetime NOT NULL DEFAULT current_timestamp(),
  `received_by` int(10) unsigned DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gr_number` (`receipt_number`),
  KEY `idx_gr_po` (`po_id`),
  CONSTRAINT `fk_gr_po` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `goods_receipts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `goods_receipts` WRITE;
/*!40000 ALTER TABLE `goods_receipts` DISABLE KEYS */;
/*!40000 ALTER TABLE `goods_receipts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `import_batches`
--

DROP TABLE IF EXISTS `import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `import_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `entity` varchar(40) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `total_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `imported` int(10) unsigned NOT NULL DEFAULT 0,
  `updated` int(10) unsigned NOT NULL DEFAULT 0,
  `skipped` int(10) unsigned NOT NULL DEFAULT 0,
  `failed` int(10) unsigned NOT NULL DEFAULT 0,
  `errors` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`errors`)),
  `status` enum('PENDING','PREVIEW','COMPLETED','FAILED') NOT NULL DEFAULT 'PENDING',
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ib_entity` (`entity`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `import_batches`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `import_batches` WRITE;
/*!40000 ALTER TABLE `import_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `import_batches` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `instant_offers`
--

DROP TABLE IF EXISTS `instant_offers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `instant_offers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `first_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) DEFAULT NULL,
  `mobile` varchar(15) DEFAULT NULL,
  `service_line` varchar(120) DEFAULT NULL,
  `source` varchar(120) DEFAULT NULL,
  `offer_line_1` varchar(150) DEFAULT NULL,
  `offer_line_2` varchar(150) DEFAULT NULL,
  `offer_line_3` varchar(150) DEFAULT NULL,
  `booking_date` date DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `next_purchase_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_io_staff` (`staff_id`),
  KEY `idx_io_customer` (`customer_id`),
  CONSTRAINT `fk_io_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_io_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `instant_offers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `instant_offers` WRITE;
/*!40000 ALTER TABLE `instant_offers` DISABLE KEYS */;
/*!40000 ALTER TABLE `instant_offers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `integration_logs`
--

DROP TABLE IF EXISTS `integration_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `integration_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `integration_id` int(10) unsigned DEFAULT NULL,
  `provider` varchar(60) NOT NULL,
  `operation` varchar(60) NOT NULL,
  `request_summary` varchar(255) DEFAULT NULL,
  `response_code` varchar(20) DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 1,
  `error` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ilog_provider` (`provider`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `integration_logs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `integration_logs` WRITE;
/*!40000 ALTER TABLE `integration_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `integration_logs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `integrations`
--

DROP TABLE IF EXISTS `integrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `integrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `provider` varchar(60) NOT NULL,
  `type` enum('SMS','EMAIL','PAYMENT','CALENDAR','OTHER') NOT NULL DEFAULT 'OTHER',
  `config` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`config`)),
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'INACTIVE',
  `last_used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_integ_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `integrations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `integrations` WRITE;
/*!40000 ALTER TABLE `integrations` DISABLE KEYS */;
/*!40000 ALTER TABLE `integrations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `inventory`
--

DROP TABLE IF EXISTS `inventory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,3) NOT NULL DEFAULT 0.000,
  `reserved` decimal(12,3) NOT NULL DEFAULT 0.000,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inv_prod_branch` (`product_id`,`branch_id`),
  KEY `idx_inv_branch` (`branch_id`),
  CONSTRAINT `fk_invstk_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_invstk_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `inventory` WRITE;
/*!40000 ALTER TABLE `inventory` DISABLE KEYS */;
INSERT INTO `inventory` VALUES
(1,1,1,24.000,0.000,'2026-09-21 09:58:08'),
(2,2,1,18.000,0.000,'2026-09-21 09:58:08'),
(3,3,1,4000.000,0.000,'2026-09-21 09:58:08'),
(4,4,1,30.000,0.000,'2026-09-21 09:58:08'),
(5,5,1,1500.000,0.000,'2026-09-21 09:58:08'),
(6,6,1,20.000,0.000,'2026-09-21 09:58:08');
/*!40000 ALTER TABLE `inventory` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `inventory_transactions`
--

DROP TABLE IF EXISTS `inventory_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inventory_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `type` enum('IN','OUT','ADJUST','WASTE','TRANSFER','CONSUME') NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `balance_after` decimal(12,3) NOT NULL DEFAULT 0.000,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_itx_product` (`product_id`,`created_at`),
  KEY `idx_itx_ref` (`reference_type`,`reference_id`),
  CONSTRAINT `fk_itx_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_transactions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `inventory_transactions` WRITE;
/*!40000 ALTER TABLE `inventory_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_transactions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `item_type` enum('SERVICE','PRODUCT','PACKAGE','OTHER') NOT NULL DEFAULT 'SERVICE',
  `service_id` int(10) unsigned DEFAULT NULL,
  `product_id` int(10) unsigned DEFAULT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 1.00,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_ii_invoice` (`invoice_id`),
  KEY `idx_ii_service` (`service_id`),
  KEY `idx_ii_staff` (`staff_id`),
  CONSTRAINT `fk_ii_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
INSERT INTO `invoice_items` VALUES
(1,1,'SERVICE',5,NULL,1,'هیدرافیشیال',1.00,534456.00,0.00,534456.00,0.00),
(2,1,'SERVICE',7,NULL,1,'کاشت ناخن',1.00,534456.00,0.00,534456.00,0.00),
(3,2,'SERVICE',2,NULL,1,'رنگ مو و مش',1.00,639887.00,0.00,639887.00,0.00),
(4,2,'SERVICE',6,NULL,1,'مانیکور و لاک ژل',1.00,639887.00,0.00,639887.00,0.00),
(5,3,'SERVICE',3,NULL,1,'کراتینه و صافی مو',1.00,806490.00,0.00,806490.00,0.00),
(6,3,'SERVICE',7,NULL,1,'کاشت ناخن',1.00,806490.00,0.00,806490.00,0.00),
(7,4,'SERVICE',6,NULL,1,'مانیکور و لاک ژل',1.00,716707.00,0.00,716707.00,0.00),
(8,4,'SERVICE',8,NULL,1,'میکاپ عروس',1.00,716707.00,0.00,716707.00,0.00),
(9,5,'SERVICE',2,NULL,1,'رنگ مو و مش',1.00,856995.00,0.00,856995.00,0.00),
(10,5,'SERVICE',7,NULL,1,'کاشت ناخن',1.00,856995.00,0.00,856995.00,0.00),
(11,6,'SERVICE',4,NULL,1,'پاکسازی صورت',1.00,582955.00,0.00,582955.00,0.00),
(12,6,'SERVICE',6,NULL,1,'مانیکور و لاک ژل',1.00,582955.00,0.00,582955.00,0.00),
(13,7,'SERVICE',1,NULL,1,'کوتاهی مو بانوان',1.00,666793.00,0.00,666793.00,0.00),
(14,7,'SERVICE',4,NULL,1,'پاکسازی صورت',1.00,666793.00,0.00,666793.00,0.00),
(15,8,'SERVICE',4,NULL,1,'پاکسازی صورت',1.00,1477932.00,0.00,1477932.00,0.00),
(16,8,'SERVICE',5,NULL,1,'هیدرافیشیال',1.00,1477932.00,0.00,1477932.00,0.00),
(17,9,'SERVICE',3,NULL,1,'کراتینه و صافی مو',1.00,1009646.00,0.00,1009646.00,0.00),
(18,9,'SERVICE',6,NULL,1,'مانیکور و لاک ژل',1.00,1009646.00,0.00,1009646.00,0.00),
(19,10,'SERVICE',4,NULL,1,'پاکسازی صورت',1.00,1573149.00,0.00,1573149.00,0.00),
(20,10,'SERVICE',8,NULL,1,'میکاپ عروس',1.00,1573149.00,0.00,1573149.00,0.00),
(21,11,'SERVICE',1,NULL,1,'کوتاهی مو بانوان',1.00,1288496.00,0.00,1288496.00,0.00),
(22,11,'SERVICE',2,NULL,1,'رنگ مو و مش',1.00,1288496.00,0.00,1288496.00,0.00),
(23,12,'SERVICE',4,NULL,1,'پاکسازی صورت',1.00,595178.00,0.00,595178.00,0.00),
(24,12,'SERVICE',5,NULL,1,'هیدرافیشیال',1.00,595178.00,0.00,595178.00,0.00),
(25,13,'SERVICE',1,NULL,1,'کوتاهی مو بانوان',1.00,1069765.00,0.00,1069765.00,0.00),
(26,13,'SERVICE',4,NULL,1,'پاکسازی صورت',1.00,1069765.00,0.00,1069765.00,0.00),
(27,14,'SERVICE',1,NULL,1,'کوتاهی مو بانوان',1.00,978978.00,0.00,978978.00,0.00),
(28,14,'SERVICE',5,NULL,1,'هیدرافیشیال',1.00,978978.00,0.00,978978.00,0.00);
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(25) NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `issue_date` date NOT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_id` int(10) unsigned DEFAULT NULL,
  `loyalty_discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `loyalty_points_used` int(10) unsigned NOT NULL DEFAULT 0,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `refunded_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('UNPAID','PARTIAL','PAID','REFUNDED','CANCELLED') NOT NULL DEFAULT 'UNPAID',
  `status` enum('DRAFT','ISSUED','CANCELLED') NOT NULL DEFAULT 'ISSUED',
  `notes` varchar(500) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inv_number` (`invoice_number`),
  KEY `idx_inv_customer` (`customer_id`,`issue_date`),
  KEY `idx_inv_branch` (`branch_id`,`issue_date`),
  KEY `idx_inv_status` (`payment_status`,`issue_date`),
  KEY `idx_inv_date` (`issue_date`),
  CONSTRAINT `fk_inv_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  CONSTRAINT `fk_inv_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES
(1,'DEMO-09121110002-8',2,1,1,NULL,'2026-09-13',1068911.00,0.00,NULL,0.00,0,0.00,0.00,1068911.00,1068911.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-09-13 13:30:07','2026-09-13 13:30:07'),
(2,'DEMO-09121110002-40',2,1,1,NULL,'2026-08-12',1279773.00,0.00,NULL,0.00,0,0.00,0.00,1279773.00,1279773.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-08-12 13:30:07','2026-08-12 13:30:07'),
(3,'DEMO-09121110002-72',2,1,1,NULL,'2026-07-11',1612979.00,0.00,NULL,0.00,0,0.00,0.00,1612979.00,1612979.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-07-11 13:30:07','2026-07-11 13:30:07'),
(4,'DEMO-09121110002-104',2,1,1,NULL,'2026-06-09',1433414.00,0.00,NULL,0.00,0,0.00,0.00,1433414.00,1433414.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-06-09 13:30:07','2026-06-09 13:30:07'),
(5,'DEMO-09121110002-136',2,1,1,NULL,'2026-05-08',1713990.00,0.00,NULL,0.00,0,0.00,0.00,1713990.00,1713990.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-05-08 13:30:07','2026-05-08 13:30:07'),
(6,'DEMO-09121110002-168',2,1,1,NULL,'2026-04-06',1165910.00,0.00,NULL,0.00,0,0.00,0.00,1165910.00,1165910.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-04-06 13:30:07','2026-04-06 13:30:07'),
(7,'DEMO-09121110002-200',2,1,1,NULL,'2026-03-05',1333586.00,0.00,NULL,0.00,0,0.00,0.00,1333586.00,1333586.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-03-05 13:30:07','2026-03-05 13:30:07'),
(8,'DEMO-09121110003-15',3,1,1,NULL,'2026-09-06',2955863.00,0.00,NULL,0.00,0,0.00,0.00,2955863.00,2955863.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-09-06 13:30:07','2026-09-06 13:30:07'),
(9,'DEMO-09121110003-75',3,1,1,NULL,'2026-07-08',2019292.00,0.00,NULL,0.00,0,0.00,0.00,2019292.00,2019292.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-07-08 13:30:07','2026-07-08 13:30:07'),
(10,'DEMO-09121110004-20',4,1,1,NULL,'2026-09-01',3146297.00,0.00,NULL,0.00,0,0.00,0.00,3146297.00,3146297.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-09-01 13:30:07','2026-09-01 13:30:07'),
(11,'DEMO-09121110004-90',4,1,1,NULL,'2026-06-23',2576992.00,0.00,NULL,0.00,0,0.00,0.00,2576992.00,2576992.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-06-23 13:30:07','2026-06-23 13:30:07'),
(12,'DEMO-09121110001-95',6,1,1,NULL,'2026-06-18',1190356.00,0.00,NULL,0.00,0,0.00,0.00,1190356.00,1190356.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-06-18 13:30:57','2026-06-18 13:30:57'),
(13,'DEMO-09121110001-160',6,1,1,NULL,'2026-04-14',2139529.00,0.00,NULL,0.00,0,0.00,0.00,2139529.00,2139529.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-04-14 13:30:57','2026-04-14 13:30:57'),
(14,'DEMO-09121110001-220',6,1,1,NULL,'2026-02-13',1957956.00,0.00,NULL,0.00,0,0.00,0.00,1957956.00,1957956.00,0.00,0.00,'PAID','ISSUED',NULL,NULL,NULL,'2026-02-13 13:30:57','2026-02-13 13:30:57');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `kpi_snapshots`
--

DROP TABLE IF EXISTS `kpi_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kpi_snapshots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kpi_key` varchar(60) NOT NULL,
  `kpi_value` decimal(16,4) NOT NULL DEFAULT 0.0000,
  `period` varchar(20) DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kpi_key` (`kpi_key`,`computed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kpi_snapshots`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `kpi_snapshots` WRITE;
/*!40000 ALTER TABLE `kpi_snapshots` DISABLE KEYS */;
/*!40000 ALTER TABLE `kpi_snapshots` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `leaves`
--

DROP TABLE IF EXISTS `leaves`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `leaves` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `type` enum('ANNUAL','SICK','UNPAID','MISSION','OTHER') NOT NULL DEFAULT 'ANNUAL',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `status` enum('PENDING','APPROVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `approved_by` int(10) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_leave_staff` (`staff_id`,`start_date`,`end_date`),
  KEY `idx_leave_status` (`status`),
  CONSTRAINT `fk_leave_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leaves`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `leaves` WRITE;
/*!40000 ALTER TABLE `leaves` DISABLE KEYS */;
/*!40000 ALTER TABLE `leaves` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `identifier` varchar(150) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `successful` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_la_identifier` (`identifier`,`attempted_at`),
  KEY `idx_la_ip` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
INSERT INTO `login_attempts` VALUES
(1,'09120000001','127.0.0.1','curl/8.14.1',1,'2026-09-21 13:33:51'),
(2,'09120000001','127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/153.0.8010.12 Safari/537.36',1,'2026-09-21 13:35:36'),
(3,'09120000001','127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/153.0.8010.12 Safari/537.36',1,'2026-09-21 13:36:11');
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `loyalty_tiers`
--

DROP TABLE IF EXISTS `loyalty_tiers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loyalty_tiers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(30) NOT NULL,
  `name` varchar(60) NOT NULL,
  `min_points` int(10) unsigned NOT NULL DEFAULT 0,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `point_multiplier` decimal(5,2) NOT NULL DEFAULT 1.00,
  `color` varchar(20) NOT NULL DEFAULT '#C9A227',
  `benefits` text DEFAULT NULL,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lt_slug` (`slug`),
  KEY `idx_lt_points` (`min_points`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loyalty_tiers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `loyalty_tiers` WRITE;
/*!40000 ALTER TABLE `loyalty_tiers` DISABLE KEYS */;
INSERT INTO `loyalty_tiers` VALUES
(1,'bronze','برنزی',0,0.00,1.00,'#b08d57','عضویت پایه و جمع‌آوری امتیاز',1),
(2,'silver','نقره‌ای',1000,5.00,1.10,'#aab1b8','۵٪ تخفیف دائمی روی خدمات',2),
(3,'gold','طلایی',3000,10.00,1.25,'#c9a227','۱۰٪ تخفیف، اولویت رزرو نوبت',3),
(4,'vip','ویژه',8000,15.00,1.50,'#7b2d52','۱۵٪ تخفیف، هدیه تولد و مشاوره رایگان',4);
/*!40000 ALTER TABLE `loyalty_tiers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `loyalty_transactions`
--

DROP TABLE IF EXISTS `loyalty_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `loyalty_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `type` enum('EARN','REDEEM','ADJUST','EXPIRE','REFERRAL','BIRTHDAY') NOT NULL,
  `points` int(11) NOT NULL,
  `balance_after` int(11) NOT NULL DEFAULT 0,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ltx_customer` (`customer_id`,`created_at`),
  KEY `idx_ltx_ref` (`reference_type`,`reference_id`),
  CONSTRAINT `fk_ltx_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `loyalty_transactions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `loyalty_transactions` WRITE;
/*!40000 ALTER TABLE `loyalty_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `loyalty_transactions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `message_templates`
--

DROP TABLE IF EXISTS `message_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `message_templates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(60) NOT NULL,
  `name` varchar(120) NOT NULL,
  `channel` enum('SMS','EMAIL','INAPP') NOT NULL DEFAULT 'SMS',
  `subject` varchar(180) DEFAULT NULL,
  `body` text NOT NULL,
  `variables` varchar(255) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mt_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `message_templates`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `message_templates` WRITE;
/*!40000 ALTER TABLE `message_templates` DISABLE KEYS */;
INSERT INTO `message_templates` VALUES
(1,'APPOINTMENT_CONFIRMED','تأیید نوبت','SMS',NULL,'{name} عزیز، نوبت شما در {salon} ثبت شد. منتظر دیدار شما هستیم.','name,salon','ACTIVE'),
(2,'APPOINTMENT_REMINDER','یادآوری نوبت','SMS',NULL,'{name} عزیز، یادآوری نوبت فردای شما در {salon}. لغو یا تغییر: تماس با سالن.','name,salon','ACTIVE'),
(3,'APPOINTMENT_CANCELLED','لغو نوبت','SMS',NULL,'{name} عزیز، نوبت شما در {salon} لغو شد. برای رزرو مجدد با ما تماس بگیرید.','name,salon','ACTIVE'),
(4,'BIRTHDAY','تبریک تولد','SMS',NULL,'{first} عزیز، تولدت مبارک! هدیه امتیاز تولد به حساب شما در {salon} اضافه شد.','first,salon','ACTIVE'),
(5,'INVOICE_ISSUED','صدور فاکتور','SMS',NULL,'{name} عزیز، فاکتور شما در {salon} صادر شد. سپاس از اعتماد شما.','name,salon','ACTIVE'),
(6,'WIN_BACK','بازگشت مشتری','SMS',NULL,'{first} عزیز، دلمان برایتان تنگ شده! یک تخفیف ویژه در {salon} منتظر شماست.','first,salon','ACTIVE'),
(7,'REVIEW_REQUEST','درخواست نظر','SMS',NULL,'{first} عزیز، از تجربه امروزتان در {salon} راضی بودید؟ نظرتان برای ما ارزشمند است.','first,salon','ACTIVE');
/*!40000 ALTER TABLE `message_templates` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `monthly_metrics`
--

DROP TABLE IF EXISTS `monthly_metrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `monthly_metrics` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `period` char(7) NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `revenue` decimal(14,2) NOT NULL DEFAULT 0.00,
  `invoices_count` int(10) unsigned NOT NULL DEFAULT 0,
  `appointments_count` int(10) unsigned NOT NULL DEFAULT 0,
  `new_customers` int(10) unsigned NOT NULL DEFAULT 0,
  `retention_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `average_ticket` decimal(14,2) NOT NULL DEFAULT 0.00,
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mm` (`period`,`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `monthly_metrics`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `monthly_metrics` WRITE;
/*!40000 ALTER TABLE `monthly_metrics` DISABLE KEYS */;
/*!40000 ALTER TABLE `monthly_metrics` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(180) NOT NULL,
  `body` text DEFAULT NULL,
  `type` varchar(40) NOT NULL DEFAULT 'INFO',
  `icon` varchar(40) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `operational_alert_actions`
--

DROP TABLE IF EXISTS `operational_alert_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `operational_alert_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `alert_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `action` enum('ACKNOWLEDGED','RESOLVED') NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_alert_actions_alert` (`alert_id`,`created_at`),
  KEY `fk_alert_action_user` (`user_id`),
  CONSTRAINT `fk_alert_action_alert` FOREIGN KEY (`alert_id`) REFERENCES `operational_alerts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_alert_action_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `operational_alert_actions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `operational_alert_actions` WRITE;
/*!40000 ALTER TABLE `operational_alert_actions` DISABLE KEYS */;
/*!40000 ALTER TABLE `operational_alert_actions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `operational_alerts`
--

DROP TABLE IF EXISTS `operational_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `operational_alerts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `alert_key` varchar(180) NOT NULL,
  `type` varchar(40) NOT NULL,
  `severity` enum('INFO','WARNING','DANGER') NOT NULL DEFAULT 'WARNING',
  `title` varchar(180) NOT NULL,
  `body` varchar(500) NOT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `status` enum('OPEN','ACKNOWLEDGED','RESOLVED') NOT NULL DEFAULT 'OPEN',
  `first_seen_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_seen_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_operational_alert` (`alert_key`),
  KEY `idx_alert_status` (`status`,`last_seen_at`),
  KEY `fk_alert_staff` (`staff_id`),
  CONSTRAINT `fk_alert_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `operational_alerts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `operational_alerts` WRITE;
/*!40000 ALTER TABLE `operational_alerts` DISABLE KEYS */;
/*!40000 ALTER TABLE `operational_alerts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `operational_events`
--

DROP TABLE IF EXISTS `operational_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `operational_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `event_type` varchar(40) NOT NULL,
  `entity_type` varchar(40) DEFAULT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ops_events_created` (`created_at`),
  KEY `idx_ops_events_staff` (`staff_id`,`created_at`),
  CONSTRAINT `fk_ops_event_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `operational_events`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `operational_events` WRITE;
/*!40000 ALTER TABLE `operational_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `operational_events` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ops_resource_state`
--

DROP TABLE IF EXISTS `ops_resource_state`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ops_resource_state` (
  `resource_id` int(10) unsigned NOT NULL,
  `state` enum('FREE','BUSY','OFFLINE') NOT NULL DEFAULT 'FREE',
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `changed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_freed_at` datetime DEFAULT NULL,
  `freed_notified_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`resource_id`),
  KEY `idx_ors_state` (`state`,`changed_at`),
  CONSTRAINT `fk_ors_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ops_resource_state`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ops_resource_state` WRITE;
/*!40000 ALTER TABLE `ops_resource_state` DISABLE KEYS */;
/*!40000 ALTER TABLE `ops_resource_state` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `package_items`
--

DROP TABLE IF EXISTS `package_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `package_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `package_id` int(10) unsigned NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  `quantity` smallint(5) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pi` (`package_id`,`service_id`),
  KEY `fk_pi_service` (`service_id`),
  CONSTRAINT `fk_pi_package` FOREIGN KEY (`package_id`) REFERENCES `service_packages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pi_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `package_items` WRITE;
/*!40000 ALTER TABLE `package_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `package_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(150) NOT NULL,
  `title` varchar(180) NOT NULL,
  `body` longtext DEFAULT NULL,
  `meta_title` varchar(180) DEFAULT NULL,
  `meta_description` varchar(255) DEFAULT NULL,
  `status` enum('DRAFT','PUBLISHED') NOT NULL DEFAULT 'PUBLISHED',
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pages_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES
(1,'about','درباره ما','<p>سالن زیبایی مریم روشن با بیش از ۱۵ سال تجربه در ارائه خدمات تخصصی زیبایی، با تکیه بر تیمی از متخصصان مجرب و استفاده از مواد و تجهیزات روز دنیا، در خدمت بانوان تهران است.</p>','درباره سالن زیبایی مریم روشن','آشنایی با تیم و خدمات سالن زیبایی مریم روشن در سعادت‌آباد تهران.','PUBLISHED','2026-09-21 09:58:08'),
(2,'terms','قوانین و مقررات','<p>رزرو نوبت تنها با تأیید سالن قطعی می‌شود. لغو نوبت تا ۶ ساعت پیش از زمان مقرر بدون جریمه امکان‌پذیر است.</p>','قوانین سالن زیبایی مریم روشن','شرایط رزرو، لغو و بازپرداخت در سالن زیبایی مریم روشن.','PUBLISHED','2026-09-21 09:58:08'),
(3,'privacy','حریم خصوصی','<p>اطلاعات شخصی مشتریان نزد ما محفوظ است و تنها برای ارائه خدمات و اطلاع‌رسانی استفاده می‌شود.</p>','حریم خصوصی','سیاست حفظ حریم خصوصی مشتریان سالن زیبایی مریم روشن.','PUBLISHED','2026-09-21 09:58:08');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_resets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pr_user` (`user_id`),
  KEY `idx_pr_token` (`token_hash`(64)),
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_resets`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `payment_methods`
--

DROP TABLE IF EXISTS `payment_methods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payment_methods` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(30) NOT NULL,
  `name` varchar(60) NOT NULL,
  `icon` varchar(40) DEFAULT NULL,
  `is_online` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pm_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_methods`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `payment_methods` WRITE;
/*!40000 ALTER TABLE `payment_methods` DISABLE KEYS */;
INSERT INTO `payment_methods` VALUES
(1,'CASH','نقدی',NULL,0,'ACTIVE',1),
(2,'POS','کارتخوان',NULL,0,'ACTIVE',2),
(3,'TRANSFER','کارت به کارت',NULL,0,'ACTIVE',3),
(4,'WALLET','کیف پول',NULL,0,'ACTIVE',4),
(5,'ONLINE','پرداخت آنلاین',NULL,1,'ACTIVE',5);
/*!40000 ALTER TABLE `payment_methods` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_number` varchar(25) NOT NULL,
  `invoice_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `method_id` int(10) unsigned DEFAULT NULL,
  `method_slug` varchar(30) NOT NULL DEFAULT 'CASH',
  `type` enum('PAYMENT','REFUND','DEPOSIT','WALLET_TOPUP') NOT NULL DEFAULT 'PAYMENT',
  `amount` decimal(14,2) NOT NULL,
  `status` enum('PENDING','SUCCESS','FAILED','CANCELLED') NOT NULL DEFAULT 'SUCCESS',
  `reference` varchar(80) DEFAULT NULL,
  `gateway_ref` varchar(120) DEFAULT NULL,
  `parent_payment_id` bigint(20) unsigned DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `paid_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pay_number` (`payment_number`),
  KEY `idx_pay_invoice` (`invoice_id`),
  KEY `idx_pay_customer` (`customer_id`,`paid_at`),
  KEY `idx_pay_date` (`paid_at`),
  KEY `idx_pay_type` (`type`,`status`),
  CONSTRAINT `fk_pay_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `fk_pay_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `performance_evaluation_items`
--

DROP TABLE IF EXISTS `performance_evaluation_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `performance_evaluation_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `evaluation_id` bigint(20) unsigned NOT NULL,
  `category` varchar(150) NOT NULL,
  `indicator` varchar(500) NOT NULL,
  `weight` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `score` tinyint(3) unsigned DEFAULT NULL,
  `weighted_points` decimal(6,2) NOT NULL DEFAULT 0.00,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_pei_eval` (`evaluation_id`),
  CONSTRAINT `fk_pei_eval` FOREIGN KEY (`evaluation_id`) REFERENCES `performance_evaluations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `performance_evaluation_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `performance_evaluation_items` WRITE;
/*!40000 ALTER TABLE `performance_evaluation_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `performance_evaluation_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `performance_evaluations`
--

DROP TABLE IF EXISTS `performance_evaluations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `performance_evaluations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `total_score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `special_score` decimal(4,2) NOT NULL DEFAULT 0.00,
  `level` enum('EXCELLENT','GREAT','GOOD','AVERAGE','WEAK') NOT NULL DEFAULT 'AVERAGE',
  `rank_label` varchar(20) DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `evaluated_by` int(10) unsigned DEFAULT NULL,
  `status` enum('DRAFT','FINAL') NOT NULL DEFAULT 'DRAFT',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pe_staff` (`staff_id`,`period_start`),
  CONSTRAINT `fk_pe_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `performance_evaluations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `performance_evaluations` WRITE;
/*!40000 ALTER TABLE `performance_evaluations` DISABLE KEYS */;
/*!40000 ALTER TABLE `performance_evaluations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) NOT NULL,
  `name` varchar(120) NOT NULL,
  `module` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_slug` (`slug`),
  KEY `idx_permissions_module` (`module`)
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES
(1,'dashboard.view','مشاهده داشبورد','dashboard','2026-09-21 09:58:08'),
(2,'customers.view','مشاهده مشتریان','customers','2026-09-21 09:58:08'),
(3,'customers.create','ثبت مشتری','customers','2026-09-21 09:58:08'),
(4,'customers.edit','ویرایش مشتری','customers','2026-09-21 09:58:08'),
(5,'customers.delete','حذف مشتری','customers','2026-09-21 09:58:08'),
(6,'appointments.view','مشاهده نوبت‌ها','appointments','2026-09-21 09:58:08'),
(7,'appointments.create','ثبت نوبت','appointments','2026-09-21 09:58:08'),
(8,'appointments.edit','ویرایش نوبت','appointments','2026-09-21 09:58:08'),
(9,'appointments.cancel','لغو نوبت','appointments','2026-09-21 09:58:08'),
(10,'services.view','مشاهده خدمات','services','2026-09-21 09:58:08'),
(11,'services.create','ثبت خدمت','services','2026-09-21 09:58:08'),
(12,'services.edit','ویرایش خدمت','services','2026-09-21 09:58:08'),
(13,'services.delete','حذف خدمت','services','2026-09-21 09:58:08'),
(14,'staff.view','مشاهده کارکنان','staff','2026-09-21 09:58:08'),
(15,'staff.create','ثبت کارمند','staff','2026-09-21 09:58:08'),
(16,'staff.edit','ویرایش کارمند','staff','2026-09-21 09:58:08'),
(17,'staff.delete','حذف کارمند','staff','2026-09-21 09:58:08'),
(18,'finance.view','مشاهده امور مالی','finance','2026-09-21 09:58:08'),
(19,'finance.create','صدور فاکتور و ثبت پرداخت','finance','2026-09-21 09:58:08'),
(20,'finance.refund','بازپرداخت و ابطال فاکتور','finance','2026-09-21 09:58:08'),
(21,'inventory.view','مشاهده انبار','inventory','2026-09-21 09:58:08'),
(22,'inventory.manage','مدیریت انبار','inventory','2026-09-21 09:58:08'),
(23,'marketing.view','مشاهده بازاریابی','marketing','2026-09-21 09:58:08'),
(24,'marketing.manage','مدیریت کمپین و اتوماسیون','marketing','2026-09-21 09:58:08'),
(25,'reports.view','مشاهده گزارش‌ها','reports','2026-09-21 09:58:08'),
(26,'commissions.view','مشاهده کمیسیون','staff','2026-09-21 09:58:08'),
(27,'commissions.manage','مدیریت و تسویه کمیسیون','staff','2026-09-21 09:58:08'),
(28,'reviews.manage','مدیریت نظرات','marketing','2026-09-21 09:58:08'),
(29,'settings.manage','مدیریت تنظیمات','system','2026-09-21 09:58:08'),
(30,'users.manage','مدیریت کاربران و نقش‌ها','system','2026-09-21 09:58:08'),
(31,'audit.view','مشاهده گزارش ممیزی','system','2026-09-21 09:58:08'),
(32,'backup.manage','پشتیبان‌گیری و بازیابی','system','2026-09-21 09:58:08'),
(33,'forms.view','مشاهده فرم‌ها','forms','2026-09-21 09:58:08'),
(34,'forms.create','ایجاد فرم و نمونه جدید','forms','2026-09-21 09:58:08'),
(35,'forms.edit','ویرایش فرم و نمونه','forms','2026-09-21 09:58:08'),
(36,'forms.approve','بررسی و تأیید فرم','forms','2026-09-21 09:58:08'),
(37,'forms.delete','حذف و بایگانی فرم','forms','2026-09-21 09:58:08'),
(38,'forms.design','طراحی و نسخه‌گذاری فرم','forms','2026-09-21 09:58:08'),
(40,'ai.view','مشاهده تحلیل‌های هوشمند','ai','2026-09-21 09:58:21'),
(41,'ai.run','اجرای تحلیل هوشمند','ai','2026-09-21 09:58:21'),
(42,'ai.manage','تنظیمات هوش مصنوعی','ai','2026-09-21 09:58:21');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `posts`
--

DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `posts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(180) NOT NULL,
  `title` varchar(200) NOT NULL,
  `excerpt` varchar(400) DEFAULT NULL,
  `body` longtext DEFAULT NULL,
  `cover` varchar(255) DEFAULT NULL,
  `author_id` int(10) unsigned DEFAULT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `meta_title` varchar(180) DEFAULT NULL,
  `meta_description` varchar(255) DEFAULT NULL,
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('DRAFT','PUBLISHED') NOT NULL DEFAULT 'PUBLISHED',
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_posts_slug` (`slug`),
  KEY `idx_posts_status` (`status`,`published_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `posts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `posts` WRITE;
/*!40000 ALTER TABLE `posts` DISABLE KEYS */;
INSERT INTO `posts` VALUES
(1,'keratin-aftercare','مراقبت از مو پس از کراتینه','برای ماندگاری بیشتر کراتین، ۷۲ ساعت اول اهمیت ویژه‌ای دارد.','<p>پس از انجام کراتینه، تا ۷۲ ساعت از شستشو، بستن و گیره زدن مو خودداری کنید. استفاده از شامپوی بدون سولفات ماندگاری نتیجه را تا دو برابر افزایش می‌دهد.</p>',NULL,NULL,'مو,کراتین,مراقبت',NULL,NULL,0,'PUBLISHED','2026-09-21 09:58:08','2026-09-21 09:58:08'),
(2,'skin-winter-care','مراقبت از پوست در فصل سرد','خشکی پوست در زمستان با چند عادت ساده قابل پیشگیری است.','<p>در فصل سرد، آبرسانی روزانه و استفاده از ضدآفتاب حتی در روزهای ابری ضروری است. پاکسازی ماهانه به بازسازی سد دفاعی پوست کمک می‌کند.</p>',NULL,NULL,'پوست,زمستان,آبرسانی',NULL,NULL,0,'PUBLISHED','2026-09-21 09:58:08','2026-09-21 09:58:08'),
(3,'bridal-checklist','چک‌لیست زیبایی عروس','برنامه‌ریزی سه‌ماهه پیش از مراسم، تفاوت را می‌سازد.','<p>سه ماه پیش از مراسم مشاوره پوست، دو ماه قبل تست میکاپ و یک هفته پیش از عروسی آخرین جلسه مراقبت پوست را رزرو کنید.</p>',NULL,NULL,'عروس,میکاپ,برنامه',NULL,NULL,0,'PUBLISHED','2026-09-21 09:58:08','2026-09-21 09:58:08');
/*!40000 ALTER TABLE `posts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `product_brands`
--

DROP TABLE IF EXISTS `product_brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_brands` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `country` varchar(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pb_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_brands`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `product_brands` WRITE;
/*!40000 ALTER TABLE `product_brands` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_brands` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `product_categories`
--

DROP TABLE IF EXISTS `product_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `slug` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pc_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_categories`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `product_categories` WRITE;
/*!40000 ALTER TABLE `product_categories` DISABLE KEYS */;
INSERT INTO `product_categories` VALUES
(1,'مواد مصرفی مو','hair-supplies'),
(2,'مواد مصرفی پوست','skin-supplies'),
(3,'مواد مصرفی ناخن','nail-supplies');
/*!40000 ALTER TABLE `product_categories` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sku` varchar(40) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `brand_id` int(10) unsigned DEFAULT NULL,
  `unit` varchar(20) NOT NULL DEFAULT 'عدد',
  `purchase_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `sale_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_retail` tinyint(1) NOT NULL DEFAULT 0,
  `reorder_level` decimal(12,2) NOT NULL DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_prod_sku` (`sku`),
  KEY `idx_prod_name` (`name`),
  KEY `idx_prod_category` (`category_id`),
  KEY `fk_prod_brand` (`brand_id`),
  CONSTRAINT `fk_prod_brand` FOREIGN KEY (`brand_id`) REFERENCES `product_brands` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_prod_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES
(1,'HC-100','رنگ مو حرفه‌ای (تیوب ۱۰۰ میلی)',1,NULL,'عدد',350000.00,0.00,0,10.00,NULL,'ACTIVE','2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(2,'OX-9','اکسیدان ۹٪',1,NULL,'لیتر',180000.00,0.00,0,5.00,NULL,'ACTIVE','2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(3,'KR-500','محلول کراتین',1,NULL,'میلی‌لیتر',4200.00,0.00,0,500.00,NULL,'ACTIVE','2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(4,'SK-MSK','ماسک آبرسان صورت',2,NULL,'عدد',220000.00,450000.00,1,15.00,NULL,'ACTIVE','2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(5,'NL-PWD','پودر کاشت ناخن',3,NULL,'گرم',9500.00,0.00,0,200.00,NULL,'ACTIVE','2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(6,'SH-CLR','شامپو تخصصی موی رنگ‌شده',1,NULL,'عدد',480000.00,890000.00,1,12.00,NULL,'ACTIVE','2026-09-21 09:58:08','2026-09-21 09:58:08',NULL);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `purchase_order_items`
--

DROP TABLE IF EXISTS `purchase_order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `po_id` bigint(20) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,3) NOT NULL,
  `received_quantity` decimal(12,3) NOT NULL DEFAULT 0.000,
  `unit_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_poi_po` (`po_id`),
  KEY `fk_poi_product` (`product_id`),
  CONSTRAINT `fk_poi_po` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_poi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_order_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `purchase_order_items` WRITE;
/*!40000 ALTER TABLE `purchase_order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_order_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `purchase_orders`
--

DROP TABLE IF EXISTS `purchase_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `po_number` varchar(25) NOT NULL,
  `supplier_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `order_date` date NOT NULL,
  `expected_date` date DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('DRAFT','ORDERED','PARTIAL','RECEIVED','CANCELLED') NOT NULL DEFAULT 'DRAFT',
  `notes` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_po_number` (`po_number`),
  KEY `idx_po_supplier` (`supplier_id`,`order_date`),
  CONSTRAINT `fk_po_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_orders`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `purchase_orders` WRITE;
/*!40000 ALTER TABLE `purchase_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_orders` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `recipe_items`
--

DROP TABLE IF EXISTS `recipe_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `recipe_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `recipe_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` decimal(12,3) NOT NULL DEFAULT 0.000,
  `unit` varchar(20) NOT NULL DEFAULT 'گرم',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ri` (`recipe_id`,`product_id`),
  KEY `fk_ri_product` (`product_id`),
  CONSTRAINT `fk_ri_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ri_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `service_recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recipe_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `recipe_items` WRITE;
/*!40000 ALTER TABLE `recipe_items` DISABLE KEYS */;
INSERT INTO `recipe_items` VALUES
(1,1,1,1.000,'عدد'),
(2,1,2,0.150,'لیتر'),
(3,2,3,120.000,'میلی‌لیتر'),
(4,3,5,35.000,'گرم');
/*!40000 ALTER TABLE `recipe_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `referrals`
--

DROP TABLE IF EXISTS `referrals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `referrals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `referrer_id` int(10) unsigned NOT NULL,
  `referred_id` int(10) unsigned DEFAULT NULL,
  `code` varchar(20) NOT NULL,
  `status` enum('PENDING','COMPLETED','EXPIRED') NOT NULL DEFAULT 'PENDING',
  `reward_points` int(10) unsigned NOT NULL DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ref_code` (`code`),
  KEY `idx_ref_referrer` (`referrer_id`),
  KEY `fk_ref_referred` (`referred_id`),
  CONSTRAINT `fk_ref_referred` FOREIGN KEY (`referred_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ref_referrer` FOREIGN KEY (`referrer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `referrals`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `referrals` WRITE;
/*!40000 ALTER TABLE `referrals` DISABLE KEYS */;
/*!40000 ALTER TABLE `referrals` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `resource_allocations`
--

DROP TABLE IF EXISTS `resource_allocations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `resource_allocations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `resource_id` int(10) unsigned NOT NULL,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rall_resource` (`resource_id`,`starts_at`,`ends_at`),
  KEY `fk_rall_appointment` (`appointment_id`),
  CONSTRAINT `fk_rall_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rall_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resource_allocations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `resource_allocations` WRITE;
/*!40000 ALTER TABLE `resource_allocations` DISABLE KEYS */;
/*!40000 ALTER TABLE `resource_allocations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `resource_availability`
--

DROP TABLE IF EXISTS `resource_availability`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `resource_availability` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `resource_id` int(10) unsigned NOT NULL,
  `weekday` tinyint(3) unsigned NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ra_resource` (`resource_id`,`weekday`),
  CONSTRAINT `fk_ra_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resource_availability`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `resource_availability` WRITE;
/*!40000 ALTER TABLE `resource_availability` DISABLE KEYS */;
/*!40000 ALTER TABLE `resource_availability` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `resources`
--

DROP TABLE IF EXISTS `resources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `resources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('ROOM','CHAIR','DEVICE','OTHER') NOT NULL DEFAULT 'ROOM',
  `capacity` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `status` enum('ACTIVE','MAINTENANCE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (`id`),
  KEY `idx_res_branch` (`branch_id`),
  CONSTRAINT `fk_res_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resources`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `resources` WRITE;
/*!40000 ALTER TABLE `resources` DISABLE KEYS */;
/*!40000 ALTER TABLE `resources` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `review_replies`
--

DROP TABLE IF EXISTS `review_replies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `review_replies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `review_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `reply` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rr_review` (`review_id`),
  CONSTRAINT `fk_rr_review` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `review_replies`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `review_replies` WRITE;
/*!40000 ALTER TABLE `review_replies` DISABLE KEYS */;
/*!40000 ALTER TABLE `review_replies` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `service_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `status` enum('PENDING','APPROVED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rev_status` (`status`,`created_at`),
  KEY `idx_rev_staff` (`staff_id`,`status`),
  KEY `idx_rev_customer` (`customer_id`),
  CONSTRAINT `fk_rev_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `rfm_segments`
--

DROP TABLE IF EXISTS `rfm_segments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rfm_segments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `recency` int(10) unsigned NOT NULL DEFAULT 0,
  `frequency` int(10) unsigned NOT NULL DEFAULT 0,
  `monetary` decimal(14,2) NOT NULL DEFAULT 0.00,
  `r_score` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `f_score` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `m_score` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `segment` varchar(40) NOT NULL DEFAULT 'NEW',
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rfm_customer` (`customer_id`),
  KEY `idx_rfm_segment` (`segment`),
  CONSTRAINT `fk_rfm_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rfm_segments`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `rfm_segments` WRITE;
/*!40000 ALTER TABLE `rfm_segments` DISABLE KEYS */;
/*!40000 ALTER TABLE `rfm_segments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_permissions` (
  `role_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `idx_rp_permission` (`permission_id`),
  CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES
(1,1),
(2,1),
(3,1),
(4,1),
(1,2),
(2,2),
(3,2),
(4,2),
(5,2),
(1,3),
(2,3),
(3,3),
(4,3),
(1,4),
(2,4),
(3,4),
(4,4),
(1,5),
(2,5),
(1,6),
(2,6),
(3,6),
(4,6),
(5,6),
(1,7),
(2,7),
(3,7),
(4,7),
(1,8),
(2,8),
(3,8),
(4,8),
(5,8),
(1,9),
(2,9),
(3,9),
(4,9),
(1,10),
(2,10),
(3,10),
(4,10),
(5,10),
(1,11),
(2,11),
(1,12),
(2,12),
(1,13),
(2,13),
(1,14),
(2,14),
(3,14),
(4,14),
(1,15),
(2,15),
(1,16),
(2,16),
(3,16),
(1,17),
(2,17),
(1,18),
(2,18),
(3,18),
(4,18),
(1,19),
(2,19),
(3,19),
(4,19),
(1,20),
(2,20),
(1,21),
(2,21),
(3,21),
(1,22),
(2,22),
(3,22),
(1,23),
(2,23),
(3,23),
(1,24),
(2,24),
(1,25),
(2,25),
(3,25),
(1,26),
(2,26),
(3,26),
(5,26),
(1,27),
(2,27),
(1,28),
(2,28),
(3,28),
(1,29),
(2,29),
(1,30),
(2,30),
(1,31),
(2,31),
(1,32),
(1,33),
(2,33),
(5,33),
(1,34),
(2,34),
(5,34),
(1,35),
(2,35),
(5,35),
(1,36),
(2,36),
(1,37),
(2,37),
(1,38),
(2,38),
(1,40),
(2,40),
(3,40),
(1,41),
(2,41),
(3,41),
(1,42),
(2,42);
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES
(1,'SUPER_ADMIN','مدیر ارشد','دسترسی کامل به تمام بخش‌های سامانه',1,'2026-09-21 09:58:08','2026-09-21 09:58:08'),
(2,'ADMIN','مدیر','مدیریت کامل به‌جز تنظیمات حساس سیستم',1,'2026-09-21 09:58:08','2026-09-21 09:58:08'),
(3,'BRANCH_MANAGER','مدیر شعبه','مدیریت عملیات یک شعبه',1,'2026-09-21 09:58:08','2026-09-21 09:58:08'),
(4,'RECEPTION','پذیرش','ثبت نوبت، مشتری و صدور فاکتور',1,'2026-09-21 09:58:08','2026-09-21 09:58:08'),
(5,'SPECIALIST','متخصص','مشاهده برنامه کاری و نوبت‌های خود',1,'2026-09-21 09:58:08','2026-09-21 09:58:08'),
(6,'CUSTOMER','مشتری','پرتال مشتریان',1,'2026-09-21 09:58:08','2026-09-21 09:58:08');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `seat_assignments`
--

DROP TABLE IF EXISTS `seat_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `seat_assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `seat_id` int(10) unsigned NOT NULL,
  `staff_id` int(10) unsigned NOT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `service_id` int(10) unsigned DEFAULT NULL,
  `status` enum('OCCUPIED','AVAILABLE','RELEASED') NOT NULL DEFAULT 'OCCUPIED',
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `ended_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_seat_assignment_live` (`seat_id`,`status`),
  KEY `fk_sa_staff` (`staff_id`),
  KEY `fk_sa_appointment` (`appointment_id`),
  CONSTRAINT `fk_sa_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sa_seat` FOREIGN KEY (`seat_id`) REFERENCES `seats` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sa_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seat_assignments`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `seat_assignments` WRITE;
/*!40000 ALTER TABLE `seat_assignments` DISABLE KEYS */;
/*!40000 ALTER TABLE `seat_assignments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `seats`
--

DROP TABLE IF EXISTS `seats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `seats` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` int(10) unsigned NOT NULL,
  `code` varchar(30) NOT NULL,
  `name` varchar(100) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seat_branch_code` (`branch_id`,`code`),
  KEY `idx_seat_branch_active` (`branch_id`,`active`),
  CONSTRAINT `fk_seat_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seats`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `seats` WRITE;
/*!40000 ALTER TABLE `seats` DISABLE KEYS */;
/*!40000 ALTER TABLE `seats` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `service_branches`
--

DROP TABLE IF EXISTS `service_branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_branches` (
  `service_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`service_id`,`branch_id`),
  KEY `idx_sb_branch` (`branch_id`),
  CONSTRAINT `fk_sb_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sb_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_branches`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `service_branches` WRITE;
/*!40000 ALTER TABLE `service_branches` DISABLE KEYS */;
INSERT INTO `service_branches` VALUES
(1,1),
(2,1),
(3,1),
(4,1),
(5,1),
(6,1),
(7,1),
(8,1),
(9,1),
(10,1),
(11,1);
/*!40000 ALTER TABLE `service_branches` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `service_categories`
--

DROP TABLE IF EXISTS `service_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sc_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_categories`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `service_categories` WRITE;
/*!40000 ALTER TABLE `service_categories` DISABLE KEYS */;
INSERT INTO `service_categories` VALUES
(1,'خدمات مو','hair','💇‍♀️','کوتاهی، رنگ، کراتین و مراقبت تخصصی مو',1,'ACTIVE','2026-09-21 09:58:08'),
(2,'خدمات پوست','skin','✨','پاکسازی، فیشیال و جوان‌سازی پوست',2,'ACTIVE','2026-09-21 09:58:08'),
(3,'ناخن','nails','💅','مانیکور، پدیکور و کاشت ناخن',3,'ACTIVE','2026-09-21 09:58:08'),
(4,'میکاپ','makeup','💄','میکاپ عروس، مجلسی و آموزش آرایش',4,'ACTIVE','2026-09-21 09:58:08'),
(5,'اصلاح و ابرو','brows','🪒','اصلاح صورت، طراحی و میکروبلیدینگ ابرو',5,'ACTIVE','2026-09-21 09:58:08');
/*!40000 ALTER TABLE `service_categories` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `service_costs`
--

DROP TABLE IF EXISTS `service_costs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_costs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `service_id` int(10) unsigned NOT NULL,
  `invoice_item_id` bigint(20) unsigned DEFAULT NULL,
  `material_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `labor_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `overhead_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `computed_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sco_service` (`service_id`),
  CONSTRAINT `fk_sco_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_costs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `service_costs` WRITE;
/*!40000 ALTER TABLE `service_costs` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_costs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `service_packages`
--

DROP TABLE IF EXISTS `service_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_packages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `valid_days` smallint(5) unsigned NOT NULL DEFAULT 90,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sp_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_packages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `service_packages` WRITE;
/*!40000 ALTER TABLE `service_packages` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_packages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `service_pricing`
--

DROP TABLE IF EXISTS `service_pricing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_pricing` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `service_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `valid_from` date DEFAULT NULL,
  `valid_to` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_spr_service` (`service_id`),
  CONSTRAINT `fk_spr_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_pricing`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `service_pricing` WRITE;
/*!40000 ALTER TABLE `service_pricing` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_pricing` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `service_recipes`
--

DROP TABLE IF EXISTS `service_recipes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_recipes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `service_id` int(10) unsigned NOT NULL,
  `name` varchar(120) NOT NULL DEFAULT 'دستور پیش‌فرض',
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sr_service` (`service_id`),
  CONSTRAINT `fk_sr_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_recipes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `service_recipes` WRITE;
/*!40000 ALTER TABLE `service_recipes` DISABLE KEYS */;
INSERT INTO `service_recipes` VALUES
(1,2,'مواد رنگ مو','ACTIVE'),
(2,3,'مواد کراتین','ACTIVE'),
(3,7,'مواد کاشت ناخن','ACTIVE');
/*!40000 ALTER TABLE `service_recipes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `short_description` varchar(255) DEFAULT NULL,
  `duration_minutes` smallint(5) unsigned NOT NULL DEFAULT 60,
  `buffer_minutes` smallint(5) unsigned NOT NULL DEFAULT 10,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `commission_type` enum('PERCENT','FIXED','NONE') NOT NULL DEFAULT 'PERCENT',
  `commission_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `loyalty_points` int(10) unsigned NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `gender` enum('FEMALE','MALE','ANY') NOT NULL DEFAULT 'ANY',
  `online_booking` tinyint(1) NOT NULL DEFAULT 1,
  `requires_deposit` tinyint(1) NOT NULL DEFAULT 0,
  `deposit_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `requires_resource` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `meta_title` varchar(180) DEFAULT NULL,
  `meta_description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_slug` (`slug`),
  KEY `idx_services_category` (`category_id`),
  KEY `idx_services_status` (`status`),
  KEY `idx_services_name` (`name`),
  CONSTRAINT `fk_services_category` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES
(1,1,'کوتاهی مو بانوان','hair-cut',NULL,'کوتاهی تخصصی متناسب با فرم صورت',45,10,3500000.00,400000.00,'PERCENT',20.00,30,NULL,'FEMALE',1,0,0.00,1,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(2,1,'رنگ مو و مش','hair-color',NULL,'رنگ‌آمیزی حرفه‌ای با مواد بدون آمونیاک',150,15,12000000.00,3500000.00,'PERCENT',18.00,120,NULL,'FEMALE',1,0,0.00,1,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(3,1,'کراتینه و صافی مو','keratin',NULL,'صاف‌کننده و ترمیم‌کننده تخصصی مو',180,20,18000000.00,5500000.00,'PERCENT',15.00,180,NULL,'FEMALE',1,0,0.00,1,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(4,2,'پاکسازی صورت','facial-cleaning',NULL,'پاکسازی عمیق پوست با دستگاه',60,10,4500000.00,700000.00,'PERCENT',20.00,45,NULL,'FEMALE',1,0,0.00,0,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(5,2,'هیدرافیشیال','hydrafacial',NULL,'آبرسانی و شفافیت فوری پوست',75,15,8500000.00,1800000.00,'PERCENT',18.00,85,NULL,'FEMALE',1,0,0.00,1,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(6,3,'مانیکور و لاک ژل','manicure-gel',NULL,'مانیکور کامل همراه با لاک ژل',60,10,3200000.00,450000.00,'PERCENT',25.00,32,NULL,'FEMALE',1,0,0.00,0,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(7,3,'کاشت ناخن','nail-extension',NULL,'کاشت ناخن با متریال درجه یک',120,15,7500000.00,1500000.00,'PERCENT',22.00,75,NULL,'FEMALE',1,0,0.00,1,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(8,4,'میکاپ عروس','bridal-makeup',NULL,'میکاپ کامل عروس به همراه شینیون',240,30,35000000.00,6000000.00,'PERCENT',20.00,350,NULL,'FEMALE',1,0,0.00,1,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(9,4,'میکاپ مجلسی','party-makeup',NULL,'آرایش مجلسی سبک و ماندگار',90,15,9500000.00,1200000.00,'PERCENT',20.00,95,NULL,'FEMALE',1,0,0.00,0,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(10,5,'اصلاح صورت و ابرو','face-brows',NULL,'بند و ابرو با اصلاح فرم تخصصی',30,10,1800000.00,150000.00,'PERCENT',25.00,18,NULL,'FEMALE',1,0,0.00,0,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL),
(11,5,'میکروبلیدینگ ابرو','microblading',NULL,'طراحی تار به تار ابرو با ماندگاری بالا',120,20,22000000.00,4500000.00,'PERCENT',15.00,220,NULL,'FEMALE',1,0,0.00,1,0,'ACTIVE',NULL,NULL,'2026-09-21 09:58:08','2026-09-21 09:58:08',NULL);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(128) NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `payload` text DEFAULT NULL,
  `last_activity` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sessions_user` (`user_id`),
  KEY `idx_sessions_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES
('05e95b99ae5ab6cdfe2bc780dfe8cd57',1,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/153.0.8010.12 Safari/537.36',NULL,'2026-09-21 13:36:11','2026-09-21 10:06:11'),
('41cfc203e5eaa4b78a77ac53c594d7cf',1,'127.0.0.1','curl/8.14.1',NULL,'2026-09-21 13:33:52','2026-09-21 10:03:52'),
('bac746ca5bff39f845736f4ca18b68cf',1,'127.0.0.1','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/153.0.8010.12 Safari/537.36',NULL,'2026-09-21 13:35:36','2026-09-21 10:05:36');
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `type` enum('STRING','INT','DECIMAL','BOOL','JSON','TEXT') NOT NULL DEFAULT 'STRING',
  `group_name` varchar(50) NOT NULL DEFAULT 'general',
  `label` varchar(150) DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_set_key` (`setting_key`),
  KEY `idx_set_group` (`group_name`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES
(1,'salon_name','سالن زیبایی مریم روشن','STRING','general','نام سالن',1,'2026-09-21 09:58:08'),
(2,'salon_tagline','زیبایی شما، تخصص ما','STRING','general','شعار',1,'2026-09-21 09:58:08'),
(3,'salon_phone','۰۲۱-۸۸۷۷۶۶۵۵','STRING','general','تلفن تماس',1,'2026-09-21 09:58:08'),
(4,'salon_mobile','09121234567','STRING','general','موبایل',1,'2026-09-21 09:58:08'),
(5,'salon_email','info@maryamroshan.ir','STRING','general','ایمیل',1,'2026-09-21 09:58:08'),
(6,'salon_address','تهران، سعادت‌آباد، بلوار دریا، پلاک ۱۲۰','STRING','general','آدرس',1,'2026-09-21 09:58:08'),
(7,'salon_instagram','maryamroshan.salon','STRING','general','اینستاگرام',1,'2026-09-21 09:58:08'),
(8,'currency','تومان','STRING','general','واحد پول',1,'2026-09-21 09:58:08'),
(9,'tax_rate','9','DECIMAL','finance','نرخ مالیات (٪)',0,'2026-09-21 09:58:08'),
(10,'invoice_footer','از اعتماد شما سپاسگزاریم.','TEXT','finance','پاورقی فاکتور',0,'2026-09-21 09:58:08'),
(11,'loyalty_earn_rate','1','DECIMAL','loyalty','امتیاز به ازای هر ۱۰۰۰ تومان',0,'2026-09-21 09:58:08'),
(12,'loyalty_point_value','100','DECIMAL','loyalty','ارزش ریالی هر امتیاز',0,'2026-09-21 09:58:08'),
(13,'loyalty_max_redeem_percent','30','DECIMAL','loyalty','حداکثر درصد پرداخت با امتیاز',0,'2026-09-21 09:58:08'),
(14,'loyalty_birthday_points','200','INT','loyalty','امتیاز هدیه تولد',0,'2026-09-21 09:58:08'),
(15,'loyalty_referral_points','300','INT','loyalty','امتیاز معرفی دوست',0,'2026-09-21 09:58:08'),
(16,'booking_min_lead_minutes','60','INT','booking','حداقل فاصله رزرو (دقیقه)',0,'2026-09-21 09:58:08'),
(17,'booking_max_advance_days','60','INT','booking','حداکثر رزرو آینده (روز)',0,'2026-09-21 09:58:08'),
(18,'reminder_hours_before','24','INT','booking','ارسال یادآوری (ساعت قبل)',0,'2026-09-21 09:58:08'),
(19,'sms_provider','log','STRING','sms','سرویس پیامک',0,'2026-09-21 09:58:08'),
(20,'sms_sender','10008000','STRING','sms','شماره فرستنده',0,'2026-09-21 09:58:08'),
(21,'meta_title','سالن زیبایی مریم روشن | خدمات تخصصی زیبایی در تهران','STRING','seo','عنوان سئو',1,'2026-09-21 09:58:08'),
(22,'meta_description','خدمات تخصصی مو، پوست، ناخن و میکاپ با بهترین متخصصان در سالن زیبایی مریم روشن. رزرو آنلاین نوبت.','TEXT','seo','توضیحات سئو',1,'2026-09-21 09:58:08'),
(23,'ui_default_theme','system','STRING','appearance','حالت نمایش پیش‌فرض (light/dark/system)',1,'2026-09-21 09:58:08'),
(24,'ui_allow_theme_switch','1','BOOL','appearance','اجازه تغییر حالت نمایش به کاربران',1,'2026-09-21 09:58:08'),
(25,'ui_table_density','comfortable','STRING','appearance','چگالی پیش‌فرض جدول‌ها (compact/comfortable)',1,'2026-09-21 09:58:08'),
(26,'ops_live_poll_seconds','15','INT','operations','فاصله بروزرسانی تخته زنده (ثانیه)',0,'2026-09-21 09:58:08'),
(27,'ops_overrun_minutes','10','INT','operations','آستانه هشدار تأخیر پایان کار (دقیقه)',0,'2026-09-21 09:58:08'),
(28,'ops_idle_minutes','20','INT','operations','آستانه هشدار بیکاری پرسنل (دقیقه)',0,'2026-09-21 09:58:08'),
(29,'ops_waiting_minutes','15','INT','operations','آستانه هشدار انتظار مشتری (دقیقه)',0,'2026-09-21 09:58:08'),
(30,'ops_no_checkin_minutes','15','INT','operations','آستانه هشدار عدم ثبت ورود پرسنل (دقیقه)',0,'2026-09-21 09:58:08'),
(31,'ops_notify_chair_free','1','BOOL','operations','ارسال اعلان هنگام آزاد شدن صندلی',0,'2026-09-21 09:58:08'),
(32,'forms_number_prefix','FRM','STRING','forms','پیشوند شماره فرم',0,'2026-09-21 09:58:08'),
(33,'forms_autosave_seconds','45','INT','forms','فاصله ذخیره خودکار پیش‌نویس (ثانیه)',0,'2026-09-21 09:58:08'),
(34,'forms_staff_edit_after_submit','0','BOOL','forms','اجازه ویرایش پرسنل پس از ارسال',0,'2026-09-21 09:58:08'),
(35,'forms_history_retention_days','3650','INT','forms','مدت نگهداری تاریخچه فرم (روز)',0,'2026-09-21 09:58:08'),
(36,'ai_enabled','1','BOOL','ai','فعال بودن لایه هوش مصنوعی',0,'2026-09-21 09:58:21'),
(37,'ai_provider','openai','STRING','ai','ارائه‌دهنده سرویس',0,'2026-09-21 09:58:21'),
(38,'ai_base_url','https://api.openai.com/v1','STRING','ai','آدرس پایه سرویس (سازگار با OpenAI)',0,'2026-09-21 09:58:21'),
(39,'ai_model','gpt-4o-mini','STRING','ai','مدل پیش‌فرض',0,'2026-09-21 09:58:21'),
(40,'ai_timeout_seconds','25','INT','ai','مهلت پاسخ (ثانیه)',0,'2026-09-21 09:58:21'),
(41,'ai_cache_minutes','360','INT','ai','مدت اعتبار حافظه پاسخ (دقیقه)',0,'2026-09-21 09:58:21'),
(42,'ai_daily_budget_usd','5','STRING','ai','سقف هزینه روزانه (دلار)',0,'2026-09-21 09:58:21'),
(43,'ai_send_customer_names','0','BOOL','ai','ارسال نام مشتری به سرویس بیرونی',0,'2026-09-21 09:58:21'),
(44,'offer_lapsed_days','60','INT','ai','offer_lapsed_days',0,'2026-09-21 10:06:32');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `shift_templates`
--

DROP TABLE IF EXISTS `shift_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `shift_templates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_minutes` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shift_templates`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `shift_templates` WRITE;
/*!40000 ALTER TABLE `shift_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `shift_templates` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff`
--

DROP TABLE IF EXISTS `staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `code` varchar(20) NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `job_title` varchar(80) DEFAULT NULL,
  `employment_type` enum('FULL_TIME','PART_TIME','CONTRACT') NOT NULL DEFAULT 'FULL_TIME',
  `hire_date` date DEFAULT NULL,
  `base_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `commission_type` enum('PERCENT','FIXED','TIERED','NONE') NOT NULL DEFAULT 'PERCENT',
  `commission_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `online_booking` tinyint(1) NOT NULL DEFAULT 1,
  `color` varchar(20) NOT NULL DEFAULT '#C9A227',
  `avatar` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `status` enum('ACTIVE','INACTIVE','ON_LEAVE') NOT NULL DEFAULT 'ACTIVE',
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_staff_code` (`code`),
  UNIQUE KEY `uq_staff_mobile` (`mobile`),
  KEY `idx_staff_branch` (`branch_id`),
  KEY `idx_staff_status` (`status`),
  KEY `fk_staff_user` (`user_id`),
  CONSTRAINT `fk_staff_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_staff_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff` WRITE;
/*!40000 ALTER TABLE `staff` DISABLE KEYS */;
INSERT INTO `staff` VALUES
(1,3,'EMP-001','سارا','احمدی','09120000003','sara@maryamroshan.ir',1,'متخصص مو','FULL_TIME','2026-09-21',0.00,'PERCENT',40.00,1,'#C9A227',NULL,NULL,0.00,'ACTIVE',1,'2026-09-21 09:58:48','2026-09-21 09:58:48',NULL);
/*!40000 ALTER TABLE `staff` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff_breaks`
--

DROP TABLE IF EXISTS `staff_breaks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_breaks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `ended_at` datetime DEFAULT NULL,
  `reason` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_break_staff_live` (`staff_id`,`ended_at`),
  CONSTRAINT `fk_break_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_breaks`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff_breaks` WRITE;
/*!40000 ALTER TABLE `staff_breaks` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_breaks` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff_contracts`
--

DROP TABLE IF EXISTS `staff_contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_contracts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `contract_number` varchar(80) DEFAULT NULL,
  `contract_type` varchar(60) DEFAULT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  `status` enum('ACTIVE','EXPIRED','TERMINATED') NOT NULL DEFAULT 'ACTIVE',
  `document_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_contract_expiry` (`ends_on`,`status`),
  KEY `fk_contract_staff` (`staff_id`),
  CONSTRAINT `fk_contract_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_contracts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff_contracts` WRITE;
/*!40000 ALTER TABLE `staff_contracts` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_contracts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff_presence`
--

DROP TABLE IF EXISTS `staff_presence`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_presence` (
  `staff_id` int(10) unsigned NOT NULL,
  `online_status` tinyint(1) NOT NULL DEFAULT 0,
  `last_activity_at` datetime DEFAULT NULL,
  `last_ip` varchar(45) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`staff_id`),
  KEY `idx_presence_activity` (`online_status`,`last_activity_at`),
  CONSTRAINT `fk_presence_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_presence`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff_presence` WRITE;
/*!40000 ALTER TABLE `staff_presence` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_presence` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff_profiles`
--

DROP TABLE IF EXISTS `staff_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_profiles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `national_code` varchar(10) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `emergency_contact` varchar(120) DEFAULT NULL,
  `emergency_phone` varchar(20) DEFAULT NULL,
  `bank_account` varchar(40) DEFAULT NULL,
  `instagram` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_stp_staff` (`staff_id`),
  CONSTRAINT `fk_stp_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_profiles`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff_profiles` WRITE;
/*!40000 ALTER TABLE `staff_profiles` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_profiles` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff_service_sessions`
--

DROP TABLE IF EXISTS `staff_service_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_service_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `service_id` int(10) unsigned DEFAULT NULL,
  `seat_id` int(10) unsigned DEFAULT NULL,
  `started_at` datetime NOT NULL,
  `expected_end_at` datetime DEFAULT NULL,
  `ended_at` datetime DEFAULT NULL,
  `status` enum('ACTIVE','COMPLETED','CANCELLED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_live_session_staff` (`staff_id`,`status`,`started_at`),
  KEY `idx_live_session_appointment` (`appointment_id`),
  KEY `fk_live_session_customer` (`customer_id`),
  KEY `fk_live_session_service` (`service_id`),
  CONSTRAINT `fk_live_session_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_live_session_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_live_session_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_live_session_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_service_sessions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff_service_sessions` WRITE;
/*!40000 ALTER TABLE `staff_service_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_service_sessions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff_services`
--

DROP TABLE IF EXISTS `staff_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_services` (
  `staff_id` int(10) unsigned NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  `custom_price` decimal(12,2) DEFAULT NULL,
  `custom_duration` smallint(5) unsigned DEFAULT NULL,
  `commission_percent` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`staff_id`,`service_id`),
  KEY `idx_sts_service` (`service_id`),
  CONSTRAINT `fk_sts_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sts_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_services`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff_services` WRITE;
/*!40000 ALTER TABLE `staff_services` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_services` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff_shifts`
--

DROP TABLE IF EXISTS `staff_shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_shifts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `shift_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  `status` enum('SCHEDULED','COMPLETED','CANCELLED') NOT NULL DEFAULT 'SCHEDULED',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shift` (`staff_id`,`shift_date`,`start_time`),
  KEY `idx_shift_date` (`shift_date`,`branch_id`),
  KEY `fk_shift_branch` (`branch_id`),
  CONSTRAINT `fk_shift_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_shift_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_shifts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff_shifts` WRITE;
/*!40000 ALTER TABLE `staff_shifts` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_shifts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff_specialties`
--

DROP TABLE IF EXISTS `staff_specialties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_specialties` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `title` varchar(80) NOT NULL,
  `level` enum('JUNIOR','MID','SENIOR','MASTER') NOT NULL DEFAULT 'MID',
  PRIMARY KEY (`id`),
  KEY `idx_ss_staff` (`staff_id`),
  KEY `idx_ss_title` (`title`),
  CONSTRAINT `fk_ss_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_specialties`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff_specialties` WRITE;
/*!40000 ALTER TABLE `staff_specialties` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_specialties` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `staff_weekly_shifts`
--

DROP TABLE IF EXISTS `staff_weekly_shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_weekly_shifts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `staff_id` int(10) unsigned NOT NULL,
  `weekday` tinyint(3) unsigned NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sws` (`staff_id`,`weekday`),
  CONSTRAINT `fk_sws_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_weekly_shifts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `staff_weekly_shifts` WRITE;
/*!40000 ALTER TABLE `staff_weekly_shifts` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_weekly_shifts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `stock_alerts`
--

DROP TABLE IF EXISTS `stock_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_alerts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `branch_id` int(10) unsigned NOT NULL,
  `level` decimal(12,3) NOT NULL,
  `threshold` decimal(12,3) NOT NULL,
  `status` enum('OPEN','RESOLVED') NOT NULL DEFAULT 'OPEN',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sa_status` (`status`,`created_at`),
  KEY `fk_sa_product` (`product_id`),
  CONSTRAINT `fk_sa_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_alerts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `stock_alerts` WRITE;
/*!40000 ALTER TABLE `stock_alerts` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_alerts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `contact_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sup_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `survey_answers`
--

DROP TABLE IF EXISTS `survey_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `survey_answers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `response_id` bigint(20) unsigned NOT NULL,
  `question_id` int(10) unsigned NOT NULL,
  `answer_text` text DEFAULT NULL,
  `answer_value` decimal(6,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sans_response` (`response_id`),
  KEY `fk_sans_question` (`question_id`),
  CONSTRAINT `fk_sans_question` FOREIGN KEY (`question_id`) REFERENCES `survey_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sans_response` FOREIGN KEY (`response_id`) REFERENCES `survey_responses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `survey_answers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `survey_answers` WRITE;
/*!40000 ALTER TABLE `survey_answers` DISABLE KEYS */;
/*!40000 ALTER TABLE `survey_answers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `survey_questions`
--

DROP TABLE IF EXISTS `survey_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `survey_questions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `survey_id` int(10) unsigned NOT NULL,
  `question` varchar(255) NOT NULL,
  `type` enum('RATING','TEXT','CHOICE','NPS') NOT NULL DEFAULT 'RATING',
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options`)),
  `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_sq_survey` (`survey_id`),
  CONSTRAINT `fk_sq_survey` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `survey_questions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `survey_questions` WRITE;
/*!40000 ALTER TABLE `survey_questions` DISABLE KEYS */;
/*!40000 ALTER TABLE `survey_questions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `survey_responses`
--

DROP TABLE IF EXISTS `survey_responses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `survey_responses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `survey_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sres_survey` (`survey_id`,`submitted_at`),
  CONSTRAINT `fk_sres_survey` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `survey_responses`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `survey_responses` WRITE;
/*!40000 ALTER TABLE `survey_responses` DISABLE KEYS */;
/*!40000 ALTER TABLE `survey_responses` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `surveys`
--

DROP TABLE IF EXISTS `surveys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `surveys` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `trigger_event` varchar(60) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `surveys`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `surveys` WRITE;
/*!40000 ALTER TABLE `surveys` DISABLE KEYS */;
/*!40000 ALTER TABLE `surveys` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `taxes`
--

DROP TABLE IF EXISTS `taxes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `taxes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `taxes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `taxes` WRITE;
/*!40000 ALTER TABLE `taxes` DISABLE KEYS */;
/*!40000 ALTER TABLE `taxes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ticket_messages`
--

DROP TABLE IF EXISTS `ticket_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ticket_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `message` text NOT NULL,
  `is_internal` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tm_ticket` (`ticket_id`,`created_at`),
  CONSTRAINT `fk_tm_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_messages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ticket_messages` WRITE;
/*!40000 ALTER TABLE `ticket_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `ticket_messages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `tickets`
--

DROP TABLE IF EXISTS `tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_number` varchar(20) NOT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `subject` varchar(180) NOT NULL,
  `category` varchar(60) DEFAULT NULL,
  `priority` enum('LOW','NORMAL','HIGH','URGENT') NOT NULL DEFAULT 'NORMAL',
  `status` enum('OPEN','IN_PROGRESS','WAITING','RESOLVED','CLOSED') NOT NULL DEFAULT 'OPEN',
  `assigned_to` int(10) unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tick_number` (`ticket_number`),
  KEY `idx_tick_status` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `tickets` WRITE;
/*!40000 ALTER TABLE `tickets` DISABLE KEYS */;
/*!40000 ALTER TABLE `tickets` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `two_factor_auth`
--

DROP TABLE IF EXISTS `two_factor_auth`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `two_factor_auth` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `channel` enum('SMS','EMAIL','TOTP') NOT NULL DEFAULT 'SMS',
  `code_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `consumed_at` datetime DEFAULT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tfa_user` (`user_id`,`expires_at`),
  CONSTRAINT `fk_tfa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `two_factor_auth`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `two_factor_auth` WRITE;
/*!40000 ALTER TABLE `two_factor_auth` DISABLE KEYS */;
/*!40000 ALTER TABLE `two_factor_auth` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `user_notifications`
--

DROP TABLE IF EXISTS `user_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `notification_id` bigint(20) unsigned NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `status` enum('UNREAD','READ','ARCHIVED') NOT NULL DEFAULT 'UNREAD',
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_un_user` (`user_id`,`status`,`created_at`),
  KEY `idx_un_customer` (`customer_id`,`status`,`created_at`),
  KEY `fk_un_notification` (`notification_id`),
  CONSTRAINT `fk_un_notification` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_notifications`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `user_notifications` WRITE;
/*!40000 ALTER TABLE `user_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_notifications` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `user_preferences`
--

DROP TABLE IF EXISTS `user_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_preferences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `pref_key` varchar(60) NOT NULL,
  `pref_value` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_userpref` (`user_id`,`pref_key`),
  KEY `idx_userpref_user` (`user_id`),
  CONSTRAINT `fk_userpref_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_preferences`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `user_preferences` WRITE;
/*!40000 ALTER TABLE `user_preferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_preferences` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `user_roles`
--

DROP TABLE IF EXISTS `user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_roles` (
  `user_id` int(10) unsigned NOT NULL,
  `role_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `idx_ur_role` (`role_id`),
  CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_roles`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `user_roles` WRITE;
/*!40000 ALTER TABLE `user_roles` DISABLE KEYS */;
INSERT INTO `user_roles` VALUES
(1,1),
(2,2),
(3,5);
/*!40000 ALTER TABLE `user_roles` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `mobile` varchar(15) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE','SUSPENDED') NOT NULL DEFAULT 'ACTIVE',
  `branch_id` int(10) unsigned DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `remember_token` varchar(255) DEFAULT NULL,
  `remember_expires_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_mobile` (`mobile`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_status` (`status`),
  KEY `idx_users_branch` (`branch_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'مدیر','ارشد','09120000001','super@maryamroshan.ir','$argon2i$v=19$m=65536,t=4,p=1$R0xscFRpanVoRFhZSGc1YQ$sLtsBQqLk6Z7YGT568CdpVivmCHsgUXLPu8jl4QN9u0',NULL,'ACTIVE',1,'2026-09-21 13:36:11','127.0.0.1',NULL,0,0,NULL,NULL,'2026-09-21 09:58:48','2026-09-21 10:06:11',NULL),
(2,'مدیر','سالن','09120000002','admin@maryamroshan.ir','$argon2i$v=19$m=65536,t=4,p=1$LlZMVWtmRk02RFJYV3ZwVA$0v/NU9pujhOn5fFbh6MGmPCPLfSgNME5sa9FMkYM9dQ',NULL,'ACTIVE',1,NULL,NULL,NULL,0,0,NULL,NULL,'2026-09-21 09:58:48','2026-09-21 09:58:48',NULL),
(3,'سارا','احمدی','09120000003','sara@maryamroshan.ir','$argon2i$v=19$m=65536,t=4,p=1$aTZwN0ExcEprLzlwajVLNw$kzE+ozF5+/sic59bEhXMVSGxezwI523X9q2WjHGDfJo',NULL,'ACTIVE',1,NULL,NULL,NULL,0,0,NULL,NULL,'2026-09-21 09:58:48','2026-09-21 09:58:48',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `waitlist`
--

DROP TABLE IF EXISTS `waitlist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `waitlist` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `service_id` int(10) unsigned DEFAULT NULL,
  `staff_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `preferred_date` date DEFAULT NULL,
  `preferred_time_from` time DEFAULT NULL,
  `preferred_time_to` time DEFAULT NULL,
  `status` enum('WAITING','NOTIFIED','BOOKED','EXPIRED') NOT NULL DEFAULT 'WAITING',
  `priority` enum('LOW','NORMAL','HIGH','URGENT') NOT NULL DEFAULT 'NORMAL',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `notified_at` datetime DEFAULT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_wl_status` (`status`,`preferred_date`),
  KEY `fk_wl_customer` (`customer_id`),
  KEY `idx_crm_wl_status_created` (`status`,`created_at`),
  CONSTRAINT `fk_wl_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `waitlist`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `waitlist` WRITE;
/*!40000 ALTER TABLE `waitlist` DISABLE KEYS */;
/*!40000 ALTER TABLE `waitlist` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `wallet_accounts`
--

DROP TABLE IF EXISTS `wallet_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wallet_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('ACTIVE','FROZEN') NOT NULL DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wa_customer` (`customer_id`),
  CONSTRAINT `fk_wa_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wallet_accounts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `wallet_accounts` WRITE;
/*!40000 ALTER TABLE `wallet_accounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `wallet_accounts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `wallet_transactions`
--

DROP TABLE IF EXISTS `wallet_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wallet_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `wallet_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `type` enum('CREDIT','DEBIT') NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `balance_after` decimal(14,2) NOT NULL DEFAULT 0.00,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_wt_wallet` (`wallet_id`,`created_at`),
  KEY `idx_wt_customer` (`customer_id`,`created_at`),
  CONSTRAINT `fk_wt_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallet_accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wallet_transactions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `wallet_transactions` WRITE;
/*!40000 ALTER TABLE `wallet_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `wallet_transactions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `webhooks`
--

DROP TABLE IF EXISTS `webhooks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `webhooks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `event` varchar(60) NOT NULL,
  `url` varchar(255) NOT NULL,
  `secret` varchar(120) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `last_fired_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_wh_event` (`event`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `webhooks`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `webhooks` WRITE;
/*!40000 ALTER TABLE `webhooks` DISABLE KEYS */;
/*!40000 ALTER TABLE `webhooks` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `wf_request_history`
--

DROP TABLE IF EXISTS `wf_request_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wf_request_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned NOT NULL,
  `step_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `from_status` varchar(20) DEFAULT NULL,
  `to_status` varchar(20) DEFAULT NULL,
  `comment` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_wfh_request` (`request_id`,`id`),
  KEY `idx_wfh_action` (`action`,`created_at`),
  CONSTRAINT `fk_wfh_request` FOREIGN KEY (`request_id`) REFERENCES `wf_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wf_request_history`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `wf_request_history` WRITE;
/*!40000 ALTER TABLE `wf_request_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `wf_request_history` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `wf_request_steps`
--

DROP TABLE IF EXISTS `wf_request_steps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wf_request_steps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned NOT NULL,
  `step_order` tinyint(3) unsigned NOT NULL,
  `role_slug` varchar(50) NOT NULL,
  `title` varchar(120) DEFAULT NULL,
  `approver_id` int(10) unsigned DEFAULT NULL,
  `decision` enum('PENDING','APPROVED','REJECTED','SKIPPED') NOT NULL DEFAULT 'PENDING',
  `comment` varchar(500) DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wfs_step` (`request_id`,`step_order`),
  KEY `idx_wfs_decision` (`decision`,`role_slug`),
  CONSTRAINT `fk_wfs_request` FOREIGN KEY (`request_id`) REFERENCES `wf_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wf_request_steps`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `wf_request_steps` WRITE;
/*!40000 ALTER TABLE `wf_request_steps` DISABLE KEYS */;
/*!40000 ALTER TABLE `wf_request_steps` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `wf_requests`
--

DROP TABLE IF EXISTS `wf_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wf_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_number` varchar(25) NOT NULL,
  `type` enum('DISCOUNT','REFUND','PRICE_CHANGE','LEAVE','PURCHASE') NOT NULL,
  `title` varchar(160) NOT NULL,
  `description` varchar(1000) DEFAULT NULL,
  `requester_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `payload` text DEFAULT NULL,
  `amount` decimal(14,2) DEFAULT NULL,
  `status` enum('DRAFT','PENDING','APPROVED','REJECTED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `current_step` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wfr_number` (`request_number`),
  KEY `idx_wfr_status` (`status`,`created_at`),
  KEY `idx_wfr_type` (`type`,`status`),
  KEY `idx_wfr_requester` (`requester_id`),
  KEY `idx_wfr_branch` (`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wf_requests`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `wf_requests` WRITE;
/*!40000 ALTER TABLE `wf_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `wf_requests` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Dumping routines for database 'maryam_roshan'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-09-21 10:18:28
