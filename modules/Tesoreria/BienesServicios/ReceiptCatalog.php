<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use DateTimeImmutable;
use DateTimeZone;
use mysqli;

/**
 * What the Ingresos Bienes y Servicios screen (teso-ingresoBienesServicios.php)
 * looks up: the next numbers, the cash account, the settlements it can
 * collect, the bank accounts of its picker (cuentasbancarias-ventana02.php),
 * the settlement it collects and the VAT of its lines.
 */
final class ReceiptCatalog
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The number the next receipt takes, as selconsecutivo() gave it.
     */
    public function nextNumber(): int
    {
        return $this->next('teso_ingreso_bienes_servicios', 'id_recibos');
    }

    /**
     * The id the next receipt line takes, as selconsecutivo() gave it.
     */
    public function nextLineId(): int
    {
        return $this->next('teso_ingreso_bienes_servicios_det', 'id_det');
    }

    /**
     * The cash account of the treasury parameters: the last row's, as the
     * screen read it.
     */
    public function cashAccount(): string
    {
        $rows = Query::select($this->connection, 'SELECT cuentacaja FROM tesoparametros');

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['cuentacaja'];
    }

    /**
     * The active settlements no receipt has taken, in number order. A
     * receipt takes its settlement for good, even once it is annulled.
     *
     * @return list<array{number: string, concept: string}>
     */
    public function pendingSettlements(): array
    {
        return array_map(
            fn (array $row): array => ['number' => $this->number($row['id_recaudo']), 'concept' => (string) $row['concepto']],
            Query::select(
                $this->connection,
                "SELECT id_recaudo, concepto FROM tesobienesservicios
                  WHERE estado = 'S' AND id_recaudo NOT IN (SELECT id_recaudo FROM teso_ingreso_bienes_servicios)
                  ORDER BY id_recaudo ASC",
            ),
        );
    }

    /**
     * The active bank accounts whose holder, holder name, account name or
     * number has $term, as the picker listed them.
     *
     * @return list<array{holder_name: string, account_name: string, account: string, number: string, type: string}>
     */
    public function bankAccounts(string $term = ''): array
    {
        return array_map(
            fn (array $row): array => [
                'holder_name' => (string) $row['razonsocial'],
                'account_name' => (string) $row['nombre'],
                'account' => (string) $row['cuenta'],
                'number' => (string) $row['ncuentaban'],
                'type' => (string) $row['tipo'],
            ],
            Query::select(
                $this->connection,
                "SELECT TB1.razonsocial, TB3.nombre, TB2.cuenta, TB2.ncuentaban, TB2.tipo
                   FROM terceros TB1, tesobancosctas TB2, cuentasnicsp TB3
                  WHERE TB2.tercero = TB1.cedulanit AND TB2.estado = 'S' AND TB3.cuenta = TB2.cuenta
                    AND CONCAT_WS(' ', TB2.tercero, TB1.razonsocial, TB3.nombre, TB2.ncuentaban) LIKE ?
                  ORDER BY TB3.cuenta, TB1.cedulanit",
                ['%'.$term.'%'],
            ),
        );
    }

    /**
     * The accounting account of the bank account with this number, the
     * first one when several share it, active or not.
     */
    public function bankAccount(string $number): string
    {
        return (string) (Query::select($this->connection, 'SELECT cuenta FROM tesobancosctas WHERE ncuentaban = ?', [$number])[0]['cuenta'] ?? '');
    }

    /**
     * The settlement as choosing it in No Liquid filled the screen: its
     * concept, date, year, total and taxpayer, its incomes and its
     * withholdings (type L), and what those withheld by kind.
     *
     * The legacy screen kept the VAT of the lines it showed before and put
     * the new settlement's after them, so each line carries the VAT of the
     * line in the same position of the previous settlement while there is
     * one; $previousVat is the VAT of the lines on the screen. A settlement
     * that does not exist (Seleccione ...) empties the screen and sets the
     * date to 31/12/1969, as the legacy screen did.
     *
     * @param  list<float>  $previousVat
     * @return array{concept: string, date: string, fiscal_year: string, value: float, third_party: string, third_party_name: string, lines: list<ReceiptLine>, withholdings: list<ReceiptWithholding>, vat_withheld: float, general_withheld: float}
     */
    public function settlement(string $number, array $previousVat = []): array
    {
        $header = Query::select(
            $this->connection,
            'SELECT concepto, fecha, vigencia, tercero, CAST(valortotal AS CHAR) AS valortotal FROM tesobienesservicios WHERE id_recaudo = ?',
            [$number],
        )[0] ?? null;

        $details = Query::select(
            $this->connection,
            'SELECT ingreso, CAST(valor AS CHAR) AS valor, cc, fuente, CAST(iva AS CHAR) AS iva FROM tesobienesservicios_det WHERE id_recaudo = ?',
            [$number],
        );
        $vat = array_slice([...array_values($previousVat), ...array_map(fn (array $detail): float => (float) $detail['iva'], $details)], 0, count($details));
        $lines = [];
        foreach ($details as $index => $detail) {
            $name = Query::select($this->connection, "SELECT nombre FROM tesoingresos_ventas WHERE codigo = ? AND estado = 'S' ORDER BY codigo LIMIT 1", [(string) $detail['ingreso']])[0]['nombre'] ?? '';
            $lines[] = new ReceiptLine(
                (string) $detail['ingreso'],
                (string) $name,
                (string) $detail['cc'],
                (string) $detail['fuente'],
                (float) $detail['valor'],
                (float) $detail['valor'] + (float) $detail['iva'],
                $vat[$index],
            );
        }

        $withholdings = [];
        $vatWithheld = 0.0;
        $generalWithheld = 0.0;
        foreach (Query::select($this->connection, 'SELECT id_retencion, porcentaje, CAST(valor AS CHAR) AS valor FROM tesobienesservicios_retenciones WHERE id_orden = ?', [$number]) as $row) {
            $code = ReceiptWithholding::codeFor((string) $row['id_retencion']);
            $named = Query::select($this->connection, 'SELECT nombre, iva FROM tesoretenciones WHERE codigo = ? LIMIT 1', [$code])[0] ?? [];
            $value = (float) $row['valor'];
            $withholdings[] = new ReceiptWithholding($code, (string) ($named['nombre'] ?? ''), (string) $row['porcentaje'], $value, ReceiptWithholding::FROM_SETTLEMENT);
            if (($named['iva'] ?? null) === '1') {
                $vatWithheld += $value;
            } else {
                $generalWithheld += $value;
            }
        }

        $thirdParty = (string) ($header['tercero'] ?? '');

        return [
            'concept' => (string) ($header['concepto'] ?? ''),
            'date' => $header === null ? (new DateTimeImmutable('@0'))->setTimezone(new DateTimeZone('America/Bogota'))->format('Y-m-d') : (string) $header['fecha'],
            'fiscal_year' => (string) ($header['vigencia'] ?? ''),
            'value' => (float) ($header['valortotal'] ?? 0),
            'third_party' => $thirdParty,
            'third_party_name' => (new LegacyNames($this->connection))->thirdParty($thirdParty),
            'lines' => $lines,
            'withholdings' => $withholdings,
            'vat_withheld' => $vatWithheld,
            'general_withheld' => $generalWithheld,
        ];
    }

    /**
     * The VAT tab: the VAT concept (`conceptoscontables`, module 4, type IG)
     * of each line whose income has one and whose VAT is above zero, and the
     * total VAT of the lines whose income has a VAT concept, zero or not.
     *
     * @param  list<ReceiptLine>  $lines
     * @return array{rows: list<array{code: string, name: string, percentage: string, value: float}>, total: float}
     */
    public function vat(array $lines): array
    {
        $rows = [];
        $total = 0.0;
        foreach ($lines as $line) {
            $code = (string) (Query::select($this->connection, 'SELECT concepto_iva FROM tesoingresos_ventas WHERE codigo = ? LIMIT 1', [$line->incomeCode])[0]['concepto_iva'] ?? '');
            if ($code === '') {
                continue;
            }
            $concept = Query::select(
                $this->connection,
                "SELECT porcentaje, nombre FROM conceptoscontables WHERE modulo = '4' AND tipo = 'IG' AND codigo = ? LIMIT 1",
                [$code],
            )[0] ?? [];
            $total += $line->vat;
            if ($line->vat > 0) {
                $rows[] = ['code' => $code, 'name' => (string) ($concept['nombre'] ?? ''), 'percentage' => (string) ($concept['porcentaje'] ?? ''), 'value' => $line->vat];
            }
        }

        return ['rows' => $rows, 'total' => $total];
    }

    private function next(string $table, string $column): int
    {
        $rows = Query::select($this->connection, "SELECT MAX(CONVERT({$column}, SIGNED INTEGER)) AS number FROM {$table}");

        return (int) ($rows[0]['number'] ?? 0) + 1;
    }

    /**
     * The FLOAT ids as the legacy screen printed them (1 rather than 1.0).
     */
    private function number(mixed $value): string
    {
        return (string) (int) round((float) $value);
    }
}
