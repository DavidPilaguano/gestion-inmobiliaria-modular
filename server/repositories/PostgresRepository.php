<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/RepositoryInterface.php';
require_once __DIR__ . '/../utils/Paginacion.php';

abstract class PostgresRepository implements RepositoryInterface
{
    protected PDO $pdo;

    protected string $tabla;

    /** @var string[] */
    protected array $columnasPermitidas = [];

    /** @var string[] */
    protected array $camposIdTexto = [
        'id',
        'propiedad_id',
        'usuario_id',
        'contrato_id',
        'movimiento_id',
    ];

    public function __construct(string $tabla, array $columnasPermitidas)
    {
        $this->pdo = Database::conexion();
        $this->tabla = $tabla;
        $this->columnasPermitidas = $columnasPermitidas;
    }

    public function obtenerTodos(): array
    {
        return Paginacion::consultar($this->pdo, 'SELECT * FROM ' . $this->tabla . ' ORDER BY id ASC', [], fn(array $fila): array => $this->normalizarFila($fila));
    }

    public function buscarPorId($id): ?array
    {
        $idEntero = $this->enteroId($id);

        if ($idEntero === null) {
            return null;
        }

        $sql = sprintf(
            'SELECT * FROM %s WHERE id = :id LIMIT 1',
            $this->tabla
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idEntero]);
        $fila = $stmt->fetch();

        return is_array($fila) ? $this->normalizarFila($fila) : null;
    }

    public function crear(array $datos): array
    {
        $filtrados = $this->filtrarColumnas($datos);

        if ($filtrados === []) {
            throw new InvalidArgumentException(
                'No existen columnas v�lidas para insertar en ' . $this->tabla . '.'
            );
        }

        $columnas = array_keys($filtrados);
        $placeholders = array_map(
            static fn (string $col): string => ':' . $col,
            $columnas
        );

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s) RETURNING *',
            $this->tabla,
            implode(', ', $columnas),
            implode(', ', $placeholders)
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->enlazarParametros($filtrados));
        $creado = $stmt->fetch();

        if (!is_array($creado)) {
            throw new RuntimeException('No fue posible recuperar el registro creado.');
        }

        return $this->normalizarFila($creado);
    }

    public function actualizar($id, array $datos): ?array
    {
        $idEntero = $this->enteroId($id);

        if ($idEntero === null) {
            return null;
        }

        $filtrados = $this->filtrarColumnas($datos);
        unset($filtrados['id']);

        if ($filtrados === []) {
            return $this->buscarPorId($idEntero);
        }

        $asignaciones = array_map(
            static fn (string $col): string => sprintf('%s = :%s', $col, $col),
            array_keys($filtrados)
        );

        $sql = sprintf(
            'UPDATE %s SET %s WHERE id = :__id RETURNING *',
            $this->tabla,
            implode(', ', $asignaciones)
        );

        $parametros = $this->enlazarParametros($filtrados);
        $parametros[':__id'] = $idEntero;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
        $actualizado = $stmt->fetch();

        return is_array($actualizado) ? $this->normalizarFila($actualizado) : null;
    }

    public function eliminar($id): bool
    {
        $idEntero = $this->enteroId($id);

        if ($idEntero === null) {
            return false;
        }

        $sql = sprintf(
            'DELETE FROM %s WHERE id = :id',
            $this->tabla
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $idEntero]);

        return $stmt->rowCount() > 0;
    }

    protected function enteroId($id): ?int
    {
        if (is_int($id)) {
            return $id > 0 ? $id : null;
        }

        if (is_string($id)) {
            $limpio = trim($id);
            if ($limpio !== '' && ctype_digit($limpio)) {
                $numero = (int) $limpio;
                return $numero > 0 ? $numero : null;
            }
        }

        return null;
    }

    protected function filtrarColumnas(array $datos): array
    {
        $resultado = [];

        foreach ($this->columnasPermitidas as $columna) {
            if (array_key_exists($columna, $datos)) {
                $resultado[$columna] = $datos[$columna];
            }
        }

        return $resultado;
    }

    protected function enlazarParametros(array $datos): array
    {
        $parametros = [];

        foreach ($datos as $columna => $valor) {
            if (is_bool($valor)) {
                $parametros[':' . $columna] = $valor ? 'true' : 'false';
            } else {
                $parametros[':' . $columna] = $valor;
            }
        }

        return $parametros;
    }

    protected function normalizarFila(array $fila): array
    {
        foreach ($this->camposIdTexto as $campo) {
            if (isset($fila[$campo]) && $fila[$campo] !== null) {
                $fila[$campo] = (string) $fila[$campo];
            }
        }

        return $fila;
    }
}
