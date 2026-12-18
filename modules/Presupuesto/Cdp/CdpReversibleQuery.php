<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use Illuminate\Database\Connection;

/**
 * The CDPs a reversal may be made on and what it reverses, as the CDP
 * básico screen read them through ccp-rppbasico.php (cargarCdps,
 * filtrarCdps, buscaInformacionCdp) and ccp-cdpbasico.php (validarCdpRev).
 *
 * Kept quirks, each with a test:
 * - balances are taken on December 31 of the reversal's fiscal year, not
 *   on the reversal date;
 * - the list holds the year's CDPs (201) not in state C with a balance
 *   above zero, in the table's order (no ORDER BY);
 * - the lines of a CDP come newest account first (ORDER BY cuenta DESC),
 *   each with its own balance, including lines whose balance is zero.
 */
final readonly class CdpReversibleQuery
{
    public function __construct(private Connection $db, private SaldoCdpQuery $balances)
    {
    }

    /**
     * @return list<array{number: int, fiscalYear: string, purpose: string, balance: float}>
     */
    public function reversible(string $fiscalYear, string $keyword = ''): array
    {
        $query = $this->db->table('ccpetcdp')
            ->select('consvigencia', 'vigencia', 'objeto')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('estado', '!=', 'C');
        if ($keyword !== '') {
            $query->whereRaw("CONCAT_WS(' ', consvigencia, objeto) LIKE ?", ['%'.$keyword.'%']);
        }

        $rows = [];
        foreach ($query->get() as $row) {
            $balance = $this->balances->balance((int) $row->consvigencia, (string) $row->vigencia, self::yearEnd($fiscalYear));
            if ($balance > 0) {
                $rows[] = ['number' => (int) $row->consvigencia, 'fiscalYear' => (string) $row->vigencia, 'purpose' => (string) $row->objeto, 'balance' => $balance];
            }
        }

        return $rows;
    }

    /**
     * Whether a CDP (201) of the year has a balance left to reverse; unlike
     * the list, a CDP in state C counts, as validarCdpRev did.
     */
    public function hasBalance(string $fiscalYear, int $number): bool
    {
        $exists = $this->db->table('ccpetcdp')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $number)
            ->exists();

        return $exists && $this->balances->balance($number, $fiscalYear, self::yearEnd($fiscalYear)) > 0;
    }

    /**
     * The CDP (201) as the reversal shows it: its header and its lines,
     * each with its balance, or null when the year has no such CDP.
     *
     * @return array{number: int, date: string, requestedBy: string, purpose: string, lines: list<array{line: LineaCdp, balance: float}>}|null
     */
    public function detail(string $fiscalYear, int $number): ?array
    {
        $header = $this->db->table('ccpetcdp')
            ->select('consvigencia', 'fecha', 'solicita', 'objeto')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $number)
            ->first();
        if ($header === null) {
            return null;
        }

        $lines = [];
        $rows = $this->db->table('ccpetcdp_detalle')
            ->where('vigencia', $fiscalYear)
            ->where('tipo_mov', '201')
            ->where('consvigencia', $number)
            ->orderByDesc('cuenta')
            ->get();
        foreach ($rows as $row) {
            $line = LineaCdp::fromRow((array) $row);
            $lines[] = ['line' => $line, 'balance' => $this->balances->balance($number, $fiscalYear, self::yearEnd($fiscalYear), $line)];
        }

        return [
            'number' => (int) $header->consvigencia,
            'date' => (string) $header->fecha,
            'requestedBy' => (string) $header->solicita,
            'purpose' => (string) $header->objeto,
            'lines' => $lines,
        ];
    }

    public static function yearEnd(string $fiscalYear): string
    {
        return $fiscalYear.'-12-31';
    }
}
