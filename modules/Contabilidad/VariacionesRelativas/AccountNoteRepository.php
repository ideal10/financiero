<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

use App\Query;
use DateTimeImmutable;
use mysqli;
use RuntimeException;

/**
 * The notes staff write on an account's variation for a fiscal year and a
 * CHIP period (`conta_notas`), read and written as the legacy
 * notascontabilidad.php did: the lookup and the update match any module, a
 * new note is a `conta` one, and clearing deletes only the `conta` note.
 * The account column is a number, so the account is compared as one.
 */
final class AccountNoteRepository
{
    /** The `notas` column. */
    public const int MAX_LENGTH = 900;

    private const string MODULE = 'conta';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The note's text, or null when the account has none.
     */
    public function find(int $fiscalYear, string $periodCode, string $account): ?string
    {
        $rows = Query::select(
            $this->connection,
            'SELECT notas FROM conta_notas WHERE vigencia = ? AND cuenta = ? AND periodo = ?',
            [$fiscalYear, $account, $periodCode],
        );

        return $rows === [] ? null : (string) $rows[0]['notas'];
    }

    /**
     * The accounts with a note in the fiscal year and period, as the
     * account column holds them (digits, no leading zeros). An entity
     * without the table has none.
     *
     * @return array<string, true>
     */
    public function accountsWithNotes(int $fiscalYear, string $periodCode): array
    {
        try {
            $rows = Query::select($this->connection, 'SELECT cuenta FROM conta_notas WHERE vigencia = ? AND periodo = ?', [$fiscalYear, $periodCode]);
        } catch (RuntimeException) {
            return [];
        }
        $accounts = [];
        foreach ($rows as $row) {
            $accounts[(string) $row['cuenta']] = true;
        }

        return $accounts;
    }

    /**
     * Updates the text and balance of the account's notes, or, when it has
     * none and the text is not empty, adds a `conta` note.
     */
    public function save(int $fiscalYear, string $periodCode, string $account, string $text, float $balance, string $user, DateTimeImmutable $now): void
    {
        if ($this->find($fiscalYear, $periodCode, $account) !== null) {
            Query::execute(
                $this->connection,
                'UPDATE conta_notas SET notas = ?, saldofinal = ? WHERE vigencia = ? AND cuenta = ? AND periodo = ?',
                [$text, $balance, $fiscalYear, $account, $periodCode],
            );

            return;
        }
        if ($text === '') {
            return;
        }
        Query::execute(
            $this->connection,
            'INSERT INTO conta_notas (hora, fecha, usuario, modulo, vigencia, periodo, cuenta, notas, saldofinal) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$now->format('G').':'.(int) $now->format('i'), $now->format('Y-m-d'), $user, self::MODULE, $fiscalYear, $periodCode, $account, $text, $balance],
        );
    }

    /**
     * Deletes the account's `conta` note.
     */
    public function clear(int $fiscalYear, string $periodCode, string $account): void
    {
        Query::execute(
            $this->connection,
            'DELETE FROM conta_notas WHERE vigencia = ? AND cuenta = ? AND periodo = ? AND modulo = ?',
            [$fiscalYear, $account, $periodCode, self::MODULE],
        );
    }
}
