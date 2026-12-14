-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: 127.0.0.1    Database: db_seblak_crm
-- ------------------------------------------------------
-- Server version	5.5.5-10.4.28-MariaDB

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

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned DEFAULT NULL,
  `actor_name` varchar(120) NOT NULL DEFAULT 'System',
  `actor_role` varchar(20) NOT NULL DEFAULT 'system',
  `module` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `target_table` varchar(60) DEFAULT NULL,
  `target_id` int(11) unsigned DEFAULT NULL,
  `description` varchar(255) NOT NULL,
  `changes_json` text DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '127.0.0.1',
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_foreign` (`user_id`),
  KEY `module_created_at` (`module`,`created_at`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,1,'Novia Ariyandini (Owner)','owner','staff','create','users',15,'Menambahkan akun petugas CS / Sales: Nadia (CS / Sales) (@cs).','{\"role\":\"cs\",\"is_active\":1}','127.0.0.1','System Seeder','2026-12-13 02:39:31'),(2,15,'Nadia (CS / Sales)','cs','complaint','reply','complaints',1,'Membalas tiket komplain pelanggan Rafi Hidayat.',NULL,'127.0.0.1','System Seeder','2026-12-14 02:39:31');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaint_replies`
--

DROP TABLE IF EXISTS `complaint_replies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complaint_replies` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `complaint_id` int(11) unsigned NOT NULL,
  `sender_id` int(11) unsigned DEFAULT NULL,
  `sender_role` varchar(20) NOT NULL DEFAULT 'customer',
  `channel` varchar(20) NOT NULL DEFAULT 'web',
  `message` text NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complaint_replies_sender_id_foreign` (`sender_id`),
  KEY `complaint_id` (`complaint_id`),
  CONSTRAINT `complaint_replies_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `complaint_replies_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complaint_replies`
--

LOCK TABLES `complaint_replies` WRITE;
/*!40000 ALTER TABLE `complaint_replies` DISABLE KEYS */;
INSERT INTO `complaint_replies` VALUES (1,1,15,'cs','web','Mohon maaf atas ketidaknyamanannya Kak Rafi. Tim dapur sudah menyiapkan penggantian topping gratis di pengiriman berikutnya atau dikirim kurir sore ini.','2026-12-14 02:39:31'),(2,2,16,'cs','instagram','Siap Kak Gitsa! Catatan ekstra kuah sudah kami tandai di bagian dapur untuk pesanan Kakak.','2026-12-14 08:39:31');
/*!40000 ALTER TABLE `complaint_replies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaints`
--

DROP TABLE IF EXISTS `complaints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complaints` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `ticket_code` varchar(40) NOT NULL,
  `user_id` int(11) unsigned NOT NULL,
  `order_id` int(11) unsigned DEFAULT NULL,
  `channel` enum('web','whatsapp','instagram','email','outlet') NOT NULL DEFAULT 'web',
  `category` varchar(60) NOT NULL DEFAULT 'Pesanan & Menu',
  `subject` varchar(160) NOT NULL,
  `description` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `priority` enum('rendah','normal','tinggi') NOT NULL DEFAULT 'normal',
  `status` enum('terbuka','diproses','selesai') NOT NULL DEFAULT 'terbuka',
  `assigned_to` int(11) unsigned DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ticket_code` (`ticket_code`),
  KEY `complaints_order_id_foreign` (`order_id`),
  KEY `complaints_assigned_to_foreign` (`assigned_to`),
  KEY `user_id_status` (`user_id`,`status`),
  CONSTRAINT `complaints_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `complaints_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `complaints_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complaints`
--

LOCK TABLES `complaints` WRITE;
/*!40000 ALTER TABLE `complaints` DISABLE KEYS */;
INSERT INTO `complaints` VALUES (1,'TKT-20261213-001',6,22,'web','Topping Kurang / Keliru','Topping dumpling ayam pada pesanan kurang 1 pcs','Saya memesan 2 dumpling ayam di seblak komplit, namun yang diterima hanya 1 pcs.',NULL,'tinggi','diproses',15,NULL,'2026-12-13 02:39:31','2026-12-14 02:39:31'),(2,'TKT-20261214-002',3,11,'instagram','Level Pedas / Kuah','Mohon pastikan kuah tidak terlalu sedikit untuk pengiriman','Pesanan kemarin kuahnya cepat meresap, untuk order hari ini mohon kuahnya agak banyak ya kak.',NULL,'normal','selesai',16,'2026-12-14 08:39:31','2026-12-14 02:39:31','2026-12-14 08:39:31'),(3,'TKT-20261215-003',6,22,'whatsapp','Topping Kurang / Keliru','Konfirmasi susulan pengiriman kekurangan topping via WA','Halo admin, saya juga mengirim pesan WhatsApp menindaklanjuti kekurangan dumpling pada faktur yang sama.',NULL,'normal','terbuka',15,NULL,'2026-12-14 22:39:31','2026-12-14 22:39:31');
/*!40000 ALTER TABLE `complaints` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_carts`
--

DROP TABLE IF EXISTS `customer_carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_carts` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned NOT NULL,
  `cart_json` longtext NOT NULL,
  `item_count` int(11) unsigned NOT NULL DEFAULT 0,
  `subtotal` int(11) unsigned NOT NULL DEFAULT 0,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_carts`
--

LOCK TABLES `customer_carts` WRITE;
/*!40000 ALTER TABLE `customer_carts` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_carts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_interactions`
--

DROP TABLE IF EXISTS `customer_interactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_interactions` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned NOT NULL,
  `staff_id` int(11) unsigned DEFAULT NULL,
  `channel` enum('web','whatsapp','instagram','email','telepon','outlet') NOT NULL DEFAULT 'outlet',
  `interaction_type` enum('chat','komplain','janji','follow_up','penawaran') NOT NULL DEFAULT 'chat',
  `subject` varchar(160) NOT NULL,
  `notes` text DEFAULT NULL,
  `follow_up_date` datetime DEFAULT NULL,
  `status` enum('open','scheduled','done') NOT NULL DEFAULT 'done',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_interactions_staff_id_foreign` (`staff_id`),
  KEY `user_id_created_at` (`user_id`,`created_at`),
  CONSTRAINT `customer_interactions_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `customer_interactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_interactions`
--

LOCK TABLES `customer_interactions` WRITE;
/*!40000 ALTER TABLE `customer_interactions` DISABLE KEYS */;
INSERT INTO `customer_interactions` VALUES (1,3,15,'whatsapp','penawaran','Penawaran Paket Bundling Seblak & Ceker','Menginfokan voucher CHAMP20 untuk pesanan berikutnya.',NULL,'done','2026-12-12 02:39:31','2026-12-15 02:39:31'),(2,11,15,'whatsapp','follow_up','Follow-Up Promo WINBACK15','Sudah 42 hari tidak order, dikirim penawaran diskon 15%.','2026-12-17 02:39:31','scheduled','2026-12-14 02:39:31','2026-12-15 02:39:31'),(3,12,16,'instagram','chat','Tanya ongkir kurir ke Sei Dadap','Dijelaskan tarif kurir hemat Rp 5.000 estimasi 25-35 menit.',NULL,'open','2026-12-14 20:39:31','2026-12-15 02:39:31');
/*!40000 ALTER TABLE `customer_interactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_logs`
--

DROP TABLE IF EXISTS `email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_logs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned DEFAULT NULL,
  `order_id` int(11) unsigned DEFAULT NULL,
  `trigger_type` varchar(40) NOT NULL,
  `recipient_email` varchar(150) NOT NULL,
  `subject` varchar(180) NOT NULL,
  `body_html` longtext NOT NULL,
  `delivery_mode` enum('smtp','outbox_sim') NOT NULL DEFAULT 'outbox_sim',
  `status` enum('sent','simulated','failed') NOT NULL DEFAULT 'simulated',
  `error_message` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `email_logs_user_id_foreign` (`user_id`),
  KEY `email_logs_order_id_foreign` (`order_id`),
  KEY `trigger_type_created_at` (`trigger_type`,`created_at`),
  CONSTRAINT `email_logs_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `email_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_logs`
--

LOCK TABLES `email_logs` WRITE;
/*!40000 ALTER TABLE `email_logs` DISABLE KEYS */;
INSERT INTO `email_logs` VALUES (1,6,22,'complaint_alert','halo@seblaknyempil.id','[Seblak Nyemil Nyempil] Tiket Komplain Baru - Rafi Hidayat','<p><strong>Tiket Komplain Baru</strong></p><p>Pelanggan: Rafi Hidayat (Loyal)</p><p>Topik: Topping dumpling ayam pada pesanan kurang 1 pcs</p>','outbox_sim','simulated',NULL,'2026-12-13 02:39:31'),(2,6,22,'complaint_reply','rafi@mail.com','[Seblak Nyemil Nyempil] Balasan Tiket Komplain Anda','<p>Halo Kak Rafi Hidayat, tim dapur telah menyiapkan penggantian topping untuk pesanan Anda.</p>','outbox_sim','simulated',NULL,'2026-12-14 02:39:31');
/*!40000 ALTER TABLE `email_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) NOT NULL,
  `class` varchar(255) NOT NULL,
  `group` varchar(255) NOT NULL,
  `namespace` varchar(255) NOT NULL,
  `time` int(11) NOT NULL,
  `batch` int(11) unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (56,'2026-11-24-000001','App\\Database\\Migrations\\CreateUsersTable','default','App',1797277170,1),(57,'2026-11-24-000002','App\\Database\\Migrations\\CreateProductsTable','default','App',1797277170,1),(58,'2026-11-24-000003','App\\Database\\Migrations\\CreatePromotionsTable','default','App',1797277170,1),(59,'2026-11-24-000004','App\\Database\\Migrations\\CreateOrdersTable','default','App',1797277170,1),(60,'2026-11-24-000005','App\\Database\\Migrations\\CreateOrderItemsTable','default','App',1797277170,1),(61,'2026-11-24-000006','App\\Database\\Migrations\\CreateSalesTargetsTable','default','App',1797277170,1),(62,'2026-11-24-000007','App\\Database\\Migrations\\CreateStoreProfilesTable','default','App',1797277170,1),(63,'2026-12-11-000001','App\\Database\\Migrations\\AddTransferFieldsToOrdersTable','default','App',1797277170,1),(64,'2026-12-12-000001','App\\Database\\Migrations\\CreateRevisionCrmTables','default','App',1797277170,1),(65,'2026-12-12-000002','App\\Database\\Migrations\\AddReplyFieldsToOrderRatings','default','App',1797277170,1),(66,'2026-12-15-000001','App\\Database\\Migrations\\UpgradeEcrmEnterpriseTables','default','App',1797277171,1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned DEFAULT NULL,
  `recipient_role` varchar(20) NOT NULL DEFAULT 'admin',
  `title` varchar(140) NOT NULL,
  `message` varchar(255) NOT NULL,
  `link_url` varchar(255) NOT NULL DEFAULT '',
  `type` varchar(20) NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `recipient_role_user_id_is_read` (`recipient_role`,`user_id`,`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `omnichannel_messages`
--

DROP TABLE IF EXISTS `omnichannel_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `omnichannel_messages` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned DEFAULT NULL,
  `channel` enum('contact_form','live_chat','whatsapp','email','instagram') NOT NULL DEFAULT 'contact_form',
  `direction` enum('inbound','outbound') NOT NULL DEFAULT 'inbound',
  `sender_name` varchar(120) NOT NULL,
  `sender_contact` varchar(150) NOT NULL DEFAULT '',
  `session_token` varchar(64) DEFAULT NULL,
  `subject` varchar(160) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('unread','replied','resolved') NOT NULL DEFAULT 'unread',
  `replied_by` int(11) unsigned DEFAULT NULL,
  `complaint_id` int(11) unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `omnichannel_messages_user_id_foreign` (`user_id`),
  KEY `omnichannel_messages_replied_by_foreign` (`replied_by`),
  KEY `omnichannel_messages_complaint_id_foreign` (`complaint_id`),
  KEY `channel_status` (`channel`,`status`),
  KEY `session_token` (`session_token`),
  CONSTRAINT `omnichannel_messages_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `omnichannel_messages_replied_by_foreign` FOREIGN KEY (`replied_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `omnichannel_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `omnichannel_messages`
--

LOCK TABLES `omnichannel_messages` WRITE;
/*!40000 ALTER TABLE `omnichannel_messages` DISABLE KEYS */;
INSERT INTO `omnichannel_messages` VALUES (1,17,'contact_form','inbound','Putra Wijaya','putra@mail.com',NULL,'Tanya Pesanan Rombongan 20 Porsi','Halo admin, apakah bisa pesan 20 porsi Seblak Original Komplit untuk acara kampus hari Sabtu?','unread',NULL,NULL,'2026-12-14 21:39:31'),(2,4,'live_chat','inbound','Rina Amelia','rina@mail.com','seed_lc_rina','Live Chat Web','Kak, jam buka outlet hari ini tetap sampai jam 9 malam kan?','replied',15,NULL,'2026-12-14 23:39:31'),(3,4,'live_chat','outbound','Nadia (CS / Sales)','rina@mail.com','seed_lc_rina','Re: Live Chat Web','Betul Kak Rina, outlet kami buka setiap hari pukul 11.00 - 21.00 WIB. Silakan diorder!','replied',15,NULL,'2026-12-15 00:39:31'),(4,6,'whatsapp','inbound','Rafi Hidayat','0813-7721-9044',NULL,'Konfirmasi Kekurangan Topping','Halo admin, terkait faktur kemarin dumpling ayamnya kurang 1 pcs.','resolved',15,3,'2026-12-14 22:39:31'),(5,3,'instagram','inbound','Gitsa Laras Tika','@gitsa.laras',NULL,'Request Ekstra Kuah Seblak','Min kalau order delivery request kuahnya agak banyak bisa ya?','resolved',16,2,'2026-12-14 02:39:31'),(6,11,'email','inbound','Dinda Ashary','dinda@mail.com',NULL,'Pertanyaan Kode Promo Member','Apakah kode WINBACK15 berlaku untuk semua menu seblak prasmanan dan mercon?','unread',NULL,NULL,'2026-12-14 17:39:31');
/*!40000 ALTER TABLE `omnichannel_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(11) unsigned NOT NULL,
  `product_id` int(11) unsigned NOT NULL,
  `quantity` int(11) unsigned NOT NULL,
  `unit_price` int(11) unsigned NOT NULL,
  `item_subtotal` int(11) unsigned NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=269 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,1,3,1,22000,22000,'Level 4 | Berkuah'),(2,1,9,2,2500,5000,'Tambahan topping'),(3,1,10,1,3000,3000,'Tambahan topping'),(4,1,16,2,1500,3000,'Tambahan topping'),(5,2,3,1,22000,22000,'Level 4 | Berkuah'),(6,2,9,2,2500,5000,'Tambahan topping'),(7,2,10,1,3000,3000,'Tambahan topping'),(8,2,16,2,1500,3000,'Tambahan topping'),(9,3,3,1,22000,22000,'Level 4 | Berkuah'),(10,3,9,2,2500,5000,'Tambahan topping'),(11,3,10,1,3000,3000,'Tambahan topping'),(12,3,16,2,1500,3000,'Tambahan topping'),(13,4,3,1,22000,22000,'Level 4 | Berkuah'),(14,4,9,2,2500,5000,'Tambahan topping'),(15,4,10,1,3000,3000,'Tambahan topping'),(16,4,16,2,1500,3000,'Tambahan topping'),(17,5,3,1,22000,22000,'Level 4 | Berkuah'),(18,5,9,2,2500,5000,'Tambahan topping'),(19,5,10,1,3000,3000,'Tambahan topping'),(20,5,16,2,1500,3000,'Tambahan topping'),(21,6,3,1,22000,22000,'Level 4 | Berkuah'),(22,6,9,2,2500,5000,'Tambahan topping'),(23,6,10,1,3000,3000,'Tambahan topping'),(24,6,16,2,1500,3000,'Tambahan topping'),(25,7,3,1,22000,22000,'Level 4 | Berkuah'),(26,7,9,2,2500,5000,'Tambahan topping'),(27,7,10,1,3000,3000,'Tambahan topping'),(28,7,16,2,1500,3000,'Tambahan topping'),(29,8,3,1,22000,22000,'Level 4 | Berkuah'),(30,8,9,2,2500,5000,'Tambahan topping'),(31,8,10,1,3000,3000,'Tambahan topping'),(32,8,16,2,1500,3000,'Tambahan topping'),(33,9,3,1,22000,22000,'Level 4 | Berkuah'),(34,9,9,2,2500,5000,'Tambahan topping'),(35,9,10,1,3000,3000,'Tambahan topping'),(36,9,16,2,1500,3000,'Tambahan topping'),(37,10,3,1,22000,22000,'Level 4 | Berkuah'),(38,10,9,2,2500,5000,'Tambahan topping'),(39,10,10,1,3000,3000,'Tambahan topping'),(40,10,16,2,1500,3000,'Tambahan topping'),(41,11,3,1,22000,22000,'Level 4 | Berkuah'),(42,11,9,2,2500,5000,'Tambahan topping'),(43,11,10,1,3000,3000,'Tambahan topping'),(44,11,16,2,1500,3000,'Tambahan topping'),(45,12,3,1,22000,22000,'Level 4 | Berkuah'),(46,12,9,2,2500,5000,'Tambahan topping'),(47,12,10,1,3000,3000,'Tambahan topping'),(48,12,16,2,1500,3000,'Tambahan topping'),(49,13,3,1,22000,22000,'Level 4 | Berkuah'),(50,13,9,2,2500,5000,'Tambahan topping'),(51,13,10,1,3000,3000,'Tambahan topping'),(52,13,16,2,1500,3000,'Tambahan topping'),(53,14,3,1,22000,22000,'Level 4 | Berkuah'),(54,14,9,2,2500,5000,'Tambahan topping'),(55,14,10,1,3000,3000,'Tambahan topping'),(56,14,16,2,1500,3000,'Tambahan topping'),(57,15,3,1,22000,22000,'Level 4 | Berkuah'),(58,15,9,2,2500,5000,'Tambahan topping'),(59,15,10,1,3000,3000,'Tambahan topping'),(60,15,16,2,1500,3000,'Tambahan topping'),(61,16,3,1,22000,22000,'Level 4 | Berkuah'),(62,16,9,2,2500,5000,'Tambahan topping'),(63,16,10,1,3000,3000,'Tambahan topping'),(64,16,16,2,1500,3000,'Tambahan topping'),(65,17,3,1,22000,22000,'Level 4 | Berkuah'),(66,17,9,2,2500,5000,'Tambahan topping'),(67,17,10,1,3000,3000,'Tambahan topping'),(68,17,16,2,1500,3000,'Tambahan topping'),(69,18,3,1,22000,22000,'Level 4 | Berkuah'),(70,18,9,2,2500,5000,'Tambahan topping'),(71,18,10,1,3000,3000,'Tambahan topping'),(72,18,16,2,1500,3000,'Tambahan topping'),(73,19,3,1,22000,22000,'Level 4 | Berkuah'),(74,19,9,2,2500,5000,'Tambahan topping'),(75,19,10,1,3000,3000,'Tambahan topping'),(76,19,16,2,1500,3000,'Tambahan topping'),(77,20,3,1,22000,22000,'Level 4 | Berkuah'),(78,20,9,2,2500,5000,'Tambahan topping'),(79,20,10,1,3000,3000,'Tambahan topping'),(80,20,16,2,1500,3000,'Tambahan topping'),(81,21,3,1,22000,22000,'Level 4 | Berkuah'),(82,21,9,2,2500,5000,'Tambahan topping'),(83,21,10,1,3000,3000,'Tambahan topping'),(84,21,16,2,1500,3000,'Tambahan topping'),(85,22,3,1,22000,22000,'Level 4 | Berkuah'),(86,22,9,2,2500,5000,'Tambahan topping'),(87,22,10,1,3000,3000,'Tambahan topping'),(88,22,16,2,1500,3000,'Tambahan topping'),(89,23,3,1,22000,22000,'Level 4 | Berkuah'),(90,23,9,2,2500,5000,'Tambahan topping'),(91,23,10,1,3000,3000,'Tambahan topping'),(92,23,16,2,1500,3000,'Tambahan topping'),(93,24,3,1,22000,22000,'Level 4 | Berkuah'),(94,24,9,2,2500,5000,'Tambahan topping'),(95,24,10,1,3000,3000,'Tambahan topping'),(96,24,16,2,1500,3000,'Tambahan topping'),(97,25,3,1,22000,22000,'Level 4 | Berkuah'),(98,25,9,2,2500,5000,'Tambahan topping'),(99,25,10,1,3000,3000,'Tambahan topping'),(100,25,16,2,1500,3000,'Tambahan topping'),(101,26,3,1,22000,22000,'Level 4 | Berkuah'),(102,26,9,2,2500,5000,'Tambahan topping'),(103,26,10,1,3000,3000,'Tambahan topping'),(104,26,16,2,1500,3000,'Tambahan topping'),(105,27,3,1,22000,22000,'Level 4 | Berkuah'),(106,27,9,2,2500,5000,'Tambahan topping'),(107,27,10,1,3000,3000,'Tambahan topping'),(108,27,16,2,1500,3000,'Tambahan topping'),(109,28,3,1,22000,22000,'Level 4 | Berkuah'),(110,28,9,2,2500,5000,'Tambahan topping'),(111,28,10,1,3000,3000,'Tambahan topping'),(112,28,16,2,1500,3000,'Tambahan topping'),(113,29,3,1,22000,22000,'Level 4 | Berkuah'),(114,29,9,2,2500,5000,'Tambahan topping'),(115,29,10,1,3000,3000,'Tambahan topping'),(116,29,16,2,1500,3000,'Tambahan topping'),(117,30,3,1,22000,22000,'Level 4 | Berkuah'),(118,30,9,2,2500,5000,'Tambahan topping'),(119,30,10,1,3000,3000,'Tambahan topping'),(120,30,16,2,1500,3000,'Tambahan topping'),(121,31,3,1,22000,22000,'Level 4 | Berkuah'),(122,31,9,2,2500,5000,'Tambahan topping'),(123,31,10,1,3000,3000,'Tambahan topping'),(124,31,16,2,1500,3000,'Tambahan topping'),(125,32,2,1,15000,15000,'Level 3 | Nyemek'),(126,32,5,1,10000,10000,'Level 3 | Pedas sedang'),(127,32,12,2,2500,5000,'Tambahan topping'),(128,33,2,1,15000,15000,'Level 3 | Nyemek'),(129,33,5,1,10000,10000,'Level 3 | Pedas sedang'),(130,33,12,2,2500,5000,'Tambahan topping'),(131,34,2,1,15000,15000,'Level 3 | Nyemek'),(132,34,5,1,10000,10000,'Level 3 | Pedas sedang'),(133,34,12,2,2500,5000,'Tambahan topping'),(134,35,2,1,15000,15000,'Level 3 | Nyemek'),(135,35,5,1,10000,10000,'Level 3 | Pedas sedang'),(136,35,12,2,2500,5000,'Tambahan topping'),(137,36,2,1,15000,15000,'Level 3 | Nyemek'),(138,36,5,1,10000,10000,'Level 3 | Pedas sedang'),(139,36,12,2,2500,5000,'Tambahan topping'),(140,37,2,1,15000,15000,'Level 3 | Nyemek'),(141,37,5,1,10000,10000,'Level 3 | Pedas sedang'),(142,37,12,2,2500,5000,'Tambahan topping'),(143,38,2,1,15000,15000,'Level 3 | Nyemek'),(144,38,5,1,10000,10000,'Level 3 | Pedas sedang'),(145,38,12,2,2500,5000,'Tambahan topping'),(146,39,2,1,15000,15000,'Level 3 | Nyemek'),(147,39,5,1,10000,10000,'Level 3 | Pedas sedang'),(148,39,12,2,2500,5000,'Tambahan topping'),(149,40,2,1,15000,15000,'Level 3 | Nyemek'),(150,40,5,1,10000,10000,'Level 3 | Pedas sedang'),(151,40,12,2,2500,5000,'Tambahan topping'),(152,41,2,1,15000,15000,'Level 3 | Nyemek'),(153,41,5,1,10000,10000,'Level 3 | Pedas sedang'),(154,41,12,2,2500,5000,'Tambahan topping'),(155,42,2,1,15000,15000,'Level 3 | Nyemek'),(156,42,5,1,10000,10000,'Level 3 | Pedas sedang'),(157,42,12,2,2500,5000,'Tambahan topping'),(158,43,2,1,15000,15000,'Level 3 | Nyemek'),(159,43,5,1,10000,10000,'Level 3 | Pedas sedang'),(160,43,12,2,2500,5000,'Tambahan topping'),(161,44,2,1,15000,15000,'Level 3 | Nyemek'),(162,44,5,1,10000,10000,'Level 3 | Pedas sedang'),(163,44,12,2,2500,5000,'Tambahan topping'),(164,45,2,1,15000,15000,'Level 3 | Nyemek'),(165,45,5,1,10000,10000,'Level 3 | Pedas sedang'),(166,45,12,2,2500,5000,'Tambahan topping'),(167,46,2,1,15000,15000,'Level 3 | Nyemek'),(168,46,5,1,10000,10000,'Level 3 | Pedas sedang'),(169,46,12,2,2500,5000,'Tambahan topping'),(170,47,2,1,15000,15000,'Level 3 | Nyemek'),(171,47,5,1,10000,10000,'Level 3 | Pedas sedang'),(172,47,12,2,2500,5000,'Tambahan topping'),(173,48,2,1,15000,15000,'Level 3 | Nyemek'),(174,48,5,1,10000,10000,'Level 3 | Pedas sedang'),(175,48,12,2,2500,5000,'Tambahan topping'),(176,49,2,1,15000,15000,'Level 3 | Nyemek'),(177,49,5,1,10000,10000,'Level 3 | Pedas sedang'),(178,49,12,2,2500,5000,'Tambahan topping'),(179,50,2,1,15000,15000,'Level 3 | Nyemek'),(180,50,5,1,10000,10000,'Level 3 | Pedas sedang'),(181,50,12,2,2500,5000,'Tambahan topping'),(182,51,2,1,15000,15000,'Level 2 | Berkuah'),(183,51,4,1,12000,12000,'Saus sambal'),(184,51,18,2,1000,2000,'Tambahan topping'),(185,52,2,1,15000,15000,'Level 2 | Berkuah'),(186,52,4,1,12000,12000,'Saus sambal'),(187,52,18,2,1000,2000,'Tambahan topping'),(188,53,2,1,15000,15000,'Level 2 | Berkuah'),(189,53,4,1,12000,12000,'Saus sambal'),(190,53,18,2,1000,2000,'Tambahan topping'),(191,54,2,1,15000,15000,'Level 2 | Berkuah'),(192,54,4,1,12000,12000,'Saus sambal'),(193,54,18,2,1000,2000,'Tambahan topping'),(194,55,2,1,15000,15000,'Level 2 | Berkuah'),(195,55,4,1,12000,12000,'Saus sambal'),(196,55,18,2,1000,2000,'Tambahan topping'),(197,56,2,1,15000,15000,'Level 2 | Berkuah'),(198,56,4,1,12000,12000,'Saus sambal'),(199,56,18,2,1000,2000,'Tambahan topping'),(200,57,2,1,15000,15000,'Level 2 | Berkuah'),(201,57,4,1,12000,12000,'Saus sambal'),(202,57,18,2,1000,2000,'Tambahan topping'),(203,58,2,1,15000,15000,'Level 3 | Berkuah'),(204,58,9,2,2500,5000,'Tambahan topping'),(205,58,20,1,2500,2500,'Tambahan topping'),(206,59,2,1,15000,15000,'Level 3 | Berkuah'),(207,59,9,2,2500,5000,'Tambahan topping'),(208,59,20,1,2500,2500,'Tambahan topping'),(209,60,2,1,15000,15000,'Level 3 | Berkuah'),(210,60,9,2,2500,5000,'Tambahan topping'),(211,60,20,1,2500,2500,'Tambahan topping'),(212,61,2,1,15000,15000,'Level 3 | Berkuah'),(213,61,9,2,2500,5000,'Tambahan topping'),(214,61,20,1,2500,2500,'Tambahan topping'),(215,62,1,1,8000,8000,'Level 2 | Nyemek'),(216,62,8,2,2000,4000,'Tambahan topping'),(217,62,19,2,1000,2000,'Tambahan topping'),(218,62,21,2,1500,3000,'Tambahan topping'),(219,63,1,1,8000,8000,'Level 2 | Nyemek'),(220,63,8,2,2000,4000,'Tambahan topping'),(221,63,19,2,1000,2000,'Tambahan topping'),(222,63,21,2,1500,3000,'Tambahan topping'),(223,64,3,1,22000,22000,'Level 3 | Berkuah'),(224,64,7,1,10000,10000,'Level 4 | Pedas mantap'),(225,65,3,1,22000,22000,'Level 3 | Berkuah'),(226,65,7,1,10000,10000,'Level 4 | Pedas mantap'),(227,66,3,1,22000,22000,'Level 3 | Berkuah'),(228,66,7,1,10000,10000,'Level 4 | Pedas mantap'),(229,67,3,1,22000,22000,'Level 3 | Berkuah'),(230,67,7,1,10000,10000,'Level 4 | Pedas mantap'),(231,68,3,1,22000,22000,'Level 3 | Berkuah'),(232,68,7,1,10000,10000,'Level 4 | Pedas mantap'),(233,69,3,1,22000,22000,'Level 3 | Berkuah'),(234,69,7,1,10000,10000,'Level 4 | Pedas mantap'),(235,70,3,1,22000,22000,'Level 3 | Berkuah'),(236,70,7,1,10000,10000,'Level 4 | Pedas mantap'),(237,71,3,1,22000,22000,'Level 3 | Berkuah'),(238,71,7,1,10000,10000,'Level 4 | Pedas mantap'),(239,72,3,1,22000,22000,'Level 3 | Berkuah'),(240,72,7,1,10000,10000,'Level 4 | Pedas mantap'),(241,73,3,1,22000,22000,'Level 3 | Berkuah'),(242,73,7,1,10000,10000,'Level 4 | Pedas mantap'),(243,74,3,1,22000,22000,'Level 3 | Berkuah'),(244,74,7,1,10000,10000,'Level 4 | Pedas mantap'),(245,75,3,1,22000,22000,'Level 3 | Berkuah'),(246,75,7,1,10000,10000,'Level 4 | Pedas mantap'),(247,76,3,1,22000,22000,'Level 3 | Berkuah'),(248,76,7,1,10000,10000,'Level 4 | Pedas mantap'),(249,77,3,1,22000,22000,'Level 3 | Berkuah'),(250,77,7,1,10000,10000,'Level 4 | Pedas mantap'),(251,78,3,1,22000,22000,'Level 3 | Berkuah'),(252,78,7,1,10000,10000,'Level 4 | Pedas mantap'),(253,79,3,1,22000,22000,'Level 3 | Berkuah'),(254,79,7,1,10000,10000,'Level 4 | Pedas mantap'),(255,80,3,1,22000,22000,'Level 3 | Berkuah'),(256,80,7,1,10000,10000,'Level 4 | Pedas mantap'),(257,81,3,1,22000,22000,'Level 3 | Berkuah'),(258,81,7,1,10000,10000,'Level 4 | Pedas mantap'),(259,82,3,1,22000,22000,'Level 3 | Berkuah'),(260,82,7,1,10000,10000,'Level 4 | Pedas mantap'),(261,83,2,1,15000,15000,'Level 4 | Nyemek'),(262,83,9,2,2500,5000,'Topping tambahan'),(263,84,2,1,15000,15000,'Level 4 | Nyemek'),(264,84,9,2,2500,5000,'Topping tambahan'),(265,85,2,1,15000,15000,'Level 4 | Nyemek'),(266,85,9,2,2500,5000,'Topping tambahan'),(267,86,2,1,15000,15000,'Level 4 | Nyemek'),(268,86,9,2,2500,5000,'Topping tambahan');
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_ratings`
--

DROP TABLE IF EXISTS `order_ratings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_ratings` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(11) unsigned NOT NULL,
  `user_id` int(11) unsigned NOT NULL,
  `rating` tinyint(1) unsigned NOT NULL,
  `review_text` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_ratings`
--

LOCK TABLES `order_ratings` WRITE;
/*!40000 ALTER TABLE `order_ratings` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_ratings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_code` varchar(40) NOT NULL,
  `user_id` int(11) unsigned DEFAULT NULL,
  `customer_name` varchar(120) DEFAULT NULL,
  `promotion_id` int(11) unsigned DEFAULT NULL,
  `order_channel` enum('online','walk_in') NOT NULL DEFAULT 'online',
  `fulfillment_type` enum('pickup','delivery') NOT NULL DEFAULT 'delivery',
  `courier_service` varchar(100) DEFAULT NULL,
  `shipping_cost` int(11) unsigned NOT NULL DEFAULT 0,
  `shipping_address` text DEFAULT NULL,
  `tracking_note` varchar(255) DEFAULT NULL,
  `payment_method` enum('cod','transfer','qris') NOT NULL DEFAULT 'cod',
  `payment_status` enum('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  `payment_token` varchar(64) DEFAULT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `subtotal` int(11) unsigned NOT NULL DEFAULT 0,
  `discount_amount` int(11) unsigned NOT NULL DEFAULT 0,
  `total_amount` int(11) unsigned NOT NULL DEFAULT 0,
  `status` enum('pending','processing','ready_for_pickup','delivering','completed','cancelled') NOT NULL DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  `received_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_code` (`invoice_code`),
  UNIQUE KEY `payment_token` (`payment_token`),
  KEY `orders_promotion_id_foreign` (`promotion_id`),
  KEY `status_created_at` (`status`,`created_at`),
  KEY `user_id_status` (`user_id`,`status`),
  CONSTRAINT `orders_promotion_id_foreign` FOREIGN KEY (`promotion_id`) REFERENCES `promotions` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=87 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'INV-20260723-0001',3,'Gitsa Laras Tika',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Kisaran Timur, Asahan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,33000,0,38000,'completed','2026-07-23 13:07:00','2026-07-23 13:52:00','2026-07-23 13:07:00','2026-07-23 13:07:00'),(2,'INV-20260807-0002',3,'Gitsa Laras Tika',5,'online','delivery','Kurir Hemat Hessa',5000,'Kisaran Timur, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,33000,3000,35000,'completed','2026-08-07 14:14:00','2026-08-07 14:59:00','2026-08-07 14:14:00','2026-08-07 14:14:00'),(3,'INV-20260825-0003',3,'Gitsa Laras Tika',NULL,'online','pickup',NULL,0,'Kisaran Timur, Asahan','Diambil langsung di outlet','transfer','paid',NULL,NULL,33000,0,33000,'completed','2026-08-25 15:21:00','2026-08-25 16:06:00','2026-08-25 15:21:00','2026-08-25 15:21:00'),(4,'INV-20260911-0004',3,'Gitsa Laras Tika',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Kisaran Timur, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,33000,0,38000,'completed','2026-09-11 16:28:00','2026-09-11 17:13:00','2026-09-11 16:28:00','2026-09-11 16:28:00'),(5,'INV-20260928-0005',3,'Gitsa Laras Tika',NULL,'walk_in','pickup',NULL,0,'Kisaran Timur, Asahan','Diambil langsung di outlet','transfer','paid',NULL,NULL,33000,0,33000,'completed','2026-09-28 17:35:00','2026-09-28 18:20:00','2026-09-28 17:35:00','2026-09-28 17:35:00'),(6,'INV-20261016-0006',3,'Gitsa Laras Tika',NULL,'online','pickup',NULL,0,'Kisaran Timur, Asahan','Diambil langsung di outlet','cod','paid',NULL,NULL,33000,0,33000,'completed','2026-10-16 18:42:00','2026-10-16 19:27:00','2026-10-16 18:42:00','2026-10-16 18:42:00'),(7,'INV-20261101-0007',3,'Gitsa Laras Tika',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Kisaran Timur, Asahan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,33000,0,38000,'completed','2026-11-01 19:49:00','2026-11-01 20:34:00','2026-11-01 19:49:00','2026-11-01 19:49:00'),(8,'INV-20261117-0008',3,'Gitsa Laras Tika',1,'online','delivery','Kurir Hemat Hessa',5000,'Kisaran Timur, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,33000,6600,31400,'completed','2026-11-17 12:56:00','2026-11-17 13:41:00','2026-11-17 12:56:00','2026-11-17 12:56:00'),(9,'INV-20261129-0009',3,'Gitsa Laras Tika',1,'online','pickup',NULL,0,'Kisaran Timur, Asahan','Diambil langsung di outlet','transfer','paid',NULL,NULL,33000,6600,26400,'completed','2026-11-29 13:03:00','2026-11-29 13:48:00','2026-11-29 13:03:00','2026-11-29 13:03:00'),(10,'INV-20261207-0010',3,'Gitsa Laras Tika',1,'walk_in','pickup',NULL,0,'Kisaran Timur, Asahan','Diambil langsung di outlet','cod','paid',NULL,NULL,33000,6600,26400,'completed','2026-12-07 14:10:00','2026-12-07 14:55:00','2026-12-07 14:10:00','2026-12-07 14:10:00'),(11,'INV-20261213-0011',3,'Gitsa Laras Tika',1,'online','delivery','Kurir Hemat Hessa',5000,'Kisaran Timur, Asahan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,33000,6600,31400,'completed','2026-12-13 15:17:00','2026-12-13 16:02:00','2026-12-13 15:17:00','2026-12-13 15:17:00'),(12,'INV-20260728-0012',4,'Rina Amelia',NULL,'online','pickup',NULL,0,'Hessa Air Genting Dusun II','Diambil langsung di outlet','cod','paid',NULL,NULL,33000,0,33000,'completed','2026-07-28 16:24:00','2026-07-28 17:09:00','2026-07-28 16:24:00','2026-07-28 16:24:00'),(13,'INV-20260815-0013',4,'Rina Amelia',5,'online','delivery','Kurir Hemat Hessa',5000,'Hessa Air Genting Dusun II','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,33000,3000,35000,'completed','2026-08-15 17:31:00','2026-08-15 18:16:00','2026-08-15 17:31:00','2026-08-15 17:31:00'),(14,'INV-20260902-0014',4,'Rina Amelia',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Hessa Air Genting Dusun II','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,33000,0,38000,'completed','2026-09-02 18:38:00','2026-09-02 19:23:00','2026-09-02 18:38:00','2026-09-02 18:38:00'),(15,'INV-20260918-0015',4,'Rina Amelia',NULL,'walk_in','pickup',NULL,0,'Hessa Air Genting Dusun II','Diambil langsung di outlet','transfer','paid',NULL,NULL,33000,0,33000,'completed','2026-09-18 19:45:00','2026-09-18 20:30:00','2026-09-18 19:45:00','2026-09-18 19:45:00'),(16,'INV-20261006-0016',4,'Rina Amelia',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Hessa Air Genting Dusun II','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,33000,0,38000,'completed','2026-10-06 12:52:00','2026-10-06 13:37:00','2026-10-06 12:52:00','2026-10-06 12:52:00'),(17,'INV-20261024-0017',4,'Rina Amelia',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Hessa Air Genting Dusun II','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,33000,0,38000,'completed','2026-10-24 13:59:00','2026-10-24 14:44:00','2026-10-24 13:59:00','2026-10-24 13:59:00'),(18,'INV-20261109-0018',4,'Rina Amelia',NULL,'online','pickup',NULL,0,'Hessa Air Genting Dusun II','Diambil langsung di outlet','cod','paid',NULL,NULL,33000,0,33000,'completed','2026-11-09 14:06:00','2026-11-09 14:51:00','2026-11-09 14:06:00','2026-11-09 14:06:00'),(19,'INV-20261124-0019',4,'Rina Amelia',1,'online','delivery','Kurir Hemat Hessa',5000,'Hessa Air Genting Dusun II','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,33000,6600,31400,'completed','2026-11-24 15:13:00','2026-11-24 15:58:00','2026-11-24 15:13:00','2026-11-24 15:13:00'),(20,'INV-20261204-0020',4,'Rina Amelia',1,'walk_in','pickup',NULL,0,'Hessa Air Genting Dusun II','Diambil langsung di outlet','cod','paid',NULL,NULL,33000,6600,26400,'completed','2026-12-04 16:20:00','2026-12-04 17:05:00','2026-12-04 16:20:00','2026-12-04 16:20:00'),(21,'INV-20261211-0021',4,'Rina Amelia',1,'online','pickup',NULL,0,'Hessa Air Genting Dusun II','Diambil langsung di outlet','transfer','paid',NULL,NULL,33000,6600,26400,'completed','2026-12-11 17:27:00','2026-12-11 18:12:00','2026-12-11 17:27:00','2026-12-11 17:27:00'),(22,'INV-20260730-0022',5,'Dinda Pratiwi',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Kebun Kelapa Dusun IV','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,33000,0,38000,'completed','2026-07-30 18:34:00','2026-07-30 19:19:00','2026-07-30 18:34:00','2026-07-30 18:34:00'),(23,'INV-20260818-0023',5,'Dinda Pratiwi',5,'online','delivery','Kurir Hemat Hessa',5000,'Kebun Kelapa Dusun IV','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,33000,3000,35000,'completed','2026-08-18 19:41:00','2026-08-18 20:26:00','2026-08-18 19:41:00','2026-08-18 19:41:00'),(24,'INV-20260908-0024',5,'Dinda Pratiwi',NULL,'online','pickup',NULL,0,'Kebun Kelapa Dusun IV','Diambil langsung di outlet','cod','paid',NULL,NULL,33000,0,33000,'completed','2026-09-08 12:48:00','2026-09-08 13:33:00','2026-09-08 12:48:00','2026-09-08 12:48:00'),(25,'INV-20260924-0025',5,'Dinda Pratiwi',NULL,'walk_in','pickup',NULL,0,'Kebun Kelapa Dusun IV','Diambil langsung di outlet','transfer','paid',NULL,NULL,33000,0,33000,'completed','2026-09-24 13:55:00','2026-09-24 14:40:00','2026-09-24 13:55:00','2026-09-24 13:55:00'),(26,'INV-20261011-0026',5,'Dinda Pratiwi',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Kebun Kelapa Dusun IV','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,33000,0,38000,'completed','2026-10-11 14:02:00','2026-10-11 14:47:00','2026-10-11 14:02:00','2026-10-11 14:02:00'),(27,'INV-20261027-0027',5,'Dinda Pratiwi',NULL,'online','pickup',NULL,0,'Kebun Kelapa Dusun IV','Diambil langsung di outlet','transfer','paid',NULL,NULL,33000,0,33000,'completed','2026-10-27 15:09:00','2026-10-27 15:54:00','2026-10-27 15:09:00','2026-10-27 15:09:00'),(28,'INV-20261113-0028',5,'Dinda Pratiwi',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Kebun Kelapa Dusun IV','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,33000,0,38000,'completed','2026-11-13 16:16:00','2026-11-13 17:01:00','2026-11-13 16:16:00','2026-11-13 16:16:00'),(29,'INV-20261126-0029',5,'Dinda Pratiwi',1,'online','delivery','Kurir Hemat Hessa',5000,'Kebun Kelapa Dusun IV','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,33000,6600,31400,'completed','2026-11-26 17:23:00','2026-11-26 18:08:00','2026-11-26 17:23:00','2026-11-26 17:23:00'),(30,'INV-20261206-0030',5,'Dinda Pratiwi',1,'walk_in','pickup',NULL,0,'Kebun Kelapa Dusun IV','Diambil langsung di outlet','cod','paid',NULL,NULL,33000,6600,26400,'completed','2026-12-06 18:30:00','2026-12-06 19:15:00','2026-12-06 18:30:00','2026-12-06 18:30:00'),(31,'INV-20261210-0031',5,'Dinda Pratiwi',1,'online','delivery','Kurir Hemat Hessa',5000,'Kebun Kelapa Dusun IV','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,33000,6600,31400,'completed','2026-12-10 19:37:00','2026-12-10 20:22:00','2026-12-10 19:37:00','2026-12-10 19:37:00'),(32,'INV-20260805-0032',6,'Rafi Hidayat',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Air Batu, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,30000,0,35000,'completed','2026-08-05 12:44:00','2026-08-05 13:29:00','2026-08-05 12:44:00','2026-08-05 12:44:00'),(33,'INV-20260901-0033',6,'Rafi Hidayat',5,'online','pickup',NULL,0,'Air Batu, Asahan','Diambil langsung di outlet','transfer','paid',NULL,NULL,30000,3000,27000,'completed','2026-09-01 13:51:00','2026-09-01 14:36:00','2026-09-01 13:51:00','2026-09-01 13:51:00'),(34,'INV-20260926-0034',6,'Rafi Hidayat',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Air Batu, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,30000,0,35000,'completed','2026-09-26 14:58:00','2026-09-26 15:43:00','2026-09-26 14:58:00','2026-09-26 14:58:00'),(35,'INV-20261021-0035',6,'Rafi Hidayat',NULL,'walk_in','pickup',NULL,0,'Air Batu, Asahan','Diambil langsung di outlet','transfer','paid',NULL,NULL,30000,0,30000,'completed','2026-10-21 15:05:00','2026-10-21 15:50:00','2026-10-21 15:05:00','2026-10-21 15:05:00'),(36,'INV-20261115-0036',6,'Rafi Hidayat',2,'online','pickup',NULL,0,'Air Batu, Asahan','Diambil langsung di outlet','cod','paid',NULL,NULL,30000,3000,27000,'completed','2026-11-15 16:12:00','2026-11-15 16:57:00','2026-11-15 16:12:00','2026-11-15 16:12:00'),(37,'INV-20261205-0037',6,'Rafi Hidayat',2,'online','delivery','Kurir Hemat Hessa',5000,'Air Batu, Asahan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,30000,3000,32000,'completed','2026-12-05 17:19:00','2026-12-05 18:04:00','2026-12-05 17:19:00','2026-12-05 17:19:00'),(38,'INV-20260726-0038',7,'Putri Ayu Lestari',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Hessa Perlompongan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,30000,0,35000,'completed','2026-07-26 18:26:00','2026-07-26 19:11:00','2026-07-26 18:26:00','2026-07-26 18:26:00'),(39,'INV-20260819-0039',7,'Putri Ayu Lestari',5,'online','pickup',NULL,0,'Hessa Perlompongan','Diambil langsung di outlet','transfer','paid',NULL,NULL,30000,3000,27000,'completed','2026-08-19 19:33:00','2026-08-19 20:18:00','2026-08-19 19:33:00','2026-08-19 19:33:00'),(40,'INV-20260914-0040',7,'Putri Ayu Lestari',NULL,'walk_in','pickup',NULL,0,'Hessa Perlompongan','Diambil langsung di outlet','cod','paid',NULL,NULL,30000,0,30000,'completed','2026-09-14 12:40:00','2026-09-14 13:25:00','2026-09-14 12:40:00','2026-09-14 12:40:00'),(41,'INV-20261008-0041',7,'Putri Ayu Lestari',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Hessa Perlompongan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,30000,0,35000,'completed','2026-10-08 13:47:00','2026-10-08 14:32:00','2026-10-08 13:47:00','2026-10-08 13:47:00'),(42,'INV-20261103-0042',7,'Putri Ayu Lestari',2,'online','pickup',NULL,0,'Hessa Perlompongan','Diambil langsung di outlet','cod','paid',NULL,NULL,30000,3000,27000,'completed','2026-11-03 14:54:00','2026-11-03 15:39:00','2026-11-03 14:54:00','2026-11-03 14:54:00'),(43,'INV-20261123-0043',7,'Putri Ayu Lestari',2,'online','delivery','Kurir Hemat Hessa',5000,'Hessa Perlompongan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,30000,3000,32000,'completed','2026-11-23 15:01:00','2026-11-23 15:46:00','2026-11-23 15:01:00','2026-11-23 15:01:00'),(44,'INV-20261206-0044',7,'Putri Ayu Lestari',2,'online','delivery','Kurir Hemat Hessa',5000,'Hessa Perlompongan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,30000,3000,32000,'completed','2026-12-06 16:08:00','2026-12-06 16:53:00','2026-12-06 16:08:00','2026-12-06 16:08:00'),(45,'INV-20260809-0045',8,'Budi Santoso',NULL,'walk_in','pickup',NULL,0,'Simpang Empat, Asahan','Diambil langsung di outlet','transfer','paid',NULL,NULL,30000,0,30000,'completed','2026-08-09 17:15:00','2026-08-09 18:00:00','2026-08-09 17:15:00','2026-08-09 17:15:00'),(46,'INV-20260907-0046',8,'Budi Santoso',5,'online','delivery','Kurir Hemat Hessa',5000,'Simpang Empat, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,30000,3000,32000,'completed','2026-09-07 18:22:00','2026-09-07 19:07:00','2026-09-07 18:22:00','2026-09-07 18:22:00'),(47,'INV-20261002-0047',8,'Budi Santoso',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Simpang Empat, Asahan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,30000,0,35000,'completed','2026-10-02 19:29:00','2026-10-02 20:14:00','2026-10-02 19:29:00','2026-10-02 19:29:00'),(48,'INV-20261028-0048',8,'Budi Santoso',NULL,'online','pickup',NULL,0,'Simpang Empat, Asahan','Diambil langsung di outlet','cod','paid',NULL,NULL,30000,0,30000,'completed','2026-10-28 12:36:00','2026-10-28 13:21:00','2026-10-28 12:36:00','2026-10-28 12:36:00'),(49,'INV-20261119-0049',8,'Budi Santoso',2,'online','delivery','Kurir Hemat Hessa',5000,'Simpang Empat, Asahan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,30000,3000,32000,'completed','2026-11-19 13:43:00','2026-11-19 14:28:00','2026-11-19 13:43:00','2026-11-19 13:43:00'),(50,'INV-20261203-0050',8,'Budi Santoso',2,'walk_in','pickup',NULL,0,'Simpang Empat, Asahan','Diambil langsung di outlet','cod','paid',NULL,NULL,30000,3000,27000,'completed','2026-12-03 14:50:00','2026-12-03 15:35:00','2026-12-03 14:50:00','2026-12-03 14:50:00'),(51,'INV-20260921-0051',9,'Sari Dewi',NULL,'online','pickup',NULL,0,'Sei Dadap, Asahan','Diambil langsung di outlet','transfer','paid',NULL,NULL,29000,0,29000,'completed','2026-09-21 15:57:00','2026-09-21 16:42:00','2026-09-21 15:57:00','2026-09-21 15:57:00'),(52,'INV-20261031-0052',9,'Sari Dewi',5,'online','delivery','Kurir Hemat Hessa',5000,'Sei Dadap, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,29000,3000,31000,'completed','2026-10-31 16:04:00','2026-10-31 16:49:00','2026-10-31 16:04:00','2026-10-31 16:04:00'),(53,'INV-20261127-0053',9,'Sari Dewi',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Sei Dadap, Asahan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,29000,0,34000,'completed','2026-11-27 17:11:00','2026-11-27 17:56:00','2026-11-27 17:11:00','2026-11-27 17:11:00'),(54,'INV-20260904-0054',10,'Fajar Pratama',NULL,'online','pickup',NULL,0,'Kisaran Barat, Asahan','Diambil langsung di outlet','cod','paid',NULL,NULL,29000,0,29000,'completed','2026-09-04 18:18:00','2026-09-04 19:03:00','2026-09-04 18:18:00','2026-09-04 18:18:00'),(55,'INV-20261008-0055',10,'Fajar Pratama',5,'walk_in','pickup',NULL,0,'Kisaran Barat, Asahan','Diambil langsung di outlet','transfer','paid',NULL,NULL,29000,3000,26000,'completed','2026-10-08 19:25:00','2026-10-08 20:10:00','2026-10-08 19:25:00','2026-10-08 19:25:00'),(56,'INV-20261106-0056',10,'Fajar Pratama',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Kisaran Barat, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,29000,0,34000,'completed','2026-11-06 12:32:00','2026-11-06 13:17:00','2026-11-06 12:32:00','2026-11-06 12:32:00'),(57,'INV-20261125-0057',10,'Fajar Pratama',NULL,'online','pickup',NULL,0,'Kisaran Barat, Asahan','Diambil langsung di outlet','transfer','paid',NULL,NULL,29000,0,29000,'completed','2026-11-25 13:39:00','2026-11-25 14:24:00','2026-11-25 13:39:00','2026-11-25 13:39:00'),(58,'INV-20260910-0058',11,'Nadia Khairani',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Pulau Rakyat, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,22500,0,27500,'completed','2026-09-10 14:46:00','2026-09-10 15:31:00','2026-09-10 14:46:00','2026-09-10 14:46:00'),(59,'INV-20261103-0059',11,'Nadia Khairani',5,'online','delivery','Kurir Hemat Hessa',5000,'Pulau Rakyat, Asahan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,22500,3000,24500,'completed','2026-11-03 15:53:00','2026-11-03 16:38:00','2026-11-03 15:53:00','2026-11-03 15:53:00'),(60,'INV-20260829-0060',12,'Dimas Saputra',NULL,'walk_in','pickup',NULL,0,'Tanjung Balai Selatan','Diambil langsung di outlet','cod','paid',NULL,NULL,22500,0,22500,'completed','2026-08-29 16:00:00','2026-08-29 16:45:00','2026-08-29 16:00:00','2026-08-29 16:00:00'),(61,'INV-20261028-0061',12,'Dimas Saputra',5,'online','delivery','Kurir Hemat Hessa',5000,'Tanjung Balai Selatan','Diterima oleh pelanggan (Driver Andi)','transfer','paid',NULL,NULL,22500,3000,24500,'completed','2026-10-28 17:07:00','2026-10-28 17:52:00','2026-10-28 17:07:00','2026-10-28 17:07:00'),(62,'INV-20261001-0062',13,'Wulan Safitri',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Meranti, Asahan','Diterima oleh pelanggan (Driver Andi)','cod','paid',NULL,NULL,17000,0,22000,'completed','2026-10-01 18:14:00','2026-10-01 18:59:00','2026-10-01 18:14:00','2026-10-01 18:14:00'),(63,'INV-20260918-0063',14,'Hendri Gunawan',NULL,'online','pickup',NULL,0,'Rawang Panca Arga','Diambil langsung di outlet','transfer','paid',NULL,NULL,17000,0,17000,'completed','2026-09-18 19:21:00','2026-09-18 20:06:00','2026-09-18 19:21:00','2026-09-18 19:21:00'),(64,'INV-20260718-0064',NULL,'Pembeli Langsung #1',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-07-18 14:15:00','2026-07-18 14:15:00','2026-07-18 14:15:00','2026-07-18 14:15:00'),(65,'INV-20260812-0065',NULL,'Pembeli Langsung #2',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-08-12 15:15:00','2026-08-12 15:15:00','2026-08-12 15:15:00','2026-08-12 15:15:00'),(66,'INV-20260906-0066',NULL,'Pembeli Langsung #3',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-09-06 16:15:00','2026-09-06 16:15:00','2026-09-06 16:15:00','2026-09-06 16:15:00'),(67,'INV-20261001-0067',NULL,'Pembeli Langsung #4',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-10-01 17:15:00','2026-10-01 17:15:00','2026-10-01 17:15:00','2026-10-01 17:15:00'),(68,'INV-20261018-0068',NULL,'Pembeli Langsung #5',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-10-18 18:15:00','2026-10-18 18:15:00','2026-10-18 18:15:00','2026-10-18 18:15:00'),(69,'INV-20261105-0069',NULL,'Pembeli Langsung #6',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-11-05 14:15:00','2026-11-05 14:15:00','2026-11-05 14:15:00','2026-11-05 14:15:00'),(70,'INV-20261121-0070',NULL,'Pembeli Langsung #7',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-11-21 15:15:00','2026-11-21 15:15:00','2026-11-21 15:15:00','2026-11-21 15:15:00'),(71,'INV-20261201-0071',NULL,'Pembeli Langsung #8',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-01 16:15:00','2026-12-01 16:15:00','2026-12-01 16:15:00','2026-12-01 16:15:00'),(72,'INV-20261211-0072',NULL,'Pembeli Langsung #9',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-11 17:15:00','2026-12-11 17:15:00','2026-12-11 17:15:00','2026-12-11 17:15:00'),(73,'INV-20261211-0073',NULL,'Pembeli Langsung #10',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-11 18:15:00','2026-12-11 18:15:00','2026-12-11 18:15:00','2026-12-11 18:15:00'),(74,'INV-20261212-0074',NULL,'Pembeli Langsung #11',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-12 14:15:00','2026-12-12 14:15:00','2026-12-12 14:15:00','2026-12-12 14:15:00'),(75,'INV-20261212-0075',NULL,'Pembeli Langsung #12',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-12 15:15:00','2026-12-12 15:15:00','2026-12-12 15:15:00','2026-12-12 15:15:00'),(76,'INV-20261213-0076',NULL,'Pembeli Langsung #13',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-13 16:15:00','2026-12-13 16:15:00','2026-12-13 16:15:00','2026-12-13 16:15:00'),(77,'INV-20261213-0077',NULL,'Pembeli Langsung #14',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-13 17:15:00','2026-12-13 17:15:00','2026-12-13 17:15:00','2026-12-13 17:15:00'),(78,'INV-20261214-0078',NULL,'Pembeli Langsung #15',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-14 18:15:00','2026-12-14 18:15:00','2026-12-14 18:15:00','2026-12-14 18:15:00'),(79,'INV-20261214-0079',NULL,'Pembeli Langsung #16',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-14 14:15:00','2026-12-14 14:15:00','2026-12-14 14:15:00','2026-12-14 14:15:00'),(80,'INV-20261214-0080',NULL,'Pembeli Langsung #17',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-14 15:15:00','2026-12-14 15:15:00','2026-12-14 15:15:00','2026-12-14 15:15:00'),(81,'INV-20261215-0081',NULL,'Pembeli Langsung #18',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-15 16:15:00','2026-12-15 16:15:00','2026-12-15 16:15:00','2026-12-15 16:15:00'),(82,'INV-20261215-0082',NULL,'Pembeli Langsung #19',NULL,'walk_in','pickup',NULL,0,'Outlet Hessa Air Genting','Transaksi kasir langsung','cod','paid',NULL,NULL,32000,0,32000,'completed','2026-12-15 17:15:00','2026-12-15 17:15:00','2026-12-15 17:15:00','2026-12-15 17:15:00'),(83,'INV-20261215-0083',3,'Gitsa Laras Tika',NULL,'online','delivery','Kurir Lokal Express',8000,'Kisaran Timur, Asahan','Driver Bang Riko sedang menuju alamat tujuan','cod','unpaid',NULL,NULL,20000,0,28000,'delivering',NULL,NULL,'2026-12-14 23:39:31','2026-12-15 02:39:31'),(84,'INV-20261215-0084',4,'Rina Amelia',NULL,'online','pickup',NULL,0,'Hessa Air Genting Dusun II','Pesanan matang dan siap diambil di outlet','cod','unpaid',NULL,NULL,20000,0,20000,'ready_for_pickup',NULL,NULL,'2026-12-15 00:39:31','2026-12-15 02:39:31'),(85,'INV-20261215-0085',6,'Rafi Hidayat',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Air Batu, Asahan','Sedang dimasak di dapur','cod','unpaid',NULL,NULL,20000,0,25000,'processing',NULL,NULL,'2026-12-15 01:39:31','2026-12-15 02:39:31'),(86,'INV-20261215-0086',9,'Sari Dewi',NULL,'online','delivery','Kurir Hemat Hessa',5000,'Sei Dadap, Asahan','Menunggu verifikasi admin','cod','unpaid',NULL,NULL,20000,0,25000,'pending',NULL,NULL,'2026-12-15 02:39:31','2026-12-15 02:39:31');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `category` enum('seblak','menu_matang','topping','camilan','paket') NOT NULL DEFAULT 'topping',
  `description` text DEFAULT NULL,
  `price` int(11) unsigned NOT NULL,
  `stock` int(11) unsigned NOT NULL DEFAULT 50,
  `image_path` varchar(255) DEFAULT NULL,
  `allow_custom_seblak` tinyint(1) NOT NULL DEFAULT 0,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `category` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'Seblak Prasmanan Kuah / Nyemek','seblak','Racikan seblak bumbu kencur khas (kerupuk, makaroni, sayur, telur). Pilih level pedas 1-5, kuah/nyemek, lalu tambah topping favoritmu.',8000,120,'assets/images/docs/outlet-spanduk.jpg',1,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(2,'Seblak Original Komplit','seblak','Porsi komplit siap santap berisi kerupuk seblak, makaroni, bakso, sosis, siomay, dan telur dengan racikan level pedas 1-5.',15000,80,'assets/images/docs/outlet-spanduk.jpg',1,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(3,'Paket Bundling Seblak + Ceker Mercon','paket','Paket hemat Seblak Original Komplit dipadukan dengan Ceker Mercon daun jeruk yang pedas gurih.',22000,50,'assets/images/products/ceker-mercon.jpg',1,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(4,'Chicken Roll Crispy','camilan','Camilan chicken roll gurih renyah disajikan hangat dengan cocolan saus sambal pedas manis.',12000,60,'assets/images/products/bakso-mix-mercon.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(5,'Ceker Mercon','menu_matang','Ceker empuk dimasak sambal mercon daun jeruk yang nendang dan pedas nikmat.',10000,45,'assets/images/products/ceker-mercon.jpg',1,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(6,'Bakso Mix Mercon','menu_matang','Aneka bakso dan olahan seafood berbalut sambal mercon cabai rawit dan daun jeruk segar.',10000,45,'assets/images/products/bakso-mix-mercon.jpg',1,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(7,'Mie Hot','menu_matang','Mie pedas gurih dengan taburan ayam suwir, daun bawang, sambal merah, dan pangsit goreng renyah.',10000,50,'assets/images/products/mie-hot.jpg',1,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(8,'Sosis','topping','Topping sosis ayam gurih untuk seblak prasmanan.',2000,150,'assets/images/products/sosis.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(9,'Dumpling Keju','topping','Dumpling isi keju lumer favorit pelanggan seblak.',2500,140,'assets/images/products/dumpling-keju.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(10,'Sosis Besar','topping','Sosis ukuran jumbo kenyal dan gurih.',3000,100,'assets/images/products/sosis-besar.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(11,'Crab Stick','topping','Olahan daging kepiting lembut manis gurih.',2000,130,'assets/images/products/crab-stick.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(12,'Dumpling Ayam','topping','Dumpling isi daging ayam cincang berbumbu.',2500,140,'assets/images/products/dumpling-ayam.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(13,'Baso','topping','Bakso sapi dan ikan kenyal cocok untuk kuah pedas.',2000,160,'assets/images/products/baso.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(14,'Otak-otak','topping','Otak-otak ikan lembut beraroma daun bawang.',2500,120,'assets/images/products/otak-otak.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(15,'Baso Udang','topping','Bakso olahan udang dan wortel bertekstur kenyal.',2500,120,'assets/images/products/baso-udang.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(16,'Chikuwa','topping','Chikuwa ikan panggang khas Jepang untuk kuah seblak.',1500,150,'assets/images/products/chikuwa.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(17,'Pangsit Isi Ayam','topping','Pangsit rebus kulit lembut dengan isian ayam gurih.',1000,180,'assets/images/products/pangsit-ayam.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(18,'Batagor','topping','Tahu batagor kering yang meresap kuah bumbu kencur.',1000,180,'assets/images/products/batagor.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(19,'Siomay','topping','Siomay kukus lembut pelengkap wajib seblak.',1000,180,'assets/images/products/siomay.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(20,'Fish Roll Twister','topping','Fish roll motif spiral merah putih kenyal dan gurih.',2500,110,'assets/images/products/fish-roll-twister.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(21,'Jamur Enoki','topping','Jamur enoki segar renyah menyerap kuah seblak.',1500,140,'assets/images/products/enoki.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(22,'Mie Tiaw (Kwetiau)','topping','Kwetiau kenyal mengenyangkan untuk campuran seblak.',1000,160,'assets/images/products/mie-tiaw.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31'),(23,'Sawi Hijau','topping','Sayuran sawi segar penyeimbang rasa pedas gurih.',1000,160,'assets/images/products/sawi.jpg',0,1,'2026-07-18 02:39:31','2026-12-15 02:39:31');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promotions`
--

DROP TABLE IF EXISTS `promotions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `promotions` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `discount_type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `discount_value` int(11) unsigned NOT NULL,
  `min_purchase` int(11) unsigned NOT NULL DEFAULT 0,
  `target_segment` enum('all','non_member','champions','loyal','potential','at_risk','lost') NOT NULL DEFAULT 'all',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promotions`
--

LOCK TABLES `promotions` WRITE;
/*!40000 ALTER TABLE `promotions` DISABLE KEYS */;
INSERT INTO `promotions` VALUES (1,'CHAMP20','Diskon Eksklusif Champions 20%','Apresiasi khusus pelanggan segmen Champions yang paling aktif berbelanja.','percent',20,20000,'champions','2026-10-16','2027-02-13',1,'2026-12-15 02:39:31','2026-12-15 02:39:31'),(2,'LOYAL10','Voucher Pelanggan Setia 10%','Potongan 10% untuk segmen Loyal Customers setiap pemesanan bundling & seblak.','percent',10,15000,'loyal','2026-10-16','2027-02-13',1,'2026-12-15 02:39:31','2026-12-15 02:39:31'),(3,'POTEN5K','Hemat Rp 5.000 Pesan Ulang','Voucher dorongan repeat order khusus pelanggan segmen Potential Loyalist.','fixed',5000,20000,'potential','2026-10-16','2027-02-13',1,'2026-12-15 02:39:31','2026-12-15 02:39:31'),(4,'WINBACK15','Promo Kangen Win-Back 15%','Diskon spesial penarikan kembali untuk pelanggan segmen At Risk.','percent',15,15000,'at_risk','2026-11-15','2027-01-29',1,'2026-12-15 02:39:31','2026-12-15 02:39:31'),(5,'HEMATUMUM','Potongan Rp 3.000 Semua Member','Promo umum untuk seluruh pelanggan terdaftar Seblak Nyemil Nyempil.','fixed',3000,15000,'all','2026-10-16','2027-02-13',1,'2026-12-15 02:39:31','2026-12-15 02:39:31');
/*!40000 ALTER TABLE `promotions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_targets`
--

DROP TABLE IF EXISTS `sales_targets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_targets` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `period_year` smallint(5) unsigned NOT NULL,
  `period_month` tinyint(3) unsigned NOT NULL,
  `target_amount` int(11) unsigned NOT NULL,
  `updated_by` int(11) unsigned DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `period_year_period_month` (`period_year`,`period_month`),
  KEY `sales_targets_updated_by_foreign` (`updated_by`),
  CONSTRAINT `sales_targets_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_targets`
--

LOCK TABLES `sales_targets` WRITE;
/*!40000 ALTER TABLE `sales_targets` DISABLE KEYS */;
INSERT INTO `sales_targets` VALUES (1,2026,7,220000,1,'2026-12-15 02:39:31'),(2,2026,8,265000,1,'2026-12-15 02:39:31'),(3,2026,9,430000,1,'2026-12-15 02:39:31'),(4,2026,10,440000,1,'2026-12-15 02:39:31'),(5,2026,11,490000,1,'2026-12-15 02:39:31'),(6,2026,12,590000,1,'2026-12-15 02:39:31');
/*!40000 ALTER TABLE `sales_targets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `store_profiles`
--

DROP TABLE IF EXISTS `store_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_profiles` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `store_name` varchar(150) NOT NULL,
  `owner_name` varchar(120) NOT NULL,
  `address` text NOT NULL,
  `maps_url` varchar(500) DEFAULT NULL,
  `operating_hours` varchar(120) NOT NULL,
  `contact_whatsapp` varchar(30) NOT NULL,
  `contact_whatsapp_2` varchar(30) DEFAULT NULL,
  `contact_email` varchar(150) DEFAULT NULL,
  `contact_instagram` varchar(100) DEFAULT NULL,
  `bank_account_info` varchar(255) DEFAULT NULL,
  `rfm_config_json` text NOT NULL,
  `automation_config_json` longtext DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_profiles`
--

LOCK TABLES `store_profiles` WRITE;
/*!40000 ALTER TABLE `store_profiles` DISABLE KEYS */;
INSERT INTO `store_profiles` VALUES (1,'Seblak Nyemil Nyempil','Novia Ariyandini','Jalan Hessa Air Genting, Kebun Kelapa Dusun IV, Kab. Asahan, Sumatera Utara','https://maps.app.goo.gl/ZfvpycjW3b6kH9Tf8','Setiap Hari, 11.00 - 21.00 WIB','0896-7785-9011','0895-2143-8944','halo@seblaknyempil.id','@seblak.nyemilnyempil','SeaBank 9012-3456-7890 / BRI 1234-01-005678-53-1 a.n. Novia Ariyandini','{\"recency\":{\"s5\":7,\"s4\":14,\"s3\":30,\"s2\":60},\"frequency\":{\"s5\":10,\"s4\":6,\"s3\":3,\"s2\":2},\"monetary\":{\"s5\":250000,\"s4\":150000,\"s3\":75000,\"s2\":30000}}','{\"enabled\":true,\"birthday_enabled\":true,\"winback_enabled\":true,\"winback_days\":30,\"payment_reminder_hours\":24,\"smtp_enabled\":false,\"smtp_host\":\"\",\"smtp_port\":587,\"smtp_crypto\":\"tls\",\"smtp_user\":\"\",\"smtp_pass\":\"\",\"from_email\":\"halo@seblaknyempil.id\",\"from_name\":\"Seblak Nyemil Nyempil\",\"last_daily_run\":null}','2026-12-15 02:39:31');
/*!40000 ALTER TABLE `store_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(25) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('owner','admin','cs','customer') DEFAULT 'customer',
  `customer_category` enum('Baru','Loyal','VIP') DEFAULT 'Baru',
  `pipeline_stage` enum('prospek','negosiasi','deal','loyal') DEFAULT 'prospek',
  `pipeline_notes` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'owner','Novia Ariyandini','owner@seblaknyemil.com','089677859011','Jalan Hessa Air Genting, Kebun Kelapa Dusun IV',NULL,'$2y$10$rbB7Og/XRWsbftdT26mLM.S8hI.B7AoMy/9/3cqc7SRhELWg1i8Rq','owner','Baru','prospek',NULL,1,NULL,'2026-06-18 02:39:31','2026-12-15 02:39:31'),(2,'admin','Admin Kasir Seblak','admin@seblaknyemil.com','089521438944','Jalan Hessa Air Genting, Kebun Kelapa Dusun IV',NULL,'$2y$10$tM4auBPD/KD3P9LcRcbvQ.BIobgUf3AAhXstKBIbQ1jeQuon0OP/a','admin','Baru','prospek',NULL,1,NULL,'2026-06-18 02:39:31','2026-12-15 02:39:31'),(3,'gitsa','Gitsa Laras Tika','gitsa@gmail.com','081367910254','Kisaran Timur, Asahan','1998-05-14','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','VIP','loyal','Pelanggan rutin level 4 & paket bundling',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(4,'rina','Rina Amelia','rina@gmail.com','081264001122','Hessa Air Genting Dusun II','1999-12-15','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','VIP','loyal','Pelanggan aktif area Hessa, ulang tahun hari ini',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(5,'dinda','Dinda Pratiwi','dinda@gmail.com','085277889900','Kebun Kelapa Dusun IV','1997-08-21','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','VIP','loyal','Suka pesan kemasan keluarga akhir pekan',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(6,'rafi','Rafi Hidayat','rafi@gmail.com','082166778899','Air Batu, Asahan','2000-02-11','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','Loyal','loyal','Langganan mingguan nyemek + ceker',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(7,'putri','Putri Ayu Lestari','putri@gmail.com','081377881122','Hessa Perlompongan','1996-11-03','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','Loyal','loyal','Sering order bundling + topping dumpling',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(8,'budi','Budi Santoso','budi@gmail.com','085360112233','Simpang Empat, Asahan','2001-04-19','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','Loyal','loyal','Pelanggan tetap pesan via portal',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(9,'sari','Sari Dewi','sari@gmail.com','082277445566','Sei Dadap, Asahan','1999-09-09','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','Loyal','deal','Aktif pesan, berpotensi naik ke Champions',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(10,'fajar','Fajar Pratama','fajar@gmail.com','081275889911','Kisaran Barat, Asahan','1998-12-01','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','Baru','deal','Sudah order beberapa kali bulan ini',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(11,'nadia','Nadia Khairani','nadia@gmail.com','085261223344','Pulau Rakyat, Asahan','1997-03-27','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','Baru','deal','Belum order lagi >30 hari, target promo kangen',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(12,'dimas','Dimas Saputra','dimas@gmail.com','081396554433','Tanjung Balai Selatan','2000-07-15','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','Baru','negosiasi','Menanyakan promo akhir bulan via WhatsApp',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(13,'wulan','Wulan Safitri','wulan@gmail.com','082163445511','Meranti, Asahan','1995-10-08','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','Baru','prospek','Pernah order 1x, siap follow-up WINBACK15',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(14,'hendri','Hendri Gunawan','hendri@gmail.com','085270998877','Rawang Panca Arga','1998-06-22','$2y$10$RI43Zc2K3.VH0VWqU2rfLet6lLxEGrT.iRkO7emETkuAQBDXLtBcW','customer','Baru','prospek','Perlu reaktivasi penawaran menu baru',1,NULL,'2026-07-03 02:39:31','2026-12-15 02:39:31'),(15,'cs','Nadia (CS / Sales)','cs@seblaknyempil.id','0896-7785-9012','Outlet Seblak Nyemil Nyempil, Hessa Air Genting',NULL,'$2y$10$g8FvN26XPXbDKVMbU9hmw.xWeDwXIbrnMcfsRN7QSIoCfAT7Mu70K','cs','Baru','prospek',NULL,1,NULL,'2026-08-17 02:39:31','2026-12-15 02:39:31'),(16,'cs_rani','Rani Permata (CS / Sales)','rani@seblaknyempil.id','0895-2143-8955','Outlet Seblak Nyemil Nyempil, Asahan',NULL,'$2y$10$g8FvN26XPXbDKVMbU9hmw.xWeDwXIbrnMcfsRN7QSIoCfAT7Mu70K','cs','Baru','prospek',NULL,1,NULL,'2026-09-16 02:39:31','2026-12-15 02:39:31'),(17,'putra','Putra Wijaya','putra@mail.com','0812-6600-8812','Bunut Barat, Kisaran, Asahan','2002-12-15','$2y$10$sfvuDlt.oDkJWzPzrXk2bey6EigM0pts0gfFyXtShMsrqQVjmu0GK','customer','Baru','prospek','Member baru mendaftar bulan ini',1,NULL,'2026-12-13 02:39:31','2026-12-15 02:39:31');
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

-- Dump completed on 2026-12-15  2:39:33
