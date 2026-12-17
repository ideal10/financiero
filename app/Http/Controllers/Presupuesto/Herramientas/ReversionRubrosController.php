<?php
namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Http\Controllers\Controller;
use Exception;
use HelperPaginacion;
use HelperVarios;

    class ReversionRubrosController extends Controller{
        public function __construct()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:presupuesto/herramientas/reversion-rubros/buscar');
            if (empty($_SESSION)) {
                header("location: " . URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","presupuesto/herramientas/reversion-rubros/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar" => checkPermiso("w","presupuesto/herramientas/reversion-rubros/buscar"), "funcion" => "guardar()"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/reversion-rubros/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "presupuesto/herramientas/reversion-rubros/crear"],
                ];
                $data['titulo_pagina'] = "Reversion Rubros";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "Presupuesto/Herramientas/reversion_rubros.js";
                $this->view->getView($this, "Presupuesto/Herramientas/ReversionRubros/reversion-rubros-crear", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function ver(string $identificador = ''){
            if(checkPermiso("r","presupuesto/herramientas/reversion-rubros/buscar")){
                $arrParams = explode(",",$identificador);
                $id = intval ($arrParams[0]);
                $data['rubro'] = $this->model->selectDato($id);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w","presupuesto/herramientas/reversion-rubros/buscar"), "url" => URL . "/presupuesto/herramientas/reversion-rubros/crear"],
                    "guardar" => ["mostrar" => checkPermiso("u","presupuesto/herramientas/reversion-rubros/buscar") && $data['rubro']['estado'] == 'S', "funcion" => "updateCabecera()"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/reversion-rubros/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/reversion-rubros/ver/$id/"],
                ];
                $data['titulo_pagina'] = "Reversion Rubros";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $id;
                $data['vue'] = true;
                $data['js'] = "Presupuesto/Herramientas/reversion_rubros.js";
                $this->view->getView($this, "Presupuesto/Herramientas/ReversionRubros/reversion-rubros-ver", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","presupuesto/herramientas/reversion-rubros/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w","presupuesto/herramientas/reversion-rubros/buscar"), "url" => URL . "/presupuesto/herramientas/reversion-rubros/crear"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/reversion-rubros/buscar"],
                ];
                $data['titulo_pagina'] = "Reversion Rubros";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Presupuesto/Herramientas/reversion_rubros.js";
                $this->view->getView($this, "Presupuesto/Herramientas/ReversionRubros/reversion-rubros-buscar", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function getBuscar(){
            if(checkPermiso("r","presupuesto/herramientas/reversion-rubros/buscar")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipo = strClean($_POST['tipo']);
                $strFechaInicial =$_POST['fecha_inicial'];
                $strFechaFinal=$_POST['fecha_final'];
                $filtroRubro=$_POST['No_rubro'];
                $filtroConcepto=$_POST['concepto'];
                $strEstado=$_POST['estado'];

                if($strTipo == "rubro_ingreso"){
                    $strRubro = strClean($_POST['rubro']);

                    $arrBases = getBases();
                    $strSeccion = "01";

                    $base = array_first(is_array($arrBases) ? array_filter($arrBases, fn($e) => $e['codigo'] == $strSeccion) : []);

                    $con = connectBase($base['base'], $base['usuario']);
                    $filtros['con'] = $con;

                        if ($strRubro != "") {
                            $arrRubro = explode("-", $strRubro);
                            $filtros['cuenta'] = $arrRubro[0];
                            $filtros['fuente'] = $arrRubro[1];
                            $filtros['dependencia'] = $arrRubro[2];
                            $filtros['vigencia'] = $arrRubro[3];
                            $filtros['medio_pago'] = $arrRubro[4];
                            $strBuscar = "";
                        }
                        $request = HelperPaginacion::rubrosIngresos($intPaginas,$intPaginaNow,$strBuscar,$filtros);

                }else {
                    $Filtros= [
                        "fecha_inicial" => $strFechaInicial,
                        "fecha_final" => $strFechaFinal,
                        "No_rubro" => $filtroRubro,
                        "concepto" => $filtroConcepto,
                        "estado" => $strEstado
                    ];

                    $request = $this->model->selectDatos($intPaginas, $intPaginaNow, $strBuscar, $Filtros);
                }

                echo json_encode($request, JSON_UNESCAPED_UNICODE);

            }
            
            die();
        }

        public function  guardar(){
            if(checkPermiso("w","presupuesto/herramientas/reversion-rubros/buscar")){
                $fecha=$_POST['fecha'];
                $concepto=$_POST['concepto'];
                $total=$_POST['total'];
                $detalles=json_decode($_POST['detalles'], true);
                $data = [
                    "fecha" => $fecha,
                    "concepto" => $concepto,
                    "total" => $total,
                    "detalles" => $detalles
                ];
                $errores= validator()->validate([
                    "fecha"=>"required;Fecha",
                    "concepto"=>"required;Concepto",
                    "detalles"=>"required;Tabla Detalles",
                ],$data)->getErrors();

                if(!$detalles){
                    $errores['detalles'][] = "Debe agregar al menos un campo";
                }
                
                if(!empty($errores)){
                    $arrResponse = [
                        "status" => false,
                        "msg" => "Por favor, revise los campos",
                        "errores" => $errores
                    ];

                }else if(!checkBlock($_SESSION['cedulausu'], $fecha)){
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No es posible guardar, la fecha está bloqueada."
                    ];  
                    
                }else{
                    try {
                        $this->model->beginTransaction();
                        $datos = [
                            "fecha"=>$fecha,
                            "concepto"=>$concepto,
                            "total"=> $total,
                            "detalles"=>$detalles
                        ];
                        $idrubro=$this->model->insertDatos($datos);
                        $arrResponse = [
                            "status" => true,
                            "msg" => "Datos guardados correctamente",
                            "id" =>$idrubro
                        ];

                        $infoDetalle = [];
                        foreach ($detalles as $det) {
                            $infoDetalle[] =
                                $det["codigo"] . " - " . ($det["rubro"]) .
                                "|" . $det["fuente"] . " - " . ($det["fuentenombre"]) .
                                "|" . $det["dependencia"] . " - " . ($det["dependencianombre"]) .
                                "|" . $det["vigencia_codigo"] . " - " . ($det["vigencianombre"]) .
                                "|" . $det["medio_pago"] .
                                "|" . formatNum($det["valor"], 2);
                        }

                        $info = [
                            "cabecera"=>[
                                "Consecutivo|".$idrubro,
                                "Fecha|".$fecha,
                                "Concepto|".$concepto,
                                "Total|" .$total
                            ],
                            "detalle"=>[
                                "columnas"=>["Codigo","Fuente","Dependencia","Vigencia","Medio de Pago","Valor"],
                                "contenido"=>$infoDetalle,
                            ]
                        ];

                        HelperVarios::auditoria($idrubro, 'crear',"",$info);

                        $this->model->commit();
                    
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = [
                            "status" => false,
                            "msg" => "Ha ocurrido un error, intente de nuevo.",
                            "error" =>$e->getMessage()
                        ];
                    }
  
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                die();
            }
        }

        public function getDatos(){
            if(checkPermiso("r","presupuesto/herramientas/reversion-rubros/buscar")){
                $id= $_POST['id'];
                $request = $this->model->selectDato($id); 

                if(!empty($request)){
                    $arrResponse =  [
                        "status" => true,
                        "data" =>$request,
                        "consecutivos" => $this-> model->selectConsecutivos()
                    ];
                
                }else{
                    $arrResponse =  [
                    "status" => false,
                    "msg"=> "No se encontro la información",
                    ];
                }   

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();

        }

        public function updateCabecera(){
            if(checkPermiso("u","presupuesto/herramientas/reversion-rubros/buscar")){
                $id=$_POST['id_rubro'];
                $fecha=$_POST['fecha'];
                $concepto=$_POST['concepto'];
                $total=$_POST['total'];
                $detalles= json_decode($_POST['detalles'], true);

                $datosrubro = $this->model->selectDato($id);
                if (!$datosrubro || $datosrubro['estado'] != 'S') {
                    $arrResponse = [
                        "status"=>false,
                        "msg"=>"No es posible actualizar, la reversión esta anulada."
                    ];

                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                    die();
                }


                if(!checkBlock($_SESSION['cedulausu'], $fecha )){
                    $arrResponse = [
                        "status"=>false,
                        "msg"=>"No es posible actualizar, la fecha está bloqueada."];
   
                }else{

                    try {
                        $this->model->beginTransaction();
    
                        $arrData=[
                            "id" =>$id,
                            "fecha"=>$fecha,
                            "concepto"=>$concepto,
                            "total" => $total,
                            "detalles"=>$detalles,
                        ];
                        
                       
                        $this->model->updateCabecera($arrData);

  
                        $datos = $this->model->selectDato($id);
                        $total = $datos['total'];

                        $infoDetalle = [];

                        foreach ($datos['detalle'] as $det) {
                            $infoDetalle[] =
                                $det["codigo"] . " - " . ($det["nombre"]) .
                                "|" . $det["fuente"] . " - " . ($det["nombre_fuente"]) .
                                "|" . $det["dependencia"] . " - " . ($det["nombre_dependencia"]) .
                                "|" . $det["vigencia_codigo"] . " - " . ($det["nombre_vigencia"]) .
                                "|" . $det["medio_pago"] .
                                "|" . formatNum($det["valor"], 2);
                        }


                        $info = [
                            "cabecera" => [
                                "Consecutivo|" . $id,
                                "Fecha|" . $fecha,
                                "Concepto|" . $concepto,
                                "Total|" .$total
                            ],
                            "detalle" => [
                                "columnas" => ["Codigo", "Fuente", "Dependencia", "Vigencia", "Medio de Pago", "Valor"],
                                "contenido" => $infoDetalle
                            ]
                        ];

                        HelperVarios::auditoria($id, 'editar', "", $info);

                        $arrResponse = [
                            "status" => true,
                            "msg" => "Datos actualizados."
                        ];

                        $this->model->commit();

    
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse =  [
                            "status" => false,
                            "msg"=> "Ha ocurrido un error, intente de nuevo.",
                            "error"=>$e->getMessage()
                        ];
                    }      
                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function anular(){
            if(checkPermiso("d","presupuesto/herramientas/reversion-rubros/buscar")){
                $id=$_POST['id_rubro'];

                $request = $this->model->selectDato($id);  
                
                if(!empty($request)){
                    if(!checkBlock($_SESSION['cedulausu'], $request['fecha'] )){
                        $arrResponse = [
                            "status"=>false,
                            "msg"=>"No es posible anular, la fecha está bloqueada."]; 
                    } else{
                        try {

                            $this->model->beginTransaction();

                            $response = $this->model->deleteDatos($id);

                            $infoDetalle = [];

                            foreach ($request['detalle'] as $det) {
                                $infoDetalle[] =
                                    $det["codigo"] . " - " . ($det["nombre"]) .
                                    "|" . $det["fuente"] . " - " . ($det["nombre_fuente"]) .
                                    "|" . $det["dependencia"] . " - " . ($det["nombre_dependencia"]) .
                                    "|" . $det["vigencia_codigo"] . " - " . ($det["nombre_vigencia"]) .
                                    "|" . $det["medio_pago"] .
                                    "|" . formatNum($det["valor"], 2);
                            }


                            $info = [
                                "cabecera" => [
                                    "Consecutivo|" . $id,
                                    "Fecha|" . $request["fecha"],
                                    "Concepto|" . $request["concepto"],
                                    "Total|" .$request["total"],
                                    "Acción|Anulación"
                                ],
                                "detalle" => [
                                    "columnas" => ["Codigo", "Fuente", "Dependencia", "Vigencia", "Medio de Pago", "Valor"],
                                    "contenido" => $infoDetalle
                                ]
                            ];

                            HelperVarios::auditoria($id, 'anular', "", $info);

                            $arrResponse = [
                                "status" => true,
                                "msg" => "El rubro se anuló correctamente."
                            ];

                            $this->model->commit();


                        } catch (Exception $e) {
                            $this->model->rollback();
                            $arrResponse =  [
                                "status" => false,
                                "msg"=> "Ha ocurrido un error, intente de nuevo.",
                                "error"=>$e->getMessage()
                            ];
                        }
                    }

                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

    }
?>