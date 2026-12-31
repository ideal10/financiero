<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ParametroDestino;

use App\Audit\AuditContext;
use Modules\Contabilidad\ParametroDestino\Destino;
use Modules\Contabilidad\ParametroDestino\DestinoRecorder;
use Modules\Contabilidad\ParametroDestino\DestinoRepository;
use Modules\Contabilidad\ParametroDestino\InvalidDestino;
use Modules\Contabilidad\ParametroDestino\ListaDestinos;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class DestinoRecorderTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_buscar_trae_cada_destino_con_sus_cuentas(): void
    {
        $this->destinosDatabase();

        $this->assertSame([
            ['id' => 0, 'codigo' => '00', 'nombre' => 'GASTO', 'cuentas' => ['51 a 590501'], 'estado' => 'S'],
            ['id' => 1, 'codigo' => '01', 'nombre' => 'ALMACEN', 'cuentas' => ['1525 a 152590', '1511 a 151190001'], 'estado' => 'S'],
            ['id' => 3, 'codigo' => '03', 'nombre' => 'VIEJO', 'cuentas' => [], 'estado' => 'N'],
        ], $this->repository()->buscar());
        $this->assertSame(['01'], array_column($this->repository()->buscar('alma'), 'codigo'));
        $this->assertSame(['03'], array_column($this->repository()->buscar('03'), 'codigo'));
        $this->assertSame([], $this->repository()->buscar('%'));
        $this->assertSame(['03'], array_column($this->repository()->buscar('', 'N'), 'codigo'));
    }

    /** El 0 es el destino 00: por eso "ninguno" es null. */
    public function test_los_vecinos_son_los_que_existen(): void
    {
        $this->destinosDatabase();

        $this->assertSame(['anterior' => null, 'siguiente' => 1], $this->repository()->vecinos(0));
        $this->assertSame(['anterior' => 0, 'siguiente' => 3], $this->repository()->vecinos(1));
        $this->assertSame(['anterior' => 1, 'siguiente' => null], $this->repository()->vecinos(3));
        $this->assertSame(['00', '03', null], array_map($this->repository()->codigo(...), [0, 3, 2]));
    }

    public function test_el_formulario_lleva_el_nombre_de_cada_cuenta(): void
    {
        $this->destinosDatabase();
        $destino = $this->repository()->encontrar('01');

        $this->assertNotNull($destino);
        $this->assertSame([
            'codigo' => '01', 'nombre' => 'ALMACEN',
            'rangos' => [
                ['desde' => ['code' => '1525', 'name' => 'EN TRANSITO'], 'hasta' => ['code' => '152590', 'name' => 'OTROS'], 'fecha' => ''],
                ['desde' => ['code' => '1511', 'name' => ''], 'hasta' => ['code' => '151190001', 'name' => ''], 'fecha' => ''],
            ],
            'estado' => 'S',
        ], $this->repository()->formulario('01', $destino));
    }

    /** La fecha es la última que había: con la de hoy cambiarían las cuentas que ofrecen acti-cuentas*.php. */
    public function test_crear_asigna_el_codigo_siguiente_y_audita(): void
    {
        $con = $this->destinosDatabase();

        $this->assertSame('04', $this->recorder()->crear($this->destino(' OTRAS   COMPRAS ', [['1525', '152590'], ['51', '51']]), $this->auditoria()));

        $this->assertSame([['04', 'OTRAS COMPRAS', 'S']], $con->query("SELECT * FROM almdestinocompra WHERE codigo = '04'")->fetch_all());
        $this->assertSame(
            [['10', '04', '1525', '152590', 'S', '2022-01-01'], ['11', '04', '51', '51', 'S', '2022-01-01']],
            $con->query("SELECT * FROM almdestinocompra_det WHERE codigo = '04' ORDER BY id_det")->fetch_all(),
        );
        $this->assertSame(['crear', 'Destinos de compra', '04', [
            'Código' => '04', 'Nombre' => 'OTRAS COMPRAS',
        ], ['1525|152590', '51|51']], $this->auditado($con));
    }

    public function test_el_primer_destino_de_una_lista_vacia_es_el_01(): void
    {
        $con = $this->destinosDatabase();

        $this->assertSame('01', $this->recorder(ListaDestinos::SalidaAlmacen)->crear($this->destino('CONSUMO', [['51', '590501', '2027-01-01']], ListaDestinos::SalidaAlmacen), $this->auditoria()));

        $this->assertSame([['1', '01', '51', '590501', 'S', '2027-01-01']], $con->query('SELECT * FROM almdestinocompra_det_almacen')->fetch_all());
        $this->assertSame(['crear', 'Destinos de salida de almacén', '01', ['Código' => '01', 'Nombre' => 'CONSUMO'], ['51|590501|2027-01-01']], $this->auditado($con));
        $this->assertSame('3', $con->query('SELECT COUNT(*) FROM almdestinocompra')->fetch_row()[0], 'la otra lista no cambia');
    }

    /** La página anterior, al quitar varias filas a la vez, no borraba las que eran. */
    public function test_editar_quita_y_agrega_solo_las_cuentas_que_cambiaron(): void
    {
        $con = $this->destinosDatabase();

        $this->assertTrue($this->recorder()->editar('01', $this->destino('ALMACEN MUNICIPAL', [['1511', '151190001'], ['51', '590501']]), $this->auditoria()));

        $this->assertSame(
            [['9', '1511', '151190001', '2022-01-01'], ['10', '51', '590501', '2022-01-01']],
            $con->query("SELECT id_det, cuenta_inicial, cuenta_final, fecha FROM almdestinocompra_det WHERE codigo = '01' ORDER BY id_det")->fetch_all(),
        );
        $this->assertSame('1', $con->query("SELECT COUNT(*) FROM almdestinocompra_det WHERE codigo = '00'")->fetch_row()[0]);
        $this->assertSame(['editar', 'Destinos de compra', '01', [
            'Destino' => '01 - ALMACEN', 'Nombre' => 'ALMACEN → ALMACEN MUNICIPAL',
        ], ['Eliminada|1525|152590', 'Agregada|51|590501']], $this->auditado($con));
    }

    /** 1511 y 151190001 no están en el plan: la fila antigua no impide cambiar el nombre. */
    public function test_las_filas_que_ya_estaban_no_se_revisan(): void
    {
        $this->destinosDatabase();

        $this->assertTrue($this->recorder()->editar('01', $this->destino('BIENES', [['1525', '152590'], ['1511', '151190001']]), $this->auditoria()));

        $this->expectExceptionObject(new InvalidDestino('La cuenta 1511 no existe o está inactiva.'));
        $this->recorder()->editar('00', $this->destino('GASTO', [['1511', '51']]), $this->auditoria());
    }

    public function test_guardar_sin_cambios_no_escribe_ni_audita(): void
    {
        $con = $this->destinosDatabase();

        $this->assertFalse($this->recorder()->editar('00', $this->destino('GASTO', [['51', '590501']]), $this->auditoria()));
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM auditoria')->fetch_row()[0]);
    }

    public function test_inactivar_y_reactivar_quedan_en_la_auditoria(): void
    {
        $con = $this->destinosDatabase();

        $this->recorder()->cambiarEstado('00', false, $this->auditoria());
        $this->assertSame(['anular', 'Destinos de compra', '00', ['Destino' => '00 - GASTO', 'Estado' => 'Activo → Inactivo'], []], $this->auditado($con));
        $this->recorder()->cambiarEstado('00', true, $this->auditoria());
        $this->assertSame(['editar', 'Destinos de compra', '00', ['Destino' => '00 - GASTO', 'Estado' => 'Inactivo → Activo'], []], $this->auditado($con));

        $this->expectExceptionObject(new InvalidDestino('El destino ya está activo.'));
        $this->recorder()->cambiarEstado('00', true, $this->auditoria());
    }

    public function test_un_error_no_deja_nada_a_medias(): void
    {
        $con = $this->destinosDatabase();

        foreach ([['gasto', [['51', '51']], 'nombre'], ['NUEVO', [['51', '51'], ['51', '5199']], 'rangos'], ['NUEVO', [['1599', '51']], 'rangos']] as [$nombre, $rangos, $campo]) {
            try {
                $this->recorder()->crear($this->destino($nombre, $rangos), $this->auditoria());
                $this->fail("Guardó {$nombre}");
            } catch (InvalidDestino $error) {
                $this->assertSame($campo, $error->campo);
            }
        }
        $this->assertSame(['3', '3', '0'], $con->query('SELECT (SELECT COUNT(*) FROM almdestinocompra), (SELECT COUNT(*) FROM almdestinocompra_det), (SELECT COUNT(*) FROM auditoria)')->fetch_row());
    }

    public function test_no_edita_uno_que_no_existe(): void
    {
        $this->destinosDatabase();

        $this->expectExceptionObject(new InvalidDestino('El destino no existe.'));
        $this->recorder()->editar('', $this->destino('X', []), $this->auditoria());
    }

    private function destinosDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE almdestinocompra (codigo VARCHAR(5) NOT NULL, nombre VARCHAR(200) NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (codigo, estado)) ENGINE=InnoDB',
            "INSERT INTO almdestinocompra VALUES ('00', 'GASTO', 'S'), ('01', 'ALMACEN', 'S'), ('03', 'VIEJO', 'N')",
            'CREATE TABLE almdestinocompra_det (id_det INT NOT NULL PRIMARY KEY, codigo VARCHAR(5) NOT NULL, cuenta_inicial VARCHAR(50) NOT NULL, cuenta_final VARCHAR(50) NOT NULL, estado VARCHAR(1) NOT NULL, fecha DATE NOT NULL) ENGINE=InnoDB',
            "INSERT INTO almdestinocompra_det VALUES (4, '00', '51', '590501', 'S', '2021-01-01'), (5, '01', '1525', '152590', 'S', '2021-01-01'), (9, '01', '1511', '151190001', 'S', '2022-01-01')",
            "CREATE TABLE almdestinocompra_almacen (codigo VARCHAR(5) NOT NULL PRIMARY KEY, nombre VARCHAR(300) NOT NULL, estado ENUM('S','N') NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE almdestinocompra_det_almacen (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5) NOT NULL, cuenta_inicial VARCHAR(50) NOT NULL, cuenta_final VARCHAR(50) DEFAULT NULL, estado ENUM('S','N') NOT NULL, fecha DATE DEFAULT NULL) ENGINE=InnoDB",
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL, nombre VARCHAR(400) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)',
            "INSERT INTO cuentasnicsp VALUES ('51', 'DE ADMINISTRACION', 'Mayor', 'S'), ('590501', 'CIERRE', 'Mayor', 'S'), ('1525', 'EN TRANSITO ', 'Mayor', 'S'), ('152590', 'OTROS', 'Mayor', 'S'), ('1599', 'CERRADA', 'Mayor', 'N')",
            'CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(50) NOT NULL, ip VARCHAR(50) NOT NULL, nombre_funcion VARCHAR(100) NOT NULL, fecha DATETIME NOT NULL, consecutivo VARCHAR(50) NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB',
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /**
     * @param  list<list<string>>  $rangos  [desde, hasta, fecha]
     */
    private function destino(string $nombre, array $rangos, ListaDestinos $lista = ListaDestinos::Compra): Destino
    {
        return Destino::fromInput(['nombre' => $nombre, 'rangos' => json_encode(array_map(static fn (array $rango): array => ['desde' => $rango[0], 'hasta' => $rango[1], 'fecha' => $rango[2] ?? ''], $rangos))], $lista);
    }

    private function repository(): DestinoRepository
    {
        return new DestinoRepository($this->throwawayConnection(), ListaDestinos::Compra);
    }

    private function recorder(ListaDestinos $lista = ListaDestinos::Compra): DestinoRecorder
    {
        return new DestinoRecorder($this->throwawayConnection(), $lista);
    }

    private function auditoria(): AuditContext
    {
        return new AuditContext(13, 198, 7, '127.0.0.1', '2026-12-30 10:00:00');
    }

    /**
     * La última entrada: acción, función, consecutivo, encabezado y filas.
     *
     * @return array{string, string, string, array<string, string>, list<string>}
     */
    private function auditado(mysqli $con): array
    {
        $fila = $con->query('SELECT * FROM auditoria ORDER BY id DESC LIMIT 1')->fetch_assoc();
        $detalle = json_decode($fila['detalle'], true);

        $encabezado = array_map(static fn (string $par): array => explode('|', $par, 2), $detalle['cabecera']);

        return [$fila['accion'], $fila['nombre_funcion'], $fila['consecutivo'], array_column($encabezado, 1, 0), $detalle['detalle']['contenido']];
    }
}
