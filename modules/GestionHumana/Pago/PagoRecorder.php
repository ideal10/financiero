<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\AjustesManuales;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;

/**
 * Crea, corrige y anula el pago de una preliquidación. Los valores los calcula el servidor; del
 * navegador solo toma la salud, la pensión y el fondo que se hayan escrito a mano.
 */
final readonly class PagoRecorder
{
    public const string FUNCION = 'Liquidaciones de nomina';

    /** Lo que cabe en `detalle`. */
    public const int MAX_DETALLE = 100;

    /** Columnas obligatorias que un pago no usa: son de la planilla, que escribe las suyas, o de versiones anteriores. */
    public const array SIN_USO = [
        'auxalim' => 0, 'auxtran' => 0, 'valhorex' => 0, 'totaldev' => 0, 'saludemp' => 0, 'pensionemp' => 0, 'vac' => '', 'diasarl' => '', 'cajacf' => 0, 'sena' => 0, 'icbf' => 0, 'instecnicos' => 0, 'esap' => 0,
        'basepara' => 0, 'basearp' => 0, 'arp' => 0, 'totalsalud' => 0, 'totalpension' => 0, 'prima_navi' => 0, 'productoservicio' => '', 'medio_pago' => 'CSF', 'codigo_politicap' => '', 'tipo_mov' => '', 'proyecto' => '', 'cuenta_presu' => '',
    ];

    private PagoReader $pagos;

    public function __construct(private Connection $db)
    {
        $this->pagos = new PagoReader($db);
    }

    /**
     * @param  list<array<string, mixed>>  $escritas  las filas que vio el usuario
     * @return int su número
     *
     * @throws InvalidLiquidacion
     * @throws SinVariablesGenerales
     */
    public function crear(int $preliquidacion, bool $retroactivo, string $fecha, array $escritas, AuditContext $auditoria): int
    {
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($dia === false || $dia->format('Y-m-d') !== $fecha) {
            throw InvalidLiquidacion::fecha();
        }

        return $this->db->transaction(function () use ($preliquidacion, $retroactivo, $fecha, $escritas, $auditoria): int {
            // Dos usuarios no la pueden pagar a la vez.
            $cabecera = $this->db->table('hum_novedadespagos_cab')->where('id', $preliquidacion)->lockForUpdate()->first();
            if ($cabecera === null || $cabecera->estado !== 'S' || ((int) $cabecera->prenomina > 0) !== $retroactivo) {
                throw InvalidLiquidacion::noDisponible();
            }
            $propuesta = (new PropuestaPago($this->db))->de($preliquidacion, $retroactivo);
            $ajustes = AjustesManuales::aplicar($propuesta['filas'], $escritas, false);
            $descripcion = ($retroactivo ? 'Retroactivos - ' : '').$cabecera->descripcion;
            $id = (int) $this->db->table(PagoReader::TABLA)->insertGetId([
                'fecha' => $fecha, 'mes' => (int) $cabecera->mes, 'vigencia' => (string) $cabecera->vigencia, 'estado' => 'S', 'novedad_id' => $preliquidacion, 'descripcion' => $descripcion,
                'retroactivo' => (int) $retroactivo, 'tipo' => PagoReader::TIPO, 'cc' => '01', 'periodo' => '', 'diasp' => 0, 'mesnum' => '',
            ]);
            $this->db->table('hum_nom_cdp_rp')->insert(['nomina' => $id, 'cdp' => 0, 'rp' => 0, 'codaprobado' => 0, 'vigencia' => (int) $cabecera->vigencia, 'estado' => 'S', 'solicitud' => 0]);
            foreach (array_chunk($ajustes->filas, 200) as $filas) {
                $this->db->table(PagoReader::DETALLE)->insert(array_map(static fn (array $fila): array => self::columnas($id, $fila), $filas));
            }
            $this->guardarDescuentos($id, $propuesta);
            if (! $retroactivo) {
                $this->db->table('hum_novedadespagos_cab')->where('id', $preliquidacion)->update(['prenomina' => $id]);
                $this->db->table('hum_retencionesfun_cab')->where('novedad_id', $preliquidacion)->where('estado', 'S')->update(['id_nom' => $id]);
            }
            $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail([
                'Liquidación' => "$id - $descripcion",
                'Tipo de pago' => $retroactivo ? 'Retroactivo' : 'Nómina',
                'Preliquidación' => (string) $preliquidacion,
                'Fecha' => $fecha,
                'Personas' => (string) count(array_unique(array_column($ajustes->filas, 'documento'))),
                'Otros descuentos' => AuditDetail::amount((float) array_sum(array_column($propuesta['descuentos'], 'valor'))),
                'Retención' => AuditDetail::amount((float) array_sum(array_column($propuesta['retenciones'], 'valor'))),
                'Neto a pagar' => AuditDetail::amount(self::neto($ajustes->filas)),
                'Valores digitados' => $ajustes->cambios === [] ? 'Ninguno' : (string) count($ajustes->cambios),
            ], $ajustes->cambios === [] ? [] : AjustesManuales::COLUMNAS, $ajustes->cambios));

            return $id;
        });
    }

    /**
     * Cambia la salud, la pensión y el fondo de un pago que todavía no tiene planilla ni solicitud.
     *
     * @param  list<array<string, mixed>>  $escritas
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidLiquidacion
     */
    public function editar(int $id, array $escritas, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $escritas, $auditoria): bool {
            $guardado = $this->exigirAbierto($id, 'cambiar');
            $antes = $this->pagos->filas($id);
            $ajustes = AjustesManuales::aplicar($antes, $escritas, false);
            if ($ajustes->cambios === []) {
                return false;
            }
            foreach ($ajustes->filas as $indice => $fila) {
                if ($fila !== $antes[$indice]) {
                    $this->db->table(PagoReader::DETALLE)->where('id', $fila['renglon'])->update(self::aportes($fila));
                }
            }
            $this->auditar($auditoria, AuditAction::Edit, $id, new AuditDetail([
                'Liquidación' => "$id - {$guardado->descripcion}",
                'Neto a pagar' => AuditDetail::amount(self::neto($antes)).' → '.AuditDetail::amount(self::neto($ajustes->filas)),
            ], AjustesManuales::COLUMNAS, $ajustes->cambios));

            return true;
        });
    }

    /**
     * Libera la preliquidación, la retención y los descuentos para pagarlos otra vez.
     *
     * @throws InvalidLiquidacion
     */
    public function anular(int $id, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $auditoria): void {
            $guardado = $this->exigirAbierto($id, 'anular');
            // Un retroactivo se calcula sobre lo que ya se había pagado.
            $despues = $this->pagos->pagos()->where('h.novedad_id', $guardado->novedad_id)->where('h.retroactivo', 1)->where('h.estado', '<>', 'N')->where('h.id_nom', '>', $id)->max('h.id_nom');
            if ($despues !== null) {
                throw new InvalidLiquidacion("La liquidación $id tiene después el retroactivo $despues. Anule primero el retroactivo.");
            }
            $filas = $this->pagos->filas($id);
            $descuentos = (float) $this->db->table(PagoReader::DESCUENTOS)->where('id_nom', $id)->where('tipo_descuento', 'DE')->sum('valor');
            $this->db->table(PagoReader::TABLA)->where('id_nom', $id)->update(['estado' => 'N']);
            $this->db->table('hum_nom_cdp_rp')->where('nomina', $id)->update(['estado' => 'N']);
            $this->db->table(PagoReader::DESCUENTOS)->where('id_nom', $id)->delete();
            $this->db->table('hum_novedadespagos_cab')->where('id', $guardado->novedad_id)->where('prenomina', $id)->update(['prenomina' => 0]);
            $this->db->table('hum_retencionesfun_cab')->where('novedad_id', $guardado->novedad_id)->where('id_nom', $id)->update(['id_nom' => 0]);
            $this->auditar($auditoria, AuditAction::Annul, $id, new AuditDetail([
                'Liquidación' => "$id - {$guardado->descripcion}",
                'Estado' => 'Activa → Anulada',
                'Preliquidación' => (string) $guardado->novedad_id,
                'Personas' => (string) count(array_unique(array_column($filas, 'documento'))),
                'Descuentos liberados' => AuditDetail::amount($descuentos),
                'Neto a pagar' => AuditDetail::amount(self::neto($filas)),
            ]));
        });
    }

    /** @throws InvalidLiquidacion */
    private function exigirAbierto(int $id, string $accion): object
    {
        $guardado = $this->pagos->pagos()->where('h.id_nom', $id)->lockForUpdate()->first() ?? throw new InvalidLiquidacion("La liquidación $id no existe.");
        $solicitud = $this->pagos->solicitudes($id)[$id] ?? null;
        $planilla = $this->pagos->planillas($id)[$id] ?? null;
        $motivo = match (true) {
            $guardado->estado === 'N' => 'ya está anulada',
            $guardado->estado === 'P' => 'ya está aprobada',
            $solicitud !== null => "está en la solicitud de CDP $solicitud",
            $planilla !== null => "está en la planilla $planilla",
            default => null,
        };
        if ($motivo !== null) {
            throw new InvalidLiquidacion("La liquidación $id $motivo. No se puede $accion.");
        }

        return $guardado;
    }

    /** @param  array{descuentos: list<array<string, mixed>>, retenciones: list<array<string, mixed>>}  $propuesta */
    private function guardarDescuentos(int $id, array $propuesta): void
    {
        foreach (['DE' => $propuesta['descuentos'], 'RE' => $propuesta['retenciones']] as $clase => $descuentos) {
            $filas = array_map(static fn (array $descuento): array => [
                'id_nom' => $id, 'tercero' => $descuento['documento'], 'descripcion' => $descuento['descripcion'], 'valor' => $descuento['valor'], 'tipo_pago' => $descuento['tipo_pago'],
                'contrato_id' => $descuento['contrato_id'], 'tipo_retencion' => $descuento['tipo_retencion'], 'tipo_descuento' => $clase, 'id_descuento' => $descuento['id_descuento'] ?? 0,
            ], $descuentos);
            if ($filas !== []) {
                $this->db->table(PagoReader::DESCUENTOS)->insert($filas);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $fila
     * @return array<string, mixed>
     */
    private static function columnas(int $id, array $fila): array
    {
        return [
            ...self::SIN_USO,
            'id_nom' => $id, 'cedulanit' => $fila['documento'], 'idfuncionario' => (string) $fila['contrato_id'], 'tipopago' => $fila['tipo_pago'], 'detalle' => mb_substr((string) $fila['nombre'], 0, self::MAX_DETALLE),
            'salbas' => $fila['salario'], 'diaslab' => $fila['dias'], 'devendias' => $fila['total'], 'ibc' => $fila['valor_ibc'], 'retefte' => $fila['valor_retencion'], 'otrasdeduc' => $fila['valor_descuento'], 'estado' => 'S',
            'tipofondopension' => $fila['tipo_fondo'], 'cesantias' => $fila['cesantias'], 'tercero_eps' => $fila['tercero_eps'], 'tercero_arl' => $fila['tercero_arl'], 'tercero_afp' => $fila['tercero_afp'], 'tercero_fondo' => $fila['tercero_fondo'],
            'vinculacion' => $fila['vinculacion'], 'ptto_salario' => $fila['ptto_salario'], 'ptto_pago' => $fila['ptto_pago'], 'ptto_para' => $fila['ptto_para'], 'bpin' => $fila['bpin'], 'indicador_producto' => $fila['indicador'], 'fuente' => $fila['fuente'],
            'cc' => $fila['centro'], 'seccion_presupuestal' => $fila['seccion'], 'meta' => $fila['meta'], 'tipo_contrato' => $fila['tipo_contrato'], 'valor_empleado' => 0, 'valor_resultado' => 0,
            ...self::aportes($fila),
        ];
    }

    /**
     * Lo que cambia cuando se escribe un aporte. La planilla lee las tres últimas.
     *
     * @param  array<string, mixed>  $fila
     * @return array<string, float>
     */
    private static function aportes(array $fila): array
    {
        return [
            'salud' => $fila['valor_salud_empleado'], 'pension' => $fila['valor_pension_empleado'], 'fondosolid' => $fila['valor_fondo'], 'totaldeduc' => $fila['valor_total_descuentos'], 'netopagar' => $fila['valor_neto'],
            'valor_salud_empleado' => $fila['valor_salud_empleado'], 'valor_pension_empleado' => $fila['valor_pension_empleado'], 'valor_fondo' => $fila['valor_fondo'],
        ];
    }

    /** @param  list<array<string, mixed>>  $filas */
    private static function neto(array $filas): float
    {
        return (float) array_sum(array_column($filas, 'valor_neto'));
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, $detalle));
    }
}
