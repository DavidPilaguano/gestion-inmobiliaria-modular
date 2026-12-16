<?php
declare(strict_types=1);
require_once __DIR__ . '/../server/services/FinanzasService.php';
if (getenv('DB_NAME') !== 'sofi_test') { exit(2); }
[$script,$accion,$propiedad,$periodo,$usuario] = $argv;
Database::conexion()->exec("SET application_name='sofi-regression-worker'");
echo "started\n"; flush();
try {
    if ($accion === 'cerrar') {
        $reporte = (new FinanzasService())->cerrar($propiedad,$periodo,['id'=>$usuario]);
        echo json_encode($reporte);
    } else {
        $stmt=Database::conexion()->prepare("INSERT INTO movimientos (propiedad_id,tipo,categoria,fecha,periodo,monto) VALUES (:id,'INGRESO','CANON',:fecha,:periodo,1)");
        $stmt->execute([':id'=>$propiedad,':fecha'=>$periodo.'-10',':periodo'=>$periodo]);
        echo 'inserted';
    }
} catch (PDOException $e) { echo $e->getCode(); }
