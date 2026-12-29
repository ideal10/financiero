<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use Illuminate\Database\Connection;

/**
 * The CHIP closing balances of a quarter as they were imported (`cuentasaldos`),
 * by account. The codes and amounts are text, some with trailing spaces.
 */
final readonly class SaldosCargados
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * The account codes loaded for the quarter, in code order.
     *
     * @return list<string>
     */
    public function accounts(int $quarter, int $year): array
    {
        return $this->db->table('cuentasaldos')->where('trimestre', $quarter)->where('vigencia', $year)
            ->distinct()->orderBy('cuenta')->pluck('cuenta')->map(strval(...))->all();
    }

    /**
     * The first loaded balance of each account, keyed by PlanCuentas::key().
     *
     * @return array<string, string>
     */
    public function balances(int $quarter, int $year): array
    {
        $balances = [];
        foreach ($this->db->table('cuentasaldos')->select('cuenta', 'saldofinal')->where('trimestre', $quarter)->where('vigencia', $year)->orderBy('id')->get() as $row) {
            $balances[PlanCuentas::key((string) $row->cuenta)] ??= (string) $row->saldofinal;
        }

        return $balances;
    }
}
