<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Clasificador;

use Illuminate\Database\Connection;

/**
 * Los rubros que se pueden poner en un clasificador: los que salen en la
 * ejecución de una vigencia. Cada clase de
 * clasificador dice cuáles son y cómo se describen.
 *
 * Un rubro descrito lleva: `codigo` (el que se guarda, con todas sus partes),
 * `visible` (como se muestra según `ccpet_parametros_rubro`), `completo` (falso
 * en los códigos viejos, que valen para toda dependencia, vigencia y medio),
 * `cubierto_por` (los códigos más cortos que, elegidos, ya lo incluyen),
 * `clase`, `nombre`, `cuenta`, `bpin`, `meta`, `mayores` (de la más general a
 * la más específica), `fuente`, `dependencia`, `vigencia_gasto` y sus nombres,
 * y `medio_pago`.
 */
abstract class RubrosClasificables
{
    /** @var array<string, array{rubros: array<string, array<string, mixed>>, sin_leer: list<string>}> por vigencia */
    private array $leidas = [];

    /** @var array<string, string> los nombres de las cuentas mayores de los rubros ya descritos */
    private array $nombresMayores = [];

    /** @var array<string, array<string, string>> por tabla */
    private array $nombres = [];

    public function __construct(protected readonly Connection $propia)
    {
    }

    abstract public function tipo(): TipoClasificador;

    /**
     * Un rubro guardado, con el código que tiene en la tabla.
     *
     * @return array<string, mixed>
     */
    abstract public function describirCodigo(string $codigo): array;

    /**
     * Los rubros de la ejecución de una vigencia, por su código completo. Uno
     * que está en dos bases de la red sale una vez.
     *
     * @return array{rubros: array<string, array<string, mixed>>, sin_leer: list<string>}
     */
    abstract protected function leer(string $vigencia): array;

    /**
     * @return array{rubros: array<string, array<string, mixed>>, sin_leer: list<string>}
     */
    final public function de(string $vigencia): array
    {
        return $this->leidas[$vigencia] ??= $this->leer($vigencia);
    }

    /**
     * Las vigencias abiertas, de la más nueva a la más vieja.
     *
     * @return list<string>
     */
    final public function vigencias(): array
    {
        return array_values($this->propia->table('admbloqueoanio')->where('bloqueado', 'N')->orderByDesc('anio')->pluck('anio')
            ->map(static fn (mixed $anio): string => (string) $anio)->all());
    }

    /**
     * Los nombres de las cuentas mayores de unos rubros ya descritos.
     *
     * @param  array<array-key, array<string, mixed>>  $rubros
     * @return array<string, string>
     */
    final public function cuentasMayores(array $rubros): array
    {
        $nombres = [];
        foreach ($rubros as $rubro) {
            foreach ($rubro['mayores'] as $mayor) {
                $nombres[$mayor] = $this->nombresMayores[$mayor] ?? '';
            }
        }

        return $nombres;
    }

    /**
     * Los rubros elegidos, descritos, si todos salen en la ejecución de alguna
     * vigencia abierta. Mira primero la que estaba en la pantalla.
     *
     * @param  list<string>  $codigos
     * @return list<array<string, mixed>>
     *
     * @throws InvalidClasificador
     */
    final public function elegidos(array $codigos, string $vigencia): array
    {
        $vigencias = $this->vigencias();
        if (in_array($vigencia, $vigencias, true)) {
            $vigencias = array_values(array_unique([$vigencia, ...$vigencias]));
        }
        $encontrados = [];
        $faltan = $codigos;
        foreach ($vigencias as $anio) {
            if ($faltan === []) {
                break;
            }
            $encontrados += array_intersect_key($this->de($anio)['rubros'], array_fill_keys($faltan, true));
            $faltan = array_values(array_filter($faltan, static fn (string $codigo): bool => ! isset($encontrados[$codigo])));
        }
        if ($faltan !== []) {
            throw new InvalidClasificador("Estos rubros no están en {$this->tipo()->ejecucion()}: ".implode(', ', array_slice($faltan, 0, 5)).(count($faltan) > 5 ? '…' : '').'.');
        }

        return array_map(static fn (string $codigo): array => $encontrados[$codigo], $codigos);
    }

    /**
     * Guarda los nombres de las cuentas mayores de un rubro y devuelve sus códigos.
     *
     * @param  list<array{0: string, 1: string}>  $mayores  código y nombre
     * @return list<string>
     */
    final protected function anotarMayores(array $mayores): array
    {
        foreach ($mayores as [$codigo, $nombre]) {
            $this->nombresMayores[$codigo] ??= trim($nombre);
        }

        return array_column($mayores, 0);
    }

    final protected function nombreDependencia(string $codigo): string
    {
        return $this->nombres('pptoseccion_presupuestal', 'id_seccion_presupuestal')[$codigo] ?? '';
    }

    final protected function nombreVigenciaGasto(string $codigo): string
    {
        return $this->nombres('ccpet_vigenciadelgasto', 'codigo')[$codigo] ?? '';
    }

    /**
     * @return array<string, string>
     */
    private function nombres(string $tabla, string $llave): array
    {
        if (! isset($this->nombres[$tabla])) {
            $this->nombres[$tabla] = [];
            foreach ($this->propia->table($tabla)->orderBy('id')->get([$llave.' AS codigo', 'nombre']) as $fila) {
                $this->nombres[$tabla][(string) $fila->codigo] = trim((string) $fila->nombre);
            }
        }

        return $this->nombres[$tabla];
    }
}
