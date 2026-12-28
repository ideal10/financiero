<?php

declare(strict_types=1);

namespace Modules\Tesoreria\MedioPago;

/**
 * Lo que guardan Crear y Editar. El número lo asigna el sistema, y el tercero
 * solo lo llevan los de Tesorería.
 */
final readonly class MedioPagoForm
{
    /** El ancho de la columna `nombre`. */
    public const int NAME_LENGTH = 150;

    public function __construct(
        public UsoMedio $use,
        public string $name,
        public string $account,
        public string $thirdParty = '',
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  uso (T o N), nombre, cuenta, tercero
     *
     * @throws InvalidMedioPago con el primer campo que falla
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $use = UsoMedio::tryFrom($text('uso')) ?? throw new InvalidMedioPago('Escoja si es para Tesorería o para Nómina.');
        $name = (string) preg_replace('/\s+/u', ' ', $text('nombre'));
        if ($name === '') {
            throw new InvalidMedioPago('Escriba el nombre.');
        }
        if (mb_strlen($name) > self::NAME_LENGTH) {
            throw new InvalidMedioPago('El nombre admite hasta '.self::NAME_LENGTH.' caracteres.');
        }
        if ($text('cuenta') === '') {
            throw new InvalidMedioPago('Escoja la cuenta contable.');
        }
        if ($use->hasThirdParty() && $text('tercero') === '') {
            throw new InvalidMedioPago('Escoja el tercero.');
        }

        return new self($use, $name, $text('cuenta'), $use->hasThirdParty() ? $text('tercero') : '');
    }
}
