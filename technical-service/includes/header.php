<?php
$user = $user ?? current_user();
$page = basename($_SERVER['SCRIPT_NAME']);

function nav_link($file, $text, $page)
{
    $class = $file === $page ? ' class="active"' : '';
    return '<a href="' . $file . '"' . $class . '>' . $text . '</a>';
}
?>
<!DOCTYPE html>
<html lang="<?= LANG ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? '') . ' - ' . APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="icon" href="assets/logo.svg">
</head>
<body data-user="<?= e($user['id'] ?? 'guest') ?>">
<script>
    // apply saved theme before the page is drawn
    try {
        if (localStorage.getItem('ts_theme') === 'dark') document.body.classList.add('dark');
    } catch (e) {}
</script>

<header class="topbar">
    <a class="logo" href="<?= $user ? 'index.php' : 'track.php' ?>">
        <img src="assets/logo.svg" alt="" width="28" height="28">
        <span><?= APP_NAME ?></span>
    </a>

    <?php if ($user): ?>
        <nav>
            <?= nav_link('index.php', 'Services', $page) ?>
            <?php if ($user['role'] !== 'technician'): ?>
                <?= nav_link('new_service.php', 'New Service', $page) ?>
            <?php endif; ?>
            <?php if ($user['role'] !== 'staff'): ?>
                <?= nav_link('parts.php', 'Parts', $page) ?>
            <?php endif; ?>
            <?php if ($user['role'] === 'admin'): ?>
                <?= nav_link('users.php', 'Users', $page) ?>
            <?php endif; ?>
            <?= nav_link('track.php', 'Customer Tracking', $page) ?>
        </nav>
        <div class="user-box">
            <div class="lang-switch">
                <a href="<?= e(page_url(['lang' => 'tr'])) ?>" class="<?= LANG === 'tr' ? 'on' : '' ?>">TR</a>
                <a href="<?= e(page_url(['lang' => 'en'])) ?>" class="<?= LANG === 'en' ? 'on' : '' ?>">EN</a>
            </div>
            <button type="button" class="theme-btn" id="themeBtn">Dark mode</button>
            <span><?= e($user['name']) ?> <small><?= ROLES[$user['role']] ?></small></span>
            <a href="logout.php" class="btn btn-small btn-light">Logout</a>
        </div>
    <?php else: ?>
        <nav>
            <?= nav_link('track.php', 'Track My Car', $page) ?>
            <?= nav_link('login.php', 'Staff Login', $page) ?>
        </nav>
        <div class="user-box">
            <div class="lang-switch">
                <a href="<?= e(page_url(['lang' => 'tr'])) ?>" class="<?= LANG === 'tr' ? 'on' : '' ?>">TR</a>
                <a href="<?= e(page_url(['lang' => 'en'])) ?>" class="<?= LANG === 'en' ? 'on' : '' ?>">EN</a>
            </div>
            <button type="button" class="theme-btn" id="themeBtn">Dark mode</button>
        </div>
    <?php endif; ?>
</header>

<main class="container">
<?php foreach (get_flash() as $msg): ?>
    <div class="alert alert-<?= e($msg['type']) ?>"><?= e($msg['message']) ?></div>
<?php endforeach; ?>
