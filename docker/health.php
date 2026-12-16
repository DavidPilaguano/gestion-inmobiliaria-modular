<?php
 declare(strict_types=1);
require_once __DIR__ . '/server/config/database.php';
header('Content-Type: text/plain');
try {
    Database::conexion()->query('SELECT 1');
    echo 'ok';
} catch (Throwable $e) {
    http_response_code(503);
    echo 'unavailable';
}
