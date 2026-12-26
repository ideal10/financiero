<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Search\SearchInput;
use App\Search\TextMatch;

/** El plan y la vigencia del seguimiento, y lo que reduce sus metas. */
final readonly class SeguimientoSearch
{
    /** Todos los años del plan. */
    public const string CUATRIENIO = 'todas';

    public const string CON_RECURSOS = 'C';

    public const string SIN_RECURSOS = 'S';

    /**
     * @param  string  $vigencia  vacía: todo el cuatrienio
     */
    public function __construct(
        public int $plan,
        public string $vigencia,
        public string $texto = '',
        public string $linea = '',
        public string $sector = '',
        public string $programa = '',
        public string $responsable = '',
        public string $recursos = '',
        public string $estado = '',
    ) {
    }

    /**
     * Sin un plan válido vale el que cubre el año actual, y sin una vigencia
     * del plan, ese año.
     *
     * @param  array<array-key, mixed>  $input
     * @param  list<array{id: int, nombre: string, vigencias: list<string>}>  $planes  MetasPlanQuery::planes()
     */
    public static function fromInput(array $input, array $planes, string $actual): self
    {
        $filtros = new SearchInput($input);
        $plan = array_find($planes, static fn (array $plan): bool => $plan['id'] === $filtros->number('plan'))
            ?? array_find($planes, static fn (array $plan): bool => in_array($actual, $plan['vigencias'], true))
            ?? ($planes[0] ?? ['id' => 0, 'vigencias' => [$actual]]);
        $vigencia = $filtros->text('vigencia');

        return new self(
            $plan['id'],
            match (true) {
                $vigencia === self::CUATRIENIO => '',
                in_array($vigencia, $plan['vigencias'], true) => $vigencia,
                in_array($actual, $plan['vigencias'], true) => $actual,
                default => $plan['vigencias'][0],
            },
            $filtros->text('texto'),
            $filtros->text('linea'),
            $filtros->text('sector'),
            $filtros->text('programa'),
            $filtros->text('responsable'),
            $filtros->choice('recursos', self::recursos()),
            $filtros->choice('estado', EstadoMeta::nombres()),
        );
    }

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function recursos(): array
    {
        return [self::CON_RECURSOS => 'Con proyectos', self::SIN_RECURSOS => 'Sin proyectos'];
    }

    /** Si cumple todos los filtros menos el estado. */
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
