-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: fashion_ecommerce
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `subject_type` varchar(255) DEFAULT NULL,
  `subject_id` varchar(255) DEFAULT NULL,
  `description` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `properties` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`properties`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `activity_logs_user_id_action_index` (`user_id`,`action`),
  CONSTRAINT `activity_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,1,'product.deleted','App\\Models\\Product','14','Deleted/Archived garment Live Delete Test (deleted)','127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.6456',NULL,'2026-11-14 13:47:37','2026-11-14 13:47:37'),(2,1,'product.deleted','App\\Models\\Product','11','Deleted/Archived garment Slim Fit Jeans (deleted)','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-14 14:02:13','2026-11-14 14:02:13'),(3,1,'product.deleted','App\\Models\\Product','15','Deleted/Archived garment Temporary Test Garment (deleted)','127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.6456',NULL,'2026-11-16 09:44:09','2026-11-16 09:44:09'),(4,NULL,'user.created','App\\Models\\User','3','Created user \'Initial Tester\' (workflow.tester.1794843898@example.com) with role \'Customer\' by System','127.0.0.1','Symfony',NULL,'2026-11-16 10:44:58','2026-11-16 10:44:58'),(5,NULL,'user.updated','App\\Models\\User','3','Updated user \'Updated Tester Name\' (workflow.tester.updated.1794843898@example.com) by System','127.0.0.1','Symfony',NULL,'2026-11-16 10:44:58','2026-11-16 10:44:58'),(6,NULL,'user.updated','App\\Models\\User','3','Updated user \'Updated Tester Name\' (workflow.tester.updated.1794843898@example.com) by System','127.0.0.1','Symfony',NULL,'2026-11-16 10:44:58','2026-11-16 10:44:58'),(7,NULL,'user.status_toggled','App\\Models\\User','3','Toggled user \'Updated Tester Name\' status to \'suspended\' by System','127.0.0.1','Symfony',NULL,'2026-11-16 10:44:58','2026-11-16 10:44:58'),(8,NULL,'user.status_toggled','App\\Models\\User','3','Toggled user \'Updated Tester Name\' status to \'active\' by System','127.0.0.1','Symfony',NULL,'2026-11-16 10:44:59','2026-11-16 10:44:59'),(9,NULL,'user.deleted','App\\Models\\User','3','Deleted user \'Updated Tester Name\' (Archived with historical orders) by System','127.0.0.1','Symfony',NULL,'2026-11-16 10:45:00','2026-11-16 10:45:00'),(10,1,'toggle_test_payment_mode',NULL,NULL,'Administrator disabled test payment mode.','192.168.100.106','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','{\"enabled\":false}','2026-11-17 12:03:13','2026-11-17 12:03:13'),(11,1,'toggle_test_payment_mode',NULL,NULL,'Administrator enabled test payment mode.','192.168.100.106','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','{\"enabled\":true}','2026-11-17 12:03:21','2026-11-17 12:03:21'),(12,1,'toggle_test_payment_mode',NULL,NULL,'Administrator disabled test payment mode.','192.168.100.106','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','{\"enabled\":false}','2026-11-17 12:03:30','2026-11-17 12:03:30'),(13,1,'product.created','App\\Models\\Product','31','Created garment Leah Boone (SKU: Ipsum nostrud simil) with 12 variants.','192.168.100.106','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36',NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `addresses`
--

DROP TABLE IF EXISTS `addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `addresses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `company` varchar(255) DEFAULT NULL,
  `street` varchar(255) NOT NULL,
  `apartment` varchar(255) DEFAULT NULL,
  `city` varchar(255) NOT NULL,
  `state` varchar(255) NOT NULL,
  `zip_code` varchar(255) NOT NULL,
  `country` varchar(255) NOT NULL DEFAULT 'United States',
  `phone` varchar(255) DEFAULT NULL,
  `type` enum('shipping','billing','both') NOT NULL DEFAULT 'both',
  `is_default_shipping` tinyint(1) NOT NULL DEFAULT 0,
  `is_default_billing` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `addresses_user_id_is_default_shipping_index` (`user_id`,`is_default_shipping`),
  KEY `addresses_user_id_is_default_billing_index` (`user_id`,`is_default_billing`),
  CONSTRAINT `addresses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `addresses`
--

LOCK TABLES `addresses` WRITE;
/*!40000 ALTER TABLE `addresses` DISABLE KEYS */;
INSERT INTO `addresses` VALUES (1,2,'Alex','Morgan',NULL,'742 Evergreen Terrace','Apt 4B','Brooklyn','NY','11201','United States','+1 (555) 019-2834','both',1,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(2,2,'Alex','Morgan',NULL,'120 Broadway','Suite 1500','New York','NY','10271','United States','+1 (555) 019-2834','both',0,0,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(3,4,'Ada','Lovelace',NULL,'12 Ockham Park','','East Horsley','Surrey','KT24 6PD','United Kingdom','+15552345678','shipping',1,1,'2026-11-17 08:39:07','2026-11-17 08:39:07'),(4,5,'Ada','Lovelace',NULL,'12 Ockham Park','','East Horsley','Surrey','KT24 6PD','United Kingdom','+15552345678','shipping',1,1,'2026-11-17 08:39:30','2026-11-17 08:39:30'),(5,1,'MySQL','Tester',NULL,'123 InnoDB Way','','San Jose','CA','95113','United States','+1 (555) 100-2000','shipping',1,1,'2026-11-17 11:36:14','2026-11-17 11:36:14'),(6,1,'MySQL','Webhook',NULL,'456 InnoDB Blvd','','San Jose','CA','95113','United States','+1 (555) 100-2000','shipping',0,0,'2026-11-17 11:36:15','2026-11-17 11:36:15'),(7,1,'MySQL','Race',NULL,'789 Concurrency Way','','San Jose','CA','95113','United States','+1 (555) 100-2000','shipping',0,0,'2026-11-17 12:18:10','2026-11-17 12:18:10'),(8,1,'MySQL','Cancelled',NULL,'101 Race Ave','','San Jose','CA','95113','United States','+1 (555) 100-2000','shipping',0,0,'2026-11-17 12:18:10','2026-11-17 12:18:10'),(9,1,'MySQL','DoubleCancel',NULL,'202 Double Way','','San Jose','CA','95113','United States','+1 (555) 100-2000','shipping',0,0,'2026-11-17 12:18:10','2026-11-17 12:18:10'),(10,1,'Simul','Tester',NULL,'100 Race Rd','','Anytown','CA','90210','United States','+1 (555) 100-2000','shipping',0,0,'2026-11-17 13:07:31','2026-11-17 13:07:31'),(11,1,'SimulPay','Race',NULL,'200 Parallel Way','','Anytown','CA','90210','United States','+1 (555) 100-2000','shipping',0,0,'2026-11-17 13:07:32','2026-11-17 13:07:32'),(12,12,'Jane','Doe',NULL,'123 Evergreen Terrace','','Brooklyn','NY','11201','United States','555-0199','shipping',1,1,'2026-11-19 10:11:30','2026-11-19 10:11:30'),(13,13,'Jane','Doe',NULL,'123 Main St','','New York','NY','10001','United States','555-1234','shipping',1,1,'2026-11-19 10:20:48','2026-11-19 10:20:48'),(14,14,'Hammad','Hassan',NULL,'Model Colony','street 16 house no 72','Karachi','England','75050','United States','123456789','shipping',1,1,'2026-11-19 11:50:29','2026-11-19 11:50:29');
/*!40000 ALTER TABLE `addresses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attribute_values`
--

DROP TABLE IF EXISTS `attribute_values`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attribute_values` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `attribute_id` bigint(20) unsigned NOT NULL,
  `value` varchar(255) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attribute_values_attribute_id_value_unique` (`attribute_id`,`value`),
  CONSTRAINT `attribute_values_attribute_id_foreign` FOREIGN KEY (`attribute_id`) REFERENCES `product_attributes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attribute_values`
--

LOCK TABLES `attribute_values` WRITE;
/*!40000 ALTER TABLE `attribute_values` DISABLE KEYS */;
INSERT INTO `attribute_values` VALUES (1,1,'XS',NULL,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(2,1,'S',NULL,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(3,1,'M',NULL,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(4,1,'L',NULL,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(5,1,'XL',NULL,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(6,1,'XXL',NULL,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(7,2,'Oatmeal Heather','#e5ded4','2026-11-17 09:11:10','2026-11-17 09:11:10'),(8,2,'Olive Sage','#5a6855','2026-11-17 09:11:10','2026-11-17 09:11:10'),(9,2,'Washed Black','#222222','2026-11-17 09:11:10','2026-11-17 09:11:10'),(10,2,'Pure White','#ffffff','2026-11-17 09:11:10','2026-11-17 09:11:10'),(11,2,'Deep Navy','#1c2536','2026-11-17 09:11:10','2026-11-17 09:11:10'),(12,2,'Camel Tan','#c19a6b','2026-11-17 09:11:10','2026-11-17 09:11:10'),(13,2,'Forest Moss','#354a3b','2026-11-17 09:11:10','2026-11-17 09:11:10'),(14,2,'Charcoal Melange','#36454f','2026-11-17 09:11:10','2026-11-17 09:11:10'),(15,2,'Terracotta','#c46851','2026-11-17 09:11:10','2026-11-17 09:11:10'),(16,2,'Slate Grey','#708090','2026-11-17 09:11:10','2026-11-17 09:11:10'),(17,2,'Dusty Rose','#dcae96','2026-11-17 09:11:10','2026-11-17 09:11:10'),(18,2,'Raw Indigo','#1f2e4d','2026-11-17 09:11:10','2026-11-17 09:11:10');
/*!40000 ALTER TABLE `attribute_values` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `banners`
--

DROP TABLE IF EXISTS `banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `banners` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `image_desktop` varchar(255) NOT NULL,
  `image_mobile` varchar(255) DEFAULT NULL,
  `button_text` varchar(255) DEFAULT NULL,
  `button_url` varchar(255) DEFAULT NULL,
  `position` varchar(255) NOT NULL DEFAULT 'hero_main',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `banners_position_index` (`position`),
  KEY `banners_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `banners`
--

LOCK TABLES `banners` WRITE;
/*!40000 ALTER TABLE `banners` DISABLE KEYS */;
INSERT INTO `banners` VALUES (1,'The Spring/Summer Edit','Architectural silhouettes and featherweight flax linens designed for balmy days.','https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=1600&auto=format&fit=crop&q=80','https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80','Explore the Collection','/shop','hero_main',1,1,'2026-11-14 12:28:20','2026-11-17 09:11:35'),(2,'Tailored Essentials','Modern luxury fundamentals engineered with organic cotton and Japanese indigo.','https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=1600&auto=format&fit=crop&q=80','https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=800&auto=format&fit=crop&q=80','Shop Menswear','/catalog?gender=men','hero_main',1,2,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(3,'Modern Tailored Essentials','Everyday fundamentals engineered with organic cotton, Italian wool, and Japanese selvedge.','https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=1600&auto=format&fit=crop&q=80','https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=800&auto=format&fit=crop&q=80','Shop Menswear','/shop?gender=men','hero_main',1,2,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(4,'Artisanal Footwear & Leather','Handcrafted low-top calfskin sneakers and Tuscan vegetable-tanned bags.','https://images.unsplash.com/photo-1549298916-b41d501d3772?w=1600&auto=format&fit=crop&q=80','https://images.unsplash.com/photo-1549298916-b41d501d3772?w=800&auto=format&fit=crop&q=80','Discover Shoes & Bags','/shop?category=shoes','hero_main',1,3,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(5,'Complimentary Worldwide Ground Shipping','On all orders above $50. Seamless 30-day returns and exchanges guaranteed.','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=1200&auto=format&fit=crop&q=80','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=600&auto=format&fit=crop&q=80','Learn More','/shop','promo_strip',1,1,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(6,'Mid-Season Wardrobe Savings: Use Code FASHION20','Save 20% on orders exceeding $100 across all in-stock seasonal garments.','https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=1200&auto=format&fit=crop&q=80','https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=600&auto=format&fit=crop&q=80','Claim 20% Off','/shop','promo_strip',1,2,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(7,'The Normandy Linen Edit','Light, breathable, and effortlessly cool summer separates.','https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=1200&auto=format&fit=crop&q=80','https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=600&auto=format&fit=crop&q=80','Shop Linen','/shop?tag=breathable-flax','collection_banner',1,1,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(8,'Modern Minimalist Tailoring','Architectural blazers, tailored trousers, and silk slips.','https://images.unsplash.com/photo-1544441893-675973e31985?w=1200&auto=format&fit=crop&q=80','https://images.unsplash.com/photo-1544441893-675973e31985?w=600&auto=format&fit=crop&q=80','Shop Tailoring','/shop?tag=tailored','collection_banner',1,2,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(9,'Pure Mongolian Cashmere','Cloud-soft knitwear responsibly sourced and crafted to endure.','https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=1200&auto=format&fit=crop&q=80','https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=600&auto=format&fit=crop&q=80','Shop Cashmere','/shop?tag=cashmere-blend','collection_banner',1,3,'2026-11-17 09:11:35','2026-11-17 09:11:35');
/*!40000 ALTER TABLE `banners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `blog_categories`
--

DROP TABLE IF EXISTS `blog_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blog_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_categories_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blog_categories`
--

LOCK TABLES `blog_categories` WRITE;
/*!40000 ALTER TABLE `blog_categories` DISABLE KEYS */;
INSERT INTO `blog_categories` VALUES (1,'Styling Guides','styling-guides','2026-11-17 07:47:59','2026-11-17 07:47:59'),(2,'Wardrobe Foundations','wardrobe-foundations','2026-11-17 07:47:59','2026-11-17 07:47:59'),(3,'Sustainable Living','sustainable-living','2026-11-17 09:11:35','2026-11-17 09:11:35'),(4,'Fabric & Care','fabric-and-care','2026-11-17 09:11:35','2026-11-17 09:11:35');
/*!40000 ALTER TABLE `blog_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `blog_post_tag`
--

DROP TABLE IF EXISTS `blog_post_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blog_post_tag` (
  `blog_post_id` bigint(20) unsigned NOT NULL,
  `blog_tag_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`blog_post_id`,`blog_tag_id`),
  KEY `blog_post_tag_blog_tag_id_foreign` (`blog_tag_id`),
  CONSTRAINT `blog_post_tag_blog_post_id_foreign` FOREIGN KEY (`blog_post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `blog_post_tag_blog_tag_id_foreign` FOREIGN KEY (`blog_tag_id`) REFERENCES `blog_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blog_post_tag`
--

LOCK TABLES `blog_post_tag` WRITE;
/*!40000 ALTER TABLE `blog_post_tag` DISABLE KEYS */;
INSERT INTO `blog_post_tag` VALUES (1,1),(1,3),(2,1),(2,2),(3,3),(4,4),(4,5),(5,3),(5,4),(6,1),(6,6),(7,1),(7,3);
/*!40000 ALTER TABLE `blog_post_tag` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `blog_posts`
--

DROP TABLE IF EXISTS `blog_posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blog_posts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `author_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `published_at` timestamp NULL DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `view_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_posts_slug_unique` (`slug`),
  KEY `blog_posts_category_id_foreign` (`category_id`),
  KEY `blog_posts_author_id_foreign` (`author_id`),
  KEY `blog_posts_is_published_index` (`is_published`),
  CONSTRAINT `blog_posts_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `blog_posts_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blog_posts`
--

LOCK TABLES `blog_posts` WRITE;
/*!40000 ALTER TABLE `blog_posts` DISABLE KEYS */;
INSERT INTO `blog_posts` VALUES (1,1,1,'5 Casual Looks For Any Day','5-casual-looks-for-any-day','Discover the 5 go-to outfit combinations designed for busy mornings, weekend coffee strolls, and everything in between.','<p>Building a versatile capsule wardrobe does not require an endless closet. It begins with foundational garments engineered to pair harmoniously together.</p><p><strong>Look 1: The Monochromatic Neutral.</strong> Pair the Oatmeal Relaxed Fit Tee with British Khaki Easy Chinos and Clean White Leather Sneakers. The soft earthy tones deliver instant visual calm and refined elegance.</p><p><strong>Look 2: Weekend Layering.</strong> Layer our heavy-brushed Overshirt over a Forest Moss Essential Tee. Leave the buttons open for an easy drape.</p><p><strong>Look 3: Relaxed Indigo.</strong> Combine our Japanese selvedge denim trucker jacket with easy chinos and low-top leather kicks for an authentic weekend staple.</p><p><strong>Look 4: The Elevated Hoodie.</strong> A dense, structured French Terry hoodie paired with tailored trousers bridges the gap between home comfort and cafe sophistication.</p><p><strong>Look 5: Resort Ease.</strong> Wear an airy linen-blend button-down untucked over washed denim with the sleeves rolled twice.</p>','https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=800&auto=format&fit=crop&q=80',1,'2026-11-12 09:11:35','5 Casual Looks For Any Day — WearDay Styling Guides','5 modern, effortless everyday outfit ideas for men and women.',0,'2026-11-17 07:47:59','2026-11-17 09:11:35'),(2,1,1,'Layering 101 Made Simple','layering-101-made-simple','Master textures, weights, and proportions with our straightforward three-layer rule for unpredictable weather.','<p>Layering is not just about staying warm; it is the most effective tool to introduce texture, depth, and personality to a minimalist outfit.</p><p><strong>The Base:</strong> Always start with a breathable organic cotton or modal base. A 180-220 GSM tee ensures natural temperature regulation against the skin.</p><p><strong>The Mid-Layer:</strong> Think utility overshirts, open-weave linen shirts, or fine-gauge knits. This layer provides thermal insulation while adding subtle tactile interest.</p><p><strong>The Outer Shell:</strong> A structured denim trucker or canvas chore jacket provides wind resistance and structural silhouette definition.</p>','https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=800&auto=format&fit=crop&q=80',1,'2026-11-07 09:11:35','Layering 101 Made Simple — WearDay','A guide to layering modern menswear and womenswear effortlessly.',0,'2026-11-17 07:47:59','2026-11-17 09:11:35'),(3,2,1,'From Work To Weekend','from-work-to-weekend','How versatile tailoring, subtle palettes, and clean footwear make desk-to-dinner transitions effortless.','<p>Modern work environments require clothes that transition effortlessly between professional settings and personal evenings.</p><p>Start with sharp, tapered trousers crafted with built-in stretch. Pair them with a clean crisp tailored tee during daylight hours, and slip into an Italian unstructured blazer for evening reservations.</p>','https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80',1,'2026-10-30 07:47:59','From Work To Weekend — WearDay Wardrobe','Desk to dinner styling principles for modern urban living.',0,'2026-11-17 07:47:59','2026-11-17 07:47:59'),(4,4,1,'The Complete Care Guide for Pure Cashmere & Merino Wool','complete-care-guide-cashmere-merino-wool','How washing techniques, cedar blocks, and gentle debobbling keep luxury knitwear pristine for decades.','<p>Fine knitwear is an investment in timeless comfort. With proper care, Grade-A cashmere and extra-fine Merino wool garments can maintain their cloud-soft hand feel for a lifetime.</p><p><strong>Washing:</strong> Wool fibers are self-cleaning due to natural lanolin. Air out your garments between wears, and hand-wash only when necessary using cold water and specialized pH-neutral wool wash.</p><p><strong>Drying:</strong> Never wring or twist wet woolens. Roll the garment in a clean cotton towel to absorb excess water, then reshape and lay flat on a horizontal drying rack away from sunlight.</p><p><strong>Storage:</strong> Always store knits folded, never on hangers which will cause the shoulders to stretch. Protect against moths using natural red cedar blocks or lavender sachets.</p>','https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=800&auto=format&fit=crop&q=80',1,'2026-11-03 09:11:35','Cashmere & Merino Wool Care Guide — WearDay','Expert tips for washing, drying, and preserving luxury knitwear.',1,'2026-11-17 09:11:35','2026-11-17 09:13:35'),(5,3,1,'Why French Flax Linen Is the Ultimate Warm-Weather Textile','why-french-flax-linen-is-the-ultimate-summer-textile','Explore the rich history, breathability, and natural thermo-regulating properties of Normandy linen fibers.','<p>Few natural textiles command as much reverence during warm seasons as authentic French flax linen. Cultivated in the unique microclimate of Normandy, flax requires virtually no irrigation and zero synthetic pesticides.</p><p>The hollow structure of the flax fiber acts as a natural air conditioner, absorbing up to 20% of its weight in moisture before even feeling damp. Over time, friction and laundering break down pectin bonds, making the fabric noticeably softer with every passing year.</p>','https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80',1,'2026-10-30 09:11:35','Why French Flax Linen Is the Ultimate Summer Textile — WearDay','The sustainability and performance advantages of French Normandy linen.',0,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(6,2,1,'Modern Tailoring: Breaking Free From Rigid Office Rules','modern-tailoring-breaking-free-office-rules','How unconstructed shoulders, relaxed pleats, and pairing blazers with leather sneakers redefined formal dressing.','<p>The modern wardrobe no longer abides by rigid, stiff corporate conventions. Today’s tailoring prioritizes ease of movement, soft unlined silhouettes, and versatile cross-context styling.</p><p>An unstructured wool blazer worn over a crisp heavyweight tee and relaxed pleated trousers delivers effortless polish without feeling constrained. Finish the look with clean white leather cupsole sneakers for the modern city aesthetic.</p>','https://images.unsplash.com/photo-1544441893-675973e31985?w=800&auto=format&fit=crop&q=80',1,'2026-10-26 09:11:35','Modern Tailoring: Breaking Free From Rigid Office Rules — WearDay','Unstructured blazers, relaxed pleats, and modern tailoring styling advice.',0,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(7,2,1,'The 10-Garment Capsule Wardrobe Blueprint','the-10-garment-capsule-wardrobe-blueprint','How ten thoughtfully selected garments can generate over 40 distinct, elevated outfits for every season.','<p>Decision fatigue is real. By paring down your wardrobe to ten high-quality, interchangeable garments, you free up mental clarity while looking immaculately put together every morning.</p><p>The formula: 2 organic tees (Oatmeal & Black), 1 Oxford button-down, 1 heavy overshirt, 1 pair of selvedge denim, 1 pair of tailored chinos, 1 fine-gauge sweater, 1 timeless jacket, and 2 pairs of versatile footwear. Combine them across neutral earthy tones for effortless daily cohesion.</p>','https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?w=800&auto=format&fit=crop&q=80',1,'2026-10-22 09:11:35','The 10-Garment Capsule Wardrobe Blueprint — WearDay','Simplify your closet with our proven 10-piece capsule wardrobe formula.',0,'2026-11-17 09:11:35','2026-11-17 09:11:35');
/*!40000 ALTER TABLE `blog_posts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `blog_tags`
--

DROP TABLE IF EXISTS `blog_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blog_tags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_tags_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `blog_tags`
--

LOCK TABLES `blog_tags` WRITE;
/*!40000 ALTER TABLE `blog_tags` DISABLE KEYS */;
INSERT INTO `blog_tags` VALUES (1,'Capsule Wardrobe','capsule-wardrobe','2026-11-17 07:47:59','2026-11-17 07:47:59'),(2,'Layering','layering','2026-11-17 07:47:59','2026-11-17 07:47:59'),(3,'Everyday Style','everyday-style','2026-11-17 07:47:59','2026-11-17 07:47:59'),(4,'Organic Textiles','organic-textiles','2026-11-17 09:11:35','2026-11-17 09:11:35'),(5,'Care Guide','care-guide','2026-11-17 09:11:35','2026-11-17 09:11:35'),(6,'Modern Tailoring','modern-tailoring','2026-11-17 09:11:35','2026-11-17 09:11:35');
/*!40000 ALTER TABLE `blog_tags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `brands`
--

DROP TABLE IF EXISTS `brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `brands` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brands_slug_unique` (`slug`),
  KEY `brands_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `brands`
--

LOCK TABLES `brands` WRITE;
/*!40000 ALTER TABLE `brands` DISABLE KEYS */;
INSERT INTO `brands` VALUES (1,'WearDay Studio','wearday-studio','https://images.unsplash.com/photo-1544441893-675973e31985?w=200&auto=format&fit=crop&q=80','https://wearday.com','In-house signature modern tailoring and everyday elevated wardrobe staples designed in New York.',1,'2026-11-14 12:28:20','2026-11-17 09:11:10'),(2,'Urban Thread','urban-thread','https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?w=200&auto=format&fit=crop&q=80','https://urbanthread.co','Contemporary streetwear and relaxed aesthetic tailored for fluid city life and daily transit.',1,'2026-11-14 12:28:20','2026-11-17 09:11:10'),(3,'Minimalist Co','minimalist-co','https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=200&auto=format&fit=crop&q=80','https://minimalistco.design','Clean architectural silhouettes made from premium organic textiles and natural earth dyes.',1,'2026-11-14 12:28:20','2026-11-17 09:11:10'),(4,'Artisan Atelier','artisan-atelier','https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=200&auto=format&fit=crop&q=80','https://artisanatelier.it','Heritage hand-finished luxury outerwear and structured evening tailoring from Milan.',1,'2026-11-14 12:28:20','2026-11-17 09:11:10'),(5,'EcoKnit','ecoknit','https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=200&auto=format&fit=crop&q=80','https://ecoknitwear.org','Sustainable Merino wool and recycled cashmere essentials certified under the Responsible Wool Standard.',1,'2026-11-14 12:28:20','2026-11-17 09:11:10'),(6,'Nordic Woolens','nordic-woolens','https://images.unsplash.com/photo-1576566588028-4147f3842f27?w=200&auto=format&fit=crop&q=80','https://nordicwoolens.se','Sub-zero thermal comfort and Scandinavian heavy-gauge knitwear built to endure the elements.',1,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(7,'Monochrome Lab','monochrome-lab','https://images.unsplash.com/photo-1529156069898-49953e39b3ac?w=200&auto=format&fit=crop&q=80','https://monochromelab.tokyo','Technical fabrics, utilitarian cuts, and minimalist grayscale colorways for modern explorers.',1,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(8,'Atelier Riviera','atelier-riviera','https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=200&auto=format&fit=crop&q=80','https://atelier-riviera.fr','Sun-drenched Mediterranean tailoring, breathable French flax linens, and effortless warm-weather elegance.',1,'2026-11-17 09:11:10','2026-11-17 09:11:10');
/*!40000 ALTER TABLE `brands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('wearday-cache-0ac8df60b2308f4ce24f04f6e2e6bed6','i:1;',1795115402),('wearday-cache-0ac8df60b2308f4ce24f04f6e2e6bed6:timer','i:1795115402;',1795115402),('wearday-cache-3043e199d706e2ae194b252957897dd8','i:1;',1795199019),('wearday-cache-3043e199d706e2ae194b252957897dd8:timer','i:1795199019;',1795199019),('wearday-cache-5ca53ed8b6eb4698607b6b8000827cd5','i:1;',1795115402),('wearday-cache-5ca53ed8b6eb4698607b6b8000827cd5:timer','i:1795115402;',1795115402),('wearday-cache-d321af947b03024526b226053831c308','i:1;',1795199019),('wearday-cache-d321af947b03024526b226053831c308:timer','i:1795199019;',1795199019),('wearday-cache-product.1.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:3;s:6:\"counts\";a:5:{i:5;i:3;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:3;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.10.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.12.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.17.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:2;s:6:\"counts\";a:5:{i:5;i:2;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:2;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.18.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:1;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.19.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:1;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.2.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.20.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:1;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.21.review_stats','a:5:{s:13:\"averageRating\";d:4;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:1;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:100;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.22.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:2;s:6:\"counts\";a:5:{i:5;i:2;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:2;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.23.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:1;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.24.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:2;s:6:\"counts\";a:5:{i:5;i:2;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:2;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.25.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:1;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.26.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:1;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.27.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:1;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.28.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:1;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.29.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:2;s:6:\"counts\";a:5:{i:5;i:2;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:2;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.3.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.30.review_stats','a:5:{s:13:\"averageRating\";d:5;s:10:\"totalCount\";i:1;s:6:\"counts\";a:5:{i:5;i:1;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:100;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:1;s:10:\"percentage\";d:100;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.31.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.4.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795521994),('wearday-cache-product.5.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.6.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.7.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.8.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-product.9.review_stats','a:5:{s:13:\"averageRating\";d:0;s:10:\"totalCount\";i:0;s:6:\"counts\";a:5:{i:5;i:0;i:4;i:0;i:3;i:0;i:2;i:0;i:1;i:0;}s:11:\"percentages\";a:5:{i:5;d:0;i:4;d:0;i:3;d:0;i:2;d:0;i:1;d:0;}s:9:\"breakdown\";a:5:{i:0;a:3:{s:4:\"star\";i:5;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:1;a:3:{s:4:\"star\";i:4;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:2;a:3:{s:4:\"star\";i:3;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:3;a:3:{s:4:\"star\";i:2;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}i:4;a:3:{s:4:\"star\";i:1;s:5:\"count\";i:0;s:10:\"percentage\";d:0;}}}',1795265858),('wearday-cache-setting.tax_rate_percentage','d:8;',2110540707);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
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
-- Table structure for table `cart_items`
--

DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cart_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `variant_id` bigint(20) unsigned DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `selected_size` varchar(255) DEFAULT NULL,
  `selected_color` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_items_cart_id_product_id_variant_id_unique` (`cart_id`,`product_id`,`variant_id`),
  KEY `cart_items_product_id_foreign` (`product_id`),
  KEY `cart_items_variant_id_foreign` (`variant_id`),
  CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cart_items`
--

LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
INSERT INTO `cart_items` VALUES (13,11,29,NULL,1,139.00,'S','Pure White','2026-11-19 11:53:30','2026-11-19 11:53:30'),(14,11,6,NULL,1,19.99,'L','Forest Moss','2026-11-19 11:54:38','2026-11-19 11:54:38'),(15,11,7,NULL,1,49.99,'L','Natural Ecru','2026-11-19 11:54:39','2026-11-19 11:54:39'),(16,11,3,NULL,1,39.99,'L','British Khaki','2026-11-19 11:54:40','2026-11-19 11:54:40'),(17,11,8,NULL,1,69.99,'42','All White','2026-11-19 11:54:41','2026-11-19 11:54:41'),(18,9,1,3,4,19.99,'L','Oatmeal Heather','2026-11-19 12:32:00','2026-11-19 12:34:34');
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `carts`
--

DROP TABLE IF EXISTS `carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `carts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `session_id` varchar(255) DEFAULT NULL,
  `coupon_code` varchar(255) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `carts_user_id_session_id_index` (`user_id`,`session_id`),
  KEY `carts_session_id_index` (`session_id`),
  CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `carts`
--

LOCK TABLES `carts` WRITE;
/*!40000 ALTER TABLE `carts` DISABLE KEYS */;
INSERT INTO `carts` VALUES (1,NULL,'test-session-1794849556539',NULL,0.00,0.00,0.00,0.00,0.00,'2026-11-16 12:19:18','2026-11-16 12:19:20'),(2,NULL,'test-live-cart-1452043741',NULL,0.00,0.00,0.00,0.00,0.00,'2026-11-16 12:46:25','2026-11-16 12:46:26'),(3,NULL,'audit-readonly-1563718711',NULL,0.00,0.00,0.00,0.00,0.00,'2026-11-16 12:50:53','2026-11-16 12:50:59'),(4,NULL,'audit-readonly-B-1339630008',NULL,0.00,0.00,10.00,0.00,10.00,'2026-11-16 12:50:58','2026-11-16 12:50:58'),(5,NULL,'test-post-immediate-1240942087',NULL,0.00,0.00,0.00,0.00,0.00,'2026-11-16 13:11:48','2026-11-16 13:11:49'),(8,NULL,'test-session-123',NULL,0.00,0.00,0.00,0.00,0.00,'2026-11-19 08:22:15','2026-11-19 08:22:30'),(9,2,NULL,'WEARDAY15',79.96,11.99,0.00,5.44,73.41,'2026-11-19 10:00:28','2026-11-19 12:34:39'),(11,14,NULL,NULL,318.96,0.00,0.00,25.52,344.48,'2026-11-19 11:50:36','2026-11-19 11:54:41');
/*!40000 ALTER TABLE `carts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `gender` enum('men','women','unisex','all') NOT NULL DEFAULT 'all',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `seo_title` varchar(255) DEFAULT NULL,
  `seo_description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`),
  KEY `categories_parent_id_foreign` (`parent_id`),
  KEY `categories_gender_is_active_sort_order_index` (`gender`,`is_active`,`sort_order`),
  KEY `categories_gender_index` (`gender`),
  KEY `categories_is_active_index` (`is_active`),
  KEY `categories_is_featured_index` (`is_featured`),
  CONSTRAINT `categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,NULL,'Men\'s Clothing','men','Refined menswear engineered for clean silhouettes and effortless comfort.','https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=800&auto=format&fit=crop&q=80','men',1,1,1,'Men\'s Clothing & Essentials — WearDay','Shop modern tailoring, organic tees, selvedge denim, and premium outerwear for men.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(2,NULL,'Women\'s Clothing','women','Elevated women’s wardrobe classics blending modern sophistication and timeless design.','https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80','women',2,1,1,'Women\'s Fashion & Capsule Wardrobe — WearDay','Explore refined women’s dresses, tailoring, knitwear, and effortless separates.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(3,NULL,'Accessories','accessories','Curated premium leather bags, wool scarves, hats, and minimalist accents.','https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=800&auto=format&fit=crop&q=80','all',3,1,1,'Minimalist Leather & Lifestyle Accessories — WearDay','Handcrafted full-grain leather bags, cashmere scarves, and luxury essentials.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(4,1,'Shirts','men-shirts',NULL,'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=600&auto=format&fit=crop&q=80','men',1,1,1,'Shirts — WearDay Collection','Shop curated Shirts crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(5,1,'T-Shirts & Polos','men-t-shirts',NULL,'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=600&auto=format&fit=crop&q=80','men',2,1,1,'T-Shirts & Polos — WearDay Collection','Shop curated T-Shirts & Polos crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(6,1,'Jeans & Trousers','men-jeans',NULL,'https://images.unsplash.com/photo-1542272604-780c96856592?w=600&auto=format&fit=crop&q=80','men',3,1,1,'Jeans & Trousers — WearDay Collection','Shop curated Jeans & Trousers crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(7,1,'Jackets & Coats','men-jackets',NULL,'https://images.unsplash.com/photo-1495105787522-5334e3ffa0ef?w=600&auto=format&fit=crop&q=80','men',4,1,1,'Jackets & Coats — WearDay Collection','Shop curated Jackets & Coats crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(8,1,'Hoodies & Sweats','men-hoodies',NULL,'https://images.unsplash.com/photo-1556905055-8f358a7a47b2?w=600&auto=format&fit=crop&q=80','men',5,1,1,'Hoodies & Sweats — WearDay Collection','Shop curated Hoodies & Sweats crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(9,2,'Dresses','women-dresses',NULL,'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=600&auto=format&fit=crop&q=80','women',1,1,1,'Dresses — WearDay Collection','Shop curated Dresses crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(10,2,'Tops & Blouses','women-tops',NULL,'https://images.unsplash.com/photo-1534126511673-b6899657816a?w=600&auto=format&fit=crop&q=80','women',2,1,1,'Tops & Blouses — WearDay Collection','Shop curated Tops & Blouses crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(11,2,'Jeans & Pants','women-jeans',NULL,'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?w=600&auto=format&fit=crop&q=80','women',3,1,1,'Jeans & Pants — WearDay Collection','Shop curated Jeans & Pants crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(12,2,'Blazers & Outerwear','women-jackets',NULL,'https://images.unsplash.com/photo-1544441893-675973e31985?w=600&auto=format&fit=crop&q=80','women',4,1,1,'Blazers & Outerwear — WearDay Collection','Shop curated Blazers & Outerwear crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(13,2,'Knitwear & Sweaters','women-knitwear',NULL,'https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=600&auto=format&fit=crop&q=80','women',5,1,1,'Knitwear & Sweaters — WearDay Collection','Shop curated Knitwear & Sweaters crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-14 12:28:20','2026-11-17 09:11:10'),(14,NULL,'Footwear','shoes','Artisanal leather sneakers, suede Chelsea boots, and timeless minimalist shoes.','https://images.unsplash.com/photo-1549298916-b41d501d3772?w=800&auto=format&fit=crop&q=80','all',4,1,1,'Handcrafted Footwear & Sneakers — WearDay','Clean leather low-top sneakers and Goodyear-welted boots engineered for daily wear.','2026-11-17 09:11:10','2026-11-17 09:11:10'),(15,1,'Knitwear & Sweaters','men-knitwear',NULL,'https://images.unsplash.com/photo-1620799140408-edc6dcb6d633?w=600&auto=format&fit=crop&q=80','men',6,1,1,'Knitwear & Sweaters — WearDay Collection','Shop curated Knitwear & Sweaters crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-17 09:11:10','2026-11-17 09:11:10'),(16,1,'Shorts & Casual','men-shorts',NULL,'https://images.unsplash.com/photo-1591195853828-11db59a44f6b?w=600&auto=format&fit=crop&q=80','men',7,1,1,'Shorts & Casual — WearDay Collection','Shop curated Shorts & Casual crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-17 09:11:10','2026-11-17 09:11:10'),(17,2,'Skirts','women-skirts',NULL,'https://images.unsplash.com/photo-1583496661160-fb5886a0aaaa?w=600&auto=format&fit=crop&q=80','women',6,1,1,'Skirts — WearDay Collection','Shop curated Skirts crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-17 09:11:10','2026-11-17 09:11:10'),(18,3,'Bags & Backpacks','accessories-bags',NULL,'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=600&auto=format&fit=crop&q=80','all',1,1,1,'Bags & Backpacks — WearDay Collection','Shop curated Bags & Backpacks crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-17 09:11:10','2026-11-17 09:11:10'),(19,3,'Scarves & Hats','accessories-scarves',NULL,'https://images.unsplash.com/photo-1607604276583-eef5d076aa5f?w=600&auto=format&fit=crop&q=80','all',2,1,1,'Scarves & Hats — WearDay Collection','Shop curated Scarves & Hats crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-17 09:11:10','2026-11-17 09:11:10'),(20,3,'Leather Goods & Belts','accessories-leather',NULL,'https://images.unsplash.com/photo-1624222247344-550fb60583dc?w=600&auto=format&fit=crop&q=80','all',3,1,1,'Leather Goods & Belts — WearDay Collection','Shop curated Leather Goods & Belts crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-17 09:11:10','2026-11-17 09:11:10'),(21,14,'Sneakers','shoes-sneakers',NULL,'https://images.unsplash.com/photo-1549298916-b41d501d3772?w=600&auto=format&fit=crop&q=80','all',1,1,1,'Sneakers — WearDay Collection','Shop curated Sneakers crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-17 09:11:10','2026-11-17 09:11:10'),(22,14,'Boots & Loafers','shoes-boots',NULL,'https://images.unsplash.com/photo-1608256246200-53e635b5b65f?w=600&auto=format&fit=crop&q=80','all',2,1,1,'Boots & Loafers — WearDay Collection','Shop curated Boots & Loafers crafted from luxury organic fabrics with modern tailored silhouettes.','2026-11-17 09:11:10','2026-11-17 09:11:10');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `coupon_category`
--

DROP TABLE IF EXISTS `coupon_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupon_category` (
  `coupon_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`coupon_id`,`category_id`),
  KEY `coupon_category_category_id_foreign` (`category_id`),
  CONSTRAINT `coupon_category_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_category_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coupon_category`
--

LOCK TABLES `coupon_category` WRITE;
/*!40000 ALTER TABLE `coupon_category` DISABLE KEYS */;
/*!40000 ALTER TABLE `coupon_category` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `coupon_product`
--

DROP TABLE IF EXISTS `coupon_product`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupon_product` (
  `coupon_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`coupon_id`,`product_id`),
  KEY `coupon_product_product_id_foreign` (`product_id`),
  CONSTRAINT `coupon_product_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_product_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coupon_product`
--

LOCK TABLES `coupon_product` WRITE;
/*!40000 ALTER TABLE `coupon_product` DISABLE KEYS */;
/*!40000 ALTER TABLE `coupon_product` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `coupon_usages`
--

DROP TABLE IF EXISTS `coupon_usages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupon_usages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `coupon_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `order_number` varchar(255) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `coupon_usages_user_id_foreign` (`user_id`),
  KEY `coupon_usages_coupon_id_user_id_index` (`coupon_id`,`user_id`),
  KEY `coupon_usages_order_number_index` (`order_number`),
  CONSTRAINT `coupon_usages_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `coupon_usages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coupon_usages`
--

LOCK TABLES `coupon_usages` WRITE;
/*!40000 ALTER TABLE `coupon_usages` DISABLE KEYS */;
/*!40000 ALTER TABLE `coupon_usages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `coupons`
--

DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupons` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `type` enum('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `value` decimal(10,2) NOT NULL,
  `min_spend` decimal(10,2) DEFAULT NULL,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `usage_limit_total` int(11) DEFAULT NULL,
  `usage_limit_per_customer` int(11) NOT NULL DEFAULT 1,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`),
  KEY `coupons_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coupons`
--

LOCK TABLES `coupons` WRITE;
/*!40000 ALTER TABLE `coupons` DISABLE KEYS */;
INSERT INTO `coupons` VALUES (1,'WELCOME10','10% off your entire first fashion order','percentage',10.00,30.00,50.00,1000,1,0,NULL,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(2,'FASHION20','20% VIP seasonal shopping discount on orders over $100','percentage',20.00,100.00,80.00,500,2,0,NULL,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(3,'SAVE15','$15 instant cash credit on orders over $75','fixed',15.00,75.00,NULL,200,1,0,NULL,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(4,'AUTUMN25','25% off seasonal outerwear and premium knitwear on orders over $120','percentage',25.00,120.00,100.00,300,1,0,NULL,NULL,1,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(5,'TAILORING30','$30 instant VIP deduction on luxury tailoring orders over $150','fixed',30.00,150.00,NULL,150,1,0,NULL,NULL,1,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(6,'FREESHIP','Complimentary free expedited shipping coupon code on orders over $40','fixed',15.00,40.00,15.00,1000,5,0,NULL,NULL,1,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(7,'WEARDAY15','15% off orders over $40','percentage',15.00,40.00,50.00,1000,5,0,NULL,NULL,1,'2026-11-19 12:03:07','2026-11-19 12:03:07');
/*!40000 ALTER TABLE `coupons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_profiles`
--

DROP TABLE IF EXISTS `customer_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_profiles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('men','women','other','unspecified') NOT NULL DEFAULT 'unspecified',
  `preferred_currency` varchar(10) NOT NULL DEFAULT 'USD',
  `marketing_opt_in` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_profiles_user_id_unique` (`user_id`),
  CONSTRAINT `customer_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_profiles`
--

LOCK TABLES `customer_profiles` WRITE;
/*!40000 ALTER TABLE `customer_profiles` DISABLE KEYS */;
INSERT INTO `customer_profiles` VALUES (1,2,NULL,'unspecified','USD',1,NULL,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(3,4,NULL,'unspecified','USD',1,NULL,'2026-11-17 08:39:07','2026-11-17 08:39:07'),(4,5,NULL,'unspecified','USD',1,NULL,'2026-11-17 08:39:30','2026-11-17 08:39:30'),(5,12,NULL,'unspecified','USD',1,NULL,'2026-11-19 10:11:29','2026-11-19 10:11:29'),(6,13,NULL,'unspecified','USD',1,NULL,'2026-11-19 10:20:48','2026-11-19 10:20:48'),(7,14,NULL,'unspecified','USD',1,NULL,'2026-11-19 11:50:29','2026-11-19 11:50:29');
/*!40000 ALTER TABLE `customer_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_logs`
--

DROP TABLE IF EXISTS `email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `email_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `recipient_email` varchar(255) NOT NULL,
  `recipient_name` varchar(255) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `template_name` varchar(255) NOT NULL,
  `status` enum('queued','sent','failed') NOT NULL DEFAULT 'queued',
  `error_message` text DEFAULT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload`)),
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `email_logs_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_logs`
--

LOCK TABLES `email_logs` WRITE;
/*!40000 ALTER TABLE `email_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exchanges`
--

DROP TABLE IF EXISTS `exchanges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exchanges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `return_id` bigint(20) unsigned NOT NULL,
  `original_order_id` bigint(20) unsigned NOT NULL,
  `new_order_id` bigint(20) unsigned DEFAULT NULL,
  `requested_size` varchar(255) DEFAULT NULL,
  `requested_color` varchar(255) DEFAULT NULL,
  `status` enum('pending','ordered','dispatched','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exchanges_return_id_foreign` (`return_id`),
  KEY `exchanges_original_order_id_foreign` (`original_order_id`),
  KEY `exchanges_new_order_id_foreign` (`new_order_id`),
  CONSTRAINT `exchanges_new_order_id_foreign` FOREIGN KEY (`new_order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `exchanges_original_order_id_foreign` FOREIGN KEY (`original_order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exchanges_return_id_foreign` FOREIGN KEY (`return_id`) REFERENCES `returns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exchanges`
--

LOCK TABLES `exchanges` WRITE;
/*!40000 ALTER TABLE `exchanges` DISABLE KEYS */;
/*!40000 ALTER TABLE `exchanges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `faqs`
--

DROP TABLE IF EXISTS `faqs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faqs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `category` varchar(255) NOT NULL DEFAULT 'general',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `faqs_category_index` (`category`),
  KEY `faqs_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faqs`
--

LOCK TABLES `faqs` WRITE;
/*!40000 ALTER TABLE `faqs` DISABLE KEYS */;
INSERT INTO `faqs` VALUES (1,'How does WearDay sizing work?','Our garments are tailored true to modern American/European sizing. For boxy cuts (like our Relaxed Fit Tee), choose your typical size for the intended drape, or size down for a slimmer silhouette. You will find an exact measurement chart on every product detail page.','sizing',1,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(2,'What is your return policy?','We proudly offer a 30-day return window from the day your package is delivered. Items must be unworn, unwashed, with original brand tags attached. Return shipping labels are generated automatically through your online account portal.','returns',2,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(3,'How long does shipping take?','Orders placed by 2 PM EST ship same day. Standard Ground shipping typically arrives within 3-5 business days. FedEx Express courier arrives in 1-2 business days.','shipping',3,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(4,'Do you allow guest checkout?','To guarantee flawless order tracking, shipment tracking, seamless returns, and address history, we automatically create a secure customer account for new shoppers upon checkout with a password setup link sent to your email.','orders',4,1,'2026-11-14 12:28:20','2026-11-14 12:28:20');
/*!40000 ALTER TABLE `faqs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `homepage_sections`
--

DROP TABLE IF EXISTS `homepage_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `homepage_sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `section_key` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`content`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `homepage_sections_section_key_unique` (`section_key`),
  KEY `homepage_sections_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `homepage_sections`
--

LOCK TABLES `homepage_sections` WRITE;
/*!40000 ALTER TABLE `homepage_sections` DISABLE KEYS */;
/*!40000 ALTER TABLE `homepage_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventories`
--

DROP TABLE IF EXISTS `inventories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `variant_id` bigint(20) unsigned DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `reserved_quantity` int(11) NOT NULL DEFAULT 0,
  `low_stock_threshold` int(11) NOT NULL DEFAULT 5,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventories_product_id_variant_id_unique` (`product_id`,`variant_id`),
  KEY `inventories_variant_id_foreign` (`variant_id`),
  KEY `inventories_quantity_reserved_quantity_index` (`quantity`,`reserved_quantity`),
  CONSTRAINT `inventories_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventories_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventories`
--

LOCK TABLES `inventories` WRITE;
/*!40000 ALTER TABLE `inventories` DISABLE KEYS */;
INSERT INTO `inventories` VALUES (1,1,1,16,1,5,'2026-11-14 12:28:20','2026-11-19 10:11:29'),(2,1,2,32,0,5,'2026-11-14 12:28:20','2026-11-17 13:07:49'),(3,1,3,24,2,5,'2026-11-14 12:28:20','2026-11-19 11:32:48'),(4,1,4,15,1,5,'2026-11-14 12:28:20','2026-11-19 11:02:33'),(5,1,5,20,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(6,2,6,19,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(7,2,7,22,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(8,2,8,15,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(9,3,9,28,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(10,3,10,25,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(11,4,11,40,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(12,4,12,35,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(13,5,13,14,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(14,5,14,20,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(15,6,15,45,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(16,6,16,50,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(17,7,17,25,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(18,7,18,22,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(19,8,19,25,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(20,8,20,20,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(21,9,21,50,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(22,10,22,35,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(23,11,23,30,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(24,12,24,38,0,5,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(25,17,25,15,0,5,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(26,17,26,28,0,5,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(27,17,27,22,0,5,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(28,17,28,10,0,5,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(29,17,29,18,0,5,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(30,17,30,14,0,5,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(31,18,31,20,0,5,'2026-11-17 09:11:31','2026-11-17 09:11:31'),(32,18,32,35,0,5,'2026-11-17 09:11:32','2026-11-17 09:11:32'),(33,18,33,25,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(34,18,34,15,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(35,18,35,30,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(36,18,36,20,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(37,19,37,12,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(38,19,38,24,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(39,19,39,18,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(40,19,40,22,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(41,19,41,16,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(42,20,42,14,2,5,'2026-11-17 09:11:34','2026-11-19 11:50:29'),(43,20,43,26,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(44,20,44,20,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(45,20,45,22,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(46,20,46,18,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(47,21,47,16,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(48,21,48,28,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(49,21,49,20,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(50,21,50,18,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(51,21,51,14,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(52,22,52,10,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(53,22,53,18,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(54,22,54,24,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(55,22,55,12,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(56,22,56,16,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(57,23,57,14,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(58,23,58,24,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(59,23,59,28,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(60,23,60,20,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(61,23,61,30,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(62,23,62,15,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(63,24,63,12,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(64,24,64,20,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(65,24,65,25,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(66,24,66,15,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(67,24,67,22,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(68,25,68,14,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(69,25,69,22,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(70,25,70,26,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(71,25,71,18,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(72,25,72,24,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(73,26,73,16,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(74,26,74,28,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(75,26,75,20,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(76,26,76,14,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(77,26,77,22,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(78,27,78,18,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(79,27,79,24,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(80,27,80,12,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(81,28,81,20,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(82,28,82,18,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(83,28,83,15,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(84,29,84,18,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(85,29,85,30,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(86,29,86,24,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(87,29,87,22,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(88,29,88,16,0,5,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(89,30,89,16,0,5,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(90,30,90,22,0,5,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(91,30,91,18,0,5,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(92,30,92,15,0,5,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(93,31,93,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(94,31,94,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(95,31,95,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(96,31,96,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(97,31,97,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(98,31,98,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(99,31,99,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(100,31,100,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(101,31,101,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(102,31,102,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(103,31,103,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(104,31,104,15,0,5,'2026-11-18 07:45:30','2026-11-18 07:45:30');
/*!40000 ALTER TABLE `inventories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_movements`
--

DROP TABLE IF EXISTS `inventory_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `inventory_id` bigint(20) unsigned NOT NULL,
  `variant_id` bigint(20) unsigned DEFAULT NULL,
  `type` enum('initial','order_reservation','reservation_expired','order_deduction','order_cancellation_restore','return_restock','manual_adjustment','damaged_writeoff') NOT NULL,
  `quantity_change` int(11) NOT NULL,
  `quantity_before` int(11) NOT NULL,
  `quantity_after` int(11) NOT NULL,
  `reference_type` varchar(255) DEFAULT NULL,
  `reference_id` varchar(255) DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_movements_inventory_id_foreign` (`inventory_id`),
  KEY `inventory_movements_variant_id_foreign` (`variant_id`),
  KEY `inventory_movements_user_id_foreign` (`user_id`),
  KEY `inventory_movements_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  KEY `inventory_movements_type_index` (`type`),
  CONSTRAINT `inventory_movements_inventory_id_foreign` FOREIGN KEY (`inventory_id`) REFERENCES `inventories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_movements_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=163 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_movements`
--

LOCK TABLES `inventory_movements` WRITE;
/*!40000 ALTER TABLE `inventory_movements` DISABLE KEYS */;
INSERT INTO `inventory_movements` VALUES (1,1,1,'initial',18,0,18,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(2,2,2,'initial',32,0,32,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(3,3,3,'initial',24,0,24,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(4,4,4,'initial',15,0,15,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(5,5,5,'initial',20,0,20,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(6,6,6,'initial',19,0,19,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(7,7,7,'initial',22,0,22,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(8,8,8,'initial',15,0,15,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(9,9,9,'initial',28,0,28,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(10,10,10,'initial',25,0,25,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(11,11,11,'initial',40,0,40,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(12,12,12,'initial',35,0,35,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(13,13,13,'initial',14,0,14,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(14,14,14,'initial',20,0,20,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(15,15,15,'initial',45,0,45,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(16,16,16,'initial',50,0,50,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(17,17,17,'initial',25,0,25,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(18,18,18,'initial',22,0,22,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(19,19,19,'initial',25,0,25,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(20,20,20,'initial',20,0,20,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(21,21,21,'initial',50,0,50,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(22,22,22,'initial',35,0,35,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(23,23,23,'initial',30,0,30,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(24,24,24,'initial',38,0,38,NULL,NULL,NULL,'Initial inventory load for fashion catalog launch','2026-11-14 12:28:20','2026-11-14 12:28:20'),(25,1,1,'order_reservation',-1,18,17,NULL,NULL,NULL,'Reserved 1 units for session/user 4','2026-11-17 08:39:07','2026-11-17 08:39:07'),(26,1,1,'order_deduction',-1,18,17,'App\\Models\\Order','5',NULL,'Order #5 fulfillment deduction','2026-11-17 08:39:07','2026-11-17 08:39:07'),(27,1,1,'order_reservation',-1,17,16,NULL,NULL,NULL,'Reserved 1 units for session/user 5','2026-11-17 08:39:30','2026-11-17 08:39:30'),(28,1,1,'order_deduction',-1,17,16,'App\\Models\\Order','6',NULL,'Order #6 fulfillment deduction','2026-11-17 08:39:30','2026-11-17 08:39:30'),(29,25,25,'initial',15,0,15,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:30','2026-11-17 09:11:30'),(30,26,26,'initial',28,0,28,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:30','2026-11-17 09:11:30'),(31,27,27,'initial',22,0,22,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:30','2026-11-17 09:11:30'),(32,28,28,'initial',10,0,10,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:30','2026-11-17 09:11:30'),(33,29,29,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:30','2026-11-17 09:11:30'),(34,30,30,'initial',14,0,14,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:30','2026-11-17 09:11:30'),(35,31,31,'initial',20,0,20,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:31','2026-11-17 09:11:31'),(36,32,32,'initial',35,0,35,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:32','2026-11-17 09:11:32'),(37,33,33,'initial',25,0,25,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(38,34,34,'initial',15,0,15,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(39,35,35,'initial',30,0,30,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(40,36,36,'initial',20,0,20,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(41,37,37,'initial',12,0,12,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(42,38,38,'initial',24,0,24,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(43,39,39,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(44,40,40,'initial',22,0,22,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(45,41,41,'initial',16,0,16,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(46,42,42,'initial',14,0,14,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(47,43,43,'initial',26,0,26,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(48,44,44,'initial',20,0,20,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(49,45,45,'initial',22,0,22,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(50,46,46,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(51,47,47,'initial',16,0,16,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(52,48,48,'initial',28,0,28,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(53,49,49,'initial',20,0,20,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(54,50,50,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(55,51,51,'initial',14,0,14,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(56,52,52,'initial',10,0,10,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(57,53,53,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(58,54,54,'initial',24,0,24,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(59,55,55,'initial',12,0,12,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(60,56,56,'initial',16,0,16,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(61,57,57,'initial',14,0,14,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(62,58,58,'initial',24,0,24,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(63,59,59,'initial',28,0,28,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(64,60,60,'initial',20,0,20,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(65,61,61,'initial',30,0,30,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(66,62,62,'initial',15,0,15,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(67,63,63,'initial',12,0,12,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(68,64,64,'initial',20,0,20,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(69,65,65,'initial',25,0,25,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(70,66,66,'initial',15,0,15,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(71,67,67,'initial',22,0,22,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(72,68,68,'initial',14,0,14,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(73,69,69,'initial',22,0,22,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(74,70,70,'initial',26,0,26,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(75,71,71,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(76,72,72,'initial',24,0,24,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(77,73,73,'initial',16,0,16,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(78,74,74,'initial',28,0,28,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(79,75,75,'initial',20,0,20,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(80,76,76,'initial',14,0,14,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(81,77,77,'initial',22,0,22,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(82,78,78,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(83,79,79,'initial',24,0,24,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(84,80,80,'initial',12,0,12,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(85,81,81,'initial',20,0,20,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(86,82,82,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(87,83,83,'initial',15,0,15,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(88,84,84,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(89,85,85,'initial',30,0,30,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(90,86,86,'initial',24,0,24,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(91,87,87,'initial',22,0,22,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(92,88,88,'initial',16,0,16,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:34','2026-11-17 09:11:34'),(93,89,89,'initial',16,0,16,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:35','2026-11-17 09:11:35'),(94,90,90,'initial',22,0,22,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:35','2026-11-17 09:11:35'),(95,91,91,'initial',18,0,18,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:35','2026-11-17 09:11:35'),(96,92,92,'initial',15,0,15,NULL,NULL,NULL,'Catalog population inventory stock load','2026-11-17 09:11:35','2026-11-17 09:11:35'),(97,1,1,'order_reservation',-1,16,15,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 11:36:14','2026-11-17 11:36:14'),(98,2,2,'order_reservation',-1,32,31,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 11:36:14','2026-11-17 11:36:14'),(99,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','7',NULL,'Reserved 1 units for Order #7','2026-11-17 11:36:14','2026-11-17 11:36:14'),(100,1,1,'order_reservation',-2,16,14,'App\\Models\\Order','8',NULL,'Reserved 2 units for Order #8','2026-11-17 11:36:15','2026-11-17 11:36:15'),(101,1,1,'order_deduction',-2,16,14,'App\\Models\\Order','8',NULL,'Order #8 payment confirmed - inventory permanently committed','2026-11-17 11:36:15','2026-11-17 11:36:15'),(102,1,1,'order_reservation',-1,16,15,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 12:06:21','2026-11-17 12:06:21'),(103,2,2,'order_reservation',-1,32,31,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 12:06:21','2026-11-17 12:06:21'),(104,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','9',NULL,'Reserved 1 units for Order #9','2026-11-17 12:06:21','2026-11-17 12:06:21'),(105,1,1,'order_reservation',-2,16,14,'App\\Models\\Order','10',NULL,'Reserved 2 units for Order #10','2026-11-17 12:06:21','2026-11-17 12:06:21'),(106,1,1,'order_deduction',-2,16,14,'App\\Models\\Order','10',NULL,'Order #10 payment confirmed - inventory permanently committed','2026-11-17 12:06:21','2026-11-17 12:06:21'),(107,1,1,'order_reservation',-1,16,15,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 12:18:10','2026-11-17 12:18:10'),(108,2,2,'order_reservation',-1,32,31,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 12:18:10','2026-11-17 12:18:10'),(109,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','11',NULL,'Reserved 1 units for Order #11','2026-11-17 12:18:10','2026-11-17 12:18:10'),(110,1,1,'order_reservation',-2,16,14,'App\\Models\\Order','12',NULL,'Reserved 2 units for Order #12','2026-11-17 12:18:10','2026-11-17 12:18:10'),(111,1,1,'order_deduction',-2,16,14,'App\\Models\\Order','12',NULL,'Order #12 payment confirmed - inventory permanently committed','2026-11-17 12:18:10','2026-11-17 12:18:10'),(112,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','13',NULL,'Reserved 1 units for Order #13','2026-11-17 12:18:10','2026-11-17 12:18:10'),(113,1,1,'order_deduction',-1,16,15,'App\\Models\\Order','13',NULL,'Order #13 payment confirmed - inventory permanently committed','2026-11-17 12:18:10','2026-11-17 12:18:10'),(114,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','14',NULL,'Reserved 1 units for Order #14','2026-11-17 12:18:10','2026-11-17 12:18:10'),(115,1,1,'reservation_expired',1,16,17,'App\\Models\\Order','14',NULL,'Released reserved stock for Order #14: Order cancelled / expired','2026-11-17 12:18:10','2026-11-17 12:18:10'),(116,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','15',NULL,'Reserved 1 units for Order #15','2026-11-17 12:18:10','2026-11-17 12:18:10'),(117,1,1,'reservation_expired',1,16,17,'App\\Models\\Order','15',NULL,'Released reserved stock for Order #15: Order cancelled / expired','2026-11-17 12:18:10','2026-11-17 12:18:10'),(118,1,1,'order_reservation',-1,16,15,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 12:18:41','2026-11-17 12:18:41'),(119,2,2,'order_reservation',-1,32,31,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 12:18:41','2026-11-17 12:18:41'),(120,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','16',NULL,'Reserved 1 units for Order #16','2026-11-17 12:18:41','2026-11-17 12:18:41'),(121,1,1,'order_reservation',-2,16,14,'App\\Models\\Order','17',NULL,'Reserved 2 units for Order #17','2026-11-17 12:18:41','2026-11-17 12:18:41'),(122,1,1,'order_deduction',-2,16,14,'App\\Models\\Order','17',NULL,'Order #17 payment confirmed - inventory permanently committed','2026-11-17 12:18:41','2026-11-17 12:18:41'),(123,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','18',NULL,'Reserved 1 units for Order #18','2026-11-17 12:18:41','2026-11-17 12:18:41'),(124,1,1,'order_deduction',-1,16,15,'App\\Models\\Order','18',NULL,'Order #18 payment confirmed - inventory permanently committed','2026-11-17 12:18:41','2026-11-17 12:18:41'),(125,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','19',NULL,'Reserved 1 units for Order #19','2026-11-17 12:18:41','2026-11-17 12:18:41'),(126,1,1,'reservation_expired',1,16,17,'App\\Models\\Order','19',NULL,'Released reserved stock for Order #19: Order cancelled / expired','2026-11-17 12:18:41','2026-11-17 12:18:41'),(127,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','20',NULL,'Reserved 1 units for Order #20','2026-11-17 12:18:41','2026-11-17 12:18:41'),(128,1,1,'reservation_expired',1,16,17,'App\\Models\\Order','20',NULL,'Released reserved stock for Order #20: Order cancelled / expired','2026-11-17 12:18:41','2026-11-17 12:18:41'),(129,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','21',NULL,'Reserved 1 units for Order #21','2026-11-17 13:07:31','2026-11-17 13:07:31'),(130,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','23',NULL,'Reserved 1 units for Order #23','2026-11-17 13:07:32','2026-11-17 13:07:32'),(131,1,1,'order_deduction',-1,16,15,'App\\Models\\Order','23',NULL,'Order #23 payment confirmed - inventory permanently committed','2026-11-17 13:07:33','2026-11-17 13:07:33'),(132,1,1,'order_reservation',-1,16,15,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 13:07:49','2026-11-17 13:07:49'),(133,2,2,'order_reservation',-1,32,31,NULL,NULL,NULL,'Reserved 1 units for session/user 1','2026-11-17 13:07:49','2026-11-17 13:07:49'),(134,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','24',NULL,'Reserved 1 units for Order #24','2026-11-17 13:07:49','2026-11-17 13:07:49'),(135,1,1,'order_reservation',-2,16,14,'App\\Models\\Order','25',NULL,'Reserved 2 units for Order #25','2026-11-17 13:07:50','2026-11-17 13:07:50'),(136,1,1,'order_deduction',-2,16,14,'App\\Models\\Order','25',NULL,'Order #25 payment confirmed - inventory permanently committed','2026-11-17 13:07:50','2026-11-17 13:07:50'),(137,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','26',NULL,'Reserved 1 units for Order #26','2026-11-17 13:07:50','2026-11-17 13:07:50'),(138,1,1,'order_deduction',-1,16,15,'App\\Models\\Order','26',NULL,'Order #26 payment confirmed - inventory permanently committed','2026-11-17 13:07:50','2026-11-17 13:07:50'),(139,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','27',NULL,'Reserved 1 units for Order #27','2026-11-17 13:07:50','2026-11-17 13:07:50'),(140,1,1,'reservation_expired',1,16,17,'App\\Models\\Order','27',NULL,'Released reserved stock for Order #27: Order cancelled / expired','2026-11-17 13:07:50','2026-11-17 13:07:50'),(141,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','28',NULL,'Reserved 1 units for Order #28','2026-11-17 13:07:50','2026-11-17 13:07:50'),(142,1,1,'reservation_expired',1,16,17,'App\\Models\\Order','28',NULL,'Released reserved stock for Order #28: Order cancelled / expired','2026-11-17 13:07:50','2026-11-17 13:07:50'),(143,93,93,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(144,94,94,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(145,95,95,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(146,96,96,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(147,97,97,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(148,98,98,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(149,99,99,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(150,100,100,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(151,101,101,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(152,102,102,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(153,103,103,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(154,104,104,'initial',15,0,15,NULL,NULL,NULL,NULL,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(155,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','30',NULL,'Reserved 1 units for Order #30','2026-11-18 11:02:50','2026-11-18 11:02:50'),(156,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','31',NULL,'Reserved 1 units for Order #31','2026-11-18 11:02:51','2026-11-18 11:02:51'),(157,1,1,'order_deduction',-1,16,15,'App\\Models\\Order','31',NULL,'Order #31 payment confirmed - inventory permanently committed','2026-11-18 11:02:53','2026-11-18 11:02:53'),(158,1,1,'order_reservation',-1,16,15,'App\\Models\\Order','32',NULL,'Reserved 1 units for Order #32','2026-11-19 10:11:29','2026-11-19 10:11:29'),(159,3,3,'order_reservation',-1,24,23,'App\\Models\\Order','33',NULL,'Reserved 1 units for Order #33','2026-11-19 10:20:48','2026-11-19 10:20:48'),(160,4,4,'order_reservation',-1,15,14,'App\\Models\\Order','34',NULL,'Reserved 1 units for Order #34','2026-11-19 11:02:33','2026-11-19 11:02:33'),(161,3,3,'order_reservation',-1,23,22,'App\\Models\\Order','35',NULL,'Reserved 1 units for Order #35','2026-11-19 11:32:48','2026-11-19 11:32:48'),(162,42,42,'order_reservation',-2,14,12,'App\\Models\\Order','36',NULL,'Reserved 2 units for Order #36','2026-11-19 11:50:29','2026-11-19 11:50:29');
/*!40000 ALTER TABLE `inventory_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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
/*!40101 SET character_set_client = utf8 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
INSERT INTO `jobs` VALUES (1,'default','{\"uuid\":\"2b2cf8e9-a91f-4fb7-a120-16f4d0614e89\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:5;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"FwXCqx2HukXQNdF2GM0GxFEyrU86ffl4qGSF3WK1QpbqHgwPCMlYIrKCNPyBy0EV\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794922747,\"delay\":null}',0,NULL,1794922748,1794922748),(2,'default','{\"uuid\":\"ecfb01f1-8037-46c2-9bd8-e45a21aaa1ae\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:5;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"FwXCqx2HukXQNdF2GM0GxFEyrU86ffl4qGSF3WK1QpbqHgwPCMlYIrKCNPyBy0EV\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794922748,\"delay\":null}',0,NULL,1794922748,1794922748),(3,'default','{\"uuid\":\"beb831e4-69f9-4661-9057-db428556ada3\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:5;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"FwXCqx2HukXQNdF2GM0GxFEyrU86ffl4qGSF3WK1QpbqHgwPCMlYIrKCNPyBy0EV\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794922748,\"delay\":null}',0,NULL,1794922748,1794922748),(4,'default','{\"uuid\":\"d735ed56-fcb4-4c67-b4f7-fbda54bc5c9a\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:6;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"btJaTbB5eqmByASXFZD4X0KQ8PbG42HVCJRF9oEDHKNcS3Km4WsyXCaBrfyVREQ1\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794922770,\"delay\":null}',0,NULL,1794922770,1794922770),(5,'default','{\"uuid\":\"69fde644-8e95-426e-9c0f-9beecde73672\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:6;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"btJaTbB5eqmByASXFZD4X0KQ8PbG42HVCJRF9oEDHKNcS3Km4WsyXCaBrfyVREQ1\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794922770,\"delay\":null}',0,NULL,1794922770,1794922770),(6,'default','{\"uuid\":\"69fe131a-d342-46ee-a7e9-5d65388ca555\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:6;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"btJaTbB5eqmByASXFZD4X0KQ8PbG42HVCJRF9oEDHKNcS3Km4WsyXCaBrfyVREQ1\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794922770,\"delay\":null}',0,NULL,1794922770,1794922770),(7,'default','{\"uuid\":\"02df0689-cfed-4d82-a995-a1d34067875e\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:7;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794933374,\"delay\":null}',0,NULL,1794933374,1794933374),(8,'default','{\"uuid\":\"27a9875e-6da1-4911-965c-b7703a391f08\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:7;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794933374,\"delay\":null}',0,NULL,1794933374,1794933374),(9,'default','{\"uuid\":\"c3a3d314-61ee-4ec5-9b1e-794f424e9284\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:7;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794933374,\"delay\":null}',0,NULL,1794933374,1794933374),(10,'default','{\"uuid\":\"e8ce1a27-f2a6-43a7-a1dd-4924b42bb450\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:8;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794933375,\"delay\":null}',0,NULL,1794933375,1794933375),(11,'default','{\"uuid\":\"e586b308-0cdd-43ec-8070-b26a39c2185c\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:8;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794933375,\"delay\":null}',0,NULL,1794933375,1794933375),(12,'default','{\"uuid\":\"1cdc7496-f878-43c4-a38c-b26c90c3cb6e\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:8;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794933375,\"delay\":null}',0,NULL,1794933375,1794933375),(13,'default','{\"uuid\":\"8e4b02ca-d06c-4a81-816e-904d28a2bb4a\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:9;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935181,\"delay\":null}',0,NULL,1794935181,1794935181),(14,'default','{\"uuid\":\"5b23715c-92c7-47bb-ab1c-661ad2453c5a\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:9;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935181,\"delay\":null}',0,NULL,1794935181,1794935181),(15,'default','{\"uuid\":\"f72df65f-5e42-4501-86d1-137758328b78\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:9;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935181,\"delay\":null}',0,NULL,1794935181,1794935181),(16,'default','{\"uuid\":\"bf7c1444-82a1-4936-85e6-761ba47f2e15\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:10;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935181,\"delay\":null}',0,NULL,1794935181,1794935181),(17,'default','{\"uuid\":\"73a9ac9a-2e7d-4b91-b91e-bd273db1e766\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:10;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935181,\"delay\":null}',0,NULL,1794935181,1794935181),(18,'default','{\"uuid\":\"217ab29e-016d-4435-863a-0c09919dfb48\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:10;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935181,\"delay\":null}',0,NULL,1794935181,1794935181),(19,'default','{\"uuid\":\"49d497a7-8a12-4ab2-b874-ec9bcc1c6500\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:11;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(20,'default','{\"uuid\":\"21b989a7-ae65-4e3f-a767-694b8d381c5b\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:11;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(21,'default','{\"uuid\":\"330e13f5-0f11-42cb-905d-fb76e50eb9e3\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:11;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(22,'default','{\"uuid\":\"8582c7ad-831a-4805-b519-c32213da00c5\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:12;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(23,'default','{\"uuid\":\"082af19a-c0b4-4326-b80f-fd62dae57e76\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:12;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(24,'default','{\"uuid\":\"2c1ccf88-eddf-4d28-9ffe-511e9f31da31\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:12;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(25,'default','{\"uuid\":\"64f23ca1-5044-4fa5-9ca5-16e981181dcd\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:13;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(26,'default','{\"uuid\":\"266702c5-cf35-478d-8bd1-42625a8ec2d8\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:13;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(27,'default','{\"uuid\":\"060a264e-2efd-49a4-9096-58e205c02f28\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:13;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(28,'default','{\"uuid\":\"5af20faa-3ba6-417f-9816-de679447b952\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:14;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(29,'default','{\"uuid\":\"8dfef246-caf8-4845-a93f-47ea03234afd\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:14;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(30,'default','{\"uuid\":\"9cb5588f-1a28-4487-956e-44d85d0e2ca4\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:14;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(31,'default','{\"uuid\":\"9ad3a430-fe93-41c5-aa97-f257dd416153\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:15;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(32,'default','{\"uuid\":\"d24804f4-27f8-400a-a44f-819e281feb68\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:15;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(33,'default','{\"uuid\":\"0b093559-26b9-4bc3-b1a3-326e791428b8\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:15;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935890,\"delay\":null}',0,NULL,1794935890,1794935890),(34,'default','{\"uuid\":\"84b3e12c-c234-4954-95b5-0395416f7cb0\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:16;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(35,'default','{\"uuid\":\"6a915814-950a-4e86-a3aa-69b576e83565\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:16;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(36,'default','{\"uuid\":\"88ba540b-18a6-46fa-8716-2e2f0196b74c\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:16;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(37,'default','{\"uuid\":\"d18ef7da-3a14-4dc9-812b-62b6ac3412a5\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:17;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(38,'default','{\"uuid\":\"f68a6d5b-919f-4bd2-b627-7f411609b21e\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:17;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(39,'default','{\"uuid\":\"5fca0ec5-62c4-4270-af78-7686722e4e6b\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:17;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(40,'default','{\"uuid\":\"ea700cea-5bd4-4b08-a91f-6c77f4a9de7d\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:18;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(41,'default','{\"uuid\":\"507a4fb9-8a1c-47a2-b20b-c708694993f4\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:18;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(42,'default','{\"uuid\":\"c30fe211-da1e-4764-ac9b-62207d3936ab\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:18;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(43,'default','{\"uuid\":\"7307e46b-0e13-4614-95c0-e8648c32757b\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:19;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(44,'default','{\"uuid\":\"871070d0-9d0f-4abd-8aca-c618540e4064\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:19;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(45,'default','{\"uuid\":\"e179e945-6c13-4bcd-ab8b-ca2d844569af\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:19;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(46,'default','{\"uuid\":\"0d093d3d-39d1-4020-86f0-0ad0db227d71\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:20;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(47,'default','{\"uuid\":\"20d0251f-8e5c-4acf-85a2-9d7b368bcade\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:20;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(48,'default','{\"uuid\":\"ea2f6da4-6d2f-438c-9b5c-b62ee00e19c8\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:20;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794935921,\"delay\":null}',0,NULL,1794935921,1794935921),(49,'default','{\"uuid\":\"21dcf761-84e5-46ab-8eb8-bff338ec6ce0\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:21;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938851,\"delay\":null}',0,NULL,1794938851,1794938851),(50,'default','{\"uuid\":\"d7b3196d-a126-4e44-b245-39775e015feb\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:21;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938851,\"delay\":null}',0,NULL,1794938851,1794938851),(51,'default','{\"uuid\":\"46329c59-d8c8-4858-bb29-8e5e6ee4bc7e\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:21;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938851,\"delay\":null}',0,NULL,1794938851,1794938851),(52,'default','{\"uuid\":\"636e25cd-394c-4e15-9ac9-cfd7ed90ea9e\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:23;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938852,\"delay\":null}',0,NULL,1794938852,1794938852),(53,'default','{\"uuid\":\"18b5a7b7-bfae-4b0e-8832-4f7a4125ec8f\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:23;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938852,\"delay\":null}',0,NULL,1794938852,1794938852),(54,'default','{\"uuid\":\"f7024ba0-fd74-44a2-bed3-75abda914765\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:23;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938852,\"delay\":null}',0,NULL,1794938852,1794938852),(55,'default','{\"uuid\":\"c336d9e3-fbba-47bb-abdc-6ede81ea8c5c\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:24;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938869,\"delay\":null}',0,NULL,1794938869,1794938869),(56,'default','{\"uuid\":\"e14ea597-cd96-48d4-bed4-04b40b67ee15\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:24;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938869,\"delay\":null}',0,NULL,1794938869,1794938869),(57,'default','{\"uuid\":\"5e548423-76c1-4bd9-8b17-6b56e2b05581\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:24;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938869,\"delay\":null}',0,NULL,1794938869,1794938869),(58,'default','{\"uuid\":\"a1b0a5a9-dd9a-4507-8aa6-810e05999c0d\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:25;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(59,'default','{\"uuid\":\"9ccc9c5d-99e3-46dd-81c6-14b8d0b906f7\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:25;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(60,'default','{\"uuid\":\"3e865878-34d9-4e68-98d1-fb2ee47a8125\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:25;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(61,'default','{\"uuid\":\"1913cfe3-3858-4ec5-87cb-c603999e0a8f\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:26;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(62,'default','{\"uuid\":\"7864f70f-79f8-4491-a62e-8bc3cd9b750f\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:26;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(63,'default','{\"uuid\":\"b86485a9-2e19-42ab-ba8d-575883e3ad75\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:26;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(64,'default','{\"uuid\":\"d603cd19-92a6-4ed7-9e09-a3d31ad15d4c\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:27;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(65,'default','{\"uuid\":\"a3821363-1feb-48e9-b09d-1dab28e4beae\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:27;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(66,'default','{\"uuid\":\"2e8ddee4-e0ad-4507-b62a-97d7e3e793ba\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:27;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(67,'default','{\"uuid\":\"5e6dae2e-4c33-4492-b46d-5b19c9a72471\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:28;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(68,'default','{\"uuid\":\"fb425961-b7a3-4c0f-8f27-d5e5ff838e2f\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:28;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(69,'default','{\"uuid\":\"b2144b6d-3520-4179-b093-e3735c67bfe3\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:28;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1794938870,\"delay\":null}',0,NULL,1794938870,1794938870),(70,'default','{\"uuid\":\"fd27d058-44c4-41fc-a674-0a46f4563d1d\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:30;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795017770,\"delay\":null}',0,NULL,1795017770,1795017770),(71,'default','{\"uuid\":\"19fb909b-4b17-414e-85fa-12e66965d034\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:30;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795017770,\"delay\":null}',0,NULL,1795017770,1795017770),(72,'default','{\"uuid\":\"198594e6-dd16-4755-a245-01333a1b847c\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:30;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795017770,\"delay\":null}',0,NULL,1795017770,1795017770),(73,'default','{\"uuid\":\"448c34ec-e421-4bc9-9c1a-6b5f7f338527\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:31;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795017771,\"delay\":null}',0,NULL,1795017771,1795017771),(74,'default','{\"uuid\":\"043f8133-ff1b-4879-8471-17832e1c666d\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:31;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795017771,\"delay\":null}',0,NULL,1795017771,1795017771),(75,'default','{\"uuid\":\"9b97d006-a475-4d5d-b024-188a81d3fe07\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:31;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795017771,\"delay\":null}',0,NULL,1795017771,1795017771),(76,'default','{\"uuid\":\"cd389934-a063-4318-8c28-c90daffc246b\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:32;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"gNI8RuFBO83q3rnTQvmKnDHP9Zfu9o4g3tx0EwIGtvEsu6qKoIYJkb1rUyvvtBlA\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795101090,\"delay\":null}',0,NULL,1795101090,1795101090),(77,'default','{\"uuid\":\"799745d9-5d16-4e40-a6e5-a43ccd9585c2\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:32;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"gNI8RuFBO83q3rnTQvmKnDHP9Zfu9o4g3tx0EwIGtvEsu6qKoIYJkb1rUyvvtBlA\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795101090,\"delay\":null}',0,NULL,1795101090,1795101090),(78,'default','{\"uuid\":\"cb4c208a-af86-42f8-89a2-a2b1d32b7376\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:32;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"gNI8RuFBO83q3rnTQvmKnDHP9Zfu9o4g3tx0EwIGtvEsu6qKoIYJkb1rUyvvtBlA\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795101090,\"delay\":null}',0,NULL,1795101090,1795101090),(79,'default','{\"uuid\":\"48202498-5a6e-450b-baaa-a0862352c1ee\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:33;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"UX4Zxjs9lE2lpDmFcuJse45lLZSlR9VyqKGcJvbw3rbrbUbk2GxrsIR0PIZiTUUA\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795101648,\"delay\":null}',0,NULL,1795101648,1795101648),(80,'default','{\"uuid\":\"e1402eef-b038-4f52-bc61-a57ac4180049\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:33;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"UX4Zxjs9lE2lpDmFcuJse45lLZSlR9VyqKGcJvbw3rbrbUbk2GxrsIR0PIZiTUUA\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795101648,\"delay\":null}',0,NULL,1795101648,1795101648),(81,'default','{\"uuid\":\"74376e20-7d3e-455e-af7a-ba9fe192c129\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:33;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"UX4Zxjs9lE2lpDmFcuJse45lLZSlR9VyqKGcJvbw3rbrbUbk2GxrsIR0PIZiTUUA\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795101648,\"delay\":null}',0,NULL,1795101648,1795101648),(82,'default','{\"uuid\":\"000e8792-2a40-4b92-8646-034a9a87ff45\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:34;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795104156,\"delay\":null}',0,NULL,1795104156,1795104156),(83,'default','{\"uuid\":\"4c2f3df0-03d4-40be-a2c4-e99dcd667ffe\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:34;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795104156,\"delay\":null}',0,NULL,1795104156,1795104156),(84,'default','{\"uuid\":\"f356068a-544b-4b02-996c-4be393008acc\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:34;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795104156,\"delay\":null}',0,NULL,1795104156,1795104156),(85,'default','{\"uuid\":\"bb2a0cbc-af5a-40e1-bc65-0c50bfd2e298\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:35;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795105969,\"delay\":null}',0,NULL,1795105969,1795105969),(86,'default','{\"uuid\":\"49f05dcf-686b-4f38-9040-8484afc1ec03\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:35;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795105969,\"delay\":null}',0,NULL,1795105969,1795105969),(87,'default','{\"uuid\":\"4764ddae-c981-4d80-8062-aaf05f0e0695\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:35;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:0;s:15:\\\"activationToken\\\";N;}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795105969,\"delay\":null}',0,NULL,1795105969,1795105969),(88,'default','{\"uuid\":\"ec7a6365-a55d-4230-8eaa-ab4e4b31a34d\",\"displayName\":\"App\\\\Events\\\\OrderPlacedEvent\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\",\"command\":\"O:38:\\\"Illuminate\\\\Broadcasting\\\\BroadcastEvent\\\":17:{s:5:\\\"event\\\";O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:36;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"4z45v3kDcVHC7B2pGczpf26YIGReR5uCswWq4W7FTfD7ARaAgdpeC3TADlsZzZBZ\\\";}s:5:\\\"tries\\\";N;s:7:\\\"timeout\\\";N;s:7:\\\"backoff\\\";N;s:13:\\\"maxExceptions\\\";N;s:23:\\\"deleteWhenMissingModels\\\";b:1;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795107030,\"delay\":null}',0,NULL,1795107030,1795107030),(89,'default','{\"uuid\":\"837e20e6-6bd6-4d51-8095-90d563bf15bf\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:36;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"4z45v3kDcVHC7B2pGczpf26YIGReR5uCswWq4W7FTfD7ARaAgdpeC3TADlsZzZBZ\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795107030,\"delay\":null}',0,NULL,1795107030,1795107030),(90,'default','{\"uuid\":\"3d0295e7-7bd5-4451-a089-ee57cfe744c5\",\"displayName\":\"App\\\\Listeners\\\\SendOrderConfirmationListener\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Events\\\\CallQueuedListener\",\"command\":\"O:36:\\\"Illuminate\\\\Events\\\\CallQueuedListener\\\":26:{s:5:\\\"class\\\";s:43:\\\"App\\\\Listeners\\\\SendOrderConfirmationListener\\\";s:6:\\\"method\\\";s:6:\\\"handle\\\";s:4:\\\"data\\\";a:1:{i:0;O:27:\\\"App\\\\Events\\\\OrderPlacedEvent\\\":3:{s:5:\\\"order\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:16:\\\"App\\\\Models\\\\Order\\\";s:2:\\\"id\\\";i:36;s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:13:\\\"isNewCustomer\\\";b:1;s:15:\\\"activationToken\\\";s:64:\\\"4z45v3kDcVHC7B2pGczpf26YIGReR5uCswWq4W7FTfD7ARaAgdpeC3TADlsZzZBZ\\\";}}s:5:\\\"tries\\\";N;s:13:\\\"maxExceptions\\\";N;s:7:\\\"backoff\\\";N;s:10:\\\"retryUntil\\\";N;s:7:\\\"timeout\\\";N;s:13:\\\"failOnTimeout\\\";b:0;s:17:\\\"shouldBeEncrypted\\\";b:0;s:14:\\\"shouldBeUnique\\\";b:0;s:29:\\\"shouldBeUniqueUntilProcessing\\\";b:0;s:8:\\\"uniqueId\\\";N;s:9:\\\"uniqueFor\\\";N;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:12:\\\"messageGroup\\\";N;s:12:\\\"deduplicator\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\",\"batchId\":null},\"createdAt\":1795107030,\"delay\":null}',0,NULL,1795107030,1795107030);
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_14_164427_create_personal_access_tokens_table',1),(5,'2026_11_14_164605_create_notifications_table',1),(6,'2026_11_14_170001_update_users_table',1),(7,'2026_11_14_170002_create_roles_and_permissions_tables',1),(8,'2026_11_14_170003_create_customer_profiles_and_addresses_tables',1),(9,'2026_11_14_170004_create_brands_and_categories_tables',1),(10,'2026_11_14_170005_create_products_and_variants_tables',1),(11,'2026_11_14_170006_create_inventories_and_movements_tables',1),(12,'2026_11_14_170007_create_carts_and_cart_items_tables',1),(13,'2026_11_14_170008_create_coupons_and_usages_tables',1),(14,'2026_11_14_170009_create_orders_and_order_items_tables',1),(15,'2026_11_14_170010_create_payments_and_transactions_tables',1),(16,'2026_11_14_170011_create_shipping_and_shipments_tables',1),(17,'2026_11_14_170012_create_returns_and_refunds_tables',1),(18,'2026_11_14_170013_create_wishlists_and_reviews_tables',1),(19,'2026_11_14_170014_create_cms_and_content_tables',1),(20,'2026_11_14_170015_create_settings_and_activity_logs_tables',1),(21,'2026_11_16_141801_add_inactive_to_users_status_enum',2),(22,'2026_11_17_200000_harden_checkout_and_reservations',3),(23,'2026_11_17_210000_add_is_test_to_payments_tables',4),(24,'2026_11_20_220000_add_status_and_soft_deletes_to_product_reviews_table',5);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `variant_id` bigint(20) unsigned DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_sku` varchar(255) NOT NULL,
  `product_slug` varchar(255) NOT NULL,
  `selected_size` varchar(255) DEFAULT NULL,
  `selected_color` varchar(255) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  KEY `order_items_variant_id_foreign` (`variant_id`),
  KEY `order_items_order_id_product_id_index` (`order_id`,`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,2,1,1,'Relaxed Fit Tee','RFT-OAT-S','relaxed-fit-tee','S','Oatmeal Heather','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',24.99,1,24.99,0.00,0.00,24.99,'2026-11-17 07:48:00','2026-11-17 07:48:00'),(2,2,3,9,'Easy Chino Pants','ECP-OLI-32','easy-chino-pants','32','Olive Branch','https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?w=800&auto=format&fit=crop&q=80',49.99,1,49.99,0.00,0.00,49.99,'2026-11-17 07:48:00','2026-11-17 07:48:00'),(3,3,8,19,'Clean Sneakers','CSN-WHT-42','clean-sneakers','42','All White','https://images.unsplash.com/photo-1549298916-b41d501d3772?w=800&auto=format&fit=crop&q=80',89.99,1,89.99,0.00,0.00,89.99,'2026-11-17 07:48:46','2026-11-17 07:48:46'),(4,4,1,1,'Relaxed Fit Tee','RFT-OAT-S','relaxed-fit-tee','L','Black','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',39.99,1,39.99,0.00,0.00,39.99,'2026-11-17 07:48:46','2026-11-17 07:48:46'),(5,5,1,1,'Relaxed Fit Tee','RFT-OAT-S','relaxed-fit-tee','S','Oatmeal Heather','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',19.99,1,19.99,1.60,0.00,21.59,'2026-11-17 08:39:07','2026-11-17 08:39:07'),(6,6,1,1,'Relaxed Fit Tee','RFT-OAT-S','relaxed-fit-tee','S','Oatmeal Heather','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',19.99,1,19.99,1.60,0.00,21.59,'2026-11-17 08:39:30','2026-11-17 08:39:30'),(15,15,1,1,'Relaxed Fit Tee','RFT-OAT-S','relaxed-fit-tee','S','Oatmeal Heather','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',19.99,1,19.99,1.60,0.00,21.59,'2026-11-17 12:18:10','2026-11-17 12:18:10'),(30,32,1,1,'Relaxed Fit Tee','RFT-OAT-S','relaxed-fit-tee','S','Oatmeal Heather','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',19.99,1,19.99,1.60,0.00,21.59,'2026-11-19 10:11:29','2026-11-19 10:11:29'),(31,33,1,3,'Relaxed Fit Tee','RFT-OAT-L','relaxed-fit-tee','L','Oatmeal Heather','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',19.99,1,19.99,1.60,0.00,21.59,'2026-11-19 10:20:48','2026-11-19 10:20:48'),(32,34,1,4,'Relaxed Fit Tee','RFT-OLI-M','relaxed-fit-tee','M','Olive Sage','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',19.99,1,19.99,1.60,0.00,21.59,'2026-11-19 11:02:33','2026-11-19 11:02:33'),(33,35,1,3,'Relaxed Fit Tee','RFT-OAT-L','relaxed-fit-tee','L','Oatmeal Heather','https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',19.99,1,19.99,1.60,0.00,21.59,'2026-11-19 11:32:48','2026-11-19 11:32:48'),(34,36,20,42,'Fine-Gauge Merino Crewneck','MCS-NAV-S','merino-wool-crewneck-sweater','S','Deep Navy','https://images.unsplash.com/photo-1620799140408-edc6dcb6d633?w=800&auto=format&fit=crop&q=80',79.00,2,158.00,12.64,0.00,170.64,'2026-11-19 11:50:29','2026-11-19 11:50:29');
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_status_histories`
--

DROP TABLE IF EXISTS `order_status_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_status_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `previous_status` varchar(255) DEFAULT NULL,
  `new_status` varchar(255) NOT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `label` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_status_histories_updated_by_foreign` (`updated_by`),
  KEY `order_status_histories_order_id_created_at_index` (`order_id`,`created_at`),
  CONSTRAINT `order_status_histories_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_status_histories_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_status_histories`
--

LOCK TABLES `order_status_histories` WRITE;
/*!40000 ALTER TABLE `order_status_histories` DISABLE KEYS */;
INSERT INTO `order_status_histories` VALUES (1,3,NULL,'placed',2,NULL,'Order placed online','Brooklyn, NY',NULL,'2026-11-16 07:48:46','2026-11-17 07:48:46'),(2,3,'placed','processing',NULL,NULL,'Payment settled via Apple Pay. Packing items.','Secaucus Warehouse, NJ',NULL,'2026-11-17 01:48:46','2026-11-17 07:48:46'),(3,4,'out_for_delivery','delivered',NULL,NULL,'Package safely handed to resident at front door','Brooklyn, NY',NULL,'2026-11-12 07:48:46','2026-11-17 07:48:46'),(4,5,NULL,'placed',NULL,'Order Placed','Thank you for your order. We are validating payment.',NULL,NULL,'2026-11-17 08:39:07','2026-11-17 08:39:07'),(5,6,NULL,'placed',NULL,'Order Placed','Thank you for your order. We are validating payment.',NULL,NULL,'2026-11-17 08:39:30','2026-11-17 08:39:30'),(6,5,'placed','cancelled',NULL,'Order Expired & Cancelled','Unpaid checkout reservation expired. Reserved inventory was released back to store.',NULL,NULL,'2026-11-17 10:26:41','2026-11-17 10:26:41'),(7,6,'placed','cancelled',NULL,'Order Expired & Cancelled','Unpaid checkout reservation expired. Reserved inventory was released back to store.',NULL,NULL,'2026-11-17 10:26:41','2026-11-17 10:26:41'),(20,15,NULL,'placed',NULL,'Order Placed','Thank you for your order. We are validating payment.',NULL,NULL,'2026-11-17 12:18:10','2026-11-17 12:18:10'),(41,32,NULL,'placed',NULL,'Order Placed','Thank you for your order. We are validating payment.',NULL,NULL,'2026-11-19 10:11:29','2026-11-19 10:11:29'),(42,33,NULL,'placed',NULL,'Order Placed','Thank you for your order. We are validating payment.',NULL,NULL,'2026-11-19 10:20:48','2026-11-19 10:20:48'),(43,34,NULL,'placed',NULL,'Order Placed','Thank you for your order. We are validating payment.',NULL,NULL,'2026-11-19 11:02:33','2026-11-19 11:02:33'),(44,35,NULL,'placed',NULL,'Order Placed','Thank you for your order. We are validating payment.',NULL,NULL,'2026-11-19 11:32:48','2026-11-19 11:32:48'),(45,36,NULL,'placed',NULL,'Order Placed','Thank you for your order. We are validating payment.',NULL,NULL,'2026-11-19 11:50:29','2026-11-19 11:50:29');
/*!40000 ALTER TABLE `order_status_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_number` varchar(255) NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `idempotency_key` varchar(255) DEFAULT NULL,
  `idempotency_hash` varchar(64) DEFAULT NULL,
  `guest_session_id` varchar(100) DEFAULT NULL,
  `status` enum('placed','confirmed','processing','packed','dispatched','in_transit','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'placed',
  `payment_status` enum('pending','authorized','paid','failed','partially_refunded','refunded') NOT NULL DEFAULT 'pending',
  `fulfillment_status` enum('unfulfilled','partially_fulfilled','fulfilled') NOT NULL DEFAULT 'unfulfilled',
  `subtotal` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `coupon_code` varchar(255) DEFAULT NULL,
  `shipping_method_id` varchar(255) NOT NULL DEFAULT 'standard',
  `carrier` varchar(255) DEFAULT NULL,
  `tracking_number` varchar(255) DEFAULT NULL,
  `estimated_delivery` date DEFAULT NULL,
  `shipping_address` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`shipping_address`)),
  `billing_address` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`billing_address`)),
  `payment_method` varchar(255) NOT NULL,
  `payment_last4` varchar(4) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_order_number_unique` (`order_number`),
  UNIQUE KEY `orders_idempotency_key_unique` (`idempotency_key`),
  KEY `orders_customer_id_status_index` (`customer_id`,`status`),
  KEY `orders_created_at_status_index` (`created_at`,`status`),
  KEY `orders_status_index` (`status`),
  KEY `orders_payment_status_index` (`payment_status`),
  KEY `orders_fulfillment_status_index` (`fulfillment_status`),
  KEY `orders_tracking_number_index` (`tracking_number`),
  KEY `orders_idempotency_hash_index` (`idempotency_hash`),
  KEY `orders_guest_session_id_index` (`guest_session_id`),
  CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (2,'WD-88219',2,NULL,NULL,NULL,'dispatched','paid','fulfilled',129.97,15.00,0.00,9.75,124.72,'WEARDAY15','standard','FedEx Priority Ground','TRK-99482103US','2026-11-19','{\"id\":\"addr-1\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','{\"id\":\"addr-1\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','Visa ending in 8821','8821',NULL,NULL,NULL,NULL,'2026-11-14 07:48:00','2026-11-19 12:04:24',NULL),(3,'WD-84920',2,NULL,NULL,NULL,'processing','paid','unfulfilled',69.99,0.00,5.99,5.25,81.23,NULL,'standard','Standard Ground','Pending Allocation','2026-11-21','{\"id\":\"addr-1\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','{\"id\":\"addr-1\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','Apple Pay','8821',NULL,NULL,NULL,NULL,'2026-11-16 07:48:46','2026-11-19 12:04:24',NULL),(4,'WD-79104',2,NULL,NULL,NULL,'delivered','paid','fulfilled',39.99,0.00,5.99,3.00,48.98,NULL,'standard','FedEx Ground','TRK-98124018US','2026-11-12','{\"id\":\"addr-1\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','{\"id\":\"addr-1\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','Visa ending in 8821','8821',NULL,NULL,NULL,NULL,'2026-11-07 07:48:46','2026-11-19 12:04:24',NULL),(5,'WD-32641',4,'live-test-1794922746429',NULL,NULL,'cancelled','pending','unfulfilled',19.99,0.00,10.00,1.60,31.59,NULL,'standard','Standard Ground','Pending Allocation','2026-11-22','{\"firstName\":\"Ada\",\"lastName\":\"Lovelace\",\"first_name\":\"Ada\",\"last_name\":\"Lovelace\",\"street\":\"12 Ockham Park\",\"apartment\":\"\",\"city\":\"East Horsley\",\"state\":\"Surrey\",\"zipCode\":\"KT24 6PD\",\"postal_code\":\"KT24 6PD\",\"country\":\"United Kingdom\",\"phone\":\"+15552345678\",\"email\":\"ada.lovelace.1794922746429@example.com\"}','{\"firstName\":\"Ada\",\"lastName\":\"Lovelace\",\"first_name\":\"Ada\",\"last_name\":\"Lovelace\",\"street\":\"12 Ockham Park\",\"apartment\":\"\",\"city\":\"East Horsley\",\"state\":\"Surrey\",\"zipCode\":\"KT24 6PD\",\"postal_code\":\"KT24 6PD\",\"country\":\"United Kingdom\",\"phone\":\"+15552345678\",\"email\":\"ada.lovelace.1794922746429@example.com\"}','Credit / Debit Card','8821',NULL,NULL,'2026-11-17 10:26:41','Pending payment reservation expired after 60 minutes','2026-11-17 08:39:07','2026-11-17 10:26:41',NULL),(6,'WD-73574',5,'live-test-1794922769961',NULL,NULL,'cancelled','pending','unfulfilled',19.99,0.00,10.00,1.60,31.59,NULL,'standard','Standard Ground','Pending Allocation','2026-11-22','{\"firstName\":\"Ada\",\"lastName\":\"Lovelace\",\"first_name\":\"Ada\",\"last_name\":\"Lovelace\",\"street\":\"12 Ockham Park\",\"apartment\":\"\",\"city\":\"East Horsley\",\"state\":\"Surrey\",\"zipCode\":\"KT24 6PD\",\"postal_code\":\"KT24 6PD\",\"country\":\"United Kingdom\",\"phone\":\"+15552345678\",\"email\":\"ada.lovelace.1794922769961@example.com\"}','{\"firstName\":\"Ada\",\"lastName\":\"Lovelace\",\"first_name\":\"Ada\",\"last_name\":\"Lovelace\",\"street\":\"12 Ockham Park\",\"apartment\":\"\",\"city\":\"East Horsley\",\"state\":\"Surrey\",\"zipCode\":\"KT24 6PD\",\"postal_code\":\"KT24 6PD\",\"country\":\"United Kingdom\",\"phone\":\"+15552345678\",\"email\":\"ada.lovelace.1794922769961@example.com\"}','Credit / Debit Card','8821',NULL,NULL,'2026-11-17 10:26:41','Pending payment reservation expired after 60 minutes','2026-11-17 08:39:30','2026-11-17 10:26:41',NULL),(15,'WD-13426',1,'e99812de-c2a9-434f-b243-68ba36fafcda','eaee80de50fb0a8baa4789cccb24cd0852b63122833a8a2c7e3412c17215b6bb',NULL,'placed','pending','unfulfilled',19.99,0.00,10.00,1.60,31.59,NULL,'standard','Standard Ground','Pending Allocation','2026-11-22','{\"firstName\":\"MySQL\",\"lastName\":\"DoubleCancel\",\"first_name\":\"MySQL\",\"last_name\":\"DoubleCancel\",\"street\":\"202 Double Way\",\"apartment\":\"\",\"city\":\"San Jose\",\"state\":\"CA\",\"zipCode\":\"95113\",\"postal_code\":\"95113\",\"country\":\"United States\",\"phone\":\"+1 (555) 100-2000\",\"email\":\"admin@wearday.com\"}','{\"firstName\":\"MySQL\",\"lastName\":\"DoubleCancel\",\"first_name\":\"MySQL\",\"last_name\":\"DoubleCancel\",\"street\":\"202 Double Way\",\"apartment\":\"\",\"city\":\"San Jose\",\"state\":\"CA\",\"zipCode\":\"95113\",\"postal_code\":\"95113\",\"country\":\"United States\",\"phone\":\"+1 (555) 100-2000\",\"email\":\"admin@wearday.com\"}','Credit / Debit Card','8821',NULL,NULL,NULL,NULL,'2026-11-17 12:18:10','2026-11-17 12:18:10',NULL),(32,'WD-22768',12,'test-key-uuid-99911','61a6a104c183d1c755efb1b0f7b251c356b22eab070496ca3049e55f18cb32a3',NULL,'placed','pending','unfulfilled',19.99,0.00,25.00,1.60,46.59,NULL,'express','FedEx Express Courier','Pending Allocation','2026-11-21','{\"firstName\":\"Jane\",\"lastName\":\"Doe\",\"first_name\":\"Jane\",\"last_name\":\"Doe\",\"street\":\"123 Evergreen Terrace\",\"apartment\":\"\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"zipCode\":\"11201\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"555-0199\",\"email\":\"jane.doe.test999@example.com\"}','{\"firstName\":\"Jane\",\"lastName\":\"Doe\",\"first_name\":\"Jane\",\"last_name\":\"Doe\",\"street\":\"123 Evergreen Terrace\",\"apartment\":\"\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"zipCode\":\"11201\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"555-0199\",\"email\":\"jane.doe.test999@example.com\"}','Credit / Debit Card','4242',NULL,NULL,NULL,NULL,'2026-11-19 10:11:29','2026-11-19 10:11:29',NULL),(33,'WD-87903',13,'24e57909-f47c-44e3-babf-3ed7c78e4fe4','3f406cf1b31f8a34badaa5830d9f582e1396bc23c2c292cbfdcb91352dfe30f2',NULL,'placed','pending','unfulfilled',19.99,0.00,25.00,1.60,46.59,NULL,'express','FedEx Express Courier','Pending Allocation','2026-11-21','{\"firstName\":\"Jane\",\"lastName\":\"Doe\",\"first_name\":\"Jane\",\"last_name\":\"Doe\",\"street\":\"123 Main St\",\"apartment\":\"\",\"city\":\"New York\",\"state\":\"NY\",\"zipCode\":\"10001\",\"postal_code\":\"10001\",\"country\":\"United States\",\"phone\":\"555-1234\",\"email\":\"testguest9988@example.com\"}','{\"firstName\":\"Jane\",\"lastName\":\"Doe\",\"first_name\":\"Jane\",\"last_name\":\"Doe\",\"street\":\"123 Main St\",\"apartment\":\"\",\"city\":\"New York\",\"state\":\"NY\",\"zipCode\":\"10001\",\"postal_code\":\"10001\",\"country\":\"United States\",\"phone\":\"555-1234\",\"email\":\"testguest9988@example.com\"}','Credit / Debit Card','4242',NULL,NULL,NULL,NULL,'2026-11-19 10:20:48','2026-11-19 10:20:48',NULL),(34,'WD-57794',2,'1630b031-3ef1-4077-9da0-6552c8ec6014','f0093a80d295f029a209f12293dbf2f366ef445449743916cd966706ff8962d1',NULL,'placed','pending','unfulfilled',19.99,0.00,10.00,1.60,31.59,NULL,'standard','Standard Ground','Pending Allocation','2026-11-24','{\"firstName\":\"Alex\",\"lastName\":\"Morgan\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"zipCode\":\"11201\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','{\"firstName\":\"Alex\",\"lastName\":\"Morgan\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"zipCode\":\"11201\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','Credit / Debit Card','4242',NULL,NULL,NULL,NULL,'2026-11-19 11:02:33','2026-11-19 11:02:33',NULL),(35,'WD-81932',2,'0cf169c4-4fe6-45ab-b978-7009db234365','5979d1b35d2e9126ff1de716967eb7e11b6aaf86b30f9a5f63521904cf5b0a0f',NULL,'placed','pending','unfulfilled',19.99,0.00,10.00,1.60,31.59,NULL,'standard','Standard Ground','Pending Allocation','2026-11-24','{\"firstName\":\"Alex\",\"lastName\":\"Morgan\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"zipCode\":\"11201\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','{\"firstName\":\"Alex\",\"lastName\":\"Morgan\",\"first_name\":\"Alex\",\"last_name\":\"Morgan\",\"street\":\"742 Evergreen Terrace\",\"apartment\":\"Apt 4B\",\"city\":\"Brooklyn\",\"state\":\"NY\",\"zipCode\":\"11201\",\"postal_code\":\"11201\",\"country\":\"United States\",\"phone\":\"+1 (555) 019-2834\",\"email\":\"alex.morgan@example.com\"}','Credit / Debit Card','4242',NULL,NULL,NULL,NULL,'2026-11-19 11:32:48','2026-11-19 11:32:48',NULL),(36,'WD-74319',14,'568c8fea-c8bb-46a8-9490-568f2c015063','e689642b28dd497b6b3f8962893eadf85d0670f2825aa60ea0130b593ef5cf51','sess_5c420c0c6e0e481498fee4f4cc82520c','placed','pending','unfulfilled',158.00,0.00,25.00,12.64,195.64,NULL,'express','FedEx Express Courier','Pending Allocation','2026-11-21','{\"firstName\":\"Hammad\",\"lastName\":\"Hassan\",\"first_name\":\"Hammad\",\"last_name\":\"Hassan\",\"street\":\"Model Colony\",\"apartment\":\"street 16 house no 72\",\"city\":\"Karachi\",\"state\":\"England\",\"zipCode\":\"75050\",\"postal_code\":\"75050\",\"country\":\"United States\",\"phone\":\"123456789\",\"email\":\"weblinxwork@gmail.com\"}','{\"firstName\":\"Hammad\",\"lastName\":\"Hassan\",\"first_name\":\"Hammad\",\"last_name\":\"Hassan\",\"street\":\"Model Colony\",\"apartment\":\"street 16 house no 72\",\"city\":\"Karachi\",\"state\":\"England\",\"zipCode\":\"75050\",\"postal_code\":\"75050\",\"country\":\"United States\",\"phone\":\"123456789\",\"email\":\"weblinxwork@gmail.com\"}','Credit / Debit Card','4242',NULL,NULL,NULL,NULL,'2026-11-19 11:50:29','2026-11-19 11:50:29',NULL);
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` longtext NOT NULL,
  `excerpt` text DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_slug_unique` (`slug`),
  KEY `pages_is_published_index` (`is_published`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pages`
--

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES (1,'About WearDay','about-us','<h1>Crafted for the Modern Rhythm</h1><p>Founded on the belief that everyday clothing should marry impeccable cut with uncompromising textile integrity, WearDay creates wardrobe foundations for men and women.</p>','At WearDay, we build enduring modern clothing designed to transcend fleeting trends.',1,'About WearDay — Mindfully Crafted Modern Wardrobe','Learn about WearDay craftsmanship, ethical organic materials, and design philosophy.','2026-11-14 12:28:20','2026-11-14 12:28:20'),(2,'Shipping & Returns Policy','shipping-returns','<h1>Shipping & Returns</h1><p>Enjoy free standard shipping on all orders over $50. Returns are accepted within 30 days of delivery.</p>','All you need to know about our swift delivery times and effortless return process.',1,'WearDay — Shipping, Delivery & Return Guidelines','Details on domestic US delivery options, carrier tracking, and 30-day return procedures.','2026-11-14 12:28:20','2026-11-14 12:28:20');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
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
-- Table structure for table `payment_transactions`
--

DROP TABLE IF EXISTS `payment_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint(20) unsigned NOT NULL,
  `type` enum('charge','authorization','capture','void','refund') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reference_id` varchar(255) DEFAULT NULL,
  `status` enum('success','pending','failed') NOT NULL,
  `is_test` tinyint(1) NOT NULL DEFAULT 0,
  `raw_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_payload`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_transactions_payment_id_foreign` (`payment_id`),
  KEY `payment_transactions_type_index` (`type`),
  KEY `payment_transactions_reference_id_index` (`reference_id`),
  KEY `payment_transactions_status_index` (`status`),
  KEY `payment_transactions_is_test_index` (`is_test`),
  CONSTRAINT `payment_transactions_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_transactions`
--

LOCK TABLES `payment_transactions` WRITE;
/*!40000 ALTER TABLE `payment_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `payment_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'USD',
  `status` enum('pending','authorized','paid','failed','partially_refunded','refunded') NOT NULL DEFAULT 'pending',
  `is_test` tinyint(1) NOT NULL DEFAULT 0,
  `gateway_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`gateway_response`)),
  `failure_reason` text DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_order_id_status_index` (`order_id`,`status`),
  KEY `payments_transaction_id_index` (`transaction_id`),
  KEY `payments_status_index` (`status`),
  KEY `payments_is_test_index` (`is_test`),
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,5,'card','TXN_PENDING_TLSWTQ9CTDEL',31.59,'USD','pending',0,'{\"status\":\"pending\",\"method\":\"card\",\"message\":\"Order placed. Awaiting customer payment confirmation.\"}',NULL,NULL,'2026-11-17 08:39:07','2026-11-17 08:39:07'),(2,6,'card','TXN_PENDING_YHH4ZRMTFNUU',31.59,'USD','pending',0,'{\"status\":\"pending\",\"method\":\"card\",\"message\":\"Order placed. Awaiting customer payment confirmation.\"}',NULL,NULL,'2026-11-17 08:39:30','2026-11-17 08:39:30'),(11,15,'card','TXN_PENDING_O7JPDG6TBBWG',31.59,'USD','pending',0,'{\"status\":\"pending\",\"method\":\"card\",\"message\":\"Order placed. Awaiting customer payment confirmation.\"}',NULL,NULL,'2026-11-17 12:18:10','2026-11-17 12:18:10'),(26,32,'card','TXN_PENDING_4QBPWHHECKMG',46.59,'USD','pending',0,'{\"status\":\"pending\",\"method\":\"card\",\"message\":\"Order placed. Awaiting customer payment confirmation.\"}',NULL,NULL,'2026-11-19 10:11:29','2026-11-19 10:11:29'),(27,33,'card','TXN_PENDING_QTINWZ6L9BMR',46.59,'USD','pending',0,'{\"status\":\"pending\",\"method\":\"card\",\"message\":\"Order placed. Awaiting customer payment confirmation.\"}',NULL,NULL,'2026-11-19 10:20:48','2026-11-19 10:20:48'),(28,34,'card','TXN_PENDING_RTA3O71SEU2J',31.59,'USD','pending',0,'{\"status\":\"pending\",\"method\":\"card\",\"message\":\"Order placed. Awaiting customer payment confirmation.\"}',NULL,NULL,'2026-11-19 11:02:33','2026-11-19 11:02:33'),(29,35,'card','TXN_PENDING_NT6NEBYLC12X',31.59,'USD','pending',0,'{\"status\":\"pending\",\"method\":\"card\",\"message\":\"Order placed. Awaiting customer payment confirmation.\"}',NULL,NULL,'2026-11-19 11:32:48','2026-11-19 11:32:48'),(30,36,'card','TXN_PENDING_JUFYXRC1NJYU',195.64,'USD','pending',0,'{\"status\":\"pending\",\"method\":\"card\",\"message\":\"Order placed. Awaiting customer payment confirmation.\"}',NULL,NULL,'2026-11-19 11:50:29','2026-11-19 11:50:29');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permission_role`
--

DROP TABLE IF EXISTS `permission_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permission_role` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permission_role_role_id_permission_id_unique` (`role_id`,`permission_id`),
  KEY `permission_role_permission_id_foreign` (`permission_id`),
  CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=86 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permission_role`
--

LOCK TABLES `permission_role` WRITE;
/*!40000 ALTER TABLE `permission_role` DISABLE KEYS */;
INSERT INTO `permission_role` VALUES (1,1,22,NULL,NULL),(2,1,20,NULL,NULL),(3,1,18,NULL,NULL),(4,1,17,NULL,NULL),(5,1,16,NULL,NULL),(6,1,6,NULL,NULL),(7,1,5,NULL,NULL),(8,1,9,NULL,NULL),(9,1,8,NULL,NULL),(10,1,7,NULL,NULL),(11,1,11,NULL,NULL),(12,1,2,NULL,NULL),(13,1,4,NULL,NULL),(14,1,3,NULL,NULL),(15,1,1,NULL,NULL),(16,1,12,NULL,NULL),(17,1,14,NULL,NULL),(18,1,15,NULL,NULL),(19,1,13,NULL,NULL),(20,1,19,NULL,NULL),(21,1,21,NULL,NULL),(22,1,10,NULL,NULL),(23,2,22,NULL,NULL),(24,2,20,NULL,NULL),(25,2,18,NULL,NULL),(26,2,17,NULL,NULL),(27,2,16,NULL,NULL),(28,2,6,NULL,NULL),(29,2,5,NULL,NULL),(30,2,9,NULL,NULL),(31,2,8,NULL,NULL),(32,2,7,NULL,NULL),(33,2,11,NULL,NULL),(34,2,2,NULL,NULL),(35,2,4,NULL,NULL),(36,2,3,NULL,NULL),(37,2,1,NULL,NULL),(38,2,12,NULL,NULL),(39,2,14,NULL,NULL),(40,2,15,NULL,NULL),(41,2,13,NULL,NULL),(42,2,19,NULL,NULL),(43,2,21,NULL,NULL),(44,2,10,NULL,NULL),(45,3,18,NULL,NULL),(46,3,16,NULL,NULL),(47,3,17,NULL,NULL),(48,3,5,NULL,NULL),(49,3,6,NULL,NULL),(50,3,7,NULL,NULL),(51,3,8,NULL,NULL),(52,3,9,NULL,NULL),(53,3,1,NULL,NULL),(54,3,2,NULL,NULL),(55,3,3,NULL,NULL),(56,3,4,NULL,NULL),(57,3,13,NULL,NULL),(58,3,14,NULL,NULL),(59,3,15,NULL,NULL),(60,3,19,NULL,NULL),(61,3,10,NULL,NULL),(62,4,1,NULL,NULL),(63,4,2,NULL,NULL),(64,4,3,NULL,NULL),(65,4,4,NULL,NULL),(66,4,19,NULL,NULL),(67,5,7,NULL,NULL),(68,5,8,NULL,NULL),(69,5,9,NULL,NULL),(70,5,10,NULL,NULL),(71,6,16,NULL,NULL),(72,6,17,NULL,NULL),(73,6,7,NULL,NULL),(74,6,8,NULL,NULL),(75,6,9,NULL,NULL),(76,6,13,NULL,NULL),(77,6,14,NULL,NULL),(78,6,15,NULL,NULL),(79,6,19,NULL,NULL),(80,7,5,NULL,NULL),(81,7,6,NULL,NULL),(82,7,1,NULL,NULL),(83,7,2,NULL,NULL),(84,7,3,NULL,NULL),(85,7,4,NULL,NULL);
/*!40000 ALTER TABLE `permission_role` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `module` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_slug_unique` (`slug`),
  KEY `permissions_module_index` (`module`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'View Products','products.view','products',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(2,'Create Products','products.create','products',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(3,'Edit Products','products.edit','products',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(4,'Delete Products','products.delete','products',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(5,'View Inventory','inventory.view','inventory',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(6,'Adjust Inventory','inventory.adjust','inventory',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(7,'View Orders','orders.view','orders',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(8,'Update Order Status','orders.update_status','orders',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(9,'Cancel Orders','orders.cancel','orders',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(10,'Manage Shipping','shipping.manage','shipping',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(11,'View Payments','payments.view','payments',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(12,'Process Refunds','refunds.process','payments',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(13,'View Returns','returns.view','returns',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(14,'Approve Returns','returns.approve','returns',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(15,'Inspect Returns','returns.inspect','returns',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(16,'View Customers','customers.view','customers',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(17,'Manage Customers','customers.manage','customers',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(18,'Manage Coupons','coupons.manage','coupons',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(19,'Moderate Reviews','reviews.moderate','reviews',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(20,'Manage CMS','cms.manage','cms',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(21,'Manage Store Settings','settings.manage','settings',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19'),(22,'Manage Admin Users','admin_users.manage','admin_users',NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
INSERT INTO `personal_access_tokens` VALUES (1,'App\\Models\\User',2,'auth-token','2e940c551e6644b7e5c07a3a6e03aca63bd8561b61ad3a5f396f0a9fcbb17a0b','[\"*\"]',NULL,NULL,'2026-11-14 12:48:00','2026-11-14 12:48:00'),(2,'App\\Models\\User',3,'auth-token','abd85ebc1355441344f43028e1e0242e7dc4c475788ecd4c5008bc40d19b4b73','[\"*\"]',NULL,NULL,'2026-11-16 10:45:00','2026-11-16 10:45:00'),(3,'App\\Models\\User',4,'checkout-auth-token','73d9656df71c31118f7128704a85a547f10210ef4f920755756c69262a2c9ebb','[\"*\"]',NULL,NULL,'2026-11-17 08:39:07','2026-11-17 08:39:07'),(4,'App\\Models\\User',5,'checkout-auth-token','6e611d481367232a7d1009dd4a7bf6da4755914e0f6dc7ffa9ab3072e538378e','[\"*\"]',NULL,NULL,'2026-11-17 08:39:30','2026-11-17 08:39:30'),(5,'App\\Models\\User',2,'auth-token','e2bba15bfcdcce9e608188599fde5b6cd89eefcb37bdab7f8dd950ea87802f75','[\"*\"]',NULL,NULL,'2026-11-19 08:21:51','2026-11-19 08:21:51'),(6,'App\\Models\\User',2,'auth-token','eff35f5690af18bb089676bea14011001d4538287ce56433f045c62d8615f2e8','[\"*\"]','2026-11-19 10:07:31',NULL,'2026-11-19 10:00:14','2026-11-19 10:07:31'),(7,'App\\Models\\User',12,'checkout-auth-token','26e92f278b4592f7d5701ba59239a50b5e5567513ead57ae171dc262c66b4407','[\"*\"]',NULL,NULL,'2026-11-19 10:11:29','2026-11-19 10:11:29'),(8,'App\\Models\\User',13,'checkout-auth-token','f87fb3d6f1676900676b0aa4c8df983b7f30439b7409718089b2ca23bc49c34b','[\"*\"]',NULL,NULL,'2026-11-19 10:20:48','2026-11-19 10:20:48'),(9,'App\\Models\\User',2,'auth-token','3848eecb251f80abfc73629f3d77a646f876383242811b6cad8afe03c25e3ad8','[\"*\"]','2026-11-19 11:32:54',NULL,'2026-11-19 11:01:09','2026-11-19 11:32:54'),(10,'App\\Models\\User',2,'auth-token','3634b4a6690870144d8a2f85cbcf509498b469c175368e0dbc24ebaec9791a47','[\"*\"]','2026-11-19 12:47:06',NULL,'2026-11-19 11:33:19','2026-11-19 12:47:06'),(11,'App\\Models\\User',14,'checkout-auth-token','35cc41426baf44857c34eccd8d7648258fd7723a352108e3d487959355c0bf08','[\"*\"]','2026-11-23 07:09:26',NULL,'2026-11-19 11:50:29','2026-11-23 07:09:26'),(12,'App\\Models\\User',2,'auth-token','74617bc3babdba0404c1403b67823091eff4683ba7ef33806a8d7941261cc74b','[\"*\"]','2026-11-19 14:17:25',NULL,'2026-11-19 14:09:03','2026-11-19 14:17:25');
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_attributes`
--

DROP TABLE IF EXISTS `product_attributes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_attributes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_attributes_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_attributes`
--

LOCK TABLES `product_attributes` WRITE;
/*!40000 ALTER TABLE `product_attributes` DISABLE KEYS */;
INSERT INTO `product_attributes` VALUES (1,'Size','size','2026-11-17 09:11:10','2026-11-17 09:11:10'),(2,'Color','color','2026-11-17 09:11:10','2026-11-17 09:11:10');
/*!40000 ALTER TABLE `product_attributes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_categories`
--

DROP TABLE IF EXISTS `product_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_categories` (
  `product_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`product_id`,`category_id`),
  KEY `product_categories_category_id_foreign` (`category_id`),
  CONSTRAINT `product_categories_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_categories_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_categories`
--

LOCK TABLES `product_categories` WRITE;
/*!40000 ALTER TABLE `product_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_images`
--

DROP TABLE IF EXISTS `product_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `variant_id` bigint(20) unsigned DEFAULT NULL,
  `url` varchar(255) NOT NULL,
  `alt` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_images_variant_id_foreign` (`variant_id`),
  KEY `product_images_product_id_sort_order_index` (`product_id`,`sort_order`),
  CONSTRAINT `product_images_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_images_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_images`
--

LOCK TABLES `product_images` WRITE;
/*!40000 ALTER TABLE `product_images` DISABLE KEYS */;
INSERT INTO `product_images` VALUES (4,2,NULL,'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?w=800&auto=format&fit=crop&q=80','Linen Blend Shirt',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(5,2,NULL,'https://images.unsplash.com/photo-1598554747436-c9293d6a588f?w=800&auto=format&fit=crop&q=80','Linen Blend Shirt',1,0,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(6,2,NULL,'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?w=800&auto=format&fit=crop&q=80','Linen Blend Shirt',2,0,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(7,3,NULL,'https://images.unsplash.com/photo-1624378439575-d8705ad7ae80?w=800&auto=format&fit=crop&q=80','Easy Chino Pants',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(8,3,NULL,'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?w=800&auto=format&fit=crop&q=80','Easy Chino Pants',1,0,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(9,4,NULL,'https://images.unsplash.com/photo-1556905055-8f358a7a47b2?w=800&auto=format&fit=crop&q=80','Everyday Hoodie',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(10,4,NULL,'https://images.unsplash.com/photo-1509967419530-da38b4704bc6?w=800&auto=format&fit=crop&q=80','Everyday Hoodie',1,0,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(11,5,NULL,'https://images.unsplash.com/photo-1544441893-675973e31985?w=800&auto=format&fit=crop&q=80','Denim Jacket',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(12,5,NULL,'https://images.unsplash.com/photo-1576995853123-5a10305d93c0?w=800&auto=format&fit=crop&q=80','Denim Jacket',1,0,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(13,6,NULL,'https://images.unsplash.com/photo-1581655353564-df123a1eb820?w=800&auto=format&fit=crop&q=80','Essential Tee',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(14,6,NULL,'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80','Essential Tee',1,0,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(15,7,NULL,'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=800&auto=format&fit=crop&q=80','Overshirt',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(16,7,NULL,'https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=800&auto=format&fit=crop&q=80','Overshirt',1,0,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(17,8,NULL,'https://images.unsplash.com/photo-1549298916-b41d501d3772?w=800&auto=format&fit=crop&q=80','Clean Sneakers',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(18,8,NULL,'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?w=800&auto=format&fit=crop&q=80','Clean Sneakers',1,0,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(19,9,NULL,'https://images.unsplash.com/photo-1544816155-12df9643f363?w=800&auto=format&fit=crop&q=80','Canvas Tote Bag',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(20,10,NULL,'https://images.unsplash.com/photo-1588850561407-ed78c282e89b?w=800&auto=format&fit=crop&q=80','Cotton Twill Cap',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(21,11,NULL,'https://images.unsplash.com/photo-1542272604-780c96856592?w=800&auto=format&fit=crop&q=80','Slim Fit Jeans',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(22,12,NULL,'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80','Basic Crew Neck Tee',0,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(25,1,NULL,'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80','Relaxed Fit Tee',0,1,'2026-11-16 12:22:00','2026-11-16 12:22:00'),(26,1,NULL,'https://images.unsplash.com/photo-1583743814966-8936f5b7be1a?w=800&auto=format&fit=crop&q=80','Relaxed Fit Tee',1,0,'2026-11-16 12:22:00','2026-11-16 12:22:00'),(27,1,NULL,'https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?w=800&auto=format&fit=crop&q=80','Relaxed Fit Tee',2,0,'2026-11-16 12:22:00','2026-11-16 12:22:00'),(28,17,NULL,'https://images.unsplash.com/photo-1495105787522-5334e3ffa0ef?w=800&auto=format&fit=crop&q=80','Classic Selvedge Denim Trucker - Photo 1',0,1,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(29,17,NULL,'https://images.unsplash.com/photo-1576995853123-5a10305d93c0?w=800&auto=format&fit=crop&q=80','Classic Selvedge Denim Trucker - Photo 2',1,0,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(30,17,NULL,'https://images.unsplash.com/photo-1544441893-675973e31985?w=800&auto=format&fit=crop&q=80','Classic Selvedge Denim Trucker - Photo 3',2,0,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(31,18,NULL,'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=800&auto=format&fit=crop&q=80','Tailored Oxford Cotton Button-Down - Photo 1',0,1,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(32,18,NULL,'https://images.unsplash.com/photo-1596755094514-f87e34085b2c?w=800&auto=format&fit=crop&q=80','Tailored Oxford Cotton Button-Down - Photo 2',1,0,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(33,18,NULL,'https://images.unsplash.com/photo-1507679799987-c73779587ccf?w=800&auto=format&fit=crop&q=80','Tailored Oxford Cotton Button-Down - Photo 3',2,0,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(34,19,NULL,'https://images.unsplash.com/photo-1516257984-b1b4d707412e?w=800&auto=format&fit=crop&q=80','Heavyweight Brushed Twill Overshirt - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(35,19,NULL,'https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=800&auto=format&fit=crop&q=80','Heavyweight Brushed Twill Overshirt - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(36,20,NULL,'https://images.unsplash.com/photo-1620799140408-edc6dcb6d633?w=800&auto=format&fit=crop&q=80','Fine-Gauge Merino Crewneck - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(37,20,NULL,'https://images.unsplash.com/photo-1576566588028-4147f3842f27?w=800&auto=format&fit=crop&q=80','Fine-Gauge Merino Crewneck - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(38,21,NULL,'https://images.unsplash.com/photo-1591195853828-11db59a44f6b?w=800&auto=format&fit=crop&q=80','Pleated Linen Trouser Shorts - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(39,21,NULL,'https://images.unsplash.com/photo-1542272604-780c96856592?w=800&auto=format&fit=crop&q=80','Pleated Linen Trouser Shorts - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(40,22,NULL,'https://images.unsplash.com/photo-1544441893-675973e31985?w=800&auto=format&fit=crop&q=80','Structured Double-Breasted Linen Trench - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(41,22,NULL,'https://images.unsplash.com/photo-1490481651871-ab68de25d43d?w=800&auto=format&fit=crop&q=80','Structured Double-Breasted Linen Trench - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(42,23,NULL,'https://images.unsplash.com/photo-1583496661160-fb5886a0aaaa?w=800&auto=format&fit=crop&q=80','Satin Bias-Cut Midi Skirt - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(43,23,NULL,'https://images.unsplash.com/photo-1595777457583-95e059d581b8?w=800&auto=format&fit=crop&q=80','Satin Bias-Cut Midi Skirt - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(44,24,NULL,'https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=800&auto=format&fit=crop&q=80','Mongolian Cashmere Turtleneck - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(45,24,NULL,'https://images.unsplash.com/photo-1576566588028-4147f3842f27?w=800&auto=format&fit=crop&q=80','Mongolian Cashmere Turtleneck - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(46,25,NULL,'https://images.unsplash.com/photo-1534126511673-b6899657816a?w=800&auto=format&fit=crop&q=80','Tailored Linen Waistcoat Vest - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(47,25,NULL,'https://images.unsplash.com/photo-1544441893-675973e31985?w=800&auto=format&fit=crop&q=80','Tailored Linen Waistcoat Vest - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(48,26,NULL,'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?w=800&auto=format&fit=crop&q=80','High-Rise Organic Wide-Leg Jeans - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(49,26,NULL,'https://images.unsplash.com/photo-1582418702059-97ebafb35d09?w=800&auto=format&fit=crop&q=80','High-Rise Organic Wide-Leg Jeans - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(50,27,NULL,'https://images.unsplash.com/photo-1548036328-c9fa89d128fa?w=800&auto=format&fit=crop&q=80','Italian Leather Crossbody Camera Bag - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(51,27,NULL,'https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=800&auto=format&fit=crop&q=80','Italian Leather Crossbody Camera Bag - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(52,28,NULL,'https://images.unsplash.com/photo-1607604276583-eef5d076aa5f?w=800&auto=format&fit=crop&q=80','Heavy Ribbed Cashmere Scarf - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(53,28,NULL,'https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=800&auto=format&fit=crop&q=80','Heavy Ribbed Cashmere Scarf - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(54,29,NULL,'https://images.unsplash.com/photo-1549298916-b41d501d3772?w=800&auto=format&fit=crop&q=80','Artisanal Low-Top Leather Sneakers - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(55,29,NULL,'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?w=800&auto=format&fit=crop&q=80','Artisanal Low-Top Leather Sneakers - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(56,30,NULL,'https://images.unsplash.com/photo-1608256246200-53e635b5b65f?w=800&auto=format&fit=crop&q=80','Goodyear-Welted Suede Chelsea Boots - Photo 1',0,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(57,30,NULL,'https://images.unsplash.com/photo-1549298916-b41d501d3772?w=800&auto=format&fit=crop&q=80','Goodyear-Welted Suede Chelsea Boots - Photo 2',1,0,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(58,31,NULL,'/storage/products/prod_31_main_1795005929.jpg','Leah Boone',0,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(59,31,NULL,'/storage/products/prod_31_gallery_6afd9deab57f0.jpg','Leah Boone',1,0,'2026-11-18 07:45:30','2026-11-18 07:45:30');
/*!40000 ALTER TABLE `product_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_reviews`
--

DROP TABLE IF EXISTS `product_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `comment` text NOT NULL,
  `is_verified_purchase` tinyint(1) NOT NULL DEFAULT 0,
  `is_approved` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `admin_reply` text DEFAULT NULL,
  `images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`images`)),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_reviews_product_id_user_id_order_id_unique` (`product_id`,`user_id`,`order_id`),
  KEY `product_reviews_user_id_foreign` (`user_id`),
  KEY `product_reviews_order_id_foreign` (`order_id`),
  KEY `product_reviews_product_id_is_approved_rating_index` (`product_id`,`is_approved`,`rating`),
  KEY `product_reviews_is_verified_purchase_index` (`is_verified_purchase`),
  KEY `product_reviews_is_approved_index` (`is_approved`),
  KEY `product_reviews_status_index` (`status`),
  CONSTRAINT `product_reviews_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `product_reviews_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_reviews`
--

LOCK TABLES `product_reviews` WRITE;
/*!40000 ALTER TABLE `product_reviews` DISABLE KEYS */;
INSERT INTO `product_reviews` VALUES (1,1,2,4,5,'Exceptional fabric quality and drape','Heavyweight cotton that holds its structure wash after wash. The collar lays perfectly flat.',1,1,'approved',NULL,NULL,NULL,'2026-11-17 07:50:38','2026-11-17 07:50:38'),(2,17,7,NULL,5,'Unbelievable Japanese selvedge denim quality','The weight and crisp hand feel of this Okayama denim is spectacular. The red-line selvedge on the inside placket is a fantastic detail. Breaks in beautifully after just two weeks of daily wear.',1,1,'approved','Thank you Alexander! The 14oz Toyoda loom denim develops incredible personal fades over time. Enjoy your jacket!',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(3,17,9,NULL,5,'Sturdy, structured, and timeless cut','Fits true to size with just enough room to wear over a hoodie or sweater. Hardware has a heavy, satisfying feel.',1,1,'approved','We are delighted to hear you love the fit and custom oxidized brass hardware, Marcus!',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(4,18,11,NULL,5,'Best Oxford shirt in my closet','The collar roll on this shirt is perfection. Mother-of-pearl buttons are gorgeous. Substantial fabric that does not feel flimsy or wrinkle immediately.',1,1,'approved','Thank you David! The 2-ply long-staple Egyptian cotton is selected specifically for that balance of weight and drape.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(5,19,7,NULL,5,'Heavyweight and so soft','The brushed finish feels like cashmere on the skin. Love the olive sage colorway, pairs effortlessly with raw denim and boots.',1,1,'approved','Thanks for sharing Alexander! The peached twill finish is one of our favorite seasonal fabrics.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(6,20,9,NULL,5,'Zero itch and regulates temperature like magic','I have sensitive skin and usually avoid wool, but this 19.5 micron Merino is ridiculously smooth. Lightweight enough to layer under a blazer.',1,1,'approved','Wonderful feedback Marcus! Ultra-fine Australian merino provides thermal comfort with absolute zero itch.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(7,21,11,NULL,4,'Elegant summer shorts that actually look tailored','The forward pleats give them such a smart look. Elastic waist in the back makes them supremely comfortable for vacation dinners.',1,1,'approved','Thank you David! The hidden back elastic provides ease while maintaining the crisp front waistband.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(8,22,6,NULL,5,'A show-stopping statement piece','Every time I wear this trench out, people ask where it is from. The drape of the 280 GSM linen has weight and movement without being stuffy. Absolute perfection.',1,1,'approved','Thank you Sophia! The French Normandy linen gives the structured trench an unforgettable fluid silhouette.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(9,22,8,NULL,5,'Exquisite tailoring and horn buttons','The storm flaps and deep back pleat are tailored to couture standards. Worth every single penny.',1,1,'approved','We appreciate your detailed praise Elena! Enjoy turning heads this season.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(10,23,10,NULL,5,'Drapes like liquid silk','The bias cut means it hugs the hips without clinging or wrinkling. The dusty rose color is ethereal. Wore it to a wedding with a cashmere knit.',1,1,'approved','So glad to hear that Claire! The Japanese crepe-back satin was engineered specifically for that fluid, non-static drape.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(11,24,6,NULL,5,'Pure luxury against the skin','Cloud soft. The neck stays upright without feeling tight or choking. The oatmeal heather color is so calming and luxurious.',1,1,'approved','Thank you Sophia! Grade-A 34mm long-staple fibers ensure that cloud softness lasts year after year.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(12,24,8,NULL,5,'Keeps its shape with zero pilling','After a month of consistent wear, practically zero pills. The 2-ply yarn is tight and resilient. Truly top-tier cashmere.',1,1,'approved','Delighted to hear Elena! Thank you for choosing WearDay for your knitwear collection.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(13,25,10,NULL,5,'Chic, flattering, and completely opaque','The cotton lining makes it 100% opaque so you can wear it with nothing underneath. The back cinch allows you to sculpt your waist perfectly.',1,1,'approved','Thank you Claire! The full interior lining and back cinch were key design priorities for versatile styling.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(14,26,6,NULL,5,'The holy grail of wide leg denim','Holds everything in while creating an elongated silhouette. The 13oz organic denim feels substantial like genuine vintage jeans.',1,1,'approved','We are thrilled Sophia! The 100% organic rigid denim gets better with every single wear.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(15,27,8,NULL,5,'Tuscan leather smells incredible','The vegetable tan calfskin is already developing a gorgeous golden sheen. The solid brass zipper is smooth as butter. Holds phone, wallet, keys, and lip balm with room to spare.',1,1,'approved','Thank you Elena! Tuscan vegetable tanning creates an organic patina unique to its owner.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(16,28,7,NULL,5,'Enormous, warm, and zero tassels','At 200cm, you can wrap it twice and face any winter blizzard in comfort. The fringeless clean edges look so sleek with tailored coats.',1,1,'approved','Thank you Alexander! The 7-gauge dense knit was designed for maximum thermal warmth and modern clean lines.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(17,29,9,NULL,5,'Better than luxury designer sneakers costing 3x','The Margom cupsole and buttery Italian calfskin are identical to $400+ luxury designer brands. No break-in blister period at all.',1,1,'approved','That is exactly why we created them Marcus! Direct-to-consumer artisanal craftsmanship without retail markups.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(18,29,11,NULL,5,'Crisp, versatile, and ridiculously comfortable','I wear these with both suits and selvedge jeans. The memory foam insole makes 10,000 steps around the city effortless.',1,1,'approved','Thank you David! The memory foam footbed and Nappa calfskin lining keep steps cushioned all day.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(19,30,7,NULL,5,'Goodyear welted and genuinely water-resistant','Got caught in sudden heavy rain and the water just beaded right off the calf suede. The British Dainite sole provides incredible grip on wet pavement.',1,1,'approved','Thank you Alexander! Dainite studded rubber and treated suede give you confidence in all weather conditions.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(20,1,9,NULL,5,'Heavyweight tee with the perfect drop shoulder','At 220 GSM this t-shirt has great structure. The bound collar does not sag or bacon after multiple washes. Ordering 3 more.',1,1,'approved','Thank you Marcus! Our 220 GSM combed organic jersey is preshrunk to guarantee collar and shape retention.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(21,1,11,NULL,5,'Best casual foundation tee','The Oatmeal Heather shade is gorgeous in person. Substantial weight and very soft drape.',1,1,'approved','We are so glad you love the Oatmeal shade David! It is a signature core color.',NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37'),(22,3,2,2,5,'Exceptional comfort and tailored fit','The stretch twill fabric is remarkably soft yet structured. Perfect ankle break and waistband comfort for daily wear.',1,0,'pending',NULL,NULL,NULL,'2026-11-19 14:10:37','2026-11-19 14:10:37'),(24,3,14,NULL,2,'Adipisicing qui nihil aut est sint accusantium','Tempore et libero est voluptatem Tenetur est elit',0,0,'pending',NULL,NULL,NULL,'2026-11-20 08:18:54','2026-11-20 08:18:54'),(25,23,14,NULL,5,'Voluptate sapiente dolor iusto repudiandae quo asperiores reprehenderit dolor est eligendi in vel','Pariatur Voluptatem nihil illo exercitationem vel dolor velit ullam est aperiam deleniti corporis autem',0,0,'pending',NULL,NULL,'2026-11-20 13:21:35','2026-11-20 13:21:21','2026-11-20 13:21:35'),(26,23,14,NULL,5,'Voluptate sapiente dolor','Pariatur Voluptatem nihil illo exercitationem vel dolor velit ullam est aperiam deleniti corporis autem',0,0,'pending',NULL,NULL,'2026-11-20 13:22:30','2026-11-20 13:21:50','2026-11-20 13:22:30'),(27,23,14,NULL,1,'Voluptate sapiente dolor','Pariatur Voluptatem nihil illo exercitationem vel dolor velit ullam est aperiam deleniti corporis autem',0,0,'pending',NULL,NULL,NULL,'2026-11-20 13:22:39','2026-11-20 13:22:39');
/*!40000 ALTER TABLE `product_reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_tag`
--

DROP TABLE IF EXISTS `product_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_tag` (
  `product_id` bigint(20) unsigned NOT NULL,
  `tag_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`product_id`,`tag_id`),
  KEY `product_tag_tag_id_foreign` (`tag_id`),
  CONSTRAINT `product_tag_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_tag`
--

LOCK TABLES `product_tag` WRITE;
/*!40000 ALTER TABLE `product_tag` DISABLE KEYS */;
INSERT INTO `product_tag` VALUES (17,2),(17,6),(17,12),(18,6),(18,9),(18,13),(19,2),(19,6),(19,8),(20,2),(20,4),(20,5),(21,2),(21,5),(21,10),(22,2),(22,9),(22,10),(23,2),(23,5),(23,6),(24,2),(24,5),(24,11),(25,5),(25,9),(25,10),(26,1),(26,2),(26,6),(27,2),(27,5),(27,6),(28,2),(28,5),(28,11),(29,5),(29,6),(29,9),(30,3),(30,9),(30,13);
/*!40000 ALTER TABLE `product_tag` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_variants`
--

DROP TABLE IF EXISTS `product_variants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_variants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `sku` varchar(255) NOT NULL,
  `color` varchar(255) DEFAULT NULL,
  `color_hex` varchar(255) DEFAULT NULL,
  `size` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `compare_at_price` decimal(10,2) DEFAULT NULL,
  `cost_price` decimal(10,2) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_variants_sku_unique` (`sku`),
  KEY `product_variants_product_id_color_size_index` (`product_id`,`color`,`size`),
  KEY `product_variants_color_index` (`color`),
  KEY `product_variants_size_index` (`size`),
  KEY `product_variants_is_active_index` (`is_active`),
  CONSTRAINT `product_variants_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_variants`
--

LOCK TABLES `product_variants` WRITE;
/*!40000 ALTER TABLE `product_variants` DISABLE KEYS */;
INSERT INTO `product_variants` VALUES (1,1,'RFT-OAT-S','Oatmeal Heather','#e5ded4','S',19.99,24.99,8.50,15,'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',1,'2026-11-14 12:28:20','2026-11-19 12:07:56'),(2,1,'RFT-OAT-M','Oatmeal Heather','#e5ded4','M',19.99,24.99,8.50,32,'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',1,'2026-11-14 12:28:20','2026-11-19 12:07:56'),(3,1,'RFT-OAT-L','Oatmeal Heather','#e5ded4','L',19.99,24.99,8.50,24,'https://images.unsplash.com/photo-1521572267360-ee0c2909d518?w=800&auto=format&fit=crop&q=80',1,'2026-11-14 12:28:20','2026-11-19 12:07:56'),(4,1,'RFT-OLI-M','Olive Sage','#5a6855','M',19.99,24.99,8.50,15,'https://images.unsplash.com/photo-1583743814966-8936f5b7be1a?w=800&auto=format&fit=crop&q=80',1,'2026-11-14 12:28:20','2026-11-19 12:07:56'),(5,1,'RFT-BLK-L','Washed Black','#222222','L',19.99,24.99,8.50,20,'https://images.unsplash.com/photo-1503342217505-b0a15ec3261c?w=800&auto=format&fit=crop&q=80',1,'2026-11-14 12:28:20','2026-11-19 12:07:56'),(6,2,'LBS-SKY-S','Sky Striped','#9bbcd8','S',34.99,42.00,14.00,19,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(7,2,'LBS-SKY-M','Sky Striped','#9bbcd8','M',34.99,42.00,14.00,22,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(8,2,'LBS-CHK-M','Clean Chalk','#f8f7f2','M',34.99,42.00,14.00,15,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(9,3,'ECP-OLI-32','Olive Branch','#565c47','32',39.99,49.99,16.50,28,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(10,3,'ECP-KHA-32','British Khaki','#c4b18c','32',39.99,49.99,16.50,25,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(11,4,'EDH-SAG-M','Sage Green','#6b7a66','M',44.99,55.00,19.00,40,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(12,4,'EDH-TAU-L','Warm Taupe','#b5a397','L',44.99,55.00,19.00,35,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(13,5,'DNJ-VNT-S','Mid Vintage Blue','#4a6d8c','S',59.99,79.99,26.00,14,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(14,5,'DNJ-VNT-M','Mid Vintage Blue','#4a6d8c','M',59.99,79.99,26.00,20,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(15,6,'EST-FOR-M','Forest Moss','#4b5d44','M',19.99,22.00,7.00,45,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(16,6,'EST-WHT-M','Crisp White','#ffffff','M',19.99,22.00,7.00,50,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(17,7,'OVS-ECR-M','Natural Ecru','#ded9cb','M',49.99,65.00,21.00,25,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(18,7,'OVS-ECR-L','Natural Ecru','#ded9cb','L',49.99,65.00,21.00,22,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(19,8,'CSN-WHT-42','All White','#fcfcfc','42',69.99,89.99,32.00,25,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(20,8,'CSN-WHT-43','All White','#fcfcfc','43',69.99,89.99,32.00,20,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(21,9,'CTB-NAT-OS','Natural Canvas','#ece6d8','One Size',24.99,30.00,9.50,50,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(22,10,'CAP-OLI-OS','Olive Moss','#565c47','One Size',14.99,18.00,5.20,35,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(23,11,'SFJ-MBL-32','Washed Medium Blue','#3b5874','32',49.99,65.00,20.00,30,NULL,0,'2026-11-14 12:28:20','2026-11-14 14:02:13'),(24,12,'BCN-NAV-M','Deep Navy','#1c2536','M',17.99,22.00,6.50,38,NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(25,17,'CDT-RAW-S','Raw Indigo','#1f2e4d','S',129.00,148.00,52.00,15,NULL,1,'2026-11-17 09:11:10','2026-11-17 09:11:10'),(26,17,'CDT-RAW-M','Raw Indigo','#1f2e4d','M',129.00,148.00,52.00,28,NULL,1,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(27,17,'CDT-RAW-L','Raw Indigo','#1f2e4d','L',129.00,148.00,52.00,22,NULL,1,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(28,17,'CDT-RAW-XL','Raw Indigo','#1f2e4d','XL',129.00,148.00,52.00,10,NULL,1,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(29,17,'CDT-BLK-M','Washed Black','#222222','M',129.00,148.00,52.00,18,NULL,1,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(30,17,'CDT-BLK-L','Washed Black','#222222','L',129.00,148.00,52.00,14,NULL,1,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(31,18,'OCB-WHT-S','Pure White','#ffffff','S',54.00,68.00,22.00,20,NULL,1,'2026-11-17 09:11:30','2026-11-17 09:11:30'),(32,18,'OCB-WHT-M','Pure White','#ffffff','M',54.00,68.00,22.00,35,NULL,1,'2026-11-17 09:11:31','2026-11-17 09:11:31'),(33,18,'OCB-WHT-L','Pure White','#ffffff','L',54.00,68.00,22.00,25,NULL,1,'2026-11-17 09:11:33','2026-11-17 09:11:33'),(34,18,'OCB-BLU-S','Slate Grey','#708090','S',54.00,68.00,22.00,15,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(35,18,'OCB-BLU-M','Slate Grey','#708090','M',54.00,68.00,22.00,30,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(36,18,'OCB-BLU-L','Slate Grey','#708090','L',54.00,68.00,22.00,20,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(37,19,'BFO-OLI-S','Olive Sage','#5a6855','S',84.00,NULL,30.00,12,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(38,19,'BFO-OLI-M','Olive Sage','#5a6855','M',84.00,NULL,30.00,24,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(39,19,'BFO-OLI-L','Olive Sage','#5a6855','L',84.00,NULL,30.00,18,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(40,19,'BFO-CHA-M','Charcoal Melange','#36454f','M',84.00,NULL,30.00,22,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(41,19,'BFO-CHA-L','Charcoal Melange','#36454f','L',84.00,NULL,30.00,16,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(42,20,'MCS-NAV-S','Deep Navy','#1c2536','S',79.00,95.00,35.00,14,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(43,20,'MCS-NAV-M','Deep Navy','#1c2536','M',79.00,95.00,35.00,26,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(44,20,'MCS-NAV-L','Deep Navy','#1c2536','L',79.00,95.00,35.00,20,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(45,20,'MCS-OAT-M','Oatmeal Heather','#e5ded4','M',79.00,95.00,35.00,22,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(46,20,'MCS-OAT-L','Oatmeal Heather','#e5ded4','L',79.00,95.00,35.00,18,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(47,21,'PLT-OAT-S','Oatmeal Heather','#e5ded4','S',58.00,NULL,20.00,16,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(48,21,'PLT-OAT-M','Oatmeal Heather','#e5ded4','M',58.00,NULL,20.00,28,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(49,21,'PLT-OAT-L','Oatmeal Heather','#e5ded4','L',58.00,NULL,20.00,20,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(50,21,'PLT-TER-M','Terracotta','#c46851','M',58.00,NULL,20.00,18,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(51,21,'PLT-TER-L','Terracotta','#c46851','L',58.00,NULL,20.00,14,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(52,22,'SLT-CAM-XS','Camel Tan','#c19a6b','XS',189.00,220.00,78.00,10,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(53,22,'SLT-CAM-S','Camel Tan','#c19a6b','S',189.00,220.00,78.00,18,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(54,22,'SLT-CAM-M','Camel Tan','#c19a6b','M',189.00,220.00,78.00,24,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(55,22,'SLT-CAM-L','Camel Tan','#c19a6b','L',189.00,220.00,78.00,12,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(56,22,'SLT-BLK-M','Washed Black','#222222','M',189.00,220.00,78.00,16,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(57,23,'SBS-ROS-XS','Dusty Rose','#dcae96','XS',64.00,78.00,26.00,14,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(58,23,'SBS-ROS-S','Dusty Rose','#dcae96','S',64.00,78.00,26.00,24,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(59,23,'SBS-ROS-M','Dusty Rose','#dcae96','M',64.00,78.00,26.00,28,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(60,23,'SBS-BLK-S','Washed Black','#222222','S',64.00,78.00,26.00,20,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(61,23,'SBS-BLK-M','Washed Black','#222222','M',64.00,78.00,26.00,30,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(62,23,'SBS-BLK-L','Washed Black','#222222','L',64.00,78.00,26.00,15,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(63,24,'CTS-OAT-XS','Oatmeal Heather','#e5ded4','XS',149.00,175.00,65.00,12,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(64,24,'CTS-OAT-S','Oatmeal Heather','#e5ded4','S',149.00,175.00,65.00,20,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(65,24,'CTS-OAT-M','Oatmeal Heather','#e5ded4','M',149.00,175.00,65.00,25,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(66,24,'CTS-CHA-S','Charcoal Melange','#36454f','S',149.00,175.00,65.00,15,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(67,24,'CTS-CHA-M','Charcoal Melange','#36454f','M',149.00,175.00,65.00,22,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(68,25,'TLV-WHT-XS','Pure White','#ffffff','XS',64.00,NULL,22.00,14,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(69,25,'TLV-WHT-S','Pure White','#ffffff','S',64.00,NULL,22.00,22,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(70,25,'TLV-WHT-M','Pure White','#ffffff','M',64.00,NULL,22.00,26,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(71,25,'TLV-BLK-S','Washed Black','#222222','S',64.00,NULL,22.00,18,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(72,25,'TLV-BLK-M','Washed Black','#222222','M',64.00,NULL,22.00,24,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(73,26,'HRW-IND-S','Raw Indigo','#1f2e4d','S',74.00,88.00,32.00,16,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(74,26,'HRW-IND-M','Raw Indigo','#1f2e4d','M',74.00,88.00,32.00,28,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(75,26,'HRW-IND-L','Raw Indigo','#1f2e4d','L',74.00,88.00,32.00,20,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(76,26,'HRW-WHT-S','Pure White','#ffffff','S',74.00,88.00,32.00,14,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(77,26,'HRW-WHT-M','Pure White','#ffffff','M',74.00,88.00,32.00,22,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(78,27,'MCB-BLK-OS','Washed Black','#222222','M',115.00,135.00,45.00,18,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(79,27,'MCB-CAM-OS','Camel Tan','#c19a6b','M',115.00,135.00,45.00,24,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(80,27,'MCB-TER-OS','Terracotta','#c46851','M',115.00,135.00,45.00,12,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(81,28,'RCS-OAT-OS','Oatmeal Heather','#e5ded4','M',110.00,NULL,42.00,20,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(82,28,'RCS-CHA-OS','Charcoal Melange','#36454f','M',110.00,NULL,42.00,18,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(83,28,'RCS-FOR-OS','Forest Moss','#354a3b','M',110.00,NULL,42.00,15,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(84,29,'CLS-WHT-S','Pure White','#ffffff','S',139.00,165.00,58.00,18,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(85,29,'CLS-WHT-M','Pure White','#ffffff','M',139.00,165.00,58.00,30,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(86,29,'CLS-WHT-L','Pure White','#ffffff','L',139.00,165.00,58.00,24,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(87,29,'CLS-BLK-M','Washed Black','#222222','M',139.00,165.00,58.00,22,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(88,29,'CLS-BLK-L','Washed Black','#222222','L',139.00,165.00,58.00,16,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(89,30,'SCB-CAM-M','Camel Tan','#c19a6b','M',185.00,210.00,80.00,16,NULL,1,'2026-11-17 09:11:34','2026-11-17 09:11:34'),(90,30,'SCB-CAM-L','Camel Tan','#c19a6b','L',185.00,210.00,80.00,22,NULL,1,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(91,30,'SCB-BLK-M','Washed Black','#222222','M',185.00,210.00,80.00,18,NULL,1,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(92,30,'SCB-BLK-L','Washed Black','#222222','L',185.00,210.00,80.00,15,NULL,1,'2026-11-17 09:11:35','2026-11-17 09:11:35'),(93,31,'Ipsum nostrud simil-BLA-S','Black','#111111','S',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(94,31,'Ipsum nostrud simil-BLA-M','Black','#111111','M',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(95,31,'Ipsum nostrud simil-BLA-L','Black','#111111','L',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(96,31,'Ipsum nostrud simil-BLA-XL','Black','#111111','XL',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(97,31,'Ipsum nostrud simil-CHA-S','Chalk White','#f5f5f5','S',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(98,31,'Ipsum nostrud simil-CHA-M','Chalk White','#f5f5f5','M',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(99,31,'Ipsum nostrud simil-CHA-L','Chalk White','#f5f5f5','L',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(100,31,'Ipsum nostrud simil-CHA-XL','Chalk White','#f5f5f5','XL',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(101,31,'Ipsum nostrud simil-OLI-S','Olive','#556b2f','S',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(102,31,'Ipsum nostrud simil-OLI-M','Olive','#556b2f','M',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(103,31,'Ipsum nostrud simil-OLI-L','Olive','#556b2f','L',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30'),(104,31,'Ipsum nostrud simil-OLI-XL','Olive','#556b2f','XL',608.00,NULL,313.00,15,NULL,1,'2026-11-18 07:45:30','2026-11-18 07:45:30');
/*!40000 ALTER TABLE `product_variants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `sku` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `short_description` text DEFAULT NULL,
  `description` longtext DEFAULT NULL,
  `regular_price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `cost_price` decimal(10,2) DEFAULT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `brand_id` bigint(20) unsigned DEFAULT NULL,
  `gender` enum('men','women','unisex') NOT NULL DEFAULT 'unisex',
  `type` enum('simple','variable') NOT NULL DEFAULT 'variable',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_new` tinyint(1) NOT NULL DEFAULT 0,
  `is_bestseller` tinyint(1) NOT NULL DEFAULT 0,
  `is_trending` tinyint(1) NOT NULL DEFAULT 0,
  `rating` decimal(3,2) NOT NULL DEFAULT 0.00,
  `review_count` int(10) unsigned NOT NULL DEFAULT 0,
  `fabric` varchar(255) DEFAULT NULL,
  `fit` varchar(255) DEFAULT NULL,
  `weight` decimal(8,2) DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `care` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`care`)),
  `size_guide` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`size_guide`)),
  `outfit_pairings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`outfit_pairings`)),
  `seo_title` varchar(255) DEFAULT NULL,
  `seo_description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_slug_unique` (`slug`),
  UNIQUE KEY `products_sku_unique` (`sku`),
  KEY `products_category_id_foreign` (`category_id`),
  KEY `products_brand_id_foreign` (`brand_id`),
  KEY `products_is_active_gender_regular_price_index` (`is_active`,`gender`,`regular_price`),
  KEY `products_is_active_is_featured_index` (`is_active`,`is_featured`),
  KEY `products_is_active_is_new_index` (`is_active`,`is_new`),
  KEY `products_is_active_is_bestseller_index` (`is_active`,`is_bestseller`),
  KEY `products_gender_index` (`gender`),
  KEY `products_is_active_index` (`is_active`),
  KEY `products_is_featured_index` (`is_featured`),
  KEY `products_is_new_index` (`is_new`),
  KEY `products_is_bestseller_index` (`is_bestseller`),
  KEY `products_is_trending_index` (`is_trending`),
  KEY `products_rating_index` (`rating`),
  CONSTRAINT `products_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL,
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'Relaxed Fit Tee','relaxed-fit-tee','RFT-100','Heavyweight 220 GSM organic combed cotton',NULL,'An everyday wardrobe foundation cut with a modern relaxed drop-shoulder silhouette. Preshrunk for lasting shape and finished with a comfortable bound rib collar.',24.99,19.99,8.50,5,1,'men','variable',1,1,1,1,1,5.00,3,'100% GOTS Certified Organic Cotton','Relaxed Boxy Fit. Take your regular size for an easy drape, or size down for tailored fit.',NULL,'[\"220 GSM heavyweight organic cotton jersey\",\"Relaxed boxy cut with subtle drop shoulder\",\"Reinforced coverstitched collar and hems\",\"Pre-washed to eliminate post-wash shrinkage\"]','[\"Machine wash cold with like colors\",\"Tumble dry low or air dry in shade\",\"Warm iron if needed; do not dry clean\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-20 07:45:51',NULL),(2,'Linen Blend Shirt','linen-blend-shirt','LBS-200','Airy breathable linen with soft French cotton blend',NULL,'Designed for balmy days and effortless layering. Features natural slub texture, mother-of-pearl buttons, and a clean camp collar that lays smooth against the collarbone.',42.00,34.99,14.00,10,1,'women','variable',1,1,1,1,1,0.00,0,'55% Flax Linen, 45% Organic Cotton','Easy casual drape. Slightly oversized for laid-back sophistication.',NULL,'[\"55% European flax linen, 45% organic combed cotton\",\"Breathable, lightweight, natural slub weave\",\"Relaxed resort silhouette with subtle curved hem\",\"Corozo nut eco-friendly buttons\"]','[\"Delicate machine wash cold\",\"Line dry in shade\",\"Steam or warm iron for crisp finish\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(3,'Easy Chino Pants','easy-chino-pants','ECP-300','Tapered stretch twill with elasticated back waist',NULL,'The comfort of casual loungewear blended into a tailored pant. Features a flat-front tailored waist with hidden elastic in the back, deep slash pockets, and a clean ankle break.',49.99,39.99,16.50,6,1,'men','variable',1,1,1,1,0,0.00,0,'98% Cotton, 2% Elastane','Regular fit through thigh tapering gently down to the ankle.',NULL,'[\"98% cotton twill with 2% elastane flexible stretch\",\"Concealed interior drawstring with belt loops\",\"YKK zip fly with horn-style button closure\",\"Twin welt back pockets with button tab\"]','[\"Machine wash warm inside out\",\"Tumble dry low\",\"Medium iron\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(4,'Everyday Hoodie','everyday-hoodie','EDH-400','Brushed French terry comfort hoodie',NULL,'Crafted from 400 GSM luxury French terry fleece with a dense, structured feel. Features double-layered hood without drawstring clutter, ribbed side gussets, and kangaroo pocket.',55.00,44.99,19.00,8,1,'men','variable',1,1,0,1,1,0.00,0,'100% Organic Cotton Terry','Relaxed unisex fit with structured shoulders.',NULL,'[\"400 GSM heavyweight brushed French terry\",\"Seamless double-layer hood construction\",\"Ribbed side panels for unrestricted freedom of movement\"]','[\"Machine wash cold\",\"Lay flat to dry\",\"Do not bleach\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(5,'Denim Jacket','denim-jacket','DNJ-500','Authentic 13oz vintage washed selvedge-inspired denim',NULL,'A time-honored staple tailored with modern clean lines. Softened with a stone enzyme rinse for that lived-in comfort from the very first wear.',79.99,59.99,26.00,7,1,'women','variable',1,1,0,0,1,0.00,0,'100% Rigid Cotton Denim','Slightly cropped classic trucker jacket silhouette.',NULL,'[\"13oz ring-spun cotton denim\",\"Antique brass shank hardware\",\"Dual chest flap pockets plus interior dump pockets\"]','[\"Wash infrequently inside out\",\"Cold water gentle cycle\",\"Hang dry\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(6,'Essential Tee','essential-tee','EST-600','Ultra-soft daily crew neck tee',NULL,'The tee you will reach for every morning. Featherlight yet durable, tailored with precision seams and tagless neck comfort.',22.00,19.99,7.00,5,1,'men','variable',1,0,0,1,0,0.00,0,'100% Combed Cotton','Classic regular fit. True to size.',NULL,'[\"180 GSM combed long-staple cotton\",\"Fine ribbed crewneck collar\"]','[\"Machine wash cold\",\"Tumble dry low\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(7,'Overshirt','overshirt','OVS-700','Heavyweight utility overshirt jacket',NULL,'The ideal middle ground between a sturdy shirt and a lightweight jacket. Cut from heavy brushed cotton with utility patch pockets.',65.00,49.99,21.00,7,1,'men','variable',1,1,1,1,1,0.00,0,'100% Cotton Twill','Relaxed overshirt fit. Sized to wear easily over tees and light sweaters.',NULL,'[\"280 GSM brushed twill canvas\",\"Square bottom hem for wearing untucked\"]','[\"Machine wash cold gentle\",\"Hang dry\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(8,'Clean Sneakers','clean-sneakers','CSN-800','Handcrafted white leather low-top sneakers',NULL,'Stripped of superfluous accents to highlight immaculate lines and full-grain Italian leather. Includes cushioned memory-foam footbed and durable Margom-style rubber soles.',89.99,69.99,32.00,3,1,'unisex','variable',1,1,1,1,1,0.00,0,'100% Genuine Leather Upper, Rubber Outsole','Runs true to size. If between sizes, choose the larger size.',NULL,'[\"Supple full-grain calf leather upper\",\"Vulcanized stitched rubber cupsole\"]','[\"Wipe clean with damp cloth\",\"Apply leather balm monthly\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(9,'Canvas Tote Bag','canvas-tote-bag','CTB-900','Heavyweight 16oz raw duck canvas market tote',NULL,'Built to shoulder daily essentials, groceries, or tech gear. Reinforced cross-stitched handles with internal zipped key pocket.',30.00,24.99,9.50,3,1,'unisex','variable',1,0,0,1,0,0.00,0,'100% Unbleached Cotton Canvas','One Size (16 x 14 x 5 inches)',NULL,'[\"16oz unbleached heavy cotton canvas\",\"Spacious main compartment (24L capacity)\"]','[\"Spot clean with mild soap and water\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(10,'Cotton Twill Cap','cotton-twill-cap','CAP-1000','Unstructured 6-panel dad cap',NULL,'Low-profile baseball cap with curved brim and brass slide buckle closure. Clean, unbranded aesthetic that elevates relaxed weekend wear.',18.00,14.99,5.20,3,1,'unisex','variable',1,0,1,0,0,0.00,0,'100% Cotton Twill','Adjustable back strap fits head circumferences 54-61cm.',NULL,'[\"100% brushed cotton twill\",\"Brass buckle adjustable strapback\"]','[\"Hand wash in cold water\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(11,'Slim Fit Jeans','slim-fit-jeans','SFJ-1100','Authentic comfort stretch indigo denim',NULL,'Clean modern slim cut with a mid rise and tailored leg opening. Made from premium Japanese-woven indigo cotton with just 1% elastane for seamless all-day flexibility.',65.00,49.99,20.00,6,1,'men','variable',1,1,0,1,1,4.80,184,'99% Cotton, 1% Elastane','Slim tailored leg from knee to ankle.',NULL,'[\"12.5oz premium comfort-stretch denim\",\"Chain-stitched hem\"]','[\"Machine wash cold inside out\",\"Air dry\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-14 14:02:13','2026-11-14 14:02:13'),(12,'Basic Crew Neck Tee','basic-crew-neck-tee','BCN-1200','Everyday luxury essential tee in deep navy',NULL,'A tailored essential cut from single-origin combed organic jersey. Breathable, durable, and naturally moisture-regulating.',22.00,17.99,6.50,5,1,'men','variable',1,0,0,1,0,0.00,0,'100% Organic Ring-Spun Cotton','Standard regular fit.',NULL,'[\"190 GSM ring-spun cotton\",\"Ribbed collar that holds shape\"]','[\"Machine wash cold\",\"Tumble dry low\"]',NULL,NULL,NULL,NULL,'2026-11-14 12:28:20','2026-11-19 13:44:29',NULL),(15,'Temporary Test Garment','temp-test-garment-1794840239','TEST-1794840239',NULL,NULL,NULL,29.99,NULL,NULL,1,1,'men','variable',1,0,0,0,0,0.00,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-16 09:43:59','2026-11-16 09:44:09','2026-11-16 09:44:09'),(17,'Classic Selvedge Denim Trucker','classic-denim-trucker-jacket','CDT-1400','14oz Japanese red-line selvedge raw denim',NULL,'<p>An iconic denim trucker jacket woven on vintage Toyoda shuttle looms in Okayama, Japan. Crafted from 100% long-staple organic cotton dyed with pure natural indigo.</p><p>Features classic front pleats, dual patch chest pockets, custom branded antique brass shank buttons, and internal selvedge ID line along the front placket.</p>',148.00,129.00,52.00,7,2,'men','variable',1,1,1,1,1,5.00,2,'100% Japanese Selvedge Cotton (14oz)','Standard tailored jacket fit. Sits at the waist. True to size.',NULL,'[\"14oz Okayama raw selvedge denim\",\"Custom oxidized brass hardware\",\"Dual welt waist pockets and button-flap chest pockets\",\"Red-line selvedge detail along interior placket\"]','[\"Wear for 6 months before first soak for authentic custom wear fades\",\"Hand wash inside out with cold water and gentle detergent\",\"Hang dry in shade; never tumble dry\"]','[{\"size\":\"S\",\"chest\":\"38-40\\\"\",\"length\":\"25.5\\\"\",\"sleeve\":\"33.5\\\"\"},{\"size\":\"M\",\"chest\":\"40-42\\\"\",\"length\":\"26.2\\\"\",\"sleeve\":\"34.5\\\"\"},{\"size\":\"L\",\"chest\":\"42-44\\\"\",\"length\":\"27.0\\\"\",\"sleeve\":\"35.5\\\"\"},{\"size\":\"XL\",\"chest\":\"45-47\\\"\",\"length\":\"27.8\\\"\",\"sleeve\":\"36.2\\\"\"}]','[\"relaxed-fit-tee\",\"straight-leg-selvedge-jeans\",\"clean-low-top-leather-sneakers\"]','Classic Selvedge Denim Trucker Jacket — WearDay Menswear','14oz Japanese red-line selvedge raw denim trucker jacket handcrafted for enduring character.','2026-11-17 09:11:10','2026-11-17 09:11:37',NULL),(18,'Tailored Oxford Cotton Button-Down','oxford-cotton-button-down','OCB-1500','Combed 2-ply Egyptian cotton oxford weave',NULL,'<p>A timeless wardrobe cornerstone redefined for modern versatility. Woven with double-twisted 2-ply yarn for substantial hand-feel, graceful roll, and lasting durability.</p><p>Features a tailored modern fit, soft unlined button-down collar, genuine mother-of-pearl buttons, and rounded barrel cuffs.</p>',68.00,54.00,22.00,4,1,'men','variable',1,1,0,1,0,5.00,1,'100% Long-Staple Egyptian Cotton','Tailored Classic. Gently tapered through the waist without restricting movement.',NULL,'[\"Substantial 165 GSM pinpoint oxford cloth\",\"Soft 3-inch button-down collar with natural roll\",\"Single chest pocket and curved shirt hem\",\"Cross-stitched natural mother-of-pearl buttons\"]','[\"Machine wash warm with like colors\",\"Tumble dry low and remove promptly\",\"Iron warm or steam lightly for crisp finish\"]','[{\"size\":\"S\",\"neck\":\"14.5-15\\\"\",\"chest\":\"38-40\\\"\",\"sleeve\":\"33\\\"\"},{\"size\":\"M\",\"neck\":\"15.5-16\\\"\",\"chest\":\"40-42\\\"\",\"sleeve\":\"34\\\"\"},{\"size\":\"L\",\"neck\":\"16.5-17\\\"\",\"chest\":\"42-44\\\"\",\"sleeve\":\"35\\\"\"},{\"size\":\"XL\",\"neck\":\"17.5-18\\\"\",\"chest\":\"45-47\\\"\",\"sleeve\":\"36\\\"\"}]','[\"tailored-cotton-chino\",\"clean-low-top-leather-sneakers\",\"suede-chelsea-boots\"]','Tailored Oxford Cotton Button-Down — WearDay','Heavyweight 2-ply Egyptian cotton Oxford button-down shirt with mother-of-pearl buttons.','2026-11-17 09:11:30','2026-11-17 09:11:37',NULL),(19,'Heavyweight Brushed Twill Overshirt','brushed-flannel-overshirt','BFO-1600','300 GSM dense organic cotton twill',NULL,'<p>Engineered to bridge the transition between crisp autumn winds and indoor comfort. Crafted from heavyweight brushed cotton twill with an ultra-soft peached hand feel.</p><p>Features dual reinforced chest utility pockets with pencil slots, a clean straight hem designed to be worn untucked, and durable corozo nut buttons.</p>',84.00,NULL,30.00,4,2,'men','variable',1,0,1,0,1,5.00,1,'100% Organic Heavyweight Cotton Twill','Relaxed Overshirt Fit. Cut roomier in the body and arms to layer comfortably over a tee or hoodie.',NULL,'[\"300 GSM brushed organic cotton twill\",\"Double-needle chainstitched seams for durability\",\"Side-seam subtle stash pockets\",\"Custom matte-finish natural corozo buttons\"]','[\"Machine wash cold inside out\",\"Line dry in shade to preserve brushed nap\",\"Warm iron on reverse side\"]','[{\"size\":\"S\",\"chest\":\"40-42\\\"\",\"length\":\"28.0\\\"\",\"sleeve\":\"34.0\\\"\"},{\"size\":\"M\",\"chest\":\"42-44\\\"\",\"length\":\"28.8\\\"\",\"sleeve\":\"35.0\\\"\"},{\"size\":\"L\",\"chest\":\"44-46\\\"\",\"length\":\"29.5\\\"\",\"sleeve\":\"36.0\\\"\"},{\"size\":\"XL\",\"chest\":\"47-49\\\"\",\"length\":\"30.2\\\"\",\"sleeve\":\"36.8\\\"\"}]','[\"relaxed-fit-tee\",\"straight-leg-selvedge-jeans\",\"suede-chelsea-boots\"]','Heavyweight Brushed Twill Overshirt — Urban Thread','Heavyweight 300 GSM organic cotton overshirt with utility pockets and straight cut hem.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(20,'Fine-Gauge Merino Crewneck','merino-wool-crewneck-sweater','MCS-1700','19.5 micron ultra-fine Australian Merino wool',NULL,'<p>Knitted from ethically sourced 19.5 micron Australian Merino wool, spun to a lightweight 14-gauge knit that offers exceptional thermal regulation without bulk.</p><p>Naturally breathable, odor-resistant, and machine washable on gentle wool cycle. Finished with finely ribbed collar, cuffs, and hem.</p>',95.00,79.00,35.00,15,5,'men','variable',1,1,0,1,1,5.00,1,'100% Extra-Fine Australian Merino Wool','Slim Tailored. Fits cleanly over a shirt or base layer.',NULL,'[\"14-gauge seamless fully-fashioned knit construction\",\"Natural odor resistance and microclimate temperature regulation\",\"Ribbed tubular collar with elastane retention\",\"RWS (Responsible Wool Standard) certified\"]','[\"Machine wash cold on delicate\\/wool cycle with wool detergent\",\"Lay flat on towel to dry in shade\",\"Store folded; do not hang to prevent stretching\"]','[{\"size\":\"S\",\"chest\":\"37-39\\\"\",\"length\":\"26.0\\\"\",\"sleeve\":\"33.5\\\"\"},{\"size\":\"M\",\"chest\":\"39-41\\\"\",\"length\":\"26.8\\\"\",\"sleeve\":\"34.5\\\"\"},{\"size\":\"L\",\"chest\":\"41-43\\\"\",\"length\":\"27.5\\\"\",\"sleeve\":\"35.5\\\"\"},{\"size\":\"XL\",\"chest\":\"44-46\\\"\",\"length\":\"28.2\\\"\",\"sleeve\":\"36.5\\\"\"}]','[\"oxford-cotton-button-down\",\"wide-leg-pleated-trousers\",\"suede-chelsea-boots\"]','Fine-Gauge Merino Wool Crewneck Sweater — EcoKnit','19.5 micron ultra-fine Australian Merino wool crewneck sweater with temperature-regulating properties.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(21,'Pleated Linen Trouser Shorts','pleated-linen-trouser-shorts','PLT-1800','French Normandy flax with elasticated back waist',NULL,'<p>Elevated warm-weather tailoring inspired by relaxed Mediterranean summers. Tailored with front single pleats, slash side pockets, and an elasticated waistband with internal drawstrings.</p><p>Woven from pre-washed French flax linen that softens gracefully with every wear and wash.</p>',58.00,NULL,20.00,16,8,'men','variable',1,0,1,0,1,4.00,1,'100% French Normandy Flax Linen','Relaxed Tailored Short. 7-inch inseam hitting right above the knee.',NULL,'[\"200 GSM Normandy pre-washed linen\",\"Single forward pleats for comfortable seat room\",\"Concealed horn button and zip fly\",\"Internal herringbone cotton drawstring\"]','[\"Machine wash gentle in cold water\",\"Line dry in shade; embrace natural linen texture\",\"Medium iron if crisp look is preferred\"]','[{\"size\":\"S\",\"waist\":\"30-31\\\"\",\"inseam\":\"7.0\\\"\",\"leg_opening\":\"21.5\\\"\"},{\"size\":\"M\",\"waist\":\"32-33\\\"\",\"inseam\":\"7.2\\\"\",\"leg_opening\":\"22.0\\\"\"},{\"size\":\"L\",\"waist\":\"34-35\\\"\",\"inseam\":\"7.5\\\"\",\"leg_opening\":\"22.8\\\"\"},{\"size\":\"XL\",\"waist\":\"36-38\\\"\",\"inseam\":\"7.8\\\"\",\"leg_opening\":\"23.5\\\"\"}]','[\"linen-blend-shirt\",\"relaxed-fit-tee\",\"clean-low-top-leather-sneakers\"]','Pleated Linen Trouser Shorts — Atelier Riviera','French flax linen pleated shorts with 7-inch inseam and elasticated comfort waist.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(22,'Structured Double-Breasted Linen Trench','structured-linen-trench-coat','SLT-1900','Heavyweight European flax with storm flaps & horn buttons',NULL,'<p>A modern architectural reinterpretation of the iconic military trench. Tailored from substantial 280 GSM European flax linen with a fluid drape and structured shoulders.</p><p>Designed with a generous notched lapel, back rain shield, adjustable belt with horn buckle, and deep welt pockets.</p>',220.00,189.00,78.00,12,4,'women','variable',1,1,1,0,1,5.00,2,'100% European Flax Linen (280 GSM)','Relaxed Oversized Trench. Sits mid-calf. Cinch at waist for defined silhouette.',NULL,'[\"Double-breasted front with real horn buttons\",\"Removable tie belt with stitched belt loops\",\"Back deep inverted pleat for graceful movement\",\"Unlined body with bound cotton seams for breathable warm seasons\"]','[\"Dry clean recommended to maintain tailored shoulder structure\",\"Warm steam to relax travel wrinkles\"]','[{\"size\":\"XS\",\"bust\":\"32-34\\\"\",\"length\":\"44.5\\\"\",\"sleeve\":\"31.0\\\"\"},{\"size\":\"S\",\"bust\":\"34-36\\\"\",\"length\":\"45.2\\\"\",\"sleeve\":\"31.8\\\"\"},{\"size\":\"M\",\"bust\":\"36-38\\\"\",\"length\":\"46.0\\\"\",\"sleeve\":\"32.5\\\"\"},{\"size\":\"L\",\"bust\":\"39-41\\\"\",\"length\":\"46.8\\\"\",\"sleeve\":\"33.2\\\"\"}]','[\"silk-slip-dress\",\"clean-low-top-leather-sneakers\",\"minimalist-leather-tote\"]','Structured Double-Breasted Linen Trench Coat — WearDay','Heavyweight 280 GSM European flax double-breasted trench coat with storm flaps.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(23,'Satin Bias-Cut Midi Skirt','satin-bias-cut-skirt','SBS-2000','Fluid Japanese crepe-back satin with subtle sheen',NULL,'<p>Cut on the bias to drape effortlessly against the contours of the body. Woven from luxury heavyweight crepe-back satin that glides gracefully with every step.</p><p>Features a hidden elasticated waistband for all-day ease and delicate baby-hemed edges.</p>',78.00,64.00,26.00,17,3,'women','variable',1,1,1,1,1,5.00,1,'82% Triacetate, 18% Recycled Poly Satin','Bias Cut Midi. Flutes gently toward hem. True to size.',NULL,'[\"Cut diagonally on the bias for fluid movement\",\"Concealed smooth elastic grosgrain waistband\",\"Mid-calf length hitting right below the knee\",\"Anti-static lining that prevents clinging\"]','[\"Hand wash cold with silk detergent or dry clean\",\"Hang dry in shade\",\"Cool iron on reverse side under press cloth\"]','[{\"size\":\"XS\",\"waist\":\"24-25\\\"\",\"hips\":\"34-36\\\"\",\"length\":\"32.5\\\"\"},{\"size\":\"S\",\"waist\":\"26-27\\\"\",\"hips\":\"36-38\\\"\",\"length\":\"33.0\\\"\"},{\"size\":\"M\",\"waist\":\"28-29\\\"\",\"hips\":\"38-40\\\"\",\"length\":\"33.5\\\"\"},{\"size\":\"L\",\"waist\":\"30-32\\\"\",\"hips\":\"41-43\\\"\",\"length\":\"34.0\\\"\"}]','[\"chunky-merino-cardigan\",\"clean-low-top-leather-sneakers\",\"oversized-wool-blazer\"]','Satin Bias-Cut Midi Skirt — Minimalist Co','Heavyweight Japanese crepe satin midi skirt cut on the bias with concealed elastic waist.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(24,'Mongolian Cashmere Turtleneck','cashmere-turtleneck-sweater','CTS-2100','100% Grade-A 2-ply Mongolian cashmere',NULL,'<p>The pinnacle of pure cold-weather indulgence. Crafted from Grade-A Mongolian cashmere with fibers measuring over 34mm in length to resist pilling and retain cloud-like softness.</p><p>Features a cozy fold-over turtleneck, drop-shoulder seams, and substantial ribbing at the hem and cuffs.</p>',175.00,149.00,65.00,13,5,'women','variable',1,1,1,1,1,5.00,2,'100% Grade-A Mongolian Cashmere (2-ply, 12-gauge)','Relaxed Easy Fit. Boxy through the torso with ribbed drape.',NULL,'[\"Long-staple 34mm Grade-A fibers for maximum durability and low pill\",\"Generous rib turtleneck that stays up without constricting\",\"Side vents at hem for graceful pairing over high-rise trousers\",\"OEKO-TEX Standard 100 non-toxic certified dye process\"]','[\"Hand wash in tepid water with cashmere wash\",\"Press out excess moisture in towel; dry flat\",\"Comb occasionally with cedar cashmere comb\"]','[{\"size\":\"XS\",\"bust\":\"32-34\\\"\",\"length\":\"23.0\\\"\",\"sleeve\":\"30.5\\\"\"},{\"size\":\"S\",\"bust\":\"34-36\\\"\",\"length\":\"23.5\\\"\",\"sleeve\":\"31.2\\\"\"},{\"size\":\"M\",\"bust\":\"36-38\\\"\",\"length\":\"24.2\\\"\",\"sleeve\":\"32.0\\\"\"},{\"size\":\"L\",\"bust\":\"39-41\\\"\",\"length\":\"25.0\\\"\",\"sleeve\":\"32.8\\\"\"}]','[\"satin-bias-cut-skirt\",\"wide-leg-pleated-trousers\",\"suede-chelsea-boots\"]','Grade-A Mongolian Cashmere Turtleneck — EcoKnit','100% Grade-A 2-ply Mongolian cashmere turtleneck sweater with ribbed cuffs and drop shoulder.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(25,'Tailored Linen Waistcoat Vest','tailored-linen-vest-waistcoat','TLV-2200','European flax linen with adjustable back cinch',NULL,'<p>A sharp sartorial statement designed to be worn solo against bare skin or layered beneath unstructured blazers. Tailored with front darts that sculpt a sleek silhouette.</p><p>Features a pointed hem, real horn buttons, and an adjustable back belt cinch with antique silver slide buckle.</p>',64.00,NULL,22.00,10,1,'women','variable',1,0,1,0,1,5.00,1,'100% European Flax Linen; 100% Organic Cotton Lining','Tailored Fitted Silhouette. Sits at natural waistline.',NULL,'[\"Front four-button closure with genuine horn buttons\",\"Double welt jetted decorative front pockets\",\"Full interior organic cotton lining for complete opacity\",\"Back cinch buckle for customizable fit\"]','[\"Hand wash cold or gentle dry clean\",\"Reshape and dry flat\",\"Warm iron with steam\"]','[{\"size\":\"XS\",\"bust\":\"31-33\\\"\",\"waist\":\"24-26\\\"\",\"length\":\"18.5\\\"\"},{\"size\":\"S\",\"bust\":\"33-35\\\"\",\"waist\":\"26-28\\\"\",\"length\":\"19.0\\\"\"},{\"size\":\"M\",\"bust\":\"35-37\\\"\",\"waist\":\"28-30\\\"\",\"length\":\"19.5\\\"\"},{\"size\":\"L\",\"bust\":\"38-40\\\"\",\"waist\":\"31-33\\\"\",\"length\":\"20.2\\\"\"}]','[\"wide-leg-pleated-trousers\",\"oversized-wool-blazer\",\"clean-low-top-leather-sneakers\"]','Tailored Linen Waistcoat Vest — WearDay Studio','European flax linen waistcoat with horn buttons and tailored front darts.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(26,'High-Rise Organic Wide-Leg Jeans','high-rise-wide-leg-jeans','HRW-2300','13oz GOTS certified organic rigid denim',NULL,'<p>Crafted with a flattering ultra-high rise and an elongated wide leg that creates an effortlessly statuesque silhouette. Made from pure organic cotton denim that molds uniquely to your shape over time.</p><p>Features classic five-pocket styling, contrast tobacco stitching, and eco-finished brass hardware.</p>',88.00,74.00,32.00,11,2,'women','variable',1,1,0,1,1,5.00,1,'100% GOTS Certified Organic Cotton (13oz)','High Rise (11.5\"). Fitted through hips, opening into relaxed wide leg with 32\" inseam.',NULL,'[\"13oz non-stretch rigid organic cotton\",\"11.5-inch rise hitting above natural waist\",\"Subtle stone wash for vintage character without harsh chemicals\",\"Recycled paper Jacron back waist patch\"]','[\"Wash cold inside out every 5-10 wears\",\"Hang dry to protect denim fibers and color depth\",\"Never use bleach or fabric softeners\"]','[{\"size\":\"25\",\"waist\":\"25\\\"\",\"hips\":\"35\\\"\",\"rise\":\"11.2\\\"\",\"inseam\":\"32\\\"\"},{\"size\":\"26\",\"waist\":\"26\\\"\",\"hips\":\"36\\\"\",\"rise\":\"11.5\\\"\",\"inseam\":\"32\\\"\"},{\"size\":\"27\",\"waist\":\"27\\\"\",\"hips\":\"37\\\"\",\"rise\":\"11.5\\\"\",\"inseam\":\"32\\\"\"},{\"size\":\"28\",\"waist\":\"28\\\"\",\"hips\":\"38\\\"\",\"rise\":\"11.8\\\"\",\"inseam\":\"32\\\"\"},{\"size\":\"29\",\"waist\":\"29\\\"\",\"hips\":\"39\\\"\",\"rise\":\"12.0\\\"\",\"inseam\":\"32\\\"\"},{\"size\":\"30\",\"waist\":\"30\\\"\",\"hips\":\"40\\\"\",\"rise\":\"12.2\\\"\",\"inseam\":\"32\\\"\"}]','[\"relaxed-fit-tee\",\"clean-low-top-leather-sneakers\",\"oversized-wool-blazer\"]','High-Rise Organic Wide-Leg Jeans — WearDay','13oz organic cotton high-rise wide-leg denim jeans with vintage stone wash.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(27,'Italian Leather Crossbody Camera Bag','minimalist-crossbody-camera-bag','MCB-2400','Vegetable-tanned Tuscan calfskin with solid brass zip',NULL,'<p>A compact, architectural day bag handcrafted by master artisans in Florence. Cut from full-grain vegetable-tanned Tuscan leather that develops a lustrous golden patina with daily handling.</p><p>Features a spacious main compartment lined in organic cotton twill, an interior slip card pocket, and an adjustable shoulder strap with beveled edge finishing.</p>',135.00,115.00,45.00,18,4,'unisex','variable',1,1,1,1,1,5.00,1,'100% Full-Grain Vegetable-Tanned Italian Calfskin','Compact Crossbody. Measures 8.5\" W x 6.0\" H x 2.8\" D.',NULL,'[\"Hand-painted edges and burnished Italian leather\",\"Swiss-engineered Raccagni solid brass zipper\",\"Adjustable shoulder strap with 20\\\" to 24\\\" drop\",\"Protective dust bag included\"]','[\"Condition with natural beeswax leather cream every 6 months\",\"Avoid prolonged rain exposure; pat dry with cotton cloth\",\"Store in provided protective dust bag when not in use\"]','[{\"dimension\":\"Width\",\"measurement\":\"8.5 inches\"},{\"dimension\":\"Height\",\"measurement\":\"6.0 inches\"},{\"dimension\":\"Depth\",\"measurement\":\"2.8 inches\"}]','[\"classic-denim-trucker-jacket\",\"relaxed-fit-tee\",\"clean-low-top-leather-sneakers\"]','Italian Leather Crossbody Camera Bag — Artisan Atelier','Handcrafted Tuscan vegetable-tanned leather camera crossbody bag with solid brass zipper.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(28,'Heavy Ribbed Cashmere Scarf','ribbed-cashmere-scarf','RCS-2500','7-gauge dense Mongolian cashmere with fringeless edges',NULL,'<p>A substantial 200cm long winter scarf offering enveloping warmth and tactile richness. Knitted with chunky 7-gauge half-cardigan ribs from un-dyed natural Mongolian cashmere.</p><p>Finished with clean modern tubular edges without tassels for a sleek, contemporary silhouette.</p>',110.00,NULL,42.00,19,5,'unisex','variable',1,0,1,0,1,5.00,1,'100% Grade-A Mongolian Cashmere (7-gauge rib)','Generous Dimensions. Length: 78\" (200cm), Width: 14\" (35cm).',NULL,'[\"Dense 7-gauge ribbed knit with incredible warmth\",\"78-inch length allows double wrapping or easy Parisian knot\",\"Clean selvedge edges without fringes\",\"Ethically gathered and OEKO-TEX certified\"]','[\"Hand wash cold with wool wash; roll in dry towel\",\"Dry flat on horizontal surface\",\"Store folded in cedar wardrobe drawer\"]','[{\"dimension\":\"Length\",\"measurement\":\"78 inches (200 cm)\"},{\"dimension\":\"Width\",\"measurement\":\"14 inches (35 cm)\"}]','[\"wool-cashmere-overcoat\",\"merino-wool-crewneck-sweater\",\"suede-chelsea-boots\"]','Heavy Ribbed Cashmere Scarf — EcoKnit','Chunky 7-gauge Mongolian cashmere ribbed winter scarf with clean fringeless edges.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(29,'Artisanal Low-Top Leather Sneakers','clean-low-top-leather-sneakers','CLS-2600','Italian Nappa leather with Margom stitched rubber cupsole',NULL,'<p>The definitive luxury minimalist sneaker. Handcrafted in Civitanova Marche, Italy, using buttery-soft full-grain Nappa calf leather and a reinforced Margom Italian rubber cupsole stitched 360-degrees around the perimeter.</p><p>Fully lined in calfskin with a cushioned memory foam insole and waxed cotton laces for supreme comfort from the very first stride.</p>',165.00,139.00,58.00,21,4,'unisex','variable',1,1,0,1,1,5.00,2,'Full-Grain Italian Calfskin Nappa; Margom Rubber Sole','Sleek Minimalist Sneaker. Runs true to European sizing. Size down if between sizes.',NULL,'[\"Buttery Italian calfskin upper and lining\",\"360-degree stitched Margom natural rubber sole\",\"Ergonomic removable memory foam calfskin insole\",\"Tonal waxed Italian cotton laces\"]','[\"Clean with damp microfiber cloth and mild sneaker cleaner\",\"Treat leather upper with neutral leather conditioner\",\"Insert wooden shoe trees after wear to maintain crisp silhouette\"]','[{\"size\":\"EU 40\",\"us_men\":\"7.5\",\"us_women\":\"9.0\",\"insole_cm\":\"26.0\"},{\"size\":\"EU 41\",\"us_men\":\"8.5\",\"us_women\":\"10.0\",\"insole_cm\":\"26.7\"},{\"size\":\"EU 42\",\"us_men\":\"9.5\",\"us_women\":\"11.0\",\"insole_cm\":\"27.3\"},{\"size\":\"EU 43\",\"us_men\":\"10.5\",\"us_women\":\"12.0\",\"insole_cm\":\"28.0\"},{\"size\":\"EU 44\",\"us_men\":\"11.5\",\"us_women\":\"13.0\",\"insole_cm\":\"28.7\"}]','[\"straight-leg-selvedge-jeans\",\"tailored-cotton-chino\",\"relaxed-fit-tee\"]','Artisanal Italian Low-Top Leather Sneakers — Artisan Atelier','Handcrafted Italian Nappa leather low-top minimalist sneakers with Margom cupsole.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(30,'Goodyear-Welted Suede Chelsea Boots','suede-chelsea-boots','SCB-2700','Water-repellent European calf suede with Dainite rubber sole',NULL,'<p>An enduring icon of sartorial footwear engineered with traditional Goodyear welted construction that can be re-soled for decades of service.</p><p>Crafted from premium water-repellent calf suede with heavy-duty elastic side gussets, dual branded woven pull tabs, and British studded Dainite rubber soles for steady all-weather traction.</p>',210.00,185.00,80.00,22,4,'men','variable',1,1,1,0,1,5.00,1,'Water-Repellent European Calf Suede; Dainite Studded Sole','Classic Chelsea Boot. Runs true to size.',NULL,'[\"Traditional 360-degree Goodyear welt construction\",\"Durable British Dainite studded rubber outsole for wet grip\",\"Full calfskin glove leather lining for breathability\",\"Heavy-duty elastic webbing gusset and twin pull loops\"]','[\"Brush with brass or crepe suede brush to restore nap\",\"Spray seasonally with non-silicone suede water protector\",\"Allow to dry naturally away from direct radiators if wet\"]','[{\"size\":\"EU 41\",\"us_men\":\"8.5\",\"insole_cm\":\"27.0\"},{\"size\":\"EU 42\",\"us_men\":\"9.5\",\"insole_cm\":\"27.6\"},{\"size\":\"EU 43\",\"us_men\":\"10.5\",\"insole_cm\":\"28.3\"},{\"size\":\"EU 44\",\"us_men\":\"11.5\",\"insole_cm\":\"29.0\"}]','[\"straight-leg-selvedge-jeans\",\"wool-cashmere-overcoat\",\"merino-wool-crewneck-sweater\"]','Goodyear-Welted Suede Chelsea Boots — Artisan Atelier','Water-repellent calf suede Chelsea boots with Goodyear welt and Dainite studded sole.','2026-11-17 09:11:34','2026-11-17 09:11:37',NULL),(31,'Leah Boone','leah-boone','Ipsum nostrud simil','Suscipit dolor beata',NULL,'Ducimus officiis ni',608.00,366.00,313.00,7,5,'unisex','variable',1,0,0,0,0,0.00,0,'Iusto aute in id qui','Nisi molestiae rem c',NULL,NULL,NULL,NULL,NULL,'Lynn Schultz','Ut quae aute autem a','2026-11-18 07:45:29','2026-11-18 07:45:29',NULL);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `refund_transactions`
--

DROP TABLE IF EXISTS `refund_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `refund_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `refund_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `gateway` varchar(255) NOT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `status` enum('success','pending','failed') NOT NULL,
  `response_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response_payload`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `refund_transactions_refund_id_foreign` (`refund_id`),
  CONSTRAINT `refund_transactions_refund_id_foreign` FOREIGN KEY (`refund_id`) REFERENCES `refunds` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `refund_transactions`
--

LOCK TABLES `refund_transactions` WRITE;
/*!40000 ALTER TABLE `refund_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `refund_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `refunds`
--

DROP TABLE IF EXISTS `refunds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `refunds` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `refund_number` varchar(255) NOT NULL,
  `return_id` bigint(20) unsigned DEFAULT NULL,
  `order_id` bigint(20) unsigned NOT NULL,
  `payment_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `status` enum('pending','approved','processed','rejected','failed') NOT NULL DEFAULT 'pending',
  `gateway_refund_id` varchar(255) DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `refunds_refund_number_unique` (`refund_number`),
  KEY `refunds_return_id_foreign` (`return_id`),
  KEY `refunds_order_id_foreign` (`order_id`),
  KEY `refunds_payment_id_foreign` (`payment_id`),
  KEY `refunds_processed_by_foreign` (`processed_by`),
  KEY `refunds_status_index` (`status`),
  CONSTRAINT `refunds_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `refunds_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `refunds_return_id_foreign` FOREIGN KEY (`return_id`) REFERENCES `returns` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `refunds`
--

LOCK TABLES `refunds` WRITE;
/*!40000 ALTER TABLE `refunds` DISABLE KEYS */;
/*!40000 ALTER TABLE `refunds` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `return_images`
--

DROP TABLE IF EXISTS `return_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `return_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `return_item_id` bigint(20) unsigned NOT NULL,
  `url` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `return_images_return_item_id_foreign` (`return_item_id`),
  CONSTRAINT `return_images_return_item_id_foreign` FOREIGN KEY (`return_item_id`) REFERENCES `return_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `return_images`
--

LOCK TABLES `return_images` WRITE;
/*!40000 ALTER TABLE `return_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `return_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `return_items`
--

DROP TABLE IF EXISTS `return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `return_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `return_id` bigint(20) unsigned NOT NULL,
  `order_item_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `variant_id` bigint(20) unsigned DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `selected_size` varchar(255) DEFAULT NULL,
  `selected_color` varchar(255) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `reason` enum('wrong_size','damaged_defective','not_as_described','quality_issue','changed_mind','received_wrong_item','other') NOT NULL,
  `customer_comment` text DEFAULT NULL,
  `inspection_result` enum('pending','resellable','damaged','scrap') NOT NULL DEFAULT 'pending',
  `restocked_quantity` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `return_items_return_id_foreign` (`return_id`),
  KEY `return_items_order_item_id_foreign` (`order_item_id`),
  KEY `return_items_product_id_foreign` (`product_id`),
  KEY `return_items_variant_id_foreign` (`variant_id`),
  CONSTRAINT `return_items_order_item_id_foreign` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `return_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `return_items_return_id_foreign` FOREIGN KEY (`return_id`) REFERENCES `returns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `return_items_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `return_items`
--

LOCK TABLES `return_items` WRITE;
/*!40000 ALTER TABLE `return_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `return_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `returns`
--

DROP TABLE IF EXISTS `returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rma_number` varchar(255) NOT NULL,
  `order_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `status` enum('requested','under_review','approved','rejected','pickup_scheduled','in_transit','received','inspected','refund_processing','refunded','exchange_processing','completed') NOT NULL DEFAULT 'requested',
  `rejection_reason` text DEFAULT NULL,
  `resolution` enum('refund','exchange') NOT NULL DEFAULT 'refund',
  `exchange_details` text DEFAULT NULL,
  `refund_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tracking_number` varchar(255) DEFAULT NULL,
  `label_url` varchar(255) DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `inspected_at` timestamp NULL DEFAULT NULL,
  `inspection_passed` tinyint(1) DEFAULT NULL,
  `restocked` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `returns_rma_number_unique` (`rma_number`),
  KEY `returns_user_id_status_index` (`user_id`,`status`),
  KEY `returns_order_id_status_index` (`order_id`,`status`),
  KEY `returns_status_index` (`status`),
  CONSTRAINT `returns_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `returns_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `returns`
--

LOCK TABLES `returns` WRITE;
/*!40000 ALTER TABLE `returns` DISABLE KEYS */;
INSERT INTO `returns` VALUES (1,'RMA-90412',4,2,'approved',NULL,'exchange','Exchange Size L for Size M in Black',39.99,'RET-UPS-884102','/returns/label-sample.pdf',NULL,NULL,NULL,0,'2026-11-15 07:48:46','2026-11-17 07:48:46');
/*!40000 ALTER TABLE `returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_user`
--

DROP TABLE IF EXISTS `role_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_user` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_user_user_id_role_id_unique` (`user_id`,`role_id`),
  KEY `role_user_role_id_foreign` (`role_id`),
  CONSTRAINT `role_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_user`
--

LOCK TABLES `role_user` WRITE;
/*!40000 ALTER TABLE `role_user` DISABLE KEYS */;
INSERT INTO `role_user` VALUES (1,1,1,NULL,NULL),(2,2,8,NULL,NULL),(5,4,8,NULL,NULL),(6,5,8,NULL,NULL),(7,12,8,NULL,NULL),(8,13,8,NULL,NULL),(9,14,8,NULL,NULL);
/*!40000 ALTER TABLE `role_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Super Admin','super_admin','Full unrestricted system access','2026-11-14 12:28:19','2026-11-14 12:28:19'),(2,'Admin','admin','Store administrator with management privileges','2026-11-14 12:28:19','2026-11-14 12:28:19'),(3,'Store Manager','store_manager','Manages products, inventory, orders, returns, and customers','2026-11-14 12:28:19','2026-11-14 12:28:19'),(4,'Product Manager','product_manager','Manages catalog, categories, and product listings','2026-11-14 12:28:19','2026-11-14 12:28:19'),(5,'Order Manager','order_manager','Processes customer orders, fulfillment, and shipping','2026-11-14 12:28:19','2026-11-14 12:28:19'),(6,'Customer Support','customer_support','Assists customers, reviews inquiries and return requests','2026-11-14 12:28:19','2026-11-14 12:28:19'),(7,'Inventory Manager','inventory_manager','Tracks stock, logs adjustments and incoming supplies','2026-11-14 12:28:19','2026-11-14 12:28:19'),(8,'Customer','customer','Registered fashion shopper','2026-11-14 12:28:19','2026-11-14 12:28:19');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('6I3ztISjgju6JhVFXS7192gwZa0mjKxAVPK2v8lj',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo0OntzOjY6Il90b2tlbiI7czo0MDoic2gyM0hQWVNKbjc2VTdpSGN6Z3oyNWZaYm5iZW1lbldHN1loYTQyRyI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czoyNzoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2FkbWluIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbiI7czo1OiJyb3V0ZSI7czoxNToiYWRtaW4uZGFzaGJvYXJkIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1794678237),('9BBEw9VZskn8xiuDl8I5B53SvWMrWhjIJovi195p',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YToyOntzOjY6Il90b2tlbiI7czo0MDoidHdBdHdPaURsajNQQ2hNZGZPRmlWYXRQbFJJdjNuS3FoQjFDNTFhRyI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1794678265),('9lBmrniUF3V4wrcPktehif7zwjGNSr2qd4bE5bYj',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YToyOntzOjY6Il90b2tlbiI7czo0MDoiQjZsMlJpVTNROUdOMjFnQ3oxVFpxbkNvTE13blpUNGtGUXhvMTlLdCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1794678245),('JSm9lP3wXvUlATcehHm2EwFAZd6d9DeCdTSyJZ76',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YToyOntzOjY6Il90b2tlbiI7czo0MDoiTDRaZjZmZlp1aFRwSmRwa3A4d1ppdzVaMzRZRm9mQ1ZlZXk3ZUhMOSI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1794678260),('jV1FLzJe7IWM3UtSxv047m7maISSnWplws18pc0w',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiUVo3SHNabVlSa2VhQzlTVFRvMUtabUpvZFp6aWIxR1JzdjZhVHBpYiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzM6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9sb2dpbiI7czo1OiJyb3V0ZSI7czoxMToiYWRtaW4ubG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1794678275),('lUsg5whLTI5TbJLblonF3Mi6LHbLVGk8A8XDbYHS',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YToyOntzOjY6Il90b2tlbiI7czo0MDoiWEJRTFl4c1NXNVh0UjA4clJRcFpaNG9aZzV5cEFqTXE2RWRWZzVZUyI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1794678279),('pjBkMHl7FsOmsfbDNieJFaV7P0RLRFNtnqwhCgJk',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiT2tHUEFPNjF4dVoxdFkydDNKcUJybjBtdTRHRHlTeVBXZFEwR1haVSI7czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czoyNzoiaHR0cDovLzEyNy4wLjAuMTo4MDAwL2FkbWluIjt9czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbiI7czo1OiJyb3V0ZSI7czoxNToiYWRtaW4uZGFzaGJvYXJkIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1794678275),('XItaPG0nCAyQluSZkZIuO6nqcZBzscZvrYh9PnkK',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YToyOntzOjY6Il90b2tlbiI7czo0MDoiOHhOYmhRVUxoaXRhQ2xvQnZRUE9jeUlMS3VwUFZibTBOTER0ZW02QyI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1794678249),('YRabsIVqxYEhBlRcuNrt8JNp0P7XsXrZpXgszd01',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiSnpuTFBMZlJHVk0wOWZUODNrWU9nSnV2R2dtQ1A2RWk3eWdxajhUcCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzM6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hZG1pbi9sb2dpbiI7czo1OiJyb3V0ZSI7czoxMToiYWRtaW4ubG9naW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1794678238);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `value` longtext DEFAULT NULL,
  `group` varchar(255) NOT NULL DEFAULT 'general',
  `type` varchar(255) NOT NULL DEFAULT 'string',
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`),
  KEY `settings_group_index` (`group`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'store_name','WearDay','general','string','The brand name of the online store','2026-11-14 12:28:20','2026-11-14 12:28:20'),(2,'store_tagline','Modern Wardrobe Essentials for Men & Women','general','string','Store tagline','2026-11-14 12:28:20','2026-11-14 12:28:20'),(3,'store_email','support@wearday.com','general','string','Primary customer support email','2026-11-14 12:28:20','2026-11-14 12:28:20'),(4,'store_phone','+1 (555) 019-2834','general','string','Contact phone number','2026-11-14 12:28:20','2026-11-14 12:28:20'),(5,'store_address','742 Evergreen Terrace, Brooklyn, NY 11201, United States','general','string','Physical store and warehouse headquarters','2026-11-14 12:28:20','2026-11-14 12:28:20'),(6,'maintenance_mode','0','general','boolean','Enable maintenance mode for customers','2026-11-14 12:28:20','2026-11-14 12:28:20'),(7,'currency','USD','localization','string','Default base store currency','2026-11-14 12:28:20','2026-11-14 12:28:20'),(8,'currency_symbol','$','localization','string','Currency display symbol','2026-11-14 12:28:20','2026-11-14 12:28:20'),(9,'timezone','America/New_York','localization','string','Store operational timezone','2026-11-14 12:28:20','2026-11-14 12:28:20'),(10,'tax_rate_percentage','8.00','financial','float','Standard sales tax percentage rate','2026-11-14 12:28:20','2026-11-14 12:28:20'),(11,'free_shipping_threshold','50.00','shipping','float','Minimum order cart value to unlock free ground shipping','2026-11-14 12:28:20','2026-11-14 12:28:20'),(12,'flat_shipping_rate','10.00','shipping','float','Default flat rate shipping fee when threshold is unmet','2026-11-14 12:28:20','2026-11-14 12:28:20'),(13,'return_window_days','30','returns','integer','Number of days from delivery date within which returns are accepted','2026-11-14 12:28:20','2026-11-14 12:28:20'),(14,'restock_damaged_items','0','returns','boolean','Whether damaged returned items can be automatically restocked (strictly false by policy)','2026-11-14 12:28:20','2026-11-14 12:28:20'),(15,'social_instagram','https://instagram.com/wearday','social','string','Instagram URL','2026-11-14 12:28:20','2026-11-14 12:28:20'),(16,'social_twitter','https://twitter.com/wearday','social','string','X/Twitter URL','2026-11-14 12:28:20','2026-11-14 12:28:20'),(17,'test_payment_mode_enabled','0','financial','boolean','Whether sandbox test payment gateway is enabled','2026-11-17 12:03:13','2026-11-17 12:03:30');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shipment_events`
--

DROP TABLE IF EXISTS `shipment_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shipment_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `shipment_id` bigint(20) unsigned NOT NULL,
  `status` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `shipment_events_shipment_id_occurred_at_index` (`shipment_id`,`occurred_at`),
  CONSTRAINT `shipment_events_shipment_id_foreign` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shipment_events`
--

LOCK TABLES `shipment_events` WRITE;
/*!40000 ALTER TABLE `shipment_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `shipment_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shipments`
--

DROP TABLE IF EXISTS `shipments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shipments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `carrier` varchar(255) NOT NULL,
  `tracking_number` varchar(255) NOT NULL,
  `status` enum('pending','picked_up','in_transit','out_for_delivery','delivered','failed') NOT NULL DEFAULT 'pending',
  `label_url` varchar(255) DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `shipments_order_id_foreign` (`order_id`),
  KEY `shipments_tracking_number_index` (`tracking_number`),
  KEY `shipments_status_index` (`status`),
  CONSTRAINT `shipments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shipments`
--

LOCK TABLES `shipments` WRITE;
/*!40000 ALTER TABLE `shipments` DISABLE KEYS */;
/*!40000 ALTER TABLE `shipments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shipping_methods`
--

DROP TABLE IF EXISTS `shipping_methods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shipping_methods` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `zone_id` bigint(20) unsigned DEFAULT NULL,
  `code` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_order_free` decimal(10,2) DEFAULT NULL,
  `estimated_days_min` int(11) NOT NULL DEFAULT 3,
  `estimated_days_max` int(11) NOT NULL DEFAULT 5,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shipping_methods_code_unique` (`code`),
  KEY `shipping_methods_zone_id_foreign` (`zone_id`),
  KEY `shipping_methods_is_active_index` (`is_active`),
  CONSTRAINT `shipping_methods_zone_id_foreign` FOREIGN KEY (`zone_id`) REFERENCES `shipping_zones` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shipping_methods`
--

LOCK TABLES `shipping_methods` WRITE;
/*!40000 ALTER TABLE `shipping_methods` DISABLE KEYS */;
INSERT INTO `shipping_methods` VALUES (1,1,'standard','Standard Ground Shipping','Reliable door-to-door delivery within 3-5 business days. Free on orders $50+.',10.00,50.00,3,5,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(2,1,'express','FedEx Express Courier','Fast expedited 2-day delivery with real-time GPS tracking.',25.00,NULL,1,2,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(3,1,'overnight','Next-Day Priority Air','Guaranteed overnight delivery by 10:30 AM next business morning.',40.00,NULL,1,1,1,'2026-11-14 12:28:20','2026-11-14 12:28:20');
/*!40000 ALTER TABLE `shipping_methods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shipping_zones`
--

DROP TABLE IF EXISTS `shipping_zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shipping_zones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `countries` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`countries`)),
  `states` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`states`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shipping_zones`
--

LOCK TABLES `shipping_zones` WRITE;
/*!40000 ALTER TABLE `shipping_zones` DISABLE KEYS */;
INSERT INTO `shipping_zones` VALUES (1,'Domestic (US)','[\"US\",\"USA\",\"United States\"]',NULL,1,'2026-11-14 12:28:20','2026-11-14 12:28:20');
/*!40000 ALTER TABLE `shipping_zones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_reservations`
--

DROP TABLE IF EXISTS `stock_reservations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_reservations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `session_or_user_id` varchar(255) NOT NULL,
  `order_id` bigint(20) unsigned DEFAULT NULL,
  `variant_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL,
  `status` enum('reserved','committed','released') NOT NULL DEFAULT 'reserved',
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_reservations_variant_id_foreign` (`variant_id`),
  KEY `stock_reservations_session_or_user_id_index` (`session_or_user_id`),
  KEY `stock_reservations_status_index` (`status`),
  KEY `stock_reservations_expires_at_index` (`expires_at`),
  KEY `stock_reservations_order_id_foreign` (`order_id`),
  CONSTRAINT `stock_reservations_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_reservations_variant_id_foreign` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_reservations`
--

LOCK TABLES `stock_reservations` WRITE;
/*!40000 ALTER TABLE `stock_reservations` DISABLE KEYS */;
INSERT INTO `stock_reservations` VALUES (1,'4',NULL,1,1,'committed','2026-11-17 13:39:07','2026-11-17 08:39:07','2026-11-17 08:39:07'),(2,'5',NULL,1,1,'committed','2026-11-17 13:39:30','2026-11-17 08:39:30','2026-11-17 08:39:30'),(17,'1',15,1,1,'released','2026-11-17 17:18:10','2026-11-17 12:18:10','2026-11-17 12:18:10'),(36,'12',32,1,1,'reserved','2026-11-19 11:11:29','2026-11-19 10:11:29','2026-11-19 10:11:29'),(37,'13',33,3,1,'reserved','2026-11-19 11:20:48','2026-11-19 10:20:48','2026-11-19 10:20:48'),(38,'2',34,4,1,'reserved','2026-11-19 12:02:33','2026-11-19 11:02:33','2026-11-19 11:02:33'),(39,'2',35,3,1,'reserved','2026-11-19 12:32:48','2026-11-19 11:32:48','2026-11-19 11:32:48'),(40,'14',36,42,2,'reserved','2026-11-19 12:50:29','2026-11-19 11:50:29','2026-11-19 11:50:29');
/*!40000 ALTER TABLE `stock_reservations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tags`
--

DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tags_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tags`
--

LOCK TABLES `tags` WRITE;
/*!40000 ALTER TABLE `tags` DISABLE KEYS */;
INSERT INTO `tags` VALUES (1,'Organic Cotton','organic-cotton','2026-11-17 09:11:10','2026-11-17 09:11:10'),(2,'Sustainable','sustainable','2026-11-17 09:11:10','2026-11-17 09:11:10'),(3,'Water-Resistant','water-resistant','2026-11-17 09:11:10','2026-11-17 09:11:10'),(4,'Merino Wool','merino-wool','2026-11-17 09:11:10','2026-11-17 09:11:10'),(5,'Minimalist','minimalist','2026-11-17 09:11:10','2026-11-17 09:11:10'),(6,'Everyday Essential','everyday-essential','2026-11-17 09:11:10','2026-11-17 09:11:10'),(7,'Relaxed Fit','relaxed-fit','2026-11-17 09:11:10','2026-11-17 09:11:10'),(8,'Heavyweight','heavyweight','2026-11-17 09:11:10','2026-11-17 09:11:10'),(9,'Tailored','tailored','2026-11-17 09:11:10','2026-11-17 09:11:10'),(10,'Breathable Flax','breathable-flax','2026-11-17 09:11:10','2026-11-17 09:11:10'),(11,'Cashmere Blend','cashmere-blend','2026-11-17 09:11:10','2026-11-17 09:11:10'),(12,'Japanese Denim','japanese-denim','2026-11-17 09:11:10','2026-11-17 09:11:10'),(13,'All-Season','all-season','2026-11-17 09:11:10','2026-11-17 09:11:10'),(14,'Wrinkle-Free','wrinkle-free','2026-11-17 09:11:10','2026-11-17 09:11:10'),(15,'GOTS Certified','gots-certified','2026-11-17 09:11:10','2026-11-17 09:11:10'),(16,'Limited Edition','limited-edition','2026-11-17 09:11:10','2026-11-17 09:11:10');
/*!40000 ALTER TABLE `tags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `trust_badges`
--

DROP TABLE IF EXISTS `trust_badges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trust_badges` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `trust_badges_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trust_badges`
--

LOCK TABLES `trust_badges` WRITE;
/*!40000 ALTER TABLE `trust_badges` DISABLE KEYS */;
INSERT INTO `trust_badges` VALUES (1,'Complimentary Delivery','Free standard ground shipping on all orders over $50 across the country.','Truck',1,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(2,'30-Day Effortless Returns','Try at home with complete peace of mind. Easy returns and instant exchanges.','RotateCcw',2,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(3,'Ethical Craftsmanship','100% GOTS certified organic fibers and transparent, fair wage atelier partners.','ShieldCheck',3,1,'2026-11-14 12:28:20','2026-11-14 12:28:20'),(4,'Secure Checkout','Bank-grade 256-bit SSL encryption and tokenized payment security.','Lock',4,1,'2026-11-14 12:28:20','2026-11-14 12:28:20');
/*!40000 ALTER TABLE `trust_badges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('active','inactive','pending_activation','suspended') NOT NULL DEFAULT 'active',
  `activation_token` varchar(255) DEFAULT NULL,
  `deletion_requested_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_email_status_index` (`email`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Super Administrator','admin@wearday.com','+1 (555) 100-2000',NULL,'2026-11-14 12:28:19','$2y$12$1/xDuF0U768GWpY8.I3KN.Mi6eJ8b4HQ2Kp32BnLcBPDXWowChtJK','active',NULL,NULL,'qxAVE4BJUclgodxJiDks8ZG17xw9gI31J2UQXjoMhZOq4MFzon1Y4u3HzAkH','2026-11-14 12:28:19','2026-11-14 12:28:19',NULL),(2,'Alex Morgan','alex.morgan@example.com','+1 (555) 019-2834','https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80','2026-11-14 12:28:19','$2y$12$TcDgQmgEgIreY0YU/ygvSOGK8C0RDm3a4hBI6/ny0U7mCGyArRjPq','active',NULL,NULL,NULL,'2026-11-14 12:28:19','2026-11-14 12:28:19',NULL),(4,'Ada Lovelace','ada.lovelace.1794922746429@example.com','+15552345678',NULL,NULL,'$2y$12$S/B1/3VeT0GtUw3uzOVEF.vAvgKqvvPPHIin8kA0udSgMDPQKTasy','active','FwXCqx2HukXQNdF2GM0GxFEyrU86ffl4qGSF3WK1QpbqHgwPCMlYIrKCNPyBy0EV',NULL,NULL,'2026-11-17 08:39:07','2026-11-17 08:39:07',NULL),(5,'Ada Lovelace','ada.lovelace.1794922769961@example.com','+15552345678',NULL,NULL,'$2y$12$VnRDsTTj1AXLItTp8C7Z1OA/MVcRxDWht0W810N9Cw6ghoHjTDXGG','active','btJaTbB5eqmByASXFZD4X0KQ8PbG42HVCJRF9oEDHKNcS3Km4WsyXCaBrfyVREQ1',NULL,NULL,'2026-11-17 08:39:30','2026-11-17 08:39:30',NULL),(6,'Sophia Montgomery','sophia.m@example.com',NULL,NULL,'2026-11-17 09:11:35','$2y$12$/QB.GfRWuS5pAAHc/aQlQOLSnmtkTT1CuRY4eduNMajhrqaNUg16.','active',NULL,NULL,NULL,'2026-11-17 09:11:35','2026-11-17 09:11:35',NULL),(7,'Alexander Vance','alexander.v@example.com',NULL,NULL,'2026-11-17 09:11:35','$2y$12$80nFwCNZUnACJki0Ov/zkuvkeK2VZof6miyK3PPXv7ZhWyBuiqtw.','active',NULL,NULL,NULL,'2026-11-17 09:11:35','2026-11-17 09:11:35',NULL),(8,'Elena Rostova','elena.r@example.com',NULL,NULL,'2026-11-17 09:11:36','$2y$12$2RASrhbtc7uPjHI7Dn8EduuETlAsZFvQ9DuQXC/YpzUWBvPDNQiWS','active',NULL,NULL,NULL,'2026-11-17 09:11:36','2026-11-17 09:11:36',NULL),(9,'Marcus Chen','marcus.c@example.com',NULL,NULL,'2026-11-17 09:11:36','$2y$12$NGw9c.jiGcXDhaWqnOl6nuCUhSlh9kCIVsd8MtgTLznR1n5QsCcn6','active',NULL,NULL,NULL,'2026-11-17 09:11:36','2026-11-17 09:11:36',NULL),(10,'Claire Beauchamp','claire.b@example.com',NULL,NULL,'2026-11-17 09:11:36','$2y$12$.FhApxhxgcBUkdz10/2cZO5IHHNMdDOpXKq8ypwtKF/Z2HyoIl3E2','active',NULL,NULL,NULL,'2026-11-17 09:11:36','2026-11-17 09:11:36',NULL),(11,'David Sterling','david.s@example.com',NULL,NULL,'2026-11-17 09:11:37','$2y$12$QHCfFt8CkWNQrQaidtMavufTTbfPAoOch35IwIMSAmYduC.TuYLxK','active',NULL,NULL,NULL,'2026-11-17 09:11:37','2026-11-17 09:11:37',NULL),(12,'Jane Doe','jane.doe.test999@example.com',NULL,NULL,NULL,'$2y$12$W/rxVIiLIyrOXsfoPJivmOoiNGxFiaY4/fKZO..GtZaf3nZ.rxxPe','active','gNI8RuFBO83q3rnTQvmKnDHP9Zfu9o4g3tx0EwIGtvEsu6qKoIYJkb1rUyvvtBlA',NULL,NULL,'2026-11-19 10:11:29','2026-11-19 10:11:29',NULL),(13,'Jane Doe','testguest9988@example.com','555-1234',NULL,NULL,'$2y$12$BTRavx6YKvAd/b2WtfLEyOvf2ayqJSaCmPAUy.InC2m4m1L.QQ9Ae','active','UX4Zxjs9lE2lpDmFcuJse45lLZSlR9VyqKGcJvbw3rbrbUbk2GxrsIR0PIZiTUUA',NULL,NULL,'2026-11-19 10:20:48','2026-11-19 10:20:48',NULL),(14,'Hammad Hassan','weblinxwork@gmail.com','+92123456789',NULL,NULL,'$2y$12$6fIquXgA9th0AGil/X.12OZ9MzDJiJUprA8tS/uxsija0ZYMsfqBy','active','4z45v3kDcVHC7B2pGczpf26YIGReR5uCswWq4W7FTfD7ARaAgdpeC3TADlsZzZBZ',NULL,NULL,'2026-11-19 11:50:29','2026-11-19 11:50:29',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wishlist_items`
--

DROP TABLE IF EXISTS `wishlist_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wishlist_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `wishlist_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wishlist_items_wishlist_id_product_id_unique` (`wishlist_id`,`product_id`),
  KEY `wishlist_items_product_id_foreign` (`product_id`),
  CONSTRAINT `wishlist_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wishlist_items_wishlist_id_foreign` FOREIGN KEY (`wishlist_id`) REFERENCES `wishlists` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wishlist_items`
--

LOCK TABLES `wishlist_items` WRITE;
/*!40000 ALTER TABLE `wishlist_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `wishlist_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wishlists`
--

DROP TABLE IF EXISTS `wishlists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wishlists` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wishlists_user_id_unique` (`user_id`),
  CONSTRAINT `wishlists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wishlists`
--

LOCK TABLES `wishlists` WRITE;
/*!40000 ALTER TABLE `wishlists` DISABLE KEYS */;
/*!40000 ALTER TABLE `wishlists` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-23 17:14:42
