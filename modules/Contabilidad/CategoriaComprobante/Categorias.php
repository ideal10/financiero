<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CategoriaComprobante;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\EstadoParametro;

/**
 * Lee las categorías en que se agrupan los tipos de comprobante
 * (`categoria_compro`).
 */
final readonly class Categorias
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Las que cumplen los filtros, por código, con cuántos tipos tiene cada una.
     *
     * @param  string  $texto  parte del código o del nombre
     * @param  string  $estado  S, N o vacío para todas
     * @return list<array{id: int, codigo: string, nombre: string, tipos: int, estado: string}>
     */
    public function buscar(string $texto = '', string $estado = ''): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';
        $tipos = $this->db->table('tipo_comprobante')->selectRaw('id_cat, COUNT(*) AS cuantos')->groupBy('id_cat')->pluck('cuantos', 'id_cat');

        return $this->db->table('categoria_compro')
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['id', 'nombre'], 'like', $contiene))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->orderBy('id')->get()
            ->map(static fn (object $fila): array => [
                'id' => (int) $fila->id, 'codigo' => (string) $fila->id, 'nombre' => trim((string) $fila->nombre),
                'tipos' => (int) $tipos->get((string) $fila->id, 0), 'estado' => EstadoParametro::isActivo($fila->estado) ? 'S' : 'N',
            ])->all();
    }

    /**
     * Todas, para escoger una; la inactiva solo la conserva quien ya la tenía.
     *
     * @return list<array{codigo: string, nombre: string, activo: bool}>
     */
    public function opciones(): array
    {
        return array_map(static fn (array $fila): array => ['codigo' => $fila['codigo'], 'nombre' => $fila['nombre'], 'activo' => $fila['estado'] === 'S'], $this->buscar());
    }

    /**
     * @return array{codigo: string, nombre: string, estado: string}|null
     */
    public function formulario(int $id): ?array
    {
        $fila = $this->db->table('categoria_compro')->where('id', $id)->first();

        return $fila === null ? null : ['codigo' => (string) $fila->id, 'nombre' => trim((string) $fila->nombre), 'estado' => EstadoParametro::isActivo($fila->estado) ? 'S' : 'N'];
    }

    /**
     * Los tipos de comprobante de la categoría, por código.
     *
     * @return list<string>  "5 - COMPROBANTE RECIBOS DE CAJA"
     */
    public function tiposDe(int $id): array
    {
        return $this->db->table('tipo_comprobante')->where('id_cat', $id)->orderByRaw('CAST(codigo AS UNSIGNED)')->get(['codigo', 'nombre'])
            ->map(static fn (object $fila): string => $fila->codigo.' - '.trim((string) $fila->nombre))->all();
    }
}
