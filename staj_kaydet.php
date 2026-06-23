<?php
// Veritabanı bağlantısını al (db.php içinde session_start zaten var)
require 'db.php'; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Form verilerini al
    $ogrenci_id = $_SESSION['user_id'];
    $firma_adi = htmlspecialchars(trim($_POST['firma_adi']));
    $baslangic = $_POST['baslangic_tarihi'];
    $bitis = $_POST['bitis_tarihi'];
    $is_gunu = intval($_POST['is_gunu']);

    try {
        // Kayıt sorgusu
        $sorgu = $db->prepare("INSERT INTO staj_basvurulari (ogrenci_id, firma_adi, baslangic_tarihi, bitis_tarihi, is_gunu, durum) VALUES (?, ?, ?, ?, ?, 'Beklemede')");
        $ekle = $sorgu->execute([$ogrenci_id, $firma_adi, $baslangic, $bitis, $is_gunu]);

        if ($ekle) {
            // BAŞARILIYSA BURAYA GİDER
            header("Location: ogrenci.php?sayfa=staj_basvuru&durum=basarili");
            exit(); 
        } else {
            echo "Kayıt yapılamadı!";
        }
    } catch (PDOException $e) {
        // Hata varsa ekrana bas ki görelim
        die("Veritabanı hatası: " . $e->getMessage());
    }
} else {
    // POST gelmediyse sayfaya geri at
    header("Location: ogrenci.php?sayfa=staj_basvuru");
    exit();
}
?>