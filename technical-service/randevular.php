<?php
// randevu takvimi: haftalık görünüm + seçilen günün saatleri
require 'includes/baslat.php';
$kullanici = giris_gerekli();
$yetkili = $kullanici['rol'] !== 'teknisyen'; // teknisyen sadece görür

$secilen = gecerli_tarih($_GET['tarih'] ?? '') ? $_GET['tarih'] : date('Y-m-d');
$form = ['musteri_adi' => '', 'telefon' => '', 'plaka' => '', 'arac' => '', 'tarih' => $secilen, 'saat' => '', 'not' => ''];
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    if (!$yetkili) {
        mesaj('Bunu yapamazsınız.', 'hata');
        yonlendir('randevular.php?tarih=' . $secilen);
    }
    $islem = $_POST['islem'] ?? '';

    if ($islem === 'ekle') {
        [$form, $hatalar] = randevu_formu_dogrula($_POST, json_oku('randevular'));

        if (!$hatalar) {
            // dosya kilitliyken saati tekrar kontrol et (aynı anda iki kişi aynı saati almasın)
            $hata = json_guncelle('randevular', function (array &$randevular) use ($form, $kullanici) {
                [, $hatalar] = randevu_formu_dogrula($_POST, $randevular);
                if ($hatalar) return $hatalar[0];

                $randevular[] = [
                    'id' => yeni_id(),
                    'musteri_adi' => $form['musteri_adi'],
                    'telefon' => $form['telefon_temiz'],
                    'plaka' => $form['plaka'],
                    'arac' => $form['arac'],
                    'tarih' => $form['tarih'],
                    'saat' => $form['saat'],
                    'not' => $form['not'],
                    'durum' => 'bekliyor',
                    'kayit_id' => null,
                    'olusturan' => $kullanici['ad_soyad'],
                    'olusturma_tarihi' => simdi(),
                ];
                return null;
            });

            if ($hata) {
                $hatalar[] = $hata;
            } else {
                mesaj('Randevu eklendi: ' . tarih_goster($form['tarih'] . ' ' . $form['saat']));
                yonlendir('randevular.php?tarih=' . $form['tarih']);
            }
        }
        $secilen = gecerli_tarih($form['tarih']) ? $form['tarih'] : $secilen;
    }

    if ($islem === 'durum' || $islem === 'sil') {
        $id = $_POST['id'] ?? '';
        $yeniDurum = $_POST['durum'] ?? '';

        $hata = json_guncelle('randevular', function (array &$randevular) use ($id, $islem, $yeniDurum, $kullanici) {
            $i = index_bul($randevular, $id);
            if ($i === null) return 'Randevu bulunamadı.';

            if ($islem === 'sil') {
                if ($kullanici['rol'] !== 'yonetici') return 'Randevuyu sadece yönetici silebilir.';
                array_splice($randevular, $i, 1);
                return null;
            }

            if (!isset(RANDEVU_DURUMLARI[$yeniDurum]) || $yeniDurum === 'geldi') return 'Geçersiz durum.';
            if ($randevular[$i]['durum'] === 'geldi') return 'Araç geldi, servis kaydı açıldı; bu randevu değiştirilemez.';
            $randevular[$i]['durum'] = $yeniDurum;
            return null;
        });

        $hata ? mesaj($hata, 'hata') : mesaj($islem === 'sil' ? 'Randevu silindi.' : 'Randevu güncellendi.');
        yonlendir('randevular.php?tarih=' . $secilen);
    }
}

$randevular = json_oku('randevular');

// seçilen günün haftası (pazartesiden başlar)
$haftaBasi = strtotime('monday this week', strtotime($secilen));
$hafta = [];
for ($i = 0; $i < 7; $i++) {
    $gun = date('Y-m-d', strtotime("+$i days", $haftaBasi));
    $hafta[$gun] = 0;
}
foreach ($randevular as $r) {
    if (isset($hafta[$r['tarih']]) && $r['durum'] !== 'iptal') $hafta[$r['tarih']]++;
}

// seçilen günün randevuları saatlere göre
$gunun = [];
foreach ($randevular as $r) {
    if ($r['tarih'] === $secilen) $gunun[$r['saat']][] = $r;
}

// yaklaşan randevular (bugünden sonraki 14 gün)
$yaklasan = array_filter($randevular, function ($r) {
    return $r['durum'] === 'bekliyor' && $r['tarih'] >= date('Y-m-d') && $r['tarih'] <= date('Y-m-d', strtotime('+14 days'));
});
usort($yaklasan, function ($a, $b) {
    return strcmp($a['tarih'] . $a['saat'], $b['tarih'] . $b['saat']);
});
$yaklasan = array_slice($yaklasan, 0, 6);

$pazar = date('w', strtotime($secilen)) == 0;
$gecmisGun = $secilen < date('Y-m-d');

$baslik = 'Randevular';
$altBaslik = e((int)date('d', strtotime($secilen)) . ' ' . AYLAR[(int)date('n', strtotime($secilen))] . ' ' . date('Y', strtotime($secilen)) . ', ' . GUNLER[(int)date('w', strtotime($secilen))]);
require 'includes/ust.php';
?>

<div class="hafta-seridi">
    <a href="?tarih=<?= date('Y-m-d', strtotime('-7 days', $haftaBasi)) ?>" class="hafta-ok" title="Önceki hafta">&laquo;</a>
    <?php foreach ($hafta as $gun => $sayi): ?>
        <?php $t = strtotime($gun); ?>
        <a href="?tarih=<?= $gun ?>" class="hafta-gunu <?= $gun === $secilen ? 'secili' : '' ?> <?= $gun === date('Y-m-d') ? 'bugun' : '' ?> <?= date('w', $t) == 0 ? 'kapali' : '' ?>">
            <small><?= GUNLER_KISA[(int)date('w', $t)] ?></small>
            <strong><?= date('d', $t) ?></strong>
            <span><?= date('w', $t) == 0 ? 'Kapalı' : ($sayi ? $sayi . ' randevu' : 'Boş') ?></span>
        </a>
    <?php endforeach; ?>
    <a href="?tarih=<?= date('Y-m-d', strtotime('+7 days', $haftaBasi)) ?>" class="hafta-ok" title="Sonraki hafta">&raquo;</a>
    <a href="randevular.php" class="btn btn-acik btn-kucuk">Bugün</a>
</div>

<?php if ($hatalar): ?>
    <div class="uyari uyari-hata">
        <ul><?php foreach ($hatalar as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="iki-sutun randevu-duzeni">
    <section class="kart">
        <div class="kart-baslik">
            <h2><?= ikon('saat') ?> Günün saatleri</h2>
            <small class="soluk">Her saate en fazla <?= SAAT_BASINA_RANDEVU ?> araç</small>
        </div>

        <?php if ($pazar): ?>
            <p class="bos">Pazar günü servis kapalı.</p>
        <?php else: ?>
            <ul class="saat-listesi">
                <?php foreach (RANDEVU_SAATLERI as $saat): ?>
                    <?php
                    $liste = $gunun[$saat] ?? [];
                    $aktifSayi = count(array_filter($liste, function ($r) { return $r['durum'] !== 'iptal'; }));
                    ?>
                    <li class="<?= $aktifSayi >= SAAT_BASINA_RANDEVU ? 'dolu' : '' ?>">
                        <span class="saat-kutu"><?= $saat ?></span>
                        <div class="saat-icerik">
                            <?php if (!$liste): ?>
                                <span class="soluk">Boş</span>
                            <?php endif; ?>
                            <?php foreach ($liste as $r): ?>
                                <div class="randevu-kart durum-<?= $r['durum'] ?>">
                                    <div>
                                        <b><?= e($r['musteri_adi']) ?></b>
                                        <span class="rozet rozet-<?= RANDEVU_DURUMLARI[$r['durum']]['renk'] ?>"><?= RANDEVU_DURUMLARI[$r['durum']]['ad'] ?></span><br>
                                        <small class="soluk"><span class="plaka"><?= e($r['plaka']) ?></span> <?= e($r['arac']) ?> &middot; <?= e($r['telefon']) ?></small>
                                        <?php if ($r['not']): ?><br><small><?= e($r['not']) ?></small><?php endif; ?>
                                    </div>
                                    <div class="randevu-islemleri">
                                        <?php if ($r['durum'] === 'geldi' && $r['kayit_id']): ?>
                                            <a href="kayit.php?id=<?= e($r['kayit_id']) ?>" class="btn btn-kucuk btn-acik">Kayda git</a>
                                        <?php elseif ($yetkili && $r['durum'] === 'bekliyor'): ?>
                                            <a href="kayit_ekle.php?randevu=<?= e($r['id']) ?>" class="btn btn-kucuk btn-yesil" title="Araç geldi, servis kaydı aç"><?= ikon('onay', 14) ?> Geldi</a>
                                            <form method="post" class="satir-form">
                                                <?= csrf_alani() ?>
                                                <input type="hidden" name="islem" value="durum">
                                                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                                <button name="durum" value="gelmedi" class="btn btn-kucuk btn-acik">Gelmedi</button>
                                                <button name="durum" value="iptal" class="btn btn-kucuk btn-acik" onclick="return confirm('Randevu iptal edilsin mi?')">İptal et</button>
                                            </form>
                                        <?php elseif ($yetkili && $r['durum'] !== 'geldi'): ?>
                                            <form method="post" class="satir-form">
                                                <?= csrf_alani() ?>
                                                <input type="hidden" name="islem" value="durum">
                                                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                                <button name="durum" value="bekliyor" class="btn btn-kucuk btn-acik">Geri al</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($kullanici['rol'] === 'yonetici' && $r['durum'] !== 'geldi'): ?>
                                            <form method="post" class="satir-form" onsubmit="return confirm('Randevu silinsin mi?')">
                                                <?= csrf_alani() ?>
                                                <input type="hidden" name="islem" value="sil">
                                                <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                                <button class="btn-x" title="Sil"><?= ikon('sil', 15) ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <div>
        <?php if ($yetkili): ?>
            <form method="post" class="kart">
                <?= csrf_alani() ?>
                <input type="hidden" name="islem" value="ekle">
                <h2><?= ikon('arti') ?> Yeni Randevu</h2>
                <label>Müşteri adı * <input name="musteri_adi" value="<?= e($form['musteri_adi']) ?>" required></label>
                <label>Telefon * <input name="telefon" value="<?= e($form['telefon']) ?>" placeholder="05XX XXX XX XX" required></label>
                <div class="izgara-2">
                    <label>Plaka * <input name="plaka" value="<?= e($form['plaka']) ?>" required></label>
                    <label>Araç <input name="arac" value="<?= e($form['arac']) ?>" placeholder="Renault Clio"></label>
                    <label>Tarih * <input type="date" name="tarih" value="<?= e($form['tarih']) ?>" min="<?= date('Y-m-d') ?>" required></label>
                    <label>Randevu saati *
                        <select name="saat" required>
                            <option value="">Saat seçin</option>
                            <?php foreach (RANDEVU_SAATLERI as $saat): ?>
                                <?php
                                $dolu = count(array_filter($gunun[$saat] ?? [], function ($r) { return $r['durum'] !== 'iptal'; })) >= SAAT_BASINA_RANDEVU;
                                ?>
                                <option value="<?= $saat ?>" <?= $form['saat'] === $saat ? 'selected' : '' ?> <?= $dolu && $form['tarih'] === $secilen ? 'disabled' : '' ?>>
                                    <?= $saat ?><?= $dolu && $form['tarih'] === $secilen ? ' (dolu)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <label>Not <input name="not" value="<?= e($form['not']) ?>" placeholder="örn. Periyodik bakım"></label>
                <button class="btn btn-tam">Randevu Ekle</button>
            </form>
        <?php endif; ?>

        <section class="kart">
            <h2><?= ikon('takvim') ?> Yaklaşan randevular</h2>
            <?php if (!$yaklasan): ?>
                <p class="bos">Yaklaşan randevu yok.</p>
            <?php else: ?>
                <ul class="randevu-mini">
                    <?php foreach ($yaklasan as $r): ?>
                        <li>
                            <a href="?tarih=<?= $r['tarih'] ?>" class="saat-kutu tarihli">
                                <small><?= date('d.m', strtotime($r['tarih'])) ?></small><?= e($r['saat']) ?>
                            </a>
                            <span><b><?= e($r['musteri_adi']) ?></b><small><?= e($r['plaka']) ?> &middot; <?= e($r['not'] ?: $r['arac']) ?></small></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php require 'includes/alt.php'; ?>
