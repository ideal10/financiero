<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\CertificadoPaaRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class CertificadoPaaRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_reads_a_certificate_with_its_plan_entry_and_products(): void
    {
        $con = $this->database();

        $certificate = (new CertificadoPaaRepository($this->throwawayConnection()))->certificate(7);

        $this->assertNotNull($certificate);
        $this->assertSame(['12', '2026', '14/01/2026', '2026-01-14', 'S', '4'], [$certificate->number, $certificate->fiscalYear, $certificate->date, $certificate->issuedOn, $certificate->status, $certificate->planCode]);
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
        $this->assertSame(['08/01/2026', '01/03/2026', 40000000.0, 'No', 'NA', ['80111600', '44121700']], [
            $certificate->planRegisteredOn, $certificate->planStart, $certificate->planTotal, $certificate->futureYears, $certificate->futureStatus, $certificate->planCodes,
        ]);
        $this->assertFalse($certificate->isVoided());
    }

    public function test_it_keeps_the_entry_data_it_was_issued_with(): void
    {
        $con = $this->database();
        $con->query("UPDATE inve_certificado_paa SET informacion = 'Certificado inicial', paa_descripcion = 'Objeto anterior', paa_valor = 100, paa_modalidad = 'MINIMA_CUANTIA', paa_fuente = 'SGP',
            paa_inicio = '2026-05-01', paa_meses = '2', paa_dias = 0, paa_responsable = 'ANA RUIZ-HACIENDA', paa_registro = '2026-01-05', paa_valor_total = 300, paa_vigencias_futuras = 'Si', paa_estado_futuras = 'Aprobadas', paa_codigos = '80111600' WHERE id = 7");

        $certificate = (new CertificadoPaaRepository($this->throwawayConnection()))->certificate(7);

        $this->assertNotNull($certificate);
        $this->assertSame(['Objeto anterior', 100.0, 'SGP', 'Mayo', 'ANA RUIZ-HACIENDA', 'Certificado inicial'], [
            $certificate->planDescription, $certificate->planValue, $certificate->fundingSource, $certificate->contractingMonth, $certificate->responsible, $certificate->complement,
        ]);
        $this->assertStringStartsWith('2 meses', $certificate->duration);
        $this->assertSame(['05/01/2026', '01/05/2026', 300.0, 'Si', 'Aprobadas', ['80111600']], [
            $certificate->planRegisteredOn, $certificate->planStart, $certificate->planTotal, $certificate->futureYears, $certificate->futureStatus, $certificate->planCodes,
        ]);
    }

    public function test_a_missing_certificate_reads_as_null(): void
    {
        $this->database();

        $this->assertNull((new CertificadoPaaRepository($this->throwawayConnection()))->certificate(99));
    }

    public function test_a_certificate_without_its_plan_entry_prints_blanks(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM contraplancompras');

        $certificate = (new CertificadoPaaRepository($this->throwawayConnection()))->certificate(7);

        $this->assertNotNull($certificate);
        $this->assertSame(['', '', '', '0 meses y 0 días', 0.0], [$certificate->planDescription, $certificate->procurementMethod, $certificate->contractingMonth, $certificate->duration, $certificate->planValue]);
    }

    /**
     * The tables the repository reads, with the columns it uses, and one
     * certificate (id 7, number 12) on plan entry 4.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE inve_certificado_paa (id INT, vigencia VARCHAR(4), codigo INT, codigo_paa INT, fecha DATE, descripcion TEXT, valor_solicitado DOUBLE, estado CHAR(1),
                informacion VARCHAR(500) NOT NULL DEFAULT \'\', paa_descripcion VARCHAR(800), paa_valor DOUBLE, paa_modalidad VARCHAR(200), paa_fuente VARCHAR(800), paa_inicio DATE, paa_meses VARCHAR(20), paa_dias INT, paa_responsable VARCHAR(255),
                paa_registro DATE, paa_valor_total DOUBLE, paa_vigencias_futuras VARCHAR(2), paa_estado_futuras VARCHAR(14), paa_codigos TEXT)',
            'CREATE TABLE inve_certificado_paa_det (id INT AUTO_INCREMENT PRIMARY KEY, certificado_id INT, codigo_aprobado INT, nombre VARCHAR(500), ingresa_almacen TINYINT(1))',
            'CREATE TABLE contraplancompras (codplan VARCHAR(11), vigencia VARCHAR(4), descripcion VARCHAR(800), fechaestinicio DATE, duracionest VARCHAR(20), dias INT, modalidad VARCHAR(2), fuente VARCHAR(800), valorestvigactual DOUBLE, contacto_respon VARCHAR(80), fecharegistro DATE, valortotalest DOUBLE, requierevigfut VARCHAR(2), estadovigfut VARCHAR(14), codigosunspsc TEXT) DEFAULT CHARSET=latin1',
            'CREATE TABLE plan_modalidad_seleccion (codigo INT, nombre VARCHAR(200))',
            'CREATE TABLE plan_fuentes_paa (codigo INT, nombre TEXT)',
            "INSERT INTO inve_certificado_paa (id, vigencia, codigo, codigo_paa, fecha, descripcion, valor_solicitado, estado) VALUES (7, '2026', 12, 4, '2026-01-14', 'Asesoría', 1500000.5, 'S'), (8, '2026', 13, 5, '2026-01-15', 'Otro', 10, 'S')",
            "INSERT INTO inve_certificado_paa_det (certificado_id, codigo_aprobado, nombre, ingresa_almacen) VALUES
                (7, 80111600, 'Servicios de personal temporal', 0), (7, 44121700, 'Instrumentos de escritura', 1), (8, 1, 'Otro', 1)",
            "INSERT INTO contraplancompras VALUES ('4', '2026', 'Asesoría presupuestal', '2026-03-01', '3', 15, '2', '1', 32469333, '  JUAN PÉREZ        SECRETARÍA\nDE HACIENDA ', '2026-01-08', 40000000, 'No', 'NA', '80111600-44121700'),
                ('4', '2025', 'Vigencia anterior', '2025-01-01', '1', 0, '2', '1', 1, 'Otro', '2025-01-01', 1, 'No', 'NA', '')",
            "INSERT INTO plan_modalidad_seleccion VALUES (2, 'CONTRATACION_DIRECTA')",
            "INSERT INTO plan_fuentes_paa VALUES (1, 'Recursos propios')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
