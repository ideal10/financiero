<?php
namespace App\Http\Controllers\Parametrizacion\Presupuesto;

use App\Http\Controllers\Controller;
use Exception;
use HelperPaginacion;

    class FormatosFutCrudController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if($_POST){
                $strCodigo = strtoupper(strClean($_POST['codigo']));
                $strNombre = strtoupper(strClean($_POST['nombre']));
                $isFuente = intval($_POST['is_fuente']);
                $strCrud = strClean($_POST['crud']);
                $arrDetalle = json_decode($_POST['detalle'],true);
                $arrFuentes = json_decode($_POST['fuentes_seleccionadas'],true);
                $intConsecutivo = intval($_POST['consecutivo']);

                $arrValidar = [
                    "codigo"=>"required",
                    "nombre"=>"required",
                ];

                $arrCampos = [
                    "codigo"=>$strCodigo,
                    "nombre"=>$strNombre,
                ];

                if($strCrud == "fuentes"){
                    $arrValidar["detalle"]="array|min:1;fuentes relacionadas"; 
                    $arrCampos['detalle'] = $arrDetalle;
                }

                if($strCrud == "formatos"){
                    $arrValidar["fuentes"]="required"; 
                    $arrValidar["detalle"]="array|min:1;Cuentas presupuestales relacionadas"; 
                    $arrCampos['fuentes'] = $arrFuentes;
                    $arrCampos['detalle'] = $arrDetalle;
                }
                
                $errores = validator()->validate($arrValidar,$arrCampos)->getErrors();

                if(!empty($errores)){
                    $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores];  
                }else{
                    try {
                        $this->model->beginTransaction();
                        $opcion = "";
                        $request ="";
                        if($intConsecutivo == 0){
                            $opcion = 1;
                            $request = $this->model->insertDatos([
                                "codigo"=>$strCodigo,
                                "nombre"=>$strNombre,
                                "detalle"=>$arrDetalle,
                                "fuentes"=>$arrFuentes,
                                "is_fuente"=>$isFuente
                            ],$strCrud);
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateDatos([
                                "codigo"=>$strCodigo,
                                "nombre"=>$strNombre,
                                "detalle"=>$arrDetalle,
                                "fuentes"=>$arrFuentes,
                                "consecutivo"=>$intConsecutivo,
                                "is_fuente"=>$isFuente,
                            ],$strCrud);
                        }

                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados.","id"=>$request];  
                            }else{
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados."];  
                            }
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"El código ya existe, pruebe con otro."];  
                        }

                        $this->model->commit();
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$e->getMessage()];
                    }
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatos(){
            if(true){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $strCrud = strClean($_POST['crud']);
                    $request = $this->model->selectDato($intId,$strCrud);
                    
                    $tabla ="";
                    if($strCrud == "codigos"){
                        $tabla = "ptto_codigos_fut";
                    }else if($strCrud == "fuentes"){
                        $tabla = "ptto_fuentes_fut";
                    }else if($strCrud == "formatos"){
                        $tabla = "ptto_formatos_fut";
                    }

                    if(!empty($request)){

                        $arrResponse = [
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos($tabla,"id"),
                        ];

                        if($strCrud == "formatos"){
                            $arrResponse['fuentes'] = $this->model->selectFuentes();
                        }
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec($tabla,"id")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(true){
                $strCrud = strClean($_POST['crud']);
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));

                if($strTipo=="fuentes"){
                    $request = HelperPaginacion::fuentes($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="cuentas_gastos_ccpet"){
                    $request = HelperPaginacion::cuentasGastosCCPET($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="cuentas_ingresos_ccpet"){
                    $request = HelperPaginacion::cuentasIngresosCCPET($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="cuentas_inversion_ccpet"){
                    $request = HelperPaginacion::cuentasInversionCCPET($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="generico"){
                    $request = $this->model->selectDatos([
                        "buscar"=>strClean($_POST['buscar']),
                        "pagina"=>intval($_POST['pagina']),
                        "paginas"=>intval($_POST['paginas']),
                    ],"codigos");
                    
                }else{
                    $request = $this->model->selectDatos([
                        "buscar"=>strClean($_POST['buscar']),
                        "pagina"=>intval($_POST['pagina']),
                        "paginas"=>intval($_POST['paginas']),
                    ],$strCrud);
                }

                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatosIniciales(){
            if(true){
                $request  = $this->model->selectFuentes();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

    }
?>
