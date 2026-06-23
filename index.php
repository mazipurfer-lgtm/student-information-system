<?php
session_start();
require 'db.php';

$hata = "";
if ($_POST) {
    $kullanici_adi = trim($_POST['kullanici_adi']); 
    $sifre = trim($_POST['sifre']);

    $sorgu = $db->prepare("SELECT * FROM users WHERE tc_no = ? AND sifre = ? LIMIT 1");
    $sorgu->execute([$kullanici_adi, $sifre]);
    $kullanici = $sorgu->fetch(PDO::FETCH_ASSOC);

    if ($kullanici) {
        $_SESSION['user_id'] = $kullanici['id'];
        $_SESSION['ad_soyad'] = $kullanici['ad_soyad'];
        $_SESSION['rol'] = $kullanici['rol'];
        
        if ($kullanici['rol'] == 'ogretmen') {
            header("Location: ogretmen.php");
        } else {
            header("Location: ogrenci.php");
        }
        exit;
    } else {
        $hata = "Giriş başarısız. Lütfen bilgilerinizi kontrol edin.";
    }
}
if (isset($_GET['code'])) {
    header("Location: ogrenci.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ISUBÜ | Profesyonel Giriş Portalı</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary: #6366f1; 
            --bg-dark: #020617;
            --accent: #22d3ee;
            --glass: rgba(15, 23, 42, 0.8);
        }

        body, html {
            height: 100%; margin: 0;
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-dark);
            color: #fff;
            overflow: hidden;
        }

        .background-blob {
            position: fixed;
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            z-index: -1;
            filter: blur(80px);
        }

        .blob-1 { top: -100px; right: -100px; }
        .blob-2 { bottom: -100px; left: -100px; }

        .container-fluid {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-section {
            display: flex;
            background: var(--glass);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 40px;
            overflow: hidden;
            width: 1050px;
            min-height: 650px;
            box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.5);
        }
.hero-left {
    flex: 1.2;
    background: url('arkaplan.jpg'); /* Dosya adının doğruluğundan emin ol */
    background-size: cover;
    background-position: center top;
    padding: 60px;
    display: flex;
    flex-direction: column;
    position: relative;
    overflow: hidden;
}

/* Koyu Lacivert ve Kalın Başlık Ayarı */
.hero-left h2 {
    font-weight: 900 !important;
    color: #001f3f !important; /* Koyu Lacivert */
    text-shadow: none !important; /* Arkadaki bulut efektini kaldırır */
    font-size: 3rem;
    margin-top: 20px;
}

.hero-left h2 span {
    color: #001f3f !important; /* Turuncu olan OBS kısmını da lacivert yapar */
}

/* Alt açıklama metni */
.hero-left p {
    color: #333 !important; /* Lacivertle uyumlu koyu gri */
    text-shadow: none !important;
    font-weight: 600;
    max-width: 450px;
}

        

        .hero-left p, .hero-left .d-flex { position: relative; z-index: 2; }

        .hero-right {
            flex: 1;
            padding: 40px 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-label {
            font-weight: 600; font-size: 0.75rem; color: #64748b;
            text-transform: uppercase; letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .input-group {
            background: rgba(255, 255, 255, 0.03);
            border: 1.5px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 2px 15px;
            transition: 0.3s;
            margin-bottom: 20px;
        }

        .input-group:focus-within {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.05);
        }

        .input-group input {
            background: transparent; border: none; color: white;
            padding: 12px 10px; width: 100%; font-size: 0.9rem;
        }

        .input-group input:focus { outline: none; }
        .input-group i { color: #475569; display: flex; align-items: center; font-size: 0.9rem; }

        .btn-auth {
            background: var(--primary); color: #fff; border: none;
            padding: 16px; border-radius: 16px; font-weight: 700;
            width: 100%; transition: 0.3s;
            display: flex; align-items: center; justify-content: center; gap: 10px;
        }

        .btn-auth:hover { transform: translateY(-2px); background: #4f46e5; box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3); }

        .separator {
            display: flex; align-items: center; text-align: center;
            margin: 25px 0; color: #475569; font-size: 0.75rem;
            text-transform: uppercase; letter-spacing: 1px;
        }
        .separator::before, .separator::after {
            content: ''; flex: 1; border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .separator:not(:empty)::before { margin-right: 15px; }
        .separator:not(:empty)::after { margin-left: 15px; }

        .social-group { display: flex; flex-direction: column; gap: 12px; }
        
        .btn-google {
            background: #FFFFFF;
            color: #757575;
            border-radius: 12px;
            padding: 1px;
            display: flex; align-items: center;
            text-decoration: none;
            font-weight: 500;
            box-shadow: 0 2px 4px rgba(0,0,0,0.25);
            transition: 0.3s;
        }
        .btn-google:hover { box-shadow: 0 0 10px rgba(255,255,255,0.1); transform: translateY(-1px); }
        .google-icon-wrapper {
            background: #fff; width: 46px; height: 46px; border-radius: 11px;
            display: flex; align-items: center; justify-content: center;
        }
        .google-text { flex-grow: 1; text-align: center; padding-right: 46px; }

        .btn-github {
            background: #24292e;
            color: #fff;
            border-radius: 12px;
            padding: 12px;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none;
            font-weight: 600;
            gap: 12px;
            transition: 0.3s;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .btn-github:hover { background: #2f363d; transform: translateY(-1px); }

        .error-msg {
            color: #f87171; font-size: 0.8rem; margin-bottom: 20px;
            background: rgba(248, 113, 113, 0.1);
            padding: 10px; border-radius: 12px; text-align: center;
        }

        @media (max-width: 992px) {
            .hero-left { display: none; }
            .hero-section { width: 90%; }
        }
    </style>
</head>
<body>

    <div class="background-blob blob-1"></div>
    <div class="background-blob blob-2"></div>

    <div class="container-fluid">
        <div class="hero-section">
            <div class="hero-left">
         <div class="university-badge">
        <h2>ISUBÜ<br><span style="color: var(--accent)">OBS</span> PORTAL</h2>
      </div>
                <div class="d-flex gap-4 opacity-50">
                  
                </div>
            </div>

            <div class="hero-right">
                <div class="mb-4">
                    <h3 class="fw-bold m-0">Oturum Aç</h3>
                    <p class="text-white-50 small">Sisteme erişmek için bilgilerinizi girin.</p>
                </div>

                <?php if($hata): ?>
                    <div class="error-msg"><i class="fas fa-exclamation-circle me-2"></i><?php echo $hata; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <label class="form-label">Kullanıcı Kimliği</label>
                    <div class="input-group">
                        <i class="fas fa-id-card"></i>
                        <input type="text" name="kullanici_adi" placeholder="T.C. No veya Kullanıcı Adı" required>
                    </div>

                    <label class="form-label">Erişim Anahtarı</label>
                    <div class="input-group">
                        <i class="fas fa-key"></i>
                        <input type="password" name="sifre" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="btn-auth">
                        SİSTEME GİRİŞ YAP <i class="fas fa-arrow-right"></i>
                    </button>
                </form>

                <div class="separator">veya</div>

                <div class="social-group">
                     <a href="https://accounts.google.com/o/oauth2/auth?client_id=244955327547-3cic994m991pulklv19u2pn5g0jj9uh6.apps.googleusercontent.com&redirect_uri=http://localhost/purfer/index.php&response_type=code&scope=email%20profile" style="display: flex; align-items: center; justify-content: center; background: white; border-radius: 8px; padding: 10px; text-decoration: none; border: 1px solid #dadce0; margin-bottom: 10px;">
    <img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_%22G%22_logo.svg" style="width: 20px; margin-right: 10px;">
    <span style="color: #3c4043; font-weight: 500; font-family: sans-serif;">Google ile devam et</span>
</a>
                    <a href="https://github.com/login/oauth/authorize" class="btn-github">
                        <i class="fab fa-github" style="font-size: 1.4rem;"></i>
                        <span>GitHub ile devam et</span>
                    </a>
                </div>

                <div class="mt-5 text-center">
                    <p class="text-white-50" style="font-size: 0.7rem; line-height: 1.5;">
                        © 2026 Isparta Uygulamalı Bilimler Üniversitesi <br> 
                        Öğrenci Bilgi Sistemi Portalı v4.2.0
                    </p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>