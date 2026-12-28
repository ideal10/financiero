<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CodigoNotaBancaria;

use Modules\Tesoreria\CodigoNotaBancaria\CodigoNotaParametrizacion;
use Modules\Tesoreria\CodigoNotaBancaria\ConfiguracionNota;
use Modules\Tesoreria\CodigoNotaBancaria\TipoCodigo;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use PHPUnit\Framework\TestCase;

final class CodigoNotaParametrizacionTest extends TestCase
{
    public function test_lo_que_esta_completo_no_tiene_anomalias(): void
    {
        $this->assertSame([], self::diagnose(TipoCodigo::Gasto, new ConfiguracionNota('2022', '01'), ['01' => '5120', '02' => '']));
        $this->assertSame([], self::diagnose(TipoCodigo::Ingreso, new ConfiguracionNota('2022', '04', '1.9', '1.2.1')));
        $this->assertSame([], self::diagnose(TipoCodigo::Ingreso, new ConfiguracionNota('2022', '04', '1.1.01', '1.2.1', 'C-1'), classified: true));
    }

    public function test_sin_concepto_o_con_uno_sin_cuenta_no_se_puede_usar(): void
    {
        $this->assertSame(['Sin concepto contable!'], self::diagnose(TipoCodigo::Gasto, null));
        $this->assertSame(['Sin concepto contable!'], self::diagnose(TipoCodigo::Gasto, new ConfiguracionNota('2022', '')));
        $this->assertSame(['Concepto sin cuenta contable!'], self::diagnose(TipoCodigo::Gasto, new ConfiguracionNota('2022', '10'), ['01' => '', '02' => '']));
        $this->assertSame(['Concepto que no existe!'], self::diagnose(TipoCodigo::Gasto, new ConfiguracionNota('2022', '55'), ['01' => ''], conceptExists: false));
    }

    public function test_un_gasto_con_rubro_se_sumaria_al_recaudo(): void
    {
        $this->assertSame(['Gasto con rubro de ingresos!'], self::diagnose(TipoCodigo::Gasto, new ConfiguracionNota('2022', '01', '1.9', '1.2.1'), ['01' => '5120']));
    }

    public function test_un_rubro_incompleto_o_que_ya_no_existe_es_error(): void
    {
        $this->assertSame(['Rubro sin fuente!'], self::diagnose(TipoCodigo::Ingreso, new ConfiguracionNota('2022', '04', '1.9')));
        $this->assertSame(['Sin cuenta clasificadora!'], self::diagnose(TipoCodigo::Ingreso, new ConfiguracionNota('2022', '04', '1.1.01', '1.2.1'), classified: true));
        $this->assertSame(['Rubro no habilitado!', 'Fuente que no existe!'], self::diagnose(TipoCodigo::Ingreso, new ConfiguracionNota('2022', '04', '7.7', '9'), enabled: false, sourceExists: false));
    }

    public function test_un_ingreso_sin_rubro_solo_avisa(): void
    {
        $this->assertSame(['No entra al presupuesto'], self::diagnose(TipoCodigo::Ingreso, new ConfiguracionNota('2022', '08'), ['01' => '2407']));
    }

    public function test_avisa_si_entra_al_presupuesto_y_su_cuenta_no_es_de_ingresos(): void
    {
        foreach (['2407', '5802'] as $account) {
            $this->assertSame(['Contabilidad y presupuesto no coinciden'], self::diagnose(TipoCodigo::Ingreso, new ConfiguracionNota('2022', '08', '1.9', '1.2.1'), ['01' => $account]));
        }
    }

    /**
     * @param  array<string, string>  $accounts
     * @return list<string>  el tipo de cada una, con "!" si es error
     */
    private static function diagnose(TipoCodigo $type, ?ConfiguracionNota $settings, array $accounts = ['01' => '4802'], bool $conceptExists = true, bool $enabled = true, bool $classified = false, bool $sourceExists = true): array
    {
        return array_map(
            static fn (Anomalia $anomalia): string => $anomalia->tipo.($anomalia->isError ? '!' : ''),
            CodigoNotaParametrizacion::diagnose($type, $settings, $conceptExists, $accounts, $enabled, $classified, $sourceExists),
        );
    }
}
