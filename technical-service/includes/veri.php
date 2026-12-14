<?php
// JSON dosyalarıyla veri saklama (veritabanı yok)

function veri_yolu(string $ad): string
{
    return VERI_KLASORU . '/' . $ad . '.json';
}

function json_oku(string $ad): array
{
    $yol = veri_yolu($ad);
    if (!is_file($yol)) {
        return [];
    }

    $dosya = fopen($yol, 'r');
    if (!$dosya) {
        throw new RuntimeException("data/$ad.json açılamadı.");
    }
    flock($dosya, LOCK_SH);
    $icerik = stream_get_contents($dosya);
    flock($dosya, LOCK_UN);
    fclose($dosya);

    return json_coz($ad, $icerik);
}

// dosya bozuksa burada duruyoruz, üzerine boş liste yazılmasın
function json_coz(string $ad, $icerik): array
{
    if (trim((string)$icerik) === '') {
        return [];
    }
    $veri = json_decode($icerik, true);
    if (!is_array($veri)) {
        throw new RuntimeException("data/$ad.json bozuk. Dosyayı düzeltin veya GitHub'dan geri yükleyin, hiçbir şey kaydedilmedi.");
    }
    return $veri;
}

// oku + değiştir + yaz işlemini dosya kilitliyken yapar
// böylece iki kişi aynı anda kaydederse dosya bozulmaz
function json_guncelle(string $ad, callable $islem)
{
    $dosya = fopen(veri_yolu($ad), 'c+');
    if (!$dosya) {
        throw new RuntimeException("data/$ad.json yazmak için açılamadı.");
    }
    flock($dosya, LOCK_EX);

    try {
        $veri = json_coz($ad, stream_get_contents($dosya));
    } catch (RuntimeException $hata) {
        flock($dosya, LOCK_UN);
        fclose($dosya);
        throw $hata;
    }

    $sonuc = $islem($veri);

    ftruncate($dosya, 0);
    rewind($dosya);
    fwrite($dosya, json_encode($veri, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    fflush($dosya);
    flock($dosya, LOCK_UN);
    fclose($dosya);

    return $sonuc;
}

function json_yaz(string $ad, array $yeniVeri): void
{
    json_guncelle($ad, function (array &$veri) use ($yeniVeri) {
        $veri = $yeniVeri;
    });
}
