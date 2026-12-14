<?php
// sadece php'nin kendi sunucusu için: php -S localhost:8000 router.php
// (.htaccess okumadığı için data/ ve includes/ klasörlerini burada kapatıyoruz)
$yol = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(data|includes|dil)(/|$)#i', $yol)) {
    http_response_code(403);
    exit('Erişim engellendi');
}
return false;
