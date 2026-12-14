<?php

const ROLLER = [
    'yonetici' => 'Yönetici',
    'teknisyen' => 'Teknisyen',
    'personel' => 'Servis Personeli',
];

// sadece geçmişte göstermek için (müşteri sisteme giriş yapmaz)
const TUM_ROLLER = ROLLER + ['musteri' => 'Müşteri'];

function aktif_kullanici()
{
    $id = $_SESSION['kullanici_id'] ?? null;
    if (!$id) return null;

    foreach (kullanicilar() as $k) {
        if ($k['id'] === $id && $k['aktif']) return $k;
    }

    unset($_SESSION['kullanici_id']);
    return null;
}

function giris_yap(string $kullaniciAdi, string $sifre)
{
    foreach (kullanicilar() as $k) {
        // şifreler hash olarak saklanıyor, password_verify ile kontrol ediliyor
        if (strtolower($k['kullanici_adi']) === strtolower($kullaniciAdi)
            && $k['aktif']
            && password_verify($sifre, $k['sifre_hash'])) {
            session_regenerate_id(true);
            $_SESSION['kullanici_id'] = $k['id'];
            return $k;
        }
    }
    return null;
}

function giris_gerekli(array $roller = []): array
{
    $kullanici = aktif_kullanici();
    if (!$kullanici) {
        yonlendir('giris.php');
    }
    if ($roller && !in_array($kullanici['rol'], $roller)) {
        mesaj('Bu sayfaya erişim yetkiniz yok.', 'hata');
        yonlendir('index.php');
    }
    return $kullanici;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_alani(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_kontrol(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Geçersiz istek, sayfayı yenileyip tekrar deneyin.');
    }
}
