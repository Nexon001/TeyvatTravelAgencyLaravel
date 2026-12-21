-- MySQL dump 10.13  Distrib 8.0.45, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: teyvat_travel
-- ------------------------------------------------------
-- Server version	8.0.45

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `booking_events`
--

DROP TABLE IF EXISTS `booking_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `booking_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `event_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `booking_events_user_id_foreign` (`user_id`),
  KEY `booking_events_booking_id_id_index` (`booking_id`,`id`),
  CONSTRAINT `booking_events_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `booking_events_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_events`
--

LOCK TABLES `booking_events` WRITE;
/*!40000 ALTER TABLE `booking_events` DISABLE KEYS */;
INSERT INTO `booking_events` VALUES (1,1,NULL,'booked',NULL,'2026-12-21 04:39:20'),(2,2,NULL,'booked',NULL,'2026-12-21 05:18:32'),(3,2,NULL,'email_confirmed',NULL,'2026-12-21 05:23:29'),(4,2,2,'quote_updated','PHP 30,000','2026-12-21 05:24:17'),(5,2,2,'confirmed',NULL,'2026-12-21 05:25:17');
/*!40000 ALTER TABLE `booking_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference_no` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_person` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nation` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `days` tinyint unsigned NOT NULL,
  `is_custom` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmed',
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `confirmation_expires_at` timestamp NULL DEFAULT NULL,
  `itinerary` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `itinerary_title` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `itinerary_id` bigint unsigned DEFAULT NULL,
  `schedule_id` bigint unsigned DEFAULT NULL,
  `number_of_travellers` tinyint unsigned NOT NULL DEFAULT '1',
  `price_per_person` int unsigned DEFAULT NULL,
  `total_amount` int unsigned DEFAULT NULL,
  `director_confirmed_at` timestamp NULL DEFAULT NULL,
  `confirmed_by` bigint unsigned DEFAULT NULL,
  `status_before_request` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancellation_requested_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancellation_decision` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancellation_decided_at` timestamp NULL DEFAULT NULL,
  `decided_by` bigint unsigned DEFAULT NULL,
  `decision_note` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `paymongo_link_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paymongo_url` text COLLATE utf8mb4_unicode_ci,
  `payment_mode` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_amount` bigint unsigned DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `paymongo_checkout_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookings_reference_unique` (`reference_no`),
  UNIQUE KEY `bookings_paymongo_link_id_unique` (`paymongo_link_id`),
  UNIQUE KEY `bookings_payment_id_unique` (`payment_id`),
  UNIQUE KEY `bookings_paymongo_checkout_id_unique` (`paymongo_checkout_id`),
  KEY `bookings_check_in_check_out_index` (`check_in`,`check_out`),
  KEY `bookings_email_status_index` (`contact_email`,`status`),
  KEY `bookings_status_expiry_index` (`status`,`confirmation_expires_at`),
  KEY `bookings_user_id_foreign` (`user_id`),
  KEY `bookings_itinerary_id_foreign` (`itinerary_id`),
  KEY `bookings_departure_id_foreign` (`schedule_id`),
  KEY `bookings_confirmed_by_foreign` (`confirmed_by`),
  KEY `bookings_decided_by_foreign` (`decided_by`),
  KEY `bookings_paid_at_index` (`paid_at`),
  KEY `bookings_customer_id_foreign` (`customer_id`),
  CONSTRAINT `bookings_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_departure_id_foreign` FOREIGN KEY (`schedule_id`) REFERENCES `itinerary_schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_itinerary_id_foreign` FOREIGN KEY (`itinerary_id`) REFERENCES `itineraries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,'TTS-8WIKG9','Jenaro','jenarotuliao.329@gmail.com','09219441118','mondstadt','2026-12-23','2026-12-26',4,1,'unverified',NULL,'2026-12-21 07:39:20',NULL,NULL,'2026-12-21 04:39:20','2026-12-21 05:17:11',3,NULL,NULL,2,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1),(2,'TTS-TTUST8','Jenaro','jenarotuliao.329@gmail.com','09219441118','mondstadt','2026-12-26','2026-12-29',4,1,'confirmed','2026-12-21 05:23:29',NULL,NULL,NULL,'2026-12-21 05:18:32','2026-12-21 05:25:17',3,NULL,NULL,2,15000,30000,'2026-12-21 05:25:17',2,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1);
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba','i:1;',1797837107),('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba:timer','i:1797837107;',1797837107),('laravel-cache-77de68daecd823babbb58edb1c8e14d7106e83bb','i:2;',1797830365),('laravel-cache-77de68daecd823babbb58edb1c8e14d7106e83bb:timer','i:1797830365;',1797830365),('laravel-cache-booking-day|127.0.0.1','i:2;',1797914361),('laravel-cache-booking-day|127.0.0.1:timer','i:1797914361;',1797914361),('laravel-cache-da4b9237bacccdf19c0760cab7aec4a8359010b0','i:4;',1797830777),('laravel-cache-da4b9237bacccdf19c0760cab7aec4a8359010b0:timer','i:1797830777;',1797830777);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_email_unique` (`email`),
  UNIQUE KEY `customers_user_id_unique` (`user_id`),
  CONSTRAINT `customers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,3,'Jenaro',NULL,'jenarotuliao.329@gmail.com','09219441118','2026-12-21 04:39:20','2026-12-21 05:18:32');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `destinations`
--

DROP TABLE IF EXISTS `destinations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `destinations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nation_id` bigint unsigned NOT NULL,
  `destination_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `destinations_nation_id_destination_name_unique` (`nation_id`,`destination_name`),
  CONSTRAINT `destinations_nation_id_foreign` FOREIGN KEY (`nation_id`) REFERENCES `nations` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `destinations`
--

LOCK TABLES `destinations` WRITE;
/*!40000 ALTER TABLE `destinations` DISABLE KEYS */;
/*!40000 ALTER TABLE `destinations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inquiries`
--

DROP TABLE IF EXISTS `inquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inquiries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nation_id` bigint unsigned DEFAULT NULL,
  `handled_by` bigint unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `consented_at` timestamp NOT NULL,
  `replied_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `customer_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inquiries_nation_id_foreign` (`nation_id`),
  KEY `inquiries_handled_by_foreign` (`handled_by`),
  KEY `inquiries_status_created_at_index` (`status`,`created_at`),
  KEY `inquiries_subject_index` (`subject`),
  KEY `inquiries_customer_id_foreign` (`customer_id`),
  CONSTRAINT `inquiries_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inquiries_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inquiries_nation_id_foreign` FOREIGN KEY (`nation_id`) REFERENCES `nations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inquiries`
--

LOCK TABLES `inquiries` WRITE;
/*!40000 ALTER TABLE `inquiries` DISABLE KEYS */;
/*!40000 ALTER TABLE `inquiries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inquiry_replies`
--

DROP TABLE IF EXISTS `inquiry_replies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `inquiry_replies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inquiry_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `subject` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `sent_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inquiry_replies_inquiry_id_foreign` (`inquiry_id`),
  KEY `inquiry_replies_user_id_foreign` (`user_id`),
  CONSTRAINT `inquiry_replies_inquiry_id_foreign` FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inquiry_replies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inquiry_replies`
--

LOCK TABLES `inquiry_replies` WRITE;
/*!40000 ALTER TABLE `inquiry_replies` DISABLE KEYS */;
/*!40000 ALTER TABLE `inquiry_replies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint unsigned NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int unsigned NOT NULL,
  `unit_price` decimal(14,2) NOT NULL,
  `subtotal` decimal(14,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_items_invoice_id_foreign` (`invoice_id`),
  CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `invoice_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issue_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `total_amount` decimal(14,2) NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  KEY `invoices_booking_id_foreign` (`booking_id`),
  CONSTRAINT `invoices_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `itineraries`
--

DROP TABLE IF EXISTS `itineraries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `itineraries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `itinerary_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `days` tinyint unsigned NOT NULL,
  `price_per_person` int unsigned NOT NULL,
  `tags` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_signature` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `seats` smallint unsigned NOT NULL DEFAULT '10',
  `min_travelers` tinyint unsigned NOT NULL DEFAULT '2',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `nation_id` bigint unsigned DEFAULT NULL,
  `nights` tinyint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `itineraries_slug_unique` (`slug`),
  KEY `itineraries_nation_id_is_active_sort_order_index` (`nation_id`,`is_active`,`sort_order`),
  CONSTRAINT `itineraries_nation_id_foreign` FOREIGN KEY (`nation_id`) REFERENCES `nations` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `itineraries`
--

LOCK TABLES `itineraries` WRITE;
/*!40000 ALTER TABLE `itineraries` DISABLE KEYS */;
INSERT INTO `itineraries` VALUES (1,'mondstadt-0','The City of Freedom Expedition',3,12500,'Sightseeing • Culture • Scenic','Experience the romantic charm of windmills, rolling green hills, and historic stone architecture. Perfect for travelers looking for a relaxing nature getaway.','images/nations/gallery/mondstadt-1.jpg',1,1,0,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(2,'mondstadt-1','Windmill Valley Circuit',4,16800,'Sightseeing • Scenic • Wine','A slow loop through the vineyard hills, ending at a working windmill at golden hour.','images/nations/gallery/mondstadt-3.jpg',0,1,1,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(3,'mondstadt-2','Cliffside Trail Trek',2,7900,'Hiking • Nature • Scenic','A guided coastal walk above the vine terraces, with a picnic lunch at the ridge.','images/nations/gallery/mondstadt-4.jpg',0,1,2,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(4,'liyue-0','The Harbor of Stone and Commerce',4,15000,'Culture • Food • Scenic','A bustling port city tour blending breathtaking mountain ranges, ancient folklore, and world-class culinary adventures.','images/nations/gallery/liyue-1.jpg',1,1,0,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(5,'liyue-1','Harbour & Night Market',3,11800,'Food • Culture • Nightlife','Docks by day, night market by lantern-light, with a private tea tasting.','images/nations/gallery/liyue-3.jpg',0,1,1,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(6,'liyue-2','Peak Pilgrimage Trek',5,19500,'Hiking • Heritage • Scenic','A staged climb through the terraced town to the ridge shrines above the harbour.','images/nations/gallery/liyue-4.jpg',0,1,2,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(7,'inazuma-0','The Realm of Eternal Thunder',4,18000,'Heritage • Shrines • Coastal','Discover a culturally rich archipelago featuring striking purple foliage, traditional shrines, and serene coastal views.','images/nations/gallery/inazuma-1.jpg',1,1,0,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(8,'inazuma-1','Five-Island Ferry Circuit',6,26500,'Islands • Culture • Scenic','A paced hop across five islands, each with a one-night stay and a local guide.','images/nations/gallery/inazuma-3.jpg',0,1,1,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(9,'inazuma-2','Shrine Path Pilgrimage',2,8600,'Heritage • Walking • Culture','A guided walk along a working shrine trail, with an archery lesson included.','images/nations/gallery/inazuma-4.jpg',0,1,2,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(10,'sumeru-0','The City of Wisdom & Rainforest Retreat',3,14000,'Learning • Rainforest • Adventure','A dual-environment journey taking you from the majestic halls of learning to the dense, mystical canopies of the rainforest.','images/nations/gallery/sumeru-1.jpg',1,1,0,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(11,'sumeru-1','Desert Caravan Expedition',4,17900,'Desert • Adventure • Culture','A guided caravan crossing between sandstone ruin sites, cooked meals included.','images/nations/gallery/sumeru-3.jpg',0,1,1,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(12,'sumeru-2','Stargazer\'s Dune Camp',2,7400,'Stargazing • Camping • Nature','A single dune-side night built entirely around the after-dark sky.','images/nations/gallery/sumeru-4.jpg',0,1,2,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(13,'fontaine-0','The Capital of Justice, Steam, and Aquanics',5,20000,'Arts • Fashion • Waterways','Step into a picturesque hub of art, fashion, and advanced clockwork engineering surrounded by pristine waters.','images/nations/gallery/fontaine-1.jpg',1,1,0,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(14,'fontaine-1','Opera Weekend',3,14900,'Arts • Dining • Culture','Two evening performances with dinner reservations timed around each show.','images/nations/gallery/fontaine-3.jpg',0,1,1,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(15,'fontaine-2','Canal & Courtroom Walk',4,17400,'Sightseeing • History • Food','A guided route through the canal district and a public hearing, with a patisserie stop.','images/nations/gallery/fontaine-4.jpg',0,1,2,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(16,'natlan-0','The Land of Ash, Hot Springs, and Valor',4,16500,'Adventure • Hot Springs • Festivals','An energetic adventure featuring dramatic volcanic landscapes, therapeutic thermal springs, and vibrant tribal festivals.','images/nations/gallery/natlan-1.jpg',1,1,0,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(17,'natlan-1','Festival Nights Package',3,12900,'Festival • Food • Culture','Plaza-side lodging timed to a drum procession, with a shared grill dinner.','images/nations/gallery/natlan-3.jpg',0,1,1,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(18,'natlan-2','Drum & Flame Culinary Tour',2,8200,'Food • Nightlife • Culture','A tasting circuit through the plaza\'s best smoke-grill stalls.','images/nations/gallery/natlan-4.jpg',0,1,2,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(19,'snezhnaya-0','The Eternal White Tundra',5,22000,'Winter • Aurora • Architecture','A majestic winter expedition exploring frosted architectural marvels, grand palaces, and cozy alpine chalets under the aurora.','images/nations/gallery/snezhnaya-1.jpg',1,1,0,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(20,'snezhnaya-1','Aurora Lodge Escape',4,18900,'Aurora • Lodge • Relaxation','A remote lodge stay timed to the season\'s clearest forecasted aurora nights.','images/nations/gallery/snezhnaya-3.jpg',0,1,1,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0),(21,'snezhnaya-2','Tundra Sled Expedition',2,9800,'Sledding • Adventure • Nature','A single overnight sled route between two outlying lodges.','images/nations/gallery/snezhnaya-4.jpg',0,1,2,10,2,'2026-12-21 04:31:19','2026-12-21 04:31:19',NULL,0);
/*!40000 ALTER TABLE `itineraries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `itinerary_schedules`
--

DROP TABLE IF EXISTS `itinerary_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `itinerary_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `itinerary_id` bigint unsigned NOT NULL,
  `departure_date` date NOT NULL,
  `total_slots` smallint unsigned NOT NULL,
  `min_travelers` tinyint unsigned NOT NULL,
  `cutoff_days` tinyint unsigned NOT NULL DEFAULT '7',
  `schedule_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departures_itinerary_id_departs_on_unique` (`itinerary_id`,`departure_date`),
  KEY `departures_status_departs_on_index` (`schedule_status`,`departure_date`),
  CONSTRAINT `departures_itinerary_id_foreign` FOREIGN KEY (`itinerary_id`) REFERENCES `itineraries` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=127 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `itinerary_schedules`
--

LOCK TABLES `itinerary_schedules` WRITE;
/*!40000 ALTER TABLE `itinerary_schedules` DISABLE KEYS */;
INSERT INTO `itinerary_schedules` VALUES (1,1,'2027-01-05',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(2,1,'2027-01-19',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(3,1,'2027-02-02',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(4,1,'2027-02-16',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(5,1,'2027-03-02',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(6,1,'2027-03-16',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(7,4,'2027-01-08',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(8,4,'2027-01-22',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(9,4,'2027-02-05',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(10,4,'2027-02-19',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(11,4,'2027-03-05',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(12,4,'2027-03-19',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(13,7,'2027-01-04',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(14,7,'2027-01-18',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(15,7,'2027-02-01',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(16,7,'2027-02-15',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(17,7,'2027-03-01',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(18,7,'2027-03-15',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(19,10,'2027-01-07',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(20,10,'2027-01-21',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(21,10,'2027-02-04',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(22,10,'2027-02-18',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(23,10,'2027-03-04',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(24,10,'2027-03-18',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(25,13,'2027-01-10',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(26,13,'2027-01-24',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(27,13,'2027-02-07',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(28,13,'2027-02-21',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(29,13,'2027-03-07',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(30,13,'2027-03-21',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(31,16,'2027-01-06',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(32,16,'2027-01-20',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(33,16,'2027-02-03',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(34,16,'2027-02-17',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(35,16,'2027-03-03',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(36,16,'2027-03-17',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(37,19,'2027-01-09',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(38,19,'2027-01-23',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(39,19,'2027-02-06',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(40,19,'2027-02-20',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(41,19,'2027-03-06',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(42,19,'2027-03-20',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(43,2,'2027-01-06',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(44,2,'2027-01-20',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(45,2,'2027-02-03',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(46,2,'2027-02-17',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(47,2,'2027-03-03',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(48,2,'2027-03-17',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(49,5,'2027-01-09',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(50,5,'2027-01-23',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(51,5,'2027-02-06',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(52,5,'2027-02-20',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(53,5,'2027-03-06',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(54,5,'2027-03-20',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(55,8,'2027-01-05',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(56,8,'2027-01-19',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(57,8,'2027-02-02',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(58,8,'2027-02-16',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(59,8,'2027-03-02',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(60,8,'2027-03-16',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(61,11,'2027-01-08',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(62,11,'2027-01-22',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(63,11,'2027-02-05',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(64,11,'2027-02-19',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(65,11,'2027-03-05',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(66,11,'2027-03-19',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(67,14,'2027-01-04',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(68,14,'2027-01-18',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(69,14,'2027-02-01',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(70,14,'2027-02-15',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(71,14,'2027-03-01',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(72,14,'2027-03-15',10,2,7,'open','2026-12-21 04:31:20','2026-12-21 04:31:20',NULL),(73,17,'2027-01-07',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(74,17,'2027-01-21',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(75,17,'2027-02-04',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(76,17,'2027-02-18',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(77,17,'2027-03-04',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(78,17,'2027-03-18',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(79,20,'2027-01-10',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(80,20,'2027-01-24',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(81,20,'2027-02-07',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(82,20,'2027-02-21',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(83,20,'2027-03-07',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(84,20,'2027-03-21',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(85,3,'2027-01-07',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(86,3,'2027-01-21',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(87,3,'2027-02-04',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(88,3,'2027-02-18',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(89,3,'2027-03-04',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(90,3,'2027-03-18',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(91,6,'2027-01-10',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(92,6,'2027-01-24',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(93,6,'2027-02-07',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(94,6,'2027-02-21',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(95,6,'2027-03-07',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(96,6,'2027-03-21',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(97,9,'2027-01-06',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(98,9,'2027-01-20',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(99,9,'2027-02-03',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(100,9,'2027-02-17',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(101,9,'2027-03-03',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(102,9,'2027-03-17',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(103,12,'2027-01-09',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(104,12,'2027-01-23',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(105,12,'2027-02-06',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(106,12,'2027-02-20',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(107,12,'2027-03-06',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(108,12,'2027-03-20',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(109,15,'2027-01-05',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(110,15,'2027-01-19',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(111,15,'2027-02-02',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(112,15,'2027-02-16',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(113,15,'2027-03-02',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(114,15,'2027-03-16',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(115,18,'2027-01-08',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(116,18,'2027-01-22',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(117,18,'2027-02-05',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(118,18,'2027-02-19',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(119,18,'2027-03-05',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(120,18,'2027-03-19',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(121,21,'2027-01-04',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(122,21,'2027-01-18',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(123,21,'2027-02-01',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(124,21,'2027-02-15',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(125,21,'2027-03-01',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL),(126,21,'2027-03-15',10,2,7,'open','2026-12-21 04:31:21','2026-12-21 04:31:21',NULL);
/*!40000 ALTER TABLE `itinerary_schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `itinerary_stops`
--

DROP TABLE IF EXISTS `itinerary_stops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `itinerary_stops` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `itinerary_id` bigint unsigned NOT NULL,
  `destination_id` bigint unsigned DEFAULT NULL,
  `stop_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `day_number` tinyint unsigned DEFAULT NULL,
  `stop_order` smallint unsigned NOT NULL,
  `activities` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `itinerary_stops_destination_id_foreign` (`destination_id`),
  KEY `itinerary_stops_itinerary_id_stop_order_index` (`itinerary_id`,`stop_order`),
  CONSTRAINT `itinerary_stops_destination_id_foreign` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `itinerary_stops_itinerary_id_foreign` FOREIGN KEY (`itinerary_id`) REFERENCES `itineraries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `itinerary_stops`
--

LOCK TABLES `itinerary_stops` WRITE;
/*!40000 ALTER TABLE `itinerary_stops` DISABLE KEYS */;
/*!40000 ALTER TABLE `itinerary_stops` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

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

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_16_000000_create_bookings_table',1),(5,'2026_11_16_100000_add_destination_to_bookings_table',1),(6,'2026_11_17_000000_add_role_to_users_table',1),(7,'2026_11_27_000000_create_nations_table',1),(8,'2026_11_27_000100_create_inquiries_table',1),(9,'2026_11_28_000000_create_inquiry_replies_table',1),(10,'2026_12_06_000000_add_lookup_indexes',1),(11,'2026_12_07_000000_add_email_confirmation_to_bookings_table',1),(12,'2026_12_09_000000_create_itineraries_table',1),(13,'2026_12_09_000100_create_departures_table',1),(14,'2026_12_09_000200_add_departures_and_travelers_to_bookings_table',1),(15,'2026_12_12_000000_create_booking_events_table',1),(16,'2026_12_21_000000_add_paymongo_fields_to_bookings',1),(17,'2026_12_22_000000_add_paymongo_checkout_id_to_bookings',1),(18,'2026_12_23_000000_align_core_tables_with_concept_erd',1),(19,'2026_12_23_000100_create_erd_detail_tables',1),(20,'2026_12_24_000000_widen_booking_status_columns',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nation_gallery`
--

DROP TABLE IF EXISTS `nation_gallery`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nation_gallery` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nation_id` bigint unsigned NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `caption` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nation_gallery_nation_id_sort_order_index` (`nation_id`,`sort_order`),
  CONSTRAINT `nation_gallery_nation_id_foreign` FOREIGN KEY (`nation_id`) REFERENCES `nations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nation_gallery`
--

LOCK TABLES `nation_gallery` WRITE;
/*!40000 ALTER TABLE `nation_gallery` DISABLE KEYS */;
INSERT INTO `nation_gallery` VALUES (1,1,'images/nations/gallery/mondstadt-1.jpg',1,'Vineyard terraces catching the evening light'),(2,1,'images/nations/gallery/mondstadt-2.jpg',2,'A windmill turning above the valley road'),(3,1,'images/nations/gallery/mondstadt-3.jpg',3,'Open-air tables in the plaza after sunset'),(4,1,'images/nations/gallery/mondstadt-4.jpg',4,'Footpaths threading between the hillside vines'),(5,2,'images/nations/gallery/liyue-1.jpg',1,'Lanterns drifting above the harbour at dusk'),(6,2,'images/nations/gallery/liyue-2.jpg',2,'Stone stairways climbing the terraced cliffs'),(7,2,'images/nations/gallery/liyue-3.jpg',3,'The night market in full swing'),(8,2,'images/nations/gallery/liyue-4.jpg',4,'A tea house balcony overlooking the docks'),(9,3,'images/nations/gallery/inazuma-1.jpg',1,'A ferry crossing between two islands'),(10,3,'images/nations/gallery/inazuma-2.jpg',2,'Storm clouds gathering over the strait'),(11,3,'images/nations/gallery/inazuma-3.jpg',3,'A shrine path under a quiet grove'),(12,3,'images/nations/gallery/inazuma-4.jpg',4,'Fishing boats resting at low tide'),(13,4,'images/nations/gallery/sumeru-1.jpg',1,'Raised walkways threading through the canopy'),(14,4,'images/nations/gallery/sumeru-2.jpg',2,'Sandstone ruins at the desert\'s edge'),(15,4,'images/nations/gallery/sumeru-3.jpg',3,'A caravan resting for the night'),(16,4,'images/nations/gallery/sumeru-4.jpg',4,'The desert sky just after dark'),(17,5,'images/nations/gallery/fontaine-1.jpg',1,'A canal boat gliding beneath an arched bridge'),(18,5,'images/nations/gallery/fontaine-2.jpg',2,'The courthouse district at golden hour'),(19,5,'images/nations/gallery/fontaine-3.jpg',3,'Viewing galleries beneath the canal'),(20,5,'images/nations/gallery/fontaine-4.jpg',4,'Chandeliers lit for the evening performance'),(21,6,'images/nations/gallery/natlan-1.jpg',1,'Torches lit in sequence up the terraces'),(22,6,'images/nations/gallery/natlan-2.jpg',2,'A shared grill at the plaza\'s edge'),(23,6,'images/nations/gallery/natlan-3.jpg',3,'Riders crossing the highland at dawn'),(24,6,'images/nations/gallery/natlan-4.jpg',4,'Drummers leading the procession uphill'),(25,7,'images/nations/gallery/snezhnaya-1.jpg',1,'Aurora light over the frost-carved rooftops'),(26,7,'images/nations/gallery/snezhnaya-2.jpg',2,'A sled route cutting across the tundra'),(27,7,'images/nations/gallery/snezhnaya-3.jpg',3,'Frosted windows of a warming hall'),(28,7,'images/nations/gallery/snezhnaya-4.jpg',4,'Peaks catching the last of the daylight');
/*!40000 ALTER TABLE `nation_gallery` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nations`
--

DROP TABLE IF EXISTS `nations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nation_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `hero_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nations_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nations`
--

LOCK TABLES `nations` WRITE;
/*!40000 ALTER TABLE `nations` DISABLE KEYS */;
INSERT INTO `nations` VALUES (1,'mondstadt','Mondstadt','A hill-country of open squares, vineyard terraces and clifftop windmills, Mondstadt rewards travellers who are happy to let a festival, a breeze, or a stranger\'s recommendation reroute the day.','images/nations/mondstadt-hero.jpg'),(2,'liyue','Liyue','Liyue is a trading port grown up the side of a mountain range, where jade-toned cliffs meet a working harbour and a handshake still counts for more than paperwork.','images/nations/liyue-hero.jpg'),(3,'inazuma','Inazuma','A scattered archipelago under frequently dramatic skies, Inazuma moves at the pace of the tide and the ferry schedule, and asks travellers to do the same.','images/nations/inazuma-hero.jpg'),(4,'sumeru','Sumeru','Sumeru holds two landscapes at once — a dense rainforest and a wide desert — joined by a culture that treats curiosity as a form of hospitality.','images/nations/sumeru-hero.jpg'),(5,'fontaine','Fontaine','Fontaine is a canal city built around the theatre of justice and the theatre of the stage in roughly equal measure, with waterways doing double duty as streets.','images/nations/fontaine-hero.jpg'),(6,'natlan','Natlan','Natlan is built in fire-lit terraces and measures its calendar in festivals, with drum processions that turn nearly any evening into an event worth staying up for.','images/nations/natlan-hero.jpg'),(7,'snezhnaya','Snezhnaya','Snezhnaya is the coldest and least-visited of the seven nations, a frost-built country of aurora-lit tundra where the pace of travel slows to match the season.','images/nations/snezhnaya-hero.jpg');
/*!40000 ALTER TABLE `nations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `passengers`
--

DROP TABLE IF EXISTS `passengers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `passengers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `passengers_booking_id_foreign` (`booking_id`),
  CONSTRAINT `passengers_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `passengers`
--

LOCK TABLES `passengers` WRITE;
/*!40000 ALTER TABLE `passengers` DISABLE KEYS */;
/*!40000 ALTER TABLE `passengers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint unsigned NOT NULL,
  `reference_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL,
  `payment_date` timestamp NULL DEFAULT NULL,
  `payment_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mode` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_reference_no_unique` (`reference_no`),
  KEY `payments_booking_id_foreign` (`booking_id`),
  KEY `payments_payment_status_payment_date_index` (`payment_status`,`payment_date`),
  CONSTRAINT `payments_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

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

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('PWMSQzGnJJJR1nzCGzcijoQJmYrenhRTF1c9Qm2E',2,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','eyJfdG9rZW4iOiJDeHhiNjBUVWJ1MzNGdDRwNnB6Y2U0R3ZNclpxajd6ek9BeUhrU081IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2FkbWluIiwicm91dGUiOiJhZG1pbi5kYXNoYm9hcmQifSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjIsInBhc3N3b3JkX2hhc2hfd2ViIjoiZDU1MjY3ZTVjZjkyMzk3MmZhMmNlNGUyMjZmNjI1MDY0YmVjZDFmM2M0NGQ0NWYyNGVjMmEzYzI3YjU1MGJkMyIsImFkbWluX2xhc3RfYWN0aXZpdHkiOjE3OTc4MzcwNDd9',1797837048);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'customer',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Test User','test@example.com',NULL,'$2y$12$a7NlFwpeSAI8wHD7a.YJBOZYWEYcGUEEmdHu7MAZW.spxlJfkPt5O','customer',NULL,'2026-12-21 04:31:19','2026-12-21 04:31:19'),(2,'Director','director@teyvat.test','2026-12-21 04:32:55','$2y$12$.sLlmraqn2m12B2KE8is0ujBGiJ.OFUkpwQFkX/gkEs2SG3dTMw.y','admin',NULL,'2026-12-21 04:32:55','2026-12-21 04:32:55'),(3,'Jenaro Tuliao','jenarotuliao.329@gmail.com','2026-12-21 05:17:11','$2y$12$xvo.YBwoatfTW2q94W72LOe44cXzETkMW3SvJb4lHQscSJzijnQUy','customer',NULL,'2026-12-21 04:35:04','2026-12-21 05:17:11'),(4,'Director','director@test.teyvattravels','2026-12-21 07:12:46','$2y$12$6Bq2mK2jN8GMwYwYmB8feOulmAyFFnZbmitLfwoWfH60ZDWN8sdEa','admin',NULL,'2026-12-21 07:12:46','2026-12-21 07:12:46');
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

-- Dump completed on 2026-12-21 15:17:29
