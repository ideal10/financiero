<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Tesoreria\DeclaracionRetenciones\DocumentoOrigen;
use Modules\Tesoreria\DeclaracionRetenciones\Movimiento;
use Modules\Tesoreria\DeclaracionRetenciones\MovimientosDeclarados;
use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;

/**
 * Los documentos de cada retención, con el RP de su obligación y la cuenta de
 * donde se pagó. La base solo se suma dentro de una retención: la misma
 * obligación es base de varias.
 */
final readonly class RetencionesDetalladoReader implements LectorInforme
{
    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $found = (new RetencionesInforme($this->sources))->read($request);
        $rps = $this->rps($found->movements);
        $sums = static fn (array $movements): array => [MovimientosDeclarados::sum($movements, 'base'), MovimientosDeclarados::sum($movements, 'value')];

        $groups = array_map(fn (array $group): array => [
            'title' => $group['concept']->label(),
            'rows' => array_map(fn (Movimiento $movement): array => [
                'cells' => [
                    $movement->source->label(),
                    $movement->number,
                    $movement->date,
                    $rps[$movement->source->name][$movement->number] ?? '',
                    $movement->thirdParty,
                    $this->sources->name($movement->thirdParty),
                    FuentesInforme::clean($movement->detail),
                    $movement->account->label(),
                    $movement->base,
                    $movement->value,
                ],
                'path' => $movement->source->path($movement->number),
            ], $group['movements']),
            'totals' => $sums($group['movements']),
        ], $found->byConcept());
        $people = array_map(fn (Movimiento $movement): array => [$movement->thirdParty, $this->sources->name($movement->thirdParty), $movement->concept->label(), 1, $movement->base, $movement->value], $found->movements);
        $amounts = [ColumnaInforme::amount('Base', false), ColumnaInforme::amount('Retenido')];

        return [
            new TablaInforme('detalle', 'Por retención', [
                ColumnaInforme::text('Documento', 20.0, 24),
                ColumnaInforme::number('Número', 14.0),
                ColumnaInforme::date(),
                ColumnaInforme::code('RP', 18.0, 13),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Beneficiario', 40.0),
                ColumnaInforme::text('Concepto', excel: 60),
                ColumnaInforme::text('Cuenta bancaria', 34.0, 45),
                ...$amounts,
            ], $groups, [$found->value()]),
            TablaInforme::resumen('terceros', 'Por beneficiario', [
                ColumnaInforme::code('NIT o cédula', 26.0),
                ColumnaInforme::text('Beneficiario', 80.0, 45),
                ColumnaInforme::text('Retención', excel: 50),
                ColumnaInforme::number('Retenciones', 22.0),
                ...$amounts,
            ], $people),
        ];
    }

    /**
     * El RP de las obligaciones y de los egresos, "vigencia-número".
     *
     * @param  list<Movimiento>  $movements
     * @return array<string, array<int, string>>  DocumentoOrigen::$name => número => RP
     */
    private function rps(array $movements): array
    {
        $rps = [];
        foreach ([
            DocumentoOrigen::Obligacion->name => "SELECT o.id_orden AS numero, o.vigencia, o.id_rp FROM tesoordenpago o WHERE o.tipo_mov = '201' AND o.id_orden IN (%s)",
            DocumentoOrigen::Egreso->name => "SELECT e.id_egreso AS numero, o.vigencia, o.id_rp FROM tesoegresos e INNER JOIN tesoordenpago o ON o.id_orden = e.id_orden AND o.tipo_mov = '201' WHERE e.tipo_mov = '201' AND e.id_egreso IN (%s)",
        ] as $source => $sql) {
            $numbers = array_values(array_unique(array_column(array_filter($movements, static fn (Movimiento $movement): bool => $movement->source->name === $source), 'number')));
            foreach (array_chunk($numbers, 500) as $chunk) {
                foreach ($this->sources->select(sprintf($sql, implode(', ', array_fill(0, count($chunk), '?'))), $chunk) as $row) {
                    $rps[$source][(int) $row->numero] = "{$row->vigencia}-{$row->id_rp}";
                }
            }
        }

        return $rps;
    }
}
