<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\FuenteBanco;

use App\Audit\AuditContext;
use App\Pdf\Issuer;
use App\Query;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Tesoreria\FuenteBanco\CambioRelacion;
use Modules\Tesoreria\FuenteBanco\FuenteBancoRecorder;
use Modules\Tesoreria\FuenteBanco\FuenteBancoRepository;
use Modules\Tesoreria\FuenteBanco\FuenteBancoSpreadsheet;
use Modules\Tesoreria\FuenteBanco\InvalidFuenteBanco;
use Modules\Tesoreria\FuenteBanco\LadoRelacion;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class FuenteBancoTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_lists_say_what_can_be_used(): void
    {
        $this->database();
        $repository = $this->repository();

        // 9.9 ya no está en el catálogo, pero sigue relacionada; 1.9 es de una versión anterior.
        $this->assertSame([['1.2', true], ['1.3.4', true], ['1.3.11', true], ['9.9', false]], array_map(static fn (array $row): array => [$row['code'], $row['active']], $repository->sources()));
        $this->assertSame(
            ['111001' => true, '111002' => true, '111003' => false, '111004' => false, '111999' => false],
            array_column($repository->accounts(), 'active', 'code'),
            'inactiva, sin cuenta contable y borrada no se pueden usar',
        );
        $this->assertSame([['source' => '1.2', 'account' => '111001'], ['source' => '1.2', 'account' => '111003'], ['source' => '9.9', 'account' => '111999']], $repository->pairs());
    }

    public function test_the_transfers_of_the_year_are_counted_once_per_source_and_account(): void
    {
        $this->database();

        $this->assertEqualsCanonicalizing([
            ['source' => '1.2', 'account' => '111001', 'count' => 1],
            ['source' => '1.3.4', 'account' => '111001', 'count' => 1],
        ], $this->repository()->transfers(2026));
    }

    public function test_it_saves_the_accounts_of_a_source_and_audits_only_what_changed(): void
    {
        $con = $this->database();

        $saved = $this->save($con, LadoRelacion::Fuente, '1.2', ['111002', '111003'], ['111001', '111003']);

        $this->assertSame(['added' => 1, 'removed' => 1], $saved);
        $this->assertSame(['111002', '111003'], $this->related($con, '1.2'), 'la inactiva que ya estaba se conserva');
        $audit = Query::select($con, 'SELECT accion, consecutivo, detalle FROM auditoria');
        $this->assertCount(1, $audit);
        $this->assertSame(['editar', '1.2'], [$audit[0]['accion'], $audit[0]['consecutivo']]);
        foreach (['1.2 - LIBRE', 'Eliminada', '111001', '123-1 CORRIENTE', 'Agregada', '111002'] as $text) {
            $this->assertStringContainsString($text, json_encode(json_decode((string) $audit[0]['detalle'], true) ?? $audit[0]['detalle'], JSON_UNESCAPED_UNICODE));
        }
        $this->assertStringNotContainsString('111003', (string) $audit[0]['detalle']);
    }

    public function test_it_saves_the_sources_of_an_account(): void
    {
        $con = $this->database();

        $this->save($con, LadoRelacion::Cuenta, '111001', ['1.2', '1.3.11', '1.3.4'], ['1.2']);

        $this->assertSame(['111001'], $this->related($con, '1.3.4'));
        $this->assertSame(['111001', '111003'], $this->related($con, '1.2'));
    }

    public function test_what_no_longer_exists_can_only_be_removed(): void
    {
        $con = $this->database();

        $this->save($con, LadoRelacion::Fuente, '9.9', [], ['111999']);

        $this->assertSame([], $this->related($con, '9.9'));
        $this->refuses('No están en el catálogo de fuentes vigente: 9.9.', fn () => $this->save($con, LadoRelacion::Fuente, '9.9', ['111001'], []));
    }

    /**
     * @param  list<string>  $chosen
     * @param  list<string>  $seen
     */
    #[DataProvider('refusals')]
    public function test_it_refuses_and_leaves_everything_as_it_was(string $message, array $chosen, array $seen, bool $canAdd = true, bool $canRemove = true): void
    {
        $con = $this->database();

        $this->refuses($message, fn () => $this->save($con, LadoRelacion::Fuente, '1.2', $chosen, $seen, $canAdd, $canRemove));

        $this->assertSame(['111001', '111003'], $this->related($con, '1.2'));
        $this->assertSame([], Query::select($con, 'SELECT * FROM auditoria'));
    }

    /**
     * @return iterable<string, array{0: string, 1: list<string>, 2: list<string>, 3?: bool, 4?: bool}>
     */
    public static function refusals(): iterable
    {
        $current = ['111001', '111003'];
        yield 'otra persona la cambió' => [FuenteBancoRecorder::STALE, ['111002'], ['111001']];
        yield 'sin cambios' => [FuenteBancoRecorder::UNCHANGED, $current, $current];
        yield 'cuenta sin cuenta contable' => ['Son cuentas inactivas o sin tercero o cuenta contable: 111004.', [...$current, '111004'], $current];
        yield 'cuenta que no existe' => ['Son cuentas inactivas o sin tercero o cuenta contable: 1 OR 1=1.', [...$current, '1 OR 1=1'], $current];
        yield 'sin permiso de agregar' => ['No tiene permiso para agregar relaciones.', [...$current, '111002'], $current, false];
        yield 'sin permiso de quitar' => ['No tiene permiso para quitar relaciones.', ['111001'], $current, true, false];
    }

    public function test_the_request_is_validated(): void
    {
        $change = CambioRelacion::fromInput(['lado' => 'banco', 'codigo' => ' 111001 ', 'elegidos' => ['1.3', '1.2', '1.2', ''], 'vistos' => 'x']);

        $this->assertSame([LadoRelacion::Cuenta, '111001', ['1.2', '1.3'], []], [$change->side, $change->code, $change->chosen, $change->seen]);
        $this->refuses('Elija la fuente', fn () => CambioRelacion::fromInput(['lado' => 'id = 1 OR fuente', 'codigo' => '1']));
        $this->refuses('La lista de cuentas no es válida.', fn () => CambioRelacion::fromInput(['lado' => 'fuente', 'codigo' => '1', 'elegidos' => [['x']]]));
        $this->refuses('La lista de cuentas no es válida.', fn () => CambioRelacion::fromInput(['lado' => 'fuente', 'codigo' => '1', 'elegidos' => [str_repeat('1', 21)]]));
    }

    public function test_the_excel_has_one_row_per_relation(): void
    {
        $this->database();
        $sheet = (new FuenteBancoSpreadsheet(new Issuer('Municipio', '1'), $this->repository(), '27/12/2026 10:00'))->build()->getActiveSheet();
        $row = ListingSpreadsheet::HEADER_ROW + 1;

        $this->assertSame(['1.2', 'LIBRE', '123-1', 'BANCO UNO', '111001', 'CORRIENTE', 'Corriente', 'Sí'], $sheet->rangeToArray("A{$row}:H{$row}")[0]);
        $this->assertSame('No', $sheet->getCell('H'.($row + 1))->getValue());
        $this->assertSame('9.9', $sheet->getCell('A'.($row + 2))->getValue());
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE teso_banco_fuente (id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY, banco VARCHAR(20) NOT NULL, fuente VARCHAR(50) NOT NULL) CHARSET=latin1',
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50) NOT NULL, nombre VARCHAR(300) NOT NULL, version VARCHAR(5) NOT NULL) CHARSET=utf8mb4',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL, tipo VARCHAR(15) NOT NULL, estado VARCHAR(1) NOT NULL) CHARSET=latin1',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL) CHARSET=latin1',
            'CREATE TABLE terceros (cedulanit VARCHAR(30) NOT NULL PRIMARY KEY, razonsocial VARCHAR(200) NOT NULL) CHARSET=latin1',
            'CREATE TABLE tesoegresos (id_egreso DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, banco VARCHAR(20) NOT NULL, pago VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            'CREATE TABLE tesoordenpago_det (id_orden DOUBLE NOT NULL, fuente VARCHAR(50) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)',
            "CREATE TABLE auditoria (id BIGINT(20) NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT(11) NOT NULL, opcion_id INT(11) NOT NULL, usuario_id INT(11) NOT NULL, accion VARCHAR(20) DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo VARCHAR(100) DEFAULT NULL, detalle LONGTEXT NOT NULL) CHARSET=utf8mb4",
            "INSERT INTO teso_banco_fuente (banco, fuente) VALUES ('111003', '1.2'), ('111001', '1.2'), ('111999', '9.9')",
            "INSERT INTO ccpet_fuentes_cuipo (codigo_fuente, nombre, version) VALUES ('1.3.11', 'FONPET', '2'), ('1.2', 'LIBRE', '2'), ('1.3.4', 'BALANCE', '2'), ('1.9', 'VIEJA', '1')",
            "INSERT INTO tesobancosctas VALUES ('111001', '800', '123-1', 'Corriente', 'S'), ('111002', '800', '123-2', 'Ahorros', 'S'), ('111003', '800', '123-3', 'Ahorros', 'N'), ('111004', '800', '123-4', 'Ahorros', 'S')",
            "INSERT INTO cuentasnicsp VALUES ('111001', 'CORRIENTE'), ('111002', 'AHORROS'), ('111003', 'CERRADA')",
            "INSERT INTO terceros VALUES ('800', 'BANCO UNO')",
            "INSERT INTO tesoordenpago_det VALUES (1, '1.2', '201'), (1, '1.2', '201'), (1, '1.3.4', '201'), (1, '1.3.11', '401')",
            "INSERT INTO tesoegresos VALUES (10, 1, '2026-05-01', '111001', 'transferencia', 'S', '201'), (11, 1, '2026-05-01', '111001', 'transferencia', 'N', '201'), (12, 1, '2026-05-01', '111001', 'cheque', 'S', '201'), (13, 1, '2025-05-01', '111001', 'transferencia', 'S', '201')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->migrate($con);

        return $con;
    }

    /** Corre la migración sobre una relación con repetidas: solo quedan las distintas. */
    private function migrate(mysqli $con): void
    {
        $con->query("INSERT INTO teso_banco_fuente (banco, fuente) VALUES ('111001', '1.2')");
        $source = substr((string) file_get_contents(dirname(__DIR__, 5).'/Database/Migraciones/2026_12_27_000134_alter_teso_banco_fuente.php'), 5);
        $source = str_replace('new class($con) extends Migration {', 'new class($con) { public $schema; public function __construct(private $con) { $this->schema = $con; }', $source, $count);
        $this->assertSame(1, $count);
        $legacy = new class ($con) {
            public function __construct(private readonly mysqli $db)
            {
            }

            /** @param list<mixed> $values */
            public function update(string $sql, array $values): void
            {
                $this->db->execute_query($sql, $values);
            }

            public function indexExists(string $table, string $index): bool
            {
                return $this->db->query("SHOW INDEX FROM {$table} WHERE Key_name = '{$index}'")->num_rows > 0;
            }
        };
        foreach ([1, 2] as $ignored) {
            (static fn ($con) => eval($source))($legacy)->up();
        }
        $this->assertCount(3, Query::select($con, 'SELECT * FROM teso_banco_fuente'));
    }

    private function repository(): FuenteBancoRepository
    {
        return new FuenteBancoRepository($this->throwawayConnection());
    }

    /**
     * @param  list<string>  $chosen
     * @param  list<string>  $seen
     * @return array{added: int, removed: int}
     */
    private function save(mysqli $con, LadoRelacion $side, string $code, array $chosen, array $seen, bool $canAdd = true, bool $canRemove = true): array
    {
        return (new FuenteBancoRecorder($con))->save(new CambioRelacion($side, $code, $chosen, $seen), $canAdd, $canRemove, new AuditContext(4, 165, 5, '10.0.0.1', '2026-12-27 10:00:00'));
    }

    /**
     * @return list<string>
     */
    private function related(mysqli $con, string $source): array
    {
        return array_column(Query::select($con, 'SELECT banco FROM teso_banco_fuente WHERE fuente = ? ORDER BY banco', [$source]), 'banco');
    }

    private function refuses(string $message, callable $action): void
    {
        try {
            $action();
        } catch (InvalidFuenteBanco $e) {
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }
        $this->fail("Debió rechazarlo: {$message}");
    }
}
