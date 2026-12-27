<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar registros de contratos y su página, en todas las
 * vigencias. El consecutivo exacto busca solo ese registro (uno por
 * vigencia, porque empieza en 1 cada año); el texto, el CDP y el RP buscan en
 * todas las fechas.
 */
final readonly class RegistroContratoSearch
{
    /** Cada estado como lo lee el usuario: dice qué paso sigue. */
    public const array STATUS_NAMES = [
        RegistroContratoRecorder::PENDING => 'Pendiente de RP',
        RegistroContratoRecorder::APPROVED => 'Con RP',
        RegistroContratoRecorder::ANNULLED => 'Anulado',
    ];

    public const string ONLY_ADDITIONS = 'S';

    public const string WITHOUT_ADDITIONS = 'N';

    public const array ADDITIONS = [
        self::WITHOUT_ADDITIONS => 'Sin las adiciones',
        self::ONLY_ADDITIONS => 'Solo adiciones',
    ];

    /**
     * @param  string  $text  parte del objeto, del número de contrato, del código SECOP o del documento o el nombre del contratista
     * @param  string  $additions  una clave de ADDITIONS, o '' para todos
     * @param  int|null  $perPage  null los trae todos
     */
    public function __construct(
        public string $text = '',
        public string $status = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public ?int $number = null,
        public ?string $value = null,
        public ?int $cdp = null,
        public ?int $rp = null,
        public string $additions = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, cdp, rp, texto, valor, estado, adicion, fecha_inicial, fecha_final, pagina y por_pagina
     */
    public static function fromInput(array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            text: $filters->text('texto'),
            status: $filters->choice('estado', self::STATUS_NAMES),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            cdp: $filters->number('cdp'),
            rp: $filters->number('rp'),
            additions: $filters->choice('adicion', self::ADDITIONS),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->cdp === null && $this->rp === null;
    }

    /** Los filtros en palabras, para el encabezado del Excel. */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Registro' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Buscar' => $this->text,
                'CDP' => $this->cdp,
                'RP' => $this->rp,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => self::STATUS_NAMES[$this->status] ?? '',
                'Adiciones' => self::ADDITIONS[$this->additions] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}
