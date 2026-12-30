<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Inventario;

use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\InvalidInventario;
use Modules\Almacen\Inventario\Migracion\MigracionInventario;
use PHPUnit\Framework\TestCase;

/**
 * Las tablas de antes, con los defectos que tienen las de verdad: un número de
 * salida repetido, un documento marcado `R` que nadie reversó, uno anulado y
 * artículos sin unidad.
 */
final class MigracionInventarioTest extends TestCase
{
    use TablasInventario;

    protected function setUp(): void
    {
        $con = $this->inventario();
        // La entidad empieza sin nada en las tablas nuevas.
        $con->query('DELETE FROM inventario_bodegas');
        $con->query('DELETE FROM inventario_grupos');
        foreach ([
            'CREATE TABLE almbodegas (id_cc VARCHAR(2), nombre VARCHAR(100), estado VARCHAR(1))',
            'CREATE TABLE almgrupoinv (codigo VARCHAR(30), nombre VARCHAR(100), estado VARCHAR(1), concepent VARCHAR(5))',
            'CREATE TABLE almarticulos (codigo VARCHAR(30), nombre VARCHAR(300), codunspsc VARCHAR(30), grupoinven VARCHAR(4), estado VARCHAR(1))',
            'CREATE TABLE almarticulos_det (id_det INT AUTO_INCREMENT PRIMARY KEY, articulo VARCHAR(30), unidad VARCHAR(50), principal INT)',
            'CREATE TABLE almginventario_det (codigo DOUBLE, codart INT, cantidad_entrada DOUBLE, cantidad_salida DOUBLE, valortotal DOUBLE, tipomov INT, tiporeg VARCHAR(2), bodega VARCHAR(2))',
            'CREATE TABLE alm_registro_no_contable (id INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE alm_registro_no_contable_det (registro_id INT, cod_articulo VARCHAR(9), bodega TEXT, cantidad_entrada DOUBLE, cantidad_salida DOUBLE, valor_total DOUBLE)',
            "INSERT INTO almbodegas VALUES ('01', 'GENERAL', 'S'), ('02', 'VIEJA', 'N')",
            "INSERT INTO almgrupoinv VALUES ('1001', 'PAPELERIA', 'S', '23'), ('1002', 'ASEO', 'S', '99')",
            "INSERT INTO almarticulos VALUES ('00001', 'RESMA', '14111507', '1001', 'S'), ('00002', 'COMPUTADOR', '', '1001', 'N'), ('00001', 'JABON', '', '1002', 'S')",
            "INSERT INTO almarticulos_det (articulo, unidad, principal) VALUES ('100100001', 'CAJA', 0), ('100100001', 'Unidad', 1), ('100200001', '0', 1)",
            // Compra 1: 10 resmas y 3 computadores. Ajuste 1: marcado R sin reversión. Compra 2: anulada.
            "INSERT INTO almginventario (fecha, tipomov, tiporeg, codmov, estado, consec) VALUES ('2025-01-01', 1, '01', '7', 'S', 1), ('2025-01-02', 1, '04', '', 'R', 1), ('2025-01-03', 1, '01', '8', 'N', 2),
                ('2025-02-01', 2, '06', '', 'S', 43), ('2025-02-01', 2, '06', '', 'S', 43), ('2025-02-02', 2, '03', '', 'S', 1), ('2025-02-03', 4, '06', '', 'S', 1)",
            "INSERT INTO almginventario_det VALUES (1, 100100001, 10, 0, 1000.10, 1, '01', '01'), (1, 100100002, 3, 0, 3000, 1, '01', '01'), (1, 100100001, 2, 0, 200, 1, '04', '01'), (2, 100100001, 50, 0, 9999, 1, '01', '01'),
                (43, 100100001, 0, 5, 500, 2, '06', '01'), (1, 100100002, 0, 2, 2000, 2, '03', '01'), (1, 100100001, 1, 0, 100, 4, '06', '01')",
            "INSERT INTO alm_registro_no_contable VALUES (1, '2025-03-01', 'S'), (2, '2025-03-02', 'N')",
            "INSERT INTO alm_registro_no_contable_det VALUES (1, '100200001', '01', 2.5, 0, 25), (2, '100200001', '01', 9, 0, 90)",
        ] as $sql) {
            $con->query($sql);
        }
    }

    public function test_el_ensayo_dice_los_saldos_y_no_escribe_nada(): void
    {
        $plan = $this->migracion()->plan('2026-01-31');

        $this->assertSame([], $plan->bloqueos);
        $this->assertSame(['2 artículos no dicen su unidad: pasan como "Por definir".'], $plan->avisos);
        $this->assertSame(['bodegas' => 2, 'grupos' => 2, 'artículos' => 3], $plan->catalogos);
        // 10 + 2 - 5 (una sola vez) + 1 = 8 resmas y 1 computador.
        $this->assertSame([['100100001', 80_000, 80_010], ['100100002', 10_000, 100_000], ['100200001', 25_000, 2_500]], array_map(static fn (array $saldo): array => [$saldo['articulo'], $saldo['cantidad'], $saldo['costo']], $plan->saldos));
        $this->assertSame(['cuantos' => 2, 'costo' => 180_010], $plan->total(Control::Contable));
        $this->assertSame('0', (string) $this->valor('SELECT COUNT(*) FROM inventario_articulos'));
    }

    public function test_pasa_catalogos_y_saldos_sin_comprobante_y_verifica(): void
    {
        $documentos = $this->migrar();

        $this->assertCount(2, $documentos);
        $this->assertSame([], $this->migracion()->verificar());
        $this->assertSame('0', (string) $this->valor('SELECT COUNT(*) FROM comprobante_cab'));
        $this->assertSame('8.0000|800.10', $this->saldo('100100001', Control::Contable));
        $this->assertSame('2.5000|25.00', $this->saldo('100200001', Control::Administrativo));
        $this->assertSame('RESMA|14111507|Unidad|consumo|1', $this->valor("SELECT CONCAT_WS('|', nombre, unspsc, unidad, clase, activo) FROM inventario_articulos WHERE codigo = '100100001'"));
        // Inactivo antes, inactivo ahora, aunque conserve su saldo.
        $this->assertSame('Por definir|devolutivo|0', $this->valor("SELECT CONCAT_WS('|', unidad, clase, activo) FROM inventario_articulos WHERE codigo = '100100002'"));
        $this->assertSame('01:1,02:0', $this->valor("SELECT GROUP_CONCAT(codigo, ':', activo ORDER BY codigo) FROM inventario_bodegas"));
        // El concepto 99 no existe.
        $this->assertSame('1001:promedio:23,1002:promedio:', $this->valor("SELECT GROUP_CONCAT(codigo, ':', metodo, ':', concepto ORDER BY codigo) FROM inventario_grupos"));
        $this->assertSame('2026-01-31', $this->valor('SELECT fecha FROM inventario_corte'));
        $this->assertStringContainsString('RESMA', (string) $this->valor("SELECT GROUP_CONCAT(detalle) FROM auditoria WHERE nombre_funcion = 'Inventario: Saldo inicial'"));
        $this->assertElKardexCuadra();
    }

    public function test_quien_usaba_una_opcion_de_antes_puede_usar_la_nueva(): void
    {
        // Opciones 1 y 2 de antes; 4 y 5 las suyas. El rol 8 ya tenía algo en la nueva.
        $this->con->query("INSERT INTO rol_priv (id_rol, id_opcion, est_rolpriv, usuario_id, r, w, u, d) VALUES (7, 1, 'S', 0, 1, 1, 0, 0), (8, 1, 'S', 0, 1, 0, 1, 0), (8, 4, 'S', 0, 0, 1, 0, 0), (7, 3, 'S', 0, 1, 1, 1, 1)");
        $this->migrar();

        $this->assertSame('7:1100,8:1110', $this->valor("SELECT GROUP_CONCAT(id_rol, ':', r, w, u, d ORDER BY id_rol) FROM rol_priv WHERE id_opcion = 4"));
        $this->assertSame('0', (string) $this->valor('SELECT COUNT(*) FROM rol_priv WHERE id_opcion = 5'));
    }

    public function test_sin_las_opciones_nuevas_en_el_menu_no_migra(): void
    {
        $this->con->query("DELETE FROM opciones WHERE llave LIKE 'opciones.inventario.%'");

        $this->assertNoMigra('El menú no tiene las opciones nuevas');
    }

    public function test_reparte_en_varios_documentos_lo_que_no_cabe_en_uno(): void
    {
        $this->con->query("INSERT INTO almarticulos SELECT LPAD(seq + 100, 5, '0'), CONCAT('ARTICULO ', seq), '', '1001', 'S' FROM seq_1_to_600");
        $this->con->query("INSERT INTO almginventario_det SELECT 1, 100100100 + seq, 1, 0, 10, 1, '01', '01' FROM seq_1_to_600");

        $this->assertCount(3, $this->migrar());
        $this->assertSame([], $this->migracion()->verificar());
        $this->assertElKardexCuadra();
    }

    public function test_no_se_repite(): void
    {
        $this->migrar();

        $this->assertNoMigra('ya se migró');
        $this->assertSame('2', (string) $this->valor('SELECT COUNT(*) FROM inventario_documentos'));
    }

    public function test_respeta_el_metodo_que_la_entidad_escogio_antes(): void
    {
        $this->migracion()->catalogos('2026-01-31');
        $this->con->query("UPDATE inventario_grupos SET metodo = 'peps' WHERE codigo = '1001'");
        $this->migrar();

        $this->assertSame('peps', $this->valor("SELECT metodo FROM inventario_grupos WHERE codigo = '1001'"));
        $this->assertSame('3', (string) $this->valor('SELECT COUNT(*) FROM inventario_articulos'));
        $this->assertSame([], $this->migracion()->verificar());
    }

    public function test_un_saldo_negativo_impide_migrar_y_no_deja_nada(): void
    {
        $this->con->query("INSERT INTO almginventario_det VALUES (1, 100200001, 0, 4, 40, 2, '03', '01')");

        $this->assertNoMigra('100200001 en la bodega 01 (Contable): queda en negativo (-4 por -40.00)');
        $this->assertSame('0', (string) $this->valor('SELECT COUNT(*) FROM inventario_bodegas'));
    }

    public function test_una_fecha_cerrada_no_deja_nada(): void
    {
        $this->con->query("UPDATE dominios SET valor_final = '2027-01-01'");

        try {
            $this->migrar();
            $this->fail('No la rechazó.');
        } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite) {
            $this->assertSame('0', (string) $this->valor('SELECT COUNT(*) FROM inventario_articulos'));
        }
    }

    public function test_un_movimiento_posterior_al_corte_impide_migrar(): void
    {
        $this->con->query("UPDATE almginventario SET fecha = '2026-02-01' WHERE tipomov = 2 AND tiporeg = '03'");

        $this->assertNoMigra('después del corte');
    }

    public function test_verificar_dice_lo_que_cambio_despues_en_las_tablas_de_antes(): void
    {
        $this->migrar();
        $this->con->query("INSERT INTO almginventario_det VALUES (1, 100100001, 0, 1, 100, 2, '03', '01')");

        $this->assertSame(['100100001 en la bodega 01 (Contable): antes 7 por 700.10, ahora 8 por 800.10.'], $this->migracion()->verificar());
    }

    public function test_una_entidad_sin_las_tablas_de_antes_solo_queda_con_su_corte(): void
    {
        foreach (['almarticulos', 'almginventario_det', 'alm_registro_no_contable_det', 'almgrupoinv'] as $tabla) {
            $this->con->query("DROP TABLE {$tabla}");
        }

        $this->assertSame([], $this->migrar());
        $this->assertSame([], $this->migracion()->verificar());
    }

    /**
     * @return list<string>
     */
    private function migrar(): array
    {
        return $this->migracion()->migrar($this->recorder(), '2026-01-31', 7, '2026-01-31 08:00:00');
    }

    private function assertNoMigra(string $motivo): void
    {
        try {
            $this->migrar();
            $this->fail('Migró.');
        } catch (InvalidInventario $e) {
            $this->assertStringContainsString($motivo, $e->getMessage());
        }
    }

    private function saldo(string $codigo, Control $control): string
    {
        return $this->saldoDe((int) $this->valor("SELECT id FROM inventario_articulos WHERE codigo = '{$codigo}'"), (int) $this->valor("SELECT id FROM inventario_bodegas WHERE codigo = '01'"), $control);
    }

    private function migracion(): MigracionInventario
    {
        return new MigracionInventario($this->con);
    }
}
