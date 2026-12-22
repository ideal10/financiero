<?php

declare(strict_types=1);

namespace Modules\Mipg\EventosAgenda;

use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;

/**
 * A type of agenda event as the form sends it.
 */
final readonly class TipoEventoForm
{
    private const int DESCRIPTION_LENGTH = 200;

    private function __construct(
        public string $name,
        public string $description,
        public bool $active,
    ) {
    }

    /**
     * Reads nombre, descripcion and activo (1 or 0).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidParametroMipg
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        EscrituraParametro::assertName($text('nombre'));
        if (mb_strlen($text('descripcion')) > self::DESCRIPTION_LENGTH) {
            throw new InvalidParametroMipg('La descripción no puede tener más de '.self::DESCRIPTION_LENGTH.' caracteres.');
        }

        return new self($text('nombre'), $text('descripcion'), $text('activo') === '1');
    }
}
