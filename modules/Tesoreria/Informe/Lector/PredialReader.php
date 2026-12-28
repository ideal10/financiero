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
 * El predial pagado con cada recibo de caja, una fila por vigencia liquidada.
 *
 * Los intereses van sin el descuento de intereses, como en el reporte anterior.
 * "Otros" es lo demás que se cobró o se descontó en la vigencia: papelería,
 * alumbrado y descuentos por pronto pago. Así cada fila suma su total.
 */
final readonly class PredialReader implements LectorInforme
{
    /**
     * Tres liquidaciones que el reporte anterior no contaba. Eran de una sola
     * entidad, pero las quitaba en todas: los números se repiten.
     */
    private const array EXCLUDED = ['u657666394_alcaldiarosa' => [568, 2737, 2620]];

    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $rows = $this->sources->select(
            "SELECT r.id_recibos, r.fecha, l.idpredial, l.codigocatastral, l.tercero, d.vigliquidada, d.avaluo, d.predial, d.bomberil, d.medioambiente, d.intpredial + d.intbomb + d.intmedioambiente AS intereses, d.totaliquidavig,
                    COALESCE(x.valor, 0) AS descuento_intereses
               FROM tesoreciboscaja r
              INNER JOIN tesoliquidapredial l ON l.idpredial = r.id_recaudo
              INNER JOIN tesoliquidapredial_det d ON d.idpredial = l.idpredial
               LEFT JOIN (SELECT id_predial, vigencia, SUM(descuentointpredial + descuentointbomberil + descuentointambiental) AS valor FROM tesoliquidapredial_desc GROUP BY id_predial, vigencia) x ON x.id_predial = d.idpredial AND x.vigencia = d.vigliquidada
              WHERE r.tipo = '1' AND r.estado NOT IN ('N', 'R') AND r.fecha BETWEEN ? AND ?
              ORDER BY r.fecha, r.id_recibos, d.vigliquidada",
            [$request->from, $request->until],
        );
        $this->sources->loadNames(array_map(static fn (object $row): string => (string) $row->tercero, $rows));
        $excluded = self::EXCLUDED[$this->sources->db->getDatabaseName()] ?? [];

        $lines = [];
        $byYear = [];
        foreach ($rows as $row) {
            $person = [(string) $row->tercero, $this->sources->name((string) $row->tercero)];
            if (in_array((int) $row->idpredial, $excluded, true) || ! $request->hasText((int) $row->id_recibos, (string) $row->codigocatastral, ...$person)) {
                continue;
            }
            $amounts = array_map(static fn (mixed $value): float => round((float) $value, 2), [$row->predial, $row->bomberil, $row->medioambiente, (float) $row->intereses - (float) $row->descuento_intereses]);
            $total = round((float) $row->totaliquidavig, 2);
            $amounts = [...$amounts, round($total - array_sum($amounts), 2) + 0.0, $total];
            $year = (string) $row->vigliquidada;
            $lines[] = [
                'cells' => [(int) $row->id_recibos, (string) $row->fecha, (string) $row->codigocatastral, ...$person, $year, round((float) $row->avaluo, 2), ...$amounts],
                'path' => DocumentoOrigen::ReciboCaja->path((int) $row->id_recibos),
            ];
            $byYear[] = [$year, 1, ...$amounts];
        }
        $amounts = array_map(static fn (string $title): array => ColumnaInforme::amount($title, pdf: 18.0), ['Predial', 'Bomberil', 'Ambiental', 'Intereses', 'Otros', 'Total']);

        return [
            TablaInforme::simple('detalle', 'Detalle', [
                ColumnaInforme::number('Recibo', 14.0),
                ColumnaInforme::date(),
                ColumnaInforme::code('Cédula catastral', 38.0, 30),
                ColumnaInforme::code('NIT o cédula', 20.0),
                ColumnaInforme::text('Contribuyente'),
                ColumnaInforme::code('Vigencia', 15.0, 10),
                ColumnaInforme::amount('Avalúo', false, 21.0),
                ...$amounts,
            ], $lines),
            TablaInforme::resumen('vigencias', 'Por vigencia', [ColumnaInforme::code('Vigencia', 30.0), ColumnaInforme::number('Registros', 30.0), ...array_map(static fn (string $title): array => ColumnaInforme::amount($title, pdf: 32.0), array_column($amounts, 'title'))], $byYear),
        ];
    }
}
