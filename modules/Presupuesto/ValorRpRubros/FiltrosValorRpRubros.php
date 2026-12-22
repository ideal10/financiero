<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ValorRpRubros;

use DateTimeImmutable;

/**
 * Las fechas del reporte (`fecha_inicial`, `fecha_final`). Como en la legacy,
 * vacías traen todos los RP; una sola limita por su lado (la legacy la
 * ignoraba).
 */
final readonly class FiltrosValorRpRubros
{
    public function __construct(public string $fechaInicial = '', public string $fechaFinal = '')
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  la URL o el formulario
     *
     * @throws InvalidValorRpRubros
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        $inicial = $texto('fecha_inicial');
        $final = $texto('fecha_final');
        $errores = [];
        if (! self::esFechaOVacia($inicial)) {
            $errores['fecha_inicial'][] = 'La fecha inicial no es válida.';
        }
        if (! self::esFechaOVacia($final)) {
            $errores['fecha_final'][] = 'La fecha final no es válida.';
        } elseif ($errores === [] && $inicial !== '' && $final !== '' && $final < $inicial) {
            $errores['fecha_final'][] = 'La fecha final es anterior a la inicial.';
        }
        if ($errores !== []) {
            throw new InvalidValorRpRubros('Revise las fechas.', $errores);
        }

        return new self($inicial, $final);
    }

    public function rango(): string
    {
        $mostrar = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));

        return match (true) {
            $this->fechaInicial === '' && $this->fechaFinal === '' => 'Todas las fechas',
            $this->fechaFinal === '' => 'Desde el '.$mostrar($this->fechaInicial),
            $this->fechaInicial === '' => 'Hasta el '.$mostrar($this->fechaFinal),
            default => 'Del '.$mostrar($this->fechaInicial).' al '.$mostrar($this->fechaFinal),
        };
    }

    /**
     * Las fechas con los nombres del formulario, para la URL del Excel.
     *
     * @return array{fecha_inicial: string, fecha_final: string}
     */
    public function toQuery(): array
    {
        return ['fecha_inicial' => $this->fechaInicial, 'fecha_final' => $this->fechaFinal];
    }

    private static function esFechaOVacia(string $valor): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

        return $valor === '' || ($fecha !== false && $fecha->format('Y-m-d') === $valor);
    }
}
