<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ParametrosRubro;

use Modules\Presupuesto\ParametrosRubro\InvalidParametrosRubro;
use Modules\Presupuesto\ParametrosRubro\ParametrosRubro;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ParametrosRubroTest extends TestCase
{
    /**
     * Lo que envía la pantalla, con todas las partes prendidas salvo las de
     * `$apagadas` ("clase.parte").
     *
     * @param  list<string>  $apagadas
     * @return array<string, mixed>
     */
    public static function envio(array $apagadas = [], string $usaMeta = '1'): array
    {
        $clases = [];
        foreach (ParametrosRubro::PARTES as $clase => $partes) {
            foreach (array_keys($partes) as $parte) {
                $clases[$clase][$parte] = in_array("{$clase}.{$parte}", $apagadas, true) ? '0' : '1';
            }
        }

        return ['usa_meta' => $usaMeta, 'clases' => $clases];
    }

    public function test_lee_lo_que_envia_la_pantalla(): void
    {
        $parametros = ParametrosRubro::fromInput(self::envio(['ingreso.dependencia', 'inversion.meta'], '0'));

        $this->assertFalse($parametros->usaMeta);
        $this->assertFalse($parametros->clases['ingreso']['dependencia']);
        $this->assertTrue($parametros->clases['funcionamiento']['dependencia']);
        $this->assertSame(array_keys(ParametrosRubro::PARTES['inversion']), array_keys($parametros->clases['inversion']));
        $this->assertSame('No', $parametros->campos()['Inversión: Meta']);
        $this->assertSame('Sí', $parametros->campos()['Ingresos: Cuenta presupuestal']);
    }

    /**
     * @param  list<string>  $apagadas
     */
    #[DataProvider('invalidos')]
    public function test_rechaza_un_codigo_que_no_identifica_el_rubro(array $apagadas, string $mensaje): void
    {
        $this->expectException(InvalidParametrosRubro::class);
        $this->expectExceptionMessage($mensaje);

        ParametrosRubro::fromInput(self::envio($apagadas));
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function invalidos(): iterable
    {
        yield 'ingresos sin cuenta' => [['ingreso.cuenta'], 'El rubro de ingresos debe llevar la cuenta'];
        yield 'funcionamiento sin cuenta' => [['funcionamiento.cuenta'], 'El rubro de funcionamiento debe llevar la cuenta'];
        yield 'inversión sin indicador ni BPIN' => [['inversion.indicador', 'inversion.subprograma', 'inversion.bpin'], 'el indicador o el BPIN'];
        yield 'subprograma sin indicador' => [['inversion.indicador'], 'El subprograma va dentro del indicador'];
    }

    public function test_una_parte_que_no_llega_o_no_es_0_ni_1_no_se_toma_como_apagada(): void
    {
        $sinParte = self::envio();
        unset($sinParte['clases']['ingreso']['fuente']);
        $rara = self::envio();
        $rara['clases']['inversion']['meta'] = 'on';

        foreach ([[], $sinParte, $rara, ['usa_meta' => ['1']] + self::envio()] as $envio) {
            try {
                ParametrosRubro::fromInput($envio);
                $this->fail('Se esperaba InvalidParametrosRubro.');
            } catch (InvalidParametrosRubro $error) {
                $this->assertStringContainsString('incompleta', $error->getMessage());
            }
        }
    }
}
