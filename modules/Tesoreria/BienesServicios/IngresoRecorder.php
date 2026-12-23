<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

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
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\OrdenCronologico;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\Reparto;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;
use Modules\Tesoreria\RetencionPago\RetencionParametrizacionCheck;
use mysqli;
use Throwable;

/**
 * Guarda, cambia y anula los recaudos de bienes y servicios: la cabecera
 * (`teso_ingreso_bienes_servicios`, movimiento 201), sus líneas (D ingresos, I
 * IVA, RL retenciones de la liquidación y RN las agregadas) y su comprobante
 * tipo 42.
 *
 * Escribe las mismas filas que teso-ingresoBienesServicios.php. Se conserva a
 * propósito, cada cosa con su prueba:
 * - la cabecera del comprobante queda con totales en cero;
 * - la causación se acredita a la cuenta débito de la parametrización más
 *   antigua del concepto, y el IVA, a la de la última línea;
 * - el IVA se empareja con las líneas por su posición, sin contar que alguna
 *   no tenga;
 * - no cambia el estado de la liquidación: se sabe que está recaudada porque
 *   tiene un recaudo activo.
 *
 * Las retenciones se reparten entre las líneas (Reparto), con todas las líneas
 * de su parametrización y la cuenta vigente en la fecha.
 *
 * Cambia a propósito (docs/es/tesoreria/ingreso-bienes-servicios.md): los
 * valores salen de la liquidación y no del navegador; la liquidación debe
 * estar pendiente; la fecha no puede ser anterior a la de ella ni romper el
 * orden de los recaudos; la cuenta debe estar activa y el concepto contable,
 * tener cuenta débito. Además escribe la ejecución de ingresos
 * (AfectacionIngreso), que la página vieja no afectaba.
 */
final readonly class IngresoRecorder
{
    public const int VOUCHER_TYPE = 42;

    public const string MOVEMENT = '201';

    public function __construct(
        private mysqli $connection,
        private IngresoCatalog $catalog,
    ) {
    }

    /**
     * @return int el número del recaudo
     *
     * @throws InvalidIngreso si la liquidación, la cuenta, la fecha o una retención no sirven
     * @throws InvalidRetencionPago si una retención está mal parametrizada
     * @throws InvalidComprobanteWrite si el periodo está cerrado o el comprobante no se puede escribir
     */
    public function create(NuevoIngreso $input, WriteGuard $guard, AuditContext $audit): int
    {
        $guard->assertOpen([$input->date]);

        return $this->atomically(function () use ($input, $guard, $audit): int {
            // Bloquea la liquidación: dos personas no la recaudan a la vez, ni la anulan mientras tanto.
            Query::select($this->connection, 'SELECT estado FROM tesobienesservicios WHERE id_recaudo = ? FOR UPDATE', [(string) $input->settlement]);
            $settlement = $this->pending($input->settlement);
            self::assertNotBefore($settlement, $input->date);
            $this->assertInOrder($input->date);
            $receipt = self::receipt($input, $this->account($input), $settlement, $this->catalog->addedWithholdings($input->withholdings));
            $booking = $this->booking($receipt);
            $budget = new AfectacionIngreso($this->connection);
            $budgetRows = $budget->rows($receipt->lines, $receipt->fiscalYear());

            $number = $this->catalog->nextNumber();
            Query::execute(
                $this->connection,
                "INSERT INTO teso_ingreso_bienes_servicios (id_recibos, fecha, vigencia, id_recaudo, cuentacaja, cuentabanco, concepto, tercero, valor, retencion, iva, neto_pagar, estado, tipo_mov)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'S', ?)",
                [$number, ...$this->headerColumns($receipt, $booking['vatTotal']), self::MOVEMENT],
            );
            $this->writeLines($number, $booking['lines']);
            $budget->write($number, $budgetRows);
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $receipt->date, strtoupper($receipt->concept), $booking['voucher'], CabeceraTotals::Zero, $guard);
            (new AuditLog($this->connection))->record(IngresoAudit::created($audit, $number, $receipt, $booking['vat'], $booking['vatTotal'], $budgetRows));

            return $number;
        });
    }

    /**
     * Cambia la fecha, la cuenta y el concepto de un recaudo activo, y vuelve a
     * escribir sus líneas, su presupuesto y su comprobante desde la liquidación, con la
     * parametrización actual. Las retenciones agregadas se conservan.
     *
     * @throws InvalidIngreso si no existe, no está activo, no tiene liquidación o la fecha o la cuenta no sirven
     * @throws InvalidRetencionPago si una retención está mal parametrizada
     * @throws InvalidComprobanteWrite si el periodo está cerrado o el comprobante no se puede escribir
     */
    public function update(int $number, NuevoIngreso $change, WriteGuard $guard, AuditContext $audit): void
    {
        $guard->assertOpen([$this->header($number)['fecha'], $change->date]);

        $this->atomically(function () use ($number, $change, $guard, $audit): void {
            $stored = $this->lockActive($number, 'actualizar');
            $settlement = $this->collected($number);
            // Los que ya estaban antes de su liquidación se pueden corregir sin tocarles la fecha.
            if ($change->date !== $stored['fecha']) {
                self::assertNotBefore($settlement, $change->date);
            }
            $this->assertInOrder($change->date, $number, $stored['fecha']);
            $receipt = self::receipt($change, $this->account($change), $settlement, $this->storedWithholdings($number));
            $booking = $this->booking($receipt);

            $before = $this->snapshot($number);
            Query::execute(
                $this->connection,
                'UPDATE teso_ingreso_bienes_servicios SET fecha = ?, vigencia = ?, id_recaudo = ?, cuentacaja = ?, cuentabanco = ?, concepto = ?, tercero = ?, valor = ?, retencion = ?, iva = ?, neto_pagar = ? WHERE id_recibos = ?',
                [...$this->headerColumns($receipt, $booking['vatTotal']), (string) $number],
            );
            Query::execute($this->connection, 'DELETE FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = ?', [(string) $number]);
            $this->writeLines($number, $booking['lines']);
            $budget = new AfectacionIngreso($this->connection);
            $budget->write($number, $budget->rows($receipt->lines, $receipt->fiscalYear()));
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $receipt->date, strtoupper($receipt->concept), $booking['voucher'], CabeceraTotals::Zero, $guard);
            $after = $this->snapshot($number);

            (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Edit, IngresoAudit::FUNCTION_NAME, (string) $number, AuditDetail::changes(
                ['Recibo' => (string) $number, 'Liquidación' => (string) $settlement->number, 'Contribuyente' => trim($settlement->thirdParty.' - '.$settlement->thirdPartyName, ' -')],
                $before['fields'],
                $after['fields'],
                ['Tipo', 'Código', 'Valor'],
                $before['lines'],
                $after['lines'],
            )));
        });
    }

    /**
     * Anula un recaudo activo con su comprobante. Sale de la ejecución de
     * ingresos y la liquidación vuelve a quedar pendiente de recaudo.
     *
     * @throws InvalidIngreso si no existe o no está activo
     * @throws InvalidComprobanteWrite si el periodo está cerrado o el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $guard->assertOpen([$this->header($number)['fecha']]);

        $this->atomically(function () use ($number, $guard, $audit): void {
            $stored = $this->lockActive($number, 'anular');
            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE teso_ingreso_bienes_servicios SET estado = 'N' WHERE id_recibos = ?", [(string) $number]);

            (new AuditLog($this->connection))->record(new AuditEntry($audit, AuditAction::Annul, IngresoAudit::FUNCTION_NAME, (string) $number, new AuditDetail([
                'Recibo' => (string) $number,
                'Fecha' => $stored['fecha'],
                'Liquidación' => (string) (int) $stored['id_recaudo'],
                'Contribuyente' => $stored['tercero'],
                'Concepto' => $stored['concepto'],
                'Neto' => AuditDetail::amount((float) $stored['neto_pagar']),
                'Estado' => 'Activo → Anulado',
                'Estado de la liquidación' => (int) $stored['id_recaudo'] > 0 ? 'Recaudada → Pendiente de recaudo' : 'No tiene liquidación',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tiene',
            ])));
        });
    }

    /**
     * Una liquidación que se puede recaudar: activa y sin un recaudo activo.
     *
     * @throws InvalidIngreso
     */
    public function pending(int $number): LiquidacionPorRecaudar
    {
        $settlement = $this->catalog->settlement($number) ?? throw new InvalidIngreso("La liquidación {$number} no existe.");
        if ($settlement->status !== LiquidacionSearch::PENDING) {
            throw new InvalidIngreso("La liquidación {$number} está anulada.");
        }
        if ($settlement->collection !== null) {
            throw new InvalidIngreso("La liquidación {$number} ya la cobró el recaudo {$settlement->collection}.");
        }
        if ($settlement->lines === []) {
            throw new InvalidIngreso("La liquidación {$number} no tiene ingresos.");
        }

        return $settlement;
    }

    /**
     * La liquidación que cobró un recaudo.
     *
     * @throws InvalidIngreso si no existe el recaudo o se guardó sin liquidación, como dejaba la página vieja
     */
    public function collected(int $number): LiquidacionPorRecaudar
    {
        $settlement = $this->catalog->settlement((int) $this->header($number)['id_recaudo']);
        if ($settlement === null || $settlement->lines === []) {
            throw new InvalidIngreso("El recaudo {$number} no tiene una liquidación con ingresos: no se puede cambiar.");
        }

        return $settlement;
    }

    /**
     * Las retenciones que se agregaron al guardar un recaudo.
     *
     * @return list<RetencionIngreso>
     */
    public function storedWithholdings(int $number): array
    {
        return array_map(
            static fn (array $row): RetencionIngreso => new RetencionIngreso((string) $row['codigo'], (string) $row['nombre'], (string) $row['porcentaje'], (float) $row['valor'], RetencionIngreso::ADDED),
            Query::select($this->connection, "SELECT codigo, nombre, porcentaje, CAST(valor AS CHAR) AS valor FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = ? AND tipo = 'RN' ORDER BY id_det", [(string) $number]),
        );
    }

    /**
     * La cuenta contable en que entró el dinero.
     *
     * @throws InvalidIngreso si no hay caja, o la cuenta bancaria no existe o no está activa
     */
    public function account(NuevoIngreso $input): string
    {
        if ($input->mode === Ingreso::CASH) {
            return $this->catalog->cash()['account'] ?? throw new InvalidIngreso('No hay una cuenta de caja en los parámetros de tesorería.');
        }

        return $this->catalog->activeBankAccount($input->account)['account'] ?? throw new InvalidIngreso("La cuenta bancaria {$input->account} no existe o no está activa.");
    }

    /**
     * @param  list<RetencionIngreso>  $added
     *
     * @throws InvalidIngreso si las retenciones suman más que el valor
     */
    public static function receipt(NuevoIngreso $input, string $account, LiquidacionPorRecaudar $settlement, array $added): Ingreso
    {
        $receipt = new Ingreso(
            $input->date,
            $input->mode,
            $account,
            $settlement->number,
            $input->concept,
            $settlement->thirdParty,
            $settlement->value,
            $settlement->lines,
            [...$settlement->withholdings, ...$added],
            $settlement->vatWithheld,
            $settlement->generalWithheld,
        );
        $value = array_sum(array_map(static fn (IngresoLine $line): float => $line->value, $settlement->lines));
        if ($added !== [] && round($receipt->addedWithheld() + $settlement->generalWithheld - $value, 2) > 0) {
            throw new InvalidIngreso('Las retenciones no pueden sumar más que el valor sin IVA de la liquidación.');
        }

        return $receipt;
    }

    /**
     * Las líneas del recaudo, el IVA y el comprobante que quedarían. No escribe nada.
     *
     * @return array{
     *     lines: list<array{code: string, name: string, type: string, percentage: string, value: float, cost_center: string, source: string}>,
     *     vat: list<array{code: string, name: string, percentage: string, value: float}>,
     *     vatTotal: float,
     *     voucher: list<ComprobanteLine>,
     * }
     *
     * @throws InvalidIngreso si el concepto contable de un ingreso no tiene cuenta débito
     * @throws InvalidRetencionPago si una retención agregada está mal parametrizada
     */
    public function booking(Ingreso $receipt): array
    {
        $vat = $this->catalog->vat($receipt->lines);
        $lines = [];
        $voucher = [];

        // La cuenta débito de la causación de cada línea; el IVA se acredita a la de la última.
        $causationAccount = '';
        $causationAccounts = [];
        $values = array_map(static fn (IngresoLine $line): float => $line->value, $receipt->lines);
        $withheldByLine = Reparto::of(round($receipt->addedWithheld() + $receipt->generalWithheld, 2), $values);
        foreach ($receipt->lines as $index => $line) {
            $lines[] = self::receiptLine($line->incomeCode, $line->incomeName, 'D', '0', $line->total, $line->costCenter, $line->source);

            $value = round($line->value - $withheldByLine[$index], 2);
            $detail = 'Causación '.strtoupper($line->incomeName);
            $voucher[] = self::voucherLine($receipt, $receipt->account, $line->costCenter, $detail, $value, 0.0);
            $causationAccounts[$index] = $causationAccount = $this->catalog->oldestDebitAccount($receipt->date, $line->costCenter, $this->catalog->accountingConcept($line->incomeCode));
            if ($causationAccount === '') {
                throw new InvalidIngreso("El concepto contable del ingreso {$line->incomeCode} - {$line->incomeName} no tiene cuenta débito para el centro de costo {$line->costCenter} antes de esa fecha.");
            }
            $voucher[] = self::voucherLine($receipt, $causationAccount, $line->costCenter, $detail, 0.0, $value);
        }

        $costCenter = $receipt->lines[0]->costCenter ?? '';
        $source = $receipt->lines[0]->source ?? '';
        $savedVat = [];
        $vatWithheld = Reparto::of($receipt->vatWithheld, array_map(static fn (int $index): float => $receipt->lines[$index]->vat ?? 0.0, array_keys($vat['rows'])));
        foreach ($vat['rows'] as $index => $row) {
            $line = $receipt->lines[$index] ?? null;
            $lineVat = $line->vat ?? 0.0;
            $lines[] = self::receiptLine($row['code'], $row['name'], 'I', $row['percentage'], $lineVat, $costCenter, $source);
            $savedVat[] = ['code' => $row['code'], 'name' => $row['name'], 'percentage' => $row['percentage'], 'value' => $lineVat];

            $value = round($lineVat - ($vatWithheld[$index] ?? 0.0), 2);
            $voucher[] = self::voucherLine($receipt, $receipt->account, $costCenter, 'Iva '.strtoupper($row['name']), $value, 0.0);
            $voucher[] = self::voucherLine($receipt, $causationAccount, $costCenter, 'IG '.strtoupper($line->incomeName ?? ''), 0.0, $value);
        }

        foreach ($receipt->withholdings as $withholding) {
            $lines[] = self::receiptLine($withholding->code, $withholding->name, $withholding->isFromSettlement() ? 'RL' : 'RN', $withholding->percentage, $withholding->value, $costCenter, $source);
            if (! $withholding->isFromSettlement()) {
                array_push($voucher, ...$this->bookAdded($receipt, $withholding, $causationAccounts));
            }
        }

        return ['lines' => $lines, 'vat' => $savedVat, 'vatTotal' => $vat['total'], 'voucher' => $voucher];
    }

    /**
     * Una retención agregada en el ingreso: se reparte entre las líneas según
     * lo que vale cada una, y dentro de cada línea según los porcentajes de su
     * parametrización. Crédito a la cuenta débito de la causación, que ya no
     * se recauda, y débito a la del concepto de ingreso vigente en la fecha.
     *
     * @param  array<int, string>  $causationAccounts  por línea
     * @return list<ComprobanteLine>
     *
     * @throws InvalidRetencionPago si no existe, está mal parametrizada o no tiene cuenta débito vigente
     */
    private function bookAdded(Ingreso $receipt, RetencionIngreso $withholding, array $causationAccounts): array
    {
        if ($withholding->value <= 0) {
            return [];
        }
        $definition = RetencionDefiniciones::forMysqli($this->connection)->byCode($withholding->code)
            ?? throw new InvalidRetencionPago("La retención {$withholding->name} no existe.");
        RetencionParametrizacionCheck::forMysqli($this->connection)->assertUsable([$definition], checksBudget: false);

        $accounts = CuentasConcepto::forMysqli($this->connection);
        $lines = [];
        foreach (Reparto::of($withholding->value, array_map(static fn (IngresoLine $line): float => $line->value, $receipt->lines)) as $index => $amount) {
            $line = $receipt->lines[$index];
            foreach (Reparto::of($amount, $definition->percentages(), 100.0) as $part => $share) {
                if ($share <= 0) {
                    continue;
                }
                $account = $accounts->require($definition, CuentasConcepto::INCOME, $definition->lines[$part]->incomeConcept, $line->costCenter, $receipt->date, debit: true, strict: true);
                $lines[] = self::voucherLine($receipt, $causationAccounts[$index], $line->costCenter, 'Retención '.strtoupper($withholding->name), 0.0, $share);
                $lines[] = self::voucherLine($receipt, $account, $line->costCenter, 'Retención '.strtoupper($line->incomeName), $share, 0.0);
            }
        }

        return $lines;
    }

    /**
     * De `fecha` a `neto_pagar`, en el orden de la tabla.
     *
     * @return list<string|int|float>
     */
    private function headerColumns(Ingreso $receipt, float $vatTotal): array
    {
        $isCash = $receipt->mode === Ingreso::CASH;

        return [
            $receipt->date,
            $receipt->fiscalYear(),
            $receipt->settlement,
            $isCash ? $receipt->account : '',
            $isCash ? '' : $receipt->account,
            $receipt->concept,
            $receipt->thirdParty,
            $receipt->value,
            $receipt->withheldTotal(),
            $vatTotal,
            $receipt->netValue($vatTotal),
        ];
    }

    /**
     * @param  list<array{code: string, name: string, type: string, percentage: string, value: float, cost_center: string, source: string}>  $lines
     */
    private function writeLines(int $number, array $lines): void
    {
        foreach ($lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO teso_ingreso_bienes_servicios_det (id_det, id_recibos, codigo, nombre, tipo, porcentaje, valor, cc, fuente, estado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'S')",
                [$this->catalog->nextLineId(), $number, $line['code'], $line['name'], $line['type'], $line['percentage'], $line['value'], $line['cost_center'], $line['source']],
            );
        }
    }

    /**
     * @return array{code: string, name: string, type: string, percentage: string, value: float, cost_center: string, source: string}
     */
    private static function receiptLine(string $code, string $name, string $type, string $percentage, float $value, string $costCenter, string $source): array
    {
        return ['code' => $code, 'name' => $name, 'type' => $type, 'percentage' => $percentage, 'value' => $value, 'cost_center' => $costCenter, 'source' => $source];
    }

    private static function voucherLine(Ingreso $receipt, string $account, string $costCenter, string $detail, float $debit, float $credit): ComprobanteLine
    {
        return ComprobanteLine::of($account, $receipt->thirdParty, $costCenter, $detail, $debit, $credit);
    }

    /**
     * @return array<string, string>
     *
     * @throws InvalidIngreso si no existe
     */
    private function header(int $number, bool $locks = false): array
    {
        $row = Query::select(
            $this->connection,
            'SELECT fecha, id_recaudo, tercero, concepto, estado, CAST(neto_pagar AS CHAR) AS neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = ?'.($locks ? ' FOR UPDATE' : ''),
            [(string) $number],
        )[0] ?? throw new InvalidIngreso("El recaudo {$number} no existe.");

        return array_map('strval', $row);
    }

    /**
     * @return array<string, string> la cabecera, bloqueada hasta el final de la transacción
     *
     * @throws InvalidIngreso
     */
    private function lockActive(int $number, string $action): array
    {
        $header = $this->header($number, locks: true);
        if ($header['estado'] !== IngresoDetail::ACTIVE) {
            throw new InvalidIngreso("El recaudo {$number} no está activo, no se puede {$action}.");
        }

        return $header;
    }

    /**
     * Lo que la auditoría compara: la cabecera, las líneas, el presupuesto y el comprobante.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select(
            $this->connection,
            "SELECT fecha, IF(cuentabanco != '', 'Banco', 'Caja') AS forma, CONCAT(cuentacaja, cuentabanco) AS cuenta, concepto, valor, retencion, iva, neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = ?",
            [(string) $number],
        )[0] ?? null;
        $types = ['D' => 'Ingreso', 'I' => 'IVA', 'RL' => 'Retención liquidación', 'RN' => 'Retención agregada'];
        $lines = array_map(
            static fn (array $row): array => [$types[$row['tipo']] ?? (string) $row['tipo'], (string) $row['codigo'], AuditSnapshot::text($row['valor'])],
            Query::select($this->connection, 'SELECT tipo, codigo, valor FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = ? ORDER BY id_det', [(string) $number]),
        );
        foreach ((new AfectacionIngreso($this->connection))->stored($number) as $row) {
            $lines[] = ['Presupuesto', "{$row['account']} · {$row['source']} · {$row['section']} · {$row['medium']}", AuditSnapshot::text($row['value'])];
        }
        foreach (Query::select($this->connection, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [self::VOUCHER_TYPE, (string) $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], AuditSnapshot::text($row[$column])];
                }
            }
        }

        return [
            'fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'forma' => 'Recaudado en', 'cuenta' => 'Cuenta', 'concepto' => 'Concepto', 'valor' => 'Valor', 'retencion' => 'Retenciones', 'iva' => 'IVA', 'neto_pagar' => 'Neto']),
            'lines' => $lines,
        ];
    }

    /**
     * El dinero no puede entrar antes de liquidarse; el mismo día sí.
     *
     * @throws InvalidIngreso
     */
    private static function assertNotBefore(LiquidacionPorRecaudar $settlement, string $date): void
    {
        if ($date < $settlement->date) {
            throw new InvalidIngreso("La fecha del recaudo no puede ser anterior a la de la liquidación {$settlement->number} (".implode('/', array_reverse(explode('-', $settlement->date))).').');
        }
    }

    /**
     * @throws InvalidIngreso
     */
    private function assertInOrder(string $date, int $number = 0, string $storedDate = ''): void
    {
        $refusal = OrdenCronologico::ingresosBienesServicios($this->connection)->refusal($date, $number, $storedDate);
        if ($refusal !== '') {
            throw new InvalidIngreso($refusal);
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
