<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

final class Archivos
{
    private const MIME_PDF = [
        'application/pdf'
    ];

    private const MIME_COMPROBANTES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    private static function validarArchivo(
        array $archivo,
        array $mimesPermitidos,
        array $extensionesPermitidas
    ): array {

        if (
            !isset($archivo['error']) ||
            is_array($archivo['error'])
        ) {
            throw new InvalidArgumentException(
                'Archivo no v�lido.'
            );
        }

        if (
            $archivo['error'] !== UPLOAD_ERR_OK
        ) {
            throw new RuntimeException(
                self::mensajeErrorCarga(
                    (int) $archivo['error']
                )
            );
        }

        if (
            !isset(
                $archivo['tmp_name'],
                $archivo['name'],
                $archivo['size']
            ) ||
            !is_uploaded_file(
                $archivo['tmp_name']
            )
        ) {
            throw new InvalidArgumentException(
                'La carga del archivo no es v�lida.'
            );
        }

        if (
            (int) $archivo['size'] <= 0
        ) {
            throw new InvalidArgumentException(
                'El archivo est� vac�o.'
            );
        }

        if (
            (int) $archivo['size'] >
            MAX_FILE_SIZE
        ) {
            throw new InvalidArgumentException(
                'El archivo supera el tama�o m�ximo permitido de 10 MB.'
            );
        }

        $extension = strtolower(
            pathinfo(
                (string) $archivo['name'],
                PATHINFO_EXTENSION
            )
        );

        if (
            !in_array(
                $extension,
                $extensionesPermitidas,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Extensi�n de archivo no permitida.'
            );
        }

        $finfo = new finfo(
            FILEINFO_MIME_TYPE
        );

        $mime = $finfo->file(
            $archivo['tmp_name']
        );

        if (
            !in_array(
                $mime,
                $mimesPermitidos,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'El tipo real del archivo no est� permitido.'
            );
        }

        return [
            'extension' => $extension,
            'mime' => $mime,
            'tamano' => (int) $archivo['size']
        ];
    }

    private static function mensajeErrorCarga(
        int $codigo
    ): string {

        switch ($codigo) {

            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'El archivo supera el tama�o permitido.';

            case UPLOAD_ERR_PARTIAL:
                return 'El archivo se carg� parcialmente.';

            case UPLOAD_ERR_NO_FILE:
                return 'No se recibi� ning�n archivo.';

            case UPLOAD_ERR_NO_TMP_DIR:
                return 'No existe el directorio temporal.';

            case UPLOAD_ERR_CANT_WRITE:
                return 'No se pudo escribir el archivo.';

            case UPLOAD_ERR_EXTENSION:
                return 'Una extensi�n del servidor rechaz� el archivo.';

            default:
                return 'Ocurri� un error al cargar el archivo.';
        }
    }

    private static function guardar(
        array $archivo,
        string $directorio,
        array $mimes,
        array $extensiones
    ): array {

        $validacion =
            self::validarArchivo(
                $archivo,
                $mimes,
                $extensiones
            );

        if (!is_dir($directorio)) {

            if (
                !mkdir(
                    $directorio,
                    0750,
                    true
                )
                &&
                !is_dir($directorio)
            ) {

                throw new RuntimeException(
                    'No se pudo crear el directorio de almacenamiento.'
                );
            }
        }

        $nombre =
            bin2hex(
                random_bytes(24)
            )
            . '.'
            . $validacion['extension'];

        $destino =
            rtrim(
                $directorio,
                DIRECTORY_SEPARATOR
            )
            . DIRECTORY_SEPARATOR
            . $nombre;

        if (
            !move_uploaded_file(
                $archivo['tmp_name'],
                $destino
            )
        ) {

            throw new RuntimeException(
                'No se pudo almacenar el archivo.'
            );
        }

        @chmod(
            $destino,
            0640
        );

        return [
            'nombre' => $nombre,
            'nombre_original' => basename(
                (string) $archivo['name']
            ),
            'ruta' => $destino,
            'mime' => $validacion['mime'],
            'tamano' => $validacion['tamano'],
            'fecha_carga' =>
                date('Y-m-d H:i:s')
        ];
    }

    public static function guardarContrato(
        array $archivo
    ): array {

        return self::guardar(
            $archivo,
            CONTRACTS_PATH,
            self::MIME_PDF,
            ['pdf']
        );
    }

    public static function guardarComprobante(
        array $archivo
    ): array {

        return self::guardar(
            $archivo,
            RECEIPTS_PATH,
            self::MIME_COMPROBANTES,
            [
                'pdf',
                'jpg',
                'jpeg',
                'png',
                'webp'
            ]
        );
    }

    public static function guardarActa(
        array $archivo
    ): array {

        return self::guardar(
            $archivo,
            ACTS_PATH,
            self::MIME_PDF,
            ['pdf']
        );
    }

    public static function eliminar(
        string $ruta
    ): bool {

        $base = realpath(
            DOCUMENTS_PATH
        );

        $archivo = realpath(
            $ruta
        );

        if (
            $base === false ||
            $archivo === false
        ) {
            return false;
        }

        $prefijo =
            rtrim(
                $base,
                DIRECTORY_SEPARATOR
            )
            . DIRECTORY_SEPARATOR;

        if (
            substr(
                $archivo,
                0,
                strlen($prefijo)
            ) !== $prefijo
        ) {
            return false;
        }

        return
            is_file($archivo)
            &&
            unlink($archivo);
    }

    public static function descargar(array $documento, string $directorio): never
    {
        $base = realpath($directorio);
        $ruta = realpath((string) ($documento['ruta'] ?? ''));
        if ($base === false || $ruta === false || !is_file($ruta) ||
            !str_starts_with($ruta, $base . DIRECTORY_SEPARATOR)) {
            Respuestas::noEncontrado();
        }
        $hash = hash_file('sha256', $ruta);
        if (empty($documento['sha256']) || !$hash || !hash_equals($documento['sha256'], $hash)) {
            throw new RuntimeException('La integridad del documento no pudo verificarse.');
        }
        header('Content-Type: ' . $documento['mime']);
        header('Content-Disposition: attachment; filename="' . basename($documento['nombre']) . '"');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($ruta);
        exit;
    }
}
