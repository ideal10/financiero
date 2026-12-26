<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use App\Query;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use Modules\Tesoreria\RetencionPago\RetencionContable;
use mysqli;

/**
 * Liquida lo que se le debe al tercero por cada concepto en un periodo,
 * documento por documento. No escribe nada.
 *
 * - **Retención**: la de la nómina, la de los egresos no presupuestales y la de las
 *   órdenes de pago (por la fecha de la orden si se causan ahí; si no, por la del
 *   egreso), en las cuentas y con el reparto con que se causó. De una
 *   compuesta, solo las líneas del destino que se paga.
 * - **Ingreso**: lo ya recaudado de las liquidaciones del periodo (de otros tributos, de
 *   ingresos internos y por transferencia; cuenta la fecha de la liquidación, no la
 *   del recaudo), en la cuenta por pagar que acreditó su concepto contable.
 *
 * Cambia a propósito (docs/es/tesoreria/pago-recaudo-terceros.md): lo que ya está en
 * otro pago activo no se liquida otra vez; los recibos anulados no cuentan ni
 * repiten el ingreso; y lo que no tiene cuenta se dice, en vez de omitirlo.
 */
final class PagoTercerosLiquidacion
{
    private const string INCOME_CONCEPT = 'C';

    /** La clase de las cuentas por pagar. */
    private const string LIABILITY = '2';

    private readonly RetencionContable $withholdings;

    private readonly CuentasConcepto $accounts;

    /** @var list<string> */
    private array $problems = [];

    /** @var list<string> */
    private array $notices = [];

    public function __construct(private readonly mysqli $connection, private readonly PagoTercerosCatalog $catalog)
    {
        $this->withholdings = RetencionContable::forMysqli($connection);
        $this->accounts = CuentasConcepto::forMysqli($connection);
    }

    /**
     * @param  int|null  $number  el pago que se edita: conserva lo guardado de los conceptos que siguen, si no cambió el periodo ni se pidió recalcular
     */
    public function of(PagoTerceros $payment, ?int $number = null): LiquidacionPago
    {
        $this->problems = $this->notices = [];
        $kept = $number === null || $payment->recalculates || ! $this->hasPeriod($number, $payment) ? [] : $this->stored($number);

        $lines = $alreadyPaid = [];
        foreach ($payment->concepts as $concept) {
            $stored = array_values(array_filter($kept, static fn (PagoLinea $line): bool => $line->concept->key() === $concept->key()));
            if ($stored !== []) {
                array_push($lines, ...$stored);

                continue;
            }
            [$owed, $paid] = $this->withoutPaid($concept, $this->owed($concept, $payment), $payment, $number ?? 0);
            array_push($lines, ...$owed);
            array_push($alreadyPaid, ...$paid);
        }

        return new LiquidacionPago($lines, $alreadyPaid, array_values(array_unique($this->problems)), array_values(array_unique($this->notices)));
    }

    /**
     * El detalle guardado de un pago, como quedó.
     *
     * @return list<PagoLinea>
     */
    public function stored(int $number): array
    {
        return array_map(function (array $row): PagoLinea {
            $kind = (string) $row['tipo'];
            $movement = (string) $row['movimiento'];
            $destination = (string) $row['destino'];

            return new PagoLinea(
                $this->catalog->concept($kind, $movement, $destination) ?? new ConceptoPago($kind, $movement, $movement, '', $destination),
                OrigenPago::tryFrom((string) $row['origen']),
                (int) $row['consecutivo'],
                '',
                (string) $row['cc'] !== '' ? (string) $row['cc'] : ((string) $row['cc_pago'] ?: $this->catalog->defaultCostCenter()),
                (string) $row['cuenta'],
                round((float) $row['valor'], 2),
            );
        }, Query::select(
            $this->connection,
            'SELECT d.*, p.cc AS cc_pago FROM tesopagoterceros_det d JOIN tesopagoterceros p ON p.id_pago = d.id_pago WHERE d.id_pago = ? ORDER BY d.id_det',
            [(string) $number],
        ));
    }

    private function hasPeriod(int $number, PagoTerceros $payment): bool
    {
        $row = Query::select($this->connection, 'SELECT desde, hasta, mes, anos FROM tesopagoterceros WHERE id_pago = ?', [(string) $number])[0] ?? null;

        return $row !== null && PeriodoPagado::fromRow($row) == new PeriodoPagado($payment->from, $payment->to);
    }

    /**
     * @return list<PagoLinea>
     */
    private function owed(ConceptoPago $concept, PagoTerceros $payment): array
    {
        if (! $this->catalog->isActive($concept)) {
            $this->problems[] = "{$concept->label()} ya no está activa: quítela para guardar.";

            return [];
        }

        return array_values(array_filter(
            $concept->kind === ConceptoPago::WITHHOLDING ? $this->withheld($concept, $payment) : $this->collected($concept, $payment),
            static fn (PagoLinea $line): bool => $line->value > 0,
        ));
    }

    // ---------- Retenciones ----------

    /**
     * @return list<PagoLinea>
     */
    private function withheld(ConceptoPago $concept, PagoTerceros $payment): array
    {
        $definition = $this->catalog->withholding($concept->movement);
        if ($definition === null) {
            return [];
        }
        $destination = null;
        if ($definition->type === 'C') {
            $destinations = $this->catalog->destinations($definition);
            if ($concept->destination === '' && count($destinations) > 1 || $concept->destination !== '' && ! in_array($concept->destination, $destinations, true)) {
                $this->problems[] = "Elija a quién se le paga {$concept->label()}: quítela y agréguela con su destino.";

                return [];
            }
            $destination = $concept->destination === '' ? $destinations[0] ?? null : $concept->destination;
        }

        $lines = [];
        foreach ($this->withholdingDocuments($concept, $payment) as $document) {
            try {
                foreach ($this->withholdings->incomeShares($definition, $document['value'], $document['rubros'], $document['date'], $destination, requireAccounts: true) as $share) {
                    $lines[] = new PagoLinea($concept, $document['source'], $document['number'], $document['date'], $share['cost_center'], $share['account'], $share['value']);
                }
            } catch (InvalidRetencionPago $e) {
                $this->problems[] = $e->getMessage();
            }
        }

        return $lines;
    }

    /**
     * Los documentos del periodo que practicaron la retención.
     *
     * @return list<array{source: OrigenPago, number: int, date: string, value: float, rubros: list<array{value: float, cost_center: string}>}>
     */
    private function withholdingDocuments(ConceptoPago $concept, PagoTerceros $payment): array
    {
        $documents = [];
        if ($concept->movement === $this->catalog->payrollWithholding()) {
            $costCenter = $this->catalog->defaultCostCenter();
            foreach (Query::select(
                $this->connection,
                "SELECT n.id_nom AS numero, n.fecha, SUM(d.valor) AS valor
                   FROM humnomina_det_desc d JOIN humnomina n ON n.id_nom = d.id_nom
                  WHERE d.tipo_descuento = 'RE' AND d.tipo_retencion = ? AND d.estado = 'S' AND n.estado <> 'N' AND n.fecha BETWEEN ? AND ?
                  GROUP BY n.id_nom, n.fecha ORDER BY n.id_nom",
                [$concept->code, $payment->from, $payment->to],
            ) as $row) {
                $documents[] = self::document(OrigenPago::Nomina, $row, [['value' => (float) $row['valor'], 'cost_center' => $costCenter]]);
            }
        }

        $disbursements = Query::select(
            $this->connection,
            "SELECT e.id_pago AS numero, e.fecha, e.cc, SUM(r.valor) AS valor
               FROM tesopagotercerosvigant_retenciones r JOIN tesopagotercerosvigant e ON e.id_pago = r.id_egreso
              WHERE r.id_retencion = ? AND e.estado = 'S' AND e.fecha BETWEEN ? AND ?
              GROUP BY e.id_pago, e.fecha, e.cc ORDER BY e.id_pago",
            [$concept->movement, $payment->from, $payment->to],
        );
        $rubros = $this->rubros("SELECT id_pago AS numero, valor, cc FROM tesopagotercerosvigant_det WHERE id_pago IN (%s) ORDER BY id", array_column($disbursements, 'numero'));
        foreach ($disbursements as $row) {
            $headerCostCenter = (string) $row['cc'] ?: $this->catalog->defaultCostCenter();
            $documents[] = self::document(OrigenPago::EgresoNoPresupuestal, $row, array_map(
                static fn (array $rubro): array => ['value' => $rubro['value'], 'cost_center' => $rubro['cost_center'] ?: $headerCostCenter],
                $rubros[(int) $row['numero']] ?? [['value' => (float) $row['valor'], 'cost_center' => $headerCostCenter]],
            ));
        }

        $inOrder = $this->catalog->causesInOrder();
        $orders = Query::select(
            $this->connection,
            $inOrder
                ? "SELECT o.id_orden AS numero, o.id_orden AS orden, o.fecha, r.valor
                     FROM tesoordenpago_retenciones r JOIN tesoordenpago o ON o.id_orden = r.id_orden AND o.tipo_mov = '201'
                    WHERE r.id_retencion = ? AND o.estado NOT IN ('R', 'N') AND o.fecha BETWEEN ? AND ? ORDER BY o.id_orden"
                : "SELECT e.id_egreso AS numero, o.id_orden AS orden, e.fecha, r.valor
                     FROM tesoordenpago_retenciones r JOIN tesoordenpago o ON o.id_orden = r.id_orden AND o.tipo_mov = '201'
                     JOIN tesoegresos e ON e.id_orden = o.id_orden AND e.tipo_mov = '201' AND e.estado = 'S'
                    WHERE r.id_retencion = ? AND o.estado NOT IN ('R', 'N') AND e.fecha BETWEEN ? AND ? ORDER BY e.id_egreso",
            [$concept->movement, $payment->from, $payment->to],
        );
        $rubros = $this->rubros("SELECT id_orden AS numero, valor, cc FROM tesoordenpago_det WHERE tipo_mov = '201' AND id_orden IN (%s) ORDER BY id_det", array_column($orders, 'orden'));
        foreach ($orders as $row) {
            $own = $rubros[(int) $row['orden']] ?? [];
            if ((float) $row['valor'] > 0 && array_filter($own, static fn (array $rubro): bool => $rubro['value'] > 0) === []) {
                $this->problems[] = "La orden de pago {$row['orden']} tiene la retención {$concept->label()} pero no tiene rubros: revísela.";

                continue;
            }
            $documents[] = self::document($inOrder ? OrigenPago::OrdenPago : OrigenPago::Egreso, $row, $own);
        }

        return $documents;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<array{value: float, cost_center: string}>  $rubros
     * @return array{source: OrigenPago, number: int, date: string, value: float, rubros: list<array{value: float, cost_center: string}>}
     */
    private static function document(OrigenPago $source, array $row, array $rubros): array
    {
        return ['source' => $source, 'number' => (int) $row['numero'], 'date' => (string) $row['fecha'], 'value' => round((float) $row['valor'], 2), 'rubros' => $rubros];
    }

    /**
     * El valor y el centro de costo de las líneas de cada documento.
     *
     * @param  list<mixed>  $numbers
     * @return array<int, list<array{value: float, cost_center: string}>>
     */
    private function rubros(string $sql, array $numbers): array
    {
        $rubros = [];
        foreach (array_chunk(array_values(array_unique(array_map(static fn (mixed $number): string => (string) (int) $number, $numbers))), 500) as $chunk) {
            foreach (Query::select($this->connection, sprintf($sql, implode(', ', array_fill(0, count($chunk), '?'))), $chunk) as $row) {
                $rubros[(int) $row['numero']][] = ['value' => (float) $row['valor'], 'cost_center' => (string) $row['cc']];
            }
        }

        return $rubros;
    }

    // ---------- Ingresos ----------

    /**
     * @return list<PagoLinea>
     */
    private function collected(ConceptoPago $concept, PagoTerceros $payment): array
    {
        $parts = $this->catalog->incomeParts($concept->movement);
        $lines = [];
        foreach ($this->collections($concept, $payment) as [$source, $row]) {
            if ($parts === []) {
                $this->problems[] = "{$concept->label()} no tiene concepto contable: revíselo en los ingresos de Tesorería.";

                break;
            }
            $costCenter = (string) $row['cc'] ?: $this->catalog->defaultCostCenter();
            foreach (Reparto::inCents(round((float) $row['valor'], 2), array_column($parts, 'percentage'), 100.0) as $index => $share) {
                if ($share <= 0) {
                    continue;
                }
                [$account, $accountCostCenter] = $this->incomeAccount($parts[$index]['concept'], $costCenter, (string) $row['fecha']);
                if ($account === '') {
                    $this->problems[] = sprintf('%s no tiene cuenta contable vigente al %s en el centro de costo %s (concepto %s): revise su concepto contable.', $concept->label(), implode('/', array_reverse(explode('-', (string) $row['fecha']))), $costCenter, $parts[$index]['concept']);
                } elseif (! str_starts_with($account, self::LIABILITY)) {
                    $this->notices[] = "{$concept->label()} se contabiliza en la cuenta {$account}, que no es una cuenta por pagar: esa parte no se incluye.";
                } else {
                    $lines[] = new PagoLinea($concept, $source, (int) $row['numero'], (string) $row['fecha'], $accountCostCenter, $account, $share);
                }
            }
        }

        return $lines;
    }

    /**
     * Las liquidaciones del periodo ya recaudadas.
     *
     * @return list<array{0: OrigenPago, 1: array<string, mixed>}>
     */
    private function collections(ConceptoPago $concept, PagoTerceros $payment): array
    {
        $collections = [];
        foreach ([
            [OrigenPago::Liquidacion, "SELECT t.id_recaudo AS numero, t.fecha, '' AS cc, SUM(d.valor) AS valor
                FROM tesorecaudos t
                JOIN tesorecaudos_det d ON d.id_recaudo = t.id_recaudo
               WHERE t.estado = 'P' AND t.fecha BETWEEN ? AND ? AND d.ingreso = ?
                 AND EXISTS (SELECT 1 FROM tesoreciboscaja r WHERE r.id_recaudo = t.id_recaudo AND r.tipo = '3' AND r.estado = 'S')
               GROUP BY t.id_recaudo, t.fecha ORDER BY t.id_recaudo"],
            [OrigenPago::IngresoInterno, "SELECT t.id_recaudo AS numero, t.fecha, d.cc, SUM(d.valor) AS valor
                FROM tesosinrecaudos t
                JOIN tesosinrecaudos_det d ON d.id_recaudo = t.id_recaudo
               WHERE t.tipo_mov = '101' AND t.estado = 'P' AND t.fecha BETWEEN ? AND ? AND d.ingreso = ?
                 AND EXISTS (SELECT 1 FROM tesosinreciboscaja r WHERE r.id_recaudo = t.id_recaudo AND r.tipo_mov = '101' AND r.estado = 'S')
               GROUP BY t.id_recaudo, t.fecha, d.cc ORDER BY t.id_recaudo"],
            [OrigenPago::Transferencia, "SELECT t.id_recaudo AS numero, t.fecha, t.cc, SUM(d.valor) AS valor
                FROM tesorecaudotransferencia t
                JOIN tesorecaudotransferencia_det d ON d.id_recaudo = t.id_recaudo
               WHERE t.tipo_mov = '101' AND t.estado = 'S' AND t.fecha BETWEEN ? AND ? AND d.ingreso = ?
               GROUP BY t.id_recaudo, t.fecha, t.cc ORDER BY t.id_recaudo"],
        ] as [$source, $sql]) {
            foreach (Query::select($this->connection, $sql, [$payment->from, $payment->to, $concept->movement]) as $row) {
                $collections[] = [$source, $row];
            }
        }

        return $collections;
    }

    /**
     * La cuenta que acredita el concepto y en qué centro de costo. Si no la tiene
     * en el de la liquidación, la del primero: ahí la causó su comprobante.
     *
     * @return array{0: string, 1: string}
     */
    private function incomeAccount(string $concept, string $costCenter, string $date): array
    {
        $account = $this->accounts->find(self::INCOME_CONCEPT, $concept, $costCenter, $date, debit: false);
        if ($account !== '') {
            return [$account, $costCenter];
        }
        $default = $this->catalog->defaultCostCenter();

        return [$this->accounts->find(self::INCOME_CONCEPT, $concept, $default, $date, debit: false), $default];
    }

    // ---------- Lo que ya se pagó ----------

    /**
     * Separa lo que ya está en otro pago activo. Los pagos de antes de guardar
     * el documento solo permiten avisar que pagaron el mismo concepto.
     *
     * @param  list<PagoLinea>  $lines
     * @return array{0: list<PagoLinea>, 1: list<array{line: PagoLinea, payment: int}>}
     */
    private function withoutPaid(ConceptoPago $concept, array $lines, PagoTerceros $payment, int $number): array
    {
        if ($lines === []) {
            return [[], []];
        }
        $paid = Query::select(
            $this->connection,
            "SELECT DISTINCT p.id_pago, p.desde, p.hasta, p.mes, p.anos, d.origen, d.consecutivo
               FROM tesopagoterceros_det d JOIN tesopagoterceros p ON p.id_pago = d.id_pago
              WHERE p.estado = 'S' AND p.id_pago <> ? AND d.tipo = ? AND d.movimiento = ? AND d.valor > 0
                AND (d.destino = ? OR d.destino = '' OR ? = '')
              ORDER BY p.id_pago",
            [(string) $number, $concept->kind, $concept->movement, $concept->destination, $concept->destination],
        );

        $owed = $already = [];
        foreach ($lines as $line) {
            $row = array_find($paid, static fn (array $row): bool => (int) $row['consecutivo'] === $line->document
                && ((string) $row['origen'] !== ''
                    ? $row['origen'] === $line->source?->value
                    // Sin el origen, dos documentos de distinta clase pueden tener el mismo número: decide el periodo.
                    : $line->document > 0 && PeriodoPagado::fromRow($row)->contains($line->date)));
            if ($row === null) {
                $owed[] = $line;
            } else {
                $already[] = ['line' => $line, 'payment' => (int) $row['id_pago']];
            }
        }
        if ($owed !== []) {
            foreach ($paid as $row) {
                if ((int) $row['consecutivo'] === 0 && PeriodoPagado::fromRow($row)->overlaps($payment->from, $payment->to)) {
                    $this->notices[] = "El pago {$row['id_pago']} ya pagó {$concept->label()} en este periodo y no guardó de cuáles documentos: verifique que no se pague dos veces.";
                }
            }
        }

        return [$owed, $already];
    }
}
