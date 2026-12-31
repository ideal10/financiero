<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Modules\Contabilidad\CuentasParametro;

/**
 * Lee los conceptos contables de un tipo. Las filas sin cuenta que quedaron de
 * versiones antiguas no se muestran, como antes; tampoco se borran.
 */
final readonly class ConceptosContables
{
    public const string SIN_CUENTAS = 'Sin cuentas';

    public const string CUENTAS_MALAS = 'Tiene cuentas que no están en el plan, no son auxiliares o están inactivas';

    public function __construct(private Connection $db, private TipoConcepto $tipo)
    {
    }

    /**
     * Los que cumplen los filtros, por código.
     *
     * @param  string  $texto  parte del código o del nombre
     * @param  string  $cuenta  el comienzo de una de sus cuentas
     * @return list<array{id: string, codigo: string, nombre: string, porcentaje: int, cuentas: int, revision: string}>
     */
    public function buscar(string $texto = '', string $cuenta = '', bool $soloPorRevisar = false): array
    {
        $contiene = '%'.addcslashes($texto, '\\%_').'%';
        $validas = $this->db->table('cuentasnicsp')->where('estado', 'S')->where('tipo', 'Auxiliar')->pluck('cuenta')->mapWithKeys(static fn (mixed $codigo): array => ['c'.$codigo => true]);
        $cuentas = $this->detalle()->get(['codigo', 'cuenta'])->groupBy(static fn (object $fila): string => 'c'.$fila->codigo);

        return $this->ordenados()
            ->when($texto !== '', static fn (Builder $q): Builder => $q->whereAny(['codigo', 'nombre'], 'like', $contiene))
            ->get()
            ->map(static function (object $fila) use ($cuentas, $validas): array {
                $suyas = $cuentas->get('c'.$fila->codigo, new Collection())->map(static fn (object $linea): string => trim((string) $linea->cuenta));

                return ['fila' => [
                    'id' => (string) $fila->codigo, 'codigo' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre), 'porcentaje' => (int) $fila->porcentaje, 'cuentas' => $suyas->count(),
                    'revision' => match (true) {
                        $suyas->isEmpty() => self::SIN_CUENTAS,
                        $suyas->contains(static fn (string $codigo): bool => ! $validas->has('c'.$codigo)) => self::CUENTAS_MALAS,
                        default => '',
                    },
                ], 'suyas' => $suyas];
            })
            ->filter(static fn (array $concepto): bool => ($cuenta === '' || $concepto['suyas']->contains(static fn (string $codigo): bool => str_starts_with($codigo, $cuenta)))
                && (! $soloPorRevisar || $concepto['fila']['revision'] !== ''))
            ->pluck('fila')->values()->all();
    }

    public function encontrar(string $codigo): ?Concepto
    {
        $fila = $this->db->table('conceptoscontables')->where($this->tipo->llave())->where('codigo', $codigo)->first();
        if ($fila === null) {
            return null;
        }
        $lineas = $this->detalle()->where('codigo', $codigo)->orderByDesc('fechainicial')->orderBy('id_det')->get()->map(LineaConcepto::fromRow(...))->all();

        return new Concepto(trim((string) $fila->nombre), (int) $fila->porcentaje, $lineas);
    }

    /**
     * Como lo lee el formulario.
     *
     * @return array{codigo: string, nombre: string, porcentaje: string, filas: list<array<string, mixed>>}|null
     */
    public function formulario(string $codigo): ?array
    {
        $concepto = $this->encontrar($codigo);
        if ($concepto === null) {
            return null;
        }
        $conNombre = (new CuentasParametro($this->db))->conNombre(array_map(static fn (LineaConcepto $linea): string => $linea->cuenta, $concepto->lineas));

        return [
            'codigo' => $codigo, 'nombre' => $concepto->nombre, 'porcentaje' => (string) $concepto->porcentaje,
            'filas' => array_map(static fn (LineaConcepto $linea): array => [
                'linea' => $linea->id, 'fecha' => $linea->fecha, 'lado' => $linea->lado, 'cuenta' => $conNombre($linea->cuenta),
                'centro' => $linea->centro, 'destino' => $linea->destino, 'asociada' => $linea->asociada,
            ], $concepto->lineas),
        ];
    }

    /**
     * Los códigos del anterior y el siguiente; null si no hay. Con un código que
     * no existe, el anterior es el último.
     *
     * @return array{anterior: string|null, siguiente: string|null}
     */
    public function vecinos(string $codigo): array
    {
        $codigos = $this->ordenados()->pluck('codigo')->map(strval(...))->all();
        $lugar = array_search($codigo, $codigos, true);
        if ($lugar === false) {
            return ['anterior' => $codigos === [] ? null : end($codigos), 'siguiente' => null];
        }

        return ['anterior' => $codigos[$lugar - 1] ?? null, 'siguiente' => $codigos[$lugar + 1] ?? null];
    }

    /**
     * Los centros de costo y, si los lleva, los destinos de compra.
     *
     * @return array{centros: list<array{codigo: string, nombre: string, activo: bool}>, destinos: list<array{codigo: string, nombre: string, activo: bool}>}
     */
    public function opciones(): array
    {
        return ['centros' => self::lista($this->db, 'centrocosto', 'id_cc'), 'destinos' => $this->tipo->conDestino() ? self::lista($this->db, 'almdestinocompra', 'codigo') : []];
    }

    /**
     * @param  string  $tabla  fija en el código, con `nombre` y `estado`; igual $columna, la del código
     * @return list<array{codigo: string, nombre: string, activo: bool}>
     */
    public static function lista(Connection $db, string $tabla, string $columna): array
    {
        return $db->table($tabla)->orderBy($columna)->get([$columna.' as codigo', 'nombre', 'estado'])
            ->map(static fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre), 'activo' => $fila->estado === 'S'])->all();
    }

    private function ordenados(): Builder
    {
        return $this->db->table('conceptoscontables')->where($this->tipo->llave())->orderByRaw('CAST(codigo AS UNSIGNED)')->orderBy('codigo');
    }

    private function detalle(): Builder
    {
        return $this->db->table('conceptoscontables_det')->where($this->tipo->llave())->where('estado', 'S')->where('cuenta', '<>', '');
    }
}
