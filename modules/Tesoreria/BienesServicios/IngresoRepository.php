<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\IngresosInternos\LiquidacionRepository as AsientosLiquidacion;

/**
 * Lee los recaudos de bienes y servicios (`teso_ingreso_bienes_servicios`) para
 * Buscar, Ver, el PDF y el Excel.
 */
final class IngresoRepository
{
    /** La cuenta contable donde se recaudó. */
    private const string ACCOUNT = "IF(r.cuentabanco != '', r.cuentabanco, r.cuentacaja)";

    /**
     * @param  LegacyNames  $names  lee por mysqli
     */
    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    /**
     * Una página de los encontrados, del más nuevo al más viejo, y cuántos son.
     *
     * @return array{rows: list<array{number: int, settlement: string, date: string, concept: string, third_party: string, third_party_name: string, account: string, value: float, withheld: float, vat_total: float, net_value: float, status: string, status_label: string}>, total: int}
     */
    public function search(IngresoSearch $search): array
    {
        $query = $this->filtered($search)
            ->select('r.id_recibos', 'r.id_recaudo', 'r.fecha', 'r.concepto', 'r.tercero', 'r.valor', 'r.retencion', 'r.iva', 'r.neto_pagar', 'r.estado')
            ->selectRaw(self::ACCOUNT.' AS cuenta')
            ->orderByDesc('r.id_recibos');
        if ($search->perPage !== null) {
            $query->offset(($search->page - 1) * $search->perPage)->limit($search->perPage);
        }

        return ['rows' => array_map(fn (array $row): array => [
            'number' => (int) round((float) $row['id_recibos']),
            'settlement' => $this->settlementNumber($row['id_recaudo']),
            'date' => (string) $row['fecha'],
            'concept' => (string) $row['concepto'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
            'account' => (string) $row['cuenta'],
            'value' => (float) $row['valor'],
            'withheld' => (float) $row['retencion'],
            'vat_total' => (float) $row['iva'],
            'net_value' => (float) $row['neto_pagar'],
            'status' => (string) $row['estado'],
            'status_label' => IngresoDetail::statusLabel((string) $row['estado']),
        ], $this->rows($query)), 'total' => $this->filtered($search)->count()];
    }

    /**
     * Cuántos hay en cada estado y cuánto suma su neto, con los demás filtros de
     * la búsqueda.
     *
     * @return array<string, array{count: int, amount: float}> por estado
     */
    public function statusTotals(IngresoSearch $search): array
    {
        $totals = array_fill_keys(array_keys(IngresoDetail::STATUSES), ['count' => 0, 'amount' => 0.0]);
        foreach ($this->matching($search)->selectRaw('r.estado, COUNT(*) AS total, SUM(r.neto_pagar) AS amount')->groupBy('r.estado')->get() as $row) {
            $totals[(string) $row->estado] = ['count' => (int) $row->total, 'amount' => (float) $row->amount];
        }

        return $totals;
    }

    /**
     * Las cuentas en que se ha recaudado, con su nombre en el plan de cuentas, para el filtro.
     *
     * @return list<array{code: string, name: string}>
     */
    public function accounts(): array
    {
        return $this->db->table('teso_ingreso_bienes_servicios as r')
            ->selectRaw('DISTINCT '.self::ACCOUNT.' AS cuenta, (SELECT n.nombre FROM cuentasnicsp n WHERE n.cuenta = '.self::ACCOUNT.' LIMIT 1) AS nombre')
            ->orderBy('cuenta')->get()
            ->filter(static fn (object $row): bool => (string) $row->cuenta !== '')
            ->map(static fn (object $row): array => ['code' => (string) $row->cuenta, 'name' => (string) $row->nombre])
            ->values()->all();
    }

    /**
     * El número del último recaudo, 0 si no hay ninguno.
     */
    public function latest(): int
    {
        return (int) round((float) $this->db->table('teso_ingreso_bienes_servicios')->max('id_recibos'));
    }

    /**
     * Los recaudos anterior y siguiente, para las flechas de Ver; null si no hay.
     *
     * @return array{previous: ?string, next: ?string}
     */
    public function neighbors(string $number): array
    {
        $row = (array) $this->db->query()
            ->selectSub(fn (Builder $previous): Builder => $previous->from('teso_ingreso_bienes_servicios')->selectRaw('MAX(id_recibos)')->where('id_recibos', '<', $number), 'previous')
            ->selectSub(fn (Builder $next): Builder => $next->from('teso_ingreso_bienes_servicios')->selectRaw('MIN(id_recibos)')->where('id_recibos', '>', $number), 'next')
            ->get()
            ->first();

        return [
            'previous' => $row['previous'] === null ? null : $this->number($row['previous']),
            'next' => $row['next'] === null ? null : $this->number($row['next']),
        ];
    }

    /**
     * El recaudo como lo muestran Ver y el PDF, o null si no existe.
     *
     * El banco es el de la cuenta con esa cuenta contable, aunque ya no esté
     * activa.
     */
    public function find(string $number): ?IngresoDetail
    {
        $header = $this->first($this->db->table('teso_ingreso_bienes_servicios')
            ->select('id_recibos', 'fecha', 'vigencia', 'cuentacaja', 'cuentabanco', 'concepto', 'id_recaudo')
            ->selectRaw('CAST(valor AS CHAR) AS valor')
            ->addSelect('tercero')
            ->selectRaw('CAST(retencion AS CHAR) AS retencion')
            ->selectRaw('CAST(iva AS CHAR) AS iva')
            ->selectRaw('CAST(neto_pagar AS CHAR) AS neto_pagar')
            ->addSelect('estado')
            ->where('id_recibos', $number));
        if ($header === null) {
            return null;
        }

        $settlement = $this->number($header['id_recaudo']);
        $settlementConcept = $this->first($this->db->table('tesobienesservicios')->select('concepto')->where('id_recaudo', $settlement)->limit(1))['concepto'] ?? null;

        $bankAccount = (string) $header['cuentabanco'];
        $bankAccountNumber = '';
        $bankAccountLabel = '';
        $account = $bankAccount !== '' ? $bankAccount : (string) $header['cuentacaja'];
        $accountName = (string) ($this->first($this->db->table('cuentasnicsp')->select('nombre')->where('cuenta', $account)->limit(1))['nombre'] ?? '');
        if ($bankAccount !== '') {
            $bank = $this->first($this->db->table('tesobancosctas')->select('ncuentaban', 'tercero', 'tipo')->where('cuenta', $bankAccount)->limit(1)) ?? [];
            $bankAccountNumber = (string) ($bank['ncuentaban'] ?? '');
            $holder = $this->names->thirdParty((string) ($bank['tercero'] ?? ''));
            $bankAccountLabel = $holder.' '.($bank['tipo'] ?? '').' '.$bankAccountNumber;
            $accountName = $holder !== '' ? $holder : $accountName;
        }

        $thirdParty = (string) $header['tercero'];

        return new IngresoDetail(
            $this->number($header['id_recibos']),
            (string) $header['fecha'],
            (string) $header['vigencia'],
            $bankAccount,
            $bankAccountNumber,
            $bankAccountLabel,
            $settlementConcept === null ? '' : $settlement,
            (string) ($settlementConcept ?? ''),
            (string) $header['concepto'],
            (float) $header['valor'],
            $thirdParty,
            $this->names->thirdParty($thirdParty),
            (float) $header['retencion'],
            (float) $header['iva'],
            (float) $header['neto_pagar'],
            (string) $header['estado'],
            $this->lines($number, '=', 'D'),
            $this->lines($number, 'like', 'R%'),
            $this->lines($number, 'like', 'I'),
            $account,
            $accountName,
            (new AsientosLiquidacion($this->db))->accountingEntries(IngresoRecorder::VOUCHER_TYPE, (int) $number),
        );
    }

    /**
     * @return list<array{code: string, name: string, percentage: string, value: float, cost_center: string, source: string, type: string}>
     */
    private function lines(string $number, string $operator, string $type): array
    {
        return array_map(fn (array $row): array => [
            'code' => (string) $row['codigo'],
            'name' => (string) $row['nombre'],
            'percentage' => (string) $row['porcentaje'],
            'value' => (float) $row['valor'],
            'cost_center' => (string) $row['cc'],
            'source' => (string) $row['fuente'],
            'type' => (string) $row['tipo'],
        ], $this->rows($this->db->table('teso_ingreso_bienes_servicios_det')
            ->select('codigo', 'nombre', 'porcentaje')
            ->selectRaw('CAST(valor AS CHAR) AS valor')
            ->addSelect('cc', 'fuente', 'tipo')
            ->where('id_recibos', $number)
            ->where('tipo', $operator, $type)
            ->orderBy('id_det')));
    }

    private function filtered(IngresoSearch $search): Builder
    {
        $query = $this->matching($search);

        return $search->status === '' || $search->number !== null ? $query : $query->where('r.estado', $search->status);
    }

    /**
     * Los que cumplen los filtros, sin mirar el estado.
     */
    private function matching(IngresoSearch $search): Builder
    {
        $query = $this->db->table('teso_ingreso_bienes_servicios as r');
        if ($search->number !== null) {
            return $query->where('r.id_recibos', $search->number);
        }
        if ($search->isDateRangeApplied()) {
            $query->when($search->dateFrom !== '', fn (Builder $dates): Builder => $dates->where('r.fecha', '>=', $search->dateFrom))
                ->when($search->dateTo !== '', fn (Builder $dates): Builder => $dates->where('r.fecha', '<=', $search->dateTo));
        }
        if ($search->text !== '') {
            $like = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(fn (Builder $match): Builder => $match
                ->where('r.concepto', 'like', $like)
                ->orWhere('r.tercero', 'like', $like)
                ->orWhereRaw("EXISTS (SELECT 1 FROM terceros t WHERE t.cedulanit = r.tercero AND CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, '')) LIKE ?)", [$like]));
        }

        return $query->when($search->settlement !== null, fn (Builder $by): Builder => $by->where('r.id_recaudo', $search->settlement))
            ->when($search->value !== null, fn (Builder $by): Builder => $by->whereRaw('ROUND(?, 2) IN (ROUND(r.valor, 2), ROUND(r.neto_pagar, 2))', [$search->value]))
            ->when($search->account !== '', fn (Builder $by): Builder => $by->whereRaw(self::ACCOUNT.' = ?', [$search->account]));
    }

    /**
     * El número de la liquidación, vacío si se guardó sin una.
     */
    private function settlementNumber(mixed $value): string
    {
        return (float) $value > 0 ? $this->number($value) : '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row): array => (array) $row)->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function first(Builder $query): ?array
    {
        $row = $query->get()->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * Los números FLOAT como enteros (1 y no 1.0).
     */
    private function number(mixed $value): string
    {
        return (string) (int) round((float) $value);
    }
}
