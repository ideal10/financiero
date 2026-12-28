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
 * Todos los pagos de Tesorería. Las reversiones (movimiento 401) no son un pago
 * aparte: el egreso que reversan sale como anulado.
 */
final readonly class PagosReader implements LectorInforme
{
    public const array TYPES = ['egreso' => 'Egreso', 'nomina' => 'Egreso de nómina', 'terceros' => 'Pago de recaudo a terceros', 'no-presupuestal' => 'Egreso no presupuestal'];

    /**
     * numero, fecha, documento, concepto, banco, cuentabanco, bruto, descuentos, neto y estado.
     * El egreso de nómina guarda lo descontado solo como la diferencia.
     */
    private const array QUERIES = [
        'egreso' => "SELECT id_egreso AS numero, fecha, tercero, concepto, banco, cuentabanco, valortotal AS bruto, retenciones AS descuentos, valorpago AS neto, estado
            FROM tesoegresos WHERE tipo_mov = '201' AND fecha BETWEEN ? AND ? ORDER BY fecha, id_egreso",
        'nomina' => "SELECT e.id_egreso AS numero, e.fecha, e.tercero, e.concepto, e.banco, e.cuentabanco, e.valortotal AS bruto, e.valortotal - e.valorpago AS descuentos, e.valorpago AS neto, e.estado, COALESCE(d.clase, 1) AS clase
            FROM tesoegresosnomina e
            LEFT JOIN (SELECT id_egreso, CASE WHEN SUM(tipo <> 'DS') = 0 THEN 3 WHEN SUM(tipo NOT IN ('SR', 'SE', 'PR', 'PE', 'FS', 'F', 'RE')) = 0 THEN 2 ELSE 1 END AS clase FROM tesoegresosnomina_det GROUP BY id_egreso) d ON d.id_egreso = e.id_egreso
            WHERE e.fecha BETWEEN ? AND ? ORDER BY e.fecha, e.id_egreso",
        'terceros' => "SELECT id_pago AS numero, fecha, tercero, concepto, banco, '' AS cuentabanco, valor AS bruto, 0 AS descuentos, valor AS neto, estado
            FROM tesopagoterceros WHERE fecha BETWEEN ? AND ? ORDER BY fecha, id_pago",
        'no-presupuestal' => "SELECT p.id_pago AS numero, p.fecha, p.tercero, p.concepto, p.banco, '' AS cuentabanco, p.valor AS bruto, COALESCE(r.valor, 0) AS descuentos, p.valor - COALESCE(r.valor, 0) AS neto, p.estado
            FROM tesopagotercerosvigant p LEFT JOIN (SELECT id_egreso, SUM(valor) AS valor FROM tesopagotercerosvigant_retenciones GROUP BY id_egreso) r ON r.id_egreso = p.id_pago
            WHERE p.fecha BETWEEN ? AND ? ORDER BY p.fecha, p.id_pago",
    ];

    /** Las tres pantallas del egreso de nómina, por la clase de su detalle. */
    private const array PAYROLL_SCREENS = [1 => 'empleados', 2 => 'planilla', 3 => 'descuentos'];

    /** Un documento sin banco no movió plata: los giros directos del SGP, p. ej. */
    private const string NO_ACCOUNT = 'Sin situación de fondos o sin cuenta';

    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $lines = [];
        $byPerson = [];
        $byAccount = [];
        foreach ($request->type === '' ? self::QUERIES : [$request->type => self::QUERIES[$request->type]] as $type => $sql) {
            $rows = $this->sources->select($sql, [$request->from, $request->until]);
            $this->sources->loadNames(array_map(static fn (object $row): string => (string) $row->tercero, $rows));
            foreach ($rows as $row) {
                $person = [(string) $row->tercero, $this->sources->name((string) $row->tercero)];
                $account = $this->sources->account(self::NO_ACCOUNT, (string) $row->cuentabanco, (string) $row->banco);
                $concept = FuentesInforme::clean($row->concepto);
                $amounts = [round((float) $row->bruto, 2), round((float) $row->descuentos, 2), round((float) $row->neto, 2)];
                if (($row->estado === 'S') === $request->isAnnulled()
                    || ($request->thirdParty !== '' && $request->thirdParty !== $person[0])
                    || ($request->account !== '' && $request->account !== $account->account)
                    || ($request->isOnly && $amounts[1] <= 0)
                    || ! $request->hasText((int) $row->numero, $concept, ...$person)) {
                    continue;
                }
                $lines[] = [
                    'cells' => [self::TYPES[$type], (int) $row->numero, (string) $row->fecha, ...$person, $concept, $account->label(), ...$amounts],
                    'path' => self::path($type, $row),
                ];
                $byPerson[] = [...$person, 1, ...$amounts];
                $byAccount[] = [$account->account, $account->name, 1, ...$amounts];
            }
        }
        $amounts = [ColumnaInforme::amount('Valor'), ColumnaInforme::amount('Retenciones y descuentos', pdf: 22.0), ColumnaInforme::amount('Pagado')];

        return [
            TablaInforme::simple('detalle', 'Detalle', [
                ColumnaInforme::text('Pago', 21.0, 26),
                ColumnaInforme::number('Número', 14.0),
                ColumnaInforme::date(),
                ColumnaInforme::code('NIT o cédula'),
                ColumnaInforme::text('Beneficiario', 34.0),
                ColumnaInforme::text('Concepto', excel: 55),
                ColumnaInforme::text('Cuenta bancaria', 32.0, 45),
                ...$amounts,
            ], $lines),
            TablaInforme::resumen('terceros', 'Por beneficiario', [ColumnaInforme::code('NIT o cédula', 28.0), ColumnaInforme::text('Beneficiario', excel: 60), ColumnaInforme::number('Pagos', 22.0), ...$amounts], $byPerson),
            TablaInforme::resumen('bancos', 'Por cuenta bancaria', [ColumnaInforme::code('Cuenta bancaria', 40.0, 24), ColumnaInforme::text('Banco', excel: 60), ColumnaInforme::number('Pagos', 22.0), ...$amounts], $byAccount),
        ];
    }

    private static function path(string $type, object $row): string
    {
        return match ($type) {
            'egreso' => DocumentoOrigen::Egreso->path((int) $row->numero),
            'terceros' => DocumentoOrigen::PagoTerceros->path((int) $row->numero),
            'no-presupuestal' => DocumentoOrigen::EgresoNoPresupuestal->path((int) $row->numero),
            default => '/tesoreria/pagos/nomina/'.self::PAYROLL_SCREENS[(int) $row->clase]."/ver/{$row->clase}/".(int) $row->numero,
        };
    }
}
