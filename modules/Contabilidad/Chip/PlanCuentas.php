<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip;

use Illuminate\Database\Connection;
use Modules\Contabilidad\RazonabilidadSaldos\RazonabilidadSaldosCalculator;

/**
 * The levels and charts of accounts of the entity, and how the legacy screens
 * named an account and kept it in their temporary table.
 */
final class PlanCuentas
{
    /** The `nombrecuenta` column of the legacy temporary tables. */
    private const int NAME_LENGTH = 100;

    /** The position of the 6-digit level the reports are built at. */
    private const int DETAIL_LEVEL = 3;

    /** @var list<int>|null */
    private ?array $levels = null;

    /** @var array<string, array{name: string, nature: string, lastNature: string}>|null */
    private ?array $chart = null;

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The digits of the report's rows, the fourth active level.
     *
     * @throws InvalidChip when the entity has no such level
     */
    public function detailDigits(): int
    {
        return $this->levels()[self::DETAIL_LEVEL] ?? throw new InvalidChip('La entidad no tiene configurados los niveles de las cuentas.');
    }

    /**
     * The lengths the roll-up adds into, the levels above the detail one.
     *
     * @return list<int>
     */
    public function parentLengths(): array
    {
        return array_slice($this->levels(), 0, self::DETAIL_LEVEL);
    }

    /**
     * The accounts of the given length in `cuentas`, the old chart.
     *
     * @return list<string>
     */
    public function oldChartAccounts(int $digits): array
    {
        return $this->accountsOf('cuentas', $digits);
    }

    /**
     * @return list<string>
     */
    public function nicspAccounts(int $digits): array
    {
        return $this->accountsOf('cuentasnicsp', $digits);
    }

    /** The NICSP name of the account, or blank. */
    public function name(string $account): string
    {
        return $this->entry($account)['name'] ?? '';
    }

    /** The nature the Razonabilidad read: the account's first row. */
    public function nature(string $account): string
    {
        return $this->entry($account)['nature'] ?? '';
    }

    /**
     * The sign the legacy `cuenta_colocar_signo()` gave the account: -1 or 1
     * by its class and nature, 0 (as its null) when it has none.
     */
    public function sign(string $account): int
    {
        $class = substr($account, 0, 1);
        $nature = $this->entry($account)['lastNature'] ?? '';
        if ($class < '1' || $class > '9' || ($nature !== 'DEBITO' && $nature !== 'CREDITO')) {
            return 0;
        }
        $isDebit = $nature === 'DEBITO';

        return in_array($class, ['2', '3', '4'], true) ? ($isDebit ? -1 : 1) : ($isDebit ? 1 : -1);
    }

    /**
     * The name as the legacy temporary table kept it: the value the database
     * read from the name pasted between quotes, cut to the column. Null when a
     * quote broke the insert, so the account never showed.
     */
    public function storedName(string $account): ?string
    {
        $name = RazonabilidadSaldosCalculator::sqlStringValue($this->name($account));

        return $name === null ? null : mb_substr($name, 0, self::NAME_LENGTH, 'UTF-8');
    }

    /**
     * An amount as the temporary table got it back: written with PHP's text of
     * the float (14 significant digits).
     */
    public static function storedAmount(int|float $amount): float
    {
        return (float) (string) $amount;
    }

    /** An account code as the database compared it: no case nor trailing spaces. */
    public static function key(string $account): string
    {
        return mb_strtolower(rtrim($account, ' '), 'UTF-8');
    }

    /**
     * @return array{name: string, nature: string, lastNature: string}|null
     */
    private function entry(string $account): ?array
    {
        if ($this->chart === null) {
            $this->chart = [];
            foreach ($this->db->table('cuentasnicsp')->select('cuenta', 'nombre', 'naturaleza')->get() as $row) {
                $key = self::key((string) $row->cuenta);
                $this->chart[$key] = [
                    'name' => (string) $row->nombre,
                    'nature' => $this->chart[$key]['nature'] ?? (string) $row->naturaleza,
                    'lastNature' => (string) $row->naturaleza,
                ];
            }
        }

        return $this->chart[self::key($account)] ?? null;
    }

    /**
     * @return list<int>
     */
    private function levels(): array
    {
        return $this->levels ??= $this->db->table('nivelesctas')->where('estado', 'S')->orderBy('id_nivel')
            ->pluck('posiciones')->map(static fn (mixed $positions): int => (int) $positions)->all();
    }

    /**
     * @return list<string>
     */
    private function accountsOf(string $table, int $digits): array
    {
        return $this->db->table($table)->select('cuenta', 'tipo')->where('estado', 'S')
            ->whereRaw("LENGTH(cuenta) = {$digits}")
            ->whereRaw("LEFT(cuenta, {$digits}) >= '1'")->whereRaw("LEFT(cuenta, {$digits}) <= '9999999999999'")
            ->groupBy('cuenta', 'tipo')->orderBy('cuenta')
            ->get()->map(static fn (object $row): string => (string) $row->cuenta)->all();
    }
}
