<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

final class FinanzasService
{
    public static function validarPeriodo(string $periodo): void
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $periodo) || (int) substr($periodo, 0, 4) < 1900) {
            throw new InvalidArgumentException('El per�odo debe tener formato YYYY-MM, desde 1900.');
        }
    }

    public function consultar(string $id, string $periodo): array
    {
        self::validarPeriodo($periodo);
        return Database::transaccion(function (PDO $pdo) use ($id, $periodo): array {
            Database::bloquearPropiedad($id);
            return $this->reporte($pdo, $id, $periodo);
        });
    }

    private function reporte(PDO $pdo, string $id, string $periodo): array
    {
        $stmt = $pdo->prepare('SELECT estado, resumen, snapshot_sha256 FROM cierres_mensuales WHERE propiedad_id=:id AND periodo=:periodo');
        $stmt->execute([':id' => $id, ':periodo' => $periodo]);
        $cierre = $stmt->fetch();
        if ($cierre && $cierre['estado'] === 'CERRADO') {
            if (!$cierre['resumen']) {
                throw new DomainException('El cierre hist�rico no tiene snapshot; requiere conciliaci�n administrativa.');
            }
            if (!hash_equals((string) $cierre['snapshot_sha256'], hash('sha256', $cierre['resumen']))) {
                // jsonb normalizes whitespace: hash the canonical application encoding.
                $canonical = json_encode(self::canonicalizar(json_decode($cierre['resumen'], true)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                if (!hash_equals((string) $cierre['snapshot_sha256'], hash('sha256', $canonical))) {
                    throw new RuntimeException('La integridad del cierre no pudo verificarse.');
                }
            }
            return json_decode($cierre['resumen'], true, 512, JSON_THROW_ON_ERROR);
        }
        $stmt = $pdo->prepare('SELECT id, codigo, nombre, modalidad FROM propiedades WHERE id=:id');
        $stmt->execute([':id' => $id]);
        $propiedad = $stmt->fetch();
        if (!$propiedad) { throw new OutOfBoundsException('La propiedad no existe.'); }
        $stmt = $pdo->prepare("SELECT DISTINCT COALESCE(comision, 0) AS porcentaje FROM contratos
            WHERE propiedad_id=:id AND fecha_inicio <= (CAST(:inicio AS date) + INTERVAL '1 month - 1 day')::date
              AND fecha_fin >= CAST(:desde AS date)");
        $stmt->execute([':id' => $id, ':inicio' => $periodo . '-01', ':desde' => $periodo . '-01']);
        $tasas = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (count($tasas) > 1) {
            throw new DomainException('Existen porcentajes distintos durante el per�odo; concilie los contratos antes del cierre.');
        }
        $tasa = (string) ($tasas[0] ?? '0');
        if ($propiedad['modalidad'] !== 'RENTA_TRADICIONAL' && !$tasas) {
            throw new DomainException('Se requiere un contrato con comisi�n para esta modalidad.');
        }
        $stmt = $pdo->prepare("WITH totales AS (
            SELECT COALESCE(SUM(monto) FILTER (WHERE tipo='INGRESO'),0) AS ingresos,
                   COALESCE(SUM(monto) FILTER (WHERE tipo='EGRESO'),0) AS egresos,
                   COALESCE(SUM(monto) FILTER (WHERE tipo='INGRESO' AND UPPER(categoria)='CANON'),0) AS base_comision,
                   COALESCE(SUM(monto) FILTER (WHERE tipo='EGRESO' AND UPPER(categoria)='ADMINISTRACION'),0) AS administracion_registrada,
                   COUNT(*) AS movimientos
            FROM movimientos WHERE propiedad_id=:id AND periodo=:periodo
        ), calculo AS (SELECT *, ROUND(base_comision * CAST(:tasa AS numeric) / 100,2) AS comision FROM totales)
        SELECT *, GREATEST(comision-administracion_registrada,0) AS comision_pendiente,
               ingresos-egresos-GREATEST(comision-administracion_registrada,0) AS utilidad_neta FROM calculo");
        $stmt->execute([':id' => $id, ':periodo' => $periodo, ':tasa' => $tasa]);
        $totales = $stmt->fetch();
        $stmt = $pdo->prepare('SELECT contenido, presentado_por, actualizado_en FROM informes_mensuales WHERE propiedad_id=:id AND periodo=:periodo');
        $stmt->execute([':id' => $id, ':periodo' => $periodo]);
        return ['propiedad' => $propiedad, 'periodo' => $periodo, 'estado' => 'ABIERTO',
            'porcentaje_comision' => $tasa, 'totales' => $totales, 'informe' => $stmt->fetch() ?: null];
    }

    public function cerrar(string $id, string $periodo, array $usuario): array
    {
        self::validarPeriodo($periodo);
        if ($periodo >= date('Y-m')) { throw new DomainException('Solo se pueden cerrar meses finalizados.'); }
        return Database::transaccion(function (PDO $pdo) use ($id, $periodo, $usuario): array {
            Database::bloquearPropiedad($id);
            $reporte = $this->reporte($pdo, $id, $periodo);
            if ($reporte['estado'] === 'CERRADO') { return $reporte; }
            $reporte['estado'] = 'CERRADO';
            $reporte['fecha_cierre'] = date(DATE_ATOM);
            $reporte['cerrado_por'] = $usuario['id'];
            // Recursively sort keys: jsonb key order must not change the digest.
            $reporte = self::canonicalizar($reporte);
            $json = json_encode($reporte, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $stmt = $pdo->prepare("INSERT INTO cierres_mensuales (propiedad_id,periodo,estado,fecha_cierre,cerrado_por,resumen,snapshot_sha256)
                VALUES (:id,:periodo,'CERRADO',NOW(),:usuario,CAST(:resumen AS jsonb),:hash)
                ON CONFLICT (propiedad_id,periodo) DO UPDATE SET estado='CERRADO',fecha_cierre=NOW(),cerrado_por=EXCLUDED.cerrado_por,resumen=EXCLUDED.resumen,snapshot_sha256=EXCLUDED.snapshot_sha256");
            $stmt->execute([':id'=>$id, ':periodo'=>$periodo, ':usuario'=>$usuario['id'], ':resumen'=>$json, ':hash'=>hash('sha256',$json)]);
            return $reporte;
        });
    }

    public static function canonicalizar(array $datos): array
    {
        ksort($datos);
        foreach ($datos as &$valor) { if (is_array($valor)) { $valor = self::canonicalizar($valor); } }
        return $datos;
    }

    public function guardarInforme(string $id, string $periodo, string $contenido, array $usuario): array
    {
        self::validarPeriodo($periodo);
        if (trim($contenido) === '' || mb_strlen($contenido) > 10000) {
            throw new InvalidArgumentException('El informe debe contener entre 1 y 10000 caracteres.');
        }
        return Database::transaccion(function (PDO $pdo) use ($id,$periodo,$contenido,$usuario): array {
            Database::bloquearPropiedad($id);
            $stmt = $pdo->prepare("SELECT 1 FROM cierres_mensuales WHERE propiedad_id=:id AND periodo=:periodo AND estado='CERRADO'");
            $stmt->execute([':id'=>$id, ':periodo'=>$periodo]);
            if ($stmt->fetchColumn()) { throw new DomainException('No se puede modificar un informe cerrado.'); }
            $stmt = $pdo->prepare('INSERT INTO informes_mensuales (propiedad_id,periodo,contenido,presentado_por) VALUES (:id,:periodo,:contenido,:usuario)
                ON CONFLICT (propiedad_id,periodo) DO UPDATE SET contenido=EXCLUDED.contenido,presentado_por=EXCLUDED.presentado_por,actualizado_en=NOW()');
            $stmt->execute([':id'=>$id, ':periodo'=>$periodo, ':contenido'=>trim($contenido), ':usuario'=>$usuario['id']]);
            return ['guardado'=>true];
        });
    }
}
