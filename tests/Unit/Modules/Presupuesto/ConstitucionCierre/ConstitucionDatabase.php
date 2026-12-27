<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConstitucionCierre;

use App\Audit\AuditContext;
use Modules\Presupuesto\ConstitucionCierre\LineaConstitucion;
use Modules\Presupuesto\ConstitucionCierre\NuevaConstitucion;
use Modules\Presupuesto\ConstitucionCierre\SaldosCierreQuery;
use Modules\Presupuesto\ConstitucionCierre\TipoConstitucion;
use Tests\Unit\Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpDatabase;

/**
 * La base de ConsolidadoRpDatabase con las tablas de la constitución (las de
 * su migración) y dos RP más de 2025:
 *
 * - RP 4, con cargo a reservas (vigencia del gasto 2): 100, orden 14 de 60
 *   sin pagar;
 * - RP 5: 500, orden 15 de anticipo de 200, pagada en enero de 2026.
 *
 * Así, por obligar quedan 450 y 300 del RP 1, 40 del 4 y 300 del 5; por pagar,
 * 150 del RP 2 (nómina 7), 60 del 4 y 200 del 5.
 */
trait ConstitucionDatabase
{
    use ConsolidadoRpDatabase;

    private function constitucionDatabase(): void
    {
        $this->consolidadoDatabase();
        $migracion = (string) file_get_contents(dirname(__DIR__, 5).'/Database/Migraciones/2026_12_22_000092_create_ccpet_cierre_constitucion.php');
        preg_match_all('/CREATE TABLE.*?utf8mb4/s', $migracion, $tablas);
        foreach ([
            ...$tablas[0],
            "ALTER TABLE tesoordenpago ADD COLUMN anticipo VARCHAR(1) NOT NULL DEFAULT '', ADD COLUMN valorpagar DOUBLE NOT NULL DEFAULT 0",
            'ALTER TABLE tesoegresos ADD COLUMN valortotal DOUBLE NOT NULL DEFAULT 0',
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1)) ENGINE=InnoDB',
            'CREATE TABLE usuarios (id_usu INT, nom_usu VARCHAR(100))',
            "CREATE TABLE auditoria (id INT AUTO_INCREMENT PRIMARY KEY, modulo_id INT, opcion_id INT, usuario_id INT, accion ENUM('crear','editar','anular'), ip VARCHAR(100),
                nombre_funcion VARCHAR(300), fecha DATETIME, consecutivo TEXT, detalle TEXT)",
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->statement('UPDATE tesoordenpago SET valorpagar = (SELECT SUM(valor) FROM tesoordenpago_det WHERE tesoordenpago_det.id_orden = tesoordenpago.id_orden)');
        $this->db->table('admbloqueoanio')->insert([['anio' => '2025', 'bloqueado' => 'S'], ['anio' => '2026', 'bloqueado' => 'N'], ['anio' => '2027', 'bloqueado' => 'N']]);
        $this->db->table('usuarios')->insert(['id_usu' => 7, 'nom_usu' => 'ANA RUIZ']);

        foreach ([[4, '2', 100, 14, 60, ''], [5, '1', 500, 15, 200, 'S']] as [$rp, $vigenciaGasto, $valor, $orden, $obligado, $anticipo]) {
            $rubro = ['vigencia' => '2025', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => $vigenciaGasto, 'medio_pago' => 'CSF'];
            $this->db->table('ccpetrp')->insert(['consvigencia' => $rp, 'vigencia' => '2025', 'fecha' => '2025-08-01', 'tipo_mov' => '201', 'idcdp' => $rp + 10, 'tercero' => '123', 'detalle' => 'Objeto '.$rp, 'contrato' => 'C-'.$rp]);
            $this->db->table('ccpetrp_detalle')->insert($rubro + ['consvigencia' => $rp, 'cuenta' => '2.1.1.01', 'valor' => $valor, 'tipo_mov' => '201']);
            $this->db->table('tesoordenpago')->insert(['id_orden' => $orden, 'vigencia' => '2025', 'fecha' => '2025-12-20', 'id_rp' => $rp, 'estado' => 'S', 'tipo_mov' => '201', 'anticipo' => $anticipo, 'valorpagar' => $obligado]);
            $this->db->table('tesoordenpago_det')->insert($rubro + ['id_orden' => $orden, 'cuentap' => '2.1.1.01', 'valor' => $obligado]);
        }
        $this->db->table('tesoegresos')->insert(['id_egreso' => 40, 'id_orden' => 15, 'vigencia' => '2026', 'fecha' => '2026-01-10', 'estado' => 'S', 'tipo_mov' => '201']);
    }

    /**
     * @return list<LineaConstitucion>
     */
    private function lineas(TipoConstitucion $tipo): array
    {
        return (new SaldosCierreQuery($this->db))->saldos($tipo, '2025')['lineas'];
    }

    /**
     * El formulario con esas líneas y todo lo demás correcto.
     *
     * @param  list<LineaConstitucion>  $lineas
     * @param  array<string, string>  $cambios
     * @return array<string, string>
     */
    private static function formulario(array $lineas, array $cambios = []): array
    {
        return $cambios + [
            'vigencia' => '2025', 'fecha' => '2026-01-15', 'tipo_acto' => '3', 'numero_acto' => '004', 'concepto' => 'Cierre de la vigencia 2025',
            'ordenador' => 'LUIS MORA', 'ordenador_cargo' => 'Alcalde', 'responsable' => 'EVA DIAZ', 'responsable_cargo' => 'Tesorera',
            'total' => (string) array_sum(array_map(static fn (LineaConstitucion $linea): float => $linea->valor, $lineas)),
            'lineas' => (string) json_encode(array_map(static fn (LineaConstitucion $linea): array => ['llave' => $linea->llave, 'justificacion' => 'Fuerza mayor en la obra'], $lineas)),
        ];
    }

    /**
     * @param  list<LineaConstitucion>  $lineas
     * @param  array<string, string>  $cambios
     */
    private static function nueva(TipoConstitucion $tipo, array $lineas, array $cambios = []): NuevaConstitucion
    {
        return NuevaConstitucion::desde($tipo, self::formulario($lineas, $cambios), '2026-12-22');
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(11, 6602, 7, '10.0.0.1', '2026-01-15 10:00:00');
    }
}
