<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Aprobar;

use App\Audit\AuditDetail;
use App\Database;
use App\Http\Controllers\Controller;
use Exception;
use HelperPaginacion;
use Modules\GestionHumana\Aprobacion\AprobacionRepository;
use Modules\GestionHumana\Aprobacion\LiquidacionPorAprobar;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;

class AprobarController extends Controller
{
    /** La opción del menú que da permiso para aprobar; la de liquidar es otra (MENU). */
    private const string OPCION = 'gestion-humana/procesos/nomina/aprobar/buscar';

    private const string MENU = 'gestion-humana/procesos/nomina/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPCION);
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", self::OPCION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/aprobar/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                "atras" => ["mostrar" => !empty($_SESSION['opciones_permisos'][self::MENU]['r']),"url" => URL."/".self::MENU],
            ];
            $data['titulo_pagina'] = "Aprobar liquidación";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "hum";
            $data['vue'] = true;
            $data['js'] = "/GestionHumana/Procesos/Nomina/aprobar.js";
            $this->view->getView($this, "aprobar-buscar", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", self::OPCION)) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/aprobar/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
            ];
            $data['titulo_pagina'] = "Aprobar liquidación";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['normas'] = $this->normas();
            $data['modulo'] = "hum";
            $data['vue'] = true;
            $data['js'] = "/GestionHumana/Procesos/Nomina/aprobar.js";
            $this->view->getView($this, "aprobar-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", self::OPCION)) {
            $intId = $id;
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/aprobar/crear"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/aprobar/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/aprobar/buscar"],
                "pdf" => ["mostrar" => true,"funcion" => "pdf()"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Aprobar liquidación";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "hum";
            $data['vue'] = true;
            $data['js'] = "/GestionHumana/Procesos/Nomina/aprobar.js";
            $this->view->getView($this, "aprobar-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdf(string $id = '')
    {
        if (checkPermiso("r", self::OPCION)) {
            $intId = intval($id);
            $request = $this->model->selectEdit($intId);
            if (!empty($request)) {
                $data['titulo_pagina'] = "OBLIGACIÓN DE NÓMINA No.$intId";
                $data['modulo'] = "GESTIÓN HUMANA";
                $data['nombre_archivo'] = "obligacion_nomina_$intId";
                $data['data'] = $request;
                $this->view->getView($this, "aprobar-pdf", $data);
            } else {
                echo "Error de datos";
            }

        } else {
            header("location: ".URL);
            die();
        }
    }

    public function save()
    {
        if (checkPermiso("w", self::OPCION)) {
            $data = json_decode(file_get_contents("php://input"), true);
            $arrResponse = is_array($data) ? $this->aprobar($data) : ["status" => false,"msg" => "Error de datos"];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    /**
     * La pantalla solo dice la liquidación, la fecha y el tercero de la planilla: los
     * totales, el CDP y los RP se leen de la base.
     */
    private function aprobar(array $data): array
    {
        $strFecha = strClean((string) ($data['fecha'] ?? ''));
        $strTercero = strClean((string) ($data['tercero'] ?? ''));
        $arrErrores = validator()->validate(
            ["liquidacion" => "required","fecha" => "required"],
            ["liquidacion" => $data['liquidacion'] ?? '',"fecha" => $strFecha]
        )->getErrors();
        if (!empty($arrErrores)) {
            return ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $arrErrores];
        }

        $liquidacion = (new AprobacionRepository(Database::connection()))->porAprobar(intval($data['liquidacion']));
        if ($liquidacion === null) {
            return ["status" => false,"msg" => "Esta liquidación ya fue aprobada, está anulada o no tiene solicitud y CDP."];
        }
        $strImpedimento = $liquidacion->impedimento($strFecha);
        if ($strImpedimento !== null) {
            return ["status" => false,"msg" => $strImpedimento];
        }
        $blnPlanilla = $liquidacion->tipo === LiquidacionPorAprobar::PLANILLA;
        if ($blnPlanilla && $strTercero === '') {
            return ["status" => false,"msg" => "Por favor, revise los campos.","errores" => ["tercero" => ["Escoja el tercero."]]];
        }
        if (!checkBlock($_SESSION['cedulausu'], $strFecha)) {
            return ["status" => false,"msg" => "No es posible guardar, la fecha está bloqueada."];
        }

        $request = $this->model->insertData([
            "fecha" => $strFecha,
            "tercero" => ["codigo" => $strTercero],
            "liquidacion" => $liquidacion->toLegacyRow(),
            "movimiento" => "201",
            "modo" => $liquidacion->tipo,
        ], (string) $_SESSION['cedulausu']);
        if (!is_numeric($request) || $request <= 0) {
            return ["status" => false,"msg" => "No se ha podido guardar: ".$request,"error" => $request];
        }

        $detalle = new AuditDetail([
            'Liquidación' => $liquidacion->nomina.' - '.$liquidacion->descripcion,
            'Fecha' => $strFecha,
            'Se aprobó por' => $blnPlanilla ? 'Planilla, tercero '.$strTercero : 'Empleados',
            'Solicitud' => (string) $liquidacion->solicitud,
            'CDP' => (string) $liquidacion->cdp,
            'RP' => implode(', ', array_column($liquidacion->rps, 'rp')),
            'Valor' => number_format($liquidacion->totalRp, 2, ',', '.'),
        ]);
        insertAuditoria("hum_auditoria", "hum_funciones_id", 9, "Crear", (string) $request, "Aprobar nomina", "hum_funciones", json_decode($detalle->toJson(), true));

        return ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
    }

    public function update()
    {
        if (checkPermiso("u", self::OPCION)) {
            try {
                $request = $this->model->updateRps();
                if (!($request > 0)) {
                    $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, intente de nuevo"];
                } else {
                    $arrResponse = ["status" => true,"msg" => "Datos actualizados"];
                }
            } catch (Exception $e) {
                $arrResponse = ["status" => false,"msg" => "Ha ocurrido un error, intente de nuevo","error" => $e->getMessage()];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getEdit()
    {
        if (checkPermiso("r", self::OPCION)) {
            $intId = intval($_POST['codigo']);
            $request = $this->model->selectEdit($intId);
            if (empty($request)) {
                $arrResponse = ["status" => false,"consecutivo" => searchConsec("humnomina_aprobado ", "id_aprob") - 1];
            } else {
                $arrResponse = ["status" => true,"data" => $request,"normas" => $this->normas(),"consecutivos" => getConsecutivos("humnomina_aprobado", "id_aprob", "tipo_mov", 201)];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getBuscar()
    {
        if (checkPermiso("r", self::OPCION)) {
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strCodigo = strClean($_POST['codigo']);
            $strLiquidacion = strClean($_POST['liquidacion']);
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $strBuscar = replaceChar(strClean($_POST['buscar']));
            $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));

            if ($strTipo == "terceros") {
                $request = HelperPaginacion::terceros($intPaginas, $intPaginaNow, $strBuscar);
            } elseif ($strTipo == "aprobar_liquidaciones") {
                $request = HelperPaginacion::aprobarLiquidaciones($intPaginas, $intPaginaNow, $strBuscar);
            } else {
                $request = $this->model->selectSearch($intPaginas, $intPaginaNow, $strFechaInicial, $strFechaFinal, $strCodigo, $strLiquidacion);
            }

            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function changeData()
    {
        if (checkPermiso("d", self::OPCION)) {
            echo json_encode($this->anular(intval($_POST['id'] ?? 0)), JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    /** La liquidación y la fecha que se revisa son las de la aprobación guardada. */
    private function anular(int $id): array
    {
        $arrAprobacion = (new AprobacionRepository(Database::connection()))->activa($id);
        if ($arrAprobacion === null) {
            return ["status" => false,"msg" => "Esta aprobación ya está anulada."];
        }
        if (!checkBlock($_SESSION['cedulausu'], $arrAprobacion['fecha'])) {
            return ["status" => false,"msg" => "No es posible anular, la fecha está bloqueada."];
        }
        $intNomina = $arrAprobacion['nomina'];
        $request = $this->model->updateStatus($id, $intNomina, (string) $_SESSION['cedulausu']);
        if ($request === "existe") {
            return ["status" => false,"msg" => "La liquidación ".$intNomina." ya tiene egreso, no puede anular."];
        }
        if ($request != 1) {
            return ["status" => false,"msg" => is_string($request) && $request !== "" ? $request : "Error"];
        }

        $detalle = AuditDetail::changes(
            ['Liquidación' => (string) $intNomina, 'Tercero' => $arrAprobacion['tercero']],
            ['Estado' => 'Activa'],
            ['Estado' => 'Anulada']
        );
        insertAuditoria("hum_auditoria", "hum_funciones_id", 9, "Anular", (string) $id, "Aprobar nomina", "hum_funciones", json_decode($detalle->toJson(), true));

        return ["status" => true];
    }

    private function normas(): array
    {
        return (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::AprobacionNomina);
    }
}
