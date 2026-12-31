<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\Seguimiento;

use App\Audit\AuditContext;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Disk;
use App\Storage\Zone;
use Modules\Contratacion\RegistroContrato\DocumentoContrato;
use Modules\Contratacion\Seguimiento\AportesAlPlanQuery;
use Modules\Contratacion\Seguimiento\ContratoSeguido;
use Modules\Contratacion\Seguimiento\ContratosQuery;
use Modules\Contratacion\Seguimiento\ContratosSearch;
use Modules\Contratacion\Seguimiento\Expediente;
use Modules\Contratacion\Seguimiento\ExpedientePdf;
use Modules\Contratacion\Seguimiento\ExpedienteQuery;
use Modules\Contratacion\Seguimiento\Hecho;
use Modules\Contratacion\Seguimiento\InvalidNovedad;
use Modules\Contratacion\Seguimiento\Novedad;
use Modules\Contratacion\Seguimiento\NovedadRecorder;
use Modules\Contratacion\Seguimiento\ReporteSeguimientoPdf;
use Modules\Contratacion\Seguimiento\ReporteSeguimientoSpreadsheet;
use Modules\Contratacion\Seguimiento\ReportesQuery;
use Modules\Contratacion\Seguimiento\SituacionContrato;
use Modules\Contratacion\Seguimiento\TipoReporte;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpDatabase;

/**
 * El seguimiento sobre los RP de ConsolidadoRpDatabase: el contrato 1 (CDP 11,
 * RP 1 de 1.250 con 500 obligados y pagados) con su adición, el registro 3 (CDP 13, RP 3 de
 * 800, todo del proyecto B1), y el contrato 4, sin RP.
 */
final class SeguimientoTest extends TestCase
{
    use ConsolidadoRpDatabase {
        tearDown as borrarBase;
    }

    private const string CORTE = '2025-07-31';

    /** @var list<string> */
    private array $temporales = [];

    protected function setUp(): void
    {
        Storage::fake();
        $this->consolidadoDatabase();
        foreach ([
            "ALTER TABLE ccpetrp ADD estado VARCHAR(1) NOT NULL DEFAULT 'S'",
            "ALTER TABLE tesoordenpago ADD conceptorden VARCHAR(300) NOT NULL DEFAULT ''",
            "ALTER TABLE plan_banco_proyectos ADD pdt_id INT DEFAULT 1, ADD estado VARCHAR(1) DEFAULT 'S'",
            'ALTER TABLE ccpproyectospresupuesto ADD vigencia VARCHAR(4) DEFAULT 2025',
            'ALTER TABLE ccpetprogramas ADD nombre VARCHAR(200)',
            'ALTER TABLE ccpetproductos ADD id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, ADD producto VARCHAR(300), ADD unidad_medida VARCHAR(100)',
            "CREATE TABLE ccp_registro_contrato (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo INT, contrato VARCHAR(100), fecha DATE, vigencia VARCHAR(5), cdp SMALLINT, tercero VARCHAR(50),
                tipo_contrato INT DEFAULT 4, valor DOUBLE, plazo VARCHAR(20) DEFAULT '', plazo_dias INT DEFAULT 0, objeto VARCHAR(800) DEFAULT '', estado ENUM('S','N','A') DEFAULT 'A', fecha_inicio DATE,
                fecha_terminacion DATE, secop_codigo VARCHAR(100), secop_url VARCHAR(255), forma_pago TEXT, garantias VARCHAR(1), cuenta_banco VARCHAR(20), es_adicion TINYINT(1) DEFAULT 0,
                tipo_documento INT DEFAULT 1, supervisor INT DEFAULT 0, es_reserva TINYINT(1) DEFAULT 0)",
            "CREATE TABLE ccp_registro_contrato_adiciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, registro_id INT, registro_id_principal INT, estado ENUM('S','N') DEFAULT 'S')",
            'CREATE TABLE ccp_registro_contrato_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo INT, descripcion VARCHAR(300), unidad VARCHAR(50), cantidad DOUBLE, valor_unitario DOUBLE, valor_total DOUBLE)',
            "CREATE TABLE ccp_registro_contrato_documentos (id INT NOT NULL, codigo INT, nombre_tipo VARCHAR(100), tipo VARCHAR(100), nombre VARCHAR(200) DEFAULT '', ruta VARCHAR(200), subido_por VARCHAR(25) DEFAULT '',
                subido_en DATETIME NULL, estado CHAR(1) DEFAULT 'S', eliminado_por VARCHAR(25) DEFAULT '', eliminado_en DATETIME NULL, fecha DATE)",
            'CREATE TABLE ccpet_solicitud_cdp (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_solicitud_cdp INT, vigencia VARCHAR(4), consecutivo INT)',
            'CREATE TABLE plan_solicitud_cdp (id INT NOT NULL PRIMARY KEY, id_paa INT, certificado_paa_id INT DEFAULT 0, consecutivo INT, vigencia VARCHAR(4), fecha_solicitud DATE, objeto VARCHAR(300))',
            'CREATE TABLE plan_solicitud_cdp_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_solicitud_cdp INT, certificado_id INT, valor DOUBLE)',
            'CREATE TABLE contraplancompras (id INT NOT NULL PRIMARY KEY, modalidad VARCHAR(2), codplan INT, fecharegistro DATE, descripcion VARCHAR(300), valortotalest DOUBLE)',
            'CREATE TABLE inve_certificado_paa (id INT NOT NULL PRIMARY KEY, codigo INT, fecha DATE, descripcion VARCHAR(300), valor_solicitado DOUBLE)',
            'CREATE TABLE contrasolicitudproyecto (codigo INT NOT NULL PRIMARY KEY, consecutivo INT, vigencia VARCHAR(4), fecha DATE, descripcion VARCHAR(300), estado VARCHAR(1))',
            'CREATE TABLE plan_modalidad_seleccion (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo INT, nombre VARCHAR(200))',
            'CREATE TABLE ccpetcdp (vigencia VARCHAR(4), consvigencia INT, tipo_mov VARCHAR(3), fecha DATE, objeto VARCHAR(300), valor DOUBLE)',
            'CREATE TABLE ccpetcdp_detalle (vigencia VARCHAR(4), consvigencia INT, tipo_mov VARCHAR(3), bpim VARCHAR(50), indicador_producto VARCHAR(50), fuente VARCHAR(30), valor DOUBLE)',
            'CREATE TABLE ccpetsectores (codigo VARCHAR(2), nombre VARCHAR(200))',
            'CREATE TABLE plan_pdt (id INT, nombre_pdt VARCHAR(200))',
            'CREATE TABLE plan_certificado_metas (cab_id INT, banco_proyecto_id INT, indicador VARCHAR(20), codigo VARCHAR(20), periodo VARCHAR(4), cantidad DOUBLE)',
            'CREATE TABLE plan_indicativo_cab (id INT, pdt_id INT, estado VARCHAR(1))',
            'CREATE TABLE plan_indicativo_det_metas (id INT, plan_id INT, indicador VARCHAR(20), codigo VARCHAR(20), nombre VARCHAR(200), unidad VARCHAR(50), tendencia VARCHAR(20), linea_base DOUBLE, cantidad DOUBLE, cuatrenio TEXT)',
            'CREATE TABLE plan_indicativo_det_lineas (plan_id INT, linea_id INT)',
            'CREATE TABLE plan_eje_estrategico (id INT, nombre VARCHAR(200))',
            'CREATE TABLE plan_banco_proyectos_det (id INT, banco_proyecto_id INT, vigencia VARCHAR(4), indicador VARCHAR(20), meta VARCHAR(20), fuente VARCHAR(30), medio_pago VARCHAR(5), valor DOUBLE)',
            'CREATE TABLE usuarios (id_usu INT, nom_usu VARCHAR(100))',
            "CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT, opcion_id INT, usuario_id INT, accion VARCHAR(20), ip VARCHAR(100), nombre_funcion VARCHAR(300), fecha DATETIME, consecutivo TEXT, detalle TEXT)",
            "CREATE TABLE contratacion_novedades (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, registro_id INT NOT NULL, tipo VARCHAR(20) NOT NULL, fecha DATE NOT NULL, descripcion TEXT NOT NULL, numero VARCHAR(200) NOT NULL DEFAULT '', hasta DATE NULL,
                parte VARCHAR(200) NOT NULL DEFAULT '', valor DECIMAL(18,2) NULL, avance DECIMAL(5,2) NULL, archivo VARCHAR(200) NOT NULL DEFAULT '', estado CHAR(1) NOT NULL DEFAULT 'S', creado_por VARCHAR(100) NOT NULL DEFAULT '',
                creado_en DATETIME NOT NULL, anulado_por VARCHAR(100) NOT NULL DEFAULT '', anulado_en DATETIME NULL, motivo_anulacion VARCHAR(500) NOT NULL DEFAULT '')",
        ] as $sql) {
            $this->db->statement($sql);
        }
        $registro = fn (int $id, array $datos): bool => $this->db->table('ccp_registro_contrato')->insert($datos + [
            'id' => $id, 'codigo' => $id, 'contrato' => (string) $id, 'fecha' => '2025-01-20', 'vigencia' => '2025', 'cdp' => $id + 10, 'tercero' => '123', 'valor' => 1250, 'objeto' => 'Mantener las vías',
            'fecha_inicio' => '2025-02-03', 'fecha_terminacion' => '2025-08-31', 'supervisor' => 123, 'secop_codigo' => 'CD 1', 'tipo_contrato' => 1, 'secop_url' => 'javascript:alert(1)',
        ]);
        $registro(1, []);
        $registro(3, ['contrato' => 'ADICION 001', 'fecha' => '2025-04-01', 'valor' => 800, 'fecha_inicio' => '2025-09-01', 'fecha_terminacion' => '2025-10-31']);
        $registro(4, []);
        $this->db->table('ccp_registro_contrato_det')->insert(['codigo' => 1, 'descripcion' => 'Gravilla', 'unidad' => 'm3', 'cantidad' => 2, 'valor_unitario' => 625, 'valor_total' => 1250]);
        foreach ([[11, '2025-01-10', '', '', 1250], [13, '2025-03-25', 'B1', '1702001000', 800]] as [$cdp, $fecha, $bpin, $indicador, $valor]) {
            $this->db->table('ccpetcdp')->insert(['vigencia' => '2025', 'consvigencia' => $cdp, 'tipo_mov' => '201', 'fecha' => $fecha, 'objeto' => 'Vías', 'valor' => $valor]);
            $this->db->table('ccpetcdp_detalle')->insert(['vigencia' => '2025', 'consvigencia' => $cdp, 'tipo_mov' => '201', 'bpim' => $bpin, 'indicador_producto' => $indicador, 'fuente' => '1.2.1', 'valor' => $valor]);
        }
        $this->db->table('ccpet_solicitud_cdp')->insert(['id_solicitud_cdp' => 6, 'vigencia' => '2025', 'consecutivo' => 11]);
        $this->db->table('plan_solicitud_cdp')->insert(['id' => 6, 'id_paa' => 8, 'consecutivo' => 21, 'vigencia' => '2025', 'fecha_solicitud' => '2025-01-08', 'objeto' => 'Vías']);
        $this->db->table('plan_solicitud_cdp_det')->insert(['id_solicitud_cdp' => 6, 'certificado_id' => 31, 'valor' => 1250]);
        $this->db->table('contraplancompras')->insert(['id' => 8, 'modalidad' => '12', 'codplan' => 5, 'fecharegistro' => '2025-01-02', 'descripcion' => 'Vías', 'valortotalest' => 2000]);
        $this->db->table('contrasolicitudproyecto')->insert(['codigo' => 31, 'consecutivo' => 3, 'vigencia' => '2025', 'fecha' => '2025-01-05', 'descripcion' => 'Certificado', 'estado' => 'S']);
        $this->db->table('plan_banco_proyectos')->insert(['id' => 1, 'bpin' => 'B1', 'objeto' => 'Vías rurales', 'pdt_id' => 1]);
        $this->db->table('ccpetproductos')->insert(['codigo_indicador' => '1702001000', 'indicador_producto' => 'Vías mejoradas', 'producto' => 'Vía']);
        $this->db->table('ccpetsectores')->insert(['codigo' => '17', 'nombre' => 'Agricultura']);
        $this->db->table('plan_pdt')->insert(['id' => 1, 'nombre_pdt' => 'Plan 2024-2027']);
        $this->db->table('plan_indicativo_cab')->insert(['id' => 1, 'pdt_id' => 1, 'estado' => 'S']);
        $this->db->table('plan_indicativo_det_metas')->insert(['id' => 1, 'plan_id' => 1, 'indicador' => '1702001000', 'codigo' => '1.1', 'nombre' => 'Mejorar 10 km', 'unidad' => 'km', 'tendencia' => 'acumulada', 'linea_base' => 0, 'cantidad' => 10, 'cuatrenio' => '[]']);
        $this->db->table('plan_banco_proyectos_det')->insert(['id' => 1, 'banco_proyecto_id' => 1, 'vigencia' => '2025', 'indicador' => '1702001000', 'meta' => '1.1', 'fuente' => '1.2.1', 'medio_pago' => 'CSF', 'valor' => 800]);
        $this->db->table('usuarios')->insert(['id_usu' => 7, 'nom_usu' => 'Ana']);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), array_filter($this->temporales, is_file(...)));
        $this->borrarBase();
    }

    public function test_la_hoja_de_vida_va_desde_el_plan_de_adquisiciones_hasta_el_pago(): void
    {
        $expediente = $this->expediente(3);

        $this->assertSame(1, $expediente->seguido->contrato->principal->id, 'La adición abre su contrato.');
        $this->assertSame([
            '2025-01-02 Plan anual de adquisiciones 5', '2025-01-05 Certificado de proyecto 3', '2025-01-08 Solicitud de CDP 21', '2025-01-10 CDP 11', '2025-01-20 Registro del contrato 1',
            '2025-02-01 RP 1', '2025-02-03 Inicio según el registro', '2025-03-25 CDP 13', '2025-04-01 RP 3', '2025-04-01 Adición, registro 3', '2025-05-01 Obligación 10', '2025-05-03 Obligación 13',
            '2025-05-10 Egreso 20', '2025-05-11 Egreso 21', '2025-10-31 Terminación según el plazo',
        ], array_map(static fn (Hecho $hecho): string => "{$hecho->fecha} {$hecho->titulo}", $expediente->hechos));
        $this->assertTrue($expediente->hechos[14]->previsto);
        $this->assertSame(['done', 'done', 'done', 'done', 'done', 'current', 'pending'], array_column($expediente->pasos(), 'state'));
        $this->assertSame([['descripcion' => 'Gravilla', 'unidad' => 'm3', 'cantidad' => 2.0, 'unitario' => 625.0, 'total' => 1250.0]], $expediente->items);
        $this->assertSame('', $expediente->datos['secop_url'], 'Una dirección que no es de la web no se pinta como enlace.');
        $this->assertNull($this->expedientes()->de(99, self::CORTE));
    }

    public function test_el_proyecto_se_une_solo_a_los_registros_que_paga(): void
    {
        $expediente = $this->expediente(1);
        $aporte = $expediente->aportes[0];

        $this->assertCount(1, $expediente->aportes);
        $this->assertSame(['B1', 'Vías rurales', '17 - Agricultura', 'Plan 2024-2027', 800.0, 800.0, 800.0], [$aporte->bpin, $aporte->proyecto, $aporte->sector, $aporte->plan, $aporte->cdp, $aporte->compromiso, $aporte->pago]);
        $this->assertSame(['1.1'], array_column($aporte->metas, 'codigo'));
        $uniones = $expediente->cadena()['uniones'];
        $this->assertContains(['proyecto-B1', 'registro-3'], $uniones);
        $this->assertNotContains(['proyecto-B1', 'registro-1'], $uniones);
        $this->assertContains(['rp-2025-3', 'orden-13'], $uniones);
        $this->assertContains(['orden-13', 'egreso-21'], $uniones);
    }

    public function test_registra_una_novedad_con_su_pdf_y_la_audita(): void
    {
        $this->registrar(3, ['tipo' => 'poliza', 'fecha' => '2025-02-05', 'numero' => 'P-1', 'parte' => 'Seguros', 'hasta' => '2025-08-10'], 'poliza.pdf');

        $fila = $this->db->table('contratacion_novedades')->first();
        $this->assertSame([1, 'Ana', 'S'], [(int) $fila->registro_id, $fila->creado_por, $fila->estado], 'Queda en el contrato, aunque se registre desde su adición.');
        $this->assertTrue($this->disco()->exists(DocumentoContrato::DIRECTORY.$fila->archivo));
        $auditoria = $this->db->table('auditoria')->first();
        $this->assertSame(['crear', NovedadRecorder::FUNCION, '1'], [$auditoria->accion, $auditoria->nombre_funcion, $auditoria->consecutivo]);
        $this->assertStringContainsString('Aseguradora|Seguros', $auditoria->detalle);

        $expediente = $this->expediente(1);
        $this->assertSame(['Novedades'], array_column($expediente->archivos, 'etapa'));
        $this->assertSame(['Póliza vencida o por vencer'], array_values(array_intersect(array_column($expediente->seguido->alertas(), 'nombre'), [ContratoSeguido::POLIZA])));
        $this->assertSame([['Ana', 'Crear']], array_map(static fn (array $cambio): array => [$cambio['usuario'], $cambio['accion']], $expediente->cambios));
    }

    public function test_lo_que_no_se_registra_no_deja_nada(): void
    {
        foreach ([[1, ['tipo' => 'reinicio', 'fecha' => '2025-03-01'], 'a.pdf', 'tipo'], [1, ['tipo' => 'inicio', 'fecha' => '2025-02-03'], 'a.exe', 'pdf'], [99, ['tipo' => 'inicio', 'fecha' => '2025-02-03'], 'a.pdf', '']] as [$id, $datos, $archivo, $campo]) {
            try {
                $this->registrar($id, $datos, $archivo);
                $this->fail('Debía rechazarla.');
            } catch (InvalidNovedad $error) {
                $this->assertSame($campo, $error->campo);
            }
        }
        $this->assertSame([0, 0], [$this->db->table('contratacion_novedades')->count(), $this->db->table('auditoria')->count()]);
        $this->assertSame([], $this->disco()->files(DocumentoContrato::DIRECTORY));
    }

    public function test_la_novedad_cambia_la_situacion_y_anularla_la_devuelve(): void
    {
        $this->assertSame(SituacionContrato::EnEjecucion, $this->contrato(1)->situacion());
        $id = $this->registrar(1, ['tipo' => 'suspension', 'fecha' => '2025-07-01', 'hasta' => '2025-07-15']);
        $suspendido = $this->contrato(1);
        $this->assertSame(SituacionContrato::Suspendido, $suspendido->situacion());
        $this->assertContains(ContratoSeguido::SUSPENSION, array_column($suspendido->alertas(), 'nombre'));

        $this->grabador()->anular(1, $id, 'Era de otro contrato', $this->auditoria(), 'Ana');

        $this->assertSame(SituacionContrato::EnEjecucion, $this->contrato(1)->situacion());
        $this->assertStringContainsString('Vigente → Anulada', (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle'));
        $this->expectException(InvalidNovedad::class);
        $this->grabador()->anular(1, $id, 'Otra vez', $this->auditoria(), 'Ana');
    }

    public function test_los_filtros_cuentan_por_situacion_y_el_numero_exacto_los_ignora(): void
    {
        $contratos = (new ContratosQuery($this->db))->todos(self::CORTE);
        $ids = static fn (array $entrada): array => array_map(static fn (ContratoSeguido $seguido): int => $seguido->contrato->principal->id, ContratosSearch::fromInput($entrada)->deSituacion(ContratosSearch::fromInput($entrada)->filtrar($contratos)));

        $this->assertSame([4, 1], $ids([]));
        $this->assertSame([4], $ids(['estado' => 'sin_rp']));
        $this->assertSame([1], $ids(['numero' => '1', 'estado' => 'sin_rp', 'fecha_inicial' => '2025-06-01']));
        $this->assertSame([1], $ids(['cdp' => '13', 'fecha_inicial' => '2025-06-01']), 'El CDP de su adición, de cualquier fecha.');
        $this->assertSame([1], $ids(['valor' => '2,050']), 'El valor con la adición.');
        $this->assertSame([], $ids(['fecha_inicial' => '2025-06-01']));
    }

    public function test_cada_reporte_sale_igual_en_el_pdf_y_en_el_excel(): void
    {
        $this->registrar(1, ['tipo' => 'poliza', 'fecha' => '2025-02-05', 'numero' => 'P-1', 'parte' => 'Seguros', 'hasta' => '2025-12-31', 'valor' => '100']);
        $entidad = new Issuer('MUNICIPIO', '800');
        $filas = [];
        foreach (TipoReporte::cases() as $tipo) {
            $corte = $tipo === TipoReporte::Liquidar ? '2026-04-01' : self::CORTE;
            $reporte = (new ReportesQuery($this->db))->reporte($tipo, ContratosSearch::fromInput([]), $corte);
            $filas[$tipo->value] = count($reporte->filas);
            foreach ($reporte->filas as $fila) {
                $this->assertSame([], array_diff(array_column($reporte->columnas, 'key'), array_keys($fila)), $tipo->value);
            }
            $this->assertStringStartsWith('%PDF', (new ReporteSeguimientoPdf($entidad, $reporte, impresoEn: '31/07/2025 08:00'))->build()->render()->Output('', 'S'));
            $this->assertGreaterThan(0, (new ReporteSeguimientoSpreadsheet($entidad, $reporte, '31/07/2025 08:00'))->build()->getActiveSheet()->getHighestDataRow());
        }

        $this->assertSame(['contratos' => 2, 'vencimientos' => 1, 'liquidar' => 1, 'supervisores' => 1, 'contratistas' => 1, 'plan' => 1, 'novedades' => 1, 'polizas' => 1], $filas);
        $porLiquidar = (new ReportesQuery($this->db))->reporte(TipoReporte::Liquidar, ContratosSearch::fromInput([]), '2026-04-01');
        $this->assertSame(['Unilateral', 152], [$porLiquidar->filas[0]['plazo'], $porLiquidar->filas[0]['dias']]);
    }

    public function test_el_reporte_de_novedades_mira_la_fecha_de_la_novedad(): void
    {
        $this->registrar(1, ['tipo' => 'observacion', 'fecha' => '2025-06-05', 'descripcion' => 'Visita']);
        $filas = fn (string $desde): int => count((new ReportesQuery($this->db))->reporte(TipoReporte::Novedades, ContratosSearch::fromInput(['fecha_inicial' => $desde]), self::CORTE)->filas);

        $this->assertSame([1, 0], [$filas('2025-06-01'), $filas('2025-06-06')], 'El contrato es de enero.');
    }

    public function test_la_hoja_de_vida_se_imprime(): void
    {
        $this->assertStringStartsWith('%PDF', (new ExpedientePdf(new Issuer('MUNICIPIO', '800'), $this->expediente(1)))->render()->Output('', 'S'));
    }

    public function test_los_de_un_tercero_traen_sus_novedades(): void
    {
        $this->registrar(1, ['tipo' => 'terminacion', 'fecha' => '2025-06-30']);
        $terminaciones = [];
        foreach ((new ContratosQuery($this->db))->delTercero('123', self::CORTE) as $seguido) {
            $terminaciones[$seguido->contrato->principal->id] = $seguido->terminacion();
        }
        ksort($terminaciones);

        $this->assertSame([1 => '2025-06-30', 4 => '2025-08-31'], $terminaciones);
        $this->assertSame([], (new ContratosQuery($this->db))->delTercero('900633164', self::CORTE));
    }

    public function test_sin_la_tabla_se_consulta_y_no_se_registra(): void
    {
        $this->db->statement('DROP TABLE contratacion_novedades');

        $this->assertCount(2, (new ContratosQuery($this->db))->todos(self::CORTE));
        $this->expectExceptionMessage('Hay que actualizar la base de datos');
        $this->registrar(1, ['tipo' => 'inicio', 'fecha' => '2025-02-03']);
    }

    public function test_un_contrato_de_funcionamiento_no_aporta_al_plan(): void
    {
        $this->assertSame([4 => []], (new AportesAlPlanQuery($this->db))->de([$this->contrato(4)], self::CORTE));
    }

    private function contrato(int $id): ContratoSeguido
    {
        return (new ContratosQuery($this->db))->delRegistro($id, self::CORTE) ?? throw new \LogicException("Sin el contrato {$id}");
    }

    private function expedientes(): ExpedienteQuery
    {
        return new ExpedienteQuery($this->db, $this->disco());
    }

    private function expediente(int $id): Expediente
    {
        return $this->expedientes()->de($id, self::CORTE) ?? throw new \LogicException("Sin el contrato {$id}");
    }

    /**
     * @param  array<string, string>  $datos
     */
    private function registrar(int $id, array $datos, string $archivo = ''): int
    {
        $pdf = null;
        if ($archivo !== '') {
            $temporal = (string) tempnam(sys_get_temp_dir(), 'nov');
            file_put_contents($temporal, '%PDF-1.4');
            $this->temporales[] = $temporal;
            $pdf = ['name' => $archivo, 'tmp_name' => $temporal, 'error' => UPLOAD_ERR_OK, 'size' => 8];
        }

        return $this->grabador()->registrar($id, Novedad::desde($datos), $pdf, $this->auditoria(), 'Ana');
    }

    private function grabador(): NovedadRecorder
    {
        return new NovedadRecorder($this->db, $this->disco());
    }

    private function auditoria(): AuditContext
    {
        return new AuditContext(8, 1, 7, '10.0.0.1', self::CORTE.' 08:00:00');
    }

    private function disco(): Disk
    {
        return Storage::forTenant('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', Zone::Uploads);
    }
}
