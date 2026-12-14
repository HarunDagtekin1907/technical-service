<?php
require 'includes/baslat.php';

if (aktif_kullanici()) {
    yonlendir('index.php');
}

$hata = '';
$kullaniciAdi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $kullaniciAdi = trim($_POST['kullanici_adi'] ?? '');
    $k = giris_yap($kullaniciAdi, $_POST['sifre'] ?? '');

    if ($k) {
        mesaj('Hoş geldiniz, ' . $k['ad_soyad'] . '!');
        yonlendir('index.php');
    }
    $hata = 'Kullanıcı adı veya şifre hatalı.';
}

$baslik = 'Giriş';
$kullanici = null;
require 'includes/ust.php';
?>

<div class="giris-alani">
    <div class="giris-tanitim">
        <img src="assets/logo.svg" alt="" width="56" height="56">
        <h2>Servisinizi tek ekrandan yönetin</h2>
        <ul>
            <li><?= ikon('onay') ?> Kayıtları adım adım takip edin</li>
            <li><?= ikon('onay') ?> Parça, işçilik ve maliyeti tek yerde görün</li>
            <li><?= ikon('onay') ?> Randevuları ve müşteri onaylarını yönetin</li>
        </ul>
    </div>

    <div class="kart giris-kutu">
        <h2>Tekrar hoş geldiniz</h2>
        <p class="soluk">Servis kayıtlarını yönetmek için giriş yapın.</p>

        <?php if ($hata): ?>
            <div class="uyari uyari-hata"><?= e($hata) ?></div>
        <?php endif; ?>

        <form method="post">
            <?= csrf_alani() ?>
            <label>Kullanıcı adı
                <input name="kullanici_adi" value="<?= e($kullaniciAdi) ?>" required autofocus>
            </label>
            <label>Şifre
                <input type="password" name="sifre" required>
            </label>
            <button class="btn btn-tam">Giriş Yap</button>
        </form>

        <p class="giris-not">Müşteri misiniz? <a href="takip.php">Aracınızı buradan takip edin</a></p>

        <details class="deneme">
            <summary>Deneme hesapları</summary>
            <table class="tablo">
                <tr><td>Yönetici</td><td>admin / admin123</td></tr>
                <tr><td>Teknisyen</td><td>teknisyen / 1234</td></tr>
                <tr><td>Servis Personeli</td><td>personel / 1234</td></tr>
            </table>
        </details>
    </div>
</div>

<?php require 'includes/alt.php'; ?>
