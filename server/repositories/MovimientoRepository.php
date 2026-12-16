<?php
declare(strict_types=1);

require_once __DIR__ . '/PostgresRepository.php';

final class MovimientoRepository extends PostgresRepository
{
    public function __construct()
    {
        parent::__construct(
            'movimientos',
            [
                'propiedad_id',
                'tipo',
                'categoria',
                'fecha',
                'periodo',
                'monto',
                'descripcion',
                'usuario_id',
                'created_at',
            ]
        );
    }

    public function obtenerTodos(): array
    {
        $stmt = $this->pdo->query(
            $this->consultaBase() . ' ORDER BY m.id ASC'
        );

        return array_map(
            fn (array $fila): array => $this->hidratarMovimiento($fila),
            $stmt->fetchAll()
        );
    }

    public function buscarPorId($id): ?array
    {
        $idEntero = $this->enteroId($id);

        if ($idEntero === null) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            $this->consultaBase() . ' WHERE m.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $idEntero]);
        $fila = $stmt->fetch();

        return is_array($fila) ? $this->hidratarMovimiento($fila) : null;
    }

    public function crear(array $datos): array
    {
        $comprobante = is_array($datos['comprobante'] ?? null)
            ? $datos['comprobante']
            : null;

        unset($datos['comprobante']);

        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) { $this->pdo->beginTransaction(); }

        try {
            $creado = parent::crear($datos);

            if ($comprobante !== null) {
                $sha256 = null;
                $ruta = (string) ($comprobante['ruta'] ?? '');
                if ($ruta !== '' && is_file($ruta)) {
                    $hash = hash_file('sha256', $ruta);
                    $sha256 = $hash !== false ? $hash : null;
                }

                $stmtComp = $this->pdo->prepare(
                    'INSERT INTO comprobantes_pago
                     (movimiento_id, nombre, nombre_original, ruta, mime, tamano, sha256, fecha_carga)
                     VALUES
                     (:movimiento_id, :nombre, :nombre_original, :ruta, :mime, :tamano, :sha256, :fecha_carga)'
                );
                $stmtComp->execute([
                    ':movimiento_id' => (int) $creado['id'],
                    ':nombre' => (string) ($comprobante['nombre'] ?? ''),
                    ':nombre_original' => (string) ($comprobante['nombre_original'] ?? ''),
                    ':ruta' => $ruta,
                    ':mime' => (string) ($comprobante['mime'] ?? 'application/octet-stream'),
                    ':tamano' => (int) ($comprobante['tamano'] ?? 0),
                    ':sha256' => $sha256,
                    ':fecha_carga' => (string) ($comprobante['fecha_carga'] ?? date('Y-m-d H:i:s')),
                ]);
            }

            if ($ownsTransaction) { $this->pdo->commit(); }
        } catch (PDOException $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($e->getCode() === 'P0001') {
                throw new DomainException(
                    'El per�odo contable ya est� cerrado y no admite nuevos movimientos.'
                );
            }

            throw $e;
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->buscarPorId($creado['id']) ?? $creado;
    }

    public function actualizar($id, array $datos): ?array
    {
        unset($datos['comprobante']);

        try {
            return parent::actualizar($id, $datos);
        } catch (PDOException $e) {
            if ($e->getCode() === 'P0001') {
                throw new DomainException(
                    'El per�odo contable est� cerrado y no admite modificaciones.'
                );
            }
            throw $e;
        }
    }

    public function eliminar($id): bool
    {
        try {
            return parent::eliminar($id);
        } catch (PDOException $e) {
            if ($e->getCode() === 'P0001') {
                throw new DomainException(
                    'El per�odo contable est� cerrado y no admite eliminaciones.'
                );
            }
            throw $e;
        }
    }

    public function listarPorPropiedad(
        string $propiedadId,
        array $filtros = []
    ): array {
        $idEntero = $this->enteroId($propiedadId);

        if ($idEntero === null) {
            return [];
        }

        [$condiciones, $params] = $this->condicionesFiltro(
            $idEntero,
            $filtros
        );

        $sql = $this->consultaBase()
            . ' WHERE ' . implode(' AND ', $condiciones)
            . ' ORDER BY m.fecha ASC, m.id ASC';

        return Paginacion::consultar($this->pdo,$sql,$params,fn(array $fila):array=>$this->hidratarMovimiento($fila));
    }

    public function calcularTotales(
        string $propiedadId,
        array $filtros = []
    ): array {
        $idEntero = $this->enteroId($propiedadId);

        if ($idEntero === null) {
            return [
                'ingresos' => 0.0,
                'egresos' => 0.0,
                'balance' => 0.0,
            ];
        }

        [$condiciones, $params] = $this->condicionesFiltro(
            $idEntero,
            $filtros
        );

        $stmt = $this->pdo->prepare(
            "SELECT
                COALESCE(ROUND(SUM(CASE WHEN UPPER(m.tipo) = 'INGRESO' THEN m.monto ELSE 0 END), 2), 0) AS ingresos,
                COALESCE(ROUND(SUM(CASE WHEN UPPER(m.tipo) = 'EGRESO' THEN m.monto ELSE 0 END), 2), 0) AS egresos
             FROM movimientos m
             WHERE " . implode(' AND ', $condiciones)
        );
        $stmt->execute($params);
        $fila = $stmt->fetch();

        $ingresos = round((float) ($fila['ingresos'] ?? 0), 2);
        $egresos = round((float) ($fila['egresos'] ?? 0), 2);

        return [
            'ingresos' => $ingresos,
            'egresos' => $egresos,
            'balance' => round($ingresos - $egresos, 2),
        ];
    }

    /**
     * Construye las condiciones y par�metros comunes para listar y sumar.
     *
     * @return array{0: string[], 1: array<string, mixed>}
     */
    private function condicionesFiltro(
        int $idEntero,
        array $filtros
    ): array {
        $condiciones = ['m.propiedad_id = :propiedad_id'];
        $params = [':propiedad_id' => $idEntero];

        $desde = trim((string) ($filtros['desde'] ?? ''));
        $hasta = trim((string) ($filtros['hasta'] ?? ''));
        $tipo = strtoupper(trim((string) ($filtros['tipo'] ?? '')));

        if ($desde !== '') {
            $condiciones[] = 'm.fecha >= :desde';
            $params[':desde'] = $desde;
        }

        if ($hasta !== '') {
            $condiciones[] = 'm.fecha <= :hasta';
            $params[':hasta'] = $hasta;
        }

        if (in_array($tipo, ['INGRESO', 'EGRESO'], true)) {
            $condiciones[] = 'm.tipo = :tipo';
            $params[':tipo'] = $tipo;
        }

        return [$condiciones, $params];
    }

    private function consultaBase(): string
    {
        return 'SELECT m.*,
                       cp.nombre AS comp_nombre,
                       cp.nombre_original AS comp_nombre_original,
                       cp.ruta AS comp_ruta,
                       cp.mime AS comp_mime,
                       cp.tamano AS comp_tamano,
                       cp.sha256 AS comp_sha256,
                       cp.fecha_carga AS comp_fecha_carga
                FROM movimientos m
                LEFT JOIN comprobantes_pago cp ON cp.movimiento_id = m.id';
    }

    private function hidratarMovimiento(array $fila): array
    {
        $comprobante = null;

        if (!empty($fila['comp_ruta'])) {
            $comprobante = [
                'nombre' => (string) ($fila['comp_nombre'] ?? ''),
                'nombre_original' => (string) ($fila['comp_nombre_original'] ?? ''),
                'ruta' => (string) $fila['comp_ruta'],
                'mime' => (string) ($fila['comp_mime'] ?? 'application/octet-stream'),
                'tamano' => (int) ($fila['comp_tamano'] ?? 0),
                'sha256' => $fila['comp_sha256'] ?? null,
                'fecha_carga' => (string) ($fila['comp_fecha_carga'] ?? ''),
            ];
        }

        unset(
            $fila['comp_nombre'],
            $fila['comp_nombre_original'],
            $fila['comp_ruta'],
            $fila['comp_mime'],
            $fila['comp_tamano'],
            $fila['comp_sha256'],
            $fila['comp_fecha_carga']
        );

        $fila = $this->normalizarFila($fila);
        $fila['monto'] = isset($fila['monto']) ? (float) $fila['monto'] : 0.0;
        $fila['comprobante'] = $comprobante;

        return $fila;
    }
}
