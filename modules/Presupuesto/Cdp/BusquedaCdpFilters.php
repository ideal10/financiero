<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * The filters of the CDP search (ccp-cdp-buscar.php): free text, a number
 * fragment, a date range, a state and the page.
 */
final readonly class BusquedaCdpFilters
{
    /** The states the screen filters by. */
    public const array STATUSES = ['S', 'C', 'R', 'N'];

    /**
     * @param  string  $text  matches the number or requester exactly, or part of the purpose
     * @param  string  $number  part of the number; the legacy screen stripped dots from it
     * @param  string|null  $dateFrom  Y-m-d; the range applies only with both ends
     * @param  string|null  $dateTo  Y-m-d
     * @param  string  $status  one of STATUSES, or '' for any
     * @param  int|null  $perPage  null lists every row
     */
    public function __construct(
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
    public static function fromInput(array $input): self
    {
        $date = static fn (mixed $value): ?string => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
        $status = (string) ($input['status'] ?? '');
        $perPage = (int) ($input['per_page'] ?? 0);

        return new self(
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
