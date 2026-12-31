<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Tesoreria\DeclaracionIca\ActividadesIca;
use Modules\Tesoreria\DeclaracionIca\ContribuyentesIca;
use Modules\Tesoreria\DeclaracionIca\ValoresDeclaracion;
use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;

/**
 * Lo recaudado de ICA, un renglón por recibo de caja, con lo que declaró el
 * contribuyente y sus actividades.
 *
 * Una declaración en cuotas tiene varios recibos: cada uno lleva la parte de lo
 * declarado que pagó. Repetir la declaración completa en cada recibo, como
 * antes, la contaba varias veces.
 */
final readonly class ActividadIcaReader implements LectorInforme
{
    private const string NO_ACTIVITY = 'Sin actividad';

    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $catalog = new ActividadesIca($this->sources->db);
        $found = $this->receipts($request);
        $activities = $catalog->of(array_map(static fn (object $row): int => (int) $row->id_industria, $found));
        $this->sources->loadNames(array_map(static fn (object $row): string => (string) $row->tercero, $found));

        $receipts = array_values(array_filter($found, function (object $row) use ($request, $activities): bool {
            $codes = array_column($activities[(int) $row->id_industria] ?? [], 'code');

            return ($request->concept === '' || in_array($request->concept, $codes, true))
                && $request->hasText((int) $row->id_recibos, (int) $row->id_industria, (string) $row->tercero, $this->sources->name((string) $row->tercero), ...$codes);
        }));
        $contacts = (new ContribuyentesIca($this->sources->db))->of(array_map(static fn (object $row): string => (string) $row->tercero, $receipts));

        $main = $detail = $full = $people = $months = $years = $byActivity = [];
        foreach ($receipts as $row) {
            $receipt = (int) $row->id_recibos;
            $number = (int) $row->id_industria;
            $received = round((float) $row->valor, 2);
            $document = (string) $row->tercero;
            $name = $this->sources->name($document);
            $year = (string) $row->ageliquidado;
            $own = $activities[$number] ?? [];
            $codes = implode(' - ', array_column($own, 'code'));
            $share = (int) $row->ncuotas > 1 && (float) $row->valortotal > 0 ? $received / (float) $row->valortotal : 1.0;
            $amounts = ValoresDeclaracion::fromRow($row)->share($share);
            $contact = $contacts[$document] ?? ContribuyentesIca::NO_DATA;
            $path = "/tesoreria/informes/informe-ica-actividad/declaraciones/ver/{$number}";

            $main[] = ['cells' => [$receipt, $row->fecha, $number, $year, $document, $name, $codes, $received], 'path' => $path];
            $detail[] = ['cells' => [
                $receipt, $name, $amounts->tax, $amounts->signs, $amounts->fire, $amounts->penalties, $amounts->interest, $amounts->nextAdvance - $amounts->previousAdvance + $amounts->voluntary,
                $amounts->withholdings, $amounts->exemptions, $amounts->discounts, $received,
            ], 'path' => $path];
            $full[] = ['cells' => [
                $receipt, $row->fecha, $number, $year, $contact['type'], $document, $name, $contact['address'], $contact['phone'], $codes,
                $received, $amounts->tax, $amounts->signs, $amounts->fire, $amounts->withholdings, $amounts->exemptions, $amounts->penalties,
                $amounts->interest, $amounts->discounts, $amounts->previousAdvance, $amounts->nextAdvance, $amounts->voluntary,
            ], 'path' => $path];
            $people[] = [$document, $name, 1, $received];
            $months[] = [substr((string) $row->fecha, 0, 7), 1, $received];
            $years[] = [$year === '' ? 'Sin año' : $year, 1, $received];
            foreach (self::split($own, $share, $received) as [$code, $income, $tax, $part]) {
                if ($request->concept === '' || $request->concept === $code) {
                    $byActivity[] = [$code, $income, $tax, $part];
                }
            }
        }
        $names = $catalog->names(array_values(array_unique(array_column($byActivity, 0))));
        $count = ColumnaInforme::number('Recibos', 20.0);
        $value = ColumnaInforme::amount('Recibido', pdf: 32.0);
        $narrow = static fn (string $title): array => ColumnaInforme::amount($title, pdf: 19.0);

        return [
            TablaInforme::simple('recibos', 'Por recibo', [
                ColumnaInforme::number('Recibo'),
                ColumnaInforme::date('Fecha de pago'),
                ColumnaInforme::number('Declaración', 20.0),
                ColumnaInforme::code('Año gravable', 16.0),
                ColumnaInforme::code('NIT o cédula', 24.0),
                ColumnaInforme::text('Contribuyente'),
                ColumnaInforme::code('Actividades (CIIU)', 44.0, 24),
                ColumnaInforme::amount('Recibido', pdf: 28.0),
            ], $main),
            TablaInforme::resumen('actividades', 'Por actividad', [
                ColumnaInforme::code('CIIU', 20.0),
                ColumnaInforme::text('Actividad', excel: 70),
                $count,
                ColumnaInforme::amount('Ingresos gravables', pdf: 34.0),
                ColumnaInforme::amount('Impuesto declarado', pdf: 32.0),
                $value,
            ], array_map(static fn (array $line): array => [$line[0], $names[$line[0]] ?? '', 1, $line[1], $line[2], $line[3]], $byActivity)),
            TablaInforme::simple('valores', 'Valores declarados', [
                ColumnaInforme::number('Recibo', 14.0),
                ColumnaInforme::text('Contribuyente'),
                $narrow('Industria y comercio'),
                $narrow('Avisos y tableros'),
                $narrow('Bomberil'),
                $narrow('Sanciones'),
                $narrow('Intereses'),
                $narrow('Anticipos y pago voluntario'),
                $narrow('(-) Retenciones'),
                $narrow('(-) Exención y saldo a favor'),
                $narrow('(-) Descuentos'),
                $narrow('Recibido'),
            ], $detail),
            TablaInforme::resumen('contribuyentes', 'Por contribuyente', [ColumnaInforme::code('NIT o cédula', 30.0), ColumnaInforme::text('Contribuyente', excel: 60), $count, $value], $people),
            TablaInforme::resumen('meses', 'Por mes', [ColumnaInforme::code('Mes', 60.0), $count, $value], $months),
            TablaInforme::resumen('anios', 'Por año gravable', [ColumnaInforme::code('Año gravable', 60.0), $count, $value], $years),
            TablaInforme::simple('completo', 'Todos los datos', [
                ColumnaInforme::number('Recibo'),
                ColumnaInforme::date('Fecha de pago'),
                ColumnaInforme::number('Declaración'),
                ColumnaInforme::code('Año gravable'),
                ColumnaInforme::text('Tipo de documento', excel: 22),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Contribuyente', excel: 50),
                ColumnaInforme::text('Dirección'),
                ColumnaInforme::code('Teléfono'),
                ColumnaInforme::code('Actividades (CIIU)', excel: 24),
                ColumnaInforme::amount('Recibido'),
                ColumnaInforme::amount('Industria y comercio'),
                ColumnaInforme::amount('Avisos y tableros'),
                ColumnaInforme::amount('Bomberil'),
                ColumnaInforme::amount('Retenciones'),
                ColumnaInforme::amount('Exención y saldo a favor'),
                ColumnaInforme::amount('Sanciones'),
                ColumnaInforme::amount('Intereses'),
                ColumnaInforme::amount('Descuentos'),
                ColumnaInforme::amount('Anticipo año anterior'),
                ColumnaInforme::amount('Anticipo año siguiente'),
                ColumnaInforme::amount('Pago voluntario'),
            ], $full, hasPdf: false),
        ];
    }

    /**
     * Lo recibido va sin el mayor valor pagado, que no es del impuesto.
     *
     * @return list<object>
     */
    private function receipts(ConsultaInforme $request): array
    {
        return $this->sources->select(
            "SELECT d.*, r.id_recibos, r.fecha, r.valor - IF(r.ajuste_tipo = 'mayor', r.ajuste_valor, 0) AS valor, i.id_industria, i.ageliquidado, i.tercero, i.valortotal, i.ncuotas
               FROM tesoreciboscaja r
               INNER JOIN tesoindustria i ON i.id_industria = r.id_recaudo AND i.tipo_mov <> '401'
               LEFT JOIN tesoindustria_det d ON d.id_industria = i.id_industria
              WHERE r.tipo = '2' AND r.estado NOT IN ('N', 'R') AND r.fecha BETWEEN ? AND ?".($request->thirdParty === '' ? '' : ' AND i.tercero = ?').'
              ORDER BY r.fecha, r.id_recibos',
            array_values(array_filter([$request->from, $request->until, $request->thirdParty], static fn (string $value): bool => $value !== '')),
        );
    }

    /**
     * Reparte lo recibido entre las actividades según el impuesto de cada una; si
     * ninguna lo tiene, según su ingreso, o por partes iguales. La última se lleva
     * el redondeo.
     *
     * @param  list<array{code: string, rate: float, income: float, tax: float}>  $activities
     * @return list<array{string, float, float, float}>  código, ingreso, impuesto y recibido
     */
    private static function split(array $activities, float $share, float $received): array
    {
        if ($activities === []) {
            return [[self::NO_ACTIVITY, 0.0, 0.0, $received]];
        }
        $weights = array_column($activities, 'tax');
        if (array_sum($weights) <= 0) {
            $weights = array_column($activities, 'income');
        }
        if (array_sum($weights) <= 0) {
            $weights = array_fill(0, count($activities), 1.0);
        }
        $lines = [];
        $left = $received;
        foreach ($activities as $i => $activity) {
            $part = $i === count($activities) - 1 ? round($left, 2) : round($received * $weights[$i] / array_sum($weights), 2);
            $left -= $part;
            $lines[] = [$activity['code'], round($activity['income'] * $share, 2), round($activity['tax'] * $share, 2), $part];
        }

        return $lines;
    }
}
