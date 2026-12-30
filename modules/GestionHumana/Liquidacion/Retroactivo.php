<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

use Modules\GestionHumana\ParametrosNomina\ParametrosNomina;

/**
 * Lo que se debe de una nómina ya liquidada cuando el salario o los auxilios
 * suben después: solo la diferencia, nunca un valor negativo.
 *
 * El salario se compara con el que se pagó, no el valor del renglón: así un
 * peso de redondeo o un valor digitado no se vuelven un retroactivo.
 */
final readonly class Retroactivo
{
    /** pago => [su parámetro, el valor y el tope de los auxilios en VariablesGenerales] */
    private const array PAGOS = [
        '01' => ['sueldo_retroactivo', null, null],
        '04' => ['alimentacion_retroactivo', 'alimentacion', 'base_alimentacion'],
        '05' => ['transporte_retroactivo', 'transporte', 'base_transporte'],
    ];

    /**
     * @param  float  $anterior  el salario con que se pagó; si ya hubo un retroactivo, el de ese
     * @param  int  $periodo  los días del periodo de pago
     */
    public function __construct(private float $anterior, private float $nuevo, private int $periodo)
    {
    }

    /**
     * Con qué variable se paga cada retroactivo.
     *
     * @return array<string, string>  código del pago => código de su retroactivo
     *
     * @throws InvalidLiquidacion si falta alguna en Parámetros de nómina
     */
    public static function variables(ParametrosNomina $parametros): array
    {
        return array_map(static function (array $pago) use ($parametros): string {
            $codigo = $parametros->valores[$pago[0]];

            return $codigo !== '' && $codigo !== '0' ? $codigo : throw InvalidLiquidacion::sinVariable(ParametrosNomina::CAMPOS[$pago[0]][1]);
        }, self::PAGOS);
    }

    public function sueldo(int $dias): float
    {
        return $this->periodo > 0 ? round($this->subio() / $this->periodo * $dias) : 0.0;
    }

    /**
     * Quien con el salario nuevo pasa del tope no recibe más, pero tampoco se
     * le cobra lo que ya recibió.
     *
     * @param  string  $pago  04 o 05
     * @param  array<string, float>  $valores  los de VariablesGenerales
     * @param  float  $pagado  con los retroactivos anteriores
     */
    public function auxilio(string $pago, array $valores, int $dias, float $pagado): float
    {
        [, $valor, $tope] = self::PAGOS[$pago];
        if ($this->periodo <= 0 || $this->nuevo > $valores[$tope]) {
            return 0.0;
        }
        $diferencia = round($valores[$valor] / $this->periodo * $dias) - $pagado;

        return $diferencia > 1 ? $diferencia : 0.0;
    }

    /**
     * Sube en la misma proporción que el salario.
     *
     * @param  float  $pagado  por la incapacidad, sin retroactivos
     * @param  float  $salario  con el que se liquidó la incapacidad
     */
    public function incapacidad(float $pagado, float $salario): float
    {
        return $salario > 0 ? round($pagado / $salario * $this->subio()) : 0.0;
    }

    /** Un salario anterior en cero es un dato que falta, no un aumento. */
    public function subio(): float
    {
        return $this->anterior > 0 ? max(0.0, $this->nuevo - $this->anterior) : 0.0;
    }
}
