<?php
// only for php built-in server: php -S localhost:8000 router.php
// (it doesn't read .htaccess so we block data/ and includes/ here)
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(data|includes)(/|$)#i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}
return false;
