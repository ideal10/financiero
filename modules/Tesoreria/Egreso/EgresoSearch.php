<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar y su página: número exacto, texto (concepto o
 * beneficiario), valor exacto, obligación, cheque o transferencia, cuenta
 * bancaria, forma de pago, estado y fechas.
 *
 * El número busca solo ese egreso; el texto, la obligación y el número del
 * cheque o la transferencia, en todas las fechas.
 */
final readonly class EgresoSearch
{
    /**
     * @param  int|null  $perPage  null trae todas las filas
     * @param  int|null  $order  la obligación que paga
     * @param  string  $document  número exacto del cheque o de la transferencia
     * @param  string  $account  cuenta contable del banco
     * @param  string  $payment  una de FormaPago::LABELS, o ''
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
        public ?int $order = null,
        public string $document = '',
        public string $account = '',
        public string $payment = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, texto, valor, orden, documento, cuenta, forma, estado, fecha_inicial, fecha_final, pagina y por_pagina (vacío para todas)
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
            status: $filters->choice('estado', EgresoDetail::STATUSES),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            order: $filters->number('orden'),
            document: $filters->text('documento'),
            account: $filters->text('cuenta'),
            payment: $filters->choice('forma', FormaPago::LABELS),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->order === null && $this->document === '';
    }

    /**
     * Los filtros en palabras, para el encabezado del Excel.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Egreso' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'Obligación' => $this->order,
                'Cheque o transferencia' => $this->document,
                'Cuenta' => $this->account,
                'Forma de pago' => FormaPago::LABELS[$this->payment] ?? '',
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => EgresoDetail::STATUSES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}
