<?php
    class AcuerdoCajaMenor extends Controllers{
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
                    "nuevo" => ["mostrar"=>checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu"), "evento" => "@click", "funcion"=>"abrirModalCrear()"],
                    "duplicar_ventana" => ["mostrar" => checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu"), "url" => URL . "/tesoreria/pagos/acuerdo-caja-menor/buscar"],
                    "atras" => ["mostrar"=>true, "url"=>URL."/tesoreria/pagos/gestion-caja-menor/menu"],
                   
                ];
                $data['titulo_pagina'] = "Actos Administrativos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Tesoreria/Pagos/acuerdo_caja_menor.js";
                $this->view->getView($this, "Tesoreria/Pagos/GestionCajaMenor/acuerdo-caja-menor", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function  guardar(){
            if(checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu")){
                $fecha=$_POST['fecha'];
                $numeroAcuerdo=trim($_POST['numero']);
                $valor=$_POST['valor'];
                $detalleAcuerdo=trim($_POST['detalle']);
                $data = [
                    "fecha" => $fecha,
                    "numero" => $numeroAcuerdo,
                    "valor" => $valor,
                    "detalle" => $detalleAcuerdo
                ];
                $errores= validator()->validate([
                    "fecha"=>"required;Fecha",
                    "numero"=>"required;Numero Acuerdo",
                    "valor"=>"required;Valor",
                    "detalle"=>"required;Acto Administrativo",
                ],$data)->getErrors();
                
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
                    try {
                        $this->model->beginTransaction();
                        $datos = [
                            "fecha" => $fecha,
                            "numero" => $numeroAcuerdo,
                            "valor" => $valor,
                            "detalle" => $detalleAcuerdo
                        ];
                        $idAcuerdo=$this->model->insertDatos($datos);
                        $arrResponse = [
                            "status" => true,
                            "msg" => "Datos guardados correctamente",
                            "id" =>$idAcuerdo
                        ];

                        $info = [
                            "cabecera" => [
                                "Consecutivo|" . $idAcuerdo,
                                "Fecha|" . $fecha,
                                "Numero Acuerdo|" . $numeroAcuerdo,
                                "Acto Administrativo|" . $detalleAcuerdo,
                                "Valor|" . $valor
                            ],
                            "detalle" => [
                                "columnas" => [],
                                "contenido" => []
                            ]
                        ];

                        HelperVarios::auditoria($idAcuerdo, 'crear', "", $info);

                        $this->model->commit();
                    
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = [
                            "status" => false,
                            "msg" => "Ha ocurrido un error, intente de nuevo.",
                            "error" =>$e->getMessage()
                        ];
                    }
  
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                die();
            }
        }


        public function getBuscar(){
            if(checkPermiso("r", "tesoreria/pagos/gestion-caja-menor/menu")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $filtroNumero = strClean($_POST['numero']);
                $filtroDetalle = strClean($_POST['detalle']);
                $strEstado = strClean($_POST['estado']);

                $Filtros = [
                    "fecha_inicial" => $strFechaInicial,
                    "fecha_final" => $strFechaFinal,
                    "numero" => $filtroNumero,
                    "detalle" => $filtroDetalle,
                    "estado" => $strEstado
                ];

                $request = $this->model->selectDatos( $intPaginas, $intPaginaNow, $Filtros);

                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }

            die();
        }

        public function anular(){
            if(checkPermiso("d", "tesoreria/pagos/gestion-caja-menor/menu")){
                $id=$_POST['id_acuerdo'];

                $request = $this->model->selectDato($id);  
                
                if(!empty($request)){
                    if(!checkBlock($_SESSION['cedulausu'], $request['fecha'] )){
                        $arrResponse = array(
                            "status"=>false,
                            "msg"=>"No es posible anular, la fecha está bloqueada."); 
                    } else{
                        try {

                            $this->model->beginTransaction();

                            $response = $this->model->deleteDatos($id);

                            $info = [
                                "cabecera" => [
                                    "Consecutivo|" . $request["id_acuerdo"],
                                    "Fecha|" . $request["fecha"],
                                    "Numero Acuerdo|" . $request["consecutivo"],
                                    "Acto Administrativo|" . $request["detalle_acuerdo"],
                                    "Valor|" . $request["valor"]
                                ],
                                "detalle" => [
                                    "columnas" => [],
                                    "contenido" => []
                                ]
                            ];

                            HelperVarios::auditoria($id, 'anular', "", $info);
                            $arrResponse = [
                                "status" => true,
                                "msg" => "El acuerdo se anuló correctamente."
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
            if(checkPermiso("u", "tesoreria/pagos/gestion-caja-menor/menu")){
                $id=$_POST['id_acuerdo'];
                $fecha=$_POST['fecha'];
                $numeroAcuerdo=trim($_POST['numero']);
                $detalleAcuerdo=trim($_POST['detalle']);
                $valor=$_POST['valor'];

                $datosacuerdo = $this->model->selectDato($id);
                if (!$datosacuerdo || $datosacuerdo['estado'] != 'S') {
                    $arrResponse = [
                        "status"=>false,
                        "msg"=>"No es posible actualizar, el acuerdo esta anulado."
                    ];

                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                    die();
                }

                if($this->model->validarEgresoApertura($id)){
                    $arrResponse = [
                        "status" => false,
                        "msg" => "No es posible actualizar, el acto administrativo ya fue utilizado en una apertura de caja menor."
                    ];

                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                    die();
                }

                $errores= validator()->validate([
                    "fecha"=>"required;Fecha",
                    "numero"=>"required;Numero Acuerdo",
                    "valor"=>"required;Valor",
                    "detalle"=>"required;Acto Administrativo",
                ],[
                    "fecha" => $fecha,
                    "numero" => $numeroAcuerdo,
                    "valor" => $valor,
                    "detalle" => $detalleAcuerdo
                ])->getErrors();

                if(!empty($errores)){
                    $arrResponse = [
                        "status" => false,
                        "msg" => "Por favor, revise los campos",
                        "errores" => $errores
                    ];

                }else if(!checkBlock($_SESSION['cedulausu'], $fecha )){
                    $arrResponse = array(
                        "status"=>false,
                        "msg"=>"No es posible actualizar, la fecha está bloqueada.");
   
                }else{

                    try {
                        $this->model->beginTransaction();
    
                        $arrData=[
                            "id" => $id,
                            "fecha" => $fecha,
                            "numero" => $numeroAcuerdo,
                            "valor" => $valor,
                            "detalle" => $detalleAcuerdo
                        ];
                        
                       
                        $this->model->updateCabecera($arrData);

  
                        $datos = $this->model->selectDato($id);
                        $total = $datos['total'];

                        $info = [
                            "cabecera" => [
                                "Consecutivo|" . $id,
                                "Fecha|" . $fecha,
                                "Numero Acuerdo|" . $numeroAcuerdo,
                                "Acto Administrativo|" . $detalleAcuerdo,
                                "Valor|" . $valor
                            ],
                            "detalle" => [
                                "columnas" => [],
                                "contenido" => []
                            ]
                        ];

                        HelperVarios::auditoria($id, 'editar', "", $info);

                        $arrResponse = [
                            "status" => true,
                            "msg" => "Datos actualizados."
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
                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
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
                        "data" =>$request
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



    }
?>