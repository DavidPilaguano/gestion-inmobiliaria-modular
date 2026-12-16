<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/peticiones.php';
require_once __DIR__ . '/../config/database.php';
exigirMetodo('GET');
$usuario = exigirSesion();
ejecutarControlador(function () use ($usuario): array {
    $pdo = Database::conexion();
    $cte = "WITH accesibles AS (SELECT p.* FROM propiedades p WHERE :admin = 1 OR EXISTS
        (SELECT 1 FROM usuario_propiedades up WHERE up.propiedad_id=p.id AND up.usuario_id=:usuario)) ";
    $params = [':admin'=> $usuario['rol'] === 'ADMIN_SISTEMA' ? 1 : 0, ':usuario'=>(int)$usuario['id']];
    $stmt = $pdo->prepare($cte . "SELECT
        (SELECT COUNT(*) FROM accesibles) AS total_propiedades,
        (SELECT COUNT(*) FROM contratos WHERE propiedad_id IN (SELECT id FROM accesibles)) AS total_contratos,
        (SELECT COUNT(*) FROM contratos WHERE propiedad_id IN (SELECT id FROM accesibles)
            AND estado_contrato_actual(estado,fecha_inicio,fecha_fin)='VIGENTE') AS contratos_vigentes,
        COALESCE(SUM(monto) FILTER (WHERE tipo='INGRESO'),0) AS total_ingresos,
        COALESCE(SUM(monto) FILTER (WHERE tipo='EGRESO'),0) AS total_egresos,
        COALESCE(SUM(CASE WHEN tipo='INGRESO' THEN monto ELSE -monto END),0) AS balance
        FROM movimientos WHERE propiedad_id IN (SELECT id FROM accesibles)");
    $stmt->execute($params); $indicadores=$stmt->fetch();
    $stmt=$pdo->prepare($cte . 'SELECT * FROM accesibles ORDER BY id DESC LIMIT 5');
    $stmt->execute($params); $recientes=$stmt->fetchAll();
    $stmt=$pdo->prepare($cte . "SELECT c.id AS contrato_id,c.numero_contrato AS numero,c.fecha_fin,
        p.id AS propiedad_id,COALESCE(p.nombre,p.codigo) AS propiedad_nombre,
        c.fecha_fin-(CURRENT_TIMESTAMP AT TIME ZONE 'America/Guayaquil')::date AS dias_restantes
        FROM contratos c JOIN accesibles p ON p.id=c.propiedad_id
        WHERE estado_contrato_actual(c.estado,c.fecha_inicio,c.fecha_fin)='VIGENTE'
        AND c.fecha_fin <= (CURRENT_TIMESTAMP AT TIME ZONE 'America/Guayaquil')::date+c.dias_aviso
        ORDER BY c.fecha_fin,c.id LIMIT 30");
    $stmt->execute($params);
    return ['usuario'=>array_intersect_key($usuario,array_flip(['id','nombre','email','rol'])),
        'indicadores'=>$indicadores,'propiedades_recientes'=>$recientes,'alertas'=>$stmt->fetchAll(),
        'incremento_ii'=>['disponible'=>true,'mensaje'=>'Cierres y reportes disponibles.']];
});
