<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Planeacion\Auditoria\RegistrosAuditados;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Planeacion\Documentos\RenglonesQuery;
use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;
use Modules\Presupuesto\SolicitudCdp\CertificadosProyectoQuery;

/**
 * Expide, edita y anula certificados de proyecto, cada acción en una
 * transacción con su auditoría (docs/es/planeacion/certificado-proyecto.md).
 *
 * - Solo se certifica una solicitud pendiente, sin vencer y con cupo en todos
 *   sus rubros.
 * - De uno expedido solo cambian la fecha, en su misma vigencia, y el objeto.
 * - No se anula si lo que quedaría certificado no respalda los CDP expedidos;
 *   al anular, la solicitud vuelve a quedar pendiente.
 * - No se anula si una solicitud de CDP sin anular salió de él.
 */
final readonly class CertificadoProyectoRecorder
{
    private const string TABLA = 'contrasolicitudproyecto';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return int  el consecutivo, en la vigencia de la fecha
     *
     * @throws InvalidCertificadoProyecto
     */
    public function crear(NuevoCertificado $certificado, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($certificado, $auditoria, $funcion): int {
            // Primero el bloqueo de la vigencia: el consecutivo y el cupo se leen de uno en uno.
            $consecutivo = 1 + (int) $this->db->table(self::TABLA)->where('vigencia', $certificado->vigencia())->lockForUpdate()->max('consecutivo');
            $solicitud = $this->db->table('plan_solicitud_proyectos_cab')->where('id', $certificado->solicitud)->lockForUpdate()->first();
            $this->revisarSolicitud($certificado, $solicitud, substr($auditoria->recordedAt, 0, 10));
            $renglones = (new RenglonesQuery($this->db))->deSolicitud($certificado->solicitud, $certificado->vigencia());
            $this->revisarCupo($renglones, $certificado->vigencia());
            $metas = $this->metas($renglones, $certificado->cantidades);

            $codigo = (int) $this->db->table(self::TABLA)->insertGetId([
                'estado' => CertificadoProyecto::VIGENTE,
                'fecha' => $certificado->fecha,
                'val_actividad' => (float) $solicitud->total,
                'apor_municipio' => (float) $solicitud->total,
                ...self::objeto($certificado->objeto),
                'solicitud_id' => $certificado->solicitud,
                'consecutivo' => $consecutivo,
                'vigencia' => $certificado->vigencia(),
                // Las de la pantalla anterior a 2026: obligatorias en la tabla y ya sin uso.
                'codsolicitud' => '', 'codproyecto' => '', 'apor_convenio' => 0, 'fecha_certi' => '', 'tipo' => '', 'metascert' => '', 'pdt_id' => 0,
            ]);
            foreach ($metas as [$renglon, $cantidad]) {
                $this->db->table('plan_certificado_metas')->insert([
                    'cab_id' => $codigo,
                    'codigo' => $renglon->meta,
                    'producto' => substr($renglon->indicador, 0, 7),
                    'indicador' => $renglon->indicador,
                    'periodo' => $certificado->vigencia(),
                    'cantidad' => $cantidad,
                    'banco_proyecto_id' => $renglon->proyecto,
                ]);
            }
            $this->db->table('plan_solicitud_proyectos_cab')->where('id', $certificado->solicitud)->update(['estado' => EstadoSolicitud::Certificada->value]);
            $registros = new RegistrosAuditados($this->db);
            $registros->guardar($auditoria, AuditAction::Create, $funcion, (string) $consecutivo, $registros->certificado($codigo)->creado());

            return $consecutivo;
        });
    }

    /**
     * @throws InvalidCertificadoProyecto
     */
    public function actualizar(int $consecutivo, string $vigencia, string $fecha, string $objeto, AuditContext $auditoria, string $funcion): void
    {
        NuevoCertificado::revisarFechaYObjeto($fecha, $objeto);
        $this->db->transaction(function () use ($consecutivo, $vigencia, $fecha, $objeto, $auditoria, $funcion): void {
            $actual = $this->vigente($consecutivo, $vigencia);
            if (substr($fecha, 0, 4) !== $vigencia) {
                throw new InvalidCertificadoProyecto("La fecha debe ser de {$vigencia}, la vigencia del certificado.", 'fecha');
            }
            $solicitada = (string) $this->db->table('plan_solicitud_proyectos_cab')->where('id', $actual->solicitud_id)->value('fecha_solicitud');
            // Hay antiguos con fecha anterior a su solicitud: se les puede corregir el objeto sin tocarla.
            if ($fecha !== $actual->fecha && $fecha < $solicitada) {
                throw new InvalidCertificadoProyecto('La fecha no puede ser anterior a la de la solicitud.', 'fecha');
            }
            $registros = new RegistrosAuditados($this->db);
            $antes = $registros->certificado((int) $actual->codigo);
            $this->db->table(self::TABLA)->where('codigo', $actual->codigo)->update(['fecha' => $fecha, ...self::objeto($objeto)]);
            $registros->guardar($auditoria, AuditAction::Edit, $funcion, (string) $consecutivo, $registros->certificado((int) $actual->codigo)->cambiosDesde($antes));
        });
    }

    /**
     * @throws InvalidCertificadoProyecto
     */
    public function anular(int $consecutivo, string $vigencia, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($consecutivo, $vigencia, $auditoria, $funcion): void {
            // El mismo bloqueo de crear(): lo certificado no cambia mientras se revisa.
            $this->db->table(self::TABLA)->where('vigencia', $vigencia)->lockForUpdate()->max('consecutivo');
            $actual = $this->vigente($consecutivo, $vigencia);
            $solicitudes = (new CertificadosProyectoQuery($this->db))->solicitudesDe((int) $actual->codigo);
            if ($solicitudes !== []) {
                throw new InvalidCertificadoProyecto('No se puede anular: de él '.(count($solicitudes) === 1 ? 'salió la solicitud de CDP ' : 'salieron las solicitudes de CDP ')
                    .implode(', ', array_column($solicitudes, 'number')).'. Anúle'.(count($solicitudes) === 1 ? 'la' : 'las').' primero en Presupuesto.');
            }
            $renglones = (new RenglonesQuery($this->db))->deSolicitud((int) $actual->solicitud_id, $vigencia);
            $cupos = (new CupoQuery($this->db))->deRenglones($renglones, $vigencia);
            $quita = [];
            foreach ($renglones as $renglon) {
                $cupo = $cupos[$renglon->llave()];
                $quita[$cupo->rubro] = ($quita[$cupo->rubro] ?? 0.0) + $renglon->valor;
                if ($cupo->cdp > 0 && ! $cupo->permiteQuitar($quita[$cupo->rubro])) {
                    throw new InvalidCertificadoProyecto('No se puede anular: '.$renglon->describir().', tiene CDP por '.self::dinero($cupo->cdp)
                        .' y sin este certificado quedarían certificados '.self::dinero(max(0, $cupo->certificado - $quita[$cupo->rubro])).'. Anule o reverse primero los CDP.');
                }
            }

            $registros = new RegistrosAuditados($this->db);
            $antes = $registros->certificado((int) $actual->codigo);
            $this->db->table(self::TABLA)->where('codigo', $actual->codigo)->update(['estado' => CertificadoProyecto::ANULADO]);
            $this->db->table('plan_solicitud_proyectos_cab')->where('id', $actual->solicitud_id)->where('estado', EstadoSolicitud::Certificada->value)
                ->update(['estado' => EstadoSolicitud::Pendiente->value]);
            $registros->guardar($auditoria, AuditAction::Annul, $funcion, (string) $consecutivo, $registros->certificado((int) $actual->codigo)->cambiosDesde($antes));
        });
    }

    private function vigente(int $consecutivo, string $vigencia): \stdClass
    {
        $fila = $this->db->table(self::TABLA)->where('consecutivo', $consecutivo)->where('vigencia', $vigencia)->lockForUpdate()->first();
        if ($fila === null) {
            throw new InvalidCertificadoProyecto('El certificado no existe.');
        }
        if ($fila->estado !== CertificadoProyecto::VIGENTE) {
            throw new InvalidCertificadoProyecto('El certificado está anulado.');
        }

        return $fila;
    }

    private function revisarSolicitud(NuevoCertificado $certificado, ?\stdClass $solicitud, string $hoy): void
    {
        if ($solicitud === null) {
            throw new InvalidCertificadoProyecto('La solicitud no existe.', 'solicitud');
        }
        $otro = $this->db->table(self::TABLA)->where('solicitud_id', $solicitud->id)->where('estado', CertificadoProyecto::VIGENTE)->first(['consecutivo', 'vigencia']);
        if ($otro !== null) {
            throw new InvalidCertificadoProyecto("La solicitud ya tiene el certificado {$otro->consecutivo} de {$otro->vigencia}.", 'solicitud');
        }
        if ($solicitud->estado !== EstadoSolicitud::Pendiente->value) {
            throw new InvalidCertificadoProyecto('La solicitud no está pendiente de certificar.', 'solicitud');
        }
        $vencimiento = (string) $solicitud->fecha_vencimiento;
        if ($vencimiento < $hoy || $vencimiento < $certificado->fecha) {
            throw new InvalidCertificadoProyecto('La solicitud venció el '.self::fecha($vencimiento).'. Actualice su fecha para certificarla.', 'solicitud');
        }
        if ($certificado->fecha < $solicitud->fecha_solicitud) {
            throw new InvalidCertificadoProyecto('La fecha no puede ser anterior a la de la solicitud.', 'fecha');
        }
        // Los recursos y el cupo son los del año de la solicitud.
        if ($certificado->vigencia() !== substr((string) $solicitud->fecha_solicitud, 0, 4)) {
            throw new InvalidCertificadoProyecto('La fecha debe ser del mismo año de la solicitud.', 'fecha');
        }
    }

    /**
     * @param  list<Renglon>  $renglones
     */
    private function revisarCupo(array $renglones, string $vigencia): void
    {
        if ($renglones === []) {
            throw new InvalidCertificadoProyecto('La solicitud no tiene recursos.', 'solicitud');
        }
        $bpins = $this->db->table('plan_banco_proyectos')->whereIn('id', array_map(static fn (Renglon $renglon): int => $renglon->proyecto, $renglones))->get(['id', 'bpin', 'dependencia'])->keyBy('id');
        $cupos = (new CupoQuery($this->db))->deRenglones($renglones, $vigencia);
        $pedido = Cupo::pedido($renglones, $cupos);
        $faltas = [];
        foreach ($renglones as $renglon) {
            $proyecto = $bpins->get($renglon->proyecto);
            if ($proyecto === null) {
                throw new InvalidCertificadoProyecto('La solicitud tiene un recurso sin proyecto. Corríjala antes de certificarla.', 'solicitud');
            }
            $cupo = $cupos[$renglon->llave()];
            $rubro = $cupo->rubro;
            if (! $cupo->alcanza($pedido[$rubro])) {
                $faltas[$rubro] = "{$proyecto->bpin}, ".$renglon->describir().': se piden '.self::dinero($pedido[$rubro]).' y quedan '.self::dinero(max(0, $cupo->disponible()));
            }
        }
        if ($faltas !== []) {
            throw new InvalidCertificadoProyecto('No hay presupuesto suficiente para certificar. '.implode('. ', $faltas).'.', 'cupo');
        }
    }

    /**
     * Cada meta con su cantidad. Se conserva la tolerancia de la pantalla
     * anterior: menos de una unidad por encima de lo programado.
     *
     * @param  list<Renglon>  $renglones
     * @param  array<string, float>  $cantidades
     * @return array<string, array{Renglon, float}>
     */
    private function metas(array $renglones, array $cantidades): array
    {
        $metas = [];
        foreach ($renglones as $renglon) {
            $cantidad = $cantidades[$renglon->llaveMeta()] ?? 0.0;
            if ($cantidad <= 0) {
                throw new InvalidCertificadoProyecto("Escriba la cantidad que se certifica de la meta {$renglon->meta}, indicador {$renglon->indicador}.", 'cantidades');
            }
            if ($cantidad >= (float) $renglon->programada + 1) {
                throw new InvalidCertificadoProyecto("La cantidad de la meta {$renglon->meta}, indicador {$renglon->indicador}, supera la programada (".(float) $renglon->programada.').', 'cantidades');
            }
            $metas[$renglon->llaveMeta()] = [$renglon, $cantidad];
        }

        return $metas;
    }

    /**
     * @return array{descripcion: string, observaciones: string}  el recortado, que leen pantallas antiguas, y el completo
     */
    private static function objeto(string $objeto): array
    {
        return ['descripcion' => mb_substr($objeto, 0, 200), 'observaciones' => $objeto];
    }

    private static function dinero(float $valor): string
    {
        return '$'.number_format($valor, 2);
    }

    private static function fecha(string $fecha): string
    {
        return implode('/', array_reverse(explode('-', $fecha)));
    }
}
