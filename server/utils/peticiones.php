<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/rutas.php';

function obtenerDatosEntrada(): array
{
    $contenido = file_get_contents(
        'php://input'
    );

    if (
        $contenido === false ||
        trim($contenido) === ''
    ) {
        return [];
    }

    $datos = json_decode(
        $contenido,
        true
    );

    if (
        json_last_error() !== JSON_ERROR_NONE ||
        !is_array($datos)
    ) {

        Respuestas::error(
            'El cuerpo de la solicitud no contiene JSON v�lido.',
            400
        );
    }

    return $datos;
}

function exigirTokenCsrf(): void
{
    $token =
        $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? '';

    if (
        !isset($_SESSION['csrf_token']) ||
        !is_string($token) ||
        $token === '' ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $token
        )
    ) {

        Respuestas::error(
            'Token de seguridad inv�lido o vencido.',
            419
        );
    }
}

function obtenerParametro(
    string $nombre,
    $defecto = null
)
{
    return $_GET[$nombre]
        ?? $defecto;
}

function exigirParametro(
    string $nombre
): string
{
    $valor =
        $_GET[$nombre]
        ?? null;

    if (
        !is_string($valor) ||
        trim($valor) === ''
    ) {

        Respuestas::error(
            "Falta el par�metro requerido: {$nombre}.",
            400
        );
    }

    return trim($valor);
}

function obtenerArchivoEntrada(
    string $nombre
): ?array
{
    if (!isset($_FILES[$nombre])) {
        return null;
    }

    if (
        is_array(
            $_FILES[$nombre]['name']
            ?? null
        )
    ) {

        Respuestas::error(
            'No se admite una carga m�ltiple en este campo.',
            400
        );
    }

    return $_FILES[$nombre];
}

function ejecutarControlador(
    callable $operacion
): void
{
    try {

        $resultado =
            $operacion();

        if ($resultado !== null) {

            Respuestas::exito(
                $resultado
            );
        }

        Respuestas::exito([]);

    } catch (
        InvalidArgumentException $e
    ) {

        Respuestas::error(
            $e->getMessage(),
            422
        );

    } catch (
        DomainException $e
    ) {

        Respuestas::error(
            $e->getMessage(),
            409
        );

    } catch (
        OutOfBoundsException $e
    ) {

        Respuestas::noEncontrado();

    } catch (
        Throwable $e
    ) {

        error_log(
            $e->__toString()
        );

        Respuestas::error(
            'Ocurri� un error interno al procesar la solicitud.',
            500
        );
    }
}