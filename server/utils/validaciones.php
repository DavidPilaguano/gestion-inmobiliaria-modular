<?php
declare(strict_types=1);

final class Validaciones
{
    public static function texto(
        $valor,
        int $maximo = 255,
        bool $obligatorio = true
    ): bool {

        if (!is_string($valor)) {

            return !$obligatorio &&
                ($valor === null || $valor === '');
        }

        $valor = trim($valor);

        if (
            $obligatorio &&
            $valor === ''
        ) {
            return false;
        }

        return self::longitud(
            $valor
        ) <= $maximo;
    }

    private static function longitud(
        string $valor
    ): int {

        return function_exists('mb_strlen')
            ? mb_strlen(
                $valor,
                'UTF-8'
            )
            : strlen($valor);
    }

    public static function correo(
        $correo
    ): bool {

        return is_string($correo) &&
            filter_var(
                trim($correo),
                FILTER_VALIDATE_EMAIL
            ) !== false;
    }

    public static function entero(
        $valor,
        int $minimo = 0,
        ?int $maximo = null
    ): bool {

        $validado = filter_var(
            $valor,
            FILTER_VALIDATE_INT
        );

        if (
            $validado === false ||
            $validado < $minimo
        ) {
            return false;
        }

        return $maximo === null ||
            $validado <= $maximo;
    }

    public static function numero(
        $valor,
        float $minimo = 0,
        ?float $maximo = null
    ): bool {

        if (!is_numeric($valor)) {
            return false;
        }

        $numero = (float) $valor;

        if (
            !is_finite($numero) ||
            $numero < $minimo
        ) {
            return false;
        }

        return $maximo === null ||
            $numero <= $maximo;
    }

    public static function monto(
        $valor
    ): bool {

        return self::numero(
            $valor,
            0,
            999999999999.99
        ) &&
        round(
            (float) $valor,
            2
        ) === (float) $valor;
    }

    public static function fecha(
        $fecha
    ): bool {

        if (!is_string($fecha)) {
            return false;
        }

        $objeto =
            DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fecha
            );

        return
            $objeto !== false &&
            $objeto->format('Y-m-d') === $fecha;
    }

    public static function fechaHora(
        $fecha
    ): bool {

        if (!is_string($fecha)) {
            return false;
        }

        try {

            new DateTimeImmutable(
                $fecha
            );

            return true;

        } catch (Throwable $e) {

            return false;
        }
    }

    public static function fechaDesdeHasta(
        string $desde,
        string $hasta
    ): bool {

        if (
            !self::fecha($desde) ||
            !self::fecha($hasta)
        ) {
            return false;
        }

        return $desde <= $hasta;
    }

    public static function enum(
        $valor,
        array $permitidos
    ): bool {

        return is_string($valor) &&
            in_array(
                $valor,
                $permitidos,
                true
            );
    }

    public static function identificador(
        $id
    ): bool {

        return is_string($id) &&
            preg_match(
                '/^[a-zA-Z0-9_-]{1,80}$/',
                $id
            ) === 1;
    }

    public static function arreglo(
        $valor
    ): bool {

        return is_array($valor);
    }

    public static function correoNormalizado(
        string $correo
    ): string {

        $correo = trim(
            $correo
        );

        return function_exists('mb_strtolower')
            ? mb_strtolower(
                $correo,
                'UTF-8'
            )
            : strtolower($correo);
    }

    public static function textoNormalizado(
        string $texto
    ): string {

        return trim(
            preg_replace(
                '/\s+/',
                ' ',
                $texto
            ) ?? ''
        );
    }

    public static function limpiarTexto(
        string $texto
    ): string {

        return htmlspecialchars(
            trim($texto),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    public static function listaDeValores(
        $valores,
        array $permitidos
    ): bool {

        if (!is_array($valores)) {
            return false;
        }

        foreach (
            $valores as $valor
        ) {

            if (
                !self::enum(
                    $valor,
                    $permitidos
                )
            ) {
                return false;
            }
        }

        return true;
    }

    public static function archivoPermitido(
        string $nombre,
        array $extensiones
    ): bool {

        $extension = strtolower(
            pathinfo(
                $nombre,
                PATHINFO_EXTENSION
            )
        );

        return in_array(
            $extension,
            $extensiones,
            true
        );
    }
}