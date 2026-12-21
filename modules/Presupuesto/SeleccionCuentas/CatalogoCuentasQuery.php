<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeleccionCuentas;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Lo que lee Herramientas > Catálogo de cuentas para uso de la entidad, como
 * SeleccionCuentasGastosModel / SeleccionCuentasIngresosModel.
 *
 * Se conserva de la legacy, cada cosa con su prueba:
 * - las cuentas son las de la última versión del catálogo: las del CCPET
 *   (sin auxiliar) y los auxiliares de la dependencia, ordenadas por código;
 * - una cuenta está seleccionada si su código (con el auxiliar) está en las
 *   seleccionadas de la dependencia;
 * - las dependencias son las secciones presupuestales activas, de cualquier
 *   vigencia, por id;
 * - el CPC de un auxiliar es un grupo (5 dígitos) del clasificador de
 *   servicios, de la versión más reciente del de bienes transportables;
 * - el listado de seleccionadas lleva además las cuentas de agrupación (A)
 *   cuyo código es el comienzo de alguna seleccionada.
 */
final readonly class CatalogoCuentasQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{codigo: string, nombre: string}>
     */
    public function dependencias(): array
    {
        return array_map(
            fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre],
            $this->db->select("SELECT id_seccion_presupuestal AS codigo, nombre FROM pptoseccion_presupuestal WHERE estado = 'S' ORDER BY id"),
        );
    }

    /**
     * Las cuentas del catálogo para la dependencia, con si están
     * seleccionadas y cuántos auxiliares tiene cada cuenta de captura.
     *
     * @return list<CuentaCatalogo>
     */
    public function cuentas(CatalogoPresupuestal $catalogo, string $dependencia): array
    {
        $filas = $this->ultimaVersion($catalogo)
            ->where(fn (Builder $q) => $q->whereNull('codigo_auxiliar')->orWhere('dependencia', $dependencia))
            ->get(['codigo', 'codigo_auxiliar', 'nombre', 'nombre_auxiliar', 'tipo', 'nivel']);
        $cuentas = array_map(CuentaCatalogo::fromRow(...), $filas->all());
        $seleccionadas = array_flip($this->db->table($catalogo->tablaSeleccionadas())->where('dependencia', $dependencia)->pluck('codigo')->map(fn ($c): string => (string) $c)->all());
        $auxiliares = [];
        foreach ($cuentas as $cuenta) {
            if ($cuenta->esAuxiliar()) {
                $auxiliares[$cuenta->codigo] = ($auxiliares[$cuenta->codigo] ?? 0) + 1;
            }
        }
        $cuentas = array_map(
            fn (CuentaCatalogo $c): CuentaCatalogo => $c->con(isset($seleccionadas[$c->rubro()]), $c->esAuxiliar() ? 0 : ($auxiliares[$c->codigo] ?? 0)),
            $cuentas,
        );
        usort($cuentas, fn (CuentaCatalogo $a, CuentaCatalogo $b): int => strcmp($a->rubro(), $b->rubro()));

        return $cuentas;
    }

    /**
     * Una cuenta de captura del CCPET (sin auxiliar) de la última versión.
     */
    public function cuentaBase(CatalogoPresupuestal $catalogo, string $codigo): ?object
    {
        return $this->ultimaVersion($catalogo)->where('codigo', $codigo)->whereNull('codigo_auxiliar')->where('tipo', 'C')
            ->first(['codigo', 'nombre', 'padre', 'nivel', 'version', 'tipo', 'municipio', 'departamento', 'cpc']);
    }

    /**
     * La cuenta de captura con ese código (con el auxiliar) que ve la
     * dependencia.
     */
    public function cuentaCaptura(CatalogoPresupuestal $catalogo, string $dependencia, string $rubro): ?CuentaCatalogo
    {
        foreach ($this->cuentas($catalogo, $dependencia) as $cuenta) {
            if ($cuenta->rubro() === $rubro && $cuenta->esCaptura()) {
                return $cuenta;
            }
        }

        return null;
    }

    /**
     * Los auxiliares de la cuenta para la dependencia y si son por CPC.
     *
     * @return array{cpc: bool, auxiliares: list<array{codigo_auxiliar: string, nombre: string}>}
     */
    public function auxiliares(CatalogoPresupuestal $catalogo, string $codigo, string $dependencia): array
    {
        $filas = $this->db->table($catalogo->tablaCuentas())
            ->where('codigo', $codigo)->where('codigo_auxiliar', '<>', '')->where('dependencia', $dependencia)
            ->orderBy('codigo_auxiliar')
            ->get(['codigo_auxiliar', 'nombre_auxiliar', 'cpc']);

        return [
            'cpc' => (int) ($filas->first()->cpc ?? $this->cuentaBase($catalogo, $codigo)->cpc ?? 0) === 1,
            'auxiliares' => array_values(array_map(
                fn (object $fila): array => ['codigo_auxiliar' => (string) $fila->codigo_auxiliar, 'nombre' => (string) $fila->nombre_auxiliar],
                $filas->all(),
            )),
        ];
    }

    /**
     * Los auxiliares de la lista que ya tienen presupuesto en la dependencia
     * (inicial, adiciones, reducciones o traslados de cualquier vigencia).
     *
     * @param  list<string>  $codigosAuxiliares
     * @return list<string>
     */
    public function auxiliaresEnUso(CatalogoPresupuestal $catalogo, string $codigo, string $dependencia, array $codigosAuxiliares): array
    {
        if ($codigosAuxiliares === []) {
            return [];
        }
        $rubros = array_map(fn (string $auxiliar): string => $codigo.'-'.$auxiliar, $codigosAuxiliares);
        $usados = [];
        foreach ([$catalogo->tablaInicial(), 'ccpet_adiciones', 'ccpet_reducciones', 'ccpet_traslados'] as $tabla) {
            foreach ($this->db->table($tabla)->whereIn('cuenta', $rubros)->where('seccion_presupuestal', $dependencia)->distinct()->pluck('cuenta') as $cuenta) {
                $usados[(string) $cuenta] = true;
            }
        }

        return array_values(array_filter($codigosAuxiliares, fn (string $auxiliar): bool => isset($usados[$codigo.'-'.$auxiliar])));
    }

    /**
     * Las cuentas seleccionadas de la dependencia con sus cuentas de
     * agrupación, por código.
     *
     * @return list<array{codigo: string, nombre: string, tipo: string, nivel: int}>
     */
    public function seleccionadas(CatalogoPresupuestal $catalogo, string $dependencia): array
    {
        $fila = fn (object $f): array => ['codigo' => (string) $f->codigo, 'nombre' => (string) $f->nombre, 'tipo' => (string) $f->tipo, 'nivel' => (int) $f->nivel];
        $seleccionadas = array_map($fila, $this->db->table($catalogo->tablaSeleccionadas())->where('dependencia', $dependencia)->get(['codigo', 'nombre', 'tipo', 'nivel'])->all());
        $mayores = array_filter(
            array_map($fila, $this->ultimaVersion($catalogo)->where('tipo', 'A')->get(['codigo', 'nombre', 'tipo', 'nivel'])->all()),
            function (array $mayor) use ($seleccionadas): bool {
                foreach ($seleccionadas as $seleccionada) {
                    if (str_starts_with($seleccionada['codigo'], $mayor['codigo'])) {
                        return true;
                    }
                }

                return false;
            },
        );
        $todas = [...$seleccionadas, ...array_values($mayores)];
        usort($todas, fn (array $a, array $b): int => strcmp($a['codigo'], $b['codigo']));

        return $todas;
    }

    /**
     * Una página de los grupos CPC de servicios.
     *
     * @return array{filas: list<array{codigo: string, nombre: string}>, total: int, paginas: int}
     */
    public function cpc(string $texto, int $pagina, int $porPagina): array
    {
        $consulta = $this->db->table('ccpetservicios')
            ->whereRaw('version = (SELECT MAX(version) FROM ccpetbienestransportables)')
            ->whereRaw('LENGTH(grupo) = 5')
            ->where(fn (Builder $q) => $q->where('grupo', 'like', $texto.'%')->orWhere('titulo', 'like', '%'.$texto.'%'));
        $total = (int) (clone $consulta)->count();
        $porPagina = max(1, $porPagina);
        $filas = $consulta->orderBy('grupo')->offset((max(1, $pagina) - 1) * $porPagina)->limit($porPagina)->get(['grupo', 'titulo'])
            ->map(fn (object $f): array => ['codigo' => (string) $f->grupo, 'nombre' => (string) $f->titulo])->all();

        return ['filas' => $filas, 'total' => $total, 'paginas' => max(1, (int) ceil($total / $porPagina))];
    }

    private function ultimaVersion(CatalogoPresupuestal $catalogo): Builder
    {
        $tabla = $catalogo->tablaCuentas();

        return $this->db->table($tabla)->whereRaw("version = (SELECT MAX(version) FROM {$tabla})");
    }
}
