<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use App\Query;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use mysqli;
use Throwable;

/**
 * Guarda, edita y anula las distribuciones CONPES, como lo hacía el botón
 * Guardar de ccp-distribucionconpes.php y ccp-editadistribucionconpes.php:
 * - la cabecera en `presuconpes` (detalle, fecha, tipo vacío, vigencia,
 *   estado S), con el número que le da la tabla;
 * - una fila de `presuconpes_det` por línea (tipo de movimiento, centro de
 *   costo, tercero, ingreso y valor);
 * - el comprobante tipo 24 con el número del documento
 *   (DistribucionConpesAsiento), a través del almacén de comprobantes.
 *
 * Corregido a propósito (docs/es/presupuesto/distribucion-conpes.md): la
 * edición borraba el documento y su comprobante y los volvía a insertar,
 * escribiendo `comprobante_cab` y `comprobante_det` directamente y sin
 * transacción; el servidor creía los nombres que mandaba el navegador; un
 * ingreso sin cuentas en la fecha se guardaba sin comprobante (o con las
 * cuentas del ingreso anterior); la vigencia era la del usuario y no la de
 * la fecha. Nuevo: anular y una entrada de auditoría por cada acción.
 */
final class DistribucionConpesRecorder
{
    public const int VOUCHER_TYPE = 24;

    public const string AUDIT_FUNCTION = 'Distribución CONPES';

    public const string NOT_ACTIVE = 'La distribución CONPES no está activa.';

    public const string LOCKED = 'No es posible anular, la fecha está bloqueada.';

    public const string SHORT_REASON = 'La razón de la anulación debe tener más de 10 caracteres.';

    public const string REASON_TOO_LONG = 'La razón de la anulación no puede tener más de 200 caracteres.';

    public const string INCOME_NOT_FOUND = 'El ingreso %s no existe o no es un ingreso SGP activo.';

    public const string NO_ACCOUNTS = 'El ingreso %s no tiene cuentas contables de causación en esa fecha.';

    public const string THIRD_PARTY_NOT_FOUND = 'Tercero %s incorrecto o no existe.';

    public const string COST_CENTER_NOT_FOUND = 'El centro de costo %s no existe o no está activo.';

    private const array LINE_COLUMNS = ['Tipo', 'Ingreso', 'Tercero', 'CC', 'Valor'];

    public function __construct(
        private readonly mysqli $connection,
        private readonly DistribucionConpesCatalog $catalog,
    ) {
    }

    /**
     * @return int el número del documento
     *
     * @throws InvalidDistribucionConpes cuando un ingreso, tercero o centro de costo no es válido
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite cuando el almacén lo rechaza (fecha bloqueada…)
     */
    public function create(NuevaDistribucionConpes $document, WriteGuard $guard, AuditContext $audit): int
    {
        $lines = $this->resolve($document);

        return $this->atomically(function () use ($document, $lines, $guard, $audit): int {
            Query::execute(
                $this->connection,
                "INSERT INTO presuconpes (nombre_conpes, fecha, tipo_conpes, vigencia, estado) VALUES (?, ?, '', ?, 'S')",
                [$document->concept, $document->date, $document->year()],
            );
            $number = (int) $this->connection->insert_id;
            $this->writeLines($number, $lines);
            (new ComprobanteStore($this->connection))->create(self::VOUCHER_TYPE, $number, $document->date, $document->concept, DistribucionConpesAsiento::lines($lines), CabeceraTotals::DebitCredit, $guard);
            $this->log($audit, AuditAction::Create, $number, new AuditDetail(...$this->snapshot($number)));

            return $number;
        });
    }

    /**
     * Cambia la fecha, el detalle y las líneas de un documento activo y
     * reescribe su comprobante; el número no cambia.
     *
     * @throws InvalidDistribucionConpes
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    public function update(int $number, NuevaDistribucionConpes $document, WriteGuard $guard, AuditContext $audit): void
    {
        $this->active($number);
        $lines = $this->resolve($document);

        $this->atomically(function () use ($number, $document, $lines, $guard, $audit): void {
            [$headerBefore, , $linesBefore] = $this->snapshot($number);
            Query::execute($this->connection, 'UPDATE presuconpes SET nombre_conpes = ?, fecha = ?, vigencia = ? WHERE id_conpes = ?', [$document->concept, $document->date, $document->year(), (string) $number]);
            Query::execute($this->connection, 'DELETE FROM presuconpes_det WHERE id_conpes = ?', [(string) $number]);
            $this->writeLines($number, $lines);
            (new ComprobanteStore($this->connection))->rewrite(new ComprobanteKey(self::VOUCHER_TYPE, $number), $document->date, $document->concept, DistribucionConpesAsiento::lines($lines), CabeceraTotals::DebitCredit, $guard);
            [$headerAfter, , $linesAfter] = $this->snapshot($number);
            $this->log($audit, AuditAction::Edit, $number, AuditDetail::changes(['Documento' => (string) $number], $headerBefore, $headerAfter, self::LINE_COLUMNS, $linesBefore, $linesAfter));
        });
    }

    /**
     * Deja el documento en estado N y anula su comprobante; las líneas se
     * quedan. La razón va en la auditoría.
     *
     * @throws InvalidDistribucionConpes
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    public function annul(int $number, string $reason, WriteGuard $guard, AuditContext $audit): void
    {
        $stored = $this->active($number);
        $reason = trim($reason);
        if (mb_strlen($reason) <= 10) {
            throw new InvalidDistribucionConpes(self::SHORT_REASON);
        }
        if (mb_strlen($reason) > 200) {
            throw new InvalidDistribucionConpes(self::REASON_TOO_LONG);
        }
        if (! (new PeriodoCerrado($this->connection))->isOpenFor($guard->userDocument, (string) $stored['fecha'])) {
            throw new InvalidDistribucionConpes(self::LOCKED);
        }

        $this->atomically(function () use ($number, $reason, $stored, $guard, $audit): void {
            Query::execute($this->connection, "UPDATE presuconpes SET estado = 'N' WHERE id_conpes = ?", [(string) $number]);
            $store = new ComprobanteStore($this->connection);
            $key = new ComprobanteKey(self::VOUCHER_TYPE, $number);
            if ($store->reader()->activeHeaderExists($key)) {
                $store->annul($key, $guard);
            }
            $this->log($audit, AuditAction::Annul, $number, new AuditDetail([
                'Documento' => (string) $number,
                'Fecha' => (string) $stored['fecha'],
                'Detalle' => (string) $stored['nombre_conpes'],
                'Estado' => 'Activo → Anulado',
                'Razón' => $reason,
            ]));
        });
    }

    /**
     * Si Ver ofrece Guardar y Anular: el documento está activo y el usuario
     * puede cambiar documentos de su fecha.
     */
    public function canChange(string $status, string $date, string $userDocument): bool
    {
        return $status === 'S' && (new PeriodoCerrado($this->connection))->isOpenFor($userDocument, $date);
    }

    /**
     * Lee el ingreso, el tercero, el centro de costo y las cuentas de cada
     * línea; del navegador solo se usan los códigos y el valor.
     *
     * @return list<LineaDistribucionConpes>
     *
     * @throws InvalidDistribucionConpes
     */
    public function resolve(NuevaDistribucionConpes $document): array
    {
        $lines = [];
        foreach ($document->lines as $line) {
            $income = $this->catalog->findIncome($line['income']);
            if ($income === null) {
                throw new InvalidDistribucionConpes(sprintf(self::INCOME_NOT_FOUND, $line['income']));
            }
            if ($this->catalog->thirdPartyName($line['third_party']) === null) {
                throw new InvalidDistribucionConpes(sprintf(self::THIRD_PARTY_NOT_FOUND, $line['third_party']));
            }
            if (! $this->catalog->isActiveCostCenter($line['cost_center'])) {
                throw new InvalidDistribucionConpes(sprintf(self::COST_CENTER_NOT_FOUND, $line['cost_center']));
            }
            $accounts = $this->catalog->accounts($income['code'], $document->date);
            if ($accounts === []) {
                throw new InvalidDistribucionConpes(sprintf(self::NO_ACCOUNTS, $income['code'].' '.$income['name']));
            }
            $lines[] = new LineaDistribucionConpes($line['movement'], $income['code'], $income['label'], $line['third_party'], $line['cost_center'], $line['value'], $accounts);
        }

        return $lines;
    }

    /**
     * Lo guardado del documento, para la auditoría: la cabecera, las
     * columnas y las líneas.
     *
     * @return array{0: array<string, string>, 1: list<string>, 2: list<list<string>>}
     */
    public function snapshot(int $number): array
    {
        $header = Query::select($this->connection, 'SELECT id_conpes, fecha, vigencia, nombre_conpes, estado FROM presuconpes WHERE id_conpes = ?', [(string) $number])[0] ?? [];
        $lines = Query::select($this->connection, 'SELECT tipomov, codigo, tercero, cc, valor FROM presuconpes_det WHERE id_conpes = ? ORDER BY id_det', [(string) $number]);

        return [
            [
                'Documento' => (string) ($header['id_conpes'] ?? $number),
                'Fecha' => (string) ($header['fecha'] ?? ''),
                'Vigencia' => (string) ($header['vigencia'] ?? ''),
                'Detalle' => (string) ($header['nombre_conpes'] ?? ''),
                'Valor' => AuditDetail::amount(array_sum(array_map(fn (array $line): float => (float) $line['valor'], $lines))),
            ],
            self::LINE_COLUMNS,
            array_map(fn (array $line): array => [
                NuevaDistribucionConpes::MOVEMENTS[(string) $line['tipomov']] ?? (string) $line['tipomov'],
                (string) $line['codigo'],
                (string) $line['tercero'],
                (string) $line['cc'],
                AuditDetail::amount((float) $line['valor']),
            ], $lines),
        ];
    }

    /**
     * @param  list<LineaDistribucionConpes>  $lines
     */
    private function writeLines(int $number, array $lines): void
    {
        foreach ($lines as $line) {
            Query::execute(
                $this->connection,
                'INSERT INTO presuconpes_det (id_conpes, tipomov, cc, tercero, codigo, valor) VALUES (?, ?, ?, ?, ?, ?)',
                [(string) $number, $line->movement, $line->costCenter, $line->thirdParty, $line->income, self::amount($line->value)],
            );
        }
    }

    private function log(AuditContext $audit, AuditAction $action, int $number, AuditDetail $detail): void
    {
        (new AuditLog($this->connection))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $number, $detail));
    }

    /**
     * La cabecera de un documento activo.
     *
     * @return array<string, mixed>
     */
    private function active(int $number): array
    {
        $row = Query::select($this->connection, 'SELECT fecha, nombre_conpes, estado FROM presuconpes WHERE id_conpes = ?', [(string) $number])[0] ?? null;
        if ($row === null) {
            throw new InvalidDistribucionConpes("La distribución CONPES {$number} no existe.");
        }
        if ($row['estado'] !== 'S') {
            throw new InvalidDistribucionConpes(self::NOT_ACTIVE);
        }

        return $row;
    }

    private static function amount(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return $text === '-0' ? '0' : $text;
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
