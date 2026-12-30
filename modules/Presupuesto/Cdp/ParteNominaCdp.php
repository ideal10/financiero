<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * La parte de una línea de nómina que se carga a una cuenta y una fuente,
 * cuando el rubro de la línea no alcanza y se reparte entre varios.
 */
final readonly class ParteNominaCdp
{
    public function __construct(public string $account, public string $source, public float $value)
    {
    }

    /**
     * @param  mixed  $input  {account, source, value} como llega del formulario
     *
     * @throws InvalidCdpNomina
     */
    public static function fromInput(mixed $input): self
    {
        $text = static fn (string $key): string => is_array($input) && is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        if ($text('account') === '' || $text('source') === '') {
            throw new InvalidCdpNomina('Falta la cuenta o la fuente de un rubro repartido.');
        }
        if (preg_match('/^\d{1,13}(\.\d{1,2})?$/', $text('value')) !== 1 || (float) $text('value') <= 0) {
            throw new InvalidCdpNomina("El valor que se reparte a la cuenta {$text('account')} no es válido.");
        }

        return new self($text('account'), $text('source'), (float) $text('value'));
    }
}
