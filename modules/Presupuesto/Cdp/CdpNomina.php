<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * Un CDP de nómina como lo envía la pantalla: la solicitud, la fecha, quién
 * solicita, el objeto y la fuente escogida para cada línea. Los valores y
 * los rubros no se envían: salen de la nómina al guardar.
 */
final readonly class CdpNomina
{
    /** Lo que cabe en `ccpetcdp.solicita` y `ccpetcdp.objeto`. */
    public const int REQUESTED_BY_LENGTH = 200;

    public const int PURPOSE_LENGTH = 800;

    /**
     * @param  string  $date  Y-m-d
     * @param  array<string, string>  $sources  fuente por LineaNominaCdp::$key
     */
    public function __construct(
        public int $requestId,
        public string $date,
        public string $requestedBy,
        public string $purpose,
        public array $sources,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  request_id, date (d/m/Y), requested_by, purpose, sources (JSON {línea: fuente})
     *
     * @throws InvalidCdpNomina
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $requestId = $text('request_id');
        if (preg_match('/^[1-9]\d{0,9}$/', $requestId) !== 1) {
            throw new InvalidCdpNomina('Falta escoger la solicitud de nómina.');
        }
        $date = CdpBasico::parseDate($text('date'));
        if ($date === null) {
            throw new InvalidCdpNomina('La fecha del CDP no es válida.');
        }
        $requestedBy = $text('requested_by');
        if ($requestedBy === '' || mb_strlen($requestedBy) > self::REQUESTED_BY_LENGTH) {
            throw new InvalidCdpNomina('Escriba quién solicita el CDP, en máximo '.self::REQUESTED_BY_LENGTH.' caracteres.');
        }
        $purpose = $text('purpose');
        if ($purpose === '' || mb_strlen($purpose) > self::PURPOSE_LENGTH) {
            throw new InvalidCdpNomina('Escriba el objeto del CDP, en máximo '.self::PURPOSE_LENGTH.' caracteres.');
        }
        $sources = json_decode($text('sources'), true);
        if (! is_array($sources) || $sources === []) {
            throw new InvalidCdpNomina('Falta escoger la fuente de los rubros.');
        }

        return new self((int) $requestId, $date, $requestedBy, $purpose, array_map(
            static fn (mixed $source): string => is_scalar($source) ? trim((string) $source) : '',
            $sources,
        ));
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }
}
