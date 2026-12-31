<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametroEstadoFinanciero;

/**
 * Los estados financieros cuyas cuentas se clasifican; el valor es su
 * `param_cuentas_reporte.tipo_reporte`.
 */
enum EstadoFinanciero: string
{
    case SituacionFinanciera = 'situacion_financiera';
    case Resultados = 'resultados';

    /** El de la ruta, que no distingue mayúsculas. */
    public static function fromRuta(string $ruta): ?self
    {
        return self::tryFrom(str_replace('-', '_', strtolower($ruta)));
    }

    public function ruta(): string
    {
        return str_replace('_', '-', $this->value);
    }

    public function titulo(): string
    {
        return match ($this) {
            self::SituacionFinanciera => 'Cuentas del estado de situación financiera',
            self::Resultados => 'Cuentas del estado de resultados',
        };
    }

    /**
     * Dónde puede ir una cuenta: la columna de `param_cuentas_reporte` y su
     * nombre. Va en una sola.
     *
     * @return array<string, string>
     */
    public function clases(): array
    {
        return match ($this) {
            self::SituacionFinanciera => ['corriente' => 'Corriente', 'no_corriente' => 'No corriente'],
            self::Resultados => [
                'ingresos_operacionales' => 'Ingresos operacionales',
                'costos_venta' => 'Costos de venta',
                'gastos_operacionales' => 'Gastos operacionales',
                'ingresos_no_operacionales' => 'Ingresos no operacionales',
                'gastos_no_operacionales' => 'Gastos no operacionales',
            ],
        };
    }

    /**
     * La primera cifra de sus cuentas.
     *
     * @return list<string>
     */
    public function comienzos(): array
    {
        return match ($this) {
            self::SituacionFinanciera => ['1', '2'],
            self::Resultados => ['4', '5', '6'],
        };
    }

    /** Las cifras de las cuentas que se clasifican; las de menos las agrupan. */
    public function cifras(): int
    {
        return match ($this) {
            self::SituacionFinanciera => 6,
            self::Resultados => 4,
        };
    }
}
