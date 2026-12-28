<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Formato;

use Illuminate\Database\Connection;
use Modules\Contabilidad\Exogena\Concepto\ConfiguracionConceptoRepository;
use Modules\Contabilidad\Exogena\Reporte\ExogenaCalculator;

/**
 * Reads the configured formats and what is wrong with each.
 */
final readonly class ConfiguracionFormatoRepository
{
    public function __construct(private Connection $db, private ConfiguracionConceptoRepository $concepts)
    {
    }

    /**
     * In the order they were saved.
     *
     * @return list<array<string, mixed>>
     */
    public function search(): array
    {
        $catalog = $this->db->table('contexogenaformatos')->orderBy('id')->get(['formato', 'nombre'])->pluck('nombre', 'formato')->all();

        return array_map(function (string $format) use ($catalog): array {
            $configuration = $this->find($format);

            return [
                'code' => $format,
                'name' => (string) ($catalog[$format] ?? ''),
                'columns' => count(array_filter($configuration->columns, static fn (ColumnaFormato $column): bool => $column->isVisible)),
                'accounts' => count($configuration->accounts),
                'active' => true,
                'anomalies' => $this->anomalies($configuration, isset($catalog[$format])),
            ];
        }, $this->formats());
    }

    public function find(string $format): ?ConfiguracionFormato
    {
        $columns = $this->db->table('contexogenaparametros_cab as cab')
            ->leftJoin('contexogenacolumnas as col', 'cab.columna', '=', 'col.id')
            ->where('cab.formato', $format)
            ->orderBy('cab.id')
            ->get(['cab.columna', 'cab.valor', 'cab.tipo', 'cab.visible', 'col.nombre'])
            ->all();
        if ($columns === []) {
            return null;
        }

        return new ConfiguracionFormato(
            $format,
            array_map(static fn (object $row): ColumnaFormato => new ColumnaFormato((int) $row->columna, trim((string) $row->nombre), (int) $row->tipo === 2, (int) $row->visible === 1, (int) $row->valor), $columns),
            array_map(
                static fn (object $row): CuentaFormato => new CuentaFormato((string) $row->concepto, (string) $row->cuenta, (int) $row->tipo, (int) $row->columna_id),
                $this->db->table('contexogenaparametros_det')->where('formato', $format)->orderBy('id')->get()->all(),
            ),
        );
    }

    /**
     * The configured formats, in the order they were first saved.
     *
     * @return list<string>
     */
    public function formats(): array
    {
        return array_map(strval(...), $this->db->table('contexogenaparametros_cab')->groupBy('formato')->orderByRaw('MIN(id)')->pluck('formato')->all());
    }

    /**
     * Those the report can be asked for: configured and in the catalog.
     *
     * @return list<array{code: string, name: string}>
     */
    public function reportable(): array
    {
        return array_map(
            static fn (object $row): array => ['code' => (string) $row->formato, 'name' => (string) $row->nombre],
            $this->db->table('contexogenaformatos')->whereIn('formato', $this->formats())->orderBy('formato')->get(['formato', 'nombre'])->all(),
        );
    }

    /**
     * @return array{previous: string|null, next: string|null}
     */
    public function neighbors(string $format): array
    {
        $formats = $this->formats();
        $position = array_search($format, $formats, true);

        return ['previous' => $formats[$position - 1] ?? null, 'next' => $formats[$position + 1] ?? null];
    }

    /**
     * The columns a format can use, the fixed ones first: the active ones and
     * those the configuration already has.
     *
     * @return list<ColumnaFormato>
     */
    public function columns(?ConfiguracionFormato $configuration = null): array
    {
        $saved = [];
        foreach ($configuration->columns ?? [] as $column) {
            $saved[$column->id] = $column;
        }

        $columns = [];
        foreach ($this->db->table('contexogenacolumnas')->orderBy('tipo')->orderBy('id')->get() as $row) {
            $current = $saved[(int) $row->id] ?? null;
            if ($row->estado === 'S' || $current !== null) {
                $columns[] = new ColumnaFormato((int) $row->id, trim((string) $row->nombre), (int) $row->tipo === 2, $current->isVisible ?? false, $current->limit ?? 0);
            }
        }

        return $columns;
    }

    /**
     * @return list<array{type: string, message: string, error: bool}>
     */
    public function anomalies(ConfiguracionFormato $configuration, bool $isInCatalog = true): array
    {
        $assigned = array_filter($configuration->accounts, static fn (CuentaFormato $line): bool => $line->column !== 0);
        $main = array_column(array_map(
            static fn (ColumnaFormato $column): array => ['id' => $column->id],
            array_filter($configuration->columns, static fn (ColumnaFormato $column): bool => $column->isCalculated && $column->limit > 0),
        ), 'id');
        $fixed = count(array_filter($configuration->columns, static fn (ColumnaFormato $column): bool => ! $column->isCalculated));
        $unassigned = count($configuration->accounts) - count($assigned);
        $anomaly = static fn (bool $applies, string $type, string $message, bool $isError): ?array => $applies ? ['type' => $type, 'message' => $message, 'error' => $isError] : null;

        return array_values(array_filter([
            $anomaly(! $isInCatalog, 'Sin formato', 'El formato ya no está en el catálogo: no se puede generar.', true),
            $anomaly($fixed !== ExogenaCalculator::FIXED_COLUMNS, 'Columnas fijas', "Tiene {$fixed} columnas fijas y deben ser ".ExogenaCalculator::FIXED_COLUMNS.': los datos salen corridos. Ábralo y guárdelo de nuevo.', true),
            $anomaly(
                ! array_any($assigned, static fn (CuentaFormato $line): bool => in_array($line->column, $main, true)),
                'Sin columna principal',
                'Ninguna columna con cuentas tiene un valor límite mayor que cero: el informe sale vacío.',
                true,
            ),
            $anomaly($unassigned > 0, 'Cuentas sin columna', $unassigned === 1 ? '1 cuenta no suma en ninguna columna.' : "{$unassigned} cuentas no suman en ninguna columna.", false),
            $anomaly($this->isOutdated($configuration), 'Cuentas cambiadas', 'Cambiaron las cuentas de sus conceptos y el informe sigue con las anteriores. Ábralo, revíselo y guárdelo.', false),
        ]));
    }

    private function isOutdated(ConfiguracionFormato $configuration): bool
    {
        $saved = array_map(static fn (CuentaFormato $line): string => $line->key(), $configuration->accounts);
        $current = array_map(
            static fn (array $line): string => (new CuentaFormato($line['concept'], $line['account'], $line['type'], 0))->key(),
            $this->concepts->linesOf($configuration->format),
        );
        sort($saved);
        sort($current);

        return $saved !== $current;
    }
}
