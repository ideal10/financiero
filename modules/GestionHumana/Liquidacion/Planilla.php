<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

/**
 * Une en una planilla los pagos de varias liquidaciones: cada empleado cotiza
 * una sola vez por el mes, no una por cada liquidación.
 */
final class Planilla
{
    /** Lo que se suma cuando el mismo pago viene en dos liquidaciones. */
    private const array SUMAS = [
        'total', 'valor_ibc', 'valor_ibc_para', 'valor_ibc_arl', 'valor_total_salud', 'valor_salud_empresa', 'valor_total_pension', 'valor_pension_empresa',
        'fondo_vacaciones', 'valor_arl', 'valor_aporte_ccf', 'valor_aporte_sena', 'valor_aporte_icbf', 'valor_aporte_inst', 'valor_aporte_esap',
        'pagado_salud', 'pagado_pension', 'pagado_fondo',
    ];

    private const array PARAFISCALES = ['valor_aporte_ccf', 'valor_aporte_esap', 'valor_aporte_icbf', 'valor_aporte_inst', 'valor_aporte_sena'];

    private const string SUELDO = '01';

    public const int DIAS_MES = 30;

    /**
     * Junta los renglones de cada empleado, cada uno con su liquidación, para
     * calcular los aportes sobre todos.
     *
     * @param  array<int, list<array<string, mixed>>>  $liquidaciones  por su id, lo de PagosPreliquidacion::personas()
     * @return list<array<string, mixed>>  uno por empleado y mes
     */
    public static function unir(array $liquidaciones): array
    {
        $empleados = [];
        foreach ($liquidaciones as $id => $personas) {
            foreach ($personas as $persona) {
                $renglones = array_map(static fn (array $renglon): array => [...$renglon, 'liquidacion_id' => $id], $persona['novedades']);
                $clave = implode('|', [$persona['documento'], $persona['vigencia'], (int) $persona['mes']]);
                if (! isset($empleados[$clave])) {
                    $empleados[$clave] = [...$persona, 'novedades' => $renglones, 'liquidaciones_id' => [$id]];

                    continue;
                }
                $empleados[$clave]['novedades'] = [...$empleados[$clave]['novedades'], ...$renglones];
                $empleados[$clave]['liquidaciones_id'][] = $id;
            }
        }

        return array_values($empleados);
    }

    /**
     * Los renglones de cada empleado. La entidad paga lo que falta
     * después de lo que de verdad se le descontó, aunque se haya digitado. El
     * pago de las vacaciones no va: sus días están en la nómina del mes.
     * Quien ascendió tiene dos sueldos en la misma liquidación: lo descontado en
     * ambos se pide junto y se cuenta una vez, y queda en una fila con los días de
     * los dos y el salario mayor. Dos contratos en el mes van aparte:
     * cada uno tiene su presupuesto y su ARL.
     *
     * @param  list<array<string, mixed>>  $renglones  de CalculoLiquidacion::filas(), con su liquidacion_id
     * @param  callable(array<string, mixed>): array{salud: float, pension: float, fondo: float}  $pagado  lo guardado en el pago con ese nombre
     * @return list<array<string, mixed>>
     */
    public static function filas(array $renglones, callable $pagado): array
    {
        $empleados = $contados = [];
        foreach ($renglones as $renglon) {
            $documento = 'd'.$renglon['documento'];
            $empleados[$documento] ??= [];
            if ((string) $renglon['tipo_pago'] === RenglonNomina::VACACIONES) {
                continue;
            }
            $guardado = implode('|', [$renglon['liquidacion_id'], $renglon['contrato_id'], $documento, $renglon['tipo_pago'], $renglon['nombre']]);
            $pago = isset($contados[$guardado]) ? ['salud' => 0.0, 'pension' => 0.0, 'fondo' => 0.0] : $pagado($renglon);
            $contados[$guardado] = true;
            $renglon = [...$renglon, 'pagado_salud' => $pago['salud'], 'pagado_pension' => $pago['pension'], 'pagado_fondo' => $pago['fondo']];
            $clave = implode('|', [$renglon['contrato_id'], $renglon['tipo_pago'], $renglon['nombre']]);
            if (isset($empleados[$documento][$clave])) {
                foreach (self::SUMAS as $campo) {
                    $empleados[$documento][$clave][$campo] += $renglon[$campo];
                }
                $empleados[$documento][$clave]['dias'] = min(self::DIAS_MES, $empleados[$documento][$clave]['dias'] + $renglon['dias']);
                $empleados[$documento][$clave]['salario'] = max($empleados[$documento][$clave]['salario'], $renglon['salario']);
            } else {
                $empleados[$documento][$clave] = $renglon;
            }
        }

        $filas = [];
        foreach ($empleados as $grupo) {
            $filas = [...$filas, ...array_map(self::fila(...), self::hastaTreintaDias(array_values($grupo)))];
        }

        return $filas;
    }

    /**
     * Los valores que salen de los aportes, de un renglón de planilla.
     *
     * @param  array<string, mixed>  $fila  con lo del empleado y lo de la entidad
     * @return array<string, mixed>
     */
    public static function conSumas(array $fila): array
    {
        [$salud, $pension, $fondo] = [$fila['valor_salud_empleado'], $fila['valor_pension_empleado'], $fila['valor_fondo']];
        $entidad = $fila['valor_arl'] + $fila['valor_salud_empresa'] + $fila['valor_pension_empresa'];
        foreach (self::PARAFISCALES as $campo) {
            $entidad += $fila[$campo];
        }

        return [
            ...$fila,
            'valor_total_salud' => $fila['valor_salud_empresa'] + $salud,
            'valor_total_pension' => $fila['valor_pension_empresa'] + $pension + $fondo,
            'valor_neto' => $entidad,
            'valor_empleado' => $salud + $pension + $fondo,
            'resultado' => $entidad + $salud + $pension + $fondo,
        ];
    }

    /**
     * @param  array<string, mixed>  $renglon
     * @return array<string, mixed>
     */
    private static function fila(array $renglon): array
    {
        foreach (['salud', 'pension'] as $aporte) {
            $entidad = (float) $renglon['valor_'.$aporte.'_empresa'];
            $renglon['valor_'.$aporte.'_empresa'] = $entidad > 0 ? max(0.0, $renglon['valor_total_'.$aporte] - $renglon['pagado_'.$aporte]) : 0.0;
            $renglon['valor_'.$aporte.'_empleado'] = $renglon['pagado_'.$aporte];
        }
        $renglon['valor_fondo'] = $renglon['pagado_fondo'] + $renglon['fondo_vacaciones'];

        return self::conSumas($renglon);
    }

    /**
     * En un mes de 31 días, el sueldo y su novedad pueden sumar uno de más.
     *
     * @param  list<array<string, mixed>>  $grupo
     * @return list<array<string, mixed>>
     */
    private static function hastaTreintaDias(array $grupo): array
    {
        $sueldo = array_keys(array_filter($grupo, static fn (array $fila): bool => (string) $fila['tipo_pago'] === self::SUELDO));
        if (count($sueldo) > 1 && $grupo[$sueldo[0]]['dias'] + $grupo[$sueldo[1]]['dias'] > self::DIAS_MES) {
            $grupo[$sueldo[1]]['dias']--;
        }

        return $grupo;
    }
}
