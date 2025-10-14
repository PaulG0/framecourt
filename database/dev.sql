-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: framecourt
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
-- Table structure for table `business__address`
--

DROP TABLE IF EXISTS `business__address`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__address` (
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
-- Dumping data for table `business__address`
--

LOCK TABLES `business__address` WRITE;
/*!40000 ALTER TABLE `business__address` DISABLE KEYS */;
INSERT INTO `business__address` VALUES (1,'France','Paris','100 Avenue des Champs Elysée',NULL,'75000');
/*!40000 ALTER TABLE `business__address` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__address_customers`
--

DROP TABLE IF EXISTS `business__address_customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__address_customers` (
  `Id_Business__customers` int(11) NOT NULL,
  `Id_Business__address` int(11) NOT NULL,
  `default_address` tinyint(4) NOT NULL,
  PRIMARY KEY (`Id_Business__customers`,`Id_Business__address`),
  KEY `Id_Business__address` (`Id_Business__address`),
  CONSTRAINT `Business__address_customers_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__address_customers_ibfk_2` FOREIGN KEY (`Id_Business__address`) REFERENCES `business__address` (`Id_Business__address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__address_customers`
--

LOCK TABLES `business__address_customers` WRITE;
/*!40000 ALTER TABLE `business__address_customers` DISABLE KEYS */;
INSERT INTO `business__address_customers` VALUES (2,1,1);
/*!40000 ALTER TABLE `business__address_customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__constructor`
--

DROP TABLE IF EXISTS `business__constructor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__constructor` (
  `Id_Business__constructor` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(250) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__constructor`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__constructor`
--

LOCK TABLES `business__constructor` WRITE;
/*!40000 ALTER TABLE `business__constructor` DISABLE KEYS */;
INSERT INTO `business__constructor` VALUES (1,'trumph','allemagne');
/*!40000 ALTER TABLE `business__constructor` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customer_file_folder_link`
--

DROP TABLE IF EXISTS `business__customer_file_folder_link`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customer_file_folder_link` (
  `Id_Business__customers_pro_file` int(11) NOT NULL,
  `Id_Business__customer_folder` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_file`,`Id_Business__customer_folder`),
  KEY `Id_Business__customer_folder` (`Id_Business__customer_folder`),
  CONSTRAINT `Business_customer_file_folder_link_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro_file`) REFERENCES `business__customers_file` (`Id_Business__customers_pro_file`),
  CONSTRAINT `Business_customer_file_folder_link_ibfk_2` FOREIGN KEY (`Id_Business__customer_folder`) REFERENCES `business__customer_folder` (`Id_Business__customer_folder`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customer_file_folder_link`
--

LOCK TABLES `business__customer_file_folder_link` WRITE;
/*!40000 ALTER TABLE `business__customer_file_folder_link` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__customer_file_folder_link` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customer_folder`
--

DROP TABLE IF EXISTS `business__customer_folder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customer_folder` (
  `Id_Business__customer_folder` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  `Id_Business__customer_folder_parent` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__customer_folder`),
  KEY `Id_Business__customers` (`Id_Business__customers`),
  KEY `Id_Business__customer_folder_parent` (`Id_Business__customer_folder_parent`),
  CONSTRAINT `Business__customer_folder_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__customer_folder_ibfk_2` FOREIGN KEY (`Id_Business__customer_folder_parent`) REFERENCES `business__customer_folder` (`Id_Business__customer_folder`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customer_folder`
--

LOCK TABLES `business__customer_folder` WRITE;
/*!40000 ALTER TABLE `business__customer_folder` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__customer_folder` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customers`
--

DROP TABLE IF EXISTS `business__customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customers` (
  `Id_Business__customers` int(11) NOT NULL AUTO_INCREMENT,
  `creation_date` datetime DEFAULT NULL,
  PRIMARY KEY (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customers`
--

LOCK TABLES `business__customers` WRITE;
/*!40000 ALTER TABLE `business__customers` DISABLE KEYS */;
INSERT INTO `business__customers` VALUES (1,'2025-01-31 20:02:50'),(2,'2025-01-31 20:05:42');
/*!40000 ALTER TABLE `business__customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customers_file`
--

DROP TABLE IF EXISTS `business__customers_file`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customers_file` (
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
  CONSTRAINT `Business__customers_file_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `business__customers` (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customers_file`
--

LOCK TABLES `business__customers_file` WRITE;
/*!40000 ALTER TABLE `business__customers_file` DISABLE KEYS */;
INSERT INTO `business__customers_file` VALUES (1,'testet','testet.pdf','2025-09-04 19:46:32','2025-09-05','/etesttes/zqdqzqz/test.pdf',0,2);
/*!40000 ALTER TABLE `business__customers_file` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customers_legal_status`
--

DROP TABLE IF EXISTS `business__customers_legal_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customers_legal_status` (
  `Id_Business__customers_pro_type` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `fullname` varchar(250) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_type`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customers_legal_status`
--

LOCK TABLES `business__customers_legal_status` WRITE;
/*!40000 ALTER TABLE `business__customers_legal_status` DISABLE KEYS */;
INSERT INTO `business__customers_legal_status` VALUES (1,'Micro-entrepreneur','Micro-entrepreneur'),(2,'EI','Entrepreneur individuel'),(3,'EURL','Entreprise unipersonnelle à responsabilité limitée'),(4,'SARL','Société à responsabilité limitée'),(5,'SAS','Société par actions simplifiée'),(6,'SASU','Société par actions simplifiée unipersonnelle'),(7,'SA','Société anonyme'),(8,'SCA','Société en commandite par actions'),(9,'SCS','Société en commandite simple'),(10,'SNC','Société en nom collectif'),(11,'SCM','Société civile de moyens'),(12,'SCP','Société civile professionnelle'),(13,'SEL','Société d\'exercice libéral'),(14,'SELAS','Société d\'exercice libéral par actions simplifiée'),(15,'SELARL','Société d\'exercice libéral à responsabilité limitée'),(16,'GIE','Groupement d\'intérêt économique'),(17,'Professions libérales','Professions libérales réglementées et non réglementées');
/*!40000 ALTER TABLE `business__customers_legal_status` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customers_private`
--

DROP TABLE IF EXISTS `business__customers_private`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customers_private` (
  `Id_Business__customers_private` int(11) NOT NULL AUTO_INCREMENT,
  `firstname` varchar(100) DEFAULT NULL,
  `lastname` varchar(100) DEFAULT NULL,
  `birthday` varchar(50) DEFAULT NULL,
  `mail` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_private`),
  UNIQUE KEY `Id_Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__customers_private_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `business__customers` (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customers_private`
--

LOCK TABLES `business__customers_private` WRITE;
/*!40000 ALTER TABLE `business__customers_private` DISABLE KEYS */;
INSERT INTO `business__customers_private` VALUES (1,'Gouin','Paul','2003-01-14','gouinpaul2003@gmail.com','0636191435',1);
/*!40000 ALTER TABLE `business__customers_private` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customers_pro`
--

DROP TABLE IF EXISTS `business__customers_pro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customers_pro` (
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
  CONSTRAINT `Business__customers_pro_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro_type`) REFERENCES `business__customers_legal_status` (`Id_Business__customers_pro_type`),
  CONSTRAINT `Business__customers_pro_ibfk_2` FOREIGN KEY (`Id_Business__customers`) REFERENCES `business__customers` (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customers_pro`
--

LOCK TABLES `business__customers_pro` WRITE;
/*!40000 ALTER TABLE `business__customers_pro` DISABLE KEYS */;
INSERT INTO `business__customers_pro` VALUES (1,'ALTERNATIV\'FINANCE','FR32828030742','82803074200021','828030742',5,2);
/*!40000 ALTER TABLE `business__customers_pro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customers_pro_contact`
--

DROP TABLE IF EXISTS `business__customers_pro_contact`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customers_pro_contact` (
  `Id_Business__customers_pro_contact` int(11) NOT NULL AUTO_INCREMENT,
  `firstname` varchar(100) DEFAULT NULL,
  `lastname` varchar(100) DEFAULT NULL,
  `mail` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_contact`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customers_pro_contact`
--

LOCK TABLES `business__customers_pro_contact` WRITE;
/*!40000 ALTER TABLE `business__customers_pro_contact` DISABLE KEYS */;
INSERT INTO `business__customers_pro_contact` VALUES (1,'alain','Lemonnier','alain.lemonnier@gmail.com','0147258369'),(2,'Paul','Gouin','gouinpaul2003@gmail.com','0636191435'),(3,'Paul','Gouinss','gouinpaul2003@gmail.coms','0636191435'),(4,'sqdqsd','qsdqs','qd','0636191435'),(5,'haddad','chaima','chaima.haddad@gmail.com','0147258369');
/*!40000 ALTER TABLE `business__customers_pro_contact` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customers_pro_contact_info`
--

DROP TABLE IF EXISTS `business__customers_pro_contact_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customers_pro_contact_info` (
  `Id_Business__customers_pro` int(11) NOT NULL,
  `Id_Business__customers_pro_contact` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro`,`Id_Business__customers_pro_contact`) USING BTREE,
  KEY `Id_Business__customers_pro_contact` (`Id_Business__customers_pro_contact`),
  CONSTRAINT `Business__customers_pro_contact_info_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro`) REFERENCES `business__customers_pro` (`Id_Business__customers_pro`),
  CONSTRAINT `Business__customers_pro_contact_info_ibfk_2` FOREIGN KEY (`Id_Business__customers_pro_contact`) REFERENCES `business__customers_pro_contact` (`Id_Business__customers_pro_contact`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customers_pro_contact_info`
--

LOCK TABLES `business__customers_pro_contact_info` WRITE;
/*!40000 ALTER TABLE `business__customers_pro_contact_info` DISABLE KEYS */;
INSERT INTO `business__customers_pro_contact_info` VALUES (1,1);
/*!40000 ALTER TABLE `business__customers_pro_contact_info` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customers_pro_data_addon`
--

DROP TABLE IF EXISTS `business__customers_pro_data_addon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customers_pro_data_addon` (
  `Id_Business__customers_pro_data__addon` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `data_value` text DEFAULT NULL,
  `date_creation` date DEFAULT NULL,
  `Id_Business__type_data_addon` int(11) DEFAULT NULL,
  `Id_Business__customers_pro` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_data__addon`),
  KEY `Id_Business__type_data_addon` (`Id_Business__type_data_addon`),
  KEY `Id_Business__customers_pro` (`Id_Business__customers_pro`),
  CONSTRAINT `Business__customers_pro_data_addon_ibfk_1` FOREIGN KEY (`Id_Business__type_data_addon`) REFERENCES `business__type_data_addon` (`Id_Business__type_data_addon`),
  CONSTRAINT `Business__customers_pro_data_addon_ibfk_2` FOREIGN KEY (`Id_Business__customers_pro`) REFERENCES `business__customers_pro` (`Id_Business__customers_pro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customers_pro_data_addon`
--

LOCK TABLES `business__customers_pro_data_addon` WRITE;
/*!40000 ALTER TABLE `business__customers_pro_data_addon` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__customers_pro_data_addon` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__customers_property`
--

DROP TABLE IF EXISTS `business__customers_property`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__customers_property` (
  `Id_Business__customers_pro` int(11) NOT NULL,
  `Id_Business__customers_pro_contact` int(11) NOT NULL,
  `percent_action` decimal(10,0) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro`,`Id_Business__customers_pro_contact`) USING BTREE,
  KEY `Business__customers_property_ibfk_3` (`Id_Business__customers_pro_contact`),
  CONSTRAINT `Business__customers_property_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro`) REFERENCES `business__customers_pro` (`Id_Business__customers_pro`),
  CONSTRAINT `Business__customers_property_ibfk_3` FOREIGN KEY (`Id_Business__customers_pro_contact`) REFERENCES `business__customers_pro_contact` (`Id_Business__customers_pro_contact`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__customers_property`
--

LOCK TABLES `business__customers_property` WRITE;
/*!40000 ALTER TABLE `business__customers_property` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__customers_property` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__cutomers_link_compagny`
--

DROP TABLE IF EXISTS `business__cutomers_link_compagny`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__cutomers_link_compagny` (
  `Id_Business__customers` int(11) NOT NULL,
  `Id_compagny` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers`,`Id_compagny`),
  KEY `Id_compagny` (`Id_compagny`),
  CONSTRAINT `Business__cutomers_link_compagny_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__cutomers_link_compagny_ibfk_2` FOREIGN KEY (`Id_compagny`) REFERENCES `users__compagny` (`Id_compagny`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__cutomers_link_compagny`
--

LOCK TABLES `business__cutomers_link_compagny` WRITE;
/*!40000 ALTER TABLE `business__cutomers_link_compagny` DISABLE KEYS */;
INSERT INTO `business__cutomers_link_compagny` VALUES (1,1),(2,1);
/*!40000 ALTER TABLE `business__cutomers_link_compagny` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__estimate`
--

DROP TABLE IF EXISTS `business__estimate`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__estimate` (
  `Id_Business__estimate` int(11) NOT NULL AUTO_INCREMENT,
  `date_creation` datetime DEFAULT NULL,
  `Id_Business__customers` int(11) DEFAULT NULL,
  `Id_Business__Invoice` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__estimate`),
  KEY `Id_Business__customers` (`Id_Business__customers`),
  KEY `Id_Business__Invoice` (`Id_Business__Invoice`),
  CONSTRAINT `Business__estimate_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__estimate_ibfk_2` FOREIGN KEY (`Id_Business__Invoice`) REFERENCES `business__invoice` (`Id_Business__Invoice`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__estimate`
--

LOCK TABLES `business__estimate` WRITE;
/*!40000 ALTER TABLE `business__estimate` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__estimate` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__estimate_contain_product`
--

DROP TABLE IF EXISTS `business__estimate_contain_product`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__estimate_contain_product` (
  `Id_Business__estimate` int(11) NOT NULL,
  `Id_Business__product` int(11) NOT NULL,
  `quantity` decimal(19,6) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__estimate`,`Id_Business__product`),
  KEY `Id_Business__product` (`Id_Business__product`),
  CONSTRAINT `Business__estimate_contain_product_ibfk_1` FOREIGN KEY (`Id_Business__estimate`) REFERENCES `business__estimate` (`Id_Business__estimate`),
  CONSTRAINT `Business__estimate_contain_product_ibfk_2` FOREIGN KEY (`Id_Business__product`) REFERENCES `business__product` (`Id_Business__product`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__estimate_contain_product`
--

LOCK TABLES `business__estimate_contain_product` WRITE;
/*!40000 ALTER TABLE `business__estimate_contain_product` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__estimate_contain_product` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__estimate_link_compagny`
--

DROP TABLE IF EXISTS `business__estimate_link_compagny`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__estimate_link_compagny` (
  `Id_compagny` int(11) NOT NULL,
  `Id_Business__estimate` int(11) NOT NULL,
  PRIMARY KEY (`Id_compagny`,`Id_Business__estimate`),
  KEY `Id_Business__estimate` (`Id_Business__estimate`),
  CONSTRAINT `Business__estimate_link_compagny_ibfk_1` FOREIGN KEY (`Id_compagny`) REFERENCES `users__compagny` (`Id_compagny`),
  CONSTRAINT `Business__estimate_link_compagny_ibfk_2` FOREIGN KEY (`Id_Business__estimate`) REFERENCES `business__estimate` (`Id_Business__estimate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__estimate_link_compagny`
--

LOCK TABLES `business__estimate_link_compagny` WRITE;
/*!40000 ALTER TABLE `business__estimate_link_compagny` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__estimate_link_compagny` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__financial_institution`
--

DROP TABLE IF EXISTS `business__financial_institution`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__financial_institution` (
  `Id_Business__financial_institution` int(11) NOT NULL AUTO_INCREMENT,
  `orias_number` varchar(20) DEFAULT NULL,
  `vat_number` varchar(30) DEFAULT NULL,
  `siren` varchar(9) DEFAULT NULL,
  `siret` varchar(14) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__financial_institution`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__financial_institution`
--

LOCK TABLES `business__financial_institution` WRITE;
/*!40000 ALTER TABLE `business__financial_institution` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__financial_institution` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__financial_institution_address`
--

DROP TABLE IF EXISTS `business__financial_institution_address`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__financial_institution_address` (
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
-- Dumping data for table `business__financial_institution_address`
--

LOCK TABLES `business__financial_institution_address` WRITE;
/*!40000 ALTER TABLE `business__financial_institution_address` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__financial_institution_address` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__financial_institution_address_linked`
--

DROP TABLE IF EXISTS `business__financial_institution_address_linked`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__financial_institution_address_linked` (
  `Id_Business__financial_institution` int(11) NOT NULL,
  `Id_Business__address` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__financial_institution`,`Id_Business__address`),
  KEY `Id_Business__address` (`Id_Business__address`),
  CONSTRAINT `Business__financial_institution_address_linked_ibfk_1` FOREIGN KEY (`Id_Business__financial_institution`) REFERENCES `business__financial_institution` (`Id_Business__financial_institution`),
  CONSTRAINT `Business__financial_institution_address_linked_ibfk_2` FOREIGN KEY (`Id_Business__address`) REFERENCES `business__financial_institution_address` (`Id_Business__address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__financial_institution_address_linked`
--

LOCK TABLES `business__financial_institution_address_linked` WRITE;
/*!40000 ALTER TABLE `business__financial_institution_address_linked` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__financial_institution_address_linked` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__invoice`
--

DROP TABLE IF EXISTS `business__invoice`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__invoice` (
  `Id_Business__Invoice` int(11) NOT NULL AUTO_INCREMENT,
  `Id_Business__address` int(11) NOT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  `Id_Business__address_1` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__Invoice`),
  KEY `Id_Business__address` (`Id_Business__address`),
  KEY `Id_Business__customers` (`Id_Business__customers`),
  KEY `Id_Business__address_1` (`Id_Business__address_1`),
  CONSTRAINT `Business__Invoice_ibfk_1` FOREIGN KEY (`Id_Business__address`) REFERENCES `business__address` (`Id_Business__address`),
  CONSTRAINT `Business__Invoice_ibfk_2` FOREIGN KEY (`Id_Business__customers`) REFERENCES `business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__Invoice_ibfk_3` FOREIGN KEY (`Id_Business__address_1`) REFERENCES `business__address` (`Id_Business__address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__invoice`
--

LOCK TABLES `business__invoice` WRITE;
/*!40000 ALTER TABLE `business__invoice` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__invoice` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__invoice_link_compagny`
--

DROP TABLE IF EXISTS `business__invoice_link_compagny`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__invoice_link_compagny` (
  `Id_compagny` int(11) NOT NULL,
  `Id_Business__Invoice` int(11) NOT NULL,
  PRIMARY KEY (`Id_compagny`,`Id_Business__Invoice`),
  KEY `Id_Business__Invoice` (`Id_Business__Invoice`),
  CONSTRAINT `Business__invoice_link_compagny_ibfk_1` FOREIGN KEY (`Id_compagny`) REFERENCES `users__compagny` (`Id_compagny`),
  CONSTRAINT `Business__invoice_link_compagny_ibfk_2` FOREIGN KEY (`Id_Business__Invoice`) REFERENCES `business__invoice` (`Id_Business__Invoice`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__invoice_link_compagny`
--

LOCK TABLES `business__invoice_link_compagny` WRITE;
/*!40000 ALTER TABLE `business__invoice_link_compagny` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__invoice_link_compagny` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__offer`
--

DROP TABLE IF EXISTS `business__offer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__offer` (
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
  CONSTRAINT `Business__offer_ibfk_1` FOREIGN KEY (`Id_Business__financial_institution`) REFERENCES `business__financial_institution` (`Id_Business__financial_institution`),
  CONSTRAINT `Business__offer_ibfk_2` FOREIGN KEY (`Id_Business__project`) REFERENCES `business__project` (`Id_Business__project`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__offer`
--

LOCK TABLES `business__offer` WRITE;
/*!40000 ALTER TABLE `business__offer` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__offer` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__product`
--

DROP TABLE IF EXISTS `business__product`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__product` (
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
  CONSTRAINT `Business__product_ibfk_1` FOREIGN KEY (`Id_Business__vat`) REFERENCES `business__vat` (`Id_Business__vat`),
  CONSTRAINT `Business__product_ibfk_2` FOREIGN KEY (`Id_Business__product_type_quantity`) REFERENCES `business__product_type_quantity` (`Id_Business__product_type_quantity`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__product`
--

LOCK TABLES `business__product` WRITE;
/*!40000 ALTER TABLE `business__product` DISABLE KEYS */;
INSERT INTO `business__product` VALUES (10,'Gouin Paul','test',100.0000,'No Desc',1,1),(11,'Gouin Paul','',0.0000,'',1,1),(12,'Gouin Paul','',0.0000,'',1,1),(13,'framecourt','',0.0000,'',1,1),(14,'Gouin Paul','',0.0000,'',1,1);
/*!40000 ALTER TABLE `business__product` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__product_offer`
--

DROP TABLE IF EXISTS `business__product_offer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__product_offer` (
  `Id_Business__product_tier` int(11) NOT NULL,
  `Id_Business__offer` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__product_tier`,`Id_Business__offer`),
  KEY `Id_Business__offer` (`Id_Business__offer`),
  CONSTRAINT `Business__product_offer_ibfk_1` FOREIGN KEY (`Id_Business__product_tier`) REFERENCES `business__product_tier` (`Id_Business__product_tier`),
  CONSTRAINT `Business__product_offer_ibfk_2` FOREIGN KEY (`Id_Business__offer`) REFERENCES `business__offer` (`Id_Business__offer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__product_offer`
--

LOCK TABLES `business__product_offer` WRITE;
/*!40000 ALTER TABLE `business__product_offer` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__product_offer` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__product_tier`
--

DROP TABLE IF EXISTS `business__product_tier`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__product_tier` (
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
  CONSTRAINT `Business__product_tier_ibfk_1` FOREIGN KEY (`Id_Business__vat`) REFERENCES `business__vat` (`Id_Business__vat`),
  CONSTRAINT `Business__product_tier_ibfk_2` FOREIGN KEY (`Id_Business__constructor`) REFERENCES `business__constructor` (`Id_Business__constructor`),
  CONSTRAINT `Business__product_tier_ibfk_3` FOREIGN KEY (`Id_Business_type_property`) REFERENCES `business__type_property` (`Id_Business_type_property`),
  CONSTRAINT `Business__product_tier_ibfk_4` FOREIGN KEY (`Id_Business__type`) REFERENCES `business__type` (`Id_Business__type`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__product_tier`
--

LOCK TABLES `business__product_tier` WRITE;
/*!40000 ALTER TABLE `business__product_tier` DISABLE KEYS */;
INSERT INTO `business__product_tier` VALUES (8,'framecourt',999.0000,'2022-11-10',1,1,1,1),(9,'Gouin Paul',10.0000,'2001-10-10',1,1,1,1);
/*!40000 ALTER TABLE `business__product_tier` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__product_type_quantity`
--

DROP TABLE IF EXISTS `business__product_type_quantity`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__product_type_quantity` (
  `Id_Business__product_type_quantity` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `diminutive` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__product_type_quantity`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__product_type_quantity`
--

LOCK TABLES `business__product_type_quantity` WRITE;
/*!40000 ALTER TABLE `business__product_type_quantity` DISABLE KEYS */;
INSERT INTO `business__product_type_quantity` VALUES (1,'unité','unité'),(2,'kilogramme','kg'),(3,'heure','h');
/*!40000 ALTER TABLE `business__product_type_quantity` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__project`
--

DROP TABLE IF EXISTS `business__project`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__project` (
  `Id_Business__project` int(11) NOT NULL AUTO_INCREMENT,
  `name` text DEFAULT NULL,
  `date_creation` date DEFAULT NULL,
  `status` varchar(3) DEFAULT NULL,
  `Id_Business_project_final` int(11) DEFAULT NULL,
  `Id_Business__customers` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__project`),
  KEY `Id_Business__customers` (`Id_Business__customers`),
  CONSTRAINT `Business__project_ibfk_1` FOREIGN KEY (`Id_Business__customers`) REFERENCES `business__customers` (`Id_Business__customers`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__project`
--

LOCK TABLES `business__project` WRITE;
/*!40000 ALTER TABLE `business__project` DISABLE KEYS */;
INSERT INTO `business__project` VALUES (1,'dzqdzq','2025-04-16','1',NULL,1),(4,'test','2025-06-17','1',NULL,2);
/*!40000 ALTER TABLE `business__project` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__project_file`
--

DROP TABLE IF EXISTS `business__project_file`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__project_file` (
  `Id_Business__project_file` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `private_name` text DEFAULT NULL,
  `date_creation` datetime DEFAULT current_timestamp(),
  `date_validate` date DEFAULT NULL,
  `file_key` text DEFAULT NULL,
  `protect_level` tinyint(4) DEFAULT 0,
  `Id_Business__project_folder` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__project_file`),
  KEY `Id_Business__project_folder` (`Id_Business__project_folder`),
  CONSTRAINT `Business__project_file_ibfk_1` FOREIGN KEY (`Id_Business__project_folder`) REFERENCES `business__project_folder` (`Id_Business__project_folder`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__project_file`
--

LOCK TABLES `business__project_file` WRITE;
/*!40000 ALTER TABLE `business__project_file` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__project_file` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__project_file_link`
--

DROP TABLE IF EXISTS `business__project_file_link`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__project_file_link` (
  `Id_Business__project` int(11) NOT NULL,
  `Id_Business__project_file` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__project`,`Id_Business__project_file`),
  KEY `Id_Business__project_file` (`Id_Business__project_file`),
  CONSTRAINT `Business__project_file_link_ibfk_1` FOREIGN KEY (`Id_Business__project`) REFERENCES `business__project` (`Id_Business__project`),
  CONSTRAINT `Business__project_file_link_ibfk_2` FOREIGN KEY (`Id_Business__project_file`) REFERENCES `business__project_file` (`Id_Business__project_file`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__project_file_link`
--

LOCK TABLES `business__project_file_link` WRITE;
/*!40000 ALTER TABLE `business__project_file_link` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__project_file_link` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__project_folder`
--

DROP TABLE IF EXISTS `business__project_folder`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__project_folder` (
  `Id_Business__project_folder` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `Id_Business__project` int(11) NOT NULL,
  `Id_Business__project_folder_parent` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__project_folder`),
  KEY `Id_Business__project` (`Id_Business__project`),
  KEY `Id_Business__project_folder_parent` (`Id_Business__project_folder_parent`),
  CONSTRAINT `Business__project_folder_ibfk_1` FOREIGN KEY (`Id_Business__project`) REFERENCES `business__project` (`Id_Business__project`),
  CONSTRAINT `Business__project_folder_ibfk_2` FOREIGN KEY (`Id_Business__project_folder_parent`) REFERENCES `business__project_folder` (`Id_Business__project_folder`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__project_folder`
--

LOCK TABLES `business__project_folder` WRITE;
/*!40000 ALTER TABLE `business__project_folder` DISABLE KEYS */;
INSERT INTO `business__project_folder` VALUES (1,'test','testset',4,NULL),(2,'qdzdzq','dzzdqqdz',4,NULL),(3,'qdz','',4,1),(4,'fsfesefsefs','',4,1),(5,'test super bien','ce dossier est super bien clique',4,1),(6,'CHAIMAAAAAAAAAAAAAAAAA','',4,1);
/*!40000 ALTER TABLE `business__project_folder` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__project_product`
--

DROP TABLE IF EXISTS `business__project_product`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__project_product` (
  `Id_Business__project` int(11) NOT NULL,
  `Id_Business__product_tier` int(11) NOT NULL,
  `quantity` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__project`,`Id_Business__product_tier`),
  KEY `Id_Business__product_tier` (`Id_Business__product_tier`),
  CONSTRAINT `Business__project_product_ibfk_1` FOREIGN KEY (`Id_Business__project`) REFERENCES `business__project` (`Id_Business__project`),
  CONSTRAINT `Business__project_product_ibfk_2` FOREIGN KEY (`Id_Business__product_tier`) REFERENCES `business__product_tier` (`Id_Business__product_tier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__project_product`
--

LOCK TABLES `business__project_product` WRITE;
/*!40000 ALTER TABLE `business__project_product` DISABLE KEYS */;
INSERT INTO `business__project_product` VALUES (4,8,2),(4,9,1);
/*!40000 ALTER TABLE `business__project_product` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__service_customers_pro`
--

DROP TABLE IF EXISTS `business__service_customers_pro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__service_customers_pro` (
  `Id_Business__customers_pro_contact` int(11) NOT NULL,
  `Id_service_pro` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__customers_pro_contact`,`Id_service_pro`),
  KEY `Id_service_pro` (`Id_service_pro`),
  CONSTRAINT `Business__service_customers_pro_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro_contact`) REFERENCES `business__customers_pro_contact` (`Id_Business__customers_pro_contact`),
  CONSTRAINT `Business__service_customers_pro_ibfk_2` FOREIGN KEY (`Id_service_pro`) REFERENCES `business__service_pro` (`Id_service_pro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__service_customers_pro`
--

LOCK TABLES `business__service_customers_pro` WRITE;
/*!40000 ALTER TABLE `business__service_customers_pro` DISABLE KEYS */;
INSERT INTO `business__service_customers_pro` VALUES (2,1),(3,1),(4,1),(5,1);
/*!40000 ALTER TABLE `business__service_customers_pro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__service_pro`
--

DROP TABLE IF EXISTS `business__service_pro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__service_pro` (
  `Id_service_pro` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `mail` text DEFAULT NULL,
  `Id_Business__customers_pro` int(11) NOT NULL,
  PRIMARY KEY (`Id_service_pro`),
  KEY `Id_Business__customers_pro` (`Id_Business__customers_pro`),
  CONSTRAINT `Business__service_pro_ibfk_1` FOREIGN KEY (`Id_Business__customers_pro`) REFERENCES `business__customers_pro` (`Id_Business__customers_pro`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__service_pro`
--

LOCK TABLES `business__service_pro` WRITE;
/*!40000 ALTER TABLE `business__service_pro` DISABLE KEYS */;
INSERT INTO `business__service_pro` VALUES (1,'global',NULL,NULL,1),(2,'global 2',NULL,NULL,1);
/*!40000 ALTER TABLE `business__service_pro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__type`
--

DROP TABLE IF EXISTS `business__type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__type` (
  `Id_Business__type` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__type`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__type`
--

LOCK TABLES `business__type` WRITE;
/*!40000 ALTER TABLE `business__type` DISABLE KEYS */;
INSERT INTO `business__type` VALUES (1,'physique');
/*!40000 ALTER TABLE `business__type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__type_data_addon`
--

DROP TABLE IF EXISTS `business__type_data_addon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__type_data_addon` (
  `Id_Business__type_data_addon` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__type_data_addon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__type_data_addon`
--

LOCK TABLES `business__type_data_addon` WRITE;
/*!40000 ALTER TABLE `business__type_data_addon` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__type_data_addon` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__type_data_master`
--

DROP TABLE IF EXISTS `business__type_data_master`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__type_data_master` (
  `Id_Business__type_data_addon` int(11) NOT NULL,
  `Id_Business__type_data_addon_1` int(11) NOT NULL,
  PRIMARY KEY (`Id_Business__type_data_addon`,`Id_Business__type_data_addon_1`),
  KEY `Id_Business__type_data_addon_1` (`Id_Business__type_data_addon_1`),
  CONSTRAINT `Business__type_data_master_ibfk_1` FOREIGN KEY (`Id_Business__type_data_addon`) REFERENCES `business__type_data_addon` (`Id_Business__type_data_addon`),
  CONSTRAINT `Business__type_data_master_ibfk_2` FOREIGN KEY (`Id_Business__type_data_addon_1`) REFERENCES `business__type_data_addon` (`Id_Business__type_data_addon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__type_data_master`
--

LOCK TABLES `business__type_data_master` WRITE;
/*!40000 ALTER TABLE `business__type_data_master` DISABLE KEYS */;
/*!40000 ALTER TABLE `business__type_data_master` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__type_property`
--

DROP TABLE IF EXISTS `business__type_property`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__type_property` (
  `Id_Business_type_property` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_Business_type_property`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__type_property`
--

LOCK TABLES `business__type_property` WRITE;
/*!40000 ALTER TABLE `business__type_property` DISABLE KEYS */;
INSERT INTO `business__type_property` VALUES (1,'neuf'),(2,'occasion');
/*!40000 ALTER TABLE `business__type_property` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business__vat`
--

DROP TABLE IF EXISTS `business__vat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business__vat` (
  `Id_Business__vat` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `vat_value` decimal(19,4) DEFAULT NULL,
  PRIMARY KEY (`Id_Business__vat`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business__vat`
--

LOCK TABLES `business__vat` WRITE;
/*!40000 ALTER TABLE `business__vat` DISABLE KEYS */;
INSERT INTO `business__vat` VALUES (1,'full',20.0000);
/*!40000 ALTER TABLE `business__vat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `core__menu_module`
--

DROP TABLE IF EXISTS `core__menu_module`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `core__menu_module` (
  `Id_Core__menu_module` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `text_color` varchar(50) DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `level` int(11) DEFAULT NULL,
  `name_public` varchar(50) DEFAULT NULL,
  `Id_moduleProject` int(11) NOT NULL,
  PRIMARY KEY (`Id_Core__menu_module`),
  KEY `Id_moduleProject` (`Id_moduleProject`),
  CONSTRAINT `Core__menu_module_ibfk_1` FOREIGN KEY (`Id_moduleProject`) REFERENCES `core__module` (`Id_moduleProject`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `core__menu_module`
--

LOCK TABLES `core__menu_module` WRITE;
/*!40000 ALTER TABLE `core__menu_module` DISABLE KEYS */;
INSERT INTO `core__menu_module` VALUES (1,'Business_client','Black','fa-solid fa-person',1,'Client',2);
/*!40000 ALTER TABLE `core__menu_module` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `core__module`
--

DROP TABLE IF EXISTS `core__module`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `core__module` (
  `Id_moduleProject` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `active` tinyint(4) DEFAULT NULL,
  `name_public` varchar(50) DEFAULT NULL,
  `global_access` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_moduleProject`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `core__module`
--

LOCK TABLES `core__module` WRITE;
/*!40000 ALTER TABLE `core__module` DISABLE KEYS */;
INSERT INTO `core__module` VALUES (1,'Global',1,'Général',1),(2,'Business',1,'Business',0);
/*!40000 ALTER TABLE `core__module` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `core__pages`
--

DROP TABLE IF EXISTS `core__pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `core__pages` (
  `Id_Core_pages` int(11) NOT NULL AUTO_INCREMENT,
  `url_path` text DEFAULT NULL,
  `page_path` text DEFAULT NULL,
  `active` tinyint(4) DEFAULT NULL,
  `perm` int(11) DEFAULT NULL,
  `Id_moduleProject` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_Core_pages`),
  KEY `Id_moduleProject` (`Id_moduleProject`),
  CONSTRAINT `Core__pages_ibfk_1` FOREIGN KEY (`Id_moduleProject`) REFERENCES `core__module` (`Id_moduleProject`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `core__pages`
--

LOCK TABLES `core__pages` WRITE;
/*!40000 ALTER TABLE `core__pages` DISABLE KEYS */;
/*!40000 ALTER TABLE `core__pages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users__compagny`
--

DROP TABLE IF EXISTS `users__compagny`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users__compagny` (
  `Id_compagny` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Id_compagny`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users__compagny`
--

LOCK TABLES `users__compagny` WRITE;
/*!40000 ALTER TABLE `users__compagny` DISABLE KEYS */;
INSERT INTO `users__compagny` VALUES (1,'the super');
/*!40000 ALTER TABLE `users__compagny` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users__compagnyusergroup`
--

DROP TABLE IF EXISTS `users__compagnyusergroup`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users__compagnyusergroup` (
  `Id_compagny` int(11) NOT NULL,
  `Id_user_groupe` int(11) NOT NULL,
  PRIMARY KEY (`Id_compagny`,`Id_user_groupe`),
  KEY `Id_user_groupe` (`Id_user_groupe`),
  CONSTRAINT `Users__compagnyUserGroup_ibfk_1` FOREIGN KEY (`Id_compagny`) REFERENCES `users__compagny` (`Id_compagny`),
  CONSTRAINT `Users__compagnyUserGroup_ibfk_2` FOREIGN KEY (`Id_user_groupe`) REFERENCES `users__user_groupe` (`Id_user_groupe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users__compagnyusergroup`
--

LOCK TABLES `users__compagnyusergroup` WRITE;
/*!40000 ALTER TABLE `users__compagnyusergroup` DISABLE KEYS */;
INSERT INTO `users__compagnyusergroup` VALUES (1,1);
/*!40000 ALTER TABLE `users__compagnyusergroup` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users__groupmoduleperm`
--

DROP TABLE IF EXISTS `users__groupmoduleperm`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users__groupmoduleperm` (
  `Id_moduleProject` int(11) NOT NULL,
  `Id_user_groupe` int(11) NOT NULL,
  `level` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_moduleProject`,`Id_user_groupe`),
  KEY `Id_user_groupe` (`Id_user_groupe`),
  CONSTRAINT `Users__groupModulePerm_ibfk_1` FOREIGN KEY (`Id_moduleProject`) REFERENCES `core__module` (`Id_moduleProject`),
  CONSTRAINT `Users__groupModulePerm_ibfk_2` FOREIGN KEY (`Id_user_groupe`) REFERENCES `users__user_groupe` (`Id_user_groupe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users__groupmoduleperm`
--

LOCK TABLES `users__groupmoduleperm` WRITE;
/*!40000 ALTER TABLE `users__groupmoduleperm` DISABLE KEYS */;
INSERT INTO `users__groupmoduleperm` VALUES (1,1,6),(2,1,6);
/*!40000 ALTER TABLE `users__groupmoduleperm` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users__user_groupe`
--

DROP TABLE IF EXISTS `users__user_groupe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users__user_groupe` (
  `Id_user_groupe` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) DEFAULT NULL,
  `date_created` date DEFAULT NULL,
  `date_last_modified` date DEFAULT NULL,
  `default_compagny` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_user_groupe`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users__user_groupe`
--

LOCK TABLES `users__user_groupe` WRITE;
/*!40000 ALTER TABLE `users__user_groupe` DISABLE KEYS */;
INSERT INTO `users__user_groupe` VALUES (1,'admin','2025-01-08','2025-01-24',NULL);
/*!40000 ALTER TABLE `users__user_groupe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users__usermember`
--

DROP TABLE IF EXISTS `users__usermember`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users__usermember` (
  `Id_users` int(11) NOT NULL,
  `Id_user_groupe` int(11) NOT NULL,
  PRIMARY KEY (`Id_users`,`Id_user_groupe`),
  KEY `Id_user_groupe` (`Id_user_groupe`),
  CONSTRAINT `Users__userMember_ibfk_1` FOREIGN KEY (`Id_users`) REFERENCES `users__users` (`Id_users`),
  CONSTRAINT `Users__userMember_ibfk_2` FOREIGN KEY (`Id_user_groupe`) REFERENCES `users__user_groupe` (`Id_user_groupe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users__usermember`
--

LOCK TABLES `users__usermember` WRITE;
/*!40000 ALTER TABLE `users__usermember` DISABLE KEYS */;
INSERT INTO `users__usermember` VALUES (1,1);
/*!40000 ALTER TABLE `users__usermember` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users__usermoduleperm`
--

DROP TABLE IF EXISTS `users__usermoduleperm`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users__usermoduleperm` (
  `Id_users` int(11) NOT NULL,
  `Id_moduleProject` int(11) NOT NULL,
  `level` int(11) DEFAULT NULL,
  PRIMARY KEY (`Id_users`,`Id_moduleProject`),
  KEY `Id_moduleProject` (`Id_moduleProject`),
  CONSTRAINT `Users__userModulePerm_ibfk_1` FOREIGN KEY (`Id_users`) REFERENCES `users__users` (`Id_users`),
  CONSTRAINT `Users__userModulePerm_ibfk_2` FOREIGN KEY (`Id_moduleProject`) REFERENCES `core__module` (`Id_moduleProject`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users__usermoduleperm`
--

LOCK TABLES `users__usermoduleperm` WRITE;
/*!40000 ALTER TABLE `users__usermoduleperm` DISABLE KEYS */;
INSERT INTO `users__usermoduleperm` VALUES (1,2,6);
/*!40000 ALTER TABLE `users__usermoduleperm` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users__users`
--

DROP TABLE IF EXISTS `users__users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users__users` (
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
-- Dumping data for table `users__users`
--

LOCK TABLES `users__users` WRITE;
/*!40000 ALTER TABLE `users__users` DISABLE KEYS */;
INSERT INTO `users__users` VALUES (1,'Paul','GOUIN','root','root','gouinpaul2003@gmail.com','zqddzqdzq54dqz56dqz55dqz','2025-01-07','2025-01-01',1,3,NULL);
/*!40000 ALTER TABLE `users__users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users__work`
--

DROP TABLE IF EXISTS `users__work`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users__work` (
  `Id_users` int(11) NOT NULL,
  `Id_compagny` int(11) NOT NULL,
  PRIMARY KEY (`Id_users`,`Id_compagny`),
  KEY `Id_compagny` (`Id_compagny`),
  CONSTRAINT `Users__work_ibfk_1` FOREIGN KEY (`Id_users`) REFERENCES `users__users` (`Id_users`),
  CONSTRAINT `Users__work_ibfk_2` FOREIGN KEY (`Id_compagny`) REFERENCES `users__compagny` (`Id_compagny`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users__work`
--

LOCK TABLES `users__work` WRITE;
/*!40000 ALTER TABLE `users__work` DISABLE KEYS */;
INSERT INTO `users__work` VALUES (1,1);
/*!40000 ALTER TABLE `users__work` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-10-14 13:55:12
