<?php

declare(strict_types=1);

namespace Tests\Unit\Inventory\Procurement;

use App\Budget\Signatory;
use App\Inventory\Procurement\ProcurementPlanCertificateRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ProcurementPlanCertificateRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_reads_a_certificate_with_its_plan_entry_and_products(): void
    {
        $con = $this->database();

        $certificate = (new ProcurementPlanCertificateRepository($con))->certificate(7);

        $this->assertNotNull($certificate);
        $this->assertSame(['12', '2026', '14/01/2026', 'S', '4'], [$certificate->number, $certificate->fiscalYear, $certificate->date, $certificate->status, $certificate->planCode]);
        $this->assertSame('Asesoría presupuestal', $certificate->planDescription);
        $this->assertSame([32469333.0, 1500000.5], [$certificate->planValue, $certificate->requestedValue]);
        $this->assertSame(['Contratación directa', 'Recursos propios', 'Marzo', '3 meses y 15 días', 'JUAN PÉREZ SECRETARÍA DE HACIENDA'], [
            $certificate->procurementMethod,
            $certificate->fundingSource,
            $certificate->contractingMonth,
            $certificate->duration,
            $certificate->responsible,
        ]);
        $this->assertSame([
            ['code' => '80111600', 'name' => 'Servicios de personal temporal', 'entersWarehouse' => false],
            ['code' => '44121700', 'name' => 'Instrumentos de escritura', 'entersWarehouse' => true],
        ], $certificate->products);
        $this->assertEquals(new Signatory('JOSE RICARDO MORALES', 'ALMACENISTA MUNICIPAL'), $certificate->authorizer);
        $this->assertFalse($certificate->isVoided());
    }

    public function test_a_missing_certificate_reads_as_null(): void
    {
        $this->assertNull((new ProcurementPlanCertificateRepository($this->database()))->certificate(99));
    }

    public function test_a_certificate_without_its_plan_entry_or_authorizer_prints_blanks(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM contraplancompras');
        $con->query('DELETE FROM firmaspdf_det');

        $certificate = (new ProcurementPlanCertificateRepository($con))->certificate(7);

        $this->assertNotNull($certificate);
        $this->assertSame(['', '', '', '0 meses y 0 días', 0.0], [$certificate->planDescription, $certificate->procurementMethod, $certificate->contractingMonth, $certificate->duration, $certificate->planValue]);
        $this->assertEquals(new Signatory('', ''), $certificate->authorizer);
    }

    /**
     * The tables the repository reads, with the columns it uses, and one
     * certificate (id 7, number 12) on plan entry 4.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE inve_certificado_paa (id INT, vigencia VARCHAR(4), codigo INT, codigo_paa INT, fecha DATE, descripcion TEXT, valor_solicitado DOUBLE, estado CHAR(1))',
            'CREATE TABLE inve_certificado_paa_det (id INT AUTO_INCREMENT PRIMARY KEY, certificado_id INT, codigo_aprobado INT, nombre VARCHAR(500), ingresa_almacen TINYINT(1))',
            'CREATE TABLE contraplancompras (codplan VARCHAR(11), vigencia VARCHAR(4), descripcion VARCHAR(800), fechaestinicio DATE, duracionest VARCHAR(20), dias INT, modalidad VARCHAR(2), fuente VARCHAR(800), valorestvigactual DOUBLE, contacto_respon VARCHAR(80)) DEFAULT CHARSET=latin1',
            'CREATE TABLE plan_modalidad_seleccion (codigo INT, nombre VARCHAR(200))',
            'CREATE TABLE plan_fuentes_paa (codigo INT, nombre TEXT)',
            "CREATE TABLE firmaspdf_det (idfirmas DOUBLE, funcionario VARCHAR(150), nomcargo VARCHAR(100), estado ENUM('S','N'), fecha DATE) DEFAULT CHARSET=latin1",
            "INSERT INTO inve_certificado_paa VALUES (7, '2026', 12, 4, '2026-01-14', 'Asesoría', 1500000.5, 'S'), (8, '2026', 13, 5, '2026-01-15', 'Otro', 10, 'S')",
            "INSERT INTO inve_certificado_paa_det (certificado_id, codigo_aprobado, nombre, ingresa_almacen) VALUES
                (7, 80111600, 'Servicios de personal temporal', 0), (7, 44121700, 'Instrumentos de escritura', 1), (8, 1, 'Otro', 1)",
            "INSERT INTO contraplancompras VALUES ('4', '2026', 'Asesoría presupuestal', '2026-03-01', '3', 15, '2', '1', 32469333, '  JUAN PÉREZ        SECRETARÍA\nDE HACIENDA '),
                ('4', '2025', 'Vigencia anterior', '2025-01-01', '1', 0, '2', '1', 1, 'Otro')",
            "INSERT INTO plan_modalidad_seleccion VALUES (2, 'CONTRATACION_DIRECTA')",
            "INSERT INTO plan_fuentes_paa VALUES (1, 'Recursos propios')",
            "INSERT INTO firmaspdf_det VALUES
                (6, 'Jose Ricardo Morales', 'Almacenista municipal', 'S', '2026-08-28'),
                (6, 'Diana Duque', 'Secretaria de gobierno', 'N', '2026-09-07'),
                (6, 'Anterior', 'Almacenista', 'S', '2026-01-01'),
                (5, 'Otra firma', 'Tesorero', 'S', '2026-12-01')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
