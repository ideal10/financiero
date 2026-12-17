<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * The filters of the bank change searches (disbursements and cash
 * receipts): free text over the number and concept (and, for the change
 * history, the payment order or settlement), the third party's name or ID,
 * and the page.
 */
final readonly class CambioBancoSearch
{
    /** The page sizes the screen offers; anything else shows every row. */
    public const array PAGE_SIZES = [10, 20, 30, 50, 100];

    public const int DEFAULT_PAGE_SIZE = 10;

    /**
     * @param  int|null  $perPage  null shows every row
     */
    public function __construct(
        public string $term = '',
        public string $thirdParty = '',
        public int $page = 1,
        public ?int $perPage = self::DEFAULT_PAGE_SIZE,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  buscar, tercero, pagina, por_pagina
     */
    public static function fromInput(array $input): self
    {
        $perPage = $input['por_pagina'] ?? self::DEFAULT_PAGE_SIZE;
        $perPage = in_array((int) $perPage, self::PAGE_SIZES, true) ? (int) $perPage : null;

        return new self(
            trim((string) ($input['buscar'] ?? '')),
            trim((string) ($input['tercero'] ?? '')),
            max(1, (int) ($input['pagina'] ?? 1)),
            $perPage,
        );
    }

    /**
     * The term as a LIKE pattern that matches it anywhere, with its own
     * wildcards taken literally.
     */
    public static function contains(string $term): string
    {
        return '%'.addcslashes($term, '\\%_').'%';
    }
}
