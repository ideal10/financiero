<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Concepto;

use Modules\Contabilidad\Exogena\InvalidExogena;
use Modules\Contabilidad\Exogena\TipoValor;

/**
 * What Crear and Ver save of a concept's accounts.
 */
final readonly class ConfiguracionConceptoForm
{
    /**
     * @param  array<array-key, TipoValor>  $accounts  account => what it takes, in the order they were added
     */
    private function __construct(public string $format, public string $code, public array $accounts)
    {
    }

    /**
     * @param  array<string, mixed>  $input  formato, codigo, cuentas (JSON: [{cuenta, tipo}])
     *
     * @throws InvalidExogena with the first thing that fails
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $format = $text($input['formato'] ?? null);
        $code = $text($input['codigo'] ?? null);
        if ($format === '' || $code === '') {
            throw new InvalidExogena('Escoja el formato y el concepto.');
        }

        $lines = json_decode($text($input['cuentas'] ?? null), true);
        $accounts = [];
        foreach (is_array($lines) ? $lines : [] as $line) {
            $account = $text($line['cuenta'] ?? null);
            if ($account === '') {
                throw new InvalidExogena('Hay una línea sin cuenta.');
            }
            if (isset($accounts[$account])) {
                throw new InvalidExogena("La cuenta {$account} está repetida.");
            }
            $accounts[$account] = TipoValor::tryFrom((int) $text($line['tipo'] ?? null)) ?? throw new InvalidExogena("Escoja qué valor toma la cuenta {$account}.");
        }
        if ($accounts === []) {
            throw new InvalidExogena('Agregue al menos una cuenta.');
        }

        return new self($format, $code, $accounts);
    }
}
