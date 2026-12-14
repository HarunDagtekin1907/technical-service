<?php
// parça kataloğu (yönetici düzenler, teknisyen sadece görür) + fiyat ayarları
require 'includes/baslat.php';
$kullanici = giris_gerekli(['teknisyen', 'yonetici']);
$yonetici = $kullanici['rol'] === 'yonetici';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    if (!$yonetici) {
        mesaj('Bunu sadece yönetici yapabilir.', 'hata');
        yonlendir('parcalar.php');
    }

    $islem = $_POST['islem'] ?? '';

    if ($islem === 'ekle') {
        $kod = strtoupper(trim($_POST['kod']));
        $ad = trim($_POST['ad']);
        $fiyat = sayiya_cevir($_POST['fiyat']);
        $stok = (int)$_POST['stok'];

        if ($kod === '' || mb_strlen($ad) < 2 || $fiyat <= 0 || $stok < 0) {
            mesaj('Lütfen kod, ad, fiyat ve stoğu doğru girin.', 'hata');
        } else {
            $hata = json_guncelle('parcalar', function (array &$parcalar) use ($kod, $ad, $fiyat, $stok) {
                if (in_array($kod, array_column($parcalar, 'kod'))) return 'Bu parça kodu zaten var.';
                $parcalar[] = ['id' => yeni_id(), 'kod' => $kod, 'ad' => $ad, 'fiyat' => $fiyat, 'stok' => $stok];
                return null;
            });
            $hata ? mesaj($hata, 'hata') : mesaj('Parça eklendi.');
        }
    }

    if ($islem === 'guncelle') {
        $id = $_POST['id'];
        $fiyat = sayiya_cevir($_POST['fiyat']);
        $stok = (int)$_POST['stok'];

        if ($fiyat <= 0 || $stok < 0) {
            mesaj('Geçersiz fiyat veya stok.', 'hata');
        } else {
            json_guncelle('parcalar', function (array &$parcalar) use ($id, $fiyat, $stok) {
                foreach ($parcalar as &$p) {
                    if ($p['id'] === $id) {
                        $p['fiyat'] = $fiyat;
                        $p['stok'] = $stok;
                    }
                }
            });
            mesaj('Parça güncellendi.');
        }
    }

    if ($islem === 'sil') {
        $id = $_POST['id'];
        json_guncelle('parcalar', function (array &$parcalar) use ($id) {
            $parcalar = array_values(array_filter($parcalar, function ($p) use ($id) {
                return $p['id'] !== $id;
            }));
        });
        mesaj('Parça silindi.');
    }

    if ($islem === 'ayarlar') {
        $ucret = sayiya_cevir($_POST['saat_ucreti']);
        $kdv = sayiya_cevir($_POST['kdv_orani']);
        if ($ucret <= 0 || $kdv < 0 || $kdv > 100) {
            mesaj('Geçersiz değerler.', 'hata');
        } else {
            json_yaz('ayarlar', ['saat_ucreti' => $ucret, 'kdv_orani' => $kdv]);
            mesaj('Ayarlar kaydedildi.');
        }
    }

    yonlendir('parcalar.php');
}

$parcalar = json_oku('parcalar');
usort($parcalar, function ($a, $b) {
    return strcmp($a['kod'], $b['kod']);
});
$ayar = ayarlar();

$stokDegeri = 0;
$azStok = 0;
foreach ($parcalar as $p) {
    $stokDegeri += $p['fiyat'] * $p['stok'];
    if ($p['stok'] < 3) $azStok++;
}

$baslik = 'Parça Kataloğu';
$altBaslik = count($parcalar) . ' parça';
require 'includes/ust.php';
?>

<div class="ozet-kartlar uclu">
    <div class="ozet-kart">
        <span class="ozet-ikon mavi"><?= ikon('parca', 20) ?></span>
        <span><small>Parça çeşidi</small><strong><?= count($parcalar) ?></strong></span>
    </div>
    <div class="ozet-kart">
        <span class="ozet-ikon turuncu"><?= ikon('uyari', 20) ?></span>
        <span><small>Stoğu azalan</small><strong><?= $azStok ?></strong></span>
    </div>
    <div class="ozet-kart">
        <span class="ozet-ikon yesil"><?= ikon('grafik', 20) ?></span>
        <span><small>Stok değeri</small><strong><?= para_kisa($stokDegeri) ?></strong></span>
    </div>
</div>

<?php if ($yonetici): ?>
    <div class="iki-sutun">
        <form method="post" class="kart">
            <?= csrf_alani() ?>
            <input type="hidden" name="islem" value="ekle">
            <h2><?= ikon('arti') ?> Parça Ekle</h2>
            <div class="izgara-2">
                <label>Kod <input name="kod" required></label>
                <label>Ad <input name="ad" required></label>
                <label>Fiyat (₺, KDV hariç) <input name="fiyat" required></label>
                <label>Stok <input type="number" name="stok" min="0" value="0" required></label>
            </div>
            <button class="btn">Ekle</button>
        </form>

        <form method="post" class="kart">
            <?= csrf_alani() ?>
            <input type="hidden" name="islem" value="ayarlar">
            <h2><?= ikon('anahtar') ?> Ayarlar</h2>
            <div class="izgara-2">
                <label>Varsayılan saat ücreti (₺) <input name="saat_ucreti" value="<?= e($ayar['saat_ucreti']) ?>" required></label>
                <label>KDV oranı (%) <input name="kdv_orani" value="<?= e($ayar['kdv_orani']) ?>" required></label>
            </div>
            <button class="btn btn-acik">Kaydet</button>
        </form>
    </div>
<?php else: ?>
    <p class="ipucu">Varsayılan saat ücreti: <b><?= para($ayar['saat_ucreti']) ?></b> &middot; KDV: %<?= $ayar['kdv_orani'] ?></p>
<?php endif; ?>

<div class="kart tablo-kap">
    <table class="tablo">
        <thead>
        <tr>
            <th>Kod</th><th>Ad</th>
            <?php if ($yonetici): ?>
                <th>Fiyat / Stok</th><th></th>
            <?php else: ?>
                <th class="sag">Fiyat</th><th class="sag">Stok</th>
            <?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($parcalar as $p): ?>
            <tr class="<?= $p['stok'] < 3 ? 'az-stok' : '' ?>">
                <td><code><?= e($p['kod']) ?></code></td>
                <td>
                    <?= e($p['ad']) ?>
                    <?php if ($p['stok'] < 3): ?><span class="rozet rozet-turuncu">Stok az</span><?php endif; ?>
                </td>
                <?php if ($yonetici): ?>
                    <td>
                        <form method="post" class="satir-form">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="islem" value="guncelle">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <input name="fiyat" value="<?= e($p['fiyat']) ?>" class="orta" title="Fiyat">
                            <input type="number" name="stok" value="<?= $p['stok'] ?>" min="0" class="dar" title="Stok">
                            <button class="btn btn-kucuk btn-acik">Güncelle</button>
                        </form>
                    </td>
                    <td>
                        <form method="post" onsubmit="return confirm('Bu parça silinsin mi?')">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="islem" value="sil">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button class="btn-x" title="Sil"><?= ikon('sil', 16) ?></button>
                        </form>
                    </td>
                <?php else: ?>
                    <td class="sag"><?= para($p['fiyat']) ?></td>
                    <td class="sag"><?= $p['stok'] ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require 'includes/alt.php'; ?>
