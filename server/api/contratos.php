<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/rutas.php';
require_once __DIR__ . '/../utils/seguridad.php';
require_once __DIR__ . '/../utils/peticiones.php';
require_once __DIR__ . '/../utils/archivos.php';

require_once __DIR__ . '/../services/ContratoService.php';

require_once __DIR__ . '/../repositories/RepositoryInterface.php';
require_once __DIR__ . '/../repositories/PostgresRepository.php';
require_once __DIR__ . '/../repositories/PropiedadRepository.php';
require_once __DIR__ . '/../repositories/ContratoRepository.php';

iniciarSesionAplicacion();

exigirSesion();

$metodo = obtenerMetodo();

$servicio = new ContratoService();

ejecutarControlador(function () use (
    $metodo,
    $servicio
) {

    $usuario = usuarioActual();

    if ($metodo === 'GET') {
        $descarga = obtenerParametro('descargar');
        if ($descarga !== null) {
            if (!is_string($descarga)) { throw new InvalidArgumentException('Documento inv�lido.'); }
            $registro = (new ContratoRepository())->buscarPorId($descarga);
            if ($registro === null) { Respuestas::noEncontrado(); }
            exigirAccesoPropiedad((string)$registro['propiedad_id'], $usuario);
            if (empty($registro['documento'])) { Respuestas::noEncontrado(); }
            Archivos::descargar($registro['documento'], CONTRACTS_PATH);
        }


        $propiedadId =
            obtenerParametro(
                'propiedad_id'
            );

        if ($propiedadId !== null) {

            if (
                !is_string($propiedadId) ||
                trim($propiedadId) === ''
            ) {

                Respuestas::error(
                    'Identificador de propiedad no v�lido.',
                    400
                );
            }

            exigirAccesoPropiedad(
                $propiedadId,
                $usuario
            );

            return $servicio->listarPorPropiedad(
                $propiedadId
            );
        }

        $dias =
            obtenerParametro(
                'dias',
                null
            );

        if ($dias !== null) {

            $dias =
                (int) $dias;

            return $servicio->alertas(
                $dias,
                $usuario
            );
        }

        return $servicio->listar(
            $usuario
        );
    }

    exigirMetodo(
        'POST'
    );

    exigirTokenCsrf();

    $datos = $_POST;

    if (
        empty(
            $datos['propiedad_id']
        )
    ) {

        Respuestas::error(
            'Se requiere la propiedad asociada al contrato.',
            400
        );
    }

    exigirAccesoPropiedad(
        (string) $datos['propiedad_id'],
        $usuario
    );

    $archivo =
        obtenerArchivoEntrada(
            'documento'
        );

    if ($archivo === null) {

        Respuestas::error(
            'Debe adjuntar el documento PDF del contrato.',
            422
        );
    }

    return $servicio->registrar(
        $datos,
        $archivo
    );
});