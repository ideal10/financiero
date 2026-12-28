<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar un documento para cambiarle el banco.
 */
final readonly class DocumentoBancoSearch
{
    /**
     * @param  int|null  $related  el número de la obligación, nómina, liquidación o acuerdo
     * @param  string  $account  la cuenta contable del banco en que está
     * @param  int|null  $perPage  null trae todas las filas
     */
    public function __construct(
        public string $text = '',
        public ?int $number = null,
        public ?int $related = null,
        public ?string $value = null,
        public string $account = '',
        public string $status = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, relacionado, texto, valor, cuenta, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            number: $filters->number('numero'),
            related: $filters->number('relacionado'),
            value: $filters->amount('valor'),
            account: $filters->text('cuenta'),
            status: $filters->choice('estado', DocumentoBanco::STATUSES),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->number === null && $this->related === null && $this->text === '';
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(FichaDocumento $ficha): string
    {
        if ($this->number !== null) {
            return FilterLabel::of([$ficha->name => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                $ficha->related[0] ?? 'Documento' => $this->related,
                'Valor' => FilterLabel::amount($this->value),
                'Cuenta contable' => $this->account,
                'Estado' => DocumentoBanco::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}
