-- Özel Ders ve Etüt Randevu Sistemi
-- Veritabanı yapısı ve örnek veriler

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `ozel_ders_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_turkish_ci;

USE `ozel_ders_db`;

DROP TABLE IF EXISTS `randevular`;
DROP TABLE IF EXISTS `musaitlikler`;
DROP TABLE IF EXISTS `dersler`;
DROP TABLE IF EXISTS `kullanicilar`;

-- --------------------------------------------------------
-- Kullanıcılar (admin, eğitmen, öğrenci)
-- --------------------------------------------------------
CREATE TABLE `kullanicilar` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_soyad`        VARCHAR(100) NOT NULL,
  `email`           VARCHAR(150) NOT NULL,
  `sifre`           VARCHAR(255) NOT NULL,
  `telefon`         VARCHAR(20)  DEFAULT NULL,
  `rol`             ENUM('admin','egitmen','ogrenci') NOT NULL DEFAULT 'ogrenci',
  `olusturma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------
-- Dersler (branşlar)
-- --------------------------------------------------------
CREATE TABLE `dersler` (
  `id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad`       VARCHAR(100) NOT NULL,
  `aciklama` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ders_ad` (`ad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------
-- Eğitmen müsaitlik takvimi (ders saatleri)
-- --------------------------------------------------------
CREATE TABLE `musaitlikler` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `egitmen_id` INT UNSIGNED NOT NULL,
  `ders_id`    INT UNSIGNED NOT NULL,
  `tarih`      DATE NOT NULL,
  `baslangic`  TIME NOT NULL,
  `bitis`      TIME NOT NULL,
  `tur`        ENUM('ozel_ders','etut') NOT NULL DEFAULT 'ozel_ders',
  `ucret`      DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `durum`      ENUM('musait','dolu') NOT NULL DEFAULT 'musait',
  PRIMARY KEY (`id`),
  KEY `idx_egitmen_tarih` (`egitmen_id`, `tarih`),
  KEY `idx_ders` (`ders_id`),
  CONSTRAINT `fk_musaitlik_egitmen` FOREIGN KEY (`egitmen_id`)
    REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_musaitlik_ders` FOREIGN KEY (`ders_id`)
    REFERENCES `dersler` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- --------------------------------------------------------
-- Randevular (öğrencinin rezerve ettiği saatler)
-- --------------------------------------------------------
CREATE TABLE `randevular` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `musaitlik_id`     INT UNSIGNED NOT NULL,
  `ogrenci_id`       INT UNSIGNED NOT NULL,
  `notlar`           VARCHAR(500) DEFAULT NULL,
  `olusturma_tarihi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_musaitlik` (`musaitlik_id`),
  KEY `idx_ogrenci` (`ogrenci_id`),
  CONSTRAINT `fk_randevu_musaitlik` FOREIGN KEY (`musaitlik_id`)
    REFERENCES `musaitlikler` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_randevu_ogrenci` FOREIGN KEY (`ogrenci_id`)
    REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- Örnek veriler
-- Şifreler: admin@site.com -> Admin123!
--           egitmen kullanıcıları -> Egitmen123!
--           öğrenci kullanıcıları -> Ogrenci123!
-- --------------------------------------------------------
INSERT INTO `kullanicilar` (`id`, `ad_soyad`, `email`, `sifre`, `telefon`, `rol`) VALUES
(1, 'Sistem Yöneticisi', 'admin@site.com',   '$2y$10$AU97M8setixSH4UryaUbI.DVqsBqBK4z6HlGiOV8wjeCxMvQXwrva', '05550000000', 'admin'),
(2, 'Ayşe Yılmaz',       'ayse@site.com',    '$2y$10$yFrUyPJQS6RitqFO9KX2Eu5ZCPpXKsq2MrEo9Z952UgxESrI8Mna6', '05551112233', 'egitmen'),
(3, 'Mehmet Kaya',       'mehmet@site.com',  '$2y$10$yFrUyPJQS6RitqFO9KX2Eu5ZCPpXKsq2MrEo9Z952UgxESrI8Mna6', '05552223344', 'egitmen'),
(4, 'Zeynep Demir',      'zeynep@site.com',  '$2y$10$r4m9QbaMEy8WZ/i9qAdwu.IZNeqx0pHQbUOPC3gCbs5NTtp82d7wy', '05553334455', 'ogrenci'),
(5, 'Can Öztürk',        'can@site.com',     '$2y$10$r4m9QbaMEy8WZ/i9qAdwu.IZNeqx0pHQbUOPC3gCbs5NTtp82d7wy', '05554445566', 'ogrenci');

INSERT INTO `dersler` (`id`, `ad`, `aciklama`) VALUES
(1, 'Matematik', 'TYT-AYT matematik ve geometri'),
(2, 'Fizik',     'Lise fizik konuları ve soru çözümü'),
(3, 'Kimya',     'Lise kimya konuları'),
(4, 'İngilizce', 'Genel İngilizce ve YDS hazırlık'),
(5, 'Türkçe',    'Paragraf, dil bilgisi ve anlam bilgisi');

INSERT INTO `musaitlikler` (`id`, `egitmen_id`, `ders_id`, `tarih`, `baslangic`, `bitis`, `tur`, `ucret`, `durum`) VALUES
(1, 2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', '11:00:00', 'ozel_ders', 500.00, 'dolu'),
(2, 2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00:00', '12:00:00', 'ozel_ders', 500.00, 'musait'),
(3, 2, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:00:00', '15:30:00', 'etut',      250.00, 'musait'),
(4, 3, 4, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00:00', '17:00:00', 'ozel_ders', 450.00, 'musait'),
(5, 3, 4, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '18:00:00', '19:00:00', 'etut',      200.00, 'dolu'),
(6, 3, 5, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '09:00:00', '10:00:00', 'ozel_ders', 400.00, 'musait');

INSERT INTO `randevular` (`musaitlik_id`, `ogrenci_id`, `notlar`) VALUES
(1, 4, 'Türev konusunda soru çözümü yapmak istiyorum.'),
(5, 5, 'Okuma-anlama çalışması.');
