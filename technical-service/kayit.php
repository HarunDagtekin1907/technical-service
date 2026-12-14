<?php
// servis kaydı detayı: süreç adımları, parça, işçilik, geçmiş
require 'includes/baslat.php';
$kullanici = giris_gerekli();

$id = $_GET['id'] ?? '';
$geriAdres = 'kayit.php?id=' . urlencode($id);

// ---------- form işlemleri ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $islem = $_POST['islem'] ?? '';

    $hata = json_guncelle('kayitlar', function (array &$kayitlar) use ($id, $islem, $kullanici) {
        $i = index_bul($kayitlar, $id);
        if ($i === null) return 'Kayıt bulunamadı.';

        $k = &$kayitlar[$i];
        $kapali = in_array($k['durum'], KAPALI_DURUMLAR);

        // durum değiştirme
        if ($islem === 'durum') {
            $hedef = $_POST['hedef'] ?? '';
            $not = trim($_POST['not'] ?? '');

            $hata = gecis_kontrol($k, $hedef, $kullanici, $not);
            if ($hata) return $hata;

            // teknisyen arıza tespitine başlarken kayıt otomatik ona atanır
            if ($kullanici['rol'] === 'teknisyen' && !$k['teknisyen_id']) {
                $k['teknisyen_id'] = $kullanici['id'];
            }

            $eski = $k['durum'];
            $k['durum'] = $hedef;
            gecmise_ekle($k, $kullanici, 'Durum değişti', $not, $eski, $hedef);
            mesaj('Durum "' . durum_adi($hedef) . '" olarak değiştirildi.');
            return null;
        }

        if ($islem === 'ustlen') {
            if ($kullanici['rol'] !== 'teknisyen' || $kapali) return 'Bunu yapamazsınız.';
            if ($k['teknisyen_id']) return 'Bu kaydın zaten bir teknisyeni var.';

            $k['teknisyen_id'] = $kullanici['id'];
            gecmise_ekle($k, $kullanici, 'Teknisyen atandı', $kullanici['ad_soyad'] . ' kaydı üstlendi.');
            mesaj('Kaydı üstlendiniz.');
            return null;
        }

        if ($islem === 'ata') {
            if ($kullanici['rol'] !== 'yonetici' || $kapali) return 'Bunu yapamazsınız.';
            $teknisyenId = $_POST['teknisyen_id'] ?? '';
            if ($teknisyenId && !in_array($teknisyenId, array_column(teknisyenler(), 'id'))) return 'Geçersiz teknisyen.';

            $k['teknisyen_id'] = $teknisyenId ?: null;
            gecmise_ekle($k, $kullanici, 'Teknisyen atandı', $teknisyenId ? kullanici_adi($teknisyenId) . ' atandı.' : 'Teknisyen kaldırıldı.');
            mesaj('Teknisyen güncellendi.');
            return null;
        }

        if ($islem === 'not') {
            $not = trim($_POST['not'] ?? '');
            if ($kapali) return 'Kapalı kayda not eklenemez.';
            if (mb_strlen($not) < 3) return 'Not çok kısa.';

            gecmise_ekle($k, $kullanici, 'Not eklendi', $not);
            mesaj('Not eklendi.');
            return null;
        }

        if ($islem === 'parca_ekle') {
            if (!maliyet_duzenlenebilir($k, $kullanici)) return 'Bu aşamada parça eklenemez.';

            $adet = (int)($_POST['adet'] ?? 0);
            if ($adet < 1 || $adet > 100) return 'Adet 1 ile 100 arasında olmalı.';
            $parcaId = $_POST['parca_id'] ?? '';

            if ($parcaId === 'diger') {
                // katalogda olmayan parça
                $ad = trim($_POST['diger_ad'] ?? '');
                $fiyat = sayiya_cevir($_POST['diger_fiyat'] ?? 0);
                if (mb_strlen($ad) < 2 || $fiyat <= 0) return 'Parça için ad ve fiyat girin.';
                $kalem = ['parca_id' => null, 'ad' => $ad, 'birim_fiyat' => $fiyat];
            } else {
                // katalogdan: stok kontrolü yap ve stoktan düş
                $kalem = json_guncelle('parcalar', function (array &$parcalar) use ($parcaId, $adet) {
                    foreach ($parcalar as &$p) {
                        if ($p['id'] !== $parcaId) continue;
                        if ($p['stok'] < $adet) {
                            return 'Yetersiz stok: ' . $p['ad'] . ' (sadece ' . $p['stok'] . ' adet var).';
                        }
                        $p['stok'] -= $adet;
                        return ['parca_id' => $p['id'], 'ad' => $p['ad'], 'birim_fiyat' => (float)$p['fiyat']];
                    }
                    return 'Parça bulunamadı.';
                });
                if (is_string($kalem)) return $kalem;
            }

            $kalem['id'] = yeni_id();
            $kalem['adet'] = $adet;
            $kalem['ekleyen'] = $kullanici['ad_soyad'];
            $kalem['tarih'] = simdi();
            $k['parcalar'][] = $kalem;

            gecmise_ekle($k, $kullanici, 'Parça eklendi', $adet . ' x ' . $kalem['ad'] . ' (' . para($adet * $kalem['birim_fiyat']) . ')');
            mesaj('Parça eklendi.');
            return null;
        }

        if ($islem === 'parca_cikar') {
            if (!maliyet_duzenlenebilir($k, $kullanici)) return 'Bu aşamada parça çıkarılamaz.';

            foreach ($k['parcalar'] as $j => $p) {
                if ($p['id'] !== ($_POST['kalem_id'] ?? '')) continue;

                // stoğa geri koy
                if ($p['parca_id']) {
                    json_guncelle('parcalar', function (array &$parcalar) use ($p) {
                        foreach ($parcalar as &$c) {
                            if ($c['id'] === $p['parca_id']) $c['stok'] += $p['adet'];
                        }
                    });
                }
                array_splice($k['parcalar'], $j, 1);
                gecmise_ekle($k, $kullanici, 'Parça çıkarıldı', $p['adet'] . ' x ' . $p['ad']);
                mesaj('Parça çıkarıldı.');
                return null;
            }
            return 'Parça bulunamadı.';
        }

        if ($islem === 'iscilik_ekle') {
            if (!maliyet_duzenlenebilir($k, $kullanici)) return 'Bu aşamada işçilik eklenemez.';

            $aciklama = trim($_POST['aciklama'] ?? '');
            $saat = sayiya_cevir($_POST['saat'] ?? 0);
            $ucret = sayiya_cevir($_POST['ucret'] ?? 0);
            if (mb_strlen($aciklama) < 3) return 'Yapılan işi yazın.';
            if ($saat <= 0 || $saat > 100) return 'Saat 0 ile 100 arasında olmalı.';
            if ($ucret <= 0) return 'Saat ücreti geçersiz.';

            $k['iscilik'][] = [
                'id' => yeni_id(),
                'aciklama' => $aciklama,
                'saat' => $saat,
                'ucret' => $ucret,
                'ekleyen' => $kullanici['ad_soyad'],
                'tarih' => simdi(),
            ];
            gecmise_ekle($k, $kullanici, 'İşçilik eklendi', $aciklama . ' - ' . $saat . ' saat (' . para($saat * $ucret) . ')');
            mesaj('İşçilik eklendi.');
            return null;
        }

        if ($islem === 'iscilik_cikar') {
            if (!maliyet_duzenlenebilir($k, $kullanici)) return 'Bu aşamada işçilik çıkarılamaz.';

            foreach ($k['iscilik'] as $j => $is) {
                if ($is['id'] !== ($_POST['kalem_id'] ?? '')) continue;
                array_splice($k['iscilik'], $j, 1);
                gecmise_ekle($k, $kullanici, 'İşçilik çıkarıldı', $is['aciklama']);
                mesaj('İşçilik çıkarıldı.');
                return null;
            }
            return 'İşçilik kalemi bulunamadı.';
        }

        return 'Bilinmeyen işlem.';
    });

    if ($hata) {
        mesaj($hata, 'hata');
    }
    yonlendir($geriAdres);
}

// ---------- sayfa ----------
$kayitlar = json_oku('kayitlar');
$i = index_bul($kayitlar, $id);
if ($i === null) {
    mesaj('Kayıt bulunamadı.', 'hata');
    yonlendir('kayitlar.php');
}

$k = $kayitlar[$i];
$maliyet = maliyet_hesapla($k);
$adimlar = yapilabilecek_adimlar($k, $kullanici);
$duzenlenebilir = maliyet_duzenlenebilir($k, $kullanici);
$kapali = in_array($k['durum'], KAPALI_DURUMLAR);
$katalog = json_oku('parcalar');
$ayar = ayarlar();

$baslik = $k['kayit_no'];
$altBaslik = e($k['musteri_adi'] . ' · ' . $k['plaka'] . ' · ' . $k['marka'] . ' ' . $k['model']);
require 'includes/ust.php';
?>

<div class="sayfa-araclari">
    <div class="kayit-ozet">
        <?= durum_rozeti($k['durum']) ?>
        <span>Takip kodu: <code class="buyuk-kod"><?= e($k['takip_kodu']) ?></code></span>
        <span class="soluk"><?= ikon('saat', 14) ?> <?= serviste_gecen_gun($k) ?> gündür serviste</span>
    </div>
    <div class="buton-grubu">
        <button type="button" class="btn btn-acik yildiz yildiz-buyuk" data-id="<?= $k['id'] ?>">☆ Yıldızla</button>
        <a href="yazdir.php?id=<?= $k['id'] ?>" class="btn btn-acik"><?= ikon('yazici', 16) ?> Yazdır</a>
        <?php if ($kullanici['rol'] !== 'teknisyen' && !$kapali): ?>
            <a href="kayit_duzenle.php?id=<?= $k['id'] ?>" class="btn btn-acik"><?= ikon('duzenle', 16) ?> Düzenle</a>
        <?php endif; ?>
        <?php if ($kullanici['rol'] === 'yonetici'): ?>
            <form method="post" action="kayit_sil.php" onsubmit="return confirm('Bu kayıt silinsin mi? Bu işlem geri alınamaz.')">
                <?= csrf_alani() ?>
                <input type="hidden" name="id" value="<?= $k['id'] ?>">
                <button class="btn btn-tehlike"><?= ikon('sil', 16) ?> Sil</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php $simdiki = array_search($k['durum'], ANA_YOL); ?>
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

<?php if ($k['durum'] === 'iptal'): ?>
    <div class="uyari uyari-hata">Bu servis kaydı iptal edildi.</div>
<?php endif; ?>

<div class="iki-sutun">
    <div>
        <section class="kart">
            <h2><?= ikon('arac') ?> Müşteri ve Araç</h2>
            <dl class="bilgi">
                <dt>Müşteri</dt><dd><?= e($k['musteri_adi']) ?></dd>
                <dt>Telefon</dt><dd><a href="tel:<?= e($k['telefon']) ?>"><?= e($k['telefon']) ?></a></dd>
                <?php if ($k['eposta']): ?><dt>E-posta</dt><dd><?= e($k['eposta']) ?></dd><?php endif; ?>
                <dt>Araç</dt><dd><span class="plaka"><?= e($k['plaka']) ?></span> <?= e($k['marka'] . ' ' . $k['model']) ?></dd>
                <dt>Seri / Şasi</dt><dd><code><?= e($k['seri_no']) ?></code></dd>
                <dt>Km</dt><dd><?= number_format($k['km'], 0, ',', '.') ?></dd>
                <dt>Şikayet</dt><dd><?= nl2br(e($k['sikayet'])) ?></dd>
                <dt>Açılış</dt><dd><?= tarih_goster($k['olusturma_tarihi']) ?></dd>
                <dt>Kaydı açan</dt><dd><?= e(kullanici_adi($k['olusturan_id'])) ?></dd>
                <dt>Teknisyen</dt>
                <dd>
                    <?= e(kullanici_adi($k['teknisyen_id'])) ?>

                    <?php if ($kullanici['rol'] === 'teknisyen' && !$k['teknisyen_id'] && !$kapali): ?>
                        <form method="post" class="satir-form">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="islem" value="ustlen">
                            <button class="btn btn-kucuk">Kaydı üstlen</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($kullanici['rol'] === 'yonetici' && !$kapali): ?>
                        <form method="post" class="satir-form">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="islem" value="ata">
                            <select name="teknisyen_id">
                                <option value="">-- yok --</option>
                                <?php foreach (teknisyenler() as $t): ?>
                                    <option value="<?= $t['id'] ?>" <?= $k['teknisyen_id'] === $t['id'] ? 'selected' : '' ?>><?= e($t['ad_soyad']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-kucuk btn-acik">Ata</button>
                        </form>
                    <?php endif; ?>
                </dd>
            </dl>
        </section>

        <section class="kart">
            <h2><?= ikon('parca') ?> Parça ve İşçilik</h2>
            <?php if (!$duzenlenebilir && !$kapali): ?>
                <p class="ipucu">Parça ve işçilik sadece <b>Arıza Tespiti</b> ve <b>Onarımda</b> aşamalarında,
                    atanan teknisyen veya yönetici tarafından değiştirilebilir.</p>
            <?php endif; ?>

            <h3>Parçalar</h3>
            <table class="tablo">
                <thead>
                <tr>
                    <th>Parça</th><th class="sag">Adet</th><th class="sag">Fiyat</th><th class="sag">Tutar</th>
                    <?php if ($duzenlenebilir): ?><th></th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($k['parcalar'] as $p): ?>
                    <tr>
                        <td>
                            <?= e($p['ad']) ?> <?= $p['parca_id'] ? '' : '<small class="soluk">(katalogda yok)</small>' ?><br>
                            <small class="soluk"><?= e($p['ekleyen']) ?>, <?= tarih_goster($p['tarih']) ?></small>
                        </td>
                        <td class="sag"><?= $p['adet'] ?></td>
                        <td class="sag"><?= para($p['birim_fiyat']) ?></td>
                        <td class="sag"><?= para($p['adet'] * $p['birim_fiyat']) ?></td>
                        <?php if ($duzenlenebilir): ?>
                            <td>
                                <form method="post" onsubmit="return confirm('Bu parça çıkarılsın mı?')">
                                    <?= csrf_alani() ?>
                                    <input type="hidden" name="islem" value="parca_cikar">
                                    <input type="hidden" name="kalem_id" value="<?= $p['id'] ?>">
                                    <button class="btn-x" title="Çıkar"><?= ikon('carpi', 16) ?></button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$k['parcalar']): ?>
                    <tr><td colspan="5" class="bos">Henüz parça eklenmedi.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>

            <?php if ($duzenlenebilir): ?>
                <form method="post" class="ekle-formu">
                    <?= csrf_alani() ?>
                    <input type="hidden" name="islem" value="parca_ekle">
                    <select name="parca_id" id="parcaSec" required>
                        <option value="">Parça seçin...</option>
                        <?php foreach ($katalog as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $p['stok'] < 1 ? 'disabled' : '' ?>>
                                <?= e($p['kod'] . ' - ' . $p['ad']) ?> - <?= para($p['fiyat']) ?> (stok: <?= $p['stok'] ?>)
                            </option>
                        <?php endforeach; ?>
                        <option value="diger">Diğer (katalogda yok)</option>
                    </select>
                    <input name="diger_ad" id="digerAd" placeholder="Parça adı" class="gizli">
                    <input name="diger_fiyat" id="digerFiyat" placeholder="Fiyat" class="gizli">
                    <input type="number" name="adet" value="1" min="1" max="100" class="dar" title="Adet">
                    <button class="btn btn-kucuk"><?= ikon('arti', 14) ?> Parça ekle</button>
                </form>
            <?php endif; ?>

            <h3>İşçilik</h3>
            <table class="tablo">
                <thead>
                <tr>
                    <th>Yapılan iş</th><th class="sag">Saat</th><th class="sag">Ücret</th><th class="sag">Tutar</th>
                    <?php if ($duzenlenebilir): ?><th></th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($k['iscilik'] as $is): ?>
                    <tr>
                        <td>
                            <?= e($is['aciklama']) ?><br>
                            <small class="soluk"><?= e($is['ekleyen']) ?>, <?= tarih_goster($is['tarih']) ?></small>
                        </td>
                        <td class="sag"><?= str_replace('.', ',', (string)$is['saat']) ?></td>
                        <td class="sag"><?= para($is['ucret']) ?></td>
                        <td class="sag"><?= para($is['saat'] * $is['ucret']) ?></td>
                        <?php if ($duzenlenebilir): ?>
                            <td>
                                <form method="post" onsubmit="return confirm('Bu işçilik çıkarılsın mı?')">
                                    <?= csrf_alani() ?>
                                    <input type="hidden" name="islem" value="iscilik_cikar">
                                    <input type="hidden" name="kalem_id" value="<?= $is['id'] ?>">
                                    <button class="btn-x" title="Çıkar"><?= ikon('carpi', 16) ?></button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$k['iscilik']): ?>
                    <tr><td colspan="5" class="bos">Henüz işçilik eklenmedi.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>

            <?php if ($duzenlenebilir): ?>
                <form method="post" class="ekle-formu">
                    <?= csrf_alani() ?>
                    <input type="hidden" name="islem" value="iscilik_ekle">
                    <input name="aciklama" placeholder="Yapılan iş" required class="genis">
                    <input name="saat" placeholder="Saat" required class="dar">
                    <input name="ucret" value="<?= e($ayar['saat_ucreti']) ?>" required class="orta" title="Saat ücreti">
                    <button class="btn btn-kucuk"><?= ikon('arti', 14) ?> İşçilik ekle</button>
                </form>
            <?php endif; ?>

            <table class="tablo toplamlar">
                <tr><td>Parçalar</td><td class="sag"><?= para($maliyet['parca']) ?></td></tr>
                <tr><td>İşçilik</td><td class="sag"><?= para($maliyet['iscilik']) ?></td></tr>
                <tr><td>Ara toplam</td><td class="sag"><?= para($maliyet['ara_toplam']) ?></td></tr>
                <tr><td>KDV (%<?= $maliyet['kdv_orani'] ?>)</td><td class="sag"><?= para($maliyet['kdv']) ?></td></tr>
                <tr class="genel"><td>GENEL TOPLAM</td><td class="sag"><?= para($maliyet['toplam']) ?></td></tr>
            </table>
        </section>
    </div>

    <div>
        <section class="kart vurgulu">
            <h2><?= ikon('hareket') ?> Sonraki Adım</h2>

            <?php if ($kapali): ?>
                <p class="soluk">Bu kayıt kapatıldı.</p>
            <?php elseif (!$adimlar): ?>
                <p class="soluk">
                    Bu aşamada yapabileceğiniz bir işlem yok.
                    <?php if ($kullanici['rol'] === 'teknisyen' && $k['teknisyen_id'] && $k['teknisyen_id'] !== $kullanici['id']): ?>
                        (Atanan: <?= e(kullanici_adi($k['teknisyen_id'])) ?>)
                    <?php elseif ($kullanici['rol'] === 'teknisyen' && !$k['teknisyen_id']): ?>
                        Önce kaydı üstlenin.
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <?php if ($k['durum'] === 'onay_bekliyor'): ?>
                    <p class="ipucu">Müşteri bu maliyeti takip sayfasından kendisi de onaylayabilir.</p>
                <?php endif; ?>
                <form method="post">
                    <?= csrf_alani() ?>
                    <input type="hidden" name="islem" value="durum">
                    <label>Not * <small class="soluk">(tarih ve adınızla kaydedilir)</small>
                        <textarea name="not" rows="3" required minlength="3" placeholder="örn. Ön balatalar bitmiş, değişmesi gerekiyor."></textarea>
                    </label>
                    <div class="adim-butonlari">
                        <?php foreach ($adimlar as $hedef => $etiket): ?>
                            <?php if ($hedef === 'iptal'): ?>
                                <button name="hedef" value="iptal" class="btn btn-tehlike"
                                        onclick="return confirm('Bu kayıt iptal edilsin mi? Geri alınamaz.')"><?= e($etiket) ?></button>
                            <?php else: ?>
                                <button name="hedef" value="<?= $hedef ?>" class="btn"><?= e($etiket) ?></button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <?php if (!$kapali): ?>
            <section class="kart">
                <h2>Not Ekle</h2>
                <form method="post" class="ekle-formu">
                    <?= csrf_alani() ?>
                    <input type="hidden" name="islem" value="not">
                    <input name="not" placeholder="Durumu değiştirmeden not ekleyin" required class="genis">
                    <button class="btn btn-kucuk btn-acik">Ekle</button>
                </form>
            </section>
        <?php endif; ?>

        <section class="kart">
            <h2><?= ikon('saat') ?> Geçmiş</h2>
            <ul class="zaman-cizelgesi">
                <?php foreach (array_reverse($k['gecmis']) as $g): ?>
                    <li class="<?= $g['yeni'] ? 'durum-satiri' : '' ?> <?= $g['rol'] === 'musteri' ? 'musteri-satiri' : '' ?>">
                        <div class="zc-ust">
                            <strong><?= e($g['islem']) ?></strong>
                            <?php if ($g['yeni']): ?>
                                <?= $g['eski'] ? durum_rozeti($g['eski']) . ' &rarr; ' : '' ?><?= durum_rozeti($g['yeni']) ?>
                            <?php endif; ?>
                        </div>
                        <?php if ($g['not']): ?><p><?= nl2br(e($g['not'])) ?></p><?php endif; ?>
                        <small class="soluk"><?= tarih_goster($g['tarih']) ?> - <?= e($g['kullanici']) ?> (<?= TUM_ROLLER[$g['rol']] ?? $g['rol'] ?>)</small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>

<?php require 'includes/alt.php'; ?>
