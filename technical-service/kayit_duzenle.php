<?php
require 'includes/baslat.php';
$kullanici = giris_gerekli(['personel', 'yonetici']);

$id = $_GET['id'] ?? '';
$kayitlar = json_oku('kayitlar');
$i = index_bul($kayitlar, $id);

if ($i === null) {
    mesaj('Kayıt bulunamadı, hiçbir şey değiştirilmedi.', 'hata');
    yonlendir('kayitlar.php');
}

$kayit = $kayitlar[$i];
if (in_array($kayit['durum'], KAPALI_DURUMLAR)) {
    mesaj('Bu kayıt kapatıldı, düzenlenemez.', 'hata');
    yonlendir('kayit.php?id=' . $id);
}

$form = $kayit;
$form['km'] = (string)$kayit['km'];
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    [$form, $hatalar] = servis_formu_dogrula($_POST);

    if (!$hatalar) {
        $hata = json_guncelle('kayitlar', function (array &$kayitlar) use ($id, $form, $kullanici) {
            $i = index_bul($kayitlar, $id);
            if ($i === null) return 'Kayıt bulunamadı, hiçbir şey değiştirilmedi.';

            $k = &$kayitlar[$i];
            if (in_array($k['durum'], KAPALI_DURUMLAR)) return 'Bu kayıt kapatıldı, düzenlenemez.';

            // sadece bilgi alanları değişiyor; id, durum ve maliyet aynı kalıyor
            $k['musteri_adi'] = $form['musteri_adi'];
            $k['telefon'] = $form['telefon_temiz'];
            $k['eposta'] = $form['eposta'];
            $k['plaka'] = $form['plaka'];
            $k['marka'] = $form['marka'];
            $k['model'] = $form['model'];
            $k['seri_no'] = $form['seri_no'];
            $k['km'] = (int)$form['km'];
            $k['sikayet'] = $form['sikayet'];

            gecmise_ekle($k, $kullanici, 'Kayıt güncellendi', 'Müşteri / araç bilgileri düzenlendi.');
            return null;
        });

        $hata ? mesaj($hata, 'hata') : mesaj('Kayıt güncellendi.');
        yonlendir('kayit.php?id=' . $id);
    }
}

$baslik = 'Kaydı Düzenle';
$altBaslik = e($kayit['kayit_no'] . ' - ' . $kayit['musteri_adi']);
require 'includes/ust.php';
?>

<div class="sayfa-araclari">
    <a href="kayit.php?id=<?= e($id) ?>" class="btn btn-acik"><?= ikon('geri', 16) ?> Vazgeç</a>
</div>

<?php if ($hatalar): ?>
    <div class="uyari uyari-hata">
        <ul><?php foreach ($hatalar as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" class="kart form-kart">
    <?= csrf_alani() ?>

    <h2><?= ikon('kullanicilar') ?> Müşteri</h2>
    <div class="izgara-3">
        <label>Ad soyad * <input name="musteri_adi" value="<?= e($form['musteri_adi']) ?>" required></label>
        <label>Telefon * <input name="telefon" value="<?= e($form['telefon']) ?>" required></label>
        <label>E-posta <input type="email" name="eposta" value="<?= e($form['eposta']) ?>"></label>
    </div>

    <h2><?= ikon('arac') ?> Araç</h2>
    <div class="izgara-3">
        <label>Plaka * <input name="plaka" value="<?= e($form['plaka']) ?>" required></label>
        <label>Marka * <input name="marka" value="<?= e($form['marka']) ?>" required></label>
        <label>Model * <input name="model" value="<?= e($form['model']) ?>" required></label>
        <label>Seri / Şasi no * <input name="seri_no" value="<?= e($form['seri_no']) ?>" required></label>
        <label>Km <input type="number" name="km" min="0" value="<?= e($form['km']) ?>"></label>
    </div>

    <h2><?= ikon('anahtar') ?> Şikayet</h2>
    <label>Sorun nedir? *
        <textarea name="sikayet" rows="3" required><?= e($form['sikayet']) ?></textarea>
    </label>

    <button class="btn"><?= ikon('onay', 16) ?> Değişiklikleri Kaydet</button>
</form>

<?php require 'includes/alt.php'; ?>
