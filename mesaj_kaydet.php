<?php
/**
 * ISUBÜ OBS - Mesaj Kayıt ve Yönlendirme Motoru
 */
require 'db.php'; 

// Güvenlik: Giriş yapmamışsa sisteme erişimi engelle
if (!isset($_SESSION['user_id'])) {
    die("Yetkisiz erişim! Lütfen önce giriş yapın.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $gonderen_id = $_SESSION['user_id'];
    $alici_id = $_POST['alici_id'];
    
    // Formdan gelen verileri temizleyerek al
    $baslik = htmlspecialchars(trim($_POST['konu']));
    $icerik = htmlspecialchars(trim($_POST['mesaj']));

    try {
        // Mesajı veritabanına ekle (tarih otomatik eklenebilir veya NOW() kullanılabilir)
        $sorgu = $db->prepare("INSERT INTO mesajlar (gonderen_id, alici_id, baslik, icerik, okundu) VALUES (?, ?, ?, ?, 0)");
        $ekle = $sorgu->execute([$gonderen_id, $alici_id, $baslik, $icerik]);

        if ($ekle) {
            // BAŞARI DURUMU: Gönderen hocaysa ogretmen.php'ye, öğrenciyse ogrenci.php'ye yönlendir
            if (isset($_SESSION['rol']) && $_SESSION['rol'] == 'ogretmen') {
                header("Location: ogretmen.php?sayfa=mesajlar&durum=ok");
            } else {
                // Öğrenci panelinde mesaj gönderilen sayfa genellikle 'mesaj_gonder' olarak tanımlı
                header("Location: ogrenci.php?sayfa=mesaj_gonder&durum=ok");
            }
            exit();
        } else {
            // HATA DURUMU
            if (isset($_SESSION['rol']) && $_SESSION['rol'] == 'ogretmen') {
                header("Location: ogretmen.php?sayfa=mesajlar&durum=hata");
            } else {
                header("Location: ogrenci.php?sayfa=mesaj_gonder&durum=hata");
            }
            exit();
        }
    } catch (PDOException $e) {
        die("Kritik Veritabanı Hatası: " . $e->getMessage());
    }
} else {
    // Doğrudan bu dosyaya erişilmeye çalışılırsa ana sayfaya at
    header("Location: index.php");
    exit();
}
?><?php
/**
 * ISUBÜ OBS - Mesaj Kayıt ve Yönlendirme Motoru
 */
require 'db.php'; 

// Güvenlik: Giriş yapmamışsa sisteme erişimi engelle
if (!isset($_SESSION['user_id'])) {
    die("Yetkisiz erişim! Lütfen önce giriş yapın.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $gonderen_id = $_SESSION['user_id'];
    $alici_id = $_POST['alici_id'];
    
    // Formdan gelen verileri temizleyerek al
    $baslik = htmlspecialchars(trim($_POST['konu']));
    $icerik = htmlspecialchars(trim($_POST['mesaj']));

    try {
        // Mesajı veritabanına ekle (tarih otomatik eklenebilir veya NOW() kullanılabilir)
        $sorgu = $db->prepare("INSERT INTO mesajlar (gonderen_id, alici_id, baslik, icerik, okundu) VALUES (?, ?, ?, ?, 0)");
        $ekle = $sorgu->execute([$gonderen_id, $alici_id, $baslik, $icerik]);

        if ($ekle) {
            // BAŞARI DURUMU: Gönderen hocaysa ogretmen.php'ye, öğrenciyse ogrenci.php'ye yönlendir
            if (isset($_SESSION['rol']) && $_SESSION['rol'] == 'ogretmen') {
                header("Location: ogretmen.php?sayfa=mesajlar&durum=ok");
            } else {
                // Öğrenci panelinde mesaj gönderilen sayfa genellikle 'mesaj_gonder' olarak tanımlı
                header("Location: ogrenci.php?sayfa=mesaj_gonder&durum=ok");
            }
            exit();
        } else {
            // HATA DURUMU
            if (isset($_SESSION['rol']) && $_SESSION['rol'] == 'ogretmen') {
                header("Location: ogretmen.php?sayfa=mesajlar&durum=hata");
            } else {
                header("Location: ogrenci.php?sayfa=mesaj_gonder&durum=hata");
            }
            exit();
        }
    } catch (PDOException $e) {
        die("Kritik Veritabanı Hatası: " . $e->getMessage());
    }
} else {
    // Doğrudan bu dosyaya erişilmeye çalışılırsa ana sayfaya at
    header("Location: index.php");
    exit();
}
?><?php
/**
 * ISUBÜ OBS - Mesaj Kayıt ve Yönlendirme Motoru
 */
require 'db.php'; 

// Güvenlik: Giriş yapmamışsa sisteme erişimi engelle
if (!isset($_SESSION['user_id'])) {
    die("Yetkisiz erişim! Lütfen önce giriş yapın.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $gonderen_id = $_SESSION['user_id'];
    $alici_id = $_POST['alici_id'];
    
    // Formdan gelen verileri temizleyerek al
    $baslik = htmlspecialchars(trim($_POST['konu']));
    $icerik = htmlspecialchars(trim($_POST['mesaj']));

    try {
        // Mesajı veritabanına ekle (tarih otomatik eklenebilir veya NOW() kullanılabilir)
        $sorgu = $db->prepare("INSERT INTO mesajlar (gonderen_id, alici_id, baslik, icerik, okundu) VALUES (?, ?, ?, ?, 0)");
        $ekle = $sorgu->execute([$gonderen_id, $alici_id, $baslik, $icerik]);

        if ($ekle) {
            // BAŞARI DURUMU: Gönderen hocaysa ogretmen.php'ye, öğrenciyse ogrenci.php'ye yönlendir
            if (isset($_SESSION['rol']) && $_SESSION['rol'] == 'ogretmen') {
                header("Location: ogretmen.php?sayfa=mesajlar&durum=ok");
            } else {
                // Öğrenci panelinde mesaj gönderilen sayfa genellikle 'mesaj_gonder' olarak tanımlı
                header("Location: ogrenci.php?sayfa=mesaj_gonder&durum=ok");
            }
            exit();
        } else {
            // HATA DURUMU
            if (isset($_SESSION['rol']) && $_SESSION['rol'] == 'ogretmen') {
                header("Location: ogretmen.php?sayfa=mesajlar&durum=hata");
            } else {
                header("Location: ogrenci.php?sayfa=mesaj_gonder&durum=hata");
            }
            exit();
        }
    } catch (PDOException $e) {
        die("Kritik Veritabanı Hatası: " . $e->getMessage());
    }
} else {
    // Doğrudan bu dosyaya erişilmeye çalışılırsa ana sayfaya at
    header("Location: index.php");
    exit();
}
?>