<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditSnapshot;
use App\Audit\ConnectionAuditLog;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;

/**
 * Replaces the rows of a table, the way every CHIP catalog and load is saved:
 * delete, then insert, in one transaction with its audit entry. As the legacy
 * screens did, a row the table refuses because it is repeated is left out and
 * reported, and the rest stay; any other failure undoes everything.
 */
final readonly class ReemplazoChip
{
    /** More changed lines than these are only counted: `auditoria.detalle` is limited. */
    private const int AUDITED_LINES = 150;

    /** MariaDB's "duplicate entry". */
    private const int DUPLICATE = 1062;

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  array<string, string|int>  $scope  column => value of the rows replaced; empty is the whole table
     * @param  Closure(): list<array<string, string|int|float>>  $rows  built once the old ones are gone
     * @param  array<string, string>  $columns  column => heading in the audit
     * @param  array<string, string>  $context  label => value in the audit
     * @return array{previous: int, inserted: int, rejected: list<array<string, string|int|float>>}
     */
    public function replace(string $table, array $scope, Closure $rows, array $columns, array $context, string $function, string $reference, AuditContext $audit): array
    {
        return $this->db->transaction(function () use ($table, $scope, $rows, $columns, $context, $function, $reference, $audit): array {
            $current = fn () => $this->db->table($table)->where($scope);
            $before = $current()->lockForUpdate()->get()->all();
            $current()->delete();

            $inserted = 0;
            $rejected = [];
            foreach ($rows() as $row) {
                try {
                    $this->db->table($table)->insert($row);
                    $inserted++;
                } catch (QueryException $e) {
                    if (($e->errorInfo[1] ?? 0) !== self::DUPLICATE) {
                        throw $e;
                    }
                    $rejected[] = $row;
                }
            }

            $header = $context + [
                'Registros antes' => (string) count($before),
                'Registros después' => (string) $inserted,
            ];
            if ($rejected !== []) {
                $header['Rechazados por repetidos'] = (string) count($rejected);
            }
            $detail = AuditDetail::changes($header, [], [], array_values($columns), AuditSnapshot::lines($before, $columns), AuditSnapshot::lines($current()->get()->all(), $columns));
            if (count($detail->rows) > self::AUDITED_LINES) {
                $detail = new AuditDetail($detail->header + ['Líneas cambiadas' => (string) count($detail->rows)]);
            }
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($audit, AuditAction::Edit, $function, $reference, $detail));

            return ['previous' => count($before), 'inserted' => $inserted, 'rejected' => $rejected];
        });
    }
}
