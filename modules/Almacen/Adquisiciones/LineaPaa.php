<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

/**
 * One line of the procurement plan as the bulk load reviews it: read from
 * the sheet (CarguePaaReader) or sent back by the screen with the user's
 * corrections (fromInput()). A month, procurement method, funding source or
 * amount that was not recognized is empty here, and its `…Text` keeps what
 * the sheet said, so the user can pick the equivalent.
 */
final readonly class LineaPaa
{
    /** The values `requierevigfut` stores, as the plan's form offers them. */
    public const array FUTURE_YEARS = ['No', 'Si'];

    public const string FUTURE_NOT_APPLICABLE = 'NA';

    /** The values `estadovigfut` stores, as the plan's form offers them. */
    public const array FUTURE_STATUSES = [self::FUTURE_NOT_APPLICABLE, 'No solicitadas', 'Solicitadas', 'Aprobadas'];

    /**
     * @param  int  $row  its row in the sheet, which identifies it
     * @param  list<string>  $codes  UNSPSC codes, repeated ones included
     * @param  int  $month  1 to 12, 0 when unknown
     * @param  bool  $isExcluded  left out of the load by the user
     * @param  bool  $acceptsExisting  the user wants it although the plan already has it
     */
    public function __construct(
        public int $row,
        public array $codes,
        public string $description,
        public int $month,
        public string $monthText,
        public int $months,
        public int $days,
        public string $durationText,
        public string $method,
        public string $methodText,
        public string $source,
        public string $sourceText,
        public ?float $total,
        public ?float $currentYear,
        public string $futureYears,
        public string $futureStatus,
        public string $responsible,
        public bool $isExcluded = false,
        public bool $acceptsExisting = false,
    ) {
    }

    /**
     * The line as the screen posts it (the keys of toArray()).
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $amount = static fn (string $key): ?float => is_numeric($text($key)) ? round((float) $text($key), 2) : null;
        $count = static fn (string $key): int => preg_match('/^\d{1,4}$/', $text($key)) === 1 ? (int) $text($key) : 0;

        return new self(
            row: (int) $text('row'),
            codes: TextoPaa::codes($text('codes')),
            description: self::upper($text('description')),
            month: $count('month'),
            monthText: $text('month_text'),
            months: $count('months'),
            days: $count('days'),
            durationText: $text('duration_text'),
            method: $text('method'),
            methodText: $text('method_text'),
            source: $text('source'),
            sourceText: $text('source_text'),
            total: $amount('total'),
            currentYear: $amount('current_year'),
            futureYears: $text('future_years'),
            futureStatus: $text('future_status'),
            responsible: self::upper($text('responsible')),
            isExcluded: filter_var($input['excluded'] ?? false, FILTER_VALIDATE_BOOL),
            acceptsExisting: filter_var($input['accepts_existing'] ?? false, FILTER_VALIDATE_BOOL),
        );
    }

    /**
     * What tells that two lines are the same acquisition: its description
     * and its total value.
     */
    public static function identity(string $description, ?float $total): string
    {
        return TextoPaa::key($description).'|'.number_format((float) $total, 2, '.', '');
    }

    /**
     * Descriptions and responsibles are stored in capitals, as the plan's
     * other screens do.
     */
    public static function upper(string $text): string
    {
        return mb_strtoupper(TextoPaa::line($text));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'row' => $this->row,
            'codes' => implode(' ', $this->codes),
            'description' => $this->description,
            'month' => $this->month === 0 ? '' : (string) $this->month,
            'month_text' => $this->monthText,
            'months' => $this->months,
            'days' => $this->days,
            'duration_text' => $this->durationText,
            'method' => $this->method,
            'method_text' => $this->methodText,
            'source' => $this->source,
            'source_text' => $this->sourceText,
            'total' => $this->total ?? '',
            'current_year' => $this->currentYear ?? '',
            'future_years' => $this->futureYears,
            'future_status' => $this->futureStatus,
            'responsible' => $this->responsible,
            'excluded' => $this->isExcluded,
            'accepts_existing' => $this->acceptsExisting,
        ];
    }
}
