<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Database;
use App\Search\SearchInput;
use App\Storage\Branding;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoPdf;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoRecorder;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoRepository;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoSearch;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoSpreadsheet;
use Modules\Planeacion\CertificadoProyecto\NuevoCertificado;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoRepository;
use Modules\Presupuesto\SolicitudCdp\CertificadosProyectoQuery;

/**
 * Planeación > Procesos > Ciclo de proyecto > Certificado de proyecto: crear,
 * buscar y ver (docs/es/planeacion/certificado-proyecto.md). El consecutivo
 * empieza de nuevo cada año: a uno lo identifican los dos.
 */
class CertificadoProyectoController extends DocumentoPlaneacionController
{
    protected const string RUTA = 'planeacion/procesos/certificado-proyecto';

    protected const string TITULO = 'Certificado de proyecto';

    protected const string VISTAS = 'CertificadoProyecto';

    protected const string SCRIPT = 'certificado_proyecto';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:planeacion/procesos/certificado-proyecto/crear');
    }

    public function buscar(): void
    {
        $solicitudes = new SolicitudProyectoRepository(Database::connection(), $this->ahora('Y-m-d'));
        $this->paginaBuscar(['areas' => $solicitudes->areas(), 'programas' => $solicitudes->programas()]);
    }

    /** Sin vigencia es la actual, como en los enlaces antiguos; si no existe abre el último. */
    public function ver(string $consecutivo = '', string $vigencia = ''): void
    {
        $this->exigirPagina('r');
        $vigencia = $this->vigencia($vigencia);
        $certificado = $this->repository()->documento((int) $consecutivo, $vigencia);
        if ($certificado === null) {
            $ultimo = $this->repository()->ultimo();
            $this->redirigir($this->base().($ultimo === null ? '/buscar' : "/ver/{$ultimo['consecutivo']}/{$ultimo['vigencia']}"));
        }
        $vigente = $certificado['estado'] === CertificadoProyecto::VIGENTE;
        $this->paginaVer((int) $consecutivo.'/'.$vigencia, $vigente, $vigente, ['consecutivo' => (int) $consecutivo, 'vigencia' => $vigencia, 'vigente' => $vigente, 'solicitaCdp' => $vigente && checkPermiso('w', 'presupuesto/procesos/solicitud-cdp/crear')]);
    }

    public function pdf(string $id = '', string $vigencia = ''): void
    {
        $this->exigirPagina('r');
        $documento = $this->repository()->documento((int) $id, $this->vigencia($vigencia));
        if ($documento === null || $documento['solicitud'] === null) {
            $this->redirigir($this->base().'/buscar');
        }
        $certificado = CertificadoProyecto::fromRow($documento);

        (new CertificadoProyectoPdf(
            $this->entidad(),
            $certificado,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/anulado.png',
            // Si dos firmantes coinciden en la fecha, firma solo el primero, como siempre.
            array_slice($this->firmantes(CertificadoProyecto::FIRMA, $certificado->numero, $certificado->fecha->format('Y-m-d')), 0, 1),
        ))->render()->Output("certificado_proyecto_{$certificado->numero}_{$certificado->vigencia}.pdf", 'I');
        die();
    }

    /** POST consecutivo y vigencia: el certificado con su solicitud, las solicitudes de CDP que salieron de él y los demás de su vigencia. */
    public function getDatos(): void
    {
        $this->exigir('r');
        $vigencia = $this->vigencia($this->texto('vigencia'));
        $certificado = $this->repository()->documento((int) $this->texto('consecutivo'), $vigencia);
        if ($certificado === null) {
            $this->responder(['status' => false, 'msg' => 'El certificado no existe.']);
        }
        unset($certificado['solicitud']['renglones']);
        $certificado['solicitudes_cdp'] = (new CertificadosProyectoQuery(Database::connection()))->solicitudesDe((int) $certificado['codigo']);
        $this->responder(['status' => true, 'data' => $certificado, 'consecutivos' => $this->repository()->consecutivos($vigencia)]);
    }

    /** POST texto y pagina: las solicitudes pendientes y sin vencer, y si a cada una le alcanza el presupuesto. */
    public function getSolicitudes(): void
    {
        $this->exigir('r');
        $this->responderPagina($this->repository()->solicitudesPendientes($this->texto('texto'), max(1, (int) $this->texto('pagina')), SearchInput::PER_PAGE, $this->ahora('Y-m-d')));
    }

    /** POST solicitud: sus recursos, con el cupo de cada uno y la cantidad propuesta de cada meta. */
    public function getSolicitud(): void
    {
        $this->exigir('r');
        $solicitud = $this->repository()->porCertificar((int) $this->texto('solicitud'));
        if ($solicitud === null) {
            $this->responder(['status' => false, 'msg' => 'La solicitud no existe.']);
        }
        unset($solicitud['renglones']);
        $this->responder(['status' => true, 'data' => $solicitud]);
    }

    /** POST data: los campos de NuevoCertificado::fromInput(); con consecutivo y vigencia, solo cambia la fecha y el objeto. */
    public function guardar(): void
    {
        $datos = $this->datos();
        $consecutivo = (int) ($datos['consecutivo'] ?? 0);
        $this->exigir($consecutivo > 0 ? 'u' : 'w');
        $this->escribir(function () use ($datos, $consecutivo): array {
            $auditoria = $this->auditoria($this->opcion());
            if ($consecutivo > 0) {
                $vigencia = $this->vigencia((string) ($datos['vigencia'] ?? ''));
                $this->recorder()->actualizar($consecutivo, $vigencia, trim((string) ($datos['fecha'] ?? '')), trim((string) ($datos['objeto'] ?? '')), $auditoria, $this->funcion());

                return ['msg' => "El certificado {$consecutivo} se actualizó.", 'id' => "{$consecutivo}/{$vigencia}"];
            }
            $certificado = NuevoCertificado::fromInput($datos);
            $nuevo = $this->recorder()->crear($certificado, $auditoria, $this->funcion());

            return ['msg' => "Se expidió el certificado {$nuevo}.", 'id' => "{$nuevo}/{$certificado->vigencia()}"];
        });
    }

    /** POST consecutivo y vigencia. */
    public function anular(): void
    {
        $this->exigir('d');
        $consecutivo = (int) $this->texto('consecutivo');
        $this->escribir(function () use ($consecutivo): array {
            $this->recorder()->anular($consecutivo, $this->vigencia($this->texto('vigencia')), $this->auditoria($this->opcion()), $this->funcion());

            return ['msg' => "El certificado {$consecutivo} se anuló y su solicitud quedó pendiente."];
        });
    }

    /** POST los filtros de CertificadoProyectoSearch: una página. */
    public function getBusqueda(): void
    {
        $this->exigir('r');
        $search = CertificadoProyectoSearch::fromInput($_POST);
        $this->responderPagina($this->repository()->search($search), $search->perPage, ['estados' => $this->repository()->statusTotals($search)]);
    }

    /** POST los filtros de la última búsqueda: todos los encontrados. */
    public function excel(): void
    {
        $this->exigirPagina('r');
        $search = CertificadoProyectoSearch::fromInput(['por_pagina' => ''] + $_POST);
        $this->descargar(
            (new CertificadoProyectoSpreadsheet($this->entidad(), $search, $this->repository()->search($search)['rows'], $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build(),
            CertificadoProyectoSpreadsheet::FILE_NAME,
        );
    }

    /**
     * @return array<string, mixed>  la solicitud que llega elegida desde su pantalla
     */
    protected function paraCrear(): array
    {
        return ['solicitud' => is_scalar($_GET['solicitud'] ?? null) ? (int) $_GET['solicitud'] : 0];
    }

    private function vigencia(string $vigencia): string
    {
        return preg_match('/^\d{4}$/', $vigencia) === 1 ? $vigencia : $this->ahora('Y');
    }

    private function repository(): CertificadoProyectoRepository
    {
        return new CertificadoProyectoRepository(Database::connection());
    }

    private function recorder(): CertificadoProyectoRecorder
    {
        return new CertificadoProyectoRecorder(Database::connection());
    }
}
