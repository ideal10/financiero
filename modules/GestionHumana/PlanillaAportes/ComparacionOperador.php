<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

/**
 * La planilla frente al archivo del operador, por persona y novedad: el operador reporta aparte los
 * días de vacaciones y los de incapacidad. No compara riesgos laborales: el archivo no los trae.
 */
final class ComparacionOperador
{
    public const string IGUAL = 'igual';

    public const string DISTINTO = 'distinto';

    public const string SOLO_PLANILLA = 'planilla';

    public const string SOLO_OPERADOR = 'operador';

    private const array NOVEDADES = ['sueldo' => 'Sueldo', 'vacaciones' => 'Vacaciones', 'incapacidad' => 'Incapacidad'];

    /** Lo que se compara: nombre, lo que se suma en la planilla y cómo se llama en el archivo. */
    public const array CAMPOS = [
        'dias' => ['Días', ['dias'], 'days'],
        'salud' => ['Salud', ['valor_salud_empresa', 'valor_salud_empleado'], 'total_health'],
        'pension' => ['Pensión', ['valor_pension_empresa', 'valor_pension_empleado'], 'total_pension'],
        'fondo' => ['FSP', ['valor_fondo'], 'solidarity_fund'],
        'ccf' => ['CCF', ['valor_aporte_ccf'], 'cajacf'],
        'sena' => ['SENA', ['valor_aporte_sena'], 'sena'],
        'icbf' => ['ICBF', ['valor_aporte_icbf'], 'icbf'],
        'inst' => ['Inst. técnicos', ['valor_aporte_inst'], 'technical_institutes'],
        'esap' => ['ESAP', ['valor_aporte_esap'], 'esap'],
    ];

    private const string SUELDO = '01';

    /**
     * @param  list<array<string, mixed>>  $filas  las de la planilla
     * @param  list<array<string, mixed>>  $archivo  de AMS\Payroll::getRawPayrollSheet()
     * @return list<array{documento: string, nombre: string, novedad: string, estado: string, diferencias: list<string>, planilla: array<string, float>, operador: array<string, float>}>
     *     primero los que tienen algo distinto; `diferencias`, los CAMPOS que no coinciden
     */
    public static function de(array $filas, array $archivo): array
    {
        $grupos = [];
        foreach ($filas as $fila) {
            $clave = self::clave($fila['documento'], self::novedad($fila['nombre']));
            // Las primas y los auxilios repiten los días del sueldo.
            $fila['dias'] = $fila['tipo_pago'] === self::SUELDO ? $fila['dias'] : 0;
            $grupos[$clave] ??= ['documento' => $fila['documento'], 'nombre' => $fila['nombre_tercero'], 'novedad' => self::novedad($fila['nombre'])];
            foreach (self::CAMPOS as $campo => [, $columnas]) {
                $grupos[$clave]['planilla'][$campo] = ($grupos[$clave]['planilla'][$campo] ?? 0.0) + array_sum(array_map(static fn (string $columna): float => (float) $fila[$columna], $columnas));
            }
        }
        $nombres = array_column($filas, 'nombre_tercero', 'documento');
        foreach ($archivo as $hoja) {
            $documento = trim((string) ($hoja['identification_number'] ?? ''));
            $novedad = match (true) {
                (bool) ($hoja['is_vacation'] ?? false) => 'vacaciones',
                (bool) ($hoja['is_sick_leave'] ?? false) => 'incapacidad',
                default => 'sueldo',
            };
            $clave = self::clave($documento, $novedad);
            $grupos[$clave] ??= ['documento' => $documento, 'nombre' => $nombres[$documento] ?? '', 'novedad' => $novedad];
            foreach (self::CAMPOS as $campo => [, , $columna]) {
                $grupos[$clave]['operador'][$campo] = ($grupos[$clave]['operador'][$campo] ?? 0.0) + (float) ($hoja[$columna] ?? 0);
            }
        }

        $comparadas = array_map(self::comparar(...), array_values(array_filter($grupos, self::tieneAportes(...))));
        usort($comparadas, static fn (array $a, array $b): int => ($a['estado'] === self::IGUAL) <=> ($b['estado'] === self::IGUAL));

        return $comparadas;
    }

    /**
     * @param  array<string, mixed>  $grupo
     * @return array{documento: string, nombre: string, novedad: string, estado: string, diferencias: list<string>, planilla: array<string, float>, operador: array<string, float>}
     */
    private static function comparar(array $grupo): array
    {
        $ceros = array_fill_keys(array_keys(self::CAMPOS), 0.0);
        $planilla = $grupo['planilla'] ?? $ceros;
        $operador = $grupo['operador'] ?? $ceros;
        $diferencias = array_values(array_filter(array_keys(self::CAMPOS), static fn (string $campo): bool => abs($planilla[$campo] - $operador[$campo]) >= 1));

        return [
            'documento' => $grupo['documento'], 'nombre' => $grupo['nombre'], 'novedad' => self::NOVEDADES[$grupo['novedad']],
            'estado' => match (true) {
                ! isset($grupo['operador']) => self::SOLO_PLANILLA,
                ! isset($grupo['planilla']) => self::SOLO_OPERADOR,
                $diferencias === [] => self::IGUAL,
                default => self::DISTINTO,
            },
            'diferencias' => $diferencias, 'planilla' => $planilla, 'operador' => $operador,
        ];
    }

    /**
     * Quien no tiene aportes en la planilla ni está en el archivo no se compara.
     *
     * @param  array<string, mixed>  $grupo
     */
    private static function tieneAportes(array $grupo): bool
    {
        return isset($grupo['operador']) || array_sum(array_diff_key($grupo['planilla'], ['dias' => 0])) > 0;
    }

    private static function clave(string $documento, string $novedad): string
    {
        return $documento.'|'.$novedad;
    }

    private static function novedad(string $nombre): string
    {
        return match (true) {
            str_contains($nombre, 'VACACIONES - SUELDO') => 'vacaciones',
            str_contains($nombre, 'INCAPACIDADES - SUELDO') => 'incapacidad',
            default => 'sueldo',
        };
    }
}
