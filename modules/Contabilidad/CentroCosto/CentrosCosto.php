<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CentroCosto;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\CuentasParametro;

/**
 * Lee los centros de costo para su pantalla de Parametrización. Los demás
 * módulos usan Modules\Contabilidad\CentroCostoRepository.
 */
final readonly class CentrosCosto
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Los que cumplen los filtros, por código.
     *
     * @param  string  $texto  parte del código o del nombre
     * @param  string  $estado  S, N o vacío para todos
     * @param  string  $tipo  S (de la entidad), N (externo) o vacío
     * @return list<array{id: int, codigo: string, nombre: string, tipo: string, cuenta: string, cuenta_nombre: string, estado: string}>
     */
    public function buscar(string $texto = '', string $estado = '', string $tipo = ''): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';
        $filas = $this->db->table('centrocosto')
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['id_cc', 'nombre'], 'like', $contiene))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->when($tipo !== '', static fn (Builder $q): Builder => $q->where('entidad', $tipo))
            ->orderBy('id_cc')->get();
        $cuenta = (new CuentasParametro($this->db))->conNombre($filas->map(static fn (object $fila): string => trim((string) $fila->cuenta_patrimonio))->all());

        return $filas->map(static function (object $fila) use ($cuenta): array {
            $centro = CentroCosto::fromRow($fila);

            return [
                'id' => (int) $fila->id_cc, 'codigo' => (string) $fila->id_cc, 'nombre' => $centro->nombre, 'tipo' => $centro->propio ? 'S' : 'N',
                'cuenta' => $centro->cuentaPatrimonio, 'cuenta_nombre' => $cuenta($centro->cuentaPatrimonio)['name'], 'estado' => $centro->activo ? 'S' : 'N',
            ];
        })->all();
    }

    public function encontrar(string $codigo): ?CentroCosto
    {
        $fila = $this->db->table('centrocosto')->where('id_cc', $codigo)->first();

        return $fila === null ? null : CentroCosto::fromRow($fila);
    }

    /**
     * Como lo lee el formulario.
     *
     * @return array{codigo: string, nombre: string, tipo: string, cuenta: array{code: string, name: string}, estado: string}|null
     */
    public function formulario(string $codigo): ?array
    {
        $centro = $this->encontrar($codigo);

        return $centro === null ? null : [
            'codigo' => $codigo, 'nombre' => $centro->nombre, 'tipo' => $centro->propio ? 'S' : 'N',
            'cuenta' => (new CuentasParametro($this->db))->conNombre([$centro->cuentaPatrimonio])($centro->cuentaPatrimonio),
            'estado' => $centro->activo ? 'S' : 'N',
        ];
    }
}
