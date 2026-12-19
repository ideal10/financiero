<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

/**
 * The filters of the contract registration search
 * (ccp-registroContratoBuscar.php): number, CDP, contract, SECOP code,
 * third party, purpose, a date range, whether it is an addition, and the
 * page.
 */
final readonly class BusquedaRegistroContratoFilters
{
    /**
     * @param  string  $number  the start of the registration number
     * @param  int  $cdp  the CDP number, 0 for any
     * @param  string  $contract  the start of the contract number
     * @param  string  $secopCode  part of the SECOP code
     * @param  string  $thirdParty  part of the third party's document or name
     * @param  string  $purpose  part of the purpose
     * @param  string|null  $dateFrom  Y-m-d; the range applies only with both ends
     * @param  string|null  $dateTo  Y-m-d
     * @param  bool|null  $isAddition  null for any
     * @param  int|null  $perPage  null lists every row
     */
    public function __construct(
        public string $number = '',
        public int $cdp = 0,
        public string $contract = '',
        public string $secopCode = '',
        public string $thirdParty = '',
        public string $purpose = '',
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public ?bool $isAddition = null,
        public ?int $perPage = 25,
        public int $page = 1,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  number, cdp, contract, secop_code, third_party, purpose,
     *                                       date_from, date_to, is_addition ('1', '0' or ''),
     *                                       per_page ('' for all), page
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = static fn (string $key): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $text($key)) === 1 ? $text($key) : null;
        $perPage = (int) $text('per_page');

        return new self(
            number: preg_replace('/\D/', '', $text('number')) ?? '',
            cdp: (int) preg_replace('/\D/', '', $text('cdp')),
            contract: $text('contract'),
            secopCode: $text('secop_code'),
            thirdParty: $text('third_party'),
            purpose: $text('purpose'),
            dateFrom: $date('date_from'),
            dateTo: $date('date_to'),
            isAddition: match ($text('is_addition')) {
                '1' => true,
                '0' => false,
                default => null,
            },
            perPage: $perPage > 0 ? $perPage : null,
            page: max(1, (int) $text('page')),
        );
    }
}
