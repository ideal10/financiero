<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\CertificadoContratos;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Contratacion\CertificadoContratos\CertificadoContratos;
use Modules\Contratacion\CertificadoContratos\CertificadoContratosPdf;
use Modules\Contratacion\CertificadoContratos\Contratista;
use Modules\Contratacion\CertificadoContratos\ContratoCertificado;
use Modules\Contratacion\CertificadoContratos\FiltrosCertificado;
use Modules\Contratacion\CertificadoContratos\InvalidCertificadoContratos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CertificadoContratosTest extends TestCase
{
    private const array FILTROS = ['documento' => ' 123 ', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31'];

    public function test_sin_una_fecha_de_expedicion_valida_vale_hoy(): void
    {
        $this->assertEquals(new FiltrosCertificado('123', '2026-01-01', '2026-12-31', '2026-06-01'), FiltrosCertificado::desde(self::FILTROS, '2026-06-01'));
        $this->assertSame('2026-06-01', FiltrosCertificado::desde(['fecha_expedicion' => '2026-02-30'] + self::FILTROS, '2026-06-01')->fechaExpedicion);
        $this->assertSame('2026-03-05', FiltrosCertificado::desde(['fecha_expedicion' => '2026-03-05'] + self::FILTROS, '2026-06-01')->fechaExpedicion);
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('filtrosNoValidos')]
    public function test_dice_que_filtro_falta(array $cambios, string $mensaje): void
    {
        $this->expectException(InvalidCertificadoContratos::class);
        $this->expectExceptionMessage($mensaje);
        FiltrosCertificado::desde($cambios + self::FILTROS, '2026-06-01');
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function filtrosNoValidos(): iterable
    {
        yield 'sin tercero' => [['documento' => ' '], 'Escoja el tercero'];
        yield 'un arreglo' => [['documento' => ['123']], 'Escoja el tercero'];
        yield 'sin fecha' => [['fecha_inicial' => ''], 'una fecha final válidas'];
        yield 'día que no existe' => [['fecha_final' => '2026-02-30'], 'una fecha final válidas'];
        yield 'al revés' => [['fecha_inicial' => '2027-01-01'], 'no puede ser mayor'];
    }

    public function test_nombra_al_contratista_por_su_documento(): void
    {
        $this->assertSame('la cc número 1,234,567', (new Contratista('1234567', 'ANA', 13, 'Cedula', '9'))->identificacion());
        $this->assertSame('el NIT número 900,123,456-7', (new Contratista('900123456', 'SAS', 31, 'Nit', '7'))->identificacion());
        $this->assertSame('el Pasaporte número AB12', (new Contratista('AB12', 'ANA', 41))->identificacion());
        $this->assertSame(['Permiso especial', 'cc'], [(new Contratista('1', 'ANA', 99, 'Permiso especial'))->sigla(), (new Contratista('1', 'ANA', 0))->sigla()]);
    }

    public function test_el_estado_es_el_de_la_fecha_de_expedicion(): void
    {
        $estado = static fn (float $pagado, ?string $terminacion): string => self::contrato(pagado: $pagado, terminacion: $terminacion)->estado();

        $this->assertSame('En ejecución', $estado(0, '2026-06-01'), 'El día en que termina todavía está en ejecución.');
        $this->assertSame('Finalizado', $estado(0, '2026-05-31'));
        $this->assertSame('Finalizado', $estado(1000, '2026-12-31'), 'Pagado del todo.');
        $this->assertSame('En ejecución', $estado(999.94, null));
        $this->assertSame([33.33, 0.0], [self::contrato(pagado: 333.33)->ejecucion(), self::contrato(valor: 0, pagado: 5)->ejecucion()]);
    }

    public function test_etiqueta_tipo_y_valor_en_letras(): void
    {
        $this->assertSame(['2026 - 045 de 2026', '2026 - 7 de 2026'], [self::contrato()->etiqueta(), self::contrato(contrato: '')->etiqueta()]);
        $this->assertSame(['Prestación de servicios profesionales', 'Acto administrativo', 'No especificado'], [self::contrato()->tipo(), self::contrato(tipo: 0, documento: 2)->tipo(), self::contrato(tipo: 0)->tipo()]);
        $this->assertSame('diez millones veinte mil pesos (10,020,000.00)', self::contrato(valor: 10_020_000)->valorEnLetras());
        $this->assertSame('mil pesos con un centavo (1,000.01)', self::contrato(valor: 1000.01)->valorEnLetras());
        $this->assertSame('un millón de pesos con veintiún centavos (1,000,000.21)', self::contrato(valor: 1_000_000.21)->valorEnLetras());
    }

    public function test_el_pdf_sale_con_y_sin_firmante_y_sigue_en_otra_pagina(): void
    {
        $certificado = static fn (int $cuantos): CertificadoContratos => new CertificadoContratos(
            new FiltrosCertificado('123', '2026-01-01', '2026-12-31', '2026-06-01'),
            new Contratista('123', 'ANA PEREZ', 13),
            array_fill(0, $cuantos, self::contrato()),
        );
        $entidad = new Issuer('MUNICIPIO DE PRUEBA', '800');

        $this->assertSame([2000.0, 'certificado_contratos_123.pdf'], [$certificado(2)->total(), $certificado(2)->nombreArchivo()]);
        $this->assertSame(1, (new CertificadoContratosPdf($entidad, $certificado(1)))->render()->getNumPages());
        $largo = (new CertificadoContratosPdf($entidad, $certificado(12), new Signatory('Luis', 'Técnico'), 'META', 'LUIS'))->render();
        $this->assertGreaterThan(1, $largo->getNumPages());
        $this->assertStringStartsWith('%PDF-', $largo->Output('', 'S'));
    }

    public function test_el_pdf_lleva_las_funciones_solo_si_se_piden(): void
    {
        $contrato = new ContratoCertificado(1, '2026', '7', '045', 'PRESTAR SERVICIOS', 4, 1, 1000, 0, '2026-01-10', null, '2026-06-01', array_fill(0, 90, 'Atender al público y llevar el archivo'));
        $certificado = new CertificadoContratos(new FiltrosCertificado('123', '2026-01-01', '2026-12-31', '2026-06-01'), new Contratista('123', 'ANA PEREZ', 13), [$contrato]);
        $paginas = static fn (bool $conFunciones): int => (new CertificadoContratosPdf(new Issuer('MUNICIPIO DE PRUEBA', '800'), $certificado, conFunciones: $conFunciones))->render()->getNumPages();

        $this->assertSame(1, $paginas(false));
        $this->assertGreaterThan(1, $paginas(true));
    }

    private static function contrato(string $contrato = '045', int $tipo = 4, int $documento = 1, float $valor = 1000, float $pagado = 0, ?string $terminacion = '2026-12-31'): ContratoCertificado
    {
        return new ContratoCertificado(1, '2026', '7', $contrato, 'PRESTAR SERVICIOS', $tipo, $documento, $valor, $pagado, '2026-01-10', $terminacion, '2026-06-01');
    }
}
