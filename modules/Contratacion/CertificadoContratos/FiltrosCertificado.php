<?php

declare(strict_types=1);

namespace Modules\Contratacion\CertificadoContratos;

use DateTimeImmutable;

/**
 * De quién y de qué periodo se certifican los contratos. La fecha de
 * expedición decide además el estado de cada uno y quién firma.
 */
final readonly class FiltrosCertificado
{
    public function __construct(
        public string $documento,
        public string $fechaInicial,
        public string $fechaFinal,
        public string $fechaExpedicion,
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada
     * @param  string  $hoy  Y-m-d, la fecha de expedición si no viene una válida
     *
     * @throws InvalidCertificadoContratos
     */
    public static function desde(array $entrada, string $hoy): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        [$documento, $inicial, $final, $expedicion] = array_map($texto, ['documento', 'fecha_inicial', 'fecha_final', 'fecha_expedicion']);

        if ($documento === '') {
            throw new InvalidCertificadoContratos('Escoja el tercero al que se le certifican los contratos.');
        }
        if (! self::esFecha($inicial) || ! self::esFecha($final)) {
            throw new InvalidCertificadoContratos('Escoja una fecha inicial y una fecha final válidas.');
        }
        if ($inicial > $final) {
            throw new InvalidCertificadoContratos('La fecha inicial no puede ser mayor que la final.');
        }

        return new self($documento, $inicial, $final, self::esFecha($expedicion) ? $expedicion : $hoy);
    }

    /** "2026-12-30" como "30/12/2026"; sin fecha, "--". */
    public static function mostrar(?string $fecha): string
    {
        return $fecha === null ? '--' : implode('/', array_reverse(explode('-', $fecha)));
    }

    private static function esFecha(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $fecha !== false && $fecha->format('Y-m-d') === $valor;
    }
}
