<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Catalogo;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Reads the formats, concepts and calculated columns, and where each is used.
 */
final readonly class CatalogoRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Every record in the legacy order: the newest format first, concepts and
     * columns as they were created.
     *
     * @return list<array{id: int, code: string, format: string, concept: string, name: string, search: string, active: bool, used: bool, anomalies: list<never>}>
     */
    public function search(Catalogo $catalog): array
    {
        $used = $this->usedKeys($catalog);

        return array_map(
            static function (object $row) use ($catalog, $used): array {
                $record = RegistroCatalogo::fromRow($catalog, $row);

                return [
                    'id' => $record->id,
                    'code' => $record->label(),
                    'format' => $record->format,
                    'concept' => $record->code,
                    'name' => $record->name,
                    'search' => "{$record->format} {$record->code} {$record->name}",
                    'active' => $record->isActive,
                    'used' => isset($used[self::key($record)]),
                    'anomalies' => [],
                ];
            },
            $this->query($catalog)->orderBy('id', $catalog === Catalogo::Formatos ? 'desc' : 'asc')->get()->all(),
        );
    }

    /**
     * Fixed columns cannot be opened: the report fills them by their position.
     */
    public function find(Catalogo $catalog, int $id): ?RegistroCatalogo
    {
        $row = $this->query($catalog)->where('id', $id)->first();

        return $row === null ? null : RegistroCatalogo::fromRow($catalog, $row);
    }

    /**
     * Those before and after it by id.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(Catalogo $catalog, int $id): array
    {
        $previous = $this->query($catalog)->where('id', '<', $id)->max('id');
        $next = $this->query($catalog)->where('id', '>', $id)->min('id');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * Whether another record already has the code (formats and concepts) or
     * the name (columns, the fixed ones included).
     */
    public function exists(Catalogo $catalog, CatalogoForm $form, int $exceptId = 0): bool
    {
        $query = $this->db->table($catalog->table())->where('id', '<>', $exceptId);

        $query = match ($catalog) {
            Catalogo::Formatos => $query->where('formato', $form->format),
            Catalogo::Conceptos => $query->where('formato', $form->format)->where('codigo', $form->code),
            Catalogo::Columnas => $query->where('nombre', $form->name),
        };

        return $query->exists();
    }

    /**
     * Whether a configuration points to it.
     */
    public function isUsed(RegistroCatalogo $record): bool
    {
        return isset($this->usedKeys($record->catalog)[self::key($record)]);
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function activeFormats(): array
    {
        return array_map(
            static fn (object $row): array => ['code' => (string) $row->formato, 'name' => (string) $row->nombre],
            $this->db->table('contexogenaformatos')->where('estado', 'S')->orderBy('formato')->get(['formato', 'nombre'])->all(),
        );
    }

    /**
     * What the configurations use: a format in any concept or configuration, a
     * concept with accounts or in a format, a column shown or with accounts.
     *
     * @return array<string, true>
     */
    public function usedKeys(Catalogo $catalog): array
    {
        $keys = match ($catalog) {
            Catalogo::Formatos => [
                ...$this->db->table('contexogenaconceptos')->distinct()->pluck('formato')->all(),
                ...$this->db->table('contexogenaconce_cab')->distinct()->pluck('formato')->all(),
                ...$this->db->table('contexogenaparametros_cab')->distinct()->pluck('formato')->all(),
            ],
            Catalogo::Conceptos => array_map(static fn (object $row): string => "{$row->formato}|{$row->codigo}", [
                ...$this->db->table('contexogenaconce_cab')->distinct()->get(['formato', 'codigo'])->all(),
                ...$this->db->table('contexogenaparametros_det')->distinct()->get(['formato', 'concepto as codigo'])->all(),
            ]),
            Catalogo::Columnas => [
                ...$this->db->table('contexogenaparametros_cab')->where('visible', '1')->distinct()->pluck('columna')->all(),
                ...$this->db->table('contexogenaparametros_det')->distinct()->pluck('columna_id')->all(),
            ],
        };

        return array_fill_keys(array_map(static fn (mixed $key): string => 'k'.mb_strtolower((string) $key), $keys), true);
    }

    public static function key(RegistroCatalogo $record): string
    {
        return 'k'.mb_strtolower(match ($record->catalog) {
            Catalogo::Formatos => $record->format,
            Catalogo::Conceptos => "{$record->format}|{$record->code}",
            Catalogo::Columnas => (string) $record->id,
        });
    }

    private function query(Catalogo $catalog): Builder
    {
        return $this->db->table($catalog->table())->when($catalog === Catalogo::Columnas, static fn (Builder $query): Builder => $query->where('tipo', '2'));
    }
}
