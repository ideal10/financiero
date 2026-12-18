<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * The filters of the CDP request search (plan-buscaSolicitudCdp.php): the
 * fiscal year, part of the purpose, the number, a date range, a state and
 * the page.
 */
final readonly class BusquedaSolicitudCdpFilters
{
    public const array STATUSES = [SolicitudCdpRecorder::PENDING, SolicitudCdpRecorder::APPROVED, SolicitudCdpRecorder::ANNULLED];

    /**
     * @param  string  $number  the request's number, matched whole
     * @param  string|null  $dateFrom  Y-m-d, each end applies on its own
     * @param  int|null  $perPage  null lists every row
     */
    public function __construct(
        public string $fiscalYear,
        public string $text = '',
        public string $number = '',
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public string $status = '',
        public ?int $perPage = 25,
        public int $page = 1,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  text, number, date_from, date_to, status, per_page ('' for all), page
     */
    public static function fromInput(string $fiscalYear, array $input): self
    {
        $date = static fn (mixed $value): ?string => is_string($value) && NuevaSolicitudCdp::parseDate($value) !== null ? $value : null;
        $status = (string) ($input['status'] ?? '');
        $perPage = (int) ($input['per_page'] ?? 0);

        return new self(
            $fiscalYear,
            trim((string) ($input['text'] ?? '')),
            preg_replace('/\D/', '', (string) ($input['number'] ?? '')) ?? '',
            $date($input['date_from'] ?? null),
            $date($input['date_to'] ?? null),
            in_array($status, self::STATUSES, true) ? $status : '',
            $perPage > 0 ? $perPage : null,
            max(1, (int) ($input['page'] ?? 1)),
        );
    }
}
