<?php
declare(strict_types=1);
// Explicit demo loader. Never runs during normal application startup.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../server/config/database.php';
require_once __DIR__ . '/../server/services/FinanzasService.php';
require_once __DIR__ . '/../server/utils/Exportador.php';

$createdFiles = [];
$pdo = Database::conexion();
function query(string $sql, array $params = []): PDOStatement {
    global $pdo;
    $stmt = $pdo->prepare($sql); $stmt->execute($params); return $stmt;
}
function insert(string $table, array $data): string {
    $columns = array_keys($data);
    $sql = 'INSERT INTO '.$table.' ('.implode(',',$columns).') VALUES ('.implode(',',array_map(fn($c)=>':'.$c,$columns)).') RETURNING id';
    return (string) query($sql,$data)->fetchColumn();
}
function documento(string $folder, string $name, array $rows): array {
    global $createdFiles;
    $path = DOCUMENTS_PATH.'/'.$folder.'/'.$name.'.pdf';
    if (file_exists($path)) { throw new RuntimeException('Ya existe un archivo reservado de demostraci�n: '.$name); }
    $bytes = Exportador::pdf(array_merge([['SOFI DEMO','DOCUMENTO FICTICIO SIN VALIDEZ LEGAL']],$rows));
    // Record before writing, so a partial write is cleaned up too.
    $createdFiles[] = $path;
    if (file_put_contents($path,$bytes) !== strlen($bytes)) { throw new RuntimeException('No se pudo escribir '.$name); }
    chmod($path,0640);
    return ['nombre'=>$name.'.pdf','nombre_original'=>$name.'.pdf','ruta'=>$path,'mime'=>'application/pdf',
        'tamano'=>strlen($bytes),'sha256'=>hash('sha256',$bytes),'fecha_carga'=>date('Y-m-d H:i:s')];
}

try {
    $result = Database::transaccion(function () use ($pdo): array {
        query('SELECT pg_advisory_xact_lock(7003,1)');
        query('CREATE TABLE IF NOT EXISTS demo_lotes (clave TEXT PRIMARY KEY, creado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(), resumen JSONB NOT NULL)');
        $existing = query("SELECT resumen FROM demo_lotes WHERE clave='sofi-demo-v1'")->fetchColumn();
        if ($existing) { return ['estado'=>'YA_CARGADO','resumen'=>json_decode($existing,true)]; }
        foreach (['auth_limites','informes_mensuales','cierres_mensuales'] as $table) {
            if (!query('SELECT to_regclass(:nombre)',['nombre'=>'public.'.$table])->fetchColumn()) {
                throw new RuntimeException('Primero debe finalizar correctamente migrate. Falta '.$table);
            }
        }
        $accounts = [
            ['admin','Administrador DEMO','ADMIN_SISTEMA',true],
            ['ana','Ana Torres DEMO','PROPIETARIO',true],
            ['carlos','Carlos Rivas DEMO','PROPIETARIO',true],
            ['diana','Diana Molina DEMO','PROPIETARIO',true],
            ['esteban','Esteban Vega DEMO','PROPIETARIO',true],
            ['sofia','Sof�a L�pez DEMO','ADMIN_EXTERNO',true],
            ['mateo','Mateo Ruiz DEMO','ADMIN_EXTERNO',true],
            ['luisa','Luisa Paz DEMO','ADMIN_EXTERNO',true],
            ['inactivo','Usuario desactivado DEMO','ADMIN_EXTERNO',false],
        ];
        $users=[];
        foreach ($accounts as [$alias,$name,$role,$active]) {
            $email=$alias.'.demo@sofi.test';
            if (query('SELECT 1 FROM usuarios WHERE LOWER(email)=:email',['email'=>$email])->fetchColumn()) {
                throw new RuntimeException('El correo '.$email.' ya existe. Se cancela sin modificar cuentas existentes.');
            }
            $users[$alias]=insert('usuarios',['nombre'=>$name,'email'=>$email,'password_hash'=>password_hash('SofiDemo2026!',PASSWORD_DEFAULT),'rol'=>$role,'activo'=>$active?'true':'false']);
        }
        $month=new DateTimeImmutable('first day of this month');
        $today=new DateTimeImmutable('today');
        $modes=['RENTA_TRADICIONAL','RENTA_TEMPORAL','ANTICRESIS'];
        $owners=['ana','carlos','diana','esteban'];
        $admins=['sofia','mateo','luisa'];
        $locations=[['Quito','Pichincha'],['Sangolqu�','Pichincha'],['Latacunga','Cotopaxi'],['Ambato','Tungurahua']];
        $names=['Departamento Mirador','Suite Universitaria','Casa Los Jardines','Local Centro','Departamento Alameda','Casa Familiar',
            'Suite Los Pinos','Departamento del Parque','Casa El Refugio','Local Comercial Norte','Suite La Colina','Departamento Las Flores'];
        $items=[['Sof�',1,'240.00'],['Mesa de comedor',1,'180.00'],['Silla',4,'35.00'],['Refrigerador',1,'420.00'],['Cama',2,'210.00'],['L�mpara',3,'25.50']];
        $counts=['usuarios'=>9,'propiedades'=>0,'asignaciones'=>0,'historial_modalidades'=>0,'contratos'=>0,'contrato_documentos'=>0,
            'inventario_items'=>0,'movimientos'=>0,'comprobantes_pago'=>0,'informes_mensuales'=>0,'cierres_cerrados'=>0,'cierres_abiertos'=>0];
        for ($i=0;$i<12;$i++) {
            $code=sprintf('DEMO-%03d',$i+1);
            if (query('SELECT 1 FROM propiedades WHERE UPPER(codigo)=:codigo',['codigo'=>$code])->fetchColumn()) {
                throw new RuntimeException('El c�digo '.$code.' ya existe; se cancela sin sobrescribir datos.');
            }
            $owner=$users[$owners[intdiv($i,3)]]; $admin=$users[$admins[$i%3]];
            [$city,$province]=$locations[$i%4];$mode=$modes[$i%3];$oldMode=$modes[($i+1)%3];
            $property=insert('propiedades',['codigo'=>$code,'nombre'=>$names[$i].' DEMO','tipo'=>['DEPARTAMENTO','SUITE','CASA','LOCAL'][$i%4],
                'direccion'=>'Direcci�n ficticia DEMO '.$code.', sector de demostraci�n','ciudad'=>$city,'provincia'=>$province,
                'modalidad'=>$mode,'estado'=>$i===10?'INACTIVA':($i===11?'DADO_DE_BAJA':'ACTIVA'),'usuario_id'=>$owner]);
            $counts['propiedades']++;
            foreach ([$owner,$admin] as $u) {
                query('INSERT INTO usuario_propiedades (usuario_id,propiedad_id) VALUES (:usuario,:propiedad)',['usuario'=>$u,'propiedad'=>$property]);
                $counts['asignaciones']++;
            }
            insert('historial_modalidades',['propiedad_id'=>$property,'modalidad'=>$oldMode,'fecha_desde'=>$month->modify('-8 months')->format('Y-m-d'),
                'fecha_hasta'=>$month->modify('-2 months')->format('Y-m-d')]);
            insert('historial_modalidades',['propiedad_id'=>$property,'modalidad'=>$mode,'fecha_desde'=>$month->modify('-2 months')->format('Y-m-d')]);
            $counts['historial_modalidades']+=2;
            $currentEnd=$i%3===0?$today->modify('+10 days'):$month->modify('+5 months')->modify('last day of this month');
            $periods=[
                [$month->modify('-6 months'),$month->modify('-5 months')->modify('last day of this month'),'VENCIDO',$oldMode],
                [$month->modify('-4 months'),$month->modify('-3 months')->modify('last day of this month'),'TERMINADO',$oldMode],
                [$month->modify('-2 months'),$currentEnd,'VIGENTE',$mode],
                [$month->modify('+6 months'),$month->modify('+12 months')->modify('last day of this month'),'VIGENTE',$mode],
            ];
            $canon=(string)(350+$i*45);
            foreach ($periods as $n=>[$start,$end,$status,$contractMode]) {
                $number=$code.'-CONT-'.($n+1);
                $contract=insert('contratos',['numero_contrato'=>$number,'propiedad_id'=>$property,'tipo'=>$contractMode,
                    'fecha_inicio'=>$start->format('Y-m-d'),'fecha_fin'=>$end->format('Y-m-d'),'canon'=>$canon,
                    'garantia'=>$contractMode==='ANTICRESIS'?'15000.00':'500.00','comision'=>[20,25,30][$i%3],
                    'dias_aviso'=>$i%2===0?15:30,'estado'=>$status]);
                $doc=documento('contratos',$number,[['Contrato',$number],['Propiedad',$code],['Modalidad',$contractMode],
                    ['Inicio',$start->format('Y-m-d')],['Fin',$end->format('Y-m-d')],['Canon USD',$canon],['Firmas','Ejemplo ficticio; no est� notarizado.']]);
                insert('contrato_documentos',['contrato_id'=>$contract]+$doc);
                $counts['contratos']++;$counts['contrato_documentos']++;
            }
            foreach ($items as $j=>[$name,$quantity,$price]) {
                insert('inventario_items',['propiedad_id'=>$property,'nombre'=>$name,'descripcion'=>'Bien ficticio de demostraci�n '.$code,
                    'cantidad'=>$quantity,'precio_unitario'=>$price,'estado'=>['BUENO','BUENO','REGULAR','BUENO','REGULAR','MALO'][$j]]);
                $counts['inventario_items']++;
            }
            for ($offset=-2;$offset<=0;$offset++) {
                $date=$month->modify($offset.' months'); $period=$date->format('Y-m');
                // Fixed cents avoid floating point calculations in demo amounts too.
                $rent=(int)$canon*100+($offset+2)*1500;
                $ledger=[['INGRESO','CANON',$rent],['INGRESO','OTRO',7500],['EGRESO','MANTENIMIENTO',4500+$i*100],
                    ['EGRESO','SERVICIOS',3200],['EGRESO','ADMINISTRACION',4000]];
                foreach ($ledger as $n=>[$type,$category,$cents]) {
                    $amount=intdiv($cents,100).'.'.str_pad((string)($cents%100),2,'0',STR_PAD_LEFT);
                    $description='DEMO '.$code.' '.$period.' '.$category;
                    $movement=insert('movimientos',['propiedad_id'=>$property,'tipo'=>$type,'categoria'=>$category,
                        'fecha'=>$date->modify('+'.($n+1).' days')->format('Y-m-d'),'periodo'=>$period,'monto'=>$amount,
                        'descripcion'=>$description,'usuario_id'=>$admin]);
                    $receipt=documento('comprobantes',$code.'-'.$period.'-MOV-'.($n+1),[['Descripci�n',$description],['Tipo',$type],['Monto USD',$amount]]);
                    insert('comprobantes_pago',['movimiento_id'=>$movement]+$receipt);
                    $counts['movimientos']++;$counts['comprobantes_pago']++;
                }
                (new FinanzasService())->guardarInforme($property,$period,
                    'INFORME FICTICIO DEMO '.$code.' / '.$period.'. Se registr� el canon, otros ingresos, mantenimiento, servicios y un abono de administraci�n. Inventario revisado; datos destinados �nicamente a demostraci�n.',
                    ['id'=>$admin]);
                $counts['informes_mensuales']++;
                if ($offset===-2) {
                    (new FinanzasService())->cerrar($property,$period,['id'=>$owner]);$counts['cierres_cerrados']++;
                } elseif ($offset===-1) {
                    insert('cierres_mensuales',['propiedad_id'=>$property,'periodo'=>$period,'estado'=>'ABIERTO']);$counts['cierres_abiertos']++;
                }
            }
        }
        query("INSERT INTO demo_lotes (clave,resumen) VALUES ('sofi-demo-v1',CAST(:resumen AS jsonb))",['resumen'=>json_encode($counts,JSON_THROW_ON_ERROR)]);
        return ['estado'=>'CARGADO','resumen'=>$counts];
    });
    echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
    echo "Cuentas DEMO: admin, ana, carlos, diana, esteban, sofia, mateo, luisa, inactivo + .demo@sofi.test\n";
    echo "Contrase�a DEMO: SofiDemo2026! (inactivo no permite iniciar sesi�n)\n";
} catch (Throwable $e) {
    foreach ($createdFiles as $path) {
        if (is_file($path) && !unlink($path)) { fwrite(STDERR,'No se pudo limpiar '.$path.PHP_EOL); }
    }
    fwrite(STDERR,'No se complet� la carga DEMO: '.$e->getMessage().PHP_EOL);
    exit(1);
}
