<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;

/**
 * Reads the transfer collections (`tesorecaudotransferencia`, movement 101)
 * and the settlements they collect as RecaudosModel did for
 * teso-recaudotransferencia.php (crear, buscar and ver).
 *
 * Kept on purpose, each with a test:
 * - the search joins the settlement on its number alone, without its movement,
 *   so a collection whose settlement was reversed (it has a 101 and a 301 row)
 *   is listed once for each, and the total counts them as the legacy one did;
 * - the free text is matched against the concept and the number with LIKE
 *   %text%; the collection's number, the settlement's number and the
 *   contributor's document are matched as the numbers the legacy page
 *   interpolated (CAST … AS DOUBLE), so a document also finds "900123-7";
 * - the contributor is named by prefix (`cedulanit LIKE 'document%'`, the
 *   first match, so a blank document names the first third party), except in
 *   the listing, which leaves a blank one unnamed; Ver reads the lines of the
 *   settlement with an INNER JOIN on the incomes, while the picker of pending
 *   settlements (Crear) uses a LEFT JOIN;
 * - the budget tab is the collection's budget rows (one per id) named from
 *   the first `cuentasingresosccpetseleccionadas` row of the account, and the
 *   voucher is summed per account over every line of voucher 14 of that
 *   number, annulled or not, with the detail of the line whose detail sorts
 *   first (the legacy GROUP BY took the first row of the index
 *   tipo_comp, numerotipo, cuenta, detalle).
 */
final class RecaudoTransferenciaRepository
{
    public const string MOVEMENT = '101';

    public const int VOUCHER_TYPE = 14;

    private const string THIRD_PARTY_NAME = "CASE WHEN t.razonsocial IS NULL OR t.razonsocial = '' THEN CONCAT(t.nombre1, ' ', t.nombre2, ' ', t.apellido1, ' ', t.apellido2) ELSE t.razonsocial END";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * One page of collections, newest first.
     *
     * @return array{rows: list<RecaudoTransferenciaListed>, total: int}
     */
    public function search(RecaudoTransferenciaSearch $search): array
    {
        $total = (int) $this->filtered($search->filters)->count();
        $query = $this->filtered($search->filters)
            ->selectRaw(
                "tr.id_recaudo AS id_recibos, tr.idcomp AS id_recaudo, DATE_FORMAT(tr.fecha, '%d/%m/%Y') AS fecha, tsr.concepto,
                 CAST(tsr.valortotal AS CHAR) AS valor, tsr.tercero, tsr.medio_pago, tr.estado,
                 (SELECT ".self::THIRD_PARTY_NAME." FROM terceros t WHERE t.cedulanit LIKE CONCAT(tsr.tercero, '%') ORDER BY t.cedulanit, t.id_tercero LIMIT 1) AS nombre"
            )
            ->orderByDesc('tr.id_recaudo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(function (object $row): RecaudoTransferenciaListed {
                $row = (array) $row;
                $row['nombre'] = (string) $row['tercero'] === '' ? '' : self::collapse((string) $row['nombre']);

                return RecaudoTransferenciaListed::fromRow($row);
            }, $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * The collection as Ver and the PDF show it, null when there is none.
     */
    public function find(int $number): ?RecaudoTransferencia
    {
        $header = $this->db->table('tesorecaudotransferencia as tr')
            ->join('tesorecaudotransferencialiquidar as tsr', 'tsr.id_recaudo', '=', 'tr.idcomp')
            ->where('tr.id_recaudo', $number)->where('tr.tipo_mov', self::MOVEMENT)
            ->selectRaw('tr.id_recaudo, tr.idcomp, tr.fecha, tr.estado, tr.mediopago, tr.ncuentaban, tsr.id_recaudo AS liquidacion, tsr.fecha AS fecha_liquidacion, tsr.concepto, CAST(tsr.valortotal AS CHAR) AS total, tsr.tercero, tsr.medio_pago, tsr.estado AS estado_liquidacion')
            ->orderBy('tsr.tipo_mov')
            ->first();
        if ($header === null) {
            return null;
        }

        $settlement = Liquidacion::fromRow([
            'id_recaudo' => $header->liquidacion,
            'fecha' => $header->fecha_liquidacion,
            'tercero' => $header->tercero,
            'concepto' => $header->concepto,
            'total' => $header->total,
            'medio_pago' => $header->medio_pago,
            'estado' => $header->estado_liquidacion,
        ], $this->thirdPartyName((string) $header->tercero), $this->lines((int) $header->idcomp, matchedIncomesOnly: true));

        return new RecaudoTransferencia(
            $number,
            (string) $header->fecha,
            (string) $header->estado,
            $settlement,
            (new RecaudoTransferenciaCatalog($this->db))->collectedIn((string) $header->ncuentaban, $settlement->isCollectedInMedium()),
            (string) $header->mediopago,
            $this->budget($number),
            $this->voucher($number),
        );
    }

    /**
     * The closest collections before and after.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $headers = fn (): Builder => $this->db->table('tesorecaudotransferencia')->where('tipo_mov', self::MOVEMENT);
        $previous = $headers()->where('id_recaudo', '<', $number)->max('id_recaudo');
        $next = $headers()->where('id_recaudo', '>', $number)->min('id_recaudo');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * The number of the newest collection, null when there are none.
     */
    public function latest(): ?int
    {
        $latest = $this->db->table('tesorecaudotransferencia')->where('tipo_mov', self::MOVEMENT)->max('id_recaudo');

        return $latest === null ? null : (int) $latest;
    }

    /**
     * One page of the settlements Crear may collect: pending (S) with no
     * active collection, whose number, contributor or concept starts with the
     * text, newest first. Their lines are joined LEFT with the incomes.
     *
     * @return array{rows: list<Liquidacion>, total: int}
     */
    public function pending(string $text, int $page = 1, ?int $perPage = RecaudoTransferenciaSearch::PER_PAGE): array
    {
        $query = fn (): Builder => $this->db->table('tesorecaudotransferencialiquidar as tb1')
            ->where('tb1.estado', Liquidacion::PENDING)
            ->whereNotExists(fn (Builder $active): Builder => $active->selectRaw('1')->from('tesorecaudotransferencia as tb2')
                ->whereColumn('tb2.idcomp', 'tb1.id_recaudo')->where('tb2.estado', 'S'))
            ->where(fn (Builder $match): Builder => $match->where('tb1.id_recaudo', 'like', $text.'%')
                ->orWhere('tb1.tercero', 'like', $text.'%')->orWhere('tb1.concepto', 'like', $text.'%'));

        $rows = $query()
            ->selectRaw("tb1.id_recaudo, tb1.fecha, tb1.tercero, tb1.concepto, CAST(tb1.valortotal AS CHAR) AS total, tb1.medio_pago, tb1.estado,
                         (SELECT ".self::THIRD_PARTY_NAME." FROM terceros t WHERE t.cedulanit LIKE CONCAT(tb1.tercero, '%') ORDER BY t.cedulanit, t.id_tercero LIMIT 1) AS nombre")
            ->orderByDesc('tb1.id_recaudo');
        if ($perPage !== null) {
            $rows->offset(($page - 1) * $perPage)->limit($perPage);
        }

        return [
            'rows' => array_map(
                fn (object $row): Liquidacion => Liquidacion::fromRow($row, self::collapse((string) $row->nombre), $this->lines((int) $row->id_recaudo, matchedIncomesOnly: false)),
                $rows->get()->all(),
            ),
            'total' => (int) $query()->count(),
        ];
    }

    /**
     * The pending (101) settlement with that number and its lines (joined
     * LEFT with the incomes, as the picker gave them to Crear), null when
     * there is none.
     */
    public function settlement(int $number, bool $matchedIncomesOnly = false): ?Liquidacion
    {
        $row = $this->db->table('tesorecaudotransferencialiquidar as tb1')
            ->where('tb1.id_recaudo', $number)->where('tb1.tipo_mov', self::MOVEMENT)
            ->selectRaw('tb1.id_recaudo, tb1.fecha, tb1.tercero, tb1.concepto, CAST(tb1.valortotal AS CHAR) AS total, tb1.medio_pago, tb1.estado')
            ->first();

        return $row === null ? null : Liquidacion::fromRow($row, $this->thirdPartyName((string) $row->tercero), $this->lines($number, $matchedIncomesOnly));
    }

    /**
     * getNombreTercero(): the name of the first third party whose document
     * starts with $document, with its spaces collapsed; '' when there is none.
     */
    public function thirdPartyName(string $document): string
    {
        $name = $this->db->table('terceros as t')->where('t.cedulanit', 'like', $document.'%')->orderBy('t.cedulanit')->orderBy('t.id_tercero')
            ->selectRaw(self::THIRD_PARTY_NAME.' AS nombre')->value('nombre');

        return $name === null ? '' : self::collapse((string) $name);
    }

    /**
     * The lines of a settlement, in the order they were saved, with the
     * names of their budget section, source and income.
     *
     * @return list<LiquidacionLine>
     */
    private function lines(int $settlement, bool $matchedIncomesOnly): array
    {
        $query = $this->db->table('tesorecaudotransferencialiquidar_det as det')
            ->leftJoin($this->db->raw(CatalogoDependencias::UNA_POR_CODIGO.' as cc'), 'det.cc', '=', 'cc.id_seccion_presupuestal')
            ->leftJoin('ccpet_fuentes_cuipo as f', 'f.codigo_fuente', '=', 'det.fuente');
        $matchedIncomesOnly
            ? $query->join('tesoingresos as i', 'det.ingreso', '=', 'i.codigo')
            : $query->leftJoin('tesoingresos as i', 'det.ingreso', '=', 'i.codigo');

        return array_map(
            fn (object $row): LiquidacionLine => LiquidacionLine::fromRow($row),
            $query->where('det.id_recaudo', $settlement)->orderBy('det.id_det')
                ->selectRaw("det.ingreso, COALESCE(i.nombre, '') AS nombre_ingreso, det.cc, COALESCE(cc.nombre, '') AS nombre_centro, det.fuente, COALESCE(f.nombre, '') AS nombre_fuente, CAST(det.valor AS CHAR) AS valor")
                ->get()->all(),
        );
    }

    /**
     * @return list<array{account: string, name: string, value: string}>
     */
    private function budget(int $number): array
    {
        $rows = $this->db->table('pptoingtranppto as ptto')
            ->join('cuentasingresosccpetseleccionadas as ccpet', 'ccpet.codigo', '=', 'ptto.cuenta')
            ->where('ptto.idrecibo', $number)->orderBy('ptto.id')->orderBy('ccpet.id')
            ->selectRaw('ptto.id, ptto.cuenta, ccpet.nombre, CAST(ptto.valor AS CHAR) AS valor')
            ->get()->all();

        // GROUP BY ptto.id: one row for each budget row.
        $budget = [];
        foreach ($rows as $row) {
            $budget[(string) $row->id] ??= ['account' => (string) $row->cuenta, 'name' => (string) $row->nombre, 'value' => (string) $row->valor];
        }

        return array_values($budget);
    }

    /**
     * Voucher 14 of the collection summed per account (the detail is the one
     * that sorts first), by account.
     *
     * @return list<array{account: string, name: string, detail: string, debit: float, credit: float}>
     */
    private function voucher(int $number): array
    {
        return array_map(fn (object $row): array => [
            'account' => (string) $row->cuenta,
            'name' => (string) $row->nombre,
            'detail' => (string) $row->detalle,
            'debit' => (float) $row->valdebito,
            'credit' => (float) $row->valcredito,
        ], $this->db->select(
            'SELECT det.cuenta, cab.nombre, SUM(det.valdebito) AS valdebito, SUM(det.valcredito) AS valcredito,
                    (SELECT d2.detalle FROM comprobante_det d2 WHERE d2.tipo_comp = ? AND d2.numerotipo = ? AND d2.cuenta = det.cuenta ORDER BY d2.detalle, d2.valdebito, d2.valcredito, d2.id_det LIMIT 1) AS detalle
               FROM comprobante_det det
               JOIN cuentasnicsp cab ON cab.cuenta = det.cuenta
              WHERE det.tipo_comp = ? AND det.numerotipo = ?
              GROUP BY det.cuenta, cab.nombre
              ORDER BY det.cuenta',
            [self::VOUCHER_TYPE, $number, self::VOUCHER_TYPE, $number],
        ));
    }

    private function filtered(RecaudoTransferenciaFilters $filters): Builder
    {
        $query = $this->db->table('tesorecaudotransferencia as tr')
            ->join('tesorecaudotransferencialiquidar as tsr', 'tsr.id_recaudo', '=', 'tr.idcomp')
            ->where('tr.tipo_mov', self::MOVEMENT)
            ->where(fn (Builder $match): Builder => $match->where('tsr.concepto', 'like', '%'.$filters->text.'%')->orWhere('tr.id_recaudo', 'like', '%'.$filters->text.'%'))
            ->whereBetween('tr.fecha', [$filters->dateFrom === '' ? '0000-00-00' : $filters->dateFrom, $filters->dateTo === '' ? '0000-00-00' : $filters->dateTo]);
        if ($filters->settlement !== '') {
            $query->whereRaw('tr.idcomp = CAST(? AS DOUBLE)', [$filters->settlement]);
        }
        if ($filters->number !== '') {
            $query->whereRaw('tr.id_recaudo = CAST(? AS DOUBLE)', [$filters->number]);
        }
        if ($filters->document !== '') {
            $query->whereRaw('tsr.tercero = CAST(? AS DOUBLE)', [$filters->document]);
        }

        return $query;
    }

    private static function collapse(string $name): string
    {
        return (string) preg_replace('/\s+/', ' ', trim($name));
    }
}
