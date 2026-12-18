<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * A CDP (movement 201) made from a CDP request, as the screen posts it: the
 * request's id, the date (day/month/year, its year is the fiscal year),
 * who requests it and its purpose. The lines are not posted: they are the
 * request's, read when saving.
 */
final readonly class CdpDesdeSolicitud
{
    public const string MISSING_DATA = 'Falta información para guardar el cdp. Verifique que todos los campos esten diligenciados.';

    /**
     * @param  string  $date  Y-m-d
     */
    public function __construct(
        public int $requestId,
        public string $date,
        public string $requestedBy,
        public string $purpose,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  request_id, date (d/m/Y), requested_by, purpose
     *
     * @throws InvalidCdpDesdeSolicitud
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        $requestId = trim($text('request_id'));
        $date = CdpBasico::parseDate(trim($text('date')));
        $purpose = $text('purpose');
        if (preg_match('/^[1-9]\d*$/', $requestId) !== 1 || $date === null || trim($purpose) === '') {
            throw new InvalidCdpDesdeSolicitud(self::MISSING_DATA);
        }

        return new self((int) $requestId, $date, $text('requested_by'), $purpose);
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }
}
