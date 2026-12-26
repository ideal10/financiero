<?php

declare(strict_types=1);

namespace Modules\Planeacion\ModificacionProyecto;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\SaldoRubroModificacion;

/**
 * Los rubros que se pueden modificar: los recursos de los proyectos inscritos
 * del banco en una vigencia, y el saldo de cada uno.
 */
final readonly class RubrosProyectoQuery
{
    public function __construct(private Connection $db, private CatalogoRubros $catalogo)
    {
    }

    /**
     * @param  string  $texto  parte del BPIN, del proyecto, del indicador o de la fuente
     * @param  string  $tipo  el de las líneas que se agregarán (LineaModificacion)
     * @return array{rows: list<array<string, mixed>>, total: int}  como los de detalle(), con su saldo
     */
    public function buscar(string $texto, string $vigencia, string $tipo, int $pagina, int $porPagina): array
    {
        $query = $this->banco($vigencia);
        if ($texto !== '') {
            $like = '%'.addcslashes($texto, '%_\\').'%';
            $query->where(static fn (Builder $q): Builder => $q->where('b.bpin', 'like', $like)->orWhere('b.objeto', 'like', $like)
                ->orWhere('d.indicador', 'like', $like)->orWhere('d.fuente', 'like', $like));
        }
        $rubros = $this->db->query()->fromSub(
            $query->select('b.bpin', 'b.dependencia', 'd.indicador', 'd.meta', 'd.fuente', 'd.medio_pago')->distinct(),
            'r',
        );
        $total = (clone $rubros)->count();
        $filas = $rubros->orderBy('indicador')->orderBy('bpin')->orderBy('meta')->orderBy('fuente')->orderBy('dependencia')->orderBy('medio_pago')
            ->offset(($pagina - 1) * $porPagina)->limit($porPagina)->get();

        return [
            'rows' => array_values($filas->map(function (\stdClass $fila) use ($tipo, $vigencia): array {
                $linea = new LineaModificacion(
                    '',
                    $tipo,
                    '3',
                    (string) $fila->dependencia,
                    NuevaModificacionProyecto::VIGENCIA_GASTO,
                    (string) $fila->medio_pago,
                    '',
                    (string) $fila->fuente,
                    (string) $fila->bpin,
                    (string) $fila->indicador,
                    (string) $fila->meta,
                    0.0,
                );

                return ['saldo' => $this->saldo($linea, $vigencia)] + $this->detalle($linea);
            })->all()),
            'total' => $total,
        ];
    }

    /** La línea con sus nombres. Conserva su meta aunque la entidad no use metas en Presupuesto. */
    public function describir(LineaModificacion $linea): LineaModificacion
    {
        return $linea->conNombres([
            ...$this->catalogo->describir($linea)->nombres,
            'nombre_proyecto' => $this->catalogo->nombreProyecto($linea->bpin),
        ]);
    }

    /**
     * La línea como la usa la pantalla.
     *
     * @return array<string, mixed>
     */
    public function detalle(LineaModificacion $linea): array
    {
        return $this->describir($linea)->toArray();
    }

    /**
     * El saldo en Presupuesto, el mismo que revisa su modificación; lo que
     * tiene en el banco, si el rubro aún no está en el presupuesto.
     *
     * @param  float  $registrado  lo que esta modificación ya le quitó en el banco
     */
    public function saldo(LineaModificacion $linea, string $vigencia, float $registrado = 0.0): float
    {
        if ($this->presupuestado($linea, $vigencia)) {
            return (new SaldoRubroModificacion($this->db))->saldo($linea, $vigencia);
        }

        return round((float) $this->rubro($linea, $vigencia)->sum('d.valor') + $registrado, 2);
    }

    public function estaEnElBanco(LineaModificacion $linea, string $vigencia): bool
    {
        return $this->rubro($linea, $vigencia)->exists();
    }

    private function presupuestado(LineaModificacion $linea, string $vigencia): bool
    {
        $inicial = $this->db->table('ccpproyectospresupuesto as p')->join('ccpproyectospresupuesto_presupuesto as pp', 'pp.codproyecto', '=', 'p.id')
            ->where('p.codigo', $linea->bpin)->where('p.idunidadej', $linea->dependencia)->where('p.vigencia', $vigencia)
            ->where('pp.indicador_producto', $linea->indicador)->where('pp.id_fuente', $linea->fuente)->where('pp.vigencia_gasto', $linea->vigenciaGasto);

        return $inicial->exists() || $this->agregado('ccpet_adiciones', $linea, $vigencia) || $this->agregado('ccpet_traslados', $linea, $vigencia);
    }

    private function agregado(string $tabla, LineaModificacion $linea, string $vigencia): bool
    {
        return $this->db->table($tabla)->where('bpim', $linea->bpin)->where('seccion_presupuestal', $linea->dependencia)->where('vigencia', $vigencia)
            ->where('programatico', $linea->indicador)->where('fuente', $linea->fuente)->where('codigo_vigenciag', $linea->vigenciaGasto)
            ->where('medio_pago', $linea->medioPago)->exists();
    }

    private function rubro(LineaModificacion $linea, string $vigencia): Builder
    {
        return $this->banco($vigencia)->where('b.bpin', $linea->bpin)->where('b.dependencia', $linea->dependencia)
            ->where('d.indicador', $linea->indicador)->where('d.meta', $linea->meta)->where('d.fuente', $linea->fuente)->where('d.medio_pago', $linea->medioPago);
    }

    private function banco(string $vigencia): Builder
    {
        return $this->db->table('plan_banco_proyectos_det as d')->join('plan_banco_proyectos as b', 'b.id', '=', 'd.banco_proyecto_id')
            ->where('b.estado', 'S')->where('b.inscrito', 1)->where('d.vigencia', $vigencia);
    }
}
