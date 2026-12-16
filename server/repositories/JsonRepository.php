<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/RepositoryInterface.php';

abstract class JsonRepository implements RepositoryInterface
{
    protected $archivo;

    public function __construct(string $nombreArchivo)
    {
        $this->archivo = DATA_PATH . '/' . $nombreArchivo;

        if (!is_file($this->archivo)) {
            $this->escribirDatos([]);
        }
    }

    protected function leerDatos(): array
    {
        if (!is_file($this->archivo)) {
            return [];
        }

        $contenido = file_get_contents($this->archivo);

        if (
            $contenido === false ||
            trim($contenido) === ''
        ) {
            return [];
        }

        $datos = json_decode(
            $contenido,
            true
        );

        if (!is_array($datos)) {
            throw new RuntimeException(
                'El archivo de persistencia contiene JSON inv�lido.'
            );
        }

        return $datos;
    }

    protected function escribirDatos(array $datos): void
    {
        $directorio = dirname($this->archivo);

        if (!is_dir($directorio)) {
            mkdir(
                $directorio,
                0750,
                true
            );
        }

        $temporal = $this->archivo . '.tmp';

        $json = json_encode(
            $datos,
            JSON_PRETTY_PRINT |
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {
            throw new RuntimeException(
                'No fue posible serializar los datos.'
            );
        }

        $handle = fopen(
            $temporal,
            'c'
        );

        if ($handle === false) {
            throw new RuntimeException(
                'No fue posible abrir el archivo temporal.'
            );
        }

        try {

            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException(
                    'No fue posible bloquear el archivo.'
                );
            }

            ftruncate($handle, 0);

            rewind($handle);

            $escritos = fwrite(
                $handle,
                $json
            );

            if (
                $escritos === false ||
                $escritos !== strlen($json)
            ) {
                throw new RuntimeException(
                    'La escritura de datos qued� incompleta.'
                );
            }

            fflush($handle);

            flock($handle, LOCK_UN);

        } finally {

            fclose($handle);

        }

        if (!rename($temporal, $this->archivo)) {

            @unlink($temporal);

            throw new RuntimeException(
                'No fue posible actualizar el archivo de datos.'
            );
        }

        chmod(
            $this->archivo,
            0640
        );
    }

    protected function siguienteId(array $datos): int
    {
        if ($datos === []) {
            return 1;
        }

        $ids = [];

        foreach ($datos as $fila) {

            $ids[] = (int) (
                $fila['id'] ?? 0
            );

        }

        return max($ids) + 1;
    }

    public function obtenerTodos(): array
    {
        return $this->leerDatos();
    }

    public function buscarPorId($id): ?array
    {
        foreach ($this->leerDatos() as $fila) {

            if (
                (string) ($fila['id'] ?? '') ===
                (string) $id
            ) {
                return $fila;
            }
        }

        return null;
    }

    public function crear(array $datos): array
    {
        $filas = $this->leerDatos();

        if (!isset($datos['id'])) {
            $datos['id'] = $this->siguienteId(
                $filas
            );
        }

        $filas[] = $datos;

        $this->escribirDatos(
            $filas
        );

        return $datos;
    }

    public function actualizar(
        $id,
        array $datos
    ): ?array {

        $filas = $this->leerDatos();

        $actualizado = null;

        foreach ($filas as $indice => $fila) {

            if (
                (string) ($fila['id'] ?? '') ===
                (string) $id
            ) {

                $actualizado = array_merge(
                    $fila,
                    $datos
                );

                $actualizado['id'] = $fila['id'];

                $filas[$indice] = $actualizado;

                break;
            }
        }

        if ($actualizado === null) {
            return null;
        }

        $this->escribirDatos(
            $filas
        );

        return $actualizado;
    }

    public function eliminar($id): bool
    {
        $filas = $this->leerDatos();

        $resultado = [];

        $encontrado = false;

        foreach ($filas as $fila) {

            if (
                (string) ($fila['id'] ?? '') ===
                (string) $id
            ) {
                $encontrado = true;
                continue;
            }

            $resultado[] = $fila;
        }

        if (!$encontrado) {
            return false;
        }

        $this->escribirDatos(
            $resultado
        );

        return true;
    }
}