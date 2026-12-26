<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Consignacion;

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
use mysqli;
use Throwable;

/**
 * Guarda, cambia y anula las consignaciones: la cabecera
 * (`tesoconsignaciones_cab`), sus líneas (`tesoconsignaciones`) y su
 * comprobante, tipo 8 con el número de la consignación.
 *
 * Se conserva de la pantalla anterior, cada cosa con su prueba:
 * - por cada línea, un débito a la cuenta contable del banco y un crédito a la
 *   cuenta de caja, con el banco como tercero y el concepto como detalle;
 * - la vigencia es el año en que se registra, no el de la fecha;
 * - la fecha no tiene que seguir el orden de las demás consignaciones;
 * - no escribe en el presupuesto.
 *
 * Cambia a propósito (docs/es/tesoreria/consignaciones.md): se editan también
 * las líneas; sin cuenta de caja configurada no se guarda, y lo dice; `tpago` y
 * `cheque` llevan 'E' (efectivo) y vacío, como las consignaciones históricas, y
 * no los 2 y 3 fijos; anular bloquea la fila y no repite una anulación.
 */
final class ConsignacionRecorder
{
    public const int VOUCHER_TYPE = 8;

    public const string AUDIT_FUNCTION = 'Consignaciones';

    public const string NOT_ALLOWED = 'No es posible guardar: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ALLOWED_TO_ANNUL = 'No es posible anular: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ACTIVE = 'La consignación está anulada: no se puede cambiar.';

    public const string NO_CASH_ACCOUNT = 'Falta la cuenta de caja en los parámetros de Tesorería: sin ella no se puede armar el comprobante.';

    private const array LINE_COLUMNS = ['Tipo', 'Número o cuenta', 'Banco', 'Centro de costo', 'Valor'];

    public function __construct(
        private readonly mysqli $connection,
        private readonly ConsignacionCatalog $catalog,
    ) {
    }

    /**
     * @return int el número de la consignación
     *
     * @throws InvalidConsignacion si la fecha está cerrada o falta la cuenta de caja
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(Consignacion $consignment, WriteGuard $guard, AuditContext $audit): int
    {
        self::assertOpen($guard, [$consignment->date], self::NOT_ALLOWED);
        $voucherLines = $this->voucherLines($consignment);

        return $this->atomically(function () use ($consignment, $voucherLines, $guard, $audit): int {
            Query::execute(
                $this->connection,
                "INSERT INTO tesoconsignaciones_cab (id_comp, fecha, vigencia, estado, concepto) VALUES (0, ?, ?, 'S', ?)",
                [$consignment->date, substr($audit->recordedAt, 0, 4), $consignment->concept],
            );
            $number = (int) $this->connection->insert_id;
            $this->insertLines($number, $consignment);
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $consignment->date, $consignment->concept, $voucherLines, CabeceraTotals::DebitCredit, $guard);

            $saved = $this->snapshot($number);
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(['Consignación' => (string) $number] + $saved['fields'], self::LINE_COLUMNS, $saved['lines']));

            return $number;
        });
    }

    /**
     * Cambia una consignación activa y vuelve a escribir sus líneas y su
     * comprobante. Conserva el número y la vigencia.
     *
     * @throws InvalidConsignacion si está anulada, una de las fechas está cerrada o falta la cuenta de caja
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function update(int $number, Consignacion $consignment, WriteGuard $guard, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $consignment, $guard, $audit): void {
            $stored = $this->lockActive($number);
            self::assertOpen($guard, [$stored['fecha'], $consignment->date], self::NOT_ALLOWED);
            $voucherLines = $this->voucherLines($consignment);

            $before = $this->snapshot($number);
            Query::execute($this->connection, 'UPDATE tesoconsignaciones_cab SET fecha = ?, concepto = ? WHERE id_consignacion = ?', [$consignment->date, $consignment->concept, $number]);
            Query::execute($this->connection, 'DELETE FROM tesoconsignaciones WHERE id_consignacioncab = ?', [$number]);
            $this->insertLines($number, $consignment);
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $consignment->date, $consignment->concept, $voucherLines, CabeceraTotals::DebitCredit, $guard);
            $after = $this->snapshot($number);

            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(['Consignación' => (string) $number], $before['fields'], $after['fields'], self::LINE_COLUMNS, $before['lines'], $after['lines']));
        });
    }

    /**
     * Anula una consignación activa con sus líneas y su comprobante, si lo tiene.
     *
     * @throws InvalidConsignacion si no existe, ya está anulada o su fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditContext $audit): void
    {
        $this->atomically(function () use ($number, $guard, $audit): void {
            $stored = $this->lockActive($number);
            self::assertOpen($guard, [$stored['fecha']], self::NOT_ALLOWED_TO_ANNUL);
            $saved = $this->snapshot($number);

            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE tesoconsignaciones_cab SET estado = 'N' WHERE id_consignacion = ?", [$number]);
            Query::execute($this->connection, "UPDATE tesoconsignaciones SET estado = 'N' WHERE id_consignacioncab = ?", [$number]);

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail(['Consignación' => (string) $number] + $saved['fields'] + [
                'Estado' => 'Activa → Anulada',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tenía uno activo',
            ]));
        });
    }

    /**
     * Las líneas del comprobante que quedaría. No escribe nada.
     *
     * @return list<ComprobanteLine>
     *
     * @throws InvalidConsignacion si la entidad no tiene cuenta de caja
     */
    public function voucherLines(Consignacion $consignment): array
    {
        $cash = $this->catalog->cashAccount();
        if ($cash === '') {
            throw new InvalidConsignacion(self::NO_CASH_ACCOUNT);
        }

        $voucherLines = [];
        foreach ($consignment->lines as $line) {
            $voucherLines[] = ComprobanteLine::of($line->account, $line->holder, $line->costCenter, $consignment->concept, $line->value, 0.0, ['warehouse_location' => '']);
            $voucherLines[] = ComprobanteLine::of($cash, $line->holder, $line->costCenter, $consignment->concept, 0.0, $line->value, ['warehouse_location' => '']);
        }

        return $voucherLines;
    }

    /**
     * @return array{fecha: string}
     *
     * @throws InvalidConsignacion
     */
    private function lockActive(int $number): array
    {
        $row = Query::select($this->connection, 'SELECT fecha, estado FROM tesoconsignaciones_cab WHERE id_consignacion = ? FOR UPDATE', [$number])[0]
            ?? throw new InvalidConsignacion("La consignación {$number} no existe.");
        if ($row['estado'] !== 'S') {
            throw new InvalidConsignacion(self::NOT_ACTIVE);
        }

        return ['fecha' => (string) $row['fecha']];
    }

    private function insertLines(int $number, Consignacion $consignment): void
    {
        foreach ($consignment->lines as $line) {
            Query::execute(
                $this->connection,
                "INSERT INTO tesoconsignaciones (id_consignacioncab, fecha, ntransaccion, cc, ncuentaban, tercero, tpago, cheque, valor, estado) VALUES (?, ?, ?, ?, ?, ?, 'E', '', ?, 'S')",
                [$number, $consignment->date, $line->transaction, $line->costCenter, $line->accountNumber, $line->holder, (string) $line->value],
            );
        }
    }

    /**
     * Lo que la auditoría muestra y compara: la cabecera, las consignaciones y
     * el comprobante.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, 'SELECT fecha, concepto FROM tesoconsignaciones_cab WHERE id_consignacion = ?', [$number])[0];
        $rows = Query::select($this->connection, 'SELECT ntransaccion, ncuentaban, cc, valor FROM tesoconsignaciones WHERE id_consignacioncab = ? ORDER BY id_consignacion', [$number]);
        $header['valor'] = round(array_sum(array_map('floatval', array_column($rows, 'valor'))), 2);
        $lines = array_map(
            static fn (array $row): array => ['Consignación', (string) $row['ntransaccion'], (string) $row['ncuentaban'], (string) $row['cc'], AuditDetail::amount((float) $row['valor'])],
            $rows,
        );
        foreach (Query::select($this->connection, 'SELECT cuenta, centrocosto, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [self::VOUCHER_TYPE, $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], '', (string) $row['centrocosto'], AuditDetail::amount((float) $row[$column])];
                }
            }
        }

        return ['fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'concepto' => 'Concepto', 'valor' => 'Valor']), 'lines' => $lines];
    }

    private function audit(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * @param  list<string>  $dates
     *
     * @throws InvalidConsignacion
     */
    private static function assertOpen(WriteGuard $guard, array $dates, string $refusal): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidConsignacion($refusal);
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
