<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Obligacion;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\OrdenCronologico;
use Modules\Tesoreria\ParametrosContables;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionContable;
use mysqli;
use Throwable;

/**
 * Guarda, cambia y anula las obligaciones (movimiento 201):
 * - la cabecera (`tesoordenpago`), con la vigencia del año de la fecha;
 * - por rubro, una fila de `tesoordenpago_det` y otra de `tesoordenpago_cuenta`;
 * - las retenciones, los pagos anteriores que se amortizan
 *   (`tesoordenpago_bases`), si es comisión y el IVA descontable;
 * - el comprobante tipo 11 con su número (ObligacionAsiento);
 * - el saldo del RP y de sus rubros, que se vuelve a calcular con los
 *   documentos: así también se corrigen los que estaban mal.
 *
 * Del navegador solo se usa lo que el usuario escoge: los rubros, los saldos,
 * los porcentajes y las cuentas posibles se leen aquí. Las reglas, y lo que
 * cambió a propósito frente a la pantalla anterior, están en
 * docs/es/tesoreria/obligaciones.md.
 */
final class ObligacionRecorder
{
    public const int VOUCHER_TYPE = 11;

    public const string AUDIT_FUNCTION = 'Obligacion';

    public const string NOT_ALLOWED = 'No es posible guardar: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ALLOWED_TO_ANNUL = 'No es posible anular: la fecha está en un periodo cerrado para usted.';

    public const string OTHER_YEAR = 'La fecha debe ser del mismo año de la obligación, que es el de su RP.';

    public const string OTHER_RP = 'No se puede cambiar el RP de una obligación guardada.';

    public const string THIRD_PARTY_NOT_FOUND = 'El tercero %s no existe o está inactivo.';

    public const string MIXED_MEDIUMS = 'Los rubros con situación de fondos (CSF) y sin situación de fondos (SSF) se obligan por separado.';

    public const string VAT_ABOVE_TOTAL = 'El IVA no puede ser mayor que el valor de la obligación.';

    public const string VAT_ACCOUNT_NOT_FOUND = 'La cuenta del IVA descontable %s no existe en el plan de cuentas.';

    public const string WITHHOLDINGS_ABOVE_TOTAL = 'Las retenciones no pueden ser mayores que el valor de la obligación.';

    private const array LINE_COLUMNS = ['Tipo', 'Código', 'Descripción', 'Valor'];

    /** Lo que cabe en `tesoordenpago_retenciones.porcentaje`. */
    private const float MAX_PERCENTAGE = 99.99;

    private readonly RpObligableQuery $rps;

    public function __construct(private readonly mysqli $connection)
    {
        $this->rps = new RpObligableQuery($connection);
    }

    /**
     * @return int el número de la obligación
     *
     * @throws InvalidObligacion si algo no sirve
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(NuevaObligacion $order, WriteGuard $guard, AuditContext $audit, string $login): int
    {
        self::assertOpen($guard, [$order->date], self::NOT_ALLOWED);

        return $this->atomically(function () use ($order, $guard, $audit, $login): int {
            // Dos personas que obligan el mismo RP esperan turno, y la segunda ve el saldo que dejó la primera.
            $this->lockRp($order->rp, $order->year());
            $number = (int) Query::select($this->connection, 'SELECT COALESCE(MAX(id_orden), 0) + 1 AS siguiente FROM tesoordenpago FOR UPDATE')[0]['siguiente'];
            $settled = $this->settledOrFail($order);

            $voucher = (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $order->date, $order->concept, $settled->entries, CabeceraTotals::DebitCredit, $guard);
            Query::execute(
                $this->connection,
                "INSERT INTO tesoordenpago (id_orden, id_comp, fecha, vigencia, id_rp, cc, tercero, conceptorden, valorrp, saldo, valorpagar, cuentapagar, valorretenciones, estado, base, iva, anticipo, tipo_mov, user, medio_pago)
                 VALUES (?, ?, ?, ?, ?, '', ?, ?, ?, ?, ?, ?, ?, 'S', ?, ?, ?, '201', ?, ?)",
                [$number, $voucher->headerId, $order->date, $order->year(), $order->rp, ...$this->headerValues($order, $settled), $login, self::mediumCode($settled)],
            );
            $this->writeDetail($number, $order, $settled, $login);
            $this->refreshBalances($order->rp, $order->year());

            $saved = $this->snapshot($number);
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(self::context($number) + $saved['fields'], self::LINE_COLUMNS, $saved['lines']));

            return $number;
        });
    }

    /**
     * Cambia una obligación pendiente de pago y vuelve a escribir su detalle y
     * su comprobante. Conserva el número, el RP y quien la hizo.
     *
     * @throws InvalidObligacion si no se puede cambiar o algo no sirve
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function update(int $number, NuevaObligacion $order, WriteGuard $guard, AuditContext $audit, string $login): void
    {
        $this->atomically(function () use ($number, $order, $guard, $audit, $login): void {
            $stored = $this->lockPending($number);
            self::assertOpen($guard, [$stored['date'], $order->date], self::NOT_ALLOWED);
            $this->lockRp($stored['rp'], $stored['year']);
            $settled = $this->settledOrFail($order, $number);

            $before = $this->snapshot($number);
            $voucher = (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $order->date, $order->concept, $settled->entries, CabeceraTotals::DebitCredit, $guard);
            foreach ([
                "DELETE FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201'",
                "DELETE FROM tesoordenpago_cuenta WHERE id_orden = ? AND tipo_mov = '201'",
                'DELETE FROM tesoordenpago_retenciones WHERE id_orden = ?',
                'DELETE FROM tesoordenpago_retenciones_manual_automatico WHERE id_orden = ?',
                'DELETE FROM tesoordenpago_bases WHERE id_orden = ?',
                'DELETE FROM tesoordenpago_comision WHERE orden_id = ?',
                'DELETE FROM tesoordenpagoivadescontable WHERE id_orden = ?',
            ] as $sql) {
                Query::execute($this->connection, $sql, [$number]);
            }
            Query::execute(
                $this->connection,
                "UPDATE tesoordenpago SET id_comp = ?, fecha = ?, tercero = ?, conceptorden = ?, valorrp = ?, saldo = ?, valorpagar = ?, cuentapagar = ?, valorretenciones = ?, base = ?, iva = ?, anticipo = ?, medio_pago = ?
                  WHERE id_orden = ? AND tipo_mov = '201'",
                [$voucher->headerId, $order->date, ...$this->headerValues($order, $settled), self::mediumCode($settled), $number],
            );
            $this->writeDetail($number, $order, $settled, $login);
            $this->refreshBalances($stored['rp'], $stored['year']);
            $after = $this->snapshot($number);

            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(self::context($number), $before['fields'], $after['fields'], self::LINE_COLUMNS, $before['lines'], $after['lines']));
        });
    }

    /**
     * @throws InvalidObligacion si no está pendiente de pago, otro documento la usa o su fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $guard, $audit): void {
            $stored = $this->lockPending($number);
            self::assertOpen($guard, [$stored['date']], self::NOT_ALLOWED_TO_ANNUL);
            $this->lockRp($stored['rp'], $stored['year']);
            $saved = $this->snapshot($number);

            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            foreach (['tesoordenpago', 'tesoordenpago_det', 'tesoordenpago_cuenta'] as $table) {
                Query::execute($this->connection, "UPDATE {$table} SET estado = 'N' WHERE id_orden = ? AND tipo_mov = '201'", [$number]);
            }
            Query::execute($this->connection, "UPDATE tesoordenpago_retenciones SET estado = 'N' WHERE id_orden = ?", [$number]);
            Query::execute($this->connection, 'DELETE FROM tesoordenpago_bases WHERE id_orden = ?', [$number]);
            $this->refreshBalances($stored['rp'], $stored['year']);

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail(self::context($number) + $saved['fields'] + [
                'Estado' => 'Pendiente de pago → Anulada',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tenía uno activo',
            ], self::LINE_COLUMNS, $saved['lines']));
        });
    }

    /**
     * Calcula la obligación: lo que se guardaría y, si algo lo impide, por qué.
     * No escribe nada.
     *
     * @param  int  $number  la que se edita; 0 al crear
     *
     * @throws InvalidObligacion si el RP no existe o no se puede obligar, o si un rubro, una retención o un pago no es de los que se pueden escoger
     */
    public function settle(NuevaObligacion $order, int $number = 0): ObligacionLiquidada
    {
        $rp = $this->rps->find($order->rp, $order->year(), $number)
            ?? throw new InvalidObligacion("El RP {$order->rp} no existe en la vigencia {$order->year()}.");
        // Una guardada se puede corregir aunque después hayan anulado su destino: conserva sus cuentas.
        if ($rp->refusal() !== '' && $number === 0) {
            throw new InvalidObligacion($rp->refusal());
        }
        $total = $order->total();
        $lines = self::lines($order, $rp);
        $amortizations = $this->amortizations($order, $rp, $lines);
        $base = round($total - $order->vat + array_sum(array_column($amortizations, 'value')) + $order->paidBefore, 2);
        $withholdings = $this->withholdings($order, $rp, $base, $number);

        $mediums = array_values(array_unique(array_map(static fn (RubroObligado $line): string => $line->rubro->line->paymentMethod, $lines)));
        $settled = new ObligacionLiquidada($rp, $mediums[0] ?? 'CSF', $total, $base, $lines, $withholdings, $amortizations, []);
        $refusal = $this->refusal($order, $settled, count($mediums), $number);
        if ($refusal !== '' || $lines === []) {
            return new ObligacionLiquidada($rp, $settled->medium, $total, $base, $lines, $withholdings, $amortizations, [], $refusal);
        }
        $entries = [];
        try {
            $entries = $this->entries($order, $settled);
        } catch (InvalidRetencionPago $e) {
            $refusal = $e->getMessage();
        }

        return new ObligacionLiquidada($rp, $settled->medium, $total, $base, $lines, $withholdings, $amortizations, $entries, $refusal);
    }

    /**
     * Por qué no se puede cambiar una obligación, o vacío si se puede.
     */
    public function lockReason(ObligacionDetail $order, WriteGuard $guard): string
    {
        if ($order->status !== 'S') {
            return match ($order->status) {
                'P' => 'ya está pagada',
                'A' => 'ya tiene pagos: '.$this->usedBy($order->number),
                'R' => 'está reversada',
                default => 'está anulada',
            };
        }
        try {
            $guard->assertOpen([$order->date]);
        } catch (InvalidComprobanteWrite) {
            return 'su fecha está en un periodo cerrado';
        }
        if ((new ComprobanteReader($this->connection))->isInClosedReconciliation(new ComprobanteKey(self::VOUCHER_TYPE, $order->number))) {
            return 'está en una conciliación bancaria cerrada';
        }

        return $this->usedBy($order->number);
    }

    /**
     * El documento vigente que depende de la obligación, o vacío.
     */
    private function usedBy(int $number): string
    {
        foreach ([
            'tiene el egreso %s' => "SELECT id_egreso AS n FROM tesoegresos WHERE id_orden = ? AND tipo_mov = '201' AND estado NOT IN ('N', 'R') LIMIT 1",
            'la obligación %s la amortiza' => 'SELECT id_orden AS n FROM tesoordenpago_bases WHERE id_ordenbase = ? LIMIT 1',
            'tiene la legalización de comisión %s' => "SELECT consecutivo AS n FROM teso_legalizacion WHERE cod_obligacion = ? AND estado = 'S' LIMIT 1",
            'tiene la devolución de comisión %s' => "SELECT id AS n FROM teso_devolucion_comision WHERE cod_obligacion = ? AND estado = 'S' LIMIT 1",
            'sus retenciones se pagaron en el pago a terceros %s' => "SELECT id_pago AS n FROM tesopagoterceros_det WHERE consecutivo = ? AND origen = 'orden-pago' AND estado = 'S' LIMIT 1",
        ] as $reason => $sql) {
            $found = Query::select($this->connection, $sql, [$number])[0]['n'] ?? null;
            if ($found !== null) {
                return sprintf($reason, (int) $found);
            }
        }

        return '';
    }

    /**
     * @throws InvalidObligacion
     */
    private function settledOrFail(NuevaObligacion $order, int $number = 0): ObligacionLiquidada
    {
        $settled = $this->settle($order, $number);
        if ($settled->refusal !== '') {
            throw new InvalidObligacion($settled->refusal);
        }

        return $settled;
    }

    private function refusal(NuevaObligacion $order, ObligacionLiquidada $settled, int $mediums, int $number): string
    {
        $stored = $number === 0 ? null : (Query::select($this->connection, "SELECT fecha, vigencia, id_rp, tercero FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201'", [$number])[0] ?? null);
        $storedDate = (string) ($stored['fecha'] ?? '');
        if ($stored !== null && (string) $stored['vigencia'] !== $order->year()) {
            return self::OTHER_YEAR;
        }
        if ($stored !== null && (int) $stored['id_rp'] !== $order->rp) {
            return self::OTHER_RP;
        }
        if ($order->date !== $storedDate && $order->date < $settled->rp->date) {
            return 'La fecha no puede ser anterior a la del RP ('.implode('/', array_reverse(explode('-', $settled->rp->date))).').';
        }
        $chronological = OrdenCronologico::obligaciones($this->connection)->refusal($order->date, $number, $storedDate);
        if ($chronological !== '') {
            return $chronological;
        }
        if ($order->thirdParty !== '' && $order->thirdParty !== (string) ($stored['tercero'] ?? '')
            && Query::select($this->connection, "SELECT 1 FROM terceros WHERE cedulanit = ? AND estado = 'S' LIMIT 1", [$order->thirdParty]) === []) {
            return sprintf(self::THIRD_PARTY_NOT_FOUND, $order->thirdParty);
        }
        foreach ($settled->lines as $line) {
            $account = $line->rubro->line->account;
            if ($line->value > $line->rubro->balance) {
                return "El rubro {$account} solo tiene $".AuditDetail::amount(max(0.0, $line->rubro->balance)).' por obligar.';
            }
            if ($line->debit === '') {
                return $line->rubro->accounts === []
                    ? "El rubro {$account} no tiene cuentas contables en el destino de compra del RP."
                    : "Elija la cuenta contable del rubro {$account}.";
            }
        }
        if ($mediums > 1) {
            return self::MIXED_MEDIUMS;
        }
        if ($settled->lines !== [] && $order->vat > $settled->total) {
            return self::VAT_ABOVE_TOTAL;
        }
        // El descontable sale de lo que se contabiliza.
        $posted = array_sum(array_map(static fn (RubroObligado $line): float => $line->value, ObligacionAsiento::posted($settled->lines)));
        if ($settled->lines !== [] && $order->vatAccount !== '' && $order->vat > $posted) {
            return self::VAT_ABOVE_TOTAL;
        }
        if ($order->vatAccount !== '' && Query::select($this->connection, "SELECT 1 FROM cuentasnicsp WHERE cuenta = ? AND tipo = 'Auxiliar' LIMIT 1", [$order->vatAccount]) === []) {
            return sprintf(self::VAT_ACCOUNT_NOT_FOUND, $order->vatAccount);
        }
        return $settled->lines !== [] && $settled->withheld() > $settled->total ? self::WITHHOLDINGS_ABOVE_TOTAL : '';
    }

    /**
     * @return list<RubroObligado>
     *
     * @throws InvalidObligacion
     */
    private static function lines(NuevaObligacion $order, RpObligable $rp): array
    {
        return array_map(static function (array $line) use ($rp): RubroObligado {
            $rubro = $rp->line($line['line']) ?? throw new InvalidObligacion("Un rubro de la obligación no es del RP {$rp->number}.");
            $pair = ['debit' => $line['debit'], 'credit' => $line['credit']];
            if ($pair['debit'] === '' && $pair['credit'] === '') {
                // Con una sola pareja no hay nada que escoger.
                $pair = count($rubro->accounts) === 1 ? $rubro->accounts[0] : $pair;
            } elseif (! in_array($pair, $rubro->accounts, true)) {
                throw new InvalidObligacion("Las cuentas {$pair['debit']} y {$pair['credit']} no son del rubro {$rubro->line->account} en el destino de compra del RP.");
            }

            return new RubroObligado($rubro, $line['value'], $pair['debit'], $pair['credit']);
        }, $order->lines);
    }

    /**
     * @param  list<RubroObligado>  $lines
     * @return list<array{order: int, value: float, account: string}>
     *
     * @throws InvalidObligacion
     */
    private function amortizations(NuevaObligacion $order, RpObligable $rp, array $lines): array
    {
        $previous = array_column($rp->previous, null, 'order');

        return array_map(function (array $amortization) use ($order, $previous, $lines): array {
            $number = $amortization['order'];
            $found = $previous[$number] ?? throw new InvalidObligacion("La obligación {$number} no se puede amortizar: no está vigente en este RP.");
            if ($order->isAdvance && ! $found['is_advance']) {
                throw new InvalidObligacion("Un anticipo solo puede amortizar otros anticipos, y la obligación {$number} no lo es.");
            }
            if ($amortization['value'] > $found['available']) {
                throw new InvalidObligacion("De la obligación {$number} solo quedan $".AuditDetail::amount($found['available']).' por amortizar.');
            }
            // La cuenta con que se causó: la del mismo rubro o, si no lo tiene, la primera.
            $account = (string) (Query::select(
                $this->connection,
                "SELECT cuenta_deb FROM tesoordenpago_cuenta WHERE id_orden = ? AND tipo_mov = '201' AND estado = 'S' AND cuenta_deb <> '' ORDER BY rubro = ? DESC, id LIMIT 1",
                [$number, $lines === [] ? '' : $lines[0]->rubro->line->account],
            )[0]['cuenta_deb'] ?? '');
            if ($account === '') {
                throw new InvalidObligacion("La obligación {$number} no tiene cuenta débito: no se puede amortizar.");
            }

            return $amortization + ['account' => $account];
        }, $order->amortizations);
    }

    /**
     * El porcentaje es el del destino de compra, el que ya tenía la obligación
     * o, en una agregada, el de la parametrización.
     *
     * @return list<RetencionAplicada>
     *
     * @throws InvalidObligacion
     */
    private function withholdings(NuevaObligacion $order, RpObligable $rp, float $base, int $number): array
    {
        if ($order->withholdings === []) {
            return [];
        }
        $kept = array_column(Query::select($this->connection, 'SELECT id_retencion, porcentaje FROM tesoordenpago_retenciones WHERE id_orden = ?', [$number]), 'porcentaje', 'id_retencion');
        $roundsToThousands = (Query::select($this->connection, 'SELECT redondeo_miles FROM configbasica LIMIT 1')[0]['redondeo_miles'] ?? '') === 'S';

        return array_map(function (array $line) use ($order, $rp, $base, $kept, $roundsToThousands): RetencionAplicada {
            $row = Query::select($this->connection, 'SELECT id, codigo, nombre, retencion, iva, estado FROM tesoretenciones WHERE id = ?', [$line['id']])[0] ?? null;
            if ($row === null || ($row['estado'] !== 'S' && ! isset($kept[$row['id']]))) {
                throw new InvalidObligacion("La retención {$line['id']} no existe o está inactiva.");
            }
            $percentage = $rp->withholdings[$row['id']] ?? round((float) $row['retencion'], 4);
            // Una del 100 % se guarda como 99.99, que es lo que cabe.
            if (isset($kept[$row['id']]) && (float) $kept[$row['id']] !== min(self::MAX_PERCENTAGE, round($percentage, 2))) {
                $percentage = (float) $kept[$row['id']];
            }

            return RetencionAplicada::of([
                'id' => (string) $row['id'],
                'code' => (string) $row['codigo'],
                'name' => (string) $row['nombre'],
                'percentage' => $percentage,
                'on_vat' => (string) $row['iva'] === '1',
            ], $base, $order->vat, $roundsToThousands, $line['base'], $line['value']);
        }, $order->withholdings);
    }

    /**
     * @return list<ComprobanteLine>
     *
     * @throws InvalidRetencionPago
     */
    private function entries(NuevaObligacion $order, ObligacionLiquidada $settled): array
    {
        $withholdings = [];
        if ($this->postsWithholdings()) {
            $withholdings = RetencionContable::forMysqli($this->connection)->orderLines(
                array_map(static fn (RubroObligado $line): array => [
                    'account' => $line->credit,
                    'name' => $line->rubro->accountName,
                    'value' => $line->value,
                    'cost_center' => $line->rubro->costCenter,
                ], $settled->lines),
                array_map(static fn (RetencionAplicada $withholding): array => ['id' => $withholding->id, 'name' => $withholding->label(), 'value' => $withholding->value], $settled->withholdings),
                $order->date,
                $settled->medium === 'CSF',
            );
        }

        return ObligacionAsiento::lines($order->thirdParty, $settled->lines, $order->vat, $order->vatAccount, $withholdings, $settled->amortizations);
    }

    /** Si las retenciones se contabilizan aquí o al pagar. */
    private function postsWithholdings(): bool
    {
        return ParametrosContables::paysThroughPayables($this->connection);
    }

    /**
     * Las columnas de la cabecera desde `tercero` hasta `anticipo`, en su orden.
     *
     * @return list<string>
     */
    private function headerValues(NuevaObligacion $order, ObligacionLiquidada $settled): array
    {
        $payable = (string) (Query::select($this->connection, "SELECT cuenta FROM cuentapagar WHERE estado = 'S' ORDER BY id LIMIT 1")[0]['cuenta'] ?? '');

        return [
            $order->thirdParty, $order->concept, (string) $settled->rp->value, (string) $settled->rp->balance(), (string) $settled->total, $payable,
            (string) $settled->withheld(), (string) $settled->base, (string) $order->vat, $order->isAdvance ? 'S' : '',
        ];
    }

    private function writeDetail(int $number, NuevaObligacion $order, ObligacionLiquidada $settled, string $login): void
    {
        foreach ($settled->lines as $line) {
            $rp = $line->rubro->line;
            Query::execute(
                $this->connection,
                "INSERT INTO tesoordenpago_det (id_orden, cuentap, cc, valor, estado, tipo_mov, vigencia, fuente, productoservicio, indicador_producto, medio_pago, codigo_vigenciag, codigo_politicap, bpim, seccion_presupuestal, tipo_gasto, divipola, chip, area, detalle_sectorial, meta)
                 VALUES (?, ?, ?, ?, 'S', '201', ?, ?, ?, ?, ?, ?, '', ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $number, $rp->account, $line->rubro->costCenter, (string) $line->value, $order->year(), $rp->source, $rp->productOrService, $rp->program, $rp->paymentMethod,
                    $rp->expenseValidity, $rp->project, $rp->budgetSection, $rp->expenseType, $rp->divipola, $rp->chip, (string) $rp->area, $rp->sectoralDetail, $rp->goal,
                ],
            );
            Query::execute(
                $this->connection,
                "INSERT INTO tesoordenpago_cuenta (id_orden, cuenta_deb, cuenta_cred, rubro, fuente, productoservicio, indicador_producto, tipo_mov, usuario, estado, bpim, seccion_presupuestal, tipo_gasto, codigo_vigenciag, medio_pago, area, detalle_sectorial)
                 VALUES (?, ?, ?, ?, ?, ?, ?, '201', ?, 'S', ?, ?, ?, ?, ?, ?, ?)",
                [
                    $number, $line->debit, $line->credit, $rp->account, $rp->source, $rp->productOrService, $rp->program, $login, $rp->project, $rp->budgetSection,
                    $rp->expenseType, $rp->expenseValidity, $rp->paymentMethod, (string) $rp->area, $rp->sectoralDetail,
                ],
            );
        }

        $isPosted = $this->postsWithholdings();
        foreach ($settled->withholdings as $withholding) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesoordenpago_retenciones (id_retencion, id_orden, porcentaje, valor, estado, causacion, pasa_ppto, base) VALUES (?, ?, ?, ?, 'S', ?, ?, ?)",
                [$withholding->id, $number, (string) min(self::MAX_PERCENTAGE, $withholding->percentage), (string) $withholding->value, $isPosted ? 'orden' : 'egreso', $isPosted ? 'S' : 'N', (string) $withholding->base],
            );
            Query::execute($this->connection, 'INSERT INTO tesoordenpago_retenciones_manual_automatico (id_orden, id_retencion, automatico) VALUES (?, ?, ?)', [$number, $withholding->id, $withholding->isValueWritten ? '0' : '1']);
        }
        foreach ($settled->amortizations as $amortization) {
            Query::execute($this->connection, 'INSERT INTO tesoordenpago_bases (id_orden, id_ordenbase, valor, vigencia) VALUES (?, ?, ?, ?)', [$number, $amortization['order'], (string) $amortization['value'], $order->year()]);
        }
        Query::execute($this->connection, 'INSERT INTO tesoordenpago_comision (orden_id, comision) VALUES (?, ?)', [$number, $order->isCommission ? 'S' : 'N']);
        if ($order->vatAccount !== '' && $order->vat > 0) {
            Query::execute($this->connection, 'INSERT INTO tesoordenpagoivadescontable (id_orden, valor) VALUES (?, ?)', [$number, (string) $order->vat]);
        }
    }

    /**
     * Deja `ccpetrp.saldo` y `ccpetrp_detalle.saldo` como dicen los documentos.
     */
    private function refreshBalances(int $rp, string $year): void
    {
        $total = 0.0;
        foreach ($this->rps->balances($rp, $year) as $id => ['balance' => $balance]) {
            $total += $balance;
            Query::execute($this->connection, 'UPDATE ccpetrp_detalle SET saldo = ? WHERE id_cdpdetalle = ?', [(string) $balance, $id]);
        }
        Query::execute($this->connection, "UPDATE ccpetrp SET saldo = ? WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'", [(string) round($total, 2), $rp, $year]);
    }

    private function lockRp(int $rp, string $year): void
    {
        Query::select($this->connection, "SELECT saldo FROM ccpetrp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201' FOR UPDATE", [$rp, $year]);
    }

    /**
     * La cabecera de una obligación que se puede cambiar, bloqueada hasta el
     * final de la transacción: un egreso no la puede pagar mientras tanto.
     *
     * @return array{date: string, rp: int, year: string}
     *
     * @throws InvalidObligacion
     */
    private function lockPending(int $number): array
    {
        $row = Query::select($this->connection, "SELECT fecha, estado, id_rp, vigencia FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201' FOR UPDATE", [$number])[0]
            ?? throw new InvalidObligacion("La obligación {$number} no existe.");
        if ($row['estado'] !== 'S') {
            throw new InvalidObligacion('La obligación no está pendiente de pago: no se puede cambiar.');
        }
        $reason = $this->usedBy($number);
        if ($reason !== '') {
            throw new InvalidObligacion("La obligación {$number} no se puede cambiar: {$reason}.");
        }

        return ['date' => (string) $row['fecha'], 'rp' => (int) $row['id_rp'], 'year' => (string) $row['vigencia']];
    }

    /**
     * Lo que la auditoría muestra y compara.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select(
            $this->connection,
            "SELECT fecha, vigencia, id_rp, tercero, conceptorden, valorpagar, valorretenciones, base, iva, IF(anticipo = 'S', 'Sí', 'No') AS anticipo, IF(medio_pago = 2, 'SSF', 'CSF') AS medio,
                    COALESCE((SELECT IF(c.comision = 'S', 'Sí', 'No') FROM tesoordenpago_comision c WHERE c.orden_id = o.id_orden ORDER BY c.id DESC LIMIT 1), 'No') AS comision,
                    IF(EXISTS (SELECT 1 FROM tesoordenpagoivadescontable i WHERE i.id_orden = o.id_orden), 'Sí', 'No') AS iva_descontable
               FROM tesoordenpago o WHERE id_orden = ? AND tipo_mov = '201'",
            [$number],
        )[0];
        foreach (['valorpagar', 'valorretenciones', 'base', 'iva'] as $column) {
            $header[$column] = round((float) $header[$column], 2);
        }

        // Los textos se arman aquí y no con CONCAT: las tablas no tienen todas el mismo cotejamiento.
        $lines = [];
        $select = fn (string $sql): array => Query::select($this->connection, $sql, [$number]);
        foreach ($select("SELECT cuentap, indicador_producto, bpim, fuente, seccion_presupuestal, medio_pago, valor FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201' ORDER BY id_det") as $row) {
            $codes = array_filter([$row['indicador_producto'], $row['bpim'], $row['fuente'], $row['seccion_presupuestal'], $row['medio_pago']], static fn (mixed $code): bool => (string) $code !== '');
            $lines[] = ['Rubro', (string) $row['cuentap'], implode(' · ', $codes), AuditDetail::amount((float) $row['valor'])];
        }
        foreach ($select('SELECT t.codigo, t.nombre, r.porcentaje, r.base, r.valor FROM tesoordenpago_retenciones r LEFT JOIN tesoretenciones t ON t.id = r.id_retencion WHERE r.id_orden = ? ORDER BY t.id') as $row) {
            $lines[] = ['Retención', (string) $row['codigo'], "{$row['nombre']} ({$row['porcentaje']} % de ".AuditDetail::amount((float) $row['base']).')', AuditDetail::amount((float) $row['valor'])];
        }
        foreach ($select('SELECT id_ordenbase, valor FROM tesoordenpago_bases WHERE id_orden = ? ORDER BY id_ordenbase') as $row) {
            $lines[] = ['Amortiza', (string) $row['id_ordenbase'], 'Obligación anterior', AuditDetail::amount((float) $row['valor'])];
        }
        foreach (Query::select($this->connection, 'SELECT cuenta, detalle, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [self::VOUCHER_TYPE, $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], (string) $row['detalle'], AuditDetail::amount((float) $row[$column])];
                }
            }
        }

        return ['fields' => AuditSnapshot::fields($header, [
            'fecha' => 'Fecha', 'vigencia' => 'Vigencia', 'id_rp' => 'RP', 'tercero' => 'Tercero', 'conceptorden' => 'Concepto', 'valorpagar' => 'Valor', 'valorretenciones' => 'Retenciones',
            'base' => 'Base', 'iva' => 'IVA', 'iva_descontable' => 'IVA descontable', 'medio' => 'Medio de pago', 'anticipo' => 'Anticipo', 'comision' => 'Comisión',
        ]), 'lines' => $lines];
    }

    private static function mediumCode(ObligacionLiquidada $settled): int
    {
        return $settled->medium === 'SSF' ? 2 : 1;
    }

    /**
     * @return array<string, string>
     */
    private static function context(int $number): array
    {
        return ['Obligación' => (string) $number];
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * @param  list<string>  $dates
     *
     * @throws InvalidObligacion
     */
    private static function assertOpen(WriteGuard $guard, array $dates, string $refusal): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidObligacion($refusal);
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function atomically(callable $write): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $write();
            $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
