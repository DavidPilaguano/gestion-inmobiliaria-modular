<?php
declare(strict_types=1);

require_once __DIR__ . '/PostgresRepository.php';
require_once __DIR__ . '/HistorialModalidadRepository.php';

final class PropiedadRepository extends PostgresRepository
{
    public function __construct()
    {
        parent::__construct(
            'propiedades',
            [
                'codigo',
                'nombre',
                'tipo',
                'direccion',
                'ciudad',
                'provincia',
                'modalidad',
                'estado',
                'usuario_id',
                'created_at',
                'updated_at',
            ]
        );
    }

    public function buscarPorCodigo(string $codigo): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM propiedades WHERE UPPER(codigo) = UPPER(:codigo) LIMIT 1'
        );
        $stmt->execute([':codigo' => trim($codigo)]);
        $fila = $stmt->fetch();

        return is_array($fila) ? $this->normalizarFila($fila) : null;
    }

    public function listarPorUsuario(array $usuario): array
    {
        $sql='SELECT p.* FROM propiedades p WHERE (:admin=1 OR EXISTS
             (SELECT 1 FROM usuario_propiedades up WHERE up.propiedad_id=p.id AND up.usuario_id=:usuario))';
        $params=[':admin'=>($usuario['rol']??'')==='ADMIN_SISTEMA'?1:0, ':usuario'=>(int)($usuario['id']??0)];
        foreach (['modalidad','estado'] as $campo) {
            if (!empty($_GET[$campo]) && is_string($_GET[$campo])) { $sql.=' AND p.'.$campo.'=:'.$campo; $params[':'.$campo]=$_GET[$campo]; }
        }
        if (!empty($_GET['buscar']) && is_string($_GET['buscar'])) {
            $sql.=" AND CONCAT_WS(' ',p.codigo,p.nombre,p.direccion,p.ciudad,p.provincia) ILIKE :buscar";
            $params[':buscar']='%'.mb_substr($_GET['buscar'],0,200).'%';
        }
        return Paginacion::consultar($this->pdo,$sql.' ORDER BY p.id ASC',$params,fn(array $fila): array => $this->normalizarFila($fila));
    }

    public function asignarUsuario(
        string $propiedadId,
        string $usuarioId
    ): void {

        $propiedadEntero = $this->enteroId($propiedadId);
        $usuarioEntero = $this->enteroId($usuarioId);

        if ($propiedadEntero === null || $usuarioEntero === null) {
            return;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO usuario_propiedades (usuario_id, propiedad_id)
             VALUES (:usuario_id, :propiedad_id)
             ON CONFLICT DO NOTHING'
        );

        $stmt->execute([
            ':usuario_id' => $usuarioEntero,
            ':propiedad_id' => $propiedadEntero,
        ]);
    }
}
