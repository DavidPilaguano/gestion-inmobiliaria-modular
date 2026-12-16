<?php
declare(strict_types=1);

final class AuthContext
{
    public static function cargar(): array
    {
        $cookie = (string) ($_COOKIE[SESSION_NAME] ?? '');
        if (!preg_match('/^[a-zA-Z0-9,-]{16,128}$/D', $cookie)) {
            Respuestas::noAutorizado();
        }
        $secret = trim((string) @file_get_contents('/run/secrets/internal_token'));
        if ($secret === '') {
            throw new RuntimeException('Falta el secreto de comunicaci�n interna.');
        }
        $context = stream_context_create(['http' => [
            'method' => 'GET', 'timeout' => 5, 'ignore_errors' => true,
            'header' => "Cookie: " . SESSION_NAME . "=$cookie\r\nX-Internal-Token: $secret\r\n",
        ]]);
        $raw = @file_get_contents(rtrim((string) getenv('AUTH_SERVICE_URL'), '/') . '/server/internal/sesion.php', false, $context);
        $status = (string) ($http_response_header[0] ?? '');
        if (str_contains($status, ' 401 ')) {
            Respuestas::noAutorizado();
        }
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!str_contains($status, ' 200 ') || !is_array($data) || empty($data['usuario']['id'])) {
            Respuestas::error('El servicio de autenticaci�n no est� disponible.', 503);
        }
        return $data;
    }
}
