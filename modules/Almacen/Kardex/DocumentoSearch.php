<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Search\SearchInput;

/**
 * Los filtros de Buscar. El número exacto ignora los demás menos el tipo, porque
 * cada tipo tiene su numeración; el texto busca en cualquier fecha.
 */
final readonly class DocumentoSearch
{
    /**
     * @param  string  $texto  tercero, soporte, observación, motivo o artículo
     * @param  string|null  $valor  el total exacto
     * @param  int|null  $perPage  null trae todas las filas
     */
    public function __construct(
        public ?int $numero = null,
        public string $texto = '',
        public ?string $valor = null,
        public string $desde = '',
        public string $hasta = '',
        public ?int $tipo = null,
        public ?int $bodega = null,
        public ?EstadoDocumento $estado = null,
        public ?int $perPage = null,
        public int $page = 1,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $read = new SearchInput($input);

        return new self(
            $read->number('numero'),
            $read->text('texto'),
            $read->amount('valor'),
            $read->date('fecha_inicial'),
            $read->date('fecha_final'),
            $read->number('tipo') ?: null,
            $read->number('bodega') ?: null,
            EstadoDocumento::tryFrom($read->text('estado')),
            $read->perPage(),
            $read->page(),
        );
    }
}
