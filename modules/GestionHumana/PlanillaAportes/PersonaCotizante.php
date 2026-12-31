<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

/** Los aportes de una persona en una planilla, en una sola fila: la del PDF y la del Excel. */
final readonly class PersonaCotizante
{
    /** Lo que se suma: campo => su título. */
    public const array VALORES = [
        'valor_arl' => 'ARL', 'valor_salud_empleado' => 'Salud empleado', 'valor_salud_empresa' => 'Salud entidad', 'valor_total_salud' => 'Total salud', 'valor_pension_empleado' => 'Pensión empleado', 'valor_fondo' => 'FSP',
        'valor_pension_empresa' => 'Pensión entidad', 'valor_total_pension' => 'Total pensión', 'valor_aporte_ccf' => 'CCF', 'valor_aporte_sena' => 'SENA', 'valor_aporte_icbf' => 'ICBF', 'valor_aporte_inst' => 'Inst. técnico',
        'valor_aporte_esap' => 'ESAP', 'valor_neto' => 'Aporta la entidad', 'valor_empleado' => 'Aporta el empleado', 'resultado' => 'Total',
    ];

    private const string SUELDO = '01';

    /**
     * @param  float  $salario  el mayor, si cambió de cargo en el mes
     * @param  int  $dias  los de sueldo, vacaciones e incapacidad; sin ellos, los del primer pago
     * @param  list<float>  $valores  en el orden de VALORES
     */
    private function __construct(
        public string $documento,
        public string $nombre,
        public string $cargo,
        public string $sector,
        public float $salario,
        public int $dias,
        public array $valores,
    ) {
    }

    /**
     * @param  list<array<string, mixed>>  $filas  de PlanillaReader::filas()
     * @param  array<int, string>  $cargos  de PagoReader::cargos()
     * @return list<self>  en el orden de las filas
     */
    public static function todas(array $filas, array $cargos): array
    {
        $personas = [];
        foreach ($filas as $fila) {
            $personas['d'.$fila['documento']][] = $fila;
        }

        return array_values(array_map(static function (array $suyas) use ($cargos): self {
            $sueldos = array_filter($suyas, static fn (array $fila): bool => $fila['tipo_pago'] === self::SUELDO);

            return new self(
                documento: $suyas[0]['documento'],
                nombre: $suyas[0]['nombre_tercero'],
                cargo: implode(' / ', array_unique(array_filter(array_map(static fn (int $contrato): string => $cargos[$contrato] ?? '', array_column($suyas, 'contrato_id'))))),
                sector: $suyas[0]['sector'],
                salario: (float) max(array_column($suyas, 'salario')),
                dias: $sueldos === [] ? $suyas[0]['dias'] : (int) array_sum(array_column($sueldos, 'dias')),
                valores: self::sumas($suyas),
            );
        }, $personas));
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return list<float>  en el orden de VALORES
     */
    public static function sumas(array $filas): array
    {
        return array_map(static fn (string $campo): float => (float) array_sum(array_column($filas, $campo)), array_keys(self::VALORES));
    }
}
