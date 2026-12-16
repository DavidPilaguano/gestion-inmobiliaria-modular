<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class Database
{
    private static ?PDO $conexion = null;

    public static function conexion(): PDO
    {
        if (self::$conexion instanceof PDO) {
            return self::$conexion;
        }

        self::cargarEnvSiExiste();

        $host = self::obtenerEnv('DB_HOST', 'db');
        $port = self::obtenerEnv('DB_PORT', '5432');
        $dbname = self::obtenerEnv('DB_NAME', self::obtenerEnv('POSTGRES_DB', 'inmobiliaria'));
        $user = self::obtenerEnv('DB_USER', self::obtenerEnv('POSTGRES_USER', 'inmo_app'));
        $password = self::obtenerEnv('DB_PASSWORD', self::obtenerEnv('POSTGRES_PASSWORD', ''));

        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            $host,
            $port,
            $dbname
        );

        self::$conexion = new PDO(
            $dsn,
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]
        );

        return self::$conexion;
    }

    public static function reiniciar(): void
    {
        self::$conexion = null;
    }

    public static function transaccion(callable $operacion): mixed
    {
        $pdo = self::conexion();
        if ($pdo->inTransaction()) {
            return $operacion($pdo);
        }
        $pdo->beginTransaction();
        try {
            $resultado = $operacion($pdo);
            $pdo->commit();
            return $resultado;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function bloquearPropiedad(string $id): void
    {
        if (!ctype_digit($id) || (int) $id <= 0 || (int) $id > 2147483647) {
            throw new InvalidArgumentException('Identificador de propiedad inv�lido.');
        }
        if (!self::conexion()->inTransaction()) {
            throw new LogicException('El bloqueo requiere una transacci�n.');
        }
        $stmt = self::conexion()->prepare('SELECT pg_advisory_xact_lock(7001, CAST(:id AS integer))');
        $stmt->execute([':id' => $id]);
    }

    private static function obtenerEnv(string $clave, string $defecto = ''): string
    {
        $secretPath = getenv($clave . '_FILE');
        if ($secretPath !== false && $secretPath !== '') {
            $secret = @file_get_contents($secretPath);
            if ($secret === false || trim($secret) === '') {
                throw new RuntimeException('Secreto de base de datos no disponible.');
            }
            return trim($secret);
        }
        $valor = getenv($clave);

        if ($valor !== false && $valor !== '') {
            return (string) $valor;
        }

        if (isset($_ENV[$clave]) && $_ENV[$clave] !== '') {
            return (string) $_ENV[$clave];
        }

        if (isset($_SERVER[$clave]) && $_SERVER[$clave] !== '') {
            return (string) $_SERVER[$clave];
        }

        return $defecto;
    }

    private static function cargarEnvSiExiste(): void
    {
        $rutaEnv = ROOT_PATH . '/.env';

        if (!is_file($rutaEnv) || !is_readable($rutaEnv)) {
            return;
        }

        $lineas = file($rutaEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lineas === false) {
            return;
        }

        foreach ($lineas as $linea) {
            $linea = trim($linea);

            if ($linea === '' || str_starts_with($linea, '#')) {
                continue;
            }

            $pos = strpos($linea, '=');

            if ($pos === false) {
                continue;
            }

            $clave = trim(substr($linea, 0, $pos));
            $valor = trim(substr($linea, $pos + 1));

            if ($clave === '') {
                continue;
            }

            if (
                (str_starts_with($valor, '"') && str_ends_with($valor, '"')) ||
                (str_starts_with($valor, "'") && str_ends_with($valor, "'"))
            ) {
                $valor = substr($valor, 1, -1);
            }

            if (getenv($clave) === false) {
                putenv("{$clave}={$valor}");
                $_ENV[$clave] = $valor;
            }
        }
    }
}
