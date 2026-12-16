<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Este archivo solo puede ejecutarse desde la consola.\n");
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../repositories/RepositoryInterface.php';
require_once __DIR__ . '/../repositories/PostgresRepository.php';
require_once __DIR__ . '/../repositories/UsuarioRepository.php';
require_once __DIR__ . '/validaciones.php';

function leerEntrada(string $mensaje): string
{
    fwrite(STDOUT, $mensaje);

    $entrada = fgets(STDIN);

    return trim($entrada === false ? '' : $entrada);
}

function leerContrasena(string $mensaje): string
{
    fwrite(STDOUT, $mensaje);

    if (DIRECTORY_SEPARATOR === '\\') {
        $entrada = fgets(STDIN);
        return trim($entrada === false ? '' : $entrada);
    }

    system('stty -echo');
    $entrada = fgets(STDIN);
    system('stty echo');

    fwrite(STDOUT, PHP_EOL);

    return trim($entrada === false ? '' : $entrada);
}

try {
    $nombre = leerEntrada('Nombre del administrador: ');
    $correo = Validaciones::correoNormalizado(
        leerEntrada('Correo electr�nico: ')
    );

    if (!Validaciones::texto($nombre, 120)) {
        throw new InvalidArgumentException('El nombre no es v�lido.');
    }

    if (!Validaciones::correo($correo)) {
        throw new InvalidArgumentException('El correo electr�nico no es v�lido.');
    }

    $contrasena = leerContrasena('Contrase�a: ');
    $confirmacion = leerContrasena('Confirmar contrase�a: ');

    if (strlen($contrasena) < 12) {
        throw new InvalidArgumentException(
            'La contrase�a debe tener al menos 12 caracteres.'
        );
    }

    if ($contrasena !== $confirmacion) {
        throw new InvalidArgumentException('Las contrase�as no coinciden.');
    }

    $repositorio = new UsuarioRepository();

    if ($repositorio->buscarPorCorreo($correo) !== null) {
        throw new RuntimeException('Ya existe un usuario con ese correo.');
    }

    $usuario = [
        'nombre' => $nombre,
        'email' => $correo,
        'password_hash' => password_hash($contrasena, PASSWORD_DEFAULT),
        'rol' => 'ADMIN_SISTEMA',
        'activo' => true,
        'created_at' => date('Y-m-d H:i:s')
    ];

    $repositorio->crear($usuario);

    fwrite(STDOUT, "Administrador creado correctamente.\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
    exit(1);
}