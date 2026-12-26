<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\DevolucionComision\AuditoriaDevolucion;
use Modules\Tesoreria\DevolucionComision\AuditoriaDevolucionLog;
use mysqli;
use Throwable;

/**
 * Guarda, cambia y anula las legalizaciones de comisión: la cabecera
 * (`teso_legalizacion`), los gastos (`…_det`), los anexos (`…_anexos`) y su
 * comprobante, tipo 48 con el número de la legalización
 * (LegalizacionComisionAsiento), todo en una transacción.
 *
 * Se conserva: el número es el siguiente de la tabla, `valor_obligacion` es lo que
 * quedaba por legalizar, y una obligación tiene una sola legalización activa.
 *
 * Cambia a propósito (docs/es/tesoreria/legalizacion-comision.md): las reglas que
 * solo miraba el navegador se revisan aquí; dos usuarios a la vez no legalizan la
 * misma obligación ni toman el mismo número; al anular manda la fecha guardada, no
 * la que envía el navegador; se puede editar sin anular.
 */
final class LegalizacionComisionRecorder
{
    public const int VOUCHER_TYPE = 48;

    /** `teso_funciones.nombre`: por ella leen "Hecho por" los PDF. */
    public const string AUDIT_FUNCTION = 'Legalizacion Comision';

    public const string NOT_AVAILABLE = 'La obligación no existe, no es de una comisión o ya no tiene nada por legalizar.';

    public const string NOT_ALLOWED = 'No es posible %s: la fecha está en un periodo cerrado para usted.';

    public const string NOT_ACTIVE = 'La legalización está anulada: no se puede cambiar.';

    public const string BUSY = 'Otro usuario está guardando una legalización: intente de nuevo en unos segundos.';

    private const int LOCK_SECONDS = 10;

    private const array LINE_COLUMNS = ['Tipo', 'Concepto o cuenta', 'Tercero', 'Valor'];

    private readonly LegalizacionComisionAsiento $entry;

    public function __construct(private readonly mysqli $connection, private readonly LegalizacionComisionCatalog $catalog)
    {
        $this->entry = new LegalizacionComisionAsiento($catalog);
    }

    /**
     * @param  list<array{name: string, path: string}>  $attachments  los de AnexosLegalizacion::store()
     * @return int el número de la legalización
     *
     * @throws InvalidLegalizacionComision si la fecha está cerrada, la obligación no se puede legalizar o algo no se puede contabilizar
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function create(LegalizacionComision $settlement, WriteGuard $guard, AuditoriaDevolucion $audit, array $attachments = []): int
    {
        self::assertOpen($guard, [$settlement->date], 'guardar');

        return $this->exclusively(function () use ($settlement, $guard, $audit, $attachments): int {
            $obligation = $this->lockObligation($settlement->obligation);
            ['accounts' => $accounts, 'lines' => $voucherLines] = $this->entry->of($settlement, $obligation);

            $number = 1 + (int) Query::select($this->connection, 'SELECT COALESCE(MAX(consecutivo), 0) AS ultimo FROM teso_legalizacion')[0]['ultimo'];
            Query::execute(
                $this->connection,
                "INSERT INTO teso_legalizacion (consecutivo, fecha, cod_obligacion, valor_obligacion, valor_legalizacion, detalle, estado) VALUES (?, ?, ?, ?, ?, ?, 'S')",
                [(string) $number, $settlement->date, $obligation->number, (string) $obligation->balance(), (string) $settlement->total(), $settlement->detail],
            );
            $this->insertExpenses($number, $settlement, $accounts);
            $this->insertAttachments($number, $attachments);
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $settlement->date, $settlement->detail, $voucherLines, CabeceraTotals::DebitCredit, $guard);

            $saved = $this->snapshot($number);
            $this->audit($audit, AuditAction::Create, $number, new AuditDetail(['Legalización' => (string) $number] + $saved['fields'], self::LINE_COLUMNS, $saved['lines']));

            return $number;
        });
    }

    /**
     * Cambia una legalización activa y vuelve a escribir sus gastos y su
     * comprobante. Conserva el número y la obligación.
     *
     * @param  list<array{name: string, path: string}>  $attachments  los anexos nuevos
     * @param  list<int>  $removed  los anexos (`id`) que se quitan
     *
     * @throws InvalidLegalizacionComision si está anulada, una de las fechas está cerrada o algo no se puede contabilizar
     * @throws InvalidComprobanteWrite si el comprobante no se puede escribir
     */
    public function update(int $number, LegalizacionComision $settlement, WriteGuard $guard, AuditoriaDevolucion $audit, array $attachments = [], array $removed = []): void
    {
        $this->exclusively(function () use ($number, $settlement, $guard, $audit, $attachments, $removed): void {
            $saved = $this->lockActive($number);
            // Primero los bloqueos: así lo que se lee después incluye una devolución recién guardada.
            $obligation = $this->lockObligation((string) $saved['cod_obligacion'], $number);
            self::assertOpen($guard, [(string) $saved['fecha'], $settlement->date], 'guardar');
            ['accounts' => $accounts, 'lines' => $voucherLines] = $this->entry->of($settlement, $obligation);

            $before = $this->snapshot($number);
            Query::execute(
                $this->connection,
                'UPDATE teso_legalizacion SET fecha = ?, valor_obligacion = ?, valor_legalizacion = ?, detalle = ? WHERE consecutivo = ?',
                [$settlement->date, (string) $obligation->balance(), (string) $settlement->total(), $settlement->detail, (string) $number],
            );
            Query::execute($this->connection, 'DELETE FROM teso_legalizacion_det WHERE consec_legalizacion = ?', [(string) $number]);
            $this->insertExpenses($number, $settlement, $accounts);
            foreach ($removed as $id) {
                Query::execute($this->connection, 'DELETE FROM teso_legalizacion_anexos WHERE id = ? AND consec_legalizacion = ?', [(string) $id, (string) $number]);
            }
            $this->insertAttachments($number, $attachments);
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $settlement->date, $settlement->detail, $voucherLines, CabeceraTotals::DebitCredit, $guard);
            $after = $this->snapshot($number);

            $this->audit($audit, AuditAction::Edit, $number, AuditDetail::changes(['Legalización' => (string) $number], $before['fields'], $after['fields'], self::LINE_COLUMNS, $before['lines'], $after['lines']));
        });
    }

    /**
     * Anula una legalización activa y su comprobante, si lo tiene: la obligación
     * se puede volver a legalizar.
     *
     * @throws InvalidLegalizacionComision si no existe, ya está anulada o su fecha está cerrada
     * @throws InvalidComprobanteWrite si el comprobante no se puede anular
     */
    public function annul(int $number, WriteGuard $guard, AuditoriaDevolucion $audit): void
    {
        $this->exclusively(function () use ($number, $guard, $audit): void {
            self::assertOpen($guard, [(string) $this->lockActive($number)['fecha']], 'anular');
            $saved = $this->snapshot($number);

            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            $hasVoucher = $store->reader()->activeHeaderExists($key);
            if ($hasVoucher) {
                $store->annul($key, $guard);
            }
            Query::execute($this->connection, "UPDATE teso_legalizacion SET estado = 'N' WHERE consecutivo = ?", [(string) $number]);

            $this->audit($audit, AuditAction::Annul, $number, new AuditDetail(['Legalización' => (string) $number] + $saved['fields'] + [
                'Estado' => 'Activo → Anulado',
                'Comprobante contable' => $hasVoucher ? 'Activo → Anulado' : 'No tenía uno activo',
            ]));
        });
    }

    /**
     * Bloquea la obligación, para que tampoco le registren una devolución
     * mientras se guarda, y la lee.
     *
     * @throws InvalidLegalizacionComision si ya no se puede legalizar
     */
    private function lockObligation(string $number, int $except = 0): ObligacionComision
    {
        Query::select($this->connection, "SELECT id_orden FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201' FOR UPDATE", [$number]);

        return $this->catalog->obligation($number, $except) ?? throw new InvalidLegalizacionComision(self::NOT_AVAILABLE);
    }

    /**
     * @return array<string, mixed> fecha, estado y cod_obligacion
     *
     * @throws InvalidLegalizacionComision
     */
    private function lockActive(int $number): array
    {
        $row = Query::select($this->connection, 'SELECT fecha, estado, cod_obligacion FROM teso_legalizacion WHERE consecutivo = ? FOR UPDATE', [(string) $number])[0]
            ?? throw new InvalidLegalizacionComision("La legalización {$number} no existe.");
        if ($row['estado'] !== 'S') {
            throw new InvalidLegalizacionComision(self::NOT_ACTIVE);
        }

        return $row;
    }

    /**
     * @param  list<string>  $accounts
     */
    private function insertExpenses(int $number, LegalizacionComision $settlement, array $accounts): void
    {
        foreach ($settlement->expenses as $index => $expense) {
            Query::execute(
                $this->connection,
                'INSERT INTO teso_legalizacion_det (consec_legalizacion, tercero, concepto, cuenta_contable, valor) VALUES (?, ?, ?, ?, ?)',
                [(string) $number, $expense->thirdParty, $expense->concept, $accounts[$index], (string) $expense->value],
            );
        }
    }

    /**
     * @param  list<array{name: string, path: string}>  $attachments
     */
    private function insertAttachments(int $number, array $attachments): void
    {
        foreach ($attachments as $attachment) {
            Query::execute($this->connection, 'INSERT INTO teso_legalizacion_anexos (consec_legalizacion, descripcion, anexo) VALUES (?, ?, ?)', [(string) $number, $attachment['name'], $attachment['path']]);
        }
    }

    /**
     * Lo que la auditoría muestra y compara.
     *
     * @return array{fields: array<string, string>, lines: list<list<string>>}
     */
    private function snapshot(int $number): array
    {
        $header = Query::select($this->connection, 'SELECT * FROM teso_legalizacion WHERE consecutivo = ?', [(string) $number])[0];
        foreach (['valor_obligacion', 'valor_legalizacion'] as $column) {
            $header[$column] = AuditDetail::amount((float) $header[$column]);
        }

        $lines = [];
        foreach (Query::select($this->connection, 'SELECT tercero, concepto, valor FROM teso_legalizacion_det WHERE consec_legalizacion = ? ORDER BY id', [(string) $number]) as $row) {
            $lines[] = ['Gasto', (string) $row['concepto'], (string) $row['tercero'], AuditDetail::amount((float) $row['valor'])];
        }
        foreach (Query::select($this->connection, 'SELECT descripcion, anexo FROM teso_legalizacion_anexos WHERE consec_legalizacion = ? ORDER BY id', [(string) $number]) as $row) {
            $lines[] = ['Anexo', "{$row['descripcion']} ({$row['anexo']})", '', ''];
        }
        foreach (Query::select($this->connection, 'SELECT cuenta, tercero, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = ? AND numerotipo = ? ORDER BY id_det', [(string) self::VOUCHER_TYPE, (string) $number]) as $row) {
            foreach (['valdebito' => 'Débito', 'valcredito' => 'Crédito'] as $column => $side) {
                if ((float) $row[$column] !== 0.0) {
                    $lines[] = [$side, (string) $row['cuenta'], (string) $row['tercero'], AuditDetail::amount((float) $row[$column])];
                }
            }
        }

        return [
            'fields' => AuditSnapshot::fields($header, ['fecha' => 'Fecha', 'cod_obligacion' => 'Obligación', 'valor_obligacion' => 'Por legalizar', 'valor_legalizacion' => 'Valor legalizado', 'detalle' => 'Detalle']),
            'lines' => $lines,
        ];
    }

    private function audit(AuditoriaDevolucion $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditoriaDevolucionLog($this->connection, self::AUDIT_FUNCTION))->record($audit, $action, $number, $detail);
    }

    /**
     * @param  list<string>  $dates
     *
     * @throws InvalidLegalizacionComision
     */
    private static function assertOpen(WriteGuard $guard, array $dates, string $action): void
    {
        try {
            $guard->assertOpen($dates);
        } catch (InvalidComprobanteWrite) {
            throw new InvalidLegalizacionComision(sprintf(self::NOT_ALLOWED, $action));
        }
    }

    /**
     * En una transacción y con un candado: dos usuarios a la vez no toman el
     * mismo número.
     *
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     *
     * @throws InvalidLegalizacionComision si otro usuario no termina a tiempo
     */
    private function exclusively(callable $write): mixed
    {
        $lock = "CONCAT(LEFT(DATABASE(), 40), ':legalizacion')";
        if ((int) (Query::select($this->connection, "SELECT GET_LOCK({$lock}, ".self::LOCK_SECONDS.') AS ok')[0]['ok'] ?? 0) !== 1) {
            throw new InvalidLegalizacionComision(self::BUSY);
        }
        try {
            $this->connection->begin_transaction();
            try {
                $result = $write();
                $this->connection->commit();

                return $result;
            } catch (Throwable $e) {
                $this->connection->rollback();

                throw $e;
            }
        } finally {
            Query::select($this->connection, "SELECT RELEASE_LOCK({$lock})");
        }
    }
}
