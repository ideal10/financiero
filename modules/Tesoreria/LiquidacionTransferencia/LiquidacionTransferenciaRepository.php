<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;

/**
 * Reads the transfer settlements (`tesorecaudotransferencialiquidar`, movement
 * 101) as LiquidacionesModel::selectDatos() and selectDato() did for
 * Liquidación Recaudo Transferencia (buscar and ver).
 *
 * Kept on purpose, each with a test:
 * - the free text is matched against the START of the concept and of the
 *   number (`LIKE 'text%'`); the number and the document are matched as the
 *   numbers the legacy page interpolated (CAST … AS DOUBLE), so a document
 *   also finds "900123-7"; and the date range is not applied when the text,
 *   the number or the document is set (see LiquidacionTransferenciaFilters);
 * - the contributor is named by prefix (`cedulanit LIKE 'document%'`, the
 *   first match, so a blank document names the first third party), except in
 *   the listing, which leaves a blank one unnamed;
 * - Ver reads the lines with an INNER JOIN on the incomes (a line whose income
 *   no longer exists is not shown) and LEFT JOINs on the section and the
 *   source, so a section or source that appears twice repeats the line;
 * - a settlement is "collected" by the first active collection whose `idcomp`
 *   is its number, whatever its state says.
 */
final class LiquidacionTransferenciaRepository
{
    public const string MOVEMENT = '101';

    private const string THIRD_PARTY_NAME = "CASE WHEN t.razonsocial IS NULL OR t.razonsocial = '' THEN CONCAT(t.nombre1, ' ', t.nombre2, ' ', t.apellido1, ' ', t.apellido2) ELSE t.razonsocial END";

    /** The first active collection of the settlement `tr`, null when there is none. */
    private const string COLLECTION = "(SELECT c.id_recaudo FROM tesorecaudotransferencia c WHERE c.idcomp = tr.id_recaudo AND c.estado = 'S' AND c.tipo_mov = '101' ORDER BY c.id_recaudo LIMIT 1)";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * One page of settlements, newest first.
     *
     * @return array{rows: list<LiquidacionTransferenciaListed>, total: int}
     */
    public function search(LiquidacionTransferenciaSearch $search): array
    {
        $total = (int) $this->filtered($search->filters)->count();
        $query = $this->filtered($search->filters)
            ->selectRaw(
                "tr.id_recaudo, DATE_FORMAT(tr.fecha, '%d/%m/%Y') AS fecha, tr.concepto, CAST(tr.valortotal AS CHAR) AS valor, tr.tercero, tr.estado, tr.medio_pago,
                 ".self::COLLECTION." AS recaudo,
                 (SELECT ".self::THIRD_PARTY_NAME." FROM terceros t WHERE t.cedulanit LIKE CONCAT(tr.tercero, '%') ORDER BY t.cedulanit, t.id_tercero LIMIT 1) AS nombre"
            )
            ->orderByDesc('tr.id_recaudo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(function (object $row): LiquidacionTransferenciaListed {
                $row = (array) $row;
                $row['nombre'] = (string) $row['tercero'] === '' ? '' : self::collapse((string) $row['nombre']);

                return LiquidacionTransferenciaListed::fromRow($row);
            }, $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * The settlement as Ver and the PDF show it, null when there is none.
     */
    public function find(int $number): ?LiquidacionTransferencia
    {
        $header = $this->db->table('tesorecaudotransferencialiquidar as tr')
            ->where('tr.id_recaudo', $number)->where('tr.tipo_mov', self::MOVEMENT)
            ->selectRaw('tr.id_recaudo, tr.fecha, tr.vigencia, tr.concepto, tr.tercero, CAST(tr.valortotal AS CHAR) AS total, tr.medio_pago, tr.estado, '.self::COLLECTION.' AS recaudo')
            ->first();
        if ($header === null) {
            return null;
        }

        return LiquidacionTransferencia::fromRow($header, $this->thirdPartyName((string) $header->tercero), $this->lines($number));
    }

    /**
     * The closest settlements before and after.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $headers = fn (): Builder => $this->db->table('tesorecaudotransferencialiquidar')->where('tipo_mov', self::MOVEMENT);
        $previous = $headers()->where('id_recaudo', '<', $number)->max('id_recaudo');
        $next = $headers()->where('id_recaudo', '>', $number)->min('id_recaudo');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * The number of the newest settlement, null when there are none.
     */
    public function latest(): ?int
    {
        $latest = $this->db->table('tesorecaudotransferencialiquidar')->where('tipo_mov', self::MOVEMENT)->max('id_recaudo');

        return $latest === null ? null : (int) $latest;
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
     * @return list<LiquidacionTransferenciaLine>
     */
    private function lines(int $settlement): array
    {
        return array_map(
            fn (object $row): LiquidacionTransferenciaLine => LiquidacionTransferenciaLine::fromRow($row),
            $this->db->table('tesorecaudotransferencialiquidar_det as det')
                ->leftJoin($this->db->raw(CatalogoDependencias::UNA_POR_CODIGO.' as cc'), 'det.cc', '=', 'cc.id_seccion_presupuestal')
                ->leftJoin('ccpet_fuentes_cuipo as f', 'f.codigo_fuente', '=', 'det.fuente')
                ->join('tesoingresos as i', 'det.ingreso', '=', 'i.codigo')
                ->where('det.id_recaudo', $settlement)->orderBy('det.id_det')
                ->selectRaw("det.ingreso, COALESCE(i.nombre, '') AS nombre_ingreso, det.cc, COALESCE(cc.nombre, '') AS nombre_centro, det.fuente, COALESCE(f.nombre, '') AS nombre_fuente, CAST(det.valor AS CHAR) AS valor")
                ->get()->all(),
        );
    }

    private function filtered(LiquidacionTransferenciaFilters $filters): Builder
    {
        $query = $this->db->table('tesorecaudotransferencialiquidar as tr')
            ->where('tr.tipo_mov', self::MOVEMENT)
            ->where(fn (Builder $match): Builder => $match->where('tr.concepto', 'like', $filters->text.'%')->orWhere('tr.id_recaudo', 'like', $filters->text.'%'));
        if ($filters->isDateRangeApplied()) {
            $query->whereBetween('tr.fecha', [$filters->dateFrom === '' ? '0000-00-00' : $filters->dateFrom, $filters->dateTo === '' ? '0000-00-00' : $filters->dateTo]);
        }
        if ($filters->number !== '') {
            $query->whereRaw('tr.id_recaudo = CAST(? AS DOUBLE)', [$filters->number]);
        }
        if ($filters->document !== '') {
            $query->whereRaw('tr.tercero = CAST(? AS DOUBLE)', [$filters->document]);
        }

        return $query;
    }

    private static function collapse(string $name): string
    {
        return (string) preg_replace('/\s+/', ' ', trim($name));
    }
}
