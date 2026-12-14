<?php
// panel: özet kartlar + grafikler
require 'includes/baslat.php';
$kullanici = giris_gerekli();

$kayitlar = json_oku('kayitlar');
$randevular = json_oku('randevular');
$bugun = date('Y-m-d');
$buAy = date('Y-m');

// ---------- özet sayılar ----------
$acik = 0;
$onayBekleyen = 0;
$hazir = 0;
$buAyCiro = 0;
$buAyTeslim = 0;
$acikDurumlar = [];

foreach ($kayitlar as $k) {
    if (!in_array($k['durum'], KAPALI_DURUMLAR)) {
        $acik++;
        $acikDurumlar[$k['durum']] = ($acikDurumlar[$k['durum']] ?? 0) + 1;
    }
    if ($k['durum'] === 'onay_bekliyor') $onayBekleyen++;
    if ($k['durum'] === 'hazir') $hazir++;
    if ($k['durum'] === 'teslim_edildi' && substr($k['guncelleme_tarihi'], 0, 7) === $buAy) {
        $buAyCiro += maliyet_hesapla($k)['toplam'];
        $buAyTeslim++;
    }
}

$bugunkuRandevular = array_filter($randevular, function ($r) use ($bugun) {
    return $r['tarih'] === $bugun && $r['durum'] !== 'iptal';
});
usort($bugunkuRandevular, function ($a, $b) {
    return strcmp($a['saat'], $b['saat']);
});

// ---------- açık kayıtların durum dağılımı (halka grafik) ----------
$halka = [];
$baslangic = 0;
foreach (DURUMLAR as $kod => $d) {
    if (empty($acikDurumlar[$kod])) continue;
    $yuzde = $acikDurumlar[$kod] / $acik * 100;
    $halka[] = $d['hex'] . ' ' . round($baslangic, 2) . '% ' . round($baslangic + $yuzde, 2) . '%';
    $baslangic += $yuzde;
}
$halkaCss = $halka ? 'conic-gradient(' . implode(', ', $halka) . ')' : 'var(--cizgi)';

// ---------- son 6 ayın cirosu (çubuk grafik) ----------
$aylar = [];
for ($i = 5; $i >= 0; $i--) {
    $ay = date('Y-m', strtotime("first day of -$i month"));
    $aylar[$ay] = 0;
}
foreach ($kayitlar as $k) {
    $ay = substr($k['guncelleme_tarihi'], 0, 7);
    if ($k['durum'] === 'teslim_edildi' && isset($aylar[$ay])) {
        $aylar[$ay] += maliyet_hesapla($k)['toplam'];
    }
}
$enYuksekAy = max(1, max($aylar));

// ---------- teknisyen iş yükü ----------
$isYuku = [];
foreach (teknisyenler() as $t) {
    $isYuku[$t['id']] = ['ad' => $t['ad_soyad'], 'sayi' => 0];
}
foreach ($kayitlar as $k) {
    if (!in_array($k['durum'], KAPALI_DURUMLAR) && isset($isYuku[$k['teknisyen_id'] ?? ''])) {
        $isYuku[$k['teknisyen_id']]['sayi']++;
    }
}
uasort($isYuku, function ($a, $b) {
    return $b['sayi'] <=> $a['sayi'];
});
$enYogun = max(1, max(array_column($isYuku, 'sayi') ?: [0]));

// ---------- en çok kullanılan parçalar ----------
$parcaKullanim = [];
foreach ($kayitlar as $k) {
    if ($k['durum'] === 'iptal') continue;
    foreach ($k['parcalar'] as $p) {
        $parcaKullanim[$p['ad']] = ($parcaKullanim[$p['ad']] ?? 0) + $p['adet'];
    }
}
arsort($parcaKullanim);
$parcaKullanim = array_slice($parcaKullanim, 0, 5, true);
$enCokParca = max(1, max($parcaKullanim ?: [0]));

// ---------- son hareketler ----------
$hareketler = [];
foreach ($kayitlar as $k) {
    foreach ($k['gecmis'] as $g) {
        $hareketler[] = $g + ['kayit_id' => $k['id'], 'kayit_no' => $k['kayit_no'], 'plaka' => $k['plaka']];
    }
}
usort($hareketler, function ($a, $b) {
    return strcmp($b['tarih'], $a['tarih']);
});
$hareketler = array_slice($hareketler, 0, 7);

// teknisyene kendi işleri
$benimIslerim = [];
if ($kullanici['rol'] === 'teknisyen') {
    foreach ($kayitlar as $k) {
        if ($k['teknisyen_id'] === $kullanici['id'] && !in_array($k['durum'], KAPALI_DURUMLAR)) {
            $benimIslerim[] = $k;
        }
    }
}

$baslik = 'Panel';
$altBaslik = e(date('d') . ' ' . AYLAR[(int)date('n')] . ' ' . date('Y') . ', ' . GUNLER[(int)date('w')]);
require 'includes/ust.php';
?>

<div class="ozet-kartlar">
    <a href="kayitlar.php?durum=acik" class="ozet-kart">
        <span class="ozet-ikon mavi"><?= ikon('anahtar', 20) ?></span>
        <span><small>Açık kayıtlar</small><strong><?= $acik ?></strong></span>
    </a>
    <a href="kayitlar.php?durum=onay_bekliyor" class="ozet-kart">
        <span class="ozet-ikon turuncu"><?= ikon('saat', 20) ?></span>
        <span><small>Onay bekleyen</small><strong><?= $onayBekleyen ?></strong></span>
    </a>
    <a href="kayitlar.php?durum=hazir" class="ozet-kart">
        <span class="ozet-ikon yesil"><?= ikon('onay', 20) ?></span>
        <span><small>Teslime hazır</small><strong><?= $hazir ?></strong></span>
    </a>
    <a href="randevular.php" class="ozet-kart">
        <span class="ozet-ikon mor"><?= ikon('takvim', 20) ?></span>
        <span><small>Bugünkü randevular</small><strong><?= count($bugunkuRandevular) ?></strong></span>
    </a>
    <?php if ($kullanici['rol'] === 'yonetici'): ?>
        <div class="ozet-kart">
            <span class="ozet-ikon camgobegi"><?= ikon('grafik', 20) ?></span>
            <span><small>Bu ayın cirosu</small><strong><?= para_kisa($buAyCiro) ?></strong></span>
        </div>
    <?php else: ?>
        <div class="ozet-kart">
            <span class="ozet-ikon camgobegi"><?= ikon('arac', 20) ?></span>
            <span><small>Bu ay teslim edilen</small><strong><?= $buAyTeslim ?></strong></span>
        </div>
    <?php endif; ?>
</div>

<div class="panel-izgara">
    <section class="kart">
        <div class="kart-baslik">
            <h2>Açık kayıtların durumu</h2>
            <a href="kayitlar.php?durum=acik" class="kucuk-link">Tümü</a>
        </div>
        <div class="halka-alani">
            <div class="halka" style="background: <?= $halkaCss ?>">
                <div class="halka-orta"><strong><?= $acik ?></strong><small>açık kayıt</small></div>
            </div>
            <ul class="aciklama-listesi">
                <?php foreach (DURUMLAR as $kod => $d): ?>
                    <?php if (in_array($kod, KAPALI_DURUMLAR)) continue; ?>
                    <li>
                        <a href="kayitlar.php?durum=<?= $kod ?>">
                            <i style="background: <?= $d['hex'] ?>"></i><?= $d['ad'] ?>
                            <b><?= $acikDurumlar[$kod] ?? 0 ?></b>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <section class="kart">
        <div class="kart-baslik">
            <h2>Son 6 ayın cirosu</h2>
            <small class="soluk">KDV dahil</small>
        </div>
        <div class="cubuk-grafik">
            <?php foreach ($aylar as $ay => $tutar): ?>
                <div class="cubuk-sutun" title="<?= e(para($tutar)) ?>">
                    <span class="cubuk-deger"><?= $tutar > 0 ? number_format($tutar / 1000, 1, ',', '.') . 'K' : '0' ?></span>
                    <div class="cubuk" style="height: <?= max(2, round($tutar / $enYuksekAy * 100)) ?>%"></div>
                    <span class="cubuk-etiket"><?= AYLAR_KISA[(int)substr($ay, 5, 2)] . ' ' . substr($ay, 2, 2) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="kart">
        <div class="kart-baslik">
            <h2>Teknisyen iş yükü</h2>
            <small class="soluk">Açık kayıt sayısı</small>
        </div>
        <ul class="yatay-cubuklar">
            <?php foreach ($isYuku as $id => $t): ?>
                <li>
                    <span class="yc-ad"><span class="avatar kucuk"><?= e(bas_harfler($t['ad'])) ?></span><?= e($t['ad']) ?></span>
                    <span class="yc-cubuk"><i style="width: <?= round($t['sayi'] / $enYogun * 100) ?>%"></i></span>
                    <b><?= $t['sayi'] ?></b>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="kart">
        <div class="kart-baslik">
            <h2>En çok kullanılan parçalar</h2>
            <small class="soluk">Toplam adet</small>
        </div>
        <?php if (!$parcaKullanim): ?>
            <p class="bos">Henüz parça kullanılmadı.</p>
        <?php else: ?>
            <ul class="yatay-cubuklar">
                <?php foreach ($parcaKullanim as $ad => $adet): ?>
                    <li>
                        <span class="yc-ad"><?= e($ad) ?></span>
                        <span class="yc-cubuk yesil"><i style="width: <?= round($adet / $enCokParca * 100) ?>%"></i></span>
                        <b><?= $adet ?></b>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="kart">
        <div class="kart-baslik">
            <h2>Bugünkü randevular</h2>
            <a href="randevular.php" class="kucuk-link">Takvime git</a>
        </div>
        <?php if (!$bugunkuRandevular): ?>
            <p class="bos">Bugün randevu yok.</p>
        <?php else: ?>
            <ul class="randevu-mini">
                <?php foreach ($bugunkuRandevular as $r): ?>
                    <li>
                        <span class="saat-kutu"><?= e($r['saat']) ?></span>
                        <span><b><?= e($r['musteri_adi']) ?></b><small><?= e($r['plaka']) ?> &middot; <?= e($r['arac']) ?></small></span>
                        <span class="rozet rozet-<?= RANDEVU_DURUMLARI[$r['durum']]['renk'] ?>"><?= RANDEVU_DURUMLARI[$r['durum']]['ad'] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="kart">
        <div class="kart-baslik">
            <h2><?= $benimIslerim ? 'Bana atanan işler' : 'Son hareketler' ?></h2>
        </div>
        <?php if ($benimIslerim): ?>
            <ul class="hareket-listesi">
                <?php foreach ($benimIslerim as $k): ?>
                    <li>
                        <a href="kayit.php?id=<?= $k['id'] ?>"><b><?= e($k['kayit_no']) ?></b> &middot; <?= e($k['plaka']) ?></a>
                        <?= durum_rozeti($k['durum']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <ul class="hareket-listesi">
                <?php foreach ($hareketler as $h): ?>
                    <li>
                        <span class="avatar kucuk"><?= e(bas_harfler($h['kullanici'])) ?></span>
                        <span class="hareket-metin">
                            <b><?= e($h['kullanici']) ?></b> &middot; <span><?= e($h['islem']) ?></span>
                            <?= $h['yeni'] ? durum_rozeti($h['yeni']) : '' ?><br>
                            <small><a href="kayit.php?id=<?= $h['kayit_id'] ?>"><?= e($h['kayit_no']) ?></a> &middot; <?= tarih_goster($h['tarih']) ?></small>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require 'includes/alt.php'; ?>
