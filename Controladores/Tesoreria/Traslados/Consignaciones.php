<?php
class Consignaciones extends Controllers
{
    public function __construct()
    {
        session_start();
        parent::__construct();
        if (empty($_SESSION)) {
            header("location: " . URL);
            die();
        }
    }

    public function crear(){
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "guardar()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/presupuesto/procesos/modificacion-programacion-presupuestal/buscar"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/modificacion-programacion-presupuestal/crear"],
                "atras" => ["mostrar" => true, "url" => URL . "/presupuesto/procesos/modificacion-programacion-presupuestal/buscar"],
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

    public function getDatosIniciales(){

        $request = getAllCentroCostos();
        echo json_encode($request,JSON_UNESCAPED_UNICODE);
    }
    public function  guardar(){
        if($_POST){
            
            $fecha=$_POST['fecha'];
            $conceptoconsignacion=$_POST['conceptoconsignacion'];
            $detalles=json_decode($_POST['detalles'], true);
            $errores= validator()->validate([
                "fecha"=>"required;Fecha",
                "conceptoconsignacion"=>"required;Concepto Consignación",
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
                $arrResponse = [
                    "status" => true,
                    "msg" => "Datos guardados correctamente"
                ];
                
            }

            
            
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }
    }


    public function getBuscar(){
        
        if($_POST){
            $intPaginas=$_POST['paginas'];
            $intPaginaNow=$_POST['pagina'];
            $strBuscar=$_POST['buscar'];
            $strTipo=$_POST['tipo'];

           $request = getPaginacionCuentasBancarias($intPaginas,$intPaginaNow,$strBuscar);
           echo json_encode($request,JSON_UNESCAPED_UNICODE);
        }
        die();
        
    }
}
