<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

const UYGULAMA_ADI = 'Teknik Servis Sistemi';
define('VERI_KLASORU', dirname(__DIR__) . '/data');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// hata olursa beyaz ekran yerine basit bir hata sayfası göster
set_exception_handler(function ($hata) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8"><title>Hata</title>'
        . '<link rel="stylesheet" href="assets/style.css?v=2"></head><body class="tek-sayfa"><main class="icerik">'
        . '<div class="uyari uyari-hata"><b>Bir hata oluştu:</b> ' . htmlspecialchars($hata->getMessage()) . '</div>'
        . '<a href="index.php" class="btn btn-acik">Geri dön</a></main></body></html>';
});

require __DIR__ . '/veri.php';
require __DIR__ . '/fonksiyonlar.php';
require __DIR__ . '/is_akisi.php';
require __DIR__ . '/yetki.php';
require __DIR__ . '/ornek_veri.php';
require __DIR__ . '/ikonlar.php';
require __DIR__ . '/dil.php';

veri_hazirla();

// dil seçimi: Türkçe varsayılan, EN seçilirse sayfa çıktısı çevrilir
define('DIL', aktif_dil());
if (DIL === 'en') {
    ob_start('sayfayi_cevir');
}
