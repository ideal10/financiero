<?php
    class Modificaciones extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/modificacion-programacion-presupuestal/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/buscar"],
                ];
                $data['titulo_pagina'] = "Modificación a la programación presupuestal";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Procesos/modificaciones.js";
                $this->view->getView($this,"Presupuesto/Procesos/Modificaciones/modificaciones-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        } 

        public function ver($params){
            if(!empty($_SESSION)){
                $id = intval($params);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/ccp-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/modificaciones/adicion/ver/$id"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/buscar"],
                ];
                $data['titulo_pagina'] = "Adición";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "ccpet";
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Modificaciones/adicion.js";
                $this->view->getView($this,"Presupuesto/Modificaciones/Adicion/adicion-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        } 

        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/crear"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificaciones/adicion/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/ccp-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/modificaciones/adicion/buscar"],
                ];
                $data['titulo_pagina'] = "Adición";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "ccpet";
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Modificaciones/adicion.js";
                $this->view->getView($this,"Presupuesto/Modificaciones/Adicion/adicion-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatosIniciales(){
            if(!empty($_SESSION)){
                $arrResponse = [
                    "actos"=>$this->model->selectActosAdministrativos(),
                    "dependencias"=>getSeccionesPresupuestales("",getVigenciaActual()),
                    "vigencias"=>getVigenciasGasto(),
                    "areas"=>getAreasPlaneacion(),
                    "funcionamiento"=>HelperPresupuesto::getParametroRubro('funcionamiento'),
                    "inversion"=>HelperPresupuesto::getParametroRubro('inversion')
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getBuscar(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strSector = strClean($_POST['buscar_sector']);
                $strPrograma = strClean($_POST['buscar_programa']);
                $strProducto = strClean($_POST['buscar_producto']);
                $strBpin = strClean($_POST['buscar_bpin']);
                if($strTipo == "fuentes"){
                    $request = getPaginacionFuentes($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="rubro_ingreso"){
                    $request = HelperPaginacion::rubrosIngresos($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="rubro_gasto"){
                    $request = HelperPaginacion::rubrosGastos($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="proyecto_bpin"){
                    $request = HelperPaginacion::rubrosInversion($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
