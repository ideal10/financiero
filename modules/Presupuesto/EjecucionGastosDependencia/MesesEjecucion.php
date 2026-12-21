<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use DateTimeImmutable;

/**
 * Los meses de un rango de fechas con sus nombres en español
 * (EjecucionCuentasUtiles::getMeses() de la legacy): el primero empieza en
 * la fecha inicial y el último termina en la final.
 */
final class MesesEjecucion
{
    public const NOMBRES = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    /**
     * @return list<array{mes: string, nombre: string, fecha_inicial: string, fecha_final: string}>
     */
    public static function entre(string $fechaInicial, string $fechaFinal): array
    {
        $meses = [];
        $inicio = new DateTimeImmutable($fechaInicial);
        $final = new DateTimeImmutable($fechaFinal);
        $mes = $inicio->modify('first day of this month');
        while ($mes <= $final) {
            $fin = $mes->modify('last day of this month');
            $meses[] = [
                'mes' => $mes->format('Y-m'),
                'nombre' => self::nombre((int) $mes->format('n')),
                'fecha_inicial' => max($mes, $inicio)->format('Y-m-d'),
                'fecha_final' => min($fin, $final)->format('Y-m-d'),
            ];
            $mes = $mes->modify('first day of next month');
        }

        return $meses;
    }

    public static function nombre(int $mes): string
    {
        return self::NOMBRES[$mes] ?? '';
    }
}
