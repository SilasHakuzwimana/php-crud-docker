<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

try {
    $conn = db_connect();
    $data = handle_request($conn);
} catch (mysqli_sql_exception $ex) {
    error_log('DB error: ' . $ex->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again later.');
}

render('layout', $data);
