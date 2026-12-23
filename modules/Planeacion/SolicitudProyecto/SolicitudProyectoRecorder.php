<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Planeacion\Auditoria\RegistrosAuditados;
use Modules\Planeacion\Documentos\RenglonesQuery;

/**
 * Crea, edita y anula solicitudes de proyecto, cada una en una transacción con
 * su auditoría (docs/es/planeacion/solicitud-proyecto.md). Solo se edita o
 * anula una pendiente: con certificado, primero se anula el certificado.
 */
final readonly class SolicitudProyectoRecorder
{
    private const string TABLA = 'plan_solicitud_proyectos_cab';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return int  el número de la solicitud
     *
     * @throws InvalidSolicitudProyecto
     */
    public function crear(NuevaSolicitud $solicitud, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($solicitud, $auditoria, $funcion): int {
            $this->revisar($solicitud);
            $id = (int) $this->db->table(self::TABLA)->insertGetId([
                ...self::cabecera($solicitud), 'estado' => EstadoSolicitud::Pendiente->value,
                // Cada renglón tiene los suyos; en la cabecera nunca se llenaron.
                'pdt_id' => 0, 'sector' => '', 'programa' => '',
            ]);
            $this->guardarDetalle($id, $solicitud);
            $registros = new RegistrosAuditados($this->db);
            $registros->guardar($auditoria, AuditAction::Create, $funcion, (string) $id, $registros->solicitud($id)->creado());

            return $id;
        });
    }

    /**
     * @throws InvalidSolicitudProyecto
     */
    public function actualizar(int $id, NuevaSolicitud $solicitud, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $solicitud, $auditoria, $funcion): void {
            $actual = $this->pendiente($id, 'modificar');
            $this->revisar($solicitud, (int) $actual->solicita);
            $registros = new RegistrosAuditados($this->db);
            $antes = $registros->solicitud($id);

            $this->db->table(self::TABLA)->where('id', $id)->update(self::cabecera($solicitud));
            foreach (['plan_solicitud_proyectos_det', 'plan_solicitud_proyectos_det_actividades', 'plan_solicitud_proyectos_cab_vigencias_futuras'] as $tabla) {
                $this->db->table($tabla)->where('solicitud_id', $id)->delete();
            }
            $this->guardarDetalle($id, $solicitud);
            $registros->guardar($auditoria, AuditAction::Edit, $funcion, (string) $id, $registros->solicitud($id)->cambiosDesde($antes));
        });
    }

    /**
     * @throws InvalidSolicitudProyecto
     */
    public function anular(int $id, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($id, $auditoria, $funcion): void {
            $this->pendiente($id, 'anular');
            $registros = new RegistrosAuditados($this->db);
            $antes = $registros->solicitud($id);
            $this->db->table(self::TABLA)->where('id', $id)->update(['estado' => EstadoSolicitud::Anulada->value]);
            $registros->guardar($auditoria, AuditAction::Annul, $funcion, (string) $id, $registros->solicitud($id)->cambiosDesde($antes));
        });
    }

    /** La solicitud bloqueada, si todavía se puede cambiar. */
    private function pendiente(int $id, string $accion): \stdClass
    {
        $fila = $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first();
        if ($fila === null) {
            throw new InvalidSolicitudProyecto('La solicitud no existe.');
        }
        // Se mira también el certificado: hubo solicitudes pendientes con uno vigente.
        $certificado = $this->db->table('contrasolicitudproyecto')->where('solicitud_id', $id)->where('estado', 'CE')->first(['consecutivo', 'vigencia']);
        if ($certificado !== null) {
            throw new InvalidSolicitudProyecto("No se puede {$accion}: la solicitud tiene el certificado {$certificado->consecutivo} de {$certificado->vigencia}. Anúlelo primero.");
        }
        if ($fila->estado === EstadoSolicitud::Anulada->value) {
            throw new InvalidSolicitudProyecto('La solicitud está anulada.');
        }

        return $fila;
    }

    /** Que el área exista y que cada recurso sea del proyecto en el año de la solicitud. */
    private function revisar(NuevaSolicitud $solicitud, int $areaActual = 0): void
    {
        if ($solicitud->solicita !== $areaActual && ! $this->db->table('planacareas')->where('codarea', $solicitud->solicita)->where('estado', 'S')->exists()) {
            throw new InvalidSolicitudProyecto('El área que solicita no existe o está inactiva.', 'solicita');
        }
        $renglones = new RenglonesQuery($this->db);
        $delBanco = [];
        foreach ($solicitud->renglones as $renglon) {
            if (! isset($delBanco[$renglon->proyecto])) {
                $proyecto = $this->db->table('plan_banco_proyectos')->where('id', $renglon->proyecto)->first(['bpin', 'estado', 'inscrito']);
                if ($proyecto === null || $proyecto->estado !== 'S' || (int) $proyecto->inscrito !== 1) {
                    throw new InvalidSolicitudProyecto('El proyecto '.($proyecto->bpin ?? $renglon->proyecto).' no está inscrito o está anulado.', 'renglones');
                }
                $delBanco[$renglon->proyecto] = [];
                foreach ($renglones->delBanco($renglon->proyecto, $solicitud->vigencia()) as $recurso) {
                    $delBanco[$renglon->proyecto][$recurso->llave()] = true;
                }
            }
            if (! isset($delBanco[$renglon->proyecto][$renglon->llave()])) {
                throw new InvalidSolicitudProyecto("El banco de proyectos no tiene en {$solicitud->vigencia()} ".$renglon->describir().'.', 'renglones');
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function cabecera(NuevaSolicitud $solicitud): array
    {
        return [
            'objeto' => $solicitud->objeto,
            'total' => $solicitud->total(),
            'fecha_solicitud' => $solicitud->fecha,
            'fecha_vencimiento' => $solicitud->vencimiento(),
            'solicita' => $solicitud->solicita,
            'numero_vigencia_futura' => $solicitud->acuerdo,
            'objeto_vigencia_futura' => $solicitud->objetoFuturas,
            'total_vigencia_futura' => $solicitud->totalFuturas(),
        ];
    }

    private function guardarDetalle(int $id, NuevaSolicitud $solicitud): void
    {
        foreach ($solicitud->renglones as $renglon) {
            $this->db->table('plan_solicitud_proyectos_det')->insert([
                'solicitud_id' => $id,
                'sector' => substr($renglon->indicador, 0, 2),
                'programa' => substr($renglon->indicador, 0, 4),
                'producto' => substr($renglon->indicador, 0, 7),
                'indicador' => $renglon->indicador,
                'meta' => $renglon->meta,
                'fuente' => $renglon->fuente,
                'medio_pago' => $renglon->medioPago,
                'banco_proyecto_id' => $renglon->proyecto,
                'valor' => $renglon->valor,
            ]);
        }
        foreach ($solicitud->actividades as $actividad) {
            $this->db->table('plan_solicitud_proyectos_det_actividades')->insert([
                'solicitud_id' => $id,
                'producto' => substr($actividad['indicador'], 0, 7),
                'indicador' => $actividad['indicador'],
                'banco_proyecto_id' => $actividad['proyecto'],
                'descripcion' => $actividad['descripcion'],
            ]);
        }
        foreach ($solicitud->futuras as $futura) {
            $this->db->table('plan_solicitud_proyectos_cab_vigencias_futuras')->insert(['solicitud_id' => $id, ...$futura]);
        }
    }
}
