<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Modules\Contabilidad\LegacyNames;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class LegacyNamesTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_an_account_takes_the_old_chart_name_first_and_only_auxiliary_accounts_have_one(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query("INSERT INTO cuentas VALUES ('111005001', 'PLAN ANTERIOR', 'Auxiliar')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('111005001', 'BANCO UNO', 'Auxiliar'), ('111005002', 'BANCO DOS', 'Auxiliar'), ('1110', 'DEPOSITOS', 'Mayor')");

        $names = new LegacyNames($con);

        $this->assertSame(['PLAN ANTERIOR', 'BANCO DOS', '', ''], [$names->account('111005001'), $names->account('111005002'), $names->account('1110'), $names->account('9')]);
    }

    public function test_a_third_party_joins_its_non_empty_name_parts(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'ANA', '', 'PEREZ', NULL, ''), ('2002', '', '', '', '', 'EMPRESA SAS')");

        $names = new LegacyNames($con);

        $this->assertSame(['ANA PEREZ', 'EMPRESA SAS', ''], [$names->thirdParty('1001'), $names->thirdParty('2002'), $names->thirdParty('3003')]);
    }

    public function test_preloading_gives_the_same_names_as_reading_them_one_by_one_without_a_query_each(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentas (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10))');
        $con->query("INSERT INTO cuentas VALUES ('111005001', 'PLAN ANTERIOR', 'Auxiliar'), ('111005002', '', 'Auxiliar')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('111005001', 'BANCO UNO', 'Auxiliar'), ('111005002', 'BANCO DOS', 'Auxiliar'), ('1110', 'DEPOSITOS', 'Mayor')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, razonsocial) VALUES ('1001', 'ANA', ''), ('1001', 'REPETIDA', ''), ('ab1', '', 'EMPRESA SAS'), ('Ñ2', 'EÑE', '')");
        $accounts = ['111005001', '111005001 ', '111005002', '1110', '9', ''];
        $documents = ['1001', '1001 ', 'AB1', 'ñ2', '3003', ''];
        $read = fn (LegacyNames $names): array => [array_map($names->account(...), $accounts), array_map($names->thirdParty(...), $documents)];

        $preloaded = new LegacyNames($con);
        $preloaded->preload($accounts, $documents);

        $this->assertSame([['PLAN ANTERIOR', 'PLAN ANTERIOR', 'BANCO DOS', '', '', ''], ['ANA', 'ANA', 'EMPRESA SAS', 'EÑE', '', '']], $read(new LegacyNames($con)));
        $this->assertSame($read(new LegacyNames($con)), $read($preloaded));

        $con->query('DELETE FROM cuentasnicsp');
        $con->query("DELETE FROM terceros WHERE cedulanit = '1001'");
        $this->assertSame(['BANCO DOS', 'ANA'], [$preloaded->account('111005002'), $preloaded->thirdParty('1001')]);
    }
}
