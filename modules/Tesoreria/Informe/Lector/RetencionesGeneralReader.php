<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Tesoreria\DeclaracionRetenciones\ConceptoDeclarado;
use Modules\Tesoreria\DeclaracionRetenciones\Movimiento;
use Modules\Tesoreria\DeclaracionRetenciones\MovimientosDeclarados;
use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;

/**
 * Cuánto se retuvo por cada retención. Sin la casilla salen todas las activas,
 * también las que no tienen valor, como en el informe anterior.
 *
 * La base no se suma entre retenciones: la misma obligación es base de varias.
 */
final readonly class RetencionesGeneralReader implements LectorInforme
{
    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $found = (new RetencionesInforme($this->sources))->read($request);
        $movements = array_column(array_map(static fn (array $group): array => [$group['concept']->key(), $group['movements']], $found->byConcept()), 1, 0);
        $concepts = $request->isOnly ? array_filter($found->concepts, static fn (ConceptoDeclarado $concept): bool => isset($movements[$concept->key()])) : $found->concepts;

        $line = static fn (string $label, Movimiento $movement): array => [$label, 1, $movement->value];
        $destinations = array_map(static fn (Movimiento $movement): array => $line($movement->concept->destinationLabel(), $movement), $found->movements);
        $months = array_map(static fn (Movimiento $movement): array => $line(substr($movement->date, 0, 7), $movement), $found->movements);
        $count = ColumnaInforme::number('Retenciones', 24.0);
        $value = ColumnaInforme::amount('Retenido', pdf: 32.0);

        return [
            TablaInforme::simple('retenciones', 'Por retención', [
                ColumnaInforme::code('Código', 20.0, 12),
                ColumnaInforme::text('Retención', excel: 60),
                ColumnaInforme::text('Destino', 50.0, 28),
                $count,
                ColumnaInforme::amount('Base', false, 32.0),
                $value,
            ], array_map(static function (ConceptoDeclarado $concept) use ($movements, $request): array {
                $own = $movements[$concept->key()] ?? [];

                return [
                    'cells' => [$concept->key(), $concept->name, $concept->destinationLabel(), count($own), MovimientosDeclarados::sum($own, 'base'), MovimientosDeclarados::sum($own, 'value')],
                    'path' => '/tesoreria/informes/retenciones/detallado?'.http_build_query(array_filter([
                        'fecha_inicial' => $request->from,
                        'fecha_final' => $request->until,
                        'concepto' => $concept->key(),
                        'tipo' => $request->type,
                        'estado' => $request->status,
                        'tercero' => $request->thirdParty,
                        'texto' => $request->text,
                    ])),
                ];
            }, array_values($concepts))),
            TablaInforme::resumen('destinos', 'Por destino', [ColumnaInforme::text('Destino', excel: 40), $count, $value], $destinations),
            TablaInforme::resumen('meses', 'Por mes', [ColumnaInforme::code('Mes', 60.0), $count, $value], $months),
        ];
    }
}
