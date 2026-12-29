<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ExogenaTesoreria\Formato;

use DateTimeImmutable;
use Modules\Contabilidad\ExogenaTesoreria\InvalidExogenaTesoreria;

/**
 * What Crear asks for: fecha, vigencia and the description ("Concepto").
 */
final readonly class DocumentoForm
{
    private const int MAX_DESCRIPTION = 100;

    private function __construct(public string $fecha, public string $vigencia, public string $descripcion)
    {
    }

    /**
     * @param  array<string, mixed>  $input  fecha (Y-m-d), vigencia, descripcion
     *
     * @throws InvalidExogenaTesoreria
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $fecha = $text('fecha');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($parsed === false || $parsed->format('Y-m-d') !== $fecha) {
            throw new InvalidExogenaTesoreria('Escoja la fecha.');
        }
        $descripcion = $text('descripcion');
        if ($descripcion === '' || mb_strlen($descripcion) > self::MAX_DESCRIPTION) {
            throw new InvalidExogenaTesoreria('Escriba el concepto del documento (hasta '.self::MAX_DESCRIPTION.' caracteres).');
        }
        $vigencia = $text('vigencia');
        if (preg_match('/^\d{4}$/', $vigencia) !== 1) {
            throw new InvalidExogenaTesoreria('Escoja la vigencia.');
        }

        return new self($fecha, $vigencia, $descripcion);
    }
}
