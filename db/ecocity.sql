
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
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `details` json DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `directions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `directions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `directions_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `directions` WRITE;
/*!40000 ALTER TABLE `directions` DISABLE KEYS */;
INSERT INTO `directions` VALUES (2,'водоёмы'),(4,'озеленение'),(1,'парки и скверы'),(3,'улицы');
/*!40000 ALTER TABLE `directions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `event_registration_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registration_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_registration_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `attended` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `erm_unique` (`event_registration_id`,`user_id`),
  KEY `event_registration_members_user_id_foreign` (`user_id`),
  KEY `event_registration_members_attended_index` (`attended`),
  CONSTRAINT `event_registration_members_event_registration_id_foreign` FOREIGN KEY (`event_registration_id`) REFERENCES `event_registrations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_registration_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `event_registration_members` WRITE;
/*!40000 ALTER TABLE `event_registration_members` DISABLE KEYS */;
INSERT INTO `event_registration_members` VALUES (1,1,3,NULL),(2,1,4,NULL),(3,1,5,NULL),(4,1,6,NULL),(5,1,7,NULL),(6,2,8,NULL),(7,2,9,NULL),(8,2,10,NULL),(9,2,11,NULL),(10,2,12,NULL),(11,2,13,NULL),(12,2,14,NULL),(13,3,15,NULL),(14,3,16,NULL),(15,3,17,NULL),(16,3,18,NULL),(17,3,19,NULL),(18,3,20,NULL),(19,3,21,NULL),(20,3,22,NULL),(21,4,15,NULL),(22,4,16,NULL),(23,4,17,NULL),(24,4,18,NULL),(25,4,19,NULL),(26,4,20,NULL),(27,4,21,NULL),(28,4,22,NULL),(29,5,3,NULL),(30,5,4,NULL),(31,5,5,NULL),(32,5,6,NULL),(33,5,7,NULL),(34,6,23,NULL),(35,6,24,NULL),(36,6,25,NULL),(37,7,26,NULL),(38,7,27,NULL),(39,8,3,1),(40,8,4,1),(41,8,5,1),(42,8,6,1),(43,9,15,1),(44,9,16,1),(45,9,17,1),(46,9,18,1),(47,9,19,1),(48,9,20,1),(49,9,21,0),(50,9,22,0),(51,10,8,NULL),(52,10,9,NULL),(53,10,10,NULL),(54,10,11,NULL),(55,10,12,NULL),(56,10,13,NULL),(57,10,14,NULL);
/*!40000 ALTER TABLE `event_registration_members` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `team_id` bigint unsigned NOT NULL,
  `status` enum('confirmed','waitlist','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cancel_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active_team_id` bigint unsigned GENERATED ALWAYS AS (if((`status` <> _utf8mb4'cancelled'),`team_id`,NULL)) VIRTUAL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_registrations_event_id_active_team_id_unique` (`event_id`,`active_team_id`),
  KEY `event_registrations_team_id_foreign` (`team_id`),
  KEY `event_registrations_status_index` (`status`),
  CONSTRAINT `event_registrations_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`),
  CONSTRAINT `event_registrations_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
INSERT INTO `event_registrations` (`id`, `event_id`, `team_id`, `status`, `cancel_reason`, `created_at`, `updated_at`) VALUES (1,1,1,'confirmed',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(2,1,2,'confirmed',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(3,2,3,'confirmed',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(4,3,3,'confirmed',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(5,3,1,'waitlist',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(6,4,4,'confirmed',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(7,4,5,'confirmed',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(8,5,1,'confirmed',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(9,5,3,'confirmed',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(10,6,2,'cancelled','Отменена в связи с отменой мероприятия','2026-12-29 04:30:44','2026-12-29 04:30:44');
/*!40000 ALTER TABLE `event_registrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `event_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_status_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `from_status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `event_status_histories_event_id_foreign` (`event_id`),
  KEY `event_status_histories_user_id_foreign` (`user_id`),
  CONSTRAINT `event_status_histories_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_status_histories_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `event_status_histories` WRITE;
/*!40000 ALTER TABLE `event_status_histories` DISABLE KEYS */;
INSERT INTO `event_status_histories` VALUES (1,4,1,NULL,'draft',NULL,'2026-11-19 04:30:44'),(2,4,1,'draft','registration_open',NULL,'2026-11-20 04:30:44'),(3,4,1,'registration_open','registration_closed',NULL,'2026-11-21 04:30:44'),(4,5,1,NULL,'draft',NULL,'2026-11-19 04:30:44'),(5,5,1,'draft','registration_open',NULL,'2026-11-20 04:30:44'),(6,5,1,'registration_open','registration_closed',NULL,'2026-11-21 04:30:44'),(7,5,1,'registration_closed','completed',NULL,'2026-11-22 04:30:44'),(8,6,1,NULL,'draft',NULL,'2026-11-19 04:30:44'),(9,6,1,'draft','registration_open',NULL,'2026-11-20 04:30:44'),(10,6,1,'registration_open','cancelled','Неблагоприятный прогноз погоды: штормовое предупреждение','2026-11-21 04:30:44');
/*!40000 ALTER TABLE `event_status_histories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `direction_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','registration_open','registration_closed','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `registration_starts_at` datetime NOT NULL,
  `registration_ends_at` datetime NOT NULL,
  `max_participants` int unsigned NOT NULL,
  `cancel_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `events_direction_id_foreign` (`direction_id`),
  KEY `events_status_index` (`status`),
  KEY `events_starts_at_index` (`starts_at`),
  CONSTRAINT `events_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`),
  CONSTRAINT `chk_events_limit` CHECK ((`max_participants` > 0)),
  CONSTRAINT `chk_events_reg` CHECK ((`registration_ends_at` >= `registration_starts_at`)),
  CONSTRAINT `chk_events_time` CHECK ((`ends_at` > `starts_at`))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,1,'Субботник в Центральном парке','Субботник в Центральном парке. Присоединяйтесь всей командой: инвентарь и перчатки выдаются на месте.','Астана, Субботник в Центральном парке',NULL,'registration_open','2027-01-05 05:00:00','2027-01-05 09:00:00','2026-12-23 19:00:00','2027-01-03 18:59:00',20,NULL,1,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(2,2,'Очистка берега реки Есиль','Очистка берега реки Есиль. Присоединяйтесь всей командой: инвентарь и перчатки выдаются на месте.','Астана, Очистка берега реки Есиль',NULL,'registration_open','2027-01-05 08:00:00','2027-01-05 12:00:00','2026-12-23 19:00:00','2027-01-04 18:59:00',15,NULL,1,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(3,3,'Чистые улицы Старого города','Чистые улицы Старого города. Присоединяйтесь всей командой: инвентарь и перчатки выдаются на месте.','Астана, Чистые улицы Старого города',NULL,'registration_open','2027-01-10 04:00:00','2027-01-10 07:00:00','2026-12-25 19:00:00','2027-01-08 18:59:00',10,NULL,1,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(4,4,'Высадка деревьев в сквере Победы','Высадка деревьев в сквере Победы. Присоединяйтесь всей командой: инвентарь и перчатки выдаются на месте.','Астана, Высадка деревьев в сквере Победы',NULL,'registration_closed','2026-12-31 05:00:00','2026-12-31 10:00:00','2026-12-18 19:00:00','2026-12-28 18:59:00',30,NULL,1,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(5,2,'Весенняя уборка набережной','Весенняя уборка набережной. Присоединяйтесь всей командой: инвентарь и перчатки выдаются на месте.','Астана, Весенняя уборка набережной',NULL,'completed','2026-12-09 05:00:00','2026-12-09 08:00:00','2026-11-23 19:00:00','2026-12-07 18:59:00',25,NULL,1,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(6,3,'Эко-марафон','Эко-марафон. Присоединяйтесь всей командой: инвентарь и перчатки выдаются на месте.','Астана, Эко-марафон',NULL,'cancelled','2027-01-13 03:00:00','2027-01-13 07:00:00','2026-12-18 19:00:00','2027-01-08 18:59:00',50,'Неблагоприятный прогноз погоды: штормовое предупреждение',1,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(7,4,'Озеленение школьного двора','Озеленение школьного двора. Присоединяйтесь всей командой: инвентарь и перчатки выдаются на месте.','Астана, Озеленение школьного двора',NULL,'draft','2027-01-28 05:00:00','2027-01-28 08:00:00','2027-01-02 19:00:00','2027-01-23 18:59:00',20,NULL,1,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(8,1,'Уборка лесопарка','Уборка лесопарка. Присоединяйтесь всей командой: инвентарь и перчатки выдаются на месте.','Астана, Уборка лесопарка',NULL,'registration_open','2027-01-23 05:00:00','2027-01-23 09:00:00','2026-12-30 19:00:00','2027-01-18 18:59:00',40,NULL,1,'2026-12-29 04:30:44','2026-12-29 04:30:44');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_reserved_at_available_at_index` (`queue`,`reserved_at`,`available_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000000_create_ecocity_tables',1),(5,'2026_01_02_000000_add_description_to_teams_table',1),(6,'2026_01_02_000001_make_status_history_user_nullable',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('241ffa02-343a-403c-bde6-795fc99cef70','demo','App\\Models\\User',3,'{\"message\":\"Уведомление команды «Зелёный патруль»\"}',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),('43302e54-ce5b-4fde-bcad-cfdedfec784a','demo','App\\Models\\User',3,'{\"message\":\"Уведомление команды «Зелёный патруль»\"}',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),('79f38f9f-3b66-44a6-9307-dc033a99f5cb','demo','App\\Models\\User',3,'{\"message\":\"Уведомление команды «Зелёный патруль»\"}','2026-12-29 04:30:44','2026-12-29 04:30:44','2026-12-29 04:30:44');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `team_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` enum('pending','approved','rejected','withdrawn','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reviewed_at` datetime DEFAULT NULL,
  `pending_user_id` bigint unsigned GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),`user_id`,NULL)) VIRTUAL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_applications_team_id_pending_user_id_unique` (`team_id`,`pending_user_id`),
  KEY `team_applications_user_id_foreign` (`user_id`),
  KEY `team_applications_status_index` (`status`),
  CONSTRAINT `team_applications_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`),
  CONSTRAINT `team_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `team_applications` WRITE;
/*!40000 ALTER TABLE `team_applications` DISABLE KEYS */;
INSERT INTO `team_applications` (`id`, `team_id`, `user_id`, `status`, `reviewed_at`, `created_at`, `updated_at`) VALUES (1,4,29,'pending',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(2,1,30,'pending',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(3,3,30,'pending',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(4,2,31,'rejected','2026-12-29 02:30:44','2026-12-29 04:30:44','2026-12-29 04:30:44');
/*!40000 ALTER TABLE `team_applications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `team_invites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_invites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_uses` int unsigned NOT NULL,
  `uses` int unsigned NOT NULL DEFAULT '0',
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_invites_token_hash_unique` (`token_hash`),
  KEY `team_invites_team_id_foreign` (`team_id`),
  KEY `team_invites_created_by_foreign` (`created_by`),
  KEY `team_invites_expires_at_index` (`expires_at`),
  CONSTRAINT `team_invites_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `team_invites_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `team_invites` WRITE;
/*!40000 ALTER TABLE `team_invites` DISABLE KEYS */;
INSERT INTO `team_invites` VALUES (1,2,8,'cbd8f1b417015a1fc501b5f27bf3ec16a9d7bf1339ee6a2d7010785cbfd72049',5,0,'2027-01-01 04:30:44',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(2,2,8,'81c799a9f61191b9b7fd95abc388644848070f5c6e54e6716675239ea526ae04',5,0,'2026-12-29 03:30:44',NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44');
/*!40000 ALTER TABLE `team_invites` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `team_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `is_captain` tinyint(1) NOT NULL DEFAULT '0',
  `joined_at` datetime NOT NULL,
  `left_at` datetime DEFAULT NULL,
  `leave_reason` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `active_user_id` bigint unsigned GENERATED ALWAYS AS (if((`left_at` is null),`user_id`,NULL)) VIRTUAL,
  `captain_team_id` bigint unsigned GENERATED ALWAYS AS (if(((`left_at` is null) and (`is_captain` = 1)),`team_id`,NULL)) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `team_members_active_user_id_unique` (`active_user_id`),
  UNIQUE KEY `team_members_captain_team_id_unique` (`captain_team_id`),
  KEY `team_members_team_id_foreign` (`team_id`),
  KEY `team_members_user_id_foreign` (`user_id`),
  CONSTRAINT `team_members_team_id_foreign` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`),
  CONSTRAINT `team_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` (`id`, `team_id`, `user_id`, `is_captain`, `joined_at`, `left_at`, `leave_reason`) VALUES (1,1,3,1,'2026-11-19 04:30:44',NULL,NULL),(2,1,4,0,'2026-11-19 04:30:44',NULL,NULL),(3,1,5,0,'2026-11-19 04:30:44',NULL,NULL),(4,1,6,0,'2026-11-19 04:30:44',NULL,NULL),(5,1,7,0,'2026-12-19 04:30:44',NULL,NULL),(6,2,8,1,'2026-11-19 04:30:44',NULL,NULL),(7,2,9,0,'2026-11-19 04:30:44',NULL,NULL),(8,2,10,0,'2026-11-19 04:30:44',NULL,NULL),(9,2,11,0,'2026-11-19 04:30:44',NULL,NULL),(10,2,12,0,'2026-11-19 04:30:44',NULL,NULL),(11,2,13,0,'2026-11-19 04:30:44',NULL,NULL),(12,2,14,0,'2026-11-19 04:30:44',NULL,NULL),(13,3,15,1,'2026-11-19 04:30:44',NULL,NULL),(14,3,16,0,'2026-11-19 04:30:44',NULL,NULL),(15,3,17,0,'2026-11-19 04:30:44',NULL,NULL),(16,3,18,0,'2026-11-19 04:30:44',NULL,NULL),(17,3,19,0,'2026-11-19 04:30:44',NULL,NULL),(18,3,20,0,'2026-11-19 04:30:44',NULL,NULL),(19,3,21,0,'2026-11-19 04:30:44',NULL,NULL),(20,3,22,0,'2026-11-19 04:30:44',NULL,NULL),(21,4,23,1,'2026-11-19 04:30:44',NULL,NULL),(22,4,24,0,'2026-11-19 04:30:44',NULL,NULL),(23,4,25,0,'2026-11-19 04:30:44',NULL,NULL),(24,5,26,1,'2026-11-19 04:30:44',NULL,NULL),(25,5,27,0,'2026-11-19 04:30:44',NULL,NULL),(26,6,28,1,'2026-11-19 04:30:44',NULL,NULL),(27,7,29,0,'2026-10-30 04:30:44','2026-11-29 04:30:44','disbanded');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(2000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disbanded_at` datetime DEFAULT NULL,
  `active_name` varchar(100) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`disbanded_at` is null),lower(trim(regexp_replace(`name`,_utf8mb4'[[:space:]]+',_utf8mb4' '))),NULL)) VIRTUAL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_active_name_unique` (`active_name`),
  KEY `teams_disbanded_at_index` (`disbanded_at`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `teams` WRITE;
/*!40000 ALTER TABLE `teams` DISABLE KEYS */;
INSERT INTO `teams` (`id`, `name`, `description`, `disbanded_at`, `created_at`, `updated_at`) VALUES (1,'Зелёный патруль',NULL,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(2,'Чистый берег',NULL,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(3,'Эко-десант',NULL,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(4,'Листопад',NULL,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(5,'Городские садовники',NULL,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(6,'Одиночка',NULL,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(7,'Старая гвардия',NULL,'2026-11-29 04:30:44','2026-12-29 04:30:44','2026-12-29 04:30:44');
/*!40000 ALTER TABLE `teams` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `is_blocked` tinyint(1) NOT NULL DEFAULT '0',
  `blocked_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_created_at_index` (`created_at`),
  KEY `users_name_index` (`name`),
  KEY `users_is_blocked_index` (`is_blocked`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Администратор EcoCity','admin@ecocity.wsk','+77000000001','$2y$12$aTEb/beu0Lsyo04tBfWV8OdUwLYPaBp6C75R6zTOd4Vp1123zHbPu','admin',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(2,'Второй администратор','admin2@ecocity.wsk','+77000000002','$2y$12$fHnA3Tu95tCe4iyGH3ZUj.VweQbLhyEl89Ep/1N51NnlRl7DG4OEC','admin',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(3,'Айдар Сапаров','user01@ecocity.wsk','+77011000001','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(4,'Алия Нурланова','user02@ecocity.wsk','+77011000002','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(5,'Данияр Ахметов','user03@ecocity.wsk','+77011000003','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(6,'Мадина Касымова','user04@ecocity.wsk','+77011000004','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(7,'Ерлан Жумабеков','user05@ecocity.wsk','+77011000005','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(8,'Анна Ким','user06@ecocity.wsk','+77011000006','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(9,'Тимур Оспанов','user07@ecocity.wsk','+77011000007','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(10,'Дина Сеитова','user08@ecocity.wsk','+77011000008','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(11,'Руслан Исаев','user09@ecocity.wsk','+77011000009','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(12,'Жанна Абенова','user10@ecocity.wsk','+77011000010','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(13,'Арман Тулегенов','user11@ecocity.wsk','+77011000011','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(14,'Ольга Петрова','user12@ecocity.wsk','+77011000012','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(15,'Нурсултан Беков','user13@ecocity.wsk','+77011000013','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(16,'Камила Ержанова','user14@ecocity.wsk','+77011000014','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(17,'Максим Волков','user15@ecocity.wsk','+77011000015','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(18,'Асель Муканова','user16@ecocity.wsk','+77011000016','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(19,'Илья Смирнов','user17@ecocity.wsk','+77011000017','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(20,'Гульнара Садыкова','user18@ecocity.wsk','+77011000018','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(21,'Санжар Омаров','user19@ecocity.wsk','+77011000019','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(22,'Инкар Байжанова','user20@ecocity.wsk','+77011000020','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(23,'Артём Ли','user21@ecocity.wsk','+77011000021','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(24,'Салтанат Кенжеева','user22@ecocity.wsk','+77011000022','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(25,'Бауыржан Алиев','user23@ecocity.wsk','+77011000023','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(26,'Мария Иванова','user24@ecocity.wsk','+77011000024','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(27,'Олжас Рахимов','user25@ecocity.wsk','+77011000025','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(28,'Томирис Есенова','user26@ecocity.wsk','+77011000026','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(29,'Дмитрий Орлов','user27@ecocity.wsk','+77011000027','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(30,'Айгерим Султанова','user28@ecocity.wsk','+77011000028','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(31,'Ермек Досанов','user29@ecocity.wsk','+77011000029','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',0,NULL,0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(32,'Виктор Павлов','user30@ecocity.wsk','+77011000030','$2y$12$pvaSdBjICGF9XrHtaRgc2eCmL.qlgDmLiP1mh/zBrszgJI3J5SCpS','user',1,'Нарушение правил сообщества',0,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `volunteer_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `volunteer_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `format` enum('individual','team') COLLATE utf8mb4_unicode_ci NOT NULL,
  `team_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direction_id` bigint unsigned NOT NULL,
  `availability` json NOT NULL,
  `comment` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reject_reason` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `pending_email` varchar(255) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS (if((`status` = _utf8mb4'pending'),lower(`email`),NULL)) VIRTUAL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `volunteer_applications_pending_email_unique` (`pending_email`),
  KEY `volunteer_applications_direction_id_foreign` (`direction_id`),
  KEY `volunteer_applications_user_id_foreign` (`user_id`),
  KEY `volunteer_applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `volunteer_applications_name_index` (`name`),
  KEY `volunteer_applications_email_index` (`email`),
  KEY `volunteer_applications_status_index` (`status`),
  CONSTRAINT `volunteer_applications_direction_id_foreign` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`),
  CONSTRAINT `volunteer_applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `volunteer_applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `volunteer_applications` WRITE;
/*!40000 ALTER TABLE `volunteer_applications` DISABLE KEYS */;
INSERT INTO `volunteer_applications` (`id`, `name`, `email`, `phone`, `format`, `team_name`, `direction_id`, `availability`, `comment`, `status`, `reject_reason`, `user_id`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES (1,'Алексей Морозов','morozov@example.com','+77020000000','individual',NULL,2,'[\"weekends\"]',NULL,'pending',NULL,NULL,NULL,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(2,'Аружан Темирова','temirova@example.com','+77020000001','team','Листопад',2,'[\"weekends\"]',NULL,'pending',NULL,NULL,NULL,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(3,'Сергей Новиков','novikov@example.com','+77020000002','team','Новые лица',2,'[\"weekends\"]',NULL,'pending',NULL,NULL,NULL,NULL,'2026-12-29 04:30:44','2026-12-29 04:30:44'),(4,'Ермек Досанов','user29@ecocity.wsk','+77011000029','individual',NULL,2,'[\"weekends\"]',NULL,'approved',NULL,31,1,'2026-12-29 04:30:44','2026-12-29 04:30:44','2026-12-29 04:30:44'),(5,'Павел Зайцев','zaitsev@example.com','+77020000004','individual',NULL,2,'[\"weekends\"]',NULL,'rejected','Указаны неполные контактные данные',NULL,1,'2026-12-29 04:30:44','2026-12-29 04:30:44','2026-12-29 04:30:44');
/*!40000 ALTER TABLE `volunteer_applications` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

