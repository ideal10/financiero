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
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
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
}
