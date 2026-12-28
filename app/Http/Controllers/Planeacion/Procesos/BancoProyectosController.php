<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Database;
use App\Storage\Branding;
use Modules\Planeacion\BancoProyectos\BancoProyectosRecorder;
use Modules\Planeacion\BancoProyectos\BancoProyectosRepository;
use Modules\Planeacion\BancoProyectos\BancoProyectosSearch;
use Modules\Planeacion\BancoProyectos\BancoProyectosSpreadsheet;
use Modules\Planeacion\BancoProyectos\CatalogoBanco;
use Modules\Planeacion\BancoProyectos\EstadoProyecto;
use Modules\Planeacion\BancoProyectos\NuevoProyecto;
use Modules\Planeacion\BancoProyectos\RecursosBanco;
use Modules\Planeacion\BancoProyectos\Viabilidad;

/**
 * Parametrización > Planeación > Banco de proyectos: crear, buscar y ver
 * (docs/es/planeacion/banco-proyectos.md).
 */
class BancoProyectosController extends DocumentoPlaneacionController
{
    protected const string RUTA = 'planeacion/procesos/banco-proyectos';

    protected const string OPCION = 'buscar';

    protected const string TITULO = 'Banco de proyectos';

    protected const string VISTAS = 'BancoProyectos';

    protected const string SCRIPT = 'banco_proyectos';

    protected const string MODULO = URL.'/principal/modulo/parametrizacion';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:planeacion/procesos/banco-proyectos/buscar');
    }

    public function buscar(): void
    {
        $this->paginaBuscar(['programas' => $this->repository()->programas(), 'dependencias' => $this->repository()->dependencias()]);
    }

    /** Un código que no existe abre el último, como antes. */
    public function ver(string $consecutivo = ''): void
    {
        $this->exigirPagina('r');
        $proyecto = $this->repository()->documento((int) $consecutivo);
        if ($proyecto === null) {
            $ultimo = $this->repository()->ultimo();
            $this->redirigir($this->base().($ultimo > 0 ? '/ver/'.$ultimo : '/buscar'));
        }
        $activo = $proyecto['estado'] !== EstadoProyecto::Anulado->value;
        // Inscrito no se puede anular: primero se anula la inscripción.
        $this->paginaVer((string) $proyecto['id'], $activo, $activo && $proyecto['inscripcion'] === null, [
            'consecutivo' => $proyecto['id'],
            'activo' => $activo,
            'inscribe' => (bool) checkPermiso('w', 'planeacion/procesos/inscripcion-proyecto/buscar'),
            'radiografia' => (bool) checkPermiso('r', 'planeacion/reportes/radiografia-proyecto/buscar'),
        ], ['pdf' => ['mostrar' => false]]);
    }

    /** Lo que se puede elegir en un proyecto nuevo. */
    public function getDatosIniciales(): void
    {
        $this->exigir('r');
        $this->responder(['status' => true, 'catalogos' => $this->catalogos()]);
    }

    /** POST consecutivo: el proyecto, sus vecinos y lo que se puede elegir. */
    public function getDatos(): void
    {
        $this->exigir('r');
        $id = (int) $this->texto('consecutivo');
        $proyecto = $this->repository()->documento($id);
        if ($proyecto === null) {
            $this->responder(['status' => false, 'msg' => 'El proyecto no existe.']);
        }
        $catalogo = $this->catalogo();
        $this->responder([
            'status' => true,
            'data' => $proyecto,
            'huella' => $this->recorder()->huella($id),
            'modificaciones' => (new RecursosBanco(Database::connection()))->modificaciones($id),
            'consecutivos' => $this->repository()->consecutivos(),
            'catalogos' => $this->catalogos($proyecto['plan'], (int) $proyecto['responsable']['code']),
            'indicadores' => $catalogo->indicadores($proyecto['plan'], $proyecto['programa']['codigo']),
            'dependencias' => $catalogo->dependencias($proyecto['seccion']['code'], BancoProyectosRecorder::vigenciaDependencias($proyecto['fecha'], $proyecto['actualizacion'])),
        ]);
    }

    /** POST plan y programa. */
    public function getIndicadores(): void
    {
        $this->exigir('r');
        $this->responder(['status' => true, 'data' => $this->catalogo()->indicadores((int) $this->texto('plan'), $this->texto('programa'))]);
    }

    /** POST seccion y vigencia. */
    public function getDependencias(): void
    {
        $this->exigir('r');
        $this->responder(['status' => true, 'data' => $this->catalogo()->dependencias($this->texto('seccion'), $this->texto('vigencia'))]);
    }

    /** POST data: los campos de NuevoProyecto::fromInput(), consecutivo (0 para crear) y huella. */
    public function guardar(): void
    {
        $datos = $this->datos();
        $id = (int) ($datos['consecutivo'] ?? 0);
        $this->exigir($id > 0 ? 'u' : 'w');
        $this->escribir(function () use ($datos, $id): array {
            $proyecto = NuevoProyecto::fromInput($datos);
            if ($id > 0) {
                $huella = is_string($datos['huella'] ?? null) ? $datos['huella'] : '';
                $this->recorder()->actualizar($id, $proyecto, $huella, $this->auditoria($this->opcion()), $this->funcion());

                return ['msg' => "El proyecto {$id} se actualizó.", 'id' => $id];
            }
            $nuevo = $this->recorder()->crear($proyecto, $this->auditoria($this->opcion()), $this->funcion());

            return ['msg' => "Se creó el proyecto {$nuevo}. Para solicitar recursos, inscríbalo.", 'id' => $nuevo];
        });
    }

    /** POST consecutivo. */
    public function anular(): void
    {
        $this->exigir('d');
        $id = (int) $this->texto('consecutivo');
        $this->escribir(function () use ($id): array {
            $this->recorder()->anular($id, $this->auditoria($this->opcion()), $this->funcion());

            return ['msg' => "El proyecto {$id} se anuló."];
        });
    }

    /** POST los filtros de BancoProyectosSearch: una página. */
    public function getBusqueda(): void
    {
        $this->exigir('r');
        $search = BancoProyectosSearch::fromInput($_POST);
        $this->responderPagina($this->repository()->search($search), $search->perPage, ['estados' => $this->repository()->statusTotals($search)]);
    }

    /** POST los filtros de la última búsqueda: todos los encontrados. */
    public function excel(): void
    {
        $this->exigirPagina('r');
        $search = BancoProyectosSearch::fromInput(['por_pagina' => ''] + $_POST);
        $this->descargar(
            (new BancoProyectosSpreadsheet($this->entidad(), $search, $this->repository()->search($search)['rows'], $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build(),
            BancoProyectosSpreadsheet::FILE_NAME,
        );
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function catalogos(int $plan = 0, int $area = 0): array
    {
        $catalogo = $this->catalogo();

        return [
            'planes' => $catalogo->planes($plan),
            'programas' => $catalogo->programas(),
            'secciones' => $catalogo->secciones(),
            'areas' => $catalogo->areas($area),
            'fuentes' => $catalogo->fuentes(),
            'viabilidades' => Viabilidad::opciones(),
        ];
    }

    private function catalogo(): CatalogoBanco
    {
        return new CatalogoBanco(Database::connection());
    }

    private function repository(): BancoProyectosRepository
    {
        return new BancoProyectosRepository(Database::connection());
    }

    private function recorder(): BancoProyectosRecorder
    {
        return new BancoProyectosRecorder(Database::connection());
    }
}
