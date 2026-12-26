<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionInversion;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastos\ArbolEjecucionGastos;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * Lee la ejecución presupuestal de inversión. Reemplaza
 * vue/presupuesto_ccp/ccp-ejecucionpresupuestal-inv.php, cuyas lecturas de
 * inversión son las mismas de la ejecución general (proyectos, adiciones,
 * reducciones, traslados con BPIN, CDP y RP por documento, órdenes, RP de
 * nómina, egresos y egresos de nómina de la cuenta 2.3): por eso lee con
 * EjecucionGastosQuery y el tipo de gasto 2.3, y después filtra por los
 * clasificadores de inversión y por el clasificador de gastos elegido (la
 * legacy no lo tenía).
 *
 * Diferencias deliberadas con la legacy: lee la base de la red elegida (la
 * legacy, solo la propia); un movimiento cuyo proyecto no está en el banco
 * sale con su rubro (la legacy armaba el árbol con los proyectos y lo
 * dejaba fuera); las fuentes se comparan exactas, no con `LIKE`.
 */
final readonly class EjecucionInversionQuery
{
    /**
     * @param  list<SeccionRed>  $bases  las bases de la red (la propia incluida)
     */
    public function __construct(private Connection $propia, private array $bases)
    {
    }

    public function ejecucion(FiltrosInversion $filtros): EjecucionInversion
    {
        $gastos = $this->gastos();
        $lectura = $gastos->leer($filtros->ejecucion);
        $clasificador = $gastos->clasificador($filtros->ejecucion->clasificador);
        $catalogo = $lectura->catalogo;
        $movimientos = array_values(array_filter(
            $lectura->movimientos,
            static fn (Movimiento $movimiento): bool => $movimiento->clase === Movimiento::INVERSION
                && ($clasificador === null || $clasificador->incluye($movimiento))
                && $filtros->incluye($movimiento, $catalogo->subprogramaDe($movimiento->bpim, $movimiento->programatico)),
        ));
        $arbol = (new ArbolEjecucionGastos($catalogo, $lectura->unidades, conSinSubprograma: true))->construir($movimientos);

        return EjecucionInversion::desde($filtros, $arbol['inversion'], $lectura->sinLeer);
    }

    /**
     * Las listas de los filtros: las de la ejecución general (bases con sus
     * dependencias, vigencias del gasto) y los clasificadores de inversión de
     * la versión vigente, como `action=clasificadoresDeInversion`. Cada
     * subprograma va con su programa (`codigo` es programa más subprograma).
     *
     * @return array{unidades: list<array{codigo: string, nombre: string, secciones: list<array{codigo: string, nombre: string}>}>, unidad: string, vigencias_gasto: list<array{codigo: string, nombre: string}>, clasificadores: list<array{codigo: string, nombre: string}>, vigencias: list<string>, sectores: list<array{codigo: string, nombre: string}>, programas: list<array{codigo: string, nombre: string}>, subprogramas: list<array{codigo: string, nombre: string, programa: string}>, productos: list<array{codigo: string, nombre: string}>}
     */
    public function opciones(): array
    {
        $generales = $this->gastos()->opciones();
        $db = $this->propia;
        $lista = static fn (string $tabla, string $codigo, string $nombre): array => $db->table($tabla)
            ->whereRaw("version = (SELECT MAX(version) FROM {$tabla})")
            ->groupBy($codigo)->orderBy($codigo)
            ->selectRaw("{$codigo} AS codigo, MIN({$nombre}) AS nombre")->get()
            ->map(fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre])->values()->all();

        return [
            'unidades' => $generales['unidades'],
            'unidad' => $generales['unidad'],
            'vigencias_gasto' => $generales['vigencias_gasto'],
            'clasificadores' => $generales['clasificadores'],
            'vigencias' => $generales['vigencias'],
            'sectores' => $lista('ccpetsectores', 'codigo', 'nombre'),
            'programas' => $lista('ccpetprogramas', 'codigo', 'nombre'),
            'subprogramas' => $db->table('ccpetprogramas')->whereRaw('version = (SELECT MAX(version) FROM ccpetprogramas)')
                ->groupBy('codigo', 'codigo_subprograma')->orderBy('codigo')->orderBy('codigo_subprograma')
                ->selectRaw('codigo AS programa, codigo_subprograma AS subprograma, MIN(nombre_subprograma) AS nombre')->get()
                ->map(fn (object $fila): array => ['codigo' => $fila->programa.$fila->subprograma, 'nombre' => (string) $fila->nombre, 'programa' => (string) $fila->programa])
                ->values()->all(),
            'productos' => $lista('ccpetproductos', 'cod_producto', 'producto'),
        ];
    }

    /**
     * Las fuentes con inversión en la vigencia, con su nombre, como
     * `action=fuentes` de la legacy: las de las adiciones y los créditos con
     * BPIN y las de los proyectos de la vigencia.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function fuentes(string $vigencia): array
    {
        $db = $this->propia;
        $usadas = $db->table('ccpet_adiciones')->where('vigencia', $vigencia)->where('tipo_cuenta', 'G')->where('bpim', '!=', '')->distinct()->pluck('fuente')
            ->merge($db->table('ccpet_traslados')->where('vigencia', $vigencia)->where('tipo', 'C')->where('bpim', '!=', '')->distinct()->pluck('fuente'))
            ->merge($db->table('ccpproyectospresupuesto as P')->join('ccpproyectospresupuesto_presupuesto as D', 'D.codproyecto', '=', 'P.id')
                ->where('P.vigencia', $vigencia)->distinct()->pluck('D.id_fuente'))
            ->map(fn (mixed $fuente): string => trim((string) $fuente))->filter()->unique()->sort()->values();
        $nombres = $this->gastos()->nombresFuentes();

        return $usadas->map(fn (string $fuente): array => ['codigo' => $fuente, 'nombre' => $nombres[$fuente] ?? ''])->all();
    }

    private function gastos(): EjecucionGastosQuery
    {
        return new EjecucionGastosQuery($this->propia, $this->bases);
    }
}
