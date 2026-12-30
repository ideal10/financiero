<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\VariablesGenerales;

use Modules\GestionHumana\VariablesGenerales\InvalidVariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VariablesGeneralesTest extends TestCase
{
    private const array ENTRADA = [
        'vigencia' => '2027', 'uvt' => '55673', 'salario' => '1900000.50', 'transporte' => '290000', 'base_transporte' => '3800001',
        'alimentacion' => '', 'base_alimentacion' => '7', 'base_fondo' => '8', 'tope_bonificacion' => '9', 'bonificacion_menor' => '53.5', 'dias_recreacion' => '2', 'horas_mensuales' => '190',
        'arl' => '1', 'icbf' => '2', 'sena' => '3', 'inst' => '4', 'ccf' => '5', 'esap' => '6',
    ];

    public function test_cada_campo_va_a_su_columna_sin_importar_el_orden_en_que_llega(): void
    {
        $esperada = [
            'vigencia' => '2027', 'horas_mensuales' => 190, 'uvt' => 55673.0, 'salario' => 1900000.5, 'transporte' => 290000.0, 'btransporte' => 3800001.0,
            'alimentacion' => 0.0, 'balimentacion' => 7.0, 'bfsol' => 8.0, 'tope_bonificacion' => 9.0, 'bonificacion_menor' => 53.5, 'bonificacion_mayor' => 0.0, 'dias_recreacion' => 2.0,
            'indiceinca' => '1', 'icbf' => '2', 'sena' => '3', 'iti' => '4', 'cajas' => '5', 'esap' => '6',
        ];

        $this->assertSame($esperada, VariablesGenerales::fromInput(array_reverse(self::ENTRADA, true))->toRow());
        $this->assertSame($esperada, VariablesGenerales::fromRow((object) $esperada)->toRow());
    }

    #[DataProvider('invalidas')]
    public function test_lo_que_no_sirve_dice_en_que_campo(string $campo, mixed $valor, string $mensaje): void
    {
        try {
            VariablesGenerales::fromInput([$campo => $valor] + self::ENTRADA);
            $this->fail('Se aceptó.');
        } catch (InvalidVariablesGenerales $error) {
            $this->assertSame([$campo, $mensaje], [$error->campo, $error->getMessage()]);
        }
    }

    /**
     * @return iterable<string, array{string, mixed, string}>
     */
    public static function invalidas(): iterable
    {
        $numero = 'escriba un número sin signo, con dos decimales como máximo.';

        yield 'vigencia corta' => ['vigencia', '27', 'Escriba la vigencia con cuatro cifras.'];
        yield 'vigencia con SQL' => ['vigencia', '2027 OR 1', 'Escriba la vigencia con cuatro cifras.'];
        yield 'negativo' => ['transporte', '-1', "Auxilio de transporte: {$numero}"];
        yield 'no es un número' => ['base_fondo', '1e9', "Base del fondo de solidaridad: {$numero}"];
        yield 'más de cien por ciento' => ['bonificacion_mayor', '100.01', 'Bonificación por servicios desde el tope: no puede pasar de 100 %.'];
        yield 'medio día' => ['dias_recreacion', '2.5', 'Días de la bonificación de recreación: escriba un número entero de 0 a 30.'];
        yield 'más de un mes' => ['dias_recreacion', '31', 'Días de la bonificación de recreación: escriba un número entero de 0 a 30.'];
        yield 'arreglo' => ['uvt', ['1'], 'UVT: debe ser mayor que cero.'];
        yield 'sin salario' => ['salario', '0', 'Salario mínimo: debe ser mayor que cero.'];
        foreach (['' => 'sin horas', '0' => 'cero horas', '241' => 'más de 240 horas', '19.5' => 'horas con decimales'] as $horas => $caso) {
            yield $caso => ['horas_mensuales', (string) $horas, 'Horas mensuales: escriba un número entero de 1 a 240.'];
        }
        yield 'sin tercero' => ['ccf', ' ', 'Caja de compensación: escoja el tercero.'];
    }
}
