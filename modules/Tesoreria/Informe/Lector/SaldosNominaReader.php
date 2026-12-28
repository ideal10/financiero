<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;

/**
 * Los rubros de la nómina aprobada y lo que falta por pagar de cada uno.
 *
 * Hay dos clases de nómina. Hasta 2025 sus rubros están en
 * `humnom_presupuestal` y el egreso apunta a la nómina. Desde 2026 cada nómina
 * viene de una solicitud y se aprueba por beneficiario
 * (`humnomina_aprobado.id_solicitud` > 0): los rubros son los de su RP y el
 * egreso (`version` 1) apunta a la aprobación. Las de enero de 2026 cambiaron
 * de número después de pagarse; sus egresos se reconocen por la descripción,
 * que copian de la aprobación.
 *
 * Hay egresos sin rubro, o con uno que no está en el RP. Se aplican a los
 * rubros con saldo de la misma orden: si no, saldría como deuda algo ya pagado.
 */
final readonly class SaldosNominaReader implements LectorInforme
{
    /** Las líneas del egreso que se le descontaron al empleado: ya están en lo devengado. */
    private const string EMPLOYEE_DISCOUNTS = "'SE', 'PE', 'DS', 'RE', 'FS'";

    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $dates = [$request->from, $request->until];
        $rows = [
            ...$this->sources->select(
                "SELECT 0 AS id_aprob, '' AS descripcion, t.id_nom, n.fecha, '' AS tercero, t.cuenta, t.fuente, t.indicador, t.bpin, t.seccion_presupuestal AS seccion, SUM(t.valor) AS valor
                   FROM humnom_presupuestal t INNER JOIN humnomina n ON n.id_nom = t.id_nom
                  WHERE t.estado = 'P' AND n.fecha BETWEEN ? AND ?
                  GROUP BY t.id_nom, n.fecha, t.cuenta, t.fuente, t.indicador, t.bpin, t.seccion_presupuestal ORDER BY t.id_nom, t.cuenta",
                $dates,
            ),
            // Un movimiento 401 o 402 del RP le quita valor al rubro.
            ...$this->sources->select(
                "SELECT a.id_aprob, a.descripcion, a.id_nom, a.fecha, a.tercero, d.cuenta, d.fuente, d.indicador_producto AS indicador, d.bpim AS bpin, d.seccion_presupuestal AS seccion, SUM(IF(d.tipo_mov LIKE '4%', -d.valor, d.valor)) AS valor
                   FROM humnomina_aprobado a INNER JOIN ccpetrp_detalle d ON d.consvigencia = a.id_rp AND d.vigencia = a.vigencia
                  WHERE a.estado = 'S' AND a.id_solicitud > 0 AND a.tipo_mov = '201' AND a.fecha BETWEEN ? AND ?
                  GROUP BY a.id_aprob, a.descripcion, a.id_nom, a.fecha, a.tercero, d.cuenta, d.fuente, d.indicador_producto, d.bpim, d.seccion_presupuestal ORDER BY a.id_aprob, d.cuenta",
                $dates,
            ),
        ];
        $this->sources->loadNames(array_map(static fn (object $row): string => (string) $row->tercero, $rows));
        $payments = $this->payments($rows, $request->until);

        $lines = [];
        $byPayroll = [];
        foreach ($rows as $i => $row) {
            $value = round((float) $row->valor, 2);
            $payment = $payments[$i];
            $balance = round($value - $payment, 2) + 0.0;
            $person = [(string) $row->tercero, $row->tercero === '' ? 'Toda la nómina' : $this->sources->name((string) $row->tercero)];
            $line = [(string) $row->cuenta, (string) $row->fuente, (string) $row->indicador, (string) $row->bpin];
            // Los pesos que sobran o faltan por redondeo no son una deuda.
            if (($request->isOnly && abs($balance) <= 1) || ! $request->hasText((int) $row->id_nom, ...$line, ...$person)) {
                continue;
            }
            $lines[] = ['cells' => [(int) $row->id_nom, (string) $row->fecha, ...$person, ...$line, $value, $payment, $balance], 'path' => ''];
            $byPayroll[] = [(string) $row->id_nom, 1, $value, $payment, $balance];
        }
        $amounts = [ColumnaInforme::amount('Valor'), ColumnaInforme::amount('Pagado'), ColumnaInforme::amount('Saldo')];

        return [
            TablaInforme::simple('detalle', 'Rubros', [
                ColumnaInforme::number('Nómina', 14.0),
                ColumnaInforme::date(),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Beneficiario'),
                ColumnaInforme::code('Rubro', 37.0, 26),
                ColumnaInforme::code('Fuente', 24.0, 20),
                ColumnaInforme::code('Indicador', 18.0, 14),
                ColumnaInforme::code('BPIN', 26.0, 18),
                ...$amounts,
            ], $lines),
            TablaInforme::resumen('nominas', 'Por nómina', [ColumnaInforme::code('Nómina', 60.0), ColumnaInforme::number('Rubros', 40.0), ...$amounts], $byPayroll),
        ];
    }

    /**
     * Lo pagado de cada rubro hasta una fecha.
     *
     * @param  list<object>  $rows
     * @return array<int, float>  por la posición de la fila
     */
    private function payments(array $rows, string $until): array
    {
        $orders = [];
        foreach ($rows as $i => $row) {
            if ((int) $row->id_aprob === 0) {
                $orders["nomina {$row->id_nom}"][] = $i;
            } else {
                $orders["aprobacion {$row->id_aprob}"][] = $i;
                $orders['descripcion '.FuentesInforme::clean($row->descripcion)][] = $i;
            }
        }
        $paid = array_fill(0, count($rows), 0.0);
        $pending = [];
        foreach ($this->disbursed($until) as [$order, $line, $value]) {
            $own = $orders[$order] ?? [];
            $same = array_values(array_filter($own, static fn (int $i): bool => self::line($rows[$i]) === $line));
            if (count($same) === 1) {
                $paid[$same[0]] = round($paid[$same[0]] + $value, 2);
            } elseif ($own !== []) {
                $pending[] = [$same === [] ? $own : $same, $value];
            }
        }
        foreach ($pending as [$targets, $value]) {
            foreach ($targets as $i) {
                $part = min($value, max(0.0, round((float) $rows[$i]->valor - $paid[$i], 2)));
                $paid[$i] = round($paid[$i] + $part, 2);
                $value = round($value - $part, 2);
            }
        }

        return $paid;
    }

    /**
     * Lo que pagaron los egresos de nómina, por orden y rubro. La orden es la de
     * la línea: hay planillas cuyo encabezado trae otra.
     *
     * @return list<array{string, string, float}>
     */
    private function disbursed(string $until): array
    {
        return array_map(static fn (object $row): array => [
            match (true) {
                (int) $row->version === 0 => "nomina {$row->orden}",
                $row->id_aprob !== null => "aprobacion {$row->id_aprob}",
                default => 'descripcion '.FuentesInforme::clean($row->concepto),
            },
            self::line($row),
            round((float) $row->valor, 2),
        ], $this->sources->select(
            "SELECT e.version, a.id_aprob, IF(e.version <> 0 AND a.id_aprob IS NULL, e.concepto, '') AS concepto, d.id_orden AS orden, d.cuentap AS cuenta, d.fuente, d.indicador_producto AS indicador, d.bpin, d.seccion_presupuestal AS seccion, SUM(d.valordevengado) AS valor
               FROM tesoegresosnomina_det d INNER JOIN tesoegresosnomina e ON e.id_egreso = d.id_egreso
               LEFT JOIN humnomina_aprobado a ON a.id_aprob = d.id_orden AND a.tipo_mov = '201' AND a.id_solicitud > 0
              WHERE e.estado NOT IN ('N', 'R') AND e.fecha <= ? AND d.tipo NOT IN (".self::EMPLOYEE_DISCOUNTS.')
              GROUP BY 1, 2, 3, d.id_orden, d.cuentap, d.fuente, d.indicador_producto, d.bpin, d.seccion_presupuestal ORDER BY d.id_orden, d.cuentap',
            [$until],
        ));
    }

    private static function line(object $row): string
    {
        return implode('|', [$row->cuenta, $row->fuente, $row->indicador, $row->bpin, $row->seccion]);
    }
}
