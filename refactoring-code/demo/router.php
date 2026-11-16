<?php

// Router khusus demo: memilih implementasi tanpa menimpa kode aplikasi.
$root = dirname(__DIR__, 2);
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if ($path !== '/' && is_file($root.'/public'.$path)) {
    return false;
}

require $root.'/vendor/autoload.php';

if (getenv('CRATER_DEMO_VERSION') === 'before') {
    require $root.'/refactoring-code/before/SerialNumberFormatter.php';
}

require $root.'/public/index.php';
