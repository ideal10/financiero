<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

/**
 * The filters of the RP search (ccp-rrp-buscar.php): free text, a number
 * fragment, a third party, a date range, a state and the page.
 */
final readonly class BusquedaRpFilters
{
    /** The states the screen filters by. */
    public const array STATUSES = ['S', 'R', 'N'];

    /**
     * @param  string  $text  part of the CDP number or of the purpose
     * @param  string  $number  part of the RP number; the legacy screen stripped dots from it
     * @param  string  $thirdParty  part of the third party's document or name
     * @param  string|null  $dateFrom  Y-m-d; the range applies only with both ends
     * @param  string|null  $dateTo  Y-m-d
     * @param  string  $status  one of STATUSES, or '' for any
     * @param  int|null  $perPage  null lists every row
     */
    public function __construct(
        public string $text = '',
        public string $number = '',
        public string $thirdParty = '',
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public string $status = '',
        public ?int $perPage = 25,
        public int $page = 1,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  text, number, third_party, date_from, date_to, status, per_page ('' for all), page
     */
    public static function fromInput(array $input): self
    {
        $date = static fn (mixed $value): ?string => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
        $status = (string) ($input['status'] ?? '');
        $perPage = (int) ($input['per_page'] ?? 0);

        return new self(
            trim((string) ($input['text'] ?? '')),
            preg_replace('/\D/', '', (string) ($input['number'] ?? '')) ?? '',
            trim((string) ($input['third_party'] ?? '')),
            $date($input['date_from'] ?? null),
            $date($input['date_to'] ?? null),
            in_array($status, self::STATUSES, true) ? $status : '',
            $perPage > 0 ? $perPage : null,
            max(1, (int) ($input['page'] ?? 1)),
        );
    }
}
