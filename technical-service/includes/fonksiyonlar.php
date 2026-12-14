<?php

// ekrana yazılan her şey buradan geçer (XSS koruması)
function e($deger): string
{
    return htmlspecialchars((string)$deger, ENT_QUOTES, 'UTF-8');
}

function simdi(): string
{
    return date('Y-m-d H:i:s');
}

function yeni_id(): string
{
    return bin2hex(random_bytes(6));
}

function para($tutar): string
{
    return number_format((float)$tutar, 2, ',', '.') . ' ₺';
}

// kartlarda kuruşsuz kısa gösterim
function para_kisa($tutar): string
{
    return number_format((float)$tutar, 0, ',', '.') . ' ₺';
}

function tarih_goster($tarih, $saatli = true): string
{
    if (!$tarih) return '-';
    return date($saatli ? 'd.m.Y H:i' : 'd.m.Y', strtotime($tarih));
}

const AYLAR = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
const AYLAR_KISA = ['', 'Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
const GUNLER = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
const GUNLER_KISA = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];

// küçük harf + türkçe karakterleri sadeleştir, böylece "yilmaz" araması "Yılmaz"ı bulur
function sadelestir(string $metin): string
{
    $metin = str_replace(['I', 'İ'], ['ı', 'i'], $metin);
    $metin = mb_strtolower($metin, 'UTF-8');
    return strtr($metin, ['ı' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c']);
}

function sadece_rakam(string $metin): string
{
    return preg_replace('/\D+/', '', $metin);
}

// hem 12.5 hem 12,5 kabul eder
function sayiya_cevir($deger): float
{
    $deger = str_replace([' ', ','], ['', '.'], (string)$deger);
    return is_numeric($deger) ? (float)$deger : 0;
}

function gecerli_tarih($tarih): bool
{
    return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$tarih);
}

function yonlendir(string $adres): void
{
    header('Location: ' . $adres);
    exit;
}

// bir sonraki sayfada bir kere gösterilen mesaj
function mesaj(string $metin, string $tur = 'basari'): void
{
    $_SESSION['mesajlar'][] = ['metin' => $metin, 'tur' => $tur];
}

function mesajlari_al(): array
{
    $liste = $_SESSION['mesajlar'] ?? [];
    unset($_SESSION['mesajlar']);
    return $liste;
}

function ayarlar(): array
{
    return json_oku('ayarlar') + ['saat_ucreti' => 750, 'kdv_orani' => 20];
}

function index_bul(array $liste, string $id)
{
    foreach ($liste as $i => $satir) {
        if ($satir['id'] === $id) return $i;
    }
    return null;
}

// müşteriye verilen takip kodu, örn: TS-K4P9QX
// (0/O ve 1/I yok, karışmasın diye)
function takip_kodu_uret(array $kayitlar): string
{
    $harfler = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $kullanilan = array_column($kayitlar, 'takip_kodu');

    do {
        $kod = 'TS-';
        for ($i = 0; $i < 6; $i++) {
            $kod .= $harfler[random_int(0, strlen($harfler) - 1)];
        }
    } while (in_array($kod, $kullanilan));

    return $kod;
}

// SRV-2026-0001, SRV-2026-0002 ...
function kayit_no_uret(array $kayitlar): string
{
    $yil = date('Y');
    $enBuyuk = 0;
    foreach ($kayitlar as $k) {
        if (preg_match('/^SRV-' . $yil . '-(\d+)$/', $k['kayit_no'], $m)) {
            $enBuyuk = max($enBuyuk, (int)$m[1]);
        }
    }
    return sprintf('SRV-%s-%04d', $yil, $enBuyuk + 1);
}

// parça + işçilik + KDV
function maliyet_hesapla(array $kayit): array
{
    $parca = 0;
    foreach ($kayit['parcalar'] as $p) {
        $parca += $p['adet'] * $p['birim_fiyat'];
    }

    $iscilik = 0;
    foreach ($kayit['iscilik'] as $is) {
        $iscilik += $is['saat'] * $is['ucret'];
    }

    $kdvOrani = $kayit['kdv_orani'] ?? ayarlar()['kdv_orani'];
    $araToplam = $parca + $iscilik;
    $kdv = round($araToplam * $kdvOrani / 100, 2);

    return [
        'parca' => $parca,
        'iscilik' => $iscilik,
        'ara_toplam' => $araToplam,
        'kdv_orani' => $kdvOrani,
        'kdv' => $kdv,
        'toplam' => $araToplam + $kdv,
    ];
}

function kayitlari_filtrele(array $kayitlar, array $f, $kullanici = null): array
{
    $ara = sadelestir(trim($f['ara'] ?? ''));
    $seri = sadelestir(trim($f['seri_no'] ?? ''));
    $telefon = sadece_rakam($f['telefon'] ?? '');
    $musteri = sadelestir(trim($f['musteri'] ?? ''));
    $kod = strtoupper(trim($f['takip_kodu'] ?? ''));
    $durum = $f['durum'] ?? '';
    $bas = gecerli_tarih($f['baslangic'] ?? '') ? $f['baslangic'] : '';
    $bit = gecerli_tarih($f['bitis'] ?? '') ? $f['bitis'] : '';
    $teknisyen = $f['teknisyen'] ?? '';

    $sonuc = [];
    foreach ($kayitlar as $k) {
        if ($ara !== '') {
            $hepsi = sadelestir(implode(' ', [
                $k['kayit_no'], $k['takip_kodu'], $k['musteri_adi'], $k['telefon'],
                $k['seri_no'], $k['plaka'], $k['marka'], $k['model'],
            ]));
            $araRakam = sadece_rakam($ara);
            $telefonUyuyor = strlen($araRakam) >= 3 && strpos(sadece_rakam($k['telefon']), $araRakam) !== false;
            if (strpos($hepsi, $ara) === false && !$telefonUyuyor) continue;
        }

        if ($seri !== '' && strpos(sadelestir($k['seri_no']), $seri) === false) continue;
        if ($telefon !== '' && strpos(sadece_rakam($k['telefon']), $telefon) === false) continue;
        if ($musteri !== '' && strpos(sadelestir($k['musteri_adi']), $musteri) === false) continue;
        if ($kod !== '' && strpos($k['takip_kodu'], $kod) === false) continue;

        if ($durum === 'acik') {
            if (in_array($k['durum'], KAPALI_DURUMLAR)) continue;
        } elseif ($durum !== '' && $k['durum'] !== $durum) {
            continue;
        }

        $gun = substr($k['olusturma_tarihi'], 0, 10);
        if ($bas !== '' && $gun < $bas) continue;
        if ($bit !== '' && $gun > $bit) continue;

        if ($teknisyen === 'bana' && $kullanici) {
            if ($k['teknisyen_id'] !== $kullanici['id']) continue;
        } elseif ($teknisyen === 'atanmamis') {
            if (!empty($k['teknisyen_id'])) continue;
        } elseif ($teknisyen !== '' && $k['teknisyen_id'] !== $teknisyen) {
            continue;
        }

        $sonuc[] = $k;
    }

    return $sonuc;
}

const SIRALAMALAR = [
    'yeni' => 'En yeni',
    'eski' => 'En eski',
    'guncel' => 'Son güncellenen',
    'musteri' => 'Müşteri adı (A-Z)',
    'tutar' => 'En yüksek tutar',
];

function kayitlari_sirala(array $kayitlar, string $siralama): array
{
    usort($kayitlar, function ($a, $b) use ($siralama) {
        switch ($siralama) {
            case 'eski':
                return strcmp($a['olusturma_tarihi'], $b['olusturma_tarihi']);
            case 'guncel':
                return strcmp($b['guncelleme_tarihi'], $a['guncelleme_tarihi']);
            case 'musteri':
                return strcmp(sadelestir($a['musteri_adi']), sadelestir($b['musteri_adi']));
            case 'tutar':
                return maliyet_hesapla($b)['toplam'] <=> maliyet_hesapla($a)['toplam'];
            default:
                return strcmp($b['olusturma_tarihi'], $a['olusturma_tarihi']);
        }
    });
    return $kayitlar;
}

// araç kaç gündür serviste
function serviste_gecen_gun(array $k): int
{
    $bitis = in_array($k['durum'], KAPALI_DURUMLAR) ? strtotime($k['guncelleme_tarihi']) : time();
    return max(0, (int)floor(($bitis - strtotime($k['olusturma_tarihi'])) / 86400));
}

// mevcut filtreleri linkte tutar, sadece verilen değerleri değiştirir
function sayfa_linki(array $degisenler): string
{
    $parametreler = array_merge($_GET, $degisenler);
    $parametreler = array_filter($parametreler, function ($v) {
        return $v !== '' && $v !== null;
    });
    return '?' . http_build_query($parametreler);
}

// yeni kayıt ve düzenleme formlarının ortak kontrolü
function servis_formu_dogrula(array $post): array
{
    $form = [];
    foreach (['musteri_adi', 'telefon', 'eposta', 'plaka', 'marka', 'model', 'seri_no', 'km', 'sikayet', 'not'] as $alan) {
        $form[$alan] = trim($post[$alan] ?? '');
    }
    $form['plaka'] = mb_strtoupper($form['plaka']);
    $form['seri_no'] = strtoupper(str_replace(' ', '', $form['seri_no']));

    $hatalar = [];
    $telefon = sadece_rakam($form['telefon']);

    if ($form['musteri_adi'] === '') $hatalar[] = 'Müşteri adı zorunludur.';
    elseif (mb_strlen($form['musteri_adi']) < 3) $hatalar[] = 'Müşteri adı en az 3 karakter olmalı.';

    if ($form['telefon'] === '') $hatalar[] = 'Telefon zorunludur.';
    elseif (!preg_match('/^0?5\d{9}$/', $telefon)) $hatalar[] = 'Telefon 05XX XXX XX XX biçiminde olmalı.';

    if ($form['eposta'] !== '' && !filter_var($form['eposta'], FILTER_VALIDATE_EMAIL)) $hatalar[] = 'E-posta adresi geçersiz.';
    if ($form['plaka'] === '') $hatalar[] = 'Plaka zorunludur.';
    if ($form['marka'] === '') $hatalar[] = 'Marka zorunludur.';
    if ($form['model'] === '') $hatalar[] = 'Model zorunludur.';
    if (strlen($form['seri_no']) < 5) $hatalar[] = 'Seri / şasi no en az 5 karakter olmalı.';

    if ($form['km'] !== '') {
        if (!ctype_digit($form['km'])) $hatalar[] = 'Km tam sayı olmalı (harf ve eksi olamaz).';
        elseif ((int)$form['km'] > 2000000) $hatalar[] = 'Km değeri çok yüksek.';
    }

    if (mb_strlen($form['sikayet']) < 5) $hatalar[] = 'Müşteri şikayetini yazın (en az 5 karakter).';

    if (!$hatalar && $telefon[0] !== '0') {
        $telefon = '0' . $telefon;
    }
    $form['telefon_temiz'] = $telefon;

    return [$form, $hatalar];
}

/* ---------- kullanıcılar ---------- */

function kullanicilar(): array
{
    static $liste = null;
    if ($liste === null) {
        $liste = json_oku('kullanicilar');
    }
    return $liste;
}

function kullanici_adi($id): string
{
    if (!$id) return '-';
    if ($id === 'musteri') return 'Müşteri';
    foreach (kullanicilar() as $k) {
        if ($k['id'] === $id) return $k['ad_soyad'];
    }
    return 'Silinmiş kullanıcı';
}

function teknisyenler(): array
{
    $liste = [];
    foreach (kullanicilar() as $k) {
        if ($k['rol'] === 'teknisyen' && $k['aktif']) $liste[] = $k;
    }
    return $liste;
}

// isimden baş harfler: "Ahmet Usta" -> "AU"
function bas_harfler(string $ad): string
{
    $harfler = '';
    foreach (array_slice(preg_split('/\s+/', trim($ad)), 0, 2) as $parca) {
        $harfler .= mb_strtoupper(mb_substr($parca, 0, 1));
    }
    return $harfler;
}

/* ---------- randevular ---------- */

const RANDEVU_SAATLERI = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '13:00', '13:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00'];

// aynı saatte en fazla 2 araç alınabilir (2 lift var)
const SAAT_BASINA_RANDEVU = 2;

const RANDEVU_DURUMLARI = [
    'bekliyor' => ['ad' => 'Bekleniyor', 'renk' => 'mavi'],
    'geldi' => ['ad' => 'Geldi', 'renk' => 'yesil'],
    'gelmedi' => ['ad' => 'Gelmedi', 'renk' => 'turuncu'],
    'iptal' => ['ad' => 'İptal', 'renk' => 'kirmizi'],
];

function randevu_formu_dogrula(array $post, array $randevular, ?string $haricId = null): array
{
    $form = [];
    foreach (['musteri_adi', 'telefon', 'plaka', 'arac', 'tarih', 'saat', 'not'] as $alan) {
        $form[$alan] = trim($post[$alan] ?? '');
    }
    $form['plaka'] = mb_strtoupper($form['plaka']);
    $telefon = sadece_rakam($form['telefon']);
    $hatalar = [];

    if (mb_strlen($form['musteri_adi']) < 3) $hatalar[] = 'Müşteri adı en az 3 karakter olmalı.';
    if (!preg_match('/^0?5\d{9}$/', $telefon)) $hatalar[] = 'Telefon 05XX XXX XX XX biçiminde olmalı.';
    if ($form['plaka'] === '') $hatalar[] = 'Plaka zorunludur.';

    if (!gecerli_tarih($form['tarih'])) {
        $hatalar[] = 'Geçerli bir tarih seçin.';
    } elseif ($form['tarih'] < date('Y-m-d')) {
        $hatalar[] = 'Geçmiş bir tarihe randevu verilemez.';
    } elseif (date('w', strtotime($form['tarih'])) == 0) {
        $hatalar[] = 'Pazar günü servis kapalı.';
    }

    if (!in_array($form['saat'], RANDEVU_SAATLERI)) {
        $hatalar[] = 'Listeden bir saat seçin.';
    } elseif (!$hatalar) {
        $dolu = 0;
        foreach ($randevular as $r) {
            if ($r['id'] !== $haricId && $r['tarih'] === $form['tarih'] && $r['saat'] === $form['saat'] && $r['durum'] !== 'iptal') {
                $dolu++;
            }
        }
        if ($dolu >= SAAT_BASINA_RANDEVU) {
            $hatalar[] = 'Bu saat dolu, başka bir saat seçin.';
        }
    }

    if ($telefon !== '' && $telefon[0] !== '0') $telefon = '0' . $telefon;
    $form['telefon_temiz'] = $telefon;

    return [$form, $hatalar];
}
