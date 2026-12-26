<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ClasificadorCpc;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Consulta un catálogo del CPC, como vue/ccp-bienestransportables.php y
 * vue/ccp-servicios.php: siempre la última versión, y el texto se busca
 * seguido en "código nombre".
 */
final readonly class ClasificadorCpcQuery
{
    public function __construct(private Connection $db, private CatalogoCpc $catalogo)
    {
    }

    /**
     * El camino hasta un código, con él al final. Se salta los niveles que el
     * catálogo no tiene (la subclase 26420 de bienes no está, y sí sus productos).
     *
     * @return list<RenglonCpc>
     */
    public function path(string $code): array
    {
        if ($code === '') {
            return [];
        }

        return $this->items($this->catalog()->whereIn('grupo', [...RenglonCpc::ancestorCodes($code), $code])->orderBy('grupo'));
    }

    /**
     * Sin texto, lo que contiene directamente el código abierto (las secciones,
     * si no hay ninguno); con texto, lo que coincide en cualquier nivel por
     * debajo de él.
     *
     * @param  int|null  $perPage  null: todas
     * @return array{rows: list<array{code: string, parent: string, name: string, level: string, unit: string, ciiu: string, harmonized_system: string, cpc: string, parent_name: string, has_children: bool}>, total: int, pages: int}
     */
    public function search(string $code, string $text, int $page, ?int $perPage): array
    {
        $query = $this->catalog();
        if ($text === '') {
            $query->where('padre', $code);
        } else {
            $query->whereRaw("CONCAT_WS(' ', grupo, titulo) LIKE ?", ['%'.addcslashes($text, '%_\\').'%'])
                ->where('grupo', 'like', $code.'%')->where('grupo', '<>', $code);
        }

        $total = (clone $query)->count();
        $query->orderBy('grupo');
        if ($perPage !== null) {
            $query->forPage(max(1, $page), $perPage);
        }
        $items = $this->items($query);
        $parentNames = $this->catalog()->whereIn('grupo', array_map(fn (RenglonCpc $item): string => $item->parent, $items))->pluck('titulo', 'grupo');
        $withChildren = $this->catalog()->whereIn('padre', array_map(fn (RenglonCpc $item): string => $item->code, $items))->distinct()->pluck('padre')
            ->map(fn (mixed $parent): string => (string) $parent)->all();

        return [
            'rows' => array_map(fn (RenglonCpc $item): array => [
                ...$item->toArray(),
                'parent_name' => (string) ($parentNames[$item->parent] ?? ''),
                'has_children' => in_array($item->code, $withChildren, true),
            ], $items),
            'total' => $total,
            'pages' => $perPage === null ? 1 : max(1, (int) ceil($total / $perPage)),
        ];
    }

    /**
     * @return list<RenglonCpc>
     */
    private function items(Builder $query): array
    {
        return array_values(array_map(RenglonCpc::fromRow(...), $query->get([
            'grupo', 'padre', 'titulo', 'ciiu', 'cpc', ...($this->catalogo->hasGoodsData() ? ['ud', 'sistema_armonizado'] : []),
        ])->all()));
    }

    private function catalog(): Builder
    {
        $table = $this->catalogo->table();

        return $this->db->table($table)->whereRaw("version = (SELECT MAX(version) FROM {$table})");
    }
}
