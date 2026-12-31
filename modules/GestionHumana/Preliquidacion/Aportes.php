<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

/** Para qué aportes cuenta un pago. */
final readonly class Aportes
{
    /** aporte => [columna del renglón, columna de la variable, nombre] */
    private const array TODOS = [
        'salud_empleado' => ['pse', 'psalud', 'Salud, empleado'],
        'salud_empresa' => ['psr', 'psalud', 'Salud, entidad'],
        'pension_empleado' => ['ppe', 'ppension', 'Pensión, empleado'],
        'pension_empresa' => ['ppr', 'ppension', 'Pensión, entidad'],
        'arl' => ['parl', 'parl', 'ARL'],
        'ccf' => ['pccf', 'pparafiscal', 'Caja de compensación'],
        'icbf' => ['picbf', 'pparafiscal', 'ICBF'],
        'sena' => ['psena', 'pparafiscal', 'SENA'],
        'inst_tecnico' => ['pitec', 'pparafiscal', 'Institutos técnicos'],
        'esap' => ['pesap', 'pparafiscal', 'ESAP'],
    ];

    /** @param  list<string>  $activos  llaves de TODOS, en su orden */
    private function __construct(public array $activos)
    {
    }

    /** @return list<array{value: string, label: string}> */
    public static function opciones(): array
    {
        return array_map(static fn (string $aporte): array => ['value' => $aporte, 'label' => self::TODOS[$aporte][2]], array_keys(self::TODOS));
    }

    /** Los que dice Parametrización para esa variable (una fila de `ccpethumvariables`). */
    public static function deVariable(object $fila): self
    {
        return self::con(static fn (string $aporte): bool => $fila->{self::TODOS[$aporte][1]} === 'S');
    }

    /** Desde una fila de `hum_novedadespagos` o de `hum_novedadextras`. */
    public static function fromRow(object $fila): self
    {
        return self::con(static fn (string $aporte): bool => $fila->{self::TODOS[$aporte][0]} === 'S');
    }

    /** @param  array<array-key, mixed>  $escritos */
    public static function fromInput(array $escritos): self
    {
        return self::con(static fn (string $aporte): bool => in_array($aporte, $escritos, true));
    }

    /** @return array<string, string>  columna => S o N */
    public function columnas(): array
    {
        $columnas = [];
        foreach (self::TODOS as $aporte => [$columna]) {
            $columnas[$columna] = in_array($aporte, $this->activos, true) ? 'S' : 'N';
        }

        return $columnas;
    }

    /** @param  callable(string): bool  $activo */
    private static function con(callable $activo): self
    {
        return new self(array_values(array_filter(array_keys(self::TODOS), $activo)));
    }
}
