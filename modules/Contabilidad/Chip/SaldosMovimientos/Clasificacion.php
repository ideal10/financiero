<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\SaldosMovimientos;

use App\Audit\AuditContext;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\InvalidChip;
use Modules\Contabilidad\Chip\PlanCuentas;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\ReemplazoChip;

/**
 * The balance saved for a period (`chipcarga_cab` and `chipcarga_det`), which
 * the files are made of. Replaces the "Clasificar cuentas" step of
 * cont-consolidarbalances.php: saving replaces the whole fiscal year and
 * period, whatever entity or screen wrote it, as the legacy delete did.
 *
 * Deliberate differences: the balance is computed again on the server instead
 * of taken from the form, and it is saved in one transaction with its audit
 * entry.
 */
final readonly class Clasificacion
{
    public const string AUDIT_FUNCTION = 'Saldos y movimientos CHIP';

    /* The accounts the legacy screen took as not current: these groups, classes and accounts. */
    private const array NOT_CURRENT_GROUPS = ['16', '17', '18', '27'];

    private const array NOT_CURRENT_CLASSES = ['3', '4', '5', '6', '7', '8', '9'];

    private const array NOT_CURRENT_ACCOUNTS = ['1970', '1975'];

    public function __construct(private Connection $db)
    {
    }

    public static function isCurrent(string $account): bool
    {
        return ! in_array(substr($account, 0, 2), self::NOT_CURRENT_GROUPS, true)
            && ! in_array(substr($account, 0, 1), self::NOT_CURRENT_CLASSES, true)
            && ! in_array(substr($account, 0, 4), self::NOT_CURRENT_ACCOUNTS, true);
    }

    /**
     * The saved accounts of the period, added up across entities, in the order
     * the database returns them (the legacy query had no ORDER BY). The
     * amounts are the database's text, which the files are computed from.
     *
     * @return list<array{account: string, opening: string, debits: string, credits: string, closing: string}>
     */
    public function saved(RangoChip $range): array
    {
        return array_map(
            static fn (object $row): array => [
                'account' => (string) $row->cuenta,
                'opening' => (string) $row->opening,
                'debits' => (string) $row->debits,
                'credits' => (string) $row->credits,
                'closing' => (string) $row->closing,
            ],
            $this->db->select(
                'select distinct cuenta, cast(sum(saldoinicial) as char) as opening, cast(sum(debitos) as char) as debits, cast(sum(creditos) as char) as credits, cast(sum(saldofinal) as char) as closing'
                .' from chipcarga_det where vigencia = ? and periodo = ? group by cuenta',
                [$range->year, $range->period->code],
            ),
        );
    }

    /**
     * @return array{previous: int, inserted: int, rejected: int}
     *
     * @throws InvalidChip when there is nothing to save
     */
    public function save(RangoChip $range, SaldosMovimientosResult $balance, EntidadChip $entity, DateTimeImmutable $today, AuditContext $audit): array
    {
        if ($balance->lines === []) {
            throw new InvalidChip('El balance del periodo no tiene cuentas; no se guardó nada.');
        }
        $scope = ['vigencia' => (string) $range->year, 'periodo' => $range->period->code];

        $result = (new ReemplazoChip($this->db))->replace(
            'chipcarga_det',
            $scope,
            function () use ($scope, $balance, $entity, $today): array {
                $this->db->table('chipcarga_cab')->where($scope)->delete();
                $this->db->table('chipcarga_cab')->insert([
                    'entidad' => mb_substr($entity->nit, 0, 20, 'UTF-8'),
                    'nombre_entidad' => mb_substr($entity->name, 0, 80, 'UTF-8'),
                    'fecha' => $today->format('Y-m-d'),
                    'estado' => 'S',
                ] + $scope);

                return array_map(static fn (SaldosMovimientosLine $line): array => [
                    'entidad' => mb_substr($entity->nit, 0, 20, 'UTF-8'),
                    'cuenta' => $line->account,
                    'saldoinicial' => PlanCuentas::storedAmount(round($line->opening, 2)),
                    'debitos' => PlanCuentas::storedAmount(round($line->debits, 2)),
                    'creditos' => PlanCuentas::storedAmount(round($line->credits, 2)),
                    'saldofinal' => PlanCuentas::storedAmount(round($line->closing, 2)),
                    'saldofincte' => '',
                    'saldofincteno' => '',
                    'id_entidad' => '',
                ] + $scope, $balance->lines);
            },
            ['cuenta' => 'Cuenta', 'saldoinicial' => 'Saldo inicial', 'debitos' => 'Débitos', 'creditos' => 'Créditos', 'saldofinal' => 'Saldo final'],
            ['Vigencia' => (string) $range->year, 'Periodo' => $range->period->name],
            self::AUDIT_FUNCTION,
            $range->year.'-'.$range->period->code,
            $audit,
        );

        return ['previous' => $result['previous'], 'inserted' => $result['inserted'], 'rejected' => count($result['rejected'])];
    }
}
