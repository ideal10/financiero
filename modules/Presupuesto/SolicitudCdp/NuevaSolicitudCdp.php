<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use DateTimeImmutable;

/**
 * A new CDP request as the screen posts it: the header, the budget lines
 * and the future years.
 *
 * The checks that need no database are made here, with the legacy
 * screen's messages (it made them in the browser): the required fields,
 * the contract or administrative act, at least one line, and the request
 * value equal to the lines' total. A contract also needs the certificate of
 * the procurement plan (its rules, in RequisitosContrato); an
 * administrative act does not take it.
 */
final readonly class NuevaSolicitudCdp
{
    public const int CONTRACT = 1;

    public const int ADMINISTRATIVE_ACT = 2;

    /** Days from the request date to its expiry, as the screen added them. */
    public const int DAYS_TO_EXPIRE = 120;

    public const string MISSING_DATA = 'Todos los campos con (*) son obligatorios';

    /**
     * @param  int  $procurementCertificateId  `inve_certificado_paa.id`, 0 for an administrative act
     * @param  list<LineaSolicitud>  $lines
     * @param  float  $acceptedShortfall  what the user accepted that the certificate lacks to cover the request, 0 if nothing
     * @param  bool  $acceptedUncertified  whether the user accepted to go on with investment lines without a project certificate
     */
    public function __construct(
        public string $requestDate,
        public int $areaCode,
        public int $procurementCertificateId,
        public string $budgetType,
        public string $expenseType,
        public string $sector,
        public int $documentType,
        public int $contractType,
        public string $actNumber,
        public ?string $actDate,
        public string $purpose,
        public array $lines,
        public VigenciasFuturasSolicitud $futureYears,
        public float $acceptedShortfall = 0.0,
        public bool $acceptedUncertified = false,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  request_date (Y-m-d), area, procurement_certificate, budget_type,
     *                                       expense_type, sector, document_type, contract_type,
     *                                       act_number, act_date, purpose, requested_value, accepted_shortfall,
     *                                       accepted_uncertified (1 if accepted),
     *                                       lines (JSON list, see LineaSolicitud::fromInput()),
     *                                       future_years (JSON, see VigenciasFuturasSolicitud::fromInput())
     *
     * @throws InvalidSolicitudCdp
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $budgetType = $text('budget_type');
        $documentType = (int) $text('document_type');
        $date = self::parseDate($text('request_date'));
        $purpose = self::cleanPurpose($text('purpose'));
        if ($date === null || ! in_array($budgetType, ['1', '2', '3', '4', '5'], true)
            || ! in_array($documentType, [self::CONTRACT, self::ADMINISTRATIVE_ACT], true) || $purpose === '') {
            throw new InvalidSolicitudCdp(self::MISSING_DATA);
        }
        if (SolicitudCdpCatalog::hasExpenseType($budgetType) && $text('expense_type') === '') {
            throw new InvalidSolicitudCdp(self::MISSING_DATA);
        }
        if ($budgetType === SolicitudCdpCatalog::INVESTMENT && $text('sector') === '') {
            throw new InvalidSolicitudCdp(self::MISSING_DATA);
        }
        $actDate = self::parseDate($text('act_date'));
        if ($documentType === self::CONTRACT && (int) $text('contract_type') === 0) {
            throw new InvalidSolicitudCdp(self::MISSING_DATA);
        }
        if ($documentType === self::ADMINISTRATIVE_ACT && ($text('act_number') === '' || $actDate === null)) {
            throw new InvalidSolicitudCdp(self::MISSING_DATA);
        }
        if ($documentType === self::CONTRACT && (int) $text('procurement_certificate') <= 0) {
            throw new InvalidSolicitudCdp('Un contrato necesita el certificado del plan anual de adquisiciones. Solo un acto administrativo no lo exige.');
        }
        if ((int) $text('area') <= 0) {
            throw new InvalidSolicitudCdp('El área solicitante es obligatoria');
        }

        $lines = self::lines($input['lines'] ?? []);
        $request = new self(
            requestDate: $date,
            areaCode: (int) $text('area'),
            procurementCertificateId: $documentType === self::CONTRACT ? (int) $text('procurement_certificate') : 0,
            budgetType: $budgetType,
            expenseType: SolicitudCdpCatalog::hasExpenseType($budgetType) ? $text('expense_type') : '',
            sector: $text('sector'),
            documentType: $documentType,
            contractType: $documentType === self::CONTRACT ? (int) $text('contract_type') : 0,
            actNumber: $documentType === self::ADMINISTRATIVE_ACT ? $text('act_number') : '',
            actDate: $documentType === self::ADMINISTRATIVE_ACT ? $actDate : null,
            purpose: $purpose,
            lines: $lines,
            futureYears: VigenciasFuturasSolicitud::fromInput($input['future_years'] ?? null),
            acceptedShortfall: $documentType === self::CONTRACT ? round((float) $text('accepted_shortfall'), 2) : 0.0,
            acceptedUncertified: $documentType === self::CONTRACT && $text('accepted_uncertified') === '1',
        );

        $requested = round((float) str_replace(',', '', $text('requested_value')), 2);
        if ($requested == 0.0 || abs($requested - $request->total()) > 0.001) {
            throw new InvalidSolicitudCdp('El valor total de la solicitud debe ser igual al valor de los detalles');
        }

        return $request;
    }

    /**
     * @return list<LineaSolicitud>
     *
     * @throws InvalidSolicitudCdp
     */
    private static function lines(mixed $input): array
    {
        $input = is_string($input) ? json_decode($input, true) : $input;
        if (! is_array($input) || $input === []) {
            throw new InvalidSolicitudCdp('Debes agregar minimo un detalle para guardar');
        }

        return array_values(array_map(static fn (mixed $line): LineaSolicitud => LineaSolicitud::fromInput(is_array($line) ? $line : []), $input));
    }

    public function expiryDate(): string
    {
        return self::expiryFor($this->requestDate);
    }

    /**
     * The request date plus 120 days, but never past December 31 of the
     * request's year: the budget is annual, so a request cannot outlive its
     * fiscal year.
     */
    public static function expiryFor(string $requestDate): string
    {
        $date = new DateTimeImmutable($requestDate);
        $expiry = $date->modify('+'.self::DAYS_TO_EXPIRE.' days');
        $yearEnd = $date->modify('last day of december this year');

        return min($expiry, $yearEnd)->format('Y-m-d');
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (LineaSolicitud $line): float => $line->value, $this->lines)), 2);
    }

    /**
     * The investment lines of the current year that do not come from a project
     * certificate, which a contract should have. An administrative act has no
     * such duty.
     *
     * @return list<LineaSolicitud>
     */
    public function uncertifiedLines(): array
    {
        if ($this->documentType !== self::CONTRACT) {
            return [];
        }

        return array_values(array_filter($this->lines, static fn (LineaSolicitud $line): bool => $line->certificate === 0
            && $line->isInvestment() && $line->expenseValidity === CertificadosProyectoQuery::VIGENCIA_GASTO));
    }

    public static function parseDate(string $date): ?string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : null;
    }

    /**
     * The purpose with its runs of white space made one and trimmed, as
     * strClean() left it (it also dropped accents and SQL words, which a
     * prepared statement does not need).
     */
    public static function cleanPurpose(string $purpose): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $purpose));
    }
}
