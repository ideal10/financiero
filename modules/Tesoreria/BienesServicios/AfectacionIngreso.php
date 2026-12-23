<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use App\Query;
use Modules\Tesoreria\RecaudoTransferencia\AfectacionPresupuestal;
use mysqli;

/**
 * Lo que un recaudo de bienes y servicios suma en la ejecución de ingresos
 * (`pptobienesyservicios`, con `idrecibo` = el número del recaudo): por cada
 * ingreso, su valor sin IVA y sin descontar retenciones, en la cuenta
 * presupuestal de la última vigencia de su parametrización.
 *
 * La fuente es la de la línea; el medio de pago, CSF; la vigencia del gasto, 1;
 * y el año, el de la fecha del recaudo. La sección es la del centro de costo.
 * Si tiene varias, la que tenga presupuestado ese rubro en el año y, si
 * ninguna lo tiene, la primera, como el recibo de caja.
 *
 * Anular no borra las filas: la ejecución no cuenta los recaudos anulados.
 *
 * @phpstan-type Fila array{income: string, income_name: string, account: string, value: string, year: string, source: string, product: string, section: string, medium: string, expenseValidity: int}
 */
final readonly class AfectacionIngreso
{
    public function __construct(private mysqli $connection)
    {
    }

    /**
     * Las filas que quedarían. Un ingreso sin cuenta presupuestal sale con
     * `account` vacía, para avisarlo, y write() no lo guarda.
     *
     * @param  list<IngresoLine>  $lines
     * @param  string  $year  el de la fecha del recaudo
     * @return list<Fila>
     */
    public function rows(array $lines, string $year): array
    {
        $rows = [];
        foreach ($lines as $line) {
            $value = number_format($line->value, 2, '.', '');
            $income = ['income' => $line->incomeCode, 'income_name' => $line->incomeName];
            $budget = AfectacionPresupuestal::rows($this->incomeLines($line->incomeCode), $value, $year, $line->source, '', true);
            foreach ($budget as $row) {
                $rows[] = $income + ['section' => $this->section($line->costCenter, $row['account'], $line->source, $year)] + $row;
            }
            if ($budget === []) {
                $rows[] = $income + ['account' => '', 'value' => $value, 'year' => $year, 'source' => $line->source, 'product' => '', 'section' => '', 'medium' => 'CSF', 'expenseValidity' => 1];
            }
        }

        return $rows;
    }

    /**
     * Reemplaza las filas de un recaudo, dentro de la transacción de quien llama.
     *
     * @param  list<Fila>  $rows
     */
    public function write(int $number, array $rows): void
    {
        Query::execute($this->connection, 'DELETE FROM pptobienesyservicios WHERE idrecibo = ?', [(string) $number]);
        foreach ($rows as $row) {
            if ($row['account'] === '') {
                continue;
            }
            Query::execute(
                $this->connection,
                'INSERT INTO pptobienesyservicios (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, medio_pago, seccion_presupuestal, vigencia_gasto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$row['account'], (string) $number, $row['value'], $row['year'], $row['source'], $row['product'], $row['medium'], $row['section'], (string) $row['expenseValidity']],
            );
        }
    }

    /**
     * Las filas guardadas de un recaudo; ninguna si se guardó antes de que
     * afectara el presupuesto.
     *
     * @return list<Fila>
     */
    public function stored(int $number): array
    {
        return array_map(static fn (array $row): array => [
            'income' => '',
            'income_name' => '',
            'account' => (string) $row['cuenta'],
            'value' => (string) $row['valor'],
            'year' => (string) $row['vigencia'],
            'source' => (string) $row['fuente'],
            'product' => (string) $row['productoservicio'],
            'section' => (string) $row['seccion_presupuestal'],
            'medium' => (string) $row['medio_pago'],
            'expenseValidity' => (int) $row['vigencia_gasto'],
        ], Query::select($this->connection, 'SELECT * FROM pptobienesyservicios WHERE idrecibo = ? ORDER BY id', [(string) $number]));
    }

    /**
     * Las cuentas de la última vigencia del ingreso, con su porcentaje. Una
     * sola lleva todo el valor.
     *
     * @return list<array<string, mixed>>
     */
    private function incomeLines(string $income): array
    {
        $lines = Query::select(
            $this->connection,
            'SELECT cuentapres, cuenta_clasificadora, porcentaje FROM tesoingresos_ventas_det
              WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_ventas_det WHERE codigo = ?) ORDER BY id_det',
            [$income, $income],
        );

        return count($lines) === 1 ? [['porcentaje' => '100'] + $lines[0]] : $lines;
    }

    private function section(string $costCenter, string $account, string $source, string $year): string
    {
        $sections = array_map(strval(...), array_column(Query::select($this->connection, 'SELECT id_sp FROM centrocostos_seccionpresupuestal WHERE id_cc = ? ORDER BY id', [$costCenter]), 'id_sp'));
        if ($sections === []) {
            return (string) (Query::select($this->connection, 'SELECT id_sp FROM centrocostos_seccionpresupuestal ORDER BY id LIMIT 1')[0]['id_sp'] ?? '');
        }
        if (count($sections) > 1) {
            $budgeted = array_map(strval(...), array_column(Query::select(
                $this->connection,
                "SELECT seccion_presupuestal FROM ccpetinicialing WHERE cuenta = ? AND fuente = ? AND vigencia = ? AND valor <> 0
                 UNION SELECT seccion_presupuestal FROM ccpet_adiciones WHERE cuenta = ? AND fuente = ? AND vigencia = ? AND tipo_cuenta = 'I' AND estado = 'S'",
                [$account, $source, $year, $account, $source, $year],
            ), 'seccion_presupuestal'));

            return array_values(array_intersect($sections, $budgeted))[0] ?? $sections[0];
        }

        return $sections[0];
    }
}
