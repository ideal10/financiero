<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use Illuminate\Database\Connection;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\Certificado;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\CertificadoPdf;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\CertificadoRepository;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\InvalidCertificado;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\OrigenCertificado;
use Modules\Contabilidad\ExogenaTesoreria\Certificado\TopeUvt;
use PHPUnit\Framework\TestCase;

final class CertificadoTest extends TestCase
{
    use ContribuyenteTables;

    public function test_documents_that_compare_equal_are_one_third_party(): void
    {
        $certificate = $this->certificate($this->seeded());

        $this->assertSame(
            [['documento' => '123', 'nombre' => 'Ana Roa'], ['documento' => '456', 'nombre' => 'Empresa SAS']],
            $certificate->terceros(OrigenCertificado::Formato2276, '1'),
        );
        $data = $certificate->of(OrigenCertificado::Formato2276, '1', '123');
        $this->assertSame(['101' => '300', '108' => '50'], array_column($data['tercero']['columnas_ingresos'], 'valor', 'codigo'));
        $this->assertSame('2025', $data['vigencia']);
        $this->assertSame('800', $data['retenedor']['nit']);
        $this->assertSame('6', $data['retenedor']['dv'], 'worked out from the NIT, not read from sigla');
    }

    public function test_contributions_add_the_approved_payrolls_of_the_year(): void
    {
        $data = $this->certificate($this->seeded())->of(OrigenCertificado::Formato2276, '1', '123');

        $this->assertSame(['119' => '10'], array_column($data['tercero']['columnas_aportes'], 'valor', 'codigo'));
    }

    public function test_the_1001_takes_its_columns_from_the_concepts_of_the_whole_run(): void
    {
        $db = $this->seeded();
        $db->insert("INSERT INTO exogena_cab VALUES (7, 2025, 'x', 'S')");
        $db->insert("INSERT INTO exogena_det VALUES (7, '5001', '123', 10), (7, '108', '456', 20)");
        $db->insert("INSERT INTO contexogenaconceptos VALUES ('5001', '1001', 'Salarios', 'S'), ('5001', '1009', 'Otro', 'S')");

        $data = $this->certificate($db)->of(OrigenCertificado::Formato1001, '7', '123');

        $this->assertSame(['5001', '2276', '108'], array_column($data['tercero']['columnas_ingresos'], 'codigo'));
    }

    public function test_a_third_party_outside_the_run_is_refused(): void
    {
        $this->expectException(InvalidCertificado::class);

        $this->certificate($this->seeded())->of(OrigenCertificado::Formato2276, '1', '999');
    }

    public function test_the_pdf_is_form_220_of_the_year(): void
    {
        $data = $this->certificate($this->seeded())->of(OrigenCertificado::Formato2276, '1', '123');

        $pdf = CertificadoPdf::build($data, '2026-12-28', dirname(__DIR__, 5).'/imagenes/logo-dian-220.png');

        $this->assertSame('Formulario_220_2025.pdf', CertificadoPdf::fileName($data['vigencia']));
        $this->assertStringStartsWith('%PDF', $pdf->Output('x.pdf', 'S'));
    }

    public function test_the_limits_in_uvt_are_those_of_the_year(): void
    {
        $this->assertSame('4.500 UVT ($171.018.000)', TopeUvt::label(4500, '2022'));
        $this->assertSame('1.400 UVT ($69.719.000)', TopeUvt::label(1400, '2025'));
        $this->assertSame('1.400 UVT', TopeUvt::label(1400, '2030'));
    }

    private function certificate(Connection $db): Certificado
    {
        return new Certificado(new CertificadoRepository($db));
    }

    private function seeded(): Connection
    {
        $db = $this->db();
        $db->insert("INSERT INTO terceros (cedulanit, tipodoc, persona, apellido1, nombre1, razonsocial) VALUES ('123', '13', 2, 'Roa', 'Ana', NULL), ('456', '31', 1, NULL, NULL, 'Empresa SAS')");
        $db->insert("INSERT INTO exogena_cab_2276 VALUES (1, 2025, 'Anual', 'S')");
        $db->insert("INSERT INTO exogena_det_2276 VALUES (1, '101', '123', 100), (1, '101', '123', 200), (1, '108', '123 ', 50), (1, '101', '456', 1)");
        $db->insert("INSERT INTO contcodigosinternos VALUES ('101', 'Salarios', 'S'), ('108', 'Prestaciones', 'S'), ('119', 'Aportes por salud', 'S')");
        $db->insert("INSERT INTO humnomina VALUES (1, 2025, 'P'), (2, 2025, 'N'), (3, 2024, 'P'), (4, 2025, 'S')");
        $db->insert("INSERT INTO humnomina_det VALUES (1, '123', 10, 0, 0), (2, '123', 20, 0, 0), (3, '123', 40, 0, 0), (4, '123', 80, 0, 0)");

        return $db;
    }
}
