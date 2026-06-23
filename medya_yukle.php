<?php include 'db.php'; ?>
<!-- Bu sayfa senin videoyu seçtiğin yer -->
<form action="medya_kaydet.php" method="POST" enctype="multipart/form-data">
    <input type="text" name="baslik" placeholder="Videonun Adı Ne Olsun?" required>
    <select name="tur">
        <option value="video">Video</option>
        <option value="fotograf">Fotoğraf</option>
    </select>
    <input type="file" name="medya_dosya" required>
    <button type="submit" name="medya_paylas">Sisteme Yükle</button>
</form>