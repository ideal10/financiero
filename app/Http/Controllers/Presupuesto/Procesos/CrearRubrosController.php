<?php
namespace App\Http\Controllers\Presupuesto\Procesos;

use App\Http\Controllers\Controller;
use Exception;
use HelperPaginacion;

    class CrearRubrosController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:presupuesto/procesos/creacion-rubros/crear');
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","presupuesto/procesos/creacion-rubros/crear")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/creacion-rubros/crear"],
                ];
                $data['titulo_pagina'] = "Creación de rubros";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Procesos/crear_rubros.js";
                $this->view->getView($this,"Presupuesto/Procesos/CrearRubros/rubro-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getBuscar(){
            if(checkPermiso("r","presupuesto/procesos/creacion-rubros/crear")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $intBpin = strClean($_POST['bpin']);
                $strIndicador = strClean($_POST['indicador']);

                if($strTipo=="cuentas_gastos_ccpet"){
                    $request = HelperPaginacion::cuentasGastosCCPET($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="cuentas_ingresos_ccpet"){
                    $request = HelperPaginacion::cuentasIngresosCCPET($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo == "banco_proyectos"){
                    $strSector = strClean($_POST['sector']);
                    $strPrograma = strClean($_POST['programa']);
                    $request = HelperPaginacion::bancoProyectos($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strBuscar);
                }else if($strTipo == "indicadores"){
                    $request = HelperPaginacion::bancoProyectoIndicadores($intBpin,$intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo == "metas"){
                    $request = HelperPaginacion::bancoProyectoMetas($intBpin,$strIndicador,$intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="fuentes"){
                    $request = HelperPaginacion::fuentes($intPaginas,$intPaginaNow,$strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","presupuesto/procesos/creacion-rubros/crear")){
                $arrResponse = [
                    "dependencias"=>getSeccionesPresupuestales("",getVigenciaActual()),
                    "vigencias"=>getVigenciasGasto(),
                    "areas"=>getAreasPlaneacion(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function guardar(){
            if(checkPermiso("w","presupuesto/procesos/creacion-rubros/crear")){
                $data = json_decode(file_get_contents("php://input"),true);
                try {
                    $this->model->beginTransaction();
                    $this->model->insertDatos($data);
                    $arrResponse = ["status"=>true,"msg"=>"Datos guardados."];
                    $this->model->commit();
                } catch (Exception $th) {
                    $this->model->rollback();
                    $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, inténtelo de nuevo."];
                    error_log("Error creación de rubros: " . $th->getMessage() . " en " . $th->getFile() . ":" . $th->getLine());
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getRubros(){
            if(checkPermiso("r","presupuesto/procesos/creacion-rubros/crear")){
                if($_POST){
                    $tipo = strClean($_POST['tipo']);
    
                    if($tipo == "I"){
                        $request = $this->model->selectIngresos();
                    }else if($tipo =="G"){
                        $request = $this->model->selectGastos();
                    }else if($tipo == "IN"){
                        $request = $this->model->selectInversion();
                    }
    
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }
?>
