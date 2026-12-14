<?php
require 'includes/baslat.php';

$_SESSION = [];
session_destroy();
yonlendir('giris.php');
