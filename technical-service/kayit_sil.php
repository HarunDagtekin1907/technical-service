<?php
require 'includes/baslat.php';
$kullanici = giris_gerekli(['yonetici']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    yonlendir('kayitlar.php');
}
csrf_kontrol();

$id = $_POST['id'] ?? '';

$silinen = json_guncelle('kayitlar', function (array &$kayitlar) use ($id) {
    $i = index_bul($kayitlar, $id);
    if ($i === null) return null;

    $k = $kayitlar[$i];

    // araç teslim edilmediyse parçalar rafa geri döner
    if ($k['durum'] !== 'teslim_edildi') {
        foreach ($k['parcalar'] as $p) {
            if (!$p['parca_id']) continue;
            json_guncelle('parcalar', function (array &$parcalar) use ($p) {
                foreach ($parcalar as &$c) {
                    if ($c['id'] === $p['parca_id']) $c['stok'] += $p['adet'];
                }
            });
        }
    }

    array_splice($kayitlar, $i, 1);
    return $k;
});

if ($silinen) {
    mesaj($silinen['kayit_no'] . ' kaydı silindi.');
} else {
    mesaj('Kayıt bulunamadı, hiçbir şey silinmedi.', 'hata');
}
yonlendir('kayitlar.php');
