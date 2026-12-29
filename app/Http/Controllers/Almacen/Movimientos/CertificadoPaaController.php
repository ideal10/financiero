<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Almacen\Adquisiciones\CertificadoPaa;
use Modules\Almacen\Adquisiciones\CertificadoPaaRecorder;
use Modules\Almacen\Adquisiciones\CertificadoPaaRepository;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\SolicitudesCdpCertificado;

/**
 * Almacén > Movimientos > Certificados del PAA: consults and annuls them;
 * the warehouse keeper also prints them. A certificate is issued only by
 * approving its request (AprobarSolicitudPaaController), where its date is changed too; here only
 * the ones issued before the requests existed take another date.
 */
class CertificadoPaaController extends Controller
{
    private const string OPTION = 'almacen/movimientos/certificado-paa/buscar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (empty($_SESSION['cedulausu'])) {
            header("location: " . URL);
            exit;
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function buscar()
    {
        if (checkPermiso("r", self::OPTION)) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/almacen/movimientos/certificado-paa/buscar"],
            ];
            $data['titulo_pagina'] = "Certificados del PAA";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = true;
            $data['js'] = "/Almacen/Movimientos/certificado_paa.js";
            $this->view->getView($this, "Almacen/Movimientos/CertificadoPaa/certificado-paa-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("u", self::OPTION)) {
            $certificate = (new CertificadoPaaRepository(Database::connection()))->certificate((int) $consecutivo);
            $isActive = $certificate !== null && $certificate->status !== CertificadoPaa::VOIDED;
            $data['fecha_editable'] = $isActive && ! $this->recorder()->isRequested((int) $consecutivo);
            $data['botones'] = [
                "guardar" => ["mostrar" => $data['fecha_editable'],"funcion" => "update()"],
                "anular" => ["mostrar" => $isActive,"funcion" => "anularCertificado()"],
                "buscar" => ["mostrar" => true,"url" => URL."/almacen/movimientos/certificado-paa/buscar"],
                "pdf" => ["mostrar" => $this->canPrint(), "funcion" => "exportarPdf()"]
            ];
            $data['titulo_pagina'] = "Certificados del PAA";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['solicitudes_cdp'] = $certificate === null ? [] : (new SolicitudesCdpCertificado(Database::mysqli()))->of((int) $consecutivo);
            $data['solicita_cdp'] = $isActive && checkPermiso('w', 'presupuesto/procesos/solicitud-cdp/crear');
            $data['js'] = "/Almacen/Movimientos/certificado_paa.js";
            $this->view->getView($this, "Almacen/Movimientos/CertificadoPaa/certificado-paa-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf()
    {
        if (checkPermiso("r", self::OPTION) && $this->canPrint()) {
            $data['id'] = (int) ($_POST['id'] ?? 0);
            $this->view->getView($this, "Almacen/Movimientos/CertificadoPaa/certificado-paa-pdf", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getCertificados()
    {
        if (checkPermiso("r", self::OPTION)) {
            $campoBusqueda = [
                "search_certificado" => $_POST['search_certificado'],
                "search_paa" => $_POST['search_paa'],
                "search_estado" => $_POST['search_estado']
            ];

            echo json_encode($this->model->getAllCertificadosPaginacion($campoBusqueda, (int) $_POST['limite_pagina'], (int) $_POST['pagina_actual']), JSON_UNESCAPED_UNICODE);
        }
    }

    public function getDataVisualizar()
    {
        if (checkPermiso("r", self::OPTION)) {
            $id = (int) $_POST['id'];

            $arrResponse = [
                "data_cab" => $this->model->getDataCertificadoById($id),
                "data_det" => $this->model->getDataDetalleCertificadoById($id),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * POST id.
     */
    public function anularCertificado()
    {
        $this->change(function (CertificadoPaaRecorder $certificates, AuditContext $audit): string {
            return "Anulado el certificado {$certificates->annul((int) ($_POST['id'] ?? 0), $audit)}.";
        });
    }

    /**
     * POST id and fecha.
     */
    public function update()
    {
        $this->change(function (CertificadoPaaRecorder $certificates, AuditContext $audit): string {
            $certificates->changeUnrequestedDate((int) ($_POST['id'] ?? 0), (string) ($_POST['fecha'] ?? ''), $audit);

            return 'Se cambió la fecha del certificado.';
        });
    }

    /**
     * @param  Closure(CertificadoPaaRecorder, AuditContext): string  $action  returns what to show
     */
    private function change(Closure $action): void
    {
        if (! checkPermiso("u", self::OPTION)) {
            return;
        }
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        $audit = new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
        try {
            $response = ["status" => true, "msg" => $action($this->recorder(), $audit)];
        } catch (InvalidPaa $e) {
            $response = ["status" => false, "msg" => $e->getMessage()];
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Only the warehouse keeper downloads a certificate. This screen is where
     * they find the ones issued before the requests existed.
     */
    private function canPrint(): bool
    {
        return (bool) checkPermiso('r', AprobarSolicitudPaaController::OPTION);
    }

    private function recorder(): CertificadoPaaRecorder
    {
        return new CertificadoPaaRecorder(Database::mysqli(), new PaaCatalog(Database::mysqli()));
    }
}
