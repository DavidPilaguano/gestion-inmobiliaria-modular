<?php
declare(strict_types=1);

require_once __DIR__ . '/../repositories/InventarioRepository.php';
require_once __DIR__ . '/../repositories/PropiedadRepository.php';
require_once __DIR__ . '/../utils/seguridad.php';

final class InventarioService
{
    private $inventario;

    private $propiedades;

    private const ESTADOS = [
        'BUENO',
        'REGULAR',
        'MALO'
    ];

    public function __construct()
    {
        $this->inventario =
            new InventarioRepository();

        $this->propiedades =
            new PropiedadRepository();
    }

    public function listar(
        string $propiedadId
    ): array {

        $this->verificarPropiedad(
            $propiedadId
        );

        return [
            'cantidad_total' => $this->inventario->cantidadTotal($propiedadId),
            'items' =>
                $this->inventario
                    ->listarPorPropiedad(
                        $propiedadId
                    ),

            'total_valorizado' =>
                $this->inventario
                    ->calcularTotalValorizado(
                        $propiedadId
                    )
        ];
    }

    public function registrarVarios(
        string $propiedadId,
        array $items
    ): array {

        $this->verificarPropiedad(
            $propiedadId
        );

        if ($items === []) {

            throw new InvalidArgumentException(
                'Debe registrar al menos un �tem.'
            );
        }

        $elementosValidados = [];

        foreach ($items as $item) {
            $elementosValidados[] = $this->validarItem(
                $propiedadId,
                $item
            );
        }

        $creados = $this->inventario->crearVarios(
            $elementosValidados
        );

        return [
            'items' => $creados,

            'total_valorizado' =>
                $this->inventario
                    ->calcularTotalValorizado(
                        $propiedadId
                    )
        ];
    }

    public function actualizar(
        $id,
        array $datos
    ): array {

        $item =
            $this->inventario->buscarPorId(
                $id
            );

        if ($item === null) {

            throw new OutOfBoundsException(
                'El �tem de inventario no existe.'
            );
        }

        // Authorize the stored resource, never a property supplied by the client.
        exigirAccesoPropiedad((string) $item['propiedad_id'], exigirSesion());
        if ((string) ($datos['propiedad_id'] ?? '') !== (string) $item['propiedad_id']) {
            throw new InvalidArgumentException('El �tem no pertenece a la propiedad indicada.');
        }

        $cantidad = filter_var(
            $datos['cantidad']
                ?? $item['cantidad'],
            FILTER_VALIDATE_INT
        );

        if (
            $cantidad === false ||
            $cantidad <= 0
        ) {

            throw new InvalidArgumentException(
                'La cantidad debe ser un entero mayor que cero.'
            );
        }

        $precio =
            $datos['precio_unitario']
            ?? $datos['valor_unitario']
            ?? $item['precio_unitario'];

        if (
            !is_numeric($precio) ||
            (float) $precio < 0
        ) {

            throw new InvalidArgumentException(
                'El precio unitario debe ser igual o mayor que cero.'
            );
        }

        $estado = strtoupper(
            (string) (
                $datos['estado']
                ?? $item['estado']
            )
        );

        if (
            !in_array(
                $estado,
                self::ESTADOS,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'El estado del �tem no es v�lido.'
            );
        }

        $actualizado =
            $this->inventario->actualizar(
                $id,
                [
                    'cantidad' =>
                        $cantidad,

                    'precio_unitario' =>
                        round(
                            (float) $precio,
                            2
                        ),

                    'estado' =>
                        $estado,

                    'updated_at' =>
                        date('Y-m-d H:i:s')
                ]
            );

        return [
            'item' => $actualizado,

            'total_valorizado' =>
                $this->inventario
                    ->calcularTotalValorizado(
                        (string) (
                            $item['propiedad_id']
                            ?? ''
                        )
                    )
        ];
    }

    private function validarItem(
        string $propiedadId,
        array $item
    ): array {

        $nombre = trim(
            (string) (
                $item['nombre'] ?? ''
            )
        );

        if ($nombre === '') {

            throw new InvalidArgumentException(
                'El nombre del �tem es obligatorio.'
            );
        }

        $cantidad = filter_var(
            $item['cantidad'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $cantidad === false ||
            $cantidad <= 0
        ) {

            throw new InvalidArgumentException(
                'La cantidad debe ser mayor que cero.'
            );
        }

        $precio =
            $item['precio_unitario']
            ?? $item['valor_unitario']
            ?? null;

        if (
            !is_numeric($precio) ||
            (float) $precio < 0
        ) {

            throw new InvalidArgumentException(
                'El precio unitario debe ser igual o mayor que cero.'
            );
        }

        $estado = strtoupper(
            (string) (
                $item['estado'] ?? ''
            )
        );

        if (
            !in_array(
                $estado,
                self::ESTADOS,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'El estado del �tem no es v�lido.'
            );
        }

        $descripcion = trim(
            (string) (
                $item['descripcion'] ?? ''
            )
        );

        return [
            'propiedad_id' =>
                $propiedadId,

            'nombre' =>
                $nombre,

            'descripcion' =>
                $descripcion !== ''
                    ? $descripcion
                    : null,

            'cantidad' =>
                $cantidad,

            'precio_unitario' =>
                round(
                    (float) $precio,
                    2
                ),

            'estado' =>
                $estado,

            'created_at' =>
                date('Y-m-d H:i:s')
        ];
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
}
