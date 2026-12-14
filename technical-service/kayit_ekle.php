<?php
// müşteriyi karşılayan personel (veya yönetici) yeni servis kaydı açar
// randevudan gelindiyse form randevu bilgileriyle dolu gelir
require 'includes/baslat.php';
$kullanici = giris_gerekli(['personel', 'yonetici']);

$form = array_fill_keys(['musteri_adi', 'telefon', 'eposta', 'plaka', 'marka', 'model', 'seri_no', 'km', 'sikayet', 'not'], '');
$hatalar = [];

$randevuId = $_GET['randevu'] ?? ($_POST['randevu_id'] ?? '');
$randevu = null;
if ($randevuId) {
    $randevular = json_oku('randevular');
    $i = index_bul($randevular, $randevuId);
    if ($i !== null && $randevular[$i]['durum'] === 'bekliyor') {
        $randevu = $randevular[$i];
        // "Renault Clio" -> marka + model
        $arac = explode(' ', $randevu['arac'], 2);
        $form['musteri_adi'] = $randevu['musteri_adi'];
        $form['telefon'] = $randevu['telefon'];
        $form['plaka'] = $randevu['plaka'];
        $form['marka'] = $arac[0] ?? '';
        $form['model'] = $arac[1] ?? '';
        $form['sikayet'] = $randevu['not'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    [$form, $hatalar] = servis_formu_dogrula($_POST);

    if (!$hatalar) {
        $yeni = json_guncelle('kayitlar', function (array &$kayitlar) use ($form, $kullanici, $randevu) {
            $k = [
                'id' => yeni_id(),
                'kayit_no' => kayit_no_uret($kayitlar),
                'takip_kodu' => takip_kodu_uret($kayitlar),
                'musteri_adi' => $form['musteri_adi'],
                'telefon' => $form['telefon_temiz'],
                'eposta' => $form['eposta'],
                'plaka' => $form['plaka'],
                'marka' => $form['marka'],
                'model' => $form['model'],
                'seri_no' => $form['seri_no'],
                'km' => (int)$form['km'],
                'sikayet' => $form['sikayet'],
                'durum' => 'kayit_acildi',
                'teknisyen_id' => null,
                'olusturan_id' => $kullanici['id'],
                'kdv_orani' => ayarlar()['kdv_orani'],
                'olusturma_tarihi' => simdi(),
                'guncelleme_tarihi' => simdi(),
                'parcalar' => [],
                'iscilik' => [],
                'gecmis' => [],
            ];
            $not = $form['not'] ?: 'Araç teslim alındı.';
            if ($randevu) $not .= ' (Randevu: ' . tarih_goster($randevu['tarih'] . ' ' . $randevu['saat']) . ')';
            gecmise_ekle($k, $kullanici, 'Kayıt açıldı', $not, null, 'kayit_acildi');
            $kayitlar[] = $k;
            return $k;
        });

        // randevuyu "geldi" yap ve kayda bağla
        if ($randevu) {
            json_guncelle('randevular', function (array &$randevular) use ($randevu, $yeni) {
                $i = index_bul($randevular, $randevu['id']);
                if ($i !== null) {
                    $randevular[$i]['durum'] = 'geldi';
                    $randevular[$i]['kayit_id'] = $yeni['id'];
                }
            });
        }

        mesaj($yeni['kayit_no'] . ' kaydı oluşturuldu. Müşteriye verilecek takip kodu: ' . $yeni['takip_kodu']);
        yonlendir('kayit.php?id=' . $yeni['id']);
    }
}

$baslik = 'Yeni Servis Kaydı';
$altBaslik = $randevu ? e('Randevudan: ' . $randevu['musteri_adi'] . ', ' . tarih_goster($randevu['tarih'] . ' ' . $randevu['saat'])) : 'Müşteri ve araç bilgilerini girin';
require 'includes/ust.php';
?>

<div class="sayfa-araclari">
    <a href="kayitlar.php" class="btn btn-acik"><?= ikon('geri', 16) ?> Listeye dön</a>
</div>

<?php if ($hatalar): ?>
    <div class="uyari uyari-hata">
        <ul><?php foreach ($hatalar as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" class="kart form-kart">
    <?= csrf_alani() ?>
    <?php if ($randevu): ?>
        <input type="hidden" name="randevu_id" value="<?= e($randevu['id']) ?>">
    <?php endif; ?>

    <h2><?= ikon('kullanicilar') ?> Müşteri</h2>
    <div class="izgara-3">
        <label>Ad soyad * <input name="musteri_adi" value="<?= e($form['musteri_adi']) ?>" required></label>
        <label>Telefon * <input name="telefon" value="<?= e($form['telefon']) ?>" placeholder="05XX XXX XX XX" required></label>
        <label>E-posta <input type="email" name="eposta" value="<?= e($form['eposta']) ?>"></label>
    </div>

    <h2><?= ikon('arac') ?> Araç</h2>
    <div class="izgara-3">
        <label>Plaka * <input name="plaka" value="<?= e($form['plaka']) ?>" placeholder="35 ABC 123" required></label>
        <label>Marka * <input name="marka" value="<?= e($form['marka']) ?>" required></label>
        <label>Model * <input name="model" value="<?= e($form['model']) ?>" required></label>
        <label>Seri / Şasi no * <input name="seri_no" value="<?= e($form['seri_no']) ?>" required></label>
        <label>Km <input type="number" name="km" min="0" value="<?= e($form['km']) ?>"></label>
    </div>

    <h2><?= ikon('anahtar') ?> Şikayet</h2>
    <label>Sorun nedir? *
        <textarea name="sikayet" rows="3" required><?= e($form['sikayet']) ?></textarea>
    </label>
    <label>Not (araçtaki hasar, içindeki eşyalar vb.)
        <textarea name="not" rows="2"><?= e($form['not']) ?></textarea>
    </label>

    <button class="btn"><?= ikon('onay', 16) ?> Kaydı Oluştur</button>
</form>

<?php require 'includes/alt.php'; ?>
