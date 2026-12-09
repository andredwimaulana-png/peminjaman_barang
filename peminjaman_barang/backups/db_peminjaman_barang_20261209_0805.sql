-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: db_peminjaman_barang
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
-- Table structure for table `barang`
--

DROP TABLE IF EXISTS `barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL AUTO_INCREMENT,
  `id_kategori` int(11) NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `barcode` varchar(30) DEFAULT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `keterangan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_barang`),
  UNIQUE KEY `uq_barang_kode` (`kode_barang`),
  UNIQUE KEY `uq_barang_barcode` (`barcode`),
  KEY `fk_barang_kategori` (`id_kategori`),
  KEY `idx_barang_nama` (`nama_barang`),
  CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `barang`
--

LOCK TABLES `barang` WRITE;
/*!40000 ALTER TABLE `barang` DISABLE KEYS */;
INSERT INTO `barang` VALUES (1,1,'BRG-001','BRG-001','Laptop Praktik',9,'baik',NULL),(2,1,'BRG-002','BRG-002','Mouse USB',14,'baik',NULL),(3,2,'BRG-003','BRG-003','Router MikroTik',5,'baik',NULL),(4,2,'BRG-004','BRG-004','Switch 8 Port',5,'baik',NULL),(5,2,'BRG-005','BRG-005','Crimping Tool',8,'baik',NULL),(6,3,'BRG-006','BRG-006','Multimeter Digital',7,'baik',NULL),(7,3,'BRG-007','BRG-007','Solder Set',5,'rusak ringan',NULL),(8,4,'BRG-008','BRG-008','Proyektor',3,'baik',NULL),(9,1,'BRG-009','BRG-009','Keyboard USB',12,'baik',NULL),(10,1,'BRG-PC','BRG-PC','PC Desktop Lab',31,'baik','Dilacak per unit, PC-0001 sampai PC-0031');
/*!40000 ALTER TABLE `barang` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_barang_bi_barcode
BEFORE INSERT ON barang
FOR EACH ROW
BEGIN
  IF NEW.barcode IS NULL OR NEW.barcode = '' THEN
    SET NEW.barcode = NEW.kode_barang;
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_alat_bu_cek_stok
BEFORE UPDATE ON barang
FOR EACH ROW
BEGIN
  IF NEW.stok < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok alat tidak boleh negatif';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `kategori`
--

DROP TABLE IF EXISTS `kategori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uq_kategori_nama` (`nama_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategori`
--

LOCK TABLES `kategori` WRITE;
/*!40000 ALTER TABLE `kategori` DISABLE KEYS */;
INSERT INTO `kategori` VALUES (1,'Komputer',NULL),(2,'Jaringan',NULL),(3,'Elektronika',NULL),(4,'Presentasi',NULL);
/*!40000 ALTER TABLE `kategori` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_aktivitas`
--

DROP TABLE IF EXISTS `log_aktivitas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_aktivitas` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) DEFAULT NULL,
  `aktivitas` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_log`),
  KEY `fk_log_user` (`id_user`),
  KEY `idx_log_waktu` (`waktu`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_aktivitas`
--

LOCK TABLES `log_aktivitas` WRITE;
/*!40000 ALTER TABLE `log_aktivitas` DISABLE KEYS */;
INSERT INTO `log_aktivitas` VALUES (1,4,'PENGAJUAN PEMINJAMAN','Peminjaman #1, jumlah: 2','2026-12-07 04:52:03'),(2,2,'STATUS DISETUJUI','Peminjaman #1 berubah status dari menunggu menjadi disetujui','2026-12-07 04:52:25'),(3,2,'STATUS DIKEMBALIKAN','Peminjaman #1 berubah status dari disetujui menjadi dikembalikan','2026-12-07 04:52:56'),(4,3,'PENGAJUAN PEMINJAMAN','Peminjaman #2, jumlah: 5','2026-12-07 04:54:18'),(5,2,'STATUS DITOLAK','Peminjaman #2 berubah status dari menunggu menjadi ditolak','2026-12-07 04:54:33'),(6,3,'PENGAJUAN PEMINJAMAN','Peminjaman #3, jumlah: 1','2026-12-07 04:55:28'),(7,3,'PENGAJUAN PEMINJAMAN','Peminjaman #4, jumlah: 1','2026-12-07 04:55:53'),(8,3,'PENGAJUAN PEMINJAMAN','Peminjaman #5, jumlah: 1','2026-12-07 04:56:01'),(9,4,'PENGAJUAN PEMINJAMAN','Peminjaman #6, jumlah: 1','2026-12-08 04:13:55'),(10,1,'STATUS DISETUJUI','Peminjaman #5 berubah status dari menunggu menjadi disetujui','2026-12-09 05:47:04'),(11,1,'STATUS DISETUJUI','Peminjaman #3 berubah status dari menunggu menjadi disetujui','2026-12-09 05:47:21'),(12,1,'STATUS DISETUJUI','Peminjaman #4 berubah status dari menunggu menjadi disetujui','2026-12-09 05:47:23');
/*!40000 ALTER TABLE `log_aktivitas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `peminjaman`
--

DROP TABLE IF EXISTS `peminjaman`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `id_unit` int(11) DEFAULT NULL,
  `id_petugas` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `tgl_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali_rencana` date NOT NULL,
  `status` enum('menunggu','disetujui','ditolak','dikembalikan') NOT NULL DEFAULT 'menunggu',
  `catatan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_peminjaman`),
  KEY `fk_pinjam_user` (`id_user`),
  KEY `fk_pinjam_barang` (`id_barang`),
  KEY `fk_pinjam_petugas` (`id_petugas`),
  KEY `idx_peminjaman_status` (`status`),
  KEY `fk_peminjaman_unit` (`id_unit`),
  CONSTRAINT `fk_peminjaman_unit` FOREIGN KEY (`id_unit`) REFERENCES `unit_barang` (`id_unit`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pinjam_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pinjam_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pinjam_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `chk_pinjam_jumlah` CHECK (`jumlah` > 0),
  CONSTRAINT `chk_pinjam_tanggal` CHECK (`tgl_kembali_rencana` >= `tgl_pinjam`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `peminjaman`
--

LOCK TABLES `peminjaman` WRITE;
/*!40000 ALTER TABLE `peminjaman` DISABLE KEYS */;
INSERT INTO `peminjaman` VALUES (1,4,3,NULL,2,2,'2026-12-07 11:52:03','2026-12-07','2026-12-09','dikembalikan',NULL),(2,3,8,NULL,2,5,'2026-12-07 11:54:18','2026-12-07','2026-12-09','ditolak','Stok tidak mencukupi'),(3,3,1,NULL,1,1,'2026-12-07 11:55:28','2026-12-07','2026-12-10','disetujui',NULL),(4,3,2,NULL,1,1,'2026-12-07 11:55:53','2026-12-07','2026-12-10','disetujui',NULL),(5,3,4,NULL,1,1,'2026-12-07 11:56:01','2026-12-07','2026-12-10','disetujui',NULL),(6,4,6,NULL,2,1,'2026-12-08 11:13:55','2026-11-28','2026-12-03','disetujui',NULL);
/*!40000 ALTER TABLE `peminjaman` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_peminjaman_ai_log
AFTER INSERT ON peminjaman
FOR EACH ROW
BEGIN
  INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
  VALUES (NEW.id_user, 'PENGAJUAN PEMINJAMAN',
          CONCAT('Peminjaman #', NEW.id_peminjaman, ', jumlah: ', NEW.jumlah));
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_peminjaman_au_log
AFTER UPDATE ON peminjaman
FOR EACH ROW
BEGIN
  IF OLD.status <> NEW.status THEN
    INSERT INTO log_aktivitas (id_user, aktivitas, keterangan)
    VALUES (COALESCE(NEW.id_petugas, NEW.id_user),
            CONCAT('STATUS ', UPPER(NEW.status)),
            CONCAT('Peminjaman #', NEW.id_peminjaman, ' berubah status dari ',
                   OLD.status, ' menjadi ', NEW.status));
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_peminjaman_au_unit
AFTER UPDATE ON peminjaman
FOR EACH ROW
BEGIN
    IF NEW.id_unit IS NOT NULL AND OLD.status <> NEW.status THEN
        IF NEW.status = 'disetujui' THEN
            UPDATE unit_barang SET status = 'dipinjam' WHERE id_unit = NEW.id_unit;
        ELSEIF NEW.status = 'dikembalikan' THEN
            UPDATE unit_barang SET status = 'tersedia' WHERE id_unit = NEW.id_unit AND status = 'dipinjam';
        END IF;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `pengembalian`
--

DROP TABLE IF EXISTS `pengembalian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pengembalian` (
  `id_pengembalian` int(11) NOT NULL AUTO_INCREMENT,
  `id_peminjaman` int(11) NOT NULL,
  `id_petugas` int(11) NOT NULL,
  `tgl_kembali` date NOT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `hari_terlambat` int(11) NOT NULL DEFAULT 0,
  `denda` decimal(10,2) NOT NULL DEFAULT 0.00,
  `catatan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_pengembalian`),
  UNIQUE KEY `uq_pengembalian_peminjaman` (`id_peminjaman`),
  KEY `fk_kembali_petugas` (`id_petugas`),
  CONSTRAINT `fk_kembali_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  CONSTRAINT `fk_kembali_pinjam` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengembalian`
--

LOCK TABLES `pengembalian` WRITE;
/*!40000 ALTER TABLE `pengembalian` DISABLE KEYS */;
INSERT INTO `pengembalian` VALUES (1,1,2,'2026-12-13','baik',4,16000.00,NULL);
/*!40000 ALTER TABLE `pengembalian` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_pengembalian_ai
AFTER INSERT ON pengembalian
FOR EACH ROW
BEGIN
  DECLARE v_id_barang INT;
  DECLARE v_jumlah INT;

  SELECT id_barang, jumlah INTO v_id_barang, v_jumlah
  FROM peminjaman
  WHERE id_peminjaman = NEW.id_peminjaman;

  UPDATE barang SET stok = stok + v_jumlah WHERE id_barang = v_id_barang;

  UPDATE peminjaman SET status = 'dikembalikan'
  WHERE id_peminjaman = NEW.id_peminjaman;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `unit_barang`
--

DROP TABLE IF EXISTS `unit_barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `unit_barang` (
  `id_unit` int(11) NOT NULL AUTO_INCREMENT,
  `id_barang` int(11) NOT NULL,
  `kode_aset` varchar(20) NOT NULL,
  `nomor_seri` varchar(50) DEFAULT NULL,
  `lokasi` varchar(100) DEFAULT NULL,
  `status` enum('tersedia','dipinjam','rusak','hilang') NOT NULL DEFAULT 'tersedia',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_unit`),
  UNIQUE KEY `uq_unit_kode` (`kode_aset`),
  KEY `fk_unit_barang` (`id_barang`),
  KEY `idx_unit_status` (`status`),
  CONSTRAINT `fk_unit_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `unit_barang`
--

LOCK TABLES `unit_barang` WRITE;
/*!40000 ALTER TABLE `unit_barang` DISABLE KEYS */;
INSERT INTO `unit_barang` VALUES (1,10,'PC-0001',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(2,10,'PC-0011',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(3,10,'PC-0021',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(4,10,'PC-0031',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(5,10,'PC-0002',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(6,10,'PC-0012',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(7,10,'PC-0022',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(8,10,'PC-0003',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(9,10,'PC-0013',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(10,10,'PC-0023',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(11,10,'PC-0004',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(12,10,'PC-0014',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(13,10,'PC-0024',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(14,10,'PC-0005',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(15,10,'PC-0015',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(16,10,'PC-0025',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(17,10,'PC-0006',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(18,10,'PC-0016',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(19,10,'PC-0026',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(20,10,'PC-0007',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(21,10,'PC-0017',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(22,10,'PC-0027',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(23,10,'PC-0008',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(24,10,'PC-0018',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(25,10,'PC-0028',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(26,10,'PC-0009',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(27,10,'PC-0019',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(28,10,'PC-0029',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(29,10,'PC-0010',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(30,10,'PC-0020',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21'),(31,10,'PC-0030',NULL,'Lab RPL','tersedia','2026-12-09 01:57:21');
/*!40000 ALTER TABLE `unit_barang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','petugas','peminjam') NOT NULL DEFAULT 'peminjam',
  `no_telp` varchar(15) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Administrator','admin','240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9','admin','081200000001','aktif','2026-12-07 04:49:22'),(2,'Budi Petugas','petugas1','2dad904f71aa0dcf6ea1addaa084a5865ffe448e4d3f900668e1cc7e7b6153d7','petugas','081200000002','aktif','2026-12-07 04:49:22'),(3,'Siti Aminah','siswa1','ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9','peminjam','081200000003','aktif','2026-12-07 04:49:22'),(4,'Andi Pratama','siswa2','ca82d8a67832679fdc39c9156f087e31236b833ee7371eb3d6e081aeb90016c9','peminjam','081200000004','aktif','2026-12-07 04:49:22');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `v_inventaris_barang`
--

DROP TABLE IF EXISTS `v_inventaris_barang`;
/*!50001 DROP VIEW IF EXISTS `v_inventaris_barang`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_inventaris_barang` AS SELECT
 1 AS `id_barang`,
  1 AS `kode_barang`,
  1 AS `barcode`,
  1 AS `nama_barang`,
  1 AS `nama_kategori`,
  1 AS `kondisi`,
  1 AS `stok_tersedia`,
  1 AS `sedang_dipinjam`,
  1 AS `total_aset` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_laporan_peminjaman`
--

DROP TABLE IF EXISTS `v_laporan_peminjaman`;
/*!50001 DROP VIEW IF EXISTS `v_laporan_peminjaman`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_laporan_peminjaman` AS SELECT
 1 AS `id_peminjaman`,
  1 AS `peminjam`,
  1 AS `nama_barang`,
  1 AS `nama_kategori`,
  1 AS `jumlah`,
  1 AS `tgl_pinjam`,
  1 AS `tgl_kembali_rencana`,
  1 AS `tgl_kembali`,
  1 AS `denda`,
  1 AS `status` */;
SET character_set_client = @saved_cs_client;

--
-- Dumping events for database 'db_peminjaman_barang'
--

--
-- Dumping routines for database 'db_peminjaman_barang'
--
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP FUNCTION IF EXISTS `fn_hitung_denda` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_hitung_denda`(p_rencana DATE, p_kembali DATE, p_jumlah INT) RETURNS decimal(10,2)
    DETERMINISTIC
BEGIN
  DECLARE v_selisih INT;
  SET v_selisih = DATEDIFF(p_kembali, p_rencana);
  IF v_selisih > 0 THEN
    RETURN v_selisih * p_jumlah * 2000;
  END IF;
  RETURN 0;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP FUNCTION IF EXISTS `fn_pinjam_aktif` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_pinjam_aktif`(p_id_user INT) RETURNS int(11)
    READS SQL DATA
BEGIN
  DECLARE v_total INT;
  SELECT COUNT(*) INTO v_total
  FROM peminjaman
  WHERE id_user = p_id_user
    AND status IN ('menunggu','disetujui');
  RETURN v_total;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_ajukan_peminjaman` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_ajukan_peminjaman`(
  IN p_id_user INT,
  IN p_id_barang INT,
  IN p_jumlah INT,
  IN p_tgl_pinjam DATE,
  IN p_tgl_kembali DATE
)
BEGIN
  IF fn_pinjam_aktif(p_id_user) >= 3 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Peminjaman ditolak: peminjam sudah memiliki 3 peminjaman aktif';
  END IF;

  INSERT INTO peminjaman (id_user, id_barang, jumlah, tgl_pinjam, tgl_kembali_rencana)
  VALUES (p_id_user, p_id_barang, p_jumlah, p_tgl_pinjam, p_tgl_kembali);

  SELECT LAST_INSERT_ID() AS id_peminjaman_baru;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_proses_pengembalian` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proses_pengembalian`(
  IN p_id_peminjaman INT,
  IN p_id_petugas INT,
  IN p_tgl_kembali DATE,
  IN p_kondisi VARCHAR(20)
)
BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_rencana DATE;
  DECLARE v_jumlah INT;
  DECLARE v_hari INT;
  DECLARE v_denda DECIMAL(10,2);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SELECT 'GAGAL: terjadi kesalahan SQL, transaksi dibatalkan' AS pesan;
  END;

  START TRANSACTION;

  SELECT status, tgl_kembali_rencana, jumlah
    INTO v_status, v_rencana, v_jumlah
  FROM peminjaman
  WHERE id_peminjaman = p_id_peminjaman
  FOR UPDATE;

  IF v_status IS NULL OR v_status <> 'disetujui' THEN
    ROLLBACK;
    SELECT 'GAGAL: peminjaman tidak ditemukan atau status bukan disetujui' AS pesan;
  ELSE
    SET v_hari  = GREATEST(DATEDIFF(p_tgl_kembali, v_rencana), 0);
    SET v_denda = fn_hitung_denda(v_rencana, p_tgl_kembali, v_jumlah);

    INSERT INTO pengembalian
      (id_peminjaman, id_petugas, tgl_kembali, kondisi_kembali, hari_terlambat, denda)
    VALUES
      (p_id_peminjaman, p_id_petugas, p_tgl_kembali, p_kondisi, v_hari, v_denda);

    COMMIT;
    SELECT v_hari AS hari_terlambat, v_denda AS denda;
  END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_setujui_peminjaman` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_setujui_peminjaman`(
  IN p_id_peminjaman INT,
  IN p_id_petugas INT
)
BEGIN
  DECLARE v_status VARCHAR(20);
  DECLARE v_id_barang INT;
  DECLARE v_jumlah INT;
  DECLARE v_stok INT;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SELECT 'GAGAL: terjadi kesalahan SQL, transaksi dibatalkan' AS pesan;
  END;

  START TRANSACTION;

  SELECT status, id_barang, jumlah
    INTO v_status, v_id_barang, v_jumlah
  FROM peminjaman
  WHERE id_peminjaman = p_id_peminjaman
  FOR UPDATE;

  SELECT stok INTO v_stok
  FROM barang
  WHERE id_barang = v_id_barang
  FOR UPDATE;

  IF v_status IS NULL OR v_status <> 'menunggu' THEN
    ROLLBACK;
    SELECT 'GAGAL: peminjaman tidak ditemukan atau status bukan menunggu' AS pesan;
  ELSEIF v_stok < v_jumlah THEN
    ROLLBACK;
    SELECT 'GAGAL: stok tidak mencukupi' AS pesan;
  ELSE
    UPDATE barang SET stok = stok - v_jumlah WHERE id_barang = v_id_barang;
    UPDATE peminjaman
       SET status = 'disetujui', id_petugas = p_id_petugas
     WHERE id_peminjaman = p_id_peminjaman;
    COMMIT;
    SELECT 'BERHASIL: peminjaman disetujui' AS pesan;
  END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_tolak_peminjaman` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tolak_peminjaman`(
  IN p_id_peminjaman INT,
  IN p_id_petugas INT,
  IN p_catatan VARCHAR(255)
)
BEGIN
  UPDATE peminjaman
     SET status = 'ditolak', id_petugas = p_id_petugas, catatan = p_catatan
   WHERE id_peminjaman = p_id_peminjaman
     AND status = 'menunggu';

  IF ROW_COUNT() = 0 THEN
    SELECT 'GAGAL: peminjaman tidak ditemukan atau status bukan menunggu' AS pesan;
  ELSE
    SELECT 'BERHASIL: peminjaman ditolak' AS pesan;
  END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Final view structure for view `v_inventaris_barang`
--

/*!50001 DROP VIEW IF EXISTS `v_inventaris_barang`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_inventaris_barang` AS select `b`.`id_barang` AS `id_barang`,`b`.`kode_barang` AS `kode_barang`,`b`.`barcode` AS `barcode`,`b`.`nama_barang` AS `nama_barang`,`k`.`nama_kategori` AS `nama_kategori`,`b`.`kondisi` AS `kondisi`,`b`.`stok` AS `stok_tersedia`,coalesce(sum(case when `p`.`status` = 'disetujui' then `p`.`jumlah` end),0) AS `sedang_dipinjam`,`b`.`stok` + coalesce(sum(case when `p`.`status` = 'disetujui' then `p`.`jumlah` end),0) AS `total_aset` from ((`barang` `b` join `kategori` `k` on(`b`.`id_kategori` = `k`.`id_kategori`)) left join `peminjaman` `p` on(`b`.`id_barang` = `p`.`id_barang`)) group by `b`.`id_barang`,`b`.`kode_barang`,`b`.`barcode`,`b`.`nama_barang`,`k`.`nama_kategori`,`b`.`kondisi`,`b`.`stok` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_laporan_peminjaman`
--

/*!50001 DROP VIEW IF EXISTS `v_laporan_peminjaman`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_laporan_peminjaman` AS select `p`.`id_peminjaman` AS `id_peminjaman`,`u`.`nama_lengkap` AS `peminjam`,`b`.`nama_barang` AS `nama_barang`,`k`.`nama_kategori` AS `nama_kategori`,`p`.`jumlah` AS `jumlah`,`p`.`tgl_pinjam` AS `tgl_pinjam`,`p`.`tgl_kembali_rencana` AS `tgl_kembali_rencana`,`pg`.`tgl_kembali` AS `tgl_kembali`,coalesce(`pg`.`denda`,0) AS `denda`,`p`.`status` AS `status` from ((((`peminjaman` `p` join `users` `u` on(`p`.`id_user` = `u`.`id_user`)) join `barang` `b` on(`p`.`id_barang` = `b`.`id_barang`)) join `kategori` `k` on(`b`.`id_kategori` = `k`.`id_kategori`)) left join `pengembalian` `pg` on(`p`.`id_peminjaman` = `pg`.`id_peminjaman`)) */;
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

-- Dump completed on 2026-12-09 14:05:42
