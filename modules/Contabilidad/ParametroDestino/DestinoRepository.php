<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametroDestino;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\CodigoNumerico;

/**
 * Lee los destinos de una lista. El código es texto de dos cifras, y las rutas
 * usan su número: `/ver/0` es el 00.
 */
final readonly class DestinoRepository
{
    public function __construct(private Connection $db, private ListaDestinos $lista)
    {
    }

    /**
     * Los que cumplen los filtros, por código.
     *
     * @param  string  $texto  parte del código o del nombre
     * @param  string  $estado  S, N o vacío para todos
     * @return list<array{id: int, codigo: string, nombre: string, cuentas: list<string>, estado: string}>
     */
    public function buscar(string $texto = '', string $estado = ''): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';
        $rangos = $this->db->table($this->lista->tablaRangos())->orderBy('id_det')->get()->groupBy('codigo');

        return $this->db->table($this->lista->tabla())
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['codigo', 'nombre'], 'like', $contiene))
            ->when($estado !== '', static fn (Builder $q): Builder => $q->where('estado', $estado))
            ->orderBy('codigo')->get()
            ->map(static fn (object $fila): array => [
                'id' => (int) $fila->codigo, 'codigo' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre),
                'cuentas' => $rangos->get($fila->codigo, collect())->map(static fn (object $rango): string => "{$rango->cuenta_inicial} a {$rango->cuenta_final}")->values()->all(),
                'estado' => (string) $fila->estado,
            ])->all();
    }

    public function encontrar(string $codigo): ?Destino
    {
        $fila = $this->db->table($this->lista->tabla())->where('codigo', $codigo)->first();

        return $fila === null ? null : Destino::fromRow($fila, $this->db->table($this->lista->tablaRangos())->where('codigo', $codigo)->orderBy('id_det')->get(), $this->lista);
    }

    /**
     * Como lo lee el formulario; el nombre de una cuenta va vacío si no está en el plan.
     *
     * @return array{codigo: string, nombre: string, rangos: list<array{desde: array{code: string, name: string}, hasta: array{code: string, name: string}, fecha: string}>, estado: string}
     */
    public function formulario(string $codigo, Destino $destino): array
    {
        $codigos = array_merge(array_column($destino->rangos, 'desde'), array_column($destino->rangos, 'hasta'));
        $nombres = $this->db->table('cuentasnicsp')->whereIn('cuenta', $codigos)->get(['cuenta', 'nombre'])
            ->mapWithKeys(static fn (object $fila): array => ['c'.$fila->cuenta => trim((string) $fila->nombre)])->all();
        $cuenta = static fn (string $codigo): array => ['code' => $codigo, 'name' => $nombres['c'.$codigo] ?? ''];

        return [
            'codigo' => $codigo,
            'nombre' => $destino->nombre,
            'rangos' => array_map(static fn (RangoCuentas $rango): array => ['desde' => $cuenta($rango->desde), 'hasta' => $cuenta($rango->hasta), 'fecha' => $rango->fecha], $destino->rangos),
            'estado' => $destino->activo ? 'S' : 'N',
        ];
    }

    /** El código de ese número, o null si no existe. */
    public function codigo(int $numero): ?string
    {
        return $this->codigos()->codigo($numero);
    }

    /**
     * @return array{anterior: int|null, siguiente: int|null}  null si no hay, porque el 0 es el destino 00
     */
    public function vecinos(int $numero): array
    {
        return $this->codigos()->vecinos($numero);
    }

    private function codigos(): CodigoNumerico
    {
        return new CodigoNumerico($this->db, $this->lista->tabla(), 'codigo');
    }
}
