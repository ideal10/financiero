<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Solicitudes;

use App\Database;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\NominaController;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\SolicitudCdpNomina\EstadoSolicitud;
use Modules\GestionHumana\SolicitudCdpNomina\PropuestaSolicitud;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudEncontrada;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudesSpreadsheet;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudFinder;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudPdf;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudReader;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudRecorder;
use Modules\GestionHumana\SolicitudCdpNomina\SolicitudSearch;

/** La solicitud de CDP de una liquidación (docs/es/gestion-humana/solicitud-cdp-nomina.md). */
class SolicitudesController extends NominaController
{
    public function buscar(): void
    {
        $this->pagina('r', 'Solicitudes/buscar', 'Buscar solicitud de CDP', $this->barra()
            ->link('new', 'solicitud/crear', checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'menu'), ['estados' => EstadoSolicitud::labels()]);
    }

    public function crear(): void
    {
        $this->pagina('w', 'Solicitudes/crear', 'Crear solicitud de CDP', $this->barra()
            ->action('save')
            ->link('search', 'solicitud/buscar')
            ->windows(self::MODULO)
            ->link('back', 'solicitud/buscar'));
    }

    /** Un número que no existe vuelve a Buscar. */
    public function ver(string $id = ''): void
    {
        if (!(new SolicitudReader(Database::connection()))->existe((int) $id)) {
            header("location: ".URL."/gestion-humana/procesos/nomina/solicitud/buscar");
            die();
        }
        $editable = (bool) checkPermiso("u", self::OPCION);
        $this->pagina('r', 'Solicitudes/ver', ($editable ? 'Editar' : 'Ver').' solicitud de CDP', $this->barra()
            ->link('new', 'solicitud/crear', checkPermiso("w", self::OPCION))
            ->action('save', $editable)
            ->custom('anular', 'Anular', 'power', (bool) checkPermiso("d", self::OPCION))
            ->link('search', 'solicitud/buscar')
            ->action('pdf')
            ->windows(self::MODULO)
            ->link('back', 'solicitud/buscar?documento='.(int) $id), ['id' => (int) $id]);
    }

    /** POST los filtros: la página de las que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new SolicitudFinder(Database::connection()))->buscar(SolicitudSearch::fromInput($_POST));
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (SolicitudEncontrada $una): array => $una->fila(), $busqueda['solicitudes']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
        ]);
    }

    /** POST los filtros: el Excel de todas las que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $search = SolicitudSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $excel = new SolicitudesSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            (new SolicitudFinder(Database::connection()))->buscar($search)['solicitudes'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $this->descargar($excel->build(), SolicitudesSpreadsheet::ARCHIVO);
    }

    /** POST: las liquidaciones sin solicitud y la norma. */
    public function opciones(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(static fn (): array => [
            "liquidaciones" => (new SolicitudReader(Database::connection()))->disponibles(),
            "normas" => (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::AprobacionNomina),
        ]);
    }

    /** POST id: la guardada, con sus vecinas. */
    public function datos(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            $solicitudes = new SolicitudReader(Database::connection());

            return ["solicitud" => $solicitudes->leer($this->entero('id')),"vecinos" => $solicitudes->vecinos($this->entero('id'))];
        });
    }

    /** POST liquidacion: lo que se pediría, por cuenta. */
    public function calcular(): never
    {
        $this->exigirPermiso("w");
        $this->intentar(fn (): array => (new PropuestaSolicitud(Database::connection()))->de($this->entero('liquidacion')));
    }

    /** POST id (0, una nueva), liquidacion, fecha, descripcion y total, el que se vio. En una guardada solo cambian la fecha y el objeto. */
    public function guardar(): never
    {
        $id = $this->entero('id');
        $this->exigirPermiso($id === 0 ? "w" : "u");
        $this->intentar(function () use ($id): array {
            $solicitudes = new SolicitudRecorder(Database::connection());
            if ($id === 0) {
                $id = $solicitudes->crear($this->entero('liquidacion'), $this->texto('fecha'), $this->texto('descripcion'), $this->texto('total'), $this->auditoria());

                return ["msg" => "Se guardó la solicitud de CDP $id.","id" => $id];
            }

            return ["msg" => $solicitudes->editar($id, $this->texto('fecha'), $this->texto('descripcion'), $this->auditoria()) ? 'Se guardaron los cambios.' : 'No hay cambios para guardar.',"id" => $id];
        });
    }

    /** POST id: la anula. */
    public function anular(): never
    {
        $this->exigirPermiso("d");
        $this->intentar(function (): array {
            (new SolicitudRecorder(Database::connection()))->anular($this->entero('id'), $this->auditoria());

            return ["msg" => 'Se anuló.'];
        });
    }

    /** POST id: el PDF de una guardada. */
    public function pdf(): never
    {
        $this->exigirPermiso("r");
        $solicitud = (new SolicitudReader(Database::connection()))->leer($this->entero('id')) ?? $this->responder(["status" => false,"msg" => "La solicitud no existe."]);
        (new SolicitudPdf(
            Issuer::current(Database::mysqli()),
            $solicitud,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            SolicitudPdf::firmantes(Database::connection()),
        ))->render()->Output("solicitud_cdp_nomina_{$solicitud['numero']}.pdf", 'I');
        die();
    }
}
