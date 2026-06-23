<?php
/**
 * ISUBÜ OKUL BİLGİ SİSTEMİ - AKADEMİSYEN PORTALI
 */

// 1. ÖNCE OTURUMU BAŞLAT
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. SONRA VERİTABANINI BAĞLA
require 'db.php'; 

// 3. MESAJ YANITLAMA İŞLEMİ (Veritabanı bağlantısından sonra gelir)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['islem_tipi']) && $_POST['islem_tipi'] == 'mesaj_gonder') {
    try {
        $alici = $_POST['alici_id'];
        $gonderen = $_SESSION['user_id'];
        $konu = "Yanıt: " . $_POST['konu'];
        $icerik = $_POST['mesaj_icerik'];

        $sorgu = $db->prepare("INSERT INTO mesajlar (gonderen_id, alici_id, baslik, icerik, tarih, okundu) VALUES (?, ?, ?, ?, NOW(), 0)");
        if ($sorgu->execute([$gonderen, $alici, $konu, $icerik])) {
            header("Location: ogretmen.php?sayfa=mesajlar&durum=basarili");
            exit();
        }
    } catch (PDOException $e) {
        die("Hata oluştu: " . $e->getMessage());
    }
}

// 4. YETKİ KONTROLÜ
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'ogretmen') {
    header("Location: index.php");
    exit();
}

// 5. DEĞİŞKEN TANIMLAMALARI
$akademisyen_id = $_SESSION['user_id'];
$akademisyen_ad = $_SESSION['ad_soyad'];
$sayfa = isset($_GET['sayfa']) ? htmlspecialchars(trim($_GET['sayfa'])) : 'dashboard';


// 6. VERİTABANI TABLOLARI OTOMATİK KURULUM (Sistem ilk kez çalıştırıldığında hata vermemesi için)
try {
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Duyurular Tablosu
    $db->exec("CREATE TABLE IF NOT EXISTS duyurular (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        baslik VARCHAR(255) NOT NULL, 
        icerik TEXT NOT NULL, 
        hedef_kitle VARCHAR(50) DEFAULT 'tum_ogrenciler',
        tarih DATETIME DEFAULT CURRENT_TIMESTAMP, 
        yayinlayan_id INT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Ödevler Tablosu
    $db->exec("CREATE TABLE IF NOT EXISTS odevler (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        ders_adi VARCHAR(255) NOT NULL, 
        baslik VARCHAR(255) NOT NULL, 
        aciklama TEXT,
        son_teslim DATE NOT NULL, 
        olusturan_id INT,
        tarih DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Yoklamalar Tablosu
    $db->exec("CREATE TABLE IF NOT EXISTS yoklamalar (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        ogrenci_id INT NOT NULL, 
        ders_adi VARCHAR(255) NOT NULL, 
        hafta INT NOT NULL,
        durum ENUM('VAR', 'YOK', 'IZINLI') DEFAULT 'VAR', 
        tarih DATE NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Danışmanlık (Ders Onay) Tablosu
    $db->exec("CREATE TABLE IF NOT EXISTS ders_kayitlari (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ogrenci_id INT NOT NULL,
        ders_kodu VARCHAR(50) NOT NULL,
        ders_adi VARCHAR(255) NOT NULL,
        akts INT NOT NULL,
        durum ENUM('BEKLIYOR', 'ONAYLANDI', 'REDDEDILDI') DEFAULT 'BEKLIYOR',
        talep_tarihi DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Mesajlar Tablosu
    $db->exec("CREATE TABLE IF NOT EXISTS mesajlar (
        id INT AUTO_INCREMENT PRIMARY KEY, 
        gonderen_id INT NOT NULL, 
        alici_id INT NOT NULL, 
        baslik VARCHAR(255) NOT NULL, 
        icerik TEXT NOT NULL, 
        okundu TINYINT(1) DEFAULT 0,
        tarih DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

} catch (PDOException $e) {
    error_log("DB Setup Error: " . $e->getMessage());
}

// 7. POST İŞLEMLERİ YÖNETİMİ (Tek Dosyada Full Fonksiyonellik)
$islem_mesaji = '';
$islem_durumu = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $islem = isset($_POST['islem_tipi']) ? $_POST['islem_tipi'] : '';

    try {
        // NOT EKLEME / GÜNCELLEME İŞLEMİ
        if ($islem === 'not_kaydet') {
            $ogr_id = intval($_POST['ogrenci_id']);
            $ders_adi = htmlspecialchars(trim($_POST['ders_adi']));
            $vize = floatval($_POST['vize']);
            $final = floatval($_POST['final']);

            // Önce bu ders ve öğrenci için not var mı kontrol et
            $kontrol = $db->prepare("SELECT id FROM notlar WHERE ogrenci_id = ? AND ders_adi = ?");
            $kontrol->execute([$ogr_id, $ders_adi]);
            
            if ($kontrol->rowCount() > 0) {
                // Güncelleme
                $guncelle = $db->prepare("UPDATE notlar SET vize = ?, final = ? WHERE ogrenci_id = ? AND ders_adi = ?");
                $guncelle->execute([$vize, $final, $ogr_id, $ders_adi]);
                $islem_mesaji = "Notlar başarıyla güncellendi.";
            } else {
                // Yeni Kayıt
                $ekle = $db->prepare("INSERT INTO notlar (ogrenci_id, ders_adi, vize, final) VALUES (?, ?, ?, ?)");
                $ekle->execute([$ogr_id, $ders_adi, $vize, $final]);
                $islem_mesaji = "Yeni not başarıyla sisteme eklendi.";
            }
            $islem_durumu = 'success';
        }

        // DUYURU EKLEME İŞLEMİ
        elseif ($islem === 'duyuru_ekle') {
            $baslik = htmlspecialchars(trim($_POST['baslik']));
            $icerik = htmlspecialchars(trim($_POST['icerik']));
            
            $ekle = $db->prepare("INSERT INTO duyurular (baslik, icerik, yayinlayan_id) VALUES (?, ?, ?)");
            $ekle->execute([$baslik, $icerik, $akademisyen_id]);
            $islem_mesaji = "Duyuru başarıyla yayınlandı.";
            $islem_durumu = 'success';
        }

        // ÖDEV EKLEME İŞLEMİ
        elseif ($islem === 'odev_ekle') {
            $ders_adi = htmlspecialchars(trim($_POST['ders_adi']));
            $baslik = htmlspecialchars(trim($_POST['baslik']));
            $aciklama = htmlspecialchars(trim($_POST['aciklama']));
            $son_teslim = $_POST['son_teslim'];

            $ekle = $db->prepare("INSERT INTO odevler (ders_adi, baslik, aciklama, son_teslim, olusturan_id) VALUES (?, ?, ?, ?, ?)");
            $ekle->execute([$ders_adi, $baslik, $aciklama, $son_teslim, $akademisyen_id]);
            $islem_mesaji = "Ödev başarıyla oluşturuldu.";
            $islem_durumu = 'success';
        }

        // YOKLAMA KAYDETME İŞLEMİ
        elseif ($islem === 'yoklama_kaydet') {
            $ders_adi = htmlspecialchars(trim($_POST['yoklama_ders']));
            $hafta = intval($_POST['yoklama_hafta']);
            $tarih = date('Y-m-d');

            foreach ($_POST as $key => $value) {
                if (strpos($key, 'durum_') === 0) {
                    $ogr_id = str_replace('durum_', '', $key);
                    $durum = htmlspecialchars(trim($value));

                    // Eski kaydı sil (aynı hafta ve ders için)
                    $sil = $db->prepare("DELETE FROM yoklamalar WHERE ogrenci_id = ? AND ders_adi = ? AND hafta = ?");
                    $sil->execute([$ogr_id, $ders_adi, $hafta]);

                    // Yeni kaydı ekle
                    $ekle = $db->prepare("INSERT INTO yoklamalar (ogrenci_id, ders_adi, hafta, durum, tarih) VALUES (?, ?, ?, ?, ?)");
                    $ekle->execute([$ogr_id, $ders_adi, $hafta, $durum, $tarih]);
                }
            }
            $islem_mesaji = "Haftalık yoklama fişi başarıyla kaydedildi.";
            $islem_durumu = 'success';
        }

        // DANIŞMANLIK DERS ONAY/RED İŞLEMİ
        elseif ($islem === 'ders_onay_islem') {
            $kayit_id = intval($_POST['kayit_id']);
            $aksiyon = htmlspecialchars(trim($_POST['aksiyon'])); // ONAYLANDI veya REDDEDILDI

            $guncelle = $db->prepare("UPDATE ders_kayitlari SET durum = ? WHERE id = ?");
            $guncelle->execute([$aksiyon, $kayit_id]);
            
            $islem_mesaji = "Öğrenci ders seçimi " . ($aksiyon == 'ONAYLANDI' ? "onaylandı." : "reddedildi.");
            $islem_durumu = 'success';
        }

    } catch (PDOException $e) {
        $islem_mesaji = "Veritabanı hatası oluştu: " . $e->getMessage();
        $islem_durumu = 'error';
    }
}

// 8. İSTATİSTİKLER VE VERİ ÇEKME (Dashboard İçin)
if (!function_exists('getStat')) {
    function getStat($db, $query) {
        try {
            $stmt = $db->query($query);
            return $stmt->fetchColumn();
        } catch (Exception $e) { return 0; }
    }
}

$toplam_ogrenci = getStat($db, "SELECT COUNT(id) FROM users WHERE rol = 'ogrenci'");
$toplam_not = getStat($db, "SELECT COUNT(id) FROM notlar");
$aktif_odev = getStat($db, "SELECT COUNT(id) FROM odevler WHERE son_teslim >= CURDATE()");
$toplam_duyuru = getStat($db, "SELECT COUNT(id) FROM duyurular");

// Sınıf ortalamaları verisini hazırlama (Grafik için)
$ders_adlari = [];
$ders_ortalamalar = [];
try {
    $grafik_sorgu = $db->query("SELECT ders_adi, AVG((vize*0.4)+(final*0.6)) as ortalama FROM notlar GROUP BY ders_adi");
    while($row = $grafik_sorgu->fetch(PDO::FETCH_ASSOC)) {
        $ders_adlari[] = $row['ders_adi'];
        $ders_ortalamalar[] = round($row['ortalama'], 2);
    }
} catch (Exception $e) {}

// Varsayılan boş grafik verisi (Eğer not girilmemişse)
if (empty($ders_adlari)) {
    $ders_adlari = ['İnternet Prog.', 'Veritabanı', 'C# Prog.', 'Ağ Temelleri'];
    $ders_ortalamalar = [0, 0, 0, 0];
}

// Harf Notu Hesaplama Fonksiyonu
if (!function_exists('harfNotu')) {
    function harfNotu($ortalama) {
        if ($ortalama >= 90) return ['harf' => 'AA', 'renk' => 'success', 'durum' => 'Geçti'];
        if ($ortalama >= 85) return ['harf' => 'BA', 'renk' => 'success', 'durum' => 'Geçti'];
        if ($ortalama >= 80) return ['harf' => 'BB', 'renk' => 'primary', 'durum' => 'Geçti'];
        if ($ortalama >= 75) return ['harf' => 'CB', 'renk' => 'primary', 'durum' => 'Geçti'];
        if ($ortalama >= 65) return ['harf' => 'CC', 'renk' => 'info', 'durum' => 'Geçti'];
        if ($ortalama >= 58) return ['harf' => 'DC', 'renk' => 'warning', 'durum' => 'Koşullu'];
        if ($ortalama >= 50) return ['harf' => 'DD', 'renk' => 'warning', 'durum' => 'Koşullu'];
        if ($ortalama >= 40) return ['harf' => 'FD', 'renk' => 'danger', 'durum' => 'Kaldı'];
        return ['harf' => 'FF', 'renk' => 'danger', 'durum' => 'Kaldı'];
    }
}

// 9. BU NOKTADAN SONRA HTML TASARIMI VE SEÇİLEN SAYFA GÖSTERİMLERİ DEVAM EDER
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>ISUBÜ | Gelişmiş Akademisyen Portalı</title>
    
    <!-- Kütüphaneler -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables for Advanced Tables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <style>
        /* 
         * ISUBÜ LIGHT GLASSMORPHISM TEMA 
         * Ferah, Aydınlık ve Kurumsal Renk Paleti 
         */
        :root {
            --primary: #8b5cf6;       /* Mor Tema */
            --primary-dark: #6d28d9;  /* Koyu Mor */
            --primary-light: #f5f3ff; /* Açık Mor Vurgu */
            --secondary: #64748b;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --bg-color: #f8fafc; /* Tamamen aydınlık arka plan */
            --text-main: #0f172a;
            --text-muted: #64748b;
            
            /* Glassmorphism Variables */
            --glass-bg: rgba(255, 255, 255, 0.85);
            --glass-border: rgba(255, 255, 255, 0.6);
            --glass-shadow: 0 10px 40px -10px rgba(15, 23, 42, 0.08);
            
            --sidebar-width: 290px;
            --border-radius-lg: 20px;
            --border-radius-md: 14px;
        }

        /* Genel Sıfırlama ve Body */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--bg-color);
            background-image: 
                radial-gradient(at 0% 0%, hsla(200, 100%, 94%, 1) 0px, transparent 50%),
                radial-gradient(at 100% 0%, hsla(210, 100%, 95%, 1) 0px, transparent 50%),
                radial-gradient(at 100% 100%, hsla(200, 100%, 94%, 1) 0px, transparent 50%),
                radial-gradient(at 0% 100%, hsla(210, 100%, 95%, 1) 0px, transparent 50%);
            background-attachment: fixed;
            color: var(--text-main);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Özel Scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* TYPOGRAPHY */
        h1, h2, h3, h4, h5, h6 { font-weight: 700; color: var(--text-main); letter-spacing: -0.02em; }
        
        /* T.C. NO VE OKUL NO İÇİN ÖZEL ROZET (Kullanıcı talebi doğrultusunda vurgulanmıştır) */
        .id-badge {
            font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
            background: var(--primary-light);
            color: var(--primary-dark);
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 700;
            letter-spacing: 1px;
            border: 1px solid rgba(14, 165, 233, 0.2);
            display: inline-block;
        }

        /* SIDEBAR (SOL MENÜ) TASARIMI */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-right: 1px solid var(--glass-border);
            padding: 30px 20px;
            z-index: 1000;
            box-shadow: 4px 0 24px rgba(0,0,0,0.02);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow-y: auto;
        }

        .brand-wrapper {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 45px;
            padding: 0 10px;
        }

        .brand-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.6rem;
            box-shadow: 0 10px 20px rgba(14, 165, 233, 0.3);
        }

        .menu-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #94a3b8;
            font-weight: 700;
            margin: 25px 0 10px 15px;
        }

        .nav-menu { list-style: none; padding: 0; }
        .nav-item { margin-bottom: 6px; }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 18px;
            text-decoration: none;
            color: var(--secondary);
            font-weight: 600;
            border-radius: 14px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .nav-link i { font-size: 1.25rem; width: 24px; text-align: center; z-index: 2; }
        .nav-link span { z-index: 2; }

        .nav-link:hover { color: var(--primary-dark); background: var(--primary-light); transform: translateX(5px); }
        .nav-link.active { color: white; background: var(--primary); box-shadow: 0 8px 16px rgba(14, 165, 233, 0.25); }
        .nav-link.active i { color: white; }
        
        .nav-link.danger-link:hover { background: #fee2e2; color: var(--danger); }

        /* ANA İÇERİK ALANI */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 40px;
            min-height: 100vh;
            transition: all 0.4s ease;
        }

        /* ÜST PROFİL BAR (TOP NAVBAR) */
        .top-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            padding: 15px 30px;
            border-radius: var(--border-radius-lg);
            border: 1px solid var(--glass-border);
            box-shadow: var(--glass-shadow);
        }

        .page-title h2 { margin: 0; font-size: 1.8rem; }
        .page-title p { margin: 0; color: var(--text-muted); font-size: 0.95rem; font-weight: 500; }

        .user-profile-badge {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 8px 16px;
            background: white;
            border-radius: 50px;
            border: 1px solid #e2e8f0;
            cursor: pointer;
            transition: 0.3s;
        }
        .user-profile-badge:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        
        .user-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-dark);
            font-weight: bold;
            font-size: 1.2rem;
        }

        /* GLASSMORPHISM KARTLARI (WIDGETS) */
        .glass-card {
            background: var(--glass-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius-lg);
            padding: 30px;
            box-shadow: var(--glass-shadow);
            margin-bottom: 30px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .glass-card:hover { transform: translateY(-4px); box-shadow: 0 20px 40px -10px rgba(15, 23, 42, 0.12); }

        .stat-widget { display: flex; align-items: center; gap: 24px; }
        .stat-icon-wrapper {
            width: 70px;
            height: 70px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
        
        .bg-primary-soft { background: var(--primary-light); color: var(--primary-dark); }
        .bg-success-soft { background: #d1fae5; color: #047857; }
        .bg-warning-soft { background: #fef3c7; color: #b45309; }
        .bg-info-soft { background: #dbeafe; color: #1d4ed8; }
        .bg-danger-soft { background: #fee2e2; color: #b91c1c; }

        .stat-content h4 { font-size: 2rem; margin: 0; font-weight: 800; color: var(--text-main); }
        .stat-content span { font-size: 0.85rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; }

        /* GELİŞMİŞ TABLOLAR */
        .table-responsive { border-radius: var(--border-radius-md); overflow: hidden; }
        .table { margin-bottom: 0; border-collapse: separate; border-spacing: 0; width: 100%; }
        .table th {
            background: #f1f5f9;
            color: var(--secondary);
            font-weight: 700;
            font-size: 0.85rem;
            text-transform: uppercase;
            padding: 16px 20px;
            border: none;
            letter-spacing: 0.5px;
        }
        .table tbody tr { background: white; transition: 0.2s; }
        .table tbody tr:hover { background: #f8fafc; }
        .table td { padding: 18px 20px; vertical-align: middle; border-bottom: 1px solid #e2e8f0; color: var(--text-main); font-weight: 500; }
        .table tbody tr:last-child td { border-bottom: none; }

        /* FORM ELEMANLARI */
        .form-label { font-weight: 600; color: var(--text-main); font-size: 0.9rem; margin-bottom: 8px; }
        .form-control, .form-select {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 18px;
            background: white;
            font-weight: 500;
            color: var(--text-main);
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--primary-light);
            outline: none;
        }

        /* BUTONLAR */
        .btn { padding: 12px 24px; border-radius: 12px; font-weight: 600; transition: all 0.3s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border: none; box-shadow: 0 6px 15px rgba(14, 165, 233, 0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(14, 165, 233, 0.4); background: linear-gradient(135deg, var(--primary-dark), var(--primary)); }
        .btn-success { background: linear-gradient(135deg, #10b981, #059669); border: none; }
        .btn-light-custom { background: white; border: 1px solid #e2e8f0; color: var(--text-main); }
        .btn-light-custom:hover { background: #f1f5f9; border-color: #cbd5e1; }

        /* BADGES */
        .badge-custom { padding: 8px 14px; border-radius: 8px; font-weight: 700; font-size: 0.75rem; letter-spacing: 0.5px; }
        
        /* MODAL ÖZELLEŞTİRMESİ */
        .modal-content { border: none; border-radius: 24px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); }
        .modal-header { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 24px 30px; }
        .modal-body { padding: 30px; }
        .modal-footer { border-top: 1px solid #e2e8f0; padding: 24px 30px; background: #f8fafc; }

        /* RESPONSIVE */
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 20px; }
            .mobile-toggle { display: block !important; }
        }
        .mobile-toggle { display: none; background: white; border: 1px solid #e2e8f0; padding: 10px 15px; border-radius: 10px; cursor: pointer; }
    </style>
</head>
<body>

    <!-- BİLDİRİM YÖNETİMİ (SweetAlert Tetikleyici) -->
    <?php if(!empty($islem_mesaji)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: "<?= $islem_durumu == 'success' ? 'Başarılı!' : 'Hata!' ?>",
                text: "<?= $islem_mesaji ?>",
                icon: "<?= $islem_durumu ?>",
                confirmButtonColor: "#0ea5e9",
                confirmButtonText: "Tamam",
                customClass: { popup: 'rounded-4' }
            });
        });
    </script>
    <?php endif; ?>

    <!-- SIDEBAR BÖLÜMÜ -->
    <aside class="sidebar" id="sidebar">
        <div class="brand-wrapper">
            <div class="brand-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div>
                <h4 class="mb-0" style="font-weight: 800; color: var(--primary-dark);">ISUBÜ</h4>
                <span style="font-size: 0.8rem; font-weight: 600; color: var(--secondary);">Akademisyen Portalı</span>
            </div>
        </div>

        <div class="menu-label">Ana Menü</div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="?sayfa=dashboard" class="nav-link <?= $sayfa == 'dashboard' ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-pie"></i> <span>Genel Bakış</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?sayfa=notlar" class="nav-link <?= $sayfa == 'notlar' ? 'active' : '' ?>">
                    <i class="fa-solid fa-pen-nib"></i> <span>Not Değerlendirme</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?sayfa=yoklama" class="nav-link <?= $sayfa == 'yoklama' ? 'active' : '' ?>">
                    <i class="fa-solid fa-clipboard-user"></i> <span>Yoklama & Devam</span>
                </a>
            </li>
        </ul>

        <div class="menu-label">Akademik İşlemler</div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="?sayfa=danismanlik" class="nav-link <?= $sayfa == 'danismanlik' ? 'active' : '' ?>">
                    <i class="fa-solid fa-user-tie"></i> <span>Danışmanlık (Kayıt Onay)</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="?sayfa=odevler" class="nav-link <?= $sayfa == 'odevler' ? 'active' : '' ?>">
                    <i class="fa-solid fa-book-open"></i> <span>Ödev & Projeler</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="?sayfa=sinavlar" class="nav-link <?= $sayfa == 'sinavlar' ? 'active' : '' ?>">
                    <i class="fa-solid fa-calendar-check"></i> <span>Sınav Takvimi</span>
                </a>
            </li>
        </ul>

        <div class="menu-label">İletişim & Ayarlar</div>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="?sayfa=duyurular" class="nav-link <?= $sayfa == 'duyurular' ? 'active' : '' ?>">
                    <i class="fa-solid fa-bullhorn"></i> <span>Duyuru Yönetimi</span>
                </a>
            </li>
            <li class="nav-item">
    <a href="?sayfa=staj_onay" class="nav-link <?= $sayfa == 'staj_onay' ? 'active' : '' ?>">
        <i class="fa-solid fa-user-check"></i> <span>Staj Onayları</span>
    </a>
</li>
            <li class="nav-item">
                <a href="?sayfa=mesajlar" class="nav-link <?= $sayfa == 'mesajlar' ? 'active' : '' ?>">
                    <i class="fa-solid fa-envelope"></i> <span>Mesajlar</span>
                    <span class="badge bg-danger ms-auto rounded-pill">3</span>
                </a>
            </li>
            <li class="nav-item mt-4">
                <a href="?sayfa=profil" class="nav-link <?= $sayfa == 'profil' ? 'active' : '' ?>">
                    <i class="fa-solid fa-gear"></i> <span>Profil Ayarları</span>
                </a>
            </li>
            <li class="nav-item mt-2">
                <a href="cikis.php" class="nav-link danger-link">
                    <i class="fa-solid fa-right-from-bracket"></i> <span>Güvenli Çıkış</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- ANA İÇERİK BÖLÜMÜ -->
    <main class="main-content">
        
        <!-- ÜST NAVBAR -->
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <button class="mobile-toggle" onclick="document.getElementById('sidebar').classList.toggle('active')">
                    <i class="fa-solid fa-bars fs-4"></i>
                </button>
                <div class="page-title">
                    <?php 
                        $basliklar = [
                            'dashboard' => ['Genel Bakış', 'Sistem özetiniz ve akademik verileriniz.'],
                            'notlar' => ['Not Değerlendirme Sistemi', 'Öğrenci sınav ve değerlendirme girişleri.'],
                            'yoklama' => ['Yoklama Yönetimi', 'Haftalık derse katılım ve devamsızlık takibi.'],
                            'danismanlik' => ['Danışmanlık İşlemleri', 'Öğrenci ders kayıt onayı ve akademik yönlendirme.'],
                            'odevler' => ['Ödev ve Projeler', 'Sınıf içi ve dışı görevlendirmeler.'],
                            'sinavlar' => ['Sınav Takvimi', 'Gözetmenlik ve sınav tarih planlamaları.'],
                            'duyurular' => ['Duyuru Yönetimi', 'Fakülte ve sınıf içi bilgilendirmeler.'],
                            'mesajlar' => ['Mesaj Kutusu', 'Öğrenciler ve akademik personelle iletişim.'],
                            'profil' => ['Profil Ayarları', 'Kişisel hesap ve güvenlik yönetimi.']
                        ];
                        $aktifBaslik = $basliklar[$sayfa][0] ?? 'Panel';
                        $aktifAciklama = $basliklar[$sayfa][1] ?? '';
                    ?>
                    <h2><?= $aktifBaslik ?></h2>
                    <p><?= $aktifAciklama ?></p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-4">
                <!-- Arama Kutusu -->
                <div class="d-none d-md-block position-relative">
                    <i class="fa-solid fa-search position-absolute text-muted" style="left: 15px; top: 50%; transform: translateY(-50%);"></i>
                    <input type="text" class="form-control rounded-pill ps-5 bg-light border-0" placeholder="Kimlik No Ara..." style="width: 250px;">
                </div>
                
                <!-- Kullanıcı Profili -->
                <div class="user-profile-badge dropdown-toggle" data-bs-toggle="dropdown">
                    <div class="text-end d-none d-md-block">
                        <div class="fw-bold" style="font-size: 0.9rem;"><?= htmlspecialchars($akademisyen_ad) ?></div>
                        <div class="text-muted" style="font-size: 0.75rem;">Bilgisayar Programcılığı</div>
                    </div>
                    <div class="user-avatar">
                        <?= mb_substr($akademisyen_ad, 0, 1, 'UTF-8') ?>
                    </div>
                </div>
                <!-- Dropdown Menü -->
                <ul class="dropdown-menu dropdown-menu-end rounded-4 shadow border-0 mt-2 p-2">
                    <li><a class="dropdown-item rounded-3 py-2" href="?sayfa=profil"><i class="fa-solid fa-user me-2"></i> Profilim</a></li>
                    <li><a class="dropdown-item rounded-3 py-2" href="?sayfa=ayarlar"><i class="fa-solid fa-cog me-2"></i> Ayarlar</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item rounded-3 py-2 text-danger" href="cikis.php"><i class="fa-solid fa-sign-out-alt me-2"></i> Çıkış Yap</a></li>
                </ul>
            </div>
        </header>

        <!-- ========================================== -->
        <!-- MODÜL 1: DASHBOARD (GENEL BAKIŞ)           -->
        <!-- ========================================== -->
        <?php if($sayfa == 'dashboard'): ?>
            
            <!-- İstatistik Kartları -->
            <div class="row g-4 mb-4">
                <div class="col-xl-3 col-lg-6">
                    <div class="glass-card stat-widget m-0">
                        <div class="stat-icon-wrapper bg-primary-soft"><i class="fa-solid fa-users-viewfinder"></i></div>
                        <div class="stat-content">
                            <span>Kayıtlı Öğrenci</span>
                            <h4><?= $toplam_ogrenci ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-6">
                    <div class="glass-card stat-widget m-0">
                        <div class="stat-icon-wrapper bg-success-soft"><i class="fa-solid fa-file-signature"></i></div>
                        <div class="stat-content">
                            <span>Girilen Not</span>
                            <h4><?= $toplam_not ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-6">
                    <div class="glass-card stat-widget m-0">
                        <div class="stat-icon-wrapper bg-warning-soft"><i class="fa-solid fa-briefcase"></i></div>
                        <div class="stat-content">
                            <span>Aktif Ödev</span>
                            <h4><?= $aktif_odev ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-6">
                    <div class="glass-card stat-widget m-0">
                        <div class="stat-icon-wrapper bg-info-soft"><i class="fa-solid fa-bullhorn"></i></div>
                        <div class="stat-content">
                            <span>Yayınlanan Duyuru</span>
                            <h4><?= $toplam_duyuru ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Sol Taraf: Grafikler -->
                <div class="col-xl-8">
                    <div class="glass-card h-100 mb-0">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="fw-bold mb-0">Ders Başarı Ortalamaları</h5>
                            <button class="btn btn-sm btn-light-custom rounded-pill"><i class="fa-solid fa-download"></i> Rapor</button>
                        </div>
                        <div style="height: 300px;">
                            <canvas id="basariGrafigi"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Sağ Taraf: Hızlı İşlemler / Duyuru Paneli -->
                <div class="col-xl-4">
                    <div class="glass-card h-100 mb-0">
                        <h5 class="fw-bold mb-4">Hızlı Duyuru Yayınla</h5>
                        <form action="?sayfa=dashboard" method="POST">
                            <input type="hidden" name="islem_tipi" value="duyuru_ekle">
                            
                            <div class="mb-3">
                                <label class="form-label">Duyuru Başlığı</label>
                                <input type="text" name="baslik" class="form-control" placeholder="Örn: Vize Sınavı Hakkında" required>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">İçerik (Kısa)</label>
                                <textarea name="icerik" class="form-control" rows="4" placeholder="Öğrencilere iletmek istediğiniz mesaj..." required></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 justify-content-center py-3">
                                <i class="fa-solid fa-paper-plane"></i> Şimdi Yayınla
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Son Aktiviteler Tablosu -->
            <div class="row mt-4">
                <div class="col-12">
                    <div class="glass-card">
                        <h5 class="fw-bold mb-4">Sistemdeki Son Hareketler</h5>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>İşlem Tipi</th>
                                        <th>Detay</th>
                                        <th>Tarih / Saat</th>
                                        <th>Durum</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><div class="d-flex align-items-center gap-3"><div class="bg-primary-soft p-2 rounded-3"><i class="fa-solid fa-check text-primary"></i></div> <span class="fw-bold">Not Girişi</span></div></td>
                                        <td>İnternet Programcılığı II - Final Notları Girildi</td>
                                        <td class="text-muted">Bugün, 14:30</td>
                                        <td><span class="badge-custom bg-success-soft">Tamamlandı</span></td>
                                    </tr>
                                    <tr>
                                        <td><div class="d-flex align-items-center gap-3"><div class="bg-warning-soft p-2 rounded-3"><i class="fa-solid fa-file-pdf text-warning"></i></div> <span class="fw-bold">Ödev Oluşturma</span></div></td>
                                        <td>Veritabanı Yönetimi - SQL Projesi</td>
                                        <td class="text-muted">Dün, 09:15</td>
                                        <td><span class="badge-custom bg-success-soft">Tamamlandı</span></td>
                                    </tr>
                                    <tr>
                                        <td><div class="d-flex align-items-center gap-3"><div class="bg-info-soft p-2 rounded-3"><i class="fa-solid fa-user-plus text-info"></i></div> <span class="fw-bold">Danışmanlık</span></div></td>
                                        <td>Öğrenci T.C. 12345*** Ders Seçimi Onayı Bekliyor</td>
                                        <td class="text-muted">2 Gün Önce</td>
                                        <td><span class="badge-custom bg-warning-soft">Bekliyor</span></td>
                                    </tr>   
                        </div>
                    </div>
                </div>
            </div>

            <script>
                // Fonksiyonu dışarıda tanımlıyoruz ki buton görebilsin
function cevapla(ogrNo, konu) {
    alert("Buton çalıştı! No: " + ogrNo); // Test için bunu ekledik
    var formAlani = document.getElementById('cevap_formu_alani');
    if(formAlani) {
        formAlani.style.display = 'block';
        document.getElementById('ogr_no_input').value = ogrNo;
        document.getElementById('konu_input').value = 'Yanıt: ' + konu;
        formAlani.scrollIntoView({ behavior: 'smooth' });
    }
}
                // Grafik Çizimi (Chart.js)
                document.addEventListener('DOMContentLoaded', function() {
                    const ctx = document.getElementById('basariGrafigi').getContext('2d');
                    
                    // Gradient fill oluşturma
                    let gradient = ctx.createLinearGradient(0, 0, 0, 400);
                    gradient.addColorStop(0, 'rgba(14, 165, 233, 0.6)');
                    gradient.addColorStop(1, 'rgba(14, 165, 233, 0.05)');

                    new Chart(ctx, {
                        type: 'bar', // Daha şık görünüm için Area/Line da olabilir ama Bar istenmişti.
                        data: {
                            labels: <?= json_encode($ders_adlari) ?>,
                            datasets: [{
                                label: 'Genel Ortalama',
                                data: <?= json_encode($ders_ortalamalar) ?>,
                                backgroundColor: gradient,
                                borderColor: '#0ea5e9',
                                borderWidth: 2,
                                borderRadius: 8,
                                barPercentage: 0.6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: 'rgba(15, 23, 42, 0.9)',
                                    padding: 12,
                                    titleFont: { size: 14, family: "'Plus Jakarta Sans', sans-serif" },
                                    bodyFont: { size: 13, family: "'Plus Jakarta Sans', sans-serif" },
                                    displayColors: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 100,
                                    grid: { color: 'rgba(0,0,0,0.04)', drawBorder: false }
                                },
                                x: {
                                    grid: { display: false, drawBorder: false }
                                }
                            }
                        }
                    });
                });
            </script>-
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- MODÜL 2: NOT DEĞERLENDİRME                 -->
        <!-- ========================================== -->
        <?php if($sayfa == 'notlar'): ?>
            <div class="glass-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                    <h5 class="fw-bold mb-0">Öğrenci Not Listesi</h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-success rounded-pill" onclick="exportExcel('notTablosu', 'ISUBU_Not_Listesi')">
                            <i class="fa-solid fa-file-excel"></i> Excel'e Aktar
                        </button>
                        <button class="btn btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#notEkleModal">
                            <i class="fa-solid fa-plus"></i> Yeni Not Girişi
                        </button>
                    </div>
                </div>

                <!-- Filtreleme Alanı (Görsel Simülasyon) -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <select class="form-select bg-light">
                            <option>Tüm Dersler</option>
                            <option>İnternet Programcılığı II</option>
                            <option>Veritabanı Yönetim Sistemleri II</option>
                            <option>Nesne Tabanlı Programlama</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table id="notTablosu" class="table align-middle table-hover">
                        <thead>
                            <tr>
                                <th>KİMLİK NO (T.C. / OKUL NO)</th>
                                <th>DERS ADI</th>
                                <th class="text-center">VİZE (%40)</th>
                                <th class="text-center">FİNAL (%60)</th>
                                <th class="text-center">ORTALAMA</th>
                                <th class="text-center">HARF</th>
                                <th class="text-end">İŞLEM</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Veritabanından notları çekme (Ad Soyad yerine güvenli TC/Okul No gösterimi)
                            try {
                                $notlar_sorgu = $db->query("SELECT n.*, u.tc_no FROM notlar n JOIN users u ON n.ogrenci_id = u.id ORDER BY n.id DESC");
                                $veriler = $notlar_sorgu->fetchAll(PDO::FETCH_ASSOC);
                            } catch (Exception $e) { $veriler = []; }

                            // Eğer veritabanı boşsa demo veri göster (tasarımın boş kalmaması için)
                            if (empty($veriler)) {
                                $veriler = [
                                    ['id'=>1, 'ogrenci_id'=>1, 'tc_no'=>'251100101', 'ders_adi'=>'İnternet Programcılığı II', 'vize'=>75, 'final'=>85],
                                    ['id'=>2, 'ogrenci_id'=>2, 'tc_no'=>'251100102', 'ders_adi'=>'Veritabanı Yönetim Sistemleri II', 'vize'=>45, 'final'=>55],
                                    ['id'=>3, 'ogrenci_id'=>3, 'tc_no'=>'251100103', 'ders_adi'=>'Nesne Tabanlı Programlama', 'vize'=>90, 'final'=>95],
                                ];
                            }

                            foreach($veriler as $row):
                                $ort = round(($row['vize'] * 0.4) + ($row['final'] * 0.6), 1);
                                $harfBilgi = harfNotu($ort);
                            ?>
                            <tr>
                                <td>
                                    <!-- Kullanıcı isteği: İsmi gizle, sadece kimlik no göster -->
                                    <span class="id-badge"><i class="fa-solid fa-fingerprint me-2 text-primary"></i><?= htmlspecialchars($row['tc_no']) ?></span>
                                </td>
                                <td class="fw-bold"><?= htmlspecialchars($row['ders_adi']) ?></td>
                                <td class="text-center fs-5"><?= $row['vize'] ?></td>
                                <td class="text-center fs-5"><?= $row['final'] ?></td>
                                <td class="text-center fw-bold fs-5 text-<?= $harfBilgi['renk'] ?>"><?= $ort ?></td>
                                <td class="text-center">
                                    <span class="badge-custom bg-<?= $harfBilgi['renk'] ?>-soft border border-<?= $harfBilgi['renk'] ?>">
                                        <?= $harfBilgi['harf'] ?> (<?= $harfBilgi['durum'] ?>)
                                    </span>
                                </td>
                                <td class="text-end">
                                   <button class="btn btn-sm btn-light-custom rounded-circle edit-not-btn" 
        style="width:36px; height:36px; padding:0; display:flex; align-items:center; justify-content:center;" 
        title="Düzenle"
        data-ogr-id="<?= $row['ogrenci_id'] ?>"
        data-vize="<?= $row['vize'] ?>"
        data-final="<?= $row['final'] ?>"
        data-ders="<?= htmlspecialchars($row['ders_adi']) ?>"
        data-tc="<?= htmlspecialchars($row['tc_no']) ?>">
    <i class="fa-solid fa-pen"></i>
</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Not Ekleme Modalı -->
            <div class="modal fade" id="notEkleModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Yeni Sınav Notu Girişi</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="?sayfa=notlar" method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="islem_tipi" value="not_kaydet">
                                
                                <div class="mb-3">
                                    <label class="form-label">Öğrenci Kimlik No Seçimi</label>
                                    <select name="ogrenci_id" class="form-select" required>
                                        <option value="">Seçiniz...</option>
                                        <?php
                                        try {
                                            $ogr_list = $db->query("SELECT id, tc_no FROM users WHERE rol='ogrenci'");
                                            while($o = $ogr_list->fetch(PDO::FETCH_ASSOC)) {
                                                echo "<option value='{$o['id']}'>KİMLİK: {$o['tc_no']}</option>";
                                            }
                                        } catch (Exception $e) {}
                                        ?>
                                        <!-- Test için manuel opsiyon -->
                                        <option value="1">KİMLİK: 251100101 (Test)</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Ders Adı</label>
                                    <select name="ders_adi" class="form-select" required>
                                        <option value="İnternet Programcılığı II">İnternet Programcılığı II</option>
                                        <option value="Veritabanı Yönetim Sistemleri II">Veritabanı Yönetim Sistemleri II</option>
                                        <option value="Nesne Tabanlı Programlama">Nesne Tabanlı Programlama</option>
                                        <option value="Sunucu İşletim Sistemleri">Sunucu İşletim Sistemleri</option>
                                    </select>
                                </div>

                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Vize Notu</label>
                                        <input type="number" name="vize" class="form-control" min="0" max="100" required>
                                    </div>
                                    <div class="col-6 mb-3">
                                        <label class="form-label">Final Notu</label>
                                        <input type="number" name="final" class="form-control" min="0" max="100" required>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light-custom" data-bs-dismiss="modal">İptal</button>
                                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Sisteme İşle</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script>
                // DataTable Entegrasyonu
                $(document).ready(function() {
                    $('#notTablosu').DataTable({
                        "language": {
                            "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/tr.json"
                        },
                        "pageLength": 10,
                        "ordering": true,
                        "info": false,
                        "lengthChange": false
                    });
                });
                
                // Excel Çıktı Fonksiyonu
                function exportExcel(tableID, filename = ''){
                    var downloadLink;
                    var dataType = 'application/vnd.ms-excel';
                    var tableSelect = document.getElementById(tableID);
                    var tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
                    filename = filename?filename+'.xls':'excel_data.xls';
                    downloadLink = document.createElement("a");
                    document.body.appendChild(downloadLink);
                    if(navigator.msSaveOrOpenBlob){
                        var blob = new Blob(['\ufeff', tableHTML], { type: dataType });
                        navigator.msSaveOrOpenBlob( blob, filename);
                    }else{
                        downloadLink.href = 'data:' + dataType + ', ' + tableHTML;
                        downloadLink.download = filename;
                        downloadLink.click();
                    }
                }
            </script>
        <?php endif; ?>

        <?php if($sayfa == 'staj_onay'): ?>
    <div class="glass-card">
        <h5 class="fw-bold mb-4">Staj Başvurusu Onay Listesi</h5>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Öğrenci No</th>
                        <th>Firma Adı</th>
                        <th>Süre</th>
                        <th>Durum</th>
                        <th class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stajlar = $db->query("SELECT s.*, u.tc_no FROM staj_basvurulari s JOIN users u ON s.ogrenci_id = u.id ORDER BY s.id DESC")->fetchAll(PDO::FETCH_ASSOC);
                    foreach($stajlar as $s): ?>
                        <tr>
                            <td><span class="id-badge"><?= $s['tc_no'] ?></span></td>
                            <td class="fw-bold"><?= $s['firma_adi'] ?></td>
                            <td><?= $s['is_gunu'] ?> İş Günü</td>
                            <td><span class="badge bg-warning"><?= $s['durum'] ?></span></td>
                            <td class="text-end">
                                <button class="btn btn-success btn-sm rounded-pill px-3">Onayla</button>
                                <button class="btn btn-danger btn-sm rounded-pill px-3">Reddet</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if($sayfa == 'mesajlar'): ?>
    <div class="card p-4 rounded-4 shadow-sm border-0">
        <h3 class="fw-bold mb-4 text-primary"><i class="fa-solid fa-envelope-open-text me-2"></i>Gelen Mesajlar</h3>
        
        <div class="accordion" id="mesajlarAccordion">
            <?php
            // Öğrenciye gelen mesajları çekiyoruz
            $mesaj_sorgu = $db->prepare("SELECT m.*, u.ad_soyad FROM mesajlar m 
                                       JOIN users u ON m.gonderen_id = u.id 
                                       WHERE m.alici_id = ? 
                                       ORDER BY m.tarih DESC");
            $mesaj_sorgu->execute([$ogrenci_id]);
            $gelen_mesajlar = $mesaj_sorgu->fetchAll(PDO::FETCH_ASSOC);

            if(empty($gelen_mesajlar)): ?>
                <p class="text-muted text-center py-4">Henüz bir mesajınız bulunmuyor.</p>
            <?php else: 
                foreach($gelen_mesajlar as $key => $m): ?>
                <div class="accordion-item mb-3 border-0 shadow-sm rounded-4 overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#mesaj<?= $key ?>">
                            <span class="text-primary me-2">[<?= $m['ad_soyad'] ?>]</span> <?= htmlspecialchars($m['baslik']) ?>
                            <small class="text-muted ms-auto pe-3" style="font-size: 0.7rem;"><?= date('d.m.Y H:i', strtotime($m['tarih'])) ?></small>
                        </button>
                    </h2>
                    <div id="mesaj<?= $key ?>" class="accordion-collapse collapse" data-bs-parent="#mesajlarAccordion">
                        <div class="accordion-body bg-light">
                            <?= nl2br(htmlspecialchars($m['icerik'])) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; 
            endif; ?>
        </div>
    </div>
<?php endif; ?>

        <!-- ========================================== -->
        <!-- MODÜL 3: YOKLAMA YÖNETİMİ                  -->
        <!-- ========================================== -->
        <?php if($sayfa == 'yoklama'): ?>
            <div class="glass-card">
                <div class="row align-items-center mb-4">
                    <div class="col-md-6">
                        <h5 class="fw-bold mb-0">Haftalık Yoklama Çizelgesi</h5>
                        <p class="text-muted small mb-0">Lütfen derse giren öğrencileri işaretleyiniz.</p>
                    </div>
                </div>

                <form action="?sayfa=yoklama" method="POST">
                    <input type="hidden" name="islem_tipi" value="yoklama_kaydet">
                    
                    <div class="row mb-4 p-4 bg-light rounded-4 border">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Ders Seçimi</label>
                            <select name="yoklama_ders" class="form-select border-0 shadow-sm" required>
                                <option value="İnternet Programcılığı II">İnternet Programcılığı II (BİL-202)</option>
                                <option value="Veritabanı Yönetim Sistemleri II">Veritabanı Yönetim Sistemleri II (BİL-204)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Eğitim Haftası</label>
                            <select name="yoklama_hafta" class="form-select border-0 shadow-sm" required>
                                <?php for($i=1; $i<=14; $i++): ?>
                                    <option value="<?= $i ?>" <?= $i==date('W')-5 ? 'selected' : '' ?>><?= $i ?>. Hafta</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-success w-100 shadow-sm"><i class="fa-solid fa-floppy-disk"></i> Kaydet</button>
                        </div>
                    </div>

                    <div class="table-responsive border rounded-4">
                        <table class="table align-middle m-0">
                            <thead style="background: #f8fafc;">
                                <tr>
                                    <th>#</th>
                                    <th>ÖĞRENCİ KİMLİK NO</th>
                                    <th class="text-center">DURUM (VAR/YOK/İZİNLİ)</th>
                                    <th class="text-end">MEVCUT DEVAMSIZLIK</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Sınıf listesi çekiliyor
                                try {
                                    $ogr_sorgu = $db->query("SELECT id, tc_no FROM users WHERE rol = 'ogrenci' LIMIT 15");
                                    $ogrenciler = $ogr_sorgu->fetchAll(PDO::FETCH_ASSOC);
                                } catch (Exception $e) { $ogrenciler = []; }

                                if (empty($ogrenciler)) {
                                    // Dummy Data
                                    $ogrenciler = [
                                        ['id'=>1, 'tc_no'=>'251100101'], ['id'=>2, 'tc_no'=>'251100102'], ['id'=>3, 'tc_no'=>'251100103']
                                    ];
                                }

                                $sayac = 1;
                                foreach($ogrenciler as $ogr):
                                    // Rastgele devamsızlık saati simülasyonu
                                    $devamsizlik = rand(0, 12);
                                    $renk = $devamsizlik > 8 ? 'danger' : ($devamsizlik > 4 ? 'warning' : 'success');
                                ?>
                                <tr>
                                    <td class="text-muted fw-bold"><?= $sayac++ ?></td>
                                    <td><span class="id-badge fs-6"><?= htmlspecialchars($ogr['tc_no']) ?></span></td>
                                    <td class="text-center">
                                        <div class="btn-group shadow-sm" role="group">
                                            <input type="radio" class="btn-check" name="durum_<?= $ogr['id'] ?>" id="var_<?= $ogr['id'] ?>" value="VAR" autocomplete="off" checked>
                                            <label class="btn btn-outline-success fw-bold px-4" for="var_<?= $ogr['id'] ?>">VAR</label>

                                            <input type="radio" class="btn-check" name="durum_<?= $ogr['id'] ?>" id="yok_<?= $ogr['id'] ?>" value="YOK" autocomplete="off">
                                            <label class="btn btn-outline-danger fw-bold px-4" for="yok_<?= $ogr['id'] ?>">YOK</label>
                                            
                                            <input type="radio" class="btn-check" name="durum_<?= $ogr['id'] ?>" id="izin_<?= $ogr['id'] ?>" value="IZINLI" autocomplete="off">
                                            <label class="btn btn-outline-secondary fw-bold px-4" for="izin_<?= $ogr['id'] ?>">İZİNLİ</label>
                                        </div>
                                    </td>
                                    <td class="text-end fw-bold text-<?= $renk ?>">
                                        <?= $devamsizlik ?> Saat
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- YENİ MODÜL: DUYURULAR YÖNETİMİ             -->
        <!-- ========================================== -->
        <?php if($sayfa == 'duyurular'): ?>
            <div class="glass-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Yayınlanmış Duyurular</h5>
                </div>
                <div class="row">
                    <?php
                    try {
                        $duyurular_sorgu = $db->query("SELECT * FROM duyurular ORDER BY id DESC");
                        $duyurular = $duyurular_sorgu->fetchAll(PDO::FETCH_ASSOC);
                        
                        if(empty($duyurular)) {
                            echo '<div class="col-12"><div class="alert alert-light text-center">Henüz yayınlanmış bir duyuru bulunmuyor.</div></div>';
                        } else {
                            foreach($duyurular as $d): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="p-3 border rounded-4 bg-light shadow-sm">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-bullhorn me-2"></i><?= htmlspecialchars($d['baslik']) ?></h6>
                                            <span class="badge bg-secondary opacity-75"><?= date('d.m.Y H:i', strtotime($d['tarih'])) ?></span>
                                        </div>
                                        <p class="mb-0 text-muted small"><?= htmlspecialchars($d['icerik']) ?></p>
                                    </div>
                                </div>
                            <?php endforeach;
                        }
                    } catch (Exception $e) {}
                    ?>
                </div>
            </div>
        <?php endif; ?>

<?php if($sayfa == 'mesajlar'): ?>
    <div class="glass-card">
        <h5 class="fw-bold mb-4"><i class="fa-solid fa-envelope text-primary me-2"></i> Gelen Mesajlar</h5>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Gönderen Öğrenci</th>
                        <th>Konu / Mesaj</th>
                        <th class="text-center">Durum</th>
                        <th>Tarih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Akademisyenin ID'sini oturumdan alıyoruz
                    $akademisyen_id = $_SESSION['user_id']; 
                    
                    // Sütun ismini 'alici_id' olarak senin tablona göre güncelledim
                    $mesaj_sorgu = $db->prepare("SELECT m.*, u.ad_soyad FROM mesajlar m 
                                                JOIN users u ON m.gonderen_id = u.id 
                                                WHERE m.alici_id = ? 
                                                ORDER BY m.tarih DESC");
                    $mesaj_sorgu->execute([$akademisyen_id]);
                    $mesajlar = $mesaj_sorgu->fetchAll(PDO::FETCH_ASSOC);

                    if(empty($mesajlar)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">Henüz bir mesaj almadınız.</td>
                        </tr>
                    <?php else: 
                        foreach($mesajlar as $m): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($m['ad_soyad']) ?></strong></td>
                                <td>
                                    <div class="text-dark fw-semibold"><?= htmlspecialchars($m['baslik']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($m['icerik']) ?></small>
                                </td>
                                <td class="text-center">
                                    <?php if($m['okundu'] == 0): ?>
                                        <span class="badge bg-danger">Yeni</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Okundu</span>
                                    <?php endif; ?>
                                </td>
                                <td><small><?= date('d.m.Y H:i', strtotime($m['tarih'])) ?></small></td>
                            </tr>
                        <?php endforeach; 
                    endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
        
        <!-- ========================================== -->
        <!-- MODÜL 4: DANIŞMANLIK (Ders Kayıt Onayı)    -->
        <!-- ========================================== -->
        <?php if($sayfa == 'danismanlik'): ?>
            <div class="glass-card">
                <h5 class="fw-bold mb-4">Danışmanlık Onay Bekleyen İşlemler</h5>
                
                <div class="alert alert-info border-0 rounded-4 d-flex align-items-center mb-4">
                    <i class="fa-solid fa-circle-info fs-3 me-3"></i>
                    <div>
                        <strong>Bilgilendirme:</strong> Öğrencilerin dönem başı ders kayıt işlemleri listelenmektedir. Mezuniyet şartlarını ve AKTS sınırlarını kontrol ederek onaylayınız.
                    </div>
                </div>

                <div class="row">
                    <!-- Örnek Öğrenci Kartı 1 -->
                    <div class="col-md-6 mb-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="id-badge mb-2">KİMLİK NO: 251100101</span>
                                    <h6 class="fw-bold text-muted m-0">Bilgisayar Programcılığı / 2. Sınıf</h6>
                                </div>
                                <span class="badge bg-warning text-dark fs-6 rounded-pill px-3 py-2">Onay Bekliyor</span>
                            </div>
                            <div class="card-body">
                                <p class="small text-muted fw-bold mb-2">SEÇTİĞİ DERSLER (Toplam 30 AKTS)</p>
                                <ul class="list-group list-group-flush mb-3">
                                    <li class="list-group-item d-flex justify-content-between border-0 px-0 py-1"><span><i class="fa-solid fa-check text-success me-2"></i> İnternet Programcılığı II</span> <b>6 AKTS</b></li>
                                    <li class="list-group-item d-flex justify-content-between border-0 px-0 py-1"><span><i class="fa-solid fa-check text-success me-2"></i> Veritabanı Yönetimi II</span> <b>5 AKTS</b></li>
                                    <li class="list-group-item d-flex justify-content-between border-0 px-0 py-1"><span><i class="fa-solid fa-check text-success me-2"></i> Nesne Tabanlı Programlama</span> <b>4 AKTS</b></li>
                                    <li class="list-group-item d-flex justify-content-between border-0 px-0 py-1"><span><i class="fa-solid fa-check text-info me-2"></i> Mobil Uygulama (Seçmeli)</span> <b>5 AKTS</b></li>
                                </ul>
                                
                                <form action="?sayfa=danismanlik" method="POST" class="d-flex gap-2 mt-3">
                                    <input type="hidden" name="islem_tipi" value="ders_onay_islem">
                                    <input type="hidden" name="kayit_id" value="1">
                                    <button type="submit" name="aksiyon" value="ONAYLANDI" class="btn btn-success flex-grow-1"><i class="fa-solid fa-check"></i> Onayla</button>
                                    <button type="submit" name="aksiyon" value="REDDEDILDI" class="btn btn-outline-danger flex-grow-1"><i class="fa-solid fa-xmark"></i> Reddet</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Örnek Öğrenci Kartı 2 -->
                    <div class="col-md-6 mb-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-white border-bottom-0 pt-4 pb-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="id-badge mb-2">KİMLİK NO: 251100102</span>
                                    <h6 class="fw-bold text-muted m-0">Bilgisayar Programcılığı / 2. Sınıf</h6>
                                </div>
                                <span class="badge bg-warning text-dark fs-6 rounded-pill px-3 py-2">Onay Bekliyor</span>
                            </div>
                            <div class="card-body">
                                <p class="small text-muted fw-bold mb-2">SEÇTİĞİ DERSLER (Toplam 35 AKTS - Üstten Ders)</p>
                                <ul class="list-group list-group-flush mb-3">
                                    <li class="list-group-item d-flex justify-content-between border-0 px-0 py-1"><span><i class="fa-solid fa-check text-success me-2"></i> Ağ Temelleri</span> <b>5 AKTS</b></li>
                                    <li class="list-group-item d-flex justify-content-between border-0 px-0 py-1"><span><i class="fa-solid fa-check text-success me-2"></i> Sunucu İşletim Sistemleri</span> <b>4 AKTS</b></li>
                                    <li class="list-group-item d-flex justify-content-between border-0 px-0 py-1 text-danger"><span><i class="fa-solid fa-arrow-up text-danger me-2"></i> Yapay Zekaya Giriş (Üstten)</span> <b>5 AKTS</b></li>
                                </ul>
                                
                                <form action="?sayfa=danismanlik" method="POST" class="d-flex gap-2 mt-3">
                                    <input type="hidden" name="islem_tipi" value="ders_onay_islem">
                                    <input type="hidden" name="kayit_id" value="2">
                                    <button type="submit" name="aksiyon" value="ONAYLANDI" class="btn btn-success flex-grow-1"><i class="fa-solid fa-check"></i> Onayla</button>
                                    <button type="submit" name="aksiyon" value="REDDEDILDI" class="btn btn-outline-danger flex-grow-1"><i class="fa-solid fa-xmark"></i> Reddet</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- MODÜL 5: ÖDEV & PROJE YÖNETİMİ             -->
        <!-- ========================================== -->
        <?php if($sayfa == 'odevler'): ?>
            <div class="glass-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Verilen Ödev ve Projeler</h5>
                    <button class="btn btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#odevEkleModal">
                        <i class="fa-solid fa-plus"></i> Yeni Ödev Oluştur
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Ders Adı</th>
                                <th>Ödev Başlığı</th>
                                <th>Son Teslim Tarihi</th>
                                <th>Kalan Süre</th>
                                <th>Teslim Eden</th>
                                <th class="text-end">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            try {
                                $odevler = $db->query("SELECT * FROM odevler ORDER BY son_teslim ASC")->fetchAll(PDO::FETCH_ASSOC);
                            } catch (Exception $e) { $odevler = []; }

                            if(empty($odevler)) {
                                $odevler = [
                                    ['ders_adi'=>'İnternet Programcılığı II', 'baslik'=>'PHP OBS Sistemi Kodlaması', 'son_teslim'=>date('Y-m-d', strtotime('+5 days'))],
                                    ['ders_adi'=>'Veritabanı Yönetimi II', 'baslik'=>'MySQL Karmaşık Sorgular (JOIN)', 'son_teslim'=>date('Y-m-d', strtotime('+2 days'))]
                                ];
                            }

                            foreach($odevler as $odev):
                                $bugun = new DateTime();
                                $teslim = new DateTime($odev['son_teslim']);
                                $fark = $bugun->diff($teslim);
                                $kalan_gun = $fark->format('%r%a');
                                
                                $badge_renk = $kalan_gun < 0 ? 'danger' : ($kalan_gun <= 3 ? 'warning' : 'success');
                                $durum_metni = $kalan_gun < 0 ? 'Süresi Doldu' : $kalan_gun . ' Gün Kaldı';
                            ?>
                            <tr>
                                <td class="fw-bold text-primary-dark"><?= htmlspecialchars($odev['ders_adi']) ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($odev['baslik']) ?></td>
                                <td><i class="fa-regular fa-calendar text-muted me-2"></i><?= date('d.m.Y', strtotime($odev['son_teslim'])) ?></td>
                                <td><span class="badge-custom bg-<?= $badge_renk ?>-soft text-<?= $badge_renk ?>"><?= $durum_metni ?></span></td>
                                <td>
                                    <div class="progress" style="height: 10px; width: 100px;">
                                      <div class="progress-bar bg-success" role="progressbar" style="width: <?= rand(20, 90) ?>%;"></div>
                                    </div>
                                    <small class="text-muted mt-1 d-block"><?= rand(5, 30) ?>/45 Öğrenci</small>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-light-custom"><i class="fa-solid fa-eye"></i> İncele</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Ödev Ekle Modal -->
            <div class="modal fade" id="odevEkleModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">Yeni Ödev/Proje Oluştur</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form action="?sayfa=odevler" method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="islem_tipi" value="odev_ekle">
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">İlgili Ders</label>
                                        <select name="ders_adi" class="form-select" required>
                                            <option value="İnternet Programcılığı II">İnternet Programcılığı II</option>
                                            <option value="Veritabanı Yönetim Sistemleri II">Veritabanı Yönetim Sistemleri II</option>
                                            <option value="Nesne Tabanlı Programlama">Nesne Tabanlı Programlama</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Son Teslim Tarihi</label>
                                        <input type="date" name="son_teslim" class="form-control" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Ödev Başlığı</label>
                                    <input type="text" name="baslik" class="form-control" placeholder="Örn: Final Projesi Dokümantasyonu" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Detaylı Açıklama (İsterler)</label>
                                    <textarea name="aciklama" class="form-control" rows="5" placeholder="Öğrencilerin yapması gerekenleri detaylıca açıklayınız..." required></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light-custom" data-bs-dismiss="modal">İptal</button>
                                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Ödevi Yayınla</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- MODÜL 6: SINAV TAKVİMİ                     -->
        <!-- ========================================== -->
        <?php if($sayfa == 'sinavlar'): ?>
            <div class="glass-card">
                <h5 class="fw-bold mb-4">Gözetmenlik ve Sınav Görevlerim</h5>
                <div class="alert alert-warning border-0 rounded-4 shadow-sm">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> Lütfen sınav saatinden 15 dakika önce ilgili salonda hazır bulununuz.
                </div>

                <div class="table-responsive mt-4">
                    <table class="table table-bordered border-light align-middle text-center">
                        <thead class="bg-light">
                            <tr>
                                <th>Tarih</th>
                                <th>Saat</th>
                                <th>Ders Adı</th>
                                <th>Sınav Salonu</th>
                                <th>Gözetmen Türü</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold">12 Haziran 2026</td>
                                <td class="text-primary fw-bold">10:30 - 11:30</td>
                                <td>İnternet Programcılığı II</td>
                                <td><i class="fa-solid fa-door-open text-muted me-1"></i> Lab-3</td>
                                <td><span class="badge bg-primary">Sorumlu Öğretim Elemanı</span></td>
                            </tr>
                            <tr>
                                <td class="fw-bold">14 Haziran 2026</td>
                                <td class="text-primary fw-bold">13:00 - 14:00</td>
                                <td>Matematik II</td>
                                <td><i class="fa-solid fa-door-open text-muted me-1"></i> Amfi-1</td>
                                <td><span class="badge bg-secondary">Gözetmen</span></td>
                            </tr>
                            <tr>
                                <td class="fw-bold">15 Haziran 2026</td>
                                <td class="text-primary fw-bold">15:00 - 16:00</td>
                                <td>Nesne Tabanlı Programlama</td>
                                <td><i class="fa-solid fa-door-open text-muted me-1"></i> Lab-1</td>
                                <td><span class="badge bg-primary">Sorumlu Öğretim Elemanı</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- MODÜL 7: AYARLAR VE PROFİL                 -->
        <!-- ========================================== -->
        <?php if($sayfa == 'profil'): ?>
            <div class="row">
                <div class="col-lg-4">
                    <div class="glass-card text-center">
                        <div class="user-avatar mx-auto mb-3" style="width: 100px; height: 100px; font-size: 2.5rem; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white;">
                            <?= mb_substr($akademisyen_ad, 0, 1, 'UTF-8') ?>
                        </div>
                        <h4 class="fw-bold mb-1"><?= htmlspecialchars($akademisyen_ad) ?></h4>
                        <p class="text-muted mb-3">Bilgisayar Programcılığı / Öğr. Gör.</p>
                        <span class="badge-custom bg-success-soft d-inline-block mb-4">Sistem Durumu: Çevrimiçi</span>
                        
                        <hr class="border-light mb-4">
                        <div class="text-start">
                            <p class="text-muted small fw-bold mb-1">Kurumsal E-Posta</p>
                            <p class="fw-bold text-dark"><i class="fa-solid fa-envelope me-2 text-primary"></i>akademik@isubu.edu.tr</p>
                            
                            <p class="text-muted small fw-bold mb-1 mt-3">Sicil No</p>
                            <p class="fw-bold text-dark"><i class="fa-solid fa-id-card me-2 text-primary"></i>ISB-84729</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="glass-card">
                        <h5 class="fw-bold mb-4">Şifre ve Güvenlik Ayarları</h5>
                        <form action="#" method="POST" onsubmit="event.preventDefault(); Swal.fire('Başarılı','Şifreniz güncellendi.','success');">
                            <div class="mb-3">
                                <label class="form-label">Mevcut Şifreniz</label>
                                <input type="password" class="form-control" required>
                            </div>
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Yeni Şifre</label>
                                    <input type="password" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Yeni Şifre (Tekrar)</label>
                                    <input type="password" class="form-control" required>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-shield-halved"></i> Güvenlik Bilgilerimi Güncelle</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Footer -->
        <footer class="mt-5 pt-4 border-top text-center text-muted" style="font-size: 0.85rem;">
            &copy; 2026 ISUBÜ - Isparta Uygulamalı Bilimler Üniversitesi | Bilgi İşlem Daire Başkanlığı.<br>
            Tüm hakları saklıdır. Gelişmiş OBS Akademisyen Portalı v3.1
            <div id="cevap_formu_alani" class="mt-4 card p-4 border-0 shadow-sm rounded-4" style="display:none;">
    <h5 class="fw-bold mb-3">Öğrenciye Yanıt Yaz</h5>
    <form action="mesaj_kaydet.php" method="POST">
        <div class="mb-3">
            <label class="form-label small text-muted">Öğrenci No</label>
            <input type="text" name="alici_id" id="ogr_no_input" class="form-control" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label small text-muted">Konu</label>
            <input type="text" name="konu" id="konu_input" class="form-control">
        </div>
        <div class="mb-3">
            <label class="form-label small text-muted">Mesajınız</label>
            <textarea name="mesaj" class="form-control" rows="3" placeholder="Yanıtınızı buraya yazın..."></textarea>
        </div>
     
    </form>
</div>
        </footer>
<!-- ========================================== -->
        <!-- YENİ MODÜL: DUYURULAR LİSTESİ              -->
        <!-- ========================================== -->
        <?php if($sayfa == 'duyurular'): ?>
            <div class="glass-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0"><i class="fa-solid fa-bullhorn text-primary me-2"></i> Yayınlanmış Duyurular</h5>
                    
                    </button>
                </div>
                <div class="row">
                    <?php
                    try {
                        $duyurular_sorgu = $db->query("SELECT * FROM duyurular ORDER BY id DESC");
                        $duyurular = $duyurular_sorgu->fetchAll(PDO::FETCH_ASSOC);
                        
                        if(empty($duyurular)) {
                            echo '<div class="col-12 text-center py-5"><p class="text-muted">Henüz hiç duyuru yayınlamadınız.</p></div>';
                        } else {
                            foreach($duyurular as $d): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="p-3 border rounded-4 bg-white shadow-sm h-100">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="fw-bold text-dark mb-0"><?= htmlspecialchars($d['baslik']) ?></h6>
                                            <small class="text-muted"><?= date('d.m.Y', strtotime($d['tarih'])) ?></small>
                                        </div>
                                        <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($d['icerik'])) ?></p>
                                    </div>
                                </div>
                            <?php endforeach;
                        }
                    } catch (Exception $e) {}
                    ?>
                </div>
            </div>
        <?php endif; ?>

<?php if($sayfa == 'mesajlar'): ?>
    <div class="glass-card p-4">
        <h5 class="fw-bold mb-4"><i class="fa-solid fa-envelope text-primary me-2"></i> Mesaj Kutusu</h5>
        
        <div class="table-responsive bg-white p-2 rounded-4 shadow-sm">
            <table class="table align-middle">
                <thead>
                    <tr class="text-muted small">
                        <th>ÖĞRENCİ</th>
                        <th>KONU / MESAJ</th>
                        <th class="text-end">İŞLEM</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Hatalı $ogrenci_id yerine doğru session ID'sini kullanıyoruz
                    $mesaj_sorgu = $db->prepare("SELECT m.*, u.ad_soyad, u.id as gonderen_id FROM mesajlar m 
                                               JOIN users u ON m.gonderen_id = u.id 
                                               WHERE m.alici_id = ? 
                                               ORDER BY m.tarih DESC");
                    $mesaj_sorgu->execute([$_SESSION['user_id']]);
                    $mesajlar = $mesaj_sorgu->fetchAll(PDO::FETCH_ASSOC);

                    if(empty($mesajlar)): ?>
                        <tr><td colspan="3" class="text-center py-4 text-muted">Henüz bir mesajınız bulunmuyor.</td></tr>
                    <?php else: 
                        foreach($mesajlar as $m): ?>
                        <tr>
                            <td class="fw-bold"><?= htmlspecialchars($m['ad_soyad']) ?></td>
                            <td>
                                <div class="fw-bold small"><?= htmlspecialchars($m['baslik']) ?></div>
                                <div class="text-muted small"><?= mb_strimwidth($m['icerik'], 0, 60, "...") ?></div>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" 
                                        onclick="cevapla('<?= $m['gonderen_id'] ?>', '<?= addslashes($m['baslik']) ?>')">
                                    <i class="fa-solid fa-reply"></i> Yanıtla
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; 
                    endif; ?>
                </tbody>
            </table>
        </div>

        <div id="cevap_formu_alani" style="display:none;" class="mt-4 p-4 rounded-4 shadow-sm bg-dark border border-secondary text-white">
            <h6 class="text-primary fw-bold mb-3"><i class="fa-solid fa-reply me-2"></i>Yanıt Yazılıyor...</h6>
            <form action="mesaj_kaydet.php" method="POST">
                <input type="hidden" name="alici_id" id="ogr_no_input">
                <div class="mb-2">
                    <label class="small opacity-50">Yanıtlanan Konu</label>
                    <input type="text" name="konu" id="konu_input" class="form-control bg-transparent text-white border-secondary" readonly>
                </div>
                <div class="mb-3">
                    <textarea name="mesaj" class="form-control bg-transparent text-white border-secondary" rows="3" placeholder="Mesajınızı buraya yazın..." required></textarea>
                </div>
              <div class="text-end mt-3">
    <button type="submit" class="btn btn-success btn-lg px-5 rounded-pill shadow-sm">
        <i class="fa-solid fa-paper-plane me-2"></i>Yanıtı Gönder
    </button>
    <button type="button" class="btn btn-light btn-lg px-4 rounded-pill ms-2" onclick="document.getElementById('cevap_formu_alani').style.display='none'">
        Vazgeç
    </button>
</div>
        </div>
    </div>
<?php endif; ?>

    </main>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Genel UI İyileştirme Scriptleri -->
    <script>
        function cevapla(ogrNo, konu) {
    // Konsola test mesajı gönderelim (F12'de görünür)
    console.log("Cevapla fonksiyonu tetiklendi: " + ogrNo);
    
    var formAlani = document.getElementById('cevap_formu_alani');
    if(formAlani) {
        formAlani.style.display = 'block';
        document.getElementById('ogr_no_input').value = ogrNo;
        document.getElementById('konu_input').value = '" div"ıt: ' + konu;
        formAlani.scrollIntoView({ behavior: 'smooth' });
    } else {
        alert("Hata: 'cevap_formu_alani' ID'li form bulunamadı!");
    }
}
        document.addEventListener('DOMContentLoaded', function() {
            // Tooltipleri aktifleştir
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });
            
            // Eğer sidebar açıkken dışarı tıklanırsa kapat (Mobil için)
            document.addEventListener('click', function(event) {
                var sidebar = document.getElementById('sidebar');
                var isClickInside = sidebar.contains(event.target) || event.target.closest('.mobile-toggle');
                if (!isClickInside && window.innerWidth < 992) {
                    sidebar.classList.remove('active');
                }
            });
        });
    </script>
    <div class="modal fade" id="notDuzenleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 15px;">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Notu Düzenle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="?sayfa=notlar" method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="islem_tipi" value="not_kaydet">
                    <input type="hidden" name="ogrenci_id" id="edit_ogrenci_id">
                    <input type="hidden" name="ders_adi" id="edit_ders_adi">
                    
                    <div class="mb-3">
                        <label class="form-label text-muted small">Öğrenci & Ders</label>
                        <div id="edit_info_text" class="p-2 bg-light border rounded fw-bold text-primary"></div>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label">Vize Notu</label>
                            <input type="number" name="vize" id="edit_vize" class="form-control" min="0" max="100" required>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label">Final Notu</label>
                            <input type="number" name="final" id="edit_final" class="form-control" min="0" max="100" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary px-4">Güncelle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
// jQuery'nin yüklendiğinden emin olmak için 'jQuery' ismini tam kullanıyoruz
jQuery(document).ready(function($) {
    console.log("Sistem hazır, kalem butonları dinleniyor...");

    $(document).on('click', '.edit-not-btn', function(e) {
        e.preventDefault();
        
        // ESKİ: var id = $(this).attr('data-id');
// YENİ:
        var id = $(this).attr('data-ogr-id');
        var vize = $(this).attr('data-vize');
        var final = $(this).attr('data-final');
        var ders = $(this).attr('data-ders');
        var tc = $(this).attr('data-tc');

        $('#edit_ogrenci_id').val(id);
        $('#edit_ders_adi').val(ders);
        $('#edit_vize').val(vize);
        $('#edit_final').val(final);
        $('#edit_info_text').text(tc + " - " + ders);
        
        $('#notDuzenleModal').modal('show');
    });
});
function yanitla(aliciId, konu) {
    // Bu fonksiyon öğretmeni mesaj gönderme formuna odaklayabilir 
    // veya otomatik olarak alıcıyı ve konuyu doldurabilir.
    document.querySelector('[name="alici_id"]').value = aliciId;
    document.querySelector('[name="konu"]').value = "Ynt: " + konu;
    document.querySelector('[name="mesaj"]').focus();
}
</script>
</body>
</html> 