<?php
class InformePagoRubros extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }


    public function informe(){
        if(checkPermiso("r","informes/tesoreria/egresos")){
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/informes/tesoreria/egresos"],
                "excel" => ["mostrar"=>true,"funcion"=>"exportData(1)"],
                "pdf" => ["mostrar"=>true,"funcion"=>"exportData(2)"],
            ];
            $data['titulo_pagina'] = "Informe de pagos - rubros por banco";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Informes/informe_pago_rubros.js";
            $this->view->getView($this,"Tesoreria/Informes/informe-pago-rubros",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function exportar(){
        if(checkPermiso("r","informes/tesoreria/egresos")){
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strBuscar = strClean($_POST['buscar']);
            $intTipo = intval($_POST['tipo']);
            $entidad = configBasica();

            $request = $this->model->selectDatos([
                "fecha_inicial"=>$strFechaInicial,
                "fecha_final"=>$strFechaFinal,
                "buscar"=>$strBuscar,
            ]);

            $strTitulo = "INFORME DE PAGOS - RUBROS POR BANCO";
            $strNombreArchivo = "informe_pagos_rubros_por_banco_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
            $data['titulo_pagina'] = $strTitulo;
            $data['modulo'] = "INFORMES - $entidad[razonsocial]";
            $data['nombre_archivo'] =$strNombreArchivo;
            $data['data'] = $request;
            $data['fecha_inicial'] = $strFechaInicial;
            $data['fecha_final'] = $strFechaFinal;

            if($intTipo == 1){
                $this->view->getView($this,"Tesoreria/Informes/informe-pagos-rubros-banco-excel",$data,true);
            }else{
                $this->view->getView($this,"Tesoreria/Informes/informe-pagos-rubros-banco-pdf",$data,true);
            }
            
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function generar(){
        if(checkPermiso("r","informes/tesoreria/egresos")){
            if($_POST){
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strBuscar = strClean($_POST['buscar']);
    
                $request = $this->model->selectDatos([
                    "fecha_inicial"=>$strFechaInicial,
                    "fecha_final"=>$strFechaFinal,
                    "buscar"=>$strBuscar,
                ]);
    
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
}