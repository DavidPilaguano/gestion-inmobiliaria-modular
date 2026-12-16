<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/rutas.php';
require_once __DIR__ . '/../utils/seguridad.php';
require_once __DIR__ . '/../utils/peticiones.php';

require_once __DIR__ . '/../services/InventarioService.php';

require_once __DIR__ . '/../repositories/RepositoryInterface.php';
require_once __DIR__ . '/../repositories/PostgresRepository.php';
require_once __DIR__ . '/../repositories/InventarioRepository.php';
require_once __DIR__ . '/../repositories/PropiedadRepository.php';

iniciarSesionAplicacion();

exigirSesion();

$metodo = obtenerMetodo();

$servicio = new InventarioService();

ejecutarControlador(function () use (
    $metodo,
    $servicio
) {

    $usuario = usuarioActual();

    if ($metodo === 'GET') {

        $propiedadId =
            obtenerParametro(
                'propiedad_id'
            );

        if (
            !is_string($propiedadId) ||
            trim($propiedadId) === ''
        ) {

            Respuestas::error(
                'Se requiere el identificador de la propiedad.',
                400
            );
        }

        exigirAccesoPropiedad(
            $propiedadId,
            $usuario
        );

        return $servicio->listar(
            $propiedadId
        );
    }

    exigirMetodo(
        'POST',
        'PUT'
    );

    exigirTokenCsrf();

    $datos =
        obtenerDatosEntrada();

    $propiedadId =
        $datos['propiedad_id']
        ?? null;

    if (
        !is_string($propiedadId) ||
        trim($propiedadId) === ''
    ) {

        Respuestas::error(
            'Se requiere el identificador de la propiedad.',
            400
        );
    }

    exigirAccesoPropiedad(
        $propiedadId,
        $usuario
    );

    if ($metodo === 'POST') {

        $elementos =
            $datos['elementos']
            ?? null;

        if (
            !is_array($elementos) ||
            count($elementos) === 0
        ) {

            Respuestas::error(
                'Debe enviar al menos un elemento de inventario.',
                422
            );
        }

        return $servicio->registrarVarios(
            $propiedadId,
            $elementos
        );
    }

    $elementoId =
        $datos['id']
        ?? null;

    if (
        $elementoId === null ||
        trim((string) $elementoId) === ''
    ) {

        Respuestas::error(
            'Se requiere el identificador del elemento.',
            400
        );
    }

    return $servicio->actualizar(
        $elementoId,
        $datos
    );
});