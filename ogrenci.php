<?php
/**
 * ISUBÜ OKUL BİLGİ SİSTEMİ - ÖĞRENCİ PORTALI
 * Bu dosya öğrenci notları, transkript, ders seçimi ve takvim işlemlerini yönetir.
 */
require 'db.php';

// Güvenlik ve Session Kontrolü
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'ogrenci') {
    header("Location: login.php");
    die("Yetkisiz erişim!");
}

$ogrenci_id = $_SESSION['user_id'];
$ad_soyad = $_SESSION['ad_soyad'];
$okul_no = "251100" . str_pad($ogrenci_id, 3, "0", STR_PAD_LEFT); // Öğrenci ID / Okul No mantığı

// Veritabanından Öğrenci Notlarını ve Ders Bilgilerini Çekme
try {
    $sorgu = $db->prepare("SELECT * FROM notlar WHERE ogrenci_id = ? ORDER BY id DESC");
    $sorgu->execute([$ogrenci_id]);
    $dersler = $sorgu->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Veritabanı hatası: " . $e->getMessage());
}

// Aktif Sayfayı Belirleme
$sayfa = isset($_GET['sayfa']) ? $_GET['sayfa'] : 'anasayfa';

// --- HESAPLAMA MANTIKLARI (TRANSKRİPT İÇİN) ---
$toplam_vize = 0;
$toplam_final = 0;
$toplam_ders = count($dersler);
$gecilen_ders_sayisi = 0;
$kalan_ders_sayisi = 0;
$toplam_puan = 0;

foreach ($dersler as $ders) {
    $ortalama = ($ders['vize'] * 0.4) + ($ders['final'] * 0.6);
    $toplam_puan += $ortalama;
    if ($ortalama >= 60) {
        $gecilen_ders_sayisi++;
    } else {
        $kalan_ders_sayisi++;
    }
}

$genel_ortalama = $toplam_ders > 0 ? ($toplam_puan / $toplam_ders) : 0;
$agno = ($genel_ortalama / 100) * 4; // 4'lük sistem çevrimi
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ISUBÜ | Öğrenci Otomasyonu</title>
    
    <!-- Google Fonts & Bootstrap -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- PDF Export İçin Kütüphane -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <style>
    :root {
    --primary-blue: #6d28d9;    /* Koyu Mor */
    --secondary-blue: #4c1d95;  /* Daha Koyu Mor (Gradyan için) */
    --accent-blue: #8b5cf6;     /* Canlı Mor */
    --bg-gray: #f3f6f9;
    --text-dark: #2b3445;
}
        body { background-color: var(--bg-gray); font-family: 'Poppins', sans-serif; color: var(--text-dark); overflow-x: hidden; }

        /* SIDEBAR TASARIMI */
        .sidebar { height: 100vh; background: linear-gradient(180deg, var(--primary-blue) 0%, var(--secondary-blue) 100%); color: white; position: fixed; width: 280px; z-index: 1000; box-shadow: 4px 0 24px rgba(0,0,0,0.1); }
        .sidebar-brand { padding: 40px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand i { font-size: 3rem; margin-bottom: 15px; color: #fff; }
        .sidebar-menu { padding: 30px 15px; }
        .sidebar a { color: #bfdbfe; text-decoration: none; padding: 15px 20px; display: block; transition: all 0.3s ease; border-radius: 12px; margin-bottom: 5px; font-weight: 500; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255, 255, 255, 0.15); color: #ffffff; transform: translateX(5px); }
        
        /* ANA İÇERİK */
        .main-content { margin-left: 280px; padding: 40px; min-height: 100vh; }
        
        /* KARTLAR VE TABLOLAR */
        .card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); background: #fff; margin-bottom: 25px; }
        .stat-card { padding: 25px; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .icon-circle { width: 50px; height: 50px; border-radius: 15px; display: flex; align-items: center; justify-content: center; margin-bottom: 15px; }
        
        .table-custom { width: 100%; border-collapse: separate; border-spacing: 0 10px; }
        .table-custom th { border: none; color: #6b7280; font-weight: 600; text-transform: uppercase; font-size: 0.8rem; padding: 15px 25px; }
        .table-custom tbody tr { background: #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.02); border-radius: 15px; transition: 0.2s; }
        .table-custom tbody tr:hover { transform: scale(1.01); box-shadow: 0 8px 20px rgba(0,0,0,0.06); }
        .table-custom td { padding: 20px 25px; border: none; vertical-align: middle; }
        .table-custom td:first-child { border-radius: 15px 0 0 15px; }
        .table-custom td:last-child { border-radius: 0 15px 15px 0; }

        /* HAFTALIK DERS PROGRAMI TABLOSU ÖZEL STİLİ */
        .schedule-table th { background-color: var(--primary-blue); color: white; text-align: center; border: 1px solid #dee2e6; }
        .schedule-table td { border: 1px solid #dee2e6; text-align: center; height: 80px; vertical-align: middle; }
        .course-block { background-color: #eff6ff; color: #1e3a8a; border-left: 4px solid #3b82f6; padding: 8px; border-radius: 4px; font-size: 0.85rem; font-weight: 600; }
        .course-block.lab { background-color: #fdf4ff; border-left-color: #d946ef; color: #86198f; }

        /* DURUM RENKLERİ */
        .status-pass { color: #10b981; font-weight: 700; }
        .status-fail { color: #ef4444; font-weight: 700; }
        .badge-custom { padding: 8px 15px; border-radius: 10px; font-size: 0.75rem; font-weight: 600; }

        .sidebar {
        height: 100vh;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
    }

    /* Kaydırma çubuğunu şık ve ince yapalım */
    .sidebar::-webkit-scrollbar {
        width: 4px;
    }
    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 10px;
    }
        
        /* RESPONSIVE */
        @media (max-width: 992px) {
            .sidebar { width: 80px; }
            .sidebar span, .sidebar h5, .sidebar p { display: none; }
            .main-content { margin-left: 80px; }
        }
    </style>
</head>
<body>

    <!-- SİDEBAR NAVİGASYON -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="fa-solid fa-university"></i>
            <h5 class="fw-bold mb-0">ISUBÜ Portal</h5>
            <p class="small text-white-50">Öğrenci Bilgi Sistemi</p>
        </div>
        
        <div class="sidebar-menu">
            <p class="text-white-50 small fw-bold px-3 mb-2" style="font-size: 0.7rem; letter-spacing: 1px;">ÖĞRENCİ</p>
            <a href="?sayfa=anasayfa" class="<?= $sayfa == 'anasayfa' ? 'active' : '' ?>">
                <i class="fa-solid fa-house me-3"></i><span>Panelim</span>
            </a>
            <a href="?sayfa=transkript" class="<?= $sayfa == 'transkript' ? 'active' : '' ?>">
                <i class="fa-solid fa-file-invoice me-3"></i><span>Transkript</span>
            </a>
            
            <p class="text-white-50 small fw-bold px-3 mt-4 mb-2" style="font-size: 0.7rem; letter-spacing: 1px;">EĞİTİM & PLANLAMA</p>
            <a href="?sayfa=ders_secimi" class="<?= $sayfa == 'ders_secimi' ? 'active' : '' ?>">
                <i class="fa-solid fa-list-check me-3"></i><span>Ders Seçimi</span>
            </a>
            <!-- YENİ EKLENEN DERS PROGRAMI -->
            <a href="?sayfa=ders_programi" class="<?= $sayfa == 'ders_programi' ? 'active' : '' ?>">
                <i class="fa-solid fa-table-cells me-3"></i><span>Ders Programı</span>
            </a>
            <a href="?sayfa=sinav_takvimi" class="<?= $sayfa == 'sinav_takvimi' ? 'active' : '' ?>">
                <i class="fa-solid fa-clock me-3"></i><span>Sınav Takvimi</span>
            </a>
            <a href="?sayfa=akademik_takvim" class="<?= $sayfa == 'akademik_takvim' ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-days me-3"></i><span>Akademik Takvim</span>
            </a>
            <a href="?sayfa=mesaj_gonder" class="<?= $sayfa == 'mesaj_gonder' ? 'active' : '' ?>">
                 <i class="fa-solid fa-paper-plane me-3"></i><span>Mesaj Gönder</span>
             </a>
             <a href="?sayfa=mesajlar" class="nav-link <?= $sayfa == 'mesajlar' ? 'active' : '' ?>">
                 <i class="fa-solid fa-envelope-open-text me-3"></i><span>Mesajlarım</span>
             </a>
             <a href="?sayfa=duyurular" class="<?= $sayfa == 'duyurular' ? 'active' : '' ?>">
                 <i class="fa-solid fa-bullhorn me-3"></i><span>Duyurular</span>
             </a>
             <a href="?sayfa=staj_basvuru" class="<?= $sayfa == 'staj_basvuru' ? 'active' : '' ?>">
                <i class="fa-solid fa-briefcase me-3"></i><span>Staj Başvurusu</span>
              </a>
             <a href="?sayfa=yemekhane" class="<?php echo $sayfa == 'yemekhane' ? 'active' : ''; ?>">
                 <i class="fa-solid fa-utensils me-3"></i><span>Yemekhane Menüsü</span>
             </a>
            <a href="?sayfa=kantin" class="<?php echo $sayfa == 'kantin' ? 'active' : ''; ?>">
                 <i class="fa-solid fa-store me-3"></i><span>Kantin Fiyatları</span>
                 </a>
                 <a href="?sayfa=kutuphane" class="<?php echo $sayfa == 'kutuphane' ? 'active' : ''; ?>">
                 <i class="fa-solid fa-book me-3"></i><span>Kütüphane</span>
                 </a>
             <a href="?sayfa=medya" class="<?php echo $sayfa == 'medya' ? 'active' : ''; ?>">
                <i class="fa-solid fa-play-circle me-3"></i><span>ISUBÜ Medya</span>
            </a>
<!-- GÜVENLİ ÇIKIŞ SIDEBAR İÇİNDE -->
<div class="mt-4 border-top pt-3">
    <a href="cikis.php" class="text-danger fw-bold d-flex align-items-center ps-3 py-2 logout-link" style="text-decoration: none;" onclick="return confirm('Çıkış yapmak istediğinize emin misiniz?')">
        <i class="fa-solid fa-right-from-bracket me-3"></i>
        <span>Güvenli Çıkış</span>
    </a>
</div>

    </div> <!-- sidebar-menu kapanış -->
</div> <!-- sidebar kapanış -->
<div class="main-content"> <!-- Ana içerik burada tekrar rayına oturuyor -->

        <!-- ÜST BİLGİ ÇUBUĞU -->
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="fw-bold mb-1">Merhaba, <?= htmlspecialchars(explode(' ', $ad_soyad)[0]) ?>! 👋</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="#">ISUBÜ</a></li>
                        <li class="breadcrumb-item active"><?= ucfirst(str_replace('_', ' ', $sayfa)) ?></li>
                    </ol>
                </nav>
            </div>
            <div class="d-flex align-items-center bg-white p-2 rounded-4 shadow-sm border">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($ad_soyad) ?>&background=1e3a8a&color=fff" class="rounded-circle me-3" width="45">
                <div class="me-3">
                    <span class="d-block fw-bold small"><?= $ad_soyad ?></span>
                    <span class="text-muted small">No: <?= $okul_no ?></span>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MEVCUT ANASAYFA MODÜLÜ (DOKUNULMADI) -->
        <!-- ========================================== -->
        <?php if($sayfa == 'anasayfa'): ?>
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stat-card">
                        <div class="icon-circle bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-chart-line"></i></div>
                        <h6 class="text-muted small fw-bold">GENEL AGNO</h6>
                        <h3 class="fw-bold mb-0"><?= number_format($agno, 2) ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card">
                        <div class="icon-circle bg-success bg-opacity-10 text-success"><i class="fa-solid fa-check-double"></i></div>
                        <h6 class="text-muted small fw-bold">GEÇİLEN DERS</h6>
                        <h3 class="fw-bold mb-0"><?= $gecilen_ders_sayisi ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card">
                        <div class="icon-circle bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-xmark"></i></div>
                        <h6 class="text-muted small fw-bold">KALAN DERS</h6>
                        <h3 class="fw-bold mb-0"><?= $kalan_ders_sayisi ?></h3>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stat-card">
                        <div class="icon-circle bg-info bg-opacity-10 text-info"><i class="fa-solid fa-book"></i></div>
                        <h6 class="text-muted small fw-bold">TOPLAM DERS</h6>
                        <h3 class="fw-bold mb-0"><?= $toplam_ders ?></h3>
                    </div>
                </div>
            </div>

            <div class="card p-4">
                <h5 class="fw-bold mb-4">Dönem Not Bilgileri</h5>
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>Ders Kodu & Adı</th>
                                <th>Vize (%40)</th>
                                <th>Final (%60)</th>
                                <th>Ortalama</th>
                                <th>Durum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($dersler as $ders): 
                                $ort = ($ders['vize'] * 0.4) + ($ders['final'] * 0.6);
                            ?>
                            <tr>
                                <td>
                                    <span class="fw-bold d-block"><?= htmlspecialchars($ders['ders_adi']) ?></span>
                                    <small class="text-muted">BP-10<?= $ders['id'] ?></small>
                                </td>
                                <td class="fw-bold"><?= $ders['vize'] ?></td>
                                <td class="fw-bold"><?= $ders['final'] ?></td>
                                <td class="<?= $ort >= 60 ? 'status-pass' : 'status-fail' ?>"><?= number_format($ort, 2) ?></td>
                                <td>
                                    <?php if($ort >= 60): ?>
                                        <span class="badge-custom bg-success bg-opacity-10 text-success">GEÇTİ</span>
                                    <?php else: ?>
                                        <span class="badge-custom bg-danger bg-opacity-10 text-danger">KALDI</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if($sayfa == 'duyurular'): ?>
    <div class="p-4" style="background: rgba(255,255,255,0.02); border-radius: 30px; backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1);">
        <h3 class="text-dark mb-4"><i class="fa-solid fa-bullhorn me-2 text-primary"></i> Akademik Duyurular</h3>
        
        <div class="row">
            <?php
            // Veritabanından hocaların yayınladığı duyuruları çekiyoruz
            $duyuru_sorgu = $db->query("SELECT d.*, u.ad_soyad FROM duyurular d 
                                      JOIN users u ON d.yayinlayan_id = u.id 
                                      ORDER BY d.tarih DESC");
            $duyurular = $duyuru_sorgu->fetchAll(PDO::FETCH_ASSOC);

            if(empty($duyurular)): ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted">Henüz yayınlanmış bir duyuru bulunmuyor.</p>
                </div>
            <?php else: 
                foreach($duyurular as $d): ?>
                <div class="col-md-6 mb-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100" style="border-left: 5px solid var(--primary-blue) !important;">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="fw-bold mb-0"><?= htmlspecialchars($d['baslik']) ?></h5>
                                <span class="badge bg-light text-muted rounded-pill"><?= date('d.m.Y', strtotime($d['tarih'])) ?></span>
                            </div>
                            <p class="text-muted mb-3"><?= nl2br(htmlspecialchars($d['icerik'])) ?></p>
                            <hr class="opacity-10">
                            <div class="d-flex align-items-center">
                                <img src="https://ui-avatars.com/api/?name=<?= urlencode($d['ad_soyad']) ?>&background=random" class="rounded-circle me-2" width="25">
                                <small class="fw-bold text-secondary"><?= $d['ad_soyad'] ?></small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; 
            endif; ?>
        </div>
    </div>
<?php endif; ?>

        <!-- ========================================== -->
        <!-- MEVCUT TRANSKRİPT MODÜLÜ (DOKUNULMADI) -->
        <!-- ========================================== -->
        <?php if($sayfa == 'transkript'): ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold">Resmi Transkript Belgesi</h3>
                <button onclick="window.print()" class="btn btn-dark rounded-pill px-4 shadow">
                    <i class="fa-solid fa-file-pdf me-2"></i> PDF Olarak İndir
                </button>
            </div>

            <div id="printArea" class="card p-5">
                <div class="text-center mb-5">
                    <h4 class="fw-bold">ISPARTA UYGULAMALI BİLİMLER ÜNİVERSİTESİ</h4>
                    <h6>Öğrenci İşleri Daire Başkanlığı - Not Döküm Belgesi</h6>
                    <hr>
                </div>
                
                <div class="row mb-4">
                    <div class="col-6">
                        <p><strong>Öğrenci No:</strong> <?= $okul_no ?></p>
                        <p><strong>Ad Soyad:</strong> <?= $ad_soyad ?></p>
                    </div>
                    <div class="col-6 text-end">
                        <p><strong>Fakülte/MYO:</strong> Isparta MYO</p>
                        <p><strong>Bölüm:</strong> Bilgisayar Programcılığı</p>
                    </div>
                </div>

                <table class="table table-bordered text-center">
                    <thead class="table-light">
                        <tr>
                            <th>Ders Kodu</th>
                            <th>Ders Adı</th>
                            <th>AKTS</th>
                            <th>Başarı Notu</th>
                            <th>Sonuç</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($dersler as $ders): 
                             $ort = ($ders['vize'] * 0.4) + ($ders['final'] * 0.6);
                        ?>
                        <tr>
                            <td>BP-10<?= $ders['id'] ?></td>
                            <td><?= $ders['ders_adi'] ?></td>
                            <td>6</td>
                            <td><?= number_format($ort, 2) ?></td>
                            <td><?= $ort >= 60 ? 'BAŞARILI' : 'BAŞARISIZ' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- ISUBÜ MEDYA MODÜLÜ BAŞLANGIÇ -->
<?php if ($sayfa == 'medya') { ?>
    <div class="p-4" style="background: rgba(255,255,255,0.02); border-radius: 30px; backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1);">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="text-white mb-0"><i class="fa-solid fa-play-circle me-2 text-primary"></i> ISUBÜ Medya Galeri</h3>
        </div>

        <div class="row">
            <?php
            $medyasorgu = $db->prepare("SELECT * FROM isubu_medya ORDER BY id DESC");
            $medyasorgu->execute();
            while ($medya = $medyasorgu->fetch(PDO::FETCH_ASSOC)) { ?>
                <div class="col-md-4 mb-4">
                    <div class="card bg-dark border-0 shadow-lg h-100 overflow-hidden" style="border-radius: 20px;">
                        <div class="card-body p-2">
                            <?php if ($medya['tur'] == 'video') { ?>
                                <video width="100%" height="200" controls class="rounded-4">
                                    <source src="uploads/medya/<?php echo $medya['dosya_yolu']; ?>" type="video/mp4">
                                </video>
                            <?php } else { ?>
                                <img src="uploads/medya/<?php echo $medya['dosya_yolu']; ?>" class="img-fluid rounded-4" style="height: 200px; width: 100%; object-fit: cover;">
                            <?php } ?>
                            <div class="p-3 text-white">
                                <h6 class="fw-bold mb-1"><?php echo $medya['baslik']; ?></h6>
                                <small class="text-white-50"><?php echo date('d.m.Y', strtotime($medya['tarih'])); ?></small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
<?php } ?>
<!-- ISUBÜ MEDYA MODÜLÜ BİTİŞ -->
<!-- YEMEKHANE MODÜLÜ -->
<?php if ($sayfa == 'yemekhane') { ?>
    <div class="p-4" style="background: rgba(255,255,255,0.02); border-radius: 30px; backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1);">
        <h3 class="text-white mb-4"><i class="fa-solid fa-utensils me-2 text-warning"></i> Haftalık Yemek Listesi</h3>
        
        <div class="table-responsive">
            <table class="table table-custom text-white align-middle">
                <thead>
                    <tr class="text-white-50">
                        <th style="width: 15%;">GÜN / TARİH</th>
                        <th>ANA YEMEK</th>
                        <th>ÇORBA</th>
                        <th>YAN ÜRÜN / TATLI</th>
                        <th class="text-center">KALORİ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $yemekler = $db->query("SELECT * FROM isubu_yemekhane ORDER BY tarih ASC")->fetchAll(PDO::FETCH_ASSOC);
                    foreach($yemekler as $yemek) { ?>
                        <tr style="background: rgba(255,255,255,0.03); border-radius: 15px;">
                            <td class="fw-bold">
                                <?php echo $yemek['gun']; ?><br>
                                <small class="text-white-50 fw-normal"><?php echo date('d.m.Y', strtotime($yemek['tarih'])); ?></small>
                            </td>
                            <td><?php echo $yemek['ana_yemek']; ?></td>
                            <td><?php echo $yemek['corba']; ?></td>
                            <td><?php echo $yemek['tatli_meyve']; ?></td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?php echo $yemek['kalori'] > 800 ? 'bg-danger' : 'bg-success'; ?>">
                                    <?php echo $yemek['kalori']; ?> kcal
                                </span>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

<!-- KANTİN MODÜLÜ GÜNCEL -->
<?php } elseif ($sayfa == 'kantin') { ?>
    <div class="p-4" style="background: rgba(255,255,255,0.02); border-radius: 30px; backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1);">
        <h3 class="text-dark mb-4"><i class="fa-solid fa-store me-2 text-primary"></i> Kantin Fiyat Listesi</h3>
        
        <div class="row">
            <?php
            $urunler = $db->query("SELECT * FROM isubu_kantin ORDER BY kategori, urun_adi")->fetchAll(PDO::FETCH_ASSOC);
            foreach($urunler as $urun) { ?>
                <div class="col-md-3 mb-3">
                    <div class="card border-0 shadow-sm rounded-4" style="background: #ffffff; border: 1px solid #eee !important;">
                        <div class="card-body d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-primary d-block fw-bold" style="font-size: 0.7rem;"><?php echo $urun['kategori']; ?></small>
                                <span class="text-dark fw-bold"><?php echo $urun['urun_adi']; ?></span>
                            </div>
                            <span class="text-danger fw-bold"><?php echo $urun['fiyat']; ?> ₺</span>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>


<!-- KÜTÜPHANE MODÜLÜ -->
<?php } elseif ($sayfa == 'kutuphane') { ?>
    <div class="p-4" style="background: rgba(255,255,255,0.02); border-radius: 30px; backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.1);">
        <h3 class="text-white mb-4"><i class="fa-solid fa-book-open me-2 text-info"></i> ISUBÜ Kütüphane Arşivi</h3>
        
        <div class="table-responsive">
            <table class="table table-custom text-white align-middle">
                <thead>
                    <tr class="text-white-50">
                        <th>KİTAP ADI</th>
                        <th>YAZAR</th>
                        <th>KATEGORİ</th>
                        <th>RAF NO</th>
                        <th class="text-center">DURUM</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $kitaplar = $db->query("SELECT * FROM isubu_kitaplar ORDER BY kitap_adi ASC")->fetchAll(PDO::FETCH_ASSOC);
                    foreach($kitaplar as $kitap) { ?>
                        <tr style="background: rgba(255,255,255,0.03); border-radius: 15px;">
                            <td class="fw-bold"><?php echo $kitap['kitap_adi']; ?></td>
                            <td><?php echo $kitap['yazar']; ?></td>
                            <td><span class="badge bg-secondary"><?php echo $kitap['kategori']; ?></span></td>
                            <td><?php echo $kitap['raf_no']; ?></td>
                            <td class="text-center">
                                <?php if($kitap['durum'] == 'Mevcut'): ?>
                                    <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i> Mevcut</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="fa-solid fa-clock me-1"></i> Ödünç Verildi</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
<?php } ?>


        <!-- ========================================== -->
        <!-- MEVCUT AKADEMİK TAKVİM (DOKUNULMADI) -->
        <!-- ========================================== -->
        <?php if($sayfa == 'akademik_takvim'): ?>
            <h3 class="fw-bold mb-4">2025-2026 Akademik Takvim (Bahar)</h3>
            <div class="card p-0 overflow-hidden">
                <table class="table table-hover mb-0">
                    <thead class="table-primary text-white">
                        <tr>
                            <th class="p-3 ps-4">Faaliyet / İşlem</th>
                            <th class="p-3">Başlangıç Tarihi</th>
                            <th class="p-3">Bitiş Tarihi</th>
                            <th class="p-3 text-center">Durum</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="ps-4 fw-bold">Ders Kayıtları ve Kayıt Yenileme</td>
                            <td>09 Şubat 2026</td>
                            <td>13 Şubat 2026</td>
                            <td class="text-center"><span class="badge bg-success">TAMAMLANDI</span></td>
                        </tr>
                        <tr class="bg-light">
                            <td class="ps-4 fw-bold">Eğitim-Öğretim (Dersler)</td>
                            <td>16 Şubat 2026</td>
                            <td>29 Mayıs 2026</td>
                            <td class="text-center"><span class="badge bg-primary">DEVAM EDİYOR</span></td>
                        </tr>
                        <tr>
                            <td class="ps-4 fw-bold">Yarıyıl Sonu Sınavları (Finaller)</td>
                            <td>01 Haziran 2026</td>
                            <td>12 Haziran 2026</td>
                            <td class="text-center"><span class="badge bg-secondary">BEKLEMEDE</span></td>
                        </tr>
                        <tr>
                            <td class="ps-4 fw-bold">Bütünleme Sınavları</td>
                            <td>22 Haziran 2026</td>
                            <td>28 Haziran 2026</td>
                            <td class="text-center"><span class="badge bg-secondary">BEKLEMEDE</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- YENİ: DERS SEÇİMİ (KAYIT YENİLEME) MODÜLÜ -->
        <!-- ========================================== -->
        <?php if($sayfa == 'ders_secimi'): ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold mb-1">Ders Seçimi ve Kayıt Yenileme</h3>
                    <p class="text-muted">2025-2026 Bahar Yarıyılı Alınabilecek Dersler</p>
                </div>
                <div class="bg-white p-3 rounded-3 shadow-sm border text-center">
                    <span class="d-block text-muted small fw-bold">SEÇİLEN AKTS / MAX AKTS</span>
                    <h4 class="fw-bold text-primary mb-0"><span id="secilenAkts">0</span> / 30</h4>
                </div>
            </div>

            <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4">
                <i class="fa-solid fa-circle-exclamation me-2"></i>
                <strong>Uyarı:</strong> Ders kayıt süresi dışındasınız. Bu modül şu an sadece ön izleme amaçlıdır. Danışman onayı gerekmektedir.
            </div>

            <div class="card p-4">
                <form id="dersSecimFormu">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">Seç</th>
                                    <th>Ders Kodu</th>
                                    <th>Ders Adı</th>
                                    <th>T Tipi</th>
                                    <th>Z/S</th>
                                    <th>AKTS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Zorunlu Dersler -->
                                <tr>
                                    <td><input class="form-check-input ders-checkbox" type="checkbox" data-akts="6" checked disabled></td>
                                    <td class="fw-bold">BİL-202</td>
                                    <td>İnternet Programcılığı II (PHP & MySQL)</td>
                                    <td>3+1</td>
                                    <td><span class="badge bg-danger">Zorunlu</span></td>
                                    <td class="fw-bold text-primary">6</td>
                                </tr>
                                <tr>
                                    <td><input class="form-check-input ders-checkbox" type="checkbox" data-akts="5" checked disabled></td>
                                    <td class="fw-bold">BİL-204</td>
                                    <td>Veritabanı Yönetim Sistemleri II (SQL)</td>
                                    <td>3+1</td>
                                    <td><span class="badge bg-danger">Zorunlu</span></td>
                                    <td class="fw-bold text-primary">5</td>
                                </tr>
                                <tr>
                                    <td><input class="form-check-input ders-checkbox" type="checkbox" data-akts="4" checked disabled></td>
                                    <td class="fw-bold">BİL-206</td>
                                    <td>Nesne Tabanlı Programlama (C#)</td>
                                    <td>3+1</td>
                                    <td><span class="badge bg-danger">Zorunlu</span></td>
                                    <td class="fw-bold text-primary">4</td>
                                </tr>
                                <tr>
                                    <td><input class="form-check-input ders-checkbox" type="checkbox" data-akts="4" checked disabled></td>
                                    <td class="fw-bold">BİL-208</td>
                                    <td>Sunucu İşletim Sistemleri</td>
                                    <td>2+1</td>
                                    <td><span class="badge bg-danger">Zorunlu</span></td>
                                    <td class="fw-bold text-primary">4</td>
                                </tr>
                                <!-- Seçmeli Dersler -->
                                <tr>
                                    <td><input class="form-check-input ders-checkbox" type="checkbox" data-akts="5" onchange="aktsHesapla()"></td>
                                    <td class="fw-bold">SEC-210</td>
                                    <td>Mobil Uygulama Geliştirme (React Native)</td>
                                    <td>3+0</td>
                                    <td><span class="badge bg-info">Seçmeli</span></td>
                                    <td class="fw-bold text-primary">5</td>
                                </tr>
                                <tr>
                                    <td><input class="form-check-input ders-checkbox" type="checkbox" data-akts="5" onchange="aktsHesapla()"></td>
                                    <td class="fw-bold">SEC-212</td>
                                    <td>Açık Kaynak İşletim Sistemleri (Linux)</td>
                                    <td>3+0</td>
                                    <td><span class="badge bg-info">Seçmeli</span></td>
                                    <td class="fw-bold text-primary">5</td>
                                </tr>
                                <tr>
                                    <td><input class="form-check-input ders-checkbox" type="checkbox" data-akts="5" onchange="aktsHesapla()"></td>
                                    <td class="fw-bold">SEC-214</td>
                                    <td>Grafik ve Animasyon Tasarımı</td>
                                    <td>2+1</td>
                                    <td><span class="badge bg-info">Seçmeli</span></td>
                                    <td class="fw-bold text-primary">5</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-end mt-4">
                        <button type="button" class="btn btn-primary px-5 rounded-pill shadow" onclick="alert('Ders kayıt süresi sona ermiştir. İşleminiz kaydedilemedi.')">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Seçimleri Kaydet ve Danışmana Gönder
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Basit Javascript ile AKTS hesaplama simülasyonu -->
            <script>
                function aktsHesapla() {
                    let toplamAkts = 0;
                    let checkboxes = document.querySelectorAll('.ders-checkbox');
                    checkboxes.forEach(function(cb) {
                        if (cb.checked) {
                            toplamAkts += parseInt(cb.getAttribute('data-akts'));
                        }
                    });
                    document.getElementById('secilenAkts').innerText = toplamAkts;
                    if(toplamAkts > 30) {
                        alert("Maksimum 30 AKTS seçebilirsiniz!");
                    }
                }
                // Sayfa yüklendiğinde zorunluları topla
                window.onload = aktsHesapla;
            </script>
        <?php endif; ?>

        <!-- ========================================== -->
        <!-- YENİ: SINAV TAKVİMİ MODÜLÜ (VİZE, FİNAL, BÜT) -->
        <!-- ========================================== -->
        <?php if($sayfa == 'sinav_takvimi'): ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold mb-0">Sınav Takvimi ve Yerleri</h3>
                <div class="btn-group shadow-sm">
                    <button class="btn btn-outline-primary active">Final Sınavları</button>
                    <button class="btn btn-outline-primary">Bütünleme Sınavları</button>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card p-0 overflow-hidden">
                        <div class="card-header bg-white p-4 border-bottom d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-thumbtack me-2"></i>Yaklaşan Yarıyıl Sonu (Final) Sınavları</h5>
                            <span class="badge bg-danger px-3 py-2">Haziran 2026</span>
                        </div>
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Tarih / Saat</th>
                                    <th>Ders Kodu & Adı</th>
                                    <th>Sınav Salonu</th>
                                    <th>Gözetmen</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">02.06.2026 Salı</div>
                                        <small class="text-muted">Saat: 10:30 - 11:30</small>
                                    </td>
                                    <td><span class="fw-bold text-primary">BİL-202</span> İnternet Programcılığı II</td>
                                    <td><i class="fa-solid fa-location-dot text-danger me-1"></i> Lab-3 (3. Kat)</td>
                                    <td>Öğr. Gör. Dr. Ahmet Y.</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">04.06.2026 Perşembe</div>
                                        <small class="text-muted">Saat: 13:00 - 14:00</small>
                                    </td>
                                    <td><span class="fw-bold text-primary">BİL-204</span> Veritabanı Yönetim Sistemleri II</td>
                                    <td><i class="fa-solid fa-location-dot text-danger me-1"></i> Amfi-1 (Zemin Kat)</td>
                                    <td>Öğr. Gör. Mehmet T.</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">05.06.2026 Cuma</div>
                                        <small class="text-muted">Saat: 15:00 - 16:00</small>
                                    </td>
                                    <td><span class="fw-bold text-primary">BİL-206</span> Nesne Tabanlı Programlama</td>
                                    <td><i class="fa-solid fa-location-dot text-danger me-1"></i> Lab-1 (2. Kat)</td>
                                    <td>Doç. Dr. Ayşe K.</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">08.06.2026 Pazartesi</div>
                                        <small class="text-muted">Saat: 09:00 - 10:00</small>
                                    </td>
                                    <td><span class="fw-bold text-primary">BİL-208</span> Sunucu İşletim Sistemleri</td>
                                    <td><i class="fa-solid fa-location-dot text-danger me-1"></i> Derslik-402</td>
                                    <td>Öğr. Gör. Serkan Ç.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="col-12 mt-3">
                    <div class="alert alert-info border-0 rounded-4 shadow-sm d-flex align-items-center">
                        <i class="fa-solid fa-circle-info fs-4 me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Bütünleme (Büt) Sınavları Hakkında</h6>
                            <p class="mb-0 small">Geçmiş dönemlerde hazırlığını yaptığınız C#, SQL ve İnternet Programcılığı gibi derslerin olası bütünleme sınavları 22 Haziran 2026 haftasında yapılacaktır. Final notları açıklandıktan sonra büt takvimi burada listelenecektir.</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>


        <?php if($sayfa == 'staj_basvuru'): ?>
    <div class="card p-4 rounded-4 shadow-sm">
        <h3 class="fw-bold mb-4 text-primary"><i class="fa-solid fa-file-signature me-2"></i>Zorunlu Staj Başvuru Formu</h3>
        <form action="staj_kaydet.php" method="POST">
            <div class="row">
                <div class="col-md-12 mb-3">
                    <label class="form-label fw-bold">Staj Yapılacak Firma Adı/Ünvanı</label>
                    <input type="text" name="firma_adi" class="form-control rounded-3" placeholder="Örn: BAŞER BİLİŞİM" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Başlangıç Tarihi</label>
                    <input type="date" name="baslangic_tarihi" class="form-control" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Bitiş Tarihi</label>
                    <input type="date" name="bitis_tarihi" class="form-control" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Toplam İş Günü</label>
                    <input type="number" name="is_gunu" class="form-control" placeholder="30" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary px-5 py-2 mt-3 rounded-pill">Başvuruyu Gönder</button>
        </form>
    </div>
<?php endif; ?>
<?php if($sayfa == 'mesajlar'): ?>
    <div class="card p-4 rounded-4 shadow-sm border-0">
        <h3 class="fw-bold mb-4 text-primary"><i class="fa-solid fa-inbox me-2"></i>Gelen Mesajlar</h3>
        
        <div class="list-group">
            <?php
            // Öğrencinin kendi ID'sine gelen mesajları çekiyoruz
            $ogrenci_id = $_SESSION['user_id'];
            $mesaj_sorgu = $db->prepare("SELECT m.*, u.ad_soyad FROM mesajlar m 
                                       JOIN users u ON m.gonderen_id = u.id 
                                       WHERE m.alici_id = ? 
                                       ORDER BY m.tarih DESC");
            $mesaj_sorgu->execute([$ogrenci_id]);
            $gelen_mesajlar = $mesaj_sorgu->fetchAll(PDO::FETCH_ASSOC);

            if(empty($gelen_mesajlar)): ?>
                <div class="text-center py-5">
                    <i class="fa-solid fa-comment-slash fs-1 text-muted mb-3"></i>
                    <p class="text-muted">Henüz bir mesaj almadınız.</p>
                </div>
            <?php else: 
                foreach($gelen_mesajlar as $m): ?>
                <div class="list-group-item list-group-item-action border-0 shadow-sm rounded-4 mb-3 p-3">
                    <div class="d-flex w-100 justify-content-between align-items-center">
                        <h5 class="mb-1 fw-bold text-dark">
                            <i class="fa-solid fa-user-tie me-2 text-secondary"></i><?= htmlspecialchars($m['ad_soyad']) ?>
                        </h5>
                        <small class="text-muted"><?= date('d.m.Y H:i', strtotime($m['tarih'])) ?></small>
                    </div>
                    <p class="mb-1 fw-bold mt-2"><?= htmlspecialchars($m['baslik']) ?></p>
                    <div class="p-3 bg-light rounded-3 small text-secondary">
                        <?= nl2br(htmlspecialchars($m['icerik'])) ?>
                    </div>
                </div>
                <?php endforeach; 
            endif; ?>
        </div>
    </div>
<?php endif; ?>
        <!-- ========================================== -->
        <!-- YENİ: DERS PROGRAMI (HAFTALIK ÇİZELGE) -->
        <!-- ========================================== -->
        <?php if($sayfa == 'ders_programi'): ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold mb-1">Haftalık Ders Programı</h3>
                    <p class="text-muted">Bilgisayar Programcılığı / 2025-2026 Bahar</p>
                </div>
                <button class="btn btn-primary rounded-pill shadow-sm" onclick="window.print()">
                    <i class="fa-solid fa-print me-2"></i> Çıktı Al
                </button>
            </div>

            <div class="card p-4 shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-bordered schedule-table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 10%;">Saat</th>
                                <th style="width: 18%;">Pazartesi</th>
                                <th style="width: 18%;">Salı</th>
                                <th style="width: 18%;">Çarşamba</th>
                                <th style="width: 18%;">Perşembe</th>
                                <th style="width: 18%;">Cuma</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-bold bg-light">08:30 - 09:15</td>
                                <td></td>
                                <td></td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Açık Kaynak İ.S.</div>
                                        <div class="small text-muted">Derslik-301</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Sunucu Yönetimi</div>
                                        <div class="small text-muted">Derslik-402</div>
                                    </div>
                                </td>
                                <td></td>
                            </tr>
                            <tr>
                                <td class="fw-bold bg-light">09:30 - 10:15</td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Nesne Tabanlı Prog.</div>
                                        <div class="small text-muted">Amfi-2</div>
                                    </div>
                                </td>
                                <td></td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Açık Kaynak İ.S.</div>
                                        <div class="small text-muted">Derslik-301</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Sunucu Yönetimi</div>
                                        <div class="small text-muted">Derslik-402</div>
                                    </div>
                                </td>
                                <td></td>
                            </tr>
                            <tr>
                                <td class="fw-bold bg-light">10:30 - 11:15</td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Nesne Tabanlı Prog.</div>
                                        <div class="small text-muted">Amfi-2</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="course-block lab">
                                        <div class="fw-bold">İnternet Prog. II (Lab)</div>
                                        <div class="small text-muted">Lab-3</div>
                                    </div>
                                </td>
                                <td></td>
                                <td>
                                    <div class="course-block lab">
                                        <div class="fw-bold">Sunucu Yönetimi (Lab)</div>
                                        <div class="small text-muted">Lab-1</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Mobil Uygulama</div>
                                        <div class="small text-muted">Derslik-205</div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="fw-bold bg-light">11:30 - 12:15</td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Nesne Tabanlı Prog.</div>
                                        <div class="small text-muted">Amfi-2</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="course-block lab">
                                        <div class="fw-bold">İnternet Prog. II (Lab)</div>
                                        <div class="small text-muted">Lab-3</div>
                                    </div>
                                </td>
                                <td></td>
                                <td></td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Mobil Uygulama</div>
                                        <div class="small text-muted">Derslik-205</div>
                                    </div>
                                </td>
                            </tr>
                            <!-- ÖĞLE ARASI -->
                            <tr class="table-secondary">
                                <td colspan="6" class="text-center fw-bold py-3 text-muted">
                                    <i class="fa-solid fa-utensils me-2"></i> ÖĞLE ARASI (12:15 - 13:15)
                                </td>
                            </tr>
                            <tr>
                                <td class="fw-bold bg-light">13:15 - 14:00</td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Veritabanı II</div>
                                        <div class="small text-muted">Derslik-101</div>
                                    </div>
                                </td>
                                <td></td>
                                <td>
                                    <div class="course-block lab">
                                        <div class="fw-bold">Nesne Tabanlı (Lab)</div>
                                        <div class="small text-muted">Lab-2</div>
                                    </div>
                                </td>
                                <td></td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">İnternet Prog. II</div>
                                        <div class="small text-muted">Amfi-1</div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="fw-bold bg-light">14:15 - 15:00</td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Veritabanı II</div>
                                        <div class="small text-muted">Derslik-101</div>
                                    </div>
                                </td>
                                <td></td>
                                <td>
                                    <div class="course-block lab">
                                        <div class="fw-bold">Nesne Tabanlı (Lab)</div>
                                        <div class="small text-muted">Lab-2</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="course-block lab">
                                        <div class="fw-bold">Veritabanı II (Lab)</div>
                                        <div class="small text-muted">Lab-4</div>
                                    </div>
                                </td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">İnternet Prog. II</div>
                                        <div class="small text-muted">Amfi-1</div>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="fw-bold bg-light">15:15 - 16:00</td>
                                <td>
                                    <div class="course-block">
                                        <div class="fw-bold">Veritabanı II</div>
                                        <div class="small text-muted">Derslik-101</div>
                                    </div>
                                </td>
                                <td></td>
                                <td></td>
                                <td>
                                    <div class="course-block lab">
                                        <div class="fw-bold">Veritabanı II (Lab)</div>
                                        <div class="small text-muted">Lab-4</div>
                                    </div>
                                </td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
<!-- ========================================== -->
<!-- MESAJ GÖNDERME MODÜLÜ -->
<!-- ========================================== -->
<?php if($sayfa == 'mesaj_gonder'): ?>
    <div class="row justify-content-center">
        <div class="col-md-9">

            <!-- Başarı veya Hata Mesajı Gösterimi -->
            <?php if(isset($_GET['durum']) && $_GET['durum'] == 'ok'): ?>
                <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4 animate__animated animate__fadeIn">
                    <i class="fa-solid fa-check-circle me-2"></i> Mesajınız başarıyla iletildi!
                </div>
            <?php elseif(isset($_GET['durum']) && $_GET['durum'] == 'hata'): ?>
                <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
                    <i class="fa-solid fa-exclamation-triangle me-2"></i> Mesaj gönderilirken bir hata oluştu.
                </div>
            <?php endif; ?>

            <div class="card p-4 shadow-sm border-0 rounded-4">
                <div class="d-flex align-items-center mb-4">
                    <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle me-3">
                        <i class="fa-solid fa-paper-plane fs-4"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0">Hocaya Mesaj At</h3>
                        <p class="text-muted small mb-0">Sorularını veya taleplerini doğrudan iletebilirsin.</p>
                    </div>
                </div>

                <form action="mesaj_kaydet.php" method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Akademisyen Seçin</label>
                        <select name="alici_id" class="form-select rounded-3 shadow-sm border-light-subtle" required>
                            <option value="">Hoca Seçiniz...</option>
                            <!-- ÖNEMLİ: Value değerleri hocaların veritabanındaki ID'si olmalı -->
                            <option value="2">Öğr. Gör. Şükrü Hoca</option>
                            <option value="3">Doç. Dr. Ayşe K.</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Konu</label>
                        <input type="text" name="konu" class="form-control rounded-3 shadow-sm border-light-subtle" placeholder="Mesajın özeti..." required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Mesajınız</label>
                        <textarea name="mesaj" class="form-control rounded-3 shadow-sm border-light-subtle" rows="6" placeholder="Detayları buraya yazın..." required></textarea>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary px-5 py-2 rounded-pill shadow-sm fw-bold">
                            <i class="fa-solid fa-paper-plane me-2"></i> Mesajı Gönder
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

    </div>

    <!-- BOOTSTRAP JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
</body>
</html>