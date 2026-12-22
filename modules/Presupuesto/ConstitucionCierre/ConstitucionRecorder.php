<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;

/**
 * Constituye las cuentas por pagar o las reservas de una vigencia, o anula
 * una constitución. Solo escribe sus propias tablas y la auditoría: no cambia
 * los RP, no adiciona el presupuesto de la vigencia siguiente y no hace
 * comprobantes contables (ver docs/es/presupuesto/constitucion-cierre.md).
 */
final readonly class ConstitucionRecorder
{
    /** `auditoria.detalle` es un TEXT; con más líneas se resume por fuente. */
    private const int LINEAS_AUDITORIA = 300;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Guarda la constitución con los saldos de este momento. Si alguna línea
     * elegida ya no se puede constituir, o el total no es el que se vio en
     * pantalla, no guarda.
     *
     * @return int el id
     *
     * @throws InvalidConstitucion
     */
    public function constituir(NuevaConstitucion $nueva, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($nueva, $auditoria): int {
            $vigencia = $nueva->plazo->vigencia;
            // La fila de la vigencia hace esperar a otra constitución a la vez:
            // sin esto las dos podrían tomar los mismos saldos y el mismo número.
            if ($this->db->table('admbloqueoanio')->where('anio', $vigencia)->lockForUpdate()->first() === null) {
                throw new InvalidConstitucion("La vigencia {$vigencia} no existe.", ['vigencia' => ['Seleccione la vigencia.']]);
            }

            $lineas = [];
            foreach ((new SaldosCierreQuery($this->db))->saldos($nueva->tipo, $vigencia)['lineas'] as $linea) {
                if (isset($nueva->justificaciones[$linea->llave])) {
                    $lineas[] = $linea->con($nueva->justificaciones[$linea->llave]);
                }
            }
            $total = round(array_sum(array_map(static fn (LineaConstitucion $linea): float => $linea->valor, $lineas)), 2);
            if (count($lineas) !== count($nueva->justificaciones) || abs($total - $nueva->total) >= 0.005) {
                throw new InvalidConstitucion('Los saldos cambiaron desde que abrió la pantalla: consulte otra vez y revise la selección.');
            }

            $consecutivo = 1 + (int) $this->db->table(ConstitucionRepository::TABLA)->where('tipo', $nueva->tipo->value)->where('vigencia', $vigencia)->max('consecutivo');
            $id = (int) $this->db->table(ConstitucionRepository::TABLA)->insertGetId([
                'tipo' => $nueva->tipo->value, 'vigencia' => $vigencia, 'consecutivo' => $consecutivo, 'fecha' => $nueva->fecha,
                'tipo_acto' => $nueva->tipoActo->value, 'numero_acto' => $nueva->numeroActo, 'concepto' => $nueva->concepto, 'motivo_extemporanea' => $nueva->motivoExtemporanea,
                'ordenador' => $nueva->ordenador, 'ordenador_cargo' => $nueva->ordenadorCargo, 'responsable' => $nueva->responsable, 'responsable_cargo' => $nueva->responsableCargo,
                'valor' => $total, 'estado' => 'S', 'usuario_id' => $auditoria->userId, 'creada' => $auditoria->recordedAt,
            ]);
            foreach (array_chunk($lineas, 200) as $grupo) {
                $this->db->table(ConstitucionRepository::DETALLE)->insert(array_map(static fn (LineaConstitucion $linea): array => ['constitucion_id' => $id] + $linea->toRow(), $grupo));
            }

            $constitucion = $this->leer($nueva->tipo, $id);
            $this->auditar($auditoria, AuditAction::Create, $constitucion, $this->detalle($constitucion));

            return $id;
        });
    }

    /**
     * Anula una constitución activa: sus saldos se pueden constituir otra vez.
     *
     * @throws InvalidConstitucion
     */
    public function anular(TipoConstitucion $tipo, int $id, string $motivo, AuditContext $auditoria): void
    {
        $motivo = NuevaConstitucion::motivoAnulacion($motivo);
        $this->db->transaction(function () use ($tipo, $id, $motivo, $auditoria): void {
            $estado = $this->db->table(ConstitucionRepository::TABLA)->where('id', $id)->where('tipo', $tipo->value)->lockForUpdate()->value('estado');
            if ($estado === null) {
                throw new InvalidConstitucion('La constitución no existe.');
            }
            if ($estado !== 'S') {
                throw new InvalidConstitucion('La constitución ya está anulada.');
            }
            $this->db->table(ConstitucionRepository::TABLA)->where('id', $id)->update(['estado' => 'N', 'motivo_anulacion' => $motivo]);
            $constitucion = $this->leer($tipo, $id);
            $this->auditar($auditoria, AuditAction::Annul, $constitucion, AuditDetail::changes(
                self::identidad($constitucion) + ['Valor' => AuditDetail::amount($constitucion->valor), 'Motivo de la anulación' => $motivo],
                ['Estado' => 'Activa'],
                ['Estado' => 'Anulada'],
            ));
        });
    }

    private function leer(TipoConstitucion $tipo, int $id): Constitucion
    {
        return (new ConstitucionRepository($this->db))->buscarPorId($tipo, $id) ?? throw new InvalidConstitucion('La constitución no existe.');
    }

    /**
     * @return array<string, string>
     */
    private static function identidad(Constitucion $constitucion): array
    {
        return ['Vigencia que se cierra' => $constitucion->vigencia(), 'Número' => (string) $constitucion->consecutivo, 'Acto administrativo' => $constitucion->acto()];
    }

    private function detalle(Constitucion $constitucion): AuditDetail
    {
        $datos = self::identidad($constitucion) + [
            'Concepto' => $constitucion->concepto,
            'Ordenador del gasto' => $constitucion->ordenador.' - '.$constitucion->ordenadorCargo,
            'Firma con el ordenador' => $constitucion->responsable.' - '.$constitucion->responsableCargo,
            'Registros' => (string) count($constitucion->lineas),
            'Valor' => AuditDetail::amount($constitucion->valor),
        ];
        if ($constitucion->motivoExtemporanea !== '') {
            $datos['Motivo de la constitución fuera de plazo'] = $constitucion->motivoExtemporanea;
        }
        if (count($constitucion->lineas) <= self::LINEAS_AUDITORIA) {
            return new AuditDetail($datos, ['RP', 'Rubro', 'Valor'], array_map(
                static fn (LineaConstitucion $linea): array => [$linea->rp, $linea->rubro, AuditDetail::amount($linea->valor)],
                $constitucion->lineas,
            ));
        }
        $filas = [];
        foreach ($constitucion->resumen()['fuente'] as $fuente => $valor) {
            $filas[] = [(string) $fuente, AuditDetail::amount($valor)];
        }

        return new AuditDetail($datos, ['Fuente', 'Valor'], $filas);
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, Constitucion $constitucion, AuditDetail $detalle): void
    {
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $constitucion->tipo->titulo(), 'fecha' => $auditoria->recordedAt,
            'consecutivo' => $constitucion->vigencia().'-'.$constitucion->consecutivo, 'detalle' => $detalle->toJson(),
        ]);
    }
}
