<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

/**
 * The amounts per third party of the 2276 workbook, as
 * teso-exogena2276excel.php built them: from the payroll lines of the 2276
 * document and from every active 1001 document of the year.
 *
 * Kept legacy quirks:
 * - every 1001 document of the year is added, so saving the 1001 twice doubles
 *   these amounts;
 * - codes 101 to 118 add to the labor income; 1001 lines of codes up to 127
 *   also add their withholding, and those of 125 and 127 bring only that: their
 *   amount is not written anywhere.
 */
final class Calculo2276
{
    /** The amount columns, L to AN, in order. */
    public const array COLUMNS = [
        'pagoSalarios', 'eclesiasticos', 'pagoAbonoElectronico', 'valorExcesoPagoAlimentacion', 'honorario', 'pagoPorServicio',
        'pagoPorComisiones', 'pagoPorPrestasionesSociales', 'pagoPorViaticos', 'pagoPorRepresentacion', 'pagoPorCompensaciones',
        'apoyoEconomicoNoReembolso', 'otrosPagos', 'interesesCesantias', 'cesantiasFondoCesantias', 'auxilioCesantias',
        'pensionesJubilacion', 'rentasTrabajoPrension', 'aportesSalud', 'aportesPensiones', 'aporteVoluntarioRegimenIndividual',
        'aportesPensionesVoluntarios', 'cuentasAFC', 'cuentasAVC', 'retencionesFuenteRentas', 'iva', 'retencionIva',
        'pagoAlimentacion', 'ingresoLaboralPromedio',
    ];

    /** Internal code => the column of its amount; 118 only adds to the labor income. */
    private const array CODES = [
        '101' => 'pagoSalarios', '102' => 'eclesiasticos', '103' => 'pagoAbonoElectronico', '104' => 'valorExcesoPagoAlimentacion',
        '105' => 'honorario', '106' => 'pagoPorServicio', '107' => 'pagoPorComisiones', '108' => 'pagoPorPrestasionesSociales',
        '109' => 'pagoPorViaticos', '110' => 'pagoPorRepresentacion', '111' => 'pagoPorCompensaciones',
        '112' => 'apoyoEconomicoNoReembolso', '113' => 'otrosPagos', '114' => 'interesesCesantias', '115' => 'cesantiasFondoCesantias',
        '116' => 'auxilioCesantias', '117' => 'pensionesJubilacion', '118' => null, '119' => 'aportesSalud', '120' => 'aportesPensiones',
        '121' => 'aporteVoluntarioRegimenIndividual', '122' => 'aportesPensionesVoluntarios', '123' => 'cuentasAFC', '124' => 'cuentasAVC',
        '125' => 'retencionesFuenteRentas', '126' => 'iva', '127' => 'retencionIva', '128' => 'pagoAlimentacion', '129' => 'ingresoLaboralPromedio',
    ];

    /** The temporary table's `tercero` was VARCHAR(20). */
    private const int DOCUMENT_LENGTH = 20;

    /**
     * @param  list<object>  $payroll  concepto, tercero, valor
     * @param  list<object>  $payments  concepto, tercero, valor, retefte
     * @return list<array<string, string|float>> tercero and every column, by third party
     */
    public static function totals(array $payroll, array $payments): array
    {
        $totals = [];
        $add = static function (string $party, string $column, float $amount) use (&$totals): void {
            $document = mb_substr($party, 0, self::DOCUMENT_LENGTH);
            // Grouped as the database compared text: no case, no trailing spaces.
            $key = strtoupper(rtrim($document));
            $totals[$key] ??= ['tercero' => $document] + array_fill_keys(self::COLUMNS, 0.0);
            if ($column !== '') {
                $totals[$key][$column] += $amount;
            }
        };

        foreach ([[$payroll, false], [$payments, true]] as [$lines, $isPayment]) {
            foreach ($lines as $line) {
                $code = (string) $line->concepto;
                if (! array_key_exists($code, self::CODES)) {
                    continue;
                }
                $number = (int) $code;
                $party = (string) $line->tercero;
                $add($party, '', 0.0);
                if (self::CODES[$code] !== null && ! ($isPayment && ($number === 125 || $number === 127))) {
                    $add($party, self::CODES[$code], (float) $line->valor);
                }
                if ($number <= 118) {
                    $add($party, 'rentasTrabajoPrension', (float) $line->valor);
                }
                if ($isPayment && $number <= 127) {
                    $add($party, 'retencionesFuenteRentas', (float) $line->retefte);
                }
            }
        }

        uksort($totals, static fn (int|string $a, int|string $b): int => strcmp((string) $a, (string) $b));

        return array_values($totals);
    }
}
