<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use Illuminate\Database\Connection;

/**
 * The lookups of the Crear screen, with the legacy queries of
 * vue/presupuesto_ccp/teso-superavit-ccpet.php and ccp-bancoproyectos.php:
 * - the agreements with an addition (`ccpetacuerdos.valoradicion > 0`) of
 *   every year and state;
 * - the open fiscal years (`admbloqueoanio.bloqueado = 'N'`);
 * - the income lines an agreement added in a year: the `ccpet_adiciones`
 *   rows of the agreement and year whose account starts with 1, whatever
 *   their state, in the table's order.
 */
final class SuperavitCatalog
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return list<array{id: int, number: string, name: string, fiscal_year: string}>
     */
    public function agreements(): array
    {
        return array_map(fn (object $row): array => [
            'id' => (int) $row->id_acuerdo,
            'number' => (string) $row->consecutivo,
            'name' => (string) $row->numero_acuerdo,
            'fiscal_year' => (string) $row->vigencia,
        ], $this->db->table('ccpetacuerdos')
            ->select('id_acuerdo', 'numero_acuerdo', 'consecutivo', 'vigencia')
            ->where('valoradicion', '>', 0)
            ->orderBy('id_acuerdo')
            ->get()->all());
    }

    /**
     * The agreement's year, or null when it has no addition.
     */
    public function agreementYear(int $agreement): ?string
    {
        $year = $this->db->table('ccpetacuerdos')->where('id_acuerdo', $agreement)->where('valoradicion', '>', 0)->value('vigencia');

        return $year === null ? null : (string) $year;
    }

    /**
     * @return list<string>
     */
    public function fiscalYears(): array
    {
        return array_map('strval', $this->db->table('admbloqueoanio')->where('bloqueado', 'N')->orderBy('anio')->pluck('anio')->all());
    }

    /**
     * @return list<AdicionIngreso>
     */
    public function incomeLines(int $agreement, string $fiscalYear): array
    {
        return array_map(
            fn (object $row): AdicionIngreso => AdicionIngreso::fromRow((array) $row),
            $this->db->table('ccpet_adiciones')
                ->select('id_adicion', 'cuenta', 'fuente', 'codigo_vigenciag', 'medio_pago', 'seccion_presupuestal', 'clasificador', 'valor')
                ->where('id_acuerdo', $agreement)
                ->where('vigencia', $fiscalYear)
                ->where('cuenta', 'like', '1%')
                ->orderBy('id_adicion')
                ->get()->all(),
        );
    }
}
