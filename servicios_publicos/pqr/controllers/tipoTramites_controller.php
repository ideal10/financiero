<?php
require_once __DIR__.'/../../../vendor/autoload.php';
App\Http\LoginRequired::check();
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/tipoTramite_model.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    class tipoTramiteController extends tipoTramiteModel {

        public function save_create() {
            if (!empty($_SESSION)) {
                $data = json_decode($_POST['data'],true);

                if (!empty($data)) {
                    $codigo = intval($data["codigo"]);
                    $nombre = strClean(replaceChar($data["nombreTramite"]));
                    $dias = intval($data["tiempoRespuesta"]);

                    if ($this->validaCodigo($codigo) == 0) {
                        $request = $this->insertaDatos($codigo, $nombre, $dias);

                        if ($request > 0) {
                            $arrResponse = [
                                "status" => true,
                                "msg" => "Guardado de tipo de tramite con exito",
                                "id" => $request
                            ];
                        }
                        else {
                            $arrResponse = [
                                "status" => false,
                                "msg" => "Error en guardado, vuelva a intentarlo"
                            ];
                        }
                    }
                    else {
                        $arrResponse = [
                            "status" => false,
                            "msg" => "Código ya esta en uso"
                        ];
                    }
                }
                else {
                    $arrResponse = [
                        "status" => false,
                        "msg" => "Datos no encontrados, vuelve a intentar"
                    ];
                }
                
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }

            die();
        }

        public function get_data_search() {
            if (!empty($_SESSION)) {
                $arrResponse = [
                    "status" => true,
                    "data" => $this->buscaTiposTramites()
                ];

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }

        public function get_data_edit() {
            if (!empty($_SESSION)) {
                $id = intval($_POST["id"]);

                $arrResponse = [
                    "status" => true,
                    "data" => $this->encuentraTipoTramite($id)
                ];

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }

        public function save_edit() {
            if (!empty($_SESSION)) {
                $id = intval($_POST["id"]);
                $data = json_decode($_POST['data'],true);

                $codigo = intval($data["codigo"]);
                $nombre = strClean(replaceChar($data["nombreTramite"]));
                $dias = intval($data["tiempoRespuesta"]);

                $request = $this->actualizaDatos($id, $codigo, $nombre, $dias);

                if ($request > 0) {
                    $arrResponse = [
                        "status" => true,
                        "msg" => "Guardado de tipo de tramite con exito"
                    ];
                }
                else {
                    $arrResponse = [
                        "status" => false,
                        "msg" => "Error en guardado, vuelva a intentarlo"
                    ];
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
        }
    }

    if($_POST){
        $obj = new tipoTramiteController();

        switch ($_POST["action"]) {
            case 'saveCreate':
                $obj->save_create();
                break;

            case 'getDataSearch':
                $obj->get_data_search();
                break;

            case 'getDataEdit':
                $obj->get_data_edit();
                break;

            case 'saveEdit':
                $obj->save_edit();
                break;
            default:
                $arrResponse = ["status" => false, "msg" => "Acción no encontrada"];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                break;
        }
    }
?>