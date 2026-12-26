<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Clasificador;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lee los clasificadores de una clase (TipoClasificador). De su detalle solo
 * cuentan los rubros (tipo C): las cuentas mayores (tipo A) se vuelven a armar
 * con el catálogo.
 */
final readonly class ClasificadorRepository
{
    public const string ACTIVO = '1';

    public const string ANULADO = '2';

    public function __construct(private Connection $db, private TipoClasificador $tipo)
    {
    }

    /**
     * @return array{rows: list<array{number: int, name: string, date: string, items: int, created_by: string, status: string, status_label: string}>, total: int, pages: int}
     */
    public function search(ClasificadorSearch $search): array
    {
        $total = $this->filtered($search)->count();
        $query = $this->filtered($search)
            ->select('c.id', 'c.nombre', 'c.estado', 'c.user', 'c.fecha_creacion')
            ->selectSub(fn (Builder $rubros): Builder => $rubros->from($this->tipo->detalle().' as d')->selectRaw('COUNT(*)')->whereColumn('d.id_clasificador', 'c.id')->where('d.tipo', 'C'), 'rubros')
            ->orderByDesc('c.id');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }

        return [
            'rows' => array_values(array_map(static fn (object $fila): array => [
                'number' => (int) $fila->id,
                'name' => (string) $fila->nombre,
                'date' => (string) $fila->fecha_creacion,
                'items' => (int) $fila->rubros,
                'created_by' => (string) $fila->user,
            ] + self::estado((string) $fila->estado), $query->get()->all())),
            'total' => $total,
            'pages' => $search->perPage === null ? 1 : max(1, (int) ceil($total / $search->perPage)),
        ];
    }

    /**
     * Cuántos hay en cada estado con los demás filtros de la búsqueda.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    public function statusTotals(ClasificadorSearch $search): array
    {
        $totales = [];
        foreach ($this->filtered($search, conEstado: false)->selectRaw('c.estado, COUNT(*) AS cantidad')->groupBy('c.estado')->get() as $fila) {
            $estado = self::estado((string) $fila->estado)['status'];
            $totales[$estado] = ['count' => ($totales[$estado]['count'] ?? 0) + (int) $fila->cantidad, 'amount' => 0.0];
        }

        return $totales;
    }

    /**
     * El clasificador con el código de sus rubros, en el orden en que se guardaron.
     *
     * @return array{number: int, name: string, date: string, created_by: string, status: string, status_label: string, items: list<string>}|null
     */
    public function find(int $number): ?array
    {
        $fila = $this->db->table($this->tipo->cabecera())->where('id', $number)->first();
        if ($fila === null) {
            return null;
        }

        return [
            'number' => $number,
            'name' => (string) $fila->nombre,
            'date' => (string) $fila->fecha_creacion,
            'created_by' => (string) $fila->user,
            ...self::estado((string) $fila->estado),
            'items' => array_values(array_unique(array_map(
                static fn (mixed $rubro): string => trim((string) $rubro),
                $this->db->table($this->tipo->detalle())->where('id_clasificador', $number)->where('tipo', 'C')->orderBy('id')->pluck('rubros')->all(),
            ))),
        ];
    }

    /**
     * Los números existentes más cercanos, antes y después.
     *
     * @return array{previous: int|null, next: int|null}
     */
    public function neighbors(int $number): array
    {
        $previous = $this->db->table($this->tipo->cabecera())->where('id', '<', $number)->max('id');
        $next = $this->db->table($this->tipo->cabecera())->where('id', '>', $number)->min('id');

        return ['previous' => $previous === null ? null : (int) $previous, 'next' => $next === null ? null : (int) $next];
    }

    /**
     * @return array{status: string, status_label: string}
     */
    private static function estado(string $estado): array
    {
        return $estado === self::ACTIVO ? ['status' => 'S', 'status_label' => 'Activo'] : ['status' => 'N', 'status_label' => 'Anulado'];
    }

    /**
     * El número busca solo ese; el texto, en todas las fechas.
     */
    private function filtered(ClasificadorSearch $search, bool $conEstado = true): Builder
    {
        $query = $this->db->table($this->tipo->cabecera().' as c');
        if ($search->number !== null) {
            return $query->where('c.id', $search->number);
        }
        if ($search->text !== '') {
            $texto = '%'.addcslashes($search->text, '%_\\').'%';
            $query->where(fn (Builder $grupo): Builder => $grupo->where('c.nombre', 'like', $texto)
                ->orWhereExists(fn (Builder $rubros): Builder => $rubros->from($this->tipo->detalle().' as d')->selectRaw('1')->whereColumn('d.id_clasificador', 'c.id')->where('d.tipo', 'C')
                    ->where(fn (Builder $rubro): Builder => $rubro->where('d.rubros', 'like', $texto)->orWhere('d.nombre', 'like', $texto))));
        } else {
            if ($search->from !== '') {
                $query->where('c.fecha_creacion', '>=', $search->from);
            }
            if ($search->to !== '') {
                $query->where('c.fecha_creacion', '<=', $search->to);
            }
        }
        if ($conEstado && $search->status !== '') {
            $query->where('c.estado', $search->status === 'S' ? '=' : '<>', self::ACTIVO);
        }

        return $query;
    }
}
