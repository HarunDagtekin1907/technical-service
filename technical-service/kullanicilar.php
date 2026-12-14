<?php
// kullanıcı yönetimi (sadece yönetici)
require 'includes/baslat.php';
$kullanici = giris_gerekli(['yonetici']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $islem = $_POST['islem'] ?? '';

    if ($islem === 'ekle') {
        $adSoyad = trim($_POST['ad_soyad']);
        $kullaniciAdi = trim($_POST['kullanici_adi']);
        $sifre = $_POST['sifre'];
        $rol = $_POST['rol'];

        if (mb_strlen($adSoyad) < 3 || !preg_match('/^[a-zA-Z0-9_.]{3,20}$/', $kullaniciAdi)
            || strlen($sifre) < 4 || !isset(ROLLER[$rol])) {
            mesaj('Lütfen alanları kontrol edin (şifre en az 4 karakter olmalı).', 'hata');
        } else {
            $hata = json_guncelle('kullanicilar', function (array &$liste) use ($adSoyad, $kullaniciAdi, $sifre, $rol) {
                foreach ($liste as $k) {
                    if (strtolower($k['kullanici_adi']) === strtolower($kullaniciAdi)) return 'Bu kullanıcı adı alınmış.';
                }
                // şifre düz yazı olarak değil, hash olarak kaydediliyor
                $liste[] = kullanici_olustur(yeni_id(), $adSoyad, $kullaniciAdi, $sifre, $rol);
                return null;
            });
            $hata ? mesaj($hata, 'hata') : mesaj('Kullanıcı eklendi.');
        }
    }

    if ($islem === 'aktiflik') {
        $id = $_POST['id'];
        if ($id === $kullanici['id']) {
            mesaj('Kendi hesabınızı pasif yapamazsınız.', 'hata');
        } else {
            json_guncelle('kullanicilar', function (array &$liste) use ($id) {
                foreach ($liste as &$k) {
                    if ($k['id'] === $id) $k['aktif'] = !$k['aktif'];
                }
            });
            mesaj('Kullanıcı güncellendi.');
        }
    }

    if ($islem === 'sifre') {
        $id = $_POST['id'];
        $yeniSifre = $_POST['yeni_sifre'] ?? '';
        if (strlen($yeniSifre) < 4) {
            mesaj('Şifre en az 4 karakter olmalı.', 'hata');
        } else {
            json_guncelle('kullanicilar', function (array &$liste) use ($id, $yeniSifre) {
                foreach ($liste as &$k) {
                    if ($k['id'] === $id) $k['sifre_hash'] = password_hash($yeniSifre, PASSWORD_DEFAULT);
                }
            });
            mesaj('Şifre değiştirildi.');
        }
    }

    yonlendir('kullanicilar.php');
}

$liste = json_oku('kullanicilar');
$rolSayisi = array_fill_keys(array_keys(ROLLER), 0);
foreach ($liste as $k) {
    if ($k['aktif']) $rolSayisi[$k['rol']]++;
}

$baslik = 'Kullanıcılar';
$altBaslik = count($liste) . ' kullanıcı';
require 'includes/ust.php';
?>

<div class="ozet-kartlar uclu">
    <div class="ozet-kart">
        <span class="ozet-ikon mor"><?= ikon('kullanicilar', 20) ?></span>
        <span><small>Yönetici</small><strong><?= $rolSayisi['yonetici'] ?></strong></span>
    </div>
    <div class="ozet-kart">
        <span class="ozet-ikon mavi"><?= ikon('anahtar', 20) ?></span>
        <span><small>Teknisyen</small><strong><?= $rolSayisi['teknisyen'] ?></strong></span>
    </div>
    <div class="ozet-kart">
        <span class="ozet-ikon yesil"><?= ikon('liste', 20) ?></span>
        <span><small>Servis Personeli</small><strong><?= $rolSayisi['personel'] ?></strong></span>
    </div>
</div>

<form method="post" class="kart">
    <?= csrf_alani() ?>
    <input type="hidden" name="islem" value="ekle">
    <h2><?= ikon('arti') ?> Kullanıcı Ekle</h2>
    <div class="izgara-4">
        <label>Ad soyad <input name="ad_soyad" required></label>
        <label>Kullanıcı adı <input name="kullanici_adi" required></label>
        <label>Şifre <input type="password" name="sifre" minlength="4" required></label>
        <label>Rol
            <select name="rol">
                <?php foreach (ROLLER as $kod => $ad): ?>
                    <option value="<?= $kod ?>"><?= $ad ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <button class="btn">Kullanıcı Ekle</button>
</form>

<div class="kart tablo-kap">
    <table class="tablo">
        <thead>
        <tr><th>Ad soyad</th><th>Kullanıcı adı</th><th>Rol</th><th>Durum</th><th>Şifre değiştir</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($liste as $k): ?>
            <tr class="<?= $k['aktif'] ? '' : 'pasif' ?>">
                <td><span class="kisi"><span class="avatar kucuk"><?= e(bas_harfler($k['ad_soyad'])) ?></span><?= e($k['ad_soyad']) ?></span></td>
                <td><code><?= e($k['kullanici_adi']) ?></code></td>
                <td><?= ROLLER[$k['rol']] ?></td>
                <td><?= $k['aktif'] ? '<span class="rozet rozet-yesil">Aktif</span>' : '<span class="rozet rozet-gri">Pasif</span>' ?></td>
                <td>
                    <form method="post" class="satir-form">
                        <?= csrf_alani() ?>
                        <input type="hidden" name="islem" value="sifre">
                        <input type="hidden" name="id" value="<?= $k['id'] ?>">
                        <input type="password" name="yeni_sifre" placeholder="Yeni şifre" class="orta" minlength="4" required>
                        <button class="btn btn-kucuk btn-acik">Kaydet</button>
                    </form>
                </td>
                <td>
                    <?php if ($k['id'] !== $kullanici['id']): ?>
                        <form method="post">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="islem" value="aktiflik">
                            <input type="hidden" name="id" value="<?= $k['id'] ?>">
                            <button class="btn btn-kucuk <?= $k['aktif'] ? 'btn-tehlike-acik' : '' ?>"><?= $k['aktif'] ? 'Pasif yap' : 'Aktif yap' ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require 'includes/alt.php'; ?>
