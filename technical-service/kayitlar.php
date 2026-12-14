<?php
// servis kayıtları listesi: arama, filtreleme, sıralama, sayfalama
require 'includes/baslat.php';
$kullanici = giris_gerekli();

$tumKayitlar = json_oku('kayitlar');

$filtre = [];
foreach (['ara', 'seri_no', 'telefon', 'musteri', 'takip_kodu', 'durum', 'baslangic', 'bitis', 'teknisyen'] as $anahtar) {
    $filtre[$anahtar] = trim($_GET[$anahtar] ?? '');
}

$kayitlar = kayitlari_filtrele($tumKayitlar, $filtre, $kullanici);

$siralama = $_GET['sirala'] ?? 'yeni';
if (!isset(SIRALAMALAR[$siralama])) $siralama = 'yeni';
$kayitlar = kayitlari_sirala($kayitlar, $siralama);

$filtreVar = implode('', $filtre) !== '';
$detayAcik = $filtre['seri_no'] . $filtre['telefon'] . $filtre['musteri'] . $filtre['takip_kodu']
    . $filtre['baslangic'] . $filtre['bitis'] . $filtre['teknisyen'] !== '';

// sayfa başına 10 kayıt
$sayfaBasina = 10;
$bulunan = count($kayitlar);
$sayfaSayisi = max(1, (int)ceil($bulunan / $sayfaBasina));
$sayfaNo = min($sayfaSayisi, max(1, (int)($_GET['sayfa'] ?? 1)));
$kayitlar = array_slice($kayitlar, ($sayfaNo - 1) * $sayfaBasina, $sayfaBasina);

// üstteki durum sekmeleri için sayılar
$sayilar = array_fill_keys(array_keys(DURUMLAR), 0);
foreach ($tumKayitlar as $k) {
    $sayilar[$k['durum']]++;
}

$baslik = 'Servis Kayıtları';
$altBaslik = 'Toplam ' . count($tumKayitlar) . ' kayıt';
require 'includes/ust.php';
?>

<div class="durum-sekmeleri">
    <a href="kayitlar.php" class="<?= $filtre['durum'] === '' ? 'secili' : '' ?>">Hepsi <b><?= count($tumKayitlar) ?></b></a>
    <?php foreach (DURUMLAR as $kod => $d): ?>
        <a href="?durum=<?= $kod ?>" class="<?= $filtre['durum'] === $kod ? 'secili' : '' ?>">
            <i style="background: <?= $d['hex'] ?>"></i><?= $d['ad'] ?> <b><?= $sayilar[$kod] ?></b>
        </a>
    <?php endforeach; ?>
</div>

<form method="get" class="kart filtre" id="filtreFormu">
    <div class="filtre-satiri">
        <div class="arama-kutusu">
            <?= ikon('ara') ?>
            <input type="search" name="ara" value="<?= e($filtre['ara']) ?>"
                   placeholder="Kayıt no, takip kodu, müşteri, telefon, seri no, plaka ara...">
        </div>
        <select name="durum">
            <option value="">Tüm durumlar</option>
            <option value="acik" <?= $filtre['durum'] === 'acik' ? 'selected' : '' ?>>Sadece açık kayıtlar</option>
            <?php foreach (DURUMLAR as $kod => $d): ?>
                <option value="<?= $kod ?>" <?= $filtre['durum'] === $kod ? 'selected' : '' ?>><?= $d['ad'] ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sirala" id="siralamaSec" title="Sıralama">
            <?php foreach (SIRALAMALAR as $kod => $ad): ?>
                <option value="<?= $kod ?>" <?= $siralama === $kod ? 'selected' : '' ?>><?= $ad ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn">Ara</button>
        <?php if ($filtreVar): ?>
            <a href="kayitlar.php" class="btn btn-acik">Temizle</a>
        <?php endif; ?>
        <?php if ($kullanici['rol'] !== 'teknisyen'): ?>
            <a href="kayit_ekle.php" class="btn btn-yesil sag-buton"><?= ikon('arti', 16) ?> Yeni Kayıt</a>
        <?php endif; ?>
    </div>

    <details <?= $detayAcik ? 'open' : '' ?>>
        <summary>Detaylı filtreler</summary>
        <div class="izgara-4">
            <label>Seri / Şasi no <input name="seri_no" value="<?= e($filtre['seri_no']) ?>"></label>
            <label>Telefon <input name="telefon" value="<?= e($filtre['telefon']) ?>"></label>
            <label>Müşteri adı <input name="musteri" value="<?= e($filtre['musteri']) ?>"></label>
            <label>Takip kodu <input name="takip_kodu" value="<?= e($filtre['takip_kodu']) ?>" placeholder="TS-..."></label>
            <label>Başlangıç <input type="date" name="baslangic" value="<?= e($filtre['baslangic']) ?>"></label>
            <label>Bitiş <input type="date" name="bitis" value="<?= e($filtre['bitis']) ?>"></label>
            <label>Teknisyen
                <select name="teknisyen">
                    <option value="">Hepsi</option>
                    <?php if ($kullanici['rol'] === 'teknisyen'): ?>
                        <option value="bana" <?= $filtre['teknisyen'] === 'bana' ? 'selected' : '' ?>>Bana atananlar</option>
                    <?php endif; ?>
                    <option value="atanmamis" <?= $filtre['teknisyen'] === 'atanmamis' ? 'selected' : '' ?>>Atanmamış</option>
                    <?php foreach (teknisyenler() as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $filtre['teknisyen'] === $t['id'] ? 'selected' : '' ?>><?= e($t['ad_soyad']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
    </details>

    <!-- kayıtlı filtreler localStorage'da tutuluyor (app.js) -->
    <div class="kayitli-filtreler">
        <span id="sonArama"></span>
        <span id="kayitliFiltreler"></span>
        <?php if ($filtreVar): ?>
            <span class="filtre-kaydet">
                <input id="filtreAdi" placeholder="Filtre adı" maxlength="30">
                <button type="button" class="btn btn-kucuk btn-acik" id="filtreKaydetBtn"><?= ikon('yildiz', 14) ?> Bu filtreyi kaydet</button>
            </span>
        <?php endif; ?>
    </div>
</form>

<div class="liste-ust">
    <span><strong><?= $bulunan ?></strong> kayıt bulundu<?= $sayfaSayisi > 1 ? ' &middot; sayfa ' . $sayfaNo . ' / ' . $sayfaSayisi : '' ?></span>
    <label class="satir-secenek"><input type="checkbox" id="sadeceYildizli"> Sadece yıldızlılar</label>
</div>

<div class="kart tablo-kap">
    <table class="tablo" id="kayitTablosu">
        <thead>
        <tr>
            <th></th>
            <th>Kayıt</th>
            <th>Müşteri</th>
            <th>Araç</th>
            <th>Durum</th>
            <th>Teknisyen</th>
            <th class="sag">Tutar</th>
            <th>Tarih</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($kayitlar as $k): ?>
            <?php $maliyet = maliyet_hesapla($k); ?>
            <tr data-id="<?= $k['id'] ?>" class="tiklanir" data-link="kayit.php?id=<?= $k['id'] ?>">
                <td><button type="button" class="yildiz" data-id="<?= $k['id'] ?>" title="Yıldızla">☆</button></td>
                <td>
                    <a href="kayit.php?id=<?= $k['id'] ?>"><strong><?= e($k['kayit_no']) ?></strong></a><br>
                    <code><?= e($k['takip_kodu']) ?></code>
                </td>
                <td><?= e($k['musteri_adi']) ?><br><small class="soluk"><?= e($k['telefon']) ?></small></td>
                <td>
                    <span class="plaka"><?= e($k['plaka']) ?></span><br>
                    <small class="soluk"><?= e($k['marka'] . ' ' . $k['model']) ?></small>
                </td>
                <td><?= durum_rozeti($k['durum']) ?></td>
                <td>
                    <?php if ($k['teknisyen_id']): ?>
                        <span class="kisi"><span class="avatar kucuk"><?= e(bas_harfler(kullanici_adi($k['teknisyen_id']))) ?></span><?= e(kullanici_adi($k['teknisyen_id'])) ?></span>
                    <?php else: ?>
                        <span class="soluk">Atanmamış</span>
                    <?php endif; ?>
                </td>
                <td class="sag"><?= $maliyet['toplam'] > 0 ? para($maliyet['toplam']) : '<span class="soluk">-</span>' ?></td>
                <td>
                    <small><?= tarih_goster($k['olusturma_tarihi']) ?></small><br>
                    <small class="soluk"><?= serviste_gecen_gun($k) ?> gün</small>
                </td>
            </tr>
        <?php endforeach; ?>

        <?php if (!$tumKayitlar): ?>
            <tr><td colspan="8" class="bos">Henüz servis kaydı yok. İlk kaydı eklemek için "Yeni Kayıt" butonuna tıklayın.</td></tr>
        <?php elseif (!$kayitlar): ?>
            <tr><td colspan="8" class="bos">Uygun kayıt bulunamadı. Filtreleri değiştirmeyi deneyin.</td></tr>
        <?php endif; ?>
        <tr id="yildizYok" class="gizli"><td colspan="8" class="bos">Bu listede yıldızlı kaydınız yok.</td></tr>
        </tbody>
    </table>
</div>

<?php if ($sayfaSayisi > 1): ?>
    <nav class="sayfalama">
        <?php if ($sayfaNo > 1): ?>
            <a href="<?= e(sayfa_linki(['sayfa' => $sayfaNo - 1])) ?>">&laquo; Önceki</a>
        <?php endif; ?>
        <?php for ($s = 1; $s <= $sayfaSayisi; $s++): ?>
            <a href="<?= e(sayfa_linki(['sayfa' => $s])) ?>" class="<?= $s === $sayfaNo ? 'secili' : '' ?>"><?= $s ?></a>
        <?php endfor; ?>
        <?php if ($sayfaNo < $sayfaSayisi): ?>
            <a href="<?= e(sayfa_linki(['sayfa' => $sayfaNo + 1])) ?>">Sonraki &raquo;</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>

<?php require 'includes/alt.php'; ?>
