<?php
namespace App\Http\Controllers\Tesoreria\Traslados;

use App\Http\Controllers\Controller;
use Exception;
use HelperVarios;

    class ConsignacionesController extends Controller{
        public function __construct()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:tesoreria/traslados/consignaciones/buscar');
            if (empty($_SESSION)) {
                header("location: " . URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","tesoreria/traslados/consignaciones/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar" => checkPermiso("w","tesoreria/traslados/consignaciones/buscar"), "funcion" => "guardar()"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/tesoreria/traslados/consignaciones/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/tesoreria/traslados/consignaciones/crear"],
                ];
                $data['titulo_pagina'] = "Consignaciones";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Traslados/consignaciones.js";
                $this->view->getView($this, "Tesoreria/Traslados/consignaciones-crear", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w","tesoreria/traslados/consignaciones/buscar"),"url"=>URL."/tesoreria/traslados/consignaciones/crear"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/tesoreria/traslados/consignaciones/buscar"],
                ];
                $data['titulo_pagina'] = "Consignaciones";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Traslados/consignaciones.js";
                $this->view->getView($this, "Tesoreria/Traslados/consignaciones-buscar", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function ver(string $identificador = ''){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
                $arrParams = explode(",",$identificador);
                $id = intval ($arrParams[0]);
                $data['consignacion'] = $this->model->selectDato($id);
                $estado = !empty($data['consignacion']) && $data['consignacion']['estado'] == 'S';
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w","tesoreria/traslados/consignaciones/buscar"),"url"=>URL."/tesoreria/traslados/consignaciones/crear"],
                    "guardar" => ["mostrar" => checkPermiso("u","tesoreria/traslados/consignaciones/buscar"), "funcion" => "updateCabecera()"],
                    "anular" => ["mostrar" => $estado && checkPermiso("d","tesoreria/traslados/consignaciones/buscar"), "funcion" => "anular($id)"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/tesoreria/traslados/consignaciones/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/tesoreria/traslados/consignaciones/ver/$id/"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"pdf()"],
                ];
                $data['titulo_pagina'] = "Consignaciones";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $id;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Traslados/consignaciones.js";
                $this->view->getView($this, "Tesoreria/Traslados/consignaciones-ver", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }
        
        public function pdf(string $id = ''){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
                $intId = intval($id);
                $request = $this->model->selectDato($intId);
                if(!empty($request)){
                    $data['titulo_pagina'] = "Comprobante de consignación No.$intId";
                    $data['modulo'] = "TESORERÍA";
                    $data['nombre_archivo'] ="comprobante_consignacion_$intId";
                    $data['data'] = $request;
                    $this->view->getView($this,"consignaciones-pdf",$data);
                }else{
                    echo "Error de datos";
                }

            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
                $request = getAllCentroCostos();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }

        public function  guardar(){
            if(checkPermiso("w","tesoreria/traslados/consignaciones/buscar")){
                $fecha=$_POST['fecha'];
                $conceptoconsignacion=$_POST['concepto_consignacion'];
                $detalles=json_decode($_POST['detalles'], true);
                $errores= validator()->validate([
                    "fecha"=>"required;Fecha",
                    "concepto_consignacion"=>"required;Concepto Consignación",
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
                    
                }else{
                    try {
                        $this->model->beginTransaction();
                        $datos = [
                            "fecha"=>$fecha,
                            "concepto"=>$conceptoconsignacion,
                            "detalles"=>$detalles
                        ];
                        
                        $idconsignacion =$this->model->insertDatos($datos, (string) $_SESSION['cedulausu']);
                        HelperVarios::auditoria($idconsignacion, 'crear');
    
                        $arrResponse = [
                            "status" => true,
                            "msg" => "Datos guardados correctamente",
                            "id" =>$idconsignacion
                        ];
                        $this->model->commit();
                    } catch (\App\Accounting\Voucher\InvalidVoucherWrite $e) {
                        $this->model->rollback();
                        $arrResponse = [
                            "status" => false,
                            "msg" => "No se guardó la consignación: ".$e->getMessage()
                        ];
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


        public function getBuscar(){

            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
                $intPaginas=$_POST['paginas'];
                $intPaginaNow=$_POST['pagina'];
                $strBuscar=$_POST['buscar'];
                $strTipo=$_POST['tipo'];
                $strFechaInicial =$_POST['fecha_inicial'];
                $strFechaFinal=$_POST['fecha_final'];
                $filtroConsignacion=$_POST['No_consignacion'];
                $filtroConcepto=$_POST['concepto_consignacion'];
                $strEstado=$_POST['estado'];
                $Filtros= [
                    "fecha_inicial" => $strFechaInicial,
                    "fecha_final" => $strFechaFinal,
                    "No_consignacion" => $filtroConsignacion,
                    "concepto_consignacion" => $filtroConcepto,
                    "estado" => $strEstado
                ];
                    
                

                if($strTipo == "bancos"){
                    $request = getPaginacionCuentasBancarias($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo == "buscar"){
                    $request = $this->model->selectDatos($intPaginas,$intPaginaNow,$strBuscar, $Filtros);
                }
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
            
        }

        
        public function anular(){
            if(checkPermiso("d","tesoreria/traslados/consignaciones/buscar")){
                $id=$_POST['id_consignacion'];

                $request = $this->model->selectDato($id);  
                
                if(!empty($request)){
                    if(!checkBlock($_SESSION['cedulausu'], $request['fecha'] )){
                        $arrResponse = [
                            "status"=>false,
                            "msg"=>"No es posible anular, la fecha está bloqueada."]; 
                    } else{
                        try {

                            $this->model->beginTransaction();

                            $response = $this->model->deleteDatos($id, (string) $_SESSION['cedulausu']);
                            HelperVarios::auditoria($id, 'anular');

                            $arrResponse =  [
                                "status" => true,
                                "msg" =>"La consignacion se anuló correctamente."
                            ];

                            $this->model->commit();

                        } catch (\App\Accounting\Voucher\InvalidVoucherWrite $e) {
                            $this->model->rollback();
                            $arrResponse =  [
                                "status" => false,
                                "msg"=> "No se anuló la consignación: ".$e->getMessage()
                            ];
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

        public function getDatos(){
            if(checkPermiso("r","tesoreria/traslados/consignaciones/buscar")){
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
            if(checkPermiso("u","tesoreria/traslados/consignaciones/buscar")){
                $id=$_POST['id_consignacion'];
                $fecha=$_POST['fecha'];
                $concepto=$_POST['concepto'];
                $id_comp=$_POST['id_comp'];
                $id_consignacioncab=$_POST['id_consignacioncab'];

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
                            "id_comp"=>$id_comp,
                            "id_consignacioncab"=>$id_consignacioncab
                        ];
                        
                        $request = $this->model->updateCabecera($arrData, (string) $_SESSION['cedulausu']); 
                        HelperVarios::auditoria($id, 'editar');
                        $arrResponse =  [
                            "status" => true,
                            "msg" =>"Datos actualizados."
                        ];
    
                        $this->model->commit();
    
                    } catch (\App\Accounting\Voucher\InvalidVoucherWrite $e) {
                        $this->model->rollback();
                        $arrResponse =  [
                            "status" => false,
                            "msg"=> "No se actualizó la consignación: ".$e->getMessage()
                        ];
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

    }
