<?php
$kullanici = $kullanici ?? aktif_kullanici();
$sayfa = basename($_SERVER['SCRIPT_NAME']);

function menu_linki($dosya, $ikon, $yazi, $sayfa, $digerSayfalar = [])
{
    $aktif = ($dosya === $sayfa || in_array($sayfa, $digerSayfalar)) ? ' class="aktif"' : '';
    return '<a href="' . $dosya . '"' . $aktif . '>' . ikon($ikon) . '<span>' . $yazi . '</span></a>';
}

function dil_secici()
{
    return '<div class="dil-secici">'
        . '<a href="' . e(sayfa_linki(['dil' => 'tr'])) . '" class="' . (DIL === 'tr' ? 'secili' : '') . '">TR</a>'
        . '<a href="' . e(sayfa_linki(['dil' => 'en'])) . '" class="' . (DIL === 'en' ? 'secili' : '') . '">EN</a>'
        . '</div>';
}
?>
<!DOCTYPE html>
<html lang="<?= DIL ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($baslik ?? '') . ' - ' . UYGULAMA_ADI) ?></title>
    <link rel="stylesheet" href="assets/style.css?v=2">
    <link rel="icon" href="assets/logo.svg">
</head>
<body data-kullanici="<?= e($kullanici['id'] ?? 'misafir') ?>" class="<?= $kullanici ? 'panel-duzeni' : 'misafir-duzeni' ?>">
<script>
    // kayıtlı temayı sayfa çizilmeden uygula
    try {
        if (localStorage.getItem('ts_tema') === 'koyu') document.body.classList.add('koyu');
    } catch (e) {}
</script>

<?php if ($kullanici): ?>
<aside class="yan-menu" id="yanMenu">
    <a class="logo" href="index.php">
        <img src="assets/logo.svg" alt="" width="34" height="34">
        <span><b>Teknik Servis</b><small>Yönetim Paneli</small></span>
    </a>

    <nav>
        <span class="menu-baslik">Genel</span>
        <?= menu_linki('index.php', 'panel', 'Panel', $sayfa) ?>
        <?= menu_linki('kayitlar.php', 'liste', 'Servis Kayıtları', $sayfa, ['kayit.php', 'kayit_duzenle.php']) ?>
        <?php if ($kullanici['rol'] !== 'teknisyen'): ?>
            <?= menu_linki('kayit_ekle.php', 'arti', 'Yeni Kayıt', $sayfa) ?>
        <?php endif; ?>
        <?= menu_linki('randevular.php', 'takvim', 'Randevular', $sayfa) ?>

        <span class="menu-baslik">Yönetim</span>
        <?php if ($kullanici['rol'] !== 'personel'): ?>
            <?= menu_linki('parcalar.php', 'parca', 'Parça Kataloğu', $sayfa) ?>
        <?php endif; ?>
        <?php if ($kullanici['rol'] === 'yonetici'): ?>
            <?= menu_linki('kullanicilar.php', 'kullanicilar', 'Kullanıcılar', $sayfa) ?>
        <?php endif; ?>
        <?= menu_linki('takip.php', 'konum', 'Müşteri Takip', $sayfa) ?>
    </nav>

    <div class="menu-alt">
        <div class="kullanici-kart">
            <span class="avatar"><?= e(bas_harfler($kullanici['ad_soyad'])) ?></span>
            <span class="kullanici-bilgi">
                <b><?= e($kullanici['ad_soyad']) ?></b>
                <small><?= ROLLER[$kullanici['rol']] ?></small>
            </span>
            <a href="cikis.php" class="cikis-btn" title="Çıkış"><?= ikon('cikis') ?></a>
        </div>
    </div>
</aside>
<div class="menu-perde" id="menuPerde"></div>

<div class="ana">
    <header class="ust-bar">
        <button type="button" class="menu-ac" id="menuAc" title="Menü"><?= ikon('menu', 22) ?></button>
        <div class="ust-baslik">
            <h1><?= e($baslik ?? '') ?></h1>
            <?php if (!empty($altBaslik)): ?><p><?= $altBaslik ?></p><?php endif; ?>
        </div>
        <div class="ust-sag">
            <?= dil_secici() ?>
            <button type="button" class="tema-btn" id="temaBtn" title="Tema"><?= ikon('ay') ?><span>Koyu tema</span></button>
        </div>
    </header>
    <main class="icerik">
<?php else: ?>
<div class="ana">
    <header class="misafir-bar">
        <a class="logo" href="takip.php">
            <img src="assets/logo.svg" alt="" width="32" height="32">
            <span><b>Teknik Servis</b></span>
        </a>
        <nav>
            <a href="takip.php" class="<?= $sayfa === 'takip.php' ? 'aktif' : '' ?>">Aracımı Takip Et</a>
            <a href="giris.php" class="<?= $sayfa === 'giris.php' ? 'aktif' : '' ?>">Personel Girişi</a>
        </nav>
        <div class="ust-sag">
            <?= dil_secici() ?>
            <button type="button" class="tema-btn" id="temaBtn" title="Tema"><?= ikon('ay') ?><span>Koyu tema</span></button>
        </div>
    </header>
    <main class="icerik">
<?php endif; ?>

<?php foreach (mesajlari_al() as $m): ?>
    <div class="uyari uyari-<?= e($m['tur']) ?>"><?= e($m['metin']) ?></div>
<?php endforeach; ?>
