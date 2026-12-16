<?php
declare(strict_types=1);

interface RepositoryInterface
{
    public function obtenerTodos(): array;

    public function buscarPorId($id): ?array;

    public function crear(array $datos): array;

    public function actualizar(
        $id,
        array $datos
    ): ?array;

    public function eliminar($id): bool;
}