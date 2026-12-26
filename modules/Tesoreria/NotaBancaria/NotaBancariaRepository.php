<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository;

/**
 * Lee las notas bancarias (`tesonotasbancarias_cab`) con sus líneas
 * (`tesonotasbancarias_det`), su presupuesto y su comprobante.
 *
 * Hay números repetidos en la cabecera (datos de 2019 a 2022) y sus líneas no
 * dicen de cuál son: Buscar y Ver toman la última fila de cada número. Una nota
 * sin estado se trata como anulada, como la mostraba la pantalla anterior.
 */
final class NotaBancariaRepository
{
    /** El documento con que `pptofirmas` guardaba quién firma el PDF. */
    private const string SIGNATURE_DOCUMENT = '20';

    private const string STATUS = "CASE WHEN c.estado IN ('S', 'R') THEN c.estado ELSE 'N' END";

    /**
     * @param  LegacyNames  $names  sigue en mysqli, como las transacciones de los comprobantes
     */
    public function __construct(
        private readonly Connection $db,
        private readonly LegacyNames $names,
    ) {
    }

    /**
     * Una página, de la más nueva a la más vieja, y cuántas son.
     *
     * @return array{rows: list<array{number: int, date: string, concept: string, documents: string, accounts: string, charges: string, value: float, status: string, status_label: string}>, total: int}
     */
    public function search(NotaBancariaSearch $search): array
    {
        $query = $this->matching($search);
        if ($search->number === null && $search->status !== '') {
            $query->whereRaw(self::STATUS.' = ?', [$search->status]);
        }
        $total = (clone $query)->count();

        $query->select('c.id_comp', 'c.fecha', 'c.concepto', 'd.valor', 'd.documentos', 'd.cuentas', 'd.gastos')->selectRaw(self::STATUS.' AS estado')->orderByDesc('c.id_comp');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return [
            'rows' => array_map(static fn (object $row): array => [
                'number' => (int) $row->id_comp,
                'date' => (string) $row->fecha,
                'concept' => (string) $row->concepto,
                'documents' => (string) $row->documentos,
                'accounts' => (string) $row->cuentas,
                'charges' => (string) $row->gastos,
                'value' => round((float) $row->valor, 2),
                'status' => (string) $row->estado,
                'status_label' => NotaBancariaDetail::STATUSES[$row->estado],
            ], $query->get()->all()),
            'total' => $total,
        ];
    }

    /**
     * Cuántas hay en cada estado y cuánto suman, con los demás filtros de la
     * búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(NotaBancariaSearch $search): array
    {
        $totals = array_fill_keys(array_keys(NotaBancariaDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw(self::STATUS.' AS estado, COUNT(*) AS total, SUM(d.valor) AS amount')->groupByRaw(self::STATUS)->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => round((float) $row->amount, 2)];
        }

        return $totals;
    }

    /**
     * Las cuentas bancarias que tienen notas, con el nombre del banco, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        return $this->db->table('tesonotasbancarias_det')
            ->selectRaw('ncuentaban, MAX(tercero) AS tercero')->where('ncuentaban', '<>', '')
            ->groupBy('ncuentaban')->orderBy('ncuentaban')->get()
            ->map(fn (object $row): array => ['code' => (string) $row->ncuentaban, 'name' => $this->names->thirdParty((string) $row->tercero)])
            ->all();
    }

    /**
     * Todos los gastos e ingresos bancarios, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function charges(): array
    {
        return $this->db->table('tesogastosbancarios')->orderBy('codigo')->get(['codigo', 'nombre'])
            ->map(static fn (object $row): array => ['code' => (string) $row->codigo, 'name' => (string) $row->nombre])->all();
    }

    public function find(int $number): ?NotaBancariaDetail
    {
        $header = $this->db->table('tesonotasbancarias_cab as c')->where('c.id_comp', $number)->orderByDesc('c.id_notaban')
            ->select('c.fecha', 'c.vigencia', 'c.concepto', 'c.user')->selectRaw(self::STATUS.' AS estado')->first();
        if ($header === null) {
            return null;
        }

        $annulment = $this->db->table('tesonotasbancarias_anu')->select('fecha', 'detalle', 'usuario')->where('id_comp', $number)->orderByDesc('id')->first();

        return new NotaBancariaDetail(
            $number,
            (string) $header->fecha,
            (string) $header->vigencia,
            (string) $header->concepto,
            (string) $header->estado,
            (string) $header->user === '' ? '' : $this->userName((string) $header->user),
            $this->lines($number),
            $annulment === null ? null : ['date' => (string) $annulment->fecha, 'reason' => (string) $annulment->detalle, 'user' => $this->userName((string) $annulment->usuario)],
            (new LiquidacionRepository($this->db))->accountingEntries(NotaBancariaRecorder::VOUCHER_TYPE, $number),
            $this->db->table('pptonotasbanppto')->where('idrecibo', $number)->orderBy('id')->get()
                ->map(static fn (object $row): array => [
                    'account' => (string) $row->cuenta,
                    'source' => (string) $row->fuente,
                    'section' => (string) $row->seccion_presupuestal,
                    'medium' => (string) $row->medio_pago,
                    'expenseValidity' => (string) $row->vigencia_gasto,
                    'value' => (float) $row->valor,
                ])->all(),
        );
    }

    /**
     * Los números más cercanos, antes y después.
     *
     * @return array{previous: ?int, next: ?int}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('tesonotasbancarias_cab')->where('id_comp', '<', $number)->max('id_comp');
        $next = $this->db->table('tesonotasbancarias_cab')->where('id_comp', '>', $number)->min('id_comp');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * Los firmantes que la entidad tenía en `pptofirmas` para el año de la
     * nota. Solo se usan mientras "Firmas pdf" no tenga a nadie para esa fecha.
     *
     * El cargo 0 es el beneficiario, sin nombre; los demás, quien lo ocupa.
     *
     * @return list<Signatory>
     */
    public function formerSignatories(string $fiscalYear): array
    {
        $signatories = [];
        foreach ($this->db->table('pptofirmas')->where('id_comprobante', self::SIGNATURE_DOCUMENT)->where('vigencia', $fiscalYear)->pluck('id_cargo')->all() as $position) {
            $position = (string) $position;
            if ($position === '0') {
                $signatories[] = new Signatory('', 'Beneficiario');

                continue;
            }
            $holder = (string) $this->db->table('planestructura_terceros')->where('codcargo', $position)->where('estado', 'S')->value('cedulanit');
            $signatories[] = new Signatory(
                $holder === '' ? '' : $this->names->thirdParty($holder),
                (string) $this->db->table('planaccargos')->where('codcargo', $position)->value('nombrecargo'),
            );
        }

        return $signatories;
    }

    /**
     * @return list<array{cost_center: string, cost_center_name: string, document: string, bank_account: string, account: string, bank: string, bank_name: string, charge: string, charge_type: string, charge_name: string, value: float}>
     */
    private function lines(int $number): array
    {
        $rows = $this->db->table('tesonotasbancarias_det')->where('id_notabancab', $number)->orderBy('id_notabandet')->get();
        $costCenters = $this->db->table('centrocosto')->pluck('nombre', 'id_cc')->all();
        $charges = $this->db->table('tesogastosbancarios')->whereIn('codigo', $rows->pluck('gastoban')->unique()->all())->get(['codigo', 'nombre', 'tipo'])->keyBy('codigo');
        // La activa queda de última, que es la que conserva pluck().
        $accounts = $this->db->table('tesobancosctas')->whereIn('ncuentaban', $rows->pluck('ncuentaban')->unique()->all())->orderByRaw("estado = 'S'")->pluck('cuenta', 'ncuentaban')->all();

        return $rows->map(fn (object $row): array => [
            'cost_center' => (string) $row->cc,
            'cost_center_name' => (string) ($costCenters[$row->cc] ?? ''),
            'document' => (string) $row->docban,
            'bank_account' => (string) $row->ncuentaban,
            'account' => (string) ($accounts[$row->ncuentaban] ?? ''),
            'bank' => (string) $row->tercero,
            'bank_name' => $this->names->thirdParty((string) $row->tercero),
            'charge' => (string) $row->gastoban,
            'charge_type' => (string) ($charges[$row->gastoban]->tipo ?? ''),
            'charge_name' => (string) ($charges[$row->gastoban]->nombre ?? ''),
            'value' => (float) $row->valor,
        ])->all();
    }

    private function userName(string $login): string
    {
        return (string) ($this->db->table('usuarios')->where('usu_usu', $login)->value('nom_usu') ?? $login);
    }

    /**
     * Las que cumplen los filtros, sin mirar el estado, con lo que suman sus
     * líneas.
     */
    private function matching(NotaBancariaSearch $search): Builder
    {
        $latest = $this->db->table('tesonotasbancarias_cab')->selectRaw('MAX(id_notaban) AS id_notaban')->groupBy('id_comp');
        $lines = $this->db->table('tesonotasbancarias_det as l')->leftJoin('tesogastosbancarios as g', 'g.codigo', '=', 'l.gastoban')
            ->selectRaw("id_notabancab, SUM(valor) AS valor, GROUP_CONCAT(DISTINCT docban ORDER BY id_notabandet SEPARATOR ', ') AS documentos, GROUP_CONCAT(DISTINCT ncuentaban ORDER BY id_notabandet SEPARATOR ', ') AS cuentas, GROUP_CONCAT(DISTINCT CONCAT_WS(' - ', gastoban, g.nombre) ORDER BY gastoban SEPARATOR ', ') AS gastos")
            ->groupBy('id_notabancab');
        $query = $this->db->table('tesonotasbancarias_cab as c')
            ->joinSub($latest, 'u', 'u.id_notaban', '=', 'c.id_notaban')
            ->leftJoinSub($lines, 'd', 'd.id_notabancab', '=', 'c.id_comp');
        if ($search->number !== null) {
            return $query->where('c.id_comp', $search->number);
        }

        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', static fn (Builder $q): Builder => $q->where('c.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', static fn (Builder $q): Builder => $q->where('c.fecha', '<=', $search->dateTo));
        }
        if ($search->value !== null) {
            $query->whereRaw('ROUND(d.valor, 2) = ROUND(?, 2)', [$search->value]);
        }
        foreach (['ncuentaban' => $search->account, 'gastoban' => $search->charge] as $column => $value) {
            if ($value !== '') {
                $query->whereIn('c.id_comp', static fn (Builder $q): Builder => $q->from('tesonotasbancarias_det')->select('id_notabancab')->where($column, $value));
            }
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(static fn (Builder $any): Builder => $any
                ->where('c.concepto', 'like', $like)
                ->orWhereIn('c.id_comp', static fn (Builder $q): Builder => $q->from('tesonotasbancarias_det as x')
                    ->leftJoin('terceros as t', 't.cedulanit', '=', 'x.tercero')
                    ->select('x.id_notabancab')
                    ->where('x.docban', 'like', $like)->orWhere('x.ncuentaban', 'like', $like)->orWhere('t.razonsocial', 'like', $like)));
        }

        return $query;
    }
}
