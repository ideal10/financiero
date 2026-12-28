<?php
    class EgresoCajaMenor extends Controllers{
        public function __construct()
        {
            session_start();
            parent::__construct();
            if (empty($_SESSION)) {
                header("location: " . URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu"),"url" => URL . "/tesoreria/pagos/egreso-caja-menor/crear"],
                    "duplicar_ventana" => ["mostrar" => checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/egreso-caja-menor/buscar"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/tesoreria/pagos/gestion-caja-menor/menu"],
                   
                ];
                $data['titulo_pagina'] = "Egresos Caja Menor";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Pagos/egreso_caja_menor.js";
                $this->view->getView($this, "Tesoreria/Pagos/GestionCajaMenor/egreso-caja-menor-buscar", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar" => checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu"), "funcion" => "guardar()"],
                    "buscar" => ["mostrar" => checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/egreso-caja-menor/buscar"],
                    "duplicar_ventana" => ["mostrar" => checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/egreso-caja-menor/crear"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/tesoreria/pagos/gestion-caja-menor/menu"],
                ];
                $data['titulo_pagina'] = "Egresos Caja Menor";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Pagos/egreso_caja_menor.js";
                $this->view->getView($this, "Tesoreria/Pagos/GestionCajaMenor/egreso-caja-menor-crear", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")){
                $arrParams = explode(",",$params);
                $id = intval ($arrParams[0]);
                $data['egreso'] = $this->model->selectDato($id);
                if(empty($data['egreso'])){
                    header("location: " . URL . "/tesoreria/pagos/egreso-caja-menor/buscar");
                    die();
                }

                $esActivo = $data['egreso']['estado'] == 'S';
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/egreso-caja-menor/crear"],
                    "guardar" => ["mostrar" => true && $data['egreso']['estado'] == 'S', "funcion" => "updateCabecera()"],
                    "buscar" => ["mostrar" => checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/egreso-caja-menor/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/tesoreria/pagos/egreso-caja-menor/ver/$id/"],
                    "anular" => ["mostrar"=>$esActivo && true,"funcion"=>"anular($id)"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/tesoreria/pagos/gestion-caja-menor/menu"],
                ];
                $data['titulo_pagina'] = "Egresos Caja Menor";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $id;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Pagos/egreso_caja_menor.js";
                $this->view->getView($this, "Tesoreria/Pagos/GestionCajaMenor/egreso-caja-menor-ver", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }
        

        public function getDatosIniciales() {
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")) {
                $request = $this->model->selectActosAdmin();
                $reintegros = $this->model->selectReintegros();
                $arrResponse = array(
                    "vigencias" => getVigencias("N"),
                    "cc" => getAllCentroCostos(),
                    "actosAdmin" => $request,
                    "reintegros" => $reintegros,
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        

        
        public function getBuscar(){
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")){
                $intPaginas = $_POST['paginas'];
                $intPaginaNow = $_POST['pagina'];
                $strBuscar = strClean($_POST['buscar']);
                $strTipo = strClean($_POST['tipo']);
                $strFechaInicial =$_POST['fecha_inicial'];
                $strFechaFinal=$_POST['fecha_final'];
                $filtroTipoEgreso=$_POST['tipo_egreso'];
                $filtroNumero=$_POST['numero'];
                $strEstado=$_POST['estado'];

                if($strTipo == "bancos"){

                    $request = getPaginacionCuentasBancarias($intPaginas, $intPaginaNow, $strBuscar);

                }else if($strTipo == "terceros"){

                    $request = getPaginacionTerceros($intPaginas, $intPaginaNow, $strBuscar);

                }else{

                    $Filtros = [

                        "fecha_inicial" => $strFechaInicial,
                        "fecha_final" => $strFechaFinal,
                        "numero" => $filtroNumero,
                        "tipo_egreso" => $filtroTipoEgreso ,
                        "estado" => $strEstado
                    ];

                    $request = $this->model->selectDatos($intPaginas, $intPaginaNow, $Filtros);
                }

                echo json_encode($request, JSON_UNESCAPED_UNICODE);

            }
           
            die();
        }

        public function getDatos(){
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")){
                $id= $_POST['id'];
                $request = $this->model->selectDato($id); 
                $centrosCosto = getAllCentroCostos();

                if(!empty($request)){
                    $arrResponse = array (
                        "status" => true,
                        "data" =>$request,
                        "consecutivos" => $this-> model->selectConsecutivos(),
                        "cc" => $centrosCosto,
                    );
                
                }else{
                    $arrResponse = array (
                    "status" => false,
                    "msg"=> "No se encontro la información",
                    );
                }   

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();

        }


        public function getDatoReintegro(){
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")){
                $id = intval($_POST['id']);
                $request = $this->model->selectDatoReintegro($id);

                if(!empty($request)){
                    $arrResponse = [
                        "status" => true,
                        "data" => $request
                    ];
                }else{
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No se encontró el reintegro"
                    ];
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        /**
         * Revisa todas las filas del detalle e indica qué dato falta en cada una
         * @return array mensajes de error encontrados
         */
        private function validarDetalles($detalles, $tipoEgreso){
            if(empty($detalles) || !is_array($detalles)){
                return ["Debe agregar al menos un detalle"];
            }

            $mensajes = [];
            foreach(array_values($detalles) as $index => $item){
                $fila = "Fila " . ($index + 1) . " del detalle: el campo ";

                if(trim($item['cc'] ?? "") === ""){
                    $mensajes[] = $fila . "Centro de costo es obligatorio";
                }
                if($tipoEgreso === 'reintegro' && trim($item['detalle_odp'] ?? "") === ""){
                    $mensajes[] = $fila . "Detalle es obligatorio";
                }
                if(!is_numeric($item['valor'] ?? "") || $item['valor'] <= 0){
                    $mensajes[] = $fila . "Valor es obligatorio";
                }
            }
            return $mensajes;
        }

        public function guardar(){
            if(checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu")){
                $fecha = trim($_POST['fecha']);
                $tipoEgreso = trim($_POST['tipo_egreso']);
                $detalles = json_decode($_POST['detalles'], true);

                $data = [
                    "fecha" => $fecha,
                    "tipo_egreso" => $tipoEgreso,
                    "id_rp" => $_POST['id_rp'],
                    "actoadministrativo" => trim($_POST['actoadministrativo']),
                    "valoracto" => $_POST['valoracto'],
                    "reintegro" => trim($_POST['reintegro']),
                    "valor_reintegro" => $_POST['valor_reintegro'],
                    "cuentabanco" => trim($_POST['cuentabanco']),
                    "tercero" => trim($_POST['tercero']),
                    "detalle" => trim($_POST['detalle']),
                    "formapago" => trim($_POST['formapago']),
                    "numformapago" => trim($_POST['numformapago']),
                    "detalles" => $detalles
                ];

                $reglas = [
                    "fecha" => "required;Fecha",
                    "vigencia" => "required;Vigencia",
                    "tipo_egreso" => "required;Tipo de egreso",
                    "tercero" => "required;Tercero",
                    "detalle" => "required;Detalle",
                    "formapago" => "required;Forma de pago",
                    "numformapago" => "required;No. Cheque / Transferencia",
                    "cuentabanco" => "required;Cuenta bancaria"
                ];

                if($tipoEgreso === 'apertura'){
                    $reglas["actoadministrativo"] = "required;Acto Administrativo";
                }else if($tipoEgreso === 'reintegro'){
                    $reglas["reintegro"] = "required;Reintegro";
                }

                $errores = validator()->validate($reglas,$data + ["vigencia" => trim($_POST['vigencia'])])->getErrors();

                if($tipoEgreso !== '' && !in_array($tipoEgreso, ['apertura', 'reintegro'], true)){
                    $errores['tipo_egreso'][] = "El Tipo de egreso no es válido";
                }

                $erroresDetalle = $this->validarDetalles($detalles, $tipoEgreso);
                if(!empty($erroresDetalle)){
                    $errores['detalles'] = $erroresDetalle;
                }

                if(!empty($errores)){

                    $arrResponse = [
                        "status" => false,
                        "msg" => "Por favor, revise los campos",
                        "errores" => $errores
                    ];

                }else if(!checkBlock($_SESSION['cedulausu'], $fecha)){

                    $arrResponse = [
                        "status" => false,
                        "msg" => "No es posible guardar, la fecha está bloqueada."
                    ];

                }else{

                    $this->model->beginTransaction();

                    $id = $this->model->insertDatos($data);

                    $infoDetalle = [];

                    foreach ($detalles as $det) {
                        $fila = [
                            $det['cc'] . " - " . $det['nombre_centro_costo']
                        ];

                        if ($tipoEgreso === 'reintegro') {
                            $fila[] = $det['detalle_odp'];
                        }

                        $fila[] = formatNum($det['valor'], 2);
                        $infoDetalle[] = implode("|", $fila);
                    }

                    $columnas = ["Centro de costo"];

                    if ($tipoEgreso === 'reintegro') {
                        $columnas[] = "Detalle";
                    }

                    $columnas[] = "Valor";

                    $infoCabecera = [
                        "Consecutivo|" . $id,
                        "Fecha|" . $fecha,
                        "Tipo de egreso|" . $tipoEgreso,
                        "Cuenta bancaria|" . $data['cuentabanco'],
                        "Tercero|" . $data['tercero'],
                        "Detalle|" . $data['detalle'],
                    ];

                    if ($tipoEgreso === 'apertura') {
                        $infoCabecera[] = "Acto administrativo|" . $data['actoadministrativo'];
                        $infoCabecera[] = "Valor del acto|" . formatNum($data['valoracto'], 2);
                    } else {
                        $infoCabecera[] = "Reintegro|" . $data['reintegro'];
                        $infoCabecera[] = "Valor del reintegro|" . formatNum($data['valor_reintegro'], 2);
                    }

                    $infoCabecera[] = "Forma de pago|" . $data['formapago'];
                    $infoCabecera[] = "Número de cheque/transferencia|" . $data['numformapago'];

                    $infoCabecera[] = "Total|" . formatNum(array_sum(array_column($detalles, 'valor')), 2);

                    $info = [
                        "cabecera" => $infoCabecera,
                        "detalle" => [
                            "columnas" => $columnas,
                            "contenido" => $infoDetalle
                        ]
                    ];

                    HelperVarios::auditoria($id, 'crear', "", $info);

                    $this->model->commit();

                    $arrResponse = [
                        "status" => true,
                        "msg" => "Egreso guardado correctamente",
                        "id" => $id
                    ];
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                die();
            }
        }

       public function updateCabecera(){
            if(checkPermiso("u", "tesoreria/pagos/gestion-caja-menor/menu")){

                $id = $_POST['id'];
                $fecha = trim($_POST['fecha']);
                $tercero = trim($_POST['tercero']);
                $cuentabanco = trim($_POST['cuentabanco']);
                $formapago = trim($_POST['formapago']);
                $numformapago = trim($_POST['numformapago']);
                $detalle = trim($_POST['detalle']);
                $detalles = json_decode($_POST['detalles'],true);

                $errores = validator()->validate([
                    "fecha" => "required;Fecha",
                    "tercero" => "required;Tercero",
                    "detalle" => "required;Detalle",
                    "formapago" => "required;Forma de pago",
                    "numformapago" => "required;No. Cheque / Transferencia",
                    "cuentabanco" => "required;Cuenta bancaria"
                ],[
                    "fecha" => $fecha,
                    "tercero" => $tercero,
                    "detalle" => $detalle,
                    "formapago" => $formapago,
                    "numformapago" => $numformapago,
                    "cuentabanco" => $cuentabanco
                ])->getErrors();

                if($_POST['tipo_egreso'] === 'apertura'){
                    $erroresDetalle = $this->validarDetalles($detalles, 'apertura');
                    if(!empty($erroresDetalle)){
                        $errores['detalles'] = $erroresDetalle;
                    }
                }

                if(!empty($errores)){

                    $arrResponse = [
                        "status" => false,
                        "msg" => "Por favor, revise los campos",
                        "errores" => $errores
                    ];

                }else if(!checkBlock($_SESSION['cedulausu'],$fecha)){

                    $arrResponse = [
                        "status" => false,
                        "msg" => "No es posible actualizar, la fecha está bloqueada."
                    ];

                }else{

                    try{

                        $this->model->beginTransaction();

                        $arrData = [
                            "id" => $id,
                            "fecha" => $fecha,
                            "detalle" => $detalle,
                            "tercero" => $tercero,
                            "cuentabanco" => $cuentabanco,
                            "formapago" => $formapago,
                            "numformapago" => $numformapago,
                            "tipo_egreso" => $_POST['tipo_egreso'],
                            "detalles" => $detalles
                        ];

                        $this->model->updateCabecera($arrData);

                        $datos = $this->model->selectDato($id);

                        $infoDetalle = [];

                        foreach ($datos['detalle'] as $det) {
                            $fila = [
                                $det['cc'] . " - " . $det['nombre_centro_costo']
                            ];

                            if ($datos['tipo_egreso'] === 'reintegro') {
                                $fila[] = $det['detalle_odp'];
                            }

                            $fila[] = formatNum($det['valor'], 2);
                            $infoDetalle[] = implode("|", $fila);
                        }

                        $columnas = ["Centro de costo"];

                        if ($datos['tipo_egreso'] === 'reintegro') {
                            $columnas[] = "Detalle";
                        }

                        $columnas[] = "Valor";

                        $infoCabecera = [
                            "Consecutivo|" . $id,
                            "Fecha|" . $datos['fecha'],
                            "Tipo de egreso|" . $datos['tipo_egreso'],
                            "Cuenta bancaria|" . $datos['cuentabanco'],
                            "Tercero|" . $datos['tercero'],
                            "Detalle|" . $datos['detalle'],
                        ];

                        if ($datos['tipo_egreso'] === 'apertura') {
                            $infoCabecera[] = "Acto administrativo|" . $datos['actoadministrativo'];
                            $infoCabecera[] = "Valor del acto|" . formatNum($datos['valoracto'], 2);
                        } else {
                            $infoCabecera[] = "Reintegro|" . $datos['reintegro'];
                            $infoCabecera[] = "Valor del reintegro|" . formatNum($datos['valor_reintegro'], 2);
                        }

                        $infoCabecera[] = "Forma de pago|" . $datos['formapago'];
                        $infoCabecera[] = "Número de cheque/transferencia|" . $datos['numformapago'];

                        $infoCabecera[] = "Total|" . formatNum(array_sum(array_column($datos['detalle'], 'valor')), 2);
                        $infoCabecera[] = "Acción|Edición";

                        $info = [
                            "cabecera" => $infoCabecera,
                            "detalle" => [
                                "columnas" => $columnas,
                                "contenido" => $infoDetalle
                            ]
                        ];

                        HelperVarios::auditoria($id, 'editar', "", $info);

                        $this->model->commit();

                        $arrResponse = [
                            "status" => true,
                            "msg" => "Datos actualizados."
                        ];

                    }catch(Exception $e){

                        $this->model->rollback();

                        $arrResponse = [
                            "status" => false,
                            "msg" => "Ha ocurrido un error, intente de nuevo.",
                            "error" => $e->getMessage()
                        ];
                    }
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function anular(){
            if(checkPermiso("d", "tesoreria/pagos/gestion-caja-menor/menu")){

                $id = $_POST['id'];
                $request = $this->model->selectDato($id);

                if(!empty($request)){

                    if(!checkBlock($_SESSION['cedulausu'], $request['fecha'])){

                        $arrResponse = [
                            "status" => false,
                            "msg" => "No es posible anular, la fecha está bloqueada."
                        ];

                    }else{

                        try{

                            $this->model->beginTransaction();
                            $this->model->deleteDatos($id);
                            
                            $infoDetalle = [];

                            foreach ($request['detalle'] as $det) {
                                $fila = [
                                    $det['cc'] . " - " . $det['nombre_centro_costo']
                                ];

                                if ($request['tipo_egreso'] === 'reintegro') {
                                    $fila[] = $det['detalle_odp'];
                                }

                                $fila[] = formatNum($det['valor'], 2);
                                $infoDetalle[] = implode("|", $fila);
                            }

                            $columnas = ["Centro de costo"];

                            if ($request['tipo_egreso'] === 'reintegro') {
                                $columnas[] = "Detalle";
                            }

                            $columnas[] = "Valor";

                            $infoCabecera = [
                                "Consecutivo|" . $id,
                                "Fecha|" . $request['fecha'],
                                "Tipo de egreso|" . $request['tipo_egreso'],
                                "Cuenta bancaria|" . $request['cuentabanco'],
                                "Tercero|" . $request['tercero'],
                                "Detalle|" . $request['detalle'],
                            ];

                            if ($request['tipo_egreso'] === 'apertura') {
                                $infoCabecera[] = "Acto administrativo|" . $request['actoadministrativo'];
                                $infoCabecera[] = "Valor del acto|" . formatNum($request['valoracto'], 2);
                            } else {
                                $infoCabecera[] = "Reintegro|" . $request['reintegro'];
                                $infoCabecera[] = "Valor del reintegro|" . formatNum($request['valor_reintegro'], 2);
                            }

                            $infoCabecera[] = "Forma de pago|" . $request['formapago'];
                            $infoCabecera[] = "Número de cheque/transferencia|" . $request['numformapago'];

                            $infoCabecera[] = "Total|" . formatNum(array_sum(array_column($request['detalle'], 'valor')), 2);
                            $infoCabecera[] = "Acción|Anulación";

                            $info = [
                                "cabecera" => $infoCabecera,
                                "detalle" => [
                                    "columnas" => $columnas,
                                    "contenido" => $infoDetalle
                                ]
                            ];

                            HelperVarios::auditoria($id, 'anular', "", $info);
                            
                            $this->model->commit();

                            $arrResponse = [
                                "status" => true,
                                "msg" => "El egreso de caja menor se anuló correctamente."
                            ];

                        }catch(Exception $e){

                            $this->model->rollback();

                            $arrResponse = [
                                "status" => false,
                                "msg" => "Ha ocurrido un error, intente de nuevo.",
                                "error" => $e->getMessage()
                            ];
                        }
                    }

                }else{

                    $arrResponse = [
                        "status" => false,
                        "msg" => "No se encontró el egreso."
                    ];
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }

            die();
        }



    }
?>