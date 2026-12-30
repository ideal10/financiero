<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Incapacidad;

use DateTimeImmutable;
use Illuminate\Database\Connection;

/**
 * Busca la incapacidad que otra prorroga: del mismo empleado y tipo, activa y
 * terminada el día anterior. El código de la EPS no sirve para unirlas, porque
 * casi siempre se escribe el del diagnóstico.
 */
final readonly class ProrrogaRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Los días que ya lleva, sumando toda la cadena de prórrogas.
     *
     * @param  int  $excepto  la que se está editando
     * @return array{dias: int, anterior: int}  `anterior`: la que prorroga, o 0
     */
    public function previos(string $documento, Licencia $licencia, DateTimeImmutable $desde, int $excepto = 0): array
    {
        $dias = $anterior = 0;
        while ($licencia->acumulaDias()) {
            $fila = $this->db->table('hum_incapacidades')
                ->where('doc_funcionario', $documento)->where('tipo_inca', $licencia->value)->where('estado', 'S')
                ->where('num_inca', '<>', $excepto)->where('fecha_fin', $desde->modify('-1 day')->format('Y-m-d'))
                ->whereColumn('fecha_ini', '<=', 'fecha_fin')
                ->orderBy('fecha_ini')->first(['num_inca', 'fecha_ini']);
            if ($fila === null) {
                break;
            }
            $inicio = new DateTimeImmutable((string) $fila->fecha_ini);
            $dias += (int) $inicio->diff($desde)->days;
            $anterior = $anterior ?: (int) $fila->num_inca;
            $desde = $inicio;
        }

        return ['dias' => $dias, 'anterior' => $anterior];
    }
}
