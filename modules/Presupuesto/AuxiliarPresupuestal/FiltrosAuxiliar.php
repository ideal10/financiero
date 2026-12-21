<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

use DateTimeImmutable;

/**
 * Los filtros del auxiliar: el rango de fechas (sus años son las vigencias
 * que se leen, como en la legacy) y el rubro.
 */
final readonly class FiltrosAuxiliar
{
    public function __construct(
        public string $fechaInicial,
        public string $fechaFinal,
        public RubroAuxiliar $rubro,
    ) {
    }

    /**
     * Los filtros del formulario (fechas `dd/mm/aaaa` o `aaaa-mm-dd`, y el
     * rubro como lo lee RubroAuxiliar::desde()). La legacy no revisaba las
     * fechas ni que hubiera un rubro: consultaba igual y mostraba ceros.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidAuxiliar
     */
    public static function desde(array $entrada): self
    {
        $texto = static fn (string $clave): string => is_scalar($entrada[$clave] ?? null) ? trim((string) $entrada[$clave]) : '';
        $errores = [];
        $fechaInicial = self::fecha($texto('fecha_inicial'));
        $fechaFinal = self::fecha($texto('fecha_final'));
        if ($fechaInicial === null) {
            $errores['fecha_inicial'][] = 'Escriba la fecha inicial.';
        }
        if ($fechaFinal === null) {
            $errores['fecha_final'][] = 'Escriba la fecha final.';
        }
        if ($fechaInicial !== null && $fechaFinal !== null && $fechaInicial > $fechaFinal) {
            $errores['fecha_final'][] = 'La fecha final no puede ser anterior a la inicial.';
        }
        $rubro = null;
        try {
            $rubro = RubroAuxiliar::desde($entrada);
        } catch (InvalidAuxiliar $error) {
            $errores += $error->errors;
        }
        if ($errores !== [] || $rubro === null) {
            throw new InvalidAuxiliar('Revise los filtros.', $errores);
        }

        return new self((string) $fechaInicial, (string) $fechaFinal, $rubro);
    }

    /**
     * Las vigencias que se leen: los años de las dos fechas.
     *
     * @return list<string>
     */
    public function vigencias(): array
    {
        return array_values(array_unique([substr($this->fechaInicial, 0, 4), substr($this->fechaFinal, 0, 4)]));
    }

    /**
     * El rango de fechas, como en los encabezados (`01/01/2025 a 31/12/2025`).
     */
    public function rango(): string
    {
        $fecha = static fn (string $iso): string => implode('/', array_reverse(explode('-', $iso)));

        return $fecha($this->fechaInicial).' a '.$fecha($this->fechaFinal);
    }

    public static function fecha(string $valor): ?string
    {
        foreach (['!d/m/Y', '!Y-m-d'] as $formato) {
            $fecha = DateTimeImmutable::createFromFormat($formato, $valor);
            if ($fecha !== false && $fecha->format(substr($formato, 1)) === $valor) {
                return $fecha->format('Y-m-d');
            }
        }

        return null;
    }
}
