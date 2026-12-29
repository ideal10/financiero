<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Search\FilterLabel;
use Modules\Planeacion\MetasPlan\EstadoEjecucion;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;

/**
 * El seguimiento al plan visto por fuentes: cuánto pone cada una, en qué metas
 * y cuánto se ha ejecutado. Los avisos son de todo el plan, no de lo filtrado.
 */
final readonly class SeguimientoFuentes
{
    public const string TITULO = 'Seguimiento al Plan de Desarrollo por fuentes';

    /** Las que se escriben en un aviso. */
    private const int FUENTES_POR_AVISO = 10;

    /** @var list<RecursoSeguido> */
    private array $todos;

    public function __construct(public SeguimientoPdt $seguimiento, public FuentesSearch $search)
    {
        $todos = [];
        foreach ($seguimiento->todas as $meta) {
            foreach ($meta->proyectos as $proyecto) {
                foreach ($proyecto->fuentes as $fuente) {
                    $todos[] = new RecursoSeguido($meta, $proyecto, $fuente);
                }
            }
        }
        $this->todos = $todos;
    }

    /**
     * Los que cumplen los filtros, por meta, proyecto y fuente.
     *
     * @return list<RecursoSeguido>
     */
    public function recursos(): array
    {
        return array_values(array_filter($this->todos, fn (RecursoSeguido $recurso): bool => $this->search->incluye($recurso) && ($this->search->estado === '' || $recurso->estado()->value === $this->search->estado)));
    }

    /**
     * Cuántos hay en cada estado con los demás filtros.
     *
     * @return array<string, int>
     */
    public function estados(): array
    {
        $estados = array_fill_keys(array_keys(EstadoEjecucion::nombres()), 0);
        foreach (array_filter($this->todos, $this->search->incluye(...)) as $recurso) {
            $estados[$recurso->estado()->value]++;
        }

        return $estados;
    }

    public function total(): ResumenFuentes
    {
        return new ResumenFuentes('', 'Total', $this->recursos());
    }

    /**
     * Cada tipo con sus fuentes, en el orden de TipoFuente.
     *
     * @return list<array{tipo: ResumenFuentes, fuentes: list<ResumenFuentes>}>
     */
    public function tipos(): array
    {
        $tipos = [];
        foreach (TipoFuente::cases() as $tipo) {
            $suyos = array_values(array_filter($this->recursos(), static fn (RecursoSeguido $recurso): bool => TipoFuente::de($recurso->fuente->codigo) === $tipo));
            if ($suyos !== []) {
                $tipos[] = ['tipo' => new ResumenFuentes($tipo->value, $tipo->nombre(), $suyos), 'fuentes' => self::porFuente($suyos)];
            }
        }

        return $tipos;
    }

    /**
     * Las metas con los recursos que cumplen los filtros.
     *
     * @return list<non-empty-list<RecursoSeguido>>
     */
    public function porMeta(): array
    {
        $metas = [];
        foreach ($this->recursos() as $recurso) {
            $metas[$recurso->llaveMeta()][] = $recurso;
        }

        return array_values($metas);
    }

    /**
     * @return list<string>
     */
    public function avisos(): array
    {
        $enMetas = array_map(static fn (ResumenFuentes $fuente): array => ['codigo' => $fuente->codigo, 'valores' => $fuente->valores()], self::porFuente($this->todos));
        $sinMeta = array_map(static fn (RecursoDeMeta $recurso): array => ['codigo' => $recurso->rubro->fuente, 'valores' => $recurso->valores], $this->seguimiento->sinMeta);

        return array_values(array_filter([
            self::aviso('Fuentes con presupuesto y nada comprometido', $enMetas, static fn (array $valores): float => $valores['rp'] <= 0.0 ? $valores['definitivo'] : 0.0),
            self::aviso('Fuentes con más comprometido que presupuesto', $enMetas, static fn (array $valores): float => $valores['rp'] - $valores['definitivo']),
            self::aviso('Presupuesto de inversión que no está en ninguna meta de este plan', $sinMeta, static fn (array $valores): float => $valores['definitivo']),
            self::aviso('Certificado con una fuente que no está en ninguna meta de este plan', $sinMeta, static fn (array $valores): float => $valores['certificado']),
        ]));
    }

    /**
     * Las fuentes con algún valor por revisar, primero la de más valor.
     *
     * @param  list<array{codigo: string, valores: array<string, float>}>  $filas
     * @param  \Closure(array<string, float>): float  $medir
     * @return string  vacío si no hay ninguna
     */
    private static function aviso(string $titulo, array $filas, \Closure $medir): string
    {
        $fuentes = [];
        foreach ($filas as ['codigo' => $codigo, 'valores' => $valores]) {
            if (($valor = round($medir($valores), 2)) > 0.0) {
                $fuentes[$codigo] = round(($fuentes[$codigo] ?? 0.0) + $valor, 2);
            }
        }
        arsort($fuentes);
        $primeras = array_slice($fuentes, 0, self::FUENTES_POR_AVISO, true);
        $resto = count($fuentes) - count($primeras);

        return $fuentes === [] ? '' : "{$titulo}: ".implode(', ', array_map(static fn (string $codigo, float $valor): string => "{$codigo} (\$".number_format($valor, 2).')', array_keys($primeras), $primeras)).($resto > 0 ? " y {$resto} más" : '').'.';
    }

    /**
     * Las del plan y, además, las fuentes que tiene.
     *
     * @return array<string, list<array{codigo: string, nombre: string}>>
     */
    public function opciones(): array
    {
        return $this->seguimiento->opciones() + ['fuentes' => array_map(static fn (ResumenFuentes $fuente): array => ['codigo' => $fuente->codigo, 'nombre' => $fuente->nombre], self::porFuente($this->todos))];
    }

    /** Los filtros en palabras. */
    public function descripcion(): string
    {
        return FilterLabel::of($this->seguimiento->filtros() + [
            'Fuente' => implode(', ', $this->search->fuentes),
            'Tipo de fuente' => TipoFuente::nombres()[$this->search->tipo] ?? '',
            'Estado' => EstadoEjecucion::nombres()[$this->search->estado] ?? '',
        ]);
    }

    public function nombreArchivo(bool $porMeta, string $extension): string
    {
        return 'seguimiento_pdt_fuentes_'.($porMeta ? 'por_meta_' : '').str_replace(' ', '_', $this->seguimiento->periodo()).".{$extension}";
    }

    /**
     * @param  list<RecursoSeguido>  $recursos
     * @return list<ResumenFuentes>  por código
     */
    private static function porFuente(array $recursos): array
    {
        $fuentes = [];
        foreach ($recursos as $recurso) {
            $fuentes[$recurso->fuente->codigo][] = $recurso;
        }
        uksort($fuentes, static fn (int|string $una, int|string $otra): int => strnatcmp((string) $una, (string) $otra));

        return array_values(array_map(static fn (array $suyos): ResumenFuentes => new ResumenFuentes($suyos[0]->fuente->codigo, $suyos[0]->fuente->nombre, $suyos), $fuentes));
    }
}
