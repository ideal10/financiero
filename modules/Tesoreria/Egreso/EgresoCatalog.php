<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;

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

    /** buscatercero(): the non-empty name parts joined with spaces. */
    public const string THIRD_PARTY_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The orders the picker offered: active (movement 201) without an active
     * disbursement, of any year but 2017, newest first; filtered by number,
     * beneficiary (document or name) or concept.
     *
     * @return list<array{number: string, fiscal_year: string, third_party: string, name: string, concept: string, value: float}>
     */
    public function availableOrders(string $search = ''): array
    {
        $query = $this->db->table('tesoordenpago as o')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'o.tercero')
            ->where('o.estado', 'S')
            ->where('o.tipo_mov', '201')
            ->where('o.vigencia', '!=', '2017')
            ->whereNotExists(fn (Builder $q) => $q->from('tesoegresos as e')->whereColumn('e.id_orden', 'o.id_orden')->where('e.estado', 'S'))
            ->selectRaw('o.id_orden, o.vigencia, o.tercero, o.conceptorden, o.valorpagar, '.self::THIRD_PARTY_NAME.' AS nombre')
            ->orderByDesc('o.id_orden')
            ->limit(self::SEARCH_LIMIT);
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(fn (Builder $q) => $q->where('o.id_orden', 'like', $like)
                ->orWhere('o.conceptorden', 'like', $like)
                ->orWhere('o.tercero', 'like', $like)
                ->orWhereRaw(self::THIRD_PARTY_NAME.' LIKE ?', [$like]));
        }

        return array_map(fn (object $row): array => [
            'number' => self::number($row->id_orden),
            'fiscal_year' => (string) $row->vigencia,
            'third_party' => (string) $row->tercero,
            'name' => (string) $row->nombre,
            'concept' => (string) $row->conceptorden,
            'value' => (float) $row->valorpagar,
        ], $this->db->select($query->toSql(), $query->getBindings()));
    }

    public function hasActiveDisbursement(string $order): bool
    {
        return $this->db->table('tesoegresos')->where('id_orden', $order)->where('estado', 'S')->exists();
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
            ->selectRaw('o.*, '.self::THIRD_PARTY_NAME.' AS nombre')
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
     * @return list<array{account: string, name: string, bank: string, number: string, type: string, balance: float}>
     */
    public function bankAccounts(string $paymentType, array $sources = []): array
    {
        $query = $this->bankAccountQuery();
        if ($paymentType === FormaPago::CHEQUE) {
            $query->where('b.tipo', 'Corriente');
        } elseif ($sources !== [] && $this->db->table('teso_banco_fuente')->whereIn('fuente', $sources)->exists()) {
            $query->whereIn('b.cuenta', fn (Builder $q) => $q->from('teso_banco_fuente')->select('banco')->whereIn('fuente', $sources));
        }
        $rows = $query->orderBy('b.cuenta')->orderBy('t.cedulanit')->get()->all();
        $balances = $this->balances(array_map(fn (object $row): string => (string) $row->cuenta, $rows));

        return array_map(fn (object $row): array => [
            'account' => (string) $row->cuenta,
            'name' => (string) $row->nombre,
            'bank' => (string) $row->razonsocial,
            'number' => (string) $row->ncuentaban,
            'type' => (string) $row->tipo,
            'balance' => $balances[(string) $row->cuenta] ?? 0.0,
        ], $rows);
    }

    /**
     * An active bank account by its number; a cheque only from a current account.
     *
     * @return array{account: string, name: string, number: string}|null
     */
    public function bankAccount(string $number, string $paymentType): ?array
    {
        $query = $this->bankAccountQuery()->where('b.ncuentaban', $number)->orderBy('b.cuenta');
        if ($paymentType === FormaPago::CHEQUE) {
            $query->where('b.tipo', 'Corriente');
        }
        $row = $query->first();

        return $row === null ? null : ['account' => (string) $row->cuenta, 'name' => (string) $row->nombre, 'number' => (string) $row->ncuentaban];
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

    public function roundsToThousands(): bool
    {
        return (string) $this->db->table('configbasica')->value('redondeo_miles') === 'S';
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
            ->select('r.porcentaje', 'r.valor', 'r.estado', 't.codigo', 't.nombre', 't.iva', 't.terceros')
            ->orderBy('t.id')->get()->all();

        return array_map(fn (object $row): RetencionOrden => new RetencionOrden(
            (string) $row->codigo,
            (string) $row->nombre,
            (float) $row->porcentaje,
            (float) $row->valor,
            (string) $row->estado,
            (string) $row->iva === '1',
            (string) $row->terceros === '1',
            array_map('floatval', $this->db->table('tesoretenciones_det')->where('codigo', $row->codigo)->orderByDesc('porcentaje')->pluck('porcentaje')->all()),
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

    private function bankAccountQuery(): Builder
    {
        return $this->db->table('tesobancosctas as b')
            ->join('terceros as t', 't.cedulanit', '=', 'b.tercero')
            ->join('cuentasnicsp as c', 'c.cuenta', '=', 'b.cuenta')
            ->where('b.estado', 'S')
            ->select('t.razonsocial', 'c.nombre', 'b.cuenta', 'b.ncuentaban', 'b.tipo', 't.cedulanit');
    }

    /**
     * The book balance of each account: active vouchers dated after
     * 2017-01-01, as the picker summed them.
     *
     * @param  list<string>  $accounts
     * @return array<string, float>
     */
    private function balances(array $accounts): array
    {
        if ($accounts === []) {
            return [];
        }

        return $this->db->table('comprobante_det as d')
            ->join('comprobante_cab as c', fn (JoinClause $join) => $join->on('c.numerotipo', '=', 'd.numerotipo')->on('c.tipo_comp', '=', 'd.tipo_comp'))
            ->whereIn('d.cuenta', array_values(array_unique($accounts)))
            ->where('c.estado', 1)
            ->where('c.fecha', '>', '2017-01-01')
            ->groupBy('d.cuenta')
            ->selectRaw('d.cuenta, SUM(d.valdebito) - SUM(d.valcredito) AS saldo')
            ->pluck('saldo', 'cuenta')
            ->map(fn (mixed $balance): float => (float) $balance)
            ->all();
    }

    /** A `double` key read back as the integer text the screens show. */
    public static function number(mixed $value): string
    {
        return is_numeric($value) ? (string) (int) $value : (string) $value;
    }
}
