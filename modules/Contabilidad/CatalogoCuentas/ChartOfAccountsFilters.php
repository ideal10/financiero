<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CatalogoCuentas;

/**
 * The filters of Catálogo de cuentas NICSP › Buscar: part of the account
 * code, part of its name, the nature, the status and the catalog type
 * ("Con auxiliares", the default, or "Todas"). An empty filter does not
 * restrict the search.
 *
 *     $filters = ChartOfAccountsFilters::fromInput($_POST);
 */
final readonly class ChartOfAccountsFilters
{
    /** The catalog type the screen opens with: auxiliary accounts and the Mayor accounts above them. */
    public const string CATALOG_WITH_AUXILIARIES = '1';

    public const string CATALOG_ALL = '2';

    public function __construct(
        public string $code = '',
        public string $name = '',
        public string $nature = '',
        public string $status = '',
        public bool $withAuxiliariesOnly = true,
    ) {
    }

    /**
     * Reads the POST fields the screen sends (search_cuenta,
     * search_descripcion, select_naturaleza, select_estado,
     * select_tipo_catalogo). As on the legacy screen, only catalog type 1 is
     * "Con auxiliares"; any other value lists every account.
     *
     * @param  array<string, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        return new self(
            code: $text('search_cuenta'),
            name: $text('search_descripcion'),
            nature: $text('select_naturaleza'),
            status: $text('select_estado'),
            withAuxiliariesOnly: $text('select_tipo_catalogo') === self::CATALOG_WITH_AUXILIARIES,
        );
    }

    /**
     * The SQL conditions on `cuentasnicsp` the accounts must meet besides a
     * non-empty code, each starting with AND, and their parameters in order.
     * The catalog type is not among them: ChartOfAccountsRepository applies it.
     *
     * @return array{sql: string, parameters: list<string>}
     */
    public function conditions(): array
    {
        $sql = '';
        $parameters = [];
        if ($this->code !== '') {
            $sql .= ' AND cuenta LIKE ?';
            $parameters[] = '%'.$this->code.'%';
        }
        if ($this->name !== '') {
            $sql .= ' AND nombre LIKE ?';
            $parameters[] = '%'.$this->name.'%';
        }
        if ($this->nature !== '') {
            $sql .= ' AND naturaleza = ?';
            $parameters[] = $this->nature;
        }
        if ($this->status !== '') {
            $sql .= ' AND estado = ?';
            $parameters[] = $this->status;
        }

        return ['sql' => $sql, 'parameters' => $parameters];
    }

    /**
     * What the accounts were searched by, for the Excel heading.
     */
    public function filterLabel(): string
    {
        $parts = [$this->withAuxiliariesOnly ? 'Catálogo con auxiliares' : 'Todas las cuentas'];
        if ($this->code !== '') {
            $parts[] = "Número: {$this->code}";
        }
        if ($this->name !== '') {
            $parts[] = "Nombre: {$this->name}";
        }
        if ($this->nature !== '') {
            $parts[] = "Naturaleza: {$this->nature}";
        }
        if ($this->status !== '') {
            $parts[] = 'Estado: '.self::statusLabel($this->status);
        }

        return implode('   ·   ', $parts);
    }

    /**
     * The label of an account status, as the screen shows it.
     */
    public static function statusLabel(string $status): string
    {
        return $status === 'S' ? 'Activo' : 'Inactivo';
    }
}
