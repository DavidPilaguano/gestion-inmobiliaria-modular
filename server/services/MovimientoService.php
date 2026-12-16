<?php
declare(strict_types=1);

require_once __DIR__ . '/../repositories/MovimientoRepository.php';
require_once __DIR__ . '/../repositories/PropiedadRepository.php';
require_once __DIR__ . '/../utils/archivos.php';

final class MovimientoService
{
    private $movimientos;

    private $propiedades;

    private const TIPOS = [
        'INGRESO',
        'EGRESO'
    ];

    public function __construct()
    {
        $this->movimientos =
            new MovimientoRepository();

        $this->propiedades =
            new PropiedadRepository();
    }

    public function listar(
        string $propiedadId,
        array $filtros = []
    ): array {

        $filtros = $this->validarFiltros(
            $filtros
        );

        $this->verificarPropiedad(
            $propiedadId
        );

        return [
            'movimientos' =>
                $this->movimientos
                    ->listarPorPropiedad(
                        $propiedadId,
                        $filtros
                    ),

            'totales' =>
                $this->movimientos
                    ->calcularTotales(
                        $propiedadId,
                        $filtros
                    )
        ];
    }

    public function calcularTotales(
        string $propiedadId,
        array $filtros = []
    ): array {

        $filtros = $this->validarFiltros(
            $filtros
        );

        $this->verificarPropiedad(
            $propiedadId
        );

        return $this->movimientos
            ->calcularTotales(
                $propiedadId,
                $filtros
            );
    }

    public function registrar(array $datos, ?array $comprobante): array
    {
        $rutaGuardada = null;
        try {
            return Database::transaccion(function () use ($datos, $comprobante, &$rutaGuardada): array {
                Database::bloquearPropiedad((string) ($datos['propiedad_id'] ?? ''));
                return $this->registrarInterno($datos, $comprobante, $rutaGuardada);
            });
        } catch (Throwable $e) {
            if ($rutaGuardada !== null && !Archivos::eliminar($rutaGuardada)) {
                error_log('No se pudo limpiar un archivo despu�s de rollback: ' . $rutaGuardada);
            }
            throw $e;
        }
    }

    private function registrarInterno(
        array $datos,
        ?array $comprobante,
        ?string &$rutaGuardada
    ): array {

        $propiedadId = (string) (
            $datos['propiedad_id'] ?? ''
        );

        $this->verificarPropiedad(
            $propiedadId
        );

        $tipo = strtoupper(
            trim(
                (string) (
                    $datos['tipo'] ?? ''
                )
            )
        );

        if (
            !in_array(
                $tipo,
                self::TIPOS,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'El tipo de movimiento no es v�lido.'
            );
        }

        $categoria = trim(
            (string) (
                $datos['categoria'] ?? ''
            )
        );

        if ($categoria === '') {

            throw new InvalidArgumentException(
                'La categor�a es obligatoria.'
            );
        }

        $fecha =
            $datos['fecha'] ?? '';

        $fechaObjeto =
            DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fecha
            );

        if (
            !$fechaObjeto ||
            $fechaObjeto->format('Y-m-d') !== $fecha
        ) {

            throw new InvalidArgumentException(
                'La fecha del movimiento no es v�lida.'
            );
        }

        $monto =
            $datos['monto'] ?? null;

        if (!is_numeric($monto)) {

            throw new InvalidArgumentException(
                'El monto debe ser num�rico.'
            );
        }

        $monto = (float) $monto;

        if (
            !is_finite($monto) ||
            $monto <= 0 ||
            round($monto, 2) !== $monto
        ) {

            throw new InvalidArgumentException(
                'El monto debe ser mayor que cero y tener m�ximo dos decimales.'
            );
        }

        $categoria = strtoupper($categoria);
        $categorias = [
            'INGRESO' => ['CANON','GARANTIA','VENTA','OTRO'],
            'EGRESO' => ['MANTENIMIENTO','REPARACION','SERVICIOS','IMPUESTOS','ADMINISTRACION','OTRO']
        ];
        if (!in_array($categoria, $categorias[$tipo], true)) {
            throw new InvalidArgumentException('La categor�a no corresponde al tipo de movimiento.');
        }
        $periodo = substr($fecha, 0, 7);

        $rutaComprobante = null;

        if (
            $comprobante !== null
            &&
            (
                $comprobante['error']
                ?? UPLOAD_ERR_NO_FILE
            ) !== UPLOAD_ERR_NO_FILE
        ) {

            $rutaComprobante =
                Archivos::guardarComprobante(
                    $comprobante
                );
        }

        $rutaGuardada = $rutaComprobante['ruta'] ?? null;

        $movimiento = [
            'propiedad_id' =>
                $propiedadId,

            'tipo' =>
                $tipo,

            'categoria' =>
                $categoria,

            'fecha' =>
                $fecha,

            'periodo' =>
                $periodo,

            'monto' =>
                round($monto, 2),

            'descripcion' =>
                trim(
                    (string) (
                        $datos['descripcion']
                        ?? ''
                    )
                ),

            'comprobante' =>
                $rutaComprobante,

            'usuario_id' =>
                $datos['usuario_id'] ?? null,

            'created_at' =>
                date('Y-m-d H:i:s')
        ];

        return $this->movimientos
            ->crear(
                $movimiento
            );
    }

    private function verificarPropiedad(
        string $id
    ): void {

        if (
            trim($id) === '' ||
            $this->propiedades
                ->buscarPorId($id)
            === null
        ) {

            throw new OutOfBoundsException(
                'La propiedad no existe.'
            );
        }
    }

    private function validarFiltros(
        array $filtros
    ): array {

        $resultado = [
            'desde' => trim(
                (string) ($filtros['desde'] ?? '')
            ),
            'hasta' => trim(
                (string) ($filtros['hasta'] ?? '')
            ),
            'tipo' => strtoupper(
                trim(
                    (string) ($filtros['tipo'] ?? '')
                )
            )
        ];

        foreach (['desde', 'hasta'] as $campo) {

            if ($resultado[$campo] === '') {
                continue;
            }

            $fecha = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $resultado[$campo]
            );

            if (
                !$fecha ||
                $fecha->format('Y-m-d') !== $resultado[$campo]
            ) {

                throw new InvalidArgumentException(
                    'Las fechas del filtro no son v�lidas.'
                );
            }
        }

        if (
            $resultado['desde'] !== '' &&
            $resultado['hasta'] !== '' &&
            $resultado['hasta'] < $resultado['desde']
        ) {

            throw new InvalidArgumentException(
                'La fecha final no puede ser anterior a la inicial.'
            );
        }

        if (
            $resultado['tipo'] !== '' &&
            !in_array(
                $resultado['tipo'],
                self::TIPOS,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'El tipo de filtro no es v�lido.'
            );
        }

        return $resultado;
    }
}