<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe\Lector;

use Modules\Tesoreria\DeclaracionRetenciones\DocumentoOrigen;
use Modules\Tesoreria\Egreso\PagosSql;
use Modules\Tesoreria\Informe\ColumnaInforme;
use Modules\Tesoreria\Informe\ConsultaInforme;
use Modules\Tesoreria\Informe\FuentesInforme;
use Modules\Tesoreria\Informe\LectorInforme;
use Modules\Tesoreria\Informe\TablaInforme;

/**
 * Las obligaciones del rango y lo que falta por pagar de cada una con los
 * egresos hechos hasta la fecha final.
 *
 * Una obligación en estado P sin ningún egreso se pagó antes de que el sistema
 * los guardara: no se debe nada.
 */
final readonly class CuentasPorPagarReader implements LectorInforme
{
    public const array SITUATIONS = ['por-pagar' => 'Por pagar', 'pagadas' => 'Pagadas', 'todas' => 'Por pagar y pagadas', 'reversadas' => 'Reversadas', 'anuladas' => 'Anuladas'];

    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $rows = $this->sources->select(
            "SELECT o.id_orden, o.fecha, o.vigencia, o.id_rp, o.tercero, o.conceptorden, o.valorpagar, o.valorretenciones, o.estado,
                    IF(o.estado = 'P' AND NOT EXISTS (SELECT 1 FROM tesoegresos e WHERE e.id_orden = o.id_orden AND e.tipo_mov = '201' AND e.estado NOT IN ('N', 'R')), 0, ".PagosSql::saldo('o', $request->until).") AS saldo
               FROM tesoordenpago o WHERE o.tipo_mov = '201' AND o.fecha BETWEEN ? AND ? ORDER BY o.fecha, o.id_orden",
            [$request->from, $request->until],
        );
        $reversals = $this->reversals($request);
        $this->sources->loadNames(array_map(static fn (object $row): string => (string) $row->tercero, [...$rows, ...$reversals]));

        $lines = [];
        $byPerson = [];
        foreach ($rows as $row) {
            $isCancelled = in_array($row->estado, ['R', 'N'], true);
            $value = round((float) $row->valorpagar, 2);
            $balance = $isCancelled ? 0.0 : max(0.0, round((float) $row->saldo, 2));
            $matches = match ($request->status) {
                'por-pagar' => ! $isCancelled && $balance > 0,
                'pagadas' => ! $isCancelled && $balance === 0.0,
                'todas' => ! $isCancelled,
                'reversadas' => $row->estado === 'R',
                default => $row->estado === 'N',
            };
            $person = [(string) $row->tercero, $this->sources->name((string) $row->tercero)];
            $concept = FuentesInforme::clean($row->conceptorden);
            if (! $matches || ! $this->isWanted($request, (int) $row->id_orden, $person, $concept)) {
                continue;
            }
            $amounts = [$value, round((float) $row->valorretenciones, 2), $isCancelled ? 0.0 : round($value - $balance, 2), $balance];
            $lines[] = [
                'cells' => [(int) $row->id_orden, (string) $row->fecha, "{$row->vigencia}-{$row->id_rp}", ...$person, $concept, ...$amounts],
                'path' => DocumentoOrigen::Obligacion->path((int) $row->id_orden),
            ];
            $byPerson[] = [...$person, 1, ...$amounts];
        }

        $reversed = [];
        foreach ($reversals as $row) {
            $person = [(string) $row->tercero, $this->sources->name((string) $row->tercero)];
            $concept = FuentesInforme::clean($row->conceptorden);
            if ($this->isWanted($request, (int) $row->id_orden, $person, $concept)) {
                $reversed[] = ['cells' => [(int) $row->id_orden, (string) $row->fecha, ...$person, $concept, (string) $row->user, round((float) $row->valor, 2)], 'path' => DocumentoOrigen::Obligacion->path((int) $row->id_orden)];
            }
        }
        $amounts = [ColumnaInforme::amount('Valor'), ColumnaInforme::amount('Retenciones', pdf: 22.0), ColumnaInforme::amount('Pagado'), ColumnaInforme::amount('Saldo')];

        return [
            TablaInforme::simple('detalle', 'Obligaciones', [
                ColumnaInforme::number('Obligación'),
                ColumnaInforme::date(),
                ColumnaInforme::code('RP', 18.0, 13),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Beneficiario', 38.0),
                ColumnaInforme::text('Concepto', excel: 60),
                ...$amounts,
            ], $lines),
            TablaInforme::resumen('terceros', 'Por beneficiario', [ColumnaInforme::code('NIT o cédula', 28.0), ColumnaInforme::text('Beneficiario', excel: 60), ColumnaInforme::number('Obligaciones', 24.0), ...$amounts], $byPerson),
            TablaInforme::simple('reversiones', 'Reversiones del periodo', [
                ColumnaInforme::number('Obligación'),
                ColumnaInforme::date('Fecha de reversión'),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Beneficiario', 55.0),
                ColumnaInforme::text('Concepto', excel: 60),
                ColumnaInforme::code('Usuario', 28.0),
                ColumnaInforme::amount('Reversado'),
            ], $reversed),
        ];
    }

    /**
     * Las reversiones hechas en el rango, sean de una obligación de esas fechas
     * o de antes. Las nuevas no guardan líneas propias: reversan toda la obligación.
     *
     * @return list<object>
     */
    private function reversals(ConsultaInforme $request): array
    {
        return $this->sources->select(
            "SELECT o.id_orden, o.fecha, o.tercero, o.conceptorden, o.user, COALESCE(NULLIF((SELECT SUM(d.valor) FROM tesoordenpago_det d WHERE d.id_orden = o.id_orden AND d.tipo_mov = '401'), 0),
                    (SELECT u.valorpagar FROM tesoordenpago u WHERE u.id_orden = o.id_orden AND u.tipo_mov = '201' LIMIT 1), 0) AS valor
               FROM tesoordenpago o WHERE o.tipo_mov = '401' AND o.fecha BETWEEN ? AND ? ORDER BY o.fecha, o.id_orden",
            [$request->from, $request->until],
        );
    }

    /**
     * @param  array{string, string}  $person
     */
    private function isWanted(ConsultaInforme $request, int $number, array $person, string $concept): bool
    {
        return ($request->thirdParty === '' || $request->thirdParty === $person[0]) && $request->hasText($number, $concept, ...$person);
    }
}
