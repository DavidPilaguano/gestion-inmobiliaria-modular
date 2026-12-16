<?php
declare(strict_types=1);

final class EstadoContrato
{
    public static function resolver(array $contrato, ?string $hoy = null): string
    {
        if (($contrato['estado'] ?? '') === 'TERMINADO') {
            return 'TERMINADO';
        }
        $hoy ??= date('Y-m-d');
        if (($contrato['fecha_fin'] ?? '') < $hoy) {
            return 'VENCIDO';
        }
        return ($contrato['fecha_inicio'] ?? '') > $hoy ? 'PROGRAMADO' : 'VIGENTE';
    }

    public static function bloqueaModalidad(array $contrato): bool
    {
        return in_array(self::resolver($contrato), ['VIGENTE', 'PROGRAMADO'], true);
    }
}
