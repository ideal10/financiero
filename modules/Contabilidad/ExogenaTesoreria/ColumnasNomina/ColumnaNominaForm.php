<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina;

use Modules\Contabilidad\ExogenaTesoreria\InvalidExogenaTesoreria;

/**
 * What Crear and Ver of a column send.
 */
final readonly class ColumnaNominaForm
{
    /**
     * @param  list<string>  $variables  payroll type codes, without repeats
     */
    private function __construct(public string $codigo, public string $nombre, public array $variables)
    {
    }

    /**
     * @param  array<string, mixed>  $input  codigo, nombre, variables (a JSON list of codes)
     *
     * @throws InvalidExogenaTesoreria
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $codigo = $text('codigo');
        if (preg_match('/^\d{1,5}$/', $codigo) !== 1) {
            throw new InvalidExogenaTesoreria('Escriba el código: hasta 5 dígitos.');
        }
        $nombre = $text('nombre');
        if ($nombre === '' || mb_strlen($nombre) > 200) {
            throw new InvalidExogenaTesoreria('Escriba el nombre (hasta 200 caracteres).');
        }
        $variables = json_decode($text('variables'), true);
        if (! is_array($variables)) {
            $variables = [];
        }

        // The legacy screens capitalized each word.
        return new self($codigo, ucwords($nombre), array_values(array_unique(array_map(strval(...), array_filter($variables, is_scalar(...))))));
    }
}
