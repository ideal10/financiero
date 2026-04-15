<?php
class InformeEgresos extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }


    public function informe(){
        if(true){
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/informes/egresos"],
                "excel" => ["mostrar"=>true,"funcion"=>"exportData(1)"],
                "pdf" => ["mostrar"=>true,"funcion"=>"exportData(2)"],
            ];
            $data['titulo_pagina'] = "Informe de egresos";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Informes/informe_egresos.js";
            $this->view->getView($this,"Tesoreria/Informes/informe-egresos",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function exportar(){
        if(true){
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strTercero = strClean($_POST['tercero']);
            $intEgreso = strClean($_POST['egreso']);
            $intTipo = intval($_POST['tipo']);
            $entidad = configBasica();

            $request = $this->model->selectData([
                "fecha_inicial"=>$strFechaInicial,
                "fecha_final"=>$strFechaFinal,
                "tercero"=>$strTercero,
                "egreso"=>$intEgreso,
            ]);

            $strTitulo = "INFORME DE EGRESOS";
            $strNombreArchivo = "informe_egresos_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
            $data['titulo_pagina'] = $strTitulo;
            $data['modulo'] = "INFORMES - $entidad[razonsocial]";
            $data['nombre_archivo'] =$strNombreArchivo;
            $data['data'] = $request;
            $data['fecha_inicial'] = $strFechaInicial;
            $data['fecha_final'] = $strFechaFinal;
            $data['tercero'] = $strTercero;
            $data['egreso'] = $intEgreso;

            if($intTipo == 1){
                $this->view->getView($this,"Tesoreria/Informes/informe-egresos-excel",$data,true);
            }else{
                $this->view->getView($this,"Tesoreria/Informes/informe-egresos-pdf",$data,true);
            }
            
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function getBuscar(){
        if(true){
            if($_POST){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strBuscar = replaceChar(strClean($_POST['buscar']));

                if($strTipo == "terceros"){
                    $request = getPaginacionTerceros($intPaginas,$intPaginaNow, $strBuscar);
                }else if($strTipo == "fuentes"){
                    $request = getPaginacionFuentes($intPaginas,$intPaginaNow, $strBuscar);
                }

                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function generar(){
        if($_POST){
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strTercero = strClean($_POST['tercero']);
            $intEgreso = strClean($_POST['egreso']);

            $request = $this->model->selectData([
                "fecha_inicial"=>$strFechaInicial,
                "fecha_final"=>$strFechaFinal,
                "tercero"=>$strTercero,
                "egreso"=>$intEgreso,
            ]);

            echo json_encode($request,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatosIniciales(){
        if(checkPermiso("r","planeacion/reportes/seguimiento-pdt/buscar")){
            $data = [
                "pdts"=>$this->model->selectPDTs(),
                "sectores"=>HelperPlaneacion::getSectoresBancoProyectos(),
                "programas"=>HelperPlaneacion::getProgramasBancoProyectos(),
                "productos"=>HelperPlaneacion::getProductosBancoProyectos(),
                "indicadores"=>HelperPlaneacion::getIndicadoresBancoProyectos(),
                "metas"=>HelperPlaneacion::getMetasBancoProyectos(),
            ];
            echo json_encode($data,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}