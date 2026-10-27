<?php
    class ClasificadoresGastos extends Controllers{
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
            if(checkPermiso("w","ccp-visualizarclasificadorpresupuestal")){
                $data['botones'] = [
                    "guardar" => ["mostrar" => checkPermiso("w","ccp-visualizarclasificadorpresupuestal"), "funcion" => "guardar()"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-gastos/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-gastos/crear"],
                ];
                $data['titulo_pagina'] = "Clasificadores de Gastos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "Presupuesto/Herramientas/clasificadores_gastos.js";
                $this->view->getView($this, "Presupuesto/Herramientas/ClasificadoresGastos/clasificadores-gastos-crear", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","ccp-visualizarclasificadorpresupuestal")){
                $arrParams = explode(",",$params);
                $id = intval ($arrParams[0]);
                $data['rubro'] = $this->model->selectDato($id);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w","ccp-visualizarclasificadorpresupuestal"), "url" => URL . "/presupuesto/herramientas/clasificadores-gastos/crear"],
                    "guardar" => ["mostrar" =>checkPermiso("w","ccp-visualizarclasificadorpresupuestal") && $data['rubro']['estado'] == 'S', "funcion" => "updateCabecera()"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-gastos/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-gastos/ver/$id/"],
                ];
                $data['titulo_pagina'] = "Clasificadores de Gastos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $id;
                $data['vue'] = true;
                $data['js'] = "Presupuesto/Herramientas/clasificadores_gastos.js";
                $this->view->getView($this, "Presupuesto/Herramientas/ClasificadoresGastos/clasificadores-gastos-ver", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","ccp-visualizarclasificadorpresupuestal")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w","ccp-visualizarclasificadorpresupuestal"), "url" => URL . "/presupuesto/herramientas/clasificadores-gastos/crear"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/clasificadores-gastos/buscar"],
                ];
                $data['titulo_pagina'] = "Clasificadores de Gastos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Presupuesto/Herramientas/clasificadores_gastos.js";
                $this->view->getView($this, "Presupuesto/Herramientas/ClasificadoresGastos/clasificadores-gastos-buscar", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }


        public function getCuentasGastos(){
            if(checkPermiso("r","ccp-visualizarclasificadorpresupuestal")){
                $request = $this->model->selectCuentasGastos();

                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
            die();

        }

      
        public function getBuscar(){
            if(checkPermiso("r","ccp-visualizarclasificadorpresupuestal")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipoCuenta = strClean($_POST['tipo_cuenta']);
                $strTipo = strClean($_POST['tipo']);
                $strFechaInicial = $_POST['fecha_inicial'] ;
                $strFechaFinal = $_POST['fecha_final'];
                $filtroNombre = strClean($_POST['nombre']);
                $strEstado = $_POST['estado'];

                if($strTipo == "rubro_gasto"){
                     if($strTipoCuenta == 'funcionamiento'){
                        $request = $this->model->selectRubrosFuncionamiento($intPaginas,$intPaginaNow,$strBuscar);
                        $parametrosRubro = getPttoParametroRubro('funcionamiento');
                        foreach ($request['data'] as &$rubro) {
                            $rubro['tipo_clasificador'] = 'funcionamiento';
                            
                            if (empty($parametrosRubro['cuenta'])) {
                                $rubro['codigo'] = '';
                            }

                            if (empty($parametrosRubro['fuente'])) {
                                $rubro['fuente'] = '';
                                $rubro['nombre_fuente'] = '';
                            }

                            if (empty($parametrosRubro['dependencia'])) {
                                $rubro['dependencia'] = '';
                                $rubro['nombre_dependencia'] = '';
                            }

                            if (empty($parametrosRubro['vigencia'])) {
                                $rubro['vigencia'] = '';
                                $rubro['nombre_vigencia'] = '';
                            }

                            if (empty($parametrosRubro['medio_pago'])) {
                                $rubro['medio_pago'] = '';
                            }
                        }
                        unset($rubro);
                    } else if($strTipoCuenta == 'inversion'){
                        $request = $this->model->selectRubrosInversion($intPaginas,  $intPaginaNow, '', '', '', $strBuscar);
                        $parametrosRubro = getPttoParametroRubro('inversion');
                        foreach ($request['data'] as &$rubro) {
                            $rubro['tipo_clasificador'] = 'inversion';
                            $rubro['tipo'] = 'A';
                            
                            if (empty($parametrosRubro['subprograma'])) {
                                $rubro['subprograma'] = '';
                            }
                            if (empty($parametrosRubro['indicador'])) {
                                $rubro['codigo'] = '';
                            }
                            if (empty($parametrosRubro['bpin'])) {
                                $rubro['bpin'] = '';
                            }
                            if (empty($parametrosRubro['meta'])) {
                                $rubro['meta'] = '';
                            }
                            if (empty($parametrosRubro['fuente'])) {
                                $rubro['fuente'] = '';
                                $rubro['nombre_fuente'] = '';
                            }
                            if (empty($parametrosRubro['dependencia'])) {
                                $rubro['dependencia'] = '';
                                $rubro['nombre_seccion'] = '';
                            }
                            if (empty($parametrosRubro['vigencia'])) {
                                $rubro['vigencia'] = '';
                                $rubro['nombre_vigencia'] = '';
                            }

                            if (empty($parametrosRubro['medio_pago'])) {
                                $rubro['pago'] = '';
                            }
                        }
                        unset($rubro);
                    } else {
                        $funcionamiento = $this->model->selectRubrosFuncionamiento(0,1,$strBuscar);
                        $inversion = $this->model->selectRubrosInversion(0,  1, '', '', '', $strBuscar);

                        $parametrosFuncionamiento = getPttoParametroRubro('funcionamiento');
                        foreach ($funcionamiento['data'] as &$rubro) {
                            $rubro['tipo_clasificador'] = 'funcionamiento';

                            if (empty($parametrosFuncionamiento['cuenta'])) {
                                $rubro['codigo'] = '';
                            }

                            if (empty($parametrosFuncionamiento['fuente'])) {
                                $rubro['fuente'] = '';
                                $rubro['nombre_fuente'] = '';
                            }

                            if (empty($parametrosFuncionamiento['dependencia'])) {
                                $rubro['dependencia'] = '';
                                $rubro['nombre_dependencia'] = '';
                            }

                            if (empty($parametrosFuncionamiento['vigencia'])) {
                                $rubro['vigencia'] = '';
                                $rubro['nombre_vigencia'] = '';
                            }

                            if (empty($parametrosFuncionamiento['medio_pago'])) {
                                $rubro['medio_pago'] = '';
                            }
                        }
                        unset($rubro);

                        
                       $parametrosInversion = getPttoParametroRubro('inversion');
                            foreach ($inversion['data'] as &$rubro) {
                            $rubro['tipo_clasificador'] = 'inversion';
                            $rubro['tipo'] = 'A';

                            if (empty($parametrosInversion['subprograma'])) {
                                $rubro['subprograma'] = '';
                            }

                            if (empty($parametrosInversion['indicador'])) {
                                $rubro['codigo'] = '';
                            }

                            if (empty($parametrosInversion['bpin'])) {
                                $rubro['bpin'] = '';
                            }

                            if (empty($parametrosInversion['meta'])) {
                                $rubro['meta'] = '';
                            }

                            if (empty($parametrosInversion['fuente'])) {
                                $rubro['fuente'] = '';
                                $rubro['nombre_fuente'] = '';
                            }

                            if (empty($parametrosInversion['dependencia'])) {
                                $rubro['dependencia'] = '';
                                $rubro['nombre_seccion'] = '';
                            }

                            if (empty($parametrosInversion['vigencia'])) {
                                $rubro['vigencia'] = '';
                                $rubro['nombre_vigencia'] = '';
                            }

                            if (empty($parametrosInversion['medio_pago'])) {
                                $rubro['pago'] = '';
                            }
                        }
                        unset($rubro);


                        $datos = array_merge( $funcionamiento['data'], $inversion['data']);

                        $totalRegistros = count($datos);
                        $totalPaginas = ceil($totalRegistros / $intPaginas);
                        $inicio = ($intPaginaNow - 1) * $intPaginas;

                        $request = [
                            "data" => array_slice($datos, $inicio, $intPaginas),
                            "start_page" => max(1, $intPaginaNow - floor(CANT_BTNS / 2)),
                            "limit_page" => min(max(1, $intPaginaNow - floor(CANT_BTNS / 2)) + CANT_BTNS, $totalPaginas + 1),
                            "total_pages" => $totalPaginas,
                            "total_records" => $totalRegistros
                        ];
                        
                    }
                    
                }else{ 
                    $Filtros = [
                        "fecha_inicial" => $strFechaInicial,
                        "fecha_final" => $strFechaFinal,
                        "nombre" => $filtroNombre,
                        "estado" => $strEstado
                    ];

                    $request = $this->model->selectDatos($intPaginas,$intPaginaNow, $strBuscar,$Filtros);

                }

                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }

            die();
        }

        
        public function guardar(){
            if(checkPermiso("w","ccp-visualizarclasificadorpresupuestal")){
                $fecha = $_POST['fecha'];
                $nombre = strClean($_POST['nombre']);
                $detalles = json_decode($_POST['detalles'], true);

                $data = [
                    "fecha" => $fecha,
                    "nombre" => $nombre,
                    "detalles" => $detalles
                ];

                $errores = validator()->validate([
                    "fecha" => "required;Fecha",
                    "nombre" => "required;Nombre",
                    "detalles" => "required;Tabla Detalles",
                ], $data)->getErrors();

                if(empty($detalles)){
                    $errores['detalles'][] = "Debe seleccionar al menos un rubro";
                }

                if(!empty($errores)){
                    $arrResponse = [
                        "status" => false,
                        "msg" => "Por favor, revise los campos",
                        "errores" => $errores
                    ];
                } else if(!checkBlock($_SESSION['cedulausu'], $fecha)){
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No es posible guardar, la fecha está bloqueada."
                    ];
                } else {
                    try {
                        $this->model->beginTransaction();

                        $id_clasificador = $this->model->insertDatos($data);

                        $arrResponse = [
                            "status" => true,
                            "msg" => "Clasificador guardado correctamente",
                            "id" => $id_clasificador
                        ];

                        $infoDetalle = [];

                        foreach($detalles as $det){
                            $infoDetalle[] =
                            $det['codigo'] .
                            "|" . $det['nombre'] .
                            "|" . $det['tipo'];
                        }

                        $info = [
                            "cabecera" => [
                                "Consecutivo|" . $id_clasificador,
                                "Fecha|" . $fecha,
                                "Nombre|" . $nombre
                            ],
                            "detalle" => [
                                "columnas" => ["Código", "Nombre", "Tipo"],
                                "contenido" => $infoDetalle
                            ]
                        ];
                        error_log("AUDITORIA: crear- ID: " . $id_clasificador);

                        HelperVarios::auditoria($id_clasificador,'crear',"",$info );

                        $this->model->commit();

                    } catch (Exception $e) {
                        $this->model->rollback();

                        $arrResponse = [
                            "status" => false,
                            "msg" => "Ha ocurrido un error, intente de nuevo.",
                            "error" => $e->getMessage()
                        ];
                    }
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                die();
            }
        }

        public function getDatos(){
            if(checkPermiso("r","ccp-visualizarclasificadorpresupuestal")){
                $id= $_POST['id'];
                $request = $this->model->selectDato($id); 

                if(!empty($request)){
                    $arrResponse = array (
                        "status" => true,
                        "data" =>$request,
                        "consecutivos" => $this-> model->selectConsecutivos()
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

        public function anular(){
            if(checkPermiso("d","ccp-visualizarclasificadorpresupuestal")){
                $id=$_POST['id_clasificador'];

                $request = $this->model->selectDato($id);  
                
                if(!empty($request)){
                    if(!checkBlock($_SESSION['cedulausu'], $request['fecha_creacion'] )){
                        $arrResponse = array(
                            "status"=>false,
                            "msg"=>"No es posible anular, la fecha está bloqueada."); 
                    } else{
                        try {

                            $this->model->beginTransaction();

                            $response = $this->model->deleteDatos($id);

                            $infoDetalle = [];

                            foreach($request['detalle'] as $det){
                                $infoDetalle[] =
                                $det['rubros'] .
                                "|" . $det['nombre'] .
                                "|" . $det['tipo'];
                            }


                            $info = [
                                "cabecera" => [
                                    "Consecutivo|" . $id,
                                    "Fecha|" . $request["fecha_creacion"],
                                    "Nombre|" . $request["nombre"],
                                ],
                                "detalle" => [
                                    "columnas" => ["Código", "Nombre", "Tipo"],
                                    "contenido" => $infoDetalle
                                ]
                            ];
    
                            HelperVarios::auditoria($id, 'anular', "", $info);

                            $arrResponse = [
                                "status" => true,
                                "msg" => "El clasificador de gastos se anuló correctamente."
                            ];

                            $this->model->commit();


                        } catch (Exception $e) {
                            $this->model->rollback();
                            $arrResponse = array (
                                "status" => false,
                                "msg"=> "Ha ocurrido un error, intente de nuevo.",
                                "error"=>$e->getMessage()
                            );
                        }
                    }

                }
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function updateCabecera(){
            if(checkPermiso("u","ccp-visualizarclasificadorpresupuestal")){
                $id =$_POST['id_clasificador'];
                $nombre =$_POST['nombre'];
                $detalles = json_decode($_POST['detalles'], true);

                $datos = [
                    "nombre" => $nombre,
                    "detalles" => $detalles
                ];

                $errores = validator()->validate([
                    "nombre" => "required;Nombre",
                    "detalles" => "required;Tabla Detalles",
                ], $datos)->getErrors();

                if(empty($detalles)){
                    $errores['detalles'][] = "Debe seleccionar al menos un rubro";
                }

                if(!empty($errores)){
                    $arrResponse = [
                        "status" => false,
                        "msg" => "Por favor, revise los campos",
                        "errores" => $errores
                    ];

                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                    die();
                }

                $datosClasificadores = $this->model->selectDato($id);

                if(empty($datosClasificadores) || $datosClasificadores['estado'] != 'S'){
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No es posible actualizar este clasificador, está anulado ."
                    ];
                } else {
                    try {
                        $this->model->beginTransaction();

                        $arrData = [
                            "id" => $id,
                            "nombre" => $nombre,
                            "detalles" => $detalles
                        ];

                        $this->model->updateCabecera($arrData);

                        $datos = $this->model->selectDato($id);
                        $infoDetalle = [];

                        foreach($datos['detalle'] as $det){
                            $infoDetalle[] =
                            $det['rubros'] .
                            "|" . $det['nombre'] .
                            "|" . $det['tipo'];
                        }

                        $info = [
                            "cabecera" => [
                                "Consecutivo|" . $id,
                                "Nombre|" . $nombre
                            ],
                            "detalle" => [
                                "columnas" => ["Código", "Nombre", "Tipo"],
                                "contenido" => $infoDetalle
                            ]
                        ];

                        HelperVarios::auditoria($id, 'editar', "", $info);

                        $this->model->commit();

                        $arrResponse = [
                            "status" => true,
                            "msg" => "Datos actualizados."
                        ];

                    } catch (Exception $e) {
                        $this->model->rollback();

                        $arrResponse = [
                            "status" => false,
                            "msg" => "Ha ocurrido un error, intente de nuevo.",
                            "error" => $e->getMessage()
                        ];
                    }
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

    }
?>