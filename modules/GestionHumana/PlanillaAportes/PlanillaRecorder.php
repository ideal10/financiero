<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\AjustesManuales;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\GestionHumana\Pago\PagoRecorder;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;

/**
 * Crea, corrige y anula una planilla. Los aportes los calcula el servidor; del navegador solo toma
 * los de la entidad que se hayan escrito a mano.
 */
final readonly class PlanillaRecorder
{
    private PlanillaReader $planillas;

    public function __construct(private Connection $db)
    {
        $this->planillas = new PlanillaReader($db);
    }

    /**
     * La planilla queda en el mes de su fecha, y no en el de los pagos.
     *
     * @param  list<int>  $escogidos  números de pagos de empleados
     * @param  list<array<string, mixed>>  $escritas  las filas que vio el usuario
     * @return int su número
     *
     * @throws InvalidLiquidacion
     * @throws SinVariablesGenerales
     */
    public function crear(array $escogidos, string $fecha, array $escritas, AuditContext $auditoria): int
    {
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($dia === false || $dia->format('Y-m-d') !== $fecha) {
            throw InvalidLiquidacion::fecha();
        }

        return $this->db->transaction(function () use ($escogidos, $fecha, $dia, $escritas, $auditoria): int {
            // Dos usuarios no los pueden llevar a dos planillas a la vez.
            $this->db->table(PagoReader::TABLA)->whereIn('id_nom', $escogidos)->orderBy('id_nom')->lockForUpdate()->get(['id_nom']);
            $propuesta = (new PropuestaPlanilla($this->db))->de($escogidos);
            $ajustes = AjustesManuales::aplicar($propuesta['filas'], $escritas, true);
            $pagos = array_column($propuesta['pagos'], 'id');
            $descripcion = 'Planilla para pagos '.implode(',', $pagos);
            $vigencia = (int) $dia->format('Y');
            $id = (int) $this->db->table(PagoReader::TABLA)->insertGetId([
                'fecha' => $fecha, 'mes' => (int) $dia->format('n'), 'vigencia' => (string) $vigencia, 'estado' => 'S', 'novedad_id' => 0, 'descripcion' => $descripcion,
                'retroactivo' => 0, 'tipo' => PlanillaReader::TIPO, 'cc' => '01', 'periodo' => '', 'diasp' => 0, 'mesnum' => '',
            ]);
            $this->db->table(PlanillaReader::PAGOS)->insert(array_map(static fn (int $pago): array => ['id_planilla' => $id, 'id_nom' => $pago, 'estado' => 'S'], $pagos));
            $this->db->table('hum_nom_cdp_rp')->insert(['nomina' => $id, 'cdp' => 0, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => $vigencia, 'estado' => 'S', 'solicitud' => 0]);
            foreach (array_chunk($ajustes->filas, 200) as $filas) {
                $this->db->table(PagoReader::DETALLE)->insert(array_map(static fn (array $fila): array => self::columnas($id, $fila), $filas));
            }
            $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail([
                'Liquidación' => "$id - $descripcion",
                'Fecha' => $fecha,
                ...self::resumen($ajustes->filas),
                'Valores digitados' => $ajustes->cambios === [] ? 'Ninguno' : (string) count($ajustes->cambios),
            ], $ajustes->cambios === [] ? [] : AjustesManuales::COLUMNAS, $ajustes->cambios));

            return $id;
        });
    }

    /**
     * Cambia los aportes de la entidad de una planilla que todavía no tiene solicitud de CDP.
     *
     * @param  list<array<string, mixed>>  $escritas
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidLiquidacion
     */
    public function editar(int $id, array $escritas, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $escritas, $auditoria): bool {
            $guardada = $this->exigirAbierta($id, 'cambiar');
            $antes = $this->planillas->filas($id);
            $ajustes = AjustesManuales::aplicar($antes, $escritas, true);
            if ($ajustes->cambios === []) {
                return false;
            }
            foreach ($ajustes->filas as $indice => $fila) {
                if ($fila !== $antes[$indice]) {
                    $this->db->table(PagoReader::DETALLE)->where('id', $fila['renglon'])->update(self::aportes($fila));
                }
            }
            $this->auditar($auditoria, AuditAction::Edit, $id, new AuditDetail([
                'Liquidación' => "$id - {$guardada->descripcion}",
                'Aportes de la entidad' => AuditDetail::amount(self::suma($antes, 'valor_neto')).' → '.AuditDetail::amount(self::suma($ajustes->filas, 'valor_neto')),
            ], AjustesManuales::COLUMNAS, $ajustes->cambios));

            return true;
        });
    }

    /**
     * Deja sus pagos libres para otra planilla.
     *
     * @throws InvalidLiquidacion
     */
    public function anular(int $id, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $auditoria): void {
            $guardada = $this->exigirAbierta($id, 'anular');
            $filas = $this->planillas->filas($id);
            $this->db->table(PagoReader::TABLA)->where('id_nom', $id)->update(['estado' => 'N']);
            $this->db->table('hum_nom_cdp_rp')->where('nomina', $id)->update(['estado' => 'N']);
            $this->db->table(PlanillaReader::PAGOS)->where('id_planilla', $id)->update(['estado' => 'N']);
            $this->auditar($auditoria, AuditAction::Annul, $id, new AuditDetail([
                'Liquidación' => "$id - {$guardada->descripcion}",
                'Estado' => 'Activa → Anulada',
                ...self::resumen($filas),
            ]));
        });
    }

    /** @throws InvalidLiquidacion */
    private function exigirAbierta(int $id, string $accion): object
    {
        $guardada = $this->planillas->planillas()->where('h.id_nom', $id)->lockForUpdate()->first() ?? throw new InvalidLiquidacion("La planilla $id no existe.");
        $solicitud = (new PagoReader($this->db))->solicitudes($id)[$id] ?? null;
        $motivo = match (true) {
            $guardada->estado === 'N' => 'ya está anulada',
            $guardada->estado === 'P' => 'ya está aprobada',
            $solicitud !== null => "está en la solicitud de CDP $solicitud",
            default => null,
        };
        if ($motivo !== null) {
            throw new InvalidLiquidacion("La planilla $id $motivo. No se puede $accion.");
        }

        return $guardada;
    }

    /**
     * Lo devengado y lo descontado van en cero, como siempre: están en el pago. Lo del empleado
     * queda en las columnas `valor_…`.
     *
     * @param  array<string, mixed>  $fila
     * @return array<string, mixed>
     */
    private static function columnas(int $id, array $fila): array
    {
        return [
            ...PagoRecorder::SIN_USO,
            'id_nom' => $id, 'cedulanit' => $fila['documento'], 'idfuncionario' => (string) $fila['contrato_id'], 'tipopago' => $fila['tipo_pago'], 'detalle' => mb_substr((string) $fila['nombre'], 0, PagoRecorder::MAX_DETALLE),
            'salbas' => $fila['salario'], 'diaslab' => $fila['dias'], 'devendias' => 0, 'ibc' => $fila['valor_ibc'], 'basepara' => $fila['valor_ibc_para'], 'basearp' => $fila['valor_ibc_arl'], 'estado' => 'S',
            'salud' => 0, 'pension' => 0, 'fondosolid' => 0, 'retefte' => 0, 'otrasdeduc' => 0, 'totaldeduc' => 0,
            'valor_salud_empleado' => $fila['valor_salud_empleado'], 'valor_pension_empleado' => $fila['valor_pension_empleado'], 'valor_fondo' => $fila['valor_fondo'], 'valor_empleado' => $fila['valor_empleado'],
            'tipofondopension' => $fila['tipo_fondo'], 'cesantias' => $fila['cesantias'], 'tercero_eps' => $fila['tercero_eps'], 'tercero_arl' => $fila['tercero_arl'], 'tercero_afp' => $fila['tercero_afp'], 'tercero_fondo' => $fila['tercero_fondo'],
            'vinculacion' => $fila['vinculacion'], 'ptto_salario' => $fila['ptto_salario'], 'ptto_pago' => $fila['ptto_pago'], 'ptto_para' => $fila['ptto_para'], 'bpin' => $fila['bpin'], 'indicador_producto' => $fila['indicador'], 'fuente' => $fila['fuente'],
            'cc' => $fila['centro'], 'seccion_presupuestal' => $fila['seccion'], 'meta' => $fila['meta'], 'tipo_contrato' => $fila['tipo_contrato'],
            ...self::aportes($fila),
        ];
    }

    /**
     * Lo que cambia cuando se escribe un aporte.
     *
     * @param  array<string, mixed>  $fila
     * @return array<string, float>
     */
    private static function aportes(array $fila): array
    {
        return [
            'arp' => $fila['valor_arl'], 'saludemp' => $fila['valor_salud_empresa'], 'pensionemp' => $fila['valor_pension_empresa'], 'cajacf' => $fila['valor_aporte_ccf'], 'sena' => $fila['valor_aporte_sena'],
            'icbf' => $fila['valor_aporte_icbf'], 'instecnicos' => $fila['valor_aporte_inst'], 'esap' => $fila['valor_aporte_esap'],
            'totalsalud' => $fila['valor_total_salud'], 'totalpension' => $fila['valor_total_pension'], 'netopagar' => $fila['valor_neto'], 'valor_resultado' => $fila['resultado'],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return array<string, string>
     */
    private static function resumen(array $filas): array
    {
        return [
            'Personas' => (string) count(array_unique(array_column($filas, 'documento'))),
            'Aportes de los empleados' => AuditDetail::amount(self::suma($filas, 'valor_empleado')),
            'Aportes de la entidad' => AuditDetail::amount(self::suma($filas, 'valor_neto')),
            'Total de la planilla' => AuditDetail::amount(self::suma($filas, 'resultado')),
        ];
    }

    /** @param  list<array<string, mixed>>  $filas */
    private static function suma(array $filas, string $campo): float
    {
        return (float) array_sum(array_column($filas, $campo));
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, PagoRecorder::FUNCION, (string) $id, $detalle));
    }
}
