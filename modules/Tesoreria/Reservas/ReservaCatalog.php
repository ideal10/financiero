<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Reservas;

use Illuminate\Database\Connection;

/**
 * The lookups of the Crear screen, with the legacy queries of
 * vue/presupuesto_ccp/teso-reservas-ccpet.php and ccp-bancoproyectos.php:
 * - the agreements of a fiscal year with an addition
 *   (`ccpetacuerdos.valoradicion > 0`), whatever their state;
 * - the open fiscal years (`admbloqueoanio.bloqueado = 'N'`);
 * - the income lines an agreement added in a year: the `ccpet_adiciones`
 *   rows of the agreement and year with `tipo_cuenta` I, whatever their
 *   state, in the table's order.
 */
final class ReservaCatalog
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return list<array{id: int, number: string, name: string}>
     */
    public function agreements(string $fiscalYear): array
    {
        return array_map(fn (object $row): array => [
            'id' => (int) $row->id_acuerdo,
            'number' => (string) $row->consecutivo,
            'name' => (string) $row->numero_acuerdo,
        ], $this->db->table('ccpetacuerdos')
            ->select('id_acuerdo', 'numero_acuerdo', 'consecutivo')
            ->where('valoradicion', '>', 0)
            ->where('vigencia', $fiscalYear)
            ->orderBy('id_acuerdo')
            ->get()->all());
    }

    /**
     * Whether the agreement has an addition in that fiscal year, so Crear offered it.
     */
    public function offersAgreement(int $agreement, string $fiscalYear): bool
    {
        return $this->db->table('ccpetacuerdos')
            ->where('id_acuerdo', $agreement)
            ->where('valoradicion', '>', 0)
            ->where('vigencia', $fiscalYear)
            ->exists();
    }

    /**
     * @return list<string>
     */
    public function fiscalYears(): array
    {
        return array_map('strval', $this->db->table('admbloqueoanio')->where('bloqueado', 'N')->orderBy('anio')->pluck('anio')->all());
    }

    /**
     * The number the next collection will get, shown in Crear; the one
     * saved is taken again when saving.
     */
    public function nextNumber(): int
    {
        return (int) ($this->db->table('tesoreservas')->max('id') ?? 0) + 1;
    }

    /**
     * @return list<AdicionIngreso>
     */
    public function incomeLines(int $agreement, string $fiscalYear): array
    {
        return array_map(
            fn (object $row): AdicionIngreso => AdicionIngreso::fromRow((array) $row),
            $this->db->table('ccpet_adiciones')
                ->select('id_adicion', 'cuenta', 'fuente', 'codigo_vigenciag', 'medio_pago', 'valor')
                ->where('id_acuerdo', $agreement)
                ->where('vigencia', $fiscalYear)
                ->where('tipo_cuenta', 'I')
                ->orderBy('id_adicion')
                ->get()->all(),
        );
    }
}
