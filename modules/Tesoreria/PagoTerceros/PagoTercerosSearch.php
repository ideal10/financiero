<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, texto (tercero, concepto,
 * cheque o transferencia), valor exacto, documento que se pagó, cuenta de la que
 * salió, retención o ingreso pagado, estado y fechas.
 *
 * El número busca solo ese pago; el texto y el documento, en todas las fechas.
 */
final readonly class PagoTercerosSearch
{
    /**
     * @param  int|null  $perPage  null trae todas las filas
     * @param  string  $account  la cuenta contable de la que salió el dinero
     * @param  string  $paid  lo que se pagó: "R-13" (id de la retención) o "I-80" (código del ingreso)
     * @param  int|null  $document  la orden, el egreso o la liquidación que se pagó
     */
    public function __construct(
        public string $text = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public string $status = '',
        public ?int $number = null,
        public ?string $value = null,
        public string $account = '',
        public string $paid = '',
        public ?int $document = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, documento, cuenta, pagado, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            status: $filters->choice('estado', PagoTercerosDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            account: $filters->text('cuenta'),
            paid: $filters->text('pagado'),
            document: $filters->number('documento'),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->document === null;
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     *
     * @param  string  $paidName  el nombre de lo que se pagó
     */
    public function label(string $paidName = ''): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Pago' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Documento pagado' => $this->document,
                'Cuenta de la que salió' => $this->account,
                'Retención o ingreso pagado' => $paidName ?: $this->paid,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => PagoTercerosDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}
