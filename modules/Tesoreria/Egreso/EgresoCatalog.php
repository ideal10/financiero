<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * What the disbursement (egreso) screens read to pay a payment order: the
 * orders that can be paid, an order with its lines and withholdings, the
 * bank accounts, cheques, cash account and payment mediums, and the
 * treasury settings that shape the voucher. The queries are those of
 * teso-girarcheques-ccpet.php and its pickers (ordenpago-ventana2.php,
 * cuentasbancarias-ventana01.php, mediosPago-ventana01.php).
 */
final class EgresoCatalog
{
    public const int SEARCH_LIMIT = 200;

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Las obligaciones que se pueden pagar: activas (movimiento 201), con saldo
     * por pagar, de cualquier vigencia menos 2017, de la más nueva a la más
     * vieja; por número, beneficiario (documento o nombre) o concepto. Con
     * $thirdParty, solo las de ese documento exacto.
     *
     * @return list<array{number: string, fiscal_year: string, date: string, third_party: string, name: string, concept: string, value: float, balance: float}>
     */
    public function availableOrders(string $search = '', string $thirdParty = ''): array
    {
        $query = $this->db->table('tesoordenpago as o')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'o.tercero')
            ->where('o.estado', 'S')
            ->where('o.tipo_mov', '201')
            ->where('o.vigencia', '!=', '2017')
            ->whereRaw(PagosSql::saldo('o').' > 0')
            ->selectRaw('o.id_orden, o.vigencia, o.fecha, o.tercero, o.conceptorden, o.valorpagar, '.PagosSql::saldo('o').' AS saldo, '.TerceroRecord::nameSql('t').' AS nombre')
            ->orderByDesc('o.id_orden')
            ->limit(self::SEARCH_LIMIT);
        if ($thirdParty !== '') {
            $query->where('o.tercero', $thirdParty);
        }
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('o.id_orden', 'like', $like)
                ->orWhere('o.conceptorden', 'like', $like)
                ->orWhere('o.tercero', 'like', $like)
                ->orWhereRaw(TerceroRecord::nameSql('t').' LIKE ?', [$like]));
        }

        return array_map(fn (object $row): array => [
            'number' => self::number($row->id_orden),
            'fiscal_year' => (string) $row->vigencia,
            'date' => (string) $row->fecha,
            'third_party' => (string) $row->tercero,
            'name' => (string) $row->nombre,
            'concept' => (string) $row->conceptorden,
            'value' => (float) $row->valorpagar,
            'balance' => (float) $row->saldo,
        ], $this->db->select($query->toSql(), $query->getBindings()));
    }

    /**
     * Lo que ya pagaron los egresos vigentes de una obligación. Uno sin detalle
     * (anterior a los pagos parciales o multicuenta) la pagó completa.
     */
    public function payments(string $order): PagosAnteriores
    {
        $active = fn (): Builder => $this->db->table('tesoegresos as e')->where('e.id_orden', $order)->where('e.tipo_mov', '201')->whereNotIn('e.estado', ['N', 'R']);
        $payments = array_map(static fn (object $row): array => [
            'number' => (int) $row->id_egreso,
            'date' => (string) $row->fecha,
            'gross' => round((float) $row->valortotal, 2),
            'withheld' => round((float) $row->retenciones, 2),
            'net' => round((float) $row->valorpago, 2),
        ], $active()->orderBy('e.id_egreso')->get(['e.id_egreso', 'e.fecha', 'e.valortotal', 'e.retenciones', 'e.valorpago'])->all());
        if ($payments === []) {
            return new PagosAnteriores();
        }

        $gross = [];
        foreach ($active()->join('tesoordenpago_det as d', 'd.id_orden', '=', 'e.id_orden')->where('d.tipo_mov', '201')
            ->groupBy('d.id_det')->selectRaw('d.id_det, SUM('.PagosSql::rubro('e', 'd').') AS pagado')->get() as $row) {
            $gross[(int) $row->id_det] = round((float) $row->pagado, 2);
        }
        $withheld = [];
        foreach ($active()->join('tesoegresos_retenciones as r', 'r.id_egreso', '=', 'e.id_egreso')
            ->groupBy('r.id_orden_det', 'r.id_retencion')->selectRaw('r.id_orden_det, r.id_retencion, SUM(r.valor) AS retenido')->get() as $row) {
            $withheld[(int) $row->id_orden_det][(string) $row->id_retencion] = round((float) $row->retenido, 2);
        }

        return new PagosAnteriores($payments, $gross, $withheld);
    }

    /**
     * An active order (movement 201) with its active lines and every
     * withholding row; null when there is none. With $payableOnly false,
     * an order in any state (to compare stored vouchers).
     */
    public function order(string $number, bool $payableOnly = true): ?OrdenPorPagar
    {
        $row = $this->db->table('tesoordenpago as o')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'o.tercero')
            ->where('o.id_orden', $number)
            ->when($payableOnly, fn (Builder $q) => $q->where('o.estado', 'S'))
            ->where('o.tipo_mov', '201')
            ->selectRaw('o.*, '.TerceroRecord::nameSql('t').' AS nombre')
            ->first();
        if ($row === null) {
            return null;
        }

        return new OrdenPorPagar(
            self::number($row->id_orden),
            (string) $row->vigencia,
            (string) $row->fecha,
            (string) $row->id_rp,
            (string) $row->tercero,
            (string) $row->nombre,
            $this->thirdPartyAccount((string) $row->tercero, (string) $row->vigencia, (string) $row->id_rp),
            (string) $row->conceptorden,
            (float) $row->valorpagar,
            (float) $row->valorretenciones,
            (float) $row->base,
            (float) $row->iva,
            $row->medio_pago === null || (string) $row->medio_pago === '' ? '-1' : (string) $row->medio_pago,
            $this->orderLines(self::number($row->id_orden)),
            $this->withholdings(self::number($row->id_orden)),
        );
    }

    /**
     * The active bank accounts a cheque (current accounts only) or a
     * transfer may be drawn on, with their book balance. For a transfer,
     * when any of the order's sources is tied to banks (`teso_banco_fuente`),
     * only those banks.
     *
     * @param  list<string>  $sources
     * @return list<array{holder: string, holder_name: string, account: string, account_name: string, number: string, type: string, balance: float}>
     */
    public function bankAccounts(string $paymentType, array $sources = []): array
    {
        $rows = $this->bankAccountQuery($paymentType, $sources)->orderBy('b.cuenta')->orderBy('t.cedulanit')->get()->all();
        $balances = (new SaldoContable($this->db))->of(array_map(fn (object $row): string => (string) $row->cuenta, $rows));

        return array_map(fn (object $row): array => [
            'holder' => (string) $row->cedulanit,
            'holder_name' => (string) $row->razonsocial,
            'account' => (string) $row->cuenta,
            'account_name' => (string) $row->nombre,
            'number' => (string) $row->ncuentaban,
            'type' => (string) $row->tipo,
            'balance' => $balances[(string) $row->cuenta] ?? 0.0,
        ], $rows);
    }

    /**
     * Una de las cuentas de bankAccounts(), por su número.
     *
     * @param  list<string>  $sources
     * @return array{account: string, name: string, number: string}|null
     */
    public function bankAccount(string $number, string $paymentType, array $sources = []): ?array
    {
        $row = $this->bankAccountQuery($paymentType, $sources)->where('b.ncuentaban', $number)->orderBy('b.cuenta')->first();

        return $row === null ? null : ['account' => (string) $row->cuenta, 'name' => (string) $row->nombre, 'number' => (string) $row->ncuentaban];
    }

    /** La obligación que pagó un egreso, o null si no existe. */
    public function orderOf(int $number): ?string
    {
        $order = $this->db->table('tesoegresos')->where('id_egreso', $number)->where('tipo_mov', '201')->value('id_orden');

        return $order === null ? null : self::number($order);
    }

    /**
     * Los egresos vigentes que ya usan ese cheque o transferencia de la cuenta.
     *
     * @return list<array{number: int, third_party: string}>
     */
    public function paymentsWithDocument(FormaPago $payment): array
    {
        if ($payment->bankAccount === '' || $payment->document === '') {
            return [];
        }

        return array_map(static fn (object $row): array => ['number' => (int) $row->id_egreso, 'third_party' => (string) $row->tercero], $this->db->table('tesoegresos')
            ->where('tipo_mov', '201')->whereNotIn('estado', ['N', 'R'])->where('pago', $payment->storedType())
            ->where('cuentabanco', $payment->bankAccount)->where('cheque', $payment->document)
            ->orderBy('id_egreso')->get(['id_egreso', 'tercero'])->all());
    }

    /**
     * The cheque the screen proposed: the first unused one of the account,
     * in text order (so "10" comes before "9"), as it was.
     */
    public function nextCheque(string $bankAccount): string
    {
        return (string) $this->db->table('tesocheques')->where('cuentabancaria', $bankAccount)->where('estado', 'S')->orderBy('cheque')->value('cheque');
    }

    /**
     * The treasury's cash account (`tesoparametros.cuentacaja`) and its name.
     *
     * @return array{account: string, name: string}
     */
    public function cashAccount(): array
    {
        $account = (string) $this->db->table('tesoparametros')->value('cuentacaja');

        return ['account' => $account, 'name' => (string) $this->db->table('cuentasnicsp')->where('cuenta', $account)->value('nombre')];
    }

    /**
     * @return list<array{id: string, name: string, account: string}>
     */
    public function paymentMediums(): array
    {
        return array_map(fn (object $row): array => [
            'id' => (string) $row->id,
            'name' => (string) $row->nombre,
            'account' => (string) $row->cuentacontable,
        ], $this->db->table('tesomediodepago')->where('estado', 'S')->orderBy('id')->get()->all());
    }

    /**
     * @return array{id: string, name: string, account: string}|null
     */
    public function paymentMedium(string $id): ?array
    {
        foreach ($this->paymentMediums() as $medium) {
            if ($medium['id'] === $id) {
                return $medium;
            }
        }

        return null;
    }

    /**
     * `tesoparametros.conta_pago`: 1 when withholdings were accounted for on
     * the order, 2 when the disbursement books them.
     */
    public function withholdingAccounting(): string
    {
        return (string) $this->db->table('tesoparametros')->value('conta_pago');
    }

    /**
     * @return list<OrdenPorPagarLinea>
     */
    private function orderLines(string $order): array
    {
        $rows = $this->db->table('tesoordenpago_det')
            ->where('id_orden', $order)->where('estado', 'S')->where('tipo_mov', '201')
            ->orderBy('id_det')->get()->all();
        $version = $this->db->table('cuentasccpet')->max('version');

        return array_map(function (object $row) use ($order, $version): OrdenPorPagarLinea {
            $productService = (string) $row->productoservicio;

            return new OrdenPorPagarLinea(
                (string) $row->cuentap,
                (string) $this->db->table('cuentasccpet')->where('codigo', $row->cuentap)->where('version', $version)->value('nombre'),
                (string) $row->fuente,
                $this->sourceName((string) $row->fuente),
                (string) $row->codigo_vigenciag,
                (string) $row->seccion_presupuestal,
                $productService,
                (string) $this->db->table(strlen($productService) === 5 ? 'ccpetservicios' : 'ccpetbienestransportables')->where('grupo', $productService)->value('titulo'),
                (string) $row->indicador_producto,
                (string) $row->medio_pago,
                (string) $row->bpim,
                (float) $row->valor,
                (string) $this->db->table('tesoordenpago_cuenta')->where([
                    'id_orden' => $order,
                    'rubro' => (string) $row->cuentap,
                    'productoservicio' => $productService,
                    'fuente' => (string) $row->fuente,
                    'indicador_producto' => (string) $row->indicador_producto,
                    'codigo_vigenciag' => (string) $row->codigo_vigenciag,
                    'medio_pago' => (string) $row->medio_pago,
                    'seccion_presupuestal' => (string) $row->seccion_presupuestal,
                    'bpim' => (string) $row->bpim,
                ])->orderBy('id')->value('cuenta_cred'),
                $this->costCenter((string) $row->seccion_presupuestal),
                (int) $row->id_det,
            );
        }, $rows);
    }

    /**
     * The cost center of a budget section: the first match, by number or as text.
     */
    public function costCenter(string $section): string
    {
        return (string) $this->db->table('centrocostos_seccionpresupuestal')
            ->where(fn (Builder $q) => $q->where('id_sp', (int) $section)->orWhere('id_sp', $section))
            ->orderBy('id')->value('id_cc');
    }

    /**
     * @return list<RetencionOrden>
     */
    private function withholdings(string $order): array
    {
        $rows = $this->db->table('tesoordenpago_retenciones as r')
            ->join('tesoretenciones as t', 't.id', '=', 'r.id_retencion')
            ->where('r.id_orden', $order)
            ->select('r.id_retencion', 'r.porcentaje', 'r.valor', 'r.estado', 't.codigo', 't.nombre', 't.terceros')
            ->orderBy('t.id')->get()->all();

        return array_map(fn (object $row): RetencionOrden => new RetencionOrden(
            (string) $row->codigo,
            (string) $row->nombre,
            (float) $row->porcentaje,
            (float) $row->valor,
            (string) $row->estado,
            (string) $row->terceros === '1',
            array_map(fn (object $line): array => [
                'account' => (string) $line->cuentapres,
                'percentage' => (float) $line->porcentaje,
                'source' => (string) $line->fuente,
                'section' => (string) $line->seccion,
                'classifier_account' => (string) $line->cuenta_clasificadora,
            ], $this->db->table('tesoretenciones_det as d')
                ->join('tesoretenciones_det_presu as p', fn (JoinClause $join) => $join->on('p.codigo', '=', 'd.codigo')->on('p.cod_presu', '=', 'd.cod_presu')->on('p.id_retencion', '=', 'd.id'))
                ->where('d.codigo', $row->codigo)->where('p.cuentapres', '!=', '')
                ->orderBy('d.id')->select('p.cuentapres', 'd.porcentaje', 'p.fuente', 'p.seccion', 'p.cuenta_clasificadora')->get()->all()),
            (string) $row->id_retencion,
        ), $rows);
    }

    private function sourceName(string $source): string
    {
        $name = (string) $this->db->table('ccpet_fuentes')->where('id_fuente', $source)->value('fuente_financiacion');

        return $name !== '' ? $name : (string) $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $source)->value('nombre');
    }

    /**
     * The beneficiary's bank account as the screen showed it: from
     * `terceros_cuentasban`, or else the account the RP named (`ccpetrp_banco`)
     * as "BANK CTA DE TYPE NUMBER".
     */
    private function thirdPartyAccount(string $thirdParty, string $fiscalYear, string $rp): string
    {
        $account = (string) $this->db->table('terceros_cuentasban')->where('cedulanit', $thirdParty)->orderByDesc('cuentaban')->value('cuentaban');
        if ($account !== '') {
            return $account;
        }
        $number = (string) $this->db->table('ccpetrp_banco')->where('vigencia', $fiscalYear)->where('consvigencia', $rp)->value('banco');
        if ($number === '') {
            return '';
        }
        $row = $this->db->table('teso_cuentas_terceros')->where('numero_cuenta', $number)->first(['tipo_cuenta', 'codigo_banco']);
        $bank = $row === null ? '' : (string) $this->db->table('hum_bancosfun')->where('codigo', $row->codigo_banco)->value('nombre');

        return trim($bank.' CTA DE '.($row->tipo_cuenta ?? '').' '.$number);
    }

    /**
     * @param  list<string>  $sources
     */
    private function bankAccountQuery(string $paymentType, array $sources): Builder
    {
        $query = $this->db->table('tesobancosctas as b')
            ->join('terceros as t', 't.cedulanit', '=', 'b.tercero')
            ->join('cuentasnicsp as c', 'c.cuenta', '=', 'b.cuenta')
            ->where('b.estado', 'S')
            ->select('t.razonsocial', 'c.nombre', 'b.cuenta', 'b.ncuentaban', 'b.tipo', 't.cedulanit');
        if ($paymentType === FormaPago::CHEQUE) {
            return $query->where('b.tipo', 'Corriente');
        }
        if ($sources !== [] && $this->db->table('teso_banco_fuente')->whereIn('fuente', $sources)->exists()) {
            $query->whereIn('b.cuenta', fn (Builder $q) => $q->from('teso_banco_fuente')->select('banco')->whereIn('fuente', $sources));
        }

        return $query;
    }

    /** A `double` key read back as the integer text the screens show. */
    public static function number(mixed $value): string
    {
        return is_numeric($value) ? (string) (int) $value : (string) $value;
    }
}
