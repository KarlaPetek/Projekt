-- Struktura baze projekta PHP kroz vrijeme.
-- Uvesti u praznu MariaDB bazu. Ovaj izvoz ne sadrži korisničke podatke.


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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `forum_komentari` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tema_id` int(10) unsigned NOT NULL,
  `autor_id` int(10) unsigned DEFAULT NULL,
  `ime_gosta` varchar(60) DEFAULT NULL,
  `uloga_pri_objavi_id` int(10) unsigned DEFAULT NULL,
  `tekst` text NOT NULL,
  `datum_kreiranja` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('na_cekanju','odobren','odbijen','skriven') NOT NULL DEFAULT 'na_cekanju',
  PRIMARY KEY (`id`),
  KEY `status` (`status`,`datum_kreiranja`,`id`),
  KEY `tema_id` (`tema_id`,`status`,`datum_kreiranja`,`id`),
  KEY `autor_id` (`autor_id`),
  KEY `uloga_pri_objavi_id` (`uloga_pri_objavi_id`),
  CONSTRAINT `forum_komentari_ibfk_1` FOREIGN KEY (`tema_id`) REFERENCES `forum_teme` (`id`),
  CONSTRAINT `forum_komentari_ibfk_2` FOREIGN KEY (`autor_id`) REFERENCES `korisnici` (`id`),
  CONSTRAINT `forum_komentari_ibfk_3` FOREIGN KEY (`uloga_pri_objavi_id`) REFERENCES `uloge` (`id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`autor_id` is null and `uloga_pri_objavi_id` is null and `ime_gosta` is not null and char_length(trim(`ime_gosta`)) > 0 or `autor_id` is not null and `uloga_pri_objavi_id` is not null and `ime_gosta` is null)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `forum_moderacija` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tema_id` int(10) unsigned DEFAULT NULL,
  `komentar_id` int(10) unsigned DEFAULT NULL,
  `moderirao_korisnik_id` int(10) unsigned NOT NULL,
  `promjena` enum('status','zakljucana') NOT NULL,
  `prethodna_vrijednost` varchar(20) NOT NULL,
  `nova_vrijednost` varchar(20) NOT NULL,
  `razlog` text DEFAULT NULL,
  `datum_odluke` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tema_id` (`tema_id`),
  KEY `komentar_id` (`komentar_id`),
  KEY `moderirao_korisnik_id` (`moderirao_korisnik_id`),
  CONSTRAINT `forum_moderacija_ibfk_1` FOREIGN KEY (`tema_id`) REFERENCES `forum_teme` (`id`),
  CONSTRAINT `forum_moderacija_ibfk_2` FOREIGN KEY (`komentar_id`) REFERENCES `forum_komentari` (`id`),
  CONSTRAINT `forum_moderacija_ibfk_3` FOREIGN KEY (`moderirao_korisnik_id`) REFERENCES `korisnici` (`id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`tema_id` is null <> (`komentar_id` is null)),
  CONSTRAINT `CONSTRAINT_2` CHECK (`promjena` = 'status' and `prethodna_vrijednost` in ('na_cekanju','odobren','odbijen','skriven') and `nova_vrijednost` in ('na_cekanju','odobren','odbijen','skriven') or `promjena` = 'zakljucana' and `tema_id` is not null and `prethodna_vrijednost` in ('0','1') and `nova_vrijednost` in ('0','1')),
  CONSTRAINT `CONSTRAINT_3` CHECK (`nova_vrijednost` <> 'odbijen' or `razlog` is not null and char_length(trim(`razlog`)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `forum_teme` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `naslov` varchar(200) NOT NULL,
  `autor_id` int(10) unsigned NOT NULL,
  `vijest_id` int(10) unsigned DEFAULT NULL,
  `datum_kreiranja` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('na_cekanju','odobren','odbijen','skriven') NOT NULL DEFAULT 'na_cekanju',
  `zakljucana` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `autor_id` (`autor_id`),
  KEY `vijest_id` (`vijest_id`),
  CONSTRAINT `forum_teme_ibfk_1` FOREIGN KEY (`autor_id`) REFERENCES `korisnici` (`id`),
  CONSTRAINT `forum_teme_ibfk_2` FOREIGN KEY (`vijest_id`) REFERENCES `vijesti` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `istrazivacki_izvori` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `naslov` varchar(255) NOT NULL,
  `autor` varchar(180) DEFAULT NULL,
  `url` varchar(2048) NOT NULL,
  `godina_objave` smallint(5) unsigned NOT NULL,
  `stav` enum('pozitivan','neutralan','negativan','mjesovit') DEFAULT NULL,
  `glavni_argument` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategorije` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `naziv` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `naziv` (`naziv`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kontakt_poruke` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ime` varchar(100) NOT NULL,
  `email` varchar(254) NOT NULL,
  `predmet` varchar(180) NOT NULL,
  `tekst` text NOT NULL,
  `zaprimljeno_at` datetime NOT NULL DEFAULT current_timestamp(),
  `procitano_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `procitano_at` (`procitano_at`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `korisnici` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `korisnicko_ime` varchar(60) NOT NULL,
  `email` varchar(254) NOT NULL,
  `lozinka_hash` varchar(255) NOT NULL,
  `uloga_id` int(10) unsigned NOT NULL,
  `profilna_slika` varchar(255) DEFAULT NULL,
  `aktivan` tinyint(1) NOT NULL DEFAULT 1,
  `datum_registracije` datetime NOT NULL DEFAULT current_timestamp(),
  `ime` varchar(60) DEFAULT NULL,
  `prezime` varchar(60) DEFAULT NULL,
  `opis_profila` varchar(500) DEFAULT NULL,
  `mjesto_id` int(10) unsigned DEFAULT NULL,
  `javno_ime` tinyint(1) NOT NULL DEFAULT 0,
  `javno_prezime` tinyint(1) NOT NULL DEFAULT 0,
  `javno_mjesto` tinyint(1) NOT NULL DEFAULT 0,
  `javni_opis` tinyint(1) NOT NULL DEFAULT 0,
  `javna_slika` tinyint(1) NOT NULL DEFAULT 0,
  `verzija_sesije` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `korisnicko_ime` (`korisnicko_ime`),
  UNIQUE KEY `email` (`email`),
  KEY `uloga_id` (`uloga_id`),
  KEY `fk_korisnici_mjesto` (`mjesto_id`),
  CONSTRAINT `fk_korisnici_mjesto` FOREIGN KEY (`mjesto_id`) REFERENCES `mjesta` (`id`) ON DELETE SET NULL,
  CONSTRAINT `korisnici_ibfk_1` FOREIGN KEY (`uloga_id`) REFERENCES `uloge` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kviz_pitanja` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pitanje` varchar(255) NOT NULL,
  `odgovor_1` varchar(255) NOT NULL,
  `odgovor_2` varchar(255) NOT NULL,
  `odgovor_3` varchar(255) NOT NULL,
  `tocni` tinyint(3) unsigned NOT NULL CHECK (`tocni` between 1 and 3),
  `objasnjenje` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mjesta` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `naziv` varchar(120) NOT NULL,
  `postanski_broj` char(5) NOT NULL,
  `zupanija` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jedinstveno_mjesto` (`naziv`,`postanski_broj`,`zupanija`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uloge` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `naziv` varchar(32) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `naziv` (`naziv`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vijesti` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `naslov` varchar(200) NOT NULL,
  `sazetak` text NOT NULL,
  `sadrzaj` mediumtext NOT NULL,
  `autor_id` int(10) unsigned NOT NULL,
  `kategorija_id` int(10) unsigned NOT NULL,
  `naslovna_slika` varchar(255) DEFAULT NULL,
  `naslovna_slika_alt` varchar(255) DEFAULT NULL,
  `status` enum('skica','objavljeno') NOT NULL DEFAULT 'skica',
  `kreirano_at` datetime NOT NULL DEFAULT current_timestamp(),
  `azurirano_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `objavljeno_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`,`objavljeno_at`,`id`),
  KEY `autor_id` (`autor_id`),
  KEY `kategorija_id` (`kategorija_id`),
  CONSTRAINT `vijesti_ibfk_1` FOREIGN KEY (`autor_id`) REFERENCES `korisnici` (`id`),
  CONSTRAINT `vijesti_ibfk_2` FOREIGN KEY (`kategorija_id`) REFERENCES `kategorije` (`id`),
  CONSTRAINT `CONSTRAINT_1` CHECK (`status` <> 'objavljeno' or `objavljeno_at` is not null)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO uloge (naziv) VALUES ('korisnik'), ('urednik'), ('administrator');
