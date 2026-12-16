<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Configuraci�n central
|--------------------------------------------------------------------------
|
| No almacenar credenciales sensibles aqu�.
|
*/

if (!defined('APP_NAME')) {

    define(
        'APP_NAME',
        'Sistema Web de Gesti�n Inmobiliaria'
    );

    define(
        'APP_VERSION',
        '0.2.0'
    );

    define(
        'ROOT_PATH',
        dirname(__DIR__, 2)
    );

    define(
        'SERVER_PATH',
        dirname(__DIR__)
    );

    define(
        'STORAGE_PATH',
        SERVER_PATH . '/storage'
    );

    define(
        'DATA_PATH',
        STORAGE_PATH . '/data'
    );

    define(
        'DOCUMENTS_PATH',
        STORAGE_PATH . '/documentos'
    );

    define(
        'CONTRACTS_PATH',
        DOCUMENTS_PATH . '/contratos'
    );

    define(
        'RECEIPTS_PATH',
        DOCUMENTS_PATH . '/comprobantes'
    );

    define(
        'ACTS_PATH',
        DOCUMENTS_PATH . '/actas'
    );

    define(
        'SESSION_NAME',
        'GESTION_INMOBILIARIA_SESSION'
    );

    define(
        'SESSION_LIFETIME',
        1800
    );

    define(
        'MAX_FILE_SIZE',
        10 * 1024 * 1024
    );

    define(
        'ALLOWED_CONTRACT_TYPES',
        [
            'application/pdf'
        ]
    );

    define(
        'ALLOWED_RECEIPT_EXTENSIONS',
        [
            'pdf',
            'jpg',
            'jpeg',
            'png'
        ]
    );
}

/*
|--------------------------------------------------------------------------
| HTTPS
|--------------------------------------------------------------------------
*/

$isHttps = false;

if (
    php_sapi_name() !== 'cli' &&
    isset($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
) {
    $isHttps = true;
}

/*
|--------------------------------------------------------------------------
| Configuraci�n de sesi�n
|--------------------------------------------------------------------------
*/

if (
    session_status() === PHP_SESSION_NONE
) {

    ini_set(
        'session.use_only_cookies',
        '1'
    );

    ini_set(
        'session.use_strict_mode',
        '1'
    );

    ini_set(
        'session.cookie_httponly',
        '1'
    );

    ini_set(
        'session.cookie_samesite',
        'Strict'
    );

    session_name(
        SESSION_NAME
    );

    session_set_cookie_params(
        [
            'lifetime' => SESSION_LIFETIME,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Strict'
        ]
    );
}

/*
|--------------------------------------------------------------------------
| Zona horaria
|--------------------------------------------------------------------------
*/

date_default_timezone_set(
    'America/Guayaquil'
);

/*
|--------------------------------------------------------------------------
| Errores
|--------------------------------------------------------------------------
*/

ini_set(
    'display_errors',
    '0'
);

ini_set(
    'log_errors',
    '1'
);

/*
|--------------------------------------------------------------------------
| Directorios requeridos
|--------------------------------------------------------------------------
*/

$requiredDirectories = [
    DATA_PATH,
    CONTRACTS_PATH,
    RECEIPTS_PATH,
    ACTS_PATH
];

foreach ($requiredDirectories as $directory) {

    if (!is_dir($directory)) {

        $created = mkdir(
            $directory,
            0750,
            true
        );

        if (!$created) {

            throw new RuntimeException(
                'No fue posible crear el directorio: ' .
                $directory
            );
        }
    }
}
