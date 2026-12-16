<?php
declare(strict_types=1);

final class Paginacion
{
    public static function consultar(PDO $pdo, string $sql, array $params = [], ?callable $mapper = null): array
    {
        $pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT);
        $tamano = filter_var($_GET['tamano'] ?? 50, FILTER_VALIDATE_INT);
        if ($pagina === false || $pagina < 1 || $pagina > 100000 || $tamano === false || $tamano < 1 || $tamano > 100) {
            throw new InvalidArgumentException('P�gina o tama�o inv�lido (m�ximo 100 registros).');
        }
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM (' . $sql . ') listado');
        $stmt->execute($params); $total = (int) $stmt->fetchColumn();
        $stmt = $pdo->prepare($sql . ' LIMIT ' . $tamano . ' OFFSET ' . (($pagina-1)*$tamano));
        $stmt->execute($params); $filas = $stmt->fetchAll();
        header('X-Page: ' . $pagina);
        header('X-Page-Size: ' . $tamano);
        header('X-Total-Count: ' . $total);
        header('X-Total-Pages: ' . max(1,(int)ceil($total/$tamano)));
        return $mapper ? array_map($mapper,$filas) : $filas;
    }
}
