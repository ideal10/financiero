<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Pagination;
use App\Search\SearchInput;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los catálogos del kardex.
 */
final readonly class CatalogoRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input  texto, estado (activo o inactivo), pagina y por_pagina
     * @return array{filas: list<array<string, mixed>>, total: int, paginas: int, estados: array<string, array{count: int}>}
     */
    public function search(Catalogo $catalogo, array $input): array
    {
        $read = new SearchInput($input);
        $matches = $this->rows($catalogo);
        if ($read->text('texto') !== '') {
            $matches->where(static fn (Builder $query): Builder => $query->where('c.nombre', 'like', '%'.$read->text('texto').'%')
                ->when($catalogo->hasCodigo(), static fn (Builder $query): Builder => $query->orWhere('c.codigo', 'like', $read->text('texto').'%')));
        }
        $counts = (clone $matches)->reorder()->groupBy('c.activo')->select('c.activo')->selectRaw('COUNT(*) AS cantidad')->pluck('cantidad', 'activo');
        $estado = $read->choice('estado', ['activo' => '', 'inactivo' => '']);
        if ($estado !== '') {
            $matches->where('c.activo', (int) ($estado === 'activo'));
        }
        $pagination = new Pagination((clone $matches)->count(), $read->page(), $read->perPage());
        if ($pagination->perPage !== null) {
            $matches->limit($pagination->perPage)->offset($pagination->offset());
        }

        return [
            'filas' => $matches->get()->map(static fn (object $row): array => self::row($row))->all(),
            'total' => $pagination->total, 'paginas' => $pagination->totalPages(),
            'estados' => ['activo' => ['count' => (int) ($counts[1] ?? 0)], 'inactivo' => ['count' => (int) ($counts[0] ?? 0)]],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(Catalogo $catalogo, int $id): ?array
    {
        $row = $this->rows($catalogo)->where('c.id', $id)->first();

        return $row === null ? null : self::row($row);
    }

    /**
     * Para escoger uno.
     *
     * @return list<array<string, mixed>>
     */
    public function options(Catalogo $catalogo, bool $isOnlyActive = true): array
    {
        return $this->rows($catalogo)->when($isOnlyActive, static fn (Builder $query): Builder => $query->where('c.activo', 1))->get()->map(static fn (object $row): array => self::row($row))->all();
    }

    /**
     * Los artículos que pueden entrar al kardex.
     *
     * @return array{filas: list<array<string, mixed>>, paginacion: Pagination}
     */
    public function articulos(string $text, ?int $perPage, int $page, bool $isOnlyActive = true): array
    {
        $matches = $this->rows(Catalogo::Articulos)->where('c.servicio', 0)->when($isOnlyActive, static fn (Builder $query): Builder => $query->where('c.activo', 1))
            ->where(static fn (Builder $query): Builder => $query->where('c.nombre', 'like', "%{$text}%")->orWhere('c.codigo', 'like', "{$text}%"));
        $pagination = new Pagination((clone $matches)->count(), $page, $perPage);
        if ($perPage !== null) {
            $matches->limit($perPage)->offset($pagination->offset());
        }

        return ['filas' => $matches->get()->map(static fn (object $row): array => self::row($row))->all(), 'paginacion' => $pagination];
    }

    /**
     * Si ya movió el kardex: entonces no cambia su unidad ni su método.
     */
    public function isUsed(Catalogo $catalogo, int $id): bool
    {
        return match ($catalogo) {
            Catalogo::Bodegas => $this->db->table(Libro::MOVIMIENTOS)->where('bodega_id', $id)->exists(),
            Catalogo::Articulos => $this->db->table(Libro::MOVIMIENTOS)->where('articulo_id', $id)->exists(),
            Catalogo::Tipos => $this->db->table(DocumentoRepository::TABLE)->where('tipo_id', $id)->exists(),
            Catalogo::Unidades => $this->db->table(Libro::MOVIMIENTOS.' as m')->join(Catalogo::Articulos->table().' as a', 'a.id', '=', 'm.articulo_id')->where('a.unidad_id', $id)->exists(),
            Catalogo::Categorias => false,
        };
    }

    /**
     * Las correcciones las hace el sistema: su tipo no se muestra.
     */
    private function rows(Catalogo $catalogo): Builder
    {
        $rows = $this->db->table("{$catalogo->table()} as c")->select('c.*')->orderBy($catalogo->hasCodigo() && $catalogo !== Catalogo::Tipos ? 'c.codigo' : 'c.nombre');

        return match ($catalogo) {
            Catalogo::Articulos => $rows->join(Catalogo::Unidades->table().' as u', 'u.id', '=', 'c.unidad_id')->join(Catalogo::Categorias->table().' as g', 'g.id', '=', 'c.categoria_id')
                ->addSelect(['u.nombre as unidad', 'u.sigla', 'u.decimales', 'g.nombre as categoria']),
            Catalogo::Tipos => $rows->where('c.naturaleza', '<>', 'correccion'),
            default => $rows,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(object $row): array
    {
        $read = (array) $row;
        foreach (['id', 'categoria_id', 'unidad_id'] as $key) {
            if (isset($read[$key])) {
                $read[$key] = (int) $read[$key];
            }
        }
        foreach (['activo', 'decimales', 'servicio', 'pide_tercero', 'pide_soporte', 'inicial'] as $key) {
            if (isset($read[$key])) {
                $read[$key] = (bool) $read[$key];
            }
        }
        if (isset($read['metodo'])) {
            $read['metodo_nombre'] = Metodo::from((string) $read['metodo'])->label();
        }

        return $read;
    }
}
