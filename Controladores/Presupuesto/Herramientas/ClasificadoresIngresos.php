<?php
    class ClasificadoresIngresos extends Controllers{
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
            if(checkPermiso("w","presupuesto/herramientas/clasificadores-ingresos/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar" => checkPermiso("w","presupuesto/herramientas/clasificadores-ingresos/buscar"), "funcion" => "guardar()"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/crear"],
                ];
                $data['titulo_pagina'] = "Clasificadores de Ingresos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "Presupuesto/Herramientas/clasificadores_ingresos.js";
                $this->view->getView($this, "Presupuesto/Herramientas/ClasificadoresIngresos/clasificadores-ingresos-crear", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","presupuesto/herramientas/clasificadores-ingresos/buscar")){
                $arrParams = explode(",",$params);
                $id = intval ($arrParams[0]);
                $data['rubro'] = $this->model->selectDato($id);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w","presupuesto/herramientas/clasificadores-ingresos/buscar"), "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/crear"],
                    "guardar" => ["mostrar" => checkPermiso("u","presupuesto/herramientas/clasificadores-ingresos/buscar") && $data['rubro']['estado'] == 'S', "funcion" => "updateCabecera()"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/ver/$id/"],
                ];
                $data['titulo_pagina'] = "Clasificadores de Ingresos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $id;
                $data['vue'] = true;
                $data['js'] = "Presupuesto/Herramientas/clasificadores_ingresos.js";
                $this->view->getView($this, "Presupuesto/Herramientas/ClasificadoresIngresos/clasificadores-ingresos-ver", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","presupuesto/herramientas/clasificadores-ingresos/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w","presupuesto/herramientas/clasificadores-ingresos/buscar"), "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/crear"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/clasificadores-ingresos/buscar"],
                ];
                $data['titulo_pagina'] = "Clasificadores de Ingresos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = true;
                $data['js'] = "Presupuesto/Herramientas/clasificadores_ingresos.js";
                $this->view->getView($this, "Presupuesto/Herramientas/ClasificadoresIngresos/clasificadores-ingresos-buscar", $data, true);
            } else {
                header("location: " . URL);
                die();
            }
        }


        public function getCuentasIngresos(){
            if(checkPermiso("r","presupuesto/herramientas/clasificadores-ingresos/buscar")){
                $request = getPttoCuentasIngresos();

                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
            die();

        }

      

        public function getBuscar(){
            if(checkPermiso("r","presupuesto/herramientas/clasificadores-ingresos/buscar")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipo = strClean($_POST['tipo']);
                $strFechaInicial = $_POST['fecha_inicial'] ;
                $strFechaFinal = $_POST['fecha_final'];
                $filtroNombre = strClean($_POST['nombre']);
                $strEstado = $_POST['estado'];


                if($strTipo == "rubro_ingreso"){
                    $strRubro = strClean($_POST['rubro']);

                    $arrBases = getBases();
                    $strSeccion = "01";

                    $base = array_values(array_filter($arrBases, function ($e) use ($strSeccion) {
                        return $e['codigo'] == $strSeccion;
                    }))[0];


                    $con = connectBase($base['base'], $base['usuario']);
                    $filtros = ["con" => $con ];

                    $request = HelperPaginacion::rubrosIngresos($intPaginas, $intPaginaNow, $strBuscar, $filtros );
                    $parametrosRubro = getPttoParametroRubro("ingreso");

                    foreach ($request['data'] as &$rubro) {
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
            if(checkPermiso("w","presupuesto/herramientas/clasificadores-ingresos/buscar")){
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
            if(checkPermiso("r","presupuesto/herramientas/clasificadores-ingresos/buscar")){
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
            if(checkPermiso("d","presupuesto/herramientas/clasificadores-ingresos/buscar")){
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
                                "msg" => "El clasificador de ingresos se anuló correctamente."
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
            if(checkPermiso("u","presupuesto/herramientas/clasificadores-ingresos/buscar")){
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

