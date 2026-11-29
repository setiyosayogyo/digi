<?php

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'digi';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $mysqli = new mysqli(
        $dbHost,
        $dbUser,
        $dbPass,
        $dbName
    );

    $mysqli->set_charset('utf8mb4');

} catch (mysqli_sql_exception $e) {

    error_log(
        "[DATABASE CONNECTION ERROR]\n" .
        "Message : " . $e->getMessage() . "\n" .
        "File    : " . $e->getFile() . "\n" .
        "Line    : " . $e->getLine()
    );

    // lempar kembali supaya parent catch menangkap error ASLI
    throw $e;
}