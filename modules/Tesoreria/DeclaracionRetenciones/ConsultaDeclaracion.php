<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

use App\Search\SearchInput;
use Modules\Tesoreria\Informe\EncabezadoInforme;

/**
 * Los filtros de la pantalla: las fechas, el destino, la clase y, si no son
 * todos, cuáles conceptos.
 */
final readonly class ConsultaDeclaracion
{
    /**
     * @param  string  $from  Y-m-d
     * @param  string  $until  Y-m-d
     * @param  string  $destination  una llave de ConceptoDeclarado::DESTINATIONS; '' todos
     * @param  string  $kind  una llave de ConceptoDeclarado::KINDS; '' todas
     * @param  list<string>  $keys  ConceptoDeclarado::key(); vacío, todos los de los otros filtros
     */
    public function __construct(
        public string $from,
        public string $until,
        public string $destination = '',
        public string $kind = '',
        public array $keys = [],
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  fecha_inicial, fecha_final, destino, clase y conceptos[]
     *
     * @throws InvalidDeclaracion
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);
        $from = self::day($filters->date('fecha_inicial'), 'inicial');
        $until = self::day($filters->date('fecha_final'), 'final');
        if ($from > $until) {
            throw new InvalidDeclaracion('La fecha inicial no puede ser mayor que la final.');
        }

        return new self(
            $from,
            $until,
            $filters->choice('destino', ConceptoDeclarado::DESTINATIONS),
            $filters->choice('clase', ConceptoDeclarado::KINDS),
            $filters->texts('conceptos'),
        );
    }

    /**
     * Los conceptos que cumplen los filtros.
     *
     * @param  list<ConceptoDeclarado>  $concepts
     * @return list<ConceptoDeclarado>
     *
     * @throws InvalidDeclaracion si no queda ninguno
     */
    public function select(array $concepts): array
    {
        $selected = array_values(array_filter($concepts, fn (ConceptoDeclarado $concept): bool => $concept->isFor($this->destination)
            && ($this->kind === '' || $concept->kind === $this->kind)
            && ($this->keys === [] || in_array($concept->key(), $this->keys, true))));

        return $selected !== [] ? $selected : throw new InvalidDeclaracion('No hay retenciones, ingresos ni descuentos con ese destino y esa clase.');
    }

    /**
     * @param  string  $words  el total en letras
     */
    public function heading(TipoInforme $type, string $words): EncabezadoInforme
    {
        return new EncabezadoInforme($type->title(), $this->from, $this->until, $this->filtersLabel(), $words);
    }

    /** Los demás filtros, para el PDF y el Excel. */
    public function filtersLabel(): string
    {
        return implode(' · ', [
            'Destino: '.($this->destination === '' ? 'Todos' : ConceptoDeclarado::DESTINATIONS[$this->destination]),
            $this->kind === '' ? 'Retenciones, ingresos y descuentos' : ConceptoDeclarado::KINDS[$this->kind],
            ...($this->keys === [] ? [] : ['Solo '.implode(', ', $this->keys)]),
        ]);
    }

    private static function day(string $date, string $name): string
    {
        [$year, $month, $day] = array_map(intval(...), explode('-', $date === '' ? '0-0-0' : $date));

        return checkdate($month, $day, $year) ? $date : throw new InvalidDeclaracion("La fecha {$name} no es válida.");
    }
}
