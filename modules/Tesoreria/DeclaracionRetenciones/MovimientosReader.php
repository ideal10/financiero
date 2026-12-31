<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

use App\Query;
use Modules\Tesoreria\CertificadoRetencion\RetencionesReader;
use Modules\Tesoreria\Egreso\PagosSql;
use mysqli;

/**
 * Lo que se retuvo, se recaudó para terceros y se descontó en la nómina en unas
 * fechas, documento por documento. De aquí salen los informes por documento y
 * por banco, así que los dos suman lo mismo.
 *
 * Una consulta por clase de documento, para todos los conceptos a la vez. Lo
 * que cambió frente a DeclaracionRetencionesModel está en
 * docs/es/tesoreria/declaracion-retenciones.md.
 */
final class MovimientosReader
{
    private readonly CuentasOrigen $accounts;

    /** @var list<Movimiento> */
    private array $movements = [];

    /** @var array<string, array{concept: ConceptoDeclarado, value: float}> lo que quedó por fuera, por concepto */
    private array $unshared = [];

    public function __construct(private readonly mysqli $connection, private readonly DeclaracionCatalog $catalog)
    {
        $this->accounts = new CuentasOrigen($connection);
    }

    /**
     * @throws InvalidDeclaracion si los filtros no dejan ningún concepto
     */
    public function read(ConsultaDeclaracion $request): MovimientosDeclarados
    {
        $this->movements = $this->unshared = [];
        $concepts = $request->select($this->catalog->concepts());
        $ofKind = static fn (string $kind): array => array_column(array_filter($concepts, static fn (ConceptoDeclarado $concept): bool => $concept->kind === $kind), null, 'movement');

        $this->withholdings($ofKind(ConceptoDeclarado::WITHHOLDING), $request);
        $this->incomes($ofKind(ConceptoDeclarado::INCOME), $request);
        $this->discounts($ofKind(ConceptoDeclarado::DISCOUNT), $request);

        return new MovimientosDeclarados(
            $concepts,
            $this->movements,
            array_map(static fn (array $left): string => "{$left['concept']->label()}: hay $".number_format($left['value'], 2).' que no se incluyen, porque su concepto contable no tiene una cuenta vigente de las clases 1 a 4.', array_values($this->unshared)),
        );
    }

    /**
     * @param  array<array-key, ConceptoDeclarado>  $concepts  por id
     */
    private function withholdings(array $concepts, ConsultaDeclaracion $request): void
    {
        if ($concepts === []) {
            return;
        }
        $shares = array_map(fn (ConceptoDeclarado $concept): float => $this->catalog->withholdingShare($concept, $request->destination), $concepts);
        $in = DeclaracionCatalog::marks($concepts);
        $bindings = [$request->from, $request->until, ...array_map(strval(...), array_keys($concepts))];

        $inOrder = $this->catalog->causesInOrder();
        $lines = "INNER JOIN tesoordenpago_retenciones r ON r.id_orden = o.id_orden INNER JOIN tesoretenciones t ON t.id = r.id_retencion";
        $valid = "o.tipo_mov = '201' AND o.estado NOT IN ('R', 'N') AND r.valor > 0 AND r.id_retencion IN ({$in})";
        $base = RetencionesReader::BASE;
        $sql = $inOrder
            ? "SELECT r.id_retencion AS concepto, o.id_orden AS numero, o.fecha, o.tercero, o.conceptorden AS detalle, {$base} AS base, r.valor, e.cuentabanco AS banco
                 FROM tesoordenpago o {$lines}
                 LEFT JOIN tesoegresos e ON e.id_orden = o.id_orden AND e.tipo_mov = '201' AND e.id_egreso = ".PagosSql::ultimoEgreso('o.id_orden')."
                WHERE o.fecha BETWEEN ? AND ? AND {$valid} ORDER BY o.id_orden"
            // Una obligación pagada por partes se declara una sola vez.
            : "SELECT r.id_retencion AS concepto, e.id_egreso AS numero, e.fecha, e.tercero, o.conceptorden AS detalle, {$base} AS base, r.valor, e.cuentabanco AS banco
                 FROM tesoegresos e INNER JOIN tesoordenpago o ON o.id_orden = e.id_orden {$lines}
                WHERE e.fecha BETWEEN ? AND ? AND e.tipo_mov = '201' AND e.estado = 'S' AND ".PagosSql::unoPorOrden('e')." AND {$valid} ORDER BY e.id_egreso";
        $this->add($inOrder ? DocumentoOrigen::Obligacion : DocumentoOrigen::Egreso, $sql, $bindings, $concepts, $shares, $this->paidFrom(...));

        $this->add(DocumentoOrigen::EgresoNoPresupuestal, "SELECT r.id_retencion AS concepto, p.id_pago AS numero, p.fecha, p.tercero, p.concepto AS detalle, p.valor AS base, r.valor, p.banco
             FROM tesopagotercerosvigant p INNER JOIN tesopagotercerosvigant_retenciones r ON r.id_egreso = p.id_pago
            WHERE p.fecha BETWEEN ? AND ? AND p.estado = 'S' AND r.valor > 0 AND r.id_retencion IN ({$in}) ORDER BY p.id_pago", $bindings, $concepts, $shares);

        $payroll = $concepts[$this->catalog->payrollWithholding()] ?? null;
        if ($payroll !== null) {
            $this->payroll("SELECT ? AS concepto, n.id_nom AS numero, n.fecha, d.tercero, n.descripcion AS detalle, 0 AS base, SUM(d.valor) AS valor
                 FROM humnomina_det_desc d INNER JOIN humnomina n ON n.id_nom = d.id_nom
                WHERE n.fecha BETWEEN ? AND ? AND n.estado <> 'N' AND d.estado = 'S' AND d.tipo_descuento = 'RE' AND d.tipo_retencion = ?
                GROUP BY n.id_nom, n.fecha, d.tercero, n.descripcion ORDER BY n.id_nom, d.tercero", [$payroll->movement, $request->from, $request->until, $payroll->code], $concepts, $shares);
        }
    }

    /**
     * Lo recaudado: cuenta la fecha del recibo, y solo si está vigente.
     *
     * @param  array<array-key, ConceptoDeclarado>  $concepts  por código
     */
    private function incomes(array $concepts, ConsultaDeclaracion $request): void
    {
        if ($concepts === []) {
            return;
        }
        $shares = $this->catalog->incomeShares(array_map(strval(...), array_keys($concepts)), $request->until);
        $in = DeclaracionCatalog::marks($concepts);
        $bindings = [$request->from, $request->until, ...array_map(strval(...), array_keys($concepts))];
        $cash = fn (array $row): CuentaOrigen => ($row['cuentas'] ?? 0) > 1 ? CuentaOrigen::none('Recaudado en varias cuentas') : $this->accounts->find((string) $row['banco'], $row['recaudado'] === 'caja' ? 'Caja' : 'Sin cuenta bancaria');

        $this->add(DocumentoOrigen::ReciboCaja, "SELECT d.ingreso AS concepto, r.id_recibos AS numero, r.fecha, IF(r.contribuyente <> '', r.contribuyente, l.tercero) AS tercero, l.concepto AS detalle, SUM(d.valor) AS base, SUM(d.valor) AS valor, r.cuentabanco AS banco, r.recaudado,
                    (SELECT COUNT(*) FROM tesoreciboscaja_cuentas c WHERE c.id_recibo = r.id_recibos) AS cuentas
             FROM tesoreciboscaja r INNER JOIN tesorecaudos l ON l.id_recaudo = r.id_recaudo INNER JOIN tesorecaudos_det d ON d.id_recaudo = l.id_recaudo
            WHERE r.fecha BETWEEN ? AND ? AND r.tipo = '3' AND r.estado = 'S' AND l.estado = 'P' AND d.ingreso IN ({$in})
            GROUP BY r.id_recibos, d.ingreso ORDER BY r.id_recibos", $bindings, $concepts, $shares, $cash);

        $this->add(DocumentoOrigen::RecaudoInterno, "SELECT d.ingreso AS concepto, r.id_recibos AS numero, r.fecha, l.tercero, l.concepto AS detalle, SUM(d.valor) AS base, SUM(d.valor) AS valor, r.cuentabanco AS banco, r.recaudado
             FROM tesosinreciboscaja r INNER JOIN tesosinreciboscaja_det d ON d.id_recibos = r.id_recibos LEFT JOIN tesosinrecaudos l ON l.id_recaudo = r.id_recaudo AND l.tipo_mov = '101'
            WHERE r.fecha BETWEEN ? AND ? AND r.tipo_mov = '101' AND r.estado = 'S' AND d.ingreso IN ({$in})
            GROUP BY r.id_recibos, d.ingreso ORDER BY r.id_recibos", $bindings, $concepts, $shares, $cash);

        $this->add(DocumentoOrigen::RecaudoTransferencia, "SELECT d.ingreso AS concepto, r.id_recaudo AS numero, r.fecha, r.tercero, r.concepto AS detalle, SUM(d.valor) AS base, SUM(d.valor) AS valor, r.ncuentaban AS banco
             FROM tesorecaudotransferencia r INNER JOIN tesorecaudotransferencia_det d ON d.id_recaudo = r.id_recaudo
            WHERE r.fecha BETWEEN ? AND ? AND r.tipo_mov = '101' AND r.estado = 'S' AND d.ingreso IN ({$in})
            GROUP BY r.id_recaudo, d.ingreso ORDER BY r.id_recaudo", $bindings, $concepts, $shares);
    }

    /**
     * Los descuentos de las nóminas aprobadas; cuenta la fecha de aprobación.
     *
     * @param  array<array-key, ConceptoDeclarado>  $concepts  por código
     */
    private function discounts(array $concepts, ConsultaDeclaracion $request): void
    {
        if ($concepts === []) {
            return;
        }
        $this->payroll("SELECT d.tipo_retencion AS concepto, n.id_nom AS numero, a.fecha, d.tercero, n.descripcion AS detalle, SUM(d.valor) AS base, SUM(d.valor) AS valor
             FROM (SELECT id_nom, tercero, MIN(fecha) AS fecha FROM humnomina_aprobado WHERE estado <> 'N' AND tipo_mov = '201' GROUP BY id_nom, tercero) a
             INNER JOIN humnomina n ON n.id_nom = a.id_nom
             INNER JOIN humnomina_det_desc d ON d.id_nom = a.id_nom AND d.tercero = a.tercero
            WHERE a.fecha BETWEEN ? AND ? AND n.tipo = 1 AND d.tipo_descuento = 'DE' AND d.tipo_retencion IN (".DeclaracionCatalog::marks($concepts).')
            GROUP BY n.id_nom, a.fecha, d.tercero, d.tipo_retencion, n.descripcion ORDER BY n.id_nom, d.tercero', [$request->from, $request->until, ...array_map(strval(...), array_keys($concepts))], $concepts, array_map(static fn (): float => 1.0, $concepts));
    }

    /**
     * @param  list<string>  $bindings
     * @param  array<array-key, ConceptoDeclarado>  $concepts
     * @param  array<array-key, float>  $shares
     */
    private function payroll(string $sql, array $bindings, array $concepts, array $shares): void
    {
        $rows = Query::select($this->connection, $sql, $bindings);
        $account = $this->accounts->ofPayrolls(array_values(array_unique(array_map(intval(...), array_column($rows, 'numero')))));
        $this->addRows(DocumentoOrigen::Nomina, $rows, $concepts, $shares, static fn (array $row): CuentaOrigen => $account((int) $row['numero'], $concepts[(string) $row['concepto']]->beneficiary));
    }

    /**
     * @param  list<string>  $bindings
     * @param  array<array-key, ConceptoDeclarado>  $concepts
     * @param  array<array-key, float>  $shares
     * @param  (callable(array<string, mixed>): CuentaOrigen)|null  $account  por defecto, la que guardó el documento
     */
    private function add(DocumentoOrigen $source, string $sql, array $bindings, array $concepts, array $shares, ?callable $account = null): void
    {
        $this->addRows($source, Query::select($this->connection, $sql, $bindings), $concepts, $shares, $account ?? fn (array $row): CuentaOrigen => $this->accounts->find((string) $row['banco']));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<array-key, ConceptoDeclarado>  $concepts
     * @param  array<array-key, float>  $shares
     * @param  callable(array<string, mixed>): CuentaOrigen  $account
     */
    private function addRows(DocumentoOrigen $source, array $rows, array $concepts, array $shares, callable $account): void
    {
        foreach ($rows as $row) {
            $concept = $concepts[(string) $row['concepto']];
            $share = $shares[(string) $row['concepto']] ?? 0.0;
            $value = (float) $row['valor'];
            if ($share <= 0.0) {
                $this->unshared[$concept->key()] ??= ['concept' => $concept, 'value' => 0.0];
                $this->unshared[$concept->key()]['value'] += $value;

                continue;
            }
            if (round($value * $share, 2) > 0 || round((float) $row['base'], 2) > 0) {
                $this->movements[] = new Movimiento($concept, $source, (int) $row['numero'], (string) $row['fecha'], (string) $row['tercero'], trim((string) $row['detalle']), round((float) $row['base'], 2), round($value * $share, 2), $account($row));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function paidFrom(array $row): CuentaOrigen
    {
        return $row['banco'] === null ? CuentaOrigen::pending() : $this->accounts->find((string) $row['banco'], 'Egreso sin cuenta bancaria');
    }
}
