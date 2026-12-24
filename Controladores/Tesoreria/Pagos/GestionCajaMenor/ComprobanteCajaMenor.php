<?php
    class ComprobanteCajaMenor extends Controllers{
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
                    "nuevo" => ["mostrar"=>checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu"),"url" => URL . "/tesoreria/pagos/comprobante-caja-menor/crear"],
                    "duplicar_ventana" => ["mostrar" => checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/comprobante-caja-menor/buscar"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/tesoreria/pagos/gestion-caja-menor/menu"],
                   
                ];
                $data['titulo_pagina'] = "Comprobantes Caja Menor";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Pagos/comprobante_caja_menor.js";
                $this->view->getView($this, "Tesoreria/Pagos/GestionCajaMenor/comprobante-caja-menor-buscar", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar" => checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu"), "funcion" => "guardar()"],
                    "buscar" => ["mostrar" => checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/comprobante-caja-menor/buscar"],
                    "duplicar_ventana" => ["mostrar" => checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/comprobante-caja-menor/crear"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/tesoreria/pagos/gestion-caja-menor/menu"],
                ];
                $data['titulo_pagina'] = "Comprobantes Caja Menor";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Pagos/comprobante_caja_menor.js";
                $this->view->getView($this, "Tesoreria/Pagos/GestionCajaMenor/comprobante-caja-menor-crear", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")){
                $arrParams = explode(",",$params);
                $id = intval ($arrParams[0]);
                $data['comprobante'] = $this->model->selectDato($id);
                if(empty($data['comprobante'])){
                    header("location: " . URL . "/tesoreria/pagos/comprobante-caja-menor/buscar");
                    die();
                }

                $esActivo = ((int)$data['comprobante']['estado'] === 1);
                $tieneEgreso = (int)$data['comprobante']['tiene_egreso'] === 1;
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/comprobante-caja-menor/crear"],
                    "guardar" => ["mostrar" => $esActivo && !$tieneEgreso, "funcion" => "updateCabecera()"],
                    "buscar" => ["mostrar" => checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/comprobante-caja-menor/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/tesoreria/pagos/comprobante-caja-menor/ver/$id/"],
                    "anular" => ["mostrar" => $esActivo, "funcion" => "anular($id)"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/tesoreria/pagos/gestion-caja-menor/menu"],
                ];
                $data['titulo_pagina'] = "Comprobantes Caja Menor";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $id;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Pagos/comprobante_caja_menor.js";
                $this->view->getView($this, "Tesoreria/Pagos/GestionCajaMenor/comprobante-caja-menor-ver", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }
        

        public function getDatosIniciales() {
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")) {
                $arrResponse = array(
                    "vigencias" => getVigencias("N"),
                    "cc" => getAllCentroCostos(),

                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")){
                $id= $_POST['id'];
                $request = $this->model->selectDato($id); 

                if(!empty($request)){
                    $arrResponse = array (
                        "status" => true,
                        "data" =>$request,
                        "consecutivos" => $this-> model->selectConsecutivos(),
                        "vigencias" => getVigencias("N"),
                        "cc" => getAllCentroCostos(),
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

        public function guardar(){
            if(checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu")){
                $fecha = $_POST['fecha'];
                $objeto = trim($_POST['objeto']);
                $detalles = json_decode($_POST['detalles'], true);

                $data = [
                    "fecha" => $fecha,
                    "objeto" => $objeto,
                    "detalles" => $detalles
                ];

                $errores = validator()->validate([
                    "fecha" => "required;Fecha",
                    "objeto" => "required;Objeto",
                    "detalles" => "required;Tabla detalles"
                ], $data)->getErrors();

                if(empty($detalles)){
                    $errores['detalles'][] = "Debe agregar al menos un detalle";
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

                    $datos = $this->model->selectDato($id);

                    $infoDetalle = [];

                    foreach ($datos['detalle'] as $det) {
                        $fila = [
                            $det['tercero'],
                            $det['nombre_tercero'],
                            $det['detalle'],
                            $det['cc'] . " - " . $det['nombre_centro_costo'],
                            $det['conceptocontable'],
                            $det['cuenta_cja'],
                            formatNum($det['valor'], 2)
                        ];

                        $infoDetalle[] = implode("|", $fila);
                    }

                    $infoCabecera = [
                        "Consecutivo|" . $id,
                        "Fecha|" . $datos['fecha'],
                        "Objeto|" . $datos['objeto'],
                        "Total|" . formatNum(array_sum(array_column($datos['detalle'], 'valor')), 2)
                    ];

                    $info = [
                        "cabecera" => $infoCabecera,
                        "detalle" => [
                            "columnas" => [
                                "Tercero",
                                "Nombre tercero",
                                "Detalle",
                                "Centro de costo",
                                "Cuenta contable",
                                "Cuenta caja",
                                "Valor"
                            ],
                            "contenido" => $infoDetalle
                        ]
                    ];

                    HelperVarios::auditoria($id, 'crear', "", $info);

                    $this->model->commit();

                    $arrResponse = [
                        "status" => true,
                        "msg" => "Comprobante de caja menor guardado correctamente",
                        "id" => $id
                    ];
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                die();
            }
        }
        
        
        public function getBuscar(){
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")){

                $intPaginas = $_POST['paginas'];
                $intPaginaNow = $_POST['pagina'];
                $strBuscar = strClean($_POST['buscar']);
                $strTipo = strClean($_POST['tipo']);
                $strFechaInicial = $_POST['fecha_inicial'];
                $strFechaFinal = $_POST['fecha_final'] ;
                $filtroComprobante = $_POST['comprobante'];
                $filtroTercero = $_POST['tercero'];
                $filtroDetalle = $_POST['detalle'];
                $strEstado = $_POST['estado'];

                if($strTipo == "terceros"){

                    $request = getPaginacionTerceros($intPaginas, $intPaginaNow, $strBuscar);

                }else if($strTipo == "cuentas_contables"){

                    $request = HelperPaginacion::cuentasContablesGastos($intPaginas, $intPaginaNow, $strBuscar);

                }else if($strTipo == "cuentas_caja"){

                    $request = HelperPaginacion::cuentasCaja($intPaginas, $intPaginaNow, $strBuscar);

                }else{

                    $Filtros = [
                        "fecha_inicial" => $strFechaInicial,
                        "fecha_final" => $strFechaFinal,
                        "comprobante" => $filtroComprobante,
                        "tercero" => $filtroTercero,
                        "detalle" => $filtroDetalle,
                        "estado" => $strEstado
                    ];

                    $request = $this->model->selectDatos(
                        $intPaginas,
                        $intPaginaNow,
                        $Filtros
                    );
                }

                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function updateCabecera(){
            if(checkPermiso("u", "tesoreria/pagos/gestion-caja-menor/menu")){

                $id = intval($_POST['id']);
                if($this->model->validarEgresoReintegro($id)){
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No es posible modificar este comprobante porque ya tiene un egreso asociado."
                    ];
                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                    die();
                }
                $fecha = $_POST['fecha'];
                $objeto = trim($_POST['objeto']);
                $finaliza = isset($_POST['finaliza']) ? (int)$_POST['finaliza'] : 0;
                $detalles = json_decode($_POST['detalles'], true);

                $data = [
                    "id" => $id,
                    "fecha" => $fecha,
                    "objeto" => $objeto,
                    "finaliza" => $finaliza,
                    "detalles" => $detalles
                ];

                $errores = validator()->validate([
                    "fecha" => "required;Fecha",
                    "objeto" => "required;Objeto",
                    "detalles" => "required;Detalles"
                ], $data)->getErrors();

                if(empty($detalles)){
                    $errores['detalles'][] = "Debe agregar al menos un detalle";
                }

                if(!empty($errores)){

                    $arrResponse = [
                        "status" => false,
                        "msg" => "Revise los campos",
                        "errores" => $errores
                    ];

                }else if(!checkBlock($_SESSION['cedulausu'], $fecha)){

                    $arrResponse = [
                        "status" => false,
                        "msg" => "No es posible actualizar, la fecha está bloqueada."
                    ];

                }else{

                    try {

                        $this->model->beginTransaction();

                        $this->model->updateCabecera($data);

                        $datos = $this->model->selectDato($id);

                        $infoDetalle = [];

                        foreach ($datos['detalle'] as $det) {
                            $fila = [
                                $det['tercero'],
                                $det['nombre_tercero'],
                                $det['detalle'],
                                $det['cc'] . " - " . $det['nombre_centro_costo'],
                                $det['conceptocontable'],
                                $det['cuenta_cja'],
                                formatNum($det['valor'], 2)
                            ];

                            $infoDetalle[] = implode("|", $fila);
                        }

                        $infoCabecera = [
                            "Consecutivo|" . $id,
                            "Fecha|" . $datos['fecha'],
                            "Objeto|" . $datos['objeto'],
                            "Total|" . formatNum(array_sum(array_column($datos['detalle'], 'valor')), 2),

                        ];

                        $info = [
                            "cabecera" => $infoCabecera,
                            "detalle" => [
                                "columnas" => [
                                    "Tercero",
                                    "Nombre tercero",
                                    "Detalle",
                                    "Centro de costo",
                                    "Cuenta contable",
                                    "Cuenta caja",
                                    "Valor"
                                ],
                                "contenido" => $infoDetalle
                            ]
                        ];

                        HelperVarios::auditoria($id, 'editar', "", $info);

                        $this->model->commit();

                        $arrResponse = [
                            "status" => true,
                            "msg" => "Comprobante actualizado correctamente"
                        ];

                    } catch (Exception $e) {

                        $this->model->rollback();

                        $arrResponse = [
                            "status" => false,
                            "msg" => "Ha ocurrido un error al actualizar.",
                            "error" => $e->getMessage()
                        ];
                    }
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }

            die();
        }

        public function anular(){
            if(checkPermiso("d", "tesoreria/pagos/gestion-caja-menor/menu")){

                $id = $_POST['id_cajamenor'];

                $request = $this->model->selectDato($id);

                if(!empty($request)){

                    if(!checkBlock($_SESSION['cedulausu'], $request['fecha'])){

                        $arrResponse = [
                            "status" => false,
                            "msg" => "No es posible anular, la fecha está bloqueada."
                        ];

                    }else{

                        try {

                            $this->model->beginTransaction();

                            $infoDetalle = [];

                            foreach ($request['detalle'] as $det) {
                                $fila = [
                                    $det['tercero'],
                                    $det['nombre_tercero'],
                                    $det['detalle'],
                                    $det['cc'] . " - " . $det['nombre_centro_costo'],
                                    $det['conceptocontable'],
                                    $det['cuenta_cja'],
                                    formatNum($det['valor'], 2)
                                ];

                                $infoDetalle[] = implode("|", $fila);
                            }

                            $infoCabecera = [
                                "Consecutivo|" . $id,
                                "Fecha|" . $request['fecha'],
                                "Objeto|" . $request['objeto'],
                                "Total|" . formatNum(array_sum(array_column($request['detalle'], 'valor')), 2),

                            ];

                            $info = [
                                "cabecera" => $infoCabecera,
                                "detalle" => [
                                    "columnas" => [
                                        "Tercero",
                                        "Nombre tercero",
                                        "Detalle",
                                        "Centro de costo",
                                        "Cuenta contable",
                                        "Cuenta caja",
                                        "Valor"
                                    ],
                                    "contenido" => $infoDetalle
                                ]
                            ];

                            $this->model->deleteDatos($id);

                            HelperVarios::auditoria($id, 'anular', "", $info);

                            $this->model->commit();

                            $arrResponse = [
                                "status" => true,
                                "msg" => "El comprobante de caja menor se anuló correctamente."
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

                }else{

                    $arrResponse = [
                        "status" => false,
                        "msg" => "No se encontró el comprobante."
                    ];
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }

            die();
        }

    }

?>