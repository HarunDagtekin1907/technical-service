<?php
// dil seçimi (TR / EN)
// sayfalar Türkçe yazıldı, EN seçilirse sayfa çıktısı sayfayi_cevir() fonksiyonundan geçer
// ve metinler dil/en.php dosyasındaki sözlükle İngilizceye çevrilir

function aktif_dil(): string
{
    if (isset($_GET['dil']) && in_array($_GET['dil'], ['tr', 'en'])) {
        setcookie('dil', $_GET['dil'], time() + 60 * 60 * 24 * 365, '/');
        $_COOKIE['dil'] = $_GET['dil'];
    }
    return ($_COOKIE['dil'] ?? 'tr') === 'en' ? 'en' : 'tr';
}

function en_sozluk(): array
{
    static $sozluk = null;
    if ($sozluk === null) {
        $sozluk = require dirname(__DIR__) . '/dil/en.php';
    }
    return $sozluk;
}

function metni_cevir(string $metin): string
{
    $s = en_sozluk();
    $temiz = trim($metin);
    if ($temiz === '') return $metin;

    // "Telefon *" gibi etiketler
    $yildiz = '';
    if (substr($temiz, -2) === ' *') {
        $yildiz = ' *';
        $temiz = substr($temiz, 0, -2);
    }

    if (isset($s['tam'][$temiz])) {
        return str_replace(trim($metin), $s['tam'][$temiz] . $yildiz, $metin);
    }

    // içinde isim, tarih, sayı olan mesajlar (baştaki/sondaki boşluklar korunur)
    $cevrilen = trim($metin);
    foreach ($s['kalip'] as $kalip => $yerine) {
        $cevrilen = preg_replace_callback($kalip, function ($m) use ($yerine, $s) {
            $sonuc = $yerine;
            for ($i = count($m) - 1; $i >= 1; $i--) {
                $sonuc = str_replace('$' . $i, $s['tam'][$m[$i]] ?? $m[$i], $sonuc);
            }
            return $sonuc;
        }, $cevrilen);
    }
    $cevrilen = strtr($cevrilen, $s['parca']);

    return str_replace(trim($metin), $cevrilen, $metin);
}

function sayfayi_cevir(string $html): string
{
    $s = en_sozluk();

    // etiketlerin arasındaki yazılar
    $html = preg_replace_callback('/>([^<]+)</', function ($m) {
        return '>' . metni_cevir($m[1]) . '<';
    }, $html);

    // placeholder, title ve aria-label
    $html = preg_replace_callback('/(placeholder|title)="([^"]*)"/', function ($m) use ($s) {
        return $m[1] . '="' . ($s['tam'][$m[2]] ?? strtr($m[2], $s['parca'])) . '"';
    }, $html);

    // confirm('...') pencereleri
    $html = preg_replace_callback('/confirm\(\'(.*?)\'\)/', function ($m) use ($s) {
        return "confirm('" . ($s['tam'][$m[1]] ?? $m[1]) . "')";
    }, $html);

    return $html;
}
