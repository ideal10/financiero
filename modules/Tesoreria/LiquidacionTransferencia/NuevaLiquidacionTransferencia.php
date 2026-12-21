<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LiquidacionTransferencia;

/**
 * What Crear posts to save a transfer settlement: the date, the contributor,
 * whether it is accounted, the payment medium, the concept (cleaned,
 * uppercased, without the "does not require accounting" prefix) and the
 * income lines. The total is the sum of the lines, computed on the server.
 *
 * The contributor is not looked up: any document is saved, as before.
 */
final readonly class NuevaLiquidacionTransferencia
{
    /**
     * @param  list<LiquidacionTransferenciaLineInput>  $lines
     */
    public function __construct(
        public string $date,
        public string $thirdParty,
        public bool $accounted,
        public bool $withFunds,
        public string $concept,
        public array $lines,
    ) {
    }

    /**
     * Reads fecha (Y-m-d), tercero, causacion (1 or 2), mediopago (CSF or
     * SSF), concepto and detalle.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidLiquidacionTransferencia when something is missing or wrong
     */
    public static function fromInput(array $input): self
    {
        $date = LiquidacionTransferenciaInput::date(LiquidacionTransferenciaInput::text($input, 'fecha'));
        $thirdParty = LiquidacionTransferenciaInput::text($input, 'tercero');
        if ($thirdParty === '') {
            throw new InvalidLiquidacionTransferencia(LiquidacionTransferenciaInput::MISSING_THIRD_PARTY);
        }

        return new self(
            $date,
            $thirdParty,
            LiquidacionTransferenciaInput::accounted(LiquidacionTransferenciaInput::text($input, 'causacion')),
            LiquidacionTransferenciaInput::withFunds(LiquidacionTransferenciaInput::text($input, 'mediopago')),
            LiquidacionTransferenciaInput::concept(LiquidacionTransferenciaInput::text($input, 'concepto')),
            LiquidacionTransferenciaInput::lines($input),
        );
    }
}
