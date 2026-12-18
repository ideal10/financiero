<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * What the CDP screen saves of a movement: its date, requester and purpose,
 * and the CDP's future years (the agreement and its lines), which replace
 * the ones saved before.
 */
final readonly class EdicionCdp
{
    public const string MISSING_DATA = 'Faltan datos para completar el registro.';

    public const string MISSING_FUTURE_YEAR = 'Por favor complete todos los campos de cada detalle de vigencia futura.';

    /**
     * @param  string  $date  Y-m-d
     * @param  list<VigenciaFutura>  $futureYears
     */
    public function __construct(
        public string $fiscalYear,
        public int $number,
        public string $movementType,
        public string $date,
        public string $requestedBy,
        public string $purpose,
        public string $agreementNumber,
        public string $agreementPurpose,
        public array $futureYears,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  fiscal_year, cdp, movement_type, date (d/m/Y), requested_by,
     *                                       purpose, agreement_number, agreement_purpose and future_years
     *                                       (a list, or its JSON, of {year, sector, source, project, value})
     *
     * @throws InvalidCdpBasico
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        $fiscalYear = trim($text('fiscal_year'));
        $number = trim($text('cdp'));
        $movementType = trim($text('movement_type'));
        $date = CdpBasico::parseDate(trim($text('date')));
        $requestedBy = $text('requested_by');
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1 || preg_match('/^\d+$/', $number) !== 1
            || ! in_array($movementType, ['201', ReversionCdp::TOTAL, ReversionCdp::PARTIAL], true)
            || $date === null || trim($requestedBy) === '') {
            throw new InvalidCdpBasico(self::MISSING_DATA);
        }

        $lines = $input['future_years'] ?? [];
        $lines = is_string($lines) ? json_decode($lines, true) : $lines;
        if (! is_array($lines) || ! array_is_list($lines)) {
            throw new InvalidCdpBasico(self::MISSING_FUTURE_YEAR);
        }

        return new self(
            $fiscalYear,
            (int) $number,
            $movementType,
            $date,
            $requestedBy,
            $text('purpose'),
            $text('agreement_number'),
            $text('agreement_purpose'),
            array_map(self::futureYear(...), $lines),
        );
    }

    /**
     * A future year as typed; its value may carry thousands commas, which
     * the legacy page dropped before saving.
     *
     * @throws InvalidCdpBasico
     */
    private static function futureYear(mixed $line): VigenciaFutura
    {
        $field = static fn (string $key): string => is_array($line) && is_scalar($line[$key] ?? null) ? trim((string) $line[$key]) : '';

        $value = str_replace(',', '', $field('value'));
        foreach (['year', 'sector', 'source', 'project'] as $key) {
            if ($field($key) === '') {
                throw new InvalidCdpBasico(self::MISSING_FUTURE_YEAR);
            }
        }
        if (! is_numeric($value)) {
            throw new InvalidCdpBasico(self::MISSING_FUTURE_YEAR);
        }

        return new VigenciaFutura($field('year'), $field('sector'), $field('source'), $field('project'), (float) $value);
    }
}
