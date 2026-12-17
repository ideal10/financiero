<?php

declare(strict_types=1);

namespace Modules\Contabilidad\MovimientosPeriodo;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;
use mysqli_result;
use RuntimeException;

/**
 * Builds the Movimientos por Periodo report the way the legacy screen
 * (`cont-auxiliarmovimientos.php`) did, so both give the same lines. Its
 * rules are kept as they were:
 *
 * - every voucher line of the period, of every account, third party and cost
 *   center, from the active vouchers (`estado = '1'`); with no voucher type
 *   chosen every type counts, 7 and 102 included;
 * - the header joins the lines by type and number only, so a voucher whose
 *   header is stored twice lists each of its lines twice, and the voucher
 *   row repeats every time the header changes between lines;
 * - the queries are the legacy ones, so the lines come in the same order: by
 *   date, voucher type, voucher number and line.
 */
final class MovimientosPeriodoCalculator
{
    /** @var array<string, array{name: string, code: string, category: string}> */
    private array $voucherTypes = [];

    private readonly LegacyNames $names;

    public function __construct(private readonly mysqli $entity)
    {
        $this->names = new LegacyNames($entity);
    }

    public function calculate(MovimientosPeriodoCriteria $criteria): MovimientosPeriodoResult
    {
        $voucherTypeFilter = $criteria->voucherType === '' ? '' : ' AND comprobante_cab.tipo_comp = ?';
        $parameters = [$criteria->dateFrom, $criteria->dateTo];
        if ($criteria->voucherType !== '') {
            $parameters[] = $criteria->voucherType;
        }

        $rows = $this->voucherLines(
            "SELECT DISTINCT * FROM comprobante_cab, comprobante_det
              WHERE comprobante_cab.fecha BETWEEN ? AND ?
                AND comprobante_det.tipo_comp = comprobante_cab.tipo_comp AND comprobante_det.numerotipo = comprobante_cab.numerotipo
                AND comprobante_cab.estado = '1'{$voucherTypeFilter}
              ORDER BY comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_det.id_det",
            $parameters,
        );
        $storedAmounts = $this->storedAmounts(array_column($rows, 'comprobante_det.id_det'));

        $entries = [];
        $totalDebits = 0.0;
        $totalCredits = 0.0;
        $previousVoucher = null;
        foreach ($rows as $row) {
            $lineId = (string) $row['comprobante_det.id_det'];
            $debit = (float) $row['comprobante_det.valdebito'];
            $credit = (float) $row['comprobante_det.valcredito'];
            $account = (string) $row['comprobante_det.cuenta'];
            $thirdParty = (string) $row['comprobante_det.tercero'];
            $voucherType = $this->voucherType((string) $row['comprobante_cab.tipo_comp']);
            $voucher = (string) $row['comprobante_cab.id_comp'];
            $entries[] = new MovimientosPeriodoEntry(
                startsVoucher: $voucher !== $previousVoucher,
                date: (string) $row['comprobante_cab.fecha'],
                voucherType: $voucherType['code'],
                voucherTypeName: $voucherType['name'],
                voucherCategory: $voucherType['category'],
                voucherNumber: (string) $row['comprobante_cab.numerotipo'],
                account: $account,
                accountName: $this->names->account($account),
                costCenter: (string) $row['comprobante_det.centrocosto'],
                thirdParty: $thirdParty,
                thirdPartyName: $this->names->thirdParty($thirdParty),
                detail: (string) $row['comprobante_det.detalle'],
                debit: $debit,
                credit: $credit,
                storedDebit: $storedAmounts[$lineId]['debit'] ?? '',
                storedCredit: $storedAmounts[$lineId]['credit'] ?? '',
            );
            $previousVoucher = $voucher;
            $totalDebits += $debit;
            $totalCredits += $credit;
        }

        return new MovimientosPeriodoResult($entries, $totalDebits, $totalCredits);
    }

    /**
     * Runs the legacy `SELECT DISTINCT *` as it was: any other column list
     * lets the database order the lines of a voucher stored twice another
     * way. Each column is keyed by table and name, since both tables share
     * some names.
     *
     * @param  list<string>  $parameters
     * @return list<array<string, mixed>>
     */
    private function voucherLines(string $sql, array $parameters): array
    {
        $statement = $this->entity->prepare($sql);
        if ($statement === false) {
            throw new RuntimeException('Could not prepare the query: '.$this->entity->error);
        }
        $statement->bind_param(str_repeat('s', count($parameters)), ...$parameters);
        if (! $statement->execute()) {
            throw new RuntimeException('Could not run the query: '.$statement->error);
        }
        $result = $statement->get_result();
        if (! $result instanceof mysqli_result) {
            return [];
        }
        $keys = array_map(fn (object $field): string => "{$field->table}.{$field->name}", $result->fetch_fields());

        return array_map(fn (array $row): array => array_combine($keys, $row), $result->fetch_all(MYSQLI_NUM));
    }

    /**
     * The debit and credit of each line as the database writes them, which
     * is what the legacy CSV held (e.g. 0.0000000074505805969238, where PHP
     * writes 7.4505805969238E-9).
     *
     * @param  list<int|string>  $lineIds
     * @return array<string, array{debit: string, credit: string}>
     */
    private function storedAmounts(array $lineIds): array
    {
        $amounts = [];
        foreach (array_chunk(array_values(array_unique($lineIds)), 1000) as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
            $rows = Query::select(
                $this->entity,
                "SELECT id_det, CAST(valdebito AS CHAR) AS debit, CAST(valcredito AS CHAR) AS credit FROM comprobante_det WHERE id_det IN ({$placeholders})",
                $chunk,
            );
            foreach ($rows as $row) {
                $amounts[(string) $row['id_det']] = ['debit' => (string) $row['debit'], 'credit' => (string) $row['credit']];
            }
        }

        return $amounts;
    }

    /**
     * The active voucher types for the screen's filter, by name, as the
     * legacy select listed them.
     *
     * @return list<array{code: string, name: string}>
     */
    public function voucherTypes(): array
    {
        return array_map(
            fn (array $row): array => ['code' => (string) $row['codigo'], 'name' => (string) $row['nombre']],
            Query::select($this->entity, "SELECT codigo, nombre FROM tipo_comprobante WHERE estado = 'S' ORDER BY nombre"),
        );
    }

    /**
     * The voucher type's name, code and category (what the voucher screen
     * opens it by), compared as a number as the legacy `codigo=$tipo` did.
     * A type with no row keeps the voucher's own code.
     *
     * @return array{name: string, code: string, category: string}
     */
    private function voucherType(string $type): array
    {
        if (! isset($this->voucherTypes[$type])) {
            $row = Query::select($this->entity, 'SELECT nombre, codigo, id_cat FROM tipo_comprobante WHERE codigo = ? + 0', [$type])[0] ?? null;
            $this->voucherTypes[$type] = [
                'name' => (string) ($row['nombre'] ?? ''),
                'code' => (string) ($row['codigo'] ?? $type),
                'category' => (string) ($row['id_cat'] ?? ''),
            ];
        }

        return $this->voucherTypes[$type];
    }
}
