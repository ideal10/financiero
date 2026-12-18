<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use Illuminate\Database\Connection;
use Modules\Contabilidad\LegacyNames;

/**
 * The Reporte de recaudos por clasificar (teso-reporteidentificados.php):
 * every unclassified collection (`tesosinidentificar`, movement 201) in the
 * dates and status asked, newest number first, each with its identification.
 * Unlike the Buscar screen, nothing has to be filtered: without filters it
 * lists them all.
 */
final readonly class IdentificacionReport
{
    /**
     * @param  LegacyNames  $names  stays on mysqli, as the voucher transactions use it
     */
    public function __construct(private Connection $db, private LegacyNames $names)
    {
    }

    /**
     * @return list<IdentificacionReportRow>
     */
    public function rows(IdentificacionReportFilters $filters): array
    {
        $query = $this->db->table('tesosinidentificar')
            ->selectRaw('CAST(id_recaudo AS CHAR) AS number')
            ->addSelect('concepto', 'tercero', 'ncuentaban', 'fecha')
            ->selectRaw('CAST(valortotal AS CHAR) AS valortotal')
            ->addSelect('estado')
            ->where('tipo_mov', '201');
        if ($filters->dateFrom !== '' && $filters->dateTo !== '') {
            $query->whereBetween('fecha', [$filters->dateFrom, $filters->dateTo]);
        } elseif ($filters->dateFrom !== '') {
            $query->where('fecha', '>=', $filters->dateFrom);
        } elseif ($filters->dateTo !== '') {
            $query->where('fecha', '<=', $filters->dateTo);
        }
        if ($filters->status !== '') {
            $query->where('estado', $filters->status);
        }

        $collections = $query->orderByDesc('id_recaudo')->get()->map(fn (object $row): array => (array) $row)->all();

        return array_map(fn (array $collection): IdentificacionReportRow => new IdentificacionReportRow(
            (string) $collection['number'],
            (string) $collection['concepto'],
            (string) $collection['tercero'],
            $this->names->thirdParty((string) $collection['tercero']),
            (string) $collection['ncuentaban'],
            (string) $collection['fecha'],
            (float) $collection['valortotal'],
            (string) $collection['estado'],
            $collection['estado'] === IdentificacionReportFilters::PENDING ? null : $this->firstIdentification((string) $collection['number']),
        ), $collections);
    }

    /**
     * The sum of the values listed.
     *
     * @param  list<IdentificacionReportRow>  $rows
     */
    public static function total(array $rows): float
    {
        return array_sum(array_map(fn (IdentificacionReportRow $row): float => $row->value, $rows));
    }

    /**
     * The first row the identifications table gives for the collection, with
     * no ordering and whatever its status, as the legacy report took it.
     */
    private function firstIdentification(string $collection): ?string
    {
        $row = $this->db->table('tesoidentificar')->select('id')->where('idcomp', $collection)->get()->first();

        return $row === null ? null : (string) $row->id;
    }
}
