<?php
    class CatalogoCuentas extends Controllers{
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
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/contabilidad/recursos/catalogo-cuentas/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/recursos/catalogo-cuentas/crear/"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/contabilidad/recursos/catalogo-cuentas/buscar/"],
                ];
                $data['titulo_pagina'] = "Catalogo De Cuentas";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "cont";
                $data['js'] = "/Contabilidad/Recursos/catalogo_cuentas.js";
                $this->view->getView($this,"Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){  
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/contabilidad/recursos/catalogo-cuentas/crear/"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/contabilidad/recursos/catalogo-cuentas/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/contabilidad/recursos/catalogo-cuentas/buscar/"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/recursos/catalogo-cuentas/buscar/"],
                ];
                $data['titulo_pagina'] = "Catalogo De Cuentas";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "cont";
                $data['consecutivo'] = $params;
                $data['js'] = "/Contabilidad/Recursos/catalogo_cuentas.js";
                $this->view->getView($this,"Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/contabilidad/recursos/catalogo-cuentas/crear/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/recursos/catalogo-cuentas/buscar/"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportExcel()"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Catalogo De Cuentas";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "cont";
                $data['js'] = "/Contabilidad/Recursos/catalogo_cuentas.js";
                $this->view->getView($this,"Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excelBuscar(){
            if(!empty($_SESSION)){
                $data['titulo_pagina'] = "CATALOGO DE CUENTAS CONTABLES";
                $data['modulo'] = "CONTABILIDAD";
                $data['nombre_archivo'] ="catalogo_cuentas_contables";
                $data['data'] = $_POST['data'];
                $this->view->getView($this,"Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-excel-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        /* --------------------------
                    METODOS
        --------------------------- */
        public function validaCuenta() {
            if(!empty($_SESSION)) {
                $cuenta = $_POST['cuenta'];
                $nivelesCuenta = $this->model->getNivelesCuentas();
                if ($this->model->existeCuenta($cuenta) == 0) {
                    $totalDigitos = strlen($cuenta);
                    $nivel = array_filter($nivelesCuenta, function($nivel) use ($totalDigitos) {
                        return $nivel['posiciones'] == $totalDigitos;
                    });
        
                    if (!empty($nivel)) {
                        $nivel = array_values($nivel); // Reinicia los índices
                        $digitos = (int) $nivel[0]['digitos'];
                        $nivel = (int) $nivel[0]['Id_nivel'];
                        $primerDigito = (int) substr($cuenta, 0, 1);
                        if (in_array($primerDigito, [2, 3, 4])) {
                            $naturaleza = "CREDITO";
                        } else {
                            $naturaleza = "DEBITO";
                        }

                        $tipo = $nivel == 5 ? 'Auxiliar' : 'Mayor';

                        if ($digitos > 1) {
                            //revisar cuenta mayor
                            $cuentaMayor = substr($cuenta, 0, $totalDigitos - $digitos);
                            if ($this->model->existeCuenta($cuentaMayor) > 0) {
                                $arrResponse = array("status" => true, "naturaleza" => $naturaleza, "tipo" => $tipo);    
                            } else {
                                $arrResponse = array("status" => false, "msg" => "No tiene una cuenta mayor creada");                                    
                            }
                        } else {
                            $arrResponse = array("status" => true, "naturaleza" => $naturaleza, "tipo" => $tipo);
                        }
                        
                    } else {
                        $arrResponse = array("status" => false, "msg" => "La cantidad de digitos no concuerda para una cuenta contable");
                    }
                } else {
                    $arrResponse = array("status" => false, "msg" => "Esta cuenta contable ya ha sido creada");    
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save() {
            if(!empty($_SESSION)) {
                $arrDatos = [
                    'cuenta' => strClean($_POST['cuenta']),
                    'descripcion' => replaceChar(strClean($_POST['descripcion'])),
                    'naturaleza' => $_POST['naturaleza'],
                    'tipo' => $_POST['tipo']
                ];

                $request = $this->model->insertCuentaContable($arrDatos);
                if ($request) {
                    $arrResponse = array("status" => true, "msg" => "Guardado de cuenta contable se realizo con exito");
                } else {
                    $arrResponse = array("status" => false, "msg" => "Error en el guardado de la cuenta contable");    
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }   

        public function getInitialSearch() {
            if(!empty($_SESSION)) {
                $arrResponse = array("naturalezas" => $this->model->getNaturalezas(), "estados" => $this->model->getEstados());    
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDataSearch() {
            if(!empty($_SESSION)) {
                $cuenta = $_POST['search_cuenta'];
                $descripcion = $_POST['search_descripcion'];
                $naturaleza = $_POST['select_naturaleza'];
                $estado = $_POST['select_estado'];
                $limitePagina = $_POST['limite_pagina'];
                $paginaActual = $_POST['pagina_actual'];

                $request = $this->model->getAllCuentas($cuenta, $descripcion, $naturaleza, $estado, $limitePagina, $paginaActual);
                $total_paginas = $request['total'];
                $startPage = max(1, $paginaActual - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
                $arrResponse = array(
                    "data" => $request["data"],
                    "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function cambioEstado() {
            if(!empty($_SESSION)) {
                $cuenta = $_POST['cuenta'];
                $tipo = $_POST['tipo'];

                if ($tipo == 0) {
                    $request = $this->model->cambiarEstado($cuenta);
                    if ($request) {
                        $arrResponse = array("status" => true);    
                    } else {
                        $arrResponse = array("status" => false, "msg" => "Error al poder desactivar cuenta contable");    
                    }
                } else if ($tipo == 1) {
                    $request = $this->model->eliminarCuenta($cuenta);
                    if ($request) {
                        $arrResponse = array("status" => true);    
                    } else {
                        $arrResponse = array("status" => false, "msg" => "La cuenta ha sido usada en comprobantes o en parametrizaciones");    
                    }
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getInitialView() {
            if(!empty($_SESSION)) {
                $cuenta = strClean($_POST['cuenta']);
                $request = $this->model->getViewCuentaContable($cuenta);
                if (!empty($request)) {
                    $arrResponse = array("status" => true, "data" => $request);
                } else {
                    $arrResponse = array("status" => false, "msg" => "Información de cuenta contable no encontrada");
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function update() {
            if(!empty($_SESSION)) {
                $arrDatos = [
                    'cuenta' => strClean($_POST['cuenta']),
                    'descripcion' => replaceChar(strClean($_POST['descripcion'])),
                    'naturaleza' => $_POST['naturaleza']
                ];
                $request = $this->model->updateCuentaContable($arrDatos);
                if ($request) {
                    $arrResponse = array("status" => true, "msg" => "Actualización de cuenta contable se realizo con exito");
                } else {
                    $arrResponse = array("status" => false, "msg" => "Error en actualización de la cuenta contable");    
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>