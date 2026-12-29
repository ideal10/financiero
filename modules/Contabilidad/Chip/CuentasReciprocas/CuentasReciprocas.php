<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\CuentasReciprocas;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Chip\InvalidChip;
use Modules\Contabilidad\Chip\ReemplazoChip;

/**
 * The accounts marked as reciprocal with an entity (`cuentasreciprocas`) and,
 * optionally, their value. Replaces cont-marcarcuentasreciprocas.php and its
 * windows cuentasin-ventana2.php and cun-ventana01.php. The list is shown
 * newest first and saved in the order shown, so each save turns it around, as
 * before. An account may repeat and the entity may be empty.
 *
 * Deliberate differences: the save is one transaction, and an account that is
 * not a number or a value that is not one is refused (the database turned
 * them into 0 or cut them).
 */
final readonly class CuentasReciprocas
{
    public const string AUDIT_FUNCTION = 'Cuentas recíprocas';

    /** Only the six-digit accounts of the window can be picked. */
    public const int PICKED_DIGITS = 6;

    private const array COLUMNS = ['cuenta' => 'Cuenta', 'tercero' => 'Entidad', 'valor' => 'Valor'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{account: string, accountName: string, entity: string, entityName: string, value: float}>
     */
    public function lines(): array
    {
        $rows = $this->db->table('cuentasreciprocas')->where('estado', 'S')->orderByDesc('id')->get()->all();
        $accounts = [];
        foreach ($this->db->table('cuentasnicsp')->whereIn('cuenta', array_map(static fn (object $row): string => (string) $row->cuenta, $rows))->get() as $account) {
            $accounts[(string) $account->cuenta] = (string) $account->nombre;
        }

        return array_map(fn (object $row): array => [
            'account' => (string) $row->cuenta,
            'accountName' => $accounts[(string) $row->cuenta] ?? '',
            'entity' => (string) $row->tercero,
            'entityName' => $this->entityName((string) $row->tercero),
            'value' => (float) $row->valor,
        ], $rows);
    }

    /**
     * The name shown while an account is typed: the first account, by code,
     * whose code contains what was typed.
     */
    public function typedAccountName(string $typed): string
    {
        return $typed === '' ? '' : (string) $this->db->table('cuentasnicsp')->where('cuenta', 'like', "%{$typed}%")->orderBy('cuenta')->value('nombre');
    }

    /** The same for the entity's code. */
    public function typedEntityName(string $typed): string
    {
        return $typed === '' ? '' : (string) $this->db->table('codigoscun')->where('id_entidad', 'like', "%{$typed}%")->orderBy('id_entidad')->value('nombre');
    }

    /**
     * The accounts of the window, up to six digits.
     *
     * @return list<array{code: string, name: string, type: string, state: string}>
     */
    public function accounts(): array
    {
        return $this->db->table('cuentasnicsp')->whereRaw('LENGTH(cuenta) <= ?', [self::PICKED_DIGITS])->orderBy('cuenta')->get()
            ->map(static fn (object $row): array => ['code' => (string) $row->cuenta, 'name' => (string) $row->nombre, 'type' => (string) $row->tipo, 'state' => (string) $row->estado])
            ->all();
    }

    /**
     * The entities of the window.
     *
     * @return list<array{code: string, nit: string, check: string, name: string}>
     */
    public function entities(): array
    {
        return $this->db->table('codigoscun')->where('id_entidad', '!=', '')->orderBy('id_entidad')->orderBy('nit')->get()
            ->map(static fn (object $row): array => ['code' => (string) $row->id_entidad, 'nit' => (string) $row->nit, 'check' => (string) $row->cv, 'name' => (string) $row->nombre])
            ->all();
    }

    public function count(): int
    {
        return $this->db->table('cuentasreciprocas')->where('estado', 'S')->count();
    }

    /**
     * Leaves the marked accounts as given. An empty list unmarks them all.
     *
     * @param  list<array{account: string, entity: string, value: string}>  $lines
     * @return array{previous: int, inserted: int, rejected: list<array<string, string|int|float>>}
     *
     * @throws InvalidChip
     */
    public function save(array $lines, AuditContext $audit): array
    {
        $rows = [];
        foreach ($lines as $number => $line) {
            $account = trim($line['account']);
            $entity = trim($line['entity']);
            $value = trim($line['value']);
            $position = $number + 1;
            if (! ctype_digit($account) || strlen($account) > 9) {
                throw new InvalidChip("Fila {$position}: la cuenta debe ser un número.");
            }
            if (mb_strlen($entity) > 30) {
                throw new InvalidChip("Fila {$position}: el código de la entidad es demasiado largo.");
            }
            if ($value !== '' && ! is_numeric($value)) {
                throw new InvalidChip("Fila {$position}: el valor no es un número.");
            }
            $rows[] = ['cuenta' => $account, 'tercero' => $entity, 'valor' => $value === '' ? '0' : $value, 'estado' => 'S'];
        }

        return (new ReemplazoChip($this->db))->replace('cuentasreciprocas', ['estado' => 'S'], static fn (): array => $rows, self::COLUMNS, [], self::AUDIT_FUNCTION, '1', $audit);
    }

    private function entityName(string $code): string
    {
        return (string) ($this->db->table('codigoscun')->where('id_entidad', $code)->orderByDesc('nit')->value('nombre') ?? '');
    }
}
