<?php

declare(strict_types=1);

namespace Modules\Tesoreria\VentaBienesServicios;

/**
 * Lo que guardan Crear y Editar: los datos del ingreso, su única línea
 * contable (concepto, cuenta presupuestal y cuenta clasificadora, siempre al
 * 100 %) y las fuentes con que se puede liquidar.
 *
 * El concepto contable es obligatorio: con él se contabiliza el recaudo. La
 * página legacy decía "Seleccione" y guardaba `-1`. El IVA, la cuenta
 * presupuestal y las fuentes siguen siendo opcionales, como en la legacy.
 */
final readonly class IngresoVentaForm
{
    /** Lo que guardaba la página legacy (y se mantiene) en `concepto_iva` cuando no se elige IVA. */
    public const string NONE = '-1';

    /** El ancho de `tesoingresos_ventas.nombre`. */
    public const int NAME_LENGTH = 200;

    /**
     * @param  string  $vatConcept  código del concepto de IVA, '' si no tiene
     * @param  string  $accounted  `gravado` ("Contabiliza liquidación"): S o N
     * @param  list<string>  $sources
     */
    public function __construct(
        public string $name,
        public string $price,
        public string $vatConcept,
        public string $accounted,
        public string $concept,
        public string $budgetAccount = '',
        public string $classifierAccount = '',
        public array $sources = [],
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  nombre, precio, iva, contabilizar (S o N), concepto, cuenta,
     *                                       clasificadora, fuentes (lista JSON de códigos)
     *
     * @throws InvalidIngresoVenta con el primer campo que falla
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $name = $text('nombre');
        if ($name === '') {
            throw new InvalidIngresoVenta('Escriba el nombre del ingreso.');
        }
        if (mb_strlen($name) > self::NAME_LENGTH) {
            throw new InvalidIngresoVenta('El nombre del ingreso admite hasta 200 caracteres.');
        }
        $price = $text('precio') === '' ? '0' : str_replace(',', '', $text('precio'));
        if (! is_numeric($price) || (float) $price < 0) {
            throw new InvalidIngresoVenta('El precio de venta debe ser un número mayor o igual a 0.');
        }
        if (! in_array($text('contabilizar'), ['S', 'N'], true)) {
            throw new InvalidIngresoVenta('Indique si se contabiliza la liquidación.');
        }
        if ($text('concepto') === '' || $text('concepto') === self::NONE) {
            throw new InvalidIngresoVenta('Seleccione el concepto contable.');
        }
        $sources = json_decode($text('fuentes') === '' ? '[]' : $text('fuentes'), true);

        return new self(
            $name,
            $price,
            $text('iva') === self::NONE ? '' : $text('iva'),
            $text('contabilizar'),
            $text('concepto'),
            $text('cuenta'),
            $text('cuenta') === '' ? '' : $text('clasificadora'),
            array_values(array_unique(array_filter(
                array_map(static fn (mixed $source): string => is_scalar($source) ? trim((string) $source) : '', is_array($sources) ? $sources : []),
                static fn (string $source): bool => $source !== '',
            ))),
        );
    }
}
