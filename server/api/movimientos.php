<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/rutas.php';
require_once __DIR__ . '/../utils/seguridad.php';
require_once __DIR__ . '/../utils/peticiones.php';
require_once __DIR__ . '/../utils/archivos.php';
require_once __DIR__ . '/../services/MovimientoService.php';

require_once __DIR__ . '/../repositories/RepositoryInterface.php';
require_once __DIR__ . '/../repositories/PostgresRepository.php';
require_once __DIR__ . '/../repositories/MovimientoRepository.php';
require_once __DIR__ . '/../repositories/PropiedadRepository.php';

iniciarSesionAplicacion();
exigirSesion();

$metodo = obtenerMetodo();
$servicio = new MovimientoService();

ejecutarControlador(function () use ($metodo, $servicio): mixed {
    $usuario = usuarioActual();

    if ($metodo === 'GET') {
        $descarga = obtenerParametro('descargar');
        if ($descarga !== null) {
            if (!is_string($descarga)) { throw new InvalidArgumentException('Documento inv�lido.'); }
            $registro = (new MovimientoRepository())->buscarPorId($descarga);
            if ($registro === null) { Respuestas::noEncontrado(); }
            exigirAccesoPropiedad((string)$registro['propiedad_id'], $usuario);
            if (empty($registro['comprobante'])) { Respuestas::noEncontrado(); }
            Archivos::descargar($registro['comprobante'], RECEIPTS_PATH);
        }

        $propiedadId = obtenerParametro('propiedad_id');

        if (!is_string($propiedadId) || trim($propiedadId) === '') {
            Respuestas::error('Se requiere el identificador de la propiedad.', 400);
        }

        exigirAccesoPropiedad($propiedadId, $usuario);

        $filtros = [
            'desde' => obtenerParametro('desde'),
            'hasta' => obtenerParametro('hasta'),
            'tipo' => obtenerParametro('tipo')
        ];

        if (obtenerParametro('resumen') === '1') {
            return $servicio->calcularTotales($propiedadId, $filtros);
        }

        return $servicio->listar($propiedadId, $filtros);
    }

    exigirMetodo('POST');
    exigirTokenCsrf();

    $datos = $_POST;

    $propiedadId = $datos['propiedad_id'] ?? null;

    if (!is_string($propiedadId) || trim($propiedadId) === '') {
        Respuestas::error('Se requiere el identificador de la propiedad.', 400);
    }

    exigirAccesoPropiedad($propiedadId, $usuario);

    $archivo = obtenerArchivoEntrada('comprobante');

    $datos['usuario_id'] = $usuario['id'];

    return $servicio->registrar($datos, $archivo);
});