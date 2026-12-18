<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

/**
 * An edit of a CDP request from its screen: the date (the expiry follows
 * it), the purpose and the future years, and, for a pending request, its
 * budget lines (added, removed or with other values).
 */
final readonly class EdicionSolicitudCdp
{
    /**
     * @param  list<LineaSolicitud>|null  $lines  null leaves the lines as they are
     */
    public function __construct(
        public int $id,
        public string $requestDate,
        public string $purpose,
        public VigenciasFuturasSolicitud $futureYears,
        public ?array $lines = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  id, request_date (Y-m-d), purpose, future_years (JSON),
     *                                       lines (JSON list; absent to leave them)
     *
     * @throws InvalidSolicitudCdp
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $date = NuevaSolicitudCdp::parseDate($text('request_date'));
        $purpose = NuevaSolicitudCdp::cleanPurpose($text('purpose'));
        if (preg_match('/^\d+$/', $text('id')) !== 1 || $date === null || $purpose === '') {
            throw new InvalidSolicitudCdp(NuevaSolicitudCdp::MISSING_DATA);
        }

        return new self(
            (int) $text('id'),
            $date,
            $purpose,
            VigenciasFuturasSolicitud::fromInput($input['future_years'] ?? null),
            array_key_exists('lines', $input) ? NuevaSolicitudCdp::lines($input['lines']) : null,
        );
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (LineaSolicitud $line): float => $line->value, $this->lines ?? [])), 2);
    }
}
