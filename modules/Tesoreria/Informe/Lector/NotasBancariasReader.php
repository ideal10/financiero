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
 * Las líneas de las notas bancarias, cada una con su valor. Un número puede
 * tener varios encabezados (uno por cada vez que se guardó): vale el último,
 * como en Buscar.
 */
final readonly class NotasBancariasReader implements LectorInforme
{
    public function __construct(private FuentesInforme $sources)
    {
    }

    public function read(ConsultaInforme $request): array
    {
        $lines = [];
        $byCharge = [];
        $byAccount = [];
        foreach ($this->sources->select(
            "SELECT c.id_comp, c.fecha, c.concepto, d.docban, d.ncuentaban, d.gastoban, d.valor, COALESCE(g.nombre, '') AS nombre, COALESCE(g.tipo, '') AS tipo
               FROM tesonotasbancarias_cab c
              INNER JOIN (SELECT id_comp, MAX(id_notaban) AS id_notaban FROM tesonotasbancarias_cab GROUP BY id_comp) u ON u.id_notaban = c.id_notaban
              INNER JOIN tesonotasbancarias_det d ON d.id_notabancab = c.id_comp
               LEFT JOIN tesogastosbancarios g ON g.codigo = d.gastoban
              WHERE c.fecha BETWEEN ? AND ? AND (c.estado = 'S') = ?
              ORDER BY c.fecha, c.id_comp, d.id_notabandet",
            [$request->from, $request->until, $request->isAnnulled() ? 0 : 1],
        ) as $row) {
            $kind = $row->tipo === 'G' ? 'G' : 'I';
            $account = $this->sources->account('Sin cuenta bancaria', (string) $row->ncuentaban);
            $concept = FuentesInforme::clean($row->concepto);
            $charge = FuentesInforme::clean("{$row->gastoban} - {$row->nombre}");
            if (($request->type !== '' && $request->type !== $kind) || ($request->account !== '' && $request->account !== $account->account)
                || ! $request->hasText($row->id_comp, $concept, (string) $row->docban, $charge)) {
                continue;
            }
            $amounts = $kind === 'G' ? [0.0, round((float) $row->valor, 2)] : [round((float) $row->valor, 2), 0.0];
            $lines[] = [
                'cells' => [(int) $row->id_comp, (string) $row->fecha, $concept, $account->label(), (string) $row->docban, $charge, ...$amounts],
                'path' => DocumentoOrigen::NotaBancaria->path((int) $row->id_comp),
            ];
            $byCharge[] = [$charge, 1, ...$amounts];
            $byAccount[] = [$account->account, $account->name, 1, ...$amounts];
        }
        $amounts = [ColumnaInforme::amount('Ingresos'), ColumnaInforme::amount('Gastos')];

        return [
            TablaInforme::simple('detalle', 'Detalle', [
                ColumnaInforme::number('Nota'),
                ColumnaInforme::date(),
                ColumnaInforme::text('Concepto', excel: 50),
                ColumnaInforme::text('Cuenta bancaria', 60.0, 45),
                ColumnaInforme::code('Documento'),
                ColumnaInforme::text('Gasto o ingreso bancario', 48.0, 45),
                ...$amounts,
            ], $lines),
            TablaInforme::resumen('conceptos', 'Por gasto o ingreso', [ColumnaInforme::text('Gasto o ingreso bancario', excel: 60), ColumnaInforme::number('Líneas', 22.0), ...$amounts], $byCharge),
            TablaInforme::resumen('bancos', 'Por cuenta bancaria', [ColumnaInforme::code('Cuenta bancaria', 40.0, 24), ColumnaInforme::text('Banco', excel: 60), ColumnaInforme::number('Líneas', 22.0), ...$amounts], $byAccount),
        ];
    }
}
