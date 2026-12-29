<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Certificado;

use App\LegacyNumber;

/**
 * The boxes of the certificate of one third party.
 *
 * Kept from the legacy screens: boxes are numbered from 36; a column is an
 * "aporte" when its name has one of NEEDLES (so "Valor de las retenciones…" or
 * "Tipo de documento…" count as contributions); the health and pension columns
 * show the payroll's figures, not the exogenous ones; the contributions are
 * sorted by name; the year of the withholding total is always 2022.
 */
final class CertificadoCalculator
{
    private const array NEEDLES = ['aporte', 'aportes', 'valor', 'tipo', 'identificacion', 'apoyo', 'apoyos', 'salud', 'obligatorios', 'fondos', 'pensiones'];

    private const int FIRST_BOX = 36;

    private const array OTHER_INCOME = [
        'Arrendamientos', 'Honorarios, comisiones y servicios', 'Intereses y rendimientos financieros',
        'Enajenación de activos fijos', 'Loterías, rifas, apuestas y similares', 'Otros',
    ];

    /**
     * @param  list<array{codigo: string, nombre: string}>  $columns
     * @param  array<string, string>  $values  what the third party got, by concept
     * @param  array{salud: string|null, pension: string|null}  $contributions
     * @return array{columnas_ingresos: list<array{codigo: string, nombre: string, renglon: int, valor: string|int|null}>, columnas_aportes: list<array{codigo: string, nombre: string, renglon: int, valor: string|int|null}>, total_ingresos: float|int, renglon_ingreso: int, renglon_aporte: int}
     */
    public static function calculate(array $columns, array $values, array $contributions): array
    {
        $income = [];
        $paid = [];
        foreach (array_values($columns) as $index => $column) {
            $name = self::plain($column['nombre']);
            $lower = strtolower($name);
            $value = 0;
            foreach ($values as $concept => $amount) {
                // Loose, as legacy: numeric codes compare as numbers.
                if ($column['codigo'] == $concept) {
                    $value = $amount;
                    break;
                }
            }
            if (str_contains($lower, 'salud')) {
                $value = $contributions['salud'];
            } elseif (str_contains($lower, 'pensiones') && str_contains($lower, 'obligatorios')) {
                $value = $contributions['pension'];
            }
            $row = ['codigo' => $column['codigo'], 'nombre' => ucfirst($lower), 'renglon' => self::FIRST_BOX + $index, 'valor' => $value];
            if (array_filter(self::NEEDLES, static fn (string $needle): bool => str_contains($lower, $needle)) === []) {
                $income[] = $row;
            } else {
                $paid[] = $row;
            }
        }
        usort($paid, static fn (array $a, array $b): int => strcmp($a['nombre'], $b['nombre']));

        $total = 0;
        foreach ($income as $row) {
            $total += LegacyNumber::of($row['valor']);
        }
        $incomeBox = ($income === [] ? 0 : $income[count($income) - 1]['renglon']) + 1;
        foreach ($paid as $index => $row) {
            $paid[$index]['renglon'] = $incomeBox + 1 + $index;
        }

        return [
            'columnas_ingresos' => $income,
            'columnas_aportes' => $paid,
            'total_ingresos' => $total,
            'renglon_ingreso' => $incomeBox,
            'renglon_aporte' => $incomeBox + count($paid),
        ];
    }

    /**
     * The "other income" the worker fills in by hand: its boxes follow the last
     * contribution.
     *
     * @return list<array{nombre: string, renglon1: int|string, renglon2: int}>
     */
    public static function empleado(int $lastBox): array
    {
        $rows = [];
        for ($i = 0; $i < 8; $i++) {
            $rows[] = ['nombre' => self::OTHER_INCOME[$i] ?? '', 'renglon1' => $lastBox + 1 + $i, 'renglon2' => $lastBox + 1 + $i + 8];
        }
        $rows[7]['renglon1'] = '';
        $rows[7]['nombre'] = "Total retenciones año gravable 2022 (Sume {$lastBox} + {$rows[6]['renglon2']})";
        $rows[6]['nombre'] = "Totales (Valor recibido: Sume {$rows[0]['renglon1']} a {$rows[5]['renglon1']}),(Valor retenido: Sume {$rows[0]['renglon2']} a {$rows[5]['renglon2']})";

        return $rows;
    }

    /** The accents and punctuation funcionesSP's replaceChar() takes out. */
    private static function plain(string $name): string
    {
        foreach ([
            'A' => 'ÁÀÂÄ', 'a' => 'áàäâª', 'E' => 'ÉÈÊË', 'e' => 'éèëê', 'I' => 'ÍÌÏÎ', 'i' => 'íìïî',
            'O' => 'ÓÒÖÔ', 'o' => 'óòöô', 'U' => 'ÚÙÛÜ', 'u' => 'úùüû', 'N' => 'Ñ', 'n' => 'ñ', 'C' => 'Ç', 'c' => 'ç',
        ] as $plain => $accented) {
            $name = str_replace(mb_str_split($accented), (string) $plain, $name);
        }

        return str_replace([',', '.', ';', ':'], '', $name);
    }
}
