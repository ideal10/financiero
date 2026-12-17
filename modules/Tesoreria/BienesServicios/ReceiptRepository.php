<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

/**
 * Reads goods and services receipts (`teso_ingreso_bienes_servicios`) as
 * teso-buscarIngresosBienesServicios.php and
 * teso-visualizarIngresosBienesServicios.php did.
 */
final class ReceiptRepository
{
    private const string LINE_COLUMNS = 'codigo, nombre, porcentaje, CAST(valor AS CHAR) AS valor, cc, fuente';

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $connection)
    {
        $this->names = new LegacyNames($connection);
    }

    /**
     * The receipts that match, newest first. Only receipts with at least one
     * line are found, as the legacy query joined them to their lines.
     *
     * @return list<array{number: string, settlement: string, date: string, concept: string, third_party: string, third_party_name: string, value: float, status: string}>
     */
    public function search(ReceiptSearch $search): array
    {
        if ($search->filterCount() > 1 || ($search->dateFrom === '' && $search->dateTo === '')) {
            return [];
        }

        $select = 'SELECT DISTINCT T1.id_recibos, T1.id_recaudo, T1.fecha, T1.concepto, T1.tercero, CAST(T1.valor AS CHAR) AS valor, T1.estado
                     FROM teso_ingreso_bienes_servicios AS T1
                    INNER JOIN teso_ingreso_bienes_servicios_det AS T2 ON T1.id_recibos = T2.id_recibos
                    WHERE ';
        $order = ' ORDER BY T1.id_recibos DESC';
        if ($search->number !== '') {
            $rows = Query::select($this->connection, $select.'T1.id_recibos LIKE ?'.$order, [$search->number]);
        } elseif ($search->concept !== '') {
            $rows = Query::select($this->connection, $select.'T1.concepto LIKE ?'.$order, ['%'.$search->concept.'%']);
        } elseif ($search->document !== '') {
            $pattern = $search->documentPattern();
            $rows = $pattern === null ? [] : Query::select($this->connection, $select.'T1.tercero LIKE ?'.$order, [$pattern]);
        } else {
            // An empty date reached the legacy query as '--'.
            $rows = Query::select($this->connection, $select.'T1.fecha BETWEEN ? AND ?'.$order, [$search->dateFrom !== '' ? $search->dateFrom : '--', $search->dateTo !== '' ? $search->dateTo : '--']);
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
        $row = Query::select(
            $this->connection,
            'SELECT (SELECT MAX(id_recibos) FROM teso_ingreso_bienes_servicios WHERE id_recibos < ?) AS previous, (SELECT MIN(id_recibos) FROM teso_ingreso_bienes_servicios WHERE id_recibos > ?) AS next',
            [$number, $number],
        )[0];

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
    public function find(string $number): ?ReceiptDetail
    {
        $header = Query::select(
            $this->connection,
            'SELECT id_recibos, fecha, vigencia, cuentabanco, concepto, id_recaudo, CAST(valor AS CHAR) AS valor, tercero,
                    CAST(retencion AS CHAR) AS retencion, CAST(iva AS CHAR) AS iva, CAST(neto_pagar AS CHAR) AS neto_pagar, estado
               FROM teso_ingreso_bienes_servicios WHERE id_recibos = ?',
            [$number],
        )[0] ?? null;
        if ($header === null) {
            return null;
        }

        $settlement = $this->number($header['id_recaudo']);
        $settlementConcept = Query::select($this->connection, 'SELECT concepto FROM tesobienesservicios WHERE id_recaudo = ? LIMIT 1', [$settlement])[0]['concepto'] ?? null;

        $bankAccount = (string) $header['cuentabanco'];
        $bankAccountNumber = '';
        $bankAccountLabel = '';
        if ($bankAccount !== '') {
            $bank = Query::select($this->connection, 'SELECT ncuentaban, tercero, tipo FROM tesobancosctas WHERE cuenta = ? LIMIT 1', [$bankAccount])[0] ?? [];
            $bankAccountNumber = (string) ($bank['ncuentaban'] ?? '');
            $bankAccountLabel = $this->names->thirdParty((string) ($bank['tercero'] ?? '')).' '.($bank['tipo'] ?? '').' '.$bankAccountNumber;
        }

        $thirdParty = (string) $header['tercero'];

        return new ReceiptDetail(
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
            $this->lines($number, "tipo = 'D'"),
            $this->lines($number, "tipo LIKE 'R%'"),
            $this->lines($number, "tipo LIKE 'I'"),
        );
    }

    /**
     * @return list<array{code: string, name: string, percentage: string, value: float, cost_center: string, source: string}>
     */
    private function lines(string $number, string $type): array
    {
        return array_map(fn (array $row): array => [
            'code' => (string) $row['codigo'],
            'name' => (string) $row['nombre'],
            'percentage' => (string) $row['porcentaje'],
            'value' => (float) $row['valor'],
            'cost_center' => (string) $row['cc'],
            'source' => (string) $row['fuente'],
        ], Query::select($this->connection, 'SELECT '.self::LINE_COLUMNS." FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = ? AND {$type}", [$number]));
    }

    /**
     * The FLOAT ids as the legacy screens printed them (1 rather than 1.0).
     */
    private function number(mixed $value): string
    {
        return (string) (int) round((float) $value);
    }
}
