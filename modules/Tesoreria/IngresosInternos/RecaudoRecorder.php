<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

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
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use Modules\Tesoreria\RecaudoTransferencia\AfectacionPresupuestal;
use Modules\Tesoreria\RecaudoTransferencia\CuentaRecaudo;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaAsiento;
use mysqli;
use Throwable;

/**
 * Guarda, cambia, anula y refleja los recaudos de ingresos internos y de
 * transferencias (OrigenIngreso; movimiento 101), como lo hacía RecaudosModel:
 * la cabecera, un ingreso por cada línea de la liquidación, las filas del
 * presupuesto, que son las que lo ponen en la ejecución de ingresos, y el
 * comprobante tipo 25 o 14 con el número del recaudo.
 * La liquidación pasa a pagada, y vuelve a activa al anular.
 *
 * Se conserva a propósito, cada cosa con su prueba:
 * - las cuentas del concepto son las más nuevas, sin importar la fecha, como
 *   en la liquidación: el recaudo acredita la cuenta que ella debitó. Las de
 *   transferencias son las vigentes en la fecha del recaudo;
 * - contabiliza aunque el ingreso o la liquidación no lleven causación;
 * - un medio de pago de ingresos internos se guarda como `recaudado` "banco",
 *   con su cuenta contable;
 * - editar y reflejar vuelven a escribir todo desde la liquidación;
 * - anular conserva los ingresos y las filas del presupuesto.
 *
 * Las liquidaciones viejas guardaron el centro de costo en lugar de la sección
 * presupuestal, o quedaron sin fuente: al volver a escribir su recaudo se
 * conservan las que tenía, y una sin recaudar se rechaza hasta que se corrija.
 *
 * Cambia a propósito (docs/es/tesoreria/recaudo-ingresos-internos.md y
 * docs/es/tesoreria/recaudo-transferencia.md): los
 * valores salen de la liquidación y no de lo que mande el navegador; un
 * ingreso con varias líneas se reparte y solo usa su última vigencia; se
 * rechaza lo que dejaría el recaudo incompleto, y una fecha anterior a la de la
 * liquidación; editar revisa también la fecha
 * que tenía; anular exige que esté activo; reflejar usa la cuenta guardada
 * aunque ya no esté activa.
 */
final readonly class RecaudoRecorder
{
    public function __construct(
        private mysqli $connection,
        private LiquidacionTransferenciaCatalog $catalog,
        private CuentaRecaudoCatalog $accounts,
        private LiquidacionRepository $settlements,
        private RecaudoRepository $repository,
        private OrigenIngreso $origin = OrigenIngreso::Internos,
    ) {
    }

    /**
     * @return int el número del recaudo
     *
     * @throws InvalidRecaudo si la liquidación, la cuenta o la fecha no sirven, o un ingreso está mal parametrizado
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(NuevoRecaudo $collection, WriteGuard $guard, AuditContext $audit): int
    {
        self::assertOpen($guard, [$collection->date], 'guardar');
        // El catálogo lee por otra conexión: todo se lee antes de abrir la transacción.
        $settlement = $this->pending($collection->settlement);
        self::assertNotBefore($settlement, $collection->date);
        $this->assertInOrder($collection->date);
        $account = $this->accounts->choose($collection, $settlement->isCollectedInMedium());
        $booking = $this->booking($settlement, $collection->date, $account->account);
        $ownConcept = $collection->ownConcept($settlement->concept);

        return $this->atomically(function () use ($collection, $settlement, $account, $booking, $ownConcept, $guard, $audit): int {
            $this->lockPending($settlement);
            $values = [
                ...$this->columns($settlement, $collection->date, $account, $ownConcept),
                $this->origin->collectedSettlementColumn() => (string) $settlement->number,
                'estado' => Recaudo::ACTIVE,
                'tipo_mov' => RecaudoRepository::MOVEMENT,
                ...$this->origin->newCollectionColumns($settlement),
            ];
            Query::execute(
                $this->connection,
                "INSERT INTO {$this->origin->collectionTable()} (".implode(', ', array_keys($values)).') VALUES ('.implode(', ', array_fill(0, count($values), '?')).')',
                array_values($values),
            );
            $number = (int) $this->connection->insert_id;
            $this->writeLines($number, $collection->date, $ownConcept === '' ? $settlement->concept : $ownConcept, $settlement, $booking, $guard, replaces: false);
            Query::execute($this->connection, "UPDATE {$this->origin->settlementTable()} SET estado = 'P' WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $settlement->number]);

            $this->record($audit, AuditAction::Create, $this->origin->collectionAudit(), $number, new AuditDetail(
                [
                    'Consecutivo' => (string) $number,
                    'Fecha' => $collection->date,
                    'Liquidación' => (string) $settlement->number,
                    'Recaudado en' => trim($account->account.'-'.$account->name.' '.$account->number),
                    'Tercero' => $settlement->thirdParty.'-'.$settlement->thirdPartyName,
                    'Concepto' => $ownConcept === '' ? $settlement->concept : $ownConcept,
                    'Valor' => AuditDetail::amount((float) $settlement->total),
                ],
                ['Ingreso', 'Sección presupuestal', 'Fuente', 'Valor'],
                array_map(static fn (LiquidacionLine $line): array => [
                    $line->income.'-'.$line->incomeName,
                    $line->section.'-'.$line->sectionName,
                    trim($line->source.'-'.$line->sourceName, '-'),
                    AuditDetail::amount((float) $line->value),
                ], $settlement->lines),
            ));

            return $number;
        });
    }

    /**
     * Cambia la fecha, la cuenta y el concepto de un recaudo activo, y vuelve a escribir
     * sus ingresos, el presupuesto y el comprobante.
     *
     * @throws InvalidRecaudo si no existe, no está activo, la fecha está cerrada, la cuenta no sirve o un ingreso está mal parametrizado
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function update(int $number, NuevoRecaudo $change, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->stored($number);
        if (! $stored->isActive()) {
            throw new InvalidRecaudo('Este documento fue anulado, no se puede actualizar.');
        }
        self::assertOpen($guard, [$stored->date, $change->date], 'guardar');
        // Los que ya estaban antes de su liquidación se pueden corregir sin tocarles la fecha.
        if ($change->date !== $stored->date) {
            self::assertNotBefore($stored->settlement, $change->date);
        }
        $this->assertInOrder($change->date, $number, $stored->date);
        $account = $this->accounts->choose($change, $stored->settlement->isCollectedInMedium());

        $this->rewrite($stored, $change->date, $account, $change->ownConcept($stored->settlement->concept), $guard, $audit, AuditAction::Edit, $this->origin->collectionAudit());
    }

    /**
     * Vuelve a escribir los ingresos, el presupuesto y el comprobante desde
     * la liquidación, con la fecha, la cuenta y el concepto guardados.
     *
     * @throws InvalidRecaudo si no existe, está anulado, la fecha está cerrada o un ingreso está mal parametrizado
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function reflect(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->stored($number);
        self::assertOpen($guard, [$stored->date], 'reflejar');
        if ($stored->status === Recaudo::ANNULLED) {
            throw new InvalidRecaudo('Este documento fue anulado, no se puede reflejar.');
        }

        $this->rewrite($stored, $stored->date, $stored->collectedIn, $stored->ownConcept, $guard, $audit, AuditAction::Reflect, $this->origin->collectionReflectAudit());
    }

    /**
     * Anula un recaudo activo con su comprobante, y deja la liquidación activa
     * para que se pueda recaudar otra vez.
     *
     * @throws InvalidRecaudo si no existe, no está activo o la fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->stored($number);
        self::assertOpen($guard, [$stored->date], 'anular');

        $this->atomically(function () use ($number, $stored, $guard, $audit): void {
            $this->lockActive($number, 'anular');
            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey($this->origin->collectionVoucherType(), $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE {$this->origin->collectionTable()} SET estado = 'N' WHERE {$this->origin->collectionKey()} = ? AND tipo_mov = '101'", [(string) $number]);
            Query::execute($this->connection, "UPDATE {$this->origin->settlementTable()} SET estado = 'S' WHERE id_recaudo = ? AND tipo_mov = '101' AND estado = 'P'", [(string) $stored->settlement->number]);

            $this->record($audit, AuditAction::Annul, $this->origin->collectionAudit(), $number, new AuditDetail([
                'Consecutivo' => (string) $number,
                'Fecha' => $stored->date,
                'Liquidación' => (string) $stored->settlement->number,
                'Tercero' => $stored->settlement->thirdParty.'-'.$stored->settlement->thirdPartyName,
                'Concepto' => $stored->concept(),
                'Valor' => AuditDetail::amount((float) $stored->total),
                'Estado' => 'Activo → Anulado',
                'Estado de la liquidación' => $stored->settlement->status === Liquidacion::PAID ? 'Pagada → Pendiente de recaudo' : 'Sin cambio',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tiene',
            ]));
        });
    }

    /**
     * Una liquidación que se puede recaudar: activa y sin recaudo.
     *
     * @throws InvalidRecaudo
     */
    public function pending(int $number): Liquidacion
    {
        $settlement = $this->settlements->find($number) ?? throw new InvalidRecaudo("La liquidación {$number} no existe.");
        if ($settlement->collection !== null || $settlement->status === Liquidacion::PAID) {
            throw new InvalidRecaudo('Esta liquidación ya se guardó, intente con otro.');
        }
        if ($settlement->status !== Liquidacion::ACTIVE) {
            throw new InvalidRecaudo("La liquidación {$number} no está pendiente de recaudo.");
        }

        return $settlement;
    }

    /**
     * Las filas del presupuesto y las líneas del comprobante que quedarían.
     * No escribe nada.
     *
     * @param  string  $account  la cuenta contable en que entró el dinero
     * @param  list<array<string, mixed>>  $storedBudget  las filas que ya tenía el recaudo (Recaudo::$budget)
     * @return array{budget: list<array{account: string, value: string, year: string, source: string, product: string, section: string, medium: string, expenseValidity: int}>, voucher: list<ComprobanteLine>}
     *
     * @throws InvalidRecaudo si los ingresos no suman el total o uno está mal parametrizado
     */
    public function booking(Liquidacion $settlement, string $date, string $account, array $storedBudget = []): array
    {
        $sum = array_sum(array_map(static fn (LiquidacionLine $line): float => (float) $line->value, $settlement->lines));
        if ($settlement->lines === [] || abs($sum - (float) $settlement->total) >= 0.01) {
            throw new InvalidRecaudo("Los ingresos de la liquidación {$settlement->number} suman ".number_format($sum, 2).' y su total es '.number_format((float) $settlement->total, 2).': corríjala antes de recaudarla.');
        }
        $incomes = array_values(array_unique(array_map(static fn (LiquidacionLine $line): string => $line->income, $settlement->lines)));
        $refusal = IngresoParametrizacionCheck::forMysqli($this->connection)->refusal($incomes, AccountMark::DebitYes, true, $date, checksSource: false);
        if ($refusal !== null) {
            throw new InvalidRecaudo($refusal);
        }

        $sections = array_column($this->catalog->sections(), 'code');
        $budget = [];
        $voucher = [];
        foreach ($settlement->lines as $line) {
            $incomeLines = $this->catalog->incomeLines($line->income);
            $costCenter = $this->catalog->costCenterOf($line->section);
            foreach (AfectacionRecaudo::rows($incomeLines, $line, substr($date, 0, 4), ! $settlement->isCollectedInMedium()) as $row) {
                if ($line->source === '' || ! in_array($line->section, $sections, true)) {
                    $row = AfectacionRecaudo::completed($row, $incomeLines, $storedBudget, in_array($line->section, $sections, true))
                        ?? throw new InvalidRecaudo("El ingreso {$line->income} - {$line->incomeName} no tiene una sección presupuestal o una fuente válida: corríjalas en la liquidación {$settlement->number} (si ya está recaudada, anule antes el recaudo).");
                }
                $budget[] = $row;
            }
            // El comprobante se reparte como el de la liquidación, para cerrar las mismas cuentas.
            foreach (AfectacionPresupuestal::shares($incomeLines, $line->value) as $index => $share) {
                $entries = RecaudoTransferenciaAsiento::lines(
                    $account,
                    $settlement->thirdParty,
                    $costCenter,
                    $line->incomeName,
                    $share,
                    $this->conceptAccounts((string) $incomeLines[$index]['concepto'], $costCenter, $date),
                );
                if ($entries === []) {
                    throw new InvalidRecaudo("El concepto contable del ingreso {$line->income} - {$line->incomeName} no tiene cuenta débito para el centro de costo {$costCenter}.");
                }
                array_push($voucher, ...$entries);
            }
        }

        return ['budget' => $budget, 'voucher' => $voucher];
    }

    private function rewrite(Recaudo $stored, string $date, CuentaRecaudo $account, string $ownConcept, WriteGuard $guard, AuditContext $audit, AuditAction $action, string $function): void
    {
        if ($account->account === '') {
            throw new InvalidRecaudo("La cuenta en la que se recaudó ({$account->number}) ya no existe: elija otra.");
        }
        $settlement = $stored->settlement;
        $booking = $this->booking($settlement, $date, $account->account, $stored->budget);

        $this->atomically(function () use ($stored, $date, $account, $ownConcept, $settlement, $booking, $guard, $audit, $action, $function): void {
            $number = $stored->number;
            if ($action === AuditAction::Edit) {
                $this->lockActive($number, 'actualizar');
            }
            $before = $this->snapshot($number);
            $values = $this->columns($settlement, $date, $account, $ownConcept);
            Query::execute(
                $this->connection,
                "UPDATE {$this->origin->collectionTable()} SET ".implode(' = ?, ', array_keys($values))." = ? WHERE {$this->origin->collectionKey()} = ? AND tipo_mov = '101'",
                [...array_values($values), (string) $number],
            );
            $this->writeLines($number, $date, $ownConcept === '' ? $settlement->concept : $ownConcept, $settlement, $booking, $guard, replaces: true);
            $after = $this->snapshot($number);

            $this->record($audit, $action, $function, $number, AuditDetail::changes(
                ['Consecutivo' => (string) $number, 'Liquidación' => (string) $settlement->number]
                    + ($before['fields']['Concepto'] === $after['fields']['Concepto'] ? ['Concepto' => $after['fields']['Concepto']] : []),
                $before['fields'],
                $after['fields'],
                ['Tipo', 'Código', 'Valor'],
                $before['lines'],
                $after['lines'],
            ));
        });
    }

    /**
     * @param  array{budget: list<array<string, mixed>>, voucher: list<ComprobanteLine>}  $booking
     */
    private function writeLines(int $number, string $date, string $concept, Liquidacion $settlement, array $booking, WriteGuard $guard, bool $replaces): void
    {
        // También al crear, como la página vieja: el presupuesto no tiene llave con el recaudo.
        Query::execute($this->connection, "DELETE FROM {$this->origin->budgetTable()} WHERE idrecibo = ?", [(string) $number]);
        Query::execute($this->connection, "DELETE FROM {$this->origin->collectionTable()}_det WHERE {$this->origin->collectionKey()} = ?", [(string) $number]);
        foreach ($settlement->lines as $line) {
            Query::execute($this->connection, "INSERT INTO {$this->origin->collectionTable()}_det ({$this->origin->collectionKey()}, ingreso, valor, estado) VALUES (?, ?, ?, 'S')", [(string) $number, $line->income, $line->value]);
        }
        foreach ($booking['budget'] as $row) {
            Query::execute(
                $this->connection,
                "INSERT INTO {$this->origin->budgetTable()} (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$row['account'], (string) $number, $row['value'], $row['year'], $row['source'], $row['product'], $row['section'], $row['medium'], (string) $row['expenseValidity']],
            );
        }

        $store = new ComprobanteStore($this->connection);
        $stored = $replaces
            ? $store->rewrite(new ComprobanteKey($this->origin->collectionVoucherType(), $number), $date, $concept, $booking['voucher'], CabeceraTotals::DebitCredit, $guard)
            : $store->create($this->origin->collectionVoucherType(), $number, $date, $concept, $booking['voucher'], CabeceraTotals::DebitCredit, $guard);
        if ($this->origin === OrigenIngreso::Internos) {
            Query::execute($this->connection, "UPDATE tesosinreciboscaja SET id_comp = ? WHERE id_recibos = ? AND tipo_mov = '101'", [(string) $stored->headerId, (string) $number]);
        }
    }

    /**
     * Lo que se escribe igual al crear y al cambiar un recaudo.
     *
     * @return array<string, string> por columna
     */
    private function columns(Liquidacion $settlement, string $date, CuentaRecaudo $account, string $ownConcept): array
    {
        return [
            'fecha' => $date,
            'vigencia' => substr($date, 0, 4),
            ...$this->origin->collectionAccountColumns($account),
            $this->origin->collectionValueColumn() => $settlement->total,
            'mediopago' => $settlement->paymentMedium,
            'concepto' => $this->origin->collectionConcept($settlement, $ownConcept),
        ];
    }

    /**
     * Las cuentas del concepto de un ingreso: las más nuevas en ingresos
     * internos, como en su liquidación; las vigentes en la fecha en
     * transferencias.
     *
     * @return list<array<string, mixed>>
     */
    private function conceptAccounts(string $concept, string $costCenter, string $date): array
    {
        return $this->origin === OrigenIngreso::Internos
            ? $this->catalog->conceptAccounts($concept, $costCenter)
            : $this->catalog->conceptAccountsOn($concept, $costCenter, $date);
    }

    /**
     * @throws InvalidRecaudo si no existe
     */
    private function stored(int $number): Recaudo
    {
        return $this->repository->find($number) ?? throw new InvalidRecaudo("El recaudo {$number} no existe.");
    }

    /**
     * Bloquea la liquidación hasta el final de la transacción: dos personas no
     * la recaudan a la vez, ni cambia mientras se recauda.
     *
     * @throws InvalidRecaudo
     */
    private function lockPending(Liquidacion $settlement): void
    {
        $locked = Query::select($this->connection, "SELECT estado, fecha, tercero, concepto, CAST(valortotal AS CHAR) AS total FROM {$this->origin->settlementTable()} WHERE id_recaudo = ? AND tipo_mov = '101' FOR UPDATE", [(string) $settlement->number])[0] ?? null;
        $collected = Query::select($this->connection, "SELECT 1 FROM {$this->origin->collectionTable()} WHERE {$this->origin->collectedSettlementColumn()} = ? AND estado = 'S' AND tipo_mov = '101' LIMIT 1", [(string) $settlement->number]);
        if (($locked['estado'] ?? null) !== Liquidacion::ACTIVE || $collected !== []) {
            throw new InvalidRecaudo('Esta liquidación ya se guardó, intente con otro.');
        }
        if ([(string) $locked['fecha'], (string) $locked['tercero'], (string) $locked['concepto'], (string) $locked['total']] !== [$settlement->date, $settlement->thirdParty, $settlement->concept, $settlement->total]) {
            throw new InvalidRecaudo("La liquidación {$settlement->number} cambió mientras la recaudaba. Vuelva a elegirla.");
        }
    }

    /**
     * @throws InvalidRecaudo
     */
    private function lockActive(int $number, string $action): void
    {
        $status = Query::select($this->connection, "SELECT estado FROM {$this->origin->collectionTable()} WHERE {$this->origin->collectionKey()} = ? AND tipo_mov = '101' FOR UPDATE", [(string) $number])[0]['estado'] ?? null;
        if ($status !== Recaudo::ACTIVE) {
            throw new InvalidRecaudo("El recaudo {$number} no está activo, no se puede {$action}.");
        }
    }

    /**
     * Lo que la auditoría compara: la cabecera, los ingresos, el presupuesto y
     * el comprobante.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, "SELECT r.fecha, {$this->origin->collectionForm()} AS recaudado, {$this->origin->collectionAccount()} AS cuenta, IF(r.concepto = '', l.concepto, r.concepto) AS concepto, r.{$this->origin->collectionValueColumn()} AS valor FROM {$this->origin->collectionTable()} r JOIN {$this->origin->settlementTable()} l ON l.id_recaudo = r.{$this->origin->collectedSettlementColumn()} AND l.tipo_mov = '101' WHERE r.{$this->origin->collectionKey()} = ? AND r.tipo_mov = '101'", [(string) $number])[0] ?? null;
        $lines = array_map(
            static fn (array $row): array => ['Ingreso', (string) $row['ingreso'], AuditSnapshot::text($row['valor'])],
            Query::select($this->connection, "SELECT ingreso, valor FROM {$this->origin->collectionTable()}_det WHERE {$this->origin->collectionKey()} = ? ORDER BY id_det", [(string) $number]),
        );
        foreach (Query::select($this->connection, "SELECT cuenta, fuente, seccion_presupuestal, medio_pago, valor FROM {$this->origin->budgetTable()} WHERE idrecibo = ? ORDER BY id", [(string) $number]) as $row) {
            $lines[] = ['Presupuesto', "{$row['cuenta']} · {$row['fuente']} · {$row['seccion_presupuestal']} · {$row['medio_pago']}", AuditSnapshot::text($row['valor'])];
        }
        foreach (Query::select($this->connection, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [$this->origin->collectionVoucherType(), (string) $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], AuditSnapshot::text($row[$column])];
                }
            }
        }

        return [
            'fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'recaudado' => 'Forma de recaudo', 'cuenta' => 'Cuenta', 'concepto' => 'Concepto', 'valor' => 'Valor']),
            'lines' => $lines,
        ];
    }

    private function record(AuditContext $audit, AuditAction $action, string $function, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, $function, (string) $number, $detail));
    }

    /**
     * El dinero no puede entrar antes de liquidarse; el mismo día sí.
     *
     * @throws InvalidRecaudo
     */
    private static function assertNotBefore(Liquidacion $settlement, string $date): void
    {
        if ($date < $settlement->date) {
            throw new InvalidRecaudo("La fecha del recaudo no puede ser anterior a la de la liquidación {$settlement->number} (".implode('/', array_reverse(explode('-', $settlement->date))).').');
        }
    }

    /**
     * @throws InvalidRecaudo
     */
    private function assertInOrder(string $date, int $number = 0, string $storedDate = ''): void
    {
        $refusal = $this->origin->collectionOrder($this->connection)->refusal($date, $number, $storedDate);
        if ($refusal !== '') {
            throw new InvalidRecaudo($refusal);
        }
    }

    /**
     * @param  list<string>  $dates
     *
     * @throws InvalidRecaudo
     */
    private static function assertOpen(WriteGuard $guard, array $dates, string $action): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidRecaudo("No es posible {$action}, la fecha está bloqueada.");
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
