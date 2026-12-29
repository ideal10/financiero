<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina;

use Illuminate\Database\Connection;

/**
 * Reads the 2276 columns: contabilidad_vue/exogena_columnas_2276/.
 */
final readonly class ColumnaNominaRepository
{
    /**
     * The social security lines, which are not payroll variables: code, name
     * and concept as the legacy screens wrote them.
     */
    private const array SOCIAL_SECURITY = [
        ['SR', 'SALUD EMPLEADOR', '07'],
        ['SE', 'SALUD EMPLEADO', '08'],
        ['PR', 'PENSION EMPLEADOR', '09'],
        ['PE', 'PENSION EMPLEADO', '10'],
    ];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<ColumnaNomina> without their payroll types
     */
    public function all(): array
    {
        return $this->db->table('contcodigosinternos')->orderBy('idnum')->get()->map(static fn (object $row): ColumnaNomina => ColumnaNomina::fromRow($row))->all();
    }

    public function find(int $id): ?ColumnaNomina
    {
        $row = $this->db->table('contcodigosinternos')->where('idnum', $id)->first();
        if ($row === null) {
            return null;
        }
        $variables = $this->db->table('contcodigosinternos_det')->where('idnum', $id)->orderBy('iddet')->get()->map(Variable::fromRow(...))->all();

        return ColumnaNomina::fromRow($row, $variables);
    }

    /**
     * The payroll types to choose from.
     *
     * @return list<Variable>
     */
    public function variables(): array
    {
        $variables = $this->db->table('ccpethumvariables')->orderBy('codigo')->get(['codigo', 'nombre'])
            ->map(static fn (object $row): Variable => new Variable((string) $row->codigo, (string) $row->nombre, (string) $row->codigo))->all();

        return [...$variables, ...array_map(static fn (array $fixed): Variable => new Variable(...$fixed), self::SOCIAL_SECURITY)];
    }

    public function isTaken(string $codigo, string $nombre, int $exceptId = 0): bool
    {
        return $this->db->table('contcodigosinternos')
            ->where('idnum', '!=', $exceptId)
            ->where(static fn ($query) => $query->where('codigo', $codigo)->orWhere('nombre', $nombre))
            ->exists();
    }

    /**
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $id): array
    {
        $previous = $this->db->table('contcodigosinternos')->where('idnum', '<', $id)->max('idnum');
        $next = $this->db->table('contcodigosinternos')->where('idnum', '>', $id)->min('idnum');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }
}
