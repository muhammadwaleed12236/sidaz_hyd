-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: binsult1_sidaz_hyd_upd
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
-- Current Database: `binsult1_sidaz_hyd_upd`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `binsult1_sidaz_hyd_upd` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `binsult1_sidaz_hyd_upd`;

--
-- Table structure for table `account_heads`
--

DROP TABLE IF EXISTS `account_heads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `account_heads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) DEFAULT NULL,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('Asset','Liability','Equity','Revenue','Expense') DEFAULT NULL,
  `level` tinyint(4) NOT NULL DEFAULT 1 COMMENT '1=Group, 2=Control, 3=Detail',
  `opening_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `account_heads_parent_id_foreign` (`parent_id`),
  CONSTRAINT `account_heads_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `account_heads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `account_heads`
--

LOCK TABLES `account_heads` WRITE;
/*!40000 ALTER TABLE `account_heads` DISABLE KEYS */;
/*!40000 ALTER TABLE `account_heads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `account_histories`
--

DROP TABLE IF EXISTS `account_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `account_histories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_id` bigint(20) unsigned NOT NULL,
  `old_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `new_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `user_name` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `account_histories_account_id_foreign` (`account_id`),
  CONSTRAINT `account_histories_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `account_histories`
--

LOCK TABLES `account_histories` WRITE;
/*!40000 ALTER TABLE `account_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `account_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `accounts`
--

DROP TABLE IF EXISTS `accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `head_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `account_code` varchar(255) DEFAULT NULL,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `current_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `type` varchar(255) NOT NULL DEFAULT 'Debit',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `accounts_head_id_foreign` (`head_id`),
  CONSTRAINT `accounts_head_id_foreign` FOREIGN KEY (`head_id`) REFERENCES `account_heads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts`
--

LOCK TABLES `accounts` WRITE;
/*!40000 ALTER TABLE `accounts` DISABLE KEYS */;
INSERT INTO `accounts` VALUES (1,NULL,'Accounts Payable','AP',0.00,-7500003750.00,'Credit',1,1,'2026-12-08 16:00:03','2026-12-08 17:05:11'),(2,NULL,'Purchase Expense','PURCHASE',0.00,7500003750.00,'Debit',1,1,'2026-12-08 17:03:35','2026-12-08 17:05:11'),(3,NULL,'Accounts Receivable','AR',0.00,0.00,'Debit',1,1,'2026-12-08 17:03:35','2026-12-08 17:03:35');
/*!40000 ALTER TABLE `accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `biometric_devices`
--

DROP TABLE IF EXISTS `biometric_devices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `biometric_devices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `ip_address` varchar(255) NOT NULL,
  `port` int(11) NOT NULL DEFAULT 4370,
  `username` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `model` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_sync_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `biometric_devices_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `biometric_devices`
--

LOCK TABLES `biometric_devices` WRITE;
/*!40000 ALTER TABLE `biometric_devices` DISABLE KEYS */;
/*!40000 ALTER TABLE `biometric_devices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `branches`
--

DROP TABLE IF EXISTS `branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `number` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branches_user_id_unique` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `branches`
--

LOCK TABLES `branches` WRITE;
/*!40000 ALTER TABLE `branches` DISABLE KEYS */;
/*!40000 ALTER TABLE `branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `brands`
--

DROP TABLE IF EXISTS `brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `brands` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `brands`
--

LOCK TABLES `brands` WRITE;
/*!40000 ALTER TABLE `brands` DISABLE KEYS */;
INSERT INTO `brands` VALUES (1,'Samsung','2026-12-08 15:54:35','2026-12-08 15:54:35');
/*!40000 ALTER TABLE `brands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Electronics','2026-12-08 15:54:35','2026-12-08 15:54:35'),(2,'machine','2026-12-08 15:54:35','2026-12-08 15:54:35'),(3,'Tools','2026-12-08 15:54:35','2026-12-08 15:54:35'),(4,'Plumbing','2026-12-08 15:54:35','2026-12-08 15:54:35'),(5,'Hardware','2026-12-08 15:54:35','2026-12-08 15:54:35'),(6,'Electrical','2026-12-08 15:54:35','2026-12-08 15:54:35'),(7,'Automotive','2026-12-08 15:54:35','2026-12-08 15:54:35');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_ledgers`
--

DROP TABLE IF EXISTS `customer_ledgers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_ledgers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `admin_or_user_id` bigint(20) unsigned NOT NULL,
  `previous_balance` decimal(12,2) NOT NULL,
  `closing_balance` decimal(12,2) NOT NULL,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_ledgers_customer_id_foreign` (`customer_id`),
  CONSTRAINT `customer_ledgers_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_ledgers`
--

LOCK TABLES `customer_ledgers` WRITE;
/*!40000 ALTER TABLE `customer_ledgers` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_ledgers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_payments`
--

DROP TABLE IF EXISTS `customer_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `admin_or_user_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_payments_customer_id_foreign` (`customer_id`),
  CONSTRAINT `customer_payments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_payments`
--

LOCK TABLES `customer_payments` WRITE;
/*!40000 ALTER TABLE `customer_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) DEFAULT NULL,
  `is_synced` tinyint(4) NOT NULL DEFAULT 0,
  `customer_id` varchar(255) NOT NULL,
  `customer_name` varchar(255) DEFAULT NULL,
  `customer_name_ur` varchar(255) DEFAULT NULL,
  `cnic` varchar(255) DEFAULT NULL,
  `filer_type` varchar(255) DEFAULT NULL,
  `zone` varchar(255) DEFAULT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `email_address` varchar(255) DEFAULT NULL,
  `contact_person_2` varchar(255) DEFAULT NULL,
  `mobile_2` varchar(255) DEFAULT NULL,
  `email_address_2` varchar(255) DEFAULT NULL,
  `customer_type` varchar(255) DEFAULT NULL,
  `sales_officer_id` bigint(20) unsigned DEFAULT NULL,
  `opening_balance` decimal(15,2) NOT NULL,
  `previous_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance_range` decimal(12,2) NOT NULL DEFAULT 0.00,
  `address` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `payment_reminder_date` date DEFAULT NULL,
  `reminder_day` varchar(255) DEFAULT NULL,
  `reminder_snoozed_at` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_customer_id_unique` (`customer_id`),
  UNIQUE KEY `customers_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `day_closings`
--

DROP TABLE IF EXISTS `day_closings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `day_closings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `inflow_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `outflow_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `expected_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `actual_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `difference` decimal(15,2) NOT NULL DEFAULT 0.00,
  `opened_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'open',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `day_closings`
--

LOCK TABLES `day_closings` WRITE;
/*!40000 ALTER TABLE `day_closings` DISABLE KEYS */;
/*!40000 ALTER TABLE `day_closings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `drawer_transactions`
--

DROP TABLE IF EXISTS `drawer_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `drawer_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `day_closing_id` bigint(20) unsigned NOT NULL,
  `type` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'settled',
  `returned_in_closing_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `drawer_transactions_day_closing_id_foreign` (`day_closing_id`),
  KEY `drawer_transactions_returned_in_closing_id_foreign` (`returned_in_closing_id`),
  CONSTRAINT `drawer_transactions_day_closing_id_foreign` FOREIGN KEY (`day_closing_id`) REFERENCES `day_closings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `drawer_transactions_returned_in_closing_id_foreign` FOREIGN KEY (`returned_in_closing_id`) REFERENCES `day_closings` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `drawer_transactions`
--

LOCK TABLES `drawer_transactions` WRITE;
/*!40000 ALTER TABLE `drawer_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `drawer_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dummy_invoice_items`
--

DROP TABLE IF EXISTS `dummy_invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dummy_invoice_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `dummy_invoice_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `product_name` varchar(255) NOT NULL,
  `pack` varchar(255) DEFAULT NULL,
  `batch_no` varchar(255) DEFAULT NULL,
  `mfg_date` varchar(255) DEFAULT NULL,
  `exp_date` varchar(255) DEFAULT NULL,
  `qty` decimal(15,2) NOT NULL DEFAULT 0.00,
  `mrp` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tp` decimal(15,2) NOT NULL DEFAULT 0.00,
  `dp` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dummy_invoice_items_dummy_invoice_id_foreign` (`dummy_invoice_id`),
  KEY `dummy_invoice_items_product_id_foreign` (`product_id`),
  CONSTRAINT `dummy_invoice_items_dummy_invoice_id_foreign` FOREIGN KEY (`dummy_invoice_id`) REFERENCES `dummy_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dummy_invoice_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dummy_invoice_items`
--

LOCK TABLES `dummy_invoice_items` WRITE;
/*!40000 ALTER TABLE `dummy_invoice_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `dummy_invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dummy_invoices`
--

DROP TABLE IF EXISTS `dummy_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dummy_invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(255) NOT NULL,
  `invoice_date` date NOT NULL,
  `order_date` date DEFAULT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_address` text DEFAULT NULL,
  `gate_pass_no` varchar(255) DEFAULT NULL,
  `licence_no` varchar(255) DEFAULT NULL,
  `licence_expiry` varchar(255) DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `warranty_text` text DEFAULT NULL,
  `signatory_name` varchar(255) NOT NULL DEFAULT 'SEEMA KHAN',
  `signatory_title` varchar(255) NOT NULL DEFAULT 'Production Incharge',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dummy_invoices_invoice_no_unique` (`invoice_no`),
  KEY `dummy_invoices_created_by_foreign` (`created_by`),
  CONSTRAINT `dummy_invoices_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dummy_invoices`
--

LOCK TABLES `dummy_invoices` WRITE;
/*!40000 ALTER TABLE `dummy_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `dummy_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_salary_structures`
--

DROP TABLE IF EXISTS `employee_salary_structures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_salary_structures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `salary_structure_id` bigint(20) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_custom` tinyint(1) NOT NULL DEFAULT 0,
  `assigned_by` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `employee_salary_structures_assigned_by_foreign` (`assigned_by`),
  KEY `employee_salary_structures_employee_id_is_active_index` (`employee_id`,`is_active`),
  KEY `employee_salary_structures_salary_structure_id_is_active_index` (`salary_structure_id`,`is_active`),
  KEY `employee_salary_structures_updated_by_foreign` (`updated_by`),
  CONSTRAINT `employee_salary_structures_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`),
  CONSTRAINT `employee_salary_structures_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `employee_salary_structures_salary_structure_id_foreign` FOREIGN KEY (`salary_structure_id`) REFERENCES `hr_salary_structures` (`id`) ON DELETE CASCADE,
  CONSTRAINT `employee_salary_structures_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_salary_structures`
--

LOCK TABLES `employee_salary_structures` WRITE;
/*!40000 ALTER TABLE `employee_salary_structures` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_salary_structures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_categories`
--

DROP TABLE IF EXISTS `expense_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expense_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_categories`
--

LOCK TABLES `expense_categories` WRITE;
/*!40000 ALTER TABLE `expense_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `expense_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_vouchers`
--

DROP TABLE IF EXISTS `expense_vouchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expense_vouchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `evid` varchar(255) DEFAULT NULL,
  `entry_date` date DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `party_id` varchar(255) DEFAULT NULL,
  `tel` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `reference_no` text DEFAULT NULL,
  `narration_id` text DEFAULT NULL,
  `row_account_head` text DEFAULT NULL,
  `row_account_id` text DEFAULT NULL,
  `amount` text DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_vouchers`
--

LOCK TABLES `expense_vouchers` WRITE;
/*!40000 ALTER TABLE `expense_vouchers` DISABLE KEYS */;
/*!40000 ALTER TABLE `expense_vouchers` ENABLE KEYS */;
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
-- Table structure for table `formulation_packaging_materials`
--

DROP TABLE IF EXISTS `formulation_packaging_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `formulation_packaging_materials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `formulation_id` bigint(20) unsigned NOT NULL,
  `packaging_material_id` bigint(20) unsigned NOT NULL,
  `quantity` decimal(12,4) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `formulation_packaging_materials_formulation_id_foreign` (`formulation_id`),
  KEY `formulation_packaging_materials_packaging_material_id_foreign` (`packaging_material_id`),
  CONSTRAINT `formulation_packaging_materials_formulation_id_foreign` FOREIGN KEY (`formulation_id`) REFERENCES `formulations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `formulation_packaging_materials_packaging_material_id_foreign` FOREIGN KEY (`packaging_material_id`) REFERENCES `packaging_materials` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `formulation_packaging_materials`
--

LOCK TABLES `formulation_packaging_materials` WRITE;
/*!40000 ALTER TABLE `formulation_packaging_materials` DISABLE KEYS */;
/*!40000 ALTER TABLE `formulation_packaging_materials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `formulation_raw_materials`
--

DROP TABLE IF EXISTS `formulation_raw_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `formulation_raw_materials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `formulation_id` bigint(20) unsigned NOT NULL,
  `raw_material_id` bigint(20) unsigned NOT NULL,
  `unit_id` bigint(20) unsigned DEFAULT NULL,
  `quantity` decimal(12,4) NOT NULL,
  `waste_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `formulation_raw_materials_formulation_id_foreign` (`formulation_id`),
  KEY `formulation_raw_materials_raw_material_id_foreign` (`raw_material_id`),
  KEY `formulation_raw_materials_unit_id_foreign` (`unit_id`),
  CONSTRAINT `formulation_raw_materials_formulation_id_foreign` FOREIGN KEY (`formulation_id`) REFERENCES `formulations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `formulation_raw_materials_raw_material_id_foreign` FOREIGN KEY (`raw_material_id`) REFERENCES `raw_materials` (`id`),
  CONSTRAINT `formulation_raw_materials_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `formulation_raw_materials`
--

LOCK TABLES `formulation_raw_materials` WRITE;
/*!40000 ALTER TABLE `formulation_raw_materials` DISABLE KEYS */;
/*!40000 ALTER TABLE `formulation_raw_materials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `formulations`
--

DROP TABLE IF EXISTS `formulations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `formulations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `formulation_code` varchar(255) NOT NULL,
  `doc_no` varchar(255) DEFAULT NULL,
  `batch_no` varchar(255) DEFAULT NULL,
  `qty_of_dropper` int(11) DEFAULT NULL,
  `weight_per_bottle` decimal(10,2) DEFAULT NULL,
  `bmr_no` varchar(255) DEFAULT NULL,
  `total_packs` int(11) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `mfg_date` date DEFAULT NULL,
  `exp_date` date DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `batch_size` decimal(10,2) NOT NULL,
  `batch_unit_id` bigint(20) unsigned DEFAULT NULL,
  `version` varchar(255) NOT NULL DEFAULT '1.0',
  `effective_date` date DEFAULT NULL,
  `status` enum('draft','active','inactive') NOT NULL DEFAULT 'draft',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `formulations_formulation_code_unique` (`formulation_code`),
  KEY `formulations_product_id_foreign` (`product_id`),
  KEY `formulations_batch_unit_id_foreign` (`batch_unit_id`),
  KEY `formulations_department_id_foreign` (`department_id`),
  CONSTRAINT `formulations_batch_unit_id_foreign` FOREIGN KEY (`batch_unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL,
  CONSTRAINT `formulations_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `hr_departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `formulations_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `formulations`
--

LOCK TABLES `formulations` WRITE;
/*!40000 ALTER TABLE `formulations` DISABLE KEYS */;
/*!40000 ALTER TABLE `formulations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_attendances`
--

DROP TABLE IF EXISTS `hr_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_attendances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL,
  `check_in_time` time DEFAULT NULL,
  `check_out_time` time DEFAULT NULL,
  `check_in_photo` varchar(255) DEFAULT NULL,
  `check_in_latitude` decimal(10,8) DEFAULT NULL,
  `check_in_longitude` decimal(11,8) DEFAULT NULL,
  `check_in_location` varchar(255) DEFAULT NULL,
  `check_out_photo` varchar(255) DEFAULT NULL,
  `check_out_latitude` decimal(10,8) DEFAULT NULL,
  `check_out_longitude` decimal(11,8) DEFAULT NULL,
  `check_out_location` varchar(255) DEFAULT NULL,
  `clock_in` time DEFAULT NULL,
  `clock_out` time DEFAULT NULL,
  `status` enum('present','absent','late','leave') NOT NULL DEFAULT 'present',
  `is_late` tinyint(1) NOT NULL DEFAULT 0,
  `late_minutes` int(11) NOT NULL DEFAULT 0,
  `is_early_in` tinyint(1) NOT NULL DEFAULT 0,
  `early_in_minutes` int(11) NOT NULL DEFAULT 0,
  `is_early_leave` tinyint(1) NOT NULL DEFAULT 0,
  `early_leave_minutes` int(11) NOT NULL DEFAULT 0,
  `total_hours` decimal(5,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `device_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_attendances_employee_id_foreign` (`employee_id`),
  CONSTRAINT `hr_attendances_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_attendances`
--

LOCK TABLES `hr_attendances` WRITE;
/*!40000 ALTER TABLE `hr_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_departments`
--

DROP TABLE IF EXISTS `hr_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_departments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_departments`
--

LOCK TABLES `hr_departments` WRITE;
/*!40000 ALTER TABLE `hr_departments` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_designations`
--

DROP TABLE IF EXISTS `hr_designations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_designations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `requires_location` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_designations_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_designations`
--

LOCK TABLES `hr_designations` WRITE;
/*!40000 ALTER TABLE `hr_designations` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_designations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_employee_documents`
--

DROP TABLE IF EXISTS `hr_employee_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_employee_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `type` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_employee_documents_employee_id_foreign` (`employee_id`),
  CONSTRAINT `hr_employee_documents_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_employee_documents`
--

LOCK TABLES `hr_employee_documents` WRITE;
/*!40000 ALTER TABLE `hr_employee_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_employee_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_employees`
--

DROP TABLE IF EXISTS `hr_employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `department_id` bigint(20) unsigned NOT NULL,
  `designation_id` bigint(20) unsigned NOT NULL,
  `shift_id` bigint(20) unsigned DEFAULT NULL,
  `custom_start_time` time DEFAULT NULL,
  `custom_end_time` time DEFAULT NULL,
  `face_encoding` text DEFAULT NULL,
  `face_photo` varchar(255) DEFAULT NULL,
  `biometric_device_id` bigint(20) unsigned DEFAULT NULL,
  `device_user_id` varchar(255) DEFAULT NULL,
  `fingerprint_enrolled_at` timestamp NULL DEFAULT NULL,
  `last_device_sync_at` timestamp NULL DEFAULT NULL,
  `punch_gap_minutes` int(10) unsigned DEFAULT NULL,
  `weekly_off_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Per-employee weekly off day override. Overrides shift weekly_off_days if set.' CHECK (json_valid(`weekly_off_days`)),
  `pending_deductions` decimal(10,2) NOT NULL DEFAULT 0.00,
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `is_docs_submitted` tinyint(1) NOT NULL DEFAULT 0,
  `date_of_birth` date DEFAULT NULL,
  `joining_date` date NOT NULL,
  `status` enum('active','non-active','terminated') DEFAULT 'active',
  `custom_salary` decimal(12,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_employees_email_unique` (`email`),
  KEY `hr_employees_user_id_foreign` (`user_id`),
  KEY `hr_employees_department_id_foreign` (`department_id`),
  KEY `hr_employees_designation_id_foreign` (`designation_id`),
  KEY `hr_employees_shift_id_foreign` (`shift_id`),
  KEY `hr_employees_biometric_device_id_foreign` (`biometric_device_id`),
  KEY `hr_employees_device_user_id_index` (`device_user_id`),
  CONSTRAINT `hr_employees_biometric_device_id_foreign` FOREIGN KEY (`biometric_device_id`) REFERENCES `biometric_devices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `hr_departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_employees_designation_id_foreign` FOREIGN KEY (`designation_id`) REFERENCES `hr_designations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_employees_shift_id_foreign` FOREIGN KEY (`shift_id`) REFERENCES `hr_shifts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_employees`
--

LOCK TABLES `hr_employees` WRITE;
/*!40000 ALTER TABLE `hr_employees` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_holidays`
--

DROP TABLE IF EXISTS `hr_holidays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_holidays` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `type` enum('public','company','optional') NOT NULL DEFAULT 'public',
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_holidays_date_unique` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_holidays`
--

LOCK TABLES `hr_holidays` WRITE;
/*!40000 ALTER TABLE `hr_holidays` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_holidays` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_leaves`
--

DROP TABLE IF EXISTS `hr_leaves`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_leaves` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `leave_type` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_leaves_employee_id_foreign` (`employee_id`),
  CONSTRAINT `hr_leaves_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_leaves`
--

LOCK TABLES `hr_leaves` WRITE;
/*!40000 ALTER TABLE `hr_leaves` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_leaves` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_loan_payments`
--

DROP TABLE IF EXISTS `hr_loan_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_loan_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `loan_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'salary_deduction',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_loan_payments_loan_id_foreign` (`loan_id`),
  CONSTRAINT `hr_loan_payments_loan_id_foreign` FOREIGN KEY (`loan_id`) REFERENCES `hr_loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_loan_payments`
--

LOCK TABLES `hr_loan_payments` WRITE;
/*!40000 ALTER TABLE `hr_loan_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_loan_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_loan_scheduled_deductions`
--

DROP TABLE IF EXISTS `hr_loan_scheduled_deductions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_loan_scheduled_deductions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `loan_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `deduction_month` varchar(255) NOT NULL,
  `status` enum('pending','deducted','skipped') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_loan_scheduled_deductions_loan_id_foreign` (`loan_id`),
  CONSTRAINT `hr_loan_scheduled_deductions_loan_id_foreign` FOREIGN KEY (`loan_id`) REFERENCES `hr_loans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_loan_scheduled_deductions`
--

LOCK TABLES `hr_loan_scheduled_deductions` WRITE;
/*!40000 ALTER TABLE `hr_loan_scheduled_deductions` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_loan_scheduled_deductions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_loans`
--

DROP TABLE IF EXISTS `hr_loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_loans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `installment_amount` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Monthly deductible amount, 0 for manual/large sum',
  `status` enum('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
  `reason` text DEFAULT NULL,
  `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_loans_employee_id_foreign` (`employee_id`),
  CONSTRAINT `hr_loans_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_loans`
--

LOCK TABLES `hr_loans` WRITE;
/*!40000 ALTER TABLE `hr_loans` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_loans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_payroll_details`
--

DROP TABLE IF EXISTS `hr_payroll_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_payroll_details` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payroll_id` bigint(20) unsigned NOT NULL,
  `type` enum('allowance','deduction') NOT NULL,
  `name` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_payroll_details_payroll_id_foreign` (`payroll_id`),
  CONSTRAINT `hr_payroll_details_payroll_id_foreign` FOREIGN KEY (`payroll_id`) REFERENCES `hr_payrolls` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_payroll_details`
--

LOCK TABLES `hr_payroll_details` WRITE;
/*!40000 ALTER TABLE `hr_payroll_details` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_payroll_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_payrolls`
--

DROP TABLE IF EXISTS `hr_payrolls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_payrolls` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint(20) unsigned NOT NULL,
  `payroll_type` enum('monthly','daily') NOT NULL DEFAULT 'monthly',
  `month` varchar(255) NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL,
  `gross_salary` decimal(10,2) NOT NULL DEFAULT 0.00,
  `allowances` decimal(10,2) NOT NULL DEFAULT 0.00,
  `attendance_deductions` decimal(10,2) NOT NULL DEFAULT 0.00,
  `manual_deductions` decimal(10,2) NOT NULL DEFAULT 0.00,
  `loan_deduction` decimal(12,2) NOT NULL DEFAULT 0.00,
  `manual_allowances` decimal(10,2) NOT NULL DEFAULT 0.00,
  `carried_forward_deduction` decimal(10,2) NOT NULL DEFAULT 0.00,
  `carried_forward_to_next` decimal(10,2) NOT NULL DEFAULT 0.00,
  `deductions` decimal(10,2) NOT NULL DEFAULT 0.00,
  `bonuses` decimal(10,2) NOT NULL DEFAULT 0.00,
  `net_salary` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `auto_generated` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('generated','reviewed','paid') NOT NULL DEFAULT 'generated',
  `payment_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `account_id` bigint(20) unsigned DEFAULT NULL,
  `payment_method` varchar(255) DEFAULT 'cash',
  `payment_reference` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_payrolls_employee_id_foreign` (`employee_id`),
  KEY `hr_payrolls_reviewed_by_foreign` (`reviewed_by`),
  KEY `hr_payrolls_account_id_foreign` (`account_id`),
  CONSTRAINT `hr_payrolls_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hr_payrolls_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_payrolls_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_payrolls`
--

LOCK TABLES `hr_payrolls` WRITE;
/*!40000 ALTER TABLE `hr_payrolls` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_payrolls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_policies`
--

DROP TABLE IF EXISTS `hr_policies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_policies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `applies_to` enum('all','specific') NOT NULL DEFAULT 'all',
  `employee_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`employee_ids`)),
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `overtime_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `overtime_min_minutes` int(11) NOT NULL DEFAULT 60,
  `overtime_rate_type` enum('hourly_formula','fixed') NOT NULL DEFAULT 'hourly_formula',
  `overtime_multiplier` decimal(5,2) NOT NULL DEFAULT 1.50,
  `overtime_fixed_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `late_grace_minutes` int(11) NOT NULL DEFAULT 15,
  `late_penalty_type` enum('3_lates_1_day','fixed_per_instance','none') NOT NULL DEFAULT '3_lates_1_day',
  `late_penalty_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `absence_deduction_type` enum('salary_divided_by_30','fixed') NOT NULL DEFAULT 'salary_divided_by_30',
  `absence_fixed_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `early_checkout_penalty_type` enum('none','fixed_per_instance','3_earlies_1_day') NOT NULL DEFAULT 'none',
  `early_checkout_penalty_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_hours_half_day` decimal(5,2) NOT NULL DEFAULT 4.00,
  `half_day_deduction_type` enum('half_day_salary','fixed','none') NOT NULL DEFAULT 'half_day_salary',
  `half_day_fixed_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_policies`
--

LOCK TABLES `hr_policies` WRITE;
/*!40000 ALTER TABLE `hr_policies` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_policies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_salary_structures`
--

DROP TABLE IF EXISTS `hr_salary_structures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_salary_structures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_structure_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `employee_id` bigint(20) unsigned DEFAULT NULL,
  `salary_type` enum('salary','commission','both') NOT NULL DEFAULT 'salary',
  `base_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `daily_wages` decimal(10,2) DEFAULT NULL,
  `use_daily_wages` tinyint(1) NOT NULL DEFAULT 0,
  `commission_percentage` decimal(5,2) DEFAULT NULL,
  `sales_target` decimal(12,2) DEFAULT NULL,
  `commission_tiers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`commission_tiers`)),
  `allowances` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`allowances`)),
  `deductions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`deductions`)),
  `attendance_deduction_policy` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`attendance_deduction_policy`)),
  `carry_forward_deductions` tinyint(1) NOT NULL DEFAULT 0,
  `leave_salary_per_day` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hr_salary_structures_employee_id_index` (`employee_id`),
  KEY `hr_salary_structures_parent_structure_id_foreign` (`parent_structure_id`),
  CONSTRAINT `hr_salary_structures_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `hr_employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hr_salary_structures_parent_structure_id_foreign` FOREIGN KEY (`parent_structure_id`) REFERENCES `hr_salary_structures` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_salary_structures`
--

LOCK TABLES `hr_salary_structures` WRITE;
/*!40000 ALTER TABLE `hr_salary_structures` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_salary_structures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_settings`
--

DROP TABLE IF EXISTS `hr_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'string',
  `group` varchar(255) NOT NULL DEFAULT 'general',
  `label` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hr_settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_settings`
--

LOCK TABLES `hr_settings` WRITE;
/*!40000 ALTER TABLE `hr_settings` DISABLE KEYS */;
INSERT INTO `hr_settings` VALUES (1,'attendance_punch_gap_minutes','20','integer','attendance','Punch Gap (Minutes)','Minimum minutes between punches to be considered as separate check-in/check-out. Punches within this gap will be ignored as duplicates.','2026-12-08 15:53:27','2026-12-08 15:53:27');
/*!40000 ALTER TABLE `hr_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_shifts`
--

DROP TABLE IF EXISTS `hr_shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hr_shifts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_start` time DEFAULT NULL,
  `break_end` time DEFAULT NULL,
  `grace_minutes` int(11) NOT NULL DEFAULT 15,
  `weekly_off_days` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Array of day numbers (0=Sun,1=Mon..6=Sat) that are weekly off for this shift' CHECK (json_valid(`weekly_off_days`)),
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_shifts`
--

LOCK TABLES `hr_shifts` WRITE;
/*!40000 ALTER TABLE `hr_shifts` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_shifts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_series`
--

DROP TABLE IF EXISTS `invoice_series`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_series` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `prefix` varchar(20) NOT NULL,
  `next_number` bigint(20) unsigned NOT NULL DEFAULT 1,
  `padding` int(11) NOT NULL DEFAULT 4,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_series_prefix_unique` (`prefix`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_series`
--

LOCK TABLES `invoice_series` WRITE;
/*!40000 ALTER TABLE `invoice_series` DISABLE KEYS */;
INSERT INTO `invoice_series` VALUES (1,'INV',9,4,1,'2026-12-08 15:53:38','2026-12-08 17:36:05'),(2,'INVSLE',1,4,0,'2026-12-08 15:53:38','2026-12-08 15:53:38'),(3,'SQ',1,6,0,'2026-12-08 15:53:38','2026-12-08 15:53:38');
/*!40000 ALTER TABLE `invoice_series` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inward_gatepass_items`
--

DROP TABLE IF EXISTS `inward_gatepass_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inward_gatepass_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `inward_gatepass_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inward_gatepass_items_inward_gatepass_id_foreign` (`inward_gatepass_id`),
  CONSTRAINT `inward_gatepass_items_inward_gatepass_id_foreign` FOREIGN KEY (`inward_gatepass_id`) REFERENCES `inward_gatepasses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inward_gatepass_items`
--

LOCK TABLES `inward_gatepass_items` WRITE;
/*!40000 ALTER TABLE `inward_gatepass_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `inward_gatepass_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inward_gatepasses`
--

DROP TABLE IF EXISTS `inward_gatepasses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inward_gatepasses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` bigint(20) unsigned NOT NULL,
  `warehouse_id` bigint(20) unsigned NOT NULL,
  `vendor_id` bigint(20) unsigned NOT NULL,
  `purchase_id` bigint(20) unsigned DEFAULT NULL,
  `gatepass_date` date DEFAULT NULL,
  `gatepass_no` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` enum('pending','linked','cancelled') NOT NULL DEFAULT 'pending',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inward_gatepasses`
--

LOCK TABLES `inward_gatepasses` WRITE;
/*!40000 ALTER TABLE `inward_gatepasses` DISABLE KEYS */;
/*!40000 ALTER TABLE `inward_gatepasses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `journal_entries`
--

DROP TABLE IF EXISTS `journal_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `journal_entries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_type` varchar(255) DEFAULT NULL,
  `source_id` bigint(20) unsigned DEFAULT NULL,
  `account_id` bigint(20) unsigned NOT NULL,
  `entry_date` date NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `description` varchar(255) DEFAULT NULL,
  `is_reconciled` tinyint(1) NOT NULL DEFAULT 0,
  `reconciled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `party_type` varchar(255) DEFAULT NULL,
  `party_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `journal_entries_source_type_source_id_index` (`source_type`,`source_id`),
  KEY `journal_entries_account_id_entry_date_index` (`account_id`,`entry_date`),
  KEY `journal_entries_entry_date_index` (`entry_date`),
  KEY `journal_entries_party_type_party_id_index` (`party_type`,`party_id`),
  CONSTRAINT `journal_entries_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journal_entries`
--

LOCK TABLES `journal_entries` WRITE;
/*!40000 ALTER TABLE `journal_entries` DISABLE KEYS */;
INSERT INTO `journal_entries` VALUES (1,'App\\Models\\VoucherMaster',1,2,'2026-12-08',3750.00,0.00,'Purchase Invoice #PUR-001',0,NULL,'2026-12-08 17:03:35','2026-12-08 17:03:35',NULL,NULL),(2,'App\\Models\\VoucherMaster',1,1,'2026-12-08',0.00,3750.00,'Payable to Vendor moiz',0,NULL,'2026-12-08 17:03:35','2026-12-08 17:03:35','App\\Models\\Vendor',1),(3,'App\\Models\\VoucherMaster',2,2,'2026-12-08',7500000000.00,0.00,'Purchase Invoice #PUR-002',0,NULL,'2026-12-08 17:05:11','2026-12-08 17:05:11',NULL,NULL),(4,'App\\Models\\VoucherMaster',2,1,'2026-12-08',0.00,7500000000.00,'Payable to Vendor moiz',0,NULL,'2026-12-08 17:05:11','2026-12-08 17:05:11','App\\Models\\Vendor',1);
/*!40000 ALTER TABLE `journal_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `material_purchase_items`
--

DROP TABLE IF EXISTS `material_purchase_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `material_purchase_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `material_purchase_id` bigint(20) unsigned NOT NULL,
  `item_type` varchar(255) NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `qty` decimal(15,4) NOT NULL,
  `unit_price` decimal(15,2) NOT NULL,
  `discount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(15,2) NOT NULL DEFAULT 0.00,
  `batch_no` varchar(255) DEFAULT NULL,
  `mfg_date` date DEFAULT NULL,
  `exp_date` date DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `material_purchase_items_material_purchase_id_foreign` (`material_purchase_id`),
  CONSTRAINT `material_purchase_items_material_purchase_id_foreign` FOREIGN KEY (`material_purchase_id`) REFERENCES `material_purchases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_purchase_items`
--

LOCK TABLES `material_purchase_items` WRITE;
/*!40000 ALTER TABLE `material_purchase_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `material_purchase_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `material_purchases`
--

DROP TABLE IF EXISTS `material_purchases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `material_purchases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(255) NOT NULL,
  `purchase_date` date NOT NULL,
  `vendor_id` bigint(20) unsigned NOT NULL,
  `purchase_type` varchar(255) NOT NULL,
  `payment_method` varchar(255) NOT NULL,
  `payment_status` varchar(255) NOT NULL,
  `transport_name` varchar(255) DEFAULT NULL,
  `driver_name` varchar(255) DEFAULT NULL,
  `driver_contact` varchar(255) DEFAULT NULL,
  `vehicle_no` varchar(255) DEFAULT NULL,
  `transport_charges` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remarks` text DEFAULT NULL,
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_discount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_tax` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` varchar(255) NOT NULL DEFAULT 'completed',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `material_purchases_invoice_no_unique` (`invoice_no`),
  KEY `material_purchases_vendor_id_foreign` (`vendor_id`),
  CONSTRAINT `material_purchases_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_purchases`
--

LOCK TABLES `material_purchases` WRITE;
/*!40000 ALTER TABLE `material_purchases` DISABLE KEYS */;
/*!40000 ALTER TABLE `material_purchases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `material_requisition_items`
--

DROP TABLE IF EXISTS `material_requisition_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `material_requisition_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `material_requisition_id` bigint(20) unsigned NOT NULL,
  `raw_material_id` bigint(20) unsigned NOT NULL,
  `required_qty` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `available_qty` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `shortage_qty` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `unit` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `material_requisition_items_material_requisition_id_foreign` (`material_requisition_id`),
  KEY `material_requisition_items_raw_material_id_foreign` (`raw_material_id`),
  CONSTRAINT `material_requisition_items_material_requisition_id_foreign` FOREIGN KEY (`material_requisition_id`) REFERENCES `material_requisitions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `material_requisition_items_raw_material_id_foreign` FOREIGN KEY (`raw_material_id`) REFERENCES `raw_materials` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_requisition_items`
--

LOCK TABLES `material_requisition_items` WRITE;
/*!40000 ALTER TABLE `material_requisition_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `material_requisition_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `material_requisitions`
--

DROP TABLE IF EXISTS `material_requisitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `material_requisitions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned NOT NULL,
  `requisition_no` varchar(255) NOT NULL,
  `status` enum('pending','in_production','fulfilled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `material_requisitions_requisition_no_unique` (`requisition_no`),
  KEY `material_requisitions_sale_id_foreign` (`sale_id`),
  CONSTRAINT `material_requisitions_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_requisitions`
--

LOCK TABLES `material_requisitions` WRITE;
/*!40000 ALTER TABLE `material_requisitions` DISABLE KEYS */;
/*!40000 ALTER TABLE `material_requisitions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `material_stock_movements`
--

DROP TABLE IF EXISTS `material_stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `material_stock_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `item_type` varchar(255) NOT NULL,
  `item_id` bigint(20) unsigned NOT NULL,
  `type` enum('in','out') NOT NULL,
  `qty` decimal(15,4) NOT NULL,
  `ref_type` varchar(255) NOT NULL,
  `ref_id` bigint(20) unsigned NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `material_stock_movements`
--

LOCK TABLES `material_stock_movements` WRITE;
/*!40000 ALTER TABLE `material_stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `material_stock_movements` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=200 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2014_10_12_000000_create_users_table',1),(2,'2014_10_12_100000_create_password_reset_tokens_table',1),(3,'2019_08_19_000000_create_failed_jobs_table',1),(4,'2019_12_14_000001_create_personal_access_tokens_table',1),(5,'2025_07_18_203013_create_categories_table',1),(6,'2025_07_18_215154_create_brands_table',1),(7,'2025_07_18_220702_create_units_table',1),(8,'2025_07_18_231906_create_subcategories_table',1),(9,'2025_07_19_074903_create_products_table',1),(10,'2025_07_20_220859_create_vendors_table',1),(11,'2025_07_20_220905_create_warehouses_table',1),(12,'2025_07_20_232951_create_branches_table',1),(13,'2025_07_21_125354_create_customers_table',1),(14,'2025_07_21_135411_add_status_to_customers_table',1),(15,'2025_07_21_181654_create_zones_table',1),(16,'2025_07_21_185626_create_sales_officers_table',1),(17,'2025_07_21_195751_create_permission_tables',1),(18,'2025_07_21_203215_create_transports_table',1),(19,'2025_07_21_213504_create_purchases_table',1),(20,'2025_07_21_214736_add_urdu_fields_to_transports_table',1),(21,'2025_08_09_220420_create_narrations_table',1),(22,'2025_08_09_231230_create_vouchers_table',1),(23,'2025_08_11_071804_add_barcode_path_to_products_table',1),(24,'2025_08_11_092258_add_missing_columns_to_products_table',1),(25,'2025_08_11_133922_add_brand_id_to_products_table',1),(26,'2025_08_13_225511_create_purchase_items_table',1),(27,'2025_08_13_225620_create_stocks_table',1),(28,'2025_08_17_213427_create_table_vendor_ledgers',1),(29,'2025_08_17_221914_create_vendor_payments_table',1),(30,'2025_08_17_222748_create_vendor_bilties_table',1),(31,'2025_08_17_225451_create_customer_ledgers_table',1),(32,'2025_08_17_225912_create_customer_payments_table',1),(33,'2025_08_20_235830_create_table_sales',1),(34,'2025_08_22_122351_create_product_discounts_table',1),(35,'2025_08_22_213952_create_warehouse_stocks_table',1),(36,'2025_08_22_214859_create_stock_transfers_table',1),(37,'2025_08_28_223934_create_inward_gatepasses_table',1),(38,'2025_08_28_224111_create_inward_gatepass_items_table',1),(39,'2025_08_31_093412_create_product_bookings_table',1),(40,'2025_09_02_164836_create_purchase_returns_table',1),(41,'2025_09_02_164843_create_purchase_return_items_table',1),(42,'2025_09_10_181016_add_opening_balance_to_customer_ledgers_table',1),(43,'2025_09_13_012942_add_part_fields_to_products_table',1),(44,'2025_09_13_022223_create_product_boms_table',1),(45,'2025_09_13_022411_create_stock_movements_table',1),(46,'2025_09_13_055335_add_index_and_view_for_onhand',1),(47,'2025_11_09_135454_add_is_auto_pluck_to_stock_movements_table',1),(48,'2025_11_09_135841_add_ref_uuid_to_stock_movements_table',1),(49,'2025_12_19_072030_create_package_types_table',1),(50,'2025_12_22_190616_add_columns_to_products_table',1),(51,'2025_12_30_020855_create_sessions_table',1),(52,'2026_01_16_000000_create_modules_table',1),(53,'2026_01_17_000000_create_hr_module_tables',1),(54,'2026_01_17_000001_create_designations_table',1),(55,'2026_01_17_000002_add_details_to_hr_employees_table',1),(56,'2026_01_17_000003_create_hr_employee_documents_table',1),(57,'2026_01_17_000004_create_hr_salary_structures_table',1),(58,'2026_01_17_000005_add_commission_tiers_to_hr_salary_structures',1),(59,'2026_01_17_000006_create_hr_shifts_table',1),(60,'2026_01_17_000007_create_hr_holidays_table',1),(61,'2026_01_17_000008_update_hr_attendance_system',1),(62,'2026_01_17_000009_add_location_to_hr_attendances',1),(63,'2026_01_19_140000_change_employee_status_inactive_to_non_active',1),(64,'2026_01_19_150000_add_requires_location_to_designations',1),(65,'2026_01_19_163000_create_hr_loans_tables',1),(66,'2026_01_19_185007_add_face_encoding_to_hr_employees_table',1),(67,'2026_01_20_162642_create_biometric_devices_table',1),(68,'2026_01_20_162647_add_biometric_fields_to_hr_employees_table',1),(69,'2026_01_21_024920_create_hr_settings_table',1),(70,'2026_01_21_025224_add_punch_gap_minutes_to_hr_employees_table',1),(71,'2026_01_21_162017_add_early_in_to_hr_attendances_table',1),(72,'2026_01_22_000000_remove_parts_and_bom',1),(73,'2026_01_22_152000_add_name_to_modules_table',1),(74,'2026_01_22_204519_add_daily_wages_to_salary_structures_table',1),(75,'2026_01_22_211414_add_attendance_deduction_policy_to_salary_structures_table',1),(76,'2026_01_23_004309_enhance_hr_payrolls_table',1),(77,'2026_01_23_004533_create_hr_payroll_details_table',1),(78,'2026_01_23_004536_add_pending_deductions_to_hr_employees',1),(79,'2026_01_23_012507_add_carried_forward_to_next_to_hr_payrolls',1),(80,'2026_01_23_154045_create_employee_salary_structures_table',1),(81,'2026_01_23_164530_update_salary_structures_for_standalone_and_naming',1),(82,'2026_01_23_180926_add_is_custom_to_employee_salary_structures',1),(83,'2026_01_23_182108_add_parent_id_to_salary_structures',1),(84,'2026_01_23_230000_drop_basic_salary_from_employees',1),(85,'2026_01_24_161500_modify_products_table_for_m2_pricing',1),(86,'2026_01_24_165800_add_extended_size_mode_fields',1),(87,'2026_01_24_170900_add_purchase_fields',1),(88,'2026_01_25_000000_migrate_legacy_stocks_to_warehouse_stocks',1),(89,'2026_01_26_013600_rename_column_in_products_table',1),(90,'2026_01_26_183704_add_description_to_customer_ledgers_table',1),(91,'2026_01_27_000000_add_extra_columns_to_sales_table',1),(92,'2026_01_27_000001_add_loose_pieces_to_sales_table',1),(93,'2026_01_27_134746_add_stock_details_to_warehouse_stocks_table',1),(94,'2026_01_27_135604_remove_stock_columns_from_products_table',1),(95,'2026_01_27_135755_remove_price_from_warehouse_stocks_table',1),(96,'2026_01_27_141644_simplify_warehouse_stocks_table',1),(97,'2026_01_27_143933_add_pricing_columns_to_products_table',1),(98,'2026_01_27_144520_add_boxes_quantity_to_warehouse_stocks',1),(99,'2026_01_27_144857_rename_pieces_per_box_to_total_pieces_in_warehouse_stocks',1),(100,'2026_01_27_190000_update_sales_and_create_sale_items',1),(101,'2026_01_27_191000_align_sale_items_columns',1),(102,'2026_01_28_014000_make_legacy_sales_columns_nullable',1),(103,'2026_01_28_015500_drop_product_column_from_sales',1),(104,'2026_01_28_020000_drop_legacy_sales_columns',1),(105,'2026_01_28_030000_add_ids_to_sale_items',1),(106,'2026_01_28_040000_refactor_sales_table_final',1),(107,'2026_01_28_050000_reorder_sales_columns',1),(108,'2026_01_28_070000_add_balance_range_to_customers',1),(109,'2026_01_28_194600_add_previous_balance_to_customers',1),(110,'2026_01_30_000000_refactor_sale_status_and_items',1),(111,'2026_01_30_000001_create_financial_accounts_tables',1),(112,'2026_01_30_000002_create_voucher_tables',1),(113,'2026_01_31_000003_create_settings_table',1),(114,'2026_01_31_000004_create_erp_voucher_system',1),(115,'2026_01_31_000005_create_system_notifications_table',1),(116,'2026_01_31_030620_add_party_to_journal_entries',1),(117,'2026_01_31_205213_add_opening_balance_to_vendors_table',1),(118,'2026_02_01_011152_fix_sale_status_column_type',1),(119,'2026_02_02_010450_add_voucher_id_to_customer_payments_table',1),(120,'2026_02_02_013524_create_system_settings_table',1),(121,'2026_02_02_015156_add_can_approve_returns_to_users_table',1),(122,'2026_02_02_153600_add_pieces_per_m2_to_products',1),(123,'2026_02_02_175600_add_due_date_to_sales_table',1),(124,'2026_02_02_181246_create_notifications_table',1),(125,'2026_02_02_181921_add_credit_days_to_sales_table',1),(126,'2026_02_03_135824_change_total_m2_column_type_in_products_table',1),(127,'2026_02_04_184220_add_size_mode_to_sale_items_table',1),(128,'2026_02_05_040428_add_stock_fields_to_products_table',1),(129,'2026_02_05_042018_change_total_m2_decimal_precision',1),(130,'2026_02_06_170933_add_snapshot_columns_to_purchase_items_table',1),(131,'2026_02_07_133524_add_purchase_id_to_purchase_returns_table',1),(132,'2026_02_07_142845_create_sale_returns_table',1),(133,'2026_02_07_143037_create_sale_return_items_table',1),(134,'2026_02_07_143751_drop_old_sales_returns_table',1),(135,'2026_02_18_110000_add_sales_officer_id_to_customers_table',1),(136,'2026_02_22_173050_fix_purchase_items_columns',1),(137,'2026_02_24_022723_add_default_discounts_to_products_table',1),(138,'2026_02_28_040416_add_reminder_fields_to_customers_table',1),(139,'2026_03_06_214616_add_reminder_day_to_customers_table',1),(140,'2026_05_01_213524_add_is_active_to_products_table',1),(141,'2026_05_20_231443_add_alert_quantity_to_products_table',1),(142,'2026_05_21_043429_create_expense_categories_table',1),(143,'2026_05_21_043430_add_reference_no_to_expense_vouchers_table',1),(144,'2026_05_30_192619_add_alert_carton_quantity_to_products_table',1),(145,'2026_06_01_171926_add_is_booking_to_sales_table',1),(146,'2026_06_02_190558_add_additional_discount_to_purchases_table',1),(147,'2026_07_08_083556_add_walkin_name_to_sales_table',1),(148,'2026_07_08_235807_add_social_links_to_settings',1),(149,'2026_07_09_044903_add_color_to_sale_return_items_table',1),(150,'2026_07_09_050550_create_day_closings_table',1),(151,'2026_07_09_054826_create_drawer_transactions_table',1),(152,'2026_07_09_165000_add_color_to_purchase_items_and_purchase_return_items',1),(153,'2026_07_11_141000_add_weight_and_convert_stock_columns_to_decimal',1),(154,'2026_07_13_120000_add_sync_columns_to_sales_and_customers',1),(155,'2026_07_17_150000_make_customer_id_nullable_in_sale_returns',1),(156,'2026_07_19_020202_add_manual_product_columns',1),(157,'2026_07_19_024330_add_manual_product_columns_to_sale_return_items',1),(158,'2026_08_03_000000_create_stock_adjustments_table',1),(159,'2026_08_05_050000_create_account_histories_table',1),(160,'2026_08_06_050000_create_invoice_series_table',1),(161,'2026_08_11_164619_create_departments_table',1),(162,'2026_08_11_184313_add_columns_to_units_table',1),(163,'2026_08_11_215110_create_raw_materials_table',1),(164,'2026_08_12_000809_create_packaging_materials_table',1),(165,'2026_08_12_002820_create_suppliers_table',1),(166,'2026_08_12_003454_add_supplier_fields_to_vendors_table',1),(167,'2026_08_12_032114_add_current_stock_to_materials_tables',1),(168,'2026_08_12_032137_create_material_purchases_table',1),(169,'2026_08_12_032205_create_material_purchase_items_table',1),(170,'2026_08_12_032217_create_material_stock_movements_table',1),(171,'2026_08_12_220026_add_extended_fields_to_material_purchases_table',1),(172,'2026_08_12_220037_add_extended_fields_to_material_purchase_items_table',1),(173,'2026_08_12_221101_add_transport_charges_to_material_purchases_table',1),(174,'2026_08_13_011655_create_formulations_table',1),(175,'2026_08_13_011656_create_formulation_raw_materials_table',1),(176,'2026_08_13_011657_create_formulation_packaging_materials_table',1),(177,'2026_09_01_064817_add_weekly_off_days_to_hr_shifts_and_employees',1),(178,'2026_09_03_034014_update_department_foreign_keys',1),(179,'2026_09_03_041016_add_product_type_to_products_table',1),(180,'2026_09_03_215313_add_price_to_raw_materials_table',1),(181,'2026_09_03_223048_add_bmr_fields_to_formulations_table',1),(182,'2026_09_19_000001_create_material_requisitions_table',1),(183,'2026_09_19_000002_create_production_batches_table',1),(184,'2026_09_19_000003_create_dummy_invoices_tables',1),(185,'2026_09_30_010841_make_department_id_nullable_in_raw_materials_table',1),(186,'2026_09_30_011400_make_department_id_nullable_in_packaging_materials_table',1),(187,'2026_09_30_081600_update_sale_status_column_to_varchar',1),(188,'2026_10_03_000000_create_hr_policies_table',1),(189,'2026_10_03_000001_add_half_day_deduction_columns_to_hr_policies',1),(190,'2026_10_04_000001_add_payment_details_to_hr_payrolls_table',1),(191,'2026_10_04_000002_add_loan_deduction_to_hr_payrolls_table',1),(192,'2026_10_26_175002_add_batch_and_expiry_to_sale_items_table',1),(193,'2026_11_11_152034_add_custom_salary_to_hr_employees_table',1),(194,'2026_11_11_205500_activate_employee_khurram_shehzad',1),(195,'2026_12_01_140000_sync_customer_opening_balances_to_journal_entries',1),(196,'2026_12_01_190000_remove_test_hr_loans_and_reset_loan_deductions',1),(197,'2026_12_03_000001_wipe_pre_december_sales_and_ledgers',1),(198,'2026_12_05_000001_sync_customer_opening_balances',1),(199,'2026_12_06_000001_sync_vendor_opening_balances',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `model_has_permissions`
--

DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `model_has_permissions`
--

LOCK TABLES `model_has_permissions` WRITE;
/*!40000 ALTER TABLE `model_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `model_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `model_has_roles`
--

DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `model_has_roles`
--

LOCK TABLES `model_has_roles` WRITE;
/*!40000 ALTER TABLE `model_has_roles` DISABLE KEYS */;
INSERT INTO `model_has_roles` VALUES (1,'App\\Models\\User',1);
/*!40000 ALTER TABLE `model_has_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modules`
--

DROP TABLE IF EXISTS `modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `modules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `modules_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modules`
--

LOCK TABLES `modules` WRITE;
/*!40000 ALTER TABLE `modules` DISABLE KEYS */;
INSERT INTO `modules` VALUES (1,'home',NULL,NULL),(2,'profile',NULL,NULL),(3,'products',NULL,NULL),(4,'product.bookings',NULL,NULL),(5,'discount.products',NULL,NULL),(6,'categories',NULL,NULL),(7,'subcategories',NULL,NULL),(8,'brands',NULL,NULL),(9,'units',NULL,NULL),(10,'warehouse',NULL,NULL),(11,'warehouse.stock',NULL,NULL),(12,'stock.transfer',NULL,NULL),(13,'stock.adjust',NULL,NULL),(14,'stocks',NULL,NULL),(15,'purchases',NULL,NULL),(16,'purchase.returns',NULL,NULL),(17,'vendors',NULL,NULL),(18,'vendor.bilties',NULL,NULL),(19,'inward.gatepass',NULL,NULL),(20,'sales',NULL,NULL),(21,'sales.returns',NULL,NULL),(22,'customers',NULL,NULL),(23,'customer.ledger',NULL,NULL),(24,'bookings',NULL,NULL),(25,'checkbook',NULL,NULL),(26,'chart.of.accounts',NULL,NULL),(27,'expense.voucher',NULL,NULL),(28,'receipts.voucher',NULL,NULL),(29,'journal.voucher',NULL,NULL),(30,'payment.voucher',NULL,NULL),(31,'income.voucher',NULL,NULL),(32,'item.stock.report',NULL,NULL),(33,'purchase.report',NULL,NULL),(34,'sale.report',NULL,NULL),(35,'reporting',NULL,NULL),(36,'inventory.onhand',NULL,NULL),(37,'users',NULL,NULL),(38,'roles',NULL,NULL),(39,'permissions',NULL,NULL),(40,'branches',NULL,NULL),(41,'zones',NULL,NULL),(42,'sales.officers',NULL,NULL),(43,'narrations',NULL,NULL),(44,'package.types',NULL,NULL),(45,'hr.departments',NULL,NULL),(46,'hr.employees',NULL,NULL),(47,'hr.attendance',NULL,NULL),(48,'hr.payroll',NULL,NULL),(49,'hr.leaves',NULL,NULL),(50,'hr.designations',NULL,NULL),(51,'hr.shifts',NULL,NULL),(52,'hr.holidays',NULL,NULL),(53,'hr.salary.structure',NULL,NULL),(54,'hr.loans',NULL,NULL),(55,'hr.biometric.devices',NULL,NULL);
/*!40000 ALTER TABLE `modules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `narrations`
--

DROP TABLE IF EXISTS `narrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `narrations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `expense_head` varchar(255) NOT NULL,
  `narration` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `narrations`
--

LOCK TABLES `narrations` WRITE;
/*!40000 ALTER TABLE `narrations` DISABLE KEYS */;
/*!40000 ALTER TABLE `narrations` ENABLE KEYS */;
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
-- Table structure for table `package_types`
--

DROP TABLE IF EXISTS `package_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `package_types` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `package_types_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_types`
--

LOCK TABLES `package_types` WRITE;
/*!40000 ALTER TABLE `package_types` DISABLE KEYS */;
/*!40000 ALTER TABLE `package_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `packaging_materials`
--

DROP TABLE IF EXISTS `packaging_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `packaging_materials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `packaging_type` varchar(255) NOT NULL,
  `variant` varchar(255) DEFAULT NULL,
  `current_stock` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `unit_id` bigint(20) unsigned NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `capacity` decimal(15,4) DEFAULT NULL,
  `capacity_unit_id` bigint(20) unsigned DEFAULT NULL,
  `min_stock` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `description` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `packaging_materials_code_unique` (`code`),
  KEY `packaging_materials_unit_id_foreign` (`unit_id`),
  KEY `packaging_materials_capacity_unit_id_foreign` (`capacity_unit_id`),
  KEY `packaging_materials_department_id_foreign` (`department_id`),
  CONSTRAINT `packaging_materials_capacity_unit_id_foreign` FOREIGN KEY (`capacity_unit_id`) REFERENCES `units` (`id`) ON DELETE SET NULL,
  CONSTRAINT `packaging_materials_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `hr_departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `packaging_materials_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packaging_materials`
--

LOCK TABLES `packaging_materials` WRITE;
/*!40000 ALTER TABLE `packaging_materials` DISABLE KEYS */;
/*!40000 ALTER TABLE `packaging_materials` ENABLE KEYS */;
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
-- Table structure for table `payment_vouchers`
--

DROP TABLE IF EXISTS `payment_vouchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_vouchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pvid` varchar(255) DEFAULT NULL,
  `receipt_date` date DEFAULT NULL,
  `entry_date` date DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `party_id` varchar(255) DEFAULT NULL,
  `tel` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `narration_id` text DEFAULT NULL,
  `reference_no` text DEFAULT NULL,
  `row_account_head` text DEFAULT NULL,
  `row_account_id` text DEFAULT NULL,
  `discount_value` text DEFAULT NULL,
  `kg` text DEFAULT NULL,
  `rate` text DEFAULT NULL,
  `amount` text DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_vouchers`
--

LOCK TABLES `payment_vouchers` WRITE;
/*!40000 ALTER TABLE `payment_vouchers` DISABLE KEYS */;
/*!40000 ALTER TABLE `payment_vouchers` ENABLE KEYS */;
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
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=253 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'home.view','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(2,'home.create','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(3,'home.edit','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(4,'home.delete','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(5,'profile.view','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(6,'profile.create','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(7,'profile.edit','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(8,'profile.delete','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(9,'products.view','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(10,'products.create','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(11,'products.edit','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(12,'products.delete','web','2026-12-08 15:54:35','2026-12-08 15:54:35'),(13,'product.bookings.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(14,'product.bookings.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(15,'product.bookings.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(16,'product.bookings.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(17,'discount.products.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(18,'discount.products.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(19,'discount.products.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(20,'discount.products.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(21,'categories.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(22,'categories.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(23,'categories.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(24,'categories.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(25,'subcategories.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(26,'subcategories.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(27,'subcategories.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(28,'subcategories.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(29,'brands.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(30,'brands.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(31,'brands.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(32,'brands.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(33,'units.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(34,'units.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(35,'units.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(36,'units.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(37,'warehouse.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(38,'warehouse.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(39,'warehouse.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(40,'warehouse.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(41,'warehouse.stock.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(42,'warehouse.stock.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(43,'warehouse.stock.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(44,'warehouse.stock.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(45,'stock.transfer.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(46,'stock.transfer.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(47,'stock.transfer.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(48,'stock.transfer.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(49,'stock.adjust.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(50,'stock.adjust.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(51,'stock.adjust.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(52,'stock.adjust.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(53,'stocks.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(54,'stocks.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(55,'stocks.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(56,'stocks.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(57,'purchases.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(58,'purchases.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(59,'purchases.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(60,'purchases.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(61,'purchase.returns.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(62,'purchase.returns.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(63,'purchase.returns.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(64,'purchase.returns.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(65,'vendors.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(66,'vendors.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(67,'vendors.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(68,'vendors.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(69,'vendor.bilties.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(70,'vendor.bilties.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(71,'vendor.bilties.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(72,'vendor.bilties.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(73,'inward.gatepass.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(74,'inward.gatepass.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(75,'inward.gatepass.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(76,'inward.gatepass.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(77,'sales.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(78,'sales.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(79,'sales.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(80,'sales.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(81,'sales.returns.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(82,'sales.returns.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(83,'sales.returns.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(84,'sales.returns.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(85,'customers.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(86,'customers.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(87,'customers.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(88,'customers.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(89,'customer.ledger.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(90,'customer.ledger.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(91,'customer.ledger.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(92,'customer.ledger.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(93,'bookings.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(94,'bookings.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(95,'bookings.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(96,'bookings.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(97,'checkbook.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(98,'checkbook.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(99,'checkbook.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(100,'checkbook.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(101,'chart.of.accounts.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(102,'chart.of.accounts.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(103,'chart.of.accounts.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(104,'chart.of.accounts.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(105,'expense.voucher.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(106,'expense.voucher.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(107,'expense.voucher.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(108,'expense.voucher.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(109,'receipts.voucher.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(110,'receipts.voucher.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(111,'receipts.voucher.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(112,'receipts.voucher.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(113,'journal.voucher.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(114,'journal.voucher.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(115,'journal.voucher.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(116,'journal.voucher.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(117,'payment.voucher.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(118,'payment.voucher.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(119,'payment.voucher.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(120,'payment.voucher.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(121,'income.voucher.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(122,'income.voucher.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(123,'income.voucher.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(124,'income.voucher.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(125,'item.stock.report.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(126,'item.stock.report.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(127,'item.stock.report.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(128,'item.stock.report.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(129,'purchase.report.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(130,'purchase.report.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(131,'purchase.report.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(132,'purchase.report.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(133,'sale.report.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(134,'sale.report.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(135,'sale.report.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(136,'sale.report.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(137,'reporting.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(138,'reporting.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(139,'reporting.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(140,'reporting.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(141,'recovery.report.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(142,'recovery.report.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(143,'recovery.report.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(144,'recovery.report.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(145,'payable.report.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(146,'payable.report.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(147,'payable.report.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(148,'payable.report.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(149,'parties.balance.report.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(150,'parties.balance.report.create','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(151,'parties.balance.report.edit','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(152,'parties.balance.report.delete','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(153,'aging.report.view','web','2026-12-08 15:54:36','2026-12-08 15:54:36'),(154,'aging.report.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(155,'aging.report.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(156,'aging.report.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(157,'balance.sheet.report.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(158,'balance.sheet.report.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(159,'balance.sheet.report.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(160,'balance.sheet.report.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(161,'profit.loss.report.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(162,'profit.loss.report.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(163,'profit.loss.report.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(164,'profit.loss.report.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(165,'inventory.onhand.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(166,'inventory.onhand.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(167,'inventory.onhand.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(168,'inventory.onhand.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(169,'vendor.ledger.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(170,'vendor.ledger.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(171,'vendor.ledger.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(172,'vendor.ledger.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(173,'users.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(174,'users.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(175,'users.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(176,'users.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(177,'roles.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(178,'roles.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(179,'roles.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(180,'roles.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(181,'permissions.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(182,'permissions.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(183,'permissions.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(184,'permissions.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(185,'branches.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(186,'branches.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(187,'branches.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(188,'branches.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(189,'zones.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(190,'zones.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(191,'zones.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(192,'zones.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(193,'sales.officers.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(194,'sales.officers.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(195,'sales.officers.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(196,'sales.officers.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(197,'narrations.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(198,'narrations.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(199,'narrations.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(200,'narrations.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(201,'executive.report.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(202,'executive.report.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(203,'executive.report.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(204,'executive.report.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(205,'package.types.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(206,'package.types.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(207,'package.types.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(208,'package.types.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(209,'hr.departments.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(210,'hr.departments.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(211,'hr.departments.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(212,'hr.departments.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(213,'hr.employees.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(214,'hr.employees.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(215,'hr.employees.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(216,'hr.employees.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(217,'hr.attendance.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(218,'hr.attendance.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(219,'hr.attendance.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(220,'hr.attendance.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(221,'hr.payroll.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(222,'hr.payroll.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(223,'hr.payroll.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(224,'hr.payroll.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(225,'hr.leaves.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(226,'hr.leaves.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(227,'hr.leaves.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(228,'hr.leaves.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(229,'hr.designations.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(230,'hr.designations.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(231,'hr.designations.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(232,'hr.designations.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(233,'hr.shifts.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(234,'hr.shifts.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(235,'hr.shifts.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(236,'hr.shifts.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(237,'hr.holidays.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(238,'hr.holidays.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(239,'hr.holidays.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(240,'hr.holidays.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(241,'hr.salary.structure.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(242,'hr.salary.structure.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(243,'hr.salary.structure.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(244,'hr.salary.structure.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(245,'hr.loans.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(246,'hr.loans.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(247,'hr.loans.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(248,'hr.loans.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(249,'hr.biometric.devices.view','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(250,'hr.biometric.devices.create','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(251,'hr.biometric.devices.edit','web','2026-12-08 15:54:37','2026-12-08 15:54:37'),(252,'hr.biometric.devices.delete','web','2026-12-08 15:54:37','2026-12-08 15:54:37');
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
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_bookings`
--

DROP TABLE IF EXISTS `product_bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer` text NOT NULL,
  `reference` text DEFAULT NULL,
  `product` text NOT NULL,
  `product_code` text NOT NULL,
  `brand` text NOT NULL,
  `unit` text NOT NULL,
  `per_price` text NOT NULL,
  `per_discount` text NOT NULL,
  `qty` text NOT NULL,
  `per_total` text NOT NULL,
  `color` text NOT NULL,
  `total_amount_Words` text NOT NULL,
  `total_bill_amount` text NOT NULL,
  `total_extradiscount` text NOT NULL,
  `total_net` text NOT NULL,
  `cash` text NOT NULL,
  `card` text NOT NULL,
  `change` text NOT NULL,
  `total_items` text NOT NULL,
  `booking_date` text NOT NULL,
  `sale_date` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_bookings`
--

LOCK TABLES `product_bookings` WRITE;
/*!40000 ALTER TABLE `product_bookings` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_discounts`
--

DROP TABLE IF EXISTS `product_discounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_discounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `actual_price` decimal(10,2) DEFAULT NULL,
  `discount_percentage` decimal(5,2) DEFAULT NULL,
  `discount_amount` decimal(10,2) DEFAULT NULL,
  `final_price` decimal(10,2) NOT NULL,
  `total_discount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `date` date NOT NULL DEFAULT '2026-12-08',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `product_discounts_product_id_foreign` (`product_id`),
  CONSTRAINT `product_discounts_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_discounts`
--

LOCK TABLES `product_discounts` WRITE;
/*!40000 ALTER TABLE `product_discounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_discounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_batch_items`
--

DROP TABLE IF EXISTS `production_batch_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `production_batch_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `production_batch_id` bigint(20) unsigned NOT NULL,
  `raw_material_id` bigint(20) unsigned NOT NULL,
  `consumed_qty` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `unit` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `production_batch_items_production_batch_id_foreign` (`production_batch_id`),
  KEY `production_batch_items_raw_material_id_foreign` (`raw_material_id`),
  CONSTRAINT `production_batch_items_production_batch_id_foreign` FOREIGN KEY (`production_batch_id`) REFERENCES `production_batches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `production_batch_items_raw_material_id_foreign` FOREIGN KEY (`raw_material_id`) REFERENCES `raw_materials` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_batch_items`
--

LOCK TABLES `production_batch_items` WRITE;
/*!40000 ALTER TABLE `production_batch_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `production_batch_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_batches`
--

DROP TABLE IF EXISTS `production_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `production_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `batch_no` varchar(255) NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned DEFAULT NULL,
  `warehouse_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `quantity` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `mfg_date` date DEFAULT NULL,
  `exp_date` date DEFAULT NULL,
  `status` enum('produced','ready_for_delivery','dispatched') NOT NULL DEFAULT 'produced',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `production_batches_batch_no_unique` (`batch_no`),
  KEY `production_batches_product_id_foreign` (`product_id`),
  KEY `production_batches_sale_id_foreign` (`sale_id`),
  KEY `production_batches_warehouse_id_foreign` (`warehouse_id`),
  CONSTRAINT `production_batches_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `production_batches_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `production_batches_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_batches`
--

LOCK TABLES `production_batches` WRITE;
/*!40000 ALTER TABLE `production_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `production_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `creater_id` text DEFAULT NULL,
  `category_id` text DEFAULT NULL,
  `sub_category_id` text DEFAULT NULL,
  `brand_id` bigint(20) unsigned DEFAULT NULL,
  `is_part` tinyint(1) NOT NULL DEFAULT 0,
  `is_assembled` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `item_code` text DEFAULT NULL,
  `unit_id` text DEFAULT NULL,
  `item_name` text DEFAULT NULL,
  `product_type` varchar(255) NOT NULL DEFAULT 'Finished Good',
  `size_mode` varchar(255) NOT NULL DEFAULT 'by_size',
  `height` decimal(8,2) DEFAULT NULL COMMENT 'Height in cm',
  `width` decimal(8,2) DEFAULT NULL COMMENT 'Width in cm',
  `weight_per_piece` decimal(12,4) DEFAULT 0.0000,
  `pieces_per_box` int(11) NOT NULL DEFAULT 0,
  `pieces_per_m2` decimal(10,2) NOT NULL DEFAULT 0.00,
  `alert_quantity` int(11) DEFAULT NULL,
  `alert_carton_quantity` int(11) DEFAULT NULL,
  `total_m2` decimal(10,2) NOT NULL,
  `price_per_m2` decimal(12,2) NOT NULL DEFAULT 0.00,
  `sale_price_per_box` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Used for By Cartons and By Pieces',
  `purchase_price_per_piece` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Used for By Cartons and By Pieces',
  `purchase_price_per_box` decimal(15,2) DEFAULT 0.00,
  `sale_price_per_piece` decimal(15,2) DEFAULT 0.00,
  `wholesale_price` decimal(12,2) DEFAULT 0.00,
  `purchase_price_per_m2` decimal(12,2) NOT NULL DEFAULT 0.00,
  `color` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `barcode_path` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `model` varchar(255) DEFAULT NULL,
  `hs_code` varchar(255) DEFAULT NULL,
  `boxes_quantity` int(11) DEFAULT 0,
  `loose_pieces` int(11) DEFAULT 0,
  `piece_quantity` int(11) DEFAULT 0,
  `total_stock_qty` decimal(10,2) DEFAULT 0.00,
  `purchase_discount_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  `sale_discount_percent` decimal(8,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `products_brand_id_foreign` (`brand_id`),
  CONSTRAINT `products_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'1','1','5',1,0,0,1,'ITEM-0001','1','Formal Shirt','Finished Good','by_cartons',0.00,0.00,0.0000,12,0.00,NULL,NULL,0.00,0.00,5000.00,375.00,4500.00,416.67,0.00,0.00,'[\"Black\"]','2026-12-08 15:54:35','2026-12-08 15:54:35',NULL,'828417510445',NULL,NULL,NULL,0,0,0,0.00,0.00,0.00);
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_items`
--

DROP TABLE IF EXISTS `purchase_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `purchase_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `color` text DEFAULT NULL,
  `size_mode` varchar(255) DEFAULT NULL,
  `pieces_per_box` decimal(12,2) NOT NULL DEFAULT 1.00,
  `pieces_per_m2` decimal(12,2) NOT NULL DEFAULT 0.00,
  `boxes_qty` decimal(12,2) NOT NULL DEFAULT 0.00,
  `loose_qty` decimal(12,2) NOT NULL DEFAULT 0.00,
  `length` varchar(255) DEFAULT NULL,
  `width` varchar(255) DEFAULT NULL,
  `unit` varchar(255) DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `item_discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `qty` int(11) NOT NULL DEFAULT 0,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_items_product_id_index` (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_items`
--

LOCK TABLES `purchase_items` WRITE;
/*!40000 ALTER TABLE `purchase_items` DISABLE KEYS */;
INSERT INTO `purchase_items` VALUES (1,1,1,NULL,'by_cartons',12.00,0.00,0.00,0.00,NULL,NULL,'Piece',375.00,0.00,10,3750.00,'2026-12-08 17:03:35','2026-12-08 17:03:35'),(2,2,1,NULL,'by_cartons',12.00,0.00,0.00,0.00,NULL,NULL,'Piece',375.00,0.00,20000000,7500000000.00,'2026-12-08 17:05:11','2026-12-08 17:05:11');
/*!40000 ALTER TABLE `purchase_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_return_items`
--

DROP TABLE IF EXISTS `purchase_return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_return_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `purchase_return_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `color` text DEFAULT NULL,
  `unit` varchar(255) DEFAULT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `item_discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `purchase_return_items_purchase_return_id_foreign` (`purchase_return_id`),
  KEY `purchase_return_items_product_id_foreign` (`product_id`),
  CONSTRAINT `purchase_return_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_return_items_purchase_return_id_foreign` FOREIGN KEY (`purchase_return_id`) REFERENCES `purchase_returns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_return_items`
--

LOCK TABLES `purchase_return_items` WRITE;
/*!40000 ALTER TABLE `purchase_return_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_return_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_returns`
--

DROP TABLE IF EXISTS `purchase_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `purchase_id` bigint(20) unsigned DEFAULT NULL,
  `vendor_id` bigint(20) unsigned NOT NULL,
  `return_invoice` varchar(255) NOT NULL,
  `return_date` date NOT NULL,
  `return_reason` text DEFAULT NULL,
  `transport` varchar(255) DEFAULT NULL,
  `vehicle_no` varchar(255) DEFAULT NULL,
  `driver_name` varchar(255) DEFAULT NULL,
  `delivery_person` varchar(255) DEFAULT NULL,
  `warehouse_id` bigint(20) unsigned DEFAULT NULL,
  `bill_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `item_discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `extra_discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchase_returns_return_invoice_unique` (`return_invoice`),
  KEY `purchase_returns_vendor_id_foreign` (`vendor_id`),
  KEY `purchase_returns_warehouse_id_foreign` (`warehouse_id`),
  KEY `purchase_returns_purchase_id_foreign` (`purchase_id`),
  CONSTRAINT `purchase_returns_purchase_id_foreign` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `purchase_returns_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `purchase_returns_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_returns`
--

LOCK TABLES `purchase_returns` WRITE;
/*!40000 ALTER TABLE `purchase_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchases`
--

DROP TABLE IF EXISTS `purchases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` bigint(20) unsigned NOT NULL,
  `warehouse_id` bigint(20) unsigned NOT NULL,
  `vendor_id` bigint(20) unsigned NOT NULL,
  `purchase_date` date DEFAULT NULL,
  `invoice_no` varchar(255) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `additional_discount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `extra_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status_purchase` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchases`
--

LOCK TABLES `purchases` WRITE;
/*!40000 ALTER TABLE `purchases` DISABLE KEYS */;
INSERT INTO `purchases` VALUES (1,1,1,1,'2026-12-08','PUR-001',NULL,3750.00,0.00,0.00,0.00,3750.00,0.00,3750.00,'approved','2026-12-08 17:03:35','2026-12-08 17:03:35',NULL),(2,1,1,1,'2026-12-08','PUR-002',NULL,7500000000.00,0.00,0.00,0.00,7500000000.00,0.00,7500000000.00,'approved','2026-12-08 17:05:11','2026-12-08 17:05:11',NULL);
/*!40000 ALTER TABLE `purchases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `raw_materials`
--

DROP TABLE IF EXISTS `raw_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `raw_materials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `department_id` bigint(20) unsigned DEFAULT NULL,
  `unit_id` bigint(20) unsigned NOT NULL,
  `type` varchar(255) NOT NULL,
  `current_stock` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `min_stock` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `reorder_level` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `description` text DEFAULT NULL,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `raw_materials_code_unique` (`code`),
  KEY `raw_materials_unit_id_foreign` (`unit_id`),
  KEY `raw_materials_department_id_foreign` (`department_id`),
  CONSTRAINT `raw_materials_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `hr_departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `raw_materials_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `raw_materials`
--

LOCK TABLES `raw_materials` WRITE;
/*!40000 ALTER TABLE `raw_materials` DISABLE KEYS */;
/*!40000 ALTER TABLE `raw_materials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `receipts_vouchers`
--

DROP TABLE IF EXISTS `receipts_vouchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `receipts_vouchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rvid` varchar(255) DEFAULT NULL,
  `receipt_date` date DEFAULT NULL,
  `entry_date` date DEFAULT NULL,
  `type` varchar(255) DEFAULT NULL,
  `party_id` varchar(255) DEFAULT NULL,
  `tel` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `narration_id` text DEFAULT NULL,
  `reference_no` text DEFAULT NULL,
  `row_account_head` text DEFAULT NULL,
  `row_account_id` text DEFAULT NULL,
  `discount_value` text DEFAULT NULL,
  `kg` text DEFAULT NULL,
  `rate` text DEFAULT NULL,
  `amount` text DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `processed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `receipts_vouchers`
--

LOCK TABLES `receipts_vouchers` WRITE;
/*!40000 ALTER TABLE `receipts_vouchers` DISABLE KEYS */;
/*!40000 ALTER TABLE `receipts_vouchers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_has_permissions`
--

DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_has_permissions`
--

LOCK TABLES `role_has_permissions` WRITE;
/*!40000 ALTER TABLE `role_has_permissions` DISABLE KEYS */;
INSERT INTO `role_has_permissions` VALUES (1,1),(2,1),(3,1),(4,1),(5,1),(6,1),(7,1),(8,1),(9,1),(10,1),(11,1),(12,1),(13,1),(14,1),(15,1),(16,1),(17,1),(18,1),(19,1),(20,1),(21,1),(22,1),(23,1),(24,1),(25,1),(26,1),(27,1),(28,1),(29,1),(30,1),(31,1),(32,1),(33,1),(34,1),(35,1),(36,1),(37,1),(38,1),(39,1),(40,1),(41,1),(42,1),(43,1),(44,1),(45,1),(46,1),(47,1),(48,1),(49,1),(50,1),(51,1),(52,1),(53,1),(54,1),(55,1),(56,1),(57,1),(58,1),(59,1),(60,1),(61,1),(62,1),(63,1),(64,1),(65,1),(66,1),(67,1),(68,1),(69,1),(70,1),(71,1),(72,1),(73,1),(74,1),(75,1),(76,1),(77,1),(78,1),(79,1),(80,1),(81,1),(82,1),(83,1),(84,1),(85,1),(86,1),(87,1),(88,1),(89,1),(90,1),(91,1),(92,1),(93,1),(94,1),(95,1),(96,1),(97,1),(98,1),(99,1),(100,1),(101,1),(102,1),(103,1),(104,1),(105,1),(106,1),(107,1),(108,1),(109,1),(110,1),(111,1),(112,1),(113,1),(114,1),(115,1),(116,1),(117,1),(118,1),(119,1),(120,1),(121,1),(122,1),(123,1),(124,1),(125,1),(126,1),(127,1),(128,1),(129,1),(130,1),(131,1),(132,1),(133,1),(134,1),(135,1),(136,1),(137,1),(138,1),(139,1),(140,1),(141,1),(142,1),(143,1),(144,1),(145,1),(146,1),(147,1),(148,1),(149,1),(150,1),(151,1),(152,1),(153,1),(154,1),(155,1),(156,1),(157,1),(158,1),(159,1),(160,1),(161,1),(162,1),(163,1),(164,1),(165,1),(166,1),(167,1),(168,1),(169,1),(170,1),(171,1),(172,1),(173,1),(174,1),(175,1),(176,1),(177,1),(178,1),(179,1),(180,1),(181,1),(182,1),(183,1),(184,1),(185,1),(186,1),(187,1),(188,1),(189,1),(190,1),(191,1),(192,1),(193,1),(194,1),(195,1),(196,1),(197,1),(198,1),(199,1),(200,1),(201,1),(202,1),(203,1),(204,1),(205,1),(206,1),(207,1),(208,1),(209,1),(210,1),(211,1),(212,1),(213,1),(214,1),(215,1),(216,1),(217,1),(218,1),(219,1),(220,1),(221,1),(222,1),(223,1),(224,1),(225,1),(226,1),(227,1),(228,1),(229,1),(230,1),(231,1),(232,1),(233,1),(234,1),(235,1),(236,1),(237,1),(238,1),(239,1),(240,1),(241,1),(242,1),(243,1),(244,1),(245,1),(246,1),(247,1),(248,1),(249,1),(250,1),(251,1),(252,1);
/*!40000 ALTER TABLE `role_has_permissions` ENABLE KEYS */;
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
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Super Admin','web','2026-12-08 15:54:37','2026-12-08 15:54:37');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_items`
--

DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sale_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `is_manual` tinyint(1) NOT NULL DEFAULT 0,
  `sale_id` bigint(20) unsigned NOT NULL,
  `warehouse_id` bigint(20) unsigned DEFAULT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `vendor_id` bigint(20) unsigned DEFAULT NULL,
  `size_mode` varchar(255) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `brand_id` bigint(20) unsigned DEFAULT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `sub_category_id` bigint(20) unsigned DEFAULT NULL,
  `unit_id` bigint(20) unsigned DEFAULT NULL,
  `color` text DEFAULT NULL,
  `batch_no` varchar(255) DEFAULT NULL,
  `mfg_date` date DEFAULT NULL,
  `exp_date` date DEFAULT NULL,
  `stock` decimal(12,2) NOT NULL DEFAULT 0.00,
  `price_level` decimal(12,2) NOT NULL DEFAULT 0.00,
  `price` decimal(12,2) DEFAULT 0.00,
  `purchase_price` decimal(12,2) DEFAULT NULL,
  `price_per_piece` decimal(12,2) NOT NULL DEFAULT 0.00,
  `price_per_m2` decimal(12,2) NOT NULL DEFAULT 0.00,
  `qty` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `total_pieces` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `loose_pieces` int(11) NOT NULL DEFAULT 0,
  `retail_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_items_sale_id_foreign` (`sale_id`),
  CONSTRAINT `sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_items`
--

LOCK TABLES `sale_items` WRITE;
/*!40000 ALTER TABLE `sale_items` DISABLE KEYS */;
INSERT INTO `sale_items` VALUES (4,0,1,1,1,NULL,'by_cartons','Formal Shirt',1,NULL,NULL,1,NULL,NULL,NULL,NULL,0.00,0.00,416.67,NULL,0.00,0.00,10.0000,120.0000,0,0.00,0.00,0.00,50000.40,'2026-12-08 16:33:11','2026-12-08 16:33:11');
/*!40000 ALTER TABLE `sale_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_return_items`
--

DROP TABLE IF EXISTS `sale_return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sale_return_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_return_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT 0,
  `product_name` varchar(255) DEFAULT NULL,
  `vendor_id` bigint(20) unsigned DEFAULT NULL,
  `purchase_price` decimal(15,2) DEFAULT NULL,
  `color` text DEFAULT NULL,
  `warehouse_id` bigint(20) unsigned NOT NULL,
  `qty` decimal(15,2) NOT NULL COMMENT 'Total pieces returned',
  `boxes` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Box quantity (can be decimal like 1.2)',
  `loose_pieces` int(11) NOT NULL DEFAULT 0 COMMENT 'Loose pieces',
  `price` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Price per piece',
  `item_discount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `unit` varchar(255) NOT NULL DEFAULT 'pc',
  `line_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_return_items_sale_return_id_foreign` (`sale_return_id`),
  KEY `sale_return_items_product_id_foreign` (`product_id`),
  KEY `sale_return_items_warehouse_id_foreign` (`warehouse_id`),
  CONSTRAINT `sale_return_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_return_items_sale_return_id_foreign` FOREIGN KEY (`sale_return_id`) REFERENCES `sale_returns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_return_items_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_return_items`
--

LOCK TABLES `sale_return_items` WRITE;
/*!40000 ALTER TABLE `sale_return_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `sale_return_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_returns`
--

DROP TABLE IF EXISTS `sale_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sale_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned DEFAULT NULL,
  `return_invoice` varchar(255) NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `warehouse_id` bigint(20) unsigned NOT NULL,
  `return_date` date NOT NULL,
  `bill_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `item_discount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `extra_discount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `paid` decimal(15,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remarks` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'posted',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sale_returns_return_invoice_unique` (`return_invoice`),
  KEY `sale_returns_sale_id_foreign` (`sale_id`),
  KEY `sale_returns_customer_id_foreign` (`customer_id`),
  KEY `sale_returns_warehouse_id_foreign` (`warehouse_id`),
  CONSTRAINT `sale_returns_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sale_returns_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sale_returns_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_returns`
--

LOCK TABLES `sale_returns` WRITE;
/*!40000 ALTER TABLE `sale_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `sale_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) DEFAULT NULL,
  `is_synced` tinyint(4) NOT NULL DEFAULT 0,
  `invoice_no` varchar(255) DEFAULT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `walkin_name` varchar(255) DEFAULT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `sale_status` varchar(50) NOT NULL DEFAULT 'booked',
  `is_booking` tinyint(1) NOT NULL DEFAULT 0,
  `credit_days` int(11) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `total_items` decimal(12,2) DEFAULT NULL,
  `total_bill_amount` decimal(12,2) DEFAULT NULL,
  `total_extradiscount` decimal(12,2) DEFAULT NULL,
  `total_net` decimal(12,2) DEFAULT NULL,
  `cash` decimal(12,2) DEFAULT NULL,
  `card` decimal(12,2) DEFAULT NULL,
  `change` decimal(12,2) DEFAULT NULL,
  `total_amount_Words` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_invoice_no_unique` (`invoice_no`),
  UNIQUE KEY `sales_uuid_unique` (`uuid`),
  KEY `sales_due_date_index` (`due_date`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES (1,'d629af20-da61-446f-ac86-8895464d2ac0',0,'INV-0001',NULL,'Walk-in Customer',NULL,'booked',0,15,'2026-12-23',120.00,50000.40,0.00,50000.40,0.00,NULL,-50000.40,NULL,'2026-12-07 19:00:00','2026-12-08 16:33:11'),(2,'812cd675-2906-4829-a9b3-33c9f9142230',0,'INV-0002',NULL,'Walk-in Customer','ABC-ORDER-001 - Formal Shirts Order','booked',0,30,'2027-01-07',0.00,0.00,0.00,0.00,0.00,NULL,0.00,NULL,'2026-12-07 19:00:00','2026-12-08 16:42:03'),(3,'85fa17aa-2b71-499c-8e68-082d1ee00376',0,'INV-0003',NULL,'Walk-in Customer',NULL,'booked',0,NULL,NULL,0.00,0.00,0.00,0.00,0.00,NULL,0.00,NULL,'2026-12-07 19:00:00','2026-12-08 17:06:22'),(4,'9f495577-23b8-4703-8548-0c56558aa4c5',0,'INV-0004',NULL,'Walk-in Customer',NULL,'booked',0,NULL,NULL,0.00,0.00,0.00,0.00,0.00,NULL,0.00,NULL,'2026-12-07 19:00:00','2026-12-08 17:10:49'),(5,'d9e60412-e7ef-44b3-98e6-99f4015afea1',0,'INV-0005',NULL,'Walk-in Customer',NULL,'booked',0,NULL,NULL,0.00,0.00,0.00,0.00,0.00,NULL,0.00,NULL,'2026-12-07 19:00:00','2026-12-08 17:17:10'),(6,'f6976687-70d9-4b49-acad-336c7899d514',0,'INV-0006',NULL,'Walk-in Customer',NULL,'booked',0,NULL,NULL,0.00,0.00,0.00,0.00,0.00,NULL,0.00,NULL,'2026-12-07 19:00:00','2026-12-08 17:22:14'),(7,'1455b357-5fed-4f9f-ad20-f38976a2ea7f',0,'INV-0007',NULL,'Walk-in Customer',NULL,'booked',0,NULL,NULL,0.00,0.00,0.00,0.00,0.00,NULL,0.00,NULL,'2026-12-07 19:00:00','2026-12-08 17:23:54'),(8,'56941d03-b074-4d14-b58b-d7792271396c',0,'INV-0008',NULL,'Walk-in Customer',NULL,'booked',0,NULL,NULL,0.00,0.00,0.00,0.00,0.00,NULL,0.00,NULL,'2026-12-07 19:00:00','2026-12-08 17:36:05');
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_officers`
--

DROP TABLE IF EXISTS `sales_officers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sales_officers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `name_urdu` text DEFAULT NULL,
  `mobile` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_officers`
--

LOCK TABLES `sales_officers` WRITE;
/*!40000 ALTER TABLE `sales_officers` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_officers` ENABLE KEYS */;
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
INSERT INTO `sessions` VALUES ('2xY1ZNxOWcbsAeGEiAhpNQBAB2yxvNZhwAkSH7Nw',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiVDY5b2pHVkYxSnVCU1JWbGs4b3lFRngwemdOWG5HWUw1aE81V0NFTyI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9zYWxlcy84L2RjLXRoZXJtYWwiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO30=',1796757050);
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
  `value` text DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'string',
  `group` varchar(255) NOT NULL DEFAULT 'general',
  `label` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'company_name','Three Stars Medical','string','company','Company Name','Official company name displayed on invoices and reports','2026-12-08 15:53:31','2026-12-08 15:53:31'),(2,'company_address','','text','company','Company Address','Full company address','2026-12-08 15:53:31','2026-12-08 15:53:31'),(3,'company_phone','','string','company','Phone Number','Primary contact number','2026-12-08 15:53:31','2026-12-08 15:53:31'),(4,'currency_symbol','PKR','string','company','Currency Symbol','Currency used in the system','2026-12-08 15:53:31','2026-12-08 15:53:31'),(5,'debt_warning_days','7','integer','sales','Debt Warning Days','Number of days after which a warning notification is sent for unpaid invoices','2026-12-08 15:53:31','2026-12-08 15:53:31'),(6,'debt_critical_days','10','integer','sales','Debt Critical Days','Number of days after which a critical notification is sent for unpaid invoices','2026-12-08 15:53:31','2026-12-08 15:53:31'),(7,'invoice_terms','Payment due within 30 days. Late payments may incur additional charges.','text','sales','Invoice Terms & Conditions','Default terms and conditions displayed on invoices','2026-12-08 15:53:31','2026-12-08 15:53:31'),(8,'low_stock_threshold','10','integer','inventory','Low Stock Threshold','Minimum quantity before low stock warning','2026-12-08 15:53:31','2026-12-08 15:53:31'),(9,'expiry_alert_days','30','integer','inventory','Expiry Alert Days','Number of days before expiry to show warning','2026-12-08 15:53:31','2026-12-08 15:53:31'),(10,'facebook_link',NULL,'string','company','Facebook Link','Facebook page URL for receipts','2026-12-08 15:53:36','2026-12-08 15:53:36'),(11,'tiktok_link',NULL,'string','company','TikTok Link','TikTok profile URL for receipts','2026-12-08 15:53:36','2026-12-08 15:53:36'),(12,'instagram_link',NULL,'string','company','Instagram Link','Instagram profile URL for receipts','2026-12-08 15:53:36','2026-12-08 15:53:36'),(13,'website_link',NULL,'string','company','Website Link','Website URL for receipts','2026-12-08 15:53:36','2026-12-08 15:53:36');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_adjustments`
--

DROP TABLE IF EXISTS `stock_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_adjustments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `warehouse_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `variant_key` varchar(255) DEFAULT NULL,
  `variant_name` varchar(255) DEFAULT NULL,
  `type` enum('add','subtract','set') NOT NULL DEFAULT 'add',
  `qty` decimal(12,2) NOT NULL DEFAULT 0.00,
  `old_stock` decimal(12,2) NOT NULL DEFAULT 0.00,
  `new_stock` decimal(12,2) NOT NULL DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_adjustments_user_id_foreign` (`user_id`),
  KEY `stock_adjustments_warehouse_id_foreign` (`warehouse_id`),
  KEY `stock_adjustments_product_id_foreign` (`product_id`),
  CONSTRAINT `stock_adjustments_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_adjustments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `stock_adjustments_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_adjustments`
--

LOCK TABLES `stock_adjustments` WRITE;
/*!40000 ALTER TABLE `stock_adjustments` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `type` enum('in','out','assembly_in','assembly_out','adjustment') NOT NULL,
  `qty` decimal(12,3) NOT NULL,
  `ref_type` varchar(255) DEFAULT NULL,
  `ref_id` bigint(20) unsigned DEFAULT NULL,
  `ref_uuid` varchar(255) DEFAULT NULL,
  `is_auto_pluck` tinyint(4) NOT NULL DEFAULT 0,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sm_product_created` (`product_id`,`created_at`),
  KEY `stock_movements_ref_uuid_index` (`ref_uuid`),
  CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES (1,1,'in',10.000,'PURCHASE',1,NULL,0,'Purchase Confirmed','2026-12-08 17:03:35','2026-12-08 17:03:35'),(2,1,'in',20000000.000,'PURCHASE',2,NULL,0,'Purchase Confirmed','2026-12-08 17:05:11','2026-12-08 17:05:11');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfers`
--

DROP TABLE IF EXISTS `stock_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_transfers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `from_warehouse_id` bigint(20) unsigned NOT NULL,
  `to_warehouse_id` bigint(20) unsigned DEFAULT NULL,
  `to_shop` tinyint(1) NOT NULL DEFAULT 0,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_transfers_from_warehouse_id_foreign` (`from_warehouse_id`),
  KEY `stock_transfers_to_warehouse_id_foreign` (`to_warehouse_id`),
  KEY `stock_transfers_product_id_foreign` (`product_id`),
  CONSTRAINT `stock_transfers_from_warehouse_id_foreign` FOREIGN KEY (`from_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfers_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfers_to_warehouse_id_foreign` FOREIGN KEY (`to_warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfers`
--

LOCK TABLES `stock_transfers` WRITE;
/*!40000 ALTER TABLE `stock_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stocks`
--

DROP TABLE IF EXISTS `stocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stocks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` bigint(20) unsigned NOT NULL,
  `warehouse_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  `reserved_qty` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stocks_unique_triplet` (`branch_id`,`warehouse_id`,`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stocks`
--

LOCK TABLES `stocks` WRITE;
/*!40000 ALTER TABLE `stocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `stocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subcategories`
--

DROP TABLE IF EXISTS `subcategories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subcategories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subcategories_category_id_foreign` (`category_id`),
  CONSTRAINT `subcategories_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subcategories`
--

LOCK TABLES `subcategories` WRITE;
/*!40000 ALTER TABLE `subcategories` DISABLE KEYS */;
INSERT INTO `subcategories` VALUES (1,'Fan',1,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(2,'ceiling  Fan',1,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(3,'Pedestal  Fan',1,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(4,'Fridge',1,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(5,'Air-Condition(AC)',1,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(6,'Washing Machine',1,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(7,'Microwave Oven',1,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(8,'Drill Machine',2,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(9,'Grinder',2,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(10,'Lathe Machine',2,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(11,'Milling Machine',2,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(12,'Shaper Machine',2,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(13,'Hammer',3,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(14,'Screwdriver',3,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(15,'Wrench',3,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(16,'Pliers',3,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(17,'Tape Measure',3,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(18,'Pipe',4,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(19,'Faucet',4,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(20,'Valve',4,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(21,'Toilet',4,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(22,'Sink',4,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(23,'Nails',5,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(24,'Screws',5,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(25,'Bolts',5,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(26,'Hinges',5,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(27,'Brackets',5,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(28,'Light',6,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(29,'Switch',6,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(30,'Wire',6,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(31,'Cable',6,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(32,'Engine Oil',7,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(33,'Brake Pads',7,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(34,'Tires',7,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(35,'Batteries',7,'2026-12-08 15:54:35','2026-12-08 15:54:35'),(36,'Filters',7,'2026-12-08 15:54:35','2026-12-08 15:54:35');
/*!40000 ALTER TABLE `subcategories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `suppliers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `phone` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `ntn_number` varchar(255) DEFAULT NULL,
  `payment_terms` varchar(255) DEFAULT NULL,
  `credit_limit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `opening_balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_notifications`
--

DROP TABLE IF EXISTS `system_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'info',
  `source_id` bigint(20) unsigned DEFAULT NULL,
  `source_type` varchar(255) DEFAULT NULL,
  `action_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `system_notifications_user_id_is_read_index` (`user_id`,`is_read`),
  KEY `system_notifications_type_created_at_index` (`type`,`created_at`),
  CONSTRAINT `system_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_notifications`
--

LOCK TABLES `system_notifications` WRITE;
/*!40000 ALTER TABLE `system_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `system_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'string',
  `group` varchar(255) NOT NULL DEFAULT 'general',
  `label` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES (1,'return_deadline_days','30','integer','returns','Return Deadline (Days)','Number of days customers have to return items after purchase. Set to 0 to disable returns.','2026-12-08 15:53:33','2026-12-08 15:53:33'),(2,'return_require_approval','1','boolean','returns','Require Manager Approval','If enabled, all returns must be approved by a manager before processing.','2026-12-08 15:53:33','2026-12-08 15:53:33'),(3,'return_auto_approve_threshold','0','integer','returns','Auto-Approve Threshold','Returns under this amount will be auto-approved. Set to 0 to disable auto-approval.','2026-12-08 15:53:33','2026-12-08 15:53:33');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transports`
--

DROP TABLE IF EXISTS `transports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_or_user_id` bigint(20) unsigned DEFAULT NULL,
  `company_name` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `name_ur` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `mobile` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `address_ur` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transports`
--

LOCK TABLES `transports` WRITE;
/*!40000 ALTER TABLE `transports` DISABLE KEYS */;
/*!40000 ALTER TABLE `transports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `units`
--

DROP TABLE IF EXISTS `units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `units` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `short_code` varchar(50) DEFAULT NULL,
  `unit_type` varchar(50) DEFAULT NULL,
  `base_unit` bigint(20) unsigned DEFAULT NULL,
  `conversion_factor` decimal(15,4) DEFAULT 1.0000,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `units_base_unit_foreign` (`base_unit`),
  CONSTRAINT `units_base_unit_foreign` FOREIGN KEY (`base_unit`) REFERENCES `units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `units`
--

LOCK TABLES `units` WRITE;
/*!40000 ALTER TABLE `units` DISABLE KEYS */;
INSERT INTO `units` VALUES (1,'Piece',NULL,NULL,NULL,1.0000,1,'2026-12-08 15:54:35','2026-12-08 15:54:35');
/*!40000 ALTER TABLE `units` ENABLE KEYS */;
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
  `can_approve_returns` tinyint(1) NOT NULL DEFAULT 0,
  `can_approve_past_deadline_returns` tinyint(1) NOT NULL DEFAULT 0,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `usertype` varchar(255) NOT NULL DEFAULT 'admin',
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Super Admin','admin@admin.com',0,0,NULL,'admin','$2y$12$saE/2W4pufcmChXM1gczC.FIxMrWMMBj05Igw3j/KjN7P.PXxjUQ6',NULL,'2026-12-08 15:54:38','2026-12-08 15:54:38');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `v_stock_onhand`
--

DROP TABLE IF EXISTS `v_stock_onhand`;
/*!50001 DROP VIEW IF EXISTS `v_stock_onhand`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_stock_onhand` AS SELECT
 1 AS `product_id`,
  1 AS `onhand_qty` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `vendor_bilties`
--

DROP TABLE IF EXISTS `vendor_bilties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vendor_bilties` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `vendor_id` bigint(20) unsigned NOT NULL,
  `purchase_id` bigint(20) unsigned DEFAULT NULL,
  `bilty_no` varchar(255) DEFAULT NULL,
  `vehicle_no` varchar(255) DEFAULT NULL,
  `transporter_name` varchar(255) DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vendor_bilties_vendor_id_foreign` (`vendor_id`),
  KEY `vendor_bilties_purchase_id_foreign` (`purchase_id`),
  CONSTRAINT `vendor_bilties_purchase_id_foreign` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `vendor_bilties_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vendor_bilties`
--

LOCK TABLES `vendor_bilties` WRITE;
/*!40000 ALTER TABLE `vendor_bilties` DISABLE KEYS */;
/*!40000 ALTER TABLE `vendor_bilties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vendor_ledgers`
--

DROP TABLE IF EXISTS `vendor_ledgers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vendor_ledgers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_or_user_id` text NOT NULL,
  `vendor_id` bigint(20) unsigned NOT NULL,
  `opening_balance` text NOT NULL,
  `previous_balance` text NOT NULL,
  `closing_balance` text NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vendor_ledgers_vendor_id_foreign` (`vendor_id`),
  CONSTRAINT `vendor_ledgers_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vendor_ledgers`
--

LOCK TABLES `vendor_ledgers` WRITE;
/*!40000 ALTER TABLE `vendor_ledgers` DISABLE KEYS */;
INSERT INTO `vendor_ledgers` VALUES (1,'1',1,'3750','3750','7500003750','2026-12-08 17:03:28','2026-12-08 17:05:11',NULL);
/*!40000 ALTER TABLE `vendor_ledgers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vendor_payments`
--

DROP TABLE IF EXISTS `vendor_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vendor_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `vendor_id` bigint(20) unsigned NOT NULL,
  `admin_or_user_id` bigint(20) unsigned NOT NULL,
  `payment_date` date DEFAULT NULL,
  `amount` decimal(12,2) DEFAULT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vendor_payments_vendor_id_foreign` (`vendor_id`),
  CONSTRAINT `vendor_payments_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vendor_payments`
--

LOCK TABLES `vendor_payments` WRITE;
/*!40000 ALTER TABLE `vendor_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `vendor_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vendors`
--

DROP TABLE IF EXISTS `vendors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vendors` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `ntn_number` varchar(255) DEFAULT NULL,
  `payment_terms` varchar(255) DEFAULT NULL,
  `credit_limit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `opening_balance` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vendors`
--

LOCK TABLES `vendors` WRITE;
/*!40000 ALTER TABLE `vendors` DISABLE KEYS */;
INSERT INTO `vendors` VALUES (1,'moiz',NULL,NULL,NULL,NULL,NULL,NULL,NULL,0.00,'0',1,'2026-12-08 17:03:28','2026-12-08 17:03:28',NULL);
/*!40000 ALTER TABLE `vendors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `voucher_details`
--

DROP TABLE IF EXISTS `voucher_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `voucher_details` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `voucher_master_id` bigint(20) unsigned NOT NULL,
  `account_id` bigint(20) unsigned NOT NULL,
  `debit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `credit` decimal(15,2) NOT NULL DEFAULT 0.00,
  `narration` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `voucher_details_voucher_master_id_foreign` (`voucher_master_id`),
  KEY `voucher_details_account_id_foreign` (`account_id`),
  CONSTRAINT `voucher_details_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  CONSTRAINT `voucher_details_voucher_master_id_foreign` FOREIGN KEY (`voucher_master_id`) REFERENCES `voucher_masters` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `voucher_details`
--

LOCK TABLES `voucher_details` WRITE;
/*!40000 ALTER TABLE `voucher_details` DISABLE KEYS */;
INSERT INTO `voucher_details` VALUES (1,1,2,3750.00,0.00,'Purchase Invoice #PUR-001','2026-12-08 17:03:35','2026-12-08 17:03:35'),(2,1,1,0.00,3750.00,'Payable to Vendor moiz','2026-12-08 17:03:35','2026-12-08 17:03:35'),(3,2,2,7500000000.00,0.00,'Purchase Invoice #PUR-002','2026-12-08 17:05:11','2026-12-08 17:05:11'),(4,2,1,0.00,7500000000.00,'Payable to Vendor moiz','2026-12-08 17:05:11','2026-12-08 17:05:11');
/*!40000 ALTER TABLE `voucher_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `voucher_masters`
--

DROP TABLE IF EXISTS `voucher_masters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `voucher_masters` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `voucher_type` enum('receipt','payment','expense','journal','contra') NOT NULL,
  `status` enum('draft','posted','cancelled') NOT NULL DEFAULT 'draft',
  `voucher_no` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `fiscal_year` varchar(255) DEFAULT NULL,
  `party_type` varchar(255) DEFAULT NULL,
  `party_id` bigint(20) unsigned DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `total_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `posted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `voucher_masters_voucher_no_unique` (`voucher_no`),
  KEY `voucher_masters_party_type_party_id_index` (`party_type`,`party_id`),
  KEY `voucher_masters_voucher_type_index` (`voucher_type`),
  KEY `voucher_masters_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `voucher_masters`
--

LOCK TABLES `voucher_masters` WRITE;
/*!40000 ALTER TABLE `voucher_masters` DISABLE KEYS */;
INSERT INTO `voucher_masters` VALUES (1,'journal','posted','JV-2026-0001','2026-12-08','2025-2026','App\\Models\\Vendor',1,'Purchase Voucher #PUR-001',3750.00,1,NULL,'2026-12-08 17:03:35','2026-12-08 17:03:35'),(2,'journal','posted','JV-2026-0002','2026-12-08','2025-2026','App\\Models\\Vendor',1,'Purchase Voucher #PUR-002',7500000000.00,1,NULL,'2026-12-08 17:05:11','2026-12-08 17:05:11');
/*!40000 ALTER TABLE `voucher_masters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vouchers`
--

DROP TABLE IF EXISTS `vouchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vouchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `voucher_type` varchar(255) NOT NULL,
  `sales_officer` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `type` varchar(255) NOT NULL,
  `person` varchar(255) NOT NULL,
  `sub_head` varchar(255) NOT NULL,
  `narration` text DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `status` enum('draft','posted') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vouchers`
--

LOCK TABLES `vouchers` WRITE;
/*!40000 ALTER TABLE `vouchers` DISABLE KEYS */;
/*!40000 ALTER TABLE `vouchers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouse_stocks`
--

DROP TABLE IF EXISTS `warehouse_stocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `warehouse_stocks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `warehouse_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `total_pieces` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `warehouse_stocks_warehouse_id_foreign` (`warehouse_id`),
  KEY `warehouse_stocks_product_id_foreign` (`product_id`),
  CONSTRAINT `warehouse_stocks_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `warehouse_stocks_warehouse_id_foreign` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouse_stocks`
--

LOCK TABLES `warehouse_stocks` WRITE;
/*!40000 ALTER TABLE `warehouse_stocks` DISABLE KEYS */;
INSERT INTO `warehouse_stocks` VALUES (1,1,1,1666668,20000010.0000,NULL,'2026-12-08 17:03:35','2026-12-08 17:05:11');
/*!40000 ALTER TABLE `warehouse_stocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouses`
--

DROP TABLE IF EXISTS `warehouses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `warehouses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `branch_id` bigint(20) unsigned DEFAULT NULL,
  `warehouse_name` varchar(255) DEFAULT NULL,
  `creater_id` bigint(20) unsigned DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `warehouses_creater_id_index` (`creater_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouses`
--

LOCK TABLES `warehouses` WRITE;
/*!40000 ALTER TABLE `warehouses` DISABLE KEYS */;
INSERT INTO `warehouses` VALUES (1,1,'Main Store',1,'Karachi','Main stock storage','2026-12-08 15:54:35','2026-12-08 15:54:35',NULL),(2,1,'Branch A',1,'Lahore','North region store','2026-12-08 15:54:35','2026-12-08 15:54:35',NULL),(3,1,'Branch B',1,'Islamabad','Capital branch','2026-12-08 15:54:35','2026-12-08 15:54:35',NULL);
/*!40000 ALTER TABLE `warehouses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `zones`
--

DROP TABLE IF EXISTS `zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `zones` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `zone` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `zones`
--

LOCK TABLES `zones` WRITE;
/*!40000 ALTER TABLE `zones` DISABLE KEYS */;
/*!40000 ALTER TABLE `zones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'binsult1_sidaz_hyd_upd'
--

--
-- Dumping routines for database 'binsult1_sidaz_hyd_upd'
--

--
-- Current Database: `binsult1_sidaz_hyd_upd`
--

USE `binsult1_sidaz_hyd_upd`;

--
-- Final view structure for view `v_stock_onhand`
--

/*!50001 DROP VIEW IF EXISTS `v_stock_onhand`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_stock_onhand` AS select `stock_movements`.`product_id` AS `product_id`,round(coalesce(sum(case when `stock_movements`.`type` in ('in','assembly_in') then abs(`stock_movements`.`qty`) when `stock_movements`.`type` in ('out','assembly_out') then -abs(`stock_movements`.`qty`) when `stock_movements`.`type` = 'adjustment' then `stock_movements`.`qty` else 0 end),0),3) AS `onhand_qty` from `stock_movements` group by `stock_movements`.`product_id` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-09  0:12:05
