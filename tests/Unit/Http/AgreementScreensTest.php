<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The property tax agreements and their payments as the screens read them,
 * with an AMS that answers from another process.
 */
final class AgreementScreensTest extends TestCase
{
    use ServesApiScripts;
    use ThrowawayDatabase;

    private const string CODE = '010000010000903';

    private const string AMS = <<<'PHP'
        <?php
        $code = '010000010000903';
        header('Content-Type: application/json');
        echo json_encode(str_contains($_SERVER['REQUEST_URI'], '/property-directory/lookup')
            ? ['data' => [['cadastral_code' => $code, 'address' => 'CL 1 2-3', 'hectares' => 1, 'square_meters' => 80, 'built_area' => 49, 'property_type' => 'Urbano', 'economic_destination' => 'Habitacional', 'years' => [['fiscal_year' => 2024, 'appraisal' => '636374398'], ['fiscal_year' => 2025, 'appraisal' => '538607089']]]], 'missing' => []]
            : ['id' => '01J', 'cadastral_code' => $code, 'identification_number' => '900123', 'owner_name' => 'Ana Pérez']);
        PHP;

    /** @var resource|null */
    private $ams = null;

    /** @var list<string> */
    private array $files = [];

    #[After]
    protected function stopAms(): void
    {
        if ($this->ams !== null) {
            proc_terminate($this->ams);
            proc_close($this->ams);
            $this->ams = null;
        }
        array_map(unlink(...), array_filter($this->files, is_file(...)));
    }

    public function test_the_payment_screen_reads_what_can_be_paid_and_reversed(): void
    {
        $this->seedAgreement();

        $answer = $this->read('predial_abonos/crear/teso-abonosPredialCrear.php');

        $this->assertSame(['54'], array_map(strval(...), array_column($answer['acuerdos'] ?? [], 'id')), (string) json_encode($answer));
        $this->assertSame([[1, false], [2, false]], array_map(static fn (array $row): array => [$row['cuota'], $row['is_pago']], $answer['acuerdos'][0]['cuotas']));
        $this->assertSame([], $answer['abonos']);
        $this->assertNotEmpty($answer['clave']);
    }

    public function test_an_agreement_shows_its_property_and_appraisals_as_ams_has_them(): void
    {
        $this->seedAgreement();

        $answer = $this->read('predial_acuerdos/editar/teso-acuerdosPredialEditar.php', ['codigo' => '54']);
        $this->assertTrue($answer['status'], (string) json_encode($answer));
        $data = $answer['data'];

        $this->assertSame([
            'id' => '01J', 'codigo_catastro' => self::CODE, 'documento' => '900123', 'nombre_propietario' => 'Ana Pérez', 'direccion' => 'CL 1 2-3',
            'hectareas' => 1, 'metros_cuadrados' => 80, 'area_construida' => 49, 'destino_economico' => 'Habitacional', 'predio_tipo' => 'Urbano',
            'avaluos' => ['2024' => '636374398', '2025' => '538607089'],
        ], $data['predio']);
        // The screen adds the amounts up: one that is a string would be joined to the total.
        $this->assertSame([[538607089, 1000], [636374398, 2000]], array_map(static fn (array $year): array => [$year['valor_avaluo'], $year['predial_descuento_intereses']], $data['detalle']));
    }

    #[DataProvider('pages')]
    public function test_a_page_loads_files_that_exist_and_fits_a_phone(string $page): void
    {
        $root = dirname(__DIR__, 3);
        $html = (string) file_get_contents("{$root}/{$page}");
        $packages = json_decode((string) file_get_contents("{$root}/package.json"), true)['dependencies'];
        preg_match_all('~<(?:script|link)\b[^>]*?\b(?:src|href)="([^"?<]+\.(?:js|css))~', $html, $matches);

        $this->assertNotEmpty($matches[1]);
        foreach ($matches[1] as $file) {
            $this->assertTrue(
                preg_match('~^node_modules/((?:@[^/]+/)?[^/]+)/~', $file, $package) === 1 ? isset($packages[$package[1]]) : is_file("{$root}/{$file}"),
                "{$page} loads {$file}",
            );
        }
        $this->assertStringContainsString('<meta name="viewport" content="width=device-width, initial-scale=1">', $html);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        $pages = [];
        foreach (['teso-acuerdosPredial', 'teso-abonosPredial'] as $screen) {
            foreach (['Crear', 'Editar', 'Buscar'] as $page) {
                $pages["{$screen}{$page}"] = ["{$screen}{$page}.php"];
            }
        }

        return $pages;
    }

    /**
     * @param  array<string, string>  $fields
     * @return array<string, mixed>
     */
    private function read(string $script, array $fields = []): array
    {
        $this->serveAms();
        $session = sys_get_temp_dir().'/sess_acuerdos'.bin2hex(random_bytes(8));
        $this->files[] = $session;
        file_put_contents($session, 'login|b:1;id|i:3;usuario|s:4:"beto";cedulausu|s:3:"300";nickusu|s:4:"beto";');

        $answer = (string) file_get_contents("http://{$this->address}/tesoreria/{$script}", false, stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Host: demo.financiero.test\r\nContent-Type: application/x-www-form-urlencoded\r\nCookie: PHPSESSID=".substr(basename($session), 5),
            'content' => http_build_query(['action' => 'get', ...$fields]),
            'ignore_errors' => true,
        ]]));

        return json_decode($answer, true) ?? $this->fail("{$script} answered: {$answer}");
    }

    private function serveAms(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($socket);
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        $router = sys_get_temp_dir().'/acuerdos-ams-'.bin2hex(random_bytes(8)).'.php';
        $this->files[] = $router;
        file_put_contents($router, self::AMS);
        $discard = ['file', '/dev/null', 'w'];
        $ams = proc_open([PHP_BINARY, '-S', $address, $router], [['file', '/dev/null', 'r'], $discard, $discard], $pipes);
        $this->assertNotFalse($ams);
        $this->ams = $ams;
        for ($attempt = 0; $attempt < 100 && @file_get_contents("http://{$address}/") === false; $attempt++) {
            usleep(50_000);
        }

        $this->serveScripts(['AMS_SCHEME' => 'http', 'AMS_HOST' => 'localhost', 'AMS_PORT' => explode(':', $address)[1], 'AMS_TOKEN' => 'secret']);
    }

    private function seedAgreement(): void
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE tesoacuerdopredial (idacuerdo INT, codcatastral VARCHAR(30), tercero VARCHAR(30), vigencia VARCHAR(10), recibo VARCHAR(100), cuotas INT, fecha_acuerdo DATE, valor_pago DOUBLE, estado VARCHAR(10))',
            "INSERT INTO tesoacuerdopredial VALUES (54, '".self::CODE."', '900123', '2025', '1', 2, '2027-01-01', 300, 'S')",
            'CREATE TABLE tesoacuerdopredial_det (idacuerdo INT, vigencia VARCHAR(20), tasa DOUBLE, predial DOUBLE, descuento DOUBLE, intpredial DOUBLE, descuenint DOUBLE, bomberil DOUBLE, intbomberil DOUBLE, ambiente DOUBLE, intambiente DOUBLE, valtotal DOUBLE, diasmora INT, estado VARCHAR(1), alumbrado DOUBLE)',
            "INSERT INTO tesoacuerdopredial_det VALUES (54, '2024', 5, 200, 0, 0, 2000, 0, 0, 0, 0, 200, 0, 'S', 0), (54, '2025', 5, 100, 0, 0, 1000, 0, 0, 0, 0, 100, 0, 'S', 0)",
            'CREATE TABLE tesoacuerdopredial_pagos (idacuerdo INT, cuota INT, valor_pago DOUBLE, fecha_pago DATE, estado VARCHAR(1))',
            "INSERT INTO tesoacuerdopredial_pagos VALUES (54, 1, 150, '2027-01-01', 'S'), (54, 2, 150, '2027-02-01', 'S')",
            'CREATE TABLE tesoabono (id_abono INT, idacuerdo INT, concepto VARCHAR(300), tercero VARCHAR(30), valortotal DOUBLE, tipomovimiento VARCHAR(3), estado VARCHAR(1))',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20), ncuentaban VARCHAR(30), tipo VARCHAR(20), tercero VARCHAR(20), estado VARCHAR(1))',
            'CREATE TABLE terceros (cedulanit VARCHAR(20), razonsocial VARCHAR(100))',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20))',
        ] as $sql) {
            $con->query($sql);
        }
    }
}
