<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

/**
 * Lo que leyó un informe.
 */
final readonly class MovimientosDeclarados
{
    /**
     * @param  list<ConceptoDeclarado>  $concepts  los que se consultaron, en el orden en que salen
     * @param  list<Movimiento>  $movements
     * @param  list<string>  $notices  lo que quedó por fuera y por qué
     */
    public function __construct(public array $concepts, public array $movements, public array $notices = [])
    {
    }

    public function base(): float
    {
        return self::sum($this->movements, 'base');
    }

    public function value(): float
    {
        return self::sum($this->movements, 'value');
    }

    /**
     * Los movimientos de cada concepto que tiene alguno.
     *
     * @return list<array{concept: ConceptoDeclarado, movements: non-empty-list<Movimiento>}>
     */
    public function byConcept(): array
    {
        $found = [];
        foreach ($this->movements as $movement) {
            $found[$movement->concept->key()][] = $movement;
        }
        $groups = [];
        foreach ($this->concepts as $concept) {
            if (isset($found[$concept->key()])) {
                $groups[] = ['concept' => $concept, 'movements' => $found[$concept->key()]];
            }
        }

        return $groups;
    }

    /**
     * @param  list<Movimiento>  $movements
     * @param  'base'|'value'  $amount
     */
    public static function sum(array $movements, string $amount): float
    {
        return round(array_sum(array_column($movements, $amount)), 2);
    }
}
