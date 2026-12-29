<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

use Modules\Planeacion\MetasPlan\EstadoEjecucion;
use App\Search\FilterLabel;

/**
 * El reporte del Sistema General de Participaciones de una vigencia: sus
 * recursos por proyecto y meta, sus fuentes con lo que entró y lo que se gastó,
 * y lo que conviene revisar (de toda la vigencia, no de lo filtrado).
 */
final readonly class InformeSgp
{
    public const string TITULO = 'Reporte del Sistema General de Participaciones (SGP)';

    /** Las fuentes que se escriben en un aviso. */
    private const int FUENTES_POR_AVISO = 6;

    /**
     * @param  list<LineaSgp>  $todas  las de la vigencia, por línea estratégica, sector, programa, proyecto, meta y fuente
     * @param  list<FuenteSgp>  $todasLasFuentes  por participación y código
     */
    public function __construct(public SgpSearch $search, private array $todas, private array $todasLasFuentes)
    {
    }

    /**
     * Las que cumplen los filtros.
     *
     * @return list<LineaSgp>
     */
    public function lineas(): array
    {
        return array_values(array_filter($this->todas, fn (LineaSgp $linea): bool => $this->search->incluye($linea) && ($this->search->estado === '' || $linea->estado()->value === $this->search->estado)));
    }

    /**
     * Cuántas hay en cada estado con los demás filtros.
     *
     * @return array<string, int>
     */
    public function estados(): array
    {
        $estados = array_fill_keys(array_keys(EstadoEjecucion::nombres()), 0);
        foreach (array_filter($this->todas, $this->search->incluye(...)) as $linea) {
            $estados[$linea->estado()->value]++;
        }

        return $estados;
    }

    /**
     * Las líneas de cada proyecto, en el orden en que sale el primero.
     *
     * @return list<list<LineaSgp>>
     */
    public function proyectos(): array
    {
        $proyectos = [];
        foreach ($this->lineas() as $linea) {
            // Con prefijo: un BPIN es un número y PHP lo volvería entero.
            $proyectos['p'.$linea->bpin][] = $linea;
        }

        return array_values($proyectos);
    }

    /**
     * @return list<FuenteSgp>
     */
    public function fuentes(): array
    {
        return array_values(array_filter($this->todasLasFuentes, fn (FuenteSgp $fuente): bool => $this->search->incluyeFuente($fuente->codigo)));
    }

    /**
     * Las fuentes de cada participación que tiene alguna.
     *
     * @return array<string, list<FuenteSgp>>  valor de ParticipacionSgp => fuentes
     */
    public function porParticipacion(): array
    {
        $grupos = [];
        foreach ($this->fuentes() as $fuente) {
            $grupos[$fuente->participacion->value][] = $fuente;
        }

        return $grupos;
    }

    /**
     * @return list<string>
     */
    public function avisos(): array
    {
        $dinero = static fn (float $valor): string => '$'.number_format($valor, 2);
        $avisos = [];
        foreach ([
            'Se comprometió más de lo recaudado' => static fn (FuenteSgp $fuente): float => -$fuente->disponible(),
            'Recaudado sin gasto presupuestado' => static fn (FuenteSgp $fuente): float => $fuente->gastos() > 0.0 ? 0.0 : $fuente->recaudo,
            'El presupuesto de ingresos y el de gastos no son iguales' => static fn (FuenteSgp $fuente): float => abs(round($fuente->ingresos - $fuente->gastos(), 2)),
        ] as $titulo => $medir) {
            $valores = [];
            foreach ($this->todasLasFuentes as $fuente) {
                if ($medir($fuente) > 0.0) {
                    $valores[$fuente->codigo] = $medir($fuente);
                }
            }
            if ($valores !== []) {
                arsort($valores);
                $primeros = array_slice($valores, 0, self::FUENTES_POR_AVISO, true);
                $avisos[] = $titulo.': '.implode(', ', array_map(static fn (string $codigo, float $valor): string => "{$codigo} ({$dinero($valor)})", array_keys($primeros), $primeros))
                    .(count($valores) > count($primeros) ? ' y '.(count($valores) - count($primeros)).' más' : '').'.';
            }
        }

        $sinPresupuesto = array_values(array_filter($this->todas, static fn (LineaSgp $linea): bool => $linea->valores['certificado'] > 0.0 && $linea->valores['banco'] == 0.0 && $linea->valores['definitivo'] == 0.0));
        if ($sinPresupuesto !== []) {
            $avisos[] = 'Certificado con una fuente que el proyecto no tiene en el banco ni en Presupuesto: '.implode(', ', array_map(static fn (LineaSgp $linea): string => "{$linea->bpin}, indicador {$linea->indicador}, {$linea->fuente} {$linea->medioPago} ({$dinero($linea->valores['certificado'])})", array_slice($sinPresupuesto, 0, self::FUENTES_POR_AVISO))).'.';
        }
        $sinBanco = array_filter($this->todas, static fn (LineaSgp $linea): bool => $linea->meta === '' && $linea->valores['definitivo'] > 0.0);
        if ($sinBanco !== []) {
            $avisos[] = 'Recursos en Presupuesto que no están en el banco de proyectos, y salen sin meta: '.count($sinBanco)." ({$dinero(LineaSgp::sumar(array_values($sinBanco))['definitivo'])}).";
        }
        $sinProgramar = array_unique(array_map(static fn (LineaSgp $linea): string => $linea->meta, array_filter($this->todas, static fn (LineaSgp $linea): bool => $linea->meta !== '' && $linea->avance() === null)));
        if ($sinProgramar !== []) {
            sort($sinProgramar, SORT_NATURAL);
            $avisos[] = "Metas con recursos del SGP sin cantidad programada para {$this->search->vigencia}: ".implode(', ', $sinProgramar).'.';
        }

        return $avisos;
    }

    /**
     * Lo que se puede elegir en los filtros, de toda la vigencia.
     *
     * @return array{lineas: list<array{codigo: string, nombre: string}>, sectores: list<array{codigo: string, nombre: string}>, responsables: list<array{codigo: string, nombre: string}>}
     */
    public function opciones(): array
    {
        $opciones = ['lineas' => [], 'sectores' => [], 'responsables' => []];
        foreach ($this->todas as $linea) {
            $opciones['lineas'] += $linea->lineas;
            $opciones['sectores'][$linea->sector] = "{$linea->sector} - {$linea->nombreSector}";
            if ($linea->responsable !== '') {
                $opciones['responsables'][$linea->responsable] = $linea->responsable;
            }
        }
        ksort($opciones['lineas']);
        ksort($opciones['sectores']);
        asort($opciones['responsables']);

        return array_map(static fn (array $lista): array => array_map(
            static fn (int|string $codigo, string $nombre): array => ['codigo' => (string) $codigo, 'nombre' => $nombre],
            array_keys($lista),
            array_values($lista),
        ), $opciones);
    }

    /** Los filtros en palabras; en el resumen por fuente, solo los que valen en él. */
    public function descripcion(bool $porFuente = false): string
    {
        $linea = $this->search->linea === '' ? '' : (array_column($this->opciones()['lineas'], 'nombre', 'codigo')[$this->search->linea] ?? $this->search->linea);

        return FilterLabel::of([
            'Vigencia' => $this->search->vigencia,
            'Corte' => $this->corte(),
            'Participación' => ParticipacionSgp::nombres()[$this->search->participacion] ?? '',
            'Recursos' => RecursoSgp::nombres()[$this->search->recurso] ?? '',
        ] + ($porFuente ? [] : [
            'Buscar' => $this->search->texto,
            'Línea' => $linea,
            'Sector' => $this->search->sector,
            'Responsable' => $this->search->responsable,
            'Estado' => EstadoEjecucion::nombres()[$this->search->estado] ?? '',
        ]));
    }

    /** d/m/Y */
    public function corte(): string
    {
        return implode('/', array_reverse(explode('-', $this->search->corte)));
    }

    public function nombreArchivo(ModoSgp $modo, string $extension): string
    {
        return "reporte_sgp_{$modo->value}_{$this->search->vigencia}.{$extension}";
    }
}
