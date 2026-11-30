-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: inventarioequipos_restaurada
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
-- Table structure for table `categorias`
--

DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categorias` (
  `id_categoria` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `descripcion` varchar(120) NOT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `prefijo_codigo` varchar(20) DEFAULT NULL,
  `ultimo_consecutivo` int(10) unsigned NOT NULL DEFAULT 0,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `nombre` (`nombre`),
  UNIQUE KEY `uq_categoria_prefijo` (`prefijo_codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias`
--

LOCK TABLES `categorias` WRITE;
/*!40000 ALTER TABLE `categorias` DISABLE KEYS */;
INSERT INTO `categorias` VALUES (2,'CELULARES','Dispositivo movil tactil','ACTIVO','ADP-TM',1,'2026-08-03 14:05:35','2026-09-29 08:45:55'),(4,'EQUIPOS DE COMPUTO','Equipos de computo tanto de escritorio como portatil','ACTIVO','ADP-PC',10,'2026-08-03 15:44:59','2026-10-19 09:18:45'),(6,'Programa','Programas elaborados para la empresa','ACTIVO','ADP-SW',3,'2026-08-14 13:06:24','2026-10-07 12:06:53'),(10,'SILLAS','Sillas que se encuentran en la empresa','ACTIVO','ADP-SE',5,'2026-08-18 13:52:33','2026-10-26 11:26:23'),(11,'Correos','Correos asignados','ACTIVO',NULL,0,'2026-08-18 13:55:29','2026-09-29 09:58:01'),(14,'CABLE','Diferentes cables que se dan al usuario','ACTIVO','ADP-CB',0,'2026-10-09 15:07:24',NULL);
/*!40000 ALTER TABLE `categorias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categoria_atributos`
--

DROP TABLE IF EXISTS `categoria_atributos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categoria_atributos` (
  `id_categoria_atributo` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_categoria` int(11) NOT NULL,
  `id_atributo` int(10) unsigned NOT NULL,
  `requerido` tinyint(1) NOT NULL DEFAULT 0,
  `orden_visual` smallint(5) unsigned NOT NULL DEFAULT 1,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_categoria_atributo`),
  UNIQUE KEY `uq_categoria_atributo` (`id_categoria`,`id_atributo`),
  UNIQUE KEY `uq_categoria_orden` (`id_categoria`,`orden_visual`),
  KEY `idx_categoria_atributos_listado` (`id_categoria`,`estado`,`orden_visual`),
  KEY `idx_categoria_atributos_atributo` (`id_atributo`),
  CONSTRAINT `fk_categoria_atributo_atributo` FOREIGN KEY (`id_atributo`) REFERENCES `atributos` (`id_atributo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_categoria_atributo_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON UPDATE CASCADE,
  CONSTRAINT `chk_categoria_atributo_requerido` CHECK (`requerido` in (0,1)),
  CONSTRAINT `chk_categoria_atributo_orden` CHECK (`orden_visual` >= 1)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categoria_atributos`
--

LOCK TABLES `categoria_atributos` WRITE;
/*!40000 ALTER TABLE `categoria_atributos` DISABLE KEYS */;
INSERT INTO `categoria_atributos` VALUES (4,2,25,1,1,'ACTIVO','2026-08-24 13:35:25','2026-08-24 08:56:27'),(6,2,32,0,2,'INACTIVO','2026-08-24 15:13:50','2026-08-25 11:17:11'),(7,2,30,1,3,'ACTIVO','2026-08-24 17:21:10',NULL),(8,2,28,0,4,'ACTIVO','2026-08-25 15:53:02',NULL),(9,4,25,1,1,'ACTIVO','2026-09-07 15:18:26','2026-10-02 09:56:48'),(10,4,1,1,2,'ACTIVO','2026-09-07 15:18:32',NULL),(11,4,4,0,3,'ACTIVO','2026-09-07 15:18:40',NULL),(14,4,30,0,4,'ACTIVO','2026-09-16 16:33:01',NULL),(15,4,43,0,5,'ACTIVO','2026-09-16 16:33:08',NULL),(16,4,38,0,6,'ACTIVO','2026-09-29 13:31:58',NULL),(18,2,46,1,5,'ACTIVO','2026-09-29 13:48:34',NULL),(19,2,47,1,6,'ACTIVO','2026-09-29 13:48:59',NULL),(20,10,48,1,1,'ACTIVO','2026-09-29 14:03:38',NULL),(21,6,25,1,1,'ACTIVO','2026-09-29 16:23:44',NULL),(22,4,49,1,7,'ACTIVO','2026-10-02 15:08:38',NULL),(23,4,50,1,8,'ACTIVO','2026-10-02 15:23:26',NULL),(24,6,48,0,2,'INACTIVO','2026-10-07 16:09:49','2026-10-07 11:09:53'),(26,4,51,1,9,'ACTIVO','2026-10-16 17:23:20',NULL),(27,10,52,0,2,'ACTIVO','2026-10-26 16:27:58',NULL);
/*!40000 ALTER TABLE `categoria_atributos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `codigos_inventario`
--

DROP TABLE IF EXISTS `codigos_inventario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `codigos_inventario` (
  `id_codigo` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(255) NOT NULL,
  `id_categoria` int(11) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_codigo`),
  UNIQUE KEY `codigo` (`codigo`),
  UNIQUE KEY `uq_codigo_categoria` (`id_codigo`,`id_categoria`),
  KEY `idx_codigo_inventario_id_categoria` (`id_categoria`),
  CONSTRAINT `fk_codigo_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=153 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `codigos_inventario`
--

LOCK TABLES `codigos_inventario` WRITE;
/*!40000 ALTER TABLE `codigos_inventario` DISABLE KEYS */;
INSERT INTO `codigos_inventario` VALUES (1,'ADP-TM001',2,'2026-09-11 15:03:19',NULL),(2,'ADP-PC001',4,'2026-09-11 15:03:19',NULL),(3,'ADP-PC002',4,'2026-09-11 15:03:19',NULL),(4,'ADP-PC003',4,'2026-09-11 15:03:19',NULL),(6,'ADP-PC004',4,'2026-09-17 13:41:55',NULL),(7,'ADP-PC005',4,'2026-09-21 15:19:30',NULL),(8,'ADP-PC006',4,'2026-09-29 13:21:57',NULL),(9,'ADP-PC007',4,'2026-09-29 13:22:43',NULL),(10,'ADP-SW001',6,'2026-09-29 16:24:58',NULL),(11,'ADP-SW002',6,'2026-09-29 16:25:18',NULL),(12,'ADP-SE001',10,'2026-10-07 16:51:34',NULL),(13,'ADP-SE002',10,'2026-10-07 16:51:54',NULL),(14,'ADP-SE003',10,'2026-10-07 16:52:17',NULL),(15,'ADP-SW003',6,'2026-10-07 17:06:53',NULL),(16,'ADP-SE004',10,'2026-10-09 13:33:01',NULL),(17,'ADP-PC008',4,'2026-10-15 13:35:31',NULL),(18,'ADP-PC009',4,'2026-10-16 17:29:37',NULL),(19,'ADP-PC010',4,'2026-10-19 14:18:45',NULL),(20,'ADP-SE005',10,'2026-10-26 16:26:23',NULL);
/*!40000 ALTER TABLE `codigos_inventario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL AUTO_INCREMENT,
  `id_categoria` int(11) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `estado` enum('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  `disponible` tinyint(1) NOT NULL DEFAULT 1,
  `id_area` int(11) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `version` int(10) unsigned NOT NULL DEFAULT 1,
  `token_creacion` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  PRIMARY KEY (`id_producto`),
  UNIQUE KEY `uq_producto_categoria` (`id_producto`,`id_categoria`),
  UNIQUE KEY `uq_producto_token_creacion` (`token_creacion`),
  KEY `idx_producto_categoria` (`id_categoria`),
  KEY `idx_producto_id_area` (`id_area`) USING BTREE,
  CONSTRAINT `fk_producto_area` FOREIGN KEY (`id_area`) REFERENCES `areas` (`id_area`) ON UPDATE CASCADE,
  CONSTRAINT `fk_producto_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=157 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (2,2,'Holaaa','INACTIVO',0,1,'2026-09-04 15:26:58','2026-09-21 09:20:33',2,NULL),(3,4,'Equipo','ACTIVO',1,2,'2026-09-07 15:57:35','2026-10-14 08:45:28',3,NULL),(6,4,'DELL OPTIPLEX 3020','ACTIVO',0,3,'2026-09-07 16:45:32','2026-10-19 09:22:24',5,NULL),(7,4,'DELL OPTIPLEX 7010','ACTIVO',1,3,'2026-09-08 16:40:44','2026-10-19 09:28:21',5,NULL),(9,4,'Computador dell nuevo','ACTIVO',0,8,'2026-09-17 13:41:55','2026-09-22 12:06:28',1,'36a911f75c0df5d66dfcfbc26f5cb3cc489fd6f650302016b86d602d75116580'),(10,2,'Prueba','ACTIVO',1,4,'2026-09-17 14:24:32','2026-10-01 09:54:15',2,'dc040226c20ca4815a90b85be7b7a36215f58232ced7e0842f09b92c80c2104e'),(11,4,'Dell Optiplex 3020','INACTIVO',0,4,'2026-09-21 15:19:30','2026-10-02 10:26:41',3,'b6329ce6ca95a3ecf740e9fc297c3b242a6869dd1d0b78861f015c40fd43a1db'),(12,6,'prueba desactivacion','INACTIVO',0,13,'2026-09-29 16:24:58','2026-10-20 11:18:26',3,'2a0798994124e7dd7b9f22dab7cf8c1f9d42f23a5941764f4cf0768b1fdf5e8c'),(13,6,'prueba','ACTIVO',0,14,'2026-09-29 16:25:18','2026-10-05 08:52:26',1,'915be2d9d09319f318d8aeb56f768f89a5212abca053055594db667e15b8219a'),(14,10,'Silla 1','ACTIVO',0,2,'2026-10-07 16:51:34','2026-10-22 11:07:40',1,'c6ce48bd926b822bd1adfc454cd14d776e3fe4bb82f0632e6b2c1b77300e20ee'),(15,10,'Silla ergonomica','ACTIVO',1,24,'2026-10-07 16:51:54',NULL,1,'8f80f6626122cfb73310ce4db52087fc5f478999dc0f0f6f92ccd7a1220e0b0f'),(16,10,'Silla ergonomica','ACTIVO',1,14,'2026-10-07 16:52:17',NULL,1,'82eae5c69a12d482478f8050ced9d285f4468c4f306569835f9f18386c10c1a0'),(17,6,'Prueba','ACTIVO',1,1,'2026-10-07 17:06:53',NULL,1,'cd27d5cb96ce576308181982627c4eec71e59632fc17734fbd8ecf425e9db586'),(18,10,'buena','ACTIVO',1,13,'2026-10-09 13:33:01',NULL,1,'4625d6801046e0ce3184953692f21b60be433fd8bcb8d500fcb2de256923ac9d'),(19,4,'HP LAPTOP 14','ACTIVO',1,18,'2026-10-14 13:56:34','2026-10-19 09:21:16',2,'3bac88fd334c7d7dc1ffee3f89a376cd48485cb3a28c1808f82a7342b7f48729'),(20,4,'HPLAPTOP 14','ACTIVO',1,19,'2026-10-14 13:58:31',NULL,1,'eeaef9f379dbf21598cfae2ce24dca0c9fc88fc2e62adc25c24de1f19d02e95c'),(21,4,'DELL OPTIPLEX 3020','ACTIVO',1,4,'2026-10-14 14:00:39','2026-10-19 09:23:50',2,'ba622a7b3ba7323887ce8244409d3a106d21be405dad9e1d815d8cc3f35c906e'),(22,4,'DELL LATITUDE 3440','ACTIVO',1,14,'2026-10-15 13:35:31','2026-11-24 14:12:00',2,'facc6308a68e6f0b131102ede4784fa99eb99e9931812989a367e87a40dca4ce'),(23,4,'HP COMPAQ 8100','ACTIVO',1,15,'2026-10-16 17:29:37','2026-10-19 09:27:43',2,'340432949609cb5a944eed5efe5a537dce0e2f5ef92092a906c0237d4346bb81'),(24,10,'SILLA ERGONOMICA','ACTIVO',1,3,'2026-10-26 16:26:23',NULL,1,'5f0de257e5e44383170cdd0b6f5f36283af0e55aeb581487b9e91453059ad972');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `producto_asignaciones`
--

DROP TABLE IF EXISTS `producto_asignaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `producto_asignaciones` (
  `id_producto_asignacion` int(10) NOT NULL AUTO_INCREMENT,
  `id_producto` int(10) NOT NULL,
  `id_usuario` int(10) unsigned NOT NULL,
  `fecha_asignacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_devolucion` datetime DEFAULT NULL,
  `asignacion_vigente` tinyint(4) GENERATED ALWAYS AS (case when `fecha_devolucion` is null then 1 else NULL end) STORED,
  PRIMARY KEY (`id_producto_asignacion`),
  UNIQUE KEY `uq_asignacion_usuario_vigente` (`id_producto`,`id_usuario`,`asignacion_vigente`),
  KEY `idx_producto_asignacion_id_producto` (`id_producto`),
  KEY `idx_producto_asignacion_id_usuario` (`id_usuario`),
  CONSTRAINT `fk_asignaciones_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON UPDATE CASCADE,
  CONSTRAINT `fk_asignaciones_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE,
  CONSTRAINT `ck_asignacion_fechas` CHECK (`fecha_devolucion` is null or `fecha_devolucion` >= `fecha_asignacion`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `producto_asignaciones`
--

LOCK TABLES `producto_asignaciones` WRITE;
/*!40000 ALTER TABLE `producto_asignaciones` DISABLE KEYS */;
INSERT INTO `producto_asignaciones` VALUES (5,9,46,'2026-09-22 17:06:28',NULL,1),(6,9,1,'2026-09-24 15:29:10',NULL,1),(7,9,33,'2026-09-24 10:30:25','2026-09-24 16:30:25',NULL),(8,11,33,'2026-09-24 10:29:43','2026-10-02 10:26:15',NULL),(9,12,40,'2026-09-29 11:25:32','2026-09-29 16:26:23',NULL),(11,12,36,'2026-09-30 13:18:32','2026-10-20 11:18:26',NULL),(19,13,39,'2026-09-30 10:35:20','2026-10-01 11:11:13',NULL),(20,6,32,'2026-09-30 14:55:37',NULL,1),(21,9,33,'2026-09-30 11:47:59','2026-09-30 15:32:14',NULL),(22,9,27,'2026-09-30 15:58:24',NULL,1),(24,13,34,'2026-10-01 10:12:17','2026-10-02 15:12:44',NULL),(25,13,42,'2026-10-02 10:12:16','2026-10-02 15:24:35',NULL),(26,13,46,'2026-10-05 13:52:26',NULL,1),(27,14,29,'2026-10-14 15:49:01','2026-10-14 12:29:18',NULL),(28,22,36,'2026-10-19 14:00:59','2026-10-19 09:01:17',NULL),(29,14,26,'2026-10-22 16:07:40',NULL,1),(30,9,33,'2026-11-25 19:07:39',NULL,1);
/*!40000 ALTER TABLE `producto_asignaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventario_movimientos`
--

DROP TABLE IF EXISTS `inventario_movimientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventario_movimientos` (
  `id_movimiento` int(11) NOT NULL AUTO_INCREMENT,
  `id_producto` int(11) NOT NULL,
  `tipo_movimiento` enum('ENTRADA','BAJA') NOT NULL,
  `fecha_movimiento` datetime NOT NULL DEFAULT current_timestamp(),
  `motivo` varchar(500) NOT NULL,
  `id_usuario_registro` int(10) unsigned NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_movimiento`),
  KEY `idx_movimiento_producto_fecha` (`id_producto`,`fecha_movimiento`),
  KEY `fk_movimiento_usuario` (`id_usuario_registro`),
  CONSTRAINT `fk_movimiento_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON UPDATE CASCADE,
  CONSTRAINT `fk_movimiento_usuario` FOREIGN KEY (`id_usuario_registro`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE,
  CONSTRAINT `ck_movimiento_motivo` CHECK (char_length(trim(`motivo`)) > 0)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventario_movimientos`
--

LOCK TABLES `inventario_movimientos` WRITE;
/*!40000 ALTER TABLE `inventario_movimientos` DISABLE KEYS */;
INSERT INTO `inventario_movimientos` VALUES (2,2,'BAJA','2026-09-17 09:23:26','Prueba',22,'2026-09-17 14:23:37'),(4,11,'BAJA','2026-10-02 10:26:15','equipo obsoleto,',22,'2026-10-02 15:26:41'),(5,12,'BAJA','2026-10-20 11:18:26','Prueba de auditoria',22,'2026-10-20 16:18:26');
/*!40000 ALTER TABLE `inventario_movimientos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `producto_atributo_valores`
--

DROP TABLE IF EXISTS `producto_atributo_valores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `producto_atributo_valores` (
  `id_producto_atributo_valor` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_producto` int(11) NOT NULL,
  `id_categoria_atributo` int(10) unsigned NOT NULL,
  `valor_texto` varchar(500) DEFAULT NULL,
  `valor_numero` decimal(18,4) DEFAULT NULL,
  `valor_fecha` date DEFAULT NULL,
  `valor_booleano` tinyint(1) DEFAULT NULL,
  `id_atributo_opcion` int(10) unsigned DEFAULT NULL,
  `id_atributo_unidad` int(10) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_producto_atributo_valor`),
  UNIQUE KEY `uq_producto_atributo` (`id_producto`,`id_categoria_atributo`),
  KEY `fk_producto_valor_opcion` (`id_atributo_opcion`),
  KEY `idx_producto_atributos_producto` (`id_producto`),
  KEY `idx_producto_atributos_relacion` (`id_categoria_atributo`),
  KEY `idx_producto_atributos_texto` (`id_categoria_atributo`,`valor_texto`),
  KEY `idx_producto_atributos_numero` (`id_categoria_atributo`,`valor_numero`),
  KEY `idx_producto_atributos_fecha` (`id_categoria_atributo`,`valor_fecha`),
  KEY `idx_producto_atributos_booleano` (`id_categoria_atributo`,`valor_booleano`),
  KEY `idx_producto_atributos_opcion` (`id_categoria_atributo`,`id_atributo_opcion`),
  KEY `idx_producto_atributos_unidad` (`id_atributo_unidad`),
  CONSTRAINT `fk_producto_valor_categoria_atributo` FOREIGN KEY (`id_categoria_atributo`) REFERENCES `categoria_atributos` (`id_categoria_atributo`) ON UPDATE CASCADE,
  CONSTRAINT `fk_producto_valor_opcion` FOREIGN KEY (`id_atributo_opcion`) REFERENCES `atributo_opciones` (`id_atributo_opcion`) ON UPDATE CASCADE,
  CONSTRAINT `fk_producto_valor_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON UPDATE CASCADE,
  CONSTRAINT `fk_producto_valor_unidad` FOREIGN KEY (`id_atributo_unidad`) REFERENCES `atributo_unidades` (`id_atributo_unidad`) ON UPDATE CASCADE,
  CONSTRAINT `chk_producto_valor_booleano` CHECK (`valor_booleano` is null or `valor_booleano` in (0,1)),
  CONSTRAINT `chk_producto_un_solo_valor` CHECK ((`valor_texto` is not null) + (`valor_numero` is not null) + (`valor_fecha` is not null) + (`valor_booleano` is not null) + (`id_atributo_opcion` is not null) = 1)
) ENGINE=InnoDB AUTO_INCREMENT=1132 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `producto_atributo_valores`
--

LOCK TABLES `producto_atributo_valores` WRITE;
/*!40000 ALTER TABLE `producto_atributo_valores` DISABLE KEYS */;
INSERT INTO `producto_atributo_valores` VALUES (1,2,4,'Motorola',NULL,NULL,NULL,NULL,NULL,'2026-09-04 15:26:58',NULL),(2,2,7,'SYCOM',NULL,NULL,NULL,NULL,NULL,'2026-09-04 15:26:58',NULL),(3,2,8,NULL,6.0000,NULL,NULL,NULL,2,'2026-09-04 15:26:58',NULL),(4,3,10,NULL,4.0000,NULL,NULL,NULL,1,'2026-09-07 15:57:35','2026-10-14 08:45:28'),(5,3,11,NULL,NULL,NULL,1,NULL,NULL,'2026-09-07 15:57:35',NULL),(6,3,9,'HP',NULL,NULL,NULL,NULL,NULL,'2026-09-07 15:57:35',NULL),(7,6,10,NULL,5.0000,NULL,NULL,NULL,1,'2026-09-07 16:45:33',NULL),(9,6,9,'DELL',NULL,NULL,NULL,NULL,NULL,'2026-09-07 16:45:33','2026-10-14 08:51:13'),(10,7,9,'DELL',NULL,NULL,NULL,NULL,NULL,'2026-09-08 16:40:44','2026-10-19 09:28:21'),(11,7,10,NULL,6.0000,NULL,NULL,NULL,1,'2026-09-08 16:40:44','2026-10-19 09:18:45'),(12,7,11,NULL,NULL,NULL,1,NULL,NULL,'2026-09-08 16:40:44',NULL),(14,9,9,'DELL',NULL,NULL,NULL,NULL,NULL,'2026-09-17 13:41:55',NULL),(15,9,10,NULL,8.0000,NULL,NULL,NULL,1,'2026-09-17 13:41:55',NULL),(16,9,11,NULL,NULL,NULL,1,NULL,NULL,'2026-09-17 13:41:55',NULL),(17,9,14,'2013',NULL,NULL,NULL,NULL,NULL,'2026-09-17 13:41:55',NULL),(18,9,15,NULL,NULL,NULL,NULL,16,NULL,'2026-09-17 13:41:55',NULL),(19,10,4,'MOTOROLA',NULL,NULL,NULL,NULL,NULL,'2026-09-17 14:24:32',NULL),(20,10,7,'NO',NULL,NULL,NULL,NULL,NULL,'2026-09-17 14:24:33',NULL),(21,10,8,NULL,15.0000,NULL,NULL,NULL,2,'2026-09-17 14:24:33',NULL),(22,11,9,'HP',NULL,NULL,NULL,NULL,NULL,'2026-09-21 15:19:30',NULL),(23,11,10,NULL,4.0000,NULL,NULL,NULL,1,'2026-09-21 15:19:30',NULL),(24,11,11,NULL,NULL,NULL,0,NULL,NULL,'2026-09-21 15:19:30',NULL),(25,11,14,'2013',NULL,NULL,NULL,NULL,NULL,'2026-09-21 15:19:30',NULL),(26,11,15,NULL,NULL,NULL,NULL,17,NULL,'2026-09-21 15:19:30',NULL),(27,12,21,'prueba 1',NULL,NULL,NULL,NULL,NULL,'2026-09-29 16:24:58',NULL),(28,13,21,'prueba 2',NULL,NULL,NULL,NULL,NULL,'2026-09-29 16:25:18',NULL),(29,10,18,'12345678',NULL,NULL,NULL,NULL,NULL,'2026-10-01 14:54:16',NULL),(30,10,19,'10C',NULL,NULL,NULL,NULL,NULL,'2026-10-01 14:54:16',NULL),(31,3,22,'Core i5 650',NULL,NULL,NULL,NULL,NULL,'2026-10-02 15:10:07','2026-10-14 08:45:28'),(32,14,20,NULL,NULL,NULL,NULL,20,NULL,'2026-10-07 16:51:34',NULL),(33,15,20,NULL,NULL,NULL,NULL,21,NULL,'2026-10-07 16:51:54',NULL),(34,16,20,NULL,NULL,NULL,NULL,22,NULL,'2026-10-07 16:52:17',NULL),(35,17,21,'prueba 1',NULL,NULL,NULL,NULL,NULL,'2026-10-07 17:06:53',NULL),(36,18,20,NULL,NULL,NULL,NULL,20,NULL,'2026-10-09 13:33:01',NULL),(37,3,15,NULL,NULL,NULL,NULL,16,NULL,'2026-10-14 13:45:28',NULL),(38,3,16,'COMPAQ 8100 ELITE',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:45:28',NULL),(39,3,23,'i',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:45:28',NULL),(40,6,16,'OPTIPLEX 3020',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:51:13',NULL),(41,6,22,'Core i3 4160',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:51:13',NULL),(42,6,23,'FCTBV52',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:51:13','2026-10-19 09:22:24'),(43,19,9,'HP',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:56:34','2026-10-19 09:21:16'),(44,19,10,NULL,16.0000,NULL,NULL,NULL,1,'2026-10-14 13:56:34',NULL),(45,19,11,NULL,NULL,NULL,1,NULL,NULL,'2026-10-14 13:56:34',NULL),(46,19,16,'LAPTOP 14-cK0024la',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:56:34',NULL),(47,19,22,'Core i5',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:56:34',NULL),(48,19,23,'5CG9227P9Q',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:56:34',NULL),(49,20,9,'HP',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:58:31',NULL),(50,20,10,NULL,16.0000,NULL,NULL,NULL,1,'2026-10-14 13:58:31',NULL),(51,20,11,NULL,NULL,NULL,1,NULL,NULL,'2026-10-14 13:58:31',NULL),(52,20,16,'LAPTOP 14-cK0024la',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:58:31',NULL),(53,20,22,'Core i7 7500U',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:58:31',NULL),(54,20,23,'5CG9227SN0',NULL,NULL,NULL,NULL,NULL,'2026-10-14 13:58:31',NULL),(55,21,9,'DELL',NULL,NULL,NULL,NULL,NULL,'2026-10-14 14:00:39',NULL),(56,21,10,NULL,6.0000,NULL,NULL,NULL,1,'2026-10-14 14:00:39',NULL),(57,21,16,'OPTIPLEX 3020',NULL,NULL,NULL,NULL,NULL,'2026-10-14 14:00:39',NULL),(58,21,22,'Core i3 4160',NULL,NULL,NULL,NULL,NULL,'2026-10-14 14:00:39',NULL),(59,21,23,'JRXGR52',NULL,NULL,NULL,NULL,NULL,'2026-10-14 14:00:39',NULL),(60,22,9,'DELL',NULL,NULL,NULL,NULL,NULL,'2026-10-15 13:35:31',NULL),(61,22,10,NULL,4.0000,NULL,NULL,NULL,1,'2026-10-15 13:35:31',NULL),(62,22,11,NULL,NULL,NULL,1,NULL,NULL,'2026-10-15 13:35:31',NULL),(63,22,15,NULL,NULL,NULL,NULL,16,NULL,'2026-10-15 13:35:31',NULL),(64,22,16,'LATITUDE 3440',NULL,NULL,NULL,NULL,NULL,'2026-10-15 13:35:31',NULL),(65,22,22,'Core i5 4200-u',NULL,NULL,NULL,NULL,NULL,'2026-10-15 13:35:31',NULL),(66,22,23,'6728412',NULL,NULL,NULL,NULL,NULL,'2026-10-15 13:35:31',NULL),(67,23,9,'HP',NULL,NULL,NULL,NULL,NULL,'2026-10-16 17:29:37','2026-10-19 09:27:43'),(68,23,10,NULL,4.0000,NULL,NULL,NULL,1,'2026-10-16 17:29:37',NULL),(69,23,11,NULL,NULL,NULL,1,NULL,NULL,'2026-10-16 17:29:37',NULL),(70,23,16,'COMPAQ 8100 ELITE',NULL,NULL,NULL,NULL,NULL,'2026-10-16 17:29:37',NULL),(71,23,22,'Core i5 650',NULL,NULL,NULL,NULL,NULL,'2026-10-16 17:29:37',NULL),(72,23,23,'MXL0511KMV',NULL,NULL,NULL,NULL,NULL,'2026-10-16 17:29:37',NULL),(73,23,26,NULL,320.0000,NULL,NULL,NULL,8,'2026-10-16 17:29:37',NULL),(74,7,15,NULL,NULL,NULL,NULL,16,NULL,'2026-10-19 14:18:45',NULL),(75,7,16,'OPTIPLEX 7010',NULL,NULL,NULL,NULL,NULL,'2026-10-19 14:18:45',NULL),(76,7,22,'Core I5',NULL,NULL,NULL,NULL,NULL,'2026-10-19 14:18:45',NULL),(77,7,23,'1Q9G8V1',NULL,NULL,NULL,NULL,NULL,'2026-10-19 14:18:45',NULL),(78,7,26,NULL,320.0000,NULL,NULL,NULL,8,'2026-10-19 14:18:45',NULL),(79,19,15,NULL,NULL,NULL,NULL,16,NULL,'2026-10-19 14:21:16',NULL),(80,19,26,NULL,1.0000,NULL,NULL,NULL,9,'2026-10-19 14:21:16',NULL),(81,6,11,NULL,NULL,NULL,1,NULL,NULL,'2026-10-19 14:22:24',NULL),(82,6,15,NULL,NULL,NULL,NULL,16,NULL,'2026-10-19 14:22:24',NULL),(83,6,26,NULL,500.0000,NULL,NULL,NULL,8,'2026-10-19 14:22:24',NULL),(84,21,11,NULL,NULL,NULL,0,NULL,NULL,'2026-10-19 14:23:50',NULL),(85,21,15,NULL,NULL,NULL,NULL,16,NULL,'2026-10-19 14:23:50',NULL),(86,21,26,NULL,500.0000,NULL,NULL,NULL,8,'2026-10-19 14:23:50',NULL),(87,24,20,NULL,NULL,NULL,NULL,20,NULL,'2026-10-26 16:26:23',NULL),(88,22,26,NULL,8.0000,NULL,NULL,NULL,8,'2026-11-24 19:12:00',NULL);
/*!40000 ALTER TABLE `producto_atributo_valores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `producto_codigos`
--

DROP TABLE IF EXISTS `producto_codigos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `producto_codigos` (
  `id_producto_codigo` int(11) NOT NULL AUTO_INCREMENT,
  `id_producto` int(11) NOT NULL,
  `id_codigo` int(11) NOT NULL,
  `id_categoria` int(11) NOT NULL,
  `fecha_inicio` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_fin` datetime DEFAULT NULL,
  `origen` enum('MIGRACION','ASIGNACION') NOT NULL DEFAULT 'ASIGNACION',
  `producto_vigente` int(11) GENERATED ALWAYS AS (case when `fecha_fin` is null then `id_producto` else NULL end) STORED,
  `codigo_vigente` int(11) GENERATED ALWAYS AS (case when `fecha_fin` is null then `id_codigo` else NULL end) STORED,
  PRIMARY KEY (`id_producto_codigo`),
  UNIQUE KEY `uq_producto_codigo_vigente` (`producto_vigente`),
  UNIQUE KEY `uq_codigo_producto_vigente` (`codigo_vigente`),
  KEY `fk_historial_producto_categoria` (`id_producto`,`id_categoria`),
  KEY `fk_historial_codigo_categoria` (`id_codigo`,`id_categoria`),
  CONSTRAINT `fk_historial_codigo_categoria` FOREIGN KEY (`id_codigo`, `id_categoria`) REFERENCES `codigos_inventario` (`id_codigo`, `id_categoria`),
  CONSTRAINT `fk_historial_producto_categoria` FOREIGN KEY (`id_producto`, `id_categoria`) REFERENCES `productos` (`id_producto`, `id_categoria`),
  CONSTRAINT `ck_codigo_fechas` CHECK (`fecha_fin` is null or `fecha_fin` >= `fecha_inicio`)
) ENGINE=InnoDB AUTO_INCREMENT=162 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish2_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `producto_codigos`
--

LOCK TABLES `producto_codigos` WRITE;
/*!40000 ALTER TABLE `producto_codigos` DISABLE KEYS */;
INSERT INTO `producto_codigos` VALUES (1,2,1,2,'2026-09-11 10:03:19','2026-09-17 09:23:26','MIGRACION',NULL,NULL),(2,3,2,4,'2026-09-11 10:03:19',NULL,'MIGRACION',3,2),(3,6,3,4,'2026-09-11 10:03:19',NULL,'MIGRACION',6,3),(4,7,4,4,'2026-09-11 10:03:19','2026-09-29 08:21:57','MIGRACION',NULL,NULL),(11,9,6,4,'2026-09-17 08:41:55',NULL,'ASIGNACION',9,6),(12,10,1,2,'2026-09-17 09:24:32',NULL,'ASIGNACION',10,1),(13,11,7,4,'2026-09-21 10:19:30','2026-10-02 10:26:15','ASIGNACION',NULL,NULL),(14,7,8,4,'2026-09-29 08:21:57','2026-09-29 08:22:43','ASIGNACION',NULL,NULL),(15,7,9,4,'2026-09-29 08:22:43','2026-10-19 09:18:45','ASIGNACION',NULL,NULL),(16,12,10,6,'2026-09-29 11:24:58','2026-10-20 11:18:26','ASIGNACION',NULL,NULL),(17,13,11,6,'2026-09-29 11:25:18',NULL,'ASIGNACION',13,11),(18,14,12,10,'2026-10-07 11:51:34',NULL,'ASIGNACION',14,12),(19,15,13,10,'2026-10-07 11:51:54',NULL,'ASIGNACION',15,13),(20,16,14,10,'2026-10-07 11:52:17',NULL,'ASIGNACION',16,14),(21,17,15,6,'2026-10-07 12:06:53',NULL,'ASIGNACION',17,15),(22,18,16,10,'2026-10-09 08:33:01',NULL,'ASIGNACION',18,16),(23,19,4,4,'2026-10-14 08:56:34',NULL,'ASIGNACION',19,4),(24,20,7,4,'2026-10-14 08:58:31',NULL,'ASIGNACION',20,7),(25,21,8,4,'2026-10-14 09:00:39',NULL,'ASIGNACION',21,8),(26,22,17,4,'2026-10-15 08:35:31',NULL,'ASIGNACION',22,17),(27,23,18,4,'2026-10-16 12:29:37',NULL,'ASIGNACION',23,18),(28,7,19,4,'2026-10-19 09:18:45',NULL,'ASIGNACION',7,19),(29,24,20,10,'2026-10-26 11:26:23',NULL,'ASIGNACION',24,20);
/*!40000 ALTER TABLE `producto_codigos` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-30 11:54:14
