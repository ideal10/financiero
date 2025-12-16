<?php
class RecaudoDoce extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(empty($_SESSION)){
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear(){
        if(checkPermiso("w")){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-doce/buscar"],
                "ventana" => ["mostrar"=>true],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-doce/crear"],
            ];
            $data['titulo_pagina'] = "Recaudo de factura";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_doce.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/RecaudoDoce/recaudo-doce-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function buscar(){
        if(checkPermiso("r")){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-doce/crear"],
                "ventana" => ["mostrar"=>true],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-doce/buscar"],
                "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Recaudo de factura";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_doce.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-doce-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function ver($params){
        if(checkPermiso("r")){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-doce/crear"],
                "guardar" => ["mostrar"=>false,"funcion"=>"update()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-doce/buscar"],
                "ventana" => ["mostrar"=>true],
                "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf')"],
            ];
            $data['titulo_pagina'] = "Recaudo de anticipo";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $params;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_anticipo.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-doce-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function pdfVer() {
        if(checkPermiso("r")){
            $dataAnticipo = json_decode($_POST['data'], true);
            $data['titulo_pagina'] = "RECAUDO POR ANTICIPO";
            $data['modulo'] = "SERVICIOS PÚBLICOS";
            $data['nombre_archivo'] ="recaudo_anticipo_" . $dataAnticipo['consecutivo'];
            $data['data'] = $dataAnticipo;
            $this->view->getView($this,"ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-doce-pdf-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar() {
        if(checkPermiso("r")){
            $data['titulo_pagina'] = "RECAUDO DE ANTICIPOS";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] ="listado_anticipos";
            $data['data'] = [
                "data_anticipos" => $_POST['data_anticipos']
            ];
            
            $this->view->getView($this,"ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-doce-excel-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    /* Metodos */
    public function getDataFactura() {
        if(checkPermiso("r")) {
            $numeroFactura = $_POST['numero_factura'];
            $requestEstado = $this->model->getEstadoFactura($numeroFactura);
    
            if ($requestEstado == false) {
                error("Factura no ha sido encontrada");
            }

            if ($requestEstado['estado_pago'] != "S") {
                error("Factura no se encuentra pendiente de pago");
            }

            //Listado de facturas pendientes
            $arrFacturasPendientes = getFacturasPendientePago($requestEstado['id_cliente'], $numeroFactura);
        }
        die();
    }
}