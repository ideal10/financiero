<?php

declare(strict_types=1);

namespace Tests\Unit\Pdf;

use App\Pdf\DocumentSigners;
use App\Pdf\Signatory;
use Modules\Tesoreria\DocumentoFirmado;
use mysqli;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use SchemaHelper;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las migraciones que registran los documentos de Tesorería en "Firmas pdf" y la
 * lectura de sus firmantes por llave.
 */
final class DocumentSignersTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_migration_registers_every_document_once_and_keeps_what_there_was(): void
    {
        $con = $this->catalog();
        // El personal ya había creado uno: su id no es de nadie más y no se toca.
        $con->query("INSERT INTO adm_firma VALUES (11, 'Traslados', 4, 1, '2026-01-10'), (15, 'Recibo de caja', 4, 1, '2026-01-10'), (22, 'Pago recaudo a terceros', 4, 1, '2026-01-10'), (23, 'Consignaciones', 4, 1, '2026-02-01')");

        $this->migrate($con);
        $before = $con->query('SELECT * FROM adm_firma ORDER BY id')->fetch_all();
        $this->migrate($con);

        $this->assertSame($before, $con->query('SELECT * FROM adm_firma ORDER BY id')->fetch_all());
        $keys = array_column($con->query('SELECT llave FROM adm_firma WHERE llave IS NOT NULL')->fetch_all(), 0);
        $this->assertEqualsCanonicalizing(array_column(DocumentoFirmado::cases(), 'value'), $keys);
        $signers = new DocumentSigners($this->throwawayConnection());
        $this->assertSame([11, 15, 22], array_map($signers->idOf(...), [DocumentoFirmado::TrasladoBancario, DocumentoFirmado::ReciboCaja, DocumentoFirmado::PagoTerceros]));
        $this->assertCount(1, $con->query("SHOW COLUMNS FROM tesopagoterceros_det LIKE 'origen'")->fetch_all());
        $this->assertSame(['Traslados', null], $con->query('SELECT (SELECT nombre FROM adm_firma WHERE id = 11), (SELECT llave FROM adm_firma WHERE id = 23)')->fetch_row());
        $this->assertGreaterThan(23, $signers->idOf(DocumentoFirmado::Consignacion));
    }

    public function test_an_id_taken_by_another_module_does_not_get_the_key(): void
    {
        $con = $this->catalog();
        $con->query("INSERT INTO adm_firma VALUES (11, 'Otro', 2, 1, '2026-01-10'), (22, 'Uno del personal', 4, 1, '2026-01-10')");

        $this->migrate($con);

        $signers = new DocumentSigners($this->throwawayConnection());
        $this->assertNotContains($signers->idOf(DocumentoFirmado::TrasladoBancario), [null, 11]);
        $this->assertNotContains($signers->idOf(DocumentoFirmado::PagoTerceros), [null, 22]);
    }

    #[RunInSeparateProcess]
    public function test_it_signs_with_the_id_of_the_catalog_and_the_date_of_the_document(): void
    {
        $con = $this->catalog();
        $this->migrate($con);
        eval('function setFirmaPdf($d) { $GLOBALS["signed"][] = $d; } function getFirmaPdf($d) { return [["nombre" => "Ana Pérez", "cargo" => "Tesorera"], ["nombre" => "Luis", "cargo" => "Alcalde"]]; }');
        $signers = new DocumentSigners($this->throwawayConnection());

        $this->assertEquals([new Signatory('ANA PÉREZ', 'TESORERA'), new Signatory('LUIS', 'ALCALDE')], $signers->of(DocumentoFirmado::Consignacion, '7', '2026-03-10'));
        $this->assertSame([['firma' => $signers->idOf(DocumentoFirmado::Consignacion), 'consecutivo' => 7, 'fecha' => '2026-03-10']], $GLOBALS['signed']);

        // Lo que no es una fecha o un número no llega al SQL de setFirmaPdf().
        $this->assertSame([], $signers->of(DocumentoFirmado::Consignacion, 7, "2026-03-10' OR '1"));
        $this->assertSame([], $signers->of(DocumentoFirmado::Consignacion, 'x', '2026-03-10'));
        $con->query('DELETE FROM adm_firma');
        $this->assertSame([], $signers->of(DocumentoFirmado::Consignacion, 7, '2026-03-10'));
        $this->assertCount(1, $GLOBALS['signed']);
    }

    private function catalog(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE adm_firma (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(200) NOT NULL, modulo_id INT NOT NULL, estado TINYINT NOT NULL DEFAULT 1, fecha DATE NOT NULL)');
        $con->query('CREATE TABLE tesopagoterceros_det (id_pago FLOAT NOT NULL, tipo VARCHAR(1) NOT NULL, movimiento VARCHAR(4) NOT NULL)');
        $con->query('CREATE TABLE teso_legalizacion (cod_obligacion INT NOT NULL, valor_obligacion FLOAT NOT NULL, valor_legalizacion FLOAT NOT NULL)');
        $con->query('CREATE TABLE teso_legalizacion_det (consec_legalizacion INT NOT NULL, tercero INT NOT NULL, concepto VARCHAR(3) NOT NULL, cuenta_contable VARCHAR(11) NOT NULL, valor FLOAT NOT NULL)');

        return $con;
    }

    private function migrate(mysqli $con): void
    {
        $root = dirname(__DIR__, 3);
        require_once $root.'/Librerias/core/SchemaHelper.php';
        $schema = new SchemaHelper($this->throwawayConnection()->getPdo());
        $legacy = new class ($con) {
            public function __construct(private readonly mysqli $db)
            {
            }

            /** @param list<mixed> $values */
            public function select(string $sql, array $values): array
            {
                return $this->db->execute_query($sql, $values)->fetch_assoc() ?? [];
            }

            /** @param list<mixed> $values */
            public function insert(string $sql, array $values): void
            {
                $this->db->execute_query($sql, $values);
            }

            /** @param list<mixed> $values */
            public function update(string $sql, array $values): void
            {
                $this->db->execute_query($sql, $values);
            }
        };

        foreach (['2026_12_25_000115_add_llave_adm_firma', '2026_12_25_000117_add_firma_egreso_no_presupuestal', '2026_12_25_000118_add_origen_tesopagoterceros_det', '2026_12_25_000120_rewrite_legalizacion_comision', '2026_12_25_000122_add_firmas_reversion_liquidacion', '2026_12_25_000123_add_firma_nota_bancaria', '2026_12_26_000125_add_firma_cierre_caja', '2026_12_27_000133_add_firma_certificado_retencion'] as $migration) {
            $source = (string) file_get_contents($root.'/Database/Migraciones/'.$migration.'.php');
            $source = str_replace('new class($con) extends Migration {', 'new class($con, $schema) { public function __construct(private $con, private $schema) {}', substr($source, 5), $count);
            $this->assertSame(1, $count);

            (static fn ($con, $schema) => eval($source))($legacy, $schema)->up();
        }
    }
}
