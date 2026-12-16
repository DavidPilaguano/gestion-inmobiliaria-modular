<?php
declare(strict_types=1);
require_once __DIR__ . '/../repositories/UsuarioRepository.php';

final class LoginThrottle
{
    public static function autenticar(string $email, string $password, string $ip): array
    {
        return Database::transaccion(function (PDO $pdo) use ($email, $password, $ip): array {
            $buckets = [hash('sha256', 'account:' . mb_strtolower($email)), hash('sha256', 'ip:' . $ip)];
            sort($buckets);
            foreach ($buckets as $key) {
                $lock = $pdo->prepare('SELECT pg_advisory_xact_lock(7002, hashtext(:key))');
                $lock->execute([':key' => $key]);
                $insert = $pdo->prepare('INSERT INTO auth_limites (clave) VALUES (:key) ON CONFLICT DO NOTHING');
                $insert->execute([':key' => $key]);
                $reset = $pdo->prepare("UPDATE auth_limites SET fallos = 0, inicio = NOW() WHERE clave = :key AND inicio < NOW() - INTERVAL '15 minutes'");
                $reset->execute([':key' => $key]);
            }
            $check = $pdo->prepare('SELECT fallos FROM auth_limites WHERE clave IN (:a, :b)');
            $check->execute([':a' => $buckets[0], ':b' => $buckets[1]]);
            foreach ($check->fetchAll() as $row) {
                if ((int) $row['fallos'] >= 5) {
                    self::registrar($pdo, $email, $ip, 'LIMITADO');
                    return ['limitado' => true, 'usuario' => null];
                }
            }
            $user = (new UsuarioRepository())->buscarPorCorreo($email);
            // A fixed, valid dummy hash makes unknown-account checks use password_verify too.
            $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            $valid = password_verify($password, $hash) && $user !== null && $user['activo'];
            if ($valid) {
                $reset = $pdo->prepare('UPDATE auth_limites SET fallos = 0, inicio = NOW() WHERE clave = :key');
                $reset->execute([':key' => hash('sha256', 'account:' . mb_strtolower($email))]);
            } else {
                $update = $pdo->prepare('UPDATE auth_limites SET fallos = fallos + 1 WHERE clave IN (:a, :b)');
                $update->execute([':a' => $buckets[0], ':b' => $buckets[1]]);
            }
            self::registrar($pdo, $email, $ip, $valid ? 'EXITO' : 'FALLO');
            return ['limitado' => false, 'usuario' => $valid ? $user : null];
        });
    }

    private static function registrar(PDO $pdo, string $email, string $ip, string $resultado): void
    {
        $stmt = $pdo->prepare('INSERT INTO auth_eventos (cuenta_hash, ip, resultado) VALUES (:cuenta, :ip, :resultado)');
        $stmt->execute([':cuenta' => hash('sha256', mb_strtolower($email)), ':ip' => $ip, ':resultado' => $resultado]);
        error_log(json_encode(['evento' => 'login', 'cuenta_hash' => hash('sha256', mb_strtolower($email)), 'resultado' => $resultado]));
    }
}
