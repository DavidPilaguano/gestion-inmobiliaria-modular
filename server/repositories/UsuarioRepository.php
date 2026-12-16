<?php
declare(strict_types=1);

require_once __DIR__ . '/PostgresRepository.php';

final class UsuarioRepository extends PostgresRepository
{
    public function __construct()
    {
        parent::__construct(
            'usuarios',
            [
                'nombre',
                'email',
                'password_hash',
                'rol',
                'activo',
                'created_at',
            ]
        );
    }

    public function obtenerTodos(): array
    {
        $filas = parent::obtenerTodos();

        foreach ($filas as $indice => $fila) {
            $filas[$indice] = $this->hidratarUsuario($fila);
        }

        return $filas;
    }

    public function buscarPorId($id): ?array
    {
        $fila = parent::buscarPorId($id);

        return $fila !== null ? $this->hidratarUsuario($fila) : null;
    }

    public function buscarPorCorreo(string $correo): ?array
    {
        $correoNormalizado = function_exists('mb_strtolower')
            ? mb_strtolower(trim($correo), 'UTF-8')
            : strtolower(trim($correo));

        $stmt = $this->pdo->prepare(
            'SELECT * FROM usuarios WHERE LOWER(email) = :email LIMIT 1'
        );
        $stmt->execute([':email' => $correoNormalizado]);
        $fila = $stmt->fetch();

        if (!is_array($fila)) {
            return null;
        }

        return $this->hidratarUsuario($this->normalizarFila($fila));
    }

    public function crear(array $datos): array
    {
        if (empty($datos['email'])) {
            throw new InvalidArgumentException(
                'El correo del usuario es obligatorio.'
            );
        }

        if (empty($datos['password_hash'])) {
            throw new InvalidArgumentException(
                'El hash de contrase�a es obligatorio.'
            );
        }

        $datos['email'] = function_exists('mb_strtolower')
            ? mb_strtolower(trim((string) $datos['email']), 'UTF-8')
            : strtolower(trim((string) $datos['email']));

        if ($this->buscarPorCorreo($datos['email']) !== null) {
            throw new DomainException(
                'Ya existe un usuario con ese correo.'
            );
        }

        $rolesPermitidos = [
            'PROPIETARIO',
            'ADMIN_EXTERNO',
            'ADMIN_SISTEMA',
        ];

        if (!in_array($datos['rol'] ?? '', $rolesPermitidos, true)) {
            throw new InvalidArgumentException('Rol no v�lido.');
        }

        if (empty($datos['nombre'])) {
            $datos['nombre'] = 'Usuario';
        }

        if (!isset($datos['activo'])) {
            $datos['activo'] = true;
        }

        $propiedadesAsignadas = is_array($datos['propiedades_asignadas'] ?? null)
            ? $datos['propiedades_asignadas']
            : [];

        unset($datos['password'], $datos['propiedades_asignadas']);

        $this->pdo->beginTransaction();

        try {
            $creado = parent::crear($datos);
            $this->sincronizarPropiedades((int) $creado['id'], $propiedadesAsignadas);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->hidratarUsuario($creado);
    }

    public function actualizar($id, array $datos): ?array
    {
        $tienePropiedades = array_key_exists('propiedades_asignadas', $datos);
        $propiedadesAsignadas = is_array($datos['propiedades_asignadas'] ?? null)
            ? $datos['propiedades_asignadas']
            : [];

        unset($datos['password'], $datos['propiedades_asignadas']);

        $this->pdo->beginTransaction();

        try {
            $actualizado = parent::actualizar($id, $datos);

            if ($actualizado === null) {
                $this->pdo->rollBack();
                return null;
            }

            if ($tienePropiedades) {
                $this->sincronizarPropiedades((int) $actualizado['id'], $propiedadesAsignadas);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->hidratarUsuario($actualizado);
    }

    private function hidratarUsuario(array $usuario): array
    {
        $usuario['activo'] = (bool) ($usuario['activo'] ?? false);

        $stmt = $this->pdo->prepare(
            'SELECT propiedad_id FROM usuario_propiedades WHERE usuario_id = :usuario_id ORDER BY propiedad_id ASC'
        );
        $stmt->execute([':usuario_id' => (int) $usuario['id']]);
        $filas = $stmt->fetchAll();

        $usuario['propiedades_asignadas'] = array_map(
            static fn (array $fila): string => (string) $fila['propiedad_id'],
            $filas
        );

        return $usuario;
    }

    private function sincronizarPropiedades(int $usuarioId, array $propiedadesIds): void
    {
        $stmtDelete = $this->pdo->prepare(
            'DELETE FROM usuario_propiedades WHERE usuario_id = :usuario_id'
        );
        $stmtDelete->execute([':usuario_id' => $usuarioId]);

        if ($propiedadesIds === []) {
            return;
        }

        $stmtInsert = $this->pdo->prepare(
            'INSERT INTO usuario_propiedades (usuario_id, propiedad_id) VALUES (:usuario_id, :propiedad_id) ON CONFLICT DO NOTHING'
        );

        foreach ($propiedadesIds as $propiedadId) {
            $idEntero = $this->enteroId($propiedadId);
            if ($idEntero !== null) {
                $stmtInsert->execute([
                    ':usuario_id' => $usuarioId,
                    ':propiedad_id' => $idEntero,
                ]);
            }
        }
    }
}
