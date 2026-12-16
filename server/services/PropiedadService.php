<?php
declare(strict_types=1);

require_once __DIR__ . '/../repositories/PropiedadRepository.php';
require_once __DIR__ . '/../repositories/HistorialModalidadRepository.php';
require_once __DIR__ . '/../repositories/ContratoRepository.php';
require_once __DIR__ . '/../utils/EstadoContrato.php';

final class PropiedadService
{
    private $propiedades;

    private $historial;

    private $contratos;

    private const MODALIDADES = [
        'RENTA_TRADICIONAL',
        'RENTA_TEMPORAL',
        'ANTICRESIS'
    ];

    private const ESTADOS = [
        'ACTIVA',
        'INACTIVA',
        'DADO_DE_BAJA'
    ];

    public function __construct()
    {
        $this->propiedades =
            new PropiedadRepository();

        $this->historial =
            new HistorialModalidadRepository();

        $this->contratos =
            new ContratoRepository();
    }

    public function listar(
        array $usuario
    ): array {

        return $this->propiedades
            ->listarPorUsuario($usuario);
    }

    public function obtener(
        string $id,
        array $usuario
    ): ?array {

        $propiedad =
            $this->propiedades
                ->buscarPorId($id);

        if ($propiedad === null) {
            return null;
        }

        $asignadas =
            $usuario['propiedades_asignadas']
            ?? [];

        if (
            ($usuario['rol'] ?? '') ===
            'ADMIN_EXTERNO'
            &&
            !in_array(
                $id,
                $asignadas,
                true
            )
        ) {
            return null;
        }

        return $propiedad;
    }

    public function registrar(array $datos): array
    {
        return Database::transaccion(function () use ($datos): array {
            return $this->registrarInterno($datos);
        });
    }

    private function registrarInterno(
        array $datos
    ): array {

        $this->validarDatosPropiedad(
            $datos
        );

        $codigo = strtoupper(
            trim($datos['codigo'])
        );

        if (
            $this->propiedades
                ->buscarPorCodigo($codigo)
            !== null
        ) {

            throw new DomainException(
                'Ya existe una propiedad con ese c�digo.'
            );
        }

        $propiedad = [
            'codigo' => $codigo,
            'nombre' => trim(
                (string) ($datos['nombre'] ?? '')
            ) !== ''
                ? trim((string) $datos['nombre'])
                : null,
            'tipo' => strtoupper(
                trim($datos['tipo'])
            ),
            'direccion' => trim(
                $datos['direccion']
            ),
            'ciudad' => trim(
                (string) ($datos['ciudad'] ?? '')
            ) !== ''
                ? trim((string) $datos['ciudad'])
                : null,
            'provincia' => trim(
                (string) ($datos['provincia'] ?? '')
            ) !== ''
                ? trim((string) $datos['provincia'])
                : null,
            'modalidad' => $datos['modalidad'],
            'estado' =>
                $datos['estado']
                ?? 'ACTIVA',
            'usuario_id' =>
                $datos['usuario_id']
                ?? null,
            'created_at' =>
                date('Y-m-d H:i:s'),
            'updated_at' =>
                date('Y-m-d H:i:s')
        ];

        $creada =
            $this->propiedades
                ->crear($propiedad);

        if ($propiedad['usuario_id'] !== null) {

            $this->propiedades->asignarUsuario(
                (string) $creada['id'],
                (string) $propiedad['usuario_id']
            );
        }

        $this->historial->crear(
            [
                'propiedad_id' =>
                    $creada['id'],
                'modalidad' =>
                    $creada['modalidad'],
                'fecha_desde' =>
                    date('Y-m-d H:i:s'),
                'fecha_hasta' =>
                    null
            ]
        );

        return $creada;
    }

    public function actualizar(string $id, array $datos): array
    {
        return Database::transaccion(function () use ($id, $datos): array {
            Database::bloquearPropiedad($id);
            return $this->actualizarInterno($id, $datos);
        });
    }

    private function actualizarInterno(
        string $id,
        array $datos
    ): array {

        $existente =
            $this->propiedades
                ->buscarPorId($id);

        if ($existente === null) {

            throw new OutOfBoundsException(
                'La propiedad no existe.'
            );
        }

        $permitidos = [
            'nombre',
            'tipo',
            'direccion',
            'ciudad',
            'provincia',
            'estado'
        ];

        $cambios = [];

        foreach (
            $permitidos as $campo
        ) {

            if (
                array_key_exists(
                    $campo,
                    $datos
                )
            ) {

                $valor = $datos[$campo];

                $cambios[$campo] =
                    is_string($valor)
                    ? trim($valor)
                    : $valor;
            }
        }

        $cambioModalidad = false;

        if (
            array_key_exists(
                'modalidad',
                $datos
            )
        ) {

            $modalidad = $datos['modalidad'];

            if (
                !is_string($modalidad) ||
                !in_array(
                    $modalidad,
                    self::MODALIDADES,
                    true
                )
            ) {

                throw new InvalidArgumentException(
                    'La modalidad seleccionada no es v�lida.'
                );
            }

            if (
                $modalidad !==
                $existente['modalidad']
            ) {

                $this->verificarContratosVigentes(
                    $id
                );

                $cambios['modalidad'] =
                    $modalidad;

                $cambioModalidad = true;
            }
        }

        if (
            isset($cambios['tipo']) &&
            trim(
                (string) $cambios['tipo']
            ) === ''
        ) {

            throw new InvalidArgumentException(
                'El tipo de propiedad es obligatorio.'
            );
        }

        if (
            isset($cambios['direccion']) &&
            trim(
                (string) $cambios['direccion']
            ) === ''
        ) {

            throw new InvalidArgumentException(
                'La direcci�n es obligatoria.'
            );
        }

        if (
            isset($cambios['estado']) &&
            !in_array(
                $cambios['estado'],
                self::ESTADOS,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'El estado de la propiedad no es v�lido.'
            );
        }

        if ($cambios === []) {

            throw new InvalidArgumentException(
                'No se recibieron campos para actualizar.'
            );
        }

        $cambios['updated_at'] =
            date('Y-m-d H:i:s');

        if ($cambioModalidad) {

            $this->registrarHistorialModalidad(
                $id,
                (string) $cambios['modalidad']
            );
        }

        return $this->propiedades
            ->actualizar(
                $id,
                $cambios
            );
    }

    public function cambiarModalidad(string $id, string $modalidad): array
    {
        return Database::transaccion(function () use ($id, $modalidad): array {
            Database::bloquearPropiedad($id);
            return $this->cambiarModalidadInterno($id, $modalidad);
        });
    }

    private function cambiarModalidadInterno(
        string $id,
        string $modalidad
    ): array {

        $propiedad =
            $this->propiedades
                ->buscarPorId($id);

        if ($propiedad === null) {

            throw new OutOfBoundsException(
                'La propiedad no existe.'
            );
        }

        if (
            !in_array(
                $modalidad,
                self::MODALIDADES,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'La modalidad seleccionada no es v�lida.'
            );
        }

        if (
            $propiedad['modalidad']
            === $modalidad
        ) {

            throw new DomainException(
                'La propiedad ya tiene esa modalidad.'
            );
        }

        $this->verificarContratosVigentes(
            $id
        );

        $this->registrarHistorialModalidad(
            $id,
            $modalidad
        );

        return $this->propiedades
            ->actualizar(
                $id,
                [
                    'modalidad' => $modalidad,
                    'updated_at' =>
                        date('Y-m-d H:i:s')
                ]

            );
    }

    public function historial(
        string $id
    ): array {

        return $this->historial
            ->listarPorPropiedad($id);
    }

    private function verificarContratosVigentes(string $id): void
    {
        $stmt=Database::conexion()->prepare("SELECT 1 FROM contratos WHERE propiedad_id=:id
            AND estado_contrato_actual(estado,fecha_inicio,fecha_fin) IN ('VIGENTE','PROGRAMADO') LIMIT 1");
        $stmt->execute([':id'=>(int)$id]);
        if ($stmt->fetchColumn()) { throw new DomainException('Existen contratos vigentes o programados; no se puede cambiar la modalidad.'); }
    }

    private function registrarHistorialModalidad(
        string $id,
        string $modalidad
    ): void {

        $this->historial
            ->cerrarModalidadVigente($id);

        $this->historial->crear(
            [
                'propiedad_id' => $id,
                'modalidad' => $modalidad,
                'fecha_desde' =>
                    date('Y-m-d H:i:s'),
                'fecha_hasta' => null
            ]
        );
    }

    private function validarDatosPropiedad(
        array $datos
    ): void {

        foreach (
            [
                'codigo',
                'tipo',
                'direccion',
                'modalidad'
            ] as $campo
        ) {

            if (
                !isset($datos[$campo]) ||
                trim(
                    (string) $datos[$campo]
                ) === ''
            ) {

                throw new InvalidArgumentException(
                    "El campo {$campo} es obligatorio."
                );
            }
        }

        if (
            !in_array(
                $datos['modalidad'],
                self::MODALIDADES,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'La modalidad seleccionada no es v�lida.'
            );
        }

        $estado =
            $datos['estado']
            ?? 'ACTIVA';

        if (
            !in_array(
                $estado,
                self::ESTADOS,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'El estado de la propiedad no es v�lido.'
            );
        }
    }
}