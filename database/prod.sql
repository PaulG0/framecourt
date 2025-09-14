/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.14-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: 127.0.0.1    Database: framecourt
-- ------------------------------------------------------
-- Server version	10.11.14-MariaDB-0+deb12u2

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
-- Table structure for table `Business__Invoice`
--

DROP TABLE IF EXISTS `Business__Invoice`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__Invoice` (
  `Id_Business__Invoice` int(11) NOT NULL AUTO_INCREMENT,
  `Id_Business__address` int(11) NOT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  `Id_Business__address_1` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__Invoice`),
  KEY `Id_Business__address` (`Id_Business__address`),
  KEY `Id_Business__customers` (`Id_Business__customers`),
  KEY `Id_Business__address_1` (`Id_Business__address_1`),
  CONSTRAINT `Business__Invoice_ibfk_1` FOREIGN KEY (`Id_Business__address`) REFERENCES `Business__address` (`Id_Business__address`),
  CONSTRAINT `Business__Invoice_ibfk_2` FOREIGN KEY (`Id_Business__customers`) REFERENCES `Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__Invoice_ibfk_3` FOREIGN KEY (`Id_Business__address_1`) REFERENCES `Business__address` (`Id_Business__address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__address`
--

DROP TABLE IF EXISTS `Business__address`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__address` (
  `Id_Business__address` int(11) NOT NULL AUTO_INCREMENT,
  `country` varchar(100) DEFAULT NULL,
  `city` varchar(200) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `additional_address` varchar(100) DEFAULT NULL,
  `cp` varchar(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__address`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__address_customers`
--

DROP TABLE IF EXISTS `Business__address_customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__address_customers` (
  `Id_Business__customers` int(11) NOT NULL,
  `Id_Business__address` int(11) NOT NULL,
  `default_address` tinyint(4) NOT NULL,
  PRIMARY KEY (`Id_Business__customers`,`Id_Business__address`),
  KEY `Id_Business__address` (`Id_Business__address`),
  CONSTRAINT `Business__address_customers_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__address_customers_ibfk_2` FOREIGN KEY (`Id_Business__address`) REFERENCES `Business__address` (`Id_Business__address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__constructor`
--

DROP TABLE IF EXISTS `Business__constructor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__constructor` (
  `Id_Business__constructor` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(250) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__constructor`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customer_folder`
--

DROP TABLE IF EXISTS `Business__customer_folder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customer_folder` (
  `Id_Business__customer_folder` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  `Id_Business__customer_folder_parent` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__customer_folder`),
  KEY `Id_Business__customers` (`Id_Business__customers`),
  KEY `Id_Business__customer_folder_parent` (`Id_Business__customer_folder_parent`),
  CONSTRAINT `Business__customer_folder_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__customer_folder_ibfk_2` FOREIGN KEY (`Id_Business__customer_folder_parent`) REFERENCES `Business__customer_folder` (`Id_Business__customer_folder`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customers`
--

DROP TABLE IF EXISTS `Business__customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customers` (
  `Id_Business__customers` int(11) NOT NULL AUTO_INCREMENT,
  `creation_date` datetime DEFAULT NULL,
  PRIMARY KEY (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customers_file`
--

DROP TABLE IF EXISTS `Business__customers_file`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customers_file` (
  `Id_Business__customers_pro_file` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `private_name` text DEFAULT NULL,
  `date_creation` datetime DEFAULT NULL,
  `date_validate` date DEFAULT NULL,
  `file_key` text DEFAULT NULL,
  `protect_level` tinyint(4) DEFAULT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_file`),
  KEY `Id_Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__customers_file_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `Business__customers` (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customers_legal_status`
--

DROP TABLE IF EXISTS `Business__customers_legal_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customers_legal_status` (
  `Id_Business__customers_pro_type` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `fullname` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_type`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customers_private`
--

DROP TABLE IF EXISTS `Business__customers_private`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customers_private` (
  `Id_Business__customers_private` int(11) NOT NULL AUTO_INCREMENT,
  `firstname` varchar(100) DEFAULT NULL,
  `lastname` varchar(100) DEFAULT NULL,
  `birthday` varchar(50) DEFAULT NULL,
  `mail` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_private`),
  UNIQUE KEY `Id_Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__customers_private_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `Business__customers` (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customers_pro`
--

DROP TABLE IF EXISTS `Business__customers_pro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customers_pro` (
  `Id_Business__customers_pro` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `vat_number` varchar(30) DEFAULT NULL,
  `siret` varchar(14) DEFAULT NULL,
  `siren` varchar(9) DEFAULT NULL,
  `Id_Business__customers_pro_type` int(11) DEFAULT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro`),
  UNIQUE KEY `Id_Business__customers` (`Id_Business__customers`),
  KEY `Id_Business__customers_pro_type` (`Id_Business__customers_pro_type`),
  CONSTRAINT `Business__customers_pro_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro_type`) REFERENCES `Business__customers_legal_status` (`Id_Business__customers_pro_type`),
  CONSTRAINT `Business__customers_pro_ibfk_2` FOREIGN KEY (`Id_Business__customers`) REFERENCES `Business__customers` (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customers_pro_contact`
--

DROP TABLE IF EXISTS `Business__customers_pro_contact`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customers_pro_contact` (
  `Id_Business__customers_pro_contact` int(11) NOT NULL AUTO_INCREMENT,
  `firstname` varchar(100) DEFAULT NULL,
  `lastname` varchar(100) DEFAULT NULL,
  `mail` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_contact`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customers_pro_contact_info`
--

DROP TABLE IF EXISTS `Business__customers_pro_contact_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customers_pro_contact_info` (
  `Id_Business__customers_pro` int(11) NOT NULL,
  `Id_Business__customers_pro_contact` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro`,`Id_Business__customers_pro_contact`) USING BTREE,
  KEY `Id_Business__customers_pro_contact` (`Id_Business__customers_pro_contact`),
  CONSTRAINT `Business__customers_pro_contact_info_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro`) REFERENCES `Business__customers_pro` (`Id_Business__customers_pro`),
  CONSTRAINT `Business__customers_pro_contact_info_ibfk_2` FOREIGN KEY (`Id_Business__customers_pro_contact`) REFERENCES `Business__customers_pro_contact` (`Id_Business__customers_pro_contact`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customers_pro_data_addon`
--

DROP TABLE IF EXISTS `Business__customers_pro_data_addon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customers_pro_data_addon` (
  `Id_Business__customers_pro_data__addon` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `data_value` text DEFAULT NULL,
  `date_creation` date DEFAULT NULL,
  `Id_Business__type_data_addon` int(11) DEFAULT NULL,
  `Id_Business__customers_pro` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_data__addon`),
  KEY `Id_Business__type_data_addon` (`Id_Business__type_data_addon`),
  KEY `Id_Business__customers_pro` (`Id_Business__customers_pro`),
  CONSTRAINT `Business__customers_pro_data_addon_ibfk_1` FOREIGN KEY (`Id_Business__type_data_addon`) REFERENCES `Business__type_data_addon` (`Id_Business__type_data_addon`),
  CONSTRAINT `Business__customers_pro_data_addon_ibfk_2` FOREIGN KEY (`Id_Business__customers_pro`) REFERENCES `Business__customers_pro` (`Id_Business__customers_pro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__customers_property`
--

DROP TABLE IF EXISTS `Business__customers_property`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__customers_property` (
  `Id_Business__customers_pro` int(11) NOT NULL,
  `Id_Business__customers_pro_contact` int(11) NOT NULL,
  `percent_action` decimal(10,0) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro`,`Id_Business__customers_pro_contact`) USING BTREE,
  CONSTRAINT `Business__customers_property_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro`) REFERENCES `Business__customers_pro` (`Id_Business__customers_pro`),
  CONSTRAINT `Business__customers_property_ibfk_3` FOREIGN KEY (`Id_Business__customers_pro_contact`) REFERENCES `Business__customers_pro_contact` (`Id_Business__customers_pro_contact`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__cutomers_link_compagny`
--

DROP TABLE IF EXISTS `Business__cutomers_link_compagny`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__cutomers_link_compagny` (
  `Id_Business__customers` int(11) NOT NULL,
  `Id_compagny` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers`,`Id_compagny`),
  KEY `Id_compagny` (`Id_compagny`),
  CONSTRAINT `Business__cutomers_link_compagny_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__cutomers_link_compagny_ibfk_2` FOREIGN KEY (`Id_compagny`) REFERENCES `Users__compagny` (`Id_compagny`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__estimate`
--

DROP TABLE IF EXISTS `Business__estimate`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__estimate` (
  `Id_Business__estimate` int(11) NOT NULL AUTO_INCREMENT,
  `date_creation` datetime DEFAULT NULL,
  `Id_Business__customers` int(11) DEFAULT NULL,
  `Id_Business__Invoice` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__estimate`),
  KEY `Id_Business__customers` (`Id_Business__customers`),
  KEY `Id_Business__Invoice` (`Id_Business__Invoice`),
  CONSTRAINT `Business__estimate_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__estimate_ibfk_2` FOREIGN KEY (`Id_Business__Invoice`) REFERENCES `Business__Invoice` (`Id_Business__Invoice`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__estimate_contain_product`
--

DROP TABLE IF EXISTS `Business__estimate_contain_product`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__estimate_contain_product` (
  `Id_Business__estimate` int(11) NOT NULL,
  `Id_Business__product` int(11) NOT NULL,
  `quantity` decimal(19,6) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__estimate`,`Id_Business__product`),
  KEY `Id_Business__product` (`Id_Business__product`),
  CONSTRAINT `Business__estimate_contain_product_ibfk_1` FOREIGN KEY (`Id_Business__estimate`) REFERENCES `Business__estimate` (`Id_Business__estimate`),
  CONSTRAINT `Business__estimate_contain_product_ibfk_2` FOREIGN KEY (`Id_Business__product`) REFERENCES `Business__product` (`Id_Business__product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__estimate_link_compagny`
--

DROP TABLE IF EXISTS `Business__estimate_link_compagny`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__estimate_link_compagny` (
  `Id_compagny` int(11) NOT NULL,
  `Id_Business__estimate` int(11) NOT NULL,
  PRIMARY KEY (`Id_compagny`,`Id_Business__estimate`),
  KEY `Id_Business__estimate` (`Id_Business__estimate`),
  CONSTRAINT `Business__estimate_link_compagny_ibfk_1` FOREIGN KEY (`Id_compagny`) REFERENCES `Users__compagny` (`Id_compagny`),
  CONSTRAINT `Business__estimate_link_compagny_ibfk_2` FOREIGN KEY (`Id_Business__estimate`) REFERENCES `Business__estimate` (`Id_Business__estimate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__financial_institution`
--

DROP TABLE IF EXISTS `Business__financial_institution`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__financial_institution` (
  `Id_Business__financial_institution` int(11) NOT NULL AUTO_INCREMENT,
  `orias_number` varchar(20) DEFAULT NULL,
  `vat_number` varchar(30) DEFAULT NULL,
  `siren` varchar(9) DEFAULT NULL,
  `siret` varchar(14) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__financial_institution`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__financial_institution_address`
--

DROP TABLE IF EXISTS `Business__financial_institution_address`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__financial_institution_address` (
  `Id_Business__address` int(11) NOT NULL AUTO_INCREMENT,
  `country` varchar(100) DEFAULT NULL,
  `city` varchar(200) DEFAULT NULL,
  `address` varchar(200) DEFAULT NULL,
  `additional_address` varchar(100) DEFAULT NULL,
  `cp` int(11) DEFAULT NULL,
  `siege` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__financial_institution_address_linked`
--

DROP TABLE IF EXISTS `Business__financial_institution_address_linked`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__financial_institution_address_linked` (
  `Id_Business__financial_institution` int(11) NOT NULL,
  `Id_Business__address` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__financial_institution`,`Id_Business__address`),
  KEY `Id_Business__address` (`Id_Business__address`),
  CONSTRAINT `Business__financial_institution_address_linked_ibfk_1` FOREIGN KEY (`Id_Business__financial_institution`) REFERENCES `Business__financial_institution` (`Id_Business__financial_institution`),
  CONSTRAINT `Business__financial_institution_address_linked_ibfk_2` FOREIGN KEY (`Id_Business__address`) REFERENCES `Business__financial_institution_address` (`Id_Business__address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__invoice_link_compagny`
--

DROP TABLE IF EXISTS `Business__invoice_link_compagny`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__invoice_link_compagny` (
  `Id_compagny` int(11) NOT NULL,
  `Id_Business__Invoice` int(11) NOT NULL,
  PRIMARY KEY (`Id_compagny`,`Id_Business__Invoice`),
  KEY `Id_Business__Invoice` (`Id_Business__Invoice`),
  CONSTRAINT `Business__invoice_link_compagny_ibfk_1` FOREIGN KEY (`Id_compagny`) REFERENCES `Users__compagny` (`Id_compagny`),
  CONSTRAINT `Business__invoice_link_compagny_ibfk_2` FOREIGN KEY (`Id_Business__Invoice`) REFERENCES `Business__Invoice` (`Id_Business__Invoice`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__offer`
--

DROP TABLE IF EXISTS `Business__offer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__offer` (
  `Id_Business__offer` int(11) NOT NULL AUTO_INCREMENT,
  `date_received` date DEFAULT NULL,
  `date_end_offer` date DEFAULT NULL,
  `filename` varchar(250) DEFAULT NULL,
  `extension` varchar(50) DEFAULT NULL,
  `number_month` varchar(50) DEFAULT NULL,
  `mensuality` decimal(19,4) DEFAULT NULL,
  `Id_Business__financial_institution` int(11) NOT NULL,
  `Id_Business__project` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__offer`),
  KEY `Id_Business__financial_institution` (`Id_Business__financial_institution`),
  KEY `Id_Business__project` (`Id_Business__project`),
  CONSTRAINT `Business__offer_ibfk_1` FOREIGN KEY (`Id_Business__financial_institution`) REFERENCES `Business__financial_institution` (`Id_Business__financial_institution`),
  CONSTRAINT `Business__offer_ibfk_2` FOREIGN KEY (`Id_Business__project`) REFERENCES `Business__project` (`Id_Business__project`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__product`
--

DROP TABLE IF EXISTS `Business__product`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__product` (
  `Id_Business__product` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `price_ht` decimal(19,4) DEFAULT NULL,
  `descritption` text DEFAULT NULL,
  `Id_Business__vat` int(11) DEFAULT NULL,
  `Id_Business__product_type_quantity` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__product`),
  KEY `Id_Business__vat` (`Id_Business__vat`),
  KEY `Id_Business__product_type_quantity` (`Id_Business__product_type_quantity`),
  CONSTRAINT `Business__product_ibfk_1` FOREIGN KEY (`Id_Business__vat`) REFERENCES `Business__vat` (`Id_Business__vat`),
  CONSTRAINT `Business__product_ibfk_2` FOREIGN KEY (`Id_Business__product_type_quantity`) REFERENCES `Business__product_type_quantity` (`Id_Business__product_type_quantity`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__product_offer`
--

DROP TABLE IF EXISTS `Business__product_offer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__product_offer` (
  `Id_Business__product_tier` int(11) NOT NULL,
  `Id_Business__offer` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__product_tier`,`Id_Business__offer`),
  KEY `Id_Business__offer` (`Id_Business__offer`),
  CONSTRAINT `Business__product_offer_ibfk_1` FOREIGN KEY (`Id_Business__product_tier`) REFERENCES `Business__product_tier` (`Id_Business__product_tier`),
  CONSTRAINT `Business__product_offer_ibfk_2` FOREIGN KEY (`Id_Business__offer`) REFERENCES `Business__offer` (`Id_Business__offer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__product_tier`
--

DROP TABLE IF EXISTS `Business__product_tier`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__product_tier` (
  `Id_Business__product_tier` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(250) DEFAULT NULL,
  `price` decimal(19,4) DEFAULT NULL,
  `date_construction` date DEFAULT NULL,
  `Id_Business__vat` int(11) DEFAULT NULL,
  `Id_Business__constructor` int(11) DEFAULT NULL,
  `Id_Business_type_property` int(11) DEFAULT NULL,
  `Id_Business__type` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__product_tier`),
  KEY `Id_Business__vat` (`Id_Business__vat`),
  KEY `Id_Business__constructor` (`Id_Business__constructor`),
  KEY `Id_Business_type_property` (`Id_Business_type_property`),
  KEY `Id_Business__type` (`Id_Business__type`),
  CONSTRAINT `Business__product_tier_ibfk_1` FOREIGN KEY (`Id_Business__vat`) REFERENCES `Business__vat` (`Id_Business__vat`),
  CONSTRAINT `Business__product_tier_ibfk_2` FOREIGN KEY (`Id_Business__constructor`) REFERENCES `Business__constructor` (`Id_Business__constructor`),
  CONSTRAINT `Business__product_tier_ibfk_3` FOREIGN KEY (`Id_Business_type_property`) REFERENCES `Business__type_property` (`Id_Business_type_property`),
  CONSTRAINT `Business__product_tier_ibfk_4` FOREIGN KEY (`Id_Business__type`) REFERENCES `Business__type` (`Id_Business__type`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__product_type_quantity`
--

DROP TABLE IF EXISTS `Business__product_type_quantity`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__product_type_quantity` (
  `Id_Business__product_type_quantity` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `diminutive` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__product_type_quantity`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__project`
--

DROP TABLE IF EXISTS `Business__project`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__project` (
  `Id_Business__project` int(11) NOT NULL AUTO_INCREMENT,
  `name` text DEFAULT NULL,
  `date_creation` date DEFAULT NULL,
  `status` varchar(3) DEFAULT NULL,
  `Id_Business_project_final` int(11) DEFAULT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__project`),
  KEY `Id_Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__project_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `Business__customers` (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__project_file`
--

DROP TABLE IF EXISTS `Business__project_file`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__project_file` (
  `Id_Business__project_file` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `private_name` text DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `date_validate` date DEFAULT NULL,
  `file_key` text DEFAULT NULL,
  `protect_level` tinyint(4) DEFAULT 0,
  `Id_Business__project_folder` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__project_file`),
  KEY `Id_Business__project_folder` (`Id_Business__project_folder`),
  CONSTRAINT `Business__project_file_ibfk_1` FOREIGN KEY (`Id_Business__project_folder`) REFERENCES `Business__project_folder` (`Id_Business__project_folder`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__project_file_link`
--

DROP TABLE IF EXISTS `Business__project_file_link`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__project_file_link` (
  `Id_Business__project` int(11) NOT NULL,
  `Id_Business__project_file` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__project`,`Id_Business__project_file`),
  KEY `Id_Business__project_file` (`Id_Business__project_file`),
  CONSTRAINT `Business__project_file_link_ibfk_1` FOREIGN KEY (`Id_Business__project`) REFERENCES `Business__project` (`Id_Business__project`),
  CONSTRAINT `Business__project_file_link_ibfk_2` FOREIGN KEY (`Id_Business__project_file`) REFERENCES `Business__project_file` (`Id_Business__project_file`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__project_folder`
--

DROP TABLE IF EXISTS `Business__project_folder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__project_folder` (
  `Id_Business__project_folder` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `Id_Business__project` int(11) NOT NULL,
  `Id_Business__project_folder_parent` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__project_folder`),
  KEY `Id_Business__project` (`Id_Business__project`),
  KEY `Id_Business__project_folder_parent` (`Id_Business__project_folder_parent`),
  CONSTRAINT `Business__project_folder_ibfk_1` FOREIGN KEY (`Id_Business__project`) REFERENCES `Business__project` (`Id_Business__project`),
  CONSTRAINT `Business__project_folder_ibfk_2` FOREIGN KEY (`Id_Business__project_folder_parent`) REFERENCES `Business__project_folder` (`Id_Business__project_folder`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__project_product`
--

DROP TABLE IF EXISTS `Business__project_product`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__project_product` (
  `Id_Business__project` int(11) NOT NULL,
  `Id_Business__product_tier` int(11) NOT NULL,
  `quantity` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__project`,`Id_Business__product_tier`),
  KEY `Id_Business__product_tier` (`Id_Business__product_tier`),
  CONSTRAINT `Business__project_product_ibfk_1` FOREIGN KEY (`Id_Business__project`) REFERENCES `Business__project` (`Id_Business__project`),
  CONSTRAINT `Business__project_product_ibfk_2` FOREIGN KEY (`Id_Business__product_tier`) REFERENCES `Business__product_tier` (`Id_Business__product_tier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__service_customers_pro`
--

DROP TABLE IF EXISTS `Business__service_customers_pro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__service_customers_pro` (
  `Id_Business__customers_pro_contact` int(11) NOT NULL,
  `Id_service_pro` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_contact`,`Id_service_pro`),
  KEY `Id_service_pro` (`Id_service_pro`),
  CONSTRAINT `Business__service_customers_pro_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro_contact`) REFERENCES `Business__customers_pro_contact` (`Id_Business__customers_pro_contact`),
  CONSTRAINT `Business__service_customers_pro_ibfk_2` FOREIGN KEY (`Id_service_pro`) REFERENCES `Business__service_pro` (`Id_service_pro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__service_pro`
--

DROP TABLE IF EXISTS `Business__service_pro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__service_pro` (
  `Id_service_pro` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `mail` text DEFAULT NULL,
  `Id_Business__customers_pro` int(11) NOT NULL,
  PRIMARY KEY (`Id_service_pro`),
  KEY `Id_Business__customers_pro` (`Id_Business__customers_pro`),
  CONSTRAINT `Business__service_pro_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro`) REFERENCES `Business__customers_pro` (`Id_Business__customers_pro`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__type`
--

DROP TABLE IF EXISTS `Business__type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__type` (
  `Id_Business__type` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__type`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__type_data_addon`
--

DROP TABLE IF EXISTS `Business__type_data_addon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__type_data_addon` (
  `Id_Business__type_data_addon` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__type_data_addon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__type_data_master`
--

DROP TABLE IF EXISTS `Business__type_data_master`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__type_data_master` (
  `Id_Business__type_data_addon` int(11) NOT NULL,
  `Id_Business__type_data_addon_1` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__type_data_addon`,`Id_Business__type_data_addon_1`),
  KEY `Id_Business__type_data_addon_1` (`Id_Business__type_data_addon_1`),
  CONSTRAINT `Business__type_data_master_ibfk_1` FOREIGN KEY (`Id_Business__type_data_addon`) REFERENCES `Business__type_data_addon` (`Id_Business__type_data_addon`),
  CONSTRAINT `Business__type_data_master_ibfk_2` FOREIGN KEY (`Id_Business__type_data_addon_1`) REFERENCES `Business__type_data_addon` (`Id_Business__type_data_addon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__type_property`
--

DROP TABLE IF EXISTS `Business__type_property`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__type_property` (
  `Id_Business_type_property` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_Business_type_property`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business__vat`
--

DROP TABLE IF EXISTS `Business__vat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business__vat` (
  `Id_Business__vat` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `vat_value` decimal(19,4) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__vat`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Business_customer_file_folder_link`
--

DROP TABLE IF EXISTS `Business_customer_file_folder_link`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Business_customer_file_folder_link` (
  `Id_Business__customers_pro_file` int(11) NOT NULL,
  `Id_Business__customer_folder` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_file`,`Id_Business__customer_folder`),
  KEY `Id_Business__customer_folder` (`Id_Business__customer_folder`),
  CONSTRAINT `Business_customer_file_folder_link_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro_file`) REFERENCES `Business__customers_file` (`Id_Business__customers_pro_file`),
  CONSTRAINT `Business_customer_file_folder_link_ibfk_2` FOREIGN KEY (`Id_Business__customer_folder`) REFERENCES `Business__customer_folder` (`Id_Business__customer_folder`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Core__menu_module`
--

DROP TABLE IF EXISTS `Core__menu_module`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Core__menu_module` (
  `Id_Core__menu_module` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `text_color` varchar(50) DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `level` int(11) DEFAULT NULL,
  `name_public` varchar(50) DEFAULT NULL,
  `Id_moduleProject` int(11) NOT NULL,
  PRIMARY KEY (`Id_Core__menu_module`),
  KEY `Id_moduleProject` (`Id_moduleProject`),
  CONSTRAINT `Core__menu_module_ibfk_1` FOREIGN KEY (`Id_moduleProject`) REFERENCES `Core__module` (`Id_moduleProject`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Core__module`
--

DROP TABLE IF EXISTS `Core__module`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Core__module` (
  `Id_moduleProject` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `active` tinyint(4) DEFAULT NULL,
  `name_public` varchar(50) DEFAULT NULL,
  `global_access` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_moduleProject`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Core__pages`
--

DROP TABLE IF EXISTS `Core__pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Core__pages` (
  `Id_Core_pages` int(11) NOT NULL AUTO_INCREMENT,
  `url_path` text DEFAULT NULL,
  `page_path` text DEFAULT NULL,
  `active` tinyint(4) DEFAULT NULL,
  `perm` int(11) DEFAULT NULL,
  `Id_moduleProject` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Core_pages`),
  KEY `Id_moduleProject` (`Id_moduleProject`),
  CONSTRAINT `Core__pages_ibfk_1` FOREIGN KEY (`Id_moduleProject`) REFERENCES `Core__module` (`Id_moduleProject`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Users__compagny`
--

DROP TABLE IF EXISTS `Users__compagny`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Users__compagny` (
  `Id_compagny` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_compagny`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Users__compagnyUserGroup`
--

DROP TABLE IF EXISTS `Users__compagnyUserGroup`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Users__compagnyUserGroup` (
  `Id_compagny` int(11) NOT NULL,
  `Id_user_groupe` int(11) NOT NULL,
  PRIMARY KEY (`Id_compagny`,`Id_user_groupe`),
  KEY `Id_user_groupe` (`Id_user_groupe`),
  CONSTRAINT `Users__compagnyUserGroup_ibfk_1` FOREIGN KEY (`Id_compagny`) REFERENCES `Users__compagny` (`Id_compagny`),
  CONSTRAINT `Users__compagnyUserGroup_ibfk_2` FOREIGN KEY (`Id_user_groupe`) REFERENCES `Users__user_groupe` (`Id_user_groupe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Users__groupModulePerm`
--

DROP TABLE IF EXISTS `Users__groupModulePerm`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Users__groupModulePerm` (
  `Id_moduleProject` int(11) NOT NULL,
  `Id_user_groupe` int(11) NOT NULL,
  `level` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_moduleProject`,`Id_user_groupe`),
  KEY `Id_user_groupe` (`Id_user_groupe`),
  CONSTRAINT `Users__groupModulePerm_ibfk_1` FOREIGN KEY (`Id_moduleProject`) REFERENCES `Core__module` (`Id_moduleProject`),
  CONSTRAINT `Users__groupModulePerm_ibfk_2` FOREIGN KEY (`Id_user_groupe`) REFERENCES `Users__user_groupe` (`Id_user_groupe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Users__userMember`
--

DROP TABLE IF EXISTS `Users__userMember`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Users__userMember` (
  `Id_users` int(11) NOT NULL,
  `Id_user_groupe` int(11) NOT NULL,
  PRIMARY KEY (`Id_users`,`Id_user_groupe`),
  KEY `Id_user_groupe` (`Id_user_groupe`),
  CONSTRAINT `Users__userMember_ibfk_1` FOREIGN KEY (`Id_users`) REFERENCES `Users__users` (`Id_users`),
  CONSTRAINT `Users__userMember_ibfk_2` FOREIGN KEY (`Id_user_groupe`) REFERENCES `Users__user_groupe` (`Id_user_groupe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Users__userModulePerm`
--

DROP TABLE IF EXISTS `Users__userModulePerm`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Users__userModulePerm` (
  `Id_users` int(11) NOT NULL,
  `Id_moduleProject` int(11) NOT NULL,
  `level` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_users`,`Id_moduleProject`),
  KEY `Id_moduleProject` (`Id_moduleProject`),
  CONSTRAINT `Users__userModulePerm_ibfk_1` FOREIGN KEY (`Id_users`) REFERENCES `Users__users` (`Id_users`),
  CONSTRAINT `Users__userModulePerm_ibfk_2` FOREIGN KEY (`Id_moduleProject`) REFERENCES `Core__module` (`Id_moduleProject`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Users__user_groupe`
--

DROP TABLE IF EXISTS `Users__user_groupe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Users__user_groupe` (
  `Id_user_groupe` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `date_created` date DEFAULT NULL,
  `date_last_modified` date DEFAULT NULL,
  `default_compagny` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_user_groupe`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Users__users`
--

DROP TABLE IF EXISTS `Users__users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Users__users` (
  `Id_users` int(11) NOT NULL AUTO_INCREMENT,
  `firstname` varchar(100) DEFAULT NULL,
  `lastname` varchar(255) DEFAULT NULL,
  `login` varchar(100) DEFAULT NULL,
  `password` text DEFAULT NULL,
  `mail` text DEFAULT NULL,
  `token` text DEFAULT NULL,
  `date_created` date DEFAULT NULL,
  `date_last_modified` date DEFAULT NULL,
  `status` tinyint(4) DEFAULT NULL,
  `perm` tinyint(4) DEFAULT NULL,
  `default_compagny` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_users`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Users__work`
--

DROP TABLE IF EXISTS `Users__work`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Users__work` (
  `Id_users` int(11) NOT NULL,
  `Id_compagny` int(11) NOT NULL,
  PRIMARY KEY (`Id_users`,`Id_compagny`),
  KEY `Id_compagny` (`Id_compagny`),
  CONSTRAINT `Users__work_ibfk_1` FOREIGN KEY (`Id_users`) REFERENCES `Users__users` (`Id_users`),
  CONSTRAINT `Users__work_ibfk_2` FOREIGN KEY (`Id_compagny`) REFERENCES `Users__compagny` (`Id_compagny`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-09-14 18:24:32
