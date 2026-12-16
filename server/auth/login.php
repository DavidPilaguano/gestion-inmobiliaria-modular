<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../utils/respuestas.php';
require_once __DIR__ . '/../repositories/UsuarioRepository.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Respuestas::error(
        'M�todo HTTP no permitido.',
        405
    );
}

session_start();

/*
|--------------------------------------------------------------------------
| Protecci�n CSRF
|--------------------------------------------------------------------------
*/

$tokenEnviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
$tokenSesion = $_SESSION['csrf_token'] ?? '';

if (
    $tokenSesion === '' ||
    $tokenEnviado === '' ||
    !hash_equals($tokenSesion, $tokenEnviado)
) {
    Respuestas::error(
        'Solicitud no v�lida.',
        403
    );
}

/*
|--------------------------------------------------------------------------
| Lectura de JSON
|--------------------------------------------------------------------------
*/

$entrada = json_decode(
    file_get_contents('php://input'),
    true
);

if (!is_array($entrada)) {
    Respuestas::error(
        'Formato de solicitud inv�lido.',
        400
    );
}

$email = trim(
    (string) ($entrada['email'] ?? $entrada['correo'] ?? '')
);

$password = (string) (
    $entrada['password'] ?? $entrada['contrasena'] ?? ''
);

if (
    $email === '' ||
    $password === ''
) {
    Respuestas::error(
        'Debe ingresar correo y contrase�a.',
        400
    );
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    Respuestas::error(
        'Debe ingresar correo y contrase�a.',
        400
    );
}

/*
|--------------------------------------------------------------------------
| B�squeda del usuario
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../utils/LoginThrottle.php';
$ip = $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
if (!filter_var($ip, FILTER_VALIDATE_IP)) { $ip = '127.0.0.1'; }
$resultado = LoginThrottle::autenticar($email, $password, $ip);
if ($resultado['limitado']) {
    header('Retry-After: 900');
    Respuestas::error('Demasiados intentos. Intente de nuevo en 15 minutos.', 429);
}
$usuario = $resultado['usuario'];

/*
|--------------------------------------------------------------------------
| Validaci�n de credenciales
|--------------------------------------------------------------------------
*/

if ($usuario === null) {
    Respuestas::error('Credenciales incorrectas o usuario inactivo.', 401);
}

/*
|--------------------------------------------------------------------------
| Roles admitidos
|--------------------------------------------------------------------------
*/

$rolesValidos = [
    'PROPIETARIO',
    'ADMIN_EXTERNO',
    'ADMIN_SISTEMA'
];

if (
    !in_array(
        $usuario['rol'] ?? '',
        $rolesValidos,
        true
    )
) {
    Respuestas::error(
        'La cuenta no tiene un rol v�lido.',
        403
    );
}

/*
|--------------------------------------------------------------------------
| Protecci�n contra fijaci�n de sesi�n
|--------------------------------------------------------------------------
*/

session_regenerate_id(true);

/*
|--------------------------------------------------------------------------
| Datos de sesi�n
|--------------------------------------------------------------------------
*/

$_SESSION['usuario'] = [
    'id' => (string) ($usuario['id'] ?? ''),
    'nombre' => (string) ($usuario['nombre'] ?? ''),
    'email' => (string) ($usuario['email'] ?? ''),
    'rol' => (string) ($usuario['rol'] ?? ''),
    'propiedades_asignadas' => is_array(
        $usuario['propiedades_asignadas'] ?? null
    )
        ? $usuario['propiedades_asignadas']
        : []
];

$_SESSION['ultima_actividad'] = time();

/*
|--------------------------------------------------------------------------
| Renovaci�n de CSRF
|--------------------------------------------------------------------------
*/

$_SESSION['csrf_token'] = bin2hex(
    random_bytes(32)
);

/*
|--------------------------------------------------------------------------
| Respuesta
|--------------------------------------------------------------------------
*/

Respuestas::exito(
    [
        'usuario' => $_SESSION['usuario'],
        'csrf_token' => $_SESSION['csrf_token']
    ],
    'Inicio de sesi�n correcto.'
);