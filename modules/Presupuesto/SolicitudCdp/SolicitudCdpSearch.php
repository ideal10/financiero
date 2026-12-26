<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use App\Search\FilterLabel;
use App\Search\SearchInput;

/**
 * Los filtros de Buscar solicitudes de CDP y su página, siempre en la vigencia
 * del usuario. El número exacto busca solo esa solicitud; el texto, el CDP y los
 * certificados buscan en todas las fechas.
 */
final readonly class SolicitudCdpSearch
{
    /** Cada estado como lo lee el usuario: dice qué paso sigue. */
    public const array STATUS_NAMES = [
        SolicitudCdpRecorder::PENDING => 'Pendiente de CDP',
        SolicitudCdpRecorder::APPROVED => 'Con CDP',
        SolicitudCdpRecorder::ANNULLED => 'Anulada',
    ];

    public const array BUDGET_TYPES = [
        SolicitudCdpCatalog::OPERATING => 'Funcionamiento',
        SolicitudCdpCatalog::INVESTMENT => 'Inversión',
        SolicitudCdpCatalog::MIXED => 'Funcionamiento/Inversión',
        SolicitudCdpCatalog::DEBT => 'Servicio a la deuda',
        SolicitudCdpCatalog::OPERATION_EXPENSES => 'Gastos de operación',
    ];

    public function __construct(
        public string $fiscalYear,
        public string $text = '',
        public string $status = '',
        public string $dateFrom = '',
        public string $dateTo = '',
        public int $page = 1,
        public ?int $perPage = SearchInput::PER_PAGE,
        public ?int $number = null,
        public ?string $value = null,
        public ?int $cdp = null,
        public ?int $certificate = null,
        public string $area = '',
        public string $budgetType = '',
        public ?int $procurementCertificate = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  numero, cdp, certificado, certificado_paa, texto, valor, estado, area, tipo, fecha_inicial, fecha_final, pagina y por_pagina
     */
    public static function fromInput(string $fiscalYear, array $input): self
    {
        $filters = new SearchInput($input);

        return new self(
            fiscalYear: $fiscalYear,
            text: $filters->text('texto'),
            status: $filters->choice('estado', self::STATUS_NAMES),
            dateFrom: $filters->date('fecha_inicial'),
            dateTo: $filters->date('fecha_final'),
            page: $filters->page(),
            perPage: $filters->perPage(),
            number: $filters->number('numero'),
            value: $filters->amount('valor'),
            cdp: $filters->number('cdp'),
            certificate: $filters->number('certificado'),
            area: $filters->text('area'),
            budgetType: $filters->choice('tipo', self::BUDGET_TYPES),
            procurementCertificate: $filters->number('certificado_paa'),
        );
    }

    public function isDateRangeApplied(): bool
    {
        return $this->text === '' && $this->number === null && $this->cdp === null && $this->certificate === null
            && $this->procurementCertificate === null;
    }

    /** Los filtros en palabras, para el encabezado del Excel. */
    public function label(): string
    {
        if ($this->number !== null) {
            return FilterLabel::of(['Vigencia' => $this->fiscalYear, 'Solicitud' => $this->number]);
        }

        return FilterLabel::of(
            [
                'Vigencia' => $this->fiscalYear,
                'Buscar' => $this->text,
                'CDP' => $this->cdp,
                'Certificado del PAA' => $this->procurementCertificate,
                'Certificado de proyecto' => $this->certificate,
                'Valor' => FilterLabel::amount($this->value),
                'Estado' => self::STATUS_NAMES[$this->status] ?? '',
                'Área' => $this->area,
                'Tipo de presupuesto' => self::BUDGET_TYPES[$this->budgetType] ?? '',
            ],
            $this->isDateRangeApplied() ? $this->dateFrom : '',
            $this->isDateRangeApplied() ? $this->dateTo : '',
        );
    }
}
