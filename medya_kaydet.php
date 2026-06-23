<?php
 include 'db.php';// Veritabanına bağlanıyoruz

if (isset($_POST['medya_paylas'])) {
    $baslik = $_POST['baslik'];
    $tur = $_POST['tur'];
    
    // Dosyayı hazırlıyoruz
    $dosya_adi = $_FILES['medya_dosya']['name'];
    $gecici_yol = $_FILES['medya_dosya']['tmp_name'];
    $hedef_yol = "uploads/medya/" . $dosya_adi; // Senin açtığın o klasöre gidecek

    // 1. Dosyayı klasöre taşıyoruz
    if (move_uploaded_file($gecici_yol, $hedef_yol)) {
        
        // 2. "Taşıdım" diyerek veritabanına adını yazıyoruz
        $sorgu = $db->prepare("INSERT INTO isubu_medya SET baslik = ?, dosya_yolu = ?, tur = ?");
        $sorgu->execute([$baslik, $dosya_adi, $tur]);

        echo "Hacı oldu bu iş! Dosya klasöre gitti, adı veritabanına yazıldı.";
    } else {
        echo "Hata! Klasörü yanlış açmış olabilirsin ya da dosya çok büyük.";
    }
}
?>