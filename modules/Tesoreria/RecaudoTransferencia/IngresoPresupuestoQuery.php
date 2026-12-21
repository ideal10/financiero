<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use Illuminate\Database\Connection;

/**
 * The budget and accounting lines (`tesoingresos_det`) a transfer collection
 * takes from an income concept.
 *
 * The concept keeps one set of lines per vigencia, and the legacy screen
 * (teso-recaudotransferencia.php) used only the latest vigencia's: the shared
 * getIngresosDet() returns every vigencia, which wrote one budget row per
 * vigencia for the concepts that have several (codes 57, 64, 77 and 79 in
 * cubarral_alcal).
 */
final class IngresoPresupuestoQuery
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The active lines of the latest vigencia that has any, in the order they
     * were created, with the `contabiliza` flag (`tesoingresos.gravado`) as
     * getIngresosDet() adds it.
     *
     * @return list<array<string, mixed>>
     */
    public function latestVigenciaLines(string $code): array
    {
        $latestVigencia = $this->db->table('tesoingresos_det')
            ->where('codigo', $code)
            ->where('estado', 'S')
            ->max('vigencia');

        if ($latestVigencia === null) {
            return [];
        }

        return $this->db->table('tesoingresos_det as cab')
            ->join('tesoingresos as d', 'cab.codigo', '=', 'd.codigo')
            ->where('cab.codigo', $code)
            ->where('cab.estado', 'S')
            ->where('cab.vigencia', $latestVigencia)
            ->orderBy('cab.id_det')
            ->get(['cab.*', 'd.gravado as contabiliza'])
            ->map(fn (object $line): array => (array) $line)
            ->all();
    }
}
