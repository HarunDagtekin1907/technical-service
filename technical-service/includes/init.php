<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

const APP_NAME = 'Technical Service System';
define('DATA_DIR', dirname(__DIR__) . '/data');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// show a simple error page instead of a white screen
set_exception_handler(function ($e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Error</title>'
        . '<link rel="stylesheet" href="assets/style.css"></head><body><main class="container">'
        . '<div class="alert alert-error"><b>Something went wrong:</b> ' . htmlspecialchars($e->getMessage()) . '</div>'
        . '<a href="index.php" class="btn btn-light">Go back</a></main></body></html>';
});

require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/workflow.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/seed.php';
require __DIR__ . '/lang.php';

define('LANG', current_lang());
if (LANG === 'tr') {
    ob_start('translate_page');
}

setup_data();
