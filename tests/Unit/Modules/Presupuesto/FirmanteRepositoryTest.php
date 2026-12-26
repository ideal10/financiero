<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto;

use App\Pdf\Signatory;
use Modules\Presupuesto\FirmanteRepository;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class FirmanteRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_each_position_resolves_to_its_active_holder_or_the_beneficiary(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO pptofirmas VALUES (6, 5, 2026), (6, 0, 2026), (6, 9, 2025), (7, 5, 2026)");
        $con->query("INSERT INTO planaccargos VALUES ('5', 'SECRETARIO DE HACIENDA')");
        $con->query("INSERT INTO planestructura_terceros VALUES ('5', '111', 'N'), ('5', '222', 'S')");
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('222', 'ANA', '', 'PÉREZ', 'GÓMEZ', ''), ('900', '', '', '', '', 'CONSTRUCTORA SAS')");

        $signatories = (new FirmanteRepository($this->throwawayConnection()))->forDocument(FirmanteRepository::TRANSFER, '2026', '900');

        $this->assertEqualsCanonicalizing([
            new Signatory('ANA PÉREZ GÓMEZ', 'SECRETARIO DE HACIENDA'),
            new Signatory('CONSTRUCTORA SAS', 'BENEFICIARIO'),
        ], $signatories);
    }

    public function test_a_position_without_an_active_holder_prints_blank(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO pptofirmas VALUES (6, 5, 2026), (6, 0, 2026)");

        $signatories = (new FirmanteRepository($this->throwawayConnection()))->forDocument(FirmanteRepository::TRANSFER, '2026');

        $this->assertEqualsCanonicalizing([new Signatory('', ''), new Signatory('', 'BENEFICIARIO')], $signatories);
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE pptofirmas (id_comprobante INT NOT NULL, id_cargo INT NOT NULL, vigencia INT(4) NOT NULL, PRIMARY KEY (id_comprobante, id_cargo, vigencia))');
        $con->query('CREATE TABLE planaccargos (codcargo VARCHAR(10), nombrecargo VARCHAR(100))');
        $con->query('CREATE TABLE planestructura_terceros (codcargo VARCHAR(10), cedulanit VARCHAR(20), estado CHAR(1))');
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');

        return $con;
    }
}
