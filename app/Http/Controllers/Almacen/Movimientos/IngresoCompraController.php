<?php
namespace App\Http\Controllers\Almacen\Movimientos;

use App\Http\Controllers\Controller;
use Exception;

    class IngresoCompraController extends Controller{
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

        /* Vistas */
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/IngresoCompra/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/IngresoCompra/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/MenuMovimientos/menuIngresos"],
                ];
                $data['titulo_pagina'] = "Ingreso por compra de bienes";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "inve";
                $data['js'] = "/Almacen/Movimientos/ingreso_compra.js";
                $this->view->getView($this,"Almacen/Movimientos/IngresoCompra/ingreso-compra-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){  
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/IngresoCompra/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/IngresoCompra/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/Almacen/Movimientos/IngresoCompra/buscar"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/IngresoCompra/buscar"],
                ];
                $data['titulo_pagina'] = "Ingreso por compra de bienes";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "inve";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Almacen/Movimientos/ingreso_compra.js";
                $this->view->getView($this,"Almacen/Movimientos/IngresoCompra/ingreso-compra-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/Almacen/Movimientos/IngresoCompra/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inve-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/Almacen/Movimientos/IngresoCompra/buscar"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Ingreso por compra de bienes";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "inve";
                $data['js'] = "/Almacen/Movimientos/ingreso_compra.js";
                $this->view->getView($this,"Almacen/Movimientos/IngresoCompra/ingreso-compra-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //Metodos
        public function getInitialData() {
            if(!empty($_SESSION)){
                $arrResponse = [     
                    "bodegas" => $this->model->getBodegas()
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getRp() {
            if(!empty($_SESSION)){
                $params = [
                    "vigRp" => $_POST["vig_rp"],
                    "limitePagina" => $_POST["limite_pagina"],
                    "paginaActual" => $_POST["pagina_actual"],
                    "searchRp" => $_POST["search_rp"],
                    "searchTercero" => $_POST["search_tercero"]
                ];

                $request = $this->model->searchRp($params);
                $totalPaginas = $request["total"];
                $paginaInicial = max(1, $params["paginaActual"] - floor(CANT_BTNS / 2));
                if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                    $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
                }
                $limitePagina = min($paginaInicial + CANT_BTNS, $totalPaginas+1);
                
                $arrResponse = [
                    "data" => $request["data"],
                    "start_page"=>$paginaInicial,"limit_page"=>$limitePagina,"total_pages"=>$totalPaginas
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function selectRp() {
            if(!empty($_SESSION)){
                $vigRp = $_POST["vig_rp"];
                $codRp = $_POST["cod_rp"];
                $idDestinoCompra = $_POST["id_dc"];

                $requestArea = $this->model->getArea($vigRp, $codRp);
                $requestSaldoRp = $this->model->getSaldoRp($vigRp, $codRp, $idDestinoCompra);

                $arrResponse = [
                    "area" => $requestArea,
                    "saldo" => $requestSaldoRp
                ];

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getArticulos() {
            if(!empty($_SESSION)){
                $params = [
                    "searchArticulo" => $_POST["search_articulo"],
                    "limitePagina" => $_POST["limite_pagina"],
                    "paginaActual" => $_POST["pagina_actual"],
                ];

                $request = $this->model->searchArticulos($params);
                $totalPaginas = $request["total"];
                $paginaInicial = max(1, $params["paginaActual"] - floor(CANT_BTNS / 2));
                if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                    $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
                }
                $limitePagina = min($paginaInicial + CANT_BTNS, $totalPaginas+1);
                
                $arrResponse = [
                    "data" => $request["data"],
                    "start_page"=>$paginaInicial,"limit_page"=>$limitePagina,"total_pages"=>$totalPaginas
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function selectArticulo() {
            if(!empty($_SESSION)){
                $codArt = $_POST["cod_art"];
                $request = $this->model->selectArticulo($codArt);

                if (!empty($request)) {
                    $arrResponse = ["status" => true, "articulo" => $request];  
                } else {
                    $arrResponse = ["status" => false, "msg" => "Articulo no ha sido encontrado"];  
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function saveIngresoCompra() {
            if (!empty($_SESSION)) {
                $formCab = [
                    "tipo_mov" => 101,
                    "consecutivo" => $this->model->getConsecKardex(101),
                    "fecha" => strClean($_POST["fecha"]),
                    "vigencia_rp" => strClean($_POST["vigencia_rp"]),
                    "rp" => strClean($_POST["rp"]),
                    "valor_total" => strClean($_POST["valor_total"]),
                    "observaciones" => replaceChar(strClean($_POST["observaciones"])),
                    "area" => strClean($_POST["area"]),
                    "tercero" => $_POST["tercero"],
                    "estado" => 'S'
                ];

                try {
                    /* The entry and its voucher (through VoucherStore) are written together: a refused voucher rolls the entry back. */
                    $this->model->beginTransaction();
                    // 1. Insertar cabecera
                    $idCabecera = $this->model->insertCabKardex($formCab);
                    if ($idCabecera <= 0) {
                        throw new Exception("Error al guardar la cabecera del kardex");
                    }

                    // 2. Insertar detalles
                    if (!$this->model->insertDetKardex($idCabecera, $_POST["items"])) {
                        // Si falla, eliminar la cabecera ya insertada
                        $this->model->eliminaKardex($idCabecera);
                        throw new Exception("Error al guardar los detalles del kardex");
                    }

                    // 4. Insertar contabilidad
                    if (!$this->model->insertContKardex($idCabecera, (string) $_SESSION['cedulausu'])) {
                        $this->model->eliminaKardex($idCabecera);
                        throw new Exception("Error al registrar el asiento contable");
                    }

                    $this->model->commit();
                    $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente."];
                } catch (\App\Accounting\Voucher\InvalidVoucherWrite $e) {
                    $this->model->rollBack();
                    $arrResponse = ["status"=>false,"msg"=>$e->getMessage()];
                } catch (Exception $e) {
                    $this->model->rollBack();
                    $this->model->eliminaKardex($idCabecera);
                    $arrResponse = ["status"=>false,"msg"=>"Ocurrio un error al guardar","error" => $e->getMessage()];    
                }
                
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>
