<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../utils/respuestas.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Respuestas::error('M�todo HTTP no permitido.', 405);
}

session_start();

$tokenEnviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$tokenSesion = $_SESSION['csrf_token'] ?? '';

if (
    $tokenSesion === '' ||
    $tokenEnviado === '' ||
    !hash_equals($tokenSesion, $tokenEnviado)
) {
    Respuestas::error('Solicitud no v�lida.', 403);
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $parametros = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $parametros['path'],
            'domain' => $parametros['domain'],
            'secure' => $parametros['secure'],
            'httponly' => $parametros['httponly'],
            'samesite' => 'Strict'
        ]
    );
}

session_destroy();

Respuestas::exito(
    null,
    'Sesi�n cerrada correctamente.'
);