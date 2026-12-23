-- AESSS database (structure + required data: NGO staff account, M-CHAT-R questions, AAC picture cards, therapists)
-- phpMyAdmin: Import this file. It creates the database AESSS and REPLACES its tables.
-- To keep existing data instead, run setup.bat (php artisan aesss:setup).
-- NGO staff login: ngo.staff@aesss.test / ChangeMe123

CREATE DATABASE IF NOT EXISTS `AESSS` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `AESSS`;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `child_card_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `child_card_settings` (
  `settingID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `childID` int(10) unsigned NOT NULL,
  `cardID` int(10) unsigned NOT NULL,
  `isFavourite` tinyint(1) NOT NULL DEFAULT 0,
  `isHidden` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`settingID`),
  UNIQUE KEY `child_card_settings_childid_cardid_unique` (`childID`,`cardID`),
  KEY `child_card_settings_cardid_foreign` (`cardID`),
  CONSTRAINT `child_card_settings_cardid_foreign` FOREIGN KEY (`cardID`) REFERENCES `picture_cards` (`cardID`) ON DELETE CASCADE,
  CONSTRAINT `child_card_settings_childid_foreign` FOREIGN KEY (`childID`) REFERENCES `children` (`childID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `child_card_settings` WRITE;
/*!40000 ALTER TABLE `child_card_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `child_card_settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `child_next_of_kin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `child_next_of_kin` (
  `nextOfKinID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `childID` int(10) unsigned NOT NULL,
  `icNo` varchar(14) DEFAULT NULL,
  `passportNo` varchar(20) DEFAULT NULL,
  `fullName` varchar(100) NOT NULL,
  `nationality` varchar(20) NOT NULL DEFAULT 'Malaysia',
  `nationalityOther` varchar(60) DEFAULT NULL,
  `relationship` varchar(20) NOT NULL,
  `relationshipOther` varchar(60) DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `monthlyIncome` varchar(30) DEFAULT NULL,
  `permanentAddress` varchar(255) NOT NULL,
  `permanentPostcode` char(5) NOT NULL,
  `permanentCity` varchar(60) NOT NULL,
  `permanentState` varchar(30) NOT NULL,
  `homePhone` varchar(15) DEFAULT NULL,
  `officePhone` varchar(15) DEFAULT NULL,
  `mobilePhone` varchar(15) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `mailingAddress` varchar(255) NOT NULL,
  `mailingPostcode` char(5) NOT NULL,
  `mailingCity` varchar(60) NOT NULL,
  `mailingState` varchar(30) NOT NULL,
  PRIMARY KEY (`nextOfKinID`),
  UNIQUE KEY `child_next_of_kin_childid_unique` (`childID`),
  CONSTRAINT `child_next_of_kin_childid_foreign` FOREIGN KEY (`childID`) REFERENCES `children` (`childID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `child_next_of_kin` WRITE;
/*!40000 ALTER TABLE `child_next_of_kin` DISABLE KEYS */;
/*!40000 ALTER TABLE `child_next_of_kin` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `child_therapist_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `child_therapist_assignments` (
  `assignmentID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `childID` int(10) unsigned NOT NULL,
  `therapistID` int(10) unsigned NOT NULL,
  `assignedBy` int(10) unsigned DEFAULT NULL,
  `assignedAt` datetime NOT NULL,
  `endedAt` datetime DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`assignmentID`),
  KEY `child_therapist_assignments_assignedby_foreign` (`assignedBy`),
  KEY `child_therapist_assignments_childid_endedat_index` (`childID`,`endedAt`),
  KEY `child_therapist_assignments_therapistid_endedat_index` (`therapistID`,`endedAt`),
  CONSTRAINT `child_therapist_assignments_assignedby_foreign` FOREIGN KEY (`assignedBy`) REFERENCES `users` (`userID`) ON DELETE SET NULL,
  CONSTRAINT `child_therapist_assignments_childid_foreign` FOREIGN KEY (`childID`) REFERENCES `children` (`childID`) ON DELETE CASCADE,
  CONSTRAINT `child_therapist_assignments_therapistid_foreign` FOREIGN KEY (`therapistID`) REFERENCES `therapists` (`therapistID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `child_therapist_assignments` WRITE;
/*!40000 ALTER TABLE `child_therapist_assignments` DISABLE KEYS */;
/*!40000 ALTER TABLE `child_therapist_assignments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `children`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `children` (
  `childID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parentID` int(10) unsigned NOT NULL,
  `CFName` varchar(50) NOT NULL,
  `CLName` varchar(50) NOT NULL,
  `childIC` varchar(14) NOT NULL,
  `DOB` date NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `address` varchar(255) NOT NULL,
  `relationship` varchar(30) NOT NULL,
  `militaryIcNo` varchar(12) DEFAULT NULL,
  `maritalStatus` varchar(20) NOT NULL DEFAULT 'Not married',
  `numberOfChildren` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `homePhone` varchar(15) DEFAULT NULL,
  `officePhone` varchar(15) DEFAULT NULL,
  `mobilePhone` varchar(15) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `state` varchar(30) DEFAULT NULL,
  `educationLevel` varchar(30) NOT NULL DEFAULT 'No schooling',
  `educationLevelOther` varchar(100) DEFAULT NULL,
  `fieldOfStudy` varchar(100) DEFAULT NULL,
  `institutionName` varchar(150) DEFAULT NULL,
  `employmentSector` varchar(30) NOT NULL DEFAULT 'Not applicable',
  `employmentStatus` varchar(30) NOT NULL DEFAULT 'Not working',
  `occupation` varchar(100) DEFAULT NULL,
  `employerName` varchar(150) DEFAULT NULL,
  `employerPhone` varchar(15) DEFAULT NULL,
  `employerAddress` varchar(255) DEFAULT NULL,
  `employerCity` varchar(60) DEFAULT NULL,
  `employerPostcode` char(5) DEFAULT NULL,
  `employerState` varchar(30) DEFAULT NULL,
  `incomeRange` varchar(30) DEFAULT NULL,
  `otherIncomeSource` varchar(150) DEFAULT NULL,
  `seekingEmployment` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`childID`),
  UNIQUE KEY `children_childic_unique` (`childIC`),
  KEY `children_parentid_index` (`parentID`),
  CONSTRAINT `children_parentid_foreign` FOREIGN KEY (`parentID`) REFERENCES `users` (`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `children` WRITE;
/*!40000 ALTER TABLE `children` DISABLE KEYS */;
/*!40000 ALTER TABLE `children` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `communication_boards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `communication_boards` (
  `boardID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `boardName` varchar(100) NOT NULL,
  `childID` int(10) unsigned NOT NULL,
  `parentID` int(10) unsigned NOT NULL,
  PRIMARY KEY (`boardID`),
  UNIQUE KEY `communication_boards_childid_unique` (`childID`),
  KEY `communication_boards_parentid_foreign` (`parentID`),
  CONSTRAINT `communication_boards_childid_foreign` FOREIGN KEY (`childID`) REFERENCES `children` (`childID`) ON DELETE CASCADE,
  CONSTRAINT `communication_boards_parentid_foreign` FOREIGN KEY (`parentID`) REFERENCES `users` (`userID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `communication_boards` WRITE;
/*!40000 ALTER TABLE `communication_boards` DISABLE KEYS */;
/*!40000 ALTER TABLE `communication_boards` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `communication_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `communication_logs` (
  `logID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `childID` int(10) unsigned NOT NULL,
  `parentID` int(10) unsigned NOT NULL,
  `cardID` int(10) unsigned NOT NULL,
  `cardName` varchar(100) NOT NULL,
  `categoryName` varchar(50) NOT NULL,
  `clickTimestamp` datetime NOT NULL,
  `dateLogged` date NOT NULL,
  PRIMARY KEY (`logID`),
  KEY `communication_logs_parentid_foreign` (`parentID`),
  KEY `communication_logs_cardid_foreign` (`cardID`),
  KEY `communication_logs_childid_datelogged_index` (`childID`,`dateLogged`),
  CONSTRAINT `communication_logs_cardid_foreign` FOREIGN KEY (`cardID`) REFERENCES `picture_cards` (`cardID`),
  CONSTRAINT `communication_logs_childid_foreign` FOREIGN KEY (`childID`) REFERENCES `children` (`childID`),
  CONSTRAINT `communication_logs_parentid_foreign` FOREIGN KEY (`parentID`) REFERENCES `users` (`userID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `communication_logs` WRITE;
/*!40000 ALTER TABLE `communication_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `communication_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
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
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `mchat_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mchat_questions` (
  `questionID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `sortOrder` smallint(5) unsigned NOT NULL,
  `officialItem` tinyint(3) unsigned DEFAULT NULL,
  `questionText` varchar(500) NOT NULL,
  `questionText_ms` varchar(500) DEFAULT NULL,
  `questionText_zh` varchar(500) DEFAULT NULL,
  `atRiskAnswer` enum('Yes','No') NOT NULL DEFAULT 'No',
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `updatedBy` int(10) unsigned DEFAULT NULL,
  `updatedAt` datetime DEFAULT NULL,
  PRIMARY KEY (`questionID`),
  KEY `mchat_questions_updatedby_foreign` (`updatedBy`),
  KEY `mchat_questions_isactive_sortorder_index` (`isActive`,`sortOrder`),
  CONSTRAINT `mchat_questions_updatedby_foreign` FOREIGN KEY (`updatedBy`) REFERENCES `users` (`userID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `mchat_questions` WRITE;
/*!40000 ALTER TABLE `mchat_questions` DISABLE KEYS */;
INSERT INTO `mchat_questions` VALUES
(1,1,1,'If you point at something far away, does your child look where you point?',NULL,NULL,'No',1,NULL,NULL),
(2,2,2,'Have you ever wondered whether your child might not hear well?',NULL,NULL,'Yes',1,NULL,NULL),
(3,3,3,'Does your child play pretend, for example feeding a doll or talking on a toy phone?',NULL,NULL,'No',1,NULL,NULL),
(4,4,4,'Does your child like to climb on things, such as furniture or stairs?',NULL,NULL,'No',1,NULL,NULL),
(5,5,5,'Does your child make unusual finger movements close to his or her eyes?',NULL,NULL,'Yes',1,NULL,NULL),
(6,6,6,'Does your child point with one finger to ask for something or to get help?',NULL,NULL,'No',1,NULL,NULL),
(7,7,7,'Does your child point with one finger to show you something interesting?',NULL,NULL,'No',1,NULL,NULL),
(8,8,8,'Is your child interested in other children?',NULL,NULL,'No',1,NULL,NULL),
(9,9,9,'Does your child bring or hold up things to show you, just to share and not to get help?',NULL,NULL,'No',1,NULL,NULL),
(10,10,10,'Does your child respond when you call his or her name?',NULL,NULL,'No',1,NULL,NULL),
(11,11,11,'When you smile at your child, does he or she smile back?',NULL,NULL,'No',1,NULL,NULL),
(12,12,12,'Does your child get upset by everyday noises, such as a vacuum cleaner or loud music?',NULL,NULL,'Yes',1,NULL,NULL),
(13,13,13,'Does your child walk?',NULL,NULL,'No',1,NULL,NULL),
(14,14,14,'Does your child look you in the eye when you talk, play or dress him or her?',NULL,NULL,'No',1,NULL,NULL),
(15,15,15,'Does your child try to copy what you do, such as waving bye-bye or clapping?',NULL,NULL,'No',1,NULL,NULL),
(16,16,16,'If you turn your head to look at something, does your child look around to see what you are looking at?',NULL,NULL,'No',1,NULL,NULL),
(17,17,17,'Does your child try to get you to watch him or her?',NULL,NULL,'No',1,NULL,NULL),
(18,18,18,'Does your child understand simple instructions without you pointing or showing?',NULL,NULL,'No',1,NULL,NULL),
(19,19,19,'If something new happens, does your child look at your face to see how you feel about it?',NULL,NULL,'No',1,NULL,NULL),
(20,20,20,'Does your child like movement activities, such as being swung or bounced on your knee?',NULL,NULL,'No',1,NULL,NULL);
/*!40000 ALTER TABLE `mchat_questions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `mchat_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mchat_settings` (
  `settingID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `lowMax` tinyint(3) unsigned NOT NULL DEFAULT 2,
  `mediumMax` tinyint(3) unsigned NOT NULL DEFAULT 7,
  `updatedBy` int(10) unsigned DEFAULT NULL,
  `updatedAt` datetime DEFAULT NULL,
  PRIMARY KEY (`settingID`),
  KEY `mchat_settings_updatedby_foreign` (`updatedBy`),
  CONSTRAINT `mchat_settings_updatedby_foreign` FOREIGN KEY (`updatedBy`) REFERENCES `users` (`userID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `mchat_settings` WRITE;
/*!40000 ALTER TABLE `mchat_settings` DISABLE KEYS */;
INSERT INTO `mchat_settings` VALUES
(1,2,7,NULL,NULL);
/*!40000 ALTER TABLE `mchat_settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_11_09_000001_create_children_table',1),
(5,'2026_11_09_000002_create_child_next_of_kin_table',1),
(6,'2026_11_20_000001_create_screening_tables',1),
(7,'2026_11_25_000001_create_communication_tables',1),
(8,'2026_11_30_000001_create_notifications_table',1),
(9,'2026_12_09_000001_add_deleted_at_to_notifications_table',1),
(10,'2026_12_10_000001_add_address_to_users_table',1),
(11,'2026_12_11_000001_create_mchat_questions_table',1),
(12,'2026_12_12_000001_add_bppoku_bahagian_a_to_children_table',1),
(13,'2026_12_17_000001_create_therapists_tables',1),
(14,'2026_12_17_000002_add_follow_up_columns_to_notifications_table',1),
(15,'2026_12_18_000001_add_email_verification_and_preferences_to_users_table',1),
(16,'2026_12_18_000002_add_urgency_to_notifications_and_create_staff_notifications',1),
(17,'2026_12_18_000003_add_parent_no_to_users_table',1),
(18,'2026_12_18_000004_personalise_aac_boards',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `notificationID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parentID` int(10) unsigned NOT NULL,
  `screeningResultID` int(10) unsigned DEFAULT NULL,
  `message` varchar(255) NOT NULL,
  `createdDate` datetime NOT NULL,
  `isRead` tinyint(1) NOT NULL DEFAULT 0,
  `deletedAt` datetime DEFAULT NULL,
  `type` varchar(20) DEFAULT NULL,
  `childID` int(10) unsigned DEFAULT NULL,
  `therapistID` int(10) unsigned DEFAULT NULL,
  `urgency` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`notificationID`),
  KEY `notifications_screeningresultid_foreign` (`screeningResultID`),
  KEY `notifications_parentid_isread_index` (`parentID`,`isRead`),
  CONSTRAINT `notifications_parentid_foreign` FOREIGN KEY (`parentID`) REFERENCES `users` (`userID`),
  CONSTRAINT `notifications_screeningresultid_foreign` FOREIGN KEY (`screeningResultID`) REFERENCES `screening_results` (`screeningResultID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `picture_cards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `picture_cards` (
  `cardID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parentID` int(10) unsigned DEFAULT NULL,
  `cardName` varchar(100) NOT NULL,
  `categoryName` varchar(50) NOT NULL,
  `imageURL` varchar(255) NOT NULL,
  `audioPrompt` varchar(255) DEFAULT NULL,
  `speechText` varchar(255) NOT NULL,
  `isCustom` tinyint(1) NOT NULL DEFAULT 0,
  `childID` int(10) unsigned DEFAULT NULL,
  `deletedAt` datetime DEFAULT NULL,
  PRIMARY KEY (`cardID`),
  KEY `picture_cards_parentid_foreign` (`parentID`),
  KEY `picture_cards_categoryname_iscustom_index` (`categoryName`,`isCustom`),
  KEY `picture_cards_childid_index` (`childID`),
  CONSTRAINT `picture_cards_parentid_foreign` FOREIGN KEY (`parentID`) REFERENCES `users` (`userID`)
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `picture_cards` WRITE;
/*!40000 ALTER TABLE `picture_cards` DISABLE KEYS */;
INSERT INTO `picture_cards` VALUES
(1,NULL,'Eat','Basic Needs','/images/aac/eat.svg','web-speech','I want to eat',0,NULL,NULL),
(2,NULL,'Drink','Basic Needs','/images/aac/drink.svg','web-speech','I want to drink',0,NULL,NULL),
(3,NULL,'Toilet','Basic Needs','/images/aac/toilet.svg','web-speech','I need the toilet',0,NULL,NULL),
(4,NULL,'Sleep','Basic Needs','/images/aac/sleep.svg','web-speech','I am sleepy',0,NULL,NULL),
(5,NULL,'Help','Basic Needs','/images/aac/help.svg','web-speech','Help me, please',0,NULL,NULL),
(6,NULL,'Hurt','Basic Needs','/images/aac/hurt.svg','web-speech','It hurts',0,NULL,NULL),
(7,NULL,'Break','Basic Needs','/images/aac/break.svg','web-speech','I need a break',0,NULL,NULL),
(8,NULL,'Wash hands','Basic Needs','/images/aac/wash-hands.svg','web-speech','I want to wash my hands',0,NULL,NULL),
(9,NULL,'Bath','Basic Needs','/images/aac/bath.svg','web-speech','I want to take a bath',0,NULL,NULL),
(10,NULL,'Hot','Basic Needs','/images/aac/hot.svg','web-speech','I feel hot',0,NULL,NULL),
(11,NULL,'Cold','Basic Needs','/images/aac/cold.svg','web-speech','I feel cold',0,NULL,NULL),
(12,NULL,'Happy','Feelings','/images/aac/happy.svg','web-speech','I am happy',0,NULL,NULL),
(13,NULL,'Sad','Feelings','/images/aac/sad.svg','web-speech','I am sad',0,NULL,NULL),
(14,NULL,'Angry','Feelings','/images/aac/angry.svg','web-speech','I am angry',0,NULL,NULL),
(15,NULL,'Tired','Feelings','/images/aac/tired.svg','web-speech','I am tired',0,NULL,NULL),
(16,NULL,'Scared','Feelings','/images/aac/scared.svg','web-speech','I am scared',0,NULL,NULL),
(17,NULL,'Excited','Feelings','/images/aac/excited.svg','web-speech','I am excited',0,NULL,NULL),
(18,NULL,'Calm','Feelings','/images/aac/calm.svg','web-speech','I feel calm',0,NULL,NULL),
(19,NULL,'Sick','Feelings','/images/aac/sick.svg','web-speech','I feel sick',0,NULL,NULL),
(20,NULL,'Too loud','Feelings','/images/aac/too-loud.svg','web-speech','It is too loud',0,NULL,NULL),
(21,NULL,'Surprised','Feelings','/images/aac/surprised.svg','web-speech','I am surprised',0,NULL,NULL),
(22,NULL,'Love','Feelings','/images/aac/love.svg','web-speech','I love you',0,NULL,NULL),
(23,NULL,'Play','Actions','/images/aac/play.svg','web-speech','I want to play',0,NULL,NULL),
(24,NULL,'Stop','Actions','/images/aac/stop.svg','web-speech','Stop, please',0,NULL,NULL),
(25,NULL,'More','Actions','/images/aac/more.svg','web-speech','More, please',0,NULL,NULL),
(26,NULL,'Go','Actions','/images/aac/go.svg','web-speech','Let\'s go',0,NULL,NULL),
(27,NULL,'Look','Actions','/images/aac/look.svg','web-speech','Look at this',0,NULL,NULL),
(28,NULL,'Yes','Actions','/images/aac/yes.svg','web-speech','Yes',0,NULL,NULL),
(29,NULL,'No','Actions','/images/aac/no.svg','web-speech','No',0,NULL,NULL),
(30,NULL,'Finished','Actions','/images/aac/finished.svg','web-speech','I am finished',0,NULL,NULL),
(31,NULL,'Wait','Actions','/images/aac/wait.svg','web-speech','Please wait',0,NULL,NULL),
(32,NULL,'Hug','Actions','/images/aac/hug.svg','web-speech','I want a hug',0,NULL,NULL),
(33,NULL,'Read','Actions','/images/aac/read.svg','web-speech','Let\'s read a book',0,NULL,NULL),
(34,NULL,'Music','Actions','/images/aac/music.svg','web-speech','I want to listen to music',0,NULL,NULL),
(35,NULL,'Watch TV','Actions','/images/aac/watch-tv.svg','web-speech','I want to watch TV',0,NULL,NULL),
(36,NULL,'Mom','People','/images/aac/mom.svg','web-speech','I want Mom',0,NULL,NULL),
(37,NULL,'Dad','People','/images/aac/dad.svg','web-speech','I want Dad',0,NULL,NULL),
(38,NULL,'Teacher','People','/images/aac/teacher.svg','web-speech','I want my teacher',0,NULL,NULL),
(39,NULL,'Friend','People','/images/aac/friend.svg','web-speech','I want my friend',0,NULL,NULL),
(40,NULL,'Me','People','/images/aac/me.svg','web-speech','It is my turn',0,NULL,NULL),
(41,NULL,'Grandma','People','/images/aac/grandma.svg','web-speech','I want Grandma',0,NULL,NULL),
(42,NULL,'Grandpa','People','/images/aac/grandpa.svg','web-speech','I want Grandpa',0,NULL,NULL),
(43,NULL,'Brother','People','/images/aac/brother.svg','web-speech','I want my brother',0,NULL,NULL),
(44,NULL,'Sister','People','/images/aac/sister.svg','web-speech','I want my sister',0,NULL,NULL),
(45,NULL,'Doctor','People','/images/aac/doctor.svg','web-speech','I want to see the doctor',0,NULL,NULL),
(46,NULL,'Water','Food & Drinks','/images/aac/water.svg','web-speech','I want water',0,NULL,NULL),
(47,NULL,'Milk','Food & Drinks','/images/aac/milk.svg','web-speech','I want milk',0,NULL,NULL),
(48,NULL,'Juice','Food & Drinks','/images/aac/juice.svg','web-speech','I want juice',0,NULL,NULL),
(49,NULL,'Rice','Food & Drinks','/images/aac/rice.svg','web-speech','I want rice',0,NULL,NULL),
(50,NULL,'Noodles','Food & Drinks','/images/aac/noodles.svg','web-speech','I want noodles',0,NULL,NULL),
(51,NULL,'Bread','Food & Drinks','/images/aac/bread.svg','web-speech','I want bread',0,NULL,NULL),
(52,NULL,'Fruit','Food & Drinks','/images/aac/fruit.svg','web-speech','I want fruit',0,NULL,NULL),
(53,NULL,'Biscuit','Food & Drinks','/images/aac/biscuit.svg','web-speech','I want a biscuit',0,NULL,NULL),
(54,NULL,'Ice cream','Food & Drinks','/images/aac/ice-cream.svg','web-speech','I want ice cream',0,NULL,NULL),
(55,NULL,'Home','Places','/images/aac/home.svg','web-speech','I want to go home',0,NULL,NULL),
(56,NULL,'School','Places','/images/aac/school.svg','web-speech','Let\'s go to school',0,NULL,NULL),
(57,NULL,'Park','Places','/images/aac/park.svg','web-speech','I want to go to the park',0,NULL,NULL),
(58,NULL,'Outside','Places','/images/aac/outside.svg','web-speech','I want to go outside',0,NULL,NULL),
(59,NULL,'Car','Places','/images/aac/car.svg','web-speech','Let\'s go in the car',0,NULL,NULL),
(60,NULL,'Shop','Places','/images/aac/shop.svg','web-speech','Let\'s go to the shop',0,NULL,NULL),
(61,NULL,'Bedroom','Places','/images/aac/bedroom.svg','web-speech','I want to go to my room',0,NULL,NULL);
/*!40000 ALTER TABLE `picture_cards` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `screening_results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `screening_results` (
  `screeningResultID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `testID` int(10) unsigned NOT NULL,
  `childID` int(10) unsigned NOT NULL,
  `parentID` int(10) unsigned NOT NULL,
  `riskLevel` enum('LOW','MEDIUM','HIGH') NOT NULL,
  `communicationSummary` varchar(255) NOT NULL,
  `reportDate` datetime NOT NULL,
  `followUpCount` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`screeningResultID`),
  UNIQUE KEY `screening_results_testid_unique` (`testID`),
  KEY `screening_results_childid_foreign` (`childID`),
  KEY `screening_results_parentid_foreign` (`parentID`),
  KEY `screening_results_risklevel_index` (`riskLevel`),
  CONSTRAINT `screening_results_childid_foreign` FOREIGN KEY (`childID`) REFERENCES `children` (`childID`),
  CONSTRAINT `screening_results_parentid_foreign` FOREIGN KEY (`parentID`) REFERENCES `users` (`userID`),
  CONSTRAINT `screening_results_testid_foreign` FOREIGN KEY (`testID`) REFERENCES `screening_tests` (`testID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `screening_results` WRITE;
/*!40000 ALTER TABLE `screening_results` DISABLE KEYS */;
/*!40000 ALTER TABLE `screening_results` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `screening_tests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `screening_tests` (
  `testID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parentID` int(10) unsigned NOT NULL,
  `childID` int(10) unsigned NOT NULL,
  `childAgeInMonths` tinyint(3) unsigned NOT NULL,
  `childGender` enum('Male','Female') NOT NULL,
  `dateTaken` datetime NOT NULL,
  `questionAnswers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`questionAnswers`)),
  `totalScore` tinyint(3) unsigned NOT NULL,
  `riskLevel` enum('LOW','MEDIUM','HIGH') NOT NULL,
  PRIMARY KEY (`testID`),
  KEY `screening_tests_parentid_foreign` (`parentID`),
  KEY `screening_tests_childid_datetaken_index` (`childID`,`dateTaken`),
  CONSTRAINT `screening_tests_childid_foreign` FOREIGN KEY (`childID`) REFERENCES `children` (`childID`),
  CONSTRAINT `screening_tests_parentid_foreign` FOREIGN KEY (`parentID`) REFERENCES `users` (`userID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `screening_tests` WRITE;
/*!40000 ALTER TABLE `screening_tests` DISABLE KEYS */;
/*!40000 ALTER TABLE `screening_tests` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `staff_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff_notifications` (
  `staffNotificationID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userID` int(10) unsigned NOT NULL,
  `type` varchar(20) NOT NULL,
  `urgency` varchar(10) NOT NULL DEFAULT 'INFO',
  `title` varchar(150) NOT NULL,
  `message` varchar(500) NOT NULL,
  `childID` int(10) unsigned DEFAULT NULL,
  `screeningResultID` int(10) unsigned DEFAULT NULL,
  `isRead` tinyint(1) NOT NULL DEFAULT 0,
  `createdDate` datetime NOT NULL,
  PRIMARY KEY (`staffNotificationID`),
  KEY `staff_notifications_childid_foreign` (`childID`),
  KEY `staff_notifications_userid_isread_index` (`userID`,`isRead`),
  CONSTRAINT `staff_notifications_childid_foreign` FOREIGN KEY (`childID`) REFERENCES `children` (`childID`) ON DELETE SET NULL,
  CONSTRAINT `staff_notifications_userid_foreign` FOREIGN KEY (`userID`) REFERENCES `users` (`userID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `staff_notifications` WRITE;
/*!40000 ALTER TABLE `staff_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `therapists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `therapists` (
  `therapistID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `fullName` varchar(100) NOT NULL,
  `specialisation` varchar(60) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phoneNo` varchar(15) DEFAULT NULL,
  `centre` varchar(150) DEFAULT NULL,
  `maxCaseload` smallint(5) unsigned NOT NULL DEFAULT 10,
  `isActive` tinyint(1) NOT NULL DEFAULT 1,
  `createdBy` int(10) unsigned DEFAULT NULL,
  `createdAt` datetime NOT NULL,
  PRIMARY KEY (`therapistID`),
  UNIQUE KEY `therapists_email_unique` (`email`),
  KEY `therapists_createdby_foreign` (`createdBy`),
  CONSTRAINT `therapists_createdby_foreign` FOREIGN KEY (`createdBy`) REFERENCES `users` (`userID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `therapists` WRITE;
/*!40000 ALTER TABLE `therapists` DISABLE KEYS */;
INSERT INTO `therapists` VALUES
(1,'Dr. Lim Mei Ling','Speech and language therapy','meiling.lim@pusatterapi.my','07-5531234','Pusat Terapi Kanak-Kanak Skudai',8,1,1,'2026-12-18 09:05:19'),
(2,'Puan Siti Hajar binti Osman','Occupational therapy','sitihajar@pusatterapi.my','012-7654321','Klinik Pemulihan Kanak-Kanak Johor Bahru',10,1,1,'2026-12-18 09:05:19'),
(3,'Encik Muhammad Faiz bin Rahim','Behavioural therapy (ABA)','faiz.rahim@autismcare.my','013-2468101','Autism Care Centre Iskandar Puteri',6,1,1,'2026-12-18 09:05:19'),
(4,'Dr. Kavitha a/p Raman','Clinical psychology','kavitha.raman@mindwell.my','016-3579135','MindWell Child Psychology Clinic, Kulai',8,1,1,'2026-12-18 09:05:19'),
(5,'Dr. Tan Wei Jie','Developmental paediatrics','weijie.tan@hsajb.gov.my','07-2257000','Hospital Sultanah Aminah, Johor Bahru',12,1,1,'2026-12-18 09:05:19'),
(6,'Cik Nurul Ain binti Zakaria','Special education','nurulain@pdkskudai.my','019-8765432','PDK (Pemulihan Dalam Komuniti) Skudai',10,1,1,'2026-12-18 09:05:19');
/*!40000 ALTER TABLE `therapists` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `userID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `PFName` varchar(50) DEFAULT NULL,
  `PLName` varchar(50) DEFAULT NULL,
  `SFName` varchar(50) DEFAULT NULL,
  `SLName` varchar(50) DEFAULT NULL,
  `staffNo` varchar(10) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `phoneNo` varchar(15) DEFAULT NULL,
  `street` varchar(150) DEFAULT NULL,
  `city` varchar(80) DEFAULT NULL,
  `postcode` varchar(5) DEFAULT NULL,
  `role` enum('PARENT','NGO_Staff') NOT NULL DEFAULT 'PARENT',
  `accRegistrationDetails` datetime NOT NULL DEFAULT current_timestamp(),
  `emailVerifiedAt` datetime DEFAULT NULL,
  `notificationPrefs` text DEFAULT NULL,
  `parentNo` varchar(12) DEFAULT NULL,
  PRIMARY KEY (`userID`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_staffno_unique` (`staffNo`),
  UNIQUE KEY `users_parentno_unique` (`parentNo`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,NULL,NULL,'Adam','Iskandar','S001','ngo.staff@aesss.test','$2y$12$gBIO651f/U1F2QIbv1S57uFIg3pmgqf00F273670Zb4SjtdsSWFay','012-3456789',NULL,NULL,NULL,'NGO_Staff','2026-12-18 09:05:19',NULL,NULL,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

