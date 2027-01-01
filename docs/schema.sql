
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `checkin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `checkin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rider_id` int NOT NULL,
  `event_id` int NOT NULL,
  `control_number` int NOT NULL,
  `time` datetime NOT NULL,
  `preride` tinyint(1) NOT NULL DEFAULT '0',
  `comment` text NOT NULL,
  `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_rider_control` (`event_id`,`rider_id`,`control_number`),
  KEY `rider_event` (`rider_id`,`event_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=19453 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `country`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `country` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` char(2) NOT NULL,
  `fullname` tinytext NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `CODE` (`code`),
  UNIQUE KEY `fullname` (`fullname`(255))
) ENGINE=MyISAM AUTO_INCREMENT=250 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `event`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event` (
  `id` int NOT NULL AUTO_INCREMENT,
  `region_id` int NOT NULL,
  `organizer_id` int DEFAULT NULL,
  `sanction` enum('ACP','RUSA','RM') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `type` enum('brevet','populaire') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'brevet',
  `status` set('hidden','canceled','suspended') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'hidden',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `info_url` tinytext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `route_url` tinytext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `cue_version` int NOT NULL DEFAULT '0',
  `distance` int NOT NULL,
  `gravel_distance` int NOT NULL DEFAULT '0',
  `start_datetime` datetime DEFAULT NULL,
  `start_city` tinytext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `start_state_id` int NOT NULL,
  `start_country_id` int NOT NULL DEFAULT '236',
  `emergency_contact` tinytext NOT NULL,
  `emergency_phone` tinytext NOT NULL,
  `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_changed` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `region` (`region_id`),
  KEY `idx_event_organizer` (`organizer_id`),
  CONSTRAINT `fk_event_organizer_user` FOREIGN KEY (`organizer_id`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=594 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `event_waiver_context`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_waiver_context` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_code` varchar(64) NOT NULL,
  `club_acp_code` varchar(16) NOT NULL,
  `event_name` varchar(255) NOT NULL,
  `event_start_at` datetime NOT NULL,
  `event_timezone_name` varchar(64) NOT NULL,
  `organizing_club` varchar(255) NOT NULL,
  `indemnified_party_id` varchar(64) NOT NULL,
  `template_name` varchar(128) NOT NULL,
  `revision` varchar(64) NOT NULL,
  `template_sha256` char(64) NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_event_waiver_context_event_code` (`event_code`),
  KEY `ix_event_waiver_context_club` (`club_acp_code`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_password_reset_user` (`user_id`),
  UNIQUE KEY `uq_password_reset_token` (`token_hash`),
  KEY `idx_password_reset_expires` (`expires`),
  CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_password_reset_expiry` CHECK ((`expires` > `created`))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `rba`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rba` (
  `id` int NOT NULL AUTO_INCREMENT,
  `region_id` int NOT NULL,
  `user_id` int NOT NULL,
  `contact_enable` tinyint(1) NOT NULL DEFAULT '0',
  `contact_marker` tinyint GENERATED ALWAYS AS (if(`contact_enable`,1,NULL)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `region_user` (`user_id`,`region_id`),
  UNIQUE KEY `one_contact_per_region` (`region_id`,`contact_marker`),
  KEY `region` (`region_id`),
  KEY `user` (`user_id`),
  CONSTRAINT `chk_rba_contact` CHECK ((`contact_enable` in (0,1)))
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `region`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `region` (
  `id` int NOT NULL,
  `state_id` int NOT NULL,
  `country_id` int NOT NULL DEFAULT '236',
  `event_timezone_name` tinytext NOT NULL,
  `waiver_api_key_hash` varchar(255) DEFAULT NULL,
  `region_name` char(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `club_name` tinytext NOT NULL,
  `website_url` tinytext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci,
  `icon_url` tinytext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci,
  `style_html` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci,
  `header_html` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci,
  `footer_html` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci,
  `epp_secret` tinytext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci,
  `options` set('rusa') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role` varchar(64) NOT NULL,
  `title` varchar(128) NOT NULL,
  `description` text,
  `user_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role` (`role`),
  KEY `idx_role_user` (`user_id`),
  CONSTRAINT `fk_role_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roster`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roster` (
  `id` int NOT NULL AUTO_INCREMENT,
  `event_id` int NOT NULL,
  `rider_id` int NOT NULL,
  `first_name` tinytext NOT NULL,
  `last_name` tinytext NOT NULL,
  `result` enum('finish','dns','dnf','dnqLate','dnqSkippd','dnqScrambled','active','dnq','unknown') CHARACTER SET latin1 COLLATE latin1_swedish_ci DEFAULT NULL,
  `elapsed_time` time DEFAULT NULL,
  `comment` tinytext NOT NULL,
  `created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_change` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_member` (`event_id`,`rider_id`)
) ENGINE=MyISAM AUTO_INCREMENT=5039 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `rusa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rusa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rusa_id` int NOT NULL,
  `expires` date NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `city` tinytext NOT NULL,
  `state` char(2) NOT NULL,
  `country` char(2) NOT NULL,
  `club` tinytext NOT NULL,
  `club_id` int NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rusa_id` (`rusa_id`),
  KEY `last_name` (`last_name`),
  KEY `club_id` (`club_id`),
  KEY `first_name` (`first_name`),
  KEY `first_last` (`first_name`,`last_name`)
) ENGINE=MyISAM AUTO_INCREMENT=36281 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `state`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `state` (
  `id` int NOT NULL AUTO_INCREMENT,
  `code` char(2) NOT NULL,
  `fullname` tinytext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=54 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user` (
  `id` int NOT NULL AUTO_INCREMENT,
  `first` tinytext NOT NULL,
  `last` tinytext NOT NULL,
  `email` char(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `phone` varchar(64) DEFAULT NULL,
  `password_hash` tinytext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `privilege` set('superuser') DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_index` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=113 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `waiver`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `waiver` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `session_id` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `event_waiver_context_id` bigint unsigned NOT NULL,
  `participant_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `participant_name` varchar(256) NOT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `status` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `document_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `document_key` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `document_sha256` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `callback_url` varchar(2048) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_id_index` (`session_id`),
  UNIQUE KEY `uq_waiver_event_participant` (`event_waiver_context_id`,`participant_id`),
  KEY `ix_waiver_event_context` (`event_waiver_context_id`),
  CONSTRAINT `fk_waiver_event_context` FOREIGN KEY (`event_waiver_context_id`) REFERENCES `event_waiver_context` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `waiver_access_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `waiver_access_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `waiver_id` bigint unsigned NOT NULL,
  `method` varchar(32) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(1024) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_waiver_access_log_waiver` (`waiver_id`),
  KEY `ix_waiver_access_log_method` (`method`),
  CONSTRAINT `fk_waiver_access_log_waiver` FOREIGN KEY (`waiver_id`) REFERENCES `waiver` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `xtz`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `xtz` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` tinytext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

