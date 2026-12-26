<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Search\SearchInput;
use App\Search\TextMatch;
use Modules\Planeacion\MetasPlan\EstadoEjecucion;

/** Lo que reduce los recursos del seguimiento por fuentes: los filtros del plan y los de la fuente. */
final readonly class FuentesSearch
{
    /**
     * @param  SeguimientoSearch  $plan  su estado y sus recursos son de la meta y aquí no se usan
     * @param  list<string>  $fuentes  códigos; vacío, todas
     */
    public function __construct(
        public SeguimientoSearch $plan,
        public array $fuentes = [],
        public string $tipo = '',
        public string $estado = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input, SeguimientoSearch $plan): self
    {
        $filtros = new SearchInput($input);

        return new self($plan, $filtros->texts('fuente'), $filtros->choice('tipo', TipoFuente::nombres()), $filtros->choice('estado', EstadoEjecucion::nombres()));
    }

    /** Si cumple todos los filtros menos el estado. */
    public function incluye(RecursoSeguido $recurso): bool
    {
        [$meta, $proyecto, $fuente] = [$recurso->meta, $recurso->proyecto, $recurso->fuente];

        return $this->plan->incluyeMeta($meta)
            && ($this->plan->responsable === '' || $proyecto->responsable === $this->plan->responsable)
            && ($this->fuentes === [] || in_array($fuente->codigo, $this->fuentes, true))
            && ($this->tipo === '' || TipoFuente::de($fuente->codigo)->value === $this->tipo)
            && TextMatch::allWords($this->plan->texto, "{$meta->texto()} {$proyecto->bpin} {$proyecto->nombre} {$fuente->codigo} {$fuente->nombre}");
    }
}
