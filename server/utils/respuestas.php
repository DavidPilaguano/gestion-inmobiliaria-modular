<?php
declare(strict_types=1);

final class Respuestas
{
    public static function json(
        array $contenido,
        int $codigo = 200
    ): void {

        http_response_code(
            $codigo
        );

        header(
            'Content-Type: application/json; charset=utf-8'
        );

        header(
            'Cache-Control: no-store, no-cache, must-revalidate'
        );

        header(
            'X-Content-Type-Options: nosniff'
        );

        $json = json_encode(
            $contenido,
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {

            http_response_code(500);

            $json = json_encode([
                'success' => false,
                'message' => 'Error interno al generar la respuesta JSON.'
            ]);
        }

        echo $json;

        exit;
    }

    public static function exito(
        $data = null,
        string $mensaje = 'Operaci�n realizada correctamente.',
        int $codigo = 200
    ): void {

        self::json(
            [
                'success' => true,
                'message' => $mensaje,
                'data' => $data
            ],
            $codigo
        );
    }

    public static function error(
        string $mensaje,
        int $codigo = 400,
        array $errores = []
    ): void {

        self::json(
            [
                'success' => false,
                'message' => $mensaje,
                'errors' => $errores
            ],
            $codigo
        );
    }

    public static function noAutorizado(): void
    {
        self::error(
            'No existe una sesi�n v�lida.',
            401
        );
    }

    public static function prohibido(): void
    {
        self::error(
            'No tiene permisos para realizar esta operaci�n.',
            403
        );
    }

    public static function noEncontrado(): void
    {
        self::error(
            'El recurso solicitado no existe.',
            404
        );
    }

    public static function conflicto(
        string $mensaje
    ): void {

        self::error(
            $mensaje,
            409
        );
    }
}