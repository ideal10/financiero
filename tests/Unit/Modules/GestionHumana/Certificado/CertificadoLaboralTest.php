<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Certificado;

use App\Pdf\Issuer;
use Modules\GestionHumana\Certificado\CertificadoLaboral;
use Modules\GestionHumana\Certificado\CertificadoLaboralPdf;
use Modules\GestionHumana\Certificado\InvalidCertificado;
use Modules\GestionHumana\Contrato\TipoContrato;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CertificadoLaboralTest extends TestCase
{
    public function test_certifica_a_quien_sigue_vinculado(): void
    {
        $this->assertSame([
            'ANA PEREZ, con cédula de ciudadanía 123, está al servicio de esta entidad desde el 2 de enero de 2024, como empleado público.',
            'Su cargo actual es Secretaria, en DESPACHO.',
            'Su asignación básica mensual es de $2,500,000.',
        ], $this->certificado()->con(true, '', '')->parrafos());
    }

    /** Sin pedirlo, el salario no sale. */
    public function test_certifica_a_quien_se_retiro_sin_el_salario(): void
    {
        $this->assertSame([
            'ANA PEREZ, con cédula de ciudadanía 123, estuvo al servicio de esta entidad desde el 2 de enero de 2024 hasta el 30 de septiembre de 2026, como empleado público.',
            'Su último cargo fue Secretaria, en DESPACHO.',
        ], $this->certificado(retiro: '2026-09-30')->con(false, '', '')->parrafos());
    }

    #[DataProvider('vinculos')]
    public function test_dice_el_vinculo(TipoVinculacion $vinculacion, TipoContrato $tipo, string $vinculo, string $salario): void
    {
        $parrafos = $this->certificado($vinculacion, $tipo)->parrafos();

        $this->assertStringEndsWith($vinculo.'.', $parrafos[0]);
        $this->assertStringStartsWith($salario, $parrafos[2]);
    }

    /** @return iterable<string, array{TipoVinculacion, TipoContrato, string, string}> */
    public static function vinculos(): iterable
    {
        yield 'trabajador oficial' => [TipoVinculacion::TrabajadorOficial, TipoContrato::Fijo, 'como trabajador oficial, con contrato de trabajo a término fijo', 'Su asignación básica'];
        yield 'alcalde' => [TipoVinculacion::EleccionPopular, TipoContrato::NoAplica, 'por elección popular', 'Su asignación básica'];
        yield 'aprendiz' => [TipoVinculacion::Aprendiz, TipoContrato::Aprendizaje, 'con contrato de aprendizaje', 'Su apoyo de sostenimiento'];
    }

    /** El PDF numera las funciones: se quita la numeración con que se pegaron. */
    public function test_ordena_lo_que_se_escribe(): void
    {
        $certificado = $this->certificado()->con(false, "  Banco \n Agrario ", "1. Atender al público\r\n\r\n- Llevar el archivo\n2024 es el año base");

        $this->assertSame('Banco Agrario', $certificado->dirigidoA);
        $this->assertSame(['Atender al público', 'Llevar el archivo', '2024 es el año base'], $certificado->funciones);
    }

    public function test_no_certifica_un_salario_en_cero(): void
    {
        $this->assertNull($this->certificado(salario: 0.0)->con(false, '', '')->salario);
        $this->expectException(InvalidCertificado::class);
        $this->certificado(salario: 0.0)->con(true, '', '');
    }

    public function test_rechaza_textos_muy_largos(): void
    {
        $this->expectException(InvalidCertificado::class);
        $this->certificado()->con(false, str_repeat('a', 201), '');
    }

    public function test_el_pdf_ocupa_una_pagina_y_sigue_en_otra_si_hay_muchas_funciones(): void
    {
        $entidad = new Issuer('ALCALDIA DE PRUEBA', '800');
        $pdf = new CertificadoLaboralPdf($entidad, $this->certificado()->conNumero(7));
        $this->assertSame(1, $pdf->render()->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));

        $largo = $this->certificado()->con(true, 'Banco', implode("\n", array_fill(0, 60, 'Atender al público y llevar el archivo')));
        $this->assertGreaterThan(1, (new CertificadoLaboralPdf($entidad, $largo))->render()->getNumPages());
    }

    private function certificado(TipoVinculacion $vinculacion = TipoVinculacion::EmpleadoPublico, TipoContrato $tipo = TipoContrato::NoAplica, ?string $retiro = null, float $salario = 2_500_000.0): CertificadoLaboral
    {
        return new CertificadoLaboral(0, 5, '2026-12-30', 'ANA PEREZ', 'cédula de ciudadanía 123', $vinculacion, $tipo, 9, 'Secretaria', 'DESPACHO', '2024-01-02', $retiro, $salario);
    }
}
