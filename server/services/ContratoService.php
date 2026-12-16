<?php
declare(strict_types=1);

require_once __DIR__ . '/../repositories/ContratoRepository.php';
require_once __DIR__ . '/../repositories/PropiedadRepository.php';
require_once __DIR__ . '/../utils/archivos.php';
require_once __DIR__ . '/../utils/seguridad.php';

final class ContratoService
{
    private $contratos;

    private $propiedades;

    public function __construct()
    {
        $this->contratos =
            new ContratoRepository();

        $this->propiedades =
            new PropiedadRepository();
    }

    public function listarPorPropiedad(
        string $propiedadId
    ): array {

        return $this->contratos
            ->listarPorPropiedad(
                $propiedadId
            );
    }

    public function listar(array $usuario): array
    {
        return $this->contratos->listarPorUsuario($usuario);
    }

    public function registrar(array $datos, array $archivo): array
    {
        $rutaGuardada = null;
        try {
            return Database::transaccion(function () use ($datos, $archivo, &$rutaGuardada): array {
                Database::bloquearPropiedad((string) ($datos['propiedad_id'] ?? ''));
                return $this->registrarInterno($datos, $archivo, $rutaGuardada);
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
        array $archivo,
        ?string &$rutaGuardada
    ): array {

        $propiedadId = (string) (
            $datos['propiedad_id'] ?? ''
        );

        if ($propiedadId === '') {

            throw new InvalidArgumentException(
                'Debe seleccionar una propiedad.'
            );
        }

        $propiedad =
            $this->propiedades
                ->buscarPorId(
                    $propiedadId
                );

        if ($propiedad === null) {

            throw new OutOfBoundsException(
                'La propiedad seleccionada no existe.'
            );
        }

        if ($propiedad['modalidad'] !== strtoupper(trim((string) ($datos['tipo'] ?? '')))) {
            throw new InvalidArgumentException('El contrato debe corresponder a la modalidad de la propiedad.');
        }

        $fechaInicio =
            $datos['fecha_inicio'] ?? '';

        $fechaFin =
            $datos['fecha_fin'] ?? '';

        $inicio =
            DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fechaInicio
            );

        $fin =
            DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fechaFin
            );

        if (
            !$inicio ||
            !$fin ||
            $inicio->format('Y-m-d') !== $fechaInicio ||
            $fin->format('Y-m-d') !== $fechaFin ||
            $fin < $inicio
        ) {

            throw new InvalidArgumentException(
                'Las fechas del contrato no son v�lidas.'
            );
        }

        $canon =
            $this->validarMonto(
                $datos['canon'] ?? null,
                'canon'
            );

        $garantia =
            $this->validarMonto(
                $datos['garantia'] ?? 0,
                'garant�a'
            );

        $tipo = strtoupper(
            trim(
                (string) (
                    $datos['tipo'] ?? ''
                )
            )
        );

        $tiposPermitidos = [
            'RENTA_TRADICIONAL',
            'RENTA_TEMPORAL',
            'ANTICRESIS'
        ];

        if (
            !in_array(
                $tipo,
                $tiposPermitidos,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'El tipo de contrato no es v�lido.'
            );
        }

        $comision = null;

        if (
            isset($datos['comision']) &&
            $datos['comision'] !== ''
        ) {

            $comision =
                (int) $datos['comision'];

            if (
                !in_array(
                    $comision,
                    [20, 25, 30],
                    true
                )
            ) {

                throw new InvalidArgumentException(
                    'La comisi�n debe ser 20, 25 o 30 por ciento.'
                );
            }
        }

        if (
            in_array(
                $tipo,
                [
                    'RENTA_TEMPORAL',
                    'ANTICRESIS'
                ],
                true
            ) &&
            $comision === null
        ) {

            throw new InvalidArgumentException(
                'La comisi�n es obligatoria para esta modalidad.'
            );
        }

        if (
            $tipo === 'ANTICRESIS' &&
            $garantia <= 0
        ) {

            throw new InvalidArgumentException(
                'La garant�a de anticresis debe ser mayor que cero.'
            );
        }

        $diasAviso = (int) (
            $datos['dias_aviso'] ?? 30
        );

        if (
            !in_array(
                $diasAviso,
                [15, 30],
                true
            )
        ) {

            throw new InvalidArgumentException(
                'Los d�as de aviso deben ser 15 o 30.'
            );
        }

        $documento =
            Archivos::guardarContrato(
                $archivo
            );

        $rutaGuardada = $documento['ruta'];

        $contrato = [
            'numero_contrato' =>
                $this->generarNumero(),

            'propiedad_id' =>
                $propiedadId,

            'tipo' =>
                $tipo,

            'fecha_inicio' =>
                $fechaInicio,

            'fecha_fin' =>
                $fechaFin,

            'canon' =>
                $canon,

            'garantia' =>
                $garantia,

            'comision' =>
                $comision,

            'dias_aviso' =>
                $diasAviso,

            'documento' =>
                $documento,

            'estado' =>
                $this->calcularEstado(
                    $fechaFin
                ),

            'created_at' =>
                date('Y-m-d H:i:s')
        ];

        return $this->contratos
            ->crear(
                $contrato
            );
    }

    public function alertas(int $dias, ?array $usuario = null): array
    {
        if ($dias<1 || $dias>365 || $usuario === null) { throw new InvalidArgumentException('Per�odo o usuario inv�lido.'); }
        return $this->contratos->listarPorUsuario($usuario,$dias);
    }

    private function validarMonto(
        $valor,
        string $nombre
    ): float {

        if (!is_numeric($valor)) {

            throw new InvalidArgumentException(
                "El campo {$nombre} debe ser num�rico."
            );
        }

        $monto = (float) $valor;

        if (
            !is_finite($monto) ||
            $monto < 0
        ) {

            throw new InvalidArgumentException(
                "El campo {$nombre} no puede ser negativo."
            );
        }

        if (
            round($monto, 2) !== $monto
        ) {

            throw new InvalidArgumentException(
                "El campo {$nombre} admite m�ximo dos decimales."
            );
        }

        return round(
            $monto,
            2
        );
    }

    private function calcularEstado(
        string $fin
    ): string {

        $hoy = date('Y-m-d');

        if ($hoy > $fin) {
            return 'VENCIDO';
        }

        return 'VIGENTE';
    }

    private function generarNumero(): string
    {
        return
            'CONT-' .
            date('YmdHis') .
            '-' .
            strtoupper(
                bin2hex(
                    random_bytes(2)
                )
            );
    }
}