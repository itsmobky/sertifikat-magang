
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
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=69 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (13,4,'Ubah kata sandi','User',4,'Kata sandi diperbarui.','2026-10-22 18:39:49','2026-10-22 18:39:49'),(14,4,'Tambah peserta','Participant',3,'Nadia Putri','2026-10-22 19:08:27','2026-10-22 19:08:27'),(25,NULL,'Selesaikan magang','Participant',24,'Magang ditandai selesai.','2026-10-28 19:21:55','2026-10-28 19:21:55'),(26,NULL,'Ajukan sertifikat','Certificate',5,'Draft diajukan untuk persetujuan.','2026-10-28 21:20:26','2026-10-28 21:20:26'),(27,NULL,'Setujui sertifikat','Certificate',5,'Pengajuan disetujui, siap diterbitkan.','2026-10-28 21:20:27','2026-10-28 21:20:27'),(28,NULL,'Terbitkan sertifikat demo','Certificate',5,'Penerbitan demo tanpa TTE resmi.','2026-10-28 21:20:27','2026-10-28 21:20:27'),(29,NULL,'Terbitkan sertifikat demo','Certificate',6,'Penerbitan demo tanpa TTE resmi.','2026-10-29 01:42:46','2026-10-29 01:42:46'),(30,NULL,'Terbitkan sertifikat demo','Certificate',6,'Penerbitan demo tanpa TTE resmi.','2026-10-29 01:56:01','2026-10-29 01:56:01'),(31,4,'Selesaikan magang','Participant',3,'Magang ditandai selesai.','2026-10-29 08:33:24','2026-10-29 08:33:24'),(32,4,'Buat draft sertifikat','Certificate',7,'Dokumen draft untuk Nadia Putri','2026-10-29 08:34:35','2026-10-29 08:34:35'),(33,4,'Ajukan sertifikat','Certificate',7,'Draft diajukan untuk persetujuan.','2026-10-29 08:37:00','2026-10-29 08:37:00'),(34,4,'Setujui sertifikat','Certificate',7,'Pengajuan disetujui, siap diterbitkan.','2026-10-29 08:37:33','2026-10-29 08:37:33'),(35,4,'Terbitkan sertifikat demo','Certificate',7,'Penerbitan demo tanpa TTE resmi.','2026-10-29 08:37:58','2026-10-29 08:37:58'),(36,4,'Tambah peserta','Participant',27,'Rizky','2026-11-01 19:23:53','2026-11-01 19:23:53'),(37,4,'Selesaikan magang','Participant',27,'Magang ditandai selesai.','2026-11-01 19:24:09','2026-11-01 19:24:09'),(38,4,'Arsip peserta','Participant',27,'Rizky','2026-11-01 19:24:26','2026-11-01 19:24:26'),(39,4,'Aktifkan peserta','Participant',27,'Rizky','2026-11-01 19:24:32','2026-11-01 19:24:32'),(40,4,'Buat draft sertifikat','Certificate',8,'Dokumen draft untuk Rizky','2026-11-01 19:26:26','2026-11-01 19:26:26'),(41,4,'Ajukan sertifikat','Certificate',8,'Draft diajukan untuk persetujuan.','2026-11-01 19:27:07','2026-11-01 19:27:07'),(42,NULL,'Buat draft sertifikat','Certificate',9,'Dokumen draft untuk Peserta E2E Sertika','2026-11-04 08:55:49','2026-11-04 08:55:49'),(43,NULL,'Ajukan sertifikat','Certificate',9,'Draft diajukan untuk persetujuan.','2026-11-04 08:55:49','2026-11-04 08:55:49'),(44,NULL,'Setujui sertifikat','Certificate',9,'Pengajuan disetujui, siap diterbitkan.','2026-11-04 08:55:50','2026-11-04 08:55:50'),(45,NULL,'Terbitkan sertifikat demo','Certificate',9,'Penerbitan demo tanpa TTE resmi.','2026-11-04 08:55:50','2026-11-04 08:55:50'),(46,NULL,'Buat draft sertifikat','Certificate',10,'Dokumen draft untuk Peserta E2E Sertika','2026-11-04 08:58:06','2026-11-04 08:58:06'),(47,NULL,'Ajukan sertifikat','Certificate',10,'Draft diajukan untuk persetujuan.','2026-11-04 08:58:06','2026-11-04 08:58:06'),(48,NULL,'Setujui sertifikat','Certificate',10,'Pengajuan disetujui, siap diterbitkan.','2026-11-04 08:58:06','2026-11-04 08:58:06'),(49,NULL,'Terbitkan sertifikat demo','Certificate',10,'Penerbitan demo tanpa TTE resmi.','2026-11-04 08:58:07','2026-11-04 08:58:07'),(50,4,'Setujui sertifikat','Certificate',8,'Pengajuan disetujui, siap diterbitkan.','2026-11-05 09:24:12','2026-11-05 09:24:12'),(51,4,'Buat draft sertifikat','Certificate',11,'Dokumen draft untuk Siti Rahma UI','2026-11-05 09:31:15','2026-11-05 09:31:15'),(52,4,'Ajukan sertifikat','Certificate',11,'Draft diajukan untuk persetujuan.','2026-11-05 09:33:17','2026-11-05 09:33:17'),(53,4,'Perbarui nilai evaluasi','Certificate',8,'Nilai akhir, predikat, dan evaluator diperbarui.','2026-11-05 10:55:55','2026-11-05 10:55:55'),(54,4,'Terbitkan sertifikat demo','Certificate',8,'Penerbitan demo tanpa TTE resmi.','2026-11-05 10:56:05','2026-11-05 10:56:05'),(55,4,'Setujui sertifikat','Certificate',11,'Pengajuan disetujui, siap diterbitkan.','2026-11-06 10:02:19','2026-11-06 10:02:19'),(56,4,'Perbarui nilai evaluasi','Certificate',11,'Komponen diperbarui; nilai akhir 82.50 (Baik).','2026-11-06 10:03:06','2026-11-06 10:03:06'),(57,4,'Terbitkan sertifikat demo','Certificate',11,'Penerbitan demo tanpa TTE resmi.','2026-11-06 10:03:20','2026-11-06 10:03:20'),(58,4,'Buat draft sertifikat','Certificate',12,'Dokumen draft untuk Nadia Putri','2026-11-06 10:23:33','2026-11-06 10:23:33'),(59,4,'Hapus draft','Certificate',12,'Draft dihapus sebelum diterbitkan.','2026-11-06 10:23:41','2026-11-06 10:23:41'),(60,4,'Tambah peserta','Participant',30,'Ara','2026-11-06 10:40:58','2026-11-06 10:40:58'),(61,4,'Selesaikan magang','Participant',30,'Magang ditandai selesai.','2026-11-08 18:14:14','2026-11-08 18:14:14'),(62,4,'Buat draft sertifikat','Certificate',13,'Dokumen draft untuk Ara','2026-11-08 18:19:47','2026-11-08 18:19:47'),(63,4,'Edit draft sertifikat','Certificate',13,'Draft diperbarui.','2026-11-08 18:20:25','2026-11-08 18:20:25'),(64,4,'Perbarui nilai evaluasi','Certificate',13,'Komponen diperbarui; nilai akhir 67.50 (Cukup).','2026-11-08 19:42:23','2026-11-08 19:42:23'),(65,4,'Edit draft sertifikat','Certificate',13,'Draft diperbarui.','2026-11-08 19:42:31','2026-11-08 19:42:31'),(66,4,'Ajukan sertifikat','Certificate',13,'Draft diajukan untuk persetujuan.','2026-11-08 19:42:36','2026-11-08 19:42:36'),(67,4,'Setujui sertifikat','Certificate',13,'Pengajuan disetujui, siap diterbitkan.','2026-11-08 19:42:40','2026-11-08 19:42:40'),(68,4,'Terbitkan sertifikat demo','Certificate',13,'Penerbitan demo tanpa TTE resmi.','2026-11-08 19:54:32','2026-11-08 19:54:32');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;


DROP TABLE IF EXISTS `certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `certificates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `participant_id` bigint unsigned NOT NULL,
  `reference_code` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `access_token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `issued_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `revocation_reason` text COLLATE utf8mb4_unicode_ci,
  `replacement_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `document_date` date DEFAULT NULL,
  `participant_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `participant_student_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `participant_institution` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `participant_major` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `participant_unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `participant_start_date` date DEFAULT NULL,
  `participant_end_date` date DEFAULT NULL,
  `signatory_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signatory_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature_text` text COLLATE utf8mb4_unicode_ci,
  `signature_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `institution_identity` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Diskominfotik Kota Banjarmasin',
  `signatory_nip` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evaluation_supervisor` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evaluation_supervisor_nip` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `evaluation_items` json DEFAULT NULL,
  `evaluation_final` decimal(5,2) DEFAULT NULL,
  `evaluation_predicate` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `participant_birth_place` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `participant_birth_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `certificates_reference_code_unique` (`reference_code`),
  UNIQUE KEY `certificates_number_unique` (`number`),
  UNIQUE KEY `certificates_access_token_unique` (`access_token`),
  KEY `certificates_participant_id_foreign` (`participant_id`),
  KEY `certificates_replacement_id_foreign` (`replacement_id`),
  CONSTRAINT `certificates_participant_id_foreign` FOREIGN KEY (`participant_id`) REFERENCES `participants` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `certificates_replacement_id_foreign` FOREIGN KEY (`replacement_id`) REFERENCES `certificates` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `certificates` WRITE;
/*!40000 ALTER TABLE `certificates` DISABLE KEYS */;
INSERT INTO `certificates` VALUES (4,23,'CERT-DEMO-4-JQJKAE','k5jA3tnqPEUHw5hEvGNs4oqiCkPohLwLBkY7XGUrQtH','DEMO/MAGANG/2026/0001','Terbit','2026-10-28 18:08:12',NULL,NULL,NULL,'2026-10-28 18:08:12','2026-11-08 08:58:39','2026-10-30','Bima Pratama','DUMMY-SERTIKA-001','Universitas Nusantara Demo','Sistem Informasi','Bidang Aplikasi Informatika','2026-08-03','2026-10-30','Andi Wijaya, S.Kom.','Koordinator Program Magang','Andi Wijaya',NULL,'Diskominfotik Kota Banjarmasin',NULL,'Evaluator Uji','198001012005011001','[{\"name\": \"Kedisiplinan\", \"score\": 85}, {\"name\": \"Tanggung jawab\", \"score\": 80}]',82.50,'Baik',NULL,NULL),(7,3,'CERT-DEMO-7-3J40CE','39prREg1bMmBe1ZLD1CQcBasbxXmZgHAwyaAzWfDkqs','DEMO/MAGANG/2026/0002','Terbit','2026-10-29 08:37:58',NULL,NULL,NULL,'2026-10-29 08:34:35','2026-10-29 08:37:58','2026-10-30','Nadia Putri','2301010075','Politeknik Indonesia','Teknik Informatika','Aplikasi Informatika','2026-10-01','2026-11-01','Budi','Kepala DInas','Budi','signatures/1ca7c4ce-50af-4b35-8537-64cb9b98f2b1.png','Diskominfotik Kota Banjarmasin',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(8,27,'CERT-DEMO-8-WNTSKK','gbKtHm1WWC1lPpK0j2XHvwvvBZom31xyFUn0NzzJdkp','DEMO/MAGANG/2026/0003','Terbit','2026-11-05 10:56:05',NULL,NULL,NULL,'2026-11-01 19:26:26','2026-11-05 10:56:05','2026-12-01','Rizky','2310200','Universitas islam','Sistem informasi','Aplikasi Informatika','2026-10-01','2026-12-01','Budi','Kepala DInas','Budi','signatures/1424a241-d8ef-4778-92be-67bbf3e72cc0.png','Diskominfotik Kota Banjarmasin',NULL,'Budi','20103',NULL,80.00,'Baik',NULL,NULL),(11,24,'CERT-DEMO-11-XASUQQ','gdk5tLl35tWTbLaD7shUmwHaXFGUF9VxAP528bByymc','DEMO/MAGANG/2026/0004','Terbit','2026-11-06 10:03:20',NULL,NULL,NULL,'2026-11-05 09:31:15','2026-11-06 10:03:20','2026-11-01','Siti Rahma UI','DUMMY-UI-TEST','Universitas UI Demo','Informatika','Bidang Aplikasi Informatika','2026-08-03','2026-10-30','Andin','Staff','Andin','signatures/4a9dc15a-9dea-461f-a3ec-c0a628ea4cf5.png','Diskominfotik Kota Banjarmasin',NULL,'Arya','23102','[{\"name\": \"Kedisiplinan\", \"score\": 90}, {\"name\": \"Tanggung jawab\", \"score\": 80}, {\"name\": \"Kerja sama\", \"score\": 80}, {\"name\": \"Kualitas hasil kerja\", \"score\": 80}]',82.50,'Baik',NULL,NULL),(13,30,'CERT-DEMO-13-RYTIMJ','d92mlYe3zjPpNjPg2NtIHQcqrhx9yfXEGnvtQcTEa6q','DEMO/MAGANG/2026/0005','Terbit','2026-11-08 19:54:32',NULL,NULL,NULL,'2026-11-08 18:19:47','2026-11-08 19:54:32','2026-12-01','Ara','2313214','Universitas islam','Sistem informasi','Informasi Publik','2026-10-01','2026-12-01','Agus','Kepala Staff',NULL,'signatures/aa616ebb-431f-4a24-8ed4-b17f2786127e.png','Diskominfotik Kota Banjarmasin','','Asrani','1010101','[{\"name\": \"Kedisiplinan\", \"score\": 90}, {\"name\": \"Tanggung jawab\", \"score\": 80}, {\"name\": \"Kerja sama\", \"score\": 90}, {\"name\": \"Kualitas hasil kerja\", \"score\": 10}]',67.50,'Cukup',NULL,NULL);
/*!40000 ALTER TABLE `certificates` ENABLE KEYS */;
UNLOCK TABLES;



DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_10_23_000001_create_administration_tables',2),(5,'2026_10_28_000002_add_draft_fields_to_certificates',3),(6,'2026_10_29_000003_add_demo_signature_to_certificates',4),(7,'2026_10_29_000004_add_role_to_users',5),(8,'2026_10_29_000005_add_completion_to_participants',5),(9,'2026_10_29_000008_add_signature_image_to_certificates',6),(10,'2026_11_05_000001_add_official_template_fields',7),(11,'2026_11_05_000002_add_certificate_birth_fields',8),(12,'2026_11_07_000001_add_access_token_to_certificates',9),(13,'2026_11_07_000002_create_settings_table',10);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `participants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `institution` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `major` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `supervisor` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `archived` tinyint(1) NOT NULL DEFAULT '0',
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `birth_place` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `participants` WRITE;
/*!40000 ALTER TABLE `participants` DISABLE KEYS */;
INSERT INTO `participants` VALUES (3,'Nadia Putri','2301010075','Politeknik Indonesia','Teknik Informatika','nadia.putri@example.com','Aplikasi Informatika','2026-10-01','2026-11-01','Budi','Data dummy',0,'2026-10-29 08:33:24','2026-10-22 19:08:27','2026-10-29 08:33:24',NULL,NULL,NULL),(23,'Bima Pratama','DUMMY-SERTIKA-001','Universitas Nusantara Demo','Sistem Informasi','bima.demo@example.test','Bidang Aplikasi Informatika','2026-08-03','2026-10-30','Rina Pratiwi','Data dummy untuk demonstrasi aplikasi.',0,'2026-10-28 19:16:46','2026-10-28 18:08:11','2026-10-28 19:16:46',NULL,NULL,NULL),(24,'Siti Rahma UI','DUMMY-UI-TEST','Universitas UI Demo','Informatika','siti.ui@example.test','Bidang Aplikasi Informatika','2026-08-03','2026-10-30','Rina Pratiwi','Data uji UI tombol selesai.',0,'2026-10-28 19:21:55','2026-10-28 19:20:58','2026-10-28 19:21:55',NULL,NULL,NULL),(25,'Dewi Lestari','DUMMY-APPROVAL','Univ Approval Demo','Informatika','dewi@example.test','Bidang Aplikasi Informatika','2026-08-03','2026-10-30','Rina','Uji approval',0,'2026-10-28 21:15:12','2026-10-28 21:15:12','2026-10-28 21:20:54','2026-10-28 21:20:54',NULL,NULL),(26,'Rudi Hartono','DUMMY-SIG','Univ Sig Demo','Informatika','rudi@example.test','Bidang Aplikasi Informatika','2026-08-03','2026-10-30','Rina','Uji ttd',0,'2026-10-29 01:39:14','2026-10-29 01:39:14','2026-10-29 08:11:08','2026-10-29 08:11:08',NULL,NULL),(27,'Rizky','2310200','Universitas islam','Sistem informasi','rizky@gmail.com','Aplikasi Informatika','2026-10-01','2026-12-01','Endang',NULL,0,'2026-11-01 19:24:09','2026-11-01 19:23:53','2026-11-01 19:24:32',NULL,NULL,NULL),(28,'Peserta E2E Sertika','E2E-2026','Institusi QA','Sistem Informasi','e2e@example.test','Unit QA','2026-08-01','2026-10-31',NULL,NULL,0,'2026-11-04 08:53:39','2026-11-04 08:53:39','2026-11-04 08:58:03','2026-11-04 08:58:03',NULL,NULL),(29,'Peserta E2E Sertika','E2E-2026','Institusi QA','Sistem Informasi','e2e@example.test','Unit QA','2026-08-01','2026-10-31',NULL,NULL,0,'2026-11-04 08:58:04','2026-11-04 08:58:04','2026-11-04 08:59:51','2026-11-04 08:59:51',NULL,NULL),(30,'Ara','2313214','Universitas islam','Sistem informasi','text@gmail.com','Informasi Publik','2026-10-01','2026-12-01','Endang',NULL,0,'2026-11-08 18:14:14','2026-11-06 10:40:58','2026-11-08 18:14:14',NULL,NULL,NULL);
/*!40000 ALTER TABLE `participants` ENABLE KEYS */;
UNLOCK TABLES;


DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'signatory_name','Nama Penandatangan',NULL,NULL),(2,'signatory_title','Jabatan Penandatangan',NULL,NULL),(3,'signatory_nip','',NULL,NULL);
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Petugas',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (4,'Administrator','admin@sertika.local',NULL,'$2y$12$PczVr12JGzgiFvUXiNnvS.DMejLtvyTva6CnsQfwHvXmpgBYDsfjq','Petugas',NULL,'2026-10-22 18:16:08','2026-10-22 18:39:49');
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

