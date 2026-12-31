<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TipoComprobante;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\EstadoParametro;

/**
 * Lee los tipos de comprobante para su pantalla de Parametrización. Los
 * informes usan Modules\Contabilidad\TipoComprobanteCatalog.
 */
final readonly class TiposComprobante
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Los que cumplen los filtros, por código. También los que no tienen
     * categoría, que la página anterior no mostraba.
     *
     * @param  string  $texto  parte del código o del nombre
     * @param  string  $estado  S, N o vacío para todos
     * @param  bool  $reversiones  los que reversan a otro, o los demás
     * @return list<array{id: int, codigo: string, nombre: string, categoria: string, movimiento: string, manual: bool, estado: string}>
     */
    public function buscar(string $texto = '', string $estado = '', string $categoria = '', bool $reversiones = false): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';
        $categorias = $this->db->table('categoria_compro')->pluck('nombre', 'id');

        return $this->db->table('tipo_comprobante')
            ->whereRaw('CAST(codigo AS UNSIGNED) '.($reversiones ? '>=' : '<').' ?', [TipoComprobante::REVERSIONES])
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['codigo', 'nombre'], 'like', $contiene))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->when($categoria !== '', static fn (Builder $q): Builder => $q->where('id_cat', $categoria))
            ->orderByRaw('CAST(codigo AS UNSIGNED)')->orderBy('id_tipo')->get()
            ->map(static fn (object $fila): array => [
                'id' => (int) $fila->codigo, 'codigo' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre),
                'categoria' => trim((string) $categorias->get((int) $fila->id_cat, '')),
                'movimiento' => TipoComprobante::MOVIMIENTOS[(int) $fila->tipo_movimiento] ?? '',
                'manual' => $fila->fijo === 'N', 'estado' => EstadoParametro::isActivo($fila->estado) ? 'S' : 'N',
            ])->all();
    }

    /**
     * Como lo lee el formulario. `pareja` es el que lo reversa, o al que reversa;
     * null si no existe.
     *
     * @return array{codigo: string, nombre: string, categoria: string, movimiento: string, manual: bool, pareja: string|null, estado: string}|null
     */
    public function formulario(string $codigo): ?array
    {
        $fila = $this->db->table('tipo_comprobante')->where('codigo', $codigo)->orderBy('id_tipo')->first();
        if ($fila === null) {
            return null;
        }
        $tipo = TipoComprobante::fromRow($fila);
        $numero = (int) $codigo;
        $pareja = $this->db->table('tipo_comprobante')->where('codigo', (string) ($numero + ($numero >= TipoComprobante::REVERSIONES ? -1 : 1) * TipoComprobante::REVERSIONES))->first();

        return [
            'codigo' => $codigo, 'nombre' => $tipo->nombre, 'categoria' => $tipo->categoria, 'movimiento' => (string) $tipo->movimiento, 'manual' => $fila->fijo === 'N',
            'pareja' => $pareja === null ? null : $pareja->codigo.' - '.trim((string) $pareja->nombre),
            'estado' => EstadoParametro::isActivo($fila->estado) ? 'S' : 'N',
        ];
    }
}
