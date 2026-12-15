<?php

$host = '127.0.0.1';
$username = 'root';
$password = '';
$dbname = 'db_rerasa';
$port = 3307;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($host, $username, $password, $dbname, $port);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Database Connection Error: ' . $e->getMessage());

    throw new Exception('Terjadi gangguan koneksi ke server database.');
}

