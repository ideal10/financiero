<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\LegacyNames;

/**
 * Reads goods and services receipts (`teso_ingreso_bienes_servicios`) as
 * teso-buscarIngresosBienesServicios.php and
 * teso-visualizarIngresosBienesServicios.php did.
 */
final class IngresoRepository
{
    /**
     * @param  LegacyNames  $names  stays on mysqli, as the voucher transactions use it
     */
    public function __construct(private readonly Connection $db, private readonly LegacyNames $names)
    {
    }

    /**
     * The receipts that match, newest first. Only receipts with at least one
     * line are found, as the legacy query joined them to their lines.
     *
     * @return list<array{number: string, settlement: string, date: string, concept: string, third_party: string, third_party_name: string, value: float, status: string}>
     */
    public function search(IngresoSearch $search): array
    {
        if ($search->filterCount() > 1 || ($search->dateFrom === '' && $search->dateTo === '')) {
            return [];
        }

        $query = $this->db->table('teso_ingreso_bienes_servicios as T1')
            ->distinct()
            ->select('T1.id_recibos', 'T1.id_recaudo', 'T1.fecha', 'T1.concepto', 'T1.tercero')
            ->selectRaw('CAST(T1.valor AS CHAR) AS valor')
            ->addSelect('T1.estado')
            ->join('teso_ingreso_bienes_servicios_det as T2', 'T1.id_recibos', '=', 'T2.id_recibos')
            ->orderByDesc('T1.id_recibos');
        if ($search->number !== '') {
            $rows = $this->rows($query->where('T1.id_recibos', 'like', $search->number));
        } elseif ($search->concept !== '') {
            $rows = $this->rows($query->where('T1.concepto', 'like', '%'.$search->concept.'%'));
        } elseif ($search->document !== '') {
            $pattern = $search->documentPattern();
            $rows = $pattern === null ? [] : $this->rows($query->where('T1.tercero', 'like', $pattern));
        } else {
            // An empty date reached the legacy query as '--'.
            $rows = $this->rows($query->whereBetween('T1.fecha', [$search->dateFrom !== '' ? $search->dateFrom : '--', $search->dateTo !== '' ? $search->dateTo : '--']));
        }

        return array_map(fn (array $row): array => [
            'number' => $this->number($row['id_recibos']),
            'settlement' => $this->number($row['id_recaudo']),
            'date' => (string) $row['fecha'],
            'concept' => (string) $row['concepto'],
            'third_party' => (string) $row['tercero'],
            'third_party_name' => $this->names->thirdParty((string) $row['tercero']),
            'value' => (float) $row['valor'],
            'status' => (string) $row['estado'],
        ], $rows);
    }

    /**
     * The receipts before and after this number, for the arrows of the Ver
     * screen, or null at either end.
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
     * The receipt as the Ver screen showed it, or null when it does not
     * exist.
     *
     * The bank account is shown by its accounting account, with the number
     * at the bank of the first account that posts to it; the amount in words
     * the screen showed is the net value's.
     */
    public function find(string $number): ?IngresoDetail
    {
        $header = $this->first($this->db->table('teso_ingreso_bienes_servicios')
            ->select('id_recibos', 'fecha', 'vigencia', 'cuentabanco', 'concepto', 'id_recaudo')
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
        if ($bankAccount !== '') {
            $bank = $this->first($this->db->table('tesobancosctas')->select('ncuentaban', 'tercero', 'tipo')->where('cuenta', $bankAccount)->limit(1)) ?? [];
            $bankAccountNumber = (string) ($bank['ncuentaban'] ?? '');
            $bankAccountLabel = $this->names->thirdParty((string) ($bank['tercero'] ?? '')).' '.($bank['tipo'] ?? '').' '.$bankAccountNumber;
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
        );
    }

    /**
     * @return list<array{code: string, name: string, percentage: string, value: float, cost_center: string, source: string}>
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
        ], $this->rows($this->db->table('teso_ingreso_bienes_servicios_det')
            ->select('codigo', 'nombre', 'porcentaje')
            ->selectRaw('CAST(valor AS CHAR) AS valor')
            ->addSelect('cc', 'fuente')
            ->where('id_recibos', $number)
            ->where('tipo', $operator, $type)));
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
     * The FLOAT ids as the legacy screens printed them (1 rather than 1.0).
     */
    private function number(mixed $value): string
    {
        return (string) (int) round((float) $value);
    }
}
