<?php

declare(strict_types=1);

namespace Modules\Planeacion\TableroProyectos;

use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use Modules\Planeacion\RadiografiaProyecto\EstadoCuadre;
use Modules\Planeacion\SeguimientoPdt\FuentesSearch;
use Modules\Planeacion\SeguimientoPdt\GrupoSeguimiento;
use Modules\Planeacion\SeguimientoPdt\MetaSeguida;
use Modules\Planeacion\SeguimientoPdt\RangoAvance;
use Modules\Planeacion\SeguimientoPdt\ResumenMetas;
use Modules\Planeacion\SeguimientoPdt\SeguimientoFuentes;
use Modules\Planeacion\SeguimientoPdt\SeguimientoPdt;
use Modules\Planeacion\SeguimientoPdt\SeguimientoSearch;

/**
 * Los datos de las gráficas de los proyectos. No calcula nada propio: agrupa
 * las metas del Seguimiento PDT que cumplen los filtros, así que sus totales
 * son los de ese reporte. Lo ejecutado es lo obligado.
 */
final readonly class TableroProyectos
{
    public const string TITULO = 'Tablero de proyectos';

    /** Por qué se agrupa; por programa serían demasiadas barras. */
    public const array GRUPOS = [GrupoSeguimiento::Linea, GrupoSeguimiento::Sector, GrupoSeguimiento::Responsable];

    /** El color de cada rango, el mismo en la pantalla y en el PDF. Siempre va con su nombre. */
    private const array COLORES = [
        RangoAvance::Critico->value => '#b3263b',
        RangoAvance::Bajo->value => '#e07b39',
        RangoAvance::Medio->value => '#f0c64a',
        RangoAvance::Satisfactorio->value => '#2f93c4',
        RangoAvance::Sobresaliente->value => '#0a7d55',
        RangoAvance::SinProgramacion->value => '#94a3b8',
    ];

    /** @var list<MetaSeguida>  las que cumplen los filtros */
    private array $metas;

    /**
     * @param  array<array-key, EstadoCuadre>|null  $cuadres  por BPIN, los de la radiografía; null en el cuatrienio
     */
    public function __construct(public SeguimientoPdt $seguimiento, private ?array $cuadres = null)
    {
        $this->metas = $seguimiento->metas();
    }

    public function total(): ResumenMetas
    {
        return $this->seguimiento->total();
    }

    /** Las mismas metas, con el avance de todo el cuatrienio. */
    public function totalCuatrienio(): ResumenMetas
    {
        return $this->en('')->total();
    }

    /**
     * El avance de la vigencia y el del cuatrienio de cada grupo.
     *
     * @return list<array{actual: ResumenMetas, cuatrienio: ResumenMetas}>
     */
    public function grupos(GrupoSeguimiento $grupo): array
    {
        return array_map(
            static fn (ResumenMetas $actual, ResumenMetas $cuatrienio): array => ['actual' => $actual, 'cuatrienio' => $cuatrienio],
            $this->en($this->seguimiento->search->vigencia)->resumen($grupo),
            $this->en('')->resumen($grupo),
        );
    }

    /**
     * Cada año del plan con su propia programación.
     *
     * @return list<array{vigencia: string, empezada: bool, metas: ResumenMetas}>  sin empezar: es posterior a la fecha de corte
     */
    public function vigencias(): array
    {
        return array_map(fn (string $vigencia): array => [
            'vigencia' => $vigencia,
            'empezada' => $vigencia <= substr($this->seguimiento->search->corte, 0, 4),
            'metas' => $this->en($vigencia)->total(),
        ], $this->seguimiento->plan['vigencias']);
    }

    /**
     * Lo de cada tipo de fuente en las metas filtradas.
     *
     * @return list<array{nombre: string, valores: array<string, float>}>
     */
    public function tipos(): array
    {
        $seguimiento = $this->en($this->seguimiento->search->vigencia);

        return array_map(static fn (array $tipo): array => ['nombre' => $tipo['tipo']->nombre, 'valores' => $tipo['tipo']->valores()], (new SeguimientoFuentes($seguimiento, new FuentesSearch($seguimiento->search)))->tipos());
    }

    /**
     * @return list<ProyectoTablero>  primero el de más presupuesto
     */
    public function proyectos(): array
    {
        $partes = [];
        foreach ($this->metas as $meta) {
            foreach ($meta->proyectos as $proyecto) {
                $partes[$proyecto->bpin][] = ['meta' => $meta, 'parte' => $proyecto];
            }
        }
        $proyectos = array_map(fn (int|string $bpin, array $suyas): ProyectoTablero => new ProyectoTablero((string) $bpin, $suyas, $this->cuadres[$bpin] ?? null), array_keys($partes), array_values($partes));
        usort($proyectos, static fn (ProyectoTablero $uno, ProyectoTablero $otro): int => $otro->valores()['definitivo'] <=> $uno->valores()['definitivo'] ?: strcmp($uno->bpin, $otro->bpin));

        return $proyectos;
    }

    /**
     * Cuántos proyectos hay en cada estado de su radiografía.
     *
     * @return list<array{estado: EstadoCuadre, cantidad: int}>|null  null en el cuatrienio: la radiografía es de un año
     */
    public function cuadre(): ?array
    {
        if ($this->cuadres === null) {
            return null;
        }
        $proyectos = $this->proyectos();

        return array_map(static fn (EstadoCuadre $estado): array => [
            'estado' => $estado,
            'cantidad' => count(array_filter($proyectos, static fn (ProyectoTablero $proyecto): bool => $proyecto->cuadre === $estado)),
        ], EstadoCuadre::cases());
    }

    /**
     * Los del seguimiento por fuentes: dicen qué plata no está en las gráficas.
     *
     * @return list<string>
     */
    public function avisos(): array
    {
        return (new SeguimientoFuentes($this->seguimiento, new FuentesSearch($this->seguimiento->search)))->avisos();
    }

    /**
     * Lo que falta por ejecutar (obligar) del presupuesto.
     *
     * @param  array<string, float>  $valores  los de RecursoDeMeta
     */
    public static function desvio(array $valores): float
    {
        return round($valores['definitivo'] - $valores['cxp'], 2);
    }

    public static function color(RangoAvance $rango): string
    {
        return self::COLORES[$rango->value];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $grupos = [];
        foreach (self::GRUPOS as $grupo) {
            $grupos[$grupo->value] = array_map(static fn (array $fila): array => [
                'codigo' => '',
                'nombre' => $fila['actual']->nombre,
                'cuatrienio' => $fila['cuatrienio']->avance(),
            ] + self::avance($fila['actual']) + self::valores($fila['actual']->valores()), $this->grupos($grupo));
        }

        return [
            'total' => ['proyectos' => count($this->proyectos()), 'cumplidas' => $this->total()->cumplidas(), 'cuatrienio' => self::avance($this->totalCuatrienio())] + self::avance($this->total()) + self::valores($this->total()->valores()),
            'rangos' => array_map(static fn (RangoAvance $rango): array => ['clave' => $rango->value, 'nombre' => $rango->nombre(), 'limites' => $rango->limites(), 'color' => self::color($rango)], RangoAvance::cases()),
            'grupos' => $grupos,
            'vigencias' => array_map(static fn (array $fila): array => ['vigencia' => $fila['vigencia'], 'empezada' => $fila['empezada']] + self::avance($fila['metas']), $this->vigencias()),
            'tipos' => array_map(static fn (array $tipo): array => ['codigo' => '', 'nombre' => $tipo['nombre']] + self::valores($tipo['valores']), $this->tipos()),
            'proyectos' => array_map(static fn (ProyectoTablero $proyecto): array => [
                'codigo' => $proyecto->bpin,
                'bpin' => $proyecto->bpin,
                'nombre' => $proyecto->nombre(),
                'responsable' => $proyecto->responsable(),
                'vigencia' => $proyecto->vigencia(),
                'compartidas' => $proyecto->compartidas(),
                'brecha' => $proyecto->brecha(),
                'cuadre' => $proyecto->cuadre?->nombre() ?? '',
            ] + self::avance($proyecto->metas()) + self::valores($proyecto->valores()), $this->proyectos()),
            'cuadre' => $this->cuadre() === null ? null : array_map(static fn (array $fila): array => ['clave' => $fila['estado']->value, 'nombre' => $fila['estado']->nombre(), 'cantidad' => $fila['cantidad']], $this->cuadre()),
        ];
    }

    /**
     * Con los nombres que usan las gráficas del tablero presupuestal.
     *
     * @param  array<string, float>  $valores  los de RecursoDeMeta
     * @return array{definitivo: float, certificado: float, compromisos: float, obligado: float, pagos: float, desvio: float, ejecucion: float|null}
     */
    public static function valores(array $valores): array
    {
        return [
            'definitivo' => $valores['definitivo'],
            'certificado' => $valores['certificado'],
            'compromisos' => $valores['rp'],
            'obligado' => $valores['cxp'],
            'pagos' => $valores['egreso'],
            'desvio' => self::desvio($valores),
            'ejecucion' => RecursoDeMeta::ejecucion($valores),
        ];
    }

    /**
     * @return array{metas: int, programadas: int, avance: float|null, rango: string, por_rango: array<string, int>}
     */
    private static function avance(ResumenMetas $metas): array
    {
        return [
            'metas' => $metas->cantidad(),
            'programadas' => self::programadas($metas),
            'avance' => $metas->avance(),
            'rango' => RangoAvance::de($metas->avance())->value,
            'por_rango' => $metas->rangos(),
        ];
    }

    /** Las que entran en el promedio del avance. */
    public static function programadas(ResumenMetas $metas): int
    {
        return $metas->cantidad() - $metas->rangos()[RangoAvance::SinProgramacion->value];
    }

    /**
     * Las metas ya filtradas, medidas en otra vigencia. Los filtros no se
     * aplican otra vez: el rango, por ejemplo, cambia con la vigencia.
     *
     * @param  string  $vigencia  vacía: todo el cuatrienio
     */
    private function en(string $vigencia): SeguimientoPdt
    {
        $search = $this->seguimiento->search;

        return new SeguimientoPdt(
            new SeguimientoSearch($search->plan, $vigencia, $search->corte),
            $this->seguimiento->plan,
            array_map(static fn (MetaSeguida $meta): MetaSeguida => new MetaSeguida($meta->meta, $meta->clasificacion, $vigencia, $meta->proyectos), $this->metas),
        );
    }
}
