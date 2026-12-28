<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionIca;

/**
 * Lo que declaró un contribuyente de ICA (`tesoindustria_det`), por concepto.
 * Todos en positivo; total() dice cuáles restan.
 */
final readonly class ValoresDeclaracion
{
    public function __construct(
        public float $tax = 0.0,
        public float $signs = 0.0,
        public float $fire = 0.0,
        public float $exemptions = 0.0,
        public float $withholdings = 0.0,
        public float $penalties = 0.0,
        public float $interest = 0.0,
        public float $discounts = 0.0,
        public float $previousAdvance = 0.0,
        public float $nextAdvance = 0.0,
        public float $voluntary = 0.0,
    ) {
    }

    /**
     * @param  object  $row  una fila de `tesoindustria_det`; vacía, sin valores
     */
    public static function fromRow(object $row): self
    {
        $value = static fn (string ...$columns): float => array_sum(array_map(static fn (string $column): float => (float) ($row->{$column} ?? 0), $columns));

        return new self(
            // Con las unidades adicionales del sector financiero, que son el mismo impuesto.
            tax: $value('industria', 'formulario_id22'),
            signs: $value('avisos'),
            // Con la sobretasa de seguridad.
            fire: $value('bomberil', 'formulario_id24'),
            // La exoneración y el saldo a favor del periodo anterior.
            exemptions: $value('formulario_id26', 'formulario_id32'),
            withholdings: $value('retenciones', 'formulario_id28'),
            penalties: $value('sanciones'),
            // El renglón 37 y su reparto dicen lo mismo; `intereses` es el de antes de 2018.
            interest: $value('intereses') + ($value('formulario_id37a', 'formulario_id37b', 'formulario_id37c') ?: $value('formulario_id37')),
            // `vadescuento` no se suma: es el porcentaje. `valordescuento` repite el valor.
            discounts: $value('formulario_id36a', 'formulario_id36b', 'formulario_id36c') ?: ($value('formulario_id36') ?: $value('valordescuento')),
            previousAdvance: $value('antivigant'),
            nextAdvance: $value('antivigact'),
            voluntary: $value('formulario_id39'),
        );
    }

    /**
     * La parte que pagó un recibo de los varios de una declaración en cuotas.
     */
    public function share(float $share): self
    {
        return $share === 1.0 ? $this : new self(...array_map(static fn (float $value): float => round($value * $share, 2), get_object_vars($this)));
    }

    /**
     * Lo que da la suma. El valor a pagar es este, redondeado al declarar.
     */
    public function total(): float
    {
        return round($this->tax + $this->signs + $this->fire + $this->penalties + $this->interest + $this->nextAdvance + $this->voluntary
            - $this->exemptions - $this->withholdings - $this->discounts - $this->previousAdvance, 2);
    }
}
