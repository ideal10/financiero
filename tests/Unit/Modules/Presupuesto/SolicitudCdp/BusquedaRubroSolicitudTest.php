<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use Modules\Presupuesto\SolicitudCdp\BusquedaRubroSolicitud;
use Modules\Presupuesto\SolicitudCdp\LineaSolicitud;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpCatalog;
use PHPUnit\Framework\TestCase;

/**
 * El buscador de rubros de la solicitud: el de las modificaciones, con cada
 * fila como línea de la solicitud y el saldo que ella valida.
 */
final class BusquedaRubroSolicitudTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
        $this->db->statement('ALTER TABLE configbasica ADD meta INT NOT NULL DEFAULT 0');
        $this->db->statement('ALTER TABLE plan_banco_proyectos ADD objeto VARCHAR(300)');
        $this->db->statement('CREATE TABLE cuentasingresosccpet LIKE cuentasccpet');
    }

    public function test_un_rubro_de_funcionamiento_llena_la_linea_con_el_saldo_menos_las_solicitudes_pendientes(): void
    {
        $this->seedRequest(['tipo_presupuesto' => 1]);
        $this->seedRequestLine(['tipo_presupuesto' => 1, 'cuenta' => self::OPERATING_ACCOUNT, 'indicador' => '', 'id_bpin' => 0, 'cpc' => '', 'valor' => 300]);

        $resultado = $this->buscar(SolicitudCdpCatalog::OPERATING);

        $this->assertSame([1, 1], [$resultado['total'], $resultado['paginas']]);
        $fila = $resultado['filas'][0];
        $this->assertSame(
            ['16', '1', 'CSF', self::OPERATING_ACCOUNT, self::SOURCE, '', 0, '', ''],
            [$fila['budget_section'], $fila['expense_validity'], $fila['payment_method'], $fila['account'], $fila['source'], $fila['project'], $fila['project_id'], $fila['program'], $fila['sector']],
        );
        $this->assertSame(['Papelería', 'Libre destinación', 'ADMINISTRACION CENTRAL', 'Vigencia actual'], [$fila['nombre'], $fila['nombre_fuente'], $fila['nombre_dependencia'], $fila['nombre_vigencia']]);
        $this->assertSame(700.0, $fila['saldo']);
    }

    public function test_al_editar_una_solicitud_sus_propios_rubros_no_restan_del_saldo(): void
    {
        $this->seedRequest();
        $this->seedRequestLine(['valor' => 250]);

        $this->assertSame(750.0, $this->buscar(SolicitudCdpCatalog::INVESTMENT)['filas'][0]['saldo']);
        $this->assertSame(1000.0, $this->buscar(SolicitudCdpCatalog::INVESTMENT, solicitud: 1)['filas'][0]['saldo']);
    }

    public function test_un_rubro_de_inversion_trae_el_proyecto_con_su_id_el_indicador_y_el_sector_sin_cuenta(): void
    {
        $this->seed('ccpproyectospresupuesto', ['id' => 200, 'idunidadej' => '16', 'codigo' => self::PROJECT, 'vigencia' => 2025, 'nombre' => 'El de 2025', 'descripcion' => '', 'valortotal' => 0, 'aprobado' => 'S', 'estado' => 'S']);

        $filas = $this->buscar(SolicitudCdpCatalog::INVESTMENT)['filas'];

        $this->assertCount(1, $filas);
        $this->assertSame(
            ['', self::PROJECT, 345, self::PROGRAM, '', '33', 'CULTURA', 'Promoción cultural', 'Eventos realizados'],
            [$filas[0]['account'], $filas[0]['project'], $filas[0]['project_id'], $filas[0]['program'], $filas[0]['goal'], $filas[0]['sector'], $filas[0]['nombre_sector'], $filas[0]['nombre'], $filas[0]['nombre_indicador']],
        );
    }

    public function test_cada_meta_es_un_rubro_aparte_y_su_saldo_se_pide_con_la_meta(): void
    {
        $this->db->table('ccpproyectospresupuesto_presupuesto')->update(['metas' => '6.3']);
        $this->seedModification('ccpet_traslados', ['bpim' => self::PROJECT, 'programatico' => self::PROGRAM, 'fuente' => self::SOURCE, 'meta' => '7.1', 'valor' => 40]);
        $metas = [];
        $busqueda = new BusquedaRubroSolicitud($this->db, new CatalogoRubros($this->db), '2026', null, function (LineaSolicitud $linea) use (&$metas): float {
            $metas[] = $linea->goal;

            return 1.0;
        });

        $filas = $busqueda->buscar(SolicitudCdpCatalog::INVESTMENT, '', '', '', 1, 25, new FiltrosRubro())['filas'];

        $devueltas = array_column($filas, 'goal');
        $this->assertSame($devueltas, $metas);
        sort($devueltas);
        $this->assertSame(['6.3', '7.1'], $devueltas);
    }

    public function test_un_rubro_con_meta_se_encuentra_por_sus_datos_aunque_su_codigo_sin_meta_no_se_reconozca(): void
    {
        $this->db->statement('ALTER TABLE plan_banco_proyectos ADD pdt_id INT');
        $this->db->statement('CREATE TABLE plan_inscripcion_proyectos (banco_proyecto_id INT)');
        $this->db->statement('CREATE TABLE plan_indicativo_cab (id INT, pdt_id INT)');
        $this->db->statement('CREATE TABLE plan_indicativo_det_metas (plan_id INT, codigo VARCHAR(200), nombre VARCHAR(200), indicador VARCHAR(20))');
        $this->db->statement('CREATE TABLE plan_banco_proyectos_det (banco_proyecto_id INT, fuente VARCHAR(50), medio_pago VARCHAR(5), meta VARCHAR(200))');
        $this->db->table('configbasica')->update(['meta' => 1]);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->update(['metas' => '6.3']);
        $busqueda = new BusquedaRubroSolicitud($this->db, new CatalogoRubros($this->db), '2026');

        $porCodigo = $busqueda->buscar(SolicitudCdpCatalog::INVESTMENT, '', '', self::PROGRAM.'-'.self::PROJECT.'-'.self::SOURCE.'-16-1-CSF', 1, 25, new FiltrosRubro());
        $porDatos = $busqueda->buscar(SolicitudCdpCatalog::INVESTMENT, '', self::PROJECT, '', 1, 100, new FiltrosRubro('16', '1', 'CSF', producto: substr(self::PROGRAM, 0, 7)));

        $this->assertSame([], $porCodigo['filas']);
        $this->assertSame([[self::PROGRAM, self::SOURCE, '6.3']], array_map(static fn (array $fila): array => [$fila['program'], $fila['source'], $fila['goal']], $porDatos['filas']));
    }

    public function test_el_tipo_de_gasto_de_la_solicitud_limita_las_cuentas(): void
    {
        $this->assertSame(1, $this->buscar(SolicitudCdpCatalog::OPERATING, '2.1.2')['total']);
        $this->assertSame(0, $this->buscar(SolicitudCdpCatalog::OPERATING, '2.1.1')['total']);
        $this->assertSame(0, $this->buscar(SolicitudCdpCatalog::DEBT)['total']);
        $this->assertSame(0, $this->buscar(SolicitudCdpCatalog::OPERATION_EXPENSES)['total']);
    }

    public function test_el_tipo_de_gasto_tambien_limita_un_rubro_escrito_completo(): void
    {
        $codigo = self::OPERATING_ACCOUNT.'-'.self::SOURCE.'-16-1-CSF';

        $this->assertSame([self::OPERATING_ACCOUNT], array_column($this->buscar(SolicitudCdpCatalog::OPERATING, '2.1.2', $codigo)['filas'], 'account'));
        $this->assertSame([], $this->buscar(SolicitudCdpCatalog::OPERATING, '2.1.1', $codigo)['filas']);
    }

    public function test_las_opciones_de_los_filtros_de_funcionamiento_no_traen_las_de_inversion(): void
    {
        $opciones = (new BusquedaRubroSolicitud($this->db, new CatalogoRubros($this->db), '2026'))->opcionesFiltro(SolicitudCdpCatalog::OPERATING);

        $this->assertSame([['codigo' => '16', 'nombre' => 'ADMINISTRACION CENTRAL']], $opciones['dependencias']);
        $this->assertSame([], $opciones['sectores']);
    }

    /**
     * @return array{filas: list<array<string, mixed>>, total: int, paginas: int}
     */
    private function buscar(string $tipo, string $cuenta = '', string $rubro = '', ?int $solicitud = null): array
    {
        return (new BusquedaRubroSolicitud($this->db, new CatalogoRubros($this->db), '2026', $solicitud))->buscar($tipo, $cuenta, '', $rubro, 1, 25, new FiltrosRubro());
    }
}
