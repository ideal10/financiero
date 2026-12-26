<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use App\Search\FilterLabel;
use App\Search\SearchInput;
use App\Search\TextMatch;

/**
 * Los filtros del listado. No usa las fechas de los demás Buscar: un proyecto
 * se mira por vigencia completa.
 */
final readonly class RadiografiaSearch
{
    /**
     * @param  list<string>  $programs  códigos; vacío, todos. Con varios, basta con uno
     * @param  list<string>  $sources  igual, los de las fuentes
     */
    public function __construct(
        public string $vigencia,
        public string $text = '',
        public string $status = '',
        public array $programs = [],
        public array $sources = [],
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  vigencia, texto, estado, y programa y fuente, que admiten varios
     * @param  string  $actual  la vigencia si no viene una válida
     */
    public static function fromInput(array $input, string $actual): self
    {
        $filters = new SearchInput($input);

        return new self(
            preg_match('/^20\d{2}$/', $filters->text('vigencia')) === 1 ? $filters->text('vigencia') : $actual,
            $filters->text('texto'),
            $filters->choice('estado', EstadoCuadre::nombres()),
            $filters->texts('programa'),
            $filters->texts('fuente'),
        );
    }

    /** Si cumple todos los filtros menos el estado. */
    public function matches(Radiografia $proyecto): bool
    {
        if ($this->programs !== [] && ! in_array($proyecto->codigoPrograma(), $this->programs, true)) {
            return false;
        }
        if ($this->sources !== [] && ! array_any($proyecto->rubros, fn (RubroProyecto $rubro): bool => in_array($rubro->fuente, $this->sources, true))) {
            return false;
        }

        return TextMatch::allWords($this->text, implode(' ', [
            $proyecto->bpin, $proyecto->nombre, $proyecto->programa,
            ...array_map(static fn (RubroProyecto $rubro): string => "{$rubro->indicador} {$rubro->nombreIndicador} {$rubro->fuente} {$rubro->nombreFuente}", $proyecto->rubros),
        ]));
    }

    /** Los filtros en palabras, para el encabezado del Excel. */
    public function label(): string
    {
        return FilterLabel::of([
            'Vigencia' => $this->vigencia,
            'Buscar' => $this->text,
            'Estado' => EstadoCuadre::nombres()[$this->status] ?? '',
            'Programa' => implode(', ', $this->programs),
            'Fuente' => implode(', ', $this->sources),
        ]);
    }
}
