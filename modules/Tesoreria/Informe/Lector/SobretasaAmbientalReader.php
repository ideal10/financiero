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
 * La sobretasa ambiental de cada recibo de predial en presupuesto y en
 * contabilidad. Reemplaza dos reportes que hacían la misma comparación, uno
 * desde cada lado: aquí salen los recibos que la tienen en cualquiera de los dos.
 */
final readonly class SobretasaAmbientalReader implements LectorInforme
{
    private const string BUDGET_ACCOUNT = '1.1.01.01.014%';

    private const string LEDGER_ACCOUNT = '240719%';

    /** `comprobante_cab.tipo_comp` de los recibos de caja. */
    private const string VOUCHER_TYPE = '5';

    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $rows = $this->sources->select(
            "SELECT r.id_recibos, r.fecha, (SELECT l.tercero FROM tesoliquidapredial l WHERE l.idpredial = r.id_recaudo LIMIT 1) AS tercero,
                    (SELECT SUM(p.valor) FROM pptorecibocajappto p WHERE p.idrecibo = r.id_recibos AND p.cuenta LIKE ?) AS presupuesto,
                    (SELECT SUM(d.valcredito) FROM comprobante_det d WHERE d.tipo_comp = ? AND d.numerotipo = r.id_recibos AND d.cuenta LIKE ?) AS contabilidad
               FROM tesoreciboscaja r WHERE r.tipo = '1' AND r.estado NOT IN ('N', 'R') AND r.fecha BETWEEN ? AND ? ORDER BY r.fecha, r.id_recibos",
            [self::BUDGET_ACCOUNT, self::VOUCHER_TYPE, self::LEDGER_ACCOUNT, $request->from, $request->until],
        );
        $this->sources->loadNames(array_map(static fn (object $row): string => (string) $row->tercero, $rows));

        $lines = [];
        $byMonth = [];
        foreach ($rows as $row) {
            $budget = round((float) $row->presupuesto, 2);
            $ledger = round((float) $row->contabilidad, 2);
            $difference = round($budget - $ledger, 2) + 0.0;
            $person = [(string) $row->tercero, $this->sources->name((string) $row->tercero)];
            // El presupuesto se guarda en pesos y la contabilidad con centavos: menos de un peso no es una diferencia.
            if (($budget === 0.0 && $ledger === 0.0) || ($request->isOnly && abs($difference) < 1) || ! $request->hasText((int) $row->id_recibos, ...$person)) {
                continue;
            }
            $lines[] = ['cells' => [(int) $row->id_recibos, (string) $row->fecha, ...$person, $budget, $ledger, $difference], 'path' => DocumentoOrigen::ReciboCaja->path((int) $row->id_recibos)];
            $byMonth[] = [substr((string) $row->fecha, 0, 7), 1, $budget, $ledger, $difference];
        }
        $amounts = [ColumnaInforme::amount('Presupuesto', pdf: 34.0), ColumnaInforme::amount('Contabilidad', pdf: 34.0), ColumnaInforme::amount('Diferencia', pdf: 34.0)];

        return [
            TablaInforme::simple('detalle', 'Recibos', [ColumnaInforme::number('Recibo'), ColumnaInforme::date(), ColumnaInforme::code('NIT o cédula', 28.0), ColumnaInforme::text('Contribuyente', excel: 50), ...$amounts], $lines),
            TablaInforme::resumen('meses', 'Por mes', [ColumnaInforme::code('Mes', 60.0), ColumnaInforme::number('Recibos', 40.0), ...$amounts], $byMonth),
        ];
    }
}
