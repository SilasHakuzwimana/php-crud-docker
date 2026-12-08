<?php
declare(strict_types=1);

function db_connect(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $host   = getenv('DB_HOST')     ?: 'localhost';
    $user   = getenv('DB_USERNAME') ?: '';
    $pass   = getenv('DB_PASSWORD') ?: '';
    $name   = getenv('DB_DATABASE') ?: '';
    $port   = (int) (getenv('DB_PORT') ?: 3306);
    $useSsl = filter_var(getenv('DB_USE_SSL') ?: 'false', FILTER_VALIDATE_BOOLEAN);

    $conn = mysqli_init();

   if ($useSsl) {
    $caCert = __DIR__ . '/ca.pem';
    if (!is_file($caCert)) {
        throw new RuntimeException("CA certificate not found at $caCert");
    }
    $conn->ssl_set(null, null, $caCert, null, null);
    }

    // Pass the flag in real_connect instead
    $flags = $useSsl ? MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT : 0;
    $conn->real_connect($host, $user, $pass, $name, $port, null, $flags);
    $conn->set_charset('utf8mb4');

    return $conn;
}