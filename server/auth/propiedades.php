<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/rutas.php';
require_once __DIR__ . '/../utils/seguridad.php';
require_once __DIR__ . '/../utils/peticiones.php';

require_once __DIR__ . '/../services/PropiedadService.php';

require_once __DIR__ . '/../repositories/RepositoryInterface.php';
require_once __DIR__ . '/../repositories/PostgresRepository.php';
require_once __DIR__ . '/../repositories/PropiedadRepository.php';
require_once __DIR__ . '/../repositories/HistorialModalidadRepository.php';
require_once __DIR__ . '/../repositories/ContratoRepository.php';

iniciarSesionAplicacion();

exigirSesion();

$metodo = obtenerMetodo();

$servicio = new PropiedadService();

ejecutarControlador(function () use (
    $metodo,
    $servicio
) {

    $usuario = usuarioActual();

    if ($metodo === 'GET') {

        if (
            obtenerParametro('accion') ===
            'historial_modalidad'
        ) {

            $propiedadId = obtenerParametro(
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

            return $servicio->historial(
                $propiedadId
            );
        }

        $id = obtenerParametro('id');

        if ($id !== null) {

            if (
                !is_string($id) ||
                trim($id) === ''
            ) {

                Respuestas::error(
                    'Identificador de propiedad no v�lido.',
                    400
                );
            }

            exigirAccesoPropiedad(
                $id,
                $usuario
            );

            $propiedad = $servicio->obtener(
                $id,
                $usuario
            );

            if ($propiedad === null) {

                Respuestas::noEncontrado();
            }

            return $propiedad;
        }

        return $servicio->listar(
            $usuario
        );
    }

    exigirMetodo(
        'POST',
        'PUT',
        'PATCH'
    );

    exigirTokenCsrf();

    $datos = obtenerDatosEntrada();

    if ($metodo === 'POST') {

        $datos['usuario_id'] =
            $usuario['id'];

        return $servicio->registrar(
            $datos
        );
    }

    $id = $datos['id']
        ?? obtenerParametro('id');

    if (
        !is_string($id) ||
        trim($id) === ''
    ) {

        Respuestas::error(
            'Se requiere el identificador de la propiedad.',
            400
        );
    }

    exigirAccesoPropiedad(
        $id,
        $usuario
    );

    if ($metodo === 'PATCH') {

        if (
            !isset(
                $datos['modalidad']
            )
        ) {

            Respuestas::error(
                'Se requiere la nueva modalidad.',
                400
            );
        }

        return $servicio->cambiarModalidad(
            $id,
            $datos['modalidad']
        );
    }

    return $servicio->actualizar(
        $id,
        $datos
    );
});
