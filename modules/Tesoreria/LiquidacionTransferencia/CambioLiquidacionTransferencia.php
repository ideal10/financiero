<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

/**
 * What Ver posts to change an active transfer settlement: its date,
 * contributor, whether it is accounted, payment medium and income lines. Its
 * concept stays (the field is disabled in Ver); only the "does not require
 * accounting" prefix follows `accounted`.
 */
final readonly class CambioLiquidacionTransferencia
{
    /**
     * @param  list<LiquidacionTransferenciaLineInput>  $lines
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $thirdParty,
        public bool $accounted,
        public bool $withFunds,
        public array $lines,
    ) {
    }

    /**
     * Reads consecutivo, fecha (Y-m-d), tercero, causacion (1 or 2),
     * mediopago (CSF or SSF) and detalle.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidLiquidacionTransferencia when something is missing or wrong
     */
    public static function fromInput(array $input): self
    {
        $number = LiquidacionTransferenciaInput::text($input, 'consecutivo');
        if (preg_match('/^\d+$/', $number) !== 1 || (int) $number < 1) {
            throw new InvalidLiquidacionTransferencia('La liquidación es obligatoria.');
        }
        $date = LiquidacionTransferenciaInput::date(LiquidacionTransferenciaInput::text($input, 'fecha'));
        $thirdParty = LiquidacionTransferenciaInput::text($input, 'tercero');
        if ($thirdParty === '') {
            throw new InvalidLiquidacionTransferencia(LiquidacionTransferenciaInput::MISSING_THIRD_PARTY);
        }

        return new self(
            (int) $number,
            $date,
            $thirdParty,
            LiquidacionTransferenciaInput::accounted(LiquidacionTransferenciaInput::text($input, 'causacion')),
            LiquidacionTransferenciaInput::withFunds(LiquidacionTransferenciaInput::text($input, 'mediopago')),
            LiquidacionTransferenciaInput::lines($input),
        );
    }
}
