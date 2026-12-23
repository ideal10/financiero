<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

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
use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use mysqli;
use Throwable;

/**
 * Guarda, cambia y anula las liquidaciones de otros tributos (`tesorecaudos`)
 * con su comprobante tipo 2, que lleva el número de la liquidación. El asiento
 * es de LiquidacionAsiento. El presupuesto lo escribe después el recibo de caja.
 *
 * Cambia a propósito (docs/es/tesoreria/liquidacion-otros-tributos.md): el
 * total es la suma de las líneas; `id_comp` vuelve a ser el id de la cabecera
 * del comprobante; guardar rechaza un ingreso mal parametrizado y una fecha
 * fuera de orden; se puede editar; y solo se anula una activa, sin recibo de
 * caja y con la fecha abierta.
 */
final readonly class LiquidacionRecorder
{
    public const int VOUCHER_TYPE = 2;

    /** El tipo de `tesoreciboscaja` que cobra otros tributos. */
    public const string RECEIPT_TYPE = '3';

    /** Como quedó en la auditoría con la página vieja. */
    /** Lo que cabe en `tesorecaudo_factura_elec.factura_electronica`. */
    public const int INVOICE_LENGTH = 30;

    public const string AUDIT_FUNCTION = 'Liquidación otros tributos';

    private LiquidacionAsiento $entries;

    public function __construct(private mysqli $connection, LiquidacionCatalog $catalog)
    {
        $this->entries = new LiquidacionAsiento($catalog);
    }

    /**
     * @return int el número de la liquidación
     *
     * @throws InvalidLiquidacion si la fecha está cerrada o fuera de orden, o un ingreso está mal parametrizado
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(NuevaLiquidacion $settlement, WriteGuard $guard, AuditContext $audit): int
    {
        self::assertOpen($guard, [$settlement->date], 'guardar');
        $this->assertInOrder($settlement->date);
        // El catálogo lee por otra conexión: todo se lee antes de abrir la transacción.
        $voucher = $this->voucherLines($settlement);

        return $this->atomically(function () use ($settlement, $voucher, $guard, $audit): int {
            Query::execute(
                $this->connection,
                "INSERT INTO tesorecaudos (id_comp, fecha, vigencia, tercero, valortotal, concepto, estado) VALUES (0, ?, ?, ?, ?, ?, 'S')",
                [$settlement->date, $settlement->fiscalYear(), $settlement->thirdParty, self::decimal($settlement->total()), $settlement->concept],
            );
            $number = (int) $this->connection->insert_id;
            $this->writeLines($number, $settlement->lines);
            $header = (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $settlement->date, $settlement->concept, $voucher, CabeceraTotals::Full, $guard);
            $this->linkVoucher($number, $header->headerId);
            $this->record($audit, AuditAction::Create, $number, new AuditDetail(
                [
                    'Consecutivo' => (string) $number,
                    'Fecha' => $settlement->date,
                    'Tercero' => $settlement->thirdParty,
                    'Concepto' => $settlement->concept,
                    'Valor' => AuditDetail::amount($settlement->total()),
                ],
                ['Ingreso', 'Valor'],
                array_map(static fn (LiquidacionLine $line): array => [
                    $line->income.'-'.$line->incomeName,
                    AuditDetail::amount((float) $line->value),
                ], $settlement->lines),
            ));

            return $number;
        });
    }

    /**
     * Cambia una liquidación activa y sin recibo de caja, y vuelve a escribir
     * su comprobante.
     *
     * @throws InvalidLiquidacion si no existe, no se puede cambiar, la fecha está cerrada o fuera de orden, o un ingreso está mal parametrizado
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
                'UPDATE tesorecaudos SET fecha = ?, vigencia = ?, tercero = ?, valortotal = ?, concepto = ? WHERE id_recaudo = ?',
                [$settlement->date, $settlement->fiscalYear(), $settlement->thirdParty, self::decimal($settlement->total()), $settlement->concept, (string) $number],
            );
            Query::execute($this->connection, 'DELETE FROM tesorecaudos_det WHERE id_recaudo = ?', [(string) $number]);
            $this->writeLines($number, $settlement->lines);
            $header = (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $settlement->date, $settlement->concept, $voucher, CabeceraTotals::Full, $guard);
            $this->linkVoucher($number, $header->headerId);

            $after = $this->snapshot($number);
            $this->record($audit, AuditAction::Edit, $number, AuditDetail::changes(
                ['Consecutivo' => (string) $number],
                $before['fields'],
                $after['fields'],
                ['Tipo', 'Código', 'Valor'],
                $before['lines'],
                $after['lines'],
            ));
        });
    }

    /**
     * Anula una liquidación activa y sin recibo de caja, con su comprobante.
     * Los ingresos se conservan.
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
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE tesorecaudos SET estado = 'N' WHERE id_recaudo = ?", [(string) $number]);

            $this->record($audit, AuditAction::Annul, $number, new AuditDetail([
                'Consecutivo' => (string) $number,
                'Fecha' => $stored['fecha'],
                'Tercero' => $stored['tercero'],
                'Concepto' => $stored['concepto'],
                'Valor' => AuditDetail::amount((float) $stored['valortotal']),
                'Estado' => 'Pendiente de recaudo → Anulada',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tiene',
            ]));
        });
    }

    /**
     * Registra el número de la factura electrónica, o lo quita si llega vacío.
     * No toca la contabilidad, así que sirve también para una ya pagada o de un
     * periodo cerrado.
     *
     * @throws InvalidLiquidacion si no existe, está anulada o reversada, o el número no cabe
     */
    public function registerInvoice(int $number, string $invoice, AuditContext $audit): void
    {
        $invoice = trim($invoice);
        if (mb_strlen($invoice) > self::INVOICE_LENGTH) {
            throw new InvalidLiquidacion('El número de la factura no puede pasar de '.self::INVOICE_LENGTH.' caracteres.');
        }

        $this->atomically(function () use ($number, $invoice, $audit): void {
            $status = Query::select($this->connection, 'SELECT estado FROM tesorecaudos WHERE id_recaudo = ? FOR UPDATE', [(string) $number])[0]['estado']
                ?? throw new InvalidLiquidacion("La liquidación {$number} no existe.");
            if (in_array($status, [Liquidacion::ANNULLED, Liquidacion::REVERSED], true)) {
                throw new InvalidLiquidacion("La liquidación {$number} está anulada o reversada, no se le puede registrar una factura.");
            }
            $stored = (string) (Query::select($this->connection, 'SELECT factura_electronica FROM tesorecaudo_factura_elec WHERE id_tesorecaudo = ? ORDER BY id DESC LIMIT 1', [(string) $number])[0]['factura_electronica'] ?? '');
            if ($stored === $invoice) {
                return;
            }
            Query::execute($this->connection, 'DELETE FROM tesorecaudo_factura_elec WHERE id_tesorecaudo = ?', [(string) $number]);
            if ($invoice !== '') {
                Query::execute($this->connection, 'INSERT INTO tesorecaudo_factura_elec (id_tesorecaudo, factura_electronica) VALUES (?, ?)', [(string) $number, $invoice]);
            }
            $this->record($audit, AuditAction::Edit, $number, new AuditDetail([
                'Consecutivo' => (string) $number,
                'Factura electrónica' => ($stored === '' ? 'Sin registrar' : $stored).' → '.($invoice === '' ? 'Sin registrar' : $invoice),
            ]));
        });
    }

    /**
     * Las líneas del comprobante que quedaría. No escribe nada.
     *
     * @return list<ComprobanteLine>
     *
     * @throws InvalidLiquidacion si un ingreso está mal parametrizado
     */
    public function voucherLines(NuevaLiquidacion $settlement): array
    {
        // Las mismas revisiones con que el recibo de caja la va a cobrar, y además la cuenta crédito.
        $check = IngresoParametrizacionCheck::forMysqli($this->connection);
        $incomes = array_map(static fn (LiquidacionLine $line): string => $line->income, $settlement->lines);
        $refusal = $check->refusal($incomes, AccountMark::DebitYes, true, $settlement->date)
            ?? $check->refusal($incomes, AccountMark::DebitNo, false, $settlement->date);
        if ($refusal !== null) {
            throw new InvalidLiquidacion($refusal);
        }

        return $this->entries->lines($settlement->thirdParty, $settlement->lines);
    }

    /**
     * `fuente` queda vacía, como la dejaba la página vieja: la pone el recibo
     * de caja, de la parametrización del ingreso.
     *
     * @param  list<LiquidacionLine>  $lines
     */
    private function writeLines(int $number, array $lines): void
    {
        foreach ($lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesorecaudos_det (id_recaudo, ingreso, valor, estado, fuente) VALUES (?, ?, ?, 'S', '')",
                [(string) $number, $line->income, $line->value],
            );
        }
    }

    private function linkVoucher(int $number, int $headerId): void
    {
        Query::execute($this->connection, 'UPDATE tesorecaudos SET id_comp = ? WHERE id_recaudo = ?', [(string) $headerId, (string) $number]);
    }

    /**
     * La cabecera guardada, bloqueada hasta el final de la transacción, para
     * que un recibo de caja o un cambio simultáneo espere.
     *
     * @return array{fecha: string, estado: string, tercero: string, concepto: string, valortotal: string}
     *
     * @throws InvalidLiquidacion si no existe, no está activa o ya tiene recibo de caja
     */
    private function changeable(int $number, string $action): array
    {
        $stored = Query::select($this->connection, 'SELECT fecha, estado, tercero, concepto, CAST(valortotal AS CHAR) AS valortotal FROM tesorecaudos WHERE id_recaudo = ? FOR UPDATE', [(string) $number])[0]
            ?? throw new InvalidLiquidacion("La liquidación {$number} no existe.");
        if ($stored['estado'] !== Liquidacion::ACTIVE) {
            throw new InvalidLiquidacion("Este documento está anulado, reversado o pagado, no se puede {$action}.");
        }
        $receipt = Query::select($this->connection, "SELECT id_recibos FROM tesoreciboscaja WHERE id_recaudo = ? AND tipo = ? AND estado = 'S' LIMIT 1", [(string) $number, self::RECEIPT_TYPE])[0]['id_recibos'] ?? null;
        if ($receipt !== null) {
            throw new InvalidLiquidacion("La liquidación {$number} ya tiene el recibo de caja {$receipt}, no se puede {$action}.");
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
        $header = Query::select($this->connection, 'SELECT fecha, concepto, tercero, valortotal FROM tesorecaudos WHERE id_recaudo = ?', [(string) $number])[0] ?? null;
        $lines = array_map(
            static fn (array $row): array => ['Ingreso', (string) $row['ingreso'], AuditSnapshot::text($row['valor'])],
            Query::select($this->connection, 'SELECT ingreso, valor FROM tesorecaudos_det WHERE id_recaudo = ? ORDER BY id_det', [(string) $number]),
        );
        foreach (Query::select($this->connection, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [self::VOUCHER_TYPE, (string) $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], AuditSnapshot::text($row[$column])];
                }
            }
        }

        return [
            'fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'concepto' => 'Concepto', 'tercero' => 'Tercero', 'valortotal' => 'Valor']),
            'lines' => $lines,
        ];
    }

    private function record(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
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
        $refusal = OrdenCronologico::liquidacionesOtrosTributos($this->connection)->refusal($date, $number, $storedDate);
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
