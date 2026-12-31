<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\CertificadoContratos;

use App\Audit\AuditContext;
use App\Pdf\DocumentSigners;
use App\Pdf\Signatory;
use Illuminate\Database\Connection;
use Modules\Contratacion\CertificadoContratos\CertificadoContratos;
use Modules\Contratacion\CertificadoContratos\CertificadoContratosQuery;
use Modules\Contratacion\CertificadoContratos\ContratoCertificado;
use Modules\Contratacion\CertificadoContratos\FiltrosCertificado;
use Modules\Contratacion\CertificadoContratos\FuncionesContrato;
use Modules\Contratacion\CertificadoContratos\InvalidCertificadoContratos;
use Modules\Contratacion\DocumentoFirmado;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\InMemoryUserDirectory;
use Tests\Unit\ThrowawayDatabase;

/** Qué contratos certifica, cuánto se pagó de ellos y quién firma. */
final class CertificadoContratosQueryTest extends TestCase
{
    use ThrowawayDatabase;

    private Connection $db;

    protected function setUp(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        foreach ([
            'CREATE TABLE docindentidad (id_tipodocid INT, nombre VARCHAR(50))',
            // Otra collation que la de los contratos, como en algunas entidades.
            'CREATE TABLE terceros (cedulanit VARCHAR(20), codver VARCHAR(1), tipodoc INT, persona INT, nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100)) CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci',
            "CREATE TABLE ccp_registro_contrato (id INT AUTO_INCREMENT PRIMARY KEY, codigo INT, contrato VARCHAR(100), fecha DATE, vigencia VARCHAR(5), cdp SMALLINT, tercero VARCHAR(50), tipo_contrato INT, tipo_documento INT, valor DOUBLE, objeto VARCHAR(800),
                estado ENUM('S','N','A'), fecha_inicio DATE, fecha_terminacion DATE, es_adicion TINYINT) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
            'CREATE TABLE ccpet_solicitud_cdp (id INT AUTO_INCREMENT PRIMARY KEY, id_solicitud_cdp INT, vigencia VARCHAR(4), consecutivo INT)',
            'CREATE TABLE plan_solicitud_cdp (id INT PRIMARY KEY, tipo_contrato_o_acto INT, tipo_contrato INT)',
            'CREATE TABLE ccpetrp (vigencia VARCHAR(4), consvigencia INT, idcdp INT, tercero VARCHAR(30), estado VARCHAR(1), tipo_mov VARCHAR(3)) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci',
            'CREATE TABLE tesoordenpago (id_orden INT, vigencia VARCHAR(4), id_rp INT, estado VARCHAR(1))',
            'CREATE TABLE tesoordenpago_det (id_orden INT, valor DOUBLE, tipo_mov VARCHAR(3))',
            'CREATE TABLE configbasica (depto VARCHAR(2), estado VARCHAR(1))',
            'CREATE TABLE danedpto (danedpto VARCHAR(2), nombredpto VARCHAR(50))',
            'CREATE TABLE adm_firma (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(200), modulo_id INT, estado TINYINT, fecha DATE, llave VARCHAR(80))',
            'CREATE TABLE adm_firma_det (id INT AUTO_INCREMENT PRIMARY KEY, firma_id INT, usuario INT, cargo VARCHAR(200), fecha_inicial DATE, fecha_final DATE, orden INT)',
            'CREATE TABLE ccp_registro_contrato_funciones (registro_id INT NOT NULL PRIMARY KEY, funciones TEXT NOT NULL)',
            'CREATE TABLE ccpet_funciones (id INT PRIMARY KEY, nombre VARCHAR(255))',
            'CREATE TABLE ccpet_auditoria (ccpet_funciones_id INT, nombre VARCHAR(255), accion TEXT, cedula VARCHAR(15), usuario VARCHAR(25), ip VARCHAR(30), consecutivo VARCHAR(30))',
            'CREATE TABLE auditoria (modulo_id INT, opcion_id INT, usuario_id INT, accion VARCHAR(20), ip VARCHAR(100), nombre_funcion VARCHAR(300), fecha DATETIME, consecutivo TEXT, detalle TEXT)',
            "INSERT INTO ccpet_funciones VALUES (3, 'Registro Contrato')",
            "INSERT INTO docindentidad VALUES (13, 'Cedula Ciudadania')",
            "INSERT INTO terceros VALUES ('123', '', 13, 2, 'ANA', ' ', 'PEREZ', '', '')",
        ] as $sql) {
            $this->db->statement($sql);
        }
    }

    public function test_certifica_los_aprobados_que_no_son_adiciones_por_su_fecha_de_inicio(): void
    {
        $this->contrato(1, ['fecha_inicio' => '2026-03-01']);
        $this->contrato(2, ['fecha_inicio' => null, 'fecha' => '2026-02-01', 'fecha_terminacion' => null, 'es_adicion' => null]);
        $this->contrato(3, ['es_adicion' => 1]);
        $this->contrato(4, ['estado' => 'S']);
        $this->contrato(5, ['estado' => 'N']);
        $this->contrato(6, ['tercero' => '999']);
        $this->contrato(7, ['fecha_inicio' => '2027-01-01']);
        $this->contrato(8, ['fecha_inicio' => '2025-12-31', 'fecha' => '2026-01-05']);

        $certificado = $this->certificado();

        $this->assertSame(['ANA PEREZ', 'cc'], [$certificado->contratista->nombre, $certificado->contratista->sigla()]);
        $this->assertSame([2, 1], array_map(static fn (ContratoCertificado $contrato): int => $contrato->id, $certificado->contratos));
        $this->assertSame(['2026-02-01', null], [$certificado->contratos[0]->inicio, $certificado->contratos[0]->terminacion]);
        $this->assertSame(2000.0, $certificado->total());
    }

    public function test_lo_pagado_son_las_ordenes_pagadas_de_los_rp_del_cdp_a_su_nombre(): void
    {
        $this->contrato(1);
        $rp = fn (int $numero, array $datos = []): bool => $this->db->table('ccpetrp')->insert($datos + ['vigencia' => '2026', 'consvigencia' => $numero, 'idcdp' => 11, 'tercero' => '123', 'estado' => 'S', 'tipo_mov' => '201']);
        $rp(1);
        $rp(1, ['tipo_mov' => '401']);
        $rp(2);
        $rp(3, ['estado' => 'N']);
        $rp(4, ['tercero' => '999']);
        $rp(5, ['idcdp' => 77]);
        $orden = function (int $id, int $rp, string $estado = 'P', string $vigencia = '2026'): void {
            $this->db->table('tesoordenpago')->insert(['id_orden' => $id, 'vigencia' => $vigencia, 'id_rp' => $rp, 'estado' => $estado]);
            $this->db->table('tesoordenpago_det')->insert([['id_orden' => $id, 'valor' => 100, 'tipo_mov' => '201'], ['id_orden' => $id, 'valor' => 50, 'tipo_mov' => '401']]);
        };
        foreach ([1, 2, 3, 4, 5] as $numero) {
            $orden($numero, $numero);
        }
        $orden(6, 1, 'S');
        $orden(7, 1, 'P', '2025');

        $this->assertSame(200.0, $this->certificado()->contratos[0]->pagado, 'Los RP 1 y 2, una vez cada uno.');
    }

    public function test_sin_tipo_vale_el_de_la_solicitud_de_su_cdp(): void
    {
        $this->contrato(1, ['tipo_contrato' => 0]);
        $this->contrato(2, ['tipo_contrato' => 0, 'tipo_documento' => 0]);
        $this->contrato(3, ['tipo_contrato' => 0]);
        $this->db->table('plan_solicitud_cdp')->insert([['id' => 8, 'tipo_contrato_o_acto' => 1, 'tipo_contrato' => 3], ['id' => 9, 'tipo_contrato_o_acto' => 2, 'tipo_contrato' => 0]]);
        $this->db->table('ccpet_solicitud_cdp')->insert([['id_solicitud_cdp' => 8, 'vigencia' => '2026', 'consecutivo' => 11], ['id_solicitud_cdp' => 9, 'vigencia' => '2026', 'consecutivo' => 12]]);

        $this->assertSame(['Suministro y/o compraventa', 'Acto administrativo', 'No especificado'], array_map(static fn (ContratoCertificado $contrato): string => $contrato->tipo(), $this->certificado()->contratos));
    }

    public function test_las_funciones_quedan_en_su_contrato_y_en_la_auditoria(): void
    {
        $this->contrato(1);
        $this->contrato(2);
        $funciones = new FuncionesContrato($this->db);

        $this->assertSame(['Atender', 'Archivar'], $funciones->guardar(1, "1. Atender\n\n- Archivar", $this->auditoria()));
        $this->assertSame([['Atender', 'Archivar'], []], array_map(static fn (ContratoCertificado $contrato): array => $contrato->funciones, $this->certificado()->contratos));
        $funciones->guardar(1, "Atender\nInformar", $this->auditoria());
        $funciones->guardar(1, "Atender\nInformar", $this->auditoria());
        $this->assertCount(2000, $funciones->guardar(2, str_repeat("ab\r\n", 2000), $this->auditoria()), 'El salto de línea del formulario cuenta como una letra.');
        $this->db->table('auditoria')->where('consecutivo', '2')->delete();
        $this->db->table('ccp_registro_contrato_funciones')->where('registro_id', 2)->delete();
        $this->db->table('ccpet_auditoria')->where('consecutivo', '2')->delete();
        $funciones->guardar(1, ' ', $this->auditoria());

        $this->assertSame(0, $this->db->table('ccp_registro_contrato_funciones')->count());
        $detalles = $this->db->table('auditoria')->where('accion', 'editar')->pluck('detalle')->map(static fn (string $detalle): array => json_decode($detalle, true))->all();
        $this->assertSame(['Registro|1 de 2026'], $detalles[0]['cabecera']);
        $this->assertSame(
            [['Agregada|Atender', 'Agregada|Archivar'], ['Eliminada|Archivar', 'Agregada|Informar'], ['Eliminada|Atender', 'Eliminada|Informar']],
            array_map(static fn (array $detalle): array => $detalle['detalle']['contenido'], $detalles),
            'Guardar lo mismo no deja otra entrada.',
        );
        $this->assertSame([3, 3, 3], $this->db->table('ccpet_auditoria')->pluck('ccpet_funciones_id')->all());
    }

    #[DataProvider('funcionesQueNoSeGuardan')]
    public function test_no_guarda_las_funciones(string $estado, string $texto): void
    {
        $this->contrato(1, ['estado' => $estado]);
        try {
            (new FuncionesContrato($this->db))->guardar(1, $texto, $this->auditoria());
            $this->fail('Debía rechazarlas.');
        } catch (InvalidCertificadoContratos) {
            $this->assertSame([0, 0], [$this->db->table('ccp_registro_contrato_funciones')->count(), $this->db->table('auditoria')->count()]);
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function funcionesQueNoSeGuardan(): iterable
    {
        yield 'contrato anulado' => ['N', 'Atender'];
        yield 'texto muy largo' => ['A', str_repeat('a', FuncionesContrato::MAXIMO + 1)];
    }

    public function test_sin_contratos_sale_vacio_y_sin_tercero_se_dice(): void
    {
        $this->assertSame([], $this->certificado()->contratos);
        $this->expectException(InvalidCertificadoContratos::class);
        $this->certificado('404');
    }

    public function test_el_departamento_de_la_entidad(): void
    {
        $query = new CertificadoContratosQuery($this->db);
        $this->assertSame('', $query->departamento());

        $this->db->table('configbasica')->insert(['depto' => '50', 'estado' => 'S']);
        $this->db->table('danedpto')->insert(['danedpto' => '50', 'nombredpto' => 'META']);
        $this->assertSame('META', $query->departamento());
    }

    public function test_la_migracion_da_la_llave_al_que_ya_estaba_y_conserva_sus_firmantes(): void
    {
        $this->db->table('adm_firma')->insert([['id' => 4, 'nombre' => 'Certificados de contratos por tercero', 'modulo_id' => 9, 'estado' => 1], ['id' => 45, 'nombre' => 'Certificados de contratos por tercero', 'modulo_id' => 11, 'estado' => 1]]);
        $firmante = ['firma_id' => 45, 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-06-30'];
        $this->db->table('adm_firma_det')->insert([
            $firmante + ['usuario' => 2, 'cargo' => 'Segundo', 'orden' => 3],
            $firmante + ['usuario' => 404, 'cargo' => 'Ya no es usuario', 'orden' => 1],
            $firmante + ['usuario' => 1, 'cargo' => ' Técnico ', 'orden' => 2],
        ]);
        $this->migrar();
        $this->migrar();

        $this->assertSame([45], $this->db->table('adm_firma')->whereNotNull('llave')->pluck('id')->all());
        $this->assertSame(2, $this->db->table('adm_firma')->count());
        $firmantes = fn (string $fecha): array => (new DocumentSigners($this->db))->onDate(DocumentoFirmado::CertificadoContratos, $fecha, new InMemoryUserDirectory(InMemoryUserDirectory::user(1), InMemoryUserDirectory::user(2)));
        $this->assertEquals([new Signatory('User 1', 'Técnico'), new Signatory('User 2', 'Segundo')], $firmantes('2026-06-30'));
        $this->assertSame([], $firmantes('2026-07-01'));

        $this->db->table('adm_firma')->update(['estado' => 0]);
        $this->assertSame([], $firmantes('2026-06-30'));
    }

    public function test_la_migracion_lo_registra_si_no_estaba(): void
    {
        $this->migrar();
        $this->migrar();

        $this->assertSame([[DocumentoFirmado::CertificadoContratos->value, 11]], $this->db->table('adm_firma')->get()->map(static fn (object $fila): array => [$fila->llave, $fila->modulo_id])->all());
    }

    private function auditoria(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 5, 7, '127.0.0.1', '2026-12-30 08:00:00'), '1007', 'Ana', 'Certificados de contratos por tercero');
    }

    private function certificado(string $documento = '123'): CertificadoContratos
    {
        return (new CertificadoContratosQuery($this->db))->certificado(new FiltrosCertificado($documento, '2026-01-01', '2026-12-31', '2026-06-01'));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function contrato(int $id, array $datos = []): void
    {
        $this->db->table('ccp_registro_contrato')->insert($datos + [
            'id' => $id, 'codigo' => $id, 'contrato' => "0{$id}", 'fecha' => '2026-01-20', 'vigencia' => '2026', 'cdp' => $id + 10, 'tercero' => '123', 'tipo_contrato' => 4, 'tipo_documento' => 1,
            'valor' => 1000, 'objeto' => 'PRESTAR SERVICIOS', 'estado' => 'A', 'fecha_inicio' => '2026-02-03', 'fecha_terminacion' => '2026-08-31', 'es_adicion' => 0,
        ]);
    }

    private function migrar(): void
    {
        $con = new class ($this->db) {
            public function __construct(private readonly Connection $db)
            {
            }

            /**
             * @param  list<mixed>  $valores
             * @return array<string, mixed>
             */
            public function select(string $sql, array $valores): array
            {
                return (array) ($this->db->selectOne($sql, $valores) ?? []);
            }

            /** @param  list<mixed>  $valores */
            public function insert(string $sql, array $valores): void
            {
                $this->db->insert($sql, $valores);
            }

            /** @param  list<mixed>  $valores */
            public function update(string $sql, array $valores): void
            {
                $this->db->update($sql, $valores);
            }
        };
        $codigo = (string) file_get_contents(dirname(__DIR__, 5).'/Database/Migraciones/2026_12_30_000176_add_llave_firma_certificado_contratos.php');
        $codigo = str_replace('new class($con) extends Migration {', 'new class($con) { public function __construct(private $con) {}', substr($codigo, 5), $cuantas);
        $this->assertSame(1, $cuantas);
        (static fn ($con) => eval($codigo))($con)->up();
    }
}
