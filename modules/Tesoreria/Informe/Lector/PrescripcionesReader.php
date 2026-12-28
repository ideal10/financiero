<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;

/**
 * Las vigencias de predial prescritas y lo que valía su impuesto con la tarifa
 * de ese año. La sobretasa bomberil usa la tarifa del predio o, si no tiene, la
 * última parametrizada, como en el reporte anterior.
 */
final readonly class PrescripcionesReader implements LectorInforme
{
    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $defaultRate = (float) ($this->sources->select("SELECT porcentaje FROM tesoingresos_predial_det WHERE codigo = '01' AND modulo = '4' AND estado = 'S' AND concepto = '26' ORDER BY vigencia DESC LIMIT 1")[0]->porcentaje ?? 0);
        $lines = [];
        $byYear = [];
        foreach ($this->sources->select(
            "SELECT p.id, p.fecha, p.resolucion, p.cedulacatastral, d.vigencia, d.avaluo,
                    (SELECT a.tasa FROM tesoprediosavaluos a WHERE a.vigencia = d.vigencia AND a.codigocatastral = p.cedulacatastral LIMIT 1) AS tasa,
                    (SELECT a.tasa_bomberil FROM tesoprediosavaluos a WHERE a.vigencia = d.vigencia AND a.codigocatastral = p.cedulacatastral LIMIT 1) AS tasa_bomberil,
                    (SELECT q.direccion FROM tesopredios q WHERE q.cedulacatastral = p.cedulacatastral LIMIT 1) AS direccion
               FROM tesoprescripciones p INNER JOIN tesoprescripciones_det d ON d.id = p.id
              WHERE p.estado NOT IN ('', 'N') AND p.fecha BETWEEN ? AND ? ORDER BY p.id, d.vigencia",
            [$request->from, $request->until],
        ) as $row) {
            $address = FuentesInforme::clean($row->direccion);
            if (! $request->hasText((string) $row->resolucion, (string) $row->cedulacatastral, $address)) {
                continue;
            }
            $tax = round((float) $row->avaluo * (float) $row->tasa / 1000, 2);
            $fire = round($tax * ((float) $row->tasa_bomberil > 0 ? (float) $row->tasa_bomberil : $defaultRate) / 100, 2);
            $amounts = [$tax, $fire, round($tax + $fire, 2)];
            $lines[] = ['cells' => [(int) $row->id, (string) $row->fecha, (string) $row->resolucion, (string) $row->cedulacatastral, $address, (string) $row->vigencia, round((float) $row->avaluo, 2), ...$amounts], 'path' => ''];
            $byYear[] = [(string) $row->vigencia, 1, ...$amounts];
        }
        $amounts = [ColumnaInforme::amount('Predial'), ColumnaInforme::amount('Bomberil'), ColumnaInforme::amount('Total')];

        return [
            TablaInforme::simple('detalle', 'Detalle', [
                ColumnaInforme::number('Número'),
                ColumnaInforme::date(),
                ColumnaInforme::code('Resolución', 28.0, 20),
                ColumnaInforme::code('Cédula catastral', 48.0, 30),
                ColumnaInforme::text('Dirección'),
                ColumnaInforme::code('Vigencia', 16.0, 10),
                ColumnaInforme::amount('Avalúo', false),
                ...$amounts,
            ], $lines),
            TablaInforme::resumen('vigencias', 'Por vigencia', [ColumnaInforme::code('Vigencia', 60.0), ColumnaInforme::number('Registros', 40.0), ...$amounts], $byYear),
        ];
    }
}
