<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Search\FilterLabel;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;

/**
 * El seguimiento al plan de desarrollo: sus metas con lo certificado y lo
 * ejecutado, y lo que conviene revisar (de todo el plan, no de lo filtrado).
 */
final readonly class SeguimientoPdt
{
    public const string TITULO = 'Seguimiento al Plan de Desarrollo Territorial';

    /** Los códigos que se escriben en un aviso. */
    private const int CODIGOS_POR_AVISO = 10;

    /** Desde aquí el avance parece un error de la programación o del certificado. */
    private const float AVANCE_DUDOSO = 2.0;

    /**
     * @param  array{id: int, nombre: string, vigencias: list<string>}  $plan
     * @param  list<MetaSeguida>  $todas  las del plan, por código
     * @param  list<RecursoDeMeta>  $sinMeta  lo de los proyectos que no está en ninguna meta del plan
     */
    public function __construct(
        public SeguimientoSearch $search,
        public array $plan,
        public array $todas,
        public array $sinMeta = [],
    ) {
    }

    /**
     * Las que cumplen los filtros.
     *
     * @return list<MetaSeguida>
     */
    public function metas(): array
    {
        return array_values(array_filter($this->todas, fn (MetaSeguida $meta): bool => $this->search->incluye($meta) && ($this->search->rango === '' || $meta->rango()->value === $this->search->rango)));
    }

    /**
     * Las que tienen recursos, para el avance financiero. No todas los
     * necesitan: Planeación decide a cuáles les asigna.
     *
     * @return list<MetaSeguida>
     */
    public function metasConRecursos(): array
    {
        return array_values(array_filter($this->metas(), static fn (MetaSeguida $meta): bool => $meta->tieneRecursos()));
    }

    /**
     * Cuántas hay en cada rango con los demás filtros.
     *
     * @return array<string, int>
     */
    public function rangos(): array
    {
        return (new ResumenMetas('', array_values(array_filter($this->todas, $this->search->incluye(...)))))->rangos();
    }

    public function total(): ResumenMetas
    {
        return new ResumenMetas('Total', $this->metas());
    }

    /**
     * @return list<ResumenMetas>
     */
    public function resumen(GrupoSeguimiento $grupo): array
    {
        $grupos = [];
        foreach ($this->metas() as $meta) {
            $grupos[$grupo->de($meta)][] = $meta;
        }
        uksort($grupos, static fn (int|string $uno, int|string $otro): int => strnatcasecmp((string) $uno, (string) $otro));

        return array_map(static fn (int|string $nombre, array $metas): ResumenMetas => new ResumenMetas((string) $nombre, $metas), array_keys($grupos), array_values($grupos));
    }

    /**
     * @return list<string>
     */
    public function avisos(): array
    {
        $avisos = [];
        foreach ([
            'Con recursos comprometidos y sin cantidad certificada' => static fn (MetaSeguida $meta): bool => $meta->valores()['rp'] > 0.0 && $meta->certificado() <= 0.0,
            'Con recursos y sin cantidad programada' => static fn (MetaSeguida $meta): bool => $meta->tieneRecursos() && $meta->programado() <= 0.0,
            'Con el doble o más de lo programado; revise la programación o las cantidades certificadas' => static fn (MetaSeguida $meta): bool => ($meta->avance() ?? 0.0) >= self::AVANCE_DUDOSO,
            'Acumuladas cuyos años programados no suman la meta del cuatrienio' => static fn (MetaSeguida $meta): bool => $meta->meta->acumulada && abs(array_sum($meta->meta->programado) - $meta->meta->cuatrienio) >= 0.005,
        ] as $titulo => $revisar) {
            $codigos = array_values(array_map(static fn (MetaSeguida $meta): string => $meta->meta->codigo, array_filter($this->todas, $revisar)));
            if ($codigos !== []) {
                $resto = count($codigos) - self::CODIGOS_POR_AVISO;
                $avisos[] = "{$titulo}: ".count($codigos).' ('.implode(', ', array_map(static fn (string $codigo): string => rtrim($codigo, '.'), array_slice($codigos, 0, self::CODIGOS_POR_AVISO))).($resto > 0 ? " y {$resto} más" : '').').';
            }
        }

        return [...$avisos, ...$this->avisoSinMeta()];
    }

    /**
     * @return list<string>  el aviso, o vacío si todo está en alguna meta
     */
    private function avisoSinMeta(): array
    {
        $valor = RecursoDeMeta::sumar(array_column($this->sinMeta, 'valores'))['definitivo'];

        return $valor > 0.0 ? ['Presupuesto de inversión que no está en ninguna meta de este plan: $'.number_format($valor, 2).'.'] : [];
    }

    /**
     * Lo que se puede elegir en los filtros, de todo el plan.
     *
     * @return array{lineas: list<array{codigo: string, nombre: string}>, sectores: list<array{codigo: string, nombre: string}>, programas: list<array{codigo: string, nombre: string}>, responsables: list<array{codigo: string, nombre: string}>}
     */
    public function opciones(): array
    {
        $opciones = ['lineas' => [], 'sectores' => [], 'programas' => [], 'responsables' => []];
        foreach ($this->todas as $meta) {
            $opciones['lineas'] += $meta->meta->lineas;
            $opciones['sectores'][$meta->clasificacion->sector] = $meta->sector();
            $opciones['programas'][$meta->clasificacion->programa] = $meta->programa();
            foreach (array_filter(array_column($meta->proyectos, 'responsable')) as $responsable) {
                $opciones['responsables'][$responsable] = $responsable;
            }
        }
        array_walk($opciones, static function (array &$lista): void {
            ksort($lista);
        });

        return array_map(static fn (array $lista): array => array_map(
            static fn (int|string $codigo, string $nombre): array => ['codigo' => (string) $codigo, 'nombre' => $nombre],
            array_keys($lista),
            array_values($lista),
        ), $opciones);
    }

    /** "2026" o "2024 a 2027". */
    public function periodo(): string
    {
        return $this->search->vigencia !== '' ? $this->search->vigencia : $this->plan['vigencias'][0].' a '.array_last($this->plan['vigencias']);
    }

    /** La fecha de corte, dd/mm/aaaa. */
    public function corte(): string
    {
        return implode('/', array_reverse(explode('-', $this->search->corte)));
    }

    /** Los filtros en palabras. */
    public function descripcion(): string
    {
        return FilterLabel::of($this->filtros() + [
            'Metas' => SeguimientoSearch::recursos()[$this->search->recursos] ?? '',
            'Rango' => RangoAvance::nombres()[$this->search->rango] ?? '',
        ]);
    }

    /**
     * Los del plan, que también tiene el seguimiento por fuentes.
     *
     * @return array<string, string>  nombre => valor
     */
    public function filtros(): array
    {
        $nombre = fn (string $lista, string $codigo): string => $codigo === '' ? '' : (array_column($this->opciones()[$lista], 'nombre', 'codigo')[$codigo] ?? $codigo);

        return [
            'Vigencia' => $this->periodo(),
            'Corte' => $this->corte(),
            'Buscar' => $this->search->texto,
            'Línea' => $nombre('lineas', $this->search->linea),
            'Sector' => $nombre('sectores', $this->search->sector),
            'Programa' => $nombre('programas', $this->search->programa),
            'Dependencia' => $this->search->responsable,
        ];
    }

    /** Sin la parte, el archivo lleva las dos. */
    public function nombreArchivo(?GrupoSeguimiento $grupo, string $extension, ?ParteSeguimiento $parte = null): string
    {
        return 'seguimiento_pdt_'.($parte === null ? '' : "{$parte->value}_").($grupo === null ? '' : "por_{$grupo->value}_").str_replace(' ', '_', $this->periodo()).".{$extension}";
    }
}
