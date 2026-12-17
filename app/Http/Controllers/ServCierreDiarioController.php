<?php
namespace App\Http\Controllers;

    class ServCierreDiarioController extends Controller{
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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/ServCierreDiario/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/ServCierreDiario/crear"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/ServCierreDiario/buscar"],
                ];
                $data['titulo_pagina'] = "Cierre diario";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "serv";
                $data['js'] = "serv_cierre_diario.js";
                $this->view->getView($this,"serv-cierre-diario-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){  
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/ServCierreDiario/crear"],
                    "guardar" => ["mostrar"=>false,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/ServCierreDiario/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/ServCierreDiario/buscar"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"mypop=window.open('".URL."/ServCierreDiario/pdf/".$consecutivo."','','');mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/ServCierreDiario/buscar"],
                ];
                $data['titulo_pagina'] = "Cierre diario";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "serv";
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "serv_cierre_diario.js";
                $this->view->getView($this,"serv-cierre-diario-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/ServCierreDiario/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/ServCierreDiario/buscar"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Cierre diario";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "serv";
                $data['js'] = "serv_cierre_diario.js";
                $this->view->getView($this,"serv-cierre-diario-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf(string $id = ''){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "CIERRE DIARIO";
                $data['modulo'] = "SERVICIOS PÚBLICOS";
                $data['nombre_archivo'] = "cierre_diario_$id";
                $request = $this->model->getViewCierre($id);
                $recaudos = $this->model->getRecaudos($request["fecha_cierre"]);
                $acuerdos = $this->model->getAcuerdos($request["fecha_cierre"]);
                $arrRecaudos = array_merge($recaudos, $acuerdos);
                $data['data'] = $request;
                $data['arr_data'] = $arrRecaudos;
                $this->view->getView($this,"serv-cierre-diario-pdf-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //Metodos
        public function getInitialData() {
            if(!empty($_SESSION)){
            
            }
            die();
        }

        public function getRecaudos() {
            if(!empty($_SESSION)) {
                $fecha = $_POST["fecha"];

                $recaudos = $this->model->getRecaudos($fecha);
                $acuerdos = $this->model->getAcuerdos($fecha);
                $result = array_merge($recaudos, $acuerdos);

                $totalCaja = $this->model->getTotal($fecha, 'caja');
                $totalBanco = $this->model->getTotal($fecha, 'banco');
                $total = $totalCaja + $totalBanco;

                $arrResponse = [     
                    "arr_recaudos" => $result,
                    "total_caja" => $totalCaja,
                    "total_banco" => $totalBanco,
                    "total" => $total
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save() {
            if(!empty($_SESSION)) {
                $params = [
                    $_POST["fecha_cierre"],
                    $_POST["fecha"],
                    strClean(replaceChar($_POST["observaciones"])),
                    round($_POST["conteo_billetes"], 2),
                    round($_POST["conteo_monedas"], 2),
                    round($_POST["conteo_consignaciones"], 2),
                    round($_POST["total_conteo"], 2),
                    round($_POST["total_caja"], 2),
                    round($_POST["total_banco"], 2),
                    round($_POST["total_recaudos"], 2),
                ];

                $request = $this->model->insertCierreDiario($params);
                
                if ($request > 0) {
                    $arrResponse = ["status"=>true,"msg"=>"Proceso guardado con exito","id"=>$request];
                } else {
                    $arrResponse = ["status"=>false,"msg"=>"Ocurrio un error al guardar"];
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getView() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $id = (int) $_POST["id"];
                    $request = $this->model->getViewCierre($id);
                    $recaudos = $this->model->getRecaudos($request["fecha_cierre"]);
                    $acuerdos = $this->model->getAcuerdos($request["fecha_cierre"]);
                    $arrRecaudos = array_merge($recaudos, $acuerdos);

                    if (!empty($request)) {
                        $arrResponse = [     
                            "status" => true,
                            "data" => $request,
                            "consecutivos" => getConsecutivos('srv_cierre_diario', 'id'),
                            "arr_recaudos" => $arrRecaudos
                        ];
                    } else {
                        $arrResponse = [
                            "status" => false,
                            "msg" => "Información no encontrada"
                        ];
                    }
                    
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getSearch() {
            if (!empty($_SESSION)) {
                if ($_POST) {
                    $params = [
                        "limitePagina" => $_POST["limite_pagina"],
                        "paginaActual" => $_POST["pagina_actual"],
                        "fechaIni" => $_POST["fecha_ini"],
                        "fechaFin" => $_POST["fecha_fin"],
                        "id" => $_POST["codigo"]
                    ];
                    
                    $request = $this->model->getAllCierres($params);
                    $totalPaginas = $request['total'];
                    $startPage = max(1, $params["paginaActual"] - floor(CANT_BTNS / 2));
                    if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                        $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
                    }
                    $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);
                    $arrResponse = [
                        "data" => $request["data"], "total_row" => $request["total_row"],
                        "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas
                    ];

                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
    }

?>
