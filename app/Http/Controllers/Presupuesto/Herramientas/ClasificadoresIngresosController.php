<?php
namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Http\Controllers\Controller;
use Exception;
use HelperPaginacion;
use HelperVarios;
use Rubros;

    class ClasificadoresIngresosController extends Controller{
        protected $rubro;
        public function __construct()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:ccp-visualizarclasificadorpresupuestal');
            if (empty($_SESSION)) {
                header("location: " . URL);
                die();
            }
            $this->rubro = new Rubros();
        }

        public function crear(){
            if(checkPermiso("w","ccp-visualizarclasificadorpresupuestal")){
                $data['botones'] = [
                    "guardar" => ["mostrar" => checkPermiso("w","ccp-visualizarclasificadorpresupuestal"), "funcion" => "guardar()"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/crear"],
                    "atras" => ["mostrar" => true, "url" => URL . "/ccp-visualizarclasificadorpresupuestal"],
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

        public function ver(string $identificador = ''){
            if(checkPermiso("r","ccp-visualizarclasificadorpresupuestal")){
                $arrParams = explode(",",$identificador);
                $id = intval ($arrParams[0]);
                $data['rubro'] = $this->model->selectDato($id);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w","ccp-visualizarclasificadorpresupuestal"), "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/crear"],
                    "guardar" => ["mostrar" => checkPermiso("u","ccp-visualizarclasificadorpresupuestal") && $data['rubro']['estado'] == '1', "funcion" => "updateCabecera()"],
                    "buscar" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/buscar"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/ver/$id/"],
                    "atras" => ["mostrar" => true, "url" => URL . "/ccp-visualizarclasificadorpresupuestal"],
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
            if(checkPermiso("r","ccp-visualizarclasificadorpresupuestal")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=> checkPermiso("w","ccp-visualizarclasificadorpresupuestal"), "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/crear"],
                    "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/presupuesto/herramientas/clasificadores-ingresos/buscar"],
                    "atras" => ["mostrar" => true, "url" => URL . "/ccp-visualizarclasificadorpresupuestal"],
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
            if(checkPermiso("r","ccp-visualizarclasificadorpresupuestal")){
                $request = getPttoCuentasIngresos();

                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
            die();

        }

      

        public function getBuscar(){
            if(checkPermiso("r","ccp-visualizarclasificadorpresupuestal")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipo = strClean($_POST['tipo']);
                $filtroNombre = strClean($_POST['nombre']);
                $strEstado = $_POST['estado'];


                if($strTipo == "rubro_ingreso"){
                    $strRubro = strClean($_POST['rubro']);

                    $arrBases = getBases();
                    $strSeccion = "01";

                    $base = array_values(is_array($arrBases) ? array_filter($arrBases, function ($e) use ($strSeccion) {
                        return $e['codigo'] == $strSeccion;
                    }) : [])[0];


                    $con = connectBase($base['base'], $base['usuario']);
                    $filtros = ["con" => $con ];

                    $request = HelperPaginacion::rubrosIngresos($intPaginas, $intPaginaNow, $strBuscar, $filtros);

                    foreach ($request['data'] as &$rubro) {

                        $arrRubro= [
                                "cuenta" => $rubro['codigo'],
                                "fuente" => $rubro['fuente'],
                                "dependencia" => $rubro['dependencia'],
                                "vigencia_gasto" => $rubro['vigencia'],
                                "medio_pago" => $rubro['medio_pago'],
                                "bpim" => "",
                                "indicador" => "",
                                "meta" => ""
                        ];

                        $rubroFormato = $this->rubro->getRubro($arrRubro);

                        $rubro['codigo_completo'] = $rubroFormato['rubro'];
                        $rubro['codigo_visible'] = $rubroFormato['codigo'];
                        $rubro['nombre'] = $rubro['nombre'];

                    }
                    unset($rubro);

                }else{ 
                    $Filtros = [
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

                if(empty($datosClasificadores) || $datosClasificadores['estado'] != '1'){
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

