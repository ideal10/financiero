<?php

declare(strict_types=1);

namespace Modules\Contabilidad\DestinoCompra;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * The filters of Radicar destino de compra › Buscar over the filed purchase
 * destinations (`ccpetdc`, alias `dc`, with `terceros` as `t`), as every
 * Buscar works: the exact number finds only that filing and ignores the rest;
 * the text (purpose, third party or contract) and the exact RP look in every
 * date; the exact value adds to the others.
 *
 *     $search = DestinoCompraSearch::fromInput($_POST);
 */
final readonly class DestinoCompraSearch
{
    /** The statuses one can search by. */
    public const array STATUS_NAMES = ['S' => 'Activo', 'N' => 'Anulado'];

    /**
     * @param  int|null  $perPage  rows per page; null lists every filing
     */
    public function __construct(
        public ?int $number = null,
        public ?int $budgetCommitment = null,
        public string $text = '',
        public ?string $value = null,
        public string $dateFrom = '',
        public string $dateTo = '',
        public string $status = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
    ) {
    }

    /**
     * Runs of spaces in the text count as one, as in the legacy search.
     *
     * @param  array<array-key, mixed>  $input  numero, rp, texto, valor, estado, fecha_inicial, fecha_final, pagina and por_pagina
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            number: $filters->number('numero'),
            budgetCommitment: $filters->number('rp'),
            text: (string) preg_replace('/\s+/', ' ', $filters->text('texto')),
            value: $filters->amount('valor'),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            status: $filters->choice('estado', self::STATUS_NAMES),
            page: $filters->page(),
            perPage: $filters->perPage(),
        );
    }

    /**
     * The SQL conditions the filings must meet, the status aside, each
     * starting with AND, and their parameters in order.
     *
     * @return array{sql: string, parameters: list<int|string>}
     */
    public function conditions(): array
    {
        if ($this->number !== null) {
            return ['sql' => ' AND dc.id = ?', 'parameters' => [$this->number]];
        }

        $sql = '';
        $parameters = [];
        if ($this->budgetCommitment !== null) {
            $sql .= ' AND dc.consvigencia = ?';
            $parameters[] = $this->budgetCommitment;
        }
        if ($this->text !== '') {
            $sql .= " AND (dc.detalle LIKE ? OR dc.contrato LIKE ? OR dc.tercero LIKE ? OR t.razonsocial LIKE ?
                       OR CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2) LIKE ?)";
            array_push($parameters, ...array_fill(0, 5, '%'.$this->text.'%'));
        }
        if ($this->value !== null) {
            $sql .= ' AND ROUND(dc.valor, 2) = ROUND(?, 2)';
            $parameters[] = $this->value;
        }
        if ($this->isDateRangeApplied() && $this->dateFrom !== '') {
            $sql .= ' AND dc.fecha >= ?';
            $parameters[] = $this->dateFrom;
        }
        if ($this->isDateRangeApplied() && $this->dateTo !== '') {
            $sql .= ' AND dc.fecha <= ?';
            $parameters[] = $this->dateTo;
        }

        return ['sql' => $sql, 'parameters' => $parameters];
    }

    /**
     * The same conditions with the status, which the exact number ignores.
     *
     * @return array{sql: string, parameters: list<int|string>}
     */
    public function conditionsWithStatus(): array
    {
        $conditions = $this->conditions();
        if ($this->number !== null || $this->status === '') {
            return $conditions;
        }

        return ['sql' => $conditions['sql'].' AND dc.estado = ?', 'parameters' => [...$conditions['parameters'], $this->status]];
    }

    public function isDateRangeApplied(): bool
    {
        return $this->number === null && $this->budgetCommitment === null && $this->text === '';
    }

    /**
     * What the filings were searched by, for the Excel heading.
     */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Código' => $this->number]);
        }

        return FilterLabel::of(
            [
                'RP' => $this->budgetCommitment,
                'Buscar' => $this->text,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => self::STATUS_NAMES[$this->status] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }

    /**
     * The label of a filing status, as the legacy Excel wrote it: anything
     * that is not active or annulled is reversed.
     */
    public static function statusLabel(string $status): string
    {
        return self::STATUS_NAMES[$status] ?? 'Reversado';
    }
}
