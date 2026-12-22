<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditLog;
use DateTimeImmutable;
use mysqli;
use Throwable;

/**
 * Adds lines to a year's procurement plan (`contraplancompras`), as
 * carguePaa_model.php did: each takes the year's greatest number plus one.
 *
 * Changed on purpose (docs/es/almacen/cargue-paa.md): everything is checked
 * again and saved in one transaction, all or nothing; the days of the
 * duration are saved in `dias`; and the load is audited.
 */
final readonly class PaaRecorder
{
    public const string AUDIT_FUNCTION = 'Cargue masivo PAA';

    /** Lines per audit entry, so its detail fits `auditoria.detalle`. */
    private const int LINES_PER_ENTRY = 150;

    private const int AUDITED_DESCRIPTION = 80;

    public function __construct(private mysqli $connection, private PaaCatalog $catalog)
    {
    }

    /**
     * Saves the lines the user did not exclude.
     *
     * @param  list<LineaPaa>  $lines  every line of the file
     * @param  string  $date  Y-m-d, the registration date
     * @param  string  $userDocument  who loads it
     * @return array{first: int, last: int, count: int}
     *
     * @throws InvalidCarguePaa
     */
    public function create(array $lines, string $fiscalYear, string $date, string $fileName, string $userDocument, AuditContext $audit): array
    {
        if (! in_array($fiscalYear, $this->catalog->fiscalYears(), true)) {
            throw new InvalidCarguePaa('La vigencia no existe o está bloqueada.');
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidCarguePaa('La fecha de creación no es válida.');
        }
        $included = array_values(array_filter($lines, static fn (LineaPaa $line): bool => ! $line->isExcluded));
        if ($included === []) {
            throw new InvalidCarguePaa('No hay líneas para cargar: todas están excluidas.');
        }

        $this->connection->begin_transaction();
        try {
            $store = new PaaStore($this->connection);
            $first = $store->nextNumber($fiscalYear);
            // Under the lock, so a load repeated at the same time finds the first one's lines.
            $this->assertValid($included, $fiscalYear);

            $numbered = [];
            foreach ($included as $index => $line) {
                $numbered[$first + $index] = $line;
                $store->insert($first + $index, $fiscalYear, new DatosPaa($date, sprintf('%s-%02d-01', $fiscalYear, $line->month), $line), $userDocument);
            }
            $this->audit($numbered, $fiscalYear, $date, $fileName, $audit);
            $this->connection->commit();
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }

        return ['first' => $first, 'last' => $first + count($included) - 1, 'count' => count($included)];
    }

    /**
     * @param  list<LineaPaa>  $lines
     *
     * @throws InvalidCarguePaa
     */
    private function assertValid(array $lines, string $fiscalYear): void
    {
        $validator = $this->catalog->validator($lines, $fiscalYear);
        foreach ($lines as $line) {
            $errors = $validator->errors($line);
            if ($errors !== []) {
                throw new InvalidCarguePaa("Fila {$line->row}: ".reset($errors));
            }
        }
    }

    /**
     * @param  array<int, LineaPaa>  $lines  by their number
     */
    private function audit(array $lines, string $fiscalYear, string $date, string $fileName, AuditContext $audit): void
    {
        $methods = array_column($this->catalog->methods(), 'label', 'code');
        $sources = array_column($this->catalog->sources(), 'label', 'code');
        $header = [
            'Vigencia' => $fiscalYear,
            'Fecha de creación' => $date,
            'Archivo' => $fileName,
            'Líneas cargadas' => (string) count($lines),
            'Valor total' => AuditDetail::amount(array_sum(array_map(static fn (LineaPaa $line): float => (float) $line->total, $lines))),
            'Valor en la vigencia' => AuditDetail::amount(array_sum(array_map(static fn (LineaPaa $line): float => (float) $line->currentYear, $lines))),
        ];

        foreach (array_chunk($lines, self::LINES_PER_ENTRY, true) as $chunk) {
            $rows = [];
            foreach ($chunk as $number => $line) {
                $rows[] = [
                    (string) $number,
                    mb_strimwidth($line->description, 0, self::AUDITED_DESCRIPTION, '…'),
                    $methods[$line->method] ?? $line->method,
                    $sources[$line->source] ?? $line->source,
                    AuditDetail::amount((float) $line->total),
                    AuditDetail::amount((float) $line->currentYear),
                ];
            }
            $numbers = array_keys($chunk);
            (new AuditLog($this->connection))->record(new AuditEntry(
                $audit,
                AuditAction::Create,
                self::AUDIT_FUNCTION,
                $numbers[0] === end($numbers) ? (string) $numbers[0] : $numbers[0].' a '.end($numbers),
                new AuditDetail($header, ['PAA', 'Descripción', 'Modalidad', 'Fuente', 'Valor total', 'Valor vigencia'], $rows),
            ));
        }
    }
}
