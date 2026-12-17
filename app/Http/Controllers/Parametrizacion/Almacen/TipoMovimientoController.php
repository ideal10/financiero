<?php
namespace App\Http\Controllers\Parametrizacion\Almacen;

use App\Http\Controllers\Controller;

    class TipoMovimientoController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        //VISTAS
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/tipo-movimiento/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/Pparametrizacion/almacen/tipo-movimiento/crear/"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/parametrizacion/almacen/tipo-movimiento/buscar/"],
                ];
                $data['titulo_pagina'] = "Tipo movimientos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Almacen/tipo_movimiento.js";
                $this->view->getView($this,"Parametrizacion/Almacen/TipoMovimiento/tipo-movimiento-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){  
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/Pparametrizacion/almacen/tipo-movimiento/crear/"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/tipo-movimiento/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/parametrizacion/almacen/tipo-movimiento/buscar/"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/parametrizacion/almacen/tipo-movimiento/buscar/"],
                ];
                $data['titulo_pagina'] = "Tipo movimiento";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Parametrizacion/Almacen/tipo_movimiento.js";
                $this->view->getView($this,"Parametrizacion/Almacen/TipoMovimiento/tipo-movimiento-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/Pparametrizacion/almacen/tipo-movimiento/crear/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/para-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/parametrizacion/almacen/tipo-movimiento/buscar/"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Tipo movimiento";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['js'] = "/Parametrizacion/Almacen/tipo_movimiento.js";
                $this->view->getView($this,"Parametrizacion/Almacen/TipoMovimiento/tipo-movimiento-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //Metodos
        public function getInitialData() {
            if(!empty($_SESSION)){
                $arrResponse = [
                    "tipo_comprobantes" => $this->model->selectAllTipoComprobantes(3),
                    "tipo_comprobantes_rev" => $this->model->selectAllTipoComprobantesRev(3),
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getCodigo() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $tipoMovimiento = $_POST["tipo_movimiento"];
                    $request = $this->model->selectCodigoTipoMovimiento($tipoMovimiento);
                    $arrResponse = [
                        "codigo" => $request["codigo"],
                        "codigo_rev" => $request["codigo_rev"]
                    ];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function saveMovimiento() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $params = [
                        "tipo_mov" => (int) $_POST["tipo_movimiento"],
                        "codigo" => (int) $_POST["codigo"],
                        "nombre" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["nombre"])))),
                        "tipo_comp" => $_POST["tipo_comprobante"]
                    ];

                    $request = $this->model->insertTipoMovimiento($params);
                    
                    if ($request > 0) {
                        $paramsRev = [
                            "tipo_mov" => (int) $_POST["tipo_movimiento"] + 2,
                            "codigo" => (int) $_POST["codigo_rev"],
                            "nombre" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["nombre_rev"])))),
                            "tipo_comp" => $_POST["tipo_comprobante_rev"]
                        ];

                        $this->model->insertTipoMovimiento($paramsRev);

                        $arrResponse = ["status"=>true,"msg"=>"Proceso guardado con exito","id"=>$request];

                    } else {
                        $arrResponse = ["status"=>false,"msg"=>"Ocurrio un error al guardar"];
                    }

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getView() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $id = $_POST["id"];
                    $request = $this->model->selectTipoMovimientoView($id);
                    $request_rev = $this->model->selectTipoMovimientoRev($request["codigo"]+200);

                    $arrResponse = [
                        "status" => true,
                        "data" => $request,
                        "data_rev" => $request_rev
                    ];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function updateMovimiento() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $params = [
                        "codigo" => (int) $_POST["codigo"],
                        "nombre" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["nombre"])))),
                        "tipo_comp" => $_POST["tipo_comprobante"]
                    ];

                    $request = $this->model->updateTipoMovimiento($params);
                    
                    if ($request) {
                        $paramsRev = [
                            "codigo" => (int) $_POST["codigo_rev"],
                            "nombre" => ucfirst(mb_strtolower(strClean(replaceChar($_POST["nombre_rev"])))),
                            "tipo_comp" => $_POST["tipo_comprobante_rev"]
                        ];

                        $this->model->updateTipoMovimiento($paramsRev);

                        $arrResponse = ["status"=>true,"msg"=>"Proceso actualizado con exito"];

                    } else {
                        $arrResponse = ["status"=>false,"msg"=>"Ocurrio un error al guardar"];
                    }

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getSearch() {
            if(!empty($_SESSION)){
                $arrResponse = [
                    "arr_data" => $this->model->selectAllTipoMovimientos()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>
