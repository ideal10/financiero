<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Search\SearchInput;
use App\Search\TextMatch;
use Modules\Planeacion\MetasPlan\FechaCorte;

/** El plan y la vigencia del seguimiento, y lo que reduce sus metas. */
final readonly class SeguimientoSearch
{
    /** Todos los años del plan. */
    public const string CUATRIENIO = 'todas';

    public const string CON_RECURSOS = 'C';

    public const string SIN_RECURSOS = 'S';

    /**
     * @param  string  $vigencia  vacía: todo el cuatrienio
     * @param  string  $corte  Y-m-d, de la vigencia o del cuatrienio: hasta cuándo se leen la ejecución y los certificados
     */
    public function __construct(
        public int $plan,
        public string $vigencia,
        public string $corte,
        public string $texto = '',
        public string $linea = '',
        public string $sector = '',
        public string $programa = '',
        public string $responsable = '',
        public string $recursos = '',
        public string $rango = '',
    ) {
    }

    /**
     * Sin un plan válido vale el que cubre el año actual, y sin una vigencia
     * del plan, ese año. El rango llega en `estado`, el campo que comparten las
     * pantallas de los dos seguimientos.
     *
     * @param  array<array-key, mixed>  $input
     * @param  list<array{id: int, nombre: string, vigencias: list<string>}>  $planes  MetasPlanQuery::planes()
     * @param  string  $hoy  Y-m-d
     */
    public static function fromInput(array $input, array $planes, string $hoy): self
    {
        $actual = substr($hoy, 0, 4);
        $filtros = new SearchInput($input);
        $plan = array_find($planes, static fn (array $plan): bool => $plan['id'] === $filtros->number('plan'))
            ?? array_find($planes, static fn (array $plan): bool => in_array($actual, $plan['vigencias'], true))
            ?? ($planes[0] ?? ['id' => 0, 'vigencias' => [$actual]]);
        $pedida = $filtros->text('vigencia');
        $vigencia = match (true) {
            $pedida === self::CUATRIENIO => '',
            in_array($pedida, $plan['vigencias'], true) => $pedida,
            in_array($actual, $plan['vigencias'], true) => $actual,
            default => $plan['vigencias'][0],
        };

        return new self(
            $plan['id'],
            $vigencia,
            FechaCorte::de($filtros->text('corte'), ($vigencia ?: $plan['vigencias'][0]).'-01-01', ($vigencia ?: array_last($plan['vigencias'])).'-12-31', $hoy),
            $filtros->text('texto'),
            $filtros->text('linea'),
            $filtros->text('sector'),
            $filtros->text('programa'),
            $filtros->text('responsable'),
            $filtros->choice('recursos', self::recursos()),
            $filtros->choice('estado', RangoAvance::nombres()),
        );
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function recursos(): array
    {
        return [self::CON_RECURSOS => 'Con proyectos', self::SIN_RECURSOS => 'Sin proyectos'];
    }

    /** Si cumple todos los filtros menos el rango. */
    public function incluye(MetaSeguida $meta): bool
    {
        return $this->incluyeMeta($meta)
            && ($this->responsable === '' || in_array($this->responsable, array_column($meta->proyectos, 'responsable'), true))
            && ($this->recursos === '' || $meta->tieneRecursos() === ($this->recursos === self::CON_RECURSOS))
            && TextMatch::allWords($this->texto, implode(' ', [$meta->texto(), ...array_map(static fn (ProyectoDeMeta $proyecto): string => "{$proyecto->bpin} {$proyecto->nombre}", $meta->proyectos)]));
    }

    /** La línea, el sector y el programa: lo que no depende de los proyectos. */
    public function incluyeMeta(MetaSeguida $meta): bool
    {
        return ($this->linea === '' || isset($meta->meta->lineas[$this->linea]))
            && ($this->sector === '' || $meta->clasificacion->sector === $this->sector)
            && ($this->programa === '' || $meta->clasificacion->programa === $this->programa);
    }
}
