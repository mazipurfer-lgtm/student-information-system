-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1
-- Üretim Zamanı: 23 Haz 2026, 14:37:30
-- Sunucu sürümü: 10.4.32-MariaDB
-- PHP Sürümü: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `isubu_obs`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `ders_kayitlari`
--

CREATE TABLE `ders_kayitlari` (
  `id` int(11) NOT NULL,
  `ogrenci_id` int(11) NOT NULL,
  `ders_kodu` varchar(50) NOT NULL,
  `ders_adi` varchar(255) NOT NULL,
  `akts` int(11) NOT NULL,
  `durum` enum('BEKLIYOR','ONAYLANDI','REDDEDILDI') DEFAULT 'BEKLIYOR',
  `talep_tarihi` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `duyurular`
--

CREATE TABLE `duyurular` (
  `id` int(11) NOT NULL,
  `baslik` varchar(255) DEFAULT NULL,
  `icerik` text DEFAULT NULL,
  `tarih` datetime DEFAULT current_timestamp(),
  `yayinlayan_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `duyurular`
--

INSERT INTO `duyurular` (`id`, `baslik`, `icerik`, `tarih`, `yayinlayan_id`) VALUES
(1, 'DUYURU!!', '14 Mayıs perşembe günü saat 14.00 da okulumuz da konser programı vardır. Katılım zorunlu değildir', '2026-05-02 13:26:52', 2),
(2, '14 Mayıs perşembe günü okulumuzda konser vardır. Katılım zorunlu değildir.', '.', '2026-05-02 13:27:56', 2),
(3, 'Etkinlik Duyurusu', 'Okulumuzda 14 mayıs 14.00 da konser  verilecektir. Katılım zorunlu değildir', '2026-05-02 14:12:09', 2),
(4, '13 mayıs konser', '13 Mayıs orman fakültesinde Şükrü KAYA ve ekibi konser verecektir. Katılım ücretsizdir.', '2026-05-12 21:51:04', 2);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `isubu_kantin`
--

CREATE TABLE `isubu_kantin` (
  `id` int(11) NOT NULL,
  `urun_adi` varchar(255) DEFAULT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `fiyat` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `isubu_kantin`
--

INSERT INTO `isubu_kantin` (`id`, `urun_adi`, `kategori`, `fiyat`) VALUES
(1, 'Karışık Tost', 'Yiyecek', 45.00),
(2, 'Kumru', 'Yiyecek', 55.00),
(3, 'Hamburger', 'Yiyecek', 70.00),
(4, 'Patates Kızartması', 'Atıştırmalık', 35.00),
(5, 'Bisküvi Çeşitleri', 'Atıştırmalık', 15.00),
(6, 'Çikolata', 'Atıştırmalık', 12.00),
(7, 'Çay', 'İçecek', 7.50),
(8, 'Nescafe', 'İçecek', 15.00),
(9, 'Türk Kahvesi', 'İçecek', 25.00),
(10, 'Su (0.5L)', 'İçecek', 5.00),
(11, 'Soda', 'İçecek', 10.00),
(12, 'Ayran', 'İçecek', 12.00),
(13, 'Meyve Suyu', 'İçecek', 15.00),
(14, 'Kola / Fanta', 'İçecek', 25.00);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `isubu_kitaplar`
--

CREATE TABLE `isubu_kitaplar` (
  `id` int(11) NOT NULL,
  `kitap_adi` varchar(255) DEFAULT NULL,
  `yazar` varchar(255) DEFAULT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `durum` varchar(50) DEFAULT NULL,
  `raf_no` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `isubu_kitaplar`
--

INSERT INTO `isubu_kitaplar` (`id`, `kitap_adi`, `yazar`, `kategori`, `durum`, `raf_no`) VALUES
(1, 'Clean Code', 'Robert C. Martin', 'Yazılım', 'Mevcut', 'A-101'),
(2, 'Sefiller', 'Victor Hugo', 'Edebiyat', 'Ödünç Verildi', 'B-204'),
(3, 'Veri Yapıları ve Algoritmalar', 'Rifat Çölkesen', 'Yazılım', 'Mevcut', 'A-105'),
(4, 'Nutuk', 'Mustafa Kemal Atatürk', 'Tarih', 'Mevcut', 'T-001'),
(5, 'Modern PHP', 'Josh Lockhart', 'Yazılım', 'Mevcut', 'A-102'),
(6, '1984', 'George Orwell', 'Edebiyat', 'Mevcut', 'B-110'),
(7, 'Algoritma Geliştirme', 'Fahri Vatansever', 'Yazılım', 'Ödünç Verildi', 'A-108'),
(8, 'Suç ve Ceza', 'Dostoyevski', 'Edebiyat', 'Mevcut', 'B-215'),
(9, 'İnce Memed', 'Yaşar Kemal', 'Edebiyat', 'Mevcut', 'B-301'),
(10, 'C# ile Nesne Tabanlı Programlama', 'Ercan Boşnak', 'Yazılım', 'Mevcut', 'A-110'),
(11, 'Kuyucaklı Yusuf', 'Sabahattin Ali', 'Edebiyat', 'Mevcut', 'B-305'),
(12, 'Savaş ve Barış', 'Lev Tolstoy', 'Edebiyat', 'Mevcut', 'B-220');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `isubu_medya`
--

CREATE TABLE `isubu_medya` (
  `id` int(11) NOT NULL,
  `baslik` varchar(255) NOT NULL,
  `dosya_yolu` varchar(255) NOT NULL,
  `tur` enum('video','fotograf') NOT NULL,
  `aciklama` text DEFAULT NULL,
  `yukleyen_id` int(11) DEFAULT NULL,
  `tarih` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `isubu_medya`
--

INSERT INTO `isubu_medya` (`id`, `baslik`, `dosya_yolu`, `tur`, `aciklama`, `yukleyen_id`, `tarih`) VALUES
(1, 'Şükrü Kaya Video 1', 'sukru_kaya.mp4', 'video', NULL, NULL, '2026-05-03 12:55:53'),
(2, 'Şükrü Kaya Video 2', 'sukru_kaya2.mp4', 'video', NULL, NULL, '2026-05-03 12:56:47');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `isubu_yemekhane`
--

CREATE TABLE `isubu_yemekhane` (
  `id` int(11) NOT NULL,
  `gun` varchar(50) DEFAULT NULL,
  `ana_yemek` varchar(255) DEFAULT NULL,
  `yan_yemek` varchar(255) DEFAULT NULL,
  `corba` varchar(255) DEFAULT NULL,
  `tatli_meyve` varchar(255) DEFAULT NULL,
  `kalori` int(11) DEFAULT NULL,
  `tarih` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `isubu_yemekhane`
--

INSERT INTO `isubu_yemekhane` (`id`, `gun`, `ana_yemek`, `yan_yemek`, `corba`, `tatli_meyve`, `kalori`, `tarih`) VALUES
(1, 'Pazartesi', 'Orman Kebabı', 'Pirinç Pilavı', 'Ezogelin Çorbası', 'Kemalpaşa Tatlısı', 850, '2026-05-04'),
(2, 'Salı', 'Tavuk Sote', 'Makarna', 'Mercimek Çorbası', 'Mevsim Meyvesi', 720, '2026-05-05'),
(3, 'Çarşamba', 'Kuru Fasulye', 'Şehriyeli Pilav', 'Yayla Çorbası', 'Cacık', 810, '2026-05-06'),
(4, 'Perşembe', 'Hünkar Beğendi', 'Bulgur Pilavı', 'Domates Çorbası', 'Sütlaç', 890, '2026-05-07'),
(5, 'Cuma', 'Fırın Balık', 'Salata', 'Tarhana Çorbası', 'İrmik Helvası', 680, '2026-05-08');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kitaplar`
--

CREATE TABLE `kitaplar` (
  `id` int(11) NOT NULL,
  `kitap_adi` varchar(255) DEFAULT NULL,
  `yazar` varchar(255) DEFAULT NULL,
  `barkod` varchar(50) DEFAULT NULL,
  `durum` enum('RAF TA','ODUNC VERILDI') DEFAULT 'RAF TA'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `mesajlar`
--

CREATE TABLE `mesajlar` (
  `id` int(11) NOT NULL,
  `gonderen_id` int(11) NOT NULL,
  `alici_id` int(11) NOT NULL,
  `baslik` varchar(255) NOT NULL,
  `icerik` text NOT NULL,
  `okundu` tinyint(1) DEFAULT 0,
  `tarih` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `mesajlar`
--

INSERT INTO `mesajlar` (`id`, `gonderen_id`, `alici_id`, `baslik`, `icerik`, `okundu`, `tarih`) VALUES
(1, 1, 1, 'Staj ', 'Şükrü hocam stajda robotik bölümünde  çalışacakmışım ne öğrenmem gerekiyor neler yapmam lazım bilgi verir misiniz', 0, '2026-05-03 13:57:49'),
(2, 1, 1, 'grtbh', 'rthbr', 0, '2026-05-03 13:59:43'),
(3, 1, 1, 'Staj ', 'Şükrü hocam stajda robotik bölümünde çalışacağım söylendi neler yapmalıyım bilgi verir misiniz', 0, '2026-05-03 14:08:00'),
(4, 1, 2, 'Staj ', 'Merhaba Şükrü hocam stajda robotik bölümünde çalışacağımı söylediler gitmeden önce neler bilmem gerekiyor bilgi verir misiniz', 0, '2026-05-03 14:17:30'),
(5, 2, 251100001, 'Yanıt: Staj', 'Okulda yüz yüze görüşelim bu konuyu Pürfer...', 0, '2026-05-03 17:52:11'),
(6, 2, 251100001, 'Yanıt: Staj', 'Bu konuyu okulda yüz yüze konuşalım Pürfer...', 0, '2026-05-03 17:56:32'),
(7, 2, 251100001, 'Yanıt: Staj', 'Bu konuyu okulda yüz yüze konuşalım Pürfer...', 0, '2026-05-03 17:56:48'),
(8, 2, 251100001, 'Yanıt: Staj', 'Bu konuyu okulda görüşelim...', 0, '2026-05-03 18:01:42'),
(9, 2, 251100001, 'Yanıt: Staj', '.', 0, '2026-05-03 18:02:17'),
(10, 2, 251100001, 'Yanıt: Staj', '..', 0, '2026-05-03 18:09:22'),
(11, 2, 251100001, 'Yanıt: Ders Seçimi Onayı', '...', 0, '2026-05-03 20:09:35'),
(12, 2, 251100001, 'Yanıt: Ders Seçimi Onayı', '...', 0, '2026-05-06 12:06:50'),
(13, 2, 251100001, 'Yanıt: Ders Seçimi Onayı', '.', 0, '2026-05-12 20:52:24'),
(14, 1, 2, 'Staj', 'Şükrü hocam merhaba staj başvuru günü uzatılmış doğru  mu', 0, '2026-05-16 22:39:27');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `notlar`
--

CREATE TABLE `notlar` (
  `id` int(11) NOT NULL,
  `ogrenci_id` int(11) NOT NULL COMMENT 'users tablosundaki ogrencinin id si',
  `ders_adi` varchar(100) NOT NULL COMMENT 'Notu girilen dersin adı',
  `vize` int(3) DEFAULT NULL COMMENT 'Vize Notu (0-100)',
  `final` int(3) DEFAULT NULL COMMENT 'Final Notu (0-100)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `notlar`
--

INSERT INTO `notlar` (`id`, `ogrenci_id`, `ders_adi`, `vize`, `final`) VALUES
(1, 1, 'Görsel Programlama (C#)', 85, 90),
(2, 1, 'İnternet Programcılığı (PHP)', 70, 80),
(3, 1, 'Veritabanı Sistemleri (SQL)', 95, 100),
(4, 3, 'Görsel Programlama (C#)', 50, 45),
(5, 4, 'İnternet Programcılığı (PHP)', 100, 95),
(6, 1, 'Oyun Tasarımı (Unity)', 80, 10),
(7, 1, 'Oyun Tasarımı (Unity)', 70, 100),
(8, 1, 'İnternet Programcılığı II', 95, 100),
(9, 1, 'Sunucu İşletim Sistemleri', 85, 90);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `odevler`
--

CREATE TABLE `odevler` (
  `id` int(11) NOT NULL,
  `ders_adi` varchar(255) DEFAULT NULL,
  `baslik` varchar(255) DEFAULT NULL,
  `aciklama` text DEFAULT NULL,
  `son_teslim` date DEFAULT NULL,
  `olusturan_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `odevler`
--

INSERT INTO `odevler` (`id`, `ders_adi`, `baslik`, `aciklama`, `son_teslim`, `olusturan_id`) VALUES
(1, 'İnternet Programcılığı II', 'Uygulamalı Mesleki Ders ', 'OBS sistemi yapılacak ve sonunda raporlanıp atılacak.', '2026-05-06', 2),
(2, 'Veritabanı Yönetim Sistemleri II', 'Nf kurallarını a4 kağıdına yazınız', 'N3 e kadar yapılıcaktır', '2026-06-22', 2);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `staj_basvurulari`
--

CREATE TABLE `staj_basvurulari` (
  `id` int(11) NOT NULL,
  `ogrenci_id` int(11) NOT NULL,
  `firma_adi` varchar(255) NOT NULL,
  `baslangic_tarihi` date NOT NULL,
  `bitis_tarihi` date NOT NULL,
  `is_gunu` int(11) NOT NULL,
  `durum` enum('Beklemede','Onaylandı','Reddedildi') DEFAULT 'Beklemede',
  `tarih` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `staj_basvurulari`
--

INSERT INTO `staj_basvurulari` (`id`, `ogrenci_id`, `firma_adi`, `baslangic_tarihi`, `bitis_tarihi`, `is_gunu`, `durum`, `tarih`) VALUES
(1, 1, 'Başer yazılım firması', '2026-06-22', '2026-08-03', 30, 'Beklemede', '2026-05-12 22:29:42'),
(2, 1, 'Başer yazılım firması', '2222-02-22', '2233-02-22', 30, 'Beklemede', '2026-05-12 22:30:06'),
(3, 1, 'Başer yazılım firması', '2026-06-22', '2026-08-03', 30, 'Beklemede', '2026-05-12 22:31:09'),
(4, 1, 'Başer yazılım firması', '2222-02-22', '2223-02-22', 30, 'Beklemede', '2026-05-12 22:35:18'),
(5, 1, 'Teknokent', '2026-08-22', '2026-08-03', 30, 'Beklemede', '2026-05-16 22:40:18');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `tc_no` varchar(100) NOT NULL COMMENT 'Giriş için kullanılacak TC veya E-posta',
  `sifre` varchar(100) NOT NULL COMMENT 'Giriş Şifresi',
  `ad_soyad` varchar(100) NOT NULL COMMENT 'Kullanıcının Adı ve Soyadı',
  `rol` enum('ogrenci','ogretmen') NOT NULL COMMENT 'Kullanıcı Yetkisi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Tablo döküm verisi `users`
--

INSERT INTO `users` (`id`, `tc_no`, `sifre`, `ad_soyad`, `rol`) VALUES
(1, 'Purfer2006', '1234', 'Pürfer Mazı', 'ogrenci'),
(2, 'sukrukaya@gmail.com', '1234', 'Şükrü Kaya', 'ogretmen'),
(3, '10000000001', '1234', 'Ahmet Yılmaz', 'ogrenci'),
(4, '10000000002', '1234', 'Ayşe Demir', 'ogrenci'),
(5, '10000000003', '1234', 'Mehmet Çelik', 'ogrenci'),
(6, '10000000004', '1234', 'Fatma Şahin', 'ogrenci');

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `yemek_menusu`
--

CREATE TABLE `yemek_menusu` (
  `id` int(11) NOT NULL,
  `gun` date DEFAULT NULL,
  `corba` varchar(100) DEFAULT NULL,
  `ana_yemek` varchar(100) DEFAULT NULL,
  `yan_urun` varchar(100) DEFAULT NULL,
  `tatli_meyve` varchar(100) DEFAULT NULL,
  `kalori` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `yoklamalar`
--

CREATE TABLE `yoklamalar` (
  `id` int(11) NOT NULL,
  `ogrenci_id` int(11) DEFAULT NULL,
  `ders_adi` varchar(255) DEFAULT NULL,
  `hafta` int(11) DEFAULT NULL,
  `durum` enum('var','yok') DEFAULT NULL,
  `tarih` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dökümü yapılmış tablolar için indeksler
--

--
-- Tablo için indeksler `ders_kayitlari`
--
ALTER TABLE `ders_kayitlari`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `duyurular`
--
ALTER TABLE `duyurular`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `isubu_kantin`
--
ALTER TABLE `isubu_kantin`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `isubu_kitaplar`
--
ALTER TABLE `isubu_kitaplar`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `isubu_medya`
--
ALTER TABLE `isubu_medya`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `isubu_yemekhane`
--
ALTER TABLE `isubu_yemekhane`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `kitaplar`
--
ALTER TABLE `kitaplar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `barkod` (`barkod`);

--
-- Tablo için indeksler `mesajlar`
--
ALTER TABLE `mesajlar`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `notlar`
--
ALTER TABLE `notlar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ogrenci_id` (`ogrenci_id`);

--
-- Tablo için indeksler `odevler`
--
ALTER TABLE `odevler`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `staj_basvurulari`
--
ALTER TABLE `staj_basvurulari`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Tablo için indeksler `yemek_menusu`
--
ALTER TABLE `yemek_menusu`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `gun` (`gun`);

--
-- Tablo için indeksler `yoklamalar`
--
ALTER TABLE `yoklamalar`
  ADD PRIMARY KEY (`id`);

--
-- Dökümü yapılmış tablolar için AUTO_INCREMENT değeri
--

--
-- Tablo için AUTO_INCREMENT değeri `ders_kayitlari`
--
ALTER TABLE `ders_kayitlari`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `duyurular`
--
ALTER TABLE `duyurular`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Tablo için AUTO_INCREMENT değeri `isubu_kantin`
--
ALTER TABLE `isubu_kantin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Tablo için AUTO_INCREMENT değeri `isubu_kitaplar`
--
ALTER TABLE `isubu_kitaplar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Tablo için AUTO_INCREMENT değeri `isubu_medya`
--
ALTER TABLE `isubu_medya`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `isubu_yemekhane`
--
ALTER TABLE `isubu_yemekhane`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Tablo için AUTO_INCREMENT değeri `kitaplar`
--
ALTER TABLE `kitaplar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `mesajlar`
--
ALTER TABLE `mesajlar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Tablo için AUTO_INCREMENT değeri `notlar`
--
ALTER TABLE `notlar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Tablo için AUTO_INCREMENT değeri `odevler`
--
ALTER TABLE `odevler`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Tablo için AUTO_INCREMENT değeri `staj_basvurulari`
--
ALTER TABLE `staj_basvurulari`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Tablo için AUTO_INCREMENT değeri `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Tablo için AUTO_INCREMENT değeri `yemek_menusu`
--
ALTER TABLE `yemek_menusu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Tablo için AUTO_INCREMENT değeri `yoklamalar`
--
ALTER TABLE `yoklamalar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Dökümü yapılmış tablolar için kısıtlamalar
--

--
-- Tablo kısıtlamaları `notlar`
--
ALTER TABLE `notlar`
  ADD CONSTRAINT `notlar_ibfk_1` FOREIGN KEY (`ogrenci_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
