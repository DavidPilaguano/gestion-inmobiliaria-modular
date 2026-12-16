<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/seguridad.php';
$secret = trim((string) @file_get_contents('/run/secrets/internal_token'));
if ($secret === '' || !hash_equals($secret, (string) ($_SERVER['HTTP_X_INTERNAL_TOKEN'] ?? ''))) {
    Respuestas::prohibido();
}
$usuario = exigirSesion();
$token = $_SESSION['csrf_token'] ?? '';
session_write_close();
Respuestas::json(['usuario' => $usuario, 'csrf_token' => $token]);
