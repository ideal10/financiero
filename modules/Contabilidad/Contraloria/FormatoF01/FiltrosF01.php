<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Contraloria\FormatoF01;

use Modules\Contabilidad\Contraloria\Fecha;
use Modules\Contabilidad\Contraloria\InvalidContraloria;

/**
 * The dates of the F01 and whether the CHIP sign rules apply to its TXT. The
 * period its classification is saved under comes, as the legacy page built
 * it, from the month of the first date written twice ("1" + mm + mm), whatever
 * the last date is.
 */
final readonly class FiltrosF01
{
    public function __construct(
        public string $dateFrom,
        public string $dateTo,
        public bool $chipSigns = true,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  fecha, fecha2 (Y-m-d) and reglas ("1" or "0")
     *
     * @throws InvalidContraloria
     */
    public static function fromInput(array $input): self
    {
        return new self(
            Fecha::read($input, 'fecha', 'fecha inicial'),
            Fecha::read($input, 'fecha2', 'fecha final'),
            ($input['reglas'] ?? '1') === '1',
        );
    }

    public function year(): string
    {
        return substr($this->dateFrom, 0, 4);
    }

    public function period(): string
    {
        $month = substr($this->dateFrom, 5, 2);

        return "1{$month}{$month}";
    }
}
