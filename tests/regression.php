<?php
declare(strict_types=1);
require_once __DIR__ . '/../server/services/PropiedadService.php';
require_once __DIR__ . '/../server/services/FinanzasService.php';
require_once __DIR__ . '/../server/utils/EstadoContrato.php';
require_once __DIR__ . '/../server/utils/Exportador.php';
if (getenv('DB_NAME') !== 'sofi_test') { throw new RuntimeException('Las pruebas solo se ejecutan en sofi_test.'); }
$pdo=Database::conexion();
$count=0;
function check(bool $valor,string $mensaje): void {
    global $count;
    if (!$valor) { throw new RuntimeException('FALLO: '.$mensaje); }
    $count++; echo "OK $mensaje\n";
}
function sql(string $query,array $params=[]): PDOStatement {
    global $pdo; $s=$pdo->prepare($query);$s->execute($params);return $s;
}
function request(string $method,string $path,array|string|null $data,array &$cookie,array $headers=[]): array {
    $head=['Accept: application/json'];
    foreach ($headers as $k=>$v) { $head[]="$k: $v"; }
    if ($cookie) { $head[]='Cookie: '.implode('; ',array_map(fn($k,$v)=>"$k=$v",array_keys($cookie),$cookie)); }
    if (is_array($data)) { $data=json_encode($data);$head[]='Content-Type: application/json'; }
    $context=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$head),'content'=>$data??'','ignore_errors'=>true,'timeout'=>20]]);
    $raw=file_get_contents(getenv('TEST_BASE_URL').$path,false,$context);
    $status=(int)explode(' ',$http_response_header[0])[1];
    foreach ($http_response_header as $line) {
        if (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i',$line,$m)) { $cookie[$m[1]]=$m[2]; }
    }
    return ['status'=>$status,'data'=>json_decode($raw,true),'raw'=>$raw,'headers'=>$http_response_header];
}
function login(string $email,string $password): array {
    $cookies=[];
    $s=request('GET','/server/auth/verificar_sesion.php',null,$cookies);
    $r=request('POST','/server/auth/login.php',['email'=>$email,'password'=>$password],$cookies,['X-CSRF-Token'=>$s['data']['data']['csrf_token']]);
    check($r['status']===200,'login '.$email);
    return [$cookies,$r['data']['data']['csrf_token']];
}
function worker(string $action,string $id,string $period,string $user): array {
    $process=proc_open(['php',__DIR__.'/concurrency.php',$action,$id,$period,$user],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
    if (!is_resource($process)) { throw new RuntimeException('No se pudo ejecutar el worker.'); }
    fclose($pipes[0]);
    check(trim(fgets($pipes[1]))==='started','worker iniciado');
    $waiting=false;
    $deadline=microtime(true)+5;
    do {
        sql('SELECT pg_stat_clear_snapshot()');
        $waiting=(bool)sql("SELECT 1 FROM pg_stat_activity WHERE application_name='sofi-regression-worker' AND wait_event_type='Lock'")->fetchColumn();
        if (!$waiting) { usleep(20000); }
    } while (!$waiting && microtime(true)<$deadline);
    check($waiting,'worker realmente espera el bloqueo concurrente');
    return [$process,$pipes];
}
function finish(array $worker): string {
    [$p,$pipes]=$worker;$output=stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);
    fclose($pipes[1]);fclose($pipes[2]);check(proc_close($p)===0,'worker completado '.$error);return $output;
}
$tag='T'.bin2hex(random_bytes(5));$password=bin2hex(random_bytes(16));
$users=[];
foreach (['admin'=>'ADMIN_SISTEMA','owner'=>'PROPIETARIO'] as $name=>$role) {
    $users[$name]=(string)sql('INSERT INTO usuarios (nombre,email,password_hash,rol) VALUES (:nombre,:email,:hash,:rol) RETURNING id',
        [':nombre'=>$tag.$name,':email'=>$tag.$name.'@example.test',':hash'=>password_hash($password,PASSWORD_DEFAULT),':rol'=>$role])->fetchColumn();
}
$a=(new PropiedadService())->registrar(['codigo'=>$tag.'A','tipo'=>'CASA','direccion'=>'Prueba A','modalidad'=>'RENTA_TRADICIONAL','usuario_id'=>$users['owner']]);
$b=(new PropiedadService())->registrar(['codigo'=>$tag.'B','tipo'=>'CASA','direccion'=>'Prueba B','modalidad'=>'RENTA_TRADICIONAL','usuario_id'=>$users['admin']]);
$item=(string)sql("INSERT INTO inventario_items (propiedad_id,nombre,cantidad,precio_unitario,estado) VALUES (:id,'Mesa',1,10,'BUENO') RETURNING id",[':id'=>$b['id']])->fetchColumn();
[$admin,$adminCsrf]=login($tag.'admin@example.test',$password);
[$owner,$ownerCsrf]=login($tag.'owner@example.test',$password);
$r=request('PUT','/server/api/inventario.php',['propiedad_id'=>$a['id'],'id'=>$item,'cantidad'=>9],$owner,['X-CSRF-Token'=>$ownerCsrf]);
check($r['status']===403,'IDOR: propietario no modifica inventario ajeno');
check((int)sql('SELECT cantidad FROM inventario_items WHERE id=:id',[':id'=>$item])->fetchColumn()===1,'IDOR no alter� datos');
$r=request('PUT','/server/api/inventario.php',['propiedad_id'=>$a['id'],'id'=>$item,'cantidad'=>9],$admin,['X-CSRF-Token'=>$adminCsrf]);
check($r['status']===422,'rechaza propiedad falsa incluso para administrador');
$r=request('GET','/server/api/dashboard.php',null,$owner);check($r['status']===200,'sesi�n central aceptada en dashboard');
sql('DELETE FROM usuario_propiedades WHERE usuario_id=:u AND propiedad_id=:p',[':u'=>$users['owner'],':p'=>$a['id']]);
$r=request('GET','/server/api/propiedades.php?id='.$a['id'],null,$owner);check($r['status']===403,'revocaci�n efectiva en la siguiente solicitud');
sql('INSERT INTO usuario_propiedades (usuario_id,propiedad_id) VALUES (:u,:p)',[':u'=>$users['owner'],':p'=>$a['id']]);
sql('UPDATE usuarios SET activo=false WHERE id=:u',[':u'=>$users['owner']]);
$r=request('GET','/server/api/dashboard.php',null,$owner);check($r['status']===401,'usuario desactivado pierde sesi�n');

// Force failure after property insertion: all writes must roll back.
sql("CREATE OR REPLACE FUNCTION test_fallo_historial() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN RAISE EXCEPTION 'fallo controlado'; END; $$");
sql('CREATE TRIGGER test_fallo_historial BEFORE INSERT ON historial_modalidades FOR EACH ROW EXECUTE FUNCTION test_fallo_historial()');
try {
    try { (new PropiedadService())->registrar(['codigo'=>$tag.'ROLLBACK','tipo'=>'CASA','direccion'=>'Rollback','modalidad'=>'RENTA_TRADICIONAL','usuario_id'=>$users['admin']]);check(false,'debe fallar historial'); }
    catch (PDOException $e) { check(true,'fallo inyectado de historial'); }
    try { (new PropiedadService())->cambiarModalidad($a['id'],'RENTA_TEMPORAL');check(false,'debe fallar cambio de modalidad'); }
    catch (PDOException $e) { check(true,'fallo inyectado al cambiar modalidad'); }
    check(sql('SELECT modalidad FROM propiedades WHERE id=:id',[':id'=>$a['id']])->fetchColumn()==='RENTA_TRADICIONAL','rollback mantiene modalidad');
    check((int)sql('SELECT COUNT(*) FROM historial_modalidades WHERE propiedad_id=:id AND fecha_hasta IS NULL',[':id'=>$a['id']])->fetchColumn()===1,'rollback conserva historial abierto');
} finally { sql('DROP TRIGGER test_fallo_historial ON historial_modalidades');sql('DROP FUNCTION test_fallo_historial()'); }
check((int)sql('SELECT COUNT(*) FROM propiedades WHERE codigo=:c',[':c'=>$tag.'ROLLBACK'])->fetchColumn()===0,'rollback de propiedad y asignaci�n');
check(EstadoContrato::resolver(['estado'=>'VIGENTE','fecha_inicio'=>'2020-01-01','fecha_fin'=>'2020-01-02'],'2026-12-15')==='VENCIDO','vigencia por fecha');
check(EstadoContrato::resolver(['estado'=>'VIGENTE','fecha_inicio'=>'2030-01-01','fecha_fin'=>'2031-01-01'],'2026-12-15')==='PROGRAMADO','contrato futuro programado');
check(EstadoContrato::resolver(['estado'=>'TERMINADO','fecha_inicio'=>'2030-01-01','fecha_fin'=>'2031-01-01'])==='TERMINADO','terminaci�n tiene precedencia');

// A failed metadata insert must remove the contract PDF too.
sql("CREATE OR REPLACE FUNCTION test_fallo_documento() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN RAISE EXCEPTION 'fallo documento'; END; $$");
sql('CREATE TRIGGER test_fallo_documento BEFORE INSERT ON contrato_documentos FOR EACH ROW EXECUTE FUNCTION test_fallo_documento()');
try {
    $boundary='sofi'.bin2hex(random_bytes(12));$multipart='';
    foreach (['propiedad_id'=>$a['id'],'tipo'=>'RENTA_TRADICIONAL','fecha_inicio'=>'2020-01-01','fecha_fin'=>'2020-02-01','canon'=>'100','garantia'=>'0'] as $key=>$value) {
        $multipart.="--$boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n$value\r\n";
    }
    $multipart.="--$boundary\r\nContent-Disposition: form-data; name=\"documento\"; filename=\"prueba.pdf\"\r\nContent-Type: application/pdf\r\n\r\n".Exportador::pdf([['Contrato','Rollback']])."\r\n--$boundary--\r\n";
    $before=count(glob('/contracts/*') ?: []);
    $r=request('POST','/server/api/contratos.php',$multipart,$admin,['Content-Type'=>'multipart/form-data; boundary='.$boundary,'X-CSRF-Token'=>$adminCsrf]);
    check($r['status']===500,'fallo de metadatos controlado');
    check(count(glob('/contracts/*') ?: [])===$before,'contrato PDF eliminado despu�s de rollback');
    check((int)sql('SELECT COUNT(*) FROM contratos WHERE propiedad_id=:id',[':id'=>$a['id']])->fetchColumn()===0,'contrato revertido junto a su documento');
} finally { sql('DROP TRIGGER test_fallo_documento ON contrato_documentos');sql('DROP FUNCTION test_fallo_documento()'); }
$period=date('Y-m',strtotime('first day of last month'));
sql("INSERT INTO movimientos (propiedad_id,tipo,categoria,fecha,periodo,monto) VALUES (:id,'INGRESO','CANON',:fecha,:periodo,1000)",[':id'=>$a['id'],':fecha'=>$period.'-10',':periodo'=>$period]);
$r=request('GET','/server/api/movimientos.php?propiedad_id='.$a['id'].'&tamano=1',null,$admin);
check($r['status']===200 && count($r['data']['data']['movimientos'])===1,'paginaci�n de movimientos');
$temporal=(new PropiedadService())->registrar(['codigo'=>$tag.'TEMP','tipo'=>'CASA','direccion'=>'Temporal','modalidad'=>'RENTA_TEMPORAL','usuario_id'=>$users['admin']]);
sql("INSERT INTO contratos (numero_contrato,propiedad_id,tipo,fecha_inicio,fecha_fin,canon,comision) VALUES (:numero,:id,'RENTA_TEMPORAL',:inicio,:fin,1000,25)",[':numero'=>$tag.'CONT',':id'=>$temporal['id'],':inicio'=>$period.'-01',':fin'=>date('Y-m-t',strtotime($period.'-01'))]);
foreach ([['INGRESO','CANON',1000],['EGRESO','ADMINISTRACION',50],['EGRESO','MANTENIMIENTO',100]] as [$tipo,$categoria,$monto]) {
    sql('INSERT INTO movimientos (propiedad_id,tipo,categoria,fecha,periodo,monto) VALUES (:id,:tipo,:categoria,:fecha,:periodo,:monto)',
        [':id'=>$temporal['id'],':tipo'=>$tipo,':categoria'=>$categoria,':fecha'=>$period.'-10',':periodo'=>$period,':monto'=>$monto]);
}
$finance=(new FinanzasService())->consultar($temporal['id'],$period);
check((float)$finance['totales']['comision']===250.0 && (float)$finance['totales']['utilidad_neta']===650.0,'comisi�n exacta y administraci�n sin doble descuento');
$r=request('POST','/server/api/finanzas.php',['accion'=>'informe','propiedad_id'=>$a['id'],'periodo'=>$period,'contenido'=>'Informe de aceptaci�n'], $admin,['X-CSRF-Token'=>$adminCsrf]);
check($r['status']===200,'informe mensual guardado');
// A movement already in progress is included by the concurrent closing.
$pdo->beginTransaction();Database::bloquearPropiedad($a['id']);
sql("INSERT INTO movimientos (propiedad_id,tipo,categoria,fecha,periodo,monto) VALUES (:id,'INGRESO','CANON',:fecha,:periodo,20)",[':id'=>$a['id'],':fecha'=>$period.'-11',':periodo'=>$period]);
$worker=worker('cerrar',$a['id'],$period,$users['admin']);$pdo->commit();
$closed=json_decode(finish($worker),true);
check($closed['estado']==='CERRADO' && (float)$closed['totales']['ingresos']===1020.0,'cierre concurrente incluye movimiento confirmado');
$r=request('GET','/server/api/finanzas.php?propiedad_id='.$a['id'].'&periodo='.$period,null,$admin);
check($r['status']===200 && $r['data']['data']['estado']==='CERRADO','snapshot �ntegro despu�s de jsonb');
$again=(new FinanzasService())->cerrar($a['id'],$period,['id'=>$users['admin']]);
check($again['fecha_cierre']===$closed['fecha_cierre'],'cierre idempotente');
// Upload must be removed when the DB rejects a closed-period movement.
$boundary='sofi'.bin2hex(random_bytes(12));
$multipart='';
foreach (['propiedad_id'=>$a['id'],'tipo'=>'INGRESO','categoria'=>'CANON','fecha'=>$period.'-12','monto'=>'5'] as $key=>$value) {
    $multipart.="--$boundary\r\nContent-Disposition: form-data; name=\"$key\"\r\n\r\n$value\r\n";
}
$multipart.="--$boundary\r\nContent-Disposition: form-data; name=\"comprobante\"; filename=\"prueba.pdf\"\r\nContent-Type: application/pdf\r\n\r\n".Exportador::pdf([['Prueba','Rollback']])."\r\n--$boundary--\r\n";
$before=count(glob('/receipts/*') ?: []);
$r=request('POST','/server/api/movimientos.php',$multipart,$admin,['Content-Type'=>'multipart/form-data; boundary='.$boundary,'X-CSRF-Token'=>$adminCsrf]);
check($r['status']===409,'movimiento con archivo rechazado en mes cerrado');
check(count(glob('/receipts/*') ?: [])===$before,'archivo compensado despu�s de rollback');
foreach (['pdf'=>'%PDF-','xlsx'=>'PK','csv'=>"\xEF\xBB\xBF"] as $format=>$magic) {
    $r=request('GET','/server/api/finanzas.php?propiedad_id='.$a['id'].'&periodo='.$period.'&formato='.$format,null,$admin);
    check($r['status']===200 && str_starts_with($r['raw'],$magic),'exportaci�n '.$format);
}
foreach (['INSERT'=>"INSERT INTO movimientos (propiedad_id,tipo,categoria,fecha,periodo,monto) VALUES (".(int)$a['id'].",'INGRESO','CANON','".$period."-12','".$period."',1)",
    'UPDATE'=>'UPDATE movimientos SET monto=2 WHERE propiedad_id='.(int)$a['id'],
    'DELETE'=>'DELETE FROM movimientos WHERE propiedad_id='.(int)$a['id']] as $op=>$query) {
    try { sql($query);check(false,$op.' deber�a bloquearse'); } catch (PDOException $e) { check($e->getCode()==='P0001','cierre bloquea '.$op); }
}
// A closing transaction blocks a concurrent insertion, which must fail after commit.
$pdo->beginTransaction();Database::bloquearPropiedad($b['id']);
sql("INSERT INTO cierres_mensuales (propiedad_id,periodo,estado,fecha_cierre) VALUES (:id,:periodo,'CERRADO',NOW())",[':id'=>$b['id'],':periodo'=>$period]);
$worker=worker('insertar',$b['id'],$period,$users['admin']);$pdo->commit();
check(str_contains(finish($worker),'P0001'),'inserci�n concurrente rechazada despu�s del cierre');
foreach (['inventario','dashboard'] as $service) {
    $pass=trim(file_get_contents('/run/secrets/'.$service.'_password'));
    $limited=new PDO('pgsql:host='.getenv('DB_HOST').';dbname=sofi_test','sofi_'.$service,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    try { $limited->query('SELECT password_hash FROM usuarios');check(false,'acceso indebido a usuarios'); }
    catch (PDOException $e) { check($e->getCode()==='42501',$service.' sin acceso a hashes'); }
    try { $limited->exec("UPDATE contratos SET estado='TERMINADO'");check(false,'escritura fuera del dominio'); }
    catch (PDOException $e) { check($e->getCode()==='42501',$service.' no escribe contratos'); }
}
$pdf=Exportador::pdf([['Informe','Contenido con acentos: comisi�n'],['Texto',str_repeat('L�nea extensa ',1000)]]);
check(substr_count($pdf,'/Type /Page ')>1,'PDF largo se pagina');
$xlsx=Exportador::xlsx([['Entrada','=HYPERLINK("x")']]);
$path=tempnam(sys_get_temp_dir(),'xlsx-test-');file_put_contents($path,$xlsx);$zip=new ZipArchive();$zip->open($path);
$sheet=$zip->getFromName('xl/worksheets/sheet1.xml');$zip->close();unlink($path);
check(str_contains($sheet,'inlineStr') && !str_contains($sheet,'<f>'),'Excel no ejecuta f�rmulas de usuario');
// Throttle tests run last so the shared test-client IP does not interfere with prior cases.
$anon=[];$s=request('GET','/server/auth/verificar_sesion.php',null,$anon);
for ($i=0;$i<5;$i++) {
    $r=request('POST','/server/auth/login.php',['email'=>$tag.'unknown@example.test','password'=>'invalid'], $anon,['X-CSRF-Token'=>$s['data']['data']['csrf_token']]);
    check($r['status']===401,'intento fallido '.$i);
}
$r=request('POST','/server/auth/login.php',['email'=>$tag.'unknown@example.test','password'=>'invalid'], $anon,['X-CSRF-Token'=>$s['data']['data']['csrf_token']]);
check($r['status']===429,'limitaci�n por cuenta e IP');
echo "PASS $count comprobaciones. Datos aislados en sofi_test.\n";
