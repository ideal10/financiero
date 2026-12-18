<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DevolucionComision;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the commission refunds as the legacy DevolucionComisionModel and
 * DevolucionComisionExportController did.
 *
 * Kept on purpose, each with a test:
 * - the refund is joined to `tesoordenpago` by number alone, so an
 *   obligation with a reversal row (401) lists the refund twice, and Ver
 *   shows the first of them;
 * - the text filter is ANDed to the date filter but ORed, without
 *   parentheses, with the obligation and the beneficiary: a refund of the
 *   obligation or the beneficiary typed is found whatever its date;
 * - beneficiary and bank names come from the first third party whose
 *   document starts with the one stored (getNombreTercero()), with runs of
 *   spaces collapsed;
 * - the voucher lines print on the side of their balance, with the NICSP
 *   name or "Cuenta no creada".
 */
final class DevolucionComisionRepository
{
    /** @var array<string, string> */
    private array $thirdPartyNames = [];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * One page of the refunds found, newest first, and how many there are.
     *
     * @return array{rows: list<array{number: int, date: string, obligation: string, third_party: string, third_party_name: string, obligation_value: float, value: float, detail: string, status: string}>, total: int}
     */
    public function search(DevolucionComisionSearch $search): array
    {
        $total = (int) $this->filtered($search)->count();

        $query = $this->filtered($search)
            ->select('d.id', 'd.fecha', 'd.cod_obligacion', 'orden.tercero', 'd.valor_obligacion', 'd.valor_devolucion', 'd.detalle', 'd.estado')
            ->orderByDesc('d.id');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        $rows = array_map(fn (object $row): array => [
            'number' => (int) $row->id,
            'date' => (string) $row->fecha,
            'obligation' => (string) $row->cod_obligacion,
            'third_party' => (string) $row->tercero,
            'third_party_name' => $this->thirdPartyName((string) $row->tercero),
            'obligation_value' => (float) $row->valor_obligacion,
            'value' => (float) $row->valor_devolucion,
            'detail' => (string) $row->detalle,
            'status' => (string) $row->estado,
        ], $query->get()->all());

        return ['rows' => $rows, 'total' => $total];
    }

    public function find(int $number): ?DevolucionComisionDetail
    {
        $row = $this->db->table('teso_devolucion_comision as d')
            ->select('d.id', 'd.fecha', 'd.cod_obligacion', 'orden.tercero', 'orden.conceptorden', 'd.valor_obligacion', 'd.valor_devolucion', 'd.detalle', 'd.estado', 'd.cuenta_bancaria')
            ->join('tesoordenpago as orden', 'd.cod_obligacion', '=', 'orden.id_orden')
            ->where('d.id', $number)
            ->first();
        if ($row === null) {
            return null;
        }

        $bankHolder = (string) ($this->db->table('tesobancosctas')->where('ncuentaban', (string) $row->cuenta_bancaria)->value('tercero') ?? '');

        return new DevolucionComisionDetail(
            (int) $row->id,
            (string) $row->fecha,
            (string) $row->cod_obligacion,
            (string) $row->conceptorden,
            (string) $row->tercero,
            $this->thirdPartyName((string) $row->tercero),
            (float) $row->valor_obligacion,
            (float) $row->valor_devolucion,
            (string) $row->cuenta_bancaria,
            $this->thirdPartyName($bankHolder),
            (string) $row->detalle,
            (string) $row->estado,
            $this->accountingEntries($number),
        );
    }

    /**
     * The refunds before and after this one, for Ver's arrows.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table('teso_devolucion_comision')->where('id', '<', $number)->max('id');
        $next = $this->db->table('teso_devolucion_comision')->where('id', '>', $number)->min('id');

        return [
            'previous' => $previous === null ? null : (int) $previous,
            'next' => $next === null ? null : (int) $next,
        ];
    }

    /**
     * The login that the refund's first audit entry names (who made it), or ''.
     */
    public function createdBy(int $number): string
    {
        return (string) ($this->db->table('teso_auditoria as a')
            ->join('teso_funciones as f', 'a.teso_funciones_id', '=', 'f.id')
            ->where('f.nombre', AuditoriaDevolucionLog::AUDIT_FUNCTION)
            ->where('a.consecutivo', (string) $number)
            ->orderBy('a.id')
            ->value('a.usuario') ?? '');
    }

    /**
     * The full name of the user with this document, or ''.
     */
    public function userName(string $document): string
    {
        return (string) ($this->db->table('usuarios')->where('cc_usu', $document)->value('nom_usu') ?? '');
    }

    /**
     * @return list<array{account: string, name: string, detail: string, debit: float, credit: float}>
     */
    private function accountingEntries(int $number): array
    {
        $rows = $this->db->table('comprobante_det as c')
            ->select('c.cuenta', 'c.detalle', 'c.valdebito', 'c.valcredito')
            ->selectSub(fn (Builder $name): Builder => $name->from('cuentasnicsp as n')->select('n.nombre')->whereColumn('n.cuenta', 'c.cuenta')->limit(1), 'nombre')
            ->where('c.tipo_comp', (string) DevolucionComisionRecorder::VOUCHER_TYPE)
            ->where('c.numerotipo', (string) $number)
            ->orderBy('c.id_det')
            ->get()->all();

        return array_map(function (object $row): array {
            $debit = (float) $row->valdebito;
            $credit = (float) $row->valcredito;
            $isCredit = round($debit, 2) - round($credit, 2) < 0;

            return [
                'account' => (string) $row->cuenta,
                'name' => (string) $row->nombre !== '' ? (string) $row->nombre : 'Cuenta no creada',
                'detail' => (string) $row->detalle,
                'debit' => $isCredit ? 0.0 : $debit,
                'credit' => $isCredit ? $credit : 0.0,
            ];
        }, $rows);
    }

    /**
     * The refunds joined to their obligation, with the legacy WHERE: the
     * dates and the text are written as one condition so its OR keeps the
     * legacy precedence.
     */
    private function filtered(DevolucionComisionSearch $search): Builder
    {
        $sql = 'd.id != 0';
        $bindings = [];
        if ($search->filtersByDate()) {
            $sql .= ' AND d.fecha BETWEEN ? AND ?';
            array_push($bindings, $search->dateFrom, $search->dateTo);
        }
        if ($search->text !== '') {
            $sql .= ' AND d.id = ? OR d.cod_obligacion = ? OR orden.tercero = ?';
            array_push($bindings, $search->text, $search->text, $search->text);
        }

        return $this->db->table('teso_devolucion_comision as d')
            ->join('tesoordenpago as orden', 'd.cod_obligacion', '=', 'orden.id_orden')
            ->whereRaw($sql, $bindings);
    }

    /**
     * getNombreTercero(): the company name or the joined names of the first
     * third party whose document starts with $document.
     */
    private function thirdPartyName(string $document): string
    {
        if (! isset($this->thirdPartyNames[$document])) {
            $name = $this->db->table('terceros')
                ->selectRaw("CASE WHEN razonsocial IS NULL OR razonsocial = '' THEN CONCAT(nombre1, ' ', nombre2, ' ', apellido1, ' ', apellido2) ELSE razonsocial END AS nombre")
                ->where('cedulanit', 'like', $document.'%')
                ->value('nombre');
            $this->thirdPartyNames[$document] = (string) preg_replace('/\s+/', ' ', trim((string) ($name ?? '')));
        }

        return $this->thirdPartyNames[$document];
    }
}
