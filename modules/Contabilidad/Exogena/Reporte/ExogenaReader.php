<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Reporte;

use Illuminate\Database\Connection;
use Modules\Contabilidad\Exogena\TipoValor;

/**
 * Reads what the report needs. The queries are the legacy report's
 * (cont-informeBuscar.php), quirks included, except for the one corrected in
 * accounts(): see docs/es/contabilidad/informacion-exogena.md.
 */
final class ExogenaReader implements ExogenaSource
{
    /** Closings, opening and other internal vouchers the report leaves out. */
    private const string EXCLUDED_VOUCHERS = '7, 19, 100, 101, 102, 103, 104';

    /** The voucher type with the opening balances. */
    private const int OPENING_VOUCHER = 102;

    /** The first day the prior balance adds up from. */
    private const string FIRST_DAY = '2018-01-01';

    /** @var list<int>|null */
    private ?array $foreignCostCenters = null;

    public function __construct(private readonly Connection $db)
    {
    }

    public function columns(string $format): array
    {
        return array_map(
            static fn (object $row): ColumnaReporte => new ColumnaReporte((int) $row->columna, (string) $row->nombre, (int) $row->tipo === 2, (int) $row->valor, (int) $row->visible === 1),
            $this->db->table('contexogenaparametros_cab as cab')
                ->join('contexogenacolumnas as col', 'cab.columna', '=', 'col.id')
                ->where('cab.formato', $format)
                ->orderBy('cab.id')
                ->get(['cab.columna', 'cab.valor', 'cab.tipo', 'cab.visible', 'col.nombre'])
                ->all(),
        );
    }

    /**
     * Only the format's own accounts. The legacy report joined by the column
     * alone and, as every format saves a row for every column, the hidden ones
     * included, it read the accounts of all the formats: one also used by
     * another format came twice and its vouchers were added twice. See
     * "Corrección" in docs/es/contabilidad/informacion-exogena.md.
     *
     * The order, by column and then by account, is the one the legacy join
     * gave, and it matters: it decides which account of a voucher counts first.
     */
    public function accounts(string $format): array
    {
        return array_map(
            static fn (object $row): CuentaReporte => new CuentaReporte((string) $row->concepto, (string) $row->cuenta, (int) $row->columna_id, TipoValor::tryFrom((int) $row->tipo), (int) $row->valor > 0),
            $this->db->table('contexogenaparametros_det as det')
                ->join('contexogenaparametros_cab as cab', 'cab.columna', '=', 'det.columna_id')
                ->whereColumn('det.formato', 'cab.formato')
                ->where('cab.formato', $format)
                ->orderBy('cab.id')
                ->orderBy('det.id')
                ->get(['det.concepto', 'det.cuenta', 'det.columna_id', 'det.tipo', 'cab.valor'])
                ->all(),
        );
    }

    /**
     * Grouped by the voucher's number without its type, as the legacy report did.
     */
    public function movements(string $account, int $year): array
    {
        return array_map(
            static fn (object $row): MovimientoReporte => new MovimientoReporte((string) $row->cuenta, (string) $row->tercero, (float) $row->debito, (float) $row->credito, (string) $row->numerotipo),
            $this->db->select(
                'SELECT det.cuenta, det.tercero, SUM(det.valdebito) AS debito, SUM(det.valcredito) AS credito, det.numerotipo
                FROM comprobante_det det
                INNER JOIN comprobante_cab cab ON cab.tipo_comp = det.tipo_comp AND det.numerotipo = cab.numerotipo
                WHERE det.cuenta LIKE ?
                AND cab.estado = 1
                AND (det.valdebito > 0 OR det.valcredito > 0)
                AND cab.fecha BETWEEN ? AND ?
                AND det.tipo_comp NOT IN ('.self::EXCLUDED_VOUCHERS.')
                GROUP BY det.cuenta, det.tercero, det.numerotipo
                ORDER BY det.cuenta, cab.fecha, cab.tipo_comp, cab.numerotipo, det.tercero',
                [$account.'%', "{$year}-01-01", "{$year}-12-31"],
            ),
        );
    }

    public function openingBalance(string $account, string $thirdParty, int $year): float
    {
        $previous = $this->balance(
            'det.tipo_comp NOT IN ('.self::EXCLUDED_VOUCHERS.') AND cab.fecha BETWEEN ? AND ?',
            [self::FIRST_DAY, ($year - 1).'-12-31'],
            $account,
            $thirdParty,
        );
        $opening = $this->balance('det.tipo_comp = '.self::OPENING_VOUCHER, [], $account, $thirdParty);

        return round($previous + $opening, 2);
    }

    /**
     * The last one wins when a document is repeated.
     */
    public function thirdParties(): array
    {
        $people = [];
        foreach ($this->db->table('terceros')->orderBy('id_tercero')->get(['tipodoc', 'cedulanit', 'codver', 'apellido1', 'apellido2', 'nombre1', 'nombre2', 'razonsocial', 'direccion', 'depto', 'mnpio']) as $row) {
            $people[(string) $row->cedulanit] = new TerceroReporte(
                (string) $row->tipodoc,
                (string) $row->cedulanit,
                (string) $row->codver,
                (string) $row->apellido1,
                (string) $row->apellido2,
                (string) $row->nombre1,
                (string) $row->nombre2,
                (string) $row->razonsocial,
                (string) $row->direccion,
                (string) $row->depto,
                (string) $row->mnpio,
            );
        }

        return $people;
    }

    /**
     * @param  list<string>  $bindings  those of $condition
     */
    private function balance(string $condition, array $bindings, string $account, string $thirdParty): float
    {
        $foreign = $this->foreignCostCenters();

        return (float) ($this->db->selectOne(
            "SELECT COALESCE(SUM(det.valdebito) - SUM(det.valcredito), 0) AS saldo
            FROM comprobante_det det
            INNER JOIN comprobante_cab cab ON cab.tipo_comp = det.tipo_comp AND det.numerotipo = cab.numerotipo
            WHERE {$condition}
            AND cab.estado = 1
            AND det.tercero = ?
            AND det.cuenta LIKE ?
            AND (det.valdebito > 0 OR det.valcredito > 0)".($foreign === [] ? '' : ' AND det.centrocosto NOT IN ('.implode(', ', $foreign).')'),
            [...$bindings, $thirdParty, $account.'%'],
        )->saldo ?? 0);
    }

    /**
     * The cost centers of other entities, left out of the prior balance only.
     * They are compared as numbers, as the legacy report did.
     *
     * @return list<int>
     */
    private function foreignCostCenters(): array
    {
        return $this->foreignCostCenters ??= array_map(intval(...), $this->db->table('centrocosto')->where('entidad', 'N')->pluck('id_cc')->all());
    }
}
