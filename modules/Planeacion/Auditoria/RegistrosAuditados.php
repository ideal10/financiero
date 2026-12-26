<?php

declare(strict_types=1);

namespace Modules\Planeacion\Auditoria;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use Illuminate\Database\Connection;
use Modules\Planeacion\BancoProyectos\RecursosBanco;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;
use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;

/**
 * Lee de la base cómo está guardado un plan indicativo, un proyecto del banco,
 * una inscripción, una solicitud o un certificado, para el detalle de su
 * auditoría (las guías de docs/es/planeacion/). Se lee lo guardado, no lo
 * enviado: es lo que quedó.
 */
final readonly class RegistrosAuditados
{
    private const array TENDENCIAS = ['acumulada' => 'Acumulada', 'no acumulada' => 'No acumulada'];

    private const array TIPOS_META = ['incremento' => 'Incremento', 'mantenimiento' => 'Mantenimiento', 'reduccion' => 'Reducción'];

    public function __construct(private Connection $db)
    {
    }

    public function planIndicativo(int $id): RegistroAuditado
    {
        $plan = $this->db->table('plan_indicativo_cab')->where('id', $id)->first();
        $lineas = $this->db->table('plan_indicativo_det_lineas as d')
            ->leftJoin('plan_eje_estrategico as l', 'l.id', '=', 'd.linea_id')
            ->where('d.plan_id', $id)->orderBy('d.linea_id')->pluck('l.nombre', 'd.linea_id')->all();
        $metas = $this->db->table('plan_indicativo_det_metas')->where('plan_id', $id)->orderBy('id')->get()->groupBy('indicador');

        $filas = [];
        foreach ($this->db->table('plan_indicativo_det_indicadores')->where('plan_id', $id)->orderBy('id')->get() as $indicador) {
            $nombre = self::codigoNombre($indicador->codigo, $indicador->nombre);
            foreach ($metas->get($indicador->codigo, []) as $meta) {
                $filas[] = [
                    $nombre,
                    self::codigoNombre($meta->codigo, $meta->nombre),
                    self::TENDENCIAS[$meta->tendencia] ?? (string) $meta->tendencia,
                    self::TIPOS_META[$meta->tipo_linea] ?? (string) $meta->tipo_linea,
                    self::cantidad($meta->linea_base),
                    self::cantidad($meta->cantidad),
                    self::programacion((string) $meta->cuatrenio),
                ];
            }
            if (! $metas->has($indicador->codigo)) {
                $filas[] = [$nombre, 'Sin metas', '', '', '', '', ''];
            }
        }

        $sector = self::codigoNombre($plan?->sector, $this->nombre('ccpetsectores', 'codigo', 'nombre', $plan?->sector));
        $programa = self::codigoNombre($plan?->programa, $this->nombre('ccpetprogramas', 'codigo', 'nombre', $plan?->programa));

        return new RegistroAuditado(
            ['Plan indicativo' => $programa],
            [
                'Plan de desarrollo' => $this->nombre('plan_pdt', 'id', 'nombre_pdt', $plan?->pdt_id),
                'Sector' => $sector,
                'Programa' => $programa,
                'Líneas estratégicas' => implode(', ', array_map(static fn (int $linea, ?string $nombre): string => $nombre ?? (string) $linea, array_keys($lineas), $lineas)),
                'Estado' => $plan?->estado === 'S' ? 'Activo' : 'Inactivo',
            ],
            ['Indicador', 'Meta', 'Tendencia', 'Tipo de meta', 'Línea base', 'Cantidad del cuatrienio', 'Programación por año'],
            $filas,
        );
    }

    public function proyecto(int $id): RegistroAuditado
    {
        $proyecto = $this->db->table('plan_banco_proyectos')->where('id', $id)->first();
        $fuentes = $this->db->table('plan_banco_proyectos_det')->where('banco_proyecto_id', $id)->orderBy('id')->get();
        $actividades = $this->db->table('plan_banco_proyectos_det_actividades')->where('banco_proyecto_id', $id)->orderBy('id')->get();

        $filas = [];
        foreach ($fuentes as $fuente) {
            $filas[] = ['Fuente', (string) $fuente->indicador, (string) $fuente->meta, (string) $fuente->vigencia, (string) $fuente->fuente, (string) $fuente->medio_pago, ...array_map(static fn (float $valor): string => AuditDetail::amount($valor), array_values(RecursosBanco::partes(RecursosBanco::valores($fuente)))), AuditDetail::amount((float) $fuente->valor)];
        }
        foreach ($actividades as $actividad) {
            $filas[] = ['Actividad', (string) $actividad->indicador, (string) $actividad->descripcion, '', '', '', '', '', '', '', '', ''];
        }

        return new RegistroAuditado(
            ['Proyecto' => self::codigoNombre($proyecto?->bpin, $proyecto?->objeto)],
            [
                'Código BPIN' => (string) $proyecto?->bpin,
                'Nombre del proyecto' => (string) $proyecto?->objeto,
                'Plan de desarrollo' => $this->nombre('plan_pdt', 'id', 'nombre_pdt', $proyecto?->pdt_id),
                'Sector' => self::codigoNombre($proyecto?->sector, $this->nombre('ccpetsectores', 'codigo', 'nombre', $proyecto?->sector)),
                'Programa' => self::codigoNombre($proyecto?->programa, $this->nombre('ccpetprogramas', 'codigo', 'nombre', $proyecto?->programa)),
                'Subprograma' => (string) $proyecto?->subprograma,
                'Sección' => self::codigoNombre($proyecto?->seccion, $this->nombre('pptouniejecu', 'id_cc', 'nombre', $proyecto?->seccion)),
                'Dependencia' => (string) $proyecto?->dependencia,
                'Responsable' => $this->nombre('planacareas', 'codarea', 'nombrearea', $proyecto?->responsable),
                'Estado del proyecto' => ucfirst((string) $proyecto?->estado_proyecto),
                'Fecha de registro' => AuditSnapshot::text($proyecto?->fecha_registro),
                'Última actualización' => AuditSnapshot::text($proyecto?->fecha_actualizacion),
                'Valor del proyecto' => AuditDetail::amount((float) $fuentes->sum('valor')),
            ],
            ['Tipo', 'Indicador', 'Meta o actividad', 'Año', 'Fuente', 'Medio de pago', 'Inicial', 'Adición', 'Reducción', 'Crédito', 'Contracrédito', 'Valor vigente'],
            $filas,
        );
    }

    public function inscripcion(int $id): RegistroAuditado
    {
        $inscripcion = $this->db->table('plan_inscripcion_proyectos as i')
            ->leftJoin('plan_banco_proyectos as b', 'b.id', '=', 'i.banco_proyecto_id')
            ->where('i.id', $id)->first(['i.fecha', 'i.vigencia', 'i.valor', 'i.banco_proyecto_id', 'b.bpin', 'b.objeto']);
        $proyecto = self::codigoNombre($inscripcion?->bpin, $inscripcion?->objeto);

        return new RegistroAuditado(
            ['Inscripción' => $proyecto],
            [
                'Proyecto' => $proyecto,
                'Código en el banco' => (string) $inscripcion?->banco_proyecto_id,
                'Fecha de inscripción' => AuditSnapshot::text($inscripcion?->fecha),
                'Vigencia' => (string) $inscripcion?->vigencia,
                'Valor inscrito' => AuditDetail::amount((float) $inscripcion?->valor),
            ],
        );
    }

    public function solicitud(int $id): RegistroAuditado
    {
        $solicitud = $this->db->table('plan_solicitud_proyectos_cab')->where('id', $id)->first();
        $filas = [];
        foreach ($this->db->table('plan_solicitud_proyectos_det as d')->leftJoin('plan_banco_proyectos as b', 'b.id', '=', 'd.banco_proyecto_id')
            ->where('d.solicitud_id', $id)->orderBy('d.id')->get(['d.*', 'b.bpin']) as $recurso) {
            $filas[] = ['Recurso', (string) $recurso->bpin, (string) $recurso->indicador, (string) $recurso->meta, (string) $recurso->fuente, (string) $recurso->medio_pago, AuditDetail::amount((float) $recurso->valor)];
        }
        foreach ($this->db->table('plan_solicitud_proyectos_det_actividades as d')->leftJoin('plan_banco_proyectos as b', 'b.id', '=', 'd.banco_proyecto_id')
            ->where('d.solicitud_id', $id)->orderBy('d.id')->get(['d.*', 'b.bpin']) as $actividad) {
            $filas[] = ['Actividad', (string) $actividad->bpin, (string) $actividad->indicador, (string) $actividad->descripcion, '', '', ''];
        }
        foreach ($this->db->table('plan_solicitud_proyectos_cab_vigencias_futuras')->where('solicitud_id', $id)->orderBy('id')->get() as $futura) {
            $filas[] = ["Vigencia futura {$futura->vigencia}", (string) $futura->proyecto, (string) $futura->sector, '', (string) $futura->fuente, '', AuditDetail::amount((float) $futura->valor)];
        }

        return new RegistroAuditado(
            ['Solicitud' => (string) $id],
            [
                'Fecha de solicitud' => AuditSnapshot::text($solicitud?->fecha_solicitud),
                'Fecha de vencimiento' => AuditSnapshot::text($solicitud?->fecha_vencimiento),
                'Solicita' => $this->nombre('planacareas', 'codarea', 'nombrearea', $solicitud?->solicita),
                'Objeto' => (string) $solicitud?->objeto,
                'Total' => AuditDetail::amount((float) $solicitud?->total),
                'Acuerdo de vigencias futuras' => (string) $solicitud?->numero_vigencia_futura,
                'Objeto de vigencias futuras' => (string) $solicitud?->objeto_vigencia_futura,
                'Total de vigencias futuras' => AuditDetail::amount((float) $solicitud?->total_vigencia_futura),
                'Estado' => EstadoSolicitud::tryFrom((string) $solicitud?->estado)?->nombre() ?? (string) $solicitud?->estado,
            ],
            ['Tipo', 'Proyecto', 'Indicador', 'Meta o actividad', 'Fuente', 'Medio de pago', 'Valor'],
            $filas,
        );
    }

    /**
     * @param  int  $codigo  la llave interna, no el consecutivo
     */
    public function certificado(int $codigo): RegistroAuditado
    {
        $certificado = $this->db->table('contrasolicitudproyecto')->where('codigo', $codigo)->first();
        $filas = [];
        foreach ($this->db->table('plan_certificado_metas as m')->leftJoin('plan_banco_proyectos as b', 'b.id', '=', 'm.banco_proyecto_id')
            ->where('m.cab_id', $codigo)->orderBy('m.id')->get(['m.*', 'b.bpin']) as $meta) {
            $filas[] = [(string) $meta->bpin, (string) $meta->indicador, (string) $meta->codigo, self::cantidad($meta->cantidad)];
        }
        $objeto = (string) $certificado?->observaciones;

        return new RegistroAuditado(
            ['Certificado' => "{$certificado?->consecutivo} de {$certificado?->vigencia}"],
            [
                'Vigencia' => (string) $certificado?->vigencia,
                'Solicitud' => (string) $certificado?->solicitud_id,
                'Fecha' => AuditSnapshot::text($certificado?->fecha),
                'Objeto' => $objeto !== '' ? $objeto : (string) $certificado?->descripcion,
                'Valor' => AuditDetail::amount((float) $certificado?->val_actividad),
                'Estado' => CertificadoProyecto::ESTADOS[$certificado?->estado] ?? (string) $certificado?->estado,
            ],
            ['Proyecto', 'Indicador', 'Meta', 'Cantidad certificada'],
            $filas,
        );
    }

    /**
     * Escribe la entrada en la transacción de quien guarda.
     *
     * @param  string  $consecutivo  el número que ve el usuario
     */
    public function guardar(AuditContext $auditoria, AuditAction $accion, string $funcion, string $consecutivo, AuditDetail $detalle): void
    {
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
            'consecutivo' => $consecutivo, 'detalle' => $detalle->toJson(),
        ]);
    }

    /** El nombre de ese código en un catálogo; el código mismo si no está. */
    private function nombre(string $tabla, string $llave, string $columna, string|int|null $codigo): string
    {
        return (string) ($this->db->table($tabla)->where($llave, $codigo)->value($columna) ?? $codigo);
    }

    private static function codigoNombre(?string $codigo, ?string $nombre): string
    {
        return $codigo === $nombre ? (string) $codigo : trim($codigo.' - '.$nombre, ' -');
    }

    /** Sin decimales de más: 30, 1,000 o 2.5. La base guarda unas como texto y otras como número. */
    private static function cantidad(mixed $valor): string
    {
        if (! is_numeric($valor)) {
            return (string) $valor;
        }
        $texto = number_format((float) $valor, 2);

        return rtrim(rtrim($texto, '0'), '.');
    }

    /** "2026: 30 (observación); 2027: 10" */
    private static function programacion(string $cuatrenio): string
    {
        $periodos = json_decode($cuatrenio, true);
        $textos = [];
        foreach (is_array($periodos) ? $periodos : [] as $periodo) {
            $observaciones = trim((string) ($periodo['observaciones'] ?? ''));
            $textos[] = ($periodo['periodo'] ?? '').': '.self::cantidad($periodo['cantidad'] ?? 0).($observaciones === '' ? '' : " ({$observaciones})");
        }

        return implode('; ', $textos);
    }
}
