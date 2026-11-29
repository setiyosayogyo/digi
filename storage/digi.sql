-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               10.4.32-MariaDB - mariadb.org binary distribution
-- Server OS:                    Win64
-- HeidiSQL Version:             12.0.0.6468
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for digi
CREATE DATABASE IF NOT EXISTS `digi` /*!40100 DEFAULT CHARACTER SET latin1 COLLATE latin1_swedish_ci */;
USE `digi`;

-- Dumping structure for table digi.tm_modul
CREATE TABLE IF NOT EXISTS `tm_modul` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `plant_id` varchar(10) NOT NULL,
  `group` varchar(50) NOT NULL DEFAULT 'public',
  `nama_modul` varchar(50) NOT NULL,
  `title` varchar(100) NOT NULL,
  `icon` varchar(50) NOT NULL DEFAULT 'bi-circle',
  `directory` varchar(100) NOT NULL,
  `sidebar` varchar(100) DEFAULT 'sidebar.php',
  `navbar` varchar(100) DEFAULT 'navbar_blank.php',
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 100,
  `hidden` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `updated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uq_plant_modul` (`plant_id`,`nama_modul`) USING BTREE,
  KEY `idx_plant_status` (`plant_id`,`status`) USING BTREE,
  CONSTRAINT `chk_nama_modul` CHECK (`nama_modul` regexp '^[a-z0-9_]+$'),
  CONSTRAINT `chk_directory` CHECK (`directory` regexp '^[A-Za-z0-9_-]+$')
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table digi.tm_modul: ~3 rows (approximately)
DELETE FROM `tm_modul`;
INSERT INTO `tm_modul` (`id`, `plant_id`, `group`, `nama_modul`, `title`, `icon`, `directory`, `sidebar`, `navbar`, `urutan`, `hidden`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(1, '90A8', 'public', 'home', 'Home', 'bi-house-door', '_home', 'sidebar.php', 'navbar_blank.php', 1, 0, 'active', 1, NULL, '2026-11-21 05:59:53', '2026-11-21 05:59:53');
INSERT INTO `tm_modul` (`id`, `plant_id`, `group`, `nama_modul`, `title`, `icon`, `directory`, `sidebar`, `navbar`, `urutan`, `hidden`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(2, '90A8', 'administrator', 'modul', 'Modul', 'bi-gear', '_registerModul', 'sidebar.php', 'navbar_blank.php', 10, 0, 'active', 1, 1, '2026-11-21 05:59:53', '2026-11-22 17:53:43');
INSERT INTO `tm_modul` (`id`, `plant_id`, `group`, `nama_modul`, `title`, `icon`, `directory`, `sidebar`, `navbar`, `urutan`, `hidden`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(3, '90A8', 'administrator', 'user', 'User', 'bi-people', 'user', 'sidebar.php', 'navbar_blank.php', 20, 0, 'active', 1, NULL, '2026-11-21 05:59:53', '2026-11-21 05:59:53');
INSERT INTO `tm_modul` (`id`, `plant_id`, `group`, `nama_modul`, `title`, `icon`, `directory`, `sidebar`, `navbar`, `urutan`, `hidden`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(8, '90A8', 'administrator', 'roles', 'Roles', 'bi-gear', '_roles', 'sidebar.php', 'navbar_blank.php', 30, 0, 'active', 1, NULL, '2026-11-22 18:18:02', '2026-11-22 18:18:02');

-- Dumping structure for table digi.tm_modul_role
CREATE TABLE IF NOT EXISTS `tm_modul_role` (
  `modul_id` int(10) unsigned NOT NULL,
  `role_id` int(10) unsigned NOT NULL,
  `akses` tinyint(3) unsigned NOT NULL DEFAULT 3 COMMENT '1=read, 2=write, 3=full',
  `created_by` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`modul_id`,`role_id`),
  KEY `idx_role` (`role_id`),
  CONSTRAINT `fk_mr_role` FOREIGN KEY (`role_id`) REFERENCES `tm_role` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_akses` CHECK (`akses` between 1 and 3)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci COMMENT='Level	Arti	Contoh pemakaian\r\n(tidak ada baris)	Not accessible: modul tidak muncul di sidebar dan ditolak router	—\r\n1 Read	                Hanya melihat	Operator melihat data\r\n2 Write	                Melihat, tambah, edit	Supervisor input data\r\n3 Full	                Write + hapus / aksi kritis	Admin';

-- Dumping data for table digi.tm_modul_role: ~22 rows (approximately)
DELETE FROM `tm_modul_role`;
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 1, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 2, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 3, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 4, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 5, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 6, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 7, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 8, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 9, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 10, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 11, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 12, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 13, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 14, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 15, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 16, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(1, 17, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(2, 1, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(3, 1, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(6, 1, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(7, 1, 3, '1');
INSERT INTO `tm_modul_role` (`modul_id`, `role_id`, `akses`, `created_by`) VALUES
	(8, 1, 3, '1');

-- Dumping structure for table digi.tm_role
CREATE TABLE IF NOT EXISTS `tm_role` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `updated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table digi.tm_role: ~17 rows (approximately)
DELETE FROM `tm_role`;
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(1, 'ADMINISTRATOR', 'Administrator', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(2, 'PLANT CONTROLLER', 'Plant Controller', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(3, 'HR SUPERVISOR', 'HR Supervisor', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(4, 'LOGISTIK ADMIN', 'Logistik Admin', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(5, 'LOGISTIK MANAGER', 'Logistik Manager', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(6, 'LOGISTIK FORKLIFT DRIVER', 'Logistik Forklift Driver', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(7, 'MANUFACTURING ADMIN', 'Manufacturing Admin', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(8, 'MANUFACTURING PSU', 'Manufacturing PSU', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(9, 'MANUFACTURING SUPERVISOR', 'Manufacturing Supervisor', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(10, 'MANUFACTURING MANAGER', 'Manufacturing Manager', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(11, 'MANUFACTURING TECHNICIAN', 'Manufacturing Technician', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(12, 'MANUFACTURING OPERATOR', 'Manufacturing Operator', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(13, 'QUALITY STAFF', 'Quality Staff', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(14, 'QUALITY SUPERVISOR', 'Quality Supervisor', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(15, 'QUALITY MANAGER', 'Quality Manager', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(16, 'ENGINEERING TECHNICIAN', 'Engineering Technician', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');
INSERT INTO `tm_role` (`id`, `kode`, `nama`, `status`, `created_by`, `updated_by`, `created`, `updated`) VALUES
	(17, 'SHE SUPERVISOR', 'SHE Supervisor', 'active', 1, NULL, '2026-11-21 06:02:57', '2026-11-22 17:57:47');

-- Dumping structure for table digi.tm_users
CREATE TABLE IF NOT EXISTS `tm_users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `public_id` char(36) NOT NULL,
  `username` varchar(50) NOT NULL,
  `nik` varchar(30) DEFAULT NULL,
  `nama` varchar(150) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `mobile_no` varchar(20) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `user_type` varchar(20) NOT NULL DEFAULT 'employee',
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `failed_login_count` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `updated_by` int(10) unsigned DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `updated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_public_id` (`public_id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_nik` (`nik`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table digi.tm_users: ~3 rows (approximately)
DELETE FROM `tm_users`;
INSERT INTO `tm_users` (`id`, `public_id`, `username`, `nik`, `nama`, `email`, `mobile_no`, `password`, `user_type`, `status`, `failed_login_count`, `locked_until`, `last_login_at`, `password_changed_at`, `must_change_password`, `created_by`, `updated_by`, `created`, `updated`, `deleted_at`) VALUES
	(1, 'ac30d753-e4f1-11f1-bde0-bc0ff38d4dde', 'admin20765', '001', 'Pak Administrator', 'no@mail.com', '08123456789', '$2y$10$ZL/6OUHUHRQ55JFslrwO6.IOeCWiBDXPACoGuA4M1HTp4obyoEn6e', 'admin', 'active', 0, NULL, '2026-11-24 03:05:53', '2026-11-22 16:13:39', 0, 0, 1, '2026-11-20 21:50:05', '2026-11-29 15:23:00', NULL);
INSERT INTO `tm_users` (`id`, `public_id`, `username`, `nik`, `nama`, `email`, `mobile_no`, `password`, `user_type`, `status`, `failed_login_count`, `locked_until`, `last_login_at`, `password_changed_at`, `must_change_password`, `created_by`, `updated_by`, `created`, `updated`, `deleted_at`) VALUES
	(2, 'ace203cb-e5ba-11f1-bde0-bc0ff38d4dde', 'user1', '00078799', 'pak User Satu', 'usher1@mail.com', '082144444444', '$2y$10$ylvTGwawgJMj5iVmN02MB.kyGuHhRkkSpiKk0g1ulXb8vp6ErxsIC', 'employee', 'inactive', 0, NULL, '2026-11-22 05:16:10', '2026-11-21 21:49:48', 0, 1, 1, '2026-11-21 21:48:55', '2026-11-29 15:23:13', '2026-11-22 16:10:24');
INSERT INTO `tm_users` (`id`, `public_id`, `username`, `nik`, `nama`, `email`, `mobile_no`, `password`, `user_type`, `status`, `failed_login_count`, `locked_until`, `last_login_at`, `password_changed_at`, `must_change_password`, `created_by`, `updated_by`, `created`, `updated`, `deleted_at`) VALUES
	(3, 'c82df298-e654-11f1-b002-bc0ff38d4dde', 'user2', '123456', 'pak User Dua', 'user2@mail.com', '08123456789', '$2y$10$448erN1aJC7Oiynp2kX/q.cHGRJvh8U54Ibbch5j/spBJWlY09S6a', 'employee', 'active', 0, NULL, '2026-11-22 17:31:35', '2026-11-22 16:16:02', 0, 1, 1, '2026-11-22 16:12:03', '2026-11-29 15:23:23', NULL);

-- Dumping structure for table digi.tm_user_role
CREATE TABLE IF NOT EXISTS `tm_user_role` (
  `user_id` int(10) unsigned NOT NULL,
  `role_id` int(10) unsigned NOT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `idx_role` (`role_id`),
  CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `tm_role` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `tm_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- Dumping data for table digi.tm_user_role: ~2 rows (approximately)
DELETE FROM `tm_user_role`;
INSERT INTO `tm_user_role` (`user_id`, `role_id`, `created_by`, `created`) VALUES
	(1, 1, 1, '2026-11-22 17:20:10');
INSERT INTO `tm_user_role` (`user_id`, `role_id`, `created_by`, `created`) VALUES
	(2, 5, 1, '2026-11-21 21:48:55');
INSERT INTO `tm_user_role` (`user_id`, `role_id`, `created_by`, `created`) VALUES
	(3, 5, 1, '2026-11-22 17:31:20');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
