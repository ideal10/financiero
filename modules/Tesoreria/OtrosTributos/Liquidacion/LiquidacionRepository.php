<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\ReciboCaja\CuentaRecaudo;

/**
 * Lee las liquidaciones de otros tributos (`tesorecaudos`) para Buscar, Ver,
 * los PDF y el Excel.
 *
 * Se conserva de la página vieja que una línea cuyo ingreso ya no existe no
 * se muestra. Cambia a propósito que una liquidación cuyo tercero ya no existe
 * sí sale, sin nombre: antes no se encontraba.
 */
final readonly class LiquidacionRepository
{
    /** El último recibo de caja activo de cada liquidación. */
    private const string RECEIPTS = "(SELECT c.id_recaudo AS liquidacion, MAX(c.id_recibos) AS recibo FROM tesoreciboscaja c WHERE c.estado = 'S' AND c.tipo = '".LiquidacionRecorder::RECEIPT_TYPE."' GROUP BY c.id_recaudo) AS rec";

    /** El número de la factura electrónica (ver LiquidacionRecorder::registerInvoice()). */
    private const string INVOICE = "COALESCE((SELECT f.factura_electronica FROM tesorecaudo_factura_elec f WHERE f.id_tesorecaudo = tr.id_recaudo ORDER BY f.id DESC LIMIT 1), '')";

    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página de las encontradas, de la más nueva a la más vieja, con
     * cuántas son y cuánto suman las vigentes (activas y pagadas).
     *
     * @return array{rows: list<array{number: int, date: string, concept: string, third_party: string, third_party_name: string, value: float, status: string, status_label: string, collection: int|null, invoice: string}>, total: int, amount: float}
     */
    public function search(LiquidacionSearch $search): array
    {
        $totals = $this->filtered($search)->selectRaw("COUNT(*) AS total, SUM(IF(tr.estado IN ('S', 'P'), tr.valortotal, 0)) AS amount")->first();
        $query = $this->filtered($search)
            ->select('tr.id_recaudo', 'tr.fecha', 'tr.concepto', 'tr.tercero', 'tr.valortotal', 'tr.estado', 'rec.recibo')
            ->selectRaw(self::thirdPartyName().' AS nombre, '.self::INVOICE.' AS factura')
            ->orderByDesc('tr.id_recaudo');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return [
            'rows' => array_map(static function (object $row): array {
                $receipt = $row->recibo === null ? null : (int) $row->recibo;

                return [
                    'number' => (int) $row->id_recaudo,
                    'date' => (string) $row->fecha,
                    'concept' => (string) $row->concepto,
                    'third_party' => (string) $row->tercero,
                    'third_party_name' => (string) $row->nombre,
                    'value' => (float) $row->valortotal,
                    'status' => (string) $row->estado,
                    'status_label' => Liquidacion::statusLabel((string) $row->estado, $receipt),
                    'collection' => $receipt,
                    'invoice' => (string) $row->factura,
                ];
            }, $query->get()->all()),
            'total' => (int) ($totals->total ?? 0),
            'amount' => (float) ($totals->amount ?? 0),
        ];
    }

    public function find(int $number): ?Liquidacion
    {
        $row = $this->settlements()
            ->where('tr.id_recaudo', $number)
            ->select('tr.id_recaudo', 'tr.fecha', 'tr.vigencia', 'tr.concepto', 'tr.tercero', 'tr.estado', 'tr.fecha_reversion', 'tr.concepto_reversion', 'rec.recibo')
            ->selectRaw('CAST(tr.valortotal AS CHAR) AS total, '.self::thirdPartyName().' AS nombre, '.self::INVOICE.' AS factura')
            ->first();

        return $row === null ? null : Liquidacion::fromRow($row, $this->lines($number), $this->accountingEntries($number));
    }

    /**
     * Cuántas hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda. Una activa con recibo de caja cuenta como pagada.
     *
     * @return array<string, array{count: int, amount: float}> por estado, con todos los de LiquidacionSearch::STATUSES
     */
    public function statusTotals(LiquidacionSearch $search): array
    {
        $totals = array_fill_keys(array_keys(LiquidacionSearch::STATUSES), ['count' => 0, 'amount' => 0.0]);
        $rows = $this->matching($search)
            ->selectRaw("IF(tr.estado = 'S' AND rec.recibo IS NOT NULL, 'P', tr.estado) AS shown, COUNT(*) AS total, SUM(tr.valortotal) AS amount")
            ->groupBy('shown')->get();
        foreach ($rows as $row) {
            $totals[(string) $row->shown] = ['count' => (int) $row->total, 'amount' => (float) $row->amount];
        }

        return $totals;
    }

    /**
     * Las liquidaciones anterior y siguiente, para las flechas de Ver.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesorecaudos')->where('id_recaudo', '<', $number)->max('id_recaudo');
        $next = $this->db->table('tesorecaudos')->where('id_recaudo', '>', $number)->min('id_recaudo');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * El número de la última liquidación, 0 si no hay ninguna.
     */
    public function latest(): int
    {
        return (int) $this->db->table('tesorecaudos')->max('id_recaudo');
    }

    /**
     * Cuándo y dónde se recaudó, para mostrarlo en la liquidación.
     *
     * @return array{number: int, date: string, account: string, account_name: string}|null
     */
    public function receipt(?int $number): ?array
    {
        $row = $number === null ? null : $this->db->table('tesoreciboscaja')->where('id_recibos', $number)->first(['fecha', 'recaudado', 'cuentacaja', 'cuentabanco']);
        if ($row === null) {
            return null;
        }
        $accounts = $this->db->table(CuentaRecaudo::TABLE)->where('id_recibo', $number)->orderBy('orden')->pluck('cuenta')->all();
        $account = (string) ($row->recaudado === 'caja' ? $row->cuentacaja : $row->cuentabanco);

        return [
            'number' => (int) $number,
            'date' => (string) $row->fecha,
            'account' => $accounts === [] ? $account : implode(', ', $accounts),
            'account_name' => $accounts !== [] ? 'Varias cuentas bancarias' : (string) $this->db->table('cuentasnicsp')->where('cuenta', $account)->value('nombre'),
        ];
    }

    /**
     * Quién la guardó, para el pie del PDF: de la auditoría general o, en las
     * viejas, de la de tesorería. Vacío si no se sabe.
     */
    public function createdBy(int $number): string
    {
        $name = $this->db->table('auditoria as a')->join('usuarios as u', 'u.id_usu', '=', 'a.usuario_id')
            ->where('a.nombre_funcion', LiquidacionRecorder::AUDIT_FUNCTION)->where('a.accion', 'crear')->where('a.consecutivo', (string) $number)
            ->orderBy('a.id')->value('u.nom_usu')
            ?? $this->db->table('teso_auditoria as a')->join('teso_funciones as f', 'f.id', '=', 'a.teso_funciones_id')
                ->where('f.nombre', 'Otros Recaudos')->where('a.accion', 'Crear')->where('a.consecutivo', (string) $number)
                ->orderBy('a.id')->value('a.usuario');

        return trim((string) $name);
    }

    /**
     * El prefijo del código de barras de la liquidación (`codigosbarras`, tipo
     * 04): el identificador GS1 y el código asignado a la entidad.
     *
     * @return array{identifier: string, code: string}|null
     */
    public function barcodePrefix(): ?array
    {
        $row = $this->db->table('codigosbarras')->where('estado', 'S')->where('tipo', '04')->first(['codini', 'codigo']);

        return $row === null ? null : ['identifier' => (string) $row->codini, 'code' => (string) $row->codigo];
    }

    /**
     * Los datos del tercero que imprime la factura. La ciudad es la del
     * tercero o, si no la tiene, la de la entidad.
     */
    public function customer(string $document): FacturaCliente
    {
        $row = $this->db->table('terceros')->where('cedulanit', $document)->first(['codver', 'direccion', 'telefono', 'celular', 'email', 'depto', 'mnpio']);
        $entity = $this->db->table('configbasica')->first(['depto', 'mnpio']);
        $text = static fn (string $column): string => trim((string) ($row->{$column} ?? ''));

        return new FacturaCliente(
            $document.($text('codver') === '' ? '' : '-'.$text('codver')),
            $text('direccion'),
            implode(' - ', array_filter([$text('telefono'), $text('celular')], static fn (string $phone): bool => $phone !== '')),
            $this->city($text('depto'), $text('mnpio')) ?: $this->city((string) ($entity->depto ?? ''), (string) ($entity->mnpio ?? '')),
            $text('email'),
        );
    }

    private function city(string $department, string $municipality): string
    {
        return $department === '' || $municipality === '' ? '' : (string) $this->db->table('danemnpio')->where('danedpto', $department)->where('danemnpio', $municipality)->value('nom_mnpio');
    }

    /**
     * @return list<LiquidacionLine>
     */
    private function lines(int $number): array
    {
        return array_map(
            LiquidacionLine::fromRow(...),
            $this->db->table('tesorecaudos_det as det')
                ->join('tesoingresos as i', 'det.ingreso', '=', 'i.codigo')
                ->where('det.id_recaudo', $number)
                ->orderBy('det.id_det')
                ->selectRaw('det.ingreso, i.nombre AS nombre_ingreso, CAST(det.valor AS CHAR) AS valor')
                ->get()->all(),
        );
    }

    /**
     * Las líneas del comprobante, en el orden en que se guardaron.
     *
     * @return list<array{account: string, name: string, detail: string, debit: float, credit: float}>
     */
    private function accountingEntries(int $number): array
    {
        return array_map(static fn (object $row): array => [
            'account' => (string) $row->cuenta,
            'name' => (string) $row->nombre !== '' ? (string) $row->nombre : 'Cuenta no creada',
            'detail' => (string) $row->detalle,
            'debit' => (float) $row->valdebito,
            'credit' => (float) $row->valcredito,
        ], $this->db->table('comprobante_det as c')
            ->select('c.cuenta', 'c.detalle', 'c.valdebito', 'c.valcredito')
            ->selectSub(fn (Builder $name): Builder => $name->from('cuentasnicsp as n')->select('n.nombre')->whereColumn('n.cuenta', 'c.cuenta')->limit(1), 'nombre')
            ->where('c.tipo_comp', LiquidacionRecorder::VOUCHER_TYPE)
            ->where('c.numerotipo', $number)
            ->orderBy('c.id_det')
            ->get()->all());
    }

    private function filtered(LiquidacionSearch $search): Builder
    {
        $query = $this->matching($search);

        // Una activa con recibo de caja se muestra como pagada, y así se filtra.
        return match ($search->number === null ? $search->status : '') {
            '' => $query,
            Liquidacion::ACTIVE => $query->where('tr.estado', Liquidacion::ACTIVE)->whereNull('rec.recibo'),
            Liquidacion::PAID => $query->where(fn (Builder $paid): Builder => $paid->where('tr.estado', Liquidacion::PAID)
                ->orWhere(fn (Builder $collected): Builder => $collected->where('tr.estado', Liquidacion::ACTIVE)->whereNotNull('rec.recibo'))),
            default => $query->where('tr.estado', $search->status),
        };
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado.
     */
    private function matching(LiquidacionSearch $search): Builder
    {
        $query = $this->settlements();
        if ($search->number !== null) {
            return $query->where('tr.id_recaudo', $search->number);
        }
        if ($search->receipt !== null) {
            $query->where('rec.recibo', $search->receipt);
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(tr.valortotal, 2) = ROUND(?, 2)', [$search->value]);
        }
        if ($search->text !== '') {
            $text = addcslashes($search->text, '%_\\');
            // Unidos una vez y no buscados por fila: `terceros` y las facturas no tienen índice por esas columnas.
            $people = $this->db->table('terceros as t')->selectRaw('DISTINCT t.cedulanit AS documento')->whereRaw(TerceroRecord::nameSql('t').' LIKE ?', ["%{$text}%"]);
            $invoices = $this->db->table('tesorecaudo_factura_elec as f')->selectRaw('DISTINCT f.id_tesorecaudo AS liquidacion')->where('f.factura_electronica', 'like', "{$text}%");
            $query->leftJoinSub($people, 'persona', 'persona.documento', '=', 'tr.tercero')
                ->leftJoinSub($invoices, 'facturada', 'facturada.liquidacion', '=', 'tr.id_recaudo')
                ->where(fn (Builder $match): Builder => $match
                    ->where('tr.concepto', 'like', "%{$text}%")
                    ->orWhere('tr.id_recaudo', 'like', "{$text}%")
                    ->orWhere('tr.tercero', 'like', "{$text}%")
                    ->orWhereNotNull('persona.documento')
                    ->orWhereNotNull('facturada.liquidacion'));
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', fn (Builder $dates): Builder => $dates->where('tr.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', fn (Builder $dates): Builder => $dates->where('tr.fecha', '<=', $search->dateTo));
        }

        return $query;
    }

    private function settlements(): Builder
    {
        return $this->db->table('tesorecaudos as tr')->leftJoin($this->db->raw(self::RECEIPTS), 'rec.liquidacion', '=', 'tr.id_recaudo');
    }

    /** TerceroRecord::name() of the settlement's (`tr`) third party, one even when its document is repeated. */
    private static function thirdPartyName(): string
    {
        return '(SELECT '.TerceroRecord::nameSql('t').' FROM terceros t WHERE t.cedulanit = tr.tercero ORDER BY t.id_tercero LIMIT 1)';
    }
}
