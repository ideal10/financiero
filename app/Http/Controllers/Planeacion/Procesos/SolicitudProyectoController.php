<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Database;
use App\Storage\Branding;
use Modules\Planeacion\BancoProyectos\ProyectosInscritosQuery;
use Modules\Planeacion\Documentos\Renglon;
use Modules\Planeacion\Documentos\RenglonesQuery;
use Modules\Planeacion\SolicitudProyecto\DisponibleQuery;
use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;
use Modules\Planeacion\SolicitudProyecto\FirmanteSolicitud;
use Modules\Planeacion\SolicitudProyecto\NuevaSolicitud;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyecto;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoPdf;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoRecorder;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoRepository;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoSearch;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoSpreadsheet;

/**
 * Planeación > Procesos > Ciclo de proyecto > Solicitud de proyecto: crear,
 * buscar y ver (docs/es/planeacion/solicitud-proyecto.md).
 */
class SolicitudProyectoController extends DocumentoPlaneacionController
{
    protected const string RUTA = 'planeacion/procesos/solicitud-proyecto';

    protected const string OPCION = 'crear';

    /** Su ruta anterior en el menú, para las bases que no lo han sincronizado. */
    private const string OPCION_ANTERIOR = self::RUTA.'/buscar';

    protected const string TITULO = 'Solicitud de proyecto';

    protected const string VISTAS = 'SolicitudProyecto';

    protected const string SCRIPT = 'solicitud_proyecto';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:planeacion/procesos/solicitud-proyecto/crear');
    }

    /** La abre el menú: quien solo puede consultar pasa a Buscar. */
    public function crear(): void
    {
        if (! $this->puede('w') && $this->puede('r')) {
            $this->redirigir($this->base().'/buscar');
        }
        parent::crear();
    }

    public function buscar(): void
    {
        $this->paginaBuscar(['areas' => $this->repository()->areas(), 'programas' => $this->repository()->programas()]);
    }

    /** Un número que no existe abre la última, como antes. */
    public function ver(string $consecutivo = ''): void
    {
        $this->exigirPagina('r');
        $id = (int) $consecutivo;
        $solicitud = $this->repository()->documento($id);
        if ($solicitud === null) {
            $ultima = $this->repository()->ultima();
            $this->redirigir($this->base().($ultima > 0 ? '/ver/'.$ultima : '/buscar'));
        }
        // Una vencida se puede editar: con otra fecha vuelve a tener plazo.
        $pendiente = $solicitud['estado'] === EstadoSolicitud::Pendiente->value && $solicitud['certificado'] === null;
        $this->paginaVer((string) $id, $pendiente, $pendiente, ['consecutivo' => $id, 'pendiente' => $pendiente, 'certifica' => (bool) checkPermiso('w', 'planeacion/procesos/certificado-proyecto/buscar')]);
    }

    public function pdf(string $id = ''): void
    {
        $this->exigirPagina('r');
        $documento = $this->repository()->documento((int) $id);
        if ($documento === null) {
            $this->redirigir($this->base().'/buscar');
        }
        $solicitud = SolicitudProyecto::fromRow($documento);
        // El de Firmas pdf sale en "Hecho por"; la firma es la del área que solicita.
        $hechoPor = $this->firmantes(SolicitudProyecto::FIRMA, $solicitud->numero, $solicitud->fecha->format('Y-m-d'))[0] ?? null;

        (new SolicitudProyectoPdf(
            $this->entidad(),
            $solicitud,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $hechoPor->name ?? '',
            'assets/img/anulado.png',
            (new FirmanteSolicitud(Database::connection()))->delArea($solicitud->areaId),
        ))->render()->Output('solicitud_proyecto_'.$solicitud->numero.'.pdf', 'I');
        die();
    }

    public function getDatosIniciales(): void
    {
        $this->exigir('r');
        $this->responder(['status' => true, 'areas' => $this->repository()->areas()]);
    }

    /** POST consecutivo: la solicitud, sus vecinas y, si está pendiente, lo que sus proyectos tienen por pedir. */
    public function getDatos(): void
    {
        $this->exigir('r');
        $repository = $this->repository();
        $solicitud = $repository->documento((int) $this->texto('consecutivo'));
        if ($solicitud === null) {
            $this->responder(['status' => false, 'msg' => 'La solicitud no existe.']);
        }
        $proyectos = [];
        foreach ($solicitud['detalle'] as $proyecto) {
            $proyectos[$proyecto['id']] = $solicitud['estado'] === EstadoSolicitud::Pendiente->value ? $this->recursos($proyecto['id'], substr((string) $solicitud['fecha_solicitud'], 0, 4)) : [];
        }
        $solicitud['renglones'] = array_map(static fn (Renglon $renglon): array => $renglon->toArray(), $solicitud['renglones']);

        $this->responder(['status' => true, 'data' => $solicitud, 'recursos' => (object) $proyectos, 'consecutivos' => $repository->consecutivos(), 'areas' => $repository->areas((int) $solicitud['solicita'])]);
    }

    /** POST fecha: todos los proyectos inscritos con recursos en ese año; la ventana los busca y filtra. */
    public function getProyectos(): void
    {
        $this->exigir('r');
        $this->responder(['status' => true, 'data' => (new ProyectosInscritosQuery(Database::connection()))->deVigencia(substr($this->texto('fecha'), 0, 4))]);
    }

    /** POST proyecto y fecha: lo que el proyecto tiene en el banco ese año, con su disponible. */
    public function getRecursos(): void
    {
        $this->exigir('r');
        $this->responder(['status' => true, 'data' => $this->recursos((int) $this->texto('proyecto'), substr($this->texto('fecha'), 0, 4))]);
    }

    /** POST data: los campos de NuevaSolicitud::fromInput() y consecutivo, 0 para crear. */
    public function guardar(): void
    {
        $datos = $this->datos();
        $id = (int) ($datos['consecutivo'] ?? 0);
        $this->exigir($id > 0 ? 'u' : 'w');
        $this->escribir(function () use ($datos, $id): array {
            $solicitud = NuevaSolicitud::fromInput($datos);
            if ($id > 0) {
                $this->recorder()->actualizar($id, $solicitud, $this->auditoria($this->opcion()), $this->funcion());

                return ['msg' => "La solicitud {$id} se actualizó.", 'id' => $id];
            }
            $nueva = $this->recorder()->crear($solicitud, $this->auditoria($this->opcion()), $this->funcion());

            return ['msg' => "Se creó la solicitud {$nueva}.", 'id' => $nueva];
        });
    }

    /** POST consecutivo. */
    public function anular(): void
    {
        $this->exigir('d');
        $id = (int) $this->texto('consecutivo');
        $this->escribir(function () use ($id): array {
            $this->recorder()->anular($id, $this->auditoria($this->opcion()), $this->funcion());

            return ['msg' => "La solicitud {$id} se anuló."];
        });
    }

    /** POST los filtros de SolicitudProyectoSearch: una página. */
    public function getBusqueda(): void
    {
        $this->exigir('r');
        $search = SolicitudProyectoSearch::fromInput($_POST);
        $this->responderPagina($this->repository()->search($search), $search->perPage, ['estados' => $this->repository()->statusTotals($search)]);
    }

    /** POST los filtros de la última búsqueda: todas las encontradas. */
    public function excel(): void
    {
        $this->exigirPagina('r');
        $search = SolicitudProyectoSearch::fromInput(['por_pagina' => ''] + $_POST);
        $this->descargar(
            (new SolicitudProyectoSpreadsheet($this->entidad(), $search, $this->repository()->search($search)['rows'], $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build(),
            SolicitudProyectoSpreadsheet::FILE_NAME,
        );
    }

    protected function opcion(): string
    {
        return isset($_SESSION['opciones_permisos'][parent::opcion()]) ? parent::opcion() : self::OPCION_ANTERIOR;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recursos(int $proyecto, string $vigencia): array
    {
        $renglones = (new RenglonesQuery(Database::connection()))->delBanco($proyecto, $vigencia);
        $disponibles = (new DisponibleQuery(Database::connection()))->deRenglones($renglones, $vigencia);

        return array_map(static fn (Renglon $renglon): array => $disponibles[$renglon->llave()]->toArray() + $renglon->toArray(), $renglones);
    }

    private function repository(): SolicitudProyectoRepository
    {
        return new SolicitudProyectoRepository(Database::connection(), $this->ahora('Y-m-d'));
    }

    private function recorder(): SolicitudProyectoRecorder
    {
        return new SolicitudProyectoRecorder(Database::connection());
    }
}
