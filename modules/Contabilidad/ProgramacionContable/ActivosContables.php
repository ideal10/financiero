<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use Illuminate\Database\Connection;
use Modules\Contabilidad\CuentasParametro;
use Modules\Contabilidad\EstadoParametro;

/**
 * Lee las cuentas programadas de cada tipo de activo. El tipo es el código de
 * seis cifras de `actipo`: clase (1), grupo (2) y tipo (3).
 */
final readonly class ActivosContables
{
    public function __construct(private Connection $db, private TipoActivo $tipo)
    {
    }

    /**
     * @param  string  $texto  parte del nombre o el comienzo del código
     * @param  string  $estado  S, N o vacío para todos
     * @return list<array{id: int, codigo: string, nombre: string, grupo: string, cuentas: int, estado: string}>
     */
    public function buscar(string $texto = '', string $estado = ''): array
    {
        $catalogo = array_column($this->catalogo(), null, 'codigo');
        $lineas = $this->db->table($this->tipo->detalle())->get(['id_cab', 'tipo'])->groupBy('id_cab');

        return $this->db->table($this->tipo->tabla())->orderBy('id')->get()
            ->map(static function (object $fila) use ($catalogo, $lineas): array {
                $codigo = (string) ($lineas->get($fila->id)?->first()->tipo ?? '');

                return [
                    'id' => (int) $fila->id, 'codigo' => $codigo, 'nombre' => trim((string) $fila->nombre), 'grupo' => $catalogo[$codigo]['grupo'] ?? '',
                    'cuentas' => $lineas->get($fila->id)?->count() ?? 0, 'estado' => EstadoParametro::isActivo($fila->estado) ? 'S' : 'N',
                ];
            })
            ->filter(static fn (array $fila): bool => ($estado === '' || $fila['estado'] === $estado)
                && ($texto === '' || mb_stripos($fila['nombre'], $texto) !== false || str_starts_with($fila['codigo'], $texto)))
            ->values()->all();
    }

    /**
     * Como lo lee el formulario.
     *
     * @return array{id: int, tipo: string, nombre: string, estado: string, filas: list<array<string, mixed>>}|null
     */
    public function formulario(int $id): ?array
    {
        $fila = $this->db->table($this->tipo->tabla())->where('id', $id)->first();
        if ($fila === null) {
            return null;
        }
        ['tipo' => $tipo, 'lineas' => $lineas] = $this->detalle($id);
        $conNombre = (new CuentasParametro($this->db))->conNombre(array_merge(...array_map(static fn (LineaActivo $linea): array => array_values($linea->cuentas), $lineas)));

        return [
            'id' => $id, 'tipo' => $tipo, 'nombre' => trim((string) $fila->nombre), 'estado' => EstadoParametro::isActivo($fila->estado) ? 'S' : 'N',
            'filas' => array_map(static fn (LineaActivo $linea): array => [
                'linea' => $linea->id, 'fecha' => $linea->fecha, ...array_map($conNombre, $linea->cuentas), 'centro' => $linea->centro, 'disposicion' => $linea->disposicion,
            ], $lineas),
        ];
    }

    /**
     * El tipo de activo y sus cuentas, la más nueva primero.
     *
     * @return array{tipo: string, lineas: list<LineaActivo>}
     */
    public function detalle(int $id): array
    {
        $filas = $this->db->table($this->tipo->detalle())->where('id_cab', $id)->orderByDesc('fechainicial')->orderBy('id')->get();

        return ['tipo' => (string) ($filas->first()->tipo ?? ''), 'lineas' => $filas->map(fn (object $fila): LineaActivo => LineaActivo::fromRow($fila, $this->tipo))->all()];
    }

    /**
     * @return array{anterior: int, siguiente: int}  0 si no hay
     */
    public function vecinos(int $id): array
    {
        return [
            'anterior' => (int) $this->db->table($this->tipo->tabla())->where('id', '<', $id)->max('id'),
            'siguiente' => (int) $this->db->table($this->tipo->tabla())->where('id', '>', $id)->min('id'),
        ];
    }

    /**
     * Lo que se puede escoger.
     *
     * @return array{tipos: list<array{codigo: string, nombre: string, grupo: string, activo: bool}>, centros: list<array{codigo: string, nombre: string, activo: bool}>, disposiciones: list<array{codigo: string, nombre: string, activo: bool}>}
     */
    public function opciones(): array
    {
        return [
            'tipos' => $this->catalogo(),
            'centros' => ConceptosContables::lista($this->db, 'centrocosto', 'id_cc'),
            'disposiciones' => $this->tipo->conDisposicion() ? ConceptosContables::lista($this->db, 'acti_disposicionactivos', 'id') : [],
        ];
    }

    /**
     * Los tipos de activo, con el nombre de su grupo.
     *
     * @return list<array{codigo: string, nombre: string, grupo: string, activo: bool}>
     */
    public function catalogo(): array
    {
        $filas = $this->db->table('actipo')->whereIn('tipo', ['2', '3'])->get();
        $grupos = $filas->where('tipo', '2')->mapWithKeys(static fn (object $fila): array => ['g'.$fila->niveluno.$fila->codigo => trim((string) $fila->nombre)]);

        return $filas->where('tipo', '3')
            ->map(static fn (object $fila): array => [
                'codigo' => $fila->niveldos.$fila->niveluno.$fila->codigo, 'nombre' => trim((string) $fila->nombre),
                'grupo' => $grupos['g'.$fila->niveldos.$fila->niveluno] ?? '', 'activo' => EstadoParametro::isActivo($fila->estado),
            ])->sortBy('codigo', SORT_STRING)->values()->all();
    }
}
