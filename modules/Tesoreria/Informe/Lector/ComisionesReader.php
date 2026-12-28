<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Tesoreria\DeclaracionRetenciones\DocumentoOrigen;
use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;

/**
 * Las obligaciones marcadas como comisión y lo que se ha legalizado y devuelto
 * de cada una hasta la fecha final.
 */
final readonly class ComisionesReader implements LectorInforme
{
    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $rows = $this->sources->select(
            "SELECT o.id_orden, o.fecha, o.tercero, o.conceptorden, o.valorpagar FROM tesoordenpago o
              WHERE o.tipo_mov = '201' AND o.estado NOT IN ('R', 'N') AND o.fecha BETWEEN ? AND ?
                AND EXISTS (SELECT 1 FROM tesoordenpago_comision c WHERE c.orden_id = o.id_orden AND c.comision = 'S')
              ORDER BY o.fecha, o.id_orden",
            [$request->from, $request->until],
        );
        $this->sources->loadNames(array_map(static fn (object $row): string => (string) $row->tercero, $rows));
        $settled = $this->settled($request->until);

        $lines = [];
        $movements = [];
        foreach ($rows as $row) {
            $order = (int) $row->id_orden;
            $own = $settled[$order] ?? [];
            $legalized = self::sum($own, 'legalizacion');
            $returned = self::sum($own, 'devolucion');
            $value = round((float) $row->valorpagar, 2);
            $pending = max(0.0, round($value - $legalized - $returned, 2));
            $person = [(string) $row->tercero, $this->sources->name((string) $row->tercero)];
            $concept = FuentesInforme::clean($row->conceptorden);
            if (($request->thirdParty !== '' && $request->thirdParty !== $person[0]) || ($request->isOnly && $pending === 0.0) || ! $request->hasText($order, $concept, ...$person)) {
                continue;
            }
            $lines[] = ['cells' => [$order, (string) $row->fecha, ...$person, $concept, $value, $legalized, $returned, $pending], 'path' => DocumentoOrigen::Obligacion->path($order)];
            foreach ($own as $movement) {
                $isReturn = $movement->clase === 'devolucion';
                $movements[] = [
                    'cells' => [$isReturn ? 'Devolución' : 'Legalización', (int) $movement->numero, (string) $movement->fecha, $order, ...$person, FuentesInforme::clean($movement->detalle), round((float) $movement->valor, 2)],
                    'path' => '/tesoreria/pagos/'.($isReturn ? 'devolucion' : 'legalizacion')."-comision/ver/{$movement->numero}",
                ];
            }
        }

        return [
            TablaInforme::simple('detalle', 'Comisiones', [
                ColumnaInforme::number('Obligación'),
                ColumnaInforme::date(),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Beneficiario', 40.0),
                ColumnaInforme::text('Concepto', excel: 60),
                ColumnaInforme::amount('Valor'),
                ColumnaInforme::amount('Legalizado'),
                ColumnaInforme::amount('Devuelto'),
                ColumnaInforme::amount('Pendiente'),
            ], $lines),
            TablaInforme::simple('movimientos', 'Legalizaciones y devoluciones', [
                ColumnaInforme::text('Movimiento', 26.0, 18),
                ColumnaInforme::number('Número'),
                ColumnaInforme::date(),
                ColumnaInforme::number('Obligación'),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Beneficiario', 55.0),
                ColumnaInforme::text('Detalle', excel: 60),
                ColumnaInforme::amount('Valor'),
            ], $movements),
        ];
    }

    /**
     * @return array<int, list<object>>  las legalizaciones y devoluciones vigentes de cada obligación
     */
    private function settled(string $until): array
    {
        $settled = [];
        foreach ($this->sources->select(
            "SELECT 'legalizacion' AS clase, consecutivo AS numero, fecha, cod_obligacion, detalle, valor_legalizacion AS valor FROM teso_legalizacion WHERE estado = 'S' AND fecha <= ?
              UNION ALL
             SELECT 'devolucion', id, fecha, cod_obligacion, detalle, valor_devolucion FROM teso_devolucion_comision WHERE estado = 'S' AND fecha <= ?
              ORDER BY fecha, numero",
            [$until, $until],
        ) as $row) {
            $settled[(int) $row->cod_obligacion][] = $row;
        }

        return $settled;
    }

    /**
     * @param  list<object>  $movements
     */
    private static function sum(array $movements, string $kind): float
    {
        return round(array_sum(array_map(static fn (object $row): float => $row->clase === $kind ? (float) $row->valor : 0.0, $movements)), 2);
    }
}
