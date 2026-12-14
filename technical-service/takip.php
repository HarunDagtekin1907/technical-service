<?php
// müşteri sayfası, giriş gerekmez
// takip kodu + telefonun son 4 hanesi ile kayıt bulunur
// onay bekleyen kayıtta müşteri maliyeti buradan onaylayabilir veya reddedebilir
require 'includes/baslat.php';
$kullanici = aktif_kullanici();

function kaydi_bul(string $kod, string $son4)
{
    foreach (json_oku('kayitlar') as $k) {
        if ($k['takip_kodu'] === $kod && substr($k['telefon'], -4) === $son4) {
            return $k;
        }
    }
    return null;
}

// ---------- müşteri onayı / reddi ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $kod = strtoupper(trim($_POST['kod'] ?? ''));
    $son4 = sadece_rakam($_POST['tel'] ?? '');
    $karar = $_POST['karar'] ?? '';
    $musteriNotu = trim($_POST['musteri_notu'] ?? '');

    $hata = json_guncelle('kayitlar', function (array &$kayitlar) use ($kod, $son4, $karar, $musteriNotu) {
        // kodu ve telefonu tekrar kontrol et, sadece formdaki id'ye güvenme
        foreach ($kayitlar as &$k) {
            if ($k['takip_kodu'] !== $kod || substr($k['telefon'], -4) !== $son4) continue;

            $musteri = ['id' => 'musteri', 'ad_soyad' => $k['musteri_adi'], 'rol' => 'musteri'];
            $hedef = $karar === 'onayla' ? 'onarimda' : 'iptal';
            $not = $karar === 'onayla'
                ? 'Müşteri maliyeti takip sayfasından onayladı.'
                : 'Müşteri maliyeti takip sayfasından reddetti.';
            if ($musteriNotu !== '') $not .= ' Müşteri notu: ' . mb_substr($musteriNotu, 0, 300);

            $hata = gecis_kontrol($k, $hedef, $musteri, $not);
            if ($hata) return $hata;

            $eski = $k['durum'];
            $k['durum'] = $hedef;
            gecmise_ekle($k, $musteri, 'Durum değişti', $not, $eski, $hedef);
            return null;
        }
        return 'Bu bilgilerle eşleşen bir servis kaydı bulunamadı.';
    });

    if ($hata) {
        mesaj($hata, 'hata');
    } elseif ($karar === 'onayla') {
        mesaj('Teşekkürler! Onayınız alındı, aracınızın onarımına başlanacak.');
    } else {
        mesaj('Kararınız kaydedildi. Aracınızı servisimizden teslim alabilirsiniz.');
    }
    yonlendir('takip.php?kod=' . urlencode($kod) . '&tel=' . urlencode($son4));
}

// ---------- sorgulama ----------
$kod = strtoupper(trim($_GET['kod'] ?? ''));
$son4 = sadece_rakam($_GET['tel'] ?? '');
$k = null;
$hata = '';

if ($kod !== '') {
    if (strlen($son4) !== 4) {
        $hata = 'Lütfen telefon numaranızın son 4 hanesini girin.';
    } else {
        $k = kaydi_bul($kod, $son4);
        if (!$k) $hata = 'Bu bilgilerle eşleşen bir servis kaydı bulunamadı.';
    }
}

$baslik = 'Araç Takip';
$altBaslik = 'Aracınızın servisteki durumunu görün';
require 'includes/ust.php';
?>

<div class="takip-ust kart">
    <span class="takip-ikon"><?= ikon('arac', 30) ?></span>
    <h2>Aracım ne durumda?</h2>
    <p class="soluk">Servisten aldığınız takip kodunu ve telefonunuzun son 4 hanesini girin.</p>

    <form method="get" class="takip-formu" id="takipFormu">
        <input name="kod" id="takipKodu" value="<?= e($kod) ?>" placeholder="TS-XXXXXX" maxlength="9" required autocomplete="off">
        <input name="tel" value="<?= e($son4) ?>" placeholder="Son 4 hane" maxlength="4" class="kisa" required>
        <button class="btn"><?= ikon('ara', 16) ?> Sorgula</button>
    </form>

    <?php if ($hata): ?>
        <div class="uyari uyari-hata"><?= e($hata) ?></div>
    <?php endif; ?>
</div>

<?php if ($k): ?>
    <?php
    $maliyet = maliyet_hesapla($k);
    $simdiki = array_search($k['durum'], ANA_YOL);
    ?>
    <div class="kart">
        <div class="takip-arac">
            <div>
                <h2><span class="plaka"><?= e($k['plaka']) ?></span> <?= e($k['marka'] . ' ' . $k['model']) ?></h2>
                <p class="soluk">
                    Sayın <?= e($k['musteri_adi']) ?> &middot; Kayıt <?= e($k['kayit_no']) ?>
                    &middot; Giriş <?= tarih_goster($k['olusturma_tarihi']) ?>
                </p>
            </div>
            <?= durum_rozeti($k['durum']) ?>
        </div>

        <ol class="adimlar">
            <?php foreach (ANA_YOL as $n => $adim): ?>
                <?php
                $sinif = '';
                if ($k['durum'] !== 'iptal') {
                    if ($n < $simdiki) $sinif = 'bitti';
                    if ($n === $simdiki) $sinif = 'simdi';
                }
                ?>
                <li class="<?= $sinif ?>"><span><?= $sinif === 'bitti' ? '✓' : $n + 1 ?></span><?= durum_adi($adim) ?></li>
            <?php endforeach; ?>
        </ol>

        <?php if ($k['durum'] === 'hazir'): ?>
            <div class="uyari uyari-basari"><b>Aracınız hazır!</b> Gelip teslim alabilirsiniz.</div>
        <?php elseif ($k['durum'] === 'iptal'): ?>
            <div class="uyari uyari-hata">Bu servis kaydı iptal edildi.</div>
        <?php endif; ?>
    </div>

    <?php if ($k['durum'] === 'onay_bekliyor'): ?>
        <!-- müşteri onayı -->
        <form method="post" class="kart onay-kutusu">
            <?= csrf_alani() ?>
            <input type="hidden" name="kod" value="<?= e($k['takip_kodu']) ?>">
            <input type="hidden" name="tel" value="<?= e($son4) ?>">

            <div class="onay-ust">
                <span class="ozet-ikon turuncu"><?= ikon('uyari', 22) ?></span>
                <div>
                    <h2>Onayınız bekleniyor</h2>
                    <p class="soluk">Teknisyenimiz aracınızı inceledi. Aşağıdaki maliyeti onaylarsanız onarıma başlayacağız.</p>
                </div>
                <div class="onay-tutar"><small>Toplam</small><strong><?= para($maliyet['toplam']) ?></strong></div>
            </div>

            <label>Notunuz (isteğe bağlı)
                <textarea name="musteri_notu" rows="2" maxlength="300" placeholder="Servise iletmek istediğiniz bir not varsa yazın"></textarea>
            </label>

            <div class="onay-butonlari">
                <button name="karar" value="onayla" class="btn btn-yesil"
                        onclick="return confirm('Maliyeti onaylıyor musunuz?')"><?= ikon('onay', 16) ?> Onaylıyorum, onarıma başlayın</button>
                <button name="karar" value="reddet" class="btn btn-tehlike-acik"
                        onclick="return confirm('Onarımı reddetmek istediğinize emin misiniz?')"><?= ikon('carpi', 16) ?> Onarım istemiyorum</button>
            </div>
        </form>
    <?php endif; ?>

    <div class="iki-sutun">
        <section class="kart">
            <h2>Maliyet</h2>
            <?php if ($maliyet['toplam'] <= 0): ?>
                <p class="bos">Maliyet, arıza tespitinden sonra burada görünecek.</p>
            <?php else: ?>
                <table class="tablo">
                    <thead><tr><th>Kalem</th><th class="sag">Miktar</th><th class="sag">Tutar</th></tr></thead>
                    <tbody>
                    <?php foreach ($k['parcalar'] as $p): ?>
                        <tr>
                            <td><?= e($p['ad']) ?></td>
                            <td class="sag"><?= $p['adet'] ?> x <?= para($p['birim_fiyat']) ?></td>
                            <td class="sag"><?= para($p['adet'] * $p['birim_fiyat']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php foreach ($k['iscilik'] as $is): ?>
                        <tr>
                            <td>İşçilik: <?= e($is['aciklama']) ?></td>
                            <td class="sag"><?= str_replace('.', ',', (string)$is['saat']) ?> saat x <?= para($is['ucret']) ?></td>
                            <td class="sag"><?= para($is['saat'] * $is['ucret']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <table class="tablo toplamlar">
                    <tr><td>Parçalar</td><td class="sag"><?= para($maliyet['parca']) ?></td></tr>
                    <tr><td>İşçilik</td><td class="sag"><?= para($maliyet['iscilik']) ?></td></tr>
                    <tr><td>KDV (%<?= $maliyet['kdv_orani'] ?>)</td><td class="sag"><?= para($maliyet['kdv']) ?></td></tr>
                    <tr class="genel"><td>GENEL TOPLAM</td><td class="sag"><?= para($maliyet['toplam']) ?></td></tr>
                </table>
            <?php endif; ?>
        </section>

        <section class="kart">
            <h2>Süreç</h2>
            <ul class="zaman-cizelgesi">
                <?php foreach (array_reverse($k['gecmis']) as $g): ?>
                    <?php if (!$g['yeni']) continue; // personelin iç notlarını müşteriye gösterme ?>
                    <li class="durum-satiri">
                        <div class="zc-ust"><?= durum_rozeti($g['yeni']) ?><?= $g['rol'] === 'musteri' ? ' <small class="soluk">(sizin kararınız)</small>' : '' ?></div>
                        <?php if ($g['not']): ?><p><?= nl2br(e($g['not'])) ?></p><?php endif; ?>
                        <small class="soluk"><?= tarih_goster($g['tarih']) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
<?php endif; ?>

<?php require 'includes/alt.php'; ?>
