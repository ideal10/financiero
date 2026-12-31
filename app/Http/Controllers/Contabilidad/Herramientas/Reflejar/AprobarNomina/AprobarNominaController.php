<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar\AprobarNomina;

use App\Http\LoginRequired;
use App\Http\Controllers\Controller;
use App\Audit\AuditContext;
use App\Database;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\GestionHumana\Aprobacion\AprobacionReader;
use Modules\GestionHumana\Aprobacion\AprobacionRecorder;
use Modules\GestionHumana\Aprobacion\EstadoAprobacion;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;

class AprobarNominaController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        LoginRequired::check();
        $this->con = new AprobarModel();
    }

    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "reflejar" => ["mostrar" => true,"funcion" => "reflejar()","nombre" => "Reflejar masivo"],
                "ventana" => ["mostrar" => true,"url" => URL."/cont-principal.php"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/aprobar-nomina/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/cont-reflejardocsccpet.php"],
            ];
            $data['titulo_pagina'] = "Reflejar nóminas aprobadas";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "cont";
            $data['js'] = "/Contabilidad/Herramientas/Reflejar/aprobar_nomina.js";
            $this->view->getView($this, "aprobar-nomina-buscar", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (!empty($_SESSION)) {
            $intId = intval($id);
            $data['botones'] = [
                "reflejar" => ["mostrar" => true,"funcion" => "reflejar($intId)"],
                "buscar" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/aprobar-nomina/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/cont-principal.php"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/aprobar-nomina/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/aprobar-nomina/buscar"],
            ];
            $data['titulo_pagina'] = "Reflejar nómina aprobada";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "cont";
            $data['consecutivo'] = $intId;
            $data['js'] = "/Contabilidad/Herramientas/Reflejar/aprobar_nomina.js";
            $this->view->getView($this, "aprobar-nomina-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function reflejar()
    {
        if (!empty($_SESSION)) {
            if ($_POST) {
                $intId = intval($_POST['id']);
                $intModo = intval($_POST['masivo']);
                $arrResponse = $this->setReflejar($intId, $intModo);
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    /** Una aprobación, o todas: se detiene en la primera que no se pueda reflejar. */
    private function setReflejar(int $intId, int $intModo): array
    {
        $aprobaciones = $intModo ? array_map(intval(...), array_column($this->model->selectDatos(), 'id')) : [$intId];
        if (empty($aprobaciones)) {
            return ["status" => false,"msg" => "La nómina no existe."];
        }
        $con = Database::mysqli();
        $guard = WriteGuard::forUser(new PeriodoCerrado($con), (string) ($_SESSION['cedulausu'] ?? ''));
        $opcion = $_SESSION['opciones_permisos']['contabilidad/herramientas/reflejar/menu'] ?? [];
        $auditoria = new AuditContext((int) ($opcion['modulo'] ?? 0), (int) ($opcion['id_opcion'] ?? 0), (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), date('Y-m-d H:i:s'));
        foreach ($aprobaciones as $id) {
            try {
                (new AprobacionRecorder($con))->reflejar($id, $guard, $auditoria);
            } catch (InvalidLiquidacion | InvalidComprobanteWrite | InvalidRetencionPago $e) {
                return ["status" => false,"msg" => "No se reflejó la nómina $id: ".$e->getMessage()];
            }
        }

        return ["status" => true,"msg" => "Se ha reflejado correctamente."];
    }

    public function getBuscar()
    {
        if (!empty($_SESSION)) {
            if ($_POST) {
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strCodigo = strClean($_POST['codigo']);
                $strLiquidacion = strtoupper(strClean($_POST['liquidacion']));
                $request = $this->model->selectBuscar($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $strCodigo, $strLiquidacion);
                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getDatos()
    {
        if (!empty($_SESSION)) {
            if ($_POST) {
                $intId = intval($_POST['codigo']);
                $aprobacion = (new AprobacionReader(Database::connection()))->leer($intId);
                if ($aprobacion === null) {
                    $arrResponse = ["status" => false,"consecutivo" => searchConsec("humnomina_aprobado ", "id_aprob") - 1];
                } else {
                    $data = [
                        "id" => $aprobacion['numero'],
                        "nomina" => $aprobacion['liquidacion'],
                        "descripcion" => $aprobacion['liquidacion_descripcion'],
                        "codigo" => $aprobacion['tercero'],
                        "comprobante" => $aprobacion['egreso'] === null ? 0 : 1,
                        "estado" => $aprobacion['estado'] === EstadoAprobacion::Anulada->value ? "N" : "S",
                    ] + $aprobacion;
                    $arrResponse = ["status" => true,"data" => $data,"consecutivos" => $this->model->selectConsecutivos()];
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
}
