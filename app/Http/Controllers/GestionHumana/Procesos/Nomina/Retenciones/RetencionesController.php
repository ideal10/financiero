<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Retenciones;

use App\Http\Controllers\Controller;
use CalculosNovedadModel;
use HelperNomina;
use HelperVarios;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use NovedadModel;

HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/NovedadModel");
HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/CalculosNovedadModel");
class RetencionesController extends Controller
{
    private $novedad;
    private $calculo;
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:gestion-humana/procesos/nomina/menu');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }

        $this->novedad = new NovedadModel();
        $this->calculo = new CalculosNovedadModel();
    }

    public function buscar()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/retenciones/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['titulo_pagina'] = "Retenciones";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/retenciones.js";
            $this->view->getView($this, "retenciones-buscar", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/crear"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
            ];
            $data['titulo_pagina'] = "Retenciones";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/retenciones.js";
            $this->view->getView($this, "retenciones-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $id = '')
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = $id;
            $request = $this->model->selectRetencionEdit($intId);
            $btnGuardar = false;
            if ($request['estado'] == "S" && $request['id_nom'] == 0 && checkPermiso("u")) {
                $btnGuardar = true;
            } elseif ($request['estado'] == "P" || $request['id_nom'] > 0 && $request['estado'] == "S") {
                $btnGuardar = false;
            }
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso("w"),"url" => URL."/gestion-humana/procesos/nomina/retenciones/crear"],
                "guardar" => ["mostrar" => $btnGuardar,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/ver/$intId"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retenciones/buscar"],
            ];
            $data['consecutivo'] = $intId;
            $data['titulo_pagina'] = "Retenciones";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/retenciones.js";
            $this->view->getView($this, "retenciones-ver", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getData()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $request = $this->novedad->selectNovedades();
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
    }

    public function save()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $arrData = json_decode($_POST['data'], true);
            if (empty($arrData) || empty($_POST['fecha']) || empty($_POST['novedad'])) {
                $arrResponse = ["status" => false,"msg" => "Error de datos"];
            } elseif ($this->model->selectCodigoRetencion() == "") {
                $arrResponse = ["status" => false,"msg" => "No existe ninguna retención para nómina, por favor crearla."];
            } else {
                $strFecha = strClean($_POST['fecha']);
                $arrNovedad = json_decode($_POST['novedad'], true);
                $intConsecutivo = intval($_POST['consecutivo']);
                $intTotal = intval($_POST['total']);
                $opcion = "";
                if ($intConsecutivo == 0) {
                    if (checkPermiso("w")) {
                        $opcion = 1;
                        $request = $this->model->insertRetencion($strFecha, $arrNovedad, $intTotal);
                        $id = $request;
                    }
                } else {
                    if (checkPermiso("u")) {
                        $opcion = 2;
                        $id = $intConsecutivo;
                        $request = $this->model->updateRetencion($intConsecutivo, $strFecha, $intTotal);
                    }
                }
                if (!($request > 0)) {
                    $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, inténte de nuevo."];
                } else {
                    $this->model->insertRetencionDet($id, $arrData, $strFecha);
                    if ($opcion == 1) {
                        insertAuditoria("hum_auditoria", "hum_funciones_id", 3, "Crear", $request, "Retenciones de nomina", "hum_funciones");
                        $arrResponse = ["status" => true,"msg" => "Datos guardados correctamente.","id" => $request];
                    } else {
                        insertAuditoria("hum_auditoria", "hum_funciones_id", 3, "Editar", $intConsecutivo, "Retenciones de nomina", "hum_funciones");
                        $arrResponse = ["status" => true,"msg" => "Datos actualizados correctamente."];
                    }
                }
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getEdit()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $intId = intval($_POST['codigo']);
            $request = $this->model->selectRetencionEdit($intId);
            if (empty($request)) {
                $arrResponse = ["status" => false,"consecutivo" => searchConsec("hum_retencionesfun_cab ", "id") - 1];
            } else {
                try {
                    $arrData = $this->getSelectNov($request['novedad_id'], $request['detalle']);
                } catch (SinVariablesGenerales $error) {
                    echo json_encode(["status" => false,"msg" => $error->getMessage()], JSON_UNESCAPED_UNICODE);
                    die();
                }
                $dataNovedad = $arrData;
                $total = count(is_countable($dataNovedad) ? $dataNovedad : (array) $dataNovedad);
                for ($i = 0; $i < $total ; $i++) {
                    $e = $dataNovedad[$i];
                    $arrRet = array_values(is_array($request['detalle']) ? array_filter($request['detalle'], fn ($r) => $r['cod_funcionario'] == $e['id']) : []);
                    $e['retencion'] = $arrRet[0]['retencion'];
                    $e['tipo_pago'] = $arrRet[0]['tipo_pago'];
                    $dataNovedad[$i] = $e;
                }
                $arrResponse = [
                    "status" => true,
                    "data" => [
                        "id" => $request['id'],
                        "novedad_id" => $request['novedad_id'],
                        "fecha" => $request['fecha'],
                        "detalle" => $dataNovedad,
                        "estado" => $request['estado'],
                        "id_nom" => $request['id_nom']
                    ],
                    "novedades" => $this->novedad->selectNovedades(),
                    "consecutivos" => getConsecutivos("hum_retencionesfun_cab", "id")
                ];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSearch()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strCodigo = strClean($_POST['codigo']);
            $request = $this->model->selectRetencionesSearch($strFechaInicial, $strFechaFinal, $strCodigo);
            echo json_encode($request, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function changeData()
    {
        if (checkPermiso("u", "gestion-humana/procesos/nomina/menu")) {
            $id = intval($_POST['id']);
            $estado = $_POST['estado'];
            $request = $this->model->updateRetencionesStatus($id, $estado);
            if ($request != 1) {
                $arrResponse = ["status" => false,"msg" => "Error"];
            } else {
                insertAuditoria("hum_auditoria", "hum_funciones_id", 3, "Editar estado", $id, "Retenciones de nomina", "hum_funciones");
                $arrResponse = ["status" => true];
            }
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getSelectNov($intCodigo = "", $arrRetenciones = [])
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $codigo = $intCodigo != "" ? $intCodigo : intval($_POST['codigo']);
            $arrRetenciones = isset($_POST['retenciones']) ? json_decode($_POST['retenciones'], true) : $arrRetenciones;
            try {
                $arrData = $this->calcularRetenciones($codigo, $arrRetenciones);
            } catch (SinVariablesGenerales $error) {
                if ($intCodigo != "") {
                    throw $error;
                }
                $arrData = ["status" => false,"msg" => $error->getMessage()];
            }

            if ($intCodigo == "") {
                echo json_encode($arrData, JSON_UNESCAPED_UNICODE);
            } else {
                return $arrData;
            }
        }
        die();
    }

    /**
     * Con la UVT de la vigencia de la preliquidación.
     *
     * @throws SinVariablesGenerales
     */
    private function calcularRetenciones($codigo, $arrRetenciones): array
    {
        $arrNovedades = $this->novedad->selectNovedad($codigo);
        if (empty($arrNovedades)) {
            return [];
        }
        $intUvt = HelperNomina::getVariablesGenerales((int) $arrNovedades[0]['vigencia'])['uvt'];
        $arrPorcentajes = $this->getPorcentajesFijos($arrNovedades[0]['fecha'], $arrNovedades, $arrRetenciones, $intUvt);
        $arrNovedades = $this->calculo->getNovedadesCalculadas($arrNovedades);

        return $this->calculo->getCalcRetencionesT($arrNovedades, $arrPorcentajes, $arrRetenciones, $intUvt);
    }

    private function getPorcentajesFijos($strFecha, $arrNovedades, $arrRetenciones, $intUvt)
    {
        $arrData = [];
        $arrTerceros = array_unique(array_column($arrNovedades, "documento"));
        foreach ($arrTerceros as $tercero) {
            $data = array_first(is_array($arrNovedades) ? array_filter($arrNovedades, fn ($e) => $e['documento'] == $tercero) : []);
            if (!empty($data)) {
                array_push($arrData, ["documento" => $data['documento'],"fecha_ingreso" => $data['fecha_ingreso']]);
            }
        }
        $arrData = $this->model->selectHistorico($strFecha, $arrData);
        foreach ($arrData as &$data) {
            $dependiente = array_first(is_array($arrRetenciones) ? array_filter($arrRetenciones, fn ($e) => $e['documento'] == $data['documento']) : [])['dependiente'];
            $constitutivos = $data['total'];
            $noConstitutivos = $data['valor_salud_empleado'] + $data['valor_pension_empleado'] + $data['valor_fondo'];
            $deducciones = $data['valor_descuento'];
            $subtotal = $constitutivos - $noConstitutivos;
            $total = $constitutivos - ($noConstitutivos + $deducciones);
            $rentaExenta = 0;
            $meses = $data['meses'];
            if (($total * 0.25) > ($intUvt * 790)) {
                $rentaExenta = $intUvt * 790;
            } else {
                $rentaExenta = $total * 0.25;
            }
            if ($dependiente == "S") {
                $valorDependientesPorcentaje = 0.1 * $constitutivos;
                $valorDependientesUvt = $intUvt * 32 * $meses;
                $deducciones += min($valorDependientesPorcentaje, $valorDependientesUvt);
            }
            $limite = $subtotal * 0.4;
            $minimo = min($limite, ($rentaExenta + $deducciones));
            $baseGravable = $subtotal - $minimo;

            $basePromedio = 0;
            if ($meses == 12) {
                $basePromedio = $baseGravable / 13;
            } else {
                $basePromedio = $baseGravable / $meses;
            }
            $basePromedio = $basePromedio;
            $ingresoUvt = $basePromedio / $intUvt;
            $retencionUvt = $this->calculo->calcPorcentajeRet($ingresoUvt);
            $resultado = (($retencionUvt * $intUvt) / $basePromedio);
            $data['porcentaje_fijo'] = $resultado;
        }
        return $arrData;
    }
}
