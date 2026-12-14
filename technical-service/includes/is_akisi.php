<?php
// servis durumları ve aralarındaki geçiş kuralları

const DURUMLAR = [
    'kayit_acildi'  => ['ad' => 'Kayıt Açıldı',    'renk' => 'gri',     'hex' => '#94a3b8'],
    'ariza_tespiti' => ['ad' => 'Arıza Tespiti',   'renk' => 'mavi',    'hex' => '#3b82f6'],
    'onay_bekliyor' => ['ad' => 'Onay Bekleniyor', 'renk' => 'turuncu', 'hex' => '#f59e0b'],
    'onarimda'      => ['ad' => 'Onarımda',        'renk' => 'mor',     'hex' => '#8b5cf6'],
    'test'          => ['ad' => 'Test',            'renk' => 'camgobegi', 'hex' => '#14b8a6'],
    'hazir'         => ['ad' => 'Teslime Hazır',   'renk' => 'yesil',   'hex' => '#22c55e'],
    'teslim_edildi' => ['ad' => 'Teslim Edildi',   'renk' => 'koyu',    'hex' => '#334155'],
    'iptal'         => ['ad' => 'İptal',           'renk' => 'kirmizi', 'hex' => '#ef4444'],
];

// normal yol, ilerleme çubuğunda kullanılıyor
const ANA_YOL = ['kayit_acildi', 'ariza_tespiti', 'onay_bekliyor', 'onarimda', 'test', 'hazir', 'teslim_edildi'];

// bu durumlardan sonra kayıt kilitlenir
const KAPALI_DURUMLAR = ['teslim_edildi', 'iptal'];

// parça / işçilik sadece bu adımlarda değiştirilebilir
const MALIYET_ADIMLARI = ['ariza_tespiti', 'onarimda'];

// mevcut durum => [sonraki durum => buton yazısı + kim yapabilir]
// "musteri" rolü: müşteri takip sayfasından maliyeti kendisi onaylayabilir
const GECISLER = [
    'kayit_acildi' => [
        'ariza_tespiti' => ['etiket' => 'Arıza tespitine başla', 'roller' => ['teknisyen', 'yonetici']],
    ],
    'ariza_tespiti' => [
        'onay_bekliyor' => ['etiket' => 'Maliyeti müşteri onayına gönder', 'roller' => ['teknisyen', 'yonetici']],
    ],
    'onay_bekliyor' => [
        'onarimda' => ['etiket' => 'Müşteri onayladı, onarıma başla', 'roller' => ['personel', 'yonetici', 'musteri']],
        'ariza_tespiti' => ['etiket' => 'Tekrar arıza tespitine al', 'roller' => ['teknisyen', 'yonetici']],
        'iptal' => ['etiket' => 'Müşteri reddetti, iptal et', 'roller' => ['personel', 'yonetici', 'musteri']],
    ],
    'onarimda' => [
        'test' => ['etiket' => 'Onarım bitti, teste gönder', 'roller' => ['teknisyen', 'yonetici']],
    ],
    'test' => [
        'hazir' => ['etiket' => 'Testi geçti, teslime hazır', 'roller' => ['teknisyen', 'yonetici']],
        'onarimda' => ['etiket' => 'Testten kaldı, onarıma geri', 'roller' => ['teknisyen', 'yonetici']],
    ],
    'hazir' => [
        'teslim_edildi' => ['etiket' => 'Müşteriye teslim et', 'roller' => ['personel', 'yonetici']],
    ],
];

function durum_adi(string $durum): string
{
    return DURUMLAR[$durum]['ad'] ?? $durum;
}

function durum_rozeti(string $durum): string
{
    $renk = DURUMLAR[$durum]['renk'] ?? 'gri';
    return '<span class="rozet rozet-' . $renk . '">' . e(durum_adi($durum)) . '</span>';
}

// hata mesajı döner, geçiş uygunsa null döner
function gecis_kontrol(array $k, string $hedef, array $kullanici, string $not, bool $maliyetBakma = false)
{
    if (in_array($k['durum'], KAPALI_DURUMLAR)) {
        return 'Bu kayıt kapatıldı, değiştirilemez.';
    }

    $kural = GECISLER[$k['durum']][$hedef] ?? null;
    $yoneticiIptali = ($hedef === 'iptal' && $kullanici['rol'] === 'yonetici');

    if (!$kural && !$yoneticiIptali) {
        return '"' . durum_adi($k['durum']) . '" durumundan "' . durum_adi($hedef) . '" durumuna geçilemez.';
    }
    if (!$yoneticiIptali && !in_array($kullanici['rol'], $kural['roller'])) {
        return 'Bu adımı yapma yetkiniz yok.';
    }

    // teknisyen sadece kendi kaydında çalışabilir
    if ($kullanici['rol'] === 'teknisyen') {
        if ($k['teknisyen_id'] && $k['teknisyen_id'] !== $kullanici['id']) {
            return 'Bu kayıt başka bir teknisyene atanmış.';
        }
        if (!$k['teknisyen_id'] && $k['durum'] !== 'kayit_acildi') {
            return 'Önce bu kaydı üstlenmelisiniz.';
        }
    }

    if (mb_strlen(trim($not)) < 3) {
        return 'Bu adım için bir not yazın (en az 3 karakter).';
    }

    if ($hedef === 'onay_bekliyor' && !$maliyetBakma && maliyet_hesapla($k)['toplam'] <= 0) {
        return 'Müşteriye göndermeden önce en az bir parça veya işçilik ekleyin.';
    }

    return null;
}

// kullanıcının bu kayıtta görebileceği butonlar
function yapilabilecek_adimlar(array $k, array $kullanici): array
{
    if (in_array($k['durum'], KAPALI_DURUMLAR)) return [];

    $liste = [];
    foreach (GECISLER[$k['durum']] ?? [] as $hedef => $kural) {
        if (gecis_kontrol($k, $hedef, $kullanici, 'xxx', true) === null) {
            $liste[$hedef] = $kural['etiket'];
        }
    }

    if ($kullanici['rol'] === 'yonetici' && !isset($liste['iptal'])) {
        $liste['iptal'] = 'Kaydı iptal et';
    }
    return $liste;
}

function maliyet_duzenlenebilir(array $k, array $kullanici): bool
{
    if (!in_array($k['durum'], MALIYET_ADIMLARI)) return false;
    if ($kullanici['rol'] === 'yonetici') return true;
    return $kullanici['rol'] === 'teknisyen' && $k['teknisyen_id'] === $kullanici['id'];
}

// her işlem tarih + yapan kişi + not ile geçmişe yazılır
function gecmise_ekle(array &$k, array $kullanici, string $islem, string $not = '', $eski = null, $yeni = null): void
{
    $k['gecmis'][] = [
        'tarih' => simdi(),
        'kullanici_id' => $kullanici['id'],
        'kullanici' => $kullanici['ad_soyad'],
        'rol' => $kullanici['rol'],
        'islem' => $islem,
        'eski' => $eski,
        'yeni' => $yeni,
        'not' => $not,
    ];
    $k['guncelleme_tarihi'] = simdi();
}
