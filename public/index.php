<?php
    session_start();
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
    define('ROOT_PATH', realpath(__DIR__ . '/../'));
    require_once ROOT_PATH . '/app/helpers/Loader.php';
    require_once ROOT_PATH . '/app/config/app.php';
    require_once ROOT_PATH . '/app/config/routes.php';
?>