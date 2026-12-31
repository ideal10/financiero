<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\ContratoIdeal10;

use Modules\Contratacion\ContratoIdeal10\VigenciaContratoIdeal10;
use Modules\Contratacion\ReporteContratos\ContratoReportado;
use Modules\Contratacion\ReporteContratos\RegistroLeido;
use Modules\Contratacion\Seguimiento\ContratoSeguido;
use Modules\Contratacion\Seguimiento\HistorialNovedades;
use Modules\Contratacion\Seguimiento\Novedad;
use Modules\Contratacion\Seguimiento\TipoNovedad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VigenciaContratoIdeal10Test extends TestCase
{
    private const string HOY = '2026-12-10';

    #[DataProvider('vencimientos')]
    public function test_avisa_desde_quince_dias_antes(string $terminacion, ?string $mensaje): void
    {
        $aviso = $this->aviso($this->contrato('2026-01-20', $terminacion));

        $this->assertSame($mensaje, $aviso['message'] ?? null);
        if ($aviso !== null) {
            $this->assertSame(['info', true], [$aviso['tone'], $aviso['dismissible']]);
        }
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function vencimientos(): array
    {
        return [
            'sin fecha' => ['', null],
            '16 días' => ['2026-12-26', null],
            '15 días' => ['2026-12-25', 'El contrato con Ideal 10 vence el 25/12/2026 (faltan 15 días)'],
            'mañana' => ['2026-12-11', 'El contrato con Ideal 10 vence mañana'],
            'hoy' => ['2026-12-10', 'El contrato con Ideal 10 vence hoy'],
        ];
    }

    public function test_el_detalle_dice_cual_contrato_vence(): void
    {
        $this->assertSame("Contrato 084, del 20/01/2026 al 20/12/2026.\nSi ya tiene la prórroga o el contrato nuevo, por favor regístrelo en Presupuesto > Registro de contratos.", $this->aviso($this->contrato('2026-01-20', '2026-12-20'))['details'] ?? '');
    }

    public function test_sin_contrato_activo_la_franja_no_se_cierra(): void
    {
        $this->assertSame(
            ['tone' => 'danger', 'message' => 'Sin contrato activo con Ideal 10', 'title' => 'El último terminó el 09/12/2026',
                'details' => "El último terminó el 09/12/2026.\nPor favor, registre el contrato vigente en Presupuesto > Registro de contratos.", 'dismissible' => false],
            $this->aviso($this->contrato('2026-01-20', '2026-06-30'), $this->contrato('2026-07-01', '2026-12-09')),
        );
        $this->assertSame('No hay ninguno vigente en el registro de contratos', $this->aviso()['title'] ?? '');
        $this->assertSame('El próximo inicia el 15/12/2026', $this->aviso($this->contrato('2026-12-15', '2027-06-30'))['title'] ?? '');
    }

    public function test_un_acto_administrativo_no_es_un_contrato(): void
    {
        $this->assertSame('danger', $this->aviso($this->contrato('2026-01-20', '2027-06-30', numero: '', tipoDocumento: 2))['tone'] ?? '');
    }

    public function test_el_contrato_que_sigue_quita_el_aviso_si_no_deja_dias_en_medio(): void
    {
        $actual = $this->contrato('2026-01-20', '2026-12-20');

        $this->assertNull($this->aviso($actual, $this->contrato('2026-12-21', '2027-06-30')));
        $this->assertNull($this->aviso($actual, $this->contrato('2026-12-21', '')));
        $this->assertStringContainsString('20/12/2026', $this->aviso($actual, $this->contrato('2026-12-22', '2027-06-30'))['message'] ?? '');
    }

    public function test_cuentan_las_novedades(): void
    {
        $con = fn (Novedad ...$novedades): ?string => $this->aviso($this->contrato('2026-01-20', '2026-12-20', array_values($novedades)))['tone'] ?? null;

        $this->assertNull($con(new Novedad(TipoNovedad::Prorroga, '2026-12-01', hasta: '2027-03-31')));
        $this->assertSame('info', $con(new Novedad(TipoNovedad::Suspension, '2026-12-01', hasta: '2026-12-15')), 'Suspendido sigue activo.');
        $this->assertSame('danger', $con(new Novedad(TipoNovedad::Terminacion, '2026-11-30')));
        $this->assertSame('danger', $con(new Novedad(TipoNovedad::Liquidacion, '2026-12-01')));
    }

    public function test_reconoce_el_nit_de_ideal_10(): void
    {
        foreach (['900633164', '900633164-0', '900.633.164 - 0'] as $nit) {
            $this->assertTrue(VigenciaContratoIdeal10::esIdeal10($nit), $nit);
        }
        foreach (['', '800098205', '9006331641'] as $nit) {
            $this->assertFalse(VigenciaContratoIdeal10::esIdeal10($nit), $nit);
        }
    }

    /**
     * @return array{tone: string, message: string, title: string, details: string, dismissible: bool}|null
     */
    private function aviso(ContratoSeguido ...$contratos): ?array
    {
        return (new VigenciaContratoIdeal10(array_values($contratos), self::HOY))->aviso();
    }

    /**
     * @param  list<Novedad>  $novedades
     */
    private function contrato(string $inicio, string $terminacion, array $novedades = [], string $numero = '084', int $tipoDocumento = 1): ContratoSeguido
    {
        $registro = new RegistroLeido(1, '2026', '1', $numero, $inicio, '10', VigenciaContratoIdeal10::NIT, 'IDEAL 10 SAS', 'Soporte', 1000.0, $inicio, $terminacion, tipoDocumento: $tipoDocumento);

        return new ContratoSeguido(new ContratoReportado($registro, [], [], [], self::HOY), new HistorialNovedades($novedades));
    }
}
