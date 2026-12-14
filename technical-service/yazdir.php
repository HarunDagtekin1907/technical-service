<?php
// tek bir servis kaydının yazdırılabilir fişi
require 'includes/baslat.php';
$kullanici = giris_gerekli();

$kayitlar = json_oku('kayitlar');
$i = index_bul($kayitlar, $_GET['id'] ?? '');
if ($i === null) {
    mesaj('Kayıt bulunamadı.', 'hata');
    yonlendir('kayitlar.php');
}

$k = $kayitlar[$i];
$maliyet = maliyet_hesapla($k);
?>
<!DOCTYPE html>
<html lang="<?= DIL ?>">
<head>
    <meta charset="UTF-8">
    <title><?= e($k['kayit_no']) ?> - Servis Fişi</title>
    <link rel="stylesheet" href="assets/style.css?v=2">
    <link rel="icon" href="assets/logo.svg">
</head>
<body class="yazdir-sayfasi">

<div class="yazdir-butonlari">
    <a href="kayit.php?id=<?= e($k['id']) ?>" class="btn btn-acik">Geri</a>
    <button class="btn" onclick="window.print()">Yazdır</button>
</div>

<div class="fis">
    <div class="fis-ust">
        <div class="fis-marka">
            <img src="assets/logo.svg" alt="" width="42" height="42">
            <div>
                <strong><?= UYGULAMA_ADI ?></strong>
                <span>Araç Bakım ve Onarım</span>
            </div>
        </div>
        <div class="fis-no">
            <strong>SERVİS FİŞİ</strong>
            <span><?= e($k['kayit_no']) ?></span>
            <span>Takip: <?= e($k['takip_kodu']) ?></span>
        </div>
    </div>

    <table class="fis-bilgi">
        <tr>
            <td>
                <h4>Müşteri</h4>
                <?= e($k['musteri_adi']) ?><br>
                <?= e($k['telefon']) ?><br>
                <?= e($k['eposta']) ?>
            </td>
            <td>
                <h4>Araç</h4>
                <?= e($k['plaka']) ?> - <?= e($k['marka'] . ' ' . $k['model']) ?><br>
                Şasi: <?= e($k['seri_no']) ?><br>
                Km: <?= number_format($k['km'], 0, ',', '.') ?>
            </td>
            <td>
                <h4>Servis</h4>
                Giriş: <?= tarih_goster($k['olusturma_tarihi']) ?><br>
                Durum: <?= durum_adi($k['durum']) ?><br>
                Teknisyen: <?= e(kullanici_adi($k['teknisyen_id'])) ?>
            </td>
        </tr>
    </table>

    <p><b>Şikayet:</b> <?= e($k['sikayet']) ?></p>

    <table class="tablo fis-kalemler">
        <thead>
        <tr><th>Açıklama</th><th class="sag">Adet / Saat</th><th class="sag">Birim Fiyat</th><th class="sag">Tutar</th></tr>
        </thead>
        <tbody>
        <?php foreach ($k['parcalar'] as $p): ?>
            <tr>
                <td><?= e($p['ad']) ?></td>
                <td class="sag"><?= $p['adet'] ?></td>
                <td class="sag"><?= para($p['birim_fiyat']) ?></td>
                <td class="sag"><?= para($p['adet'] * $p['birim_fiyat']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php foreach ($k['iscilik'] as $is): ?>
            <tr>
                <td>İşçilik: <?= e($is['aciklama']) ?></td>
                <td class="sag"><?= str_replace('.', ',', (string)$is['saat']) ?> saat</td>
                <td class="sag"><?= para($is['ucret']) ?></td>
                <td class="sag"><?= para($is['saat'] * $is['ucret']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$k['parcalar'] && !$k['iscilik']): ?>
            <tr><td colspan="4" class="bos">Henüz parça veya işçilik eklenmedi.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <table class="tablo toplamlar">
        <tr><td>Parçalar</td><td class="sag"><?= para($maliyet['parca']) ?></td></tr>
        <tr><td>İşçilik</td><td class="sag"><?= para($maliyet['iscilik']) ?></td></tr>
        <tr><td>Ara toplam</td><td class="sag"><?= para($maliyet['ara_toplam']) ?></td></tr>
        <tr><td>KDV (%<?= $maliyet['kdv_orani'] ?>)</td><td class="sag"><?= para($maliyet['kdv']) ?></td></tr>
        <tr class="genel"><td>GENEL TOPLAM</td><td class="sag"><?= para($maliyet['toplam']) ?></td></tr>
    </table>

    <div class="imzalar">
        <div>Müşteri imzası</div>
        <div>Servis imzası</div>
    </div>

    <p class="fis-alt">
        <span>Takip kodu: <?= e($k['takip_kodu']) ?></span> &middot;
        <span>Yazdırma: <?= date('d.m.Y H:i') ?>, <?= e($kullanici['ad_soyad']) ?></span>
    </p>
</div>

</body>
</html>
