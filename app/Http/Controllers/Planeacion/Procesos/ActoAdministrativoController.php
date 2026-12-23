<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Database;
use App\Storage;
use App\Storage\Branding;
use App\Storage\StorageException;
use Modules\Planeacion\ActoAdministrativo\ActoPlaneacionRepository;
use Modules\Planeacion\ActoAdministrativo\ActoPlaneacionSearch;
use Modules\Planeacion\ActoAdministrativo\ActoPlaneacionSpreadsheet;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoPdf;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoRecorder;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoRepository;
use Modules\Presupuesto\ActoAdministrativo\InvalidActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\ModificacionesActoQuery;
use Modules\Presupuesto\ActoAdministrativo\NuevoActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\OrigenActo;
use Modules\Presupuesto\ActoAdministrativo\TipoActo;
use Modules\Presupuesto\Cdp\AuditoriaCdp;

/**
 * Planeación > Procesos > Modificaciones al proyecto > Actos administrativos:
 * crear, buscar y ver los de Planeación
 * (docs/es/planeacion/acto-administrativo.md). Los de Presupuesto tienen su
 * propio controlador y su propio permiso.
 */
class ActoAdministrativoController extends DocumentoPlaneacionController
{
    protected const string RUTA = 'planeacion/procesos/acto-administrativo';

    protected const string OPCION = 'crear';

    protected const string TITULO = 'Acto administrativo';

    protected const string VISTAS = 'ActoAdministrativo';

    protected const string SCRIPT = 'acto_administrativo';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:planeacion/procesos/acto-administrativo/crear');
    }

    public function buscar(): void
    {
        $modificaciones = [];
        foreach (ActoPlaneacionSearch::MODIFICACIONES as $columna => $nombre) {
            $modificaciones[] = ['code' => $columna, 'name' => $nombre];
        }
        $this->paginaBuscar(['modificaciones' => $modificaciones]);
    }

    /** El acto de ese id; sin él, o con uno que no existe, el más reciente. */
    public function ver(string $consecutivo = ''): void
    {
        $this->exigirPagina('r');
        $acto = $this->repository()->find((int) $consecutivo);
        if ($acto === null) {
            $ultimo = $this->repository()->lastId();
            $this->redirigir($this->base().($ultimo === null ? '/buscar' : "/ver/{$ultimo}"));
        }
        $activo = $acto->status === ActoAdministrativo::ACTIVE;
        $this->paginaVer((string) $acto->id, $activo, $activo, [
            'consecutivo' => $acto->id,
            'activo' => $activo,
            'registra' => (bool) checkPermiso('r', ModificacionProyectoController::MENU),
            ...$this->paraCrear(),
        ]);
    }

    public function pdf(string $id = ''): void
    {
        $this->exigirPagina('r');
        $acto = $this->repository()->find((int) $id);
        if ($acto === null) {
            $this->redirigir($this->base().'/buscar');
        }

        date_default_timezone_set('America/Bogota');
        (new ActoAdministrativoPdf(
            $this->entidad(),
            $acto,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $acto->status === ActoAdministrativo::ANNULLED ? ['assets/img/anulado.png'] : [],
        ))->render()->Output("acto_administrativo_planeacion_{$acto->number}.pdf", 'I');
        die();
    }

    /** POST consecutivo (el id): el acto, los demás y, si no se puede anular, por qué. */
    public function getDatos(): void
    {
        $this->exigir('r');
        $acto = $this->repository()->find((int) $this->texto('consecutivo'));
        if ($acto === null) {
            $this->responder(['status' => false, 'msg' => 'El acto administrativo no existe.']);
        }
        $this->responder([
            'status' => true,
            'data' => [
                ...$acto->toArray(),
                'statusLabel' => ActoPlaneacionSearch::ESTADOS[$acto->status] ?? $acto->status,
                'fileUrl' => $this->enlace($acto->file),
            ],
            'consecutivos' => (new ActoPlaneacionRepository(Database::connection()))->ids(),
            'no_anulable' => $this->recorder()->annulRefusal($acto->id),
        ]);
    }

    /** POST los campos de NuevoActoAdministrativo::fromInput(), consecutivo (el id) si ya existe y el documento en file. */
    public function guardar(): void
    {
        $id = (int) $this->texto('consecutivo');
        $this->exigir($id > 0 ? 'u' : 'w');
        try {
            $acto = NuevoActoAdministrativo::fromInput(['agreement_type' => 'M'] + $_POST);
            if ($id > 0) {
                $this->recorder()->update($id, $acto, $this->archivo(), $this->autor());
            } else {
                $id = $this->recorder()->create($acto, $this->archivo(), $this->autor());
            }
        } catch (InvalidActoAdministrativo $error) {
            $this->responder(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        }
        $this->responder(['status' => true, 'msg' => "El acto administrativo {$acto->number} se guardó.", 'id' => $id]);
    }

    /** POST consecutivo (el id). */
    public function anular(): void
    {
        $this->exigir('d');
        try {
            $this->recorder()->annul((int) $this->texto('consecutivo'), $this->autor());
        } catch (InvalidActoAdministrativo $error) {
            $this->responder(['status' => false, 'msg' => $error->getMessage()]);
        }
        $this->responder(['status' => true, 'msg' => 'El acto administrativo se anuló.']);
    }

    /** POST los filtros de ActoPlaneacionSearch: una página. */
    public function getBusqueda(): void
    {
        $this->exigir('r');
        $search = ActoPlaneacionSearch::fromInput($_POST);
        $actos = new ActoPlaneacionRepository(Database::connection());
        $encontrados = $actos->search($search);
        $encontrados['rows'] = array_map(fn (array $acto): array => [...$acto, 'file_url' => $this->enlace($acto['file'])], $encontrados['rows']);
        $this->responderPagina($encontrados, $search->perPage, ['estados' => $actos->statusTotals($search)]);
    }

    /** POST los filtros de la última búsqueda: todos los encontrados. */
    public function excel(): void
    {
        $this->exigirPagina('r');
        $search = ActoPlaneacionSearch::fromInput(['por_pagina' => ''] + $_POST);
        $this->descargar(
            (new ActoPlaneacionSpreadsheet(
                $this->entidad(),
                $search,
                (new ActoPlaneacionRepository(Database::connection()))->search($search)['rows'],
                $this->ahora('d/m/Y H:i'),
                Branding::logoPath(),
            ))->build(),
            ActoPlaneacionSpreadsheet::FILE_NAME,
        );
    }

    /**
     * @return array<string, mixed>  los tipos de acto y las extensiones del documento
     */
    protected function paraCrear(): array
    {
        $tipos = [];
        foreach (TipoActo::cases() as $tipo) {
            $tipos[$tipo->value] = $tipo->label();
        }

        return ['tipos' => $tipos, 'extensiones' => ActoAdministrativoRecorder::EXTENSIONS, 'largo' => NuevoActoAdministrativo::DESCRIPTION_LENGTH];
    }

    /**
     * El documento cargado, o null si no se envió ninguno.
     *
     * @return array{name?: string, tmp_name?: string, error?: int, size?: int}|null
     */
    private function archivo(): ?array
    {
        $archivo = $_FILES['file'] ?? null;

        return is_array($archivo) && (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $archivo : null;
    }

    private function enlace(string $archivo): string
    {
        try {
            return $archivo === '' ? '' : Storage::uploads()->url(ActoAdministrativoRecorder::DIRECTORY.$archivo);
        } catch (StorageException) {
            return '';
        }
    }

    private function autor(): AuditoriaCdp
    {
        return new AuditoriaCdp($this->auditoria($this->opcion()), (string) ($_SESSION['cedulausu'] ?? ''), (string) ($_SESSION['usuario'] ?? ''), $this->funcion());
    }

    private function repository(): ActoAdministrativoRepository
    {
        return new ActoAdministrativoRepository(Database::connection(), OrigenActo::Planeacion);
    }

    /** Los rubros de Planeación solo están en la base propia. */
    private function recorder(): ActoAdministrativoRecorder
    {
        return new ActoAdministrativoRecorder(
            Database::connection(),
            Storage::uploads(),
            new ModificacionesActoQuery(['propia' => Database::mysqli(...)], OrigenActo::Planeacion),
            OrigenActo::Planeacion,
        );
    }
}
