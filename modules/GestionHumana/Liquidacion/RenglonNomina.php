<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

/**
 * Un pago de un empleado, con su base y la tarifa de cada aporte; en cero los
 * que no le aplican.
 */
final readonly class RenglonNomina
{
    public const string VACACIONES = '40';

    private const string SUELDO = '01';

    private const int APRENDIZ = 4;

    /**
     * @param  float  $salud  la tarifa completa, empleado y entidad
     * @param  float  $pension  la tarifa completa, empleado y entidad
     * @param  array{ccf: float, sena: float, icbf: float, inst: float, esap: float}  $parafiscales
     */
    public function __construct(
        public Registro $registro,
        public float $salario,
        public float $base,
        public float $baseParafiscal = 0,
        public float $saludEmpleado = 0,
        public float $salud = 0,
        public float $pensionEmpleado = 0,
        public float $pension = 0,
        public bool $aportaFondo = false,
        public bool $tieneArl = false,
        public float $arl = 0,
        public array $parafiscales = ['ccf' => 0, 'sena' => 0, 'icbf' => 0, 'inst' => 0, 'esap' => 0],
    ) {
    }

    /**
     * Desde un renglón de PagosPreliquidacion::personas().
     *
     * El sueldo y las vacaciones cotizan sobre el salario por los días; lo
     * demás, sobre lo pagado. Al aprendiz se le toma al menos el salario
     * mínimo, y sus parafiscales van sobre el mes completo.
     *
     * Un retroactivo trae `salario_anterior` y todo va sobre la diferencia,
     * también los días de vacaciones y de incapacidad: lo demás ya cotizó.
     *
     * @param  array<string, mixed>  $fila
     */
    public static function fromRow(array $fila, float $salarioMinimo): self
    {
        $marcado = static fn (string $campo): bool => ($fila[$campo] ?? '') === 'S';
        $tarifa = static fn (string $campo): float => (float) ($fila[$campo] ?? 0);

        $total = $tarifa('total');
        $esRetroactivo = isset($fila['salario_anterior']);
        $esAprendiz = (int) ($fila['tipo_contrato'] ?? 0) === self::APRENDIZ;
        $salario = $esAprendiz ? max($tarifa('salario'), $salarioMinimo) : $tarifa('salario');
        $porDias = $tarifa('periodo') > 0 ? max(0.0, $salario - $tarifa('salario_anterior')) / $tarifa('periodo') * $tarifa('dias') : 0.0;

        $registro = match (true) {
            (int) ($fila['novedad'] ?? 0) === 2 => Registro::Vacaciones,
            (int) ($fila['novedad'] ?? 0) === 1 => Registro::Incapacidad,
            (string) $fila['tipo'] === self::VACACIONES => Registro::VacacionesPagadas,
            default => Registro::Ordinario,
        };
        $esNovedad = $registro === Registro::Vacaciones || $registro === Registro::Incapacidad;

        $base = match (true) {
            $esNovedad && $marcado('pse') => $porDias,
            $esRetroactivo => $total,
            in_array((string) $fila['tipo'], [self::SUELDO, self::VACACIONES], true) => $porDias,
            default => $total,
        };

        $parafiscales = [];
        foreach (['ccf' => 'pccf', 'sena' => 'psena', 'icbf' => 'picbf', 'inst' => 'pitec', 'esap' => 'pesap'] as $aporte => $marca) {
            $parafiscales[$aporte] = $marcado($esNovedad ? 'pccf' : $marca) ? $tarifa('aporte_'.$aporte) : 0.0;
        }
        $tieneParafiscales = $esNovedad ? $marcado('pccf') : ($marcado('pccf') || $marcado('psena') || $marcado('picbf') || $marcado('pitec') || $marcado('pesap'));

        $saludEmpleado = $marcado('pse') ? $tarifa('salud') : 0.0;
        // Una variable con solo la parte de la entidad marcada también le descuenta al empleado: así venía.
        $pensionEmpleado = $marcado('ppe') || $marcado('ppr') ? $tarifa('pension') : 0.0;

        return new self(
            registro: $registro,
            salario: $salario,
            base: $base,
            baseParafiscal: match (true) {
                ! $tieneParafiscales => 0.0,
                $esNovedad => $porDias,
                $esAprendiz && ! $esRetroactivo => $salario,
                default => $base,
            },
            saludEmpleado: $registro === Registro::Vacaciones ? 0.0 : $saludEmpleado,
            salud: $marcado('psr') ? $tarifa('salud') + $tarifa('salud_empresa') : $saludEmpleado,
            pensionEmpleado: $registro === Registro::Vacaciones ? 0.0 : $pensionEmpleado,
            pension: $marcado('ppr') ? $tarifa('pension') + $tarifa('pension_empresa') : $pensionEmpleado,
            aportaFondo: $marcado('ppe') && $tarifa('pension') > 0,
            tieneArl: $marcado('parl'),
            arl: $marcado('parl') && ! $esNovedad ? $tarifa('arl') : 0.0,
            parafiscales: $parafiscales,
        );
    }

    /** Si su base cuenta para el tope: los parafiscales no lo tienen. */
    public function cotiza(): bool
    {
        return $this->salud > 0 || $this->pension > 0 || $this->tieneArl;
    }
}
