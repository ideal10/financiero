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
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaAsiento;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use mysqli;
use Throwable;

/**
 * Guarda, cambia, anula y refleja las liquidaciones de ingresos internos y de
 * transferencias (OrigenIngreso; movimiento 101) con su comprobante tipo 26 o
 * 28, como lo hacía LiquidacionesModel. El comprobante lleva el número de la
 * liquidación, y solo existe si hay causación contable y algún ingreso
 * contabiliza; la cabecera guarda el id del comprobante, o 0 si no hay. El
 * asiento es el de LiquidacionTransferenciaAsiento.
 *
 * Se conserva a propósito, cada cosa con su prueba:
 * - las cuentas del concepto son las más nuevas, sin importar la fecha del
 *   documento, y los valores no se redondean a centavos;
 * - reflejar escribe el comprobante aunque la liquidación no requiera
 *   causación, y sirve para cualquier estado menos anulada.
 *
 * Cambia a propósito (docs/es/tesoreria/liquidacion-ingresos-internos.md y
 * docs/es/tesoreria/liquidacion-transferencia.md): el
 * número lo da la tabla y no MAX + 1; el total es la suma de las líneas; un
 * ingreso con varias vigencias solo contabiliza la última; guardar rechaza un
 * ingreso mal parametrizado; editar revisa también la fecha que tenía;
 * reflejar no reescribe los ingresos.
 */
final readonly class LiquidacionRecorder
{
    public function __construct(
        private mysqli $connection,
        private LiquidacionTransferenciaCatalog $catalog,
        private LiquidacionRepository $repository,
        private OrigenIngreso $origin = OrigenIngreso::Internos,
    ) {
    }

    /**
     * @return int el número de la liquidación
     *
     * @throws InvalidLiquidacion si la fecha está cerrada o un ingreso está mal parametrizado
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(NuevaLiquidacion $settlement, WriteGuard $guard, AuditContext $audit): int
    {
        self::assertOpen($guard, [$settlement->date], 'guardar');
        $this->assertInOrder($settlement->date);
        // El catálogo lee por otra conexión: todo se lee antes de abrir la transacción.
        $voucher = $this->voucherLines($settlement);

        return $this->atomically(function () use ($settlement, $voucher, $guard, $audit): int {
            $number = $this->insert($this->origin->settlementTable(), [
                $this->origin->settlementVoucherColumn() => '0',
                'fecha' => $settlement->date,
                'vigencia' => $settlement->fiscalYear(),
                'tercero' => $settlement->thirdParty,
                'valortotal' => self::decimal($settlement->total()),
                'concepto' => $settlement->storedConcept(),
                'estado' => 'S',
                'tipo_mov' => LiquidacionRepository::MOVEMENT,
                'medio_pago' => $settlement->withFunds ? '1' : '2',
                ...$this->origin->settlementBlankColumns(),
            ]);
            $this->writeLines($number, $settlement->lines);
            $this->writeVoucher($number, $settlement->date, $settlement->storedConcept(), $voucher, $guard, replaces: false);
            $this->record($audit, AuditAction::Create, $this->origin->settlementAudit(), $number, new AuditDetail(
                [
                    'Consecutivo' => (string) $number,
                    'Fecha' => $settlement->date,
                    'Medio de pago' => $settlement->withFunds ? 'CSF' : 'SSF',
                    'Causación contable' => $settlement->accounted ? 'Sí' : 'No',
                    'Tercero' => $this->thirdPartyLabel($settlement->thirdParty),
                    'Concepto' => $settlement->storedConcept(),
                    'Valor' => AuditDetail::amount($settlement->total()),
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
     * Cambia una liquidación activa y sin recaudo, y vuelve a escribir su
     * comprobante (o lo borra, si ya no lleva causación).
     *
     * @throws InvalidLiquidacion si no existe, no se puede cambiar, la fecha está cerrada o un ingreso está mal parametrizado
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function update(int $number, NuevaLiquidacion $settlement, WriteGuard $guard, AuditContext $audit): void
    {
        $voucher = $this->voucherLines($settlement);

        $this->atomically(function () use ($number, $settlement, $voucher, $guard, $audit): void {
            $stored = $this->changeable($number, 'actualizar');
            self::assertOpen($guard, [$stored['fecha'], $settlement->date], 'guardar');
            $this->assertInOrder($settlement->date, $number, $stored['fecha']);
            $before = $this->snapshot($number);

            Query::execute(
                $this->connection,
                "UPDATE {$this->origin->settlementTable()} SET fecha = ?, vigencia = ?, tercero = ?, valortotal = ?, concepto = ?, medio_pago = ? WHERE id_recaudo = ? AND tipo_mov = '101'",
                [$settlement->date, $settlement->fiscalYear(), $settlement->thirdParty, self::decimal($settlement->total()), $settlement->storedConcept(), $settlement->withFunds ? '1' : '2', (string) $number],
            );
            Query::execute($this->connection, "DELETE FROM {$this->origin->settlementTable()}_det WHERE id_recaudo = ?", [(string) $number]);
            $this->writeLines($number, $settlement->lines);
            $this->writeVoucher($number, $settlement->date, $settlement->storedConcept(), $voucher, $guard, replaces: true);

            $this->recordChanges($audit, AuditAction::Edit, $this->origin->settlementAudit(), $number, $before);
        });
    }

    /**
     * Anula una liquidación activa y sin recaudo, con su comprobante. Los
     * ingresos se conservan.
     *
     * @throws InvalidLiquidacion si no existe, no se puede anular o la fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $guard, $audit): void {
            $stored = $this->changeable($number, 'anular');
            self::assertOpen($guard, [$stored['fecha']], 'anular');

            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey($this->origin->settlementVoucherType(), $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE {$this->origin->settlementTable()} SET estado = 'N' WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $number]);

            $this->record($audit, AuditAction::Annul, $this->origin->settlementAudit(), $number, new AuditDetail([
                'Consecutivo' => (string) $number,
                'Fecha' => $stored['fecha'],
                'Tercero' => $this->thirdPartyLabel((string) $stored['tercero']),
                'Concepto' => $stored['concepto'],
                'Valor' => AuditDetail::amount((float) $stored['valortotal']),
                'Estado' => 'Pendiente de recaudo → Anulada',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tiene',
            ]));
        });
    }

    /**
     * Vuelve a escribir el comprobante con lo que está guardado. No revisa
     * la parametrización, para poder arreglar documentos viejos.
     *
     * @throws InvalidLiquidacion si no existe, está anulada o la fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function reflect(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $settlement = $this->repository->find($number) ?? throw new InvalidLiquidacion("La liquidación {$number} no existe.");
        self::assertOpen($guard, [$settlement->date], 'reflejar');
        if ($settlement->status === Liquidacion::ANNULLED) {
            throw new InvalidLiquidacion('Este documento fue anulado, no se puede reflejar.');
        }
        $voucher = $this->entries($settlement->thirdParty, $settlement->lines);

        $this->atomically(function () use ($settlement, $voucher, $guard, $audit): void {
            $before = $this->snapshot($settlement->number);
            $this->writeVoucher($settlement->number, $settlement->date, $settlement->concept, $voucher, $guard, replaces: true);
            $this->recordChanges($audit, AuditAction::Reflect, $this->origin->settlementReflectAudit(), $settlement->number, $before);
        });
    }

    /**
     * Las líneas del comprobante que quedaría; vacías si no hay causación o
     * ningún ingreso contabiliza. No escribe nada.
     *
     * @return list<ComprobanteLine>
     *
     * @throws InvalidLiquidacion si un ingreso está mal parametrizado
     */
    public function voucherLines(NuevaLiquidacion $settlement): array
    {
        $this->assertParametrized($settlement);

        return $settlement->accounted ? $this->entries($settlement->thirdParty, $settlement->lines) : [];
    }

    /**
     * Las mismas revisiones de la liquidación de recaudo transferencia: con
     * causación hacen falta además las cuentas crédito, o el comprobante no
     * cuadraría.
     *
     * @throws InvalidLiquidacion
     */
    private function assertParametrized(NuevaLiquidacion $settlement): void
    {
        $check = IngresoParametrizacionCheck::forMysqli($this->connection);
        $incomes = array_values(array_unique(array_map(static fn (LiquidacionLine $line): string => $line->income, $settlement->lines)));

        $refusal = $check->refusal($incomes, AccountMark::DebitYes, true, $settlement->date, checksSource: false);
        if ($refusal === null && $settlement->accounted) {
            $posting = array_values(array_filter($incomes, fn (string $income): bool => in_array('S', array_column($this->catalog->incomeLines($income), 'contabiliza'), true)));
            $refusal = $check->refusal($posting, AccountMark::DebitNo, false, $settlement->date, checksSource: false);
        }
        if ($refusal !== null) {
            throw new InvalidLiquidacion($refusal);
        }
    }

    /**
     * @param  list<LiquidacionLine>  $lines
     * @return list<ComprobanteLine>
     */
    private function entries(string $thirdParty, array $lines): array
    {
        $entries = [];
        foreach ($lines as $line) {
            $costCenter = $this->catalog->costCenterOf($line->section);
            foreach ($this->catalog->incomeLines($line->income) as $incomeLine) {
                if ($incomeLine['contabiliza'] === 'S') {
                    $entries[] = LiquidacionTransferenciaAsiento::lines(
                        $thirdParty,
                        $costCenter,
                        $line->income,
                        $line->incomeName,
                        $line->value,
                        (string) $incomeLine['porcentaje'],
                        $this->catalog->conceptAccounts((string) $incomeLine['concepto'], $costCenter),
                    );
                }
            }
        }

        return array_merge(...$entries);
    }

    /**
     * @param  list<LiquidacionLine>  $lines
     */
    private function writeLines(int $number, array $lines): void
    {
        foreach ($lines as $line) {
            $this->insert($this->origin->settlementTable().'_det', [
                'id_recaudo' => (string) $number,
                'ingreso' => $line->income,
                'valor' => $line->value,
                'estado' => 'S',
                'cc' => $line->section,
                'fuente' => $line->source,
                ...$this->origin->settlementLineBlankColumns(),
            ]);
        }
    }

    /**
     * @param  list<ComprobanteLine>  $voucher
     */
    private function writeVoucher(int $number, string $date, string $concept, array $voucher, WriteGuard $guard, bool $replaces): void
    {
        $store = new ComprobanteStore($this->connection);
        $key = new ComprobanteKey($this->origin->settlementVoucherType(), $number);
        $headerId = 0;
        if ($voucher === []) {
            if ($replaces && $store->reader()->headerDates($key) !== []) {
                $store->delete($key, $guard);
            }
        } elseif ($replaces) {
            $headerId = $store->rewrite($key, $date, $concept, $voucher, CabeceraTotals::DebitCredit, $guard)->headerId;
        } else {
            $headerId = $store->create($this->origin->settlementVoucherType(), $number, $date, $concept, $voucher, CabeceraTotals::DebitCredit, $guard)->headerId;
        }
        Query::execute($this->connection, "UPDATE {$this->origin->settlementTable()} SET {$this->origin->settlementVoucherColumn()} = ? WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $headerId, (string) $number]);
    }

    /**
     * La cabecera guardada, bloqueada hasta el final de la transacción, para
     * que un recaudo o un cambio simultáneo espere.
     *
     * @return array{fecha: string, estado: string, tercero: string, concepto: string, valortotal: string}
     *
     * @throws InvalidLiquidacion si no existe, no está activa o ya tiene recaudo
     */
    private function changeable(int $number, string $action): array
    {
        $stored = Query::select($this->connection, "SELECT fecha, estado, tercero, concepto, CAST(valortotal AS CHAR) AS valortotal FROM {$this->origin->settlementTable()} WHERE id_recaudo = ? AND tipo_mov = '101' FOR UPDATE", [(string) $number])[0]
            ?? throw new InvalidLiquidacion("La liquidación {$number} no existe.");
        if ($stored['estado'] !== Liquidacion::ACTIVE) {
            throw new InvalidLiquidacion("Este documento está anulado, reversado o pagado, no se puede {$action}.");
        }
        $collection = Query::select($this->connection, "SELECT {$this->origin->collectionKey()} AS recaudo FROM {$this->origin->collectionTable()} WHERE {$this->origin->collectedSettlementColumn()} = ? AND estado = 'S' AND tipo_mov = '101' LIMIT 1", [(string) $number])[0]['recaudo'] ?? null;
        if ($collection !== null) {
            throw new InvalidLiquidacion("La liquidación {$number} ya tiene el recaudo {$collection}, no se puede {$action}.");
        }

        return array_map(strval(...), $stored);
    }

    /**
     * Lo que la auditoría compara: la cabecera, los ingresos y el comprobante.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, "SELECT fecha, concepto, tercero, valortotal, IF(medio_pago = '1', 'CSF', 'SSF') AS medio_pago FROM {$this->origin->settlementTable()} WHERE id_recaudo = ? AND tipo_mov = '101'", [(string) $number])[0] ?? null;
        $lines = array_map(
            static fn (array $row): array => ['Ingreso', trim("{$row['ingreso']} · {$row['cc']} · {$row['fuente']}", ' ·'), AuditSnapshot::text($row['valor'])],
            Query::select($this->connection, "SELECT ingreso, cc, fuente, valor FROM {$this->origin->settlementTable()}_det WHERE id_recaudo = ? ORDER BY id_det", [(string) $number]),
        );
        foreach (Query::select($this->connection, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [$this->origin->settlementVoucherType(), (string) $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], AuditSnapshot::text($row[$column])];
                }
            }
        }

        return [
            'fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'concepto' => 'Concepto', 'tercero' => 'Tercero', 'medio_pago' => 'Medio de pago', 'valortotal' => 'Valor']),
            'lines' => $lines,
        ];
    }

    /**
     * @param  array{fields: array<string, string>, lines: list<list<string>>}  $before
     */
    private function recordChanges(AuditContext $audit, AuditAction $action, string $function, int $number, array $before): void
    {
        $after = $this->snapshot($number);
        $this->record($audit, $action, $function, $number, AuditDetail::changes(
            ['Consecutivo' => (string) $number],
            $before['fields'],
            $after['fields'],
            ['Tipo', 'Código', 'Valor'],
            $before['lines'],
            $after['lines'],
        ));
    }

    private function record(AuditContext $audit, AuditAction $action, string $function, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, $function, (string) $number, $detail));
    }

    /**
     * @param  array<string, string>  $values  por columna
     */
    private function insert(string $table, array $values): int
    {
        Query::execute(
            $this->connection,
            "INSERT INTO {$table} (".implode(', ', array_keys($values)).') VALUES ('.implode(', ', array_fill(0, count($values), '?')).')',
            array_values($values),
        );

        return (int) $this->connection->insert_id;
    }

    private function thirdPartyLabel(string $document): string
    {
        return trim($document.' - '.(new LegacyNames($this->connection))->thirdParty($document), ' -');
    }

    private static function decimal(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    /**
     * @throws InvalidLiquidacion
     */
    private function assertInOrder(string $date, int $number = 0, string $storedDate = ''): void
    {
        $refusal = $this->origin->settlementOrder($this->connection)->refusal($date, $number, $storedDate);
        if ($refusal !== '') {
            throw new InvalidLiquidacion($refusal);
        }
    }

    /**
     * @param  list<string>  $dates
     *
     * @throws InvalidLiquidacion
     */
    private static function assertOpen(WriteGuard $guard, array $dates, string $action): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidLiquidacion("No es posible {$action}, la fecha está bloqueada.");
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
