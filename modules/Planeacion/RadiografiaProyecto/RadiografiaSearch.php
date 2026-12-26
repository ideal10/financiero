<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros del listado. No usa las fechas de los demás Buscar: un proyecto
 * se mira por vigencia completa.
 */
final readonly class RadiografiaSearch
{
    public function __construct(
        public string $vigencia,
        public string $text = '',
        public string $status = '',
        public string $program = '',
        public string $source = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  vigencia, texto, estado, programa y fuente
     * @param  string  $actual  la vigencia si no viene una válida
     */
    public static function fromInput(array $input, string $actual): self
    {
        $filters = new SearchInput($input);

        return new self(
            preg_match('/^20\d{2}$/', $filters->text('vigencia')) === 1 ? $filters->text('vigencia') : $actual,
            $filters->text('texto'),
            $filters->choice('estado', EstadoCuadre::nombres()),
            $filters->text('programa'),
            $filters->text('fuente'),
        );
    }

    /** Si cumple todos los filtros menos el estado. */
    public function matches(Radiografia $proyecto): bool
    {
        if ($this->program !== '' && $proyecto->programa !== $this->program) {
            return false;
        }
        if ($this->source !== '' && ! array_any($proyecto->rubros, fn (RubroProyecto $rubro): bool => $rubro->fuente === $this->source)) {
            return false;
        }
        $donde = self::normalizar(implode(' ', [
            $proyecto->bpin, $proyecto->nombre, $proyecto->programa,
            ...array_map(static fn (RubroProyecto $rubro): string => "{$rubro->indicador} {$rubro->nombreIndicador} {$rubro->fuente} {$rubro->nombreFuente}", $proyecto->rubros),
        ]));

        return array_all(preg_split('/\s+/', self::normalizar($this->text), -1, PREG_SPLIT_NO_EMPTY) ?: [], static fn (string $palabra): bool => str_contains($donde, $palabra));
    }

    /** Los filtros en palabras, para el encabezado del Excel. */
    public function label(): string
    {
        return FilterLabel::of([
            'Vigencia' => $this->vigencia,
            'Buscar' => $this->text,
            'Estado' => EstadoCuadre::nombres()[$this->status] ?? '',
            'Programa' => $this->program,
            'Fuente' => $this->source,
        ]);
    }

    private static function normalizar(string $texto): string
    {
        return strtr(mb_strtolower($texto), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    }
}
