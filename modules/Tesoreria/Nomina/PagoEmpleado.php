<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Nomina;

use DomainException;

/**
 * Lo que se le paga a un empleado en el egreso de nómina.
 *
 * La liquidación puede traer una variable varias veces, con valores negativos
 * que se restan de los positivos. El egreso guarda una línea por contrato,
 * variable y rubros, con la diferencia.
 */
final readonly class PagoEmpleado
{
    private const array RUBRO = ['cuentaPresu', 'centroCosto', 'fuente', 'programatico', 'proyecto', 'seccionPresu', 'meta', 'porcentaje'];

    /**
     * @param  list<array<string, mixed>>  $lines  con `valor_neto` y `total` como números; una puede ser negativa si es de otro rubro
     */
    private function __construct(public array $lines, public float $net, public float $accrued)
    {
    }

    /**
     * @param  iterable<array<string, mixed>>  $rows  las filas del empleado que mandó la pantalla
     *
     * @throws DomainException cuando no queda nada por pagar
     */
    public static function of(string $tercero, iterable $rows): self
    {
        $lines = [];
        foreach ($rows as $row) {
            $key = implode('|', [$row['id'] ?? '', $row['tipo_pago'] ?? '', self::rubros($row)]);
            $net = ($lines[$key]['valor_neto'] ?? 0.0) + (float) $row['valor_neto'];
            $accrued = ($lines[$key]['total'] ?? 0.0) + (float) $row['total'];
            $lines[$key] = ['valor_neto' => $net, 'total' => $accrued] + ($lines[$key] ?? $row);
        }
        $lines = array_values(array_filter($lines, static fn (array $line): bool => round($line['valor_neto'], 2) !== 0.0));
        $net = (float) array_sum(array_column($lines, 'valor_neto'));
        if (round($net, 2) <= 0) {
            throw new DomainException("El valor neto a pagar para el tercero {$tercero} debe ser mayor a cero.");
        }

        return new self($lines, $net, (float) array_sum(array_column($lines, 'total')));
    }

    /**
     * Los rubros de los que sale una fila, sin importar su orden; sin rubro, su
     * centro de costo. `presupuesto` es un rubro o una lista de ellos.
     *
     * @param  array<string, mixed>  $row
     */
    private static function rubros(array $row): string
    {
        $rubros = $row['presupuesto'] ?? [];
        if (empty($rubros)) {
            return (string) ($row['centro_costo'] ?? '');
        }
        $keys = array_map(
            static fn (array $rubro): string => implode('|', array_map(static fn (string $field): string => (string) ($rubro[$field] ?? ''), self::RUBRO)),
            isset($rubros['cuentaPresu']) ? [$rubros] : $rubros,
        );
        sort($keys);

        return implode(';', $keys);
    }
}
