<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\GestionHumana\Parafiscal\ParafiscalRepository;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Lo que se puede escoger en un contrato laboral: listas, cargos, cuentas, proyectos y fuentes. */
final readonly class CatalogoContrato
{
    /** Los que se muestran de una búsqueda. */
    private const int LIMITE = 100;

    /** Lo que se descuenta si los parámetros de nómina no lo dicen. */
    private const float APORTE = 4.0;

    public function __construct(private Connection $db)
    {
    }

    /** Si la entidad maneja la meta de los proyectos. */
    public function conMeta(): bool
    {
        return (int) $this->db->table('configbasica')->value('meta') === 1;
    }

    /** @return array<string, list<array<string, int|string|float>>> */
    public function listas(): array
    {
        $lista = static fn (iterable $filas): array => array_map(static fn (object $fila): array => (array) $fila, collect($filas)->all());

        return [
            'periodos' => $lista($this->db->table('humperiodos')->orderBy('id_periodo')->get(['id_periodo AS codigo', 'nombre'])),
            'unidades' => $lista($this->db->table('pptouniejecu')->where('estado', 'S')->orderBy('id_cc')->get(['id_cc AS codigo', 'nombre'])),
            'secciones' => $lista($this->db->select('SELECT dep.id_seccion_presupuestal AS codigo, dep.nombre, dep.id_unidad_ejecutora AS unidad FROM '.CatalogoDependencias::UNA_POR_CODIGO.' dep ORDER BY dep.id_seccion_presupuestal')),
            'centros' => $lista($this->db->select("SELECT DISTINCT c.id_cc AS codigo, c.nombre, dep.id_seccion_presupuestal AS seccion FROM centrocosto c JOIN centrocostos_seccionpresupuestal cs ON cs.id_cc = c.id_cc
                JOIN ".CatalogoDependencias::UNA_POR_CODIGO." dep ON dep.id_seccion_presupuestal = cs.id_sp WHERE c.estado = 'S' ORDER BY c.id_cc")),
            'riesgos' => [['codigo' => 0, 'nombre' => 'No aplica', 'tarifa' => 0.0], ...$lista($this->db->table('hum_nivelesarl')->where('estado', 'S')->orderBy('id')->get(['id AS codigo', 'detalle AS nombre', 'tarifa']))],
        ];
    }

    /** @return array{salud: float, pension: float}  lo que se le descuenta al empleado, según Parametrización > Nómina */
    public function aportes(): array
    {
        $parametros = (new ParametrosNominaRepository($this->db))->actuales()->valores;
        $porcentajes = $this->db->table(ParafiscalRepository::TABLA)->pluck('porcentaje', 'codigo');
        $de = static fn (string $campo): float => (float) ($porcentajes[$parametros[$campo] ?? ''] ?? self::APORTE);

        return ['salud' => $de('salud_empleado'), 'pension' => $de('pension_empleado')];
    }

    /**
     * Los cargos por código, nombre o la persona que lo ocupa: una fila por persona, que es la que se propone.
     *
     * @return array{data: list<array{fila: string, code: string, name: string, dependencia: string, nivel: string, salario: float, persona: array{code: string, name: string}|null}>, total: int}
     */
    public function cargos(string $texto, int $vigencia): array
    {
        $cargos = $this->conPalabras($this->consultaCargos($vigencia), $texto, "CONCAT_WS(' ', c.codcargo, c.nombrecargo, t.cedulanit, t.razonsocial, t.nombre1, t.nombre2, t.apellido1, t.apellido2)");

        return ['total' => (clone $cargos)->count(), 'data' => $cargos->orderBy('c.nombrecargo')->orderBy('c.codcargo')->limit(self::LIMITE)->get()->map(self::cargoDe(...))->all()];
    }

    /** @return array<string, mixed>|null  como en cargos() */
    public function cargo(int $codigo, int $vigencia): ?array
    {
        $fila = $this->consultaCargos($vigencia)->where('c.codcargo', $codigo)->first();

        return $fila === null ? null : self::cargoDe($fila);
    }

    /** @return list<array{banco: string, nombre: string, cuenta: string}>  las que tiene en Terceros */
    public function cuentas(string $tercero): array
    {
        return $this->db->table('teso_cuentas_terceros AS c')->join('terceros AS t', 't.id_tercero', '=', 'c.id_tercero')->leftJoin('hum_bancosfun AS b', 'b.codigo', '=', 'c.codigo_banco')
            ->where('t.cedulanit', $tercero)->orderBy('c.id')->get(['c.codigo_banco', 'b.nombre', 'c.numero_cuenta'])
            ->map(static fn (object $fila): array => ['banco' => (string) $fila->codigo_banco, 'nombre' => (string) $fila->nombre, 'cuenta' => (string) $fila->numero_cuenta])->all();
    }

    /**
     * Los proyectos de esa vigencia, una fila por indicador y fuente.
     *
     * @return array{data: list<array<string, int|string>>, total: int}
     */
    public function proyectos(string $texto, int $vigencia): array
    {
        $proyectos = $this->conPalabras(
            $this->consultaProyectos()->where('p.estado', 'S')->where('p.vigencia', $vigencia)->where('d.indicador_producto', '<>', ''),
            $texto,
            "CONCAT_WS(' ', p.codigo, p.nombre, d.indicador_producto, d.id_fuente)",
        );

        return ['total' => (clone $proyectos)->count(), 'data' => $proyectos->orderBy('d.id')->limit(self::LIMITE)->get()->map(self::proyectoDe(...))->all()];
    }

    /** El que está guardado, aunque ya sea de otra vigencia. @return array<string, int|string>|null */
    public function proyecto(int $id, string $indicador, string $meta): ?array
    {
        $fila = $this->consultaProyectos()->where('p.id', $id)->orderByRaw('d.indicador_producto = ? DESC', [$indicador])->first();

        return $fila === null ? null : [...self::proyectoDe($fila), 'fila' => 'guardado', 'indicador' => $indicador, 'meta' => $meta];
    }

    /** @return array{data: list<array{code: string, name: string}>, total: int} */
    public function fuentes(string $texto): array
    {
        $fuentes = $this->conPalabras($this->db->table('ccpet_fuentes_cuipo')->where('version', '1'), $texto, "CONCAT_WS(' ', codigo_fuente, nombre)");

        return ['total' => (clone $fuentes)->count(), 'data' => $fuentes->orderBy('codigo_fuente')->limit(self::LIMITE)->get(['codigo_fuente', 'nombre'])
            ->map(static fn (object $fila): array => ['code' => (string) $fila->codigo_fuente, 'name' => (string) $fila->nombre])->all()];
    }

    /** @return array{code: string, name: string}|null  null si no se escogió ninguna */
    public function fuente(string $codigo): ?array
    {
        return $codigo === '' ? null : ['code' => $codigo, 'name' => (string) $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $codigo)->value('nombre')];
    }

    private function consultaCargos(int $vigencia): Builder
    {
        return $this->db->table('planaccargos AS c')->leftJoin('humnivelsalarial AS s', 's.id_nivel', '=', 'c.clasificacion')->leftJoin('planacareas AS a', 'a.codarea', '=', 'c.dependencia')
            ->leftJoin('planestructura_terceros AS p', static fn ($union) => $union->on('p.codcargo', '=', 'c.codcargo')->where('p.estado', 'S'))->leftJoin('terceros AS t', 't.cedulanit', '=', 'p.cedulanit')
            ->select(['c.codcargo', 'c.nombrecargo', 'a.nombrearea', 's.nombre AS nivel', 'p.codestter', 't.cedulanit', ...array_map(static fn (string $columna): string => 't.'.$columna, TerceroRecord::NAME_COLUMNS)])
            ->selectRaw(NivelSalarialRepository::valorSql($vigencia).' AS salario');
    }

    /** @return array{fila: string, code: string, name: string, dependencia: string, nivel: string, salario: float, persona: array{code: string, name: string}|null} */
    private static function cargoDe(object $fila): array
    {
        return [
            'fila' => $fila->codcargo.'-'.$fila->codestter,
            'code' => (string) $fila->codcargo,
            'name' => trim((string) $fila->nombrecargo),
            'dependencia' => trim((string) $fila->nombrearea),
            'nivel' => trim((string) $fila->nivel),
            'salario' => (float) $fila->salario,
            'persona' => $fila->cedulanit === null ? null : ['code' => (string) $fila->cedulanit, 'name' => TerceroRecord::name($fila)],
        ];
    }

    private function consultaProyectos(): Builder
    {
        return $this->db->table('ccpproyectospresupuesto AS p')->leftJoin('ccpproyectospresupuesto_presupuesto AS d', 'd.codproyecto', '=', 'p.id')
            ->select(['p.id', 'p.codigo', 'p.nombre', 'd.id AS detalle', 'd.indicador_producto', 'd.id_fuente', 'd.metas'])
            ->selectRaw('(SELECT MAX(i.indicador_producto) FROM ccpetproductos i WHERE i.codigo_indicador = d.indicador_producto) AS nombre_indicador')
            ->selectRaw('(SELECT MAX(f.nombre) FROM ccpet_fuentes_cuipo f WHERE f.codigo_fuente = d.id_fuente) AS nombre_fuente');
    }

    /** @return array<string, int|string> */
    private static function proyectoDe(object $fila): array
    {
        $meta = trim((string) $fila->metas);

        return [
            'fila' => (string) $fila->detalle, 'id' => (int) $fila->id, 'code' => (string) $fila->codigo, 'name' => trim((string) $fila->nombre),
            'indicador' => (string) $fila->indicador_producto, 'nombre_indicador' => trim((string) $fila->nombre_indicador),
            'fuente' => (string) $fila->id_fuente, 'nombre_fuente' => trim((string) $fila->nombre_fuente), 'meta' => $meta === '0' ? '' : $meta,
        ];
    }

    /** Cada palabra, en cualquier orden. */
    private function conPalabras(Builder $consulta, string $texto, string $donde): Builder
    {
        foreach (preg_split('/\s+/u', trim($texto), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $palabra) {
            $consulta->whereRaw("$donde LIKE ?", ['%'.addcslashes($palabra, '\\%_').'%']);
        }

        return $consulta;
    }
}
