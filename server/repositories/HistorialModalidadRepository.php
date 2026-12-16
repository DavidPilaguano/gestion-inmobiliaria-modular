<?php
declare(strict_types=1);

require_once __DIR__ . '/PostgresRepository.php';

final class HistorialModalidadRepository extends PostgresRepository
{
    public function __construct()
    {
        parent::__construct(
            'historial_modalidades',
            [
                'propiedad_id',
                'modalidad',
                'fecha_desde',
                'fecha_hasta',
            ]
        );
    }

    public function listarPorPropiedad(string $propiedadId): array
    {
        $idEntero = $this->enteroId($propiedadId);

        if ($idEntero === null) {
            return [];
        }

        $stmt = $this->pdo->prepare(
            'SELECT * FROM historial_modalidades WHERE propiedad_id = :propiedad_id ORDER BY id ASC'
        );
        $stmt->execute([':propiedad_id' => $idEntero]);
        $filas = $stmt->fetchAll();

        return array_map(
            fn (array $fila): array => $this->normalizarFila($fila),
            $filas
        );
    }

    public function cerrarModalidadVigente(string $propiedadId): void
    {
        $idEntero = $this->enteroId($propiedadId);

        if ($idEntero === null) {
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE historial_modalidades
             SET fecha_hasta = :fecha_hasta
             WHERE propiedad_id = :propiedad_id
               AND fecha_hasta IS NULL'
        );
        $stmt->execute([
            ':fecha_hasta' => date('Y-m-d H:i:s'),
            ':propiedad_id' => $idEntero,
        ]);
    }
}
