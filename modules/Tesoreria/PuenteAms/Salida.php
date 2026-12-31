<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

/**
 * A message in the outbox (`ams_salidas`). Its key, body and correlation are
 * the same on every retry.
 */
final readonly class Salida
{
    /**
     * @param  string  $group  the document it is about: its messages are sent in order
     * @param  array<string, mixed>  $body
     */
    private function __construct(
        public int $id,
        public TipoSalida $type,
        public string $key,
        public string $group,
        public array $body,
        public string $correlationId,
    ) {
    }

    /**
     * @param  array<string, mixed>  $row  of `ams_salidas`
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            TipoSalida::from((string) $row['tipo']),
            (string) $row['llave'],
            (string) $row['grupo'],
            json_decode((string) $row['cuerpo'], true, flags: JSON_THROW_ON_ERROR),
            (string) $row['correlacion'],
        );
    }
}
