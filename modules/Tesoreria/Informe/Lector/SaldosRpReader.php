<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Presupuesto\SaldosRp\FilaSaldoRp;
use Modules\Presupuesto\SaldosRp\FiltrosSaldosRp;
use Modules\Presupuesto\SaldosRp\SaldosRpQuery;
use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;

/**
 * Lo que falta por obligar de cada RP: el mismo saldo del reporte de
 * Presupuesto, una fila por RP.
 */
final readonly class SaldosRpReader implements LectorInforme
{
    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $report = (new SaldosRpQuery($this->sources->db))->reporte(new FiltrosSaldosRp($request->from, $request->until, acumulado: true, conSaldo: $request->isOnly));
        $found = array_filter($report->filas, static fn (FilaSaldoRp $row): bool => ($request->thirdParty === '' || $request->thirdParty === $row->documento)
            && $request->hasText($row->rp, $row->contrato, $row->documento, $row->tercero, $row->concepto));
        $amounts = static fn (FilaSaldoRp $row): array => [$row->valor, $row->obligado, $row->saldo()];
        $columns = [ColumnaInforme::amount('Valor'), ColumnaInforme::amount('Obligado'), ColumnaInforme::amount('Saldo')];

        return [
            TablaInforme::simple('detalle', 'Registros presupuestales', [
                ColumnaInforme::code('RP', 18.0, 13),
                ColumnaInforme::date(),
                ColumnaInforme::code('CDP', 14.0, 11),
                ColumnaInforme::code('Contrato', 22.0),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Beneficiario', 40.0),
                ColumnaInforme::text('Concepto', excel: 60),
                ...$columns,
            ], array_values(array_map(static fn (FilaSaldoRp $row): array => [
                'cells' => ["{$row->vigencia}-{$row->rp}", $row->fecha, $row->cdp, $row->contrato, $row->documento, $row->tercero, FuentesInforme::clean($row->concepto), ...$amounts($row)],
                'path' => "/presupuesto/procesos/registro-presupuestal/ver/{$row->rp}?vigencia={$row->vigencia}",
            ], $found))),
            TablaInforme::resumen('terceros', 'Por beneficiario', [ColumnaInforme::code('NIT o cédula', 28.0), ColumnaInforme::text('Beneficiario', excel: 60), ColumnaInforme::number('RP', 22.0), ...$columns], array_map(static fn (FilaSaldoRp $row): array => [$row->documento, $row->tercero, 1, ...$amounts($row)], $found)),
        ];
    }
}
