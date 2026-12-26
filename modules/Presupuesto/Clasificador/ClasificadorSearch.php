<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Clasificador;

use App\Search\SearchInput;

/**
 * Los filtros de Buscar: el número exacto, el texto (en el nombre o en sus
 * rubros), las fechas de creación y el estado.
 */
final readonly class ClasificadorSearch
{
    /** Los estados de la pantalla; en la tabla son '1' y '2'. */
    public const array ESTADOS = ['S' => 'Activos', 'N' => 'Anulados'];

    public function __construct(
        public ?int $number = null,
        public string $text = '',
        public string $from = '',
        public string $to = '',
        public string $status = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $input = new SearchInput($input);

        return new self(
            $input->number('numero'),
            $input->text('texto'),
            $input->date('fecha_inicial'),
            $input->date('fecha_final'),
            $input->choice('estado', self::ESTADOS),
            $input->page(),
            $input->perPage(),
        );
    }
}
