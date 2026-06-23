<?php
// Oturumu başlatıyoruz ki hangisini kapatacağımızı bilelim
session_start();

// Tüm session değişkenlerini temizliyoruz
$_SESSION = array();

// Eğer oturumda çerez (cookie) kullanılıyorsa onları da temizleyelim
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Oturumu tamamen yok ediyoruz
session_destroy();

// Kullanıcıyı giriş sayfasına yönlendiriyoruz
header("Location: index.php");
exit;
?>