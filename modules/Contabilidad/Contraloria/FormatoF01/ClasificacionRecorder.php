<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\FormatoF01;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\Contraloria\Entidad;
use Modules\Contabilidad\Contraloria\InvalidContraloria;

/**
 * "Clasificar cuentas": saves the balance on screen as the load of its year
 * and period (chipcarga_cab, chipcarga_det), every level included.
 *
 * Kept: it replaces whatever that year and period had, whoever loaded it (the
 * CHIP loads live in the same tables).
 *
 * Deliberate differences: one transaction (the legacy page counted the rows
 * that failed and went on), an empty balance saves nothing instead of erasing
 * the period, and it is audited.
 */
final readonly class ClasificacionRecorder
{
    public const string AUDIT_FUNCTION = 'Clasificación de cuentas F01 AGR';

    /** More lines than these are only counted: `auditoria.detalle` is limited. */
    private const int AUDITED_LINES = 150;

    public function __construct(private Connection $db)
    {
    }

    /** How many accounts the year and period already have. */
    public function saved(FiltrosF01 $filters): int
    {
        return $this->period('chipcarga_det', $filters)->count();
    }

    /**
     * @return int the accounts saved
     *
     * @throws InvalidContraloria
     */
    public function save(FiltrosF01 $filters, BalancePruebaResult $balance, Entidad $entity, string $today, AuditContext $audit): int
    {
        if ($balance->lines === []) {
            throw new InvalidContraloria('El balance no tiene cuentas para clasificar.');
        }

        return $this->db->transaction(function () use ($filters, $balance, $entity, $today, $audit): int {
            $before = $this->period('chipcarga_det', $filters)->orderBy('cuenta')->lockForUpdate()->get()
                ->map(static fn (object $row): array => self::auditLine($row->cuenta, [$row->saldoinicial, $row->debitos, $row->creditos, $row->saldofinal]))
                ->all();
            $this->period('chipcarga_cab', $filters)->delete();
            $this->period('chipcarga_det', $filters)->delete();

            $this->db->table('chipcarga_cab')->insert([
                'entidad' => $entity->nit,
                'nombre_entidad' => $entity->name,
                'vigencia' => $filters->year(),
                'fecha' => $today,
                'periodo' => $filters->period(),
                'estado' => 'S',
            ]);

            // The legacy page saved the amounts as the screen held them: rounded to cents.
            $amount = static fn (float $value): string => (string) round($value, 2);
            $rows = [];
            $after = [];
            foreach ($balance->lines as $line) {
                $amounts = [$amount($line->openingBalance), $amount($line->debits), $amount($line->credits), $amount($line->closingBalance)];
                $rows[] = [
                    'entidad' => $entity->nit,
                    'vigencia' => $filters->year(),
                    'periodo' => $filters->period(),
                    'cuenta' => $line->accountCode,
                    'saldoinicial' => $amounts[0],
                    'debitos' => $amounts[1],
                    'creditos' => $amounts[2],
                    'saldofinal' => $amounts[3],
                    'saldofincte' => '',
                    'saldofincteno' => '',
                ];
                $after[] = self::auditLine($line->accountCode, $amounts);
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                $this->db->table('chipcarga_det')->insert($chunk);
            }

            $header = [
                'Vigencia' => $filters->year(),
                'Periodo' => $filters->period(),
                'Fechas' => "{$filters->dateFrom} a {$filters->dateTo}",
                'Cuentas guardadas' => (string) count($rows),
                'Cuentas reemplazadas' => (string) count($before),
            ];
            $columns = ['Cuenta', 'Saldo anterior', 'Débitos', 'Créditos', 'Saldo final'];
            $detail = AuditDetail::changes($header, [], [], $columns, $before, $after);
            if (count($detail->rows) > self::AUDITED_LINES) {
                $detail = new AuditDetail($header + ['Líneas con cambios' => (string) count($detail->rows)]);
            }
            (new ConnectionAuditLog($this->db))->record(new AuditEntry(
                $audit,
                $before === [] ? AuditAction::Create : AuditAction::Edit,
                self::AUDIT_FUNCTION,
                "{$filters->year()}-{$filters->period()}",
                $detail,
            ));

            return count($rows);
        });
    }

    private function period(string $table, FiltrosF01 $filters): Builder
    {
        return $this->db->table($table)->where('vigencia', $filters->year())->where('periodo', $filters->period());
    }

    /**
     * @param  list<mixed>  $amounts
     * @return list<string>
     */
    private static function auditLine(mixed $account, array $amounts): array
    {
        return [(string) $account, ...array_map(static fn (mixed $value): string => AuditDetail::amount((float) $value), $amounts)];
    }
}
