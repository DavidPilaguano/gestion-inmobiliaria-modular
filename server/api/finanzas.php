<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/peticiones.php';
require_once __DIR__ . '/../services/FinanzasService.php';
require_once __DIR__ . '/../utils/Exportador.php';
iniciarSesionAplicacion();
$usuario = exigirSesion();
ejecutarControlador(function () use ($usuario): array {
    exigirMetodo('GET','POST');
    $datos = obtenerMetodo() === 'GET' ? $_GET : obtenerDatosEntrada();
    $id = $datos['propiedad_id'] ?? '';
    $periodo = $datos['periodo'] ?? '';
    if (!is_string($id) || !is_string($periodo)) { throw new InvalidArgumentException('Par�metros inv�lidos.'); }
    exigirAccesoPropiedad($id, $usuario);
    $servicio = new FinanzasService();
    if (obtenerMetodo() === 'POST') {
        exigirTokenCsrf();
        if (($datos['accion'] ?? '') === 'informe') {
            return $servicio->guardarInforme($id, $periodo, (string) ($datos['contenido'] ?? ''), $usuario);
        }
        if (($datos['accion'] ?? '') !== 'cerrar') { throw new InvalidArgumentException('Acci�n inv�lida.'); }
        exigirRoles(['PROPIETARIO','ADMIN_SISTEMA']);
        return $servicio->cerrar($id, $periodo, $usuario);
    }
    $reporte = $servicio->consultar($id, $periodo);
    $formato = $datos['formato'] ?? 'json';
    if (!in_array($formato, ['json','pdf','xlsx','csv'], true)) { throw new InvalidArgumentException('Formato no admitido.'); }
    if ($formato !== 'json') { Exportador::enviar($reporte, $formato); }
    return $reporte;
});
