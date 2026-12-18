<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/**
 * The notes staff write on an account's variation for a fiscal year and a
 * CHIP period (`conta_notas`), read and written as the legacy
 * notascontabilidad.php did: the lookup and the update match any module, a
 * new note is a `conta` one, and clearing deletes only the `conta` note.
 * The account column is a number, so the account is compared as one.
 */
final class NotaCuentaRepository
{
    /** The `notas` column. */
    public const int MAX_LENGTH = 900;

    private const string MODULE = 'conta';

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The note's text, or null when the account has none.
     */
    public function find(int $fiscalYear, string $periodCode, string $account): ?string
    {
        $row = $this->note($fiscalYear, $periodCode, $account)->select('notas')->get()->first();

        return $row === null ? null : (string) $row->notas;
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
            $rows = $this->db->table('conta_notas')->where('vigencia', $fiscalYear)->where('periodo', $periodCode)->pluck('cuenta');
        } catch (QueryException) {
            return [];
        }
        $accounts = [];
        foreach ($rows as $accountCode) {
            $accounts[(string) $accountCode] = true;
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
            $this->note($fiscalYear, $periodCode, $account)->update(['notas' => $text, 'saldofinal' => $balance]);

            return;
        }
        if ($text === '') {
            return;
        }
        $this->db->table('conta_notas')->insert([
            'hora' => $now->format('G').':'.(int) $now->format('i'),
            'fecha' => $now->format('Y-m-d'),
            'usuario' => $user,
            'modulo' => self::MODULE,
            'vigencia' => $fiscalYear,
            'periodo' => $periodCode,
            'cuenta' => $account,
            'notas' => $text,
            'saldofinal' => $balance,
        ]);
    }

    /**
     * Deletes the account's `conta` note.
     */
    public function clear(int $fiscalYear, string $periodCode, string $account): void
    {
        $this->note($fiscalYear, $periodCode, $account)->where('modulo', self::MODULE)->delete();
    }

    /**
     * The notes of an account in the fiscal year and period, of any module.
     */
    private function note(int $fiscalYear, string $periodCode, string $account): Builder
    {
        return $this->db->table('conta_notas')->where('vigencia', $fiscalYear)->where('cuenta', $account)->where('periodo', $periodCode);
    }
}
