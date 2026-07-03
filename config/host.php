<?php

$protocolo = "http"; // Valor por defecto

// Solo intentamos obtener el protocolo si estamos en un navegador (no en la terminal)
if (php_sapi_name() !== 'cli') {
    $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');
    $protocolo = $isHttps ? "https" : "http";

    // Si es localhost, forzamos a http
    if ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['SERVER_ADDR'] === '127.0.0.1') {
        $protocolo = "http";
    }
}

// Ahora sí definimos la constante sin errores
if (!defined('BASE_URL')) {
    $host = (php_sapi_name() !== 'cli') ? $_SERVER['HTTP_HOST'] : 'localhost';
    $urlBase = $protocolo . "://" . $host . "/prixcel/";
    define('INST_URI', $urlBase);
}

define('INST_PATH', dirname(dirname(__FILE__)).'/');

define('SITE_STATUS','LIVE');
define('LANDING_PAGE','index/landing');
define('LANDING_REPLACE','ALL');

define('DEF_CONTROLLER', 'index');
define('DEF_ACTION', 'index');
define('USE_ALTER_URL', false);
define('ALTER_URL_CONTROLLER_ACTION','index/router');

ini_set('display_errors', 1);
error_reporting(E_ALL);
set_time_limit(0);
ini_set('max_execution_time',0);
ini_set('upload_tmp_dir', INST_PATH.'uploaded');

define('SALT', '8c4fb7bf681156b52fea93442c7dffc9'); // Always change this string.
$GLOBALS['env'] = 'dev';
?>
