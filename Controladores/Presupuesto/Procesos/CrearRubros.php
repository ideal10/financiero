<?php
    class CrearRubros extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","presupuesto/procesos/modificacion-programacion-presupuestal/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("r"),"url"=>URL."/presupuesto/procesos/creacion-rubros/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/creacion-rubros/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/creacion-rubros/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/creacion-rubros/buscar"],
                ];
                $data['titulo_pagina'] = "Modificación a la programación presupuestal";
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
            if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/buscar")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                if($strTipo=="cuentas_gastos_ccpet"){
                    $request = HelperPaginacion::cuentasGastosCCPET($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="cuentas_ingresos_ccpet"){
                    $request = HelperPaginacion::cuentasIngresosCCPET($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipo=="fuentes"){
                    $request = HelperPaginacion::fuentes($intPaginas,$intPaginaNow,$strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/buscar")){
                $arrResponse = [
                    "dependencias"=>getSeccionesPresupuestales("",getVigenciaActual()),
                    "vigencias"=>getVigenciasGasto(),
                    "areas"=>getAreasPlaneacion(),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
