<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * Un CDP de nómina como lo envía la pantalla: la solicitud, la fecha, quién
 * solicita, el objeto y la fuente escogida para cada línea, o las partes en
 * que se repartió. El valor y el rubro de cada línea no se envían: salen de la
 * nómina al guardar, y las partes tienen que sumar ese valor.
 */
final readonly class CdpNomina
{
    /** Lo que cabe en `ccpetcdp.solicita` y `ccpetcdp.objeto`. */
    public const int REQUESTED_BY_LENGTH = 200;

    public const int PURPOSE_LENGTH = 800;

    /**
     * @param  string  $date  Y-m-d
     * @param  array<string, string>  $sources  fuente por LineaNominaCdp::$key, de las líneas que van completas a su cuenta
     * @param  array<string, non-empty-list<ParteNominaCdp>>  $splits  partes por LineaNominaCdp::$key, de las demás
     */
    public function __construct(
        public int $requestId,
        public string $date,
        public string $requestedBy,
        public string $purpose,
        public array $sources,
        public array $splits = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  request_id, date (d/m/Y), requested_by, purpose, sources (JSON {línea: fuente}), splits (JSON {línea: [{account, source, value}]}, opcional)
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
        $splits = $text('splits') === '' ? [] : json_decode($text('splits'), true);
        if (! is_array($sources) || ! is_array($splits) || ($sources === [] && $splits === [])) {
            throw new InvalidCdpNomina('Falta escoger la fuente de los rubros.');
        }

        return new self((int) $requestId, $date, $requestedBy, $purpose, array_map(
            static fn (mixed $source): string => is_scalar($source) ? trim((string) $source) : '',
            $sources,
        ), array_map(static function (mixed $parts): array {
            if (! is_array($parts) || $parts === []) {
                throw new InvalidCdpNomina('Falta repartir el valor de un rubro.');
            }

            return array_map(ParteNominaCdp::fromInput(...), array_values($parts));
        }, $splits));
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }
}
