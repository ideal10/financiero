<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

/**
 * Lo que se guarda de una liquidación: lo que calculó el servidor, con los
 * aportes que el usuario cambió a mano. Lo demás que mande el navegador no se
 * usa; los descuentos y el neto se suman aquí.
 */
final readonly class AjustesManuales
{
    /** Los campos que se pueden escribir, con el nombre de su columna. */
    private const array PAGO = [
        'valor_salud_empleado' => 'Salud', 'valor_pension_empleado' => 'Pensión', 'valor_fondo' => 'FSP',
    ];

    private const array PLANILLA = [
        'valor_arl' => 'ARL', 'valor_salud_empresa' => 'Salud empresa', 'valor_pension_empresa' => 'Pensión empresa', 'valor_aporte_ccf' => 'CCF',
        'valor_aporte_sena' => 'SENA', 'valor_aporte_icbf' => 'ICBF', 'valor_aporte_inst' => 'Inst. Técnico', 'valor_aporte_esap' => 'ESAP',
    ];

    /** Las columnas de $cambios en la auditoría. */
    public const array COLUMNAS = ['Empleado', 'Pago', 'Aporte', 'Antes', 'Digitado'];

    /**
     * @param  list<array<string, mixed>>  $filas  para guardar
     * @param  list<list<string>>  $cambios  uno por valor digitado
     */
    private function __construct(public array $filas, public array $cambios)
    {
    }

    /**
     * @param  list<array<string, mixed>>  $calculadas  las del servidor, con sus totales
     * @param  list<array<string, mixed>>  $digitadas  las del navegador, en el mismo orden
     *
     * @throws InvalidLiquidacion si ya no son los mismos pagos o un valor no es un número
     */
    public static function aplicar(array $calculadas, array $digitadas, bool $esPlanilla): self
    {
        $soloPagos = static fn (array $filas): array => array_values(array_filter($filas, static fn (mixed $fila): bool => is_array($fila) && ($fila['type'] ?? '') === 'det'));
        $calculadas = $soloPagos($calculadas);
        $digitadas = $soloPagos($digitadas);
        if (array_map(self::identidad(...), $calculadas) !== array_map(self::identidad(...), $digitadas)) {
            throw InvalidLiquidacion::cambio();
        }

        $filas = $cambios = [];
        foreach ($calculadas as $i => $fila) {
            foreach ($esPlanilla ? self::PLANILLA : self::PAGO as $campo => $aporte) {
                $empleado = $fila['documento'].' - '.$fila['nombre_tercero'];
                $valor = $digitadas[$i][$campo] ?? 0;
                $valor = $valor === '' ? 0 : $valor;
                if (! is_numeric($valor) || $valor < 0) {
                    throw InvalidLiquidacion::valor($empleado, $aporte);
                }
                if (abs((float) $valor - (float) $fila[$campo]) >= 0.01) {
                    $cambios[] = [$empleado, (string) $fila['nombre'], $aporte, self::pesos((float) $fila[$campo]), self::pesos((float) $valor)];
                    $fila[$campo] = (float) $valor;
                }
            }
            $filas[] = $esPlanilla ? self::planilla($fila) : self::pago($fila);
        }

        return new self($filas, $cambios);
    }

    /** Lo que suma un campo, para la auditoría. */
    public function suma(string $campo): string
    {
        return self::pesos((float) array_sum(array_column($this->filas, $campo)));
    }

    /** @param  array<string, mixed>  $fila */
    private static function identidad(array $fila): string
    {
        return implode('|', [$fila['documento'] ?? '', $fila['tipo_pago'] ?? '', $fila['nombre'] ?? '', round((float) ($fila['total'] ?? 0)), round((float) ($fila['valor_ibc'] ?? 0))]);
    }

    /**
     * Los días de vacaciones no pagan nada en la nómina: ya se pagaron.
     *
     * @param  array<string, mixed>  $fila
     * @return array<string, mixed>
     */
    private static function pago(array $fila): array
    {
        $descuentos = $fila['valor_retencion'] + $fila['valor_descuento'] + $fila['valor_salud_empleado'] + $fila['valor_pension_empleado'] + $fila['valor_fondo'];

        return [
            ...$fila,
            'valor_total_descuentos' => $descuentos,
            'valor_neto' => $fila['nombre'] === AportesDelMesRepository::VACACIONES ? 0 : $fila['total'] - $descuentos,
        ];
    }

    /**
     * Una planilla guardada trae lo del empleado en otros campos.
     *
     * @param  array<string, mixed>  $fila
     * @return array<string, mixed>
     */
    private static function planilla(array $fila): array
    {
        return Planilla::conSumas(
            $fila,
            (float) ($fila['salud_empleado'] ?? $fila['valor_salud_empleado']),
            (float) ($fila['pension_empleado'] ?? $fila['valor_pension_empleado']),
            (float) ($fila['fondo_empleado'] ?? $fila['valor_fondo']),
        );
    }

    private static function pesos(float $valor): string
    {
        return number_format($valor, 0);
    }
}
