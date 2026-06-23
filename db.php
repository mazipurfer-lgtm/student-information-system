<?php
// Eğer oturum zaten başlamamışsa başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $db = new PDO("mysql:host=localhost;dbname=isubu_obs;charset=utf8mb4", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Bağlantı Hatası: " . $e->getMessage());
}
?>
