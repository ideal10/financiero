<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\RevisionRecaudo;

use App\Pdf\Issuer;
use Illuminate\Database\Connection;
use Modules\Presupuesto\RevisionRecaudo\FiltrosRevision;
use Modules\Presupuesto\RevisionRecaudo\RecaudoRevisado;
use Modules\Presupuesto\RevisionRecaudo\RevisionRecaudo;
use Modules\Presupuesto\RevisionRecaudo\RevisionRecaudoQuery;
use Modules\Presupuesto\RevisionRecaudo\RevisionRecaudoSpreadsheet;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base con solo algunos orígenes; los que no están no se revisan. El ingreso
 * 19 tiene rubro, el 84 es del departamento y no lo tiene, y el 31 es propio y no
 * lo tiene. La retención 1 es propia, con rubro; la 2, de terceros.
 */
final class RevisionRecaudoQueryTest extends TestCase
{
    use ThrowawayDatabase;

    private Connection $db;

    protected function setUp(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $ppto = "(idrecibo INT, cuenta VARCHAR(45), valor DOUBLE, vigencia VARCHAR(4), tipo VARCHAR(10) NOT NULL DEFAULT '')";
        foreach ([
            "CREATE TABLE terceros (cedulanit VARCHAR(20), razonsocial VARCHAR(200), nombre1 VARCHAR(50) DEFAULT '', nombre2 VARCHAR(50) DEFAULT '', apellido1 VARCHAR(50) DEFAULT '', apellido2 VARCHAR(50) DEFAULT '', persona INT NOT NULL DEFAULT 1)",
            "CREATE TABLE tesoreciboscaja (id_recibos INT, fecha DATE, estado VARCHAR(1), tipo VARCHAR(2), id_recaudo INT, descripcion VARCHAR(200), valor DOUBLE, ajuste_tipo VARCHAR(5) NOT NULL DEFAULT '', ajuste_valor DOUBLE NOT NULL DEFAULT 0, ajuste_ingreso VARCHAR(5) NOT NULL DEFAULT '')",
            'CREATE TABLE tesoreciboscaja_det (id_recibos INT, ingreso VARCHAR(5), valor DOUBLE)',
            "CREATE TABLE pptorecibocajappto {$ppto}",
            'CREATE TABLE tesorecaudos (id_recaudo INT, tercero VARCHAR(20))',
            'CREATE TABLE tesoliquidapredial (idpredial INT, tercero VARCHAR(20))',
            'CREATE TABLE tesoindustria (id_industria INT, tercero VARCHAR(20))',
            'CREATE TABLE tesoingresos (codigo VARCHAR(5), nombre VARCHAR(100), terceros VARCHAR(1))',
            'CREATE TABLE tesoingresos_det (codigo VARCHAR(5), vigencia VARCHAR(4), porcentaje DOUBLE, cuentapres VARCHAR(45), estado VARCHAR(1))',
            'CREATE TABLE tesoegresos (id_egreso INT, id_orden INT, fecha DATE, estado VARCHAR(1), tercero VARCHAR(20), concepto VARCHAR(200), tipo_mov VARCHAR(3), retenciones DOUBLE)',
            'CREATE TABLE tesoegresos_retenciones (id_egreso INT, id_orden_det INT, id_retencion VARCHAR(5), valor DOUBLE)',
            'CREATE TABLE tesoordenpago (id_orden INT, fecha DATE, estado VARCHAR(1), tercero VARCHAR(20), conceptorden VARCHAR(200), tipo_mov VARCHAR(3), valorretenciones DOUBLE)',
            'CREATE TABLE tesoordenpago_retenciones (id_orden INT, id_retencion VARCHAR(5), valor DOUBLE)',
            "CREATE TABLE pptoretencionpago {$ppto}",
            'CREATE TABLE tesoretenciones (id INT, codigo VARCHAR(5), nombre VARCHAR(100), tipo VARCHAR(1), estado VARCHAR(1), terceros VARCHAR(1), retencion DOUBLE)',
            'CREATE TABLE tesoretenciones_det (id INT, codigo VARCHAR(5), conceptocausa VARCHAR(5), conceptoingreso VARCHAR(5), conceptosgr VARCHAR(5), porcentaje DOUBLE, destino VARCHAR(2), cod_presu INT)',
            'CREATE TABLE tesoretenciones_det_presu (id_retencion INT, codigo VARCHAR(5), cod_presu INT, cuentapres VARCHAR(45), cuenta_clasificadora VARCHAR(45), fuente VARCHAR(45), seccion VARCHAR(5))',
            'CREATE TABLE tesonotasbancarias_cab (id_notaban INT, id_comp INT, fecha DATE, vigencia VARCHAR(4), estado VARCHAR(1), concepto VARCHAR(200))',
            'CREATE TABLE tesonotasbancarias_det (id_notabancab INT, gastoban VARCHAR(3), valor DOUBLE)',
            "CREATE TABLE pptonotasbanppto {$ppto}",
            'CREATE TABLE tesogastosbancarios (codigo VARCHAR(3), nombre VARCHAR(100), tipo VARCHAR(1))',
            'CREATE TABLE tesogastosbancarios_det (id_det INT, codigo VARCHAR(3), vigencia VARCHAR(4), concepto VARCHAR(5), modulo VARCHAR(2), tipoconce VARCHAR(2), cuentapres VARCHAR(45), fuente VARCHAR(45), cuenta_clasificadora VARCHAR(45), estado VARCHAR(1))',
            'CREATE TABLE tesosinidentificar (id_recaudo INT, fecha DATE, tercero VARCHAR(20), concepto VARCHAR(200), valortotal DOUBLE, estado VARCHAR(1))',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('terceros')->insert(['cedulanit' => '900', 'razonsocial' => 'TIENDA SAS']);
        $this->db->table('tesorecaudos')->insert(['id_recaudo' => 10, 'tercero' => '900']);
        $this->db->table('tesoingresos')->insert([['codigo' => '19', 'nombre' => 'DELINEACION', 'terceros' => 'M'], ['codigo' => '84', 'nombre' => 'PROUNILLANOS', 'terceros' => 'D'], ['codigo' => '31', 'nombre' => 'REINTEGROS', 'terceros' => '']]);
        $linea = static fn (string $codigo, string $cuenta, string $vigencia = '2024'): array => ['codigo' => $codigo, 'vigencia' => $vigencia, 'porcentaje' => 100, 'cuentapres' => $cuenta, 'estado' => 'S'];
        $this->db->table('tesoingresos_det')->insert([$linea('19', '1.1.01'), $linea('19', '', '2020'), $linea('84', ''), $linea('31', '')]);
        $this->db->table('tesoretenciones')->insert([
            ['id' => 1, 'codigo' => '04', 'nombre' => 'ICA', 'tipo' => 'S', 'estado' => 'S', 'terceros' => '0', 'retencion' => 1],
            ['id' => 2, 'codigo' => '08', 'nombre' => 'SERVICIOS', 'tipo' => 'S', 'estado' => 'S', 'terceros' => '1', 'retencion' => 4],
        ]);
        $this->db->table('tesoretenciones_det')->insert([['id' => 1, 'codigo' => '04', 'porcentaje' => 100, 'cod_presu' => 1], ['id' => 2, 'codigo' => '08', 'porcentaje' => 100, 'cod_presu' => 1]]);
        $this->db->table('tesoretenciones_det_presu')->insert(['id_retencion' => 1, 'codigo' => '04', 'cod_presu' => 1, 'cuentapres' => '1.1.02']);
    }

    public function test_un_recibo_se_compara_con_lo_que_suma_en_la_ejecucion(): void
    {
        $this->recibo(1, 100, ['19' => 100], [['valor' => 100]]);
        $this->recibo(2, 100, ['19' => 60, '84' => 40], [['valor' => 60]]);
        $this->recibo(3, 100, ['31' => 100]);
        $this->recibo(4, 100, ['19' => 100]);
        $this->recibo(5, 100, ['19' => 100], [['valor' => 70, 'vigencia' => '2025'], ['valor' => 9, 'tipo' => 'R'], ['valor' => 8, 'cuenta' => '']]);
        $this->recibo(6, 100, ['19' => 100], [['valor' => 200]]);
        $this->recibo(7, 100, ['19' => 100], [], ['estado' => 'N']);
        $this->recibo(8, 100, ['19' => 100], [], ['fecha' => '2025-12-31']);
        // Predial: sus conceptos son otros, aunque el código sea el de un ingreso sin rubro.
        $this->recibo(9, 100, ['84' => 100], [], ['tipo' => '1']);

        $this->assertSame([
            '1' => ['Completo', 0.0, 100.0, 0.0, ''],
            '2' => ['De terceros', 40.0, 60.0, 0.0, 'Sin rubro: 84 PROUNILLANOS'],
            '3' => ['Concepto sin rubro', 100.0, 0.0, 0.0, 'Sin rubro: 31 REINTEGROS'],
            '4' => ['No pasó', 0.0, 0.0, 100.0, ''],
            '5' => ['No pasó', 0.0, 0.0, 100.0, 'Está en el presupuesto con otra vigencia'],
            '6' => ['Pasó de más', 0.0, 200.0, -100.0, 'Pasó dos veces'],
            '9' => ['No pasó', 0.0, 0.0, 100.0, ''],
        ], self::resultados($this->revision('tesoreciboscaja')));
    }

    /** El saldo a favor no va al presupuesto; con menor valor, solo cuenta la parte que entró. */
    public function test_un_recibo_con_mayor_o_menor_valor_lleva_lo_que_le_toca(): void
    {
        $this->recibo(1, 120, ['19' => 100], [['valor' => 100]], ['ajuste_tipo' => 'mayor', 'ajuste_valor' => 20]);
        $this->recibo(2, 90, ['19' => 50, '31' => 50], [['valor' => 45]], ['ajuste_tipo' => 'menor', 'ajuste_valor' => 10]);

        $this->assertSame([
            '1' => ['De terceros', 20.0, 100.0, 0.0, 'Sin rubro: Saldo a favor del contribuyente'],
            '2' => ['Concepto sin rubro', 45.0, 45.0, 0.0, 'Sin rubro: 31 REINTEGROS'],
        ], self::resultados($this->revision('tesoreciboscaja')));
    }

    public function test_el_resumen_es_de_todo_y_las_filas_de_lo_que_se_pide(): void
    {
        $this->recibo(1, 100, ['19' => 100], [['valor' => 100]]);
        $this->recibo(4, 50, ['19' => 50]);
        $this->db->table('tesosinidentificar')->insert([
            ['id_recaudo' => 3, 'fecha' => '2026-02-01', 'tercero' => '900', 'concepto' => 'Consignación', 'valortotal' => 30, 'estado' => 'S'],
            ['id_recaudo' => 4, 'fecha' => '2026-02-01', 'tercero' => '900', 'concepto' => 'Ya identificada', 'valortotal' => 30, 'estado' => 'I'],
        ]);
        // Le falta el valor: no se puede leer.
        $this->db->statement('CREATE TABLE tesosuperavit (id INT, fecha DATE, estado VARCHAR(1), concepto VARCHAR(200))');
        $this->db->statement('CREATE TABLE tesosuperavit_det (id_tesosuperavit INT, rubro VARCHAR(45), valor DOUBLE)');
        $revision = $this->revision(estado: FiltrosRevision::POR_REVISAR);

        $this->assertSame(['4', '3'], array_map(static fn (RecaudoRevisado $fila): string => $fila->numero, $revision->filas));
        $this->assertSame([
            ['clave' => 'tesoreciboscaja', 'origen' => 'Recibo de caja', 'documentos' => 2, 'por_revisar' => 1, 'tesoreria' => 150.0, 'no_lleva' => 0.0, 'presupuesto' => 100.0, 'diferencia' => 50.0],
            ['clave' => 'tesosinidentificar', 'origen' => 'Por clasificar', 'documentos' => 1, 'por_revisar' => 1, 'tesoreria' => 30.0, 'no_lleva' => 0.0, 'presupuesto' => 0.0, 'diferencia' => 30.0],
        ], $revision->resumen());
        $this->assertSame(['documentos' => 3, 'por_revisar' => 2, 'tesoreria' => 180.0, 'no_lleva' => 0.0, 'presupuesto' => 100.0, 'diferencia' => 80.0], $revision->total());
        $fila = $revision->filas[0]->toArray();
        $this->assertSame(['900-TIENDA SAS', 'Recibo 4', 'tesoreria/recaudos/recibos-caja/ver/4', 'danger'], [$fila['tercero'], $fila['detalle'], $fila['enlace'], $fila['tono']]);
        $this->assertSame('tesoreria/recaudos/por-clasificar/ver/3', $revision->filas[1]->enlace);
        $this->assertSame(['Superávit'], $revision->noLeidos, 'Un origen que no se pudo leer se dice.');

        $hoja = (new RevisionRecaudoSpreadsheet(new Issuer('Entidad', '1'), $revision, '30/12/2026 10:00'))->build()->getActiveSheet()->toArray(formatData: false);
        $textos = array_merge(...array_map(static fn (array $fila): array => array_map(strval(...), $fila), $hoja));
        $this->assertContains('No pasó', $textos);
        $this->assertContains('No se pudo leer: Superávit.', $textos);
    }

    /** Se miran donde pasaron: en la obligación si fue en ella y, si no, en el egreso. */
    public function test_las_retenciones_propias_se_miran_una_sola_vez(): void
    {
        $this->egreso(1, 11, 100, [1 => 60, 2 => 40]);
        $this->ppto('pptoretencionpago', 1, ['valor' => 60, 'tipo' => 'egreso']);
        $this->egreso(2, 12, 100, [1 => 60, 2 => 40]);
        $this->egreso(3, 13, 60, [1 => 60]);
        $this->ppto('pptoretencionpago', 13, ['valor' => 60, 'tipo' => 'orden']);
        $this->egreso(4, 14, 60, [1 => 60]);
        $this->db->table('tesoegresos')->insert(['id_egreso' => 4, 'id_orden' => 14, 'fecha' => '2026-03-02', 'estado' => 'S', 'tipo_mov' => '401', 'retenciones' => 60]);
        // Pagó parte de la obligación: valen sus retenciones, no las de toda la obligación.
        $this->egreso(5, 15, 25, [1 => 60, 2 => 40]);
        $this->db->table('tesoegresos_retenciones')->insert(['id_egreso' => 5, 'id_orden_det' => 1, 'id_retencion' => '2', 'valor' => 25]);

        $this->assertSame([
            '1' => ['De terceros', 40.0, 60.0, 0.0, 'Sin rubro: 08 SERVICIOS'],
            '2' => ['No pasó', 40.0, 0.0, 60.0, 'Sin rubro: 08 SERVICIOS'],
            '5' => ['De terceros', 25.0, 0.0, 0.0, 'Sin rubro: 08 SERVICIOS'],
        ], self::resultados($this->revision('tesoegresos')));
        $this->assertSame(['13' => ['Completo', 0.0, 60.0, 0.0, '']], self::resultados($this->revision('tesoordenpago')));
    }

    public function test_de_una_nota_bancaria_solo_cuentan_los_ingresos(): void
    {
        $this->db->table('tesogastosbancarios')->insert([['codigo' => '01', 'nombre' => 'COMISION', 'tipo' => 'G'], ['codigo' => '06', 'nombre' => 'RENDIMIENTOS', 'tipo' => 'I'], ['codigo' => '07', 'nombre' => 'OTRO', 'tipo' => 'I']]);
        $this->db->table('tesogastosbancarios_det')->insert(['id_det' => 1, 'codigo' => '06', 'vigencia' => '2022', 'modulo' => '4', 'tipoconce' => 'GB', 'cuentapres' => '1.2.05', 'fuente' => '1.2.1', 'estado' => 'S']);
        foreach ([1 => ['01' => 5, '06' => 20], 2 => ['01' => 5], 3 => ['06' => 7], 4 => ['07' => 9]] as $nota => $lineas) {
            $this->db->table('tesonotasbancarias_cab')->insert(['id_notaban' => $nota + 100, 'id_comp' => $nota, 'fecha' => '2026-04-01', 'vigencia' => '2026', 'estado' => 'S', 'concepto' => 'Nota']);
            foreach ($lineas as $gasto => $valor) {
                $this->db->table('tesonotasbancarias_det')->insert(['id_notabancab' => $nota, 'gastoban' => $gasto, 'valor' => $valor]);
            }
        }
        $this->ppto('pptonotasbanppto', 1, ['valor' => 20]);

        $this->assertSame([
            '1' => ['Completo', 0.0, 20.0, 0.0, ''],
            '3' => ['No pasó', 0.0, 0.0, 7.0, ''],
            '4' => ['Concepto sin rubro', 9.0, 0.0, 0.0, 'Sin rubro: 07 OTRO'],
        ], self::resultados($this->revision('tesonotasbancarias_cab')));
    }

    private function revision(string $origen = '', string $estado = FiltrosRevision::TODOS): RevisionRecaudo
    {
        return (new RevisionRecaudoQuery($this->db))->revision(new FiltrosRevision('2026-01-01', '2026-12-31', $origen, $estado));
    }

    /**
     * @return array<int|string, array{string, float, float, float, string}> por número: estado, sin rubro, presupuesto, lo que falta y motivo
     */
    private static function resultados(RevisionRecaudo $revision): array
    {
        $resultados = [];
        foreach ($revision->filas as $fila) {
            $resultados[$fila->numero] = [$fila->estado()->etiqueta(), $fila->noLleva(), $fila->presupuesto, $fila->diferencia(), $fila->motivo()];
        }

        return $resultados;
    }

    /**
     * @param  array<int|string, float|int>  $conceptos
     * @param  list<array<string, mixed>>  $presupuesto
     * @param  array<string, mixed>  $mas
     */
    private function recibo(int $numero, float $valor, array $conceptos, array $presupuesto = [], array $mas = []): void
    {
        $this->db->table('tesoreciboscaja')->insert($mas + ['id_recibos' => $numero, 'fecha' => '2026-03-01', 'estado' => 'S', 'tipo' => '3', 'id_recaudo' => 10, 'descripcion' => "Recibo {$numero}", 'valor' => $valor]);
        foreach ($conceptos as $concepto => $parte) {
            $this->db->table('tesoreciboscaja_det')->insert(['id_recibos' => $numero, 'ingreso' => (string) $concepto, 'valor' => $parte]);
        }
        foreach ($presupuesto as $linea) {
            $this->ppto('pptorecibocajappto', $numero, $linea);
        }
    }

    /**
     * @param  array<int, float|int>  $retenciones  las de su obligación
     */
    private function egreso(int $numero, int $orden, float $valor, array $retenciones): void
    {
        $this->db->table('tesoordenpago')->insert(['id_orden' => $orden, 'fecha' => '2026-02-01', 'estado' => 'P', 'tercero' => '900', 'conceptorden' => 'Orden', 'tipo_mov' => '201', 'valorretenciones' => array_sum($retenciones)]);
        $this->db->table('tesoegresos')->insert(['id_egreso' => $numero, 'id_orden' => $orden, 'fecha' => '2026-03-01', 'estado' => 'S', 'tercero' => '900', 'concepto' => 'Pago', 'tipo_mov' => '201', 'retenciones' => $valor]);
        foreach ($retenciones as $retencion => $parte) {
            $this->db->table('tesoordenpago_retenciones')->insert(['id_orden' => $orden, 'id_retencion' => (string) $retencion, 'valor' => $parte]);
        }
    }

    /**
     * @param  array<string, mixed>  $linea
     */
    private function ppto(string $tabla, int $numero, array $linea): void
    {
        $this->db->table($tabla)->insert($linea + ['idrecibo' => $numero, 'cuenta' => '1.1.01', 'vigencia' => '2026']);
    }
}
